<?php

namespace Database\Seeders;

use App\Enums\ModerationAction;
use App\Models\ModerationLog;
use App\Models\Store;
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

        $moderator = User::factory()->moderator()->create([
            'name' => 'Paolo Santos',
            'email' => 'moderator@gooditems.test',
        ]);

        User::factory()->create([
            'name' => 'Lia Mendoza',
            'email' => 'shopper@gooditems.test',
        ]);

        User::factory()->count(5)->create();

        // Approved stores: the same stalls the local home page shows (its demo data
        // goes in chunk 3), so their links open real store pages. Log in as
        // seller@gooditems.test (Kape Bukid) for the seller dashboard.
        $stalls = [
            ['Kape Bukid', 'kape-bukid', 12, 'Small-lot arabica roasted every Monday', 'We grow arabica on our family farm above La Trinidad and roast it in small lots every Monday, so it reaches you within the week.', 'La Trinidad', 'Benguet', 'CAR', '2601', 12000, 'Rosa Bagtas', 'seller@gooditems.test'],
            ['Luwad Studio', 'luwad-studio', 7, 'Wheel-thrown stoneware for everyday use', 'Two potters in Marikina throwing mugs, bowls and plates in small batches, glazed with ash from our own kiln.', 'Marikina City', 'Metro Manila', 'NCR', '1800', 15000, 'Carlo Mendoza', 'luwad@gooditems.test'],
            ['Habi Lane', 'habi-lane', 21, 'Inabel throws, runners and pouches', 'We work with weavers in Paoay on hand looms, using binakol and other traditional inabel patterns.', 'Paoay', 'Ilocos Norte', 'Region I', '2902', 13000, 'Liza Agcaoili', 'habi@gooditems.test'],
            ['Sabon ni Lola', 'sabon-ni-lola', 3, 'Cold-process soap with coconut and calamansi', 'Cold-process soap made in Lipa with virgin coconut oil, calamansi and local herbs, cured for six weeks.', 'Lipa', 'Batangas', 'Region IV-A', '4217', 9000, 'Nena Katigbak', 'sabon@gooditems.test'],
        ];

        foreach ($stalls as [$name, $slug, $stall, $tagline, $description, $city, $province, $region, $postal, $fee, $owner, $email]) {
            $store = Store::factory()
                ->approved()
                ->for(User::factory()->create(['name' => $owner, 'email' => $email]))
                ->create([
                    'name' => $name, 'slug' => $slug, 'tagline' => $tagline, 'description' => $description,
                    'address_city' => $city, 'address_province' => $province, 'address_region' => $region,
                    'address_postal_code' => $postal, 'contact_email' => $email,
                    'stall_number' => $stall,
                    'submitted_at' => now()->subWeeks(3), 'reviewed_at' => now()->subWeeks(2),
                ]);
            $store->shipping_fee_cents = $slug === 'kape-bukid' ? null : $fee; // Kape Bukid still has setup to do.
            $store->save();
            ModerationLog::record($moderator, ModerationAction::StoreApproved, $store);
        }

        // Seller applications waiting on staff.
        Store::factory()
            ->for(User::factory()->create(['name' => 'Marites Dizon', 'email' => 'pending-seller@gooditems.test']))
            ->create([
                'name' => 'Bayong Atbp.',
                'slug' => 'bayong-atbp',
                'tagline' => 'Hand-woven buri bags from Bohol',
                'description' => 'Our family weaves buri and raffia bags in Antequera, Bohol, the way my lola taught us. Each bag takes two to three days.',
                'contact_email' => 'hello@bayong.example',
                'address_street' => '8 Mabini Street',
                'address_barangay' => 'Poblacion',
                'address_city' => 'Antequera',
                'address_province' => 'Bohol',
                'address_region' => 'Region VII',
                'address_postal_code' => '6335',
                'submitted_at' => now()->subDays(2),
            ]);

        Store::factory()
            ->rejected('We couldn’t tell what you make yourselves and what you resell. Add a description of your products, where they’re made, and photos of your workshop if you have them.')
            ->for(User::factory()->create(['name' => 'Jun Villanueva', 'email' => 'rejected-seller@gooditems.test']))
            ->create([
                'name' => 'Island Finds PH',
                'slug' => 'island-finds-ph',
                'tagline' => 'Things from around the islands',
                'description' => 'We have many products from different places in the Philippines. Message us for more.',
                'contact_email' => null,
                'contact_phone' => '09181234567',
                'address_street' => '45 Shaw Boulevard',
                'address_barangay' => 'Wack-Wack',
                'address_city' => 'Mandaluyong City',
                'address_province' => 'Metro Manila',
                'address_region' => 'NCR',
                'address_postal_code' => '1550',
                'submitted_at' => now()->subDays(6),
                'reviewed_at' => now()->subDays(4),
            ]);
    }
}
