<?php

namespace Tests\Support;

use App\Actions\AddPhoto;
use App\Enums\PhotoPose;
use App\Models\Profile;
use App\Models\ProgressPhoto;
use App\Models\User;

/** People with photos and consent, and what Claude would answer about them. */
class PhotoReviewer
{
    /** @param  array<string, mixed>  $profile */
    public static function person(array $profile = []): User
    {
        return User::factory()
            ->has(Profile::factory()->state(['photo_review_consented_at' => now(), ...$profile]))
            ->create();
    }

    public static function photo(User $user, string $date = '2026-03-01', PhotoPose $pose = PhotoPose::FrontRelaxed): ProgressPhoto
    {
        return app(AddPhoto::class)->handle($user, $date, $pose, PlaceholderPhoto::upload());
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public static function answer(array $changes = []): array
    {
        return [
            'can_review' => true,
            'body_fat_low' => 15,
            'body_fat_high' => 20,
            'stronger' => ['shoulders', 'quads'],
            'less_developed' => ['calves'],
            'changes' => [],
            'hard_to_compare' => ['The light comes from the side.'],
            ...$changes,
        ];
    }
}
