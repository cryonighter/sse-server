<?php

namespace OutputAdapter;

interface OutputAdapterInterface
{
    public function write(string $data): void;
    public function isWritable(): bool;
}
