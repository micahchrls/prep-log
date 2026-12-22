<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class ChangeHealthAnswer
{
    /**
     * Save whether the person is tracking only. Becoming so ends their goal and keeps their logs.
     */
    public function handle(User $user, bool $trackingOnly): void
    {
        DB::transaction(function () use ($user, $trackingOnly): void {
            $user->lockForChange();
            $user->profile->update(['tracking_only' => $trackingOnly]);

            if ($trackingOnly) {
                $user->activeGoal()->first()?->expireSuggestion();
                $user->activeGoal()->update(['ended_on' => $user->profile->today()->toDateString()]);
            }
        });
    }
}
