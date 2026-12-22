<?php

namespace App\Models;

use App\Guidance\BodyFigures;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Profile|null $profile
 * @property-read Goal|null $activeGoal
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * The person's body details, missing until they finish set-up.
     *
     * @return HasOne<Profile, $this>
     */
    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    /**
     * @return HasMany<WeighIn, $this>
     */
    public function weighIns(): HasMany
    {
        return $this->hasMany(WeighIn::class);
    }

    /**
     * @return HasMany<FoodEntry, $this>
     */
    public function foodEntries(): HasMany
    {
        return $this->hasMany(FoodEntry::class);
    }

    /**
     * @return HasMany<Goal, $this>
     */
    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    /**
     * The goal without an end date. The database allows only one.
     *
     * @return HasOne<Goal, $this>
     */
    public function activeGoal(): HasOne
    {
        return $this->hasOne(Goal::class)->whereNull('ended_on');
    }

    /**
     * What the person's targets are worked out from today, or null without any weigh-in.
     *
     * The weight is the 7-day average, or the latest weigh-in when the last seven days have none.
     */
    public function bodyFigures(): ?BodyFigures
    {
        $today = $this->profile->today();
        $weightKg = $this->weighIns()->where('date', '>', $today->subDays(7)->toDateString())->avg('weight_kg')
            ?? $this->weighIns()->latest('date')->first()?->weight_kg;

        return $weightKg === null ? null : new BodyFigures(
            $this->profile->formula,
            $this->profile->activity_level,
            $this->profile->height_cm,
            (int) $this->profile->date_of_birth->diffInYears($today),
            (float) $weightKg,
        );
    }
}
