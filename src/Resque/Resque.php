<?php

declare(strict_types=1);

namespace Resque;

/**
 * Base Resque class.
 *
 * @package        Resque
 * @author         Daniel Mason <daniel@m2.nz>
 * @license        http://www.opensource.org/licenses/mit-license.php
 */

class Resque
{
    public const VERSION = '3.5.2';

    public const DEFAULT_INTERVAL = 5;

    /**
     * @var \Resque\Redis Instance of Redis that talks to redis.
     */
    public static $redis = null;

    /**
     * @var mixed Host/port conbination separated by a colon, or a nested
     * array of server swith host/port pairs
     */
    protected static $redisServer = null;

    /**
     * @var int ID of Redis database to select.
     */
    protected static $redisDatabase = 0;

    /**
     * Given a host/port combination separated by a colon, set it as
     * the redis server that Resque will talk to.
     *
     * @param mixed $server Host/port combination separated by a colon, DSN-formatted URI, or
     *                      a callable that receives the configured database ID
     *                      and returns a \Resque\Redis instance, or
     *                      a nested array of servers with host/port pairs.
     * @param int $database
     */
    public static function setBackend($server, $database = 0)
    {
        self::$redisServer = $server;
        self::$redisDatabase = $database;
        self::$redis = null;
    }

    /**
     * Return an instance of the Redis class instantiated for Resque.
     *
     * @return \Resque\Redis Instance of Redis.
     *
     * @throws \Resque\RedisException
     */
    public static function redis()
    {
        if (!is_null(self::$redis)) {
            return self::$redis;
        }

        self::$redis = is_callable(self::$redisServer)
            ? call_user_func(self::$redisServer, self::$redisDatabase)
            : new \Resque\Redis(self::$redisServer, self::$redisDatabase);

        return self::$redis;
    }

    /**
     * fork() helper method for php-resque that handles issues PHP socket
     * and phpredis have with passing around sockets between child/parent
     * processes.
     *
     * Will close connection to Redis before forking.
     *
     * @return int Return vars as per pcntl_fork(). False if pcntl_fork is unavailable
     */
    public static function fork()
    {
        if (!function_exists('pcntl_fork')) {
            return false;
        }

        // Close the connection to Redis before forking, so parent and child do not
        // end up sharing one socket. This is a workaround for issues phpredis has.
        if (is_object(self::$redis) && method_exists(self::$redis, 'close')) {
            self::$redis->close();
        }

        self::$redis = null;

        $pid = pcntl_fork();
        if ($pid === -1) {
            throw new \RuntimeException('Unable to fork child worker.');
        }

        return $pid;
    }

    /**
     * Push a job to the end of a specific queue. If the queue does not
     * exist, then create it as well.
     *
     * @param string $queue The name of the queue to add the job to
     * @param array $item Job description as an array to be JSON encoded
     *
     * @return bool False if the item cannot be JSON encoded
     *
     * @throws \Resque\RedisException if the job was not accepted
     */
    public static function push(string $queue, array $item): bool
    {
        $encodedItem = json_encode($item);
        if ($encodedItem === false) {
            return false;
        }

        $redis = self::redis();
        try {
            $redis->multi();
            $redis->sadd('queues', $queue);
            $redis->rpush('queue:' . $queue, $encodedItem);
            $result = $redis->exec();
            if (!is_array($result) || (int)($result[1] ?? 0) < 1) {
                throw new RedisException('Error communicating with Redis: RPUSH was rejected');
            }
        } catch (RedisException $e) {
            // Still inside the MULTI, or holding on to the error, it would break the next command
            $redis->close();
            throw $e;
        }

        return true;
    }

    /**
     * Pop an item off the end of the specified queue, decode it and
     * return it.
     *
     * @param string $queue The name of the queue to fetch an item from.
     *
     * @return mixed Decoded item from the queue.
     */
    public static function pop($queue)
    {
        $item = self::redis()->lpop('queue:' . $queue);

        if (!$item) {
            return false;
        }

        return json_decode($item, associative: true);
    }

    /**
     * Remove items of the specified queue
     *
     * @param string $queue The name of the queue to fetch an item from.
     * @param array $items
     * @return integer number of deleted items
     */
    public static function dequeue($queue, $items = [])
    {
        if (count($items) > 0) {
            return self::removeItems($queue, $items);
        }

        return self::removeList($queue);
    }

    /**
     * Remove specified queue
     *
     * @param string $queue The name of the queue to remove.
     *
     * @return int Number of deleted items
     */
    public static function removeQueue($queue): int
    {
        $num = self::removeList($queue);
        self::redis()->srem('queues', $queue);
        return intval($num);
    }

    /**
     * Pop an item off the end of the specified queues, using blocking list pop,
     * decode it and return it.
     *
     * @param array $queues
     * @param int $timeout
     *
     * @return array|null|void
     */
    public static function blpop(array $queues, $timeout)
    {
        $list = [];
        foreach ($queues as $queue) {
            $list[] = 'queue:' . $queue;
        }

        // Rounded up, as 0 would block forever and Redis before 6 only takes whole seconds
        $item = self::redis()->blpop($list, (int)ceil((float)$timeout));

        if (!$item) {
            return false;
        }

        /**
         * Normally the \Resque\Redis class returns queue names without the prefix
         * But the blpop is a bit different. It returns the name as prefix:queue:name
         * So we need to strip off the prefix:queue: part
         */
        $queue = substr($item[0], strlen(self::redis()->getPrefix() . 'queue:'));

        return [
            'queue' => $queue,
            'payload' => json_decode($item[1], associative: true)
        ];
    }

