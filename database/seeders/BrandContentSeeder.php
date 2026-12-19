<?php

namespace Database\Seeders;

use App\Models\Article;
use App\Models\Faq;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\SiteDefaults;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class BrandContentSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed all site_settings sections idempotently (preserving admin edits)
        if (Schema::hasTable('site_settings')) {
            foreach (SiteDefaults::all() as $key => $payload) {
                SiteSetting::firstOrCreate(
                    ['key' => $key],
                    ['payload' => $payload]
                );
            }
        }

        // 2. Seed the 8 Insights articles from the T-J Technologies brand messaging PDF
        if (Schema::hasTable('articles')) {
            $authorUser = User::where('email', 'admin@tjtech.com')->first() ?? User::first();
            $authorId = $authorUser?->id;

            if ($authorId) {
                $authorMeta = [
                    [
                        'name' => 'Timothy Ibitoye',
                        'description' => 'Founder, T-J Technologies',
                        'avatar' => [
                            'src' => '/assets/aistudio/timothy_photo_66d453d4.jpg',
                            'alt' => 'Timothy Ibitoye',
                        ],
                        'to' => '/portfolio',
                    ],
                ];

                $articles = $this->insightsArticles();

                foreach ($articles as $item) {
                    Article::firstOrCreate(
                        ['slug' => $item['slug']],
                        [
                            'user_id' => $authorId,
                            'title' => $item['title'],
                            'excerpt' => $item['excerpt'],
                            'content' => [
                                [
                                    'id' => $item['slug'] . '-body',
                                    'type' => 'rich-text',
                                    'content' => $item['markdown'],
                                ],
                            ],
                            'status' => 'published',
                            'published_at' => $item['published_at'],
                            'image' => [
                                'src' => $item['image'],
                                'alt' => $item['title'],
                            ],
                            'authors' => $authorMeta,
                            'badge' => [
                                'label' => $item['category'],
                                'color' => 'primary',
                            ],
                        ]
                    );
                }
            }
        }

        // 3. Seed Pricing & General FAQs idempotently
        if (Schema::hasTable('faqs')) {
            $pricingFaqs = SiteDefaults::all()['pricing']['faq']['items'] ?? [];
            foreach ($pricingFaqs as $index => $faq) {
                Faq::firstOrCreate(
                    ['question' => $faq['label']],
                    [
                        'category' => $faq['category'] ?? 'pricing',
                        'answer' => $faq['content'],
                        'is_active' => true,
                        'sort_order' => $index + 1,
                    ]
                );
            }
        }
    }

    private function insightsArticles(): array
    {
        return [
            [
                'slug' => 'human-profit-why-technology-should-put-people-first',
                'title' => 'Human Profit: Why Technology Should Put People First',
                'category' => 'Business & Technology',
                'excerpt' => 'Rethinking the value of innovation through accessibility, simplicity and meaningful human impact.',
                'published_at' => '2026-03-18 09:00:00',
                'image' => '/assets/aistudio/T-J_Technologies_3d_55267ffa.png',
                'markdown' => <<<'MD'
Rethinking the value of innovation through accessibility, simplicity and meaningful human impact.

Technology is often measured by speed, revenue, efficiency and growth. These are important indicators, but they don't tell the whole story.

What happens when a powerful application is too complicated to use? When a learning platform excludes people with unreliable internet access? Or when a business tool creates more work than it eliminates?

Innovation should be measured by what it enables people to achieve.

## What is Human Profit?

Human Profit is the philosophy that technology should create meaningful value for the people who use it.

At T-J Technologies, this means looking beyond features and technical specifications to understand the real challenges behind every product.

A successful digital solution should make something easier, more accessible, more reliable or more achievable.

## Simplicity is a form of innovation

Adding features is often easier than deciding which features truly matter.

A well-designed product reduces unnecessary steps, communicates clearly and helps users accomplish their goals without confusion.

Simplicity does not mean sacrificing capability. It means making capability accessible.

## Accessibility should be intentional

People use technology under different circumstances. Some have powerful devices and reliable internet connections. Others work with limited bandwidth, older hardware or different accessibility needs.

Designing with these realities in mind creates products that serve a broader range of people. Offline functionality, responsive interfaces, readable content and efficient performance can make a significant difference.

## Privacy is part of the experience

People should be able to use technology without unnecessary concerns about how their information is collected or accessed.

Responsible engineering means considering data protection, appropriate permissions and transparency throughout the development process.

## Building technology that matters

Human Profit is not a rejection of business growth. It is a belief that sustainable growth can come from creating genuine value.

When technology solves meaningful problems, people have stronger reasons to trust it, use it and recommend it.

Technology for people. Technology with purpose. **T-J Technologies — Built For You.**
MD,
            ],
            [
                'slug' => 'ai-for-business-start-with-problems-not-hype',
                'title' => 'AI for Business: Start With Problems, Not Hype',
                'category' => 'AI & Automation',
                'excerpt' => 'A practical guide to finding AI opportunities that genuinely improve everyday operations.',
                'published_at' => '2026-03-10 09:00:00',
                'image' => '/assets/aistudio/3_d4ae025b.png',
                'markdown' => <<<'MD'
A practical guide to finding AI opportunities that genuinely improve everyday operations.

Artificial intelligence is changing how businesses operate. But adopting AI simply because it is popular is rarely the best starting point.

The most useful question is not, "How can we add AI?" It is, "What problem are we trying to solve?"

## Identify repetitive work

Start by examining tasks that consume time without requiring constant human judgment. These might include answering common customer questions, searching internal documents, organizing information or processing routine requests.

Such workflows can provide practical opportunities for automation.

## Give AI the right information

An AI assistant is more useful when it has access to relevant and reliable information.

Retrieval-Augmented Generation, commonly called RAG, allows AI systems to retrieve information from approved documents and knowledge sources before generating responses. For example, a customer support assistant can reference official product guides and frequently asked questions instead of relying entirely on its general knowledge.

This can improve relevance, although responses still require appropriate evaluation.

## Protect sensitive information

Not every document should be accessible to every employee or AI system.

Businesses should establish clear data access rules, define what information can be processed and evaluate the privacy implications of their chosen tools. Human oversight remains important, especially when AI is used in sensitive or high-impact workflows.

## Start small and measure results

Instead of automating an entire business at once, begin with a specific use case. Measure whether the solution reduces response times, improves information access or decreases repetitive work. Use those findings to decide where further investment makes sense.

## AI should support people

The goal of intelligent automation is not simply to replace manual work. It is to help people spend more time on activities that require creativity, judgment and meaningful interaction.

At T-J Technologies, we approach AI as a practical engineering tool designed around real business needs. Start with a problem. Build with purpose. Improve with evidence.
MD,
            ],
            [
                'slug' => 'custom-software-or-ready-made-tools-which-is-right-for-you',
                'title' => 'Custom Software or Ready-Made Tools: Which Is Right for You?',
                'category' => 'Software Engineering',
                'excerpt' => 'Understanding when to build, when to buy and how to make the right technology investment.',
                'published_at' => '2026-03-02 09:00:00',
                'image' => '/assets/aistudio/1_61592023.png',
                'markdown' => <<<'MD'
Understanding when to build, when to buy and how to make the right technology investment.

Choosing the right software can significantly influence how a business operates and grows. While ready-made applications offer convenience, custom software provides flexibility. The right choice depends on your goals, resources and requirements.

## When ready-made software makes sense

Off-the-shelf software is often suitable when your requirements are common and existing products already meet them. Accounting, communication and standard productivity workflows are examples where established tools may offer everything you need.

These solutions can reduce initial development costs and help teams get started quickly.

## When custom software makes sense

Custom development becomes valuable when existing tools cannot adequately support your business processes. Perhaps your team relies on several disconnected applications. Maybe you need specialized customer workflows, unique integrations or more control over your digital experience.

Custom software allows these requirements to shape the product from the beginning.

## Consider the full cost

Software costs extend beyond the initial purchase or development price. Businesses should consider subscriptions, hosting, maintenance, integrations, staff training and future improvements. A lower initial price does not always translate into a lower long-term cost.

## A hybrid approach can work

You do not necessarily need to build everything yourself. A custom application can integrate existing payment providers, cloud services, authentication tools and other established technologies. This allows development efforts to focus on the features that make your business unique.

## Choose based on your needs

Before committing to a solution, define the problem, identify essential requirements and consider how the system may need to evolve. The best technology is not always the most advanced or expensive. It is the technology that works for your business.
MD,
            ],
            [
                'slug' => 'beyond-certificates-building-practical-digital-skills-in-africa',
                'title' => 'Beyond Certificates: Building Practical Digital Skills in Africa',
                'category' => 'Learning & Careers',
                'excerpt' => 'Why hands-on learning and real-world projects matter in modern technology education.',
                'published_at' => '2026-02-20 09:00:00',
                'image' => '/assets/aistudio/2_0d71905e.png',
                'markdown' => <<<'MD'
Why hands-on learning and real-world projects matter in modern technology education.

Technology education creates opportunities, but learning a skill and being able to apply it are two different achievements. A certificate can demonstrate that someone has completed a program. Practical experience demonstrates how they approach problems, make decisions and create solutions.

## Learn by building

Real-world projects introduce challenges that theoretical exercises cannot always capture. Developing a website, designing an interface or building a database-driven application requires learners to connect multiple concepts. They must make decisions, identify mistakes, test solutions and improve their work.

This process develops confidence and technical judgment.

## Make learning accessible

Across Africa, learners encounter different barriers, including internet connectivity, equipment availability and training costs. Digital education platforms should consider these realities through efficient content delivery, clear learning structures and flexible access.

A good learning experience should help students focus on understanding the material rather than struggling with the platform.

## Connect education with opportunity

Technical knowledge becomes more valuable when learners understand how it applies to professional environments. Project documentation, collaboration, communication and problem-solving are important parts of becoming a capable technology professional.

## The role of Edges Africa

Edges Africa is focused on practical digital learning through structured courses, learning resources and skills development. Its approach reflects a broader belief: education should prepare people to create, contribute and solve problems.

Keep learning. Keep building. Certificates can mark important milestones, but the ability to apply knowledge is what turns learning into lasting capability.
MD,
            ],
            [
                'slug' => 'smarter-cloud-storage-understanding-cloudflare-r2',
                'title' => 'Smarter Cloud Storage: Understanding Cloudflare R2',
                'category' => 'Cloud & Security',
                'excerpt' => 'Exploring object storage, data delivery costs and responsible cloud architecture.',
                'published_at' => '2026-02-12 09:00:00',
                'image' => '/assets/aistudio/home_b993fb65.png',
                'markdown' => <<<'MD'
Exploring object storage, data delivery costs and responsible cloud architecture.

Modern digital platforms rely on cloud storage to deliver images, documents, videos and downloadable resources. For applications that distribute large files, storage architecture can influence both operating costs and user experience.

## What is object storage?

Object storage organizes files as individual objects rather than traditional filesystem structures. It is commonly used for application assets, media libraries, backups and downloadable content.

## Understanding data transfer costs

Cloud storage expenses can include storage capacity, operations and data transfer. Cloudflare R2 is designed without direct egress bandwidth charges, making it an interesting option for applications that frequently deliver content. However, storage operations and connected services may still incur costs.

Architecture decisions should consider the complete workload rather than a single pricing feature.

## Protecting digital content

Educational platforms and commercial stores often need to restrict access to purchased resources. Private storage, application-level authorization and temporary signed URLs can help control how files are accessed, combined with proper authentication and permission checks.

## Designing for performance

Storage alone does not guarantee a fast experience. Applications must also consider caching, media compression, file formats, delivery architecture and the user's internet connection. A well-designed system balances accessibility, security and operational efficiency.

Good cloud architecture should support the experience, not complicate it.
MD,
            ],
            [
                'slug' => 'good-design-is-more-than-looking-good',
                'title' => 'Good Design Is More Than Looking Good',
                'category' => 'Design & UX',
                'excerpt' => 'How thoughtful user experience helps people accomplish more with less effort.',
                'published_at' => '2026-02-04 09:00:00',
                'image' => '/assets/aistudio/3_3caac9b4.png',
                'markdown' => <<<'MD'
How thoughtful user experience helps people accomplish more with less effort.

An attractive interface can create a strong first impression. But a digital product becomes truly valuable when people can use it comfortably and confidently. Good design is not just about appearance. It is about understanding people.

## Start with the user's goal

Every interaction has a purpose. A customer wants to complete a purchase. A student wants to continue a course. A business owner wants to understand their operations. Design should help people accomplish these goals without unnecessary obstacles.

## Make decisions easier

Too many competing buttons, complicated navigation and unclear instructions create friction. A clear interface establishes priorities, groups related information and guides users toward the next meaningful action.

## Words are part of the design

A button label, error message or form instruction can determine whether someone understands what to do. "Download File" is more useful than a vague label such as "Proceed." An error message should explain what happened and help the user recover. Thoughtful UX writing is just as important as visual consistency.

## Design for different people

Users interact with digital products through different devices, abilities and environments. Readable text, appropriate contrast, responsive layouts and accessible controls help create more inclusive experiences.

## Test, learn and improve

Design is an ongoing process. User feedback reveals challenges that were not obvious during development. Good design looks good. Great design works well.
MD,
            ],
            [
                'slug' => 'building-for-a-world-that-isnt-always-online',
                'title' => 'Building for a World That Isn\'t Always Online',
                'category' => 'Software Engineering',
                'excerpt' => 'What offline-first software teaches us about accessibility and real-world engineering.',
                'published_at' => '2026-01-25 09:00:00',
                'image' => '/assets/aistudio/mdmi_devotional_app_launch_e819ee99.jpg',
                'markdown' => <<<'MD'
What offline-first software teaches us about accessibility and real-world engineering.

Many digital applications assume that users always have a reliable internet connection. In reality, connectivity can be expensive, inconsistent or temporarily unavailable. Offline-first software challenges this assumption by designing important experiences to remain useful even when a connection is interrupted.

## What does offline-first mean?

An offline-first application is designed to support essential functionality without depending on continuous network access. Depending on the product, this may involve storing content locally, caching important resources or allowing users to complete tasks that synchronize later.

## Design around essential tasks

Not every feature needs to work offline. Developers should identify the activities that matter most to users and determine which can be supported locally—such as reading previously downloaded content or editing local records.

## Synchronization and privacy

Applications that allow offline changes need clear synchronization rules and understandable status messages. Local data must also be protected appropriately, avoiding unnecessary storage of sensitive information.

## A practical example

MDMI Devotionals demonstrates the value of offline-first thinking by making devotional content accessible without continuous internet connectivity. Its approach reflects the importance of designing around real-world conditions rather than ideal technical environments.

Building for imperfect connectivity is not simply an engineering challenge. It is an opportunity to make technology more inclusive.
MD,
            ],
            [
                'slug' => 'from-spreadsheets-to-smart-systems',
                'title' => 'From Spreadsheets to Smart Systems',
                'category' => 'Business & Technology',
                'excerpt' => 'How growing businesses can modernize their operations without unnecessary complexity.',
                'published_at' => '2026-01-15 09:00:00',
                'image' => '/assets/aistudio/2_21d6f95f.png',
                'markdown' => <<<'MD'
How growing businesses can modernize their operations without unnecessary complexity.

Spreadsheets are useful tools. They are flexible, familiar and often the quickest way to organize business information. However, as organizations grow, managing increasingly complex operations through disconnected spreadsheets can become difficult.

## Recognize the signs

Teams may need a more structured system when information is frequently duplicated, records become difficult to track or employees spend too much time reconciling data. Limited access controls and inconsistent reporting are also signs that existing tools no longer match the scale of the business.

## Understand the workflow first

Replacing a spreadsheet with software does not automatically improve a process. Before development begins, identify how information enters the business, who needs access and what decisions depend on that information.

## Centralize and automate thoughtfully

A connected business platform helps teams maintain consistent records, manage customer interactions and enforce role-based permissions. Routine activities such as order confirmations, status updates and structured reporting benefit from automation, while important decisions retain human oversight.

## A real estate example

The Big Dream Homes & Apartments project illustrates how property information and customer interactions can move from manual processes into a structured digital platform with searchable listings, administrative controls and digital inspection booking.

Better systems should make work simpler, not introduce a new layer of complexity. That is what practical digital transformation is about.
MD,
            ],
        ];
    }
}
