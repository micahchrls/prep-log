<?php

namespace Tests\Support;

use App\Enums\GoalType;
use App\Models\FoodEntry;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use App\Models\WeighIn;

/** People with weeks of logs, for tests of what the screens make of them. */
class LoggedPerson
{
    /**
     * Someone 180 cm tall who has one average weight for each of the latest weeks, which end yesterday.
     *
     * @param  list<float>  $kgByWeek  latest week first
     * @param  int  $weighIns  how many each week has
     * @param  int|null  $eaten  calories on every one of those days
     * @param  array<string, mixed>  $profile
     */
    public static function byWeek(array $kgByWeek, int $weighIns = 7, ?int $eaten = null, array $profile = []): User
    {
        $user = User::factory()->has(Profile::factory()->state(['height_cm' => 180, ...$profile]))->create();
        $today = $user->profile->today();

        foreach ($kgByWeek as $week => $kg) {
            foreach (range(1, 7) as $day) {
                $date = $today->subDays($week * 7 + $day);

                if ($day <= $weighIns) {
                    WeighIn::factory()->for($user)->create(['date' => $date, 'weight_kg' => $kg]);
                }

                if ($eaten !== null) {
                    FoodEntry::factory()->for($user)->create(['date' => $date, 'calories' => $eaten, 'protein' => 150]);
                }
            }
        }

        return $user;
    }

    /** Start a goal some days ago, on 2,000 kcal. */
    public static function startGoal(User $user, GoalType $type = GoalType::Cut, int $daysAgo = 35, float $startingKg = 80): Goal
    {
        $startedOn = $user->profile->today()->subDays($daysAgo);
        $goal = Goal::factory()->for($user)->create(['type' => $type, 'started_on' => $startedOn, 'starting_weight_kg' => $startingKg]);
        Target::factory()->for($goal)->create(['effective_on' => $startedOn, 'calories' => 2000, 'protein' => 150, 'carbs' => 215, 'fat' => 60]);

        return $goal;
    }
}
