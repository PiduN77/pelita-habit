<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InviteCodeTest extends TestCase
{
    use RefreshDatabase;

    private function register(?string $code = null): TestResponse
    {
        return $this->post(route('register.store'), [
            'name' => 'Teman',
            'email' => 'teman@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'invite_code' => $code,
        ]);
    }

    public function test_code_is_required_when_set(): void
    {
        config(['pelita.registration_code' => 'api-unggun']);

        $this->register()->assertSessionHasErrors('invite_code');
        $this->register('salah')->assertSessionHasErrors('invite_code');
        $this->assertGuest();

        $this->register(' api-unggun ')->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_wrong_codes_are_rate_limited(): void
    {
        config(['pelita.registration_code' => 'api-unggun']);

        for ($i = 0; $i < 5; $i++) {
            $this->register('salah');
        }

        $this->register('api-unggun')->assertSessionHasErrors('invite_code');
        $this->assertGuest();
    }

    public function test_registration_is_closed_in_production_without_a_code(): void
    {
        $this->app['env'] = 'production';

        $this->get(route('register'))->assertInertia(fn (Assert $page) => $page->where('open', false));
        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page->where('canRegister', false));
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->register()->assertForbidden();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_invite_link_fills_the_code(): void
    {
        config(['pelita.registration_code' => 'api-unggun']);

        $this->get('/register?kode=api-unggun')->assertInertia(fn (Assert $page) => $page
            ->where('codeRequired', true)
            ->where('code', 'api-unggun'));
    }
}
