<?php

namespace Hibira\FilamentSupport;

use RuntimeException;
use Throwable;

/** A Live Chat API call that failed, with the API's error code. */
class LiveChatException extends RuntimeException
{
    public function __construct(string $message, public readonly int $status, public readonly string $errorCode, ?Throwable $previous = null)
    {
        parent::__construct($message, $status, $previous);
    }

    /** The workspace's plan doesn't include the API (402 plan_required). */
    public function needsUpgrade(): bool
    {
        return $this->errorCode === 'plan_required';
    }
}
