<?php

namespace OutputAdapter;

use RuntimeException;
use Swoole\Coroutine;
use Swoole\Http\Response;

readonly class SwooleOutputAdapter implements OutputAdapterInterface
{
    private const int MAX_RETRY_ATTEMPTS = 50; // 10 секунд

    public function __construct(private Response $response)
    {
    }

    public function write(string $data): void
    {
        $attempts = 0;

        while (true) {
            if ($this->response->write($data)) {
                return;
            }

            if (!$this->response->isWritable()) {
                throw new RuntimeException('Connection is not writable');
            }

            // Защита от бесконечного цикла
            if (++$attempts >= self::MAX_RETRY_ATTEMPTS) {
                throw new RuntimeException("Failed to write data after $attempts attempts");
            }

            Coroutine::sleep(0.2);
        }
    }

    public function isWritable(): bool
    {
        return $this->response->isWritable();
    }
}
