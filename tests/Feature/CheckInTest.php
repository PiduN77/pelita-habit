<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CheckInTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Habit $habit;

    protected function setUp(): void
    {
        parent::setUp();

        // 9 Jan 18:00 UTC = 10 Jan 01:00 WIB.
        $this->travelTo(CarbonImmutable::parse('2027-01-09 18:00', 'UTC'));
        $this->user = User::factory()->create();
        $this->habit = Habit::factory()->for($this->user)->create(['start_date' => '2027-01-01']);
        $this->actingAs($this->user);
    }

    /** @param array<string, mixed> $data */
    private function toggle(array $data = [])
    {
        return $this->post(route('habits.toggle', $this->habit), $data);
    }

    public function test_toggle_creates_then_removes_log_on_users_local_date(): void
    {
        $this->toggle()->assertRedirect();
        $this->assertDatabaseHas('habit_logs', ['habit_id' => $this->habit->id, 'log_date' => '2027-01-10']);

        $this->toggle()->assertRedirect();
        $this->assertDatabaseCount('habit_logs', 0);
    }

    public function test_explicit_state_is_idempotent(): void
    {
        $this->toggle(['done' => true]);
        $this->toggle(['done' => true]);
        $this->assertDatabaseCount('habit_logs', 1);

        $this->toggle(['done' => false]);
        $this->toggle(['done' => false]);
        $this->assertDatabaseCount('habit_logs', 0);
    }

    public function test_backfill_is_limited_to_seven_days(): void
    {
        $this->toggle(['date' => '2027-01-03'])->assertSessionHasNoErrors();
        $this->toggle(['date' => '2027-01-02'])->assertSessionHasErrors('date');
        $this->toggle(['date' => '2027-01-11'])->assertSessionHasErrors('date');
        $this->toggle(['date' => 'kemarin'])->assertSessionHasErrors('date');
        $this->assertDatabaseCount('habit_logs', 1);
    }

    public function test_cannot_check_in_before_start_date_or_when_archived(): void
    {
        $this->habit->update(['start_date' => '2027-01-08']);
        $this->toggle(['date' => '2027-01-07'])->assertSessionHasErrors('date');

        $this->habit->update(['archived_at' => now()]);
        $this->toggle()->assertSessionHasErrors('date');
        $this->assertDatabaseCount('habit_logs', 0);
    }

    public function test_cannot_touch_another_users_habit(): void
    {
        $this->habit->logs()->create(['log_date' => '2027-01-10']);
        $this->actingAs(User::factory()->create());

        $this->toggle()->assertForbidden();
        $this->patch(route('habits.note', $this->habit), ['note' => 'x'])->assertForbidden();
        $this->assertDatabaseHas('habit_logs', ['habit_id' => $this->habit->id, 'note' => null]);
    }

    public function test_note_requires_an_existing_check_in(): void
    {
        $this->patch(route('habits.note', $this->habit), ['note' => 'Bab 3'])->assertNotFound();

        $this->toggle();
        $this->patch(route('habits.note', $this->habit), ['note' => 'Bab 3'])->assertRedirect();
        $this->assertDatabaseHas('habit_logs', ['note' => 'Bab 3']);
    }

    public function test_today_page_shows_status_streak_and_upcoming_habits(): void
    {
        $this->toggle();
        $this->toggle(['date' => '2027-01-09']);
        Habit::factory()->for($this->user)->create(['start_date' => '2027-02-01']);
        Habit::factory()->for($this->user)->create(['archived_at' => now()]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->component('Today')
            ->where('date', '2027-01-10')
            ->has('habits', 1)
            ->where('habits.0.done', true)
            ->where('habits.0.streak', 2)
            ->has('upcoming_habits', 1)
            ->has('week', 7)
            ->where('habits.0.days.6', true)
            ->where('week.6', ['date' => '2027-01-10', 'done' => 1, 'total' => 1]));
    }

    public function test_habit_page_lists_recent_check_ins_whose_note_can_be_written(): void
    {
        $this->habit->update(['start_date' => '2026-12-01']);
        $this->habit->logs()->createMany([
            ['log_date' => '2027-01-02', 'note' => 'terlalu lama'],
            ['log_date' => '2027-01-03', 'note' => 'Bab 1'],
            ['log_date' => '2027-01-10'],
        ]);

        $this->get(route('habits.show', $this->habit))->assertInertia(fn (Assert $page) => $page
            ->where('recent', [
                ['date' => '2027-01-10', 'note' => null],
                ['date' => '2027-01-03', 'note' => 'Bab 1'],
            ]));

        $this->patch(route('habits.note', $this->habit), ['date' => '2027-01-03', 'note' => 'Bab 2'])->assertRedirect();
        $this->assertDatabaseHas('habit_logs', ['log_date' => '2027-01-03', 'note' => 'Bab 2']);
    }

    public function test_today_page_rejects_dates_outside_window(): void
    {
        $this->get('/?date=2027-01-03')->assertOk();

        foreach (['2027-01-02', '2027-01-11', 'ngawur'] as $date) {
            $this->get("/?date=$date")->assertRedirect('/');
        }
    }

    public function test_habit_page_shows_whether_today_is_done(): void
    {
        $user = User::factory()->create();
        $habit = Habit::factory()->for($user)->create(['start_date' => today_for($user)->subDays(3)->toDateString()]);
        $this->actingAs($user);

        $this->get("/habits/{$habit->id}")->assertInertia(fn (Assert $page) => $page->where('doneToday', false));
        $this->post("/habits/{$habit->id}/toggle", ['done' => true]);
        $this->get("/habits/{$habit->id}")->assertInertia(fn (Assert $page) => $page->where('doneToday', true));
        $this->get('/stats')->assertInertia(fn (Assert $page) => $page
            ->where('summary.habits.0.dates', [today_for($user)->toDateString()]));
    }
}
