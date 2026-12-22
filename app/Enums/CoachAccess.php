<?php

namespace App\Enums;

use App\Coach\CoachUnavailable;
use App\Models\User;

/** Whether a person can use the coach. Every coach feature checks this before it sends anything. */
enum CoachAccess: string
{
    case NotSetUp = 'not_set_up';
    case NeedsConsent = 'needs_consent';
    case Ready = 'ready';

    public static function for(User $user): self
    {
        return match (true) {
            blank(config('ai.providers.anthropic.key')) => self::NotSetUp,
            $user->profile?->coach_consented_at === null => self::NeedsConsent,
            default => self::Ready,
        };
    }

    /**
     * @throws CoachUnavailable
     */
    public function ensureReady(): void
    {
        match ($this) {
            self::NotSetUp => throw new CoachUnavailable(__('The coach isn\'t set up here.')),
            self::NeedsConsent => throw new CoachUnavailable(__('Turn on the coach first, on the Coach screen.')),
            self::Ready => null,
        };
    }
}
