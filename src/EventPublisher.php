<?php

readonly class EventPublisher
{
    public function __construct(private string $topicsDir)
    {
        if (!is_dir($topicsDir)) {
            mkdir($topicsDir, 0755, true);
        }
    }

    public function publish(string $topic, string $data, ?string $id = null): void
    {
        header('Content-Type: text/plain; charset=utf-8');

        if (empty($data)) {
            throw new InvalidArgumentException('Event data is empty', 400);
        }

        $topicFile = $this->getTopicFile($topic);

        $event = [
            'id' => $id ?? uniqid('', true),
            'timestamp' => microtime(true),
            'data' => $data,
        ];

        file_put_contents($topicFile, json_encode($event) . "\n", FILE_APPEND | LOCK_EX);

        echo 'Event published';
    }

    private function getTopicFile(string $topic): string
    {
        return $this->topicsDir . '/' . sha1($topic) . '.txt';
    }
}
