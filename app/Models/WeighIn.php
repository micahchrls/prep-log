<?php

namespace App\Models;

use App\Casts\DateOnly;
use Carbon\CarbonImmutable;
use Database\Factories\WeighInFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property CarbonImmutable $date
 * @property float $weight_kg
 */
#[Fillable(['date', 'weight_kg'])]
class WeighIn extends Model
{
    /** @use HasFactory<WeighInFactory> */
    use HasFactory;

    public const int MIN_KG = 30;

    public const int MAX_KG = 300;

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
            'weight_kg' => 'float',
        ];
    }
}
