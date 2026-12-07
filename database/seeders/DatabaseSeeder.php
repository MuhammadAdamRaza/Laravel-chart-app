<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $ali = User::firstOrCreate(
            ['email' => 'ali@example.com'],
            ['name' => 'Ali', 'password' => 'password']
        );

        $sara = User::firstOrCreate(
            ['email' => 'sara@example.com'],
            ['name' => 'Sara', 'password' => 'password']
        );

        $omar = User::firstOrCreate(
            ['email' => 'omar@example.com'],
            ['name' => 'Omar', 'password' => 'password']
        );

        if (Conversation::count() === 0) {
            $direct = Conversation::create(['is_group' => false]);
            $direct->users()->attach([$ali->id, $sara->id]);
            $direct->messages()->createMany([
                ['user_id' => $ali->id, 'body' => 'Assalam-o-Alaikum Sara! Laravel chat app ready hai.'],
                ['user_id' => $sara->id, 'body' => 'Walaikum Assalam Ali! Awesome, UI bhi clean lag raha hai.'],
            ]);

            $group = Conversation::create([
                'name' => 'Laravel Devs',
                'is_group' => true,
            ]);
            $group->users()->attach([$ali->id, $sara->id, $omar->id]);
            $group->messages()->createMany([
                ['user_id' => $omar->id, 'body' => 'Welcome everyone to the Laravel Devs group!'],
                ['user_id' => $ali->id, 'body' => 'Yahan Eloquent, Middleware, Events, aur Policies sab use ho rahi hain.'],
            ]);
        }
    }
}
