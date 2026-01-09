<?php

readonly class EventStreamer
{
    public function __construct(private Config $config, private string $topicsDir)
    {
    }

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

        foreach ($this->getEventRecords($topic) as $record) {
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

    private function getEventRecords(string $topic): array
    {
        $topicFile = $this->getTopicFile($topic);

        // Если файла нет - значит просто еще никто не создавал эвенты и возвращать нечего
        if (!file_exists($topicFile)) {
            return [];
        }

        clearstatcache(true, $topicFile);

        $handle = fopen($topicFile, 'r+');

        if ($handle === false) {
            throw new RuntimeException("Can't open file $topicFile");
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);

            throw new RuntimeException("Can't lock file $topicFile");
        }

        $content = stream_get_contents($handle);
        $data = explode("\n", trim($content));

        if (count($data) > $this->config->size) {
            $data = array_slice($data, -$this->config->size);

            ftruncate($handle, 0);
            rewind($handle);
            fwrite($handle, implode("\n", $data) . "\n");
        }

        flock($handle, LOCK_UN);
        fclose($handle);

        return $data;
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

    private function getTopicFile(string $topic): string
    {
        return $this->topicsDir . '/' . sha1($topic) . '.txt';
    }
}
