<?php

namespace EventRecordDriver;

use Config;
use RuntimeException;

readonly class FileEventRecordDriver implements EventRecordDriverInterface
{
    public function __construct(
        private string $topicsDir,
        private Config $config,
    ) {
        if (!is_dir($topicsDir)) {
            mkdir($topicsDir, 0755, true);
        }
    }

    public function addEventRecord(string $topic, string $record): void
    {
        $topicFile = $this->getTopicFile($topic);

        $handle = fopen($topicFile, 'c+');

        if ($handle === false) {
            throw new RuntimeException("Can't open file $topicFile");
        }

        if (!flock($handle, LOCK_EX)) {
            fclose($handle);

            throw new RuntimeException("Can't lock file $topicFile");
        }

        $content = stream_get_contents($handle);

        $data = $content ? explode("\n", trim($content)) : [];

        $data[] = $record;

        if (count($data) > $this->config->size) {
            $data = array_slice($data, -$this->config->size);
        }

        ftruncate($handle, 0);
        rewind($handle);
        fwrite($handle, implode("\n", $data) . "\n");

        flock($handle, LOCK_UN);
        fclose($handle);
    }

    public function getEventRecords(string $topic): array
    {
        $topicFile = $this->getTopicFile($topic);

        if (!file_exists($topicFile)) {
            return [];
        }

        $content = file($topicFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        if ($content === false) {
            throw new RuntimeException("Can't read file $topicFile");
        }

        return $content;
    }

    private function getTopicFile(string $topic): string
    {
        return $this->topicsDir . '/' . sha1($topic) . '.txt';
    }
}
