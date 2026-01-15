<?php

use OutputAdapter\StandardOutputAdapter;

readonly class EventStreamer
{
    public function __construct(
        private StandardOutputAdapter $output,
        private EventHistory $eventHistory,
        private Config $config,
    ) {
    }

    /**
     * @throws JsonException
     */
    public function stream(string $topic, ?string $lastEventId = null): void
    {
        $this->output->write("retry: " . $this->config->retry * 1000 . "\n\n");

        $lastMessageTime = time();

        while (true) {
            if ($this->output->isWritable()) {
                break;
            }

            $events = $this->eventHistory->getEvents($topic, $lastEventId);

            // Heartbeat
            if (!$events && (time() - $lastMessageTime > $this->config->heartbeat)) {
                $this->output->write(":\n\n");

                $lastMessageTime = time();
            }

            foreach ($events as $event) {
                $this->output->write(EventMessageFormatter::format($event));

                $lastEventId = $event->id;
                $lastMessageTime = time();
            }

            usleep(500000); // 0.5 seconds
        }
    }
}
