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
        $admin = User::where('email', 'admin@tjtech.com')->first() ?? User::first();
        $authorId = $admin?->id ?? 1;

        $products = [
            [
                'slug' => 'tj-enterprise-ai-cloud-vault-suite',
                'name' => 'T-J Enterprise AI & Cloud Vault Suite',
                'description' => 'Zero-egress secure cloud vault with AI-powered document processing, automated indexing, and team collaboration built on Cloudflare R2 and PostgreSQL pgvector.',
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
                'description' => 'Custom engineered high-performance workstation for machine learning, local LLM inference, container orchestration, and full-stack compilation workflows.',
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
                'answer' => 'All T-J Tech workstation and server hardware comes with a 2-year enterprise warranty, complimentary diagnostic support, and on-demand replacement parts.',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'category' => 'Software & Cloud',
                'question' => 'How does T-J Tech secure cloud data and prevent egress fees?',
                'answer' => 'Our platform leverages Cloudflare R2 object storage paired with time-limited HMAC cryptographic signatures, eliminating data egress taxes while ensuring zero unauthorized access.',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'category' => 'Orders & Digital Downloads',
                'question' => 'How do I download my digital software or training courses after payment?',
                'answer' => 'Open Dashboard -> Orders once your payment is verified and click Download to generate a secure 15-minute Cloudflare R2 link.',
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
                'title' => 'Zero-Egress Asset Vaults: Delivering Video Courses with Cloudflare R2',
                'excerpt' => 'How Edges Africa distributes high-definition digital learning modules and enterprise assets without incurring cloud egress penalties.',
                'status' => 'published',
                'published_at' => '2026-03-05 09:00:00',
                'user_id' => $authorId,
                'image' => ['src' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&q=80&w=1200'],
                'badge' => ['label' => 'Cloud Infrastructure'],
                'authors' => [[
                    'name' => 'Timothy Ibitoye',
                    'to' => 'https://www.linkedin.com/in/timothyibit',
                    'avatar' => ['src' => '/assets/aistudio/timothy_photo_66d453d4.jpg'],
                ]],
                'content' => [
                    [
                        'id' => 'b-r2-1',
                        'type' => 'rich-text',
                        'content' => "Cloud storage economics have become one of the most decisive factors in scaling digital education and enterprise SaaS platforms across Africa.\n\n## Key Architectural Advantages\n\n- **Zero Egress Bandwidth Penalties:** Distribute large software kits globally without per-gigabyte transfer fees.\n- **Time-Limited Cryptographic Access:** Paying customers receive a signed URL valid for 15 minutes.\n- **Multi-Currency Ledger Integration:** Instant fulfillment triggered via verified Paystack, Flutterwave, and Squad callbacks.",
                    ],
                ],
            ],
            [
                'slug' => 'human-capacity-development-scaling-technical-vocational-education-in-africa',
                'title' => 'Human Capacity Development: Scaling Technical Vocational Education in Africa',
                'excerpt' => 'The founding mission of Edges Africa and how practical systems engineering curricula bridge the continental digital skills deficit.',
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
                        'content' => "Africa's expanding digital economy demands battle-tested software engineers, cloud architects, and hardware systems specialists.\n\n## Core Pillars of Edges Africa\n\n- **Production Systems Engineering:** Hands-on mastery of decoupled architectures using Nuxt 4 and Laravel APIs.\n- **Applied AI & RAG Pipelines:** Grounding assistant workflows in verified corporate documentation.\n- **FinTech & Enterprise Security:** Implementing cryptographic webhook verification and 2FA perimeters.",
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
