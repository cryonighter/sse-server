<?php

namespace EventRecordDriver;

interface EventRecordDriverInterface
{
    function addEventRecord(string $topic, string $record): void;
    function getEventRecords(string $topic): array;
}
