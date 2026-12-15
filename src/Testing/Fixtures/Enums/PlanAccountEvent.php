<?php

namespace Datalogix\Guardian\Testing\Fixtures\Enums;

use Datalogix\Guardian\Contracts\SecurityEventType;
use Datalogix\Guardian\Enums\Concerns\HasSecurityEventDefaults;
use Datalogix\Guardian\Fortress;

/**
 * A plugin's events, one per combination the plugins handle: PlanChanged is kept and sent by default; InvoiceIssued
 * is a security event neither kept nor sent; PaymentFailed is a failure and not a security event, with no lines or
 * action.
 */
enum PlanAccountEvent: string implements SecurityEventType
{
    use HasSecurityEventDefaults;

    case PlanChanged = 'plan_changed';

    case PaymentFailed = 'payment_failed';

    case InvoiceIssued = 'invoice_issued';

    public function describe(array $details = []): string
    {
        return match ($this) {
            self::PlanChanged => 'Plan changed to '.($details['plan'] ?? 'another plan'),
            self::PaymentFailed => 'Payment failed',
            self::InvoiceIssued => $this->label(),
        };
    }

    public function isFailure(): bool
    {
        return $this === self::PaymentFailed;
    }

    public function isKeptByDefault(): bool
    {
        return $this === self::PlanChanged;
    }

    public function isSecurityEvent(): bool
    {
        return $this !== self::PaymentFailed;
    }

    public function label(): string
    {
        return match ($this) {
            self::PlanChanged => 'Your plan was changed',
            self::PaymentFailed => 'Payment failed',
            self::InvoiceIssued => 'A new invoice was issued',
        };
    }

    public function lines(array $details = []): array
    {
        return match ($this) {
            self::PlanChanged => ['Your plan is now '.($details['plan'] ?? 'another plan').'.'],
            self::InvoiceIssued => ['A new invoice was issued for your account.'],
            self::PaymentFailed => [],
        };
    }

    public function isNotifiedByDefault(): bool
    {
        return $this === self::PlanChanged;
    }

    public function isRecoverableByPasswordReset(): bool
    {
        return true;
    }

    public function action(array $details, Fortress $fortress): ?array
    {
        return $this->isSecurityEvent() ? ['label' => 'See your plan', 'url' => 'https://example.com/plan'] : null;
    }
}
