<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\TargetSource;
use App\Guidance\Macros;
use Carbon\CarbonImmutable;
use Database\Factories\TargetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $goal_id
 * @property int $calories
 * @property int $protein
 * @property int $carbs
 * @property int $fat
 * @property CarbonImmutable $effective_on
 * @property TargetSource $source
 * @property array<string, mixed>|null $workings the figures it was worked out from, for a starting target
 */
#[Fillable(['calories', 'protein', 'carbs', 'fat', 'effective_on', 'source', 'workings'])]
class Target extends Model
{
    /** @use HasFactory<TargetFactory> */
    use HasFactory;

    public function macros(): Macros
    {
        return new Macros($this->protein, $this->carbs, $this->fat);
    }

    /**
     * @return BelongsTo<Goal, $this>
     */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'calories' => 'integer',
            'protein' => 'integer',
            'carbs' => 'integer',
            'fat' => 'integer',
            'effective_on' => DateOnly::class,
            'source' => TargetSource::class,
            'workings' => 'array',
        ];
    }
}
