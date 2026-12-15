<?php

namespace Datalogix\Guardian\Contracts;

use Datalogix\Guardian\Fortress;

/**
 * An enum of account events some of which change the security of the account: those are told to the user, like by
 * e-mail. All methods other than `isSecurityEvent()` and `label()` (the default `describe()`) only matter for those
 * cases.
 */
interface SecurityEventType extends AccountEventType
{
    public function isSecurityEvent(): bool;

    /**
     * What happened, in a few words: the subject of an e-mail. Must not call `describe()`, whose default is the label:
     * a case left out of both would recurse forever.
     */
    public function label(): string;

    /**
     * What happened, told to the user. May run in a queued notification: no fortress, request or session.
     *
     * @param  array<string, mixed>  $details  What it was recorded with, joined by `time`, `ip` and `device`.
     * @return array<int, string>
     */
    public function lines(array $details = []): array;

    /**
     * Whether whatever tells the user, like the notifications plugin, tells it unless told otherwise.
     */
    public function isNotifiedByDefault(): bool;

    /**
     * Done to the user by the application, like logging out everywhere, not by someone who may have taken the account:
     * no advice and no `action()` follow.
     */
    public function isCausedByApplication(): bool;

    /**
     * Whether resetting the password takes the account back, when the user did not do it.
     */
    public function isRecoverableByPasswordReset(): bool;

    /**
     * The button of the e-mail: in place of resetting the password, or, when resetting would not help, next to
     * asking to contact you. Not shown for an event caused by the application. Read when it is sent, in the request.
     *
     * @param  array<string, mixed>  $details
     * @return array{label: string, url: string}|null
     */
    public function action(array $details, Fortress $fortress): ?array;
}
