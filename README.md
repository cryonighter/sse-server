# SSE Server

A simple SSE server written in PHP. Created as a pet project to improve understanding of the CCE (server side events) protocol.
Initially, I built it on the classic nginx/php-fpm stack. However, I liked the result and decided to make it production-ready in Swoole.
I kept the nginx/php-fpm version and continue to maintain it.

## Highlights

- Written entirely in PHP
- Framework and package agnostic
- [PSR-2][] and [PSR-4][] compliant

## System Requirements

You need:

- **PHP >= 8.4.0** but the latest stable version of PHP is recommended

Suggested:
- **ext-swoole**

## Install

Via Git

``` bash
$ git clone https://github.com/cryonighter/sse-server
```

## Configuration

The server is configured using environment variables, for this the following variables are used:
- `SIZE` - message history size
- `TTL` - message time-to-live (in seconds)
- `RETRY` - client wait time before retrying a connection to the server (in seconds)
- `HEARTBEAT` - ping period (in seconds)
- `CORS_ORIGIN` - comma-separated list of domain names
- `DRIVER` - event storage type

Depending on the driver selected:
- `REDIS_HOST` - hostname of redis
- `REDIS_PORT` - port of redis
- `MEMCACHED_HOST` - hostname of memcached
- `MEMCACHED_PORT` - port of memcached
- `SQLITE_PATH` - path to sqlite database
- `FILE_DIR` - directory for file storage

## Usage

You can run the nginx/php-fpm version via docker compose.
``` bash
$ docker compose up -d
```

Swoole version is launched via CLI

``` bash
$ php swoole.php
```

## Change log

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security

If you discover any security related issues, please email `cryonighter@yandex.ru` instead of using the issue tracker.

## Credits

- [Andrey Reshetchenko][link-author]

[PSR-2]: http://www.php-fig.org/psr/psr-2/
[PSR-4]: http://www.php-fig.org/psr/psr-4/

[link-author]: https://github.com/cryonighter
