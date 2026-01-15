<?php

class EventMessageFormatter
{
    public static function format(Event $event): string {
        $message = '';
        if ($event->type) {
            $message .= "event: $event->type\n";
        }
        $message .= "id: $event->id\n";
        $message .= "data: $event->data\n\n";

        return $message;
    }
}
