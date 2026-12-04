<?php

namespace Database\Seeders;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\PaymentType;
use App\Enums\ShippingMethod;
use App\Enums\TripStatus;
use App\Models\Banner;
use App\Models\Category;
use App\Models\City;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\PickupPoint;
use App\Models\Product;
use App\Models\Review;
use App\Models\Trip;
use App\Models\User;
use App\Services\ChatService;
use App\Services\ReviewService;
use App\Services\SellerStatsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data demo untuk mencoba aplikasi secara lokal (desain §6):
 * 1 admin, 3 penjual terverifikasi, 5 pembeli, trip di berbagai status, order di berbagai status, ulasan, chat,
 * 3 banner beranda. Produk & trip memakai nama/harga yang realistis dan gambar ilustrasi dari
 * database/seeders/demo-images (disalin ke disk public).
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
            User::factory()->admin()->create([
                'name' => 'Admin JastipKu', 'email' => 'admin@jastipku.test', 'password' => self::PASSWORD,
            ]);

            $cities = City::query()->whereIn('name', ['Kota Medan', 'Kota Bandung', 'Kota Yogyakarta', 'Kota Denpasar', 'Kota Jakarta Selatan', 'Kota Surabaya'])
                ->get()->keyBy('name');
            $city = fn (string $name) => $cities[$name]->id ?? City::query()->inRandomOrder()->value('id');
            $category = fn (string $name) => Category::query()->where('name', $name)->value('id') ?? Category::query()->where('is_restricted', false)->value('id');
            $medan = $city('Kota Medan');

            // Semua jastiper berdomisili di Medan: berangkat ke kota tujuan, belanja, lalu pulang dan barang diambil/dikirim dari Medan.
            $sellers = collect([
                ['Rina Marlina', 'rina@jastipku.test', 'Jastip Rina Medan', 'Langganan bolak-balik Medan–Bandung sejak 2021. Struk selalu difoto, barang dibungkus bubble wrap.',
                    'BCA', '8410293756', 'Jl. Setia Budi No. 27, Tanjung Rejo, Medan Sunggal', 'Ruko cat krem sebelah apotek', 'Senin–Sabtu 10.00–20.00'],
                ['Bayu Prasetyo', 'bayu@jastipku.test', 'Bayu Titip Nusantara', 'Jastip oleh-oleh & fashion dari Jogja dan Jakarta. Fast response 08.00–22.00.',
                    'BRI', '0123018845502', 'Jl. Dr. Mansyur No. 88, Padang Bulan, Medan Baru', 'Seberang gerbang kampus, pagar hitam', 'Setiap hari 09.00–21.00'],
                ['Sari Wulandari', 'sari@jastipku.test', 'Sari Jastip Bali', 'Pulang kampung ke Bali tiap bulan. Pie susu & kopi dibeli langsung dari toko asal.',
                    'Mandiri', '1060017734921', 'Jl. Gatot Subroto No. 145, Sei Sikambing, Medan Petisah', 'Lobi kantor lantai 1, titip ke resepsionis', 'Senin–Jumat 09.00–17.00'],
            ])->map(function ($row) use ($medan) {
                [$name, $email, $shop, $bio, $bank, $account, $address, $landmark, $hours] = $row;
                $seller = User::factory()->seller()->create(['name' => $name, 'email' => $email, 'password' => self::PASSWORD, 'city_id' => $medan]);
                $seller->sellerProfile->forceFill([
                    'shop_name' => $shop, 'bio' => $bio, 'city_id' => $medan,
                    'bank_name' => $bank, 'bank_account_no' => $account, 'bank_account_name' => $name,
                ])->save();
                PickupPoint::factory()->create([
                    'seller_id' => $seller->id, 'name' => $shop, 'address' => $address, 'city_id' => $medan,
                    'landmark_note' => $landmark, 'opening_hours' => $hours,
                ]);

                return $seller;
            });

            $buyers = collect(['Hanif Ramadhan', 'Putri Ayuningtyas', 'Dimas Saputra', 'Ayu Lestari', 'Rudi Hartono'])->map(fn ($name) => User::factory()->create([
                'name' => $name, 'email' => strtolower(strtok($name, ' ')).'@jastipku.test', 'password' => self::PASSWORD,
                'city_id' => $medan,
            ]));

            // [penjual, kota tujuan, status, judul, gambar sampul, kebijakan fee, deskripsi, produk]
            // Produk: [nama, gambar, kategori, harga estimasi, fee, kuota, berat gram, varian, deskripsi]
            $plans = [
                [0, 'Kota Bandung', TripStatus::Open, 'Jastip Bandung — brownies, bolen & kaos distro', 'bandung',
                    'Fee Rp8.000/item makanan, Rp15.000/item fashion.',
                    "Berangkat Jumat pagi, belanja Sabtu–Minggu di Dago, Cihampelas, dan toko kue legendaris.\nMakanan dibeli H-1 pulang supaya tetap segar. Harga mengikuti struk; selisih dikembalikan.", [
                        ['Brownies Kukus Coklat Original', 'brownies-kukus-coklat', 'Makanan & Oleh-oleh', 38000, 8000, 15, 600, null, 'Brownies kukus lembut ukuran 20×10 cm. Tahan 4 hari di suhu ruang, 7 hari di kulkas.'],
                        ['Bolen Pisang Coklat Keju isi 10', 'bolen-pisang-coklat-keju', 'Makanan & Oleh-oleh', 45000, 8000, 12, 500, null, 'Kulit pastry berlapis, isi pisang dengan coklat dan keju. Paling enak dihangatkan 5 menit di oven.'],
                        ['Kaos Distro Bandung Katun Combed 30s', 'kaos-distro-bandung', 'Fashion', 95000, 15000, 10, 250, 'S, M, L, XL', 'Sablon plastisol, bahan adem. Lingkar dada: S 92 cm, M 96 cm, L 102 cm, XL 108 cm.'],
                        ['Keripik Pedas Level 5 200 gr', 'keripik-pedas-level-5', 'Makanan & Oleh-oleh', 22000, 5000, 25, 250, 'Level 3, Level 5', 'Keripik singkong iris tipis dengan bumbu cabai dan daun jeruk. Kemasan zip lock.'],
                    ]],
                [1, 'Kota Yogyakarta', TripStatus::Open, 'Jastip Jogja — bakpia, gudeg kaleng & batik', 'yogyakarta',
                    'Fee 10% dari harga barang, minimal Rp7.000/item.',
                    "Belanja di sentra bakpia Pathuk dan Pasar Beringharjo.\nBakpia dibeli hari terakhir; batik bisa request motif lewat chat.", [
                        ['Bakpia Kacang Hijau isi 20', 'bakpia-kacang-hijau', 'Makanan & Oleh-oleh', 40000, 7000, 20, 550, null, 'Bakpia klasik isi kacang hijau, kulit tipis. Tahan 5 hari tanpa pengawet.'],
                        ['Bakpia Coklat Susu Keju isi 20', 'bakpia-coklat-susu-keju', 'Makanan & Oleh-oleh', 48000, 7000, 20, 550, null, 'Isi campuran coklat, susu, dan keju yang lumer. Varian paling laris untuk oleh-oleh anak.'],
                        ['Gudeg Kaleng Siap Saji 400 gr', 'gudeg-kaleng', 'Makanan & Oleh-oleh', 35000, 7000, 15, 450, 'Original, Pedas', 'Gudeg nangka muda dengan krecek dan telur. Tahan 1 tahun, tinggal dihangatkan.'],
                        ['Kemeja Batik Cap Pria Lengan Pendek', 'kemeja-batik-cap', 'Fashion', 150000, 20000, 8, 300, 'M, L, XL, XXL', 'Batik cap katun primisima, motif parang. Ada kantong dada, kancing batok.'],
                    ]],
                [2, 'Kota Denpasar', TripStatus::Open, 'Jastip Bali — pie susu, kopi Kintamani & kain pantai', 'denpasar',
                    'Fee Rp8.000/item, kopi & coklat Rp10.000/item.',
                    "Belanja di Denpasar dan Kintamani. Pie susu dibeli fresh sehari sebelum pulang.\nKopi bisa request digiling atau biji utuh.", [
                        ['Pie Susu Original isi 25', 'pie-susu-original', 'Makanan & Oleh-oleh', 55000, 8000, 20, 600, null, 'Pie susu ukuran kecil, renyah di pinggir dan lembut di tengah. Tahan 7 hari.'],
                        ['Kopi Arabika Kintamani 250 gr', 'kopi-arabika-kintamani', 'Makanan & Oleh-oleh', 85000, 10000, 15, 300, 'Biji utuh, Giling halus', 'Arabika single origin dengan rasa jeruk dan asam segar. Roasting medium.'],
                        ['Kain Pantai Bali Motif Bunga', 'kain-pantai-bali', 'Fashion', 45000, 8000, 20, 250, 'Biru, Coral, Kuning', 'Kain rayon 110×180 cm, bisa jadi sarung pantai atau taplak. Warna tidak luntur.'],
                        ['Coklat Batang Susu Keju 100 gr', 'coklat-batang-susu-keju', 'Makanan & Oleh-oleh', 35000, 10000, 30, 150, null, 'Coklat susu dengan potongan keju, buatan pabrik coklat lokal Bali. Simpan di tempat sejuk.'],
                    ]],
                [0, 'Kota Surabaya', TripStatus::Finished, 'Jastip Surabaya — almond crispy, sambal & kerupuk', 'surabaya',
                    'Fee Rp8.000/item.',
                    'Trip sudah selesai. Terima kasih untuk semua yang sudah titip!', [
                        ['Almond Crispy Keju 100 gr', 'almond-crispy-keju', 'Makanan & Oleh-oleh', 60000, 8000, 20, 150, null, 'Lembaran tipis renyah bertabur almond dan keju.'],
                        ['Sambal Bawang Botol 200 gr', 'sambal-bawang', 'Makanan & Oleh-oleh', 40000, 8000, 20, 350, 'Original, Extra Pedas', 'Sambal bawang dengan minyak, pedas gurih. Botol kaca disegel dan dibungkus bubble wrap.'],
                        ['Lapis Kukus Pandan', 'lapis-kukus-pandan', 'Makanan & Oleh-oleh', 50000, 8000, 10, 700, null, 'Lapis kukus lembut rasa pandan, ukuran 20×10 cm. Tahan 3 hari.'],
                        ['Kerupuk Udang Sidoarjo 500 gr', 'kerupuk-udang-sidoarjo', 'Makanan & Oleh-oleh', 45000, 8000, 15, 550, null, 'Kerupuk udang mentah, tinggal digoreng. Kadar udang tinggi.'],
                    ]],
                [1, 'Kota Jakarta Selatan', TripStatus::Closed, 'Jastip Jakarta — sneakers lokal & skincare', 'jakarta-selatan',
                    'Fee Rp15.000/item, sepatu Rp30.000/pasang.',
                    'Belanja di Blok M dan Kemang. Order sudah ditutup, barang sedang dibelikan.', [
                        ['Sneakers Canvas Navy', 'sneakers-canvas-navy', 'Fashion', 350000, 30000, 6, 900, '39, 40, 41, 42, 43', 'Sneakers kanvas brand lokal, sol karet vulkanisir. Ukuran normal, sesuai panjang kaki.'],
                        ['Serum Niacinamide 10% 20 ml', 'serum-niacinamide', 'Kosmetik & Skincare', 89000, 15000, 12, 100, null, 'Serum untuk mencerahkan dan menyamarkan noda. Sudah BPOM, segel utuh.'],
                        ['Sunscreen SPF 50 PA++++ 50 ml', 'sunscreen-spf-50', 'Kosmetik & Skincare', 65000, 15000, 15, 80, null, 'Sunscreen gel ringan, tidak lengket, tanpa whitecast. Sudah BPOM.'],
                        ['Tote Bag Kanvas Jakarta', 'tote-bag-kanvas', 'Fashion', 120000, 15000, 10, 300, null, 'Tote bag kanvas 12 oz, ukuran 38×40 cm, ada kantong dalam dan resleting.'],
                    ]],
            ];

            $trips = collect();
            $products = [];
            foreach ($plans as [$sellerIndex, $destination, $status, $title, $cover, $feePolicy, $description, $items]) {
                $seller = $sellers[$sellerIndex];
                $finished = $status === TripStatus::Finished;
                $depart = $finished ? now()->subDays(30)->startOfDay() : now()->addDays(rand(5, 14))->startOfDay();

                $trip = Trip::factory()->create([
                    'seller_id' => $seller->id,
                    'title' => $title,
                    'origin_city_id' => $medan,
                    'destination_city_id' => $city($destination),
                    'depart_date' => $depart,
                    'return_date' => $depart->copy()->addDays(4),
                    'close_order_at' => $status === TripStatus::Closed ? now()->subHour() : $depart->copy()->subDay()->setTime(20, 0),
                    'estimated_arrival_date' => $depart->copy()->addDays(7),
                    'quota_orders' => 30,
                    'shipping_methods' => [ShippingMethod::Courier->value, ShippingMethod::Pickup->value],
                    'fee_policy' => $feePolicy,
                    'description' => $description,
                    'cover_path' => $this->copyImage("trips/{$cover}.webp", 'trips'),
                    'status' => $status,
                    'published_at' => now()->subDays(3),
                ]);
                $trip->pickupPoints()->attach(PickupPoint::query()->where('seller_id', $seller->id)->value('id'));

                $products[$trip->id] = collect($items)->map(function ($item) use ($trip, $category) {
                    [$name, $image, $categoryName, $price, $fee, $quota, $weight, $variants, $productDescription] = $item;
                    $product = Product::factory()->create([
                        'trip_id' => $trip->id, 'category_id' => $category($categoryName), 'name' => $name,
                        'description' => $productDescription, 'estimated_price' => $price, 'jastip_fee' => $fee,
                        'quota' => $quota, 'weight_gram' => $weight, 'variants' => $variants,
                    ]);
                    $product->images()->create(['path' => $this->copyImage("products/{$image}.webp", 'products'), 'sort' => 0]);

                    return $product;
                });
                $trips->push($trip);
            }

            // Banner beranda (1600×600, konten di zona aman 16:9 untuk HP).
            foreach ([
                ['Cari jastiper ke kota tujuanmu', 'cari-trip', '/trips'],
                ['Ambil di tempat atau dikirim', 'ambil-atau-kirim', null],
                ['Jastiper terverifikasi & berating', 'jastiper-terverifikasi', '/trips'],
            ] as $sort => [$bannerTitle, $image, $link]) {
                (new Banner(['title' => $bannerTitle, 'link_url' => $link, 'sort' => $sort, 'is_active' => true]))
                    ->forceFill(['path' => $this->copyImage("banners/{$image}.webp", 'banners')])->save();
            }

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
                    'comment' => $i === 0
                        ? 'Almond crispy-nya masih renyah, sambalnya dibungkus bubble wrap berlapis jadi aman. Kak Rina juga kirim foto struk. Pasti titip lagi!'
                        : 'Sampai dengan aman dan harga sesuai struk. Cuma pengambilannya mundur sehari dari jadwal, tapi dikabari lewat chat.',
                    'tags' => $i === 0 ? ['Sesuai deskripsi', 'Fast response', 'Packing rapi'] : ['Sesuai estimasi harga'],
                ]);
                app(ReviewService::class)->recalculate($order->seller_id);
            });

            // Contoh percakapan pembeli–penjual dan bantuan admin.
            $chat = app(ChatService::class);
            $conversation = $chat->startBuyerSeller($buyers[0], $sellers[0]);
            $chat->send($conversation, $buyers[0], 'Kak, brownies kukusnya masih bisa dititip 2 kotak? Sampai Medan masih aman nggak ya?');
            $chat->send($conversation, $sellers[0], 'Masih kak 🙏 Aku belinya hari terakhir, jadi sampai Medan masih 3 hari lagi sebelum kedaluwarsa. Silakan checkout ya.');
            $support = $chat->startSupport($buyers[1], 'Cara upload bukti transfer');
            $chat->send($support, $buyers[1], 'Halo admin, bukti transfer bisa pakai screenshot m-banking atau harus foto struk ATM?');

            $sellers->each(fn ($seller) => app(SellerStatsService::class)->recalculate($seller->sellerProfile));

            $this->command?->info('Data demo siap. Login: admin@jastipku.test / rina@jastipku.test / hanif@jastipku.test — password: '.self::PASSWORD);
        });
    }

    /** Salin gambar demo (database/seeders/demo-images) ke disk public; kembalikan path relatifnya. */
    private function copyImage(string $source, string $dir): string
    {
        $path = "{$dir}/demo-".basename($source);
        Storage::disk('public')->put($path, file_get_contents(database_path("seeders/demo-images/{$source}")));

        return $path;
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
