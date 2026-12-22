<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ActivityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-10 12:00', 'Asia/Jakarta'));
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
            'title' => 'Lari 5K',
            'description' => null,
            'activity_date' => '2027-01-15',
            'activity_time' => '19:00',
            'icon' => 'footprints',
            'is_highlight' => true,
            ...$overrides,
        ];
    }

    public function test_can_create_update_and_delete(): void
    {
        $this->post('/activities', $this->payload())->assertSessionHasNoErrors();
        $activity = $this->user->activities()->sole();
        $this->assertTrue($activity->is_highlight);
        $this->assertSame('19:00', $activity->activity_time);

        $this->put("/activities/$activity->id", $this->payload(['title' => 'Lari 10K', 'activity_time' => null]));
        $this->assertDatabaseHas('activities', ['title' => 'Lari 10K', 'activity_time' => null]);

        $this->delete("/activities/$activity->id");
        $this->assertDatabaseCount('activities', 0);
    }

    public function test_validates_input(): void
    {
        $this->post('/activities', $this->payload(['title' => '', 'activity_date' => 'besok', 'activity_time' => '25:00']))
            ->assertSessionHasErrors(['title', 'activity_date', 'activity_time']);
    }

    public function test_toggle_sets_and_clears_completed_at(): void
    {
        $activity = Activity::factory()->for($this->user)->create();

        $this->post("/activities/$activity->id/toggle");
        $this->assertNotNull($activity->fresh()->completed_at);
        $this->post("/activities/$activity->id/toggle", ['done' => true]);
        $this->assertNotNull($activity->fresh()->completed_at);
        $this->post("/activities/$activity->id/toggle");
        $this->assertNull($activity->fresh()->completed_at);
    }

    public function test_index_groups_by_status(): void
    {
        $make = fn (string $title, string $date, bool $done = false) => Activity::factory()->for($this->user)
            ->create(['title' => $title, 'activity_date' => $date, 'completed_at' => $done ? now() : null]);
        $make('nanti', '2027-02-01');
        $make('hari ini', '2027-01-10');
        $make('lewat', '2027-01-09');
        $make('selesai lama', '2026-12-01', true);
        $make('selesai baru', '2027-01-03', true);

        $this->get('/activities')->assertInertia(fn (Assert $page) => $page
            ->where('overdue.0.title', 'lewat')->has('overdue', 1)
            ->where('upcoming.0.title', 'hari ini')->where('upcoming.1.title', 'nanti')
            ->where('done.0.title', 'selesai baru')->where('done.1.title', 'selesai lama'));

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('activities', 1)->where('activities.0.title', 'hari ini'));
    }

    public function test_other_users_activities_are_forbidden(): void
    {
        $activity = Activity::factory()->create();

        $this->put("/activities/$activity->id", $this->payload())->assertForbidden();
        $this->post("/activities/$activity->id/toggle")->assertForbidden();
        $this->delete("/activities/$activity->id")->assertForbidden();
    }
}
