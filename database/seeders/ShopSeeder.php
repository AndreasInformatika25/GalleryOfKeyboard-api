<?php

namespace Database\Seeders;

use App\Http\Controllers\Api\V1\ProductImageController;
use App\Models\Address;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Transaction;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ShopSeeder extends Seeder
{
    public function run(): void
    {
        $assetsRoot = database_path('seeders/assets');
        $disk = Storage::disk('public');

        /**
         * =================================================================
         * DAFTAR KATEGORI & PRODUK (EDIT BAGIAN INI SAJA)
         * -----------------------------------------------------------------
         * - Key utama (mis. 'Keyboard') harus sama persis dengan nama
         *   kategori di tabel `product_categories`.
         * - 'folder' adalah path RELATIF dari `database/seeders/assets/`
         *   Contoh:
         *     database/seeders/assets/Keyboard/Keychron K2/ -> 'Keyboard/Keychron K2'
         *     database/seeders/assets/Fantech AC701/        -> 'Fantech AC701'
         * - Di dalam folder produk taruh 1-6 gambar (1.jpg, 2.jpg, ...).
         *   File paling pertama otomatis jadi foto utama (`is_primary`).
         * - 'cover' pada kategori bersifat opsional (hapus/null jika tidak ada).
         * =================================================================
         */
        $catalog = [
            'Keyboard' => [
                'description' => 'Mechanical keyboard berbagai layout untuk kerja dan gaming.',
                'cover' => 'Keyboard/Cover.jpg',
                'products' => [
                    [
                        'name' => 'Dareu Flex75',
                        'price' => 524900,
                        'stock' => 10,
                        'folder' => 'Keyboard/Dareu Flex75',
                        'description' => <<<'TXT'
                            Keyboard mekanikal 75% (80 tombol) dengan switch linear Leobog Seiya/Star Vector atau Reaper yang mulus, keycap PBT double-shot tahan lama, dan konstruksi Gasket Mount solid tanpa suara derit. Hot-swappable 5-pin dengan PCB south-facing, pelat polikarbonat, serta lapisan busa Poron, IXPE, dan film PET untuk pengalaman mengetik yang konsisten. Dilengkapi RGB 16 efek, lampu strip samping, LED Caps Lock, layar LED, dan kenop putar.

                            Spesifikasi: Konektivitas 3 mode (Type-C, 2.4G, Bluetooth) · 80 tombol · key travel 4,0 mm · baterai 4000mAh · hot-swappable · RGB 16,8 juta warna · dimensi 322,7 × 143,2 × 43,1 mm · berat ±975g · kompatibel Windows/Android/iOS/macOS · warna Hitam, Putih, Pure White.

                            Isi Paket: Panduan pengguna, kabel USB Type-C, keycap puller.

                            Garansi: Resmi 24 bulan; penukaran unit baru (1-for-1) dalam 6 bulan untuk cacat produksi.                            
                        TXT,
                    ],
                    [
                        'name' => 'Fantech Atom Pro79',
                        'price' => 449900,
                        'stock' => 3,
                        'folder' => 'Keyboard/Fantech Atom Pro79',
                        'description' => <<<'TXT'
                            GARANSI RESMI FANTECH INDONESIA 1 TAHUN

                            Wireless Mechanical Keyboard
                            75% Layout with Smart Display

                            SPEC
                            - Smart Display (Home, Customized GIF, System Switching, Voice and Languange)
                            - 3 Mode (2.4GHz, BT, Wired)
                            - 5 Pin Hot-Swappable Switch
                            - Switch (Huano Blue and Red)
                            - ARGB Lighting
                            - Multimedia Keys
                            - XDA Keycaps Profile
                            - Multi Function Rotary Encoder
                            - Supported : Macos, Windows
                            - Software Available                          
                        TXT,
                    ],
                    [
                        'name' => 'FURYCUBE M68HE',
                        'price' => 549900,
                        'stock' => 12,
                        'folder' => 'Keyboard/FURYCUBE M68HE',
                        'description' => <<<'TXT'
                            Brand: FURYCUBE
                            Product Model:M68HE
                            Number of keys: (keys)
                            Key Type: Mechanical Switch
                            Key life: 50 million times
                            Switch: Magnetic Switch
                            Connection method: wired
                            Keycap material: PBT
                            Cable length: 1.5 (meter)
                            Size: 35 x 15 x 6CM
                            Lighting effects:22 Types
                            Backlight effect: RGB, creating an e-sports lighting atmosphere
                            Support system:Win7/Win8/Win10/Win11/Mac/Vista/Andriod


                            Packing list
                            1* Keyboard
                            1* two switch
                            1* shaft puller
                            1* 1.5mType-C cable
                            1* instruction manual           
                        TXT,
                    ],
                    [
                        'name' => 'Sades Ryunix YUZEN XO-787',
                        'price' => 399900,
                        'stock' => 20,
                        'folder' => 'Keyboard/Sades Ryunix YUZEN XO-787',
                        'description' => <<<'TXT'
                            Spesifikasi
                            * Layout : TKL (87 Keys)
                            * Connection : Tri-Mode Connection (2.4GHz Wireless, Bluetooth, Wired)
                            * Socket : Kailh Socket
                            * Hot-Swappable : Yes, Universal Hot-Swappable (5-pin)
                            * PCB : South Facing PCB
                            * Structure : Gasket Structure
                            * Switch : KTT Coconut Latte - Linear (Black-Purple) | KTT Baby Blue - Tactile (Black-Blue)
                            * Keycaps : Cherry Profile Keycaps (Dual-Tone Color) (No-Shine Through)
                            * Lighting : Single White Lighting
                            * Software : Web Driver (dikirimkan menyusul)
                            * Package Content : Keyboard Ryunix Yuzen, Additional Keycaps (Black Color), Additional Switch, Cable, Switchpuller/Keypuller, Manual Book
                        TXT,
                    ],
                    [
                        'name' => 'Vortex Series Mono V2 65%',
                        'price' => 349900,
                        'stock' => 20,
                        'folder' => 'Keyboard/Vortex Series Mono V2 65',
                        'description' => <<<'TXT'
                            * SPECIFICATION :
                            - 3 Layout Options
                            - Innovative Gasket Mounted (Silicone Gasket Socks) Structure for Enhanced Typing Experience
                            - Advanced Multi-Layered Sound Absorption Filling
                            - Flex Cut PC Plate
                            - Dual-Tone PBT DoubleShot Keycaps for Durability and Aesthetic Appeal
                            - OEM Profile Keycaps for Comfortable Typing
                            - South Facing LED per key with Single Colour White LED
                            - Music Rythm Software Support
                            - Software Support
                            - Detachable Wired Type C Connectivity
                            - Hotswappable Universal 5 Pin for Effortless Key Switch Replacement
                            - Expertly Tuned Stabilizers for Smooth and Consistent Keystrokes
                            - Full Keys Anti Ghosting (NKRO)

                            * WHAT'S IN THE BOX ?
                            - 1x Mono Series Keyboard
                            - 1x Soft CPE Plastic Cover
                            - 1x Manual Book
                            - 1x Type C Cable
                            - 2x Extra JX Jade White Switch
                            - 1x Switch Puller
                            - 1x Keycaps Puller  
                        TXT,
                    ],
                ],
            ],

            'Accessories' => [
                'description' => 'Coiled cabel, wristpad, deskmat, and others.',
                'cover' => 'Accessories/Cover.jpg',
                'products' => [
                    // Sesuaikan prefix 'Aksesori/' di 'folder' kalau memang ada di dalam subfolder Aksesori
                    [
                        'name' => 'Fantech AC701',
                        'price' => 129000,
                        'stock' => 15,
                        'folder' => 'Accessories/Fantech AC701',
                        'description' => <<<'TXT'
                            TECHNICAL SPECIFICATION
                            Model Number : AC701
                            Cable Material : Double-Sleeved Braided Cable
                            Connector Type : 4-Pin GX12 Aviator Detachable Connector
                            Plug Type : Gold Plated USB-C and USB-A 2.0
                            USB Material : Aluminium USB Housing
                            Interface Support : USB-C, USB-A
                            Total Cable Length (Including Coils) : 179cm + 2cm
                            Coil Length : 15cm
                            Coil Diameter : 20mm
                            Compatibility : Compatible with Fantech Keyboards Compatible with most USB-C Mechanical Keyboards

                            Kabel Double Sleeved & Reversed Coil
                            AC701 didesain dengan dua lapisan pelindung yang terdiri dari PET mesh dan braided cable yang siap menjaga coil cable agar tetap awet dan tahan lama untuk penggunaan jangka panjang. Semakin awet dengan reversed coilnya yang mencegah kabel cepat merenggang.
                            Type-C dan USB-A Alumunium Serta Konektor GX12 Detachable
                            AC01 menggunakan kabel Type-C dan USB-A yang gampang banget buat disambungin. Dilengkapi juga dengan konektor GX12 yang bisa dilepas pasang dengan ukuran yang ideal jadi gaperlu takut kabel kependekan.
                            Desain Aesthetic
                            Coiled Cable AC701 memiliki desain yang aesthetic dengan beberapa pilihan warna yang cocok dengan berbagai macam keyboard mechanical. Lengkapi gaming setup kamu dengan AC701 agar semakin aesthetic dan tidak membosankan!
                            TXT,
                    ],
                    [
                        'name' => 'MYNK Keyboard Mat',
                        'price' => 39000,
                        'stock' => 4,
                        'folder' => 'Accessories/MYNK Keyboard Mat',
                        'description' => <<<'TXT'
                            Spesifikasi:
                            - Size 36,5 x 15 cm
                            - Thickness 3mm
                            - Compatible with Layout 60% / 65% / 75%
                            - Material Felt with Rubber Bottom
                            - Anti-Slip
                        TXT,
                    ],
                    [
                        'name' => 'MYNK Straight Cable Type-C with YC8 Aviator',
                        'price' => 224000,
                        'stock' => 12,
                        'folder' => 'Accessories/MYNK Straight Cable Type-C with YC8 Aviator',
                        'description' => <<<'TXT'
                            Specs:
                            - USB A to USB C
                            - 4-Pin YC8 Aviator Detachable Connector
                            - Aluminium USB Housing
                            - USB Type C to YC8 Aviator: 15cm
                            - YC8 to USB A: 155cm
                            - Total Length: 170cm
                            - Double Sleeved Braided Cable
                        TXT,
                    ],
                    [
                        'name' => 'Press Play Retro Macintosh',
                        'price' => 149000,
                        'stock' => 3, // stok rendah (<= 5)
                        'folder' => 'Accessories/Press Play Retro Macintosh',
                        'description' => <<<'TXT'
                            Artisan Keycap untuk mechanical keyboard switch yang cherry stem fit

                            - Include:
                            * 1u 'Macintosh' artisan keycap
                            * 1.5u 'Keyboard' artisan keycap
                            - High quality plastic mold
                            - Magnetic removeable keyboard accessory
                            - 3 interchangeable cards for monitor
                            - Shine through monitor finishing
                            - Secure foam box packaging
                        TXT,
                    ],
                    [
                        'name' => 'RYUNIX Wristpad SOBI XC2',
                        'price' => 119000,
                        'stock' => 0, // contoh stok habis
                        'folder' => 'Accessories/RYUNIX Wristpad SOBI XC2',
                        'description' => <<<'TXT'
                                     WRISTPAD X CLEANING KIT serbaguna RYUNIX SOBI XC Series hadir sebagai kombinasi wrist rest premium dan cleaning kit multifungsi dalam satu produk. Dengan desain elegan, Magnetic Snap Lid, serta Phone Holder di sisi kiri dan kanan, SOBI menjadi solusi praktis untuk menjaga meja kerja tetap rapi sekaligus meningkatkan kenyamanan saat menggunakan keyboard.

                                     SOBI XC2 : 360x73x23mm (Recommended for 75% / TKL Layout)

                                     Di dalamnya tersedia cleaning kit lengkap untuk membersihkan keyboard, earphone, smartphone, kamera, dan berbagai gadget lainnya. Mulai dari spray, brush lembut, pembersih port Type-C dan iPhone, keycap puller, switch puller, kain microfiber, hingga berbagai alat pembersih detail lainnya. Semua tersusun rapi dalam satu wadah yang ringkas, mudah dibawa, dan mudah disimpan.
                        TXT,
                    ],
                ],
            ],

            'Switch' => [
                'description' => 'Make the other inputs fill in using our switch.',
                'cover' => 'Switch/Cover.jpg',
                'products' => [
                    [
                        'name' => 'KTT Creamy Yellow Pro',
                        'price' => 2800,
                        'stock' => 220,
                        'folder' => 'Switch/KTT Creamy Yellow Pro',
                        'description' => <<<'TXT'
                                     
                        TXT,
                    ],
                    [
                        'name' => 'KTT Mango Pomelo',
                        'price' => 3200,
                        'stock' => 250,
                        'folder' => 'Switch/KTT Mango Pomelo',
                        'description' => <<<'TXT'
                                     
                        TXT,
                    ],
                    [
                        'name' => 'MAGEGEE Purple Rose',
                        'price' => 2300,
                        'stock' => 350,
                        'folder' => 'Switch/MAGEGEE Purple Rose',
                        'description' => <<<'TXT'
                                     
                        TXT,
                    ],
                    [
                        'name' => 'Press Play VAPORWAVE',
                        'price' => 5800,
                        'stock' => 440,
                        'folder' => 'Switch/Press Play VAPORWAVE',
                        'description' => <<<'TXT'
                                     
                        TXT,
                    ],
                    [
                        'name' => 'RoyalKludge Chartreuse',
                        'price' => 3200,
                        'stock' => 4,
                        'folder' => 'Switch/RoyalKludge Chartreuse',
                        'description' => <<<'TXT'
                                     
                        TXT,
                    ],
                ],
            ],

            'Keycaps' => [
                'description' => 'Make your keyboard feel brand new with our keycaps.',
                'cover' => 'Keycaps/Cover.jpg',
                'products' => [
                    [
                        'name' => 'FURYCUBE Comics',
                        'price' => 179000,
                        'stock' => 100,
                        'folder' => 'Keycaps/FURYCUBE Comics',
                        'description' => <<<'TXT'
                                     
                            TXT,
                    ],
                    [
                        'name' => 'GMK CYL Divinapapaya',
                        'price' => 905999,
                        'stock' => 20,
                        'folder' => 'Keycaps/GMK CYL Divinapapaya',
                        'description' => <<<'TXT'
                                     
                            TXT,
                    ],
                    [
                        'name' => 'Press Play PPBT MATCHA',
                        'price' => 449999,
                        'stock' => 14,
                        'folder' => 'Keycaps/Press Play PPBT MATCHA',
                        'description' => <<<'TXT'
                                     
                            TXT,
                    ],
                    [
                        'name' => 'Press Play PPBT UBE',
                        'price' => 459999,
                        'stock' => 6,
                        'folder' => 'Keycaps/Press Play PPBT UBE',
                        'description' => <<<'TXT'
                                     
                            TXT,
                    ],
                ],
            ],
        ];

        $products = collect();
        $firstSeededImageSource = null;
        $totalImagesCopied = 0;

        foreach ($catalog as $categoryName => $categoryData) {
            $categorySlug = Str::slug($categoryName) ?: 'kategori';

            // Pakai kategori yang sudah ada di DB; buat baru hanya kalau belum ada
            $category = ProductCategory::firstOrCreate(
                ['name' => $categoryName],
                ['description' => Str::limit($categoryData['description'] ?? "Kategori {$categoryName}", 255, '')]
            );

            $categoryCoverSource = null;
            if (!empty($categoryData['cover'])) {
                $explicitCover = $assetsRoot . '/' . ltrim($categoryData['cover'], '/');
                if (File::isFile($explicitCover)) {
                    $categoryCoverSource = $explicitCover;
                } else {
                    $this->command?->warn("Cover kategori '{$categoryName}' tidak ditemukan: {$explicitCover}");
                }
            }

            foreach ($categoryData['products'] as $item) {
                $product = Product::updateOrCreate(
                    [
                        'product_category_id' => $category->id,
                        'name' => $item['name'],
                    ],
                    [
                        'price' => $item['price'],
                        'stock' => $item['stock'],
                        'description' => isset($item['description'])
                            ? trim(str_replace(["\r\n", "\r"], "\n", $item['description']))
                            : null,
                    ]
                );

                // Masukkan 4-6 gambar produk dari folder asset
                if (!empty($item['folder'])) {
                    $productDir = $assetsRoot . '/' . trim($item['folder'], '/');

                    if (File::isDirectory($productDir)) {
                        $allImages = $this->getSortedImages($productDir);

                        if (count($allImages) > ProductImageController::MAX_IMAGES) {
                            $this->command?->warn(
                                "Produk '{$item['name']}' punya " . count($allImages)
                                . ' gambar; hanya ' . ProductImageController::MAX_IMAGES . ' gambar pertama yang dipakai.'
                            );
                        }

                        $imageFiles = array_slice($allImages, 0, ProductImageController::MAX_IMAGES);
                        $productSlug = Str::slug($item['name']) ?: 'produk-' . $product->id;

                        foreach ($imageFiles as $imgIndex => $sourcePath) {
                            $ext = strtolower(pathinfo($sourcePath, PATHINFO_EXTENSION));
                            $rawBase = pathinfo($sourcePath, PATHINFO_FILENAME);
                            $safeBase = Str::slug($rawBase) ?: 'img-' . ($imgIndex + 1);
                            $targetPath = "products/{$categorySlug}/{$productSlug}/{$safeBase}.{$ext}";

                            $disk->put($targetPath, File::get($sourcePath));
                            $totalImagesCopied++;

                            $product->images()->updateOrCreate(
                                ['image_path' => $targetPath],
                                [
                                    'sort_order' => $imgIndex,
                                    'is_primary' => $imgIndex === 0,
                                ]
                            );

                            $firstSeededImageSource ??= $sourcePath;
                            $categoryCoverSource ??= $sourcePath;
                        }

                        if (!empty($imageFiles)) {
                            $product->syncPrimaryImage();
                        }
                    } else {
                        $this->command?->warn("Folder gambar untuk '{$item['name']}' tidak ditemukan: {$productDir}");
                    }
                }

                $products->push($product);
            }

            // Pasang cover kategori otomatis dari 'cover' eksplisit atau foto pertama produk pertama
            if ($categoryCoverSource !== null && !$category->image) {
                $coverExt = strtolower(pathinfo($categoryCoverSource, PATHINFO_EXTENSION));
                $coverPath = "product_categories/{$categorySlug}.{$coverExt}";
                $disk->put($coverPath, File::get($categoryCoverSource));
                $category->update(['image' => $coverPath]);
            }
        }

        if ($products->isEmpty()) {
            $this->command?->error('Tidak ada produk di dalam array $catalog.');
            return;
        }

        $this->command?->info("Berhasil seed {$products->count()} produk dan menyalin {$totalImagesCopied} file gambar.");

        // Siapkan 1 foto bukti retur demo di storage/app/public/transaction_returns/
        $demoReturnStoragePath = null;
        $returnsDir = $assetsRoot . '/_returns';
        $returnSource = File::isDirectory($returnsDir)
            ? ($this->getSortedImages($returnsDir)[0] ?? null)
            : null;
        $returnSource ??= $firstSeededImageSource;

        if ($returnSource !== null) {
            $retExt = strtolower(pathinfo($returnSource, PATHINFO_EXTENSION));
            $demoReturnStoragePath = "transaction_returns/demo-retur-1.{$retExt}";
            $disk->put($demoReturnStoragePath, File::get($returnSource));
        }

        // Seed akun customer, profil customer, dan alamat (tabel `addresses`)
        $buyers = collect([
            ['Andi Saputra', '081200000001', 'Jl. Ciledug Raya No. 12, Petukangan Utara', 'Jakarta Selatan', 'DKI Jakarta', '12260'],
            ['Budi Santoso', '081200000002', 'Jl. BSD Grand Boulevard No. 8', 'Tangerang', 'Banten', '15345'],
            ['Citra Lestari', '081200000003', 'Jl. Raya Serpong KM 7 No. 25', 'Tangerang Selatan', 'Banten', '15310'],
        ])->map(function ($row, $i) {
            [$name, $phone, $street, $city, $province, $postalCode] = $row;

            $user = User::firstOrCreate(
                ['email' => 'customer' . ($i + 1) . '@toko.com'],
                ['name' => $name, 'password' => 'password', 'role' => 'customer']
            );

            $user->customer()->firstOrCreate([], ['name' => $name, 'phone' => $phone]);

            $user->addresses()->firstOrCreate(
                ['label' => 'Rumah'],
                [
                    'recipient_name' => $name,
                    'phone' => $phone,
                    'address' => $street,
                    'city' => $city,
                    'province' => $province,
                    'postal_code' => $postalCode,
                    'is_default' => true,
                ]
            );

            if ($i === 0) {
                $user->addresses()->firstOrCreate(
                    ['label' => 'Kantor'],
                    [
                        'recipient_name' => $name,
                        'phone' => $phone,
                        'address' => 'Jl. Jend. Sudirman Kav. 52-53',
                        'city' => 'Jakarta Selatan',
                        'province' => 'DKI Jakarta',
                        'postal_code' => '12190',
                        'is_default' => false,
                    ]
                );
            }

            return $user->load(['customer', 'addresses']);
        });

        $couriers = ['reguler' => 15000, 'express' => 25000, 'same_day' => 40000];
        $courierKeys = array_keys($couriers);
        $paymentKeys = array_keys(config('shop.payment_methods')); // qris, bank_transfer, virtual_account

        // 9 status transaksi lengkap dengan lifecycle timestamp logis
        $demoPlans = [
            ['status' => 'selesai',               'days_ago' => 10, 'product_idx' => 0],
            ['status' => 'dikembalikan',          'days_ago' => 9,  'product_idx' => 1],
            ['status' => 'pengembalian_diajukan', 'days_ago' => 7,  'product_idx' => 2],
            ['status' => 'sampai',                'days_ago' => 2,  'product_idx' => 3],
            ['status' => 'dikirim',               'days_ago' => 3,  'product_idx' => 4],
            ['status' => 'diproses',              'days_ago' => 2,  'product_idx' => 5],
            ['status' => 'dibayar',               'days_ago' => 1,  'product_idx' => 6],
            ['status' => 'menunggu_pembayaran',   'days_ago' => 0,  'product_idx' => 7],
            ['status' => 'dibatalkan',            'days_ago' => 6,  'product_idx' => 8],
        ];

        foreach ($demoPlans as $i => $plan) {
            $status = $plan['status'];
            $buyer = $buyers[$i % $buyers->count()];
            $defaultAddress = $buyer->addresses->firstWhere('is_default', true) ?? $buyer->addresses->first();
            $product = $products[$plan['product_idx'] % $products->count()];
            $date = $plan['days_ago'] === 0 ? now()->subHours(4) : now()->subDays($plan['days_ago'])->setTime(10, 0);
            $subtotal = (float) $product->price * 2;
            $tax = round($subtotal * 0.10, 2);
            $courier = $courierKeys[$i % count($courierKeys)];
            $shippingCost = $couriers[$courier];
            $paidAt = in_array($status, ['menunggu_pembayaran', 'dibatalkan'], true) ? null : $date;
            $lifecycle = $this->buildLifecycleFields($status, $date);

            $transaction = Transaction::firstOrCreate(
                ['code' => 'TRX-DEMO-' . ($i + 1)],
                [
                    'customer_id' => $buyer->customer->id,
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'shipping_cost' => $shippingCost,
                    'total' => $subtotal + $tax + $shippingCost,
                    'status' => $status,
                    'payment_method' => $paymentKeys[$i % count($paymentKeys)],
                    'courier' => $courier,
                    'shipping_address' => $this->formatShippingAddress($defaultAddress),
                    'paid_at' => $paidAt,
                ]
            );

            if ($transaction->wasRecentlyCreated) {
                $transaction->items()->create([
                    'product_id' => $product->id,
                    'price' => $product->price,
                    'quantity' => 2,
                    'subtotal' => $subtotal,
                ]);

                $transaction->forceFill([
                    ...$lifecycle,
                    'created_at' => $date,
                    'updated_at' => $lifecycle['completed_at']
                        ?? $lifecycle['returned_at']
                        ?? $lifecycle['return_requested_at']
                        ?? $lifecycle['delivered_at']
                        ?? $date,
                ])->save();
            }

            if (
                $demoReturnStoragePath !== null
                && in_array($status, ['pengembalian_diajukan', 'dikembalikan'], true)
            ) {
                $transaction->returnImages()->firstOrCreate([
                    'image_path' => $demoReturnStoragePath,
                ]);
            }
        }

        // Data historis 12 bulan untuk grafik tren penjualan (idempotent)
        $monthlyPlan = [
            11 => [[0, 1], [3, 2]],
            10 => [[1, 1], [5, 3], [3, 1]],
            9  => [[2, 1], [6, 2]],
            8  => [[0, 2], [4, 2], [5, 2]],
            7  => [[1, 2], [3, 2]],
            6  => [[0, 1], [2, 1], [6, 2], [4, 1]],
            5  => [[1, 1], [5, 3]],
            4  => [[0, 2], [1, 1], [3, 2]],
            3  => [[2, 2], [4, 2], [5, 2]],
            2  => [[1, 1], [6, 2]],
            1  => [[0, 2], [1, 1], [3, 1]],
        ];

        foreach ($monthlyPlan as $monthsAgo => $orders) {
            foreach ($orders as $idx => [$productIdx, $qty]) {
                $buyer = $buyers[($monthsAgo + $idx) % $buyers->count()];
                $defaultAddress = $buyer->addresses->firstWhere('is_default', true) ?? $buyer->addresses->first();
                $product = $products[$productIdx % $products->count()];
                $date = now()->startOfMonth()->subMonths($monthsAgo)->addDays(5 + ($idx * 5))->setTime(14, 15);
                $subtotal = (float) $product->price * $qty;
                $tax = round($subtotal * 0.10, 2);
                $courier = $courierKeys[($monthsAgo + $idx) % count($courierKeys)];
                $shippingCost = $couriers[$courier];
                $code = 'TRX-HIST-M' . str_pad((string) $monthsAgo, 2, '0', STR_PAD_LEFT) . '-' . ($idx + 1);
                $lifecycle = $this->buildLifecycleFields('selesai', $date);

                $transaction = Transaction::firstOrCreate(
                    ['code' => $code],
                    [
                        'customer_id' => $buyer->customer->id,
                        'subtotal' => $subtotal,
                        'tax' => $tax,
                        'shipping_cost' => $shippingCost,
                        'total' => $subtotal + $tax + $shippingCost,
                        'status' => 'selesai',
                        'payment_method' => $paymentKeys[$idx % count($paymentKeys)],
                        'courier' => $courier,
                        'shipping_address' => $this->formatShippingAddress($defaultAddress),
                        'paid_at' => $date,
                    ]
                );

                if ($transaction->wasRecentlyCreated) {
                    $transaction->items()->create([
                        'product_id' => $product->id,
                        'price' => $product->price,
                        'quantity' => $qty,
                        'subtotal' => $subtotal,
                    ]);

                    $transaction->forceFill([
                        ...$lifecycle,
                        'created_at' => $date,
                        'updated_at' => $lifecycle['completed_at'] ?? $date,
                    ])->save();
                }
            }
        }

        // Tambahan transaksi bulan ini (agar grafik 1B / 30 hari terisi)
        foreach ([[1, 1, 12], [3, 2, 18], [5, 2, 23]] as $idx => [$productIdx, $qty, $daysAgo]) {
            $buyer = $buyers[$idx % $buyers->count()];
            $defaultAddress = $buyer->addresses->firstWhere('is_default', true) ?? $buyer->addresses->first();
            $product = $products[$productIdx % $products->count()];
            $date = now()->subDays($daysAgo)->setTime(11, 30);
            $subtotal = (float) $product->price * $qty;
            $tax = round($subtotal * 0.10, 2);
            $code = 'TRX-HIST-CUR-' . ($idx + 1);
            $lifecycle = $this->buildLifecycleFields('selesai', $date);

            $transaction = Transaction::firstOrCreate(
                ['code' => $code],
                [
                    'customer_id' => $buyer->customer->id,
                    'subtotal' => $subtotal,
                    'tax' => $tax,
                    'shipping_cost' => 15000,
                    'total' => $subtotal + $tax + 15000,
                    'status' => 'selesai',
                    'payment_method' => 'qris',
                    'courier' => 'reguler',
                    'shipping_address' => $this->formatShippingAddress($defaultAddress),
                    'paid_at' => $date,
                ]
            );

            if ($transaction->wasRecentlyCreated) {
                $transaction->items()->create([
                    'product_id' => $product->id,
                    'price' => $product->price,
                    'quantity' => $qty,
                    'subtotal' => $subtotal,
                ]);

                $transaction->forceFill([
                    ...$lifecycle,
                    'created_at' => $date,
                    'updated_at' => $lifecycle['completed_at'] ?? $date,
                ])->save();
            }
        }
    }

    private function getSortedImages(string $directory): array
    {
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];

        return collect(File::files($directory))
            ->filter(fn ($file) => in_array(strtolower($file->getExtension()), $allowedExt, true))
            ->sortBy(fn ($file) => $file->getFilename(), SORT_NATURAL | SORT_FLAG_CASE)
            ->map(fn ($file) => $file->getPathname())
            ->values()
            ->all();
    }

    private function formatShippingAddress(Address $address): string
    {
        return "{$address->recipient_name} ({$address->phone}), {$address->address}, {$address->city}, {$address->province} {$address->postal_code}";
    }

    private function buildLifecycleFields(string $status, CarbonInterface $createdAt): array
    {
        $fields = [
            'delivered_at' => null,
            'auto_complete_at' => null,
            'completed_at' => null,
            'return_reason' => null,
            'return_requested_at' => null,
            'return_note' => null,
            'returned_at' => null,
        ];

        if ($status === 'sampai') {
            $deliveredAt = $createdAt->copy()->addDay();
            if ($deliveredAt->isFuture()) {
                $deliveredAt = now()->subHours(12);
            }
            $fields['delivered_at'] = $deliveredAt;
            $fields['auto_complete_at'] = $deliveredAt->copy()->addDays(3);
        }

        if ($status === 'pengembalian_diajukan') {
            $deliveredAt = $createdAt->copy()->addDays(2);
            if ($deliveredAt->isFuture()) {
                $deliveredAt = now()->subDays(2);
            }
            $requestedAt = $deliveredAt->copy()->addDay();
            if ($requestedAt->isFuture()) {
                $requestedAt = now()->subHours(6);
            }
            $fields['delivered_at'] = $deliveredAt;
            $fields['return_reason'] = 'Produk diterima dalam kondisi dus penyok dan kabel tertekuk.';
            $fields['return_requested_at'] = $requestedAt;
        }

        if ($status === 'dikembalikan') {
            $deliveredAt = $createdAt->copy()->addDays(2);
            if ($deliveredAt->isFuture()) {
                $deliveredAt = now()->subDays(4);
            }
            $requestedAt = $deliveredAt->copy()->addDay();
            if ($requestedAt->isFuture()) {
                $requestedAt = now()->subDays(3);
            }
            $returnedAt = $requestedAt->copy()->addDay();
            if ($returnedAt->isFuture()) {
                $returnedAt = now()->subDay();
            }
            $fields['delivered_at'] = $deliveredAt;
            $fields['return_reason'] = 'Unit yang dikirim tidak sesuai dengan pesanan pada invoice.';
            $fields['return_requested_at'] = $requestedAt;
            $fields['return_note'] = 'Pengembalian disetujui dan barang telah ditarik kembali.';
            $fields['returned_at'] = $returnedAt;
        }

        if ($status === 'selesai') {
            $deliveredAt = $createdAt->copy()->addDays(3);
            if ($deliveredAt->isFuture()) {
                $deliveredAt = now()->subHours(6);
            }
            $completedAt = $deliveredAt->copy()->addDays(2);
            if ($completedAt->isFuture()) {
                $completedAt = now()->subHour();
            }
            $fields['delivered_at'] = $deliveredAt;
            $fields['completed_at'] = $completedAt;
        }

        return $fields;
    }
}