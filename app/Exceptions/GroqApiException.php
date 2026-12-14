<?php

namespace App\Exceptions;

use Exception;
use Throwable;

/**
 * A call to Groq failed after its retries. Deliberately not one of the
 * *GenerationException types: those mean "this one item went wrong, try the
 * next", while most Groq failures will repeat for every item. Commands ask
 * shouldStopRun() instead of burning through their whole list.
 */
class GroqApiException extends Exception
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly ?string $errorCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /** Wrong key, retired model, unsupported parameter: only a change in .env fixes it. */
    public function isConfigurationProblem(): bool
    {
        return in_array($this->status, [401, 403, 404], true)
            || ($this->status === 400 && str_starts_with((string) $this->errorCode, 'model_'));
    }

    public function isRateLimited(): bool
    {
        return $this->status === 429;
    }

    /** No status means the connection itself failed — the next item would too. */
    public function shouldStopRun(): bool
    {
        return $this->status === null
            || $this->status >= 500
            || $this->isConfigurationProblem()
            || $this->isRateLimited();
    }
}