    /**
     * Return the size (number of pending jobs) of the specified queue.
     *
     * @param string $queue name of the queue to be checked for pending jobs
     *
     * @return int The size of the queue.
     */
    public static function size($queue): int
    {
        return intval(self::redis()->llen('queue:' . $queue));
    }

    /**
     * Create a new job and save it to the specified queue.
     *
     * @param string $queue The name of the queue to place the job in.
     * @param string $class The name of the class that contains the code to execute the job.
     * @param array $args Any optional arguments that should be passed when the job is executed.
     *
     * @return string|boolean Job ID when the job was created, false if creation was cancelled due to beforeEnqueue
     */
    public static function enqueue($queue, $class, $args = null)
    {
        $id = Resque::generateJobId();
        $hookParams = [
            'class' => $class,
            'args' => $args,
            'queue' => $queue,
            'id' => $id,
        ];
        try {
            \Resque\Event::trigger('beforeEnqueue', $hookParams);
        } catch (\Resque\Job\DontCreate $e) {
            return false;
        }

        \Resque\Job\Job::create($queue, $class, $args, $id);
        \Resque\Event::trigger('afterEnqueue', $hookParams);

        return $id;
    }

    /**
     * Reserve and return the next available job in the specified queue.
     *
     * @param string $queue Queue to fetch next available job from.
     *
     * @return \Resque\Job\Job|null
     */
    public static function reserve($queue): ?\Resque\Job\Job
    {
        return \Resque\Job\Job::reserve($queue);
    }

    /**
     * Get an array of all known queues.
     *
     * @return array Array of queues.
     */
    public static function queues(): array
    {
        $queues = self::redis()->smembers('queues');

        return is_array($queues) ? $queues : [];
    }

    /**
     * Remove Items from the queue
     * Safely moving each item to a temporary queue before processing it
     * If the Job matches, counts otherwise puts it in a requeue_queue
     * which at the end eventually be copied back into the original queue
     *
     * @private
     *
     * @param string $queue The name of the queue
     * @param array $items
     *
     * @return int number of deleted items
     */
    private static function removeItems($queue, $items = []): int
    {
        $counter = 0;
        $originalQueue = 'queue:' . $queue;
        $tempQueue = $originalQueue . ':temp:' . time();
        $requeueQueue = $tempQueue . ':requeue';

        // move each item from original queue to temp queue and process it
        while (true) {
            $string = self::redis()->rpoplpush($originalQueue, self::redis()->getPrefix() . $tempQueue);
            if (!$string) {
                break;
            }

            if (self::matchItem($string, $items)) {
                self::redis()->rpop($tempQueue);
                $counter++;
                continue;
            }

            self::redis()->rpoplpush($tempQueue, self::redis()->getPrefix() . $requeueQueue);
        }

        // move back from temp queue to original queue
        $finished = false;
        while (!$finished) {
            $string = self::redis()->rpoplpush($requeueQueue, self::redis()->getPrefix() . $originalQueue);
            if (!$string) {
                $finished = true;
            }
        }

        // remove temp queue and requeue queue
        self::redis()->del($requeueQueue);
        self::redis()->del($tempQueue);

        return $counter;
    }

    /**
     * matching item
     * item can be ['class'] or ['class' => 'id'] or ['class' => {:foo => 1, :bar => 2}]
     * @private
     *
     * @params string $string redis result in json
     * @params $items
     *
     * @param $string
     * @param $items
     * @return bool (bool)
     */
    private static function matchItem($string, $items)
    {
        $decoded = json_decode($string, associative: true);

        foreach ($items as $key => $val) {
            // class name only  ex: item[0] = ['class']
            if (is_numeric($key)) {
                if ($decoded['class'] === $val) {
                    return true;
                }

                continue;
            }

            // class name with args , example: item[0] = ['class' => {'foo' => 1, 'bar' => 2}]
            if (is_array($val)) {
                $decodedArgs = (array)$decoded['args'][0];
                if (
                    $decoded['class'] === $key
                    && count($decodedArgs) > 0
                    && self::comparableArgs($decodedArgs) === self::comparableArgs($val)
                ) {
                    return true;
                }

                continue;
            }

            // class name with ID, example: item[0] = ['class' => 'id']
            // As strings, or two different IDs like 0e12 and 0e34 would both compare as zero
            if ($decoded['class'] === $key && (string)($decoded['id'] ?? '') === (string)$val) {
                return true;
            }
        }
        return false;
    }

    /**
     * Arguments for `===` to compare, whatever their key order and with 1 the same as '1'.
     * `==` would do both, but also take '007' for '7' and 0e12 for 0e34.
     */
    private static function comparableArgs(array $args): array
    {
        ksort($args, SORT_STRING);

        return array_map(static fn($arg) => match (true) {
            is_array($arg) => self::comparableArgs($arg),
            // Never equal to anything decoded from JSON, and a cast would throw without a __toString()
            is_object($arg) => $arg,
            default => (string)$arg,
        }, $args);
    }

    /**
     * Remove List
     *
     * @private
     *
     * @params string $queue the name of the queue
     * @param $queue
     * @return integer number of deleted items belongs to this list
     * @throws \Resque\RedisException
     */
    private static function removeList($queue)
    {
        $counter = self::size($queue);
        $result = self::redis()->del('queue:' . $queue);
        return ($result === 1) ? $counter : 0;
    }

    /*
     * Generate an identifier to attach to a job for status tracking.
     *
     * @return string
     */
    public static function generateJobId()
    {
        return bin2hex(random_bytes(16));
    }
}
