<?php

use EventRecordDriver\EventRecordDriverInterface;

readonly class EventStorage
{
    public function __construct(
        private EventRecordDriverInterface $eventRecordDriver,
        private Config $config,
    ) {
    }

    /**
     * @return Event[]
     *
     * @throws JsonException
     */
    public function getEvents(string $topic, ?string $lastEventId): array
    {
        $events = [];

        foreach ($this->eventRecordDriver->getEventRecords($topic) as $record) {
            if (empty($record)) {
                continue;
            }

            $event = Event::fromJson($record);

            if ($event->timestamp + $this->config->ttl >= microtime(true)) {
                $events[] = $event;
            }

            if ($event->id === $lastEventId) {
                $events = [];
            }
        }

        return $events;
    }
}
