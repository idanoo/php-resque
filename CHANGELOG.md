# 3.6.0 (2026-12-27)
- Fix `bin/resque` crashing on startup unless `LOGLEVEL` was set
- Fix a crash when `QUEUE='*'` and `BLOCKING` were set before any queue existed
- Fix `INTERVAL` below or between whole seconds: polling crashed, blocking waited forever, and an unreachable Redis was retried without a pause
- Fix a paused worker spinning the CPU when `BLOCKING` was set
- Fix `TERM`, `INT` and `USR1` only taking effect once the running job had finished. **They now kill it, as documented**, so use `QUIT` to let it finish. They no longer need `ps` to do it either
- Fix a job killed by a signal, by the OOM killer for one, being counted as processed instead of failed
- Fix `Resque::enqueue()` returning a job ID with nothing queued. It now throws an `InvalidArgumentException` for arguments that are not valid UTF-8, and a `RedisException` when Redis rejects the job, which it already did for most errors under phpredis
- Fix a rejected enqueue leaving the connection inside `MULTI`, breaking the commands after it
- Fix a failure being stored as an empty string when its message was not valid UTF-8
- Fix `Resque::dequeue()` removing jobs whose arguments had the same values under other keys, or different nested values, or whose ID only looked numerically equal
- Clear the remaining mago lint warnings (`isset()`, `else` clauses, loose comparisons) and disable `no-boolean-flag-parameter`, as `Worker::queues($fetch)` is public API
- Run the CI test suite and linter on PHP 8.6

# 3.5.2 (2026-11-30)
- Lint against PHP 8.6 in mago
- Install `ext-redis` in CI with PIE instead of PECL
- Update the dev toolchain to PHPUnit 13.4.8

# 3.5.1 (2026-10-24)
- Update `carthage-software/mago` to 1.58 and lint against PHP 8.5
- Update the dev toolchain to PHPUnit 13.4
- `Event::stopListening()` now matches the callback strictly, so a closure must be the same instance that was registered
- Fix 18 low-risk mago lint warnings (strict `array_search`/`in_array`, named literal arguments, numeric separators, `//` comments)

# 3.5.0 (2026-09-19)
- **Breaking**: require PHP 8.4 or newer. PHP 8.3 is no longer supported or tested
- Add `FORK_PER_JOB` to run jobs inline in the worker instead of forking a child per job, avoiding two Redis connections (and two TLS handshakes) per job
- Add `Worker::setForkPerJob()` to toggle the same behaviour programmatically
- Retry a Redis command once on a fresh connection when the connection dropped (failover, idle reap, node restart) instead of killing the worker; transactions, `WATCH` and subscribe commands are never replayed
- Log and retry instead of exiting when a worker cannot reach Redis at all, so a blip no longer leaves a queue permanently unserviced
- Force the Redis connection closed before forking. Credis skips an unforced close while the `persistent` DSN option is set, so the socket was surviving the fork and being shared by parent and child
- Update the dev toolchain to PHPUnit 13.3, clearing the deprecation notices the 12.5 runner emitted for the reflection-based driver assertions

# 3.4.0 (2026-08-03)
- Add TLS support to the Redis DSN via the `rediss://`, `tls://` and `ssl://` schemes
- Add `tls_`-prefixed DSN options (`tls_cafile`, `tls_verify_peer`, `tls_local_cert`, ...) mapping to PHP SSL context options; unknown `tls_` options are rejected
- Add Redis 6+ ACL support: a DSN username is now sent as `AUTH user pass` when a password is also supplied
- Percent-decode the DSN username and password so credentials may contain reserved characters
- Hand credentials to the driver instead of calling `AUTH` at construction, so they are replayed on reconnect (a bad password now surfaces on first command rather than at construction)
- Run CI against Valkey 9.1 as well as Redis 8.4

# 3.3.0 (2026-07-19)
- Add declare(strict_types=1) to all PHP files
- Add mago as a dev dependency (pinned to ~1.44.0) and a mago.toml config
- Replace PHPCS with mago lint in CI; remove squizlabs/php_codesniffer and ruleset.xml
- Clean up all mago lint errors across the codebase
- Split test fixtures into individual PSR-4 autoloaded files

# 3.2.1 (2026-07-19)
- Update dev dependencies to latest versions
- Add test coverage for the failure subsystem, wildcard queue caching, job string/reserve/recreate helpers, worker stats and event listener clearing

