<?php

namespace EventRecordDriver;

use Config;
use PDO;
use RuntimeException;

class SqliteEventRecordDriver implements EventRecordDriverInterface
{
    private PDO $pdo;

    public function __construct(
        string $dbPath,
        private readonly Config $config,
    ) {
        $dir = dirname($dbPath);

        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $this->pdo = new PDO("sqlite:$dbPath");
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->initDatabase();
    }

    public function addEventRecord(string $topic, string $record): void
    {
        $topicHash = sha1($topic);

        // Добавляем запись
        $stmt = $this->pdo->prepare('INSERT INTO events (topic, record) VALUES (?, ?)');
        $stmt->execute([$topicHash, $record]);

        // Удаляем старые записи, оставляем только последние N
        $stmt = $this->pdo->prepare('
            DELETE FROM events 
            WHERE topic = ? 
            AND id NOT IN (
                SELECT id FROM events 
                WHERE topic = ? 
                ORDER BY id DESC 
                LIMIT ?
            )
        ');
        $stmt->execute([$topicHash, $topicHash, $this->config->size]);
    }

    public function getEventRecords(string $topic): array
    {
        $topicHash = sha1($topic);

        $stmt = $this->pdo->prepare('
            SELECT record 
            FROM events 
            WHERE topic = ? 
            ORDER BY id ASC
        ');
        $stmt->execute([$topicHash]);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    private function initDatabase(): void
    {
        $this->pdo->exec('
            CREATE TABLE IF NOT EXISTS events (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                topic TEXT NOT NULL,
                record TEXT NOT NULL,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ');

        $this->pdo->exec('
            CREATE INDEX IF NOT EXISTS idx_topic 
            ON events(topic)
        ');

        $this->pdo->exec('
            CREATE INDEX IF NOT EXISTS idx_topic_id 
            ON events(topic, id)
        ');
    }
}
