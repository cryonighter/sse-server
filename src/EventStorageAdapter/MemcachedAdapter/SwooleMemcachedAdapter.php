<?php

namespace EventStorageAdapter\MemcachedAdapter;

use InvalidArgumentException;
use RuntimeException;
use Swoole\Coroutine\Client;

class SwooleMemcachedAdapter implements MemcachedAdapterInterface
{
    private Client $client;
    private string $buffer = '';

    public function __construct(string $host, int $port, private readonly float $timeout = 1.0)
    {
        $this->client = new Client(SWOOLE_SOCK_TCP);
        $this->client->set(['timeout' => $timeout]);

        if (!$this->client->connect($host, $port, $timeout)) {
            throw new RuntimeException("Can't connect to Memcached at $host:$port");
        }
    }

    /**
     * Запрос: get key\r\n
     * Ответ:  VALUE key 0 5\r\n
     *         value\r\n
     *         END\r\n
     * Число 5 - это длина данных, нужно прочитать ровно 5 байт, потом \r\n, потом END\r\n.
     */
    public function get(string $key, ?callable $cache_cb = null, int $flags = 0): mixed
    {
        if ($this->invalidKey($key)) {
            throw new InvalidArgumentException("Invalid key name: '$key'");
        }

        $command = "get $key\r\n";

        $result = $this->client->send($command);

        if ($result === false) {
            throw new RuntimeException("Failed to send command to Memcached");
        }

        $line = $this->recvLine();

        // Ключ не найден
        if ($line === 'END') {
            return false;
        }

        // VALUE <key> <flags> <bytes>
        if (str_starts_with($line, 'VALUE')) {
            $parts = explode(' ', $line);

            if (count($parts) !== 4) {
                throw new RuntimeException("Invalid VALUE response: $line");
            }

            $data = $this->recvBytes($parts[3]);
            $end = $this->recvLine();

            if ($end !== 'END') {
                throw new RuntimeException("Expected END, got: $end");
            }

            $value = @unserialize($data);

            if ($value === false && $data !== serialize(false)) {
                throw new RuntimeException("Failed to unserialize data");
            }

            return $value;
        }

        if (preg_match('/^(CLIENT_|SERVER_)?ERROR/', $line)) {
            throw new RuntimeException("Memcached error: $line");
        }

        throw new RuntimeException("Unexpected Memcached response: $line");
    }

    /**
     * Запрос: set key 0 0 5\r\nvalue\r\n
     * Ответ:  STORED\r\n
     */
    public function set(string $key, mixed $value, int $expiration = 0, int $udf_flags = 0): bool
    {
        if ($this->invalidKey($key)) {
            throw new InvalidArgumentException("Invalid key name: '$key'");
        }

        $serialized = serialize($value);
        $length = strlen($serialized);

        $command = "set $key $udf_flags $expiration $length\r\n$serialized\r\n";

        $result = $this->client->send($command);

        if ($result === false) {
            throw new RuntimeException("Failed to send command to Memcached");
        }

        $line = $this->recvLine();

        if (preg_match('/^(CLIENT_|SERVER_)?ERROR/', $line)) {
            throw new RuntimeException("Memcached error: $line");
        }

        return $line === 'STORED';
    }

    /**
     * Запрос: stats\r\n
     * Ответ:  STAT pid 12345\r\n
     *         STAT uptime 3600\r\n
     *         STAT version 1.6.9\r\n
     *         ...
     *         END\r\n
     */
    public function getStats(?string $type = null): array|false
    {
        $command = $type ? "stats $type\r\n" : "stats\r\n";

        $result = $this->client->send($command);

        if ($result === false) {
            throw new RuntimeException("Failed to send command to Memcached");
        }

        $stats = [];

        do {
            $line = $this->recvLine();

            // STAT key value
            if (str_starts_with($line, 'STAT ')) {
                $parts = explode(' ', $line, 3);

                if (count($parts) === 3) {
                    $stats[$parts[1]] = $parts[2];
                }
            }
        } while ($line !== 'END');

        return empty($stats) ? false : $stats;
    }

    private function recvLine(): string
    {
        while (true) {
            $pos = strpos($this->buffer, "\r\n");

            if ($pos !== false) {
                $line = substr($this->buffer, 0, $pos);
                $this->buffer = substr($this->buffer, $pos + 2);

                return $line;
            }

            $data = $this->client->recv($this->timeout);

            if ($data === false || $data === '') {
                throw new RuntimeException('Failed to receive data from Memcached');
            }

            $this->buffer .= $data;
        }
    }

    private function recvBytes(int $length): string
    {
        // 2 байта на \r\n после $length
        $needed = $length + 2;

        while (strlen($this->buffer) < $needed) {
            $data = $this->client->recv($this->timeout);

            if ($data === false) {
                throw new RuntimeException('Failed to receive data from Memcached');
            }

            $this->buffer .= $data;
        }

        $bytes = substr($this->buffer, 0, $length);
        $this->buffer = substr($this->buffer, $length + 2);

        return $bytes;
    }

    /**
     * \x7F - символ DELETE
     * \x00-\x1F - управляющие символы (ASCII 0-31)
     * \s - пробельные символы (пробел, табуляция, перевод строки)
     */
    private function invalidKey(string $key): bool
    {
        return strlen($key) === 0 || strlen($key) > 250 || preg_match('/[\s\x00-\x1F\x7F]/', $key);
    }

    public function __destruct()
    {
        $this->client->close();
    }
}
