<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->warn('Akun demo tidak dibuat di production (password-nya publik).');

            return;
        }

        $user = User::updateOrCreate(
            ['email' => 'demo@habit.test'],
            ['name' => 'Demo', 'username' => 'demo', 'password' => 'password'],
        );
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->habits()->delete();
        $user->activities()->delete();

        $today = today_for($user);
        $start = $today->subDays(90)->toDateString();
        mt_srand(2027);

        $habits = [
            [['name' => 'Baca buku', 'icon' => 'book-open', 'frequency_type' => 'daily'], 85],
            [['name' => 'Minum 2L air', 'icon' => 'droplets', 'frequency_type' => 'daily'], 65],
            [['name' => 'Gym', 'icon' => 'dumbbell', 'frequency_type' => 'weekly', 'target_per_week' => 3], 45],
        ];

        foreach ($habits as $order => [$attributes, $chance]) {
            $habit = $user->habits()->create([...$attributes, 'start_date' => $start, 'sort_order' => $order]);
            $logs = [];

            for ($i = 90; $i >= 1; $i--) {
                if (mt_rand(1, 100) <= $chance) {
                    $logs[] = ['log_date' => $today->subDays($i)->toDateString()];
                }
            }

            $habit->logs()->createMany($logs);
        }

        $user->activities()->createMany([
            ['title' => 'Lari 5K pertama', 'icon' => 'footprints', 'activity_date' => $today->toDateString(), 'activity_time' => '19:00', 'is_highlight' => true],
            ['title' => 'Ujian EJU', 'icon' => 'file-text', 'activity_date' => $today->addDays(20)->toDateString(), 'is_highlight' => true],
            ['title' => 'Servis motor', 'icon' => 'pin', 'activity_date' => $today->subDays(3)->toDateString()],
            ['title' => 'Selesai kursus Laravel', 'icon' => 'laptop', 'activity_date' => $today->subDays(15)->toDateString(), 'is_highlight' => true, 'completed_at' => now()->subDays(15)],
            ['title' => 'Ulang tahun teman', 'icon' => 'cake', 'activity_date' => $today->subDays(40)->toDateString(), 'completed_at' => now()->subDays(40)],
        ]);
    }
}
