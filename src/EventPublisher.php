<?php

use EventRecordDriver\EventRecordDriverInterface;

readonly class EventPublisher
{
    public function __construct(private EventRecordDriverInterface $eventRecordDriver)
    {
    }

    /**
     * @throws JsonException
     */
    public function publish(string $topic, string $data, ?string $eventId = null, ?string $type = null): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        if (empty($data)) {
            throw new InvalidArgumentException('Event data is empty', 400);
        }

        $event = new Event(
            id: $eventId ?? uniqid('', true),
            timestamp: microtime(true),
            data: $data,
            type: $type,
        );

        $this->eventRecordDriver->addEventRecord($topic, json_encode($event, JSON_THROW_ON_ERROR));

        echo 'Event published';
    }
}
