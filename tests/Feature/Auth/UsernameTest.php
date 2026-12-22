<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UsernameTest extends TestCase
{
    use RefreshDatabase;

    private function login(string $login, string $password = 'password'): void
    {
        $this->post(route('login.store'), ['email' => $login, 'password' => $password]);
    }

    /** @param array<string, string|null> $data */
    private function register(array $data)
    {
        return $this->post(route('register.store'), [
            'name' => 'Budi',
            'email' => 'budi@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            ...$data,
        ]);
    }

    public function test_user_can_log_in_with_username_in_any_case(): void
    {
        $user = User::factory()->create(['username' => 'budi.s']);

        $this->login('Budi.S');

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_or_unknown_username_is_rejected(): void
    {
        User::factory()->create(['username' => 'budi']);

        $this->login('budi', 'salah');
        $this->assertGuest();

        $this->login('siapa');
        $this->assertGuest();
    }

    public function test_two_factor_still_applies_to_username_login(): void
    {
        $user = User::factory()->withTwoFactor()->create(['username' => 'budi']);

        $this->login('budi');

        $this->assertGuest();
        $this->assertSame($user->id, session('login.id'));
    }

    public function test_username_is_optional_and_stored_in_lowercase_on_registration(): void
    {
        $this->register(['username' => 'Budi_01'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'budi@example.com', 'username' => 'budi_01']);

        auth()->logout();

        $this->register(['email' => 'lain@example.com', 'username' => ''])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'lain@example.com', 'username' => null]);
    }

    #[DataProvider('invalidUsernames')]
    public function test_invalid_or_taken_usernames_are_rejected(string $username): void
    {
        User::factory()->create(['username' => 'terpakai']);

        $this->register(['username' => $username])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    /** @return array<string, array{string}> */
    public static function invalidUsernames(): array
    {
        return [
            'sudah dipakai, beda huruf besar' => ['Terpakai'],
            'berbentuk email' => ['a@b.com'],
            'berisi spasi' => ['budi santoso'],
            'terlalu pendek' => ['ab'],
            'terlalu panjang' => [str_repeat('a', 31)],
        ];
    }

    public function test_username_can_be_set_kept_and_cleared_from_profile(): void
    {
        $user = User::factory()->create();
        $update = fn (?string $username) => $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'username' => $username,
        ])->assertSessionHasNoErrors();

        $update('Budi');
        $this->assertSame('budi', $user->refresh()->username);

        $update('budi');
        $this->assertSame('budi', $user->refresh()->username);

        $update('');
        $this->assertNull($user->refresh()->username);
    }
}
