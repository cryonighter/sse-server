<?php

namespace ChannelManager;

use Event;
use Swoole\Coroutine\Channel;

class SwooleChannelManager
{
    private array $channels = [];

    public function create(string $topic, int $size): Channel
    {
        $channel = new Channel($size);

        if (!isset($this->channels[$topic])) {
            $this->channels[$topic] = [];
        }

        $this->channels[$topic][spl_object_id($channel)] = $channel;

        return $channel;
    }

    /**
     * @return Channel[]
     */
    public function getByTopic(string $topic): array
    {
        return $this->channels[$topic] ?? [];
    }

    public function delete(string $topic, Channel $channel): void
    {
        unset($this->channels[$topic][spl_object_id($channel)]);

        if (empty($this->channels[$topic])) {
            unset($this->channels[$topic]);
        }

        $channel->close();
    }

    public function pushToTopic(mixed $topic, Event $event): void
    {
        foreach ($this->getByTopic($topic) as $channel) {
            if (!$channel->push($event, 0)) {
                error_log('Failed to push event to channel: ' . $channel->errCode);

                $channel->close();
            }
        }
    }
}
