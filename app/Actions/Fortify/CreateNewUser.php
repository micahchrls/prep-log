<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        Validator::make($input, [
            'name' => $this->nameRules(),
            'email' => [...$this->emailRules(), $this->invited(...)],
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }

    /**
     * Fail unless the email is on the owner's allowed list.
     */
    private function invited(string $attribute, mixed $value, Closure $fail): void
    {
        $allowed = array_map(
            fn (string $email): string => Str::lower(trim($email)),
            explode(',', (string) config('auth.registration_allowed_emails')),
        );

        if (! is_string($value) || ! in_array(Str::lower($value), $allowed, true)) {
            $fail(__('Prep Log is invite-only, and this email address is not on the list.'));
        }
    }
}
