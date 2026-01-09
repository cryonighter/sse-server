<?php

readonly class EventPublisher
{
    public function __construct(private string $topicsDir)
    {
        if (!is_dir($topicsDir)) {
            mkdir($topicsDir, 0755, true);
        }
    }

    public function publish(string $topic, string $data, ?string $eventId = null): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        if (empty($data)) {
            throw new InvalidArgumentException('Event data is empty', 400);
        }

        $event = new Event(
            id: $eventId ?? uniqid('', true),
            timestamp: microtime(true),
            data: $data,
        );

        $topicFile = $this->getTopicFile($topic);

        file_put_contents($topicFile, "$event\n", FILE_APPEND | LOCK_EX);

        echo 'Event published';
    }

    private function getTopicFile(string $topic): string
    {
        return $this->topicsDir . '/' . sha1($topic) . '.txt';
    }
}
