<?php

namespace App\Models;

use App\Casts\DateOnly;
use Carbon\CarbonImmutable;
use Database\Factories\MeasurementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What a person measured on one date. At least one value is filled in.
 *
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $date
 * @property float|null $waist_cm
 * @property float|null $chest_cm
 * @property float|null $arm_cm
 * @property float|null $thigh_cm
 */
#[Fillable(['date', 'waist_cm', 'chest_cm', 'arm_cm', 'thigh_cm'])]
class Measurement extends Model
{
    /** @use HasFactory<MeasurementFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
            'waist_cm' => 'float',
            'chest_cm' => 'float',
            'arm_cm' => 'float',
            'thigh_cm' => 'float',
        ];
    }
}
