<?php

readonly class Event implements JsonSerializable
{
    public function __construct(
        public string $id,
        public float $timestamp,
        public string $data,
    ) {
    }

    /**
     * @throws JsonException
     */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        if (!isset($data['id'], $data['timestamp'], $data['data'])) {
            throw new InvalidArgumentException('Invalid event data');
        }

        return new self(
            id: $data['id'],
            timestamp: $data['timestamp'],
            data: $data['data'],
        );
    }

    public function jsonSerialize(): array
    {
        return [
            'id' => $this->id,
            'timestamp' => $this->timestamp,
            'data' => $this->data,
        ];
    }

    /**
     * @throws JsonException
     */
    public function __toString(): string
    {
        return json_encode($this->jsonSerialize(), JSON_THROW_ON_ERROR);
    }
}
