<?php

use EventRecordDriver\EventRecordDriverInterface;

readonly class EventStreamer
{
    public function __construct(
        private EventRecordDriverInterface $eventRecordDriver,
        private Config $config,
    ) {
    }

    /**
     * @throws JsonException
     */
    public function stream(string $topic, ?string $lastEventId = null): void
    {
        $this->setup();

        echo "retry: ", $this->config->retry * 1000, "\n\n";
        flush();

        $lastMessageTime = time();

        while (true) {
            if (connection_aborted()) {
                break;
            }

            // Heartbeat
            if (time() - $lastMessageTime > $this->config->heartbeat) {
                echo ":\n\n";
                flush();

                $lastMessageTime = time();
            }

            foreach ($this->getEvents($topic, $lastEventId) as $event) {
                if ($event->type) {
                    echo "event: $event->type\n";
                }
                echo "id: $event->id\n";
                echo "data: $event->data\n\n";
                flush();

                $lastEventId = $event->id;
                $lastMessageTime = time();
            }

            usleep(500000); // 0.5 seconds
        }
    }

    /**
     * @return Event[]
     *
     * @throws JsonException
     */
    private function getEvents(string $topic, ?string $lastEventId): array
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

    private function setup(): void
    {
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        if (function_exists('apache_setenv')) {
            apache_setenv('no-gzip', '1');
        }

        ini_set('output_buffering', 'off');
        ini_set('zlib.output_compression', false);

        while (ob_get_level() > 0) {
            ob_end_flush();
        }

        set_time_limit(0);
    }
}
