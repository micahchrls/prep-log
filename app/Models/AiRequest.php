<?php

namespace App\Models;

use App\Enums\AiRequestKind;
use App\Enums\AiRequestStatus;
use Carbon\CarbonImmutable;
use Database\Factories\AiRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One request to Anthropic and what it cost. It holds no text, and outlives the person's account.
 *
 * @property int $id
 * @property int|null $user_id null once the account is deleted
 * @property AiRequestKind $kind
 * @property string $model
 * @property int|null $input_tokens null while the usage is unknown
 * @property int|null $output_tokens
 * @property int $cost_microdollars millionths of a dollar: the worst case until the usage is known
 * @property AiRequestStatus $status
 * @property CarbonImmutable $created_at
 */
#[Fillable(['kind', 'model', 'input_tokens', 'output_tokens', 'cost_microdollars', 'status'])]
class AiRequest extends Model
{
    /** @use HasFactory<AiRequestFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => AiRequestKind::class,
            'status' => AiRequestStatus::class,
            'created_at' => 'immutable_datetime',
        ];
    }
}
