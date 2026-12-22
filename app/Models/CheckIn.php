<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\CheckInResult;
use App\Guidance\Macros;
use Carbon\CarbonImmutable;
use Database\Factories\CheckInFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A judged check-in. It keeps the figures it used, so later changes to the logs don't alter it.
 *
 * @property int $id
 * @property int $goal_id
 * @property CarbonImmutable $date
 * @property CheckInResult $result
 * @property array<string, mixed> $figures
 * @property list<string> $reasons
 * @property int|null $calories the suggested target, like the three below
 * @property int|null $protein
 * @property int|null $carbs
 * @property int|null $fat
 */
#[Fillable(['date', 'result', 'figures', 'reasons', 'calories', 'protein', 'carbs', 'fat'])]
class CheckIn extends Model
{
    /** @use HasFactory<CheckInFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Goal, $this>
     */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /**
     * The suggested target, or null when the result suggests none.
     */
    public function suggestion(): ?Macros
    {
        return $this->protein === null || $this->carbs === null || $this->fat === null
            ? null
            : new Macros($this->protein, $this->carbs, $this->fat);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
            'result' => CheckInResult::class,
            'figures' => 'array',
            'reasons' => 'array',
        ];
    }
}
