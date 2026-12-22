<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class FinishSetup
{
    /**
     * Save the profile, with the weight as today's weigh-in. Does nothing when set-up is already finished.
     *
     * @param  array<string, mixed>  $details
     */
    public function handle(User $user, array $details, float $weightKg): void
    {
        DB::transaction(function () use ($user, $details, $weightKg): void {
            $profile = $user->profile()->createOrFirst([], $details);

            if ($profile->wasRecentlyCreated) {
                $user->weighIns()->create(['date' => $profile->today(), 'weight_kg' => $weightKg]);
            }
        });
    }
}
