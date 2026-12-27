<?php

declare(strict_types=1);

namespace Resque\Test;

/**
 * Test fixture job that runs for `seconds`, recording its progress in the `long-job` key.
 *
 * @package        Resque/Tests
 * @author         Daniel Mason <daniel@m2.nz>
 * @license        http://www.opensource.org/licenses/mit-license.php
 */

class LongRunningJob
{
    public $args = false;
    public $queue;
    public $job;

    public function perform()
    {
        \Resque\Resque::redis()->set('long-job', 'started');
        sleep($this->args['seconds']);
        \Resque\Resque::redis()->set('long-job', 'finished');
    }
}
