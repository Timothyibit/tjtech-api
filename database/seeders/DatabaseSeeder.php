<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Article;
use App\Models\Faq;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Carbon\Carbon;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->info('1/4: Generating Core Users...');
        
        $admin = User::create([
            'name' => 'Admin Developer',
            'email' => 'admin@tjtech.com',
            'password' => bcrypt('password'),
        ]);

        $customers = collect();
        for ($i = 0; $i < 50; $i++) {
            $customers->push(User::create([
                'name' => 'Customer ' . ($i + 1),
                'email' => 'customer' . ($i + 1) . '@example.com',
                'password' => bcrypt('password'),
            ]));
        }

        $this->command->info('2/4: Populating Knowledge Base (Articles & FAQs)...');

        // Seed FAQs for the AI and Support Portal
        $faqs = [
            ['category' => 'general', 'question' => 'What services does TJ Tech provide?', 'answer' => 'We build digital solutions, hardware systems, and human resource placement pipelines for global businesses.', 'sort_order' => 1],
            ['category' => 'technical', 'question' => 'Do your products support multi-currency?', 'answer' => 'Yes, our commerce engine dynamically renders standardized USD base values into your local currency based on IP routing.', 'sort_order' => 2],
            ['category' => 'hardware', 'question' => 'How do I configure the Secure Edge Hub v1?', 'answer' => 'Please refer to the active documentation portal in your dashboard or open a support ticket for direct hardware deployment assistance.', 'sort_order' => 3],
        ];

        foreach ($faqs as $faq) {
            Faq::create($faq);
        }

        // Seed Articles for the Blog and AI RAG Training
        $articles = [
            [
                'title' => 'Scaling Decoupled Architectures in 2026',
                'excerpt' => 'Why separating your Vue frontend from your Laravel backend is crucial for enterprise growth.',
                'content' => 'As businesses scale globally, the monolithic application model breaks down under the weight of traffic and feature bloat. By decoupling the Nuxt.js frontend from the Laravel API, TJ Tech ensures zero hosting costs during development and seamless horizontal scaling. This architecture allows products to pivot seamlessly to mobile applications or new geographical regions without rewriting core business logic.',
            ],
            [
                'title' => 'The Future of AI Customer Agents',
                'excerpt' => 'Integrating Retrieval-Augmented Generation (RAG) into corporate communication.',
                'content' => 'Generic AI models hallucinate when asked about proprietary business rules. By utilizing pgvector within a PostgreSQL database, companies can securely ingest their own FAQ and Blog data. This creates a RAG boundary, ensuring the AI agent answers questions strictly based on official company documentation while maintaining an absolute firewall away from sensitive user and financial tables.',
            ]
        ];

        foreach ($articles as $article) {
            Article::create([
                'user_id' => $admin->id,
                'title' => $article['title'],
                'slug' => Str::slug($article['title']),
                'excerpt' => $article['excerpt'],
                'content' => $article['content'],
                'status' => 'published',
                'published_at' => Carbon::now()->subDays(rand(1, 10)),
            ]);
        }

        $this->command->info('3/4: Generating Product Tiers...');

        $productData = [
            ['name' => 'Fullstack Next.js 15 Masterclass', 'type' => 'digital', 'description' => 'Comprehensive training on modern decoupled application design.', 'price' => 149.00],
            ['name' => 'Enterprise SaaS Boilerplate Template', 'type' => 'digital', 'description' => 'Pre-configured Nuxt 3 frontend and Laravel backend layout.', 'price' => 79.00],
            ['name' => 'Corporate Tech Upskilling Program', 'type' => 'hr_training', 'description' => 'Human resource training and placement preparation pipeline.', 'price' => 499.00],
            ['name' => 'Executive Technical Placement Assessment', 'type' => 'hr_training', 'description' => 'Rigorous technical competency screening and staffing solution.', 'price' => 299.00],
            ['name' => 'TJ Tech Secure Edge Hub v1', 'type' => 'hardware', 'description' => 'Custom micro-tier hardware networking gateway solution.', 'price' => 899.00],
            ['name' => 'IoT Smart Sensor Gateway Node', 'type' => 'hardware', 'description' => 'Hardware monitoring appliance for enterprise environments.', 'price' => 349.00]
        ];

        $products = collect();
        foreach ($productData as $item) {
            $products->push(Product::create([
                'name' => $item['name'],
                'slug' => Str::slug($item['name']),
                'type' => $item['type'],
                'description' => $item['description'],
                'price' => $item['price'],
                'currency' => 'USD',
                'is_active' => true,
            ]));
        }

        $this->command->info('4/4: Packaging 600 Historical Orders (Hyper-Fast Bulk Inserts)...');

        $statuses = ['paid', 'paid', 'paid', 'paid', 'paid', 'paid', 'failed', 'refunded'];
        $now = Carbon::now();
        
        $ordersData = [];
        $orderItemsData = [];

        for ($i = 0; $i < 600; $i++) {
            $randomUser = $customers->random();
            $randomStatus = $statuses[array_rand($statuses)];
            
            $orderDate = clone $now;
            $orderDate->subDays(rand(0, 90))->subHours(rand(0, 23))->subMinutes(rand(0, 59));

            $orderId = $i + 1; 

            $itemCount = rand(1, 3);
            $selectedProducts = $products->random($itemCount);
            $orderTotal = 0;

            foreach ($selectedProducts as $product) {
                $quantity = rand(1, 2);
                $subtotal = $product->price * $quantity;
                $orderTotal += $subtotal;

                $orderItemsData[] = [
                    'order_id' => $orderId,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $product->price,
                    'subtotal' => $subtotal,
                    'created_at' => $orderDate->toDateTimeString(),
                    'updated_at' => $orderDate->toDateTimeString(),
                ];
            }

            $ordersData[] = [
                'id' => $orderId,
                'user_id' => $randomUser->id,
                'reference_number' => 'TJT-' . strtoupper(Str::random(8)),
                'status' => $randomStatus,
                'total_amount' => $orderTotal, 
                'currency' => 'USD',
                'created_at' => $orderDate->toDateTimeString(),
                'updated_at' => $orderDate->toDateTimeString(),
            ];
        }

        Order::insert($ordersData);
        OrderItem::insert($orderItemsData);

        $this->command->info('SUCCESS: All tables seeded flawlessly!');
    }
}