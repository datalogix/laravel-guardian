<?php

namespace Datalogix\Guardian\Tests\Concerns;

use Closure;
use Datalogix\Guardian\Actions\ForgotPassword;
use Datalogix\Guardian\Guardian;
use Datalogix\Guardian\Testing\Fixtures\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Notification;

/**
 * For tests of the links of queued e-mails, which a queue worker builds.
 */
trait RendersQueuedNotifications
{
    /**
     * Renders like a queue worker: in a new application, with the context the job carried.
     */
    protected function renderedByAQueueWorker(object $notification, object $notifiable, ?array $context): Request
    {
        $payload = serialize($notification);

        // Nothing static survives into a new process.
        ResetPassword::createUrlUsing(null);
        VerifyEmail::createUrlUsing(null);
        $this->refreshApplication();

        Context::hydrate($context);

        return Request::create(unserialize($payload)->toMail($notifiable)->actionUrl);
    }

    protected function queuedFrom(string $fortress, Closure $send, string $notificationClass): array
    {
        Notification::fake();
        Guardian::setCurrentFortress(Guardian::getFortress($fortress));

        $notifiable = $send();

        $sent = Notification::sent($notifiable, $notificationClass)->first();
        $this->assertNotNull($sent, "No [{$notificationClass}] was sent.");

        return [$sent, $notifiable, Context::dehydrate()];
    }

    protected function resetLinkQueuedFrom(string $fortress): array
    {
        return $this->queuedFrom($fortress, function (): User {
            $user = $this->createUser();
            app(ForgotPassword::class)(['identifier' => $user->email]);

            return $user;
        }, ResetPassword::class);
    }
}
