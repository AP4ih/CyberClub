<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoAccountsSeeder extends Seeder
{
    private const CLIENT_COUNT = 75;

    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Администратор CyberClub',
                'password' => Hash::make('admin'),
                'role' => 'admin',
            ]
        );

        $nickPrefixes = ['Неон', 'Лютый', 'Тихий', 'Быстрый', 'Сонный', 'Грозный', 'Космо', 'Пиксельный', 'Сахарный', 'Дикий', 'Лунный', 'Кибер', 'Хрустящий', 'Скрытный', 'Турбо'];
        $nickSuffixes = ['Енот', 'Ёж', 'Барсук', 'Кот', 'Пельмень'];

        for ($number = 1; $number <= self::CLIENT_COUNT; $number++) {
            $email = sprintf('cyber.demo.%03d@cyberclub.local', $number);
            $client = User::firstOrNew(['email' => $email]);
            if (!$client->exists) {
                $client->password = Hash::make(Str::random(48));
                $client->role = 'client';
            }
            $client->name = $nickPrefixes[($number - 1) % count($nickPrefixes)]
                . $nickSuffixes[intdiv($number - 1, count($nickPrefixes))];
            $client->save();
        }
    }
}