# 3.2.0 (2026-07-19)
- Generate job IDs with random_bytes() instead of md5(uniqid()) for unguessable IDs
- Replace declare(ticks=1) with pcntl_async_signals() to remove per-statement signal overhead
- Use O(1) hash lookup for Redis key-command prefixing on the hot path
- Document Redis DSN authentication and production hardening in README

# 3.1.0 (2026-05-20)
- Reduce redis calls across php-resque
- Reduce N+1 issues in queue lookup loop
- Remove status logic. Unusable at scale. (Removed 4th param in enqueue/create)

# 3.0.0 (2026-05-04)
- Update PHP to >=8.3
- Update packages
- Improve PHP8.5 support

# 2.6.2 (2026-02-07)
- Update packages
- Remove setproctitle in favour of cli_set_process_title
- Add DISABLE_STATS env var to reduce redis load

# 2.6.1 (2025-12-01)
- Readd PHP 8.1 support

# 2.6.0 (2025-11-27)
- Removed 'workers' set in redis. This served no actual purpose and the garbage collection caused issues when running at scale.
- Updated support for PHP 8.5.
- Updated packages.

# 2.5.3 (2025-06-08)
- Update typing of Log() to support all psr\log versions

# 2.5.2 (2025-06-08)
- Update typing of Log() to support all psr\log versions

# 2.5.1 (2025-06-08)
- Update psr/log version requirements

# 2.5.0 (2025-06-08)
- Update packages

# 2.4.0 (2024-12-11)
- Update packages (psr/log ^3.0.2)

# 2.3.0 (2024-09-04)
- Update packages

# 2.2.0 (2023-03-20)
- Update pacakges
- Bump requirements to PHP >= 8.1

# 2.1.3 (2023-11-15)
- Resolved issue with SET EX TTL's using unix-timestamps

# 2.1.2 (2023-03-22)
- Update composer packages
- Update git information (GitHub)

# 2.1.1 (2023-03-20)
- Changed setex to set with EX values
- Added TTLs to missing keys

## 2.1.0 (2023-02-07)
- Add PHP 8.1 / 8.2 unit tests
- Updated code to be PHP 8.2 compliant

## 2.0.3 (2022-09-12)
- Update composer packages
- Added WoodpeckerCI tests
- Updated links in composer package
- Stricter typing

## 2.0.2 (2022-02-15)
- Replace strftime with strtotime for PHP8.1 support
- Added processing class into proc line for easier debugging

## 2.0.1 (2022-02-08)
- Fixed issue with lingering keys causing constant memory growth
- Add PHP8 support
- Composer upgrade

## 2.0.0 (2021-02-19)
- Moved to PSR-4
- Namespaced codebase
- Added more comments throughout

## 1.4.7 (2020-04-11)
- Update PHPUnit to 9
- Start adding return types

## 1.4.6 (2020-01-10)
- Switched IF Statement order to prevent excess calls to redis.

## 1.4.5 (2019-08-28)
- Added 'replaced' composer tag.
- Formatting changes.

## 1.4.4 (2019-06-02)
- Updated tests to run on GitLab CI.
- Can now run tests locally using `gitlab-runner exec docker test:7.0`

## 1.4.3 (2018-07-16)
- Updated README to include supervisor configuration.
- Change logfile date format to `%Y-%m-%d %T`.
- Added return types to more functions.

## 1.4.2 (2018-05-30)
- Reimplemented credis due to issues with Redis: Connection Closed.
- Updated Docs.

## 1.4.1 (2018-05-29) 
- Updated travis builds to run on PHP 7.0, 7.1 and 7.2.
- Added ability to specify multiple log levels. [DEBUG/INFO/NOTICE/WARNING/ERROR/CRITICAL/ALERT/EMERGENCY]
- Default `LOGLEVEL` is now `WARNING`. 
- Removed VERBOSE / VVERBOSE flags and always output timestamp in logs.
- Added 48 hour TTL to the worker started timestamp to prevent db pollution on server termination.

## 1.4 (2018-05-25)
- Forked from chrisboulton/php-resque.
- Replaced credis in favour of phpredis.
- Reformatted codebase to be PSR2 compliant.

## 1.3 (2013) 

**Note:** This release introduces backwards incompatible changes with all previous versions of php-resque. Please see below for details.

### Redisent (Redis Library) Replaced with Credis

Redisent has always been the Redis backend for php-resque because of its lightweight nature. Unfortunately, Redisent is largely unmaintained.

