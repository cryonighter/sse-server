<?php

namespace EventRecordDriver;

use Config;
use RuntimeException;

class FileEventRecordDriver implements EventRecordDriverInterface
{
    public function __construct(
        private readonly string $topicsDir,
        private readonly Config $config,
    ) {
        if (!is_dir($topicsDir)) {
            mkdir($topicsDir, 0755, true);
        }
    }

    function addEventRecord(string $topic, string $record): void
    {
        file_put_contents($this->getTopicFile($topic), "$record\n", FILE_APPEND | LOCK_EX);
    }

    function getEventRecords(string $topic): array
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

    private function getTopicFile(string $topic): string
    {
        return $this->topicsDir . '/' . sha1($topic) . '.txt';
    }
}
