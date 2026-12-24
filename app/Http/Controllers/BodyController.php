<?php

namespace App\Http\Controllers;

use App\Enums\BodyPart;
use App\Enums\MeasurementSite;
use App\Models\BodyOverview;
use App\Models\Measurement;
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
            ...$part === BodyPart::Overview ? ['overview' => BodyOverview::for($user)] : [],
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
}
