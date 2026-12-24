<?php

namespace App\Enums;

use App\Coach\CoachUnavailable;
use App\Models\User;
use Carbon\CarbonImmutable;

/** Whether a person can use the coach or photo reviews. Every feature checks this before it sends anything. */
enum CoachAccess: string
{
    case NotSetUp = 'not_set_up';
    case NeedsConsent = 'needs_consent';
    case Ready = 'ready';

    public static function for(User $user): self
    {
        return self::with($user->profile?->coach_consented_at);
    }

    /** Photos have a consent of their own. */
    public static function forPhotoReview(User $user): self
    {
        return self::with($user->profile?->photo_review_consented_at);
    }

    private static function with(?CarbonImmutable $consentedAt): self
    {
        return match (true) {
            blank(config('ai.providers.anthropic.key')) => self::NotSetUp,
            $consentedAt === null => self::NeedsConsent,
            default => self::Ready,
        };
    }

    /**
     * @param  string|null  $askForConsent  what to say without consent, when it isn't about the coach
     *
     * @throws CoachUnavailable
     */
    public function ensureReady(?string $askForConsent = null): void
    {
        match ($this) {
            self::NotSetUp => throw new CoachUnavailable(__('The coach isn\'t set up here.')),
            self::NeedsConsent => throw new CoachUnavailable($askForConsent ?? __('Turn on the coach first, on the Coach screen.')),
            self::Ready => null,
        };
    }
}
