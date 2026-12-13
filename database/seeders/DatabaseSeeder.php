<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Local accounts. Every seeded password is "password".
     *
     * - admin@gooditems.test      Admin: everything in /admin
     * - moderator@gooditems.test  Moderator: /admin moderation only
     * - shopper@gooditems.test    Customer
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Ana Reyes',
            'email' => 'admin@gooditems.test',
        ]);

        User::factory()->moderator()->create([
            'name' => 'Paolo Santos',
            'email' => 'moderator@gooditems.test',
        ]);

        User::factory()->create([
            'name' => 'Lia Mendoza',
            'email' => 'shopper@gooditems.test',
        ]);

        User::factory()->count(5)->create();
    }
}
