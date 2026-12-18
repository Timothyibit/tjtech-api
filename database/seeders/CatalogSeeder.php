<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Faq;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $authorId = User::where('role', 'admin')->value('id') ?? User::value('id') ?? 1;

        $products = [
            [
                'slug' => 'tj-enterprise-ai-cloud-vault-suite',
                'name' => 'T-J Enterprise Cloud Vault Suite',
                'description' => 'Private digital workspace and document library for teams, featuring smart search, organized resources, and instant customer downloads.',
                'type' => 'digital',
                'price' => 150000,
                'currency' => 'NGN',
                'image_path' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&q=80&w=1200',
                'r2_file_path' => 'products/assets/tj-enterprise-cloud-vault-suite.zip',
                'is_active' => true,
                'gallery' => [
                    'https://images.unsplash.com/photo-1558494949-ef010cbdcc31?auto=format&fit=crop&q=80&w=1200',
                    'https://images.unsplash.com/photo-1677442136019-21780ecad995?auto=format&fit=crop&q=80&w=1200',
                ],
            ],
            [
                'slug' => 'tj-developer-workstation-pro-core',
                'name' => 'T-J Developer Workstation Pro Core',
                'description' => 'Custom engineered high-performance workstation built for heavy software development, analytics, AI research, and creative workflows.',
                'type' => 'hardware',
                'price' => 850000,
                'currency' => 'NGN',
                'image_path' => 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?auto=format&fit=crop&q=80&w=1200',
                'r2_file_path' => '',
                'is_active' => true,
                'gallery' => [
                    'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?auto=format&fit=crop&q=80&w=1200',
                    'https://images.unsplash.com/photo-1526374965328-7f61d4dc18c5?auto=format&fit=crop&q=80&w=1200',
                ],
            ],
        ];

        foreach ($products as $pData) {
            $gallery = $pData['gallery'];
            unset($pData['gallery']);

            $product = Product::firstOrCreate(
                ['slug' => $pData['slug']],
                $pData
            );

            if ($product->images()->count() === 0) {
                foreach ($gallery as $index => $imgUrl) {
                    $product->images()->create([
                        'image_path' => $imgUrl,
                        'sort_order' => $index,
                    ]);
                }
            }
        }

        $faqs = [
            [
                'category' => 'Hardware & Warranty',
                'question' => 'What warranty and support is included with T-J Tech hardware?',
                'answer' => 'All T-J Tech workstation and server hardware comes with a 2-year warranty, complimentary diagnostic support, and priority replacement parts.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'category' => 'Digital Downloads & Security',
                'question' => 'How does T-J Tech protect my purchased files and digital downloads?',
                'answer' => 'Your purchased courses, toolkits, and guides are kept private and unlocked only for verified buyers inside your Customer Dashboard.',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'category' => 'Orders & Digital Downloads',
                'question' => 'How do I download my digital software or training courses after payment?',
                'answer' => 'Open Dashboard -> Orders once your payment is confirmed and click Download next to your item to start a secure download.',
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($faqs as $faqData) {
            Faq::firstOrCreate(
                ['question' => $faqData['question']],
                $faqData
            );
        }

        $articles = [
            [
                'slug' => 'zero-egress-asset-vaults-cloudflare-r2',
                'title' => 'Fast & Reliable Digital Course Delivery Across Africa',
                'excerpt' => 'How Edges Africa delivers high-definition video lessons and starter kits reliably to learners everywhere.',
                'status' => 'published',
                'published_at' => '2026-03-05 09:00:00',
                'user_id' => $authorId,
                'image' => ['src' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&q=80&w=1200'],
                'badge' => ['label' => 'Digital Delivery'],
                'authors' => [[
                    'name' => 'Timothy Ibitoye',
                    'to' => 'https://www.linkedin.com/in/timothyibit',
                    'avatar' => ['src' => '/assets/aistudio/timothy_photo_66d453d4.jpg'],
                ]],
                'content' => [
                    [
                        'id' => 'b-r2-1',
                        'type' => 'rich-text',
                        'content' => "Students and teams deserve digital courses and toolkits that download quickly and stay protected.\n\n## What You Get\n\n- **Fast Global Downloads:** Access course packages smoothly from any supported region.\n- **Private Buyer Access:** Files remain protected and unlock immediately inside your Customer Dashboard after checkout.\n- **Flexible Checkout:** Pay in NGN or USD via Paystack, Flutterwave, and Squad.",
                    ],
                ],
            ],
            [
                'slug' => 'human-capacity-development-scaling-technical-vocational-education-in-africa',
                'title' => 'Human Capacity Development: Scaling Technical Vocational Education in Africa',
                'excerpt' => 'The founding mission of Edges Africa and how practical technical training bridges the digital skills gap.',
                'status' => 'published',
                'published_at' => '2026-03-28 09:00:00',
                'user_id' => $authorId,
                'image' => ['src' => 'https://images.unsplash.com/photo-1501504905252-473c47e087f8?auto=format&fit=crop&q=80&w=1200'],
                'badge' => ['label' => 'EdTech & Leadership'],
                'authors' => [[
                    'name' => 'Timothy Ibitoye',
                    'to' => 'https://www.linkedin.com/in/timothyibit',
                    'avatar' => ['src' => '/assets/aistudio/timothy_photo_66d453d4.jpg'],
                ]],
                'content' => [
                    [
                        'id' => 'b-ed-1',
                        'type' => 'rich-text',
                        'content' => "Africa's expanding digital economy demands confident builders, systems engineers, and technical leaders.\n\n## Core Pillars of Edges Africa\n\n- **Practical Software Training:** Hands-on project modules focused on real-world problem solving.\n- **Guided Support:** Clear answers and documentation to keep learners moving forward.\n- **Business & Security Basics:** Understanding payments, account safety, and reliable customer experiences.",
                    ],
                ],
            ],
        ];

        foreach ($articles as $aData) {
            Article::firstOrCreate(
                ['slug' => $aData['slug']],
                $aData
            );
        }
    }
}
