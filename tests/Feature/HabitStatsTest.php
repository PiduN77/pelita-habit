<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\User;
use App\Services\HabitStatsService;
use App\Services\YearStatsService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class HabitStatsTest extends TestCase
{
    use RefreshDatabase;

    private HabitStatsService $stats;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stats = app(HabitStatsService::class);
    }

    private function todayIs(string $date): void
    {
        $this->travelTo(CarbonImmutable::parse("$date 12:00", 'Asia/Jakarta'));
    }

    /** @return list<string> */
    private function days(string $from, string $to): array
    {
        $days = [];

        for ($day = CarbonImmutable::parse($from); $day->toDateString() <= $to; $day = $day->addDay()) {
            $days[] = $day->toDateString();
        }

        return $days;
    }

    /**
     * @param  list<string>  $dates
     */
    #[DataProvider('dailyStreaks')]
    public function test_daily_current_streak(string $today, array $dates, int $expected): void
    {
        $this->todayIs($today);
        $habit = Habit::factory()->loggedOn($dates)->create();

        $this->assertSame($expected, $this->stats->currentStreak($habit));
    }

    /** @return array<string, array{string, list<string>, int}> */
    public static function dailyStreaks(): array
    {
        return [
            'docs: 7-10 dicentang' => ['2027-01-10', ['2027-01-07', '2027-01-08', '2027-01-09', '2027-01-10'], 4],
            'docs: hari ini belum' => ['2027-01-10', ['2027-01-07', '2027-01-08', '2027-01-09'], 3],
            'docs: kemarin dan hari ini kosong' => ['2027-01-10', ['2027-01-07', '2027-01-08'], 0],
            'tanpa log' => ['2027-01-10', [], 0],
            'hanya hari ini' => ['2027-01-10', ['2027-01-10'], 1],
            'melintasi tahun' => ['2027-01-02', ['2026-12-30', '2026-12-31', '2027-01-01', '2027-01-02'], 4],
            'melintasi bulan' => ['2027-03-01', ['2027-02-27', '2027-02-28', '2027-03-01'], 3],
            'tahun kabisat' => ['2028-03-01', ['2028-02-28', '2028-02-29', '2028-03-01'], 3],
            'lubang memutus streak' => ['2027-01-10', ['2027-01-07', '2027-01-09', '2027-01-10'], 2],
            'log tidak berurutan' => ['2027-01-10', ['2027-01-10', '2027-01-08', '2027-01-09'], 3],
            'log masa depan diabaikan' => ['2027-01-10', ['2027-01-10', '2027-01-11', '2027-01-12'], 1],
        ];
    }

    public function test_daily_longest_streak_across_new_year_and_per_year(): void
    {
        $this->todayIs('2027-01-20');
        $habit = Habit::factory()->loggedOn([
            ...$this->days('2026-12-28', '2027-01-03'),
            ...$this->days('2027-01-10', '2027-01-14'),
        ])->create();

        $this->assertSame(7, $this->stats->longestStreak($habit));
        $this->assertSame(5, $this->stats->longestStreak($habit, 2027));
        $this->assertSame(4, $this->stats->longestStreak($habit, 2026));
        $this->assertSame(0, $this->stats->currentStreak($habit));
    }

    public function test_today_follows_user_timezone_not_server(): void
    {
        // 31 Des 18:00 UTC = 1 Jan 01:00 di Jakarta.
        $this->travelTo(CarbonImmutable::parse('2026-12-31 18:00', 'UTC'));
        $logs = ['2026-12-30', '2026-12-31'];
        $jakarta = Habit::factory()->loggedOn($logs)->create();
        $utc = Habit::factory()->for(User::factory()->state(['timezone' => 'UTC']))->loggedOn($logs)->create();

        $this->assertSame('2027-01-01', today_for($jakarta->user)->toDateString());
        $this->assertSame('2026-12-31', today_for($utc->user)->toDateString());
        $this->assertSame(2, $this->stats->currentStreak($jakarta));

        $this->travelTo(CarbonImmutable::parse('2027-01-01 18:00', 'UTC'));
        $this->assertSame(0, $this->stats->currentStreak($jakarta));
        $this->assertSame(2, $this->stats->currentStreak($utc));
    }

    public function test_weekly_streak_ignores_unfinished_current_week(): void
    {
        // Rabu; minggu berjalan 18-24 Jan 2027.
        $this->todayIs('2027-01-20');
        $habit = Habit::factory()->weekly(3)->loggedOn([
            '2027-01-04', '2027-01-06', '2027-01-08',
            '2027-01-11', '2027-01-13', '2027-01-17',
            '2027-01-18', '2027-01-19',
        ])->create();

        $this->assertSame(2, $this->stats->currentStreak($habit));
        $this->assertSame(2, $this->stats->weekCount($habit, today_for($habit->user)));

        $habit->logs()->create(['log_date' => '2027-01-20']);
        $this->assertSame(3, $this->stats->currentStreak($habit->fresh()));
    }

    public function test_weekly_streak_breaks_on_failed_week(): void
    {
        $this->todayIs('2027-01-20');
        $habit = Habit::factory()->weekly(2)->loggedOn([
            '2026-12-21', '2026-12-22', '2026-12-28', '2027-01-01', '2027-01-04', '2027-01-05',
            '2027-01-11',
        ])->create();

        $this->assertSame(0, $this->stats->currentStreak($habit));
        // Minggu 21 Des, 28 Des (melintasi tahun), dan 4 Jan.
        $this->assertSame(3, $this->stats->longestStreak($habit));
        $this->assertSame(2, $this->stats->longestStreak($habit, 2027));
    }

    public function test_week_start_preference_changes_weekly_result(): void
    {
        $this->todayIs('2027-01-13');
        // Minggu 10 Jan dan Senin 11 Jan.
        $logs = ['2027-01-10', '2027-01-11'];
        $monday = Habit::factory()->weekly(2)->loggedOn($logs)->create();
        $sunday = Habit::factory()->weekly(2)->for(User::factory()->state(['week_starts_on' => 0]))->loggedOn($logs)->create();

        $this->assertSame(0, $this->stats->currentStreak($monday));
        $this->assertSame(1, $this->stats->currentStreak($sunday));
    }

    public function test_daily_completion_rate_counts_from_start_date_and_skips_open_day(): void
    {
        $this->todayIs('2027-01-10');
        $habit = Habit::factory()->loggedOn(['2027-01-06', '2027-01-07', '2027-01-08'])
            ->create(['start_date' => '2027-01-06']);

        $this->assertSame(75, $this->stats->completionRate($habit, 2027));

        $habit->logs()->create(['log_date' => '2027-01-10']);
        $this->assertSame(80, $this->stats->completionRate($habit->fresh(), 2027));
        $this->assertNull($this->stats->completionRate($habit, 2026));
    }

    public function test_completion_rate_is_null_before_anything_can_be_judged(): void
    {
        $this->todayIs('2027-01-01');

        $this->assertNull($this->stats->completionRate(Habit::factory()->create(['start_date' => '2027-01-01']), 2027));
        $this->assertNull($this->stats->completionRate(Habit::factory()->create(['start_date' => '2027-02-01']), 2027));
    }

    public function test_weekly_completion_rate_caps_target_in_partial_first_week(): void
    {
        // Mulai Jumat 1 Jan 2027 (sisa 3 hari), target 5x: minggu pertama butuh 3.
        $this->todayIs('2027-01-13');
        $habit = Habit::factory()->weekly(5)->loggedOn([
            '2027-01-01', '2027-01-02', '2027-01-03',
            '2027-01-04', '2027-01-05', '2027-01-06', '2027-01-07',
            '2027-01-11',
        ])->create(['start_date' => '2027-01-01']);

        $this->assertSame(87, $this->stats->completionRate($habit, 2027));
    }

    public function test_completion_rate_stops_at_archive_date(): void
    {
        $this->todayIs('2027-01-20');
        $habit = Habit::factory()->loggedOn($this->days('2027-01-01', '2027-01-05'))->create([
            'start_date' => '2027-01-01',
            'archived_at' => CarbonImmutable::parse('2027-01-05 20:00', 'Asia/Jakarta')->utc(),
        ]);

        $this->assertSame(100, $this->stats->completionRate($habit, 2027));
    }

    public function test_best_month(): void
    {
        $this->assertNull($this->stats->bestMonth([], 2027));
        $this->assertSame(
            ['month' => 3, 'count' => 2, 'days' => 31],
            $this->stats->bestMonth(['2027-01-01', '2027-03-01', '2027-03-02'], 2027),
        );
    }

    public function test_year_summary_combines_habits_archives_and_activities(): void
    {
        $this->todayIs('2027-01-05');
        $user = User::factory()->create();
        Habit::factory()->for($user)->loggedOn(['2027-01-01', '2027-01-02'])->create(['start_date' => '2027-01-01']);
        Habit::factory()->for($user)->loggedOn(['2027-01-02'])->create([
            'start_date' => '2027-01-02',
            'archived_at' => CarbonImmutable::parse('2027-01-03 12:00', 'Asia/Jakarta')->utc(),
        ]);
        Habit::factory()->loggedOn(['2027-01-02'])->create();
        $user->activities()->create(['title' => 'Lari 5K', 'activity_date' => '2027-01-02', 'completed_at' => now()]);
        $user->activities()->create(['title' => 'Belum', 'activity_date' => '2027-01-03']);

        $summary = app(YearStatsService::class)->summary($user, 2027);

        $this->assertSame(3, $summary['total']);
        $this->assertSame(['2027-01-01' => 1, '2027-01-02' => 2], (array) $summary['heatmap']['counts']);
        $this->assertSame(
            ['2027-01-01' => 1, '2027-01-02' => 2, '2027-01-03' => 2, '2027-01-04' => 1, '2027-01-05' => 1],
            (array) $summary['heatmap']['active'],
        );
        $this->assertSame(['2027-01-02'], array_keys((array) $summary['heatmap']['markers']));
        $this->assertSame(2, $summary['best_streak']['longest_streak']);
        $this->assertSame(1, app(YearStatsService::class)->activities($user, 2027)['done']);
    }
}
