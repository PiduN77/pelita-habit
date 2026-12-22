<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Models\User;
use App\Services\ReminderService;
use App\Services\WebPushService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReminderTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'MIGHAgEAMBMGByqGSM49AgEGCCqGSM49AwEHBG0wawIBAQQgYmYmSD/ZoziS+zfK/AB14PjmlPyID4Xsen1P78HJpCqhRANCAATQmHcn2E2jdZKGNFXTvrB9Lgpigb7ioCvV6/ry9xsjm58wXAdtE2j6qBsPXSr6Oybl9ZVp6zCWIb8rTyIwD9/i';

    private const ENDPOINT = 'https://fcm.googleapis.com/fcm/send/abc';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        config(['pelita.vapid_private_key' => self::KEY, 'app.url' => 'https://pelita.test']);
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
        $this->at('2027-01-13 10:00');
    }

    private function at(string $time): void
    {
        Carbon::setTestNow(Carbon::parse($time, 'Asia/Jakarta'));
    }

    private function enable(string $time = '20:00'): void
    {
        $this->put(route('reminder.update'), ['time' => $time, 'endpoint' => self::ENDPOINT])->assertSessionHasNoErrors();
    }

    public function test_reminds_once_a_day_in_the_users_timezone(): void
    {
        Http::fake(['*' => Http::response('', 201)]);
        Habit::factory()->for($this->user)->create(['start_date' => '2027-01-01']);
        $this->enable();

        $this->at('2027-01-13 19:59');
        $this->artisan('reminders:send');
        Http::assertNothingSent();

        $this->at('2027-01-13 20:01');
        $this->artisan('reminders:send');
        $this->artisan('reminders:send');
        Http::assertSentCount(1);

        $this->at('2027-01-14 20:00');
        $this->artisan('reminders:send');
        Http::assertSentCount(2);
    }

    public function test_stays_quiet_when_everything_is_done(): void
    {
        Http::fake();
        Habit::factory()->for($this->user)->loggedOn(['2027-01-13'])->create(['start_date' => '2027-01-01']);
        $this->enable();

        $this->at('2027-01-13 20:00');
        $this->artisan('reminders:send');
        Http::assertNothingSent();
    }

    public function test_a_time_that_has_passed_starts_tomorrow(): void
    {
        Http::fake();
        Habit::factory()->for($this->user)->create(['start_date' => '2027-01-01']);
        $this->enable('09:00');

        $this->artisan('reminders:send');
        Http::assertNothingSent();
    }

    /** @return array<string, array{string, bool}> */
    public static function weekDays(): array
    {
        return [
            'Rabu, masih longgar' => ['2027-01-13', false],
            'Jumat, tinggal tiga hari' => ['2027-01-15', true],
            'Minggu, sudah tidak terkejar' => ['2027-01-17', true],
        ];
    }

    #[DataProvider('weekDays')]
    public function test_weekly_habits_only_count_when_time_is_short(string $day, bool $expected): void
    {
        Habit::factory()->for($this->user)->weekly()->create(['start_date' => '2027-01-01', 'target_per_week' => 3]);
        $this->at("$day 12:00");

        $this->assertSame($expected, app(ReminderService::class)->hasUnfinished($this->user));
    }

    public function test_request_is_signed_with_the_public_key(): void
    {
        Http::fake(['*' => Http::response('', 201)]);
        $this->enable();
        $this->post(route('reminder.test'))->assertSessionHas('success');

        Http::assertSent(function (Request $request) {
            preg_match('/^vapid t=([^.]+)\.([^.]+)\.([^,]+), k=(.+)$/', $request->header('Authorization')[0], $part);
            $decode = fn (string $value) => base64_decode(strtr($value, '-_', '+/'));
            $claims = json_decode($decode($part[2]), true);
            $integer = function (string $bytes) {
                $bytes = ltrim($bytes, "\0");
                $bytes = ord($bytes[0]) > 127 ? "\0$bytes" : $bytes;

                return "\x02".chr(strlen($bytes)).$bytes;
            };
            [$r, $s] = str_split($decode($part[3]), 32);
            $body = $integer($r).$integer($s);
            $header = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
            $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode($header.$decode($part[4])), 64, "\n").'-----END PUBLIC KEY-----';

            $this->assertSame('https://fcm.googleapis.com', $claims['aud']);
            $this->assertSame('https://pelita.test', $claims['sub']);
            $this->assertSame(1, openssl_verify("$part[1].$part[2]", "\x30".chr(strlen($body)).$body, $pem, OPENSSL_ALGO_SHA256));

            return $request->url() === self::ENDPOINT && $request->body() === '';
        });
    }

    public function test_expired_subscriptions_are_removed(): void
    {
        Http::fake(['*' => Http::response('', 410)]);
        $this->enable();

        $this->post(route('reminder.test'))->assertSessionHasErrors('time');
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_only_known_push_services_are_accepted(): void
    {
        foreach (['http://fcm.googleapis.com/x', 'https://127.0.0.1/x', 'https://evil.test/fcm.googleapis.com', 'https://fcm.googleapis.com.evil.test/x', 'https://fcm.googleapis.com:8080/x'] as $endpoint) {
            $this->put(route('reminder.update'), ['time' => '20:00', 'endpoint' => $endpoint])->assertSessionHasErrors('endpoint');
        }

        $this->assertTrue(WebPushService::allows('https://web.push.apple.com/abc'));
        $this->assertTrue(WebPushService::allows('https://updates.push.services.mozilla.com/wpush/v2/abc'));
        $this->assertDatabaseCount('push_subscriptions', 0);
    }

    public function test_turning_it_off_removes_every_device(): void
    {
        $this->enable();
        $this->delete(route('reminder.destroy'));

        $this->assertNull($this->user->fresh()->reminder_time);
        $this->assertDatabaseCount('push_subscriptions', 0);
    }
}
