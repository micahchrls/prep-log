<?php

namespace App\Models;

use App\Enums\CoachRole;
use Database\Factories\CoachMessageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A question or an answer. They are saved in pairs, once the answer is complete.
 *
 * @property int $id
 * @property int $user_id
 * @property CoachRole $role
 * @property string $text
 */
#[Fillable(['role', 'text'])]
class CoachMessage extends Model
{
    /** @use HasFactory<CoachMessageFactory> */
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
        return ['role' => CoachRole::class];
    }
}
