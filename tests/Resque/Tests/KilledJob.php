<?php

declare(strict_types=1);

namespace Resque\Test;

/**
 * Test fixture job that dies from SIGKILL, as one picked by the OOM killer would.
 *
 * @package        Resque/Tests
 * @author         Daniel Mason <daniel@m2.nz>
 * @license        http://www.opensource.org/licenses/mit-license.php
 */

class KilledJob
{
    public $args = false;
    public $queue;
    public $job;

    public function perform()
    {
        posix_kill(getmypid(), SIGKILL);
    }
}