[Credis](https://github.com/colinmollenhour/credis) is a fork of Redisent, which among other improvements will automatically use the [phpredis](https://github.com/nicolasff/phpredis) native PHP extension if it is available. (you want this for speed, trust me)

php-resque now utilizes Credis for all Redis based operations. Credis automatically required and installed as a Composer dependency.

### Composer Support

Composer support has been improved and is now the recommended method for including php-resque in your project. Details on Composer support can be found in the Getting Started section of the readme.

### Improved DSN Support

Changes by iskandar introduce improved support for using DSNs to connect to Redis. You can now utilize the following formatted strings for the REDIS_BACKEND environment variable to connect:

* `host`
* `host:port`
* `redis://host:port`
* `redis://host:port/db`
* `redis://user:pass@host:port/` (username is required but will be ignored)
* `tcp://user:pass@host:port/` (username is required but will be ignored)

### Other Improvements/Changes

* **COMPATIBILITY BREAKING**: The bundled worker manager `resque.php` has been moved to `bin/resque`, and is available as `vendor/bin/resque` when php-resque is installed as a Composer package.
* Restructure tests and test bootstrapping. Autoload tests via Composer (install test dependencies with `composer install --dev`)
* Add `SETEX` to list of commands which supply a key as the first argument in Redisent (danhunsaker)
* Fix an issue where a lost connection to Redis could cause an infinite loop (atorres757)
* Add a helper method to `\Resque\Redis` to remove the namespace applied to Redis keys (tonypiper)
* Call beforePerform hook before retrieivng an instance of the job class (allows beforePerform to cancel a job with DontPerform before initialising your application)
* Add `beforeEnqueue` hook, called before a job is placed on a queue

## 1.2 (2012-10-13) ##

**Note:** This release is largely backwards compatible with php-resque 1.1. The next release will introduce backwards incompatible changes (moving from Redisent to Credis), and will drop compatibility with PHP 5.2.

* Allow alternate redis database to be selected when calling setBackend by supplying a second argument (patrickbajao)
* Use `require_once` when including php-resque after the app has been included in the sample resque.php to prevent include conflicts (andrewjshults)
* Wrap job arguments in an array to improve compatibility with ruby resque (warezthebeef)
* Fix a bug where the worker would spin out of control taking the server with it, if the redis connection was interrupted even briefly. Use SIGPIPE to trap this scenario cleanly. (d11wtq)
* Added support of Redis prefix (namespaces) (hlegius)
* When reserving jobs, check if the payload received from popping a queue is a valid object (fix bug whereby jobs are reserved based on an erroneous payload) (salimane)
* Re-enable autoload for class_exists in Job.php (humancopy)
* Fix lost jobs when there is more than one worker process started by the same parent process (salimane)
* Move include for resque before APP_INCLUDE is loaded in, so that way resque is available for the app
* Avoid working with dirty worker IDs (salimane)
* Allow UNIX socket to be passed to Resque when connecting to Redis (pedroarnal)
* Fix typographical errors in PHP docblocks (chaitanyakuber)
* Set the queue name on job instances when jobs are executed (chaitanyakuber)
* Fix and add tests for \Resque\Event::stopListening (ebernhardson)
* Documentation cleanup (maetl)
* Pass queue name to afterEvent callback
* Only declare RedisException if it doesn't already exist (Matt Heath)
* Add support for Composer
* Fix missing and incorrect paths for Resque and \Resque\Job\Status classes in demo (jjfrey)
* Disable autoload for the RedisException class_exists call (scragg0x)
* General tidy up of comments and files/folders

## 1.1 (2011-03-27) ##

* Update Redisent library for Redis 2.2 compatibility. Redis 2.2 is now required. (thedotedge)
* Trim output of `ps` to remove any prepended whitespace (KevBurnsJr)
* Use `getenv` instead of `$_ENV` for better portability across PHP configurations (hobodave)
* Add support for sub-second queue check intervals (KevBurnsJr)
* Ability to specify a cluster/multiple redis servers and consistent hash between them (dceballos)
* Change arguments for jobs to be an array as they're easier to work with in PHP.
* Implement ability to have setUp and tearDown methods for jobs, called before and after every single run.
* Fix `APP_INCLUDE` environment variable not loading correctly.
* Jobs are no longer defined as static methods, and classes are instantiated first. This change is NOT backwards compatible and requires job classes are updated.
* Job arguments are passed to the job class when it is instantiated, and are accessible by $this->args. This change will break existing job classes that rely on arguments that have not been updated.
* Bundle sample script for managing php-resque instances using monit
* Fix undefined variable `$child` when exiting on non-forking operating systems
* Add `PIDFILE` environment variable to write out a PID for single running workers

## 1.0 (2010-04-18) ##

* Initial release
