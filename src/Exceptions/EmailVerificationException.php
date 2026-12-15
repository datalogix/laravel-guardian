<?php

namespace Datalogix\Guardian\Exceptions;

class EmailVerificationException extends GuardianException
{
    public function __construct(string $message, public readonly int $seconds)
    {
        parent::__construct($message);
    }

    public static function rateLimited(int $seconds): self
    {
        return new self("The verification e-mail can be sent again in {$seconds} seconds.", $seconds);
    }
}
