<?php

namespace Database\Seeders;

use App\Models\Computer;
use App\Models\Tariff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@cyberclub.local'],
            ['name' => 'Администратор', 'password' => Hash::make('CyberClub123!'), 'role' => 'admin']
        );

        // Classes describe the equipment and comfort of a physical seat.
        $core = Tariff::updateOrCreate(['name' => 'CORE'], [
            'description' => 'Основной зал: Ryzen 5 5600, GeForce RTX 4060, 16 GB RAM и монитор Full HD 165 Hz. Для популярных онлайн-игр и комфортного гейминга.',
            'price_per_hour' => 150,
            'is_active' => true,
        ]);
        $pro = Tariff::updateOrCreate(['name' => 'PRO'], [
            'description' => 'Зона повышенной производительности: Ryzen 7 7700, GeForce RTX 4070, 32 GB RAM и быстрый монитор QHD 240 Hz.',
            'price_per_hour' => 220,
            'is_active' => true,
        ]);
        $vip = Tariff::updateOrCreate(['name' => 'VIP'], [
            'description' => 'Отдельная комфортная зона: Ryzen 7 7800X3D, GeForce RTX 4080 SUPER, 32 GB RAM, QHD 240 Hz, премиальное кресло и периферия.',
            'price_per_hour' => 300,
            'is_active' => true,
        ]);

        // Retain old historical tariff rows but remove the obsolete standalone option.
        Tariff::where('name', 'Стандарт')->update(['is_active' => false]);

        for ($number = 1; $number <= 40; $number++) {
            if ($number <= 24) {
                $class = $core;
                $name = 'CORE Station';
                $zone = 'Основной зал';
                $cpu = 'AMD Ryzen 5 5600';
                $gpu = 'GeForce RTX 4060';
                $ram = '16 GB';
                $monitor = '24" Full HD / 165 Hz';
                $description = 'Основная игровая зона. Удобное место для повседневной игры и популярных киберспортивных проектов.';
            } elseif ($number <= 36) {
                $class = $pro;
                $name = 'PRO Station';
                $zone = 'Performance Zone';
                $cpu = 'AMD Ryzen 7 7700';
                $gpu = 'GeForce RTX 4070';
                $ram = '32 GB';
                $monitor = '27" QHD / 240 Hz';
                $description = 'Зона высокой производительности с быстрым монитором и увеличенным запасом мощности.';
            } else {
                $class = $vip;
                $name = 'VIP Booth';
                $zone = 'VIP Lounge';
                $cpu = 'AMD Ryzen 7 7800X3D';
                $gpu = 'GeForce RTX 4080 SUPER';
                $ram = '32 GB';
                $monitor = '27" QHD / 240 Hz';
                $description = 'Отдельное комфортное место с премиальным креслом, периферией и повышенной приватностью.';
            }

            $computer = Computer::firstOrNew(['number' => $number]);
            $isNew = !$computer->exists;
            $computer->fill([
                'name' => $name,
                'zone' => $zone,
                'tariff_id' => $class->id,
                'cpu' => $cpu,
                'gpu' => $gpu,
                'ram' => $ram,
                'monitor' => $monitor,
                'description' => $description,
            ]);
            if ($isNew) {
                $computer->status = 'active';
            }
            $computer->save();
        }

        $this->call([
            DemoAccountsSeeder::class,
            DemoWeeklyScheduleSeeder::class,
        ]);
    }
}
