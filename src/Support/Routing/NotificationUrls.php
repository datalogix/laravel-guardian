<?php

namespace Datalogix\Guardian\Support\Routing;

use Closure;
use Datalogix\Guardian\Fortress;
use Datalogix\Guardian\Guardian;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * The links of Laravel's e-mails to reset the password and verify the e-mail, to the pages of a fortress.
 */
class NotificationUrls
{
    /**
     * Registered globally: queued e-mails render their links in a queue worker. One the application set is kept.
     *
     * @param  array<string, Fortress>  $fortresses
     */
    public static function register(array $fortresses): void
    {
        $fortresses = collect($fortresses);

        if (ResetPassword::$createUrlCallback === null
            && $fortresses->contains(fn (Fortress $fortress): bool => $fortress->getResetPasswordFeature()->isEnabled())) {
            ResetPassword::createUrlUsing(fn (mixed $notifiable, string $token): ?string => static::resolveFortressFor(
                $notifiable,
                fn (Fortress $fortress): bool => $fortress->getResetPasswordFeature()->isEnabled(),
            )->getResetPasswordUrl($token, $notifiable));
        }

        if (VerifyEmail::$createUrlCallback === null
            && $fortresses->contains(fn (Fortress $fortress): bool => $fortress->getVerifyEmailFeature()->isEnabled())) {
            VerifyEmail::createUrlUsing(fn (mixed $notifiable): ?string => static::resolveFortressFor(
                $notifiable,
                fn (Fortress $fortress): bool => $fortress->getVerifyEmailFeature()->isEnabled(),
            )->getVerifyEmailUrl($notifiable));
        }
    }

    /**
     * The fortress sending the e-mail when it has the page and lets the user in; or else the first with the page
     * that lets the user in, as the e-mail may come from elsewhere, like Laravel's own to a new user. When none lets
     * the user in, the sending fortress when it has the page, or else the first with it.
     *
     * @param  Closure(Fortress): bool  $hasPage
     */
    protected static function resolveFortressFor(mixed $notifiable, Closure $hasPage): Fortress
    {
        $current = Guardian::getCurrentOrDefaultFortress();
        // A user of another model, like a customer e-mailed from the fortress of the admins, is not one it lets in.
        $letsIn = fn (Fortress $fortress): bool => match (true) {
            $notifiable instanceof Model && $notifiable instanceof Authenticatable => $fortress->hasUser($notifiable),
            $notifiable instanceof Authenticatable => $fortress->canAccess($notifiable),
            default => true,
        };

        // Like an admin creating a customer: the fortress sending it may have the page, but not let the user in.
        if ($hasPage($current) && $letsIn($current)) {
            return $current;
        }

        $fortresses = array_filter(Guardian::getFortresses(), $hasPage);

        return Arr::first($fortresses, $letsIn) ?? ($hasPage($current) ? $current : Arr::first($fortresses));
    }
}
