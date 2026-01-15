<?php

namespace ChannelManager;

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
}
