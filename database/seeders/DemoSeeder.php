<?php

namespace Database\Seeders;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\TripStatus;
use App\Models\Category;
use App\Models\City;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use App\Services\ChatService;
use App\Services\ReviewService;
use App\Services\SellerStatsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data demo untuk mencoba aplikasi secara lokal (desain §6):
 * 1 admin, 3 penjual terverifikasi, 5 pembeli, trip di berbagai status, order di berbagai status, ulasan, chat.
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Semua akun demo memakai password "password". TIDAK boleh dijalankan di production.
 */
class DemoSeeder extends Seeder
{
    public const PASSWORD = 'password';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder tidak boleh dijalankan di production.');

            return;
        }
        if (User::query()->where('email', 'admin@jastipku.test')->exists()) {
            $this->command?->warn('Data demo sudah ada (admin@jastipku.test). Lewati.');

            return;
        }

        $this->call([CitySeeder::class, CategorySeeder::class, SettingSeeder::class]);

        DB::transaction(function () {
            User::factory()->adminWithoutTwoFactor()->create([
                'name' => 'Admin JastipKu', 'email' => 'admin@jastipku.test', 'password' => self::PASSWORD,
            ]);

            $cities = City::query()->whereIn('name', ['Kota Medan', 'Kota Bandung', 'Kota Yogyakarta', 'Kota Denpasar', 'Kota Jakarta Selatan', 'Kota Surabaya'])
                ->get()->keyBy('name');
            $city = fn (string $name) => $cities[$name]->id ?? City::query()->inRandomOrder()->value('id');
            $categories = Category::query()->where('is_restricted', false)->pluck('id');

            $sellers = collect([
                ['Rina Jastip Bandung', 'rina@jastipku.test', 'Kota Bandung'],
                ['Bayu Titip Jogja', 'bayu@jastipku.test', 'Kota Yogyakarta'],
                ['Sari Oleh-oleh Bali', 'sari@jastipku.test', 'Kota Denpasar'],
            ])->map(function ($row) use ($city) {
                [$name, $email, $home] = $row;
                $seller = User::factory()->seller()->create(['name' => $name, 'email' => $email, 'password' => self::PASSWORD, 'city_id' => $city($home)]);
                $seller->sellerProfile->forceFill(['shop_name' => $name, 'city_id' => $city($home)])->save();

                return $seller;
            });

            $buyers = collect(['Hanif', 'Putri', 'Dimas', 'Ayu', 'Rudi'])->map(fn ($name, $i) => User::factory()->create([
                'name' => "{$name} Pembeli", 'email' => strtolower($name).'@jastipku.test', 'password' => self::PASSWORD,
                'city_id' => $city('Kota Medan'),
            ]));

            // Trip di berbagai status.
            $plans = [
                [0, 'Kota Bandung', TripStatus::Open, 'Jastip Bandung — fashion Cihampelas & kue Kartika Sari'],
                [1, 'Kota Yogyakarta', TripStatus::Open, 'Jastip Jogja — bakpia, batik, gudeg kaleng'],
                [2, 'Kota Denpasar', TripStatus::Open, 'Jastip Bali — pie susu, kain pantai, kopi Kintamani'],
                [0, 'Kota Surabaya', TripStatus::Finished, 'Jastip Surabaya — almond crispy & sambal bu Rudy'],
                [1, 'Kota Jakarta Selatan', TripStatus::Closed, 'Jastip Jakarta — sepatu lokal & skincare'],
            ];
            $trips = collect($plans)->map(function ($plan) use ($sellers, $city) {
                [$sellerIndex, $destination, $status, $title] = $plan;
                $finished = $status === TripStatus::Finished;
                $depart = $finished ? now()->subDays(30) : now()->addDays(rand(5, 14));

                return Trip::factory()->withPickup()->create([
                    'seller_id' => $sellers[$sellerIndex]->id,
                    'title' => $title,
                    'origin_city_id' => $city('Kota Medan'),
                    'destination_city_id' => $city($destination),
                    'depart_date' => $depart,
                    'return_date' => $depart->copy()->addDays(4),
                    'close_order_at' => $status === TripStatus::Closed ? now()->subHour() : $depart->copy()->subDay()->setTime(20, 0),
                    'estimated_arrival_date' => $depart->copy()->addDays(7),
                    'status' => $status,
                    'published_at' => now()->subDays(3),
                ]);
            });

            $products = $trips->mapWithKeys(fn (Trip $trip) => [$trip->id => Product::factory()->count(4)->create([
                'trip_id' => $trip->id, 'category_id' => $categories->random(),
            ])]);

            // Order di berbagai status supaya setiap layar punya contoh.
            $statuses = [
                [OrderStatus::PendingPayment, 0], [OrderStatus::WaitingVerification, 1], [OrderStatus::Paid, 2],
                [OrderStatus::Purchased, 0], [OrderStatus::ReadyForPickup, 1], [OrderStatus::Shipped, 2],
                [OrderStatus::Delivered, 0], [OrderStatus::Completed, 3], [OrderStatus::Completed, 3], [OrderStatus::Cancelled, 1],
            ];
            foreach ($statuses as $i => [$status, $tripIndex]) {
                $this->order($trips[$tripIndex], $buyers[$i % $buyers->count()], $products[$trips[$tripIndex]->id], $status);
            }

            // Ulasan untuk order selesai.
            Order::query()->where('status', OrderStatus::Completed)->get()->each(function (Order $order, $i) {
                Review::query()->forceCreate([
                    'order_id' => $order->id, 'buyer_id' => $order->buyer_id, 'seller_id' => $order->seller_id,
                    'rating' => 5 - $i, 'rating_accuracy' => 5, 'rating_communication' => 5, 'rating_timeliness' => 4, 'rating_packaging' => 5,
                    'comment' => $i === 0 ? 'Barang sesuai, kemasan rapi, cepat balas chat. Mantap!' : 'Sampai dengan aman, harga sesuai struk.',
                    'tags' => ['Sesuai deskripsi', 'Fast response'],
                ]);
                app(ReviewService::class)->recalculate($order->seller_id);
            });

            // Contoh percakapan pembeli–penjual dan bantuan admin.
            $chat = app(ChatService::class);
            $conversation = $chat->startBuyerSeller($buyers[0], $sellers[0]);
            $chat->send($conversation, $buyers[0], 'Kak, kue Kartika Sari masih bisa dititip 2 kotak?');
            $chat->send($conversation, $sellers[0], 'Masih kak, kuota sisa 5. Silakan checkout ya 🙏');
            $support = $chat->startSupport($buyers[1], 'Cara upload bukti transfer');
            $chat->send($support, $buyers[1], 'Halo admin, bukti transfer harus format apa ya?');

            $sellers->each(fn ($seller) => app(SellerStatsService::class)->recalculate($seller->sellerProfile));

            $this->command?->info('Data demo siap. Login: admin@jastipku.test / rina@jastipku.test / hanif@jastipku.test — password: '.self::PASSWORD);
            $this->command?->warn('Admin wajib menyiapkan 2FA (aplikasi authenticator) saat pertama masuk /admin.');
        });
    }

    private function order(Trip $trip, User $buyer, $products, OrderStatus $status): void
    {
        $items = $products->take(2);
        $subtotal = 0;
        $fees = 0;
        foreach ($items as $product) {
            $subtotal += $product->estimated_price;
            $fees += $product->jastip_fee;
        }
        $pickup = $trip->pickupPoints()->first();

        $order = Order::factory()->create([
            'buyer_id' => $buyer->id, 'trip_id' => $trip->id, 'seller_id' => $trip->seller_id, 'status' => $status,
            'subtotal_estimated' => $subtotal, 'fee_total' => $fees, 'grand_total' => $subtotal + $fees,
            'fulfillment_method' => FulfillmentMethod::Pickup, 'pickup_point_id' => $pickup?->id,
            'completed_at' => $status === OrderStatus::Completed ? now()->subDays(2) : null,
            'created_at' => now()->subDays(rand(0, 40)),
        ]);

        foreach ($items as $product) {
            OrderItem::factory()->create([
                'order_id' => $order->id, 'product_id' => $product->id, 'product_name_snapshot' => $product->name,
                'qty' => 1, 'estimated_price' => $product->estimated_price, 'jastip_fee' => $product->jastip_fee,
            ]);
            if (! in_array($status, [OrderStatus::PendingPayment, OrderStatus::Cancelled], true)) {
                $product->increment('sold_count');
            }
        }

        if (! in_array($status, [OrderStatus::PendingPayment, OrderStatus::Cancelled], true)) {
            Payment::query()->forceCreate([
                'order_id' => $order->id, 'type' => PaymentType::Payment, 'amount' => $order->grand_total, 'provider' => 'manual',
                'status' => $status === OrderStatus::WaitingVerification ? PaymentStatus::Waiting : PaymentStatus::Accepted,
                'verified_at' => $status === OrderStatus::WaitingVerification ? null : now(),
            ]);
        }

        OrderStatusHistory::query()->forceCreate([
            'order_id' => $order->id, 'from_status' => null, 'to_status' => $status, 'actor_id' => null, 'note' => 'Data demo',
        ]);
    }
}
