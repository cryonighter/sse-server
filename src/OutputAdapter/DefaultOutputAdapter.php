<?php

namespace OutputAdapter;

readonly class DefaultOutputAdapter implements OutputAdapterInterface
{
    public function write(string $data): void
    {
        echo $data;
        flush();
    }

    public function isWritable(): bool
    {
        return connection_aborted();
    }
}
