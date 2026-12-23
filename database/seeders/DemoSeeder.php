<?php

namespace Database\Seeders;

use App\Actions\DeleteAccount;
use App\Enums\ActivityLevel;
use App\Enums\Formula;
use App\Enums\GoalType;
use App\Enums\TargetSource;
use App\Guidance\Macros;
use App\Guidance\StartingTarget;
use App\Models\Exercise;
use App\Models\FoodEntry;
use App\Models\LiftSet;
use App\Models\Measurement;
use App\Models\User;
use App\Models\WeighIn;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Invented people for local use: one per goal and one tracking only, with five weeks of logs up to yesterday.
 *
 * Everyone's password is "password". Running it again replaces them, so that their history is up to date.
 */
class DemoSeeder extends Seeder
{
    private const int DAYS = 35;

    /** Added to the weight of seven days in a row. It sums to zero, so weekly averages follow the trend exactly. */
    private const array DAILY_SWING_KG = [0.3, -0.2, 0.1, -0.4, 0.2, 0.1, -0.1];

    /** How much of the target was eaten on seven days in a row. */
    private const array EATEN = [1.0, 0.97, 1.03, 0.98, 1.05, 1.0, 0.96];

    /** Each meal's share of the day. */
    private const array MEALS = ['Oats and yoghurt' => 0.3, 'Chicken and rice' => 0.4, 'Salmon and potatoes' => 0.3];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo people are for local use only.');
        }

        DB::transaction(function (): void {
            // Losing 0.2% a week, slower than a cut aims for: a check-in suggests less.
            $this->person('cut', 'Casey Cut', GoalType::Cut, Formula::Male, 180, 88, weeklyPercent: -0.2, weeklyLift: 0.0, weeklyWaistCm: -0.2);
            // Gaining 0.1% a week, slower than a bulk aims for: a check-in suggests more.
            $this->person('bulk', 'Blake Bulk', GoalType::Bulk, Formula::Male, 178, 72, weeklyPercent: 0.1, weeklyLift: 0.01, weeklyWaistCm: 0.0);
            // The other three are on track: a check-in keeps the target.
            $this->person('recomp', 'Riley Recomp', GoalType::Recomp, Formula::Female, 168, 70, weeklyPercent: 0.0, weeklyLift: 0.015, weeklyWaistCm: -0.6);
            $this->person('maintenance', 'Morgan Maintenance', GoalType::Maintenance, Formula::Female, 165, 62, weeklyPercent: 0.0, weeklyLift: 0.0, weeklyWaistCm: 0.0);
            $this->person('strength', 'Sam Strength', GoalType::Strength, Formula::Male, 183, 90, weeklyPercent: 0.15, weeklyLift: 0.015, weeklyWaistCm: 0.1);
            $this->person('tracking', 'Taylor Tracking', null, Formula::Female, 170, 66, weeklyPercent: 0.0, weeklyLift: 0.0, weeklyWaistCm: 0.0);
        });
    }

    /**
     * Replace one person, with logs that change by the same amount each week.
     *
     * @param  GoalType|null  $goal  null for someone tracking only
     * @param  float  $weeklyLift  how much stronger they get each week, as a share
     */
    private function person(
        string $key,
        string $name,
        ?GoalType $goal,
        Formula $formula,
        float $heightCm,
        float $startKg,
        float $weeklyPercent,
        float $weeklyLift,
        float $weeklyWaistCm,
    ): void {
        $email = "demo.{$key}@example.com";
        $before = User::query()->where('email', $email)->first();

        if ($before !== null) {
            app(DeleteAccount::class)->handle($before);
        }

        $user = User::factory()->create(['name' => $name, 'email' => $email]);

        $profile = $user->profile()->create([
            'date_of_birth' => '1992-06-15',
            'height_cm' => $heightCm,
            'formula' => $formula,
            'activity_level' => ActivityLevel::Light,
            'timezone' => 'UTC',
            'tracking_only' => $goal === null,
        ]);

        $start = $profile->today()->subDays(self::DAYS);
        $target = StartingTarget::for($goal ?? GoalType::Maintenance, $profile->bodyFigures($startKg));

        if ($goal !== null) {
            $user->goals()->create([
                'type' => $goal,
                'started_on' => $start,
                'starting_weight_kg' => $startKg,
            ])->targets()->create([
                'calories' => $target->macros->calories(),
                'protein' => $target->macros->protein,
                'carbs' => $target->macros->carbs,
                'fat' => $target->macros->fat,
                'effective_on' => $start,
                'source' => TargetSource::Start,
                'workings' => $target->workings(),
            ]);
        }

        $this->weighIns($user, $start, $startKg, $weeklyPercent);
        $this->food($user, $start, $target->macros);
        $this->lifts($user, $start, $startKg, $weeklyLift);
        $this->measurements($user, $start, $heightCm * 0.48, $weeklyWaistCm);
    }

    private function weighIns(User $user, CarbonImmutable $start, float $startKg, float $weeklyPercent): void
    {
        WeighIn::query()->insert(array_map(fn (int $day): array => $this->row($user, $start->addDays($day), [
            'weight_kg' => round($startKg * (1 + $weeklyPercent / 100 * $day / 7) + self::DAILY_SWING_KG[$day % 7], 2),
        ]), range(0, self::DAYS - 1)));
    }

    private function food(User $user, CarbonImmutable $start, Macros $target): void
    {
        $rows = [];

        foreach (range(0, self::DAYS - 1) as $day) {
            foreach (self::MEALS as $name => $share) {
                $eaten = $share * self::EATEN[$day % 7];
                $rows[] = $this->row($user, $start->addDays($day), [
                    'name' => $name,
                    'calories' => round($target->calories() * $eaten, 1),
                    'protein' => round($target->protein * $eaten, 1),
                    'carbs' => round($target->carbs * $eaten, 1),
                    'fat' => round($target->fat * $eaten, 1),
                    'is_estimate' => false,
                ]);
            }
        }

        FoodEntry::query()->insert($rows);
    }

    /**
     * Three sets of each key lift every week, on different days.
     */
    private function lifts(User $user, CarbonImmutable $start, float $startKg, float $weeklyLift): void
    {
        $rows = [];

        foreach ([['Bench Press', 0.8, 1], ['Squat', 1.1, 3], ['Deadlift', 1.4, 5]] as [$name, $shareOfWeight, $weekday]) {
            $exercise = Exercise::query()->whereNull('user_id')->where('name', $name)->firstOrFail();
            $user->keyLifts()->attach($exercise);

            foreach (range(0, intdiv(self::DAYS, 7) - 1) as $week) {
                $date = $start->addWeeks($week)->addDays($weekday);

                foreach (range(1, 3) as $set) {
                    $rows[] = $this->row($user, $date, [
                        'exercise_id' => $exercise->id,
                        'weight_kg' => round($startKg * $shareOfWeight * (1 + $weeklyLift * $week), 1),
                        'reps' => 5,
                        'rpe' => 7 + $set / 2,
                    ]);
                }
            }
        }

        LiftSet::query()->insert($rows);
    }

    private function measurements(User $user, CarbonImmutable $start, float $waistCm, float $weeklyWaistCm): void
    {
        Measurement::query()->insert(array_map(fn (int $week): array => $this->row($user, $start->addWeeks($week)->addDays(2), [
            'waist_cm' => round($waistCm + $weeklyWaistCm * $week, 1),
        ]), range(0, intdiv(self::DAYS, 7) - 1)));
    }

    /**
     * A log row for one bulk insert, which skips the models' own dates and timestamps.
     *
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function row(User $user, CarbonImmutable $date, array $values): array
    {
        return ['user_id' => $user->id, 'date' => $date->toDateString(), ...$values, 'created_at' => now(), 'updated_at' => now()];
    }
}
