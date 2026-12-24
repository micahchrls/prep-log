<?php

namespace App\Http\Controllers;

use App\Enums\BodyPart;
use App\Enums\CoachAccess;
use App\Enums\MeasurementSite;
use App\Enums\PhotoPose;
use App\Models\BodyOverview;
use App\Models\Measurement;
use App\Models\PhotoReview;
use App\Models\ProgressPhoto;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

class BodyController extends Controller
{
    /**
     * Show the Body screen.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $trackingOnly = $user->profile->tracking_only;
        $chosen = $request->query('part');
        $part = (is_string($chosen) ? BodyPart::tryFrom($chosen) : null) ?? BodyPart::default($trackingOnly);
        abort_unless(in_array($part, BodyPart::availableTo($trackingOnly), true), 403);

        $records = $user->measurements()->orderBy('date')->get();

        return Inertia::render('body', [
            'part' => $part,
            'parts' => BodyPart::availableTo($trackingOnly),
            ...match ($part) {
                BodyPart::Overview => ['overview' => BodyOverview::for($user)],
                BodyPart::Photos => [
                    'photos' => $this->photos($user),
                    'poses' => PhotoPose::options(),
                    ...$trackingOnly ? [] : ['review' => $this->review($user)],
                ],
                BodyPart::Measurements => [],
            },
            'today' => $user->profile->today()->toDateString(),
            'trends' => array_values(array_filter(array_map(
                fn (MeasurementSite $site): ?array => $this->trend($site, $records),
                MeasurementSite::cases(),
            ))),
            'measurements' => $records->reverse()->values()->map(fn (Measurement $record): array => [
                'id' => $record->id,
                'date' => $record->date->toDateString(),
                'waist' => $record->waist_cm,
                'chest' => $record->chest_cm,
                'arm' => $record->arm_cm,
                'thigh' => $record->thigh_cm,
            ]),
        ]);
    }

    /**
     * How one measurement changed, or null when it was never taken. The change is missing until there are two.
     *
     * @param  Collection<int, Measurement>  $records  oldest first
     * @return array{site: string, latest: float, change: float|null, points: list<array{date: string, cm: float}>}|null
     */
    private function trend(MeasurementSite $site, Collection $records): ?array
    {
        $points = [];

        foreach ($records as $record) {
            $cm = $record->getAttribute($site->field());

            if ($cm !== null) {
                $points[] = ['date' => $record->date->toDateString(), 'cm' => (float) $cm];
            }
        }

        if ($points === []) {
            return null;
        }

        $latest = $points[count($points) - 1]['cm'];

        return [
            'site' => $site->value,
            'latest' => $latest,
            'change' => count($points) === 1 ? null : round($latest - $points[0]['cm'], 1),
            'points' => $points,
        ];
    }

    /**
     * The newest date first, and each date in the order of the poses.
     *
     * @return list<array{id: string, date: string, pose: PhotoPose, width: int, height: int}>
     */
    private function photos(User $user): array
    {
        return array_values($user->progressPhotos()->get()
            ->sortBy([
                fn (ProgressPhoto $a, ProgressPhoto $b): int => $b->date <=> $a->date,
                fn (ProgressPhoto $a, ProgressPhoto $b): int => $a->pose->order() <=> $b->pose->order(),
            ])
            ->map(fn (ProgressPhoto $photo): array => [
                'id' => $photo->id,
                'date' => $photo->date->toDateString(),
                'pose' => $photo->pose,
                'width' => $photo->width,
                'height' => $photo->height,
            ])
            ->all());
    }

    /**
     * Whether photos can be reviewed, and the saved reviews with the newest first.
     *
     * @return array<string, mixed>
     */
    private function review(User $user): array
    {
        return [
            'access' => CoachAccess::forPhotoReview($user),
            'hasConsented' => $user->profile->photo_review_consented_at !== null,
            'reviews' => array_values($user->photoReviews()->with('photos')->latest('id')->get()
                ->map(fn (PhotoReview $review): array => $review->shown())
                ->all()),
        ];
    }
}
