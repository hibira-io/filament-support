<?php

namespace Hibira\FilamentSupport;

use Hibira\Laravel\Hibira;
use Throwable;

/**
 * Tells the panel's inbox over Hibira Realtime that a conversation changed.
 *
 * A failed send is reported but never fails the request: the inbox reads
 * Live Chat again on reconnect and every few seconds without a connection.
 */
class Realtime
{
    public function __construct(protected Hibira $hibira) {}

    /** @param  array<string, mixed>  $data */
    public function trigger(string $channel, string $event, array $data): void
    {
        try {
            $this->hibira->realtime()->trigger($channel, $event, $data);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
