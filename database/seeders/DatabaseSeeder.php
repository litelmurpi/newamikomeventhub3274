<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Category;
use App\Models\Event;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed Users
        $admin = User::updateOrCreate(
            ['email' => 'admin@eventhub.com'],
            [
                'name' => 'Admin EventHub',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        $user = User::updateOrCreate(
            ['email' => 'user@eventhub.com'],
            [
                'name' => 'User EventHub',
                'password' => Hash::make('password'),
                'role' => 'user',
            ]
        );

        // 2. Seed Categories
        $categories = [
            'Musik',
            'Seminar',
            'Olahraga',
            'Festival',
        ];

        $categoryModels = [];
        foreach ($categories as $name) {
            $categoryModels[$name] = Category::updateOrCreate(
                ['name' => $name],
                []
            );
        }

        // 3. Seed Events
        $eventsData = [
            [
                'category_id' => $categoryModels['Musik']->id,
                'title' => 'Indie Music Fest 2026',
                'description' => "Nikmati malam penuh alunan musik indie dari band-band lokal ternama.\nLineup:\n- Fourtwnty\n- Feast\n- Hindia",
                'location' => 'Stadion Utama Gelora Bung Karno, Jakarta',
                'event_date' => Carbon::now()->addDays(30)->setTime(18, 0, 0),
                'price' => 150000,
                'stock' => 500,
                'image' => 'uploads/events/placeholder-indie.png',
            ],
            [
                'category_id' => $categoryModels['Seminar']->id,
                'title' => 'Tech Conference: AI Era',
                'description' => "Pelajari masa depan kecerdasan buatan langsung dari para ahli industri teknologi terkemuka.",
                'location' => 'Jakarta Convention Center (JCC), Jakarta',
                'event_date' => Carbon::now()->addDays(15)->setTime(9, 0, 0),
                'price' => 75000,
                'stock' => 200,
                'image' => 'uploads/events/placeholder-tech.png',
            ],
            [
                'category_id' => $categoryModels['Olahraga']->id,
                'title' => 'Jakarta Marathon 2026',
                'description' => "Ayo lari bersama ribuan pelari lainnya dan raih medali finisher terbaikmu!",
                'location' => 'Silang Monas, Jakarta',
                'event_date' => Carbon::now()->addDays(45)->setTime(5, 30, 0),
                'price' => 250000,
                'stock' => 1000,
                'image' => 'uploads/events/placeholder-marathon.png',
            ],
            [
                'category_id' => $categoryModels['Festival']->id,
                'title' => 'Kuliner Nusantara Expo',
                'description' => "Rasakan kelezatan ratusan hidangan tradisional dari Sabang sampai Merauke.",
                'location' => 'Gelora Bung Karno Park, Jakarta',
                'event_date' => Carbon::now()->addDays(10)->setTime(10, 0, 0),
                'price' => 0, // Gratis
                'stock' => 1500,
                'image' => 'uploads/events/placeholder-kuliner.png',
            ],
        ];

        foreach ($eventsData as $event) {
            Event::updateOrCreate(
                ['title' => $event['title']],
                $event
            );
        }
    }
}
