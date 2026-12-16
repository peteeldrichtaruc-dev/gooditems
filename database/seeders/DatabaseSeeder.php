<?php

namespace Database\Seeders;

use App\Actions\Payments\ExpireUnpaidOrder;
use App\Actions\Problems\EscalateProblem;
use App\Enums\ModerationAction;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\PayoutStatus;
use App\Enums\ProblemOutcome;
use App\Enums\ProblemReason;
use App\Enums\ProblemResolution;
use App\Enums\ProblemStatus;
use App\Enums\ProductStatus;
use App\Enums\SubOrderStatus;
use App\Models\Address;
use App\Models\Category;
use App\Models\ModerationLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\ProblemReport;
use App\Models\Product;
use App\Models\Refund;
use App\Models\Review;
use App\Models\Settlement;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use App\Support\Commission;
use App\Support\Media;
use App\Support\Money;
use App\Support\SettlementDetails;
use App\Support\StoreEarnings;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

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
        $this->seedCategories();

        $admin = User::factory()->admin()->create([
            'name' => 'Ana Reyes',
            'email' => 'admin@gooditems.test',
        ]);

        $moderator = User::factory()->moderator()->create([
            'name' => 'Paolo Santos',
            'email' => 'moderator@gooditems.test',
        ]);

        $shopper = User::factory()->create([
            'name' => 'Lia Mendoza',
            'email' => 'shopper@gooditems.test',
        ]);

        // The shopper's address book: home (default) and the office.
        $shopper->addresses()->create([
            'label' => 'Home', 'recipient_name' => 'Lia Mendoza', 'phone' => '09171234567',
            'street' => 'Unit 4B, 18 Kalantiaw Street', 'barangay' => 'Loyola Heights', 'city' => 'Quezon City',
            'province' => 'Metro Manila', 'region' => 'NCR', 'postal_code' => '1108',
        ])->makeDefault();
        $shopper->addresses()->create([
            'label' => 'Office', 'recipient_name' => 'Lia Mendoza', 'phone' => '09171234567',
            'street' => '12th floor, 6750 Ayala Avenue', 'barangay' => 'San Lorenzo', 'city' => 'Makati City',
            'province' => 'Metro Manila', 'region' => 'NCR', 'postal_code' => '1226',
        ]);

        // Joined over the last two months, so the overview's "new accounts" has a period before.
        $customers = User::factory()->count(5)->sequence(fn ($seq) => ['created_at' => now()->subDays([3, 9, 18, 40, 47][$seq->index])])->create();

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
            $store->accepts_cod = $slug !== 'kape-bukid'; // and takes online payment only
            $store->save();
            ModerationLog::record($moderator, ModerationAction::StoreApproved, $store);
        }

        $this->seedProducts();

        // The shopper's basket: items from two stalls, so the basket page has something to show.
        $basket = $shopper->cart()->create();
        foreach (['LS-MUG-ASH' => 1, 'LS-BWL-24' => 1, 'SL-SOAP-CAL' => 3] as $sku => $quantity) {
            $basket->items()->create(['product_id' => Product::where('sku', $sku)->value('id'), 'quantity' => $quantity]);
        }

        $this->seedOrders($shopper, $customers);
        $this->seedReviews($shopper);
        $this->seedAccounts($admin, $moderator);

        // Model events are off while seeding, so queue the photos' WebP copies here.
        $this->command->call('images:variants');

        // One product the moderator took down, so Habi Lane's seller sees the notice.
        $towels = Product::where('sku', 'HL-TWL-2')->firstOrFail();
        $towels->forceFill([
            'status' => ProductStatus::Draft,
            'unpublished_reason' => 'The photo shows a single towel, but the listing is for a set of 2. Add a photo of both towels so shoppers know what arrives.',
            'unpublished_at' => now()->subDay(),
        ])->save();
        ModerationLog::record($moderator, ModerationAction::ProductUnpublished, $towels, $towels->unpublished_reason);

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

    /** The storefront's six aisles, with a few subcategories each. */
    private function seedCategories(): void
    {
        $aisles = [
            ['Coffee & pantry', 'coffee-pantry', 'Beans, tablea, jams', 'coffee', ['Coffee', 'Tablea & cacao', 'Jams & spreads']],
            ['Kitchen & table', 'kitchen-table', 'Stoneware, wood, linen', 'kitchen', ['Mugs & cups', 'Plates & bowls', 'Table linen']],
            ['Bags & woven goods', 'bags-woven', 'Bayong, totes, banig', 'bag', ['Bayong', 'Totes & pouches', 'Mats & throws']],
            ['Bath & body', 'bath-body', 'Soap, oils, balms', 'bath', ['Soap', 'Oils & balms']],
            ['Home & decor', 'home-decor', 'Lamps, candles, prints', 'lamp', ['Lamps & lighting', 'Candles', 'Prints']],
            ['Snacks & pasalubong', 'snacks-pasalubong', 'Pili, otap, dried mango', 'snack', ['Nuts & pili', 'Biscuits & otap', 'Dried fruit']],
        ];

        foreach ($aisles as $position => [$name, $slug, $blurb, $icon, $children]) {
            $aisle = Category::factory()->create([
                'name' => $name, 'slug' => $slug, 'blurb' => $blurb, 'icon' => $icon, 'position' => $position + 1,
            ]);

            foreach ($children as $childPosition => $childName) {
                Category::factory()->childOf($aisle)->create([
                    'name' => $childName,
                    'slug' => str($childName)->slug()->toString(),
                    'position' => $childPosition + 1,
                ]);
            }
        }
    }

    /**
     * Products for the four stalls. Kape Bukid (the seller@ account) has only
     * drafts, so its setup checklist still has work in it. Photos are plain
     * generated tiles in the category's colour; sellers upload real ones.
     */
    /**
     * Past orders, so order history, the "Popular" sort and the stalls have
     * something to show. Written as finished records (no stock taken, no
     * email): checkout itself goes through PlaceOrder.
     *
     * @param  Collection<int, User>  $customers
     */
    /** Times, courier and tracking for a seeded parcel's status, as if the stall moved it along. */
    private function fulfil(SubOrder $sub, Carbon $at): void
    {
        $reached = fn (SubOrderStatus ...$statuses) => in_array($sub->status, $statuses, true);
        $couriers = ['J&T Express' => 'JT', 'LBC' => 'LBC', 'Ninja Van' => 'NV'];
        $courier = array_keys($couriers)[$sub->id % 3];

        $sub->forceFill([
            'processing_at' => $reached(SubOrderStatus::Processing, SubOrderStatus::Shipped, SubOrderStatus::Delivered) ? $at->copy()->addHours(5) : null,
            'shipped_at' => $reached(SubOrderStatus::Shipped, SubOrderStatus::Delivered) ? $at->copy()->addDay() : null,
            'delivered_at' => $reached(SubOrderStatus::Delivered) ? $at->copy()->addDays(3) : null,
            'courier' => $reached(SubOrderStatus::Shipped, SubOrderStatus::Delivered) ? $courier : null,
            'tracking_number' => $reached(SubOrderStatus::Shipped, SubOrderStatus::Delivered) ? $couriers[$courier].sprintf('%010d', 6300000000 + $sub->id * 7919) : null,
            'cancelled_at' => $reached(SubOrderStatus::Cancelled) ? $at->copy()->addHours(20) : null,
            'cancel_reason' => $reached(SubOrderStatus::Cancelled) ? 'Two of the four plates cracked in the kiln, so we can’t send a matching set. Sorry, we’ll have more next week.' : null,
            'updated_at' => $at,
        ])->save();
    }

    private function seedOrders(User $shopper, Collection $customers): void
    {
        $home = $shopper->addresses()->where('is_default', true)->firstOrFail();

        // [buyer address, days ago, [sku => quantity, ...], [store slug => status]]
        $orders = [
            [$home, 12, ['LS-PLT-26' => 2, 'HL-POU-COIN' => 3], ['luwad-studio' => SubOrderStatus::Delivered, 'habi-lane' => SubOrderStatus::Delivered]],
            [$home, 4, ['HL-RUN-BIN' => 1, 'SL-SOAP-OAT' => 2, 'SL-LIP-LAV' => 1], ['habi-lane' => SubOrderStatus::Shipped, 'sabon-ni-lola' => SubOrderStatus::Processing]],
            [$home, 0, ['HL-THR-IND' => 1], ['habi-lane' => SubOrderStatus::Pending]],
        ];
        foreach ($customers->take(3) as $i => $customer) {
            $address = Address::factory()->for($customer)->default()->create();
            $orders[] = [$address, 2 + $i * 5, ['SL-SOAP-CAL' => 4 - $i, 'HL-POU-COIN' => 1], ['sabon-ni-lola' => SubOrderStatus::Delivered, 'habi-lane' => SubOrderStatus::Delivered]];
        }
        // Luwad gets a new order to pack and one it had to cancel.
        $orders[] = [Address::factory()->for($customers[3])->default()->create(), 0, ['LS-PLT-26' => 1], ['luwad-studio' => SubOrderStatus::Pending]];
        $orders[] = [Address::factory()->for($customers[4])->default()->create(), 6, ['LS-PLT-26' => 4], ['luwad-studio' => SubOrderStatus::Cancelled]];

        // Paid online: one with GCash on its way, one not paid in time, and one by
        // card where Luwad cancelled its parcel and the money went back.
        $orders[] = [$home, 1, ['SL-OIL-TAN' => 1, 'LS-BWL-24' => 1], ['sabon-ni-lola' => SubOrderStatus::Shipped, 'luwad-studio' => SubOrderStatus::Processing], ['paid', 'gcash']];
        $orders[] = [$home, 2, ['HL-RUN-BIN' => 1], ['habi-lane' => SubOrderStatus::Cancelled], ['expired']];
        $orders[] = [$customers[1]->addresses()->firstOrFail(), 5, ['LS-PLT-26' => 1, 'SL-SOAP-OAT' => 2], ['luwad-studio' => SubOrderStatus::Cancelled, 'sabon-ni-lola' => SubOrderStatus::Delivered], ['paid', 'card']];
        // Older online orders Luwad delivered: the money its payouts come from.
        $orders[] = [$customers[2]->addresses()->firstOrFail(), 20, ['LS-PLT-26' => 3, 'LS-MUG-ASH' => 2], ['luwad-studio' => SubOrderStatus::Delivered], ['paid', 'card']];
        $orders[] = [$customers[0]->addresses()->firstOrFail(), 15, ['LS-BWL-24' => 2], ['luwad-studio' => SubOrderStatus::Delivered], ['paid', 'gcash']];
        // Problem reports (seedProblems): a mug that arrived chipped, and a runner
        // a customer says isn't as described.
        $orders[] = [$home, 4, ['LS-MUG-ASH' => 2], ['luwad-studio' => SubOrderStatus::Delivered]];
        $orders[] = [$customers[0]->addresses()->firstOrFail(), 6, ['HL-RUN-BIN' => 1], ['habi-lane' => SubOrderStatus::Delivered]];
        // A company's Christmas-gift order, paid in cash: its ₱2,000 commission takes
        // Habi Lane (Cash on Delivery only) over the limit, so its items can only
        // be paid online until it settles.
        $orders[] = [$customers[1]->addresses()->firstOrFail(), 3, ['HL-THR-IND' => 4, 'HL-POU-COIN' => 10, 'HL-TWL-2' => 10], ['habi-lane' => SubOrderStatus::Delivered]];
        // The month before, so the staff overview has a period to compare with.
        $orders[] = [$customers[3]->addresses()->firstOrFail(), 38, ['HL-POU-COIN' => 2], ['habi-lane' => SubOrderStatus::Delivered]];
        $orders[] = [$customers[4]->addresses()->firstOrFail(), 44, ['SL-SOAP-CAL' => 3, 'LS-MUG-ASH' => 1], ['sabon-ni-lola' => SubOrderStatus::Delivered, 'luwad-studio' => SubOrderStatus::Delivered]];
        $orders[] = [$home, 52, ['SL-SOAP-OAT' => 2], ['sabon-ni-lola' => SubOrderStatus::Delivered]];

        foreach ($orders as $row) {
            [$address, $daysAgo, $lines, $statuses] = $row;
            $online = $row[4] ?? null;
            $products = Product::with('store')->whereIn('sku', array_keys($lines))->get();
            $byStore = $products->groupBy('store_id');
            $at = now()->subDays($daysAgo)->subHours(3);

            $items = $products->sum(fn (Product $p) => $p->price_cents * $lines[$p->sku]);
            $shipping = $byStore->sum(fn (Collection $ps) => (int) $ps->first()->store->shipping_fee_cents);

            $order = new Order([
                'number' => Order::newNumber(),
                'payment_method' => $online ? PaymentMethod::Online : PaymentMethod::CashOnDelivery,
                'payment_status' => match ($online[0] ?? null) {
                    'paid' => PaymentStatus::Paid,
                    'expired' => PaymentStatus::Failed,
                    default => PaymentStatus::Unpaid,
                },
                'items_cents' => $items,
                'shipping_cents' => $shipping,
                'total_cents' => $items + $shipping,
                ...$address->only(['recipient_name', 'phone', 'street', 'barangay', 'city', 'province', 'region', 'postal_code']),
            ]);
            $order->user()->associate($address->user);
            $order->forceFill(['created_at' => $at, 'updated_at' => $at])->save();

            $n = 0;
            foreach ($byStore as $storeProducts) {
                $store = $storeProducts->first()->store;
                $storeItems = $storeProducts->sum(fn (Product $p) => $p->price_cents * $lines[$p->sku]);
                $sub = $order->subOrders()->create([
                    'number' => $order->number.'-'.++$n,
                    'store_id' => $store->id,
                    'status' => $statuses[$store->slug],
                    'items_cents' => $storeItems,
                    'shipping_cents' => (int) $store->shipping_fee_cents,
                    'total_cents' => $storeItems + (int) $store->shipping_fee_cents,
                    'commission_bps' => $rate = Commission::bpsFor($store),
                    'commission_cents' => $commission = Commission::of($storeItems, $rate),
                    'net_cents' => $storeItems + (int) $store->shipping_fee_cents - $commission,
                ]);
                $sub->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
                $this->fulfil($sub, $at);
                if (($online[0] ?? null) === 'expired') {
                    $sub->forceFill(['cancel_reason' => ExpireUnpaidOrder::REASON, 'cancelled_at' => $at->copy()->addMinutes(30)])->save();
                }
                foreach ($storeProducts as $product) {
                    $sub->items()->create([
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'sku' => $product->sku,
                        'unit_price_cents' => $product->price_cents,
                        'quantity' => $lines[$product->sku],
                        'line_cents' => $product->price_cents * $lines[$product->sku],
                    ])->forceFill(['created_at' => $at])->save();
                }
            }

            if ($online) {
                $this->seedPayment($order, $online, $at);
            }
        }

        // Where payouts go: Luwad by bank, Sabon ni Lola by GCash. Kape Bukid
        // and Habi Lane haven't added one, so their earnings page asks for it.
        Store::where('slug', 'luwad-studio')->sole()->payoutAccount()->create([
            'type' => 'bank', 'bank_name' => 'BDO', 'account_name' => 'Carlo Mendoza', 'account_number' => '005810234567',
        ]);
        Store::where('slug', 'sabon-ni-lola')->sole()->payoutAccount()->create([
            'type' => 'gcash', 'account_name' => 'Lola Remedios Cruz', 'account_number' => '09189876543',
        ]);

        // Refunds first: payouts are sized from what's left.
        $this->seedProblems($shopper, $customers);
        $this->seedPayouts();
    }

    /**
     * Luwad: one payout sent last week and one waiting for an admin, so the
     * queue has work in it. Sabon ni Lola: an early one that was declined.
     */
    /**
     * Reviews on delivered items from the demo customers: mostly good, a few
     * critical ones with stall replies, and one hidden by the moderator. The
     * seeded shopper's own items stay unrated, to try the form.
     */
    private function seedReviews(User $shopper): void
    {
        $moderator = User::where('email', 'moderator@gooditems.test')->sole();
        $samples = [
            [5, 'Arrived well wrapped and exactly like the photos. Will buy again.', null],
            [4, 'Good quality for the price. Took a few days longer than I expected to ship.', 'Salamat! The courier was slow that week. We’ve switched to a faster one.'],
            [5, 'Bought it as a gift and my tita loved it. You can tell it’s handmade.', null],
            [2, 'Smaller than I pictured. The photos could show the size better.', 'Sorry about that! We’ve added the measurements to the description and a photo next to a hand.'],
            [5, null, null],
            [4, 'Nice and sturdy. The colour is a little darker in person.', null],
            [3, 'Okay overall. One corner was scuffed when it arrived.', 'We’re sorry it came scuffed. Message us your order number and we’ll make it right.'],
            [5, 'Second time ordering. Consistent every time.', null],
        ];

        $items = OrderItem::query()
            ->whereNotNull('product_id')
            ->whereHas('subOrder', fn ($q) => $q->where('status', SubOrderStatus::Delivered))
            ->whereHas('subOrder.order', fn ($q) => $q->whereNotNull('user_id')->where('user_id', '!=', $shopper->id))
            ->with('subOrder.order.user', 'product.store')
            ->orderBy('id')
            ->get()
            ->reject(fn (OrderItem $item) => $item->product->store->user_id === $item->subOrder->order->user_id)
            ->values();

        foreach ($items as $i => $item) {
            [$rating, $body, $reply] = $samples[$i % count($samples)];
            $at = ($item->subOrder->delivered_at ?? $item->subOrder->created_at)->copy()->addDays(2);

            $review = new Review(['rating' => $rating, 'body' => $body]);
            $review->forceFill([
                'product_id' => $item->product_id,
                'order_item_id' => $item->id,
                'user_id' => $item->subOrder->order->user_id,
                'reply' => $reply,
                'replied_at' => $reply ? $at->copy()->addDay() : null,
                'created_at' => $at,
                'updated_at' => $at,
            ])->save();
        }

        // One review that breaks the rules, hidden with a reason.
        // On a demo customer's item, not one of the sign-in accounts.
        $spam = $items->reverse()->first(fn (OrderItem $item) => ! str_ends_with($item->subOrder->order->user->email, '@gooditems.test'));
        if ($spam) {
            $review = Review::where('order_item_id', $spam->id)->sole();
            $review->forceFill([
                'rating' => 1,
                'body' => 'Message me on 0917 555 0199 for cheaper ones, same item!!',
                'reply' => null,
                'replied_at' => null,
                'hidden_at' => $review->created_at->copy()->addHours(3),
                'hidden_by' => $moderator->id,
                'hide_reason' => 'It shares a phone number and points shoppers away from the stall, so it isn’t a review of the product.',
            ])->save();
            $log = ModerationLog::record($moderator, ModerationAction::ReviewHidden, $review, $review->hide_reason);
            $log->forceFill(['created_at' => $review->hidden_at])->save();
        }

        Product::query()->whereHas('reviews')->get()->each->refreshRating();
    }

    /**
     * Account history for /admin/users: the moderator's promotion, and one
     * shopper suspended (log in as suspended@gooditems.test to see the refusal).
     */
    /**
     * Four problem reports, one in each place it can sit: the shopper's open
     * report waiting for Luwad, one Habi Lane didn't answer (with our team), an
     * online refund Luwad sent, and a GCash refund Sabon ni Lola sent that the
     * customer hasn't confirmed yet. Written as finished records, no emails.
     *
     * @param  Collection<int, User>  $customers
     */
    private function seedProblems(User $shopper, Collection $customers): void
    {
        $parcel = fn (User $buyer, string $store, string $sku) => SubOrder::query()
            ->with('items', 'order.payment')
            ->whereHas('order', fn ($q) => $q->where('user_id', $buyer->id))
            ->whereHas('store', fn ($q) => $q->where('slug', $store))
            ->whereHas('items', fn ($q) => $q->where('sku', $sku))
            ->where('status', SubOrderStatus::Delivered)
            ->latest('id')->firstOrFail();
        $report = function (SubOrder $sub, string $sku, int $quantity, array $attributes, Carbon $at) {
            $report = (new ProblemReport)->forceFill([
                'sub_order_id' => $sub->id, 'user_id' => $sub->order->user_id, 'wanted' => ProblemOutcome::Refund,
                'reply_due_at' => $at->copy()->addDays(ProblemReport::REPLY_DAYS), ...$attributes,
                'created_at' => $at, 'updated_at' => $at,
            ]);
            $report->save();
            $report->items()->create(['order_item_id' => $sub->items->firstWhere('sku', $sku)->id, 'quantity' => $quantity]);

            return $report;
        };
        $refund = function (ProblemReport $report, SubOrder $sub, string $sku, int $quantity, array $attributes, Carbon $at) {
            $items = $sub->items->firstWhere('sku', $sku)->unit_price_cents * $quantity;
            $refund = (new Refund)->forceFill([
                'sub_order_id' => $sub->id, 'problem_report_id' => $report->id,
                'amount_cents' => $items, 'items_cents' => $items, 'shipping_cents' => 0,
                'commission_returned_cents' => Commission::of($items, $sub->commission_bps),
                'reason' => Refund::PROBLEM_REPORTED, ...$attributes,
                'created_at' => $at, 'updated_at' => $at,
            ]);
            $refund->save();

            return $refund;
        };

        // 1. Open: the shopper's mug arrived chipped; Luwad has until the day after tomorrow.
        $mugs = $parcel($shopper, 'luwad-studio', 'LS-MUG-ASH');
        $report($mugs, 'LS-MUG-ASH', 1, [
            'reason' => ProblemReason::Damaged, 'status' => ProblemStatus::Open,
            'note' => 'One of the two mugs has a chip on the rim, about the size of a fingernail. The box looked fine from outside, so it probably happened before packing.',
            'refund_account_type' => 'gcash', 'refund_account_name' => 'Lia Mendoza', 'refund_account_number' => '09171234567',
        ], now()->subHours(20));

        // 2. With our team: Habi Lane didn't reply in time.
        $runner = $parcel($customers[0], 'habi-lane', 'HL-RUN-BIN');
        $at = $runner->delivered_at->copy()->addHours(2);
        $report($runner, 'HL-RUN-BIN', 1, [
            'reason' => ProblemReason::NotAsDescribed, 'status' => ProblemStatus::Escalated,
            'note' => 'The listing says 180 cm, but it measures 150 cm end to end, and the colour is much darker than the photos.',
            'refund_account_type' => 'bank', 'refund_bank_name' => 'BPI', 'refund_account_name' => $customers[0]->name, 'refund_account_number' => '3149012345',
            'escalated_at' => $at->copy()->addDays(ProblemReport::REPLY_DAYS), 'escalation_reason' => EscalateProblem::STALL_NO_REPLY,
        ], $at);

        // 3. Resolved online: one cracked plate, refunded through PayMongo.
        $plates = $parcel($customers[2], 'luwad-studio', 'LS-PLT-26');
        $at = $plates->delivered_at->copy()->addDay();
        $cracked = $report($plates, 'LS-PLT-26', 1, [
            'reason' => ProblemReason::Damaged, 'status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::PartiallyRefunded,
            'note' => 'One of the three plates came cracked in two. The other plates and the mugs are perfect.',
            'stall_response' => 'partial_refund', 'stall_note' => 'So sorry about that. We’ve refunded the plate and we’ll double-box plates from now on.',
            'responded_at' => $at->copy()->addHours(6), 'resolved_at' => $at->copy()->addHours(6),
        ], $at);
        $sent = $refund($cracked, $plates, 'LS-PLT-26', 1, [
            'payment_id' => $plates->order->payment->id, 'method' => Refund::METHOD_PAYMONGO, 'from_platform' => true,
            'provider_refund_id' => 'ref_seed_'.Str::lower(Str::random(16)), 'status' => 'succeeded',
        ], $at->copy()->addHours(6));
        $plates->order->payment->increment('refunded_cents', $sent->amount_cents);

        // 4. Resolved Cash on Delivery: the wrong soap; Sabon ni Lola sent GCash, not confirmed yet.
        $soap = $parcel($customers[1], 'sabon-ni-lola', 'SL-SOAP-CAL');
        $at = $soap->delivered_at->copy()->addHours(5);
        $wrong = $report($soap, 'SL-SOAP-CAL', 1, [
            'reason' => ProblemReason::WrongItem, 'status' => ProblemStatus::Resolved, 'resolution' => ProblemResolution::PartiallyRefunded,
            'note' => 'I ordered calamansi soap but one of the bars is oatmeal. Happy to keep it if I can get that one refunded.',
            'refund_account_type' => 'gcash', 'refund_account_name' => $customers[1]->name, 'refund_account_number' => '09281234567',
            'stall_response' => 'partial_refund', 'stall_note' => 'Our mistake, sorry! Keep the oatmeal bar. We’ve sent the calamansi one back to you by GCash.',
            'responded_at' => $at->copy()->addDay(), 'resolved_at' => $at->copy()->addDay(),
        ], $at);
        $refund($wrong, $soap, 'SL-SOAP-CAL', 1, [
            'method' => Refund::METHOD_GCASH, 'reference' => '7012 334 918', 'from_platform' => false, 'status' => 'sent',
        ], $at->copy()->addDay());
    }

    private function seedAccounts(User $admin, User $moderator): void
    {
        $log = ModerationLog::record($admin, ModerationAction::RoleChanged, $moderator, 'From Customer to Moderator.');
        $log->forceFill(['created_at' => now()->subDays(60)])->save();

        $reason = 'Several sellers reported abusive messages sent through their contact details. We’ve suspended the account while we look into it.';
        $rico = User::factory()->create(['name' => 'Rico Tan', 'email' => 'suspended@gooditems.test', 'created_at' => now()->subDays(25)]);
        $rico->forceFill(['suspended_at' => now()->subDays(2), 'suspension_reason' => $reason])->save();
        $log = ModerationLog::record($admin, ModerationAction::UserSuspended, $rico, $reason);
        $log->forceFill(['created_at' => $rico->suspended_at])->save();
    }

    private function seedPayouts(): void
    {
        $admin = User::where('email', 'admin@gooditems.test')->sole();
        $payout = function (Store $store, int $cents, int $daysAgo, ?array $decision = null) use ($admin) {
            $account = $store->payoutAccount;
            $details = $account->details();
            $payout = $store->payouts()->create([
                'amount_cents' => $cents,
                'account_type' => $account->type,
                'account_provider' => $details['provider'],
                'account_name' => $account->account_name,
                'account_number' => $account->account_number,
            ]);
            $at = now()->subDays($daysAgo);
            $payout->forceFill(['created_at' => $at, 'updated_at' => $at])->save();

            if ($decision) {
                [$status, $value] = $decision;
                $decidedAt = $at->copy()->addDay();
                $payout->forceFill([
                    'status' => $status,
                    $status === PayoutStatus::Paid ? 'reference' : 'decline_reason' => $value,
                    'decided_by' => $admin->id,
                    'decided_at' => $decidedAt,
                ])->save();
                $log = ModerationLog::record($admin,
                    $status === PayoutStatus::Paid ? ModerationAction::PayoutPaid : ModerationAction::PayoutDeclined,
                    $payout,
                    $status === PayoutStatus::Paid ? '₱'.number_format($cents / 100, 2)." sent. Reference {$value}." : $value);
                $log->forceFill(['created_at' => $decidedAt])->save();
            }
        };

        $luwad = Store::with('payoutAccount')->where('slug', 'luwad-studio')->sole();
        $payout($luwad, 200000, 8, [PayoutStatus::Paid, 'BDO-0758-22146']);
        $rest = StoreEarnings::summary($luwad)['balance_cents'];
        $payout($luwad, intdiv($rest, 10000) * 10000, 1);

        $sabon = Store::with('payoutAccount')->where('slug', 'sabon-ni-lola')->sole();
        $payout($sabon, 50000, 12, [PayoutStatus::Declined, 'The GCash number on file belonged to someone else. Update your payout account, then ask again.']);
        $this->seedSettlements($admin);
    }

    /**
     * Where stores pay what they owe, and Habi Lane (Cash on Delivery only, so it
     * owes commission) having paid some of it, plus one entry voided as a mistake.
     */
    private function seedSettlements(User $admin): void
    {
        SettlementDetails::put([
            'gcash_number' => '09171234567', 'gcash_name' => 'Gooditems Market Inc.',
            'bank_name' => 'BPI', 'bank_account_name' => 'Gooditems Market Inc.', 'bank_account_number' => '3141592653',
        ]);

        $habi = Store::where('slug', 'habi-lane')->sole();
        $settle = function (int $cents, string $method, string $reference, int $daysAgo, ?string $voidReason = null) use ($habi, $admin) {
            $settlement = new Settlement(['amount_cents' => $cents, 'method' => $method, 'reference' => $reference, 'received_on' => now()->subDays($daysAgo)->toDateString()]);
            $settlement->store()->associate($habi);
            $settlement->recorder()->associate($admin);
            $settlement->forceFill(['created_at' => now()->subDays($daysAgo - 1)])->save();
            ModerationLog::record($admin, ModerationAction::SettlementRecorded, $settlement,
                Money::format($cents)." by {$settlement->methodLabel()}, reference {$reference}.")
                ->forceFill(['created_at' => now()->subDays($daysAgo - 1)])->save();

            if ($voidReason) {
                $settlement->forceFill(['voided_at' => now()->subDays($daysAgo - 2), 'voided_by' => $admin->id, 'void_reason' => $voidReason])->save();
                ModerationLog::record($admin, ModerationAction::SettlementVoided, $settlement, $voidReason)
                    ->forceFill(['created_at' => now()->subDays($daysAgo - 2)])->save();
            }
        };

        $settle(15000, Settlement::GCASH, '5012 887 341', 9);
        $settle(15000, Settlement::GCASH, '5012 887 341', 8, 'Recorded twice: this is the same GCash payment as the one before.');
    }

    /**
     * The PayMongo side of a seeded online order: its checkout, the payment,
     * and a refund for each parcel the stall cancelled after it was paid.
     *
     * @param  array{0: string, 1?: string}  $online  ['paid', method] or ['expired']
     */
    private function seedPayment(Order $order, array $online, Carbon $at): void
    {
        $paid = $online[0] === 'paid';
        $payment = $order->payment()->create([
            'checkout_session_id' => 'cs_seed_'.Str::lower(Str::random(16)),
            'checkout_url' => 'https://checkout.paymongo.com/cs_seed',
            'provider_payment_id' => $paid ? 'pay_seed_'.Str::lower(Str::random(16)) : null,
            'method' => $online[1] ?? null,
            'amount_cents' => $order->total_cents,
            'status' => $paid ? PaymentStatus::Paid : PaymentStatus::Failed,
            'paid_at' => $paid ? $at->copy()->addMinutes(4) : null,
        ]);

        if (! $paid) {
            return;
        }

        foreach ($order->subOrders()->where('status', SubOrderStatus::Cancelled)->get() as $cancelled) {
            $payment->refunds()->create([
                'sub_order_id' => $cancelled->id,
                'amount_cents' => $cancelled->total_cents,
                'reason' => Refund::PARCEL_CANCELLED,
                'provider_refund_id' => 'ref_seed_'.Str::lower(Str::random(16)),
                'status' => 'succeeded',
            ]);
            $payment->increment('refunded_cents', $cancelled->total_cents);
        }
    }

    private function seedProducts(): void
    {
        Media::disk()->deleteDirectory('products');

        // [store, name, category, price, compare-at, stock, sku, published?, photos]
        $products = [
            ['kape-bukid', 'Benguet arabica, medium roast, 250 g', 'coffee', 42000, null, 18, 'KB-ARA-250', false, 1],
            ['kape-bukid', 'Tablea tsokolate, 10 pieces', 'tablea-cacao', 26000, null, 0, 'KB-TAB-10', false, 0],
            ['luwad-studio', 'Stoneware mug, ash glaze, 350 ml', 'mugs-cups', 65000, null, 2, 'LS-MUG-ASH', true, 3],
            ['luwad-studio', 'Serving bowl, speckled white, 24 cm', 'plates-bowls', 148000, 168000, 4, 'LS-BWL-24', true, 2],
            ['luwad-studio', 'Dinner plate, iron glaze, 26 cm', 'plates-bowls', 98000, null, 12, 'LS-PLT-26', true, 1],
            ['luwad-studio', 'Espresso cups, set of 2', 'mugs-cups', 72000, null, 0, 'LS-ESP-2', true, 1],
            ['luwad-studio', 'Pitcher, celadon, 1 L', 'plates-bowls', 185000, null, 3, null, false, 0],
            ['habi-lane', 'Inabel table runner, binakol weave', 'table-linen', 129900, null, 6, 'HL-RUN-BIN', true, 2],
            ['habi-lane', 'Inabel coin pouch with zip', 'totes-pouches', 32000, null, 25, 'HL-POU-COIN', true, 1],
            ['habi-lane', 'Inabel throw blanket, indigo', 'mats-throws', 285000, 320000, 5, 'HL-THR-IND', true, 3],
            ['habi-lane', 'Hand towels, set of 2', 'table-linen', 54000, null, 14, 'HL-TWL-2', true, 1],
            ['sabon-ni-lola', 'Calamansi and coconut soap bar', 'soap', 18500, null, 40, 'SL-SOAP-CAL', true, 1],
            ['sabon-ni-lola', 'Tanglad body oil, 100 ml', 'oils-balms', 39500, null, 9, 'SL-OIL-TAN', true, 2],
            ['sabon-ni-lola', 'Oatmeal and honey soap bar', 'soap', 18500, null, 22, 'SL-SOAP-OAT', true, 1],
            ['sabon-ni-lola', 'Lavender lip balm', 'oils-balms', 12000, null, 30, 'SL-LIP-LAV', true, 1],
            ['sabon-ni-lola', 'Soap gift box, 4 bars', 'soap', 72000, 80000, 0, 'SL-BOX-4', true, 1],
        ];

        $tints = ['coffee' => [196, 160, 112], 'tablea-cacao' => [150, 110, 80], 'mugs-cups' => [214, 204, 186], 'plates-bowls' => [228, 222, 208],
            'table-linen' => [70, 98, 150], 'totes-pouches' => [190, 140, 90], 'mats-throws' => [60, 80, 130], 'soap' => [240, 210, 120], 'oils-balms' => [200, 220, 170]];

        $stores = Store::query()->pluck('id', 'slug');
        $categories = Category::query()->pluck('id', 'slug');

        // Publish times interleave the stalls, so the newest products aren't all from one store.
        $perStore = [];

        foreach ($products as [$storeSlug, $name, $categorySlug, $price, $compareAt, $stock, $sku, $published, $photos]) {
            $round = $perStore[$storeSlug] = ($perStore[$storeSlug] ?? -1) + 1;

            $product = new Product([
                'name' => $name, 'category_id' => $categories[$categorySlug], 'price_cents' => $price,
                'compare_at_cents' => $compareAt, 'stock' => $stock, 'sku' => $sku,
                'description' => "{$name}. Made in small batches; each one varies a little.",
            ]);
            $product->store_id = $stores[$storeSlug];
            $product->slug = Product::uniqueSlug($name);
            $product->status = $published ? ProductStatus::Published : ProductStatus::Draft;
            $product->published_at = $published ? now()->subDays($round + 1)->subMinutes($stores[$storeSlug]) : null;
            $product->save();

            for ($n = 0; $n < $photos; $n++) {
                $path = "products/{$product->id}/seed-{$n}.jpg";
                Media::disk()->put($path, $this->tile($tints[$categorySlug], $n));
                $product->images()->create(['path' => $path, 'position' => $n, 'alt' => null]);
            }
        }
    }

    /** A plain 800 × 800 JPEG in the given colour, a shade darker for each extra photo. */
    private function tile(array $rgb, int $shade): string
    {
        $image = imagecreatetruecolor(800, 800);
        [$r, $g, $b] = array_map(fn (int $c) => max(0, $c - $shade * 18), $rgb);
        imagefill($image, 0, 0, imagecolorallocate($image, $r, $g, $b));
        ob_start();
        imagejpeg($image, null, 80);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
