<?php

namespace Datalogix\Guardian\Http\Responses;

use Datalogix\Guardian\Support\Status;
use Illuminate\Contracts\Support\Responsable;
use Symfony\Component\HttpFoundation\Response;

class EmailVerificationPromptResponse implements Responsable
{
    public function __construct(
        protected bool $wasSent,
        protected ?int $retryAfterSeconds = null,
    ) {}

    /**
     * `null` stays on the prompt, with a status saying whether the link was sent, or how long to wait for another.
     */
    public function toResponse($request): ?Response
    {
        if ($this->retryAfterSeconds !== null) {
            $seconds = max(1, $this->retryAfterSeconds);

            // Pluralized here: the adapter translates with `__()`, which leaves an already translated line as it is.
            Status::flash(trans_choice('Too many attempts. Please try again in :seconds second.|Too many attempts. Please try again in :seconds seconds.', $seconds, ['seconds' => $seconds]), 'danger');

            return null;
        }

        $this->wasSent
            ? Status::flash('Verification link sent!', 'success')
            : Status::flash('Failed to send verification link. Please try again later.', 'danger');

        return null;
    }
}
