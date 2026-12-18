<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            DB::table('products')
                ->where('slug', 'tj-enterprise-ai-cloud-vault-suite')
                ->where(function ($q) {
                    $q->where('description', 'like', '%Cloudflare R2%')
                      ->orWhere('description', 'like', '%pgvector%')
                      ->orWhere('description', 'like', '%Zero-egress%');
                })
                ->update([
                    'name' => 'T-J Enterprise Cloud Vault Suite',
                    'description' => 'Private digital workspace and document library for teams, featuring smart search, organized resources, and instant customer downloads.',
                ]);

            DB::table('products')
                ->where('slug', 'tj-developer-workstation-pro-core')
                ->where(function ($q) {
                    $q->where('description', 'like', '%local LLM%')
                      ->orWhere('description', 'like', '%container orchestration%');
                })
                ->update([
                    'description' => 'Custom engineered high-performance workstation built for heavy software development, analytics, AI research, and creative workflows.',
                ]);
        }

        if (Schema::hasTable('faqs')) {
            DB::table('faqs')
                ->where(function ($q) {
                    $q->where('answer', 'like', '%Cloudflare R2%')
                      ->orWhere('question', 'like', '%egress fees%');
                })
                ->where('category', 'like', '%Cloud%')
                ->update([
                    'category' => 'Digital Downloads & Security',
                    'question' => 'How does T-J Tech protect my purchased files and digital downloads?',
                    'answer' => 'Your purchased courses, toolkits, and guides are kept private and unlocked only for verified buyers inside your Customer Dashboard.',
                ]);

            DB::table('faqs')
                ->where('answer', 'like', '%Cloudflare R2%')
                ->update([
                    'answer' => 'Open Dashboard -> Orders once your payment is confirmed and click Download next to your item to start a secure download.',
                ]);
        }

        if (Schema::hasTable('articles')) {
            DB::table('articles')
                ->where('slug', 'zero-egress-asset-vaults-cloudflare-r2')
                ->where(function ($q) {
                    $q->where('title', 'like', '%Cloudflare R2%')
                      ->orWhere('title', 'like', '%Zero-Egress%');
                })
                ->update([
                    'title' => 'Fast & Reliable Digital Course Delivery Across Africa',
                    'excerpt' => 'How Edges Africa delivers high-definition video lessons and starter kits reliably to learners everywhere.',
                    'badge' => json_encode(['label' => 'Digital Delivery']),
                    'content' => json_encode([[
                        'id' => 'b-r2-1',
                        'type' => 'rich-text',
                        'content' => "Students and teams deserve digital courses and toolkits that download quickly and stay protected.\n\n## What You Get\n\n- **Fast Global Downloads:** Access course packages smoothly from any supported region.\n- **Private Buyer Access:** Files remain protected and unlock immediately inside your Customer Dashboard after checkout.\n- **Flexible Checkout:** Pay in NGN or USD via Paystack, Flutterwave, and Squad.",
                    ]]),
                ]);

            DB::table('articles')
                ->where('slug', 'human-capacity-development-scaling-technical-vocational-education-in-africa')
                ->where('content', 'like', '%Laravel%')
                ->update([
                    'content' => json_encode([[
                        'id' => 'b-ed-1',
                        'type' => 'rich-text',
                        'content' => "Africa's expanding digital economy demands confident builders, systems engineers, and technical leaders.\n\n## Core Pillars of Edges Africa\n\n- **Practical Software Training:** Hands-on project modules focused on real-world problem solving.\n- **Guided Support:** Clear answers and documentation to keep learners moving forward.\n- **Business & Security Basics:** Understanding payments, account safety, and reliable customer experiences.",
                    ]]),
                ]);
        }
    }

    public function down(): void
    {
        // Non-destructive copy update
    }
};
