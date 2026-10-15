<?php

namespace Datalogix\Guardian\Contracts;

use Datalogix\Guardian\Fortress;

/**
 * An enum of account events some of which change the security of the account: those are told to the user,
 * like by e-mail. The methods but `isSecurityEvent()` only matter for those cases.
 */
interface SecurityEventType extends AccountEventType
{
    public function isSecurityEvent(): bool;

    /**
     * What happened, in a few words: the subject of an e-mail.
     */
    public function label(): string;

    /**
     * What happened, told to the user.
     *
     * @param  array<string, mixed>  $details  What it was recorded with, joined by `time`, `ip` and `device`.
     * @return array<int, string>
     */
    public function lines(array $details = []): array;

    /**
     * Told unless a fortress says otherwise.
     */
    public function isSentByDefault(): bool;

    /**
     * Done to the user by the application, not something the user may not have done: no advice follows.
     */
    public function isCausedByTheApplication(): bool;

    /**
     * Whether resetting the password takes the account back, when the user did not do it.
     */
    public function isUndoneByResettingThePassword(): bool;

    /**
     * The button of the e-mail, in place of resetting the password. Read when it is sent, in the request.
     *
     * @param  array<string, mixed>  $details
     * @return array{label: string, url: string}|null
     */
    public function action(array $details, Fortress $fortress): ?array;
}
