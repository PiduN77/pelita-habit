<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HabitCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Baca buku',
            'description' => null,
            'icon' => 'book-open',
            'frequency_type' => 'daily',
            'target_per_week' => 3,
            'start_date' => '2027-01-01',
            ...$overrides,
        ];
    }

    public function test_can_create_daily_and_weekly_habits(): void
    {
        $this->post('/habits', $this->payload())->assertRedirect('/habits');
        $this->post('/habits', $this->payload(['name' => 'Gym', 'frequency_type' => 'weekly']));

        $this->assertDatabaseHas('habits', ['name' => 'Baca buku', 'target_per_week' => null, 'user_id' => $this->user->id]);
        $this->assertDatabaseHas('habits', ['name' => 'Gym', 'target_per_week' => 3]);
    }

    public function test_validates_input(): void
    {
        $this->post('/habits', $this->payload([
            'name' => '',
            'icon' => '📚',
            'frequency_type' => 'weekly',
            'target_per_week' => 8,
            'start_date' => '01/01/2027',
        ]))->assertSessionHasErrors(['name', 'icon', 'target_per_week', 'start_date']);
    }

    public function test_can_update_archive_and_delete(): void
    {
        $habit = Habit::factory()->for($this->user)->weekly()->loggedOn(['2026-12-01'])->create();

        $this->put("/habits/$habit->id", $this->payload(['name' => 'Baru']))->assertRedirect("/habits/$habit->id");
        $this->assertDatabaseHas('habits', ['name' => 'Baru', 'frequency_type' => 'daily', 'target_per_week' => null]);

        $this->patch("/habits/$habit->id/archive");
        $this->assertNotNull($habit->fresh()->archived_at);
        $this->patch("/habits/$habit->id/archive");
        $this->assertNull($habit->fresh()->archived_at);

        $this->delete("/habits/$habit->id")->assertRedirect('/habits');
        $this->assertDatabaseCount('habits', 0);
        $this->assertDatabaseCount('habit_logs', 0);
    }

    public function test_can_reorder_only_own_habits(): void
    {
        [$a, $b] = Habit::factory()->count(2)->for($this->user)->create();
        $foreign = Habit::factory()->create();

        $this->post('/habits/reorder', ['ids' => [$b->id, $a->id]])->assertSessionHasNoErrors();
        $this->assertSame([$b->id, $a->id], $this->user->habits()->ordered()->pluck('id')->all());

        $this->post('/habits/reorder', ['ids' => [$foreign->id]])->assertSessionHasErrors('ids.0');
    }

    public function test_other_users_habits_are_forbidden(): void
    {
        $habit = Habit::factory()->create();

        $this->get("/habits/$habit->id")->assertForbidden();
        $this->get("/habits/$habit->id/edit")->assertForbidden();
        $this->put("/habits/$habit->id", $this->payload())->assertForbidden();
        $this->patch("/habits/$habit->id/archive")->assertForbidden();
        $this->delete("/habits/$habit->id")->assertForbidden();
        $this->get('/habits')->assertInertia(fn (Assert $page) => $page->has('active', 0)->has('archived', 0));
    }

    public function test_pages_render(): void
    {
        $habit = Habit::factory()->for($this->user)->loggedOn(['2026-12-01'])->create();
        $year = today_for($this->user)->year;

        foreach (['/', '/habits', '/habits/create', "/habits/$habit->id", "/habits/$habit->id?year=2026", "/habits/$habit->id/edit", '/activities', '/stats', '/stats?year=2020', "/review/$year"] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/review/'.($year + 1))->assertNotFound();
    }

    public function test_guests_are_redirected(): void
    {
        auth()->logout();

        foreach (['/', '/habits', '/activities', '/stats', '/review/2026'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_can_change_timezone_and_week_start(): void
    {
        $profile = ['name' => $this->user->name, 'email' => $this->user->email];

        $this->patch('/settings/profile', [...$profile, 'timezone' => 'Asia/Tokyo', 'week_starts_on' => 0])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $this->user->id, 'timezone' => 'Asia/Tokyo', 'week_starts_on' => 0]);

        $this->patch('/settings/profile', [...$profile, 'timezone' => 'Mars/Base'])->assertSessionHasErrors('timezone');
    }
}
