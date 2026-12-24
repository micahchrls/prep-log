<?php

namespace App\Coach;

use App\Enums\AiRequestKind;
use App\Enums\AiRequestStatus;
use App\Enums\CoachAccess;
use App\Enums\MuscleGroup;
use App\Models\PhotoReview;
use App\Models\ProgressPhoto;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Files\Base64Image;
use Laravel\Ai\ObjectSchema;
use Laravel\Ai\Responses\Data\FinishReason;
use Throwable;

/**
 * Sends a person's photos to Claude once, and saves what it says about them.
 *
 * @phpstan-import-type Result from PhotoReview
 */
class ReviewPhotos
{
    public const int MAX_PHOTOS = 6;

    private const int TIMEOUT_SECONDS = 120;

    public function __construct(private AiBudget $budget) {}

    /**
     * @param  list<string>  $photoIds
     *
     * @throws CoachUnavailable
     * @throws NoPhotoReview
     */
    public function handle(User $user, array $photoIds): PhotoReview
    {
        abort_if($user->profile->tracking_only, 403);
        CoachAccess::forPhotoReview($user)->ensureReady(__('Turn on photo reviews first.'));

        $photos = $this->chosen($user, $photoIds);
        $result = $this->validated($this->ask($user, $photos), $photos);

        return $this->save($user, $photos, $result);
    }

    /**
     * The person's own photos, the earliest date first: of one date, or of two in the same poses.
     *
     * @param  list<string>  $photoIds
     * @return Collection<int, ProgressPhoto>
     */
    private function chosen(User $user, array $photoIds): Collection
    {
        $photos = $user->progressPhotos()->findMany($photoIds)->sortBy([
            fn (ProgressPhoto $a, ProgressPhoto $b): int => $a->date <=> $b->date,
            fn (ProgressPhoto $a, ProgressPhoto $b): int => $a->pose->order() <=> $b->pose->order(),
        ])->values();

        if ($photos->count() !== count($photoIds)) {
            throw new CoachUnavailable(__('Some of these photos are gone. Reload the page and choose again.'));
        }

        $posesByDate = $photos->groupBy(fn (ProgressPhoto $photo): string => $photo->date->toDateString())
            ->map(fn (Collection $photos): array => $photos->pluck('pose')->all());

        if ($posesByDate->count() > 2 || $posesByDate->first() !== $posesByDate->last()) {
            throw new CoachUnavailable(__('Choose photos of one date, or of two dates in the same poses.'));
        }

        return $photos;
    }

    /**
     * @param  Collection<int, ProgressPhoto>  $photos
     * @return array<string, mixed>
     */
    private function ask(User $user, Collection $photos): array
    {
        $agent = new PhotoReviewAgent;
        // Read before anything is reserved, because a missing file ends it here.
        $images = $photos->map($this->image(...))->all();
        $text = $photos->map(fn (ProgressPhoto $photo, int $index): string => sprintf(
            'Image %d: %s, %s', $index + 1, Str::lower($photo->pose->label()), $photo->date->toDateString(),
        ))->implode("\n");
        $schema = (new ObjectSchema($agent->schema(new JsonSchemaTypeFactory)))->toSchema();

        $request = $this->budget->reserve(
            $user,
            AiRequestKind::PhotoReview,
            $agent->instructions().json_encode($schema).$text,
            PhotoReviewAgent::MAX_TOKENS,
            $photos->sum(fn (ProgressPhoto $photo): int => AiBudget::imageTokens($photo->width, $photo->height)),
        );

        // PHP's own limit, often 30 seconds, can count the time spent waiting for the answer.
        set_time_limit(self::TIMEOUT_SECONDS + 30);

        try {
            $response = $agent->prompt($text, $images, Lab::Anthropic, config()->string('coach.model'), self::TIMEOUT_SECONDS);
        } catch (Throwable $exception) {
            report($exception);
            $this->budget->settle($request, null, AiRequestStatus::Failed);

            throw new CoachUnavailable(__('No review came back. Your photos are still here, so you can try again.'));
        }

        $finish = $response->steps->last()?->finishReason;
        $this->budget->settle($request, $response->usage, $finish === FinishReason::Stop ? AiRequestStatus::Completed : AiRequestStatus::Failed);

        return match ($finish) {
            FinishReason::Stop => $response->structured,
            FinishReason::ContentFilter => throw new NoPhotoReview,
            default => throw new CoachUnavailable(__('The review couldn\'t be finished. Try again, perhaps with fewer photos.')),
        };
    }

