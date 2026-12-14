<?php

namespace App\Exceptions;

use Exception;
use Throwable;

/** A call to OpenAI failed after its retries. The message says what to do about it. */
class OpenAiApiException extends Exception
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $errorCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /** Wrong key, no credit left, unavailable model or parameter: retrying can't help. */
    public function needsAttention(): bool
    {
        return in_array($this->status, [401, 403, 404], true)
            || in_array($this->errorCode, [
                'insufficient_quota', 'model_not_found',
                'unsupported_parameter', 'unknown_parameter', 'unsupported_value',
            ], true);
    }
}
