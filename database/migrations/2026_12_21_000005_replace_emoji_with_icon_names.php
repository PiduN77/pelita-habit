<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const NAMES = [
        '📚' => 'book-open',
        '💧' => 'droplets',
        '🏋️' => 'dumbbell',
        '🧘' => 'brain',
        '🎸' => 'guitar',
        '✍️' => 'pen-line',
        '🛌' => 'bed',
        '🍎' => 'apple',
        '💻' => 'laptop',
        '🕌' => 'moon-star',
        '✅' => 'circle-check',
        '📌' => 'pin',
        '🏃' => 'footprints',
        '📝' => 'file-text',
        '🎂' => 'cake',
        '✈️' => 'plane',
        '🎤' => 'mic',
        '🏆' => 'trophy',
        '❤️' => 'heart',
    ];

    public function up(): void
    {
        foreach (['habits' => 'circle-check', 'activities' => 'pin'] as $table => $default) {
            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->string('icon', 32)->default($default)->change());

            // Collation MySQL menganggap semua emoji sama.
            foreach (DB::table($table)->get(['id', 'icon']) as $row) {
                if (preg_match('/^[a-z0-9-]+$/', $row->icon) !== 1) {
                    DB::table($table)->where('id', $row->id)->update(['icon' => self::NAMES[$row->icon] ?? $default]);
                }
            }
        }
    }

    public function down(): void
    {
        $emoji = array_flip(self::NAMES);

        foreach (['habits' => '✅', 'activities' => '📌'] as $table => $default) {
            foreach (DB::table($table)->get(['id', 'icon']) as $row) {
                DB::table($table)->where('id', $row->id)->update(['icon' => $emoji[$row->icon] ?? $default]);
            }

            Schema::table($table, fn (Blueprint $blueprint) => $blueprint->string('icon', 16)->default($default)->change());
        }
    }
};