    private function image(ProgressPhoto $photo): Base64Image
    {
        $bytes = Storage::get($photo->path);

        if (blank($bytes)) {
            throw new CoachUnavailable(__('One of these photos can\'t be opened. Leave it out and try again.'));
        }

        return new Base64Image(base64_encode($bytes), 'image/jpeg');
    }

    /**
     * Check what Claude answered. A review is all right or not saved at all.
     *
     * @param  array<string, mixed>  $answer
     * @param  Collection<int, ProgressPhoto>  $photos
     * @return Result
     */
    private function validated(array $answer, Collection $photos): array
    {
        if (($answer['can_review'] ?? null) === false) {
            throw new NoPhotoReview;
        }

        $comparesDates = $photos->unique('date')->count() === 2;
        $groups = ['present', 'array', 'list'];
        $sentences = ['present', 'array', 'list', 'max:4'];
        $sentence = ['required', 'string', 'max:300'];

        $validator = Validator::make([...$answer, ...$comparesDates ? [] : ['changes' => []]], [
            'can_review' => ['required', 'accepted'],
            'body_fat_low' => ['bail', 'required', 'integer', 'min:3'],
            'body_fat_high' => ['bail', 'required', 'integer', 'max:60', function (string $field, mixed $high, Closure $fail) use ($answer): void {
                if ($high - (int) ($answer['body_fat_low'] ?? 0) < 3) {
                    $fail('The range is too narrow.');
                }
            }],
            'stronger' => $groups,
            'stronger.*' => ['required', 'distinct', Rule::enum(MuscleGroup::class)],
            'less_developed' => $groups,
            'less_developed.*' => ['required', 'distinct', Rule::enum(MuscleGroup::class), Rule::notIn(array_filter((array) ($answer['stronger'] ?? []), is_string(...)))],
            'changes' => [...$sentences, ...$comparesDates ? ['min:1'] : []],
            'changes.*' => $sentence,
            'hard_to_compare' => $sentences,
            'hard_to_compare.*' => $sentence,
        ]);

        if ($validator->fails()) {
            throw new CoachUnavailable(__('The review had parts that can\'t be right, so it wasn\'t saved. Try again.'));
        }

        $valid = $validator->validated();

        return [
            'body_fat_low' => (int) $valid['body_fat_low'],
            'body_fat_high' => (int) $valid['body_fat_high'],
            'stronger' => $valid['stronger'],
            'less_developed' => $valid['less_developed'],
            'changes' => $valid['changes'],
            'hard_to_compare' => $valid['hard_to_compare'],
        ];
    }

    /**
     * Save it, unless a photo was deleted or the person started tracking only while it was made.
     *
     * @param  Collection<int, ProgressPhoto>  $photos
     * @param  Result  $result
     */
    private function save(User $user, Collection $photos, array $result): PhotoReview
    {
        return DB::transaction(function () use ($user, $photos, $result): PhotoReview {
            $user->lockForChange();

            if ($user->profile?->tracking_only !== false || $user->progressPhotos()->whereKey($photos->modelKeys())->count() !== $photos->count()) {
                throw new CoachUnavailable(__('Something changed while the review was made, so it wasn\'t saved.'));
            }

            $review = $user->photoReviews()->create(['result' => $result]);
            $review->photos()->attach($photos->modelKeys());

            return $review;
        });
    }
}
