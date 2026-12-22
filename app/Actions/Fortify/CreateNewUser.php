<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\InviteService;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private InviteService $invites) {}

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        abort_unless($this->invites->open(), 403);
        $this->checkInvite($input['invite_code'] ?? null);

        if (is_string($input['username'] ?? null)) {
            $input['username'] = Str::lower($input['username']);
        }

        Validator::make($input, [
            ...$this->profileRules(),
            'password' => $this->passwordRules(),
        ])->validate();

        return User::create([
            'name' => $input['name'],
            'username' => $input['username'] ?? null,
            'email' => $input['email'],
            'password' => $input['password'],
        ]);
    }

    private function checkInvite(mixed $code): void
    {
        if (! $this->invites->codeRequired()) {
            return;
        }

        $key = 'invite:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['invite_code' => 'Terlalu banyak percobaan. Coba lagi sebentar lagi.']);
        }

        if (! is_string($code) || ! $this->invites->accepts($code)) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages(['invite_code' => 'Kode undangan salah.']);
        }
    }
}
