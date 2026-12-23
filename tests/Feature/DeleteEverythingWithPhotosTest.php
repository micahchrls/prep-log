<?php

use App\Actions\AddPhoto;
use App\Enums\PhotoPose;
use App\Models\AiRequest;
use App\Models\CheckIn;
use App\Models\CoachMessage;
use App\Models\Exercise;
use App\Models\Goal;
use App\Models\Profile;
use App\Models\Target;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\Support\PlaceholderPhoto;

/**
 * DeleteEverythingTest was written before progress photos and their reviews, and fails because their tables are empty
 * there. This is the same check with them.
 *
 * @return array<string, int>
 */
function rowsInEveryTable(): array
{
    return collect(Schema::getTableListing(schemaQualified: false))
        ->mapWithKeys(fn (string $table): array => [$table => DB::table($table)->count()])
        ->all();
}

it('leaves nothing of a deleted account, its photos included, but AI costs without a person', function () {
    Storage::fake(config('filesystems.default'));
    $before = rowsInEveryTable();

    $user = User::factory()->has(Profile::factory()->state(['coach_consented_at' => now()]))->create();
    $goal = Goal::factory()->for($user)->create();
    Target::factory()->for($goal)->create();
    CheckIn::factory()->for($goal)->create();
    $exercise = Exercise::factory()->for($user)->create();
    $user->keyLifts()->attach($exercise);
    $user->liftSets()->create(['date' => '2026-03-01', 'exercise_id' => $exercise->id, 'weight_kg' => 100, 'reps' => 5]);
    $user->weighIns()->create(['date' => '2026-03-01', 'weight_kg' => 80]);
    $user->foodEntries()->create(['date' => '2026-03-01', 'name' => 'Porridge', 'calories' => 300, 'protein' => 10, 'carbs' => 50, 'fat' => 6]);
    $user->measurements()->create(['date' => '2026-03-01', 'waist_cm' => 85]);
    CoachMessage::factory()->for($user)->create();
    AiRequest::factory()->for($user)->create();
    $photo = app(AddPhoto::class)->handle($user, '2026-03-01', PhotoPose::FrontRelaxed, PlaceholderPhoto::upload());
    $user->photoReviews()->create(['result' => []])->photos()->attach($photo);

    // Every table made for this app has a row now, so a new one can't be forgotten here.
    $unused = array_keys(array_filter(rowsInEveryTable(), fn (int $rows): bool => $rows === 0));
    expect($unused)->toEqualCanonicalizing([
        'cache', 'cache_locks', 'failed_jobs', 'job_batches', 'jobs', 'passkeys', 'password_reset_tokens', 'sessions',
    ]);

    $this->actingAs($user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();

    expect(rowsInEveryTable())->toBe([...$before, 'ai_requests' => 1])
        ->and(AiRequest::sole()->user_id)->toBeNull()
        ->and(Storage::allFiles())->toBe([]);
});
