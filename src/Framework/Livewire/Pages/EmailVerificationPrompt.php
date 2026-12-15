<?php

namespace Datalogix\Guardian\Framework\Livewire\Pages;

use Datalogix\Guardian\Actions\SendVerificationEmail;
use Datalogix\Guardian\Exceptions\EmailVerificationException;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Support\Routing\Redirector;
use Illuminate\Database\Eloquent\Model;

class EmailVerificationPrompt extends Page
{
    protected function getTitle(): ?string
    {
        return __('Verify your email');
    }

    /**
     * @return void
     */
    public function mount()
    {
        if (Guardian::hasVerifiedEmail(Guardian::user())) {
            Redirector::redirectIntended();
        }
    }

    /**
     * @return mixed
     */
    public function submit()
    {
        $user = Guardian::user();

        // Verified meanwhile, like in another tab: nothing left to send.
        if (Guardian::hasVerifiedEmail($user)) {
            return Redirector::redirectIntended();
        }

        try {
            $wasSent = $user instanceof Model && app(SendVerificationEmail::class)($user);
        } catch (EmailVerificationException $exception) {
            return Guardian::getEmailVerificationPromptFeature()->makeResponse(['wasSent' => false, 'retryAfterSeconds' => $exception->seconds]);
        }

        return Guardian::getEmailVerificationPromptFeature()->makeResponse(['wasSent' => $wasSent]);
    }
}
