<?php

namespace App\Models;

use App\Enums\MuscleGroup;
use Database\Factories\ExerciseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Something a person can log sets of. A starter exercise has no owner and is there for everyone.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $name
 * @property bool $is_bodyweight
 * @property MuscleGroup|null $main_group null for a person's own exercise until they choose one
 * @property list<string>|null $helping_groups only starter exercises have them
 */
#[Fillable(['name', 'is_bodyweight', 'main_group'])]
class Exercise extends Model
{
    /** @use HasFactory<ExerciseFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The groups that work along with the main one.
     *
     * @return list<MuscleGroup>
     */
    public function helpingGroups(): array
    {
        return array_map(MuscleGroup::from(...), $this->helping_groups ?? []);
    }

    public function trains(MuscleGroup $group): bool
    {
        return $this->main_group === $group || in_array($group, $this->helpingGroups(), true);
    }

    /**
     * Starter exercises and the person's own.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function availableTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('user_id')->orWhere('user_id', $user->id));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_bodyweight' => 'boolean',
            'main_group' => MuscleGroup::class,
            'helping_groups' => 'array',
        ];
    }
}
