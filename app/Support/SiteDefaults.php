<?php

namespace App\Support;

class SiteDefaults
{
    public static function allowedKeys(): array
    {
        return [
            'brand',
            'navigation',
            'home',
            'pricing',
            'footer',
            'support',
            'store',
            'changelog',
            'blog',
            'helpCenter',
            'uxCopy',
            'seo',
        ];
    }

    public static function all(): array
    {
        return [
            'brand' => [
                'name' => 'T-J Technologies',
                'registeredName' => 'T-J Technologies Limited',
                'registrationNumber' => 'RC: 9232247',
                'tagline' => 'Built For You.',
                'philosophy' => 'Human Profit',
                'founder' => 'Timothy Ibitoye',
                'mission' => 'To make technology more accessible, practical and impactful through thoughtfully designed software, intelligent systems and digital solutions.',
                'vision' => 'To build a future where technology empowers people, strengthens businesses and creates meaningful opportunities.',
                'philosophyDescription' => 'We believe the true value of technology lies in what it enables people to achieve. Every product we design, every system we engineer and every solution we deliver should make life simpler, work smarter and opportunities more accessible.',
                'email' => 'tjtechnologiesltd@gmail.com',
                'globalBadge' => 'Serving Clients Worldwide',
            ],
            'navigation' => [
                'items' => [
                    [
                        'label' => 'Products',
                        'to' => '/products',
                        'matchPrefix' => '/products',
                    ],
                    [
                        'label' => 'Pricing',
                        'to' => '/pricing',
                        'matchPrefix' => '/pricing',
                    ],
                    [
                        'label' => 'Help Center',
                        'to' => '/docs',
                        'matchPrefix' => '/docs',
                    ],
                    [
                        'label' => 'Insights',
                        'to' => '/blog',
                        'matchPrefix' => '/blog',
                    ],
                    [
                        'label' => 'What\'s New',
                        'to' => '/changelog',
                        'matchPrefix' => '/changelog',
                    ],
                    [
                        'label' => 'Support',
                        'to' => '/chat',
                        'matchPrefix' => '/chat',
                    ],
                ],
                'signInLabel' => 'Sign in',
                'getStartedLabel' => 'Get Started',
            ],
            'home' => [
                'title' => 'Build smarter. Work better. Grow [further.]{class="text-primary"}',
                'description' => 'Software, intelligent automation and digital solutions designed to simplify your work and move your business forward.',
                'heroSubline' => 'Thoughtfully designed. Reliably engineered. Built for you.',
                'heroLinks' => [
                    [
                        'label' => 'Explore Solutions',
                        'icon' => 'i-lucide-arrow-right',
                        'trailing' => true,
                        'to' => '/pricing',
                        'size' => 'xl',
                        'color' => 'primary',
                        'variant' => 'solid',
                    ],
                    [
                        'label' => 'Browse Products',
                        'icon' => 'i-lucide-shopping-bag',
                        'size' => 'xl',
                        'color' => 'neutral',
                        'variant' => 'subtle',
                        'to' => '/products',
                    ],
                ],
                'sections' => [
                    [
                        'id' => 'solutions',
                        'title' => 'Technology that moves you forward.',
                        'description' => 'From your first idea to your next stage of growth, we bring the right technology, expertise and support to help you succeed.',
                        'orientation' => 'horizontal',
                        'reverse' => false,
                        'features' => [
                            [
                                'name' => 'Software Development',
                                'description' => 'Custom websites, mobile applications and business platforms designed around the way you work.',
                                'icon' => 'i-lucide-code-xml',
                            ],
                            [
                                'name' => 'AI & Intelligent Automation',
                                'description' => 'Save time, simplify repetitive tasks and improve customer experiences with intelligent, practical automation.',
                                'icon' => 'i-lucide-sparkles',
                            ],
                            [
                                'name' => 'Product Design',
                                'description' => 'Create intuitive digital experiences that look great, feel natural and make every interaction count.',
                                'icon' => 'i-lucide-pen-tool',
                            ],
                            [
                                'name' => 'Cloud & Cybersecurity',
                                'description' => 'Build dependable digital systems with secure access, reliable infrastructure and performance in mind.',
                                'icon' => 'i-lucide-shield-check',
                            ],
                        ],
                    ],
                    [
                        'id' => 'industries',
                        'title' => 'Different industries. Real challenges. Better solutions.',
                        'description' => 'Technology should adapt to your business, not the other way around. We build practical solutions across education, real estate, publishing, commerce and community organizations.',
                        'orientation' => 'horizontal',
                        'reverse' => true,
                        'features' => [
                            [
                                'name' => 'Business & Commerce',
                                'description' => 'Simplify operations, manage customers and sell confidently with connected digital platforms and flexible NGN & USD checkout.',
                                'icon' => 'i-lucide-briefcase',
                            ],
                            [
                                'name' => 'Education & Training',
                                'description' => 'Make learning more accessible with modern digital learning platforms, interactive courses and practical skills development.',
                                'icon' => 'i-lucide-graduation-cap',
                            ],
                            [
                                'name' => 'Real Estate & Property',
                                'description' => 'Manage properties, organize listings and connect with clients through streamlined property management platforms.',
                                'icon' => 'i-lucide-building-2',
                            ],
                            [
                                'name' => 'Media & Communities',
                                'description' => 'Create, manage and distribute content through intuitive publishing platforms and offline-first mobile applications.',
                                'icon' => 'i-lucide-globe',
                            ],
                        ],
                    ],
                ],
                'features' => [
                    'title' => 'Why T-J Technologies?',
                    'description' => 'Practical software, digital learning and hardware solutions shaped around the people who use them.',
                    'items' => [
                        [
                            'title' => 'Built Around You',
                            'description' => 'Solutions shaped by your goals, challenges and everyday needs.',
                            'icon' => 'i-lucide-sparkles',
                        ],
                        [
                            'title' => 'Security by Design',
                            'description' => 'Privacy, secure access and responsible engineering from the start.',
                            'icon' => 'i-lucide-shield-check',
                        ],
                        [
                            'title' => 'Ready for Growth',
                            'description' => 'Flexible technology designed to evolve alongside your business.',
                            'icon' => 'i-lucide-trending-up',
                        ],
                        [
                            'title' => 'Real Human Support',
                            'description' => 'Clear communication and practical assistance when you need it.',
                            'icon' => 'i-lucide-headphones',
                        ],
                        [
                            'title' => 'End-to-End Expertise',
                            'description' => 'From initial strategy and design to development and deployment.',
                            'icon' => 'i-lucide-layers',
                        ],
                        [
                            'title' => 'Meaningful Impact',
                            'description' => 'Technology focused on delivering genuine value to people.',
                            'icon' => 'i-lucide-heart-handshake',
                        ],
                    ],
                ],
                'featuredWork' => [
                    'headline' => 'Featured Work',
                    'title' => 'Real ideas. Real solutions.',
                    'description' => 'Discover how we turn everyday challenges into meaningful digital experiences.',
                    'ctaLabel' => 'Explore Our Work',
                    'ctaTo' => '/portfolio/projects',
                    'items' => [
                        [
                            'title' => 'Edges Africa',
                            'description' => 'Making practical education more accessible through a connected digital learning platform.',
                            'image' => '/assets/aistudio/2_0d71905e.png',
                            'to' => '/portfolio/projects',
                        ],
                        [
                            'title' => 'Big Dream Homes & Apartments',
                            'description' => 'Simplifying property discovery and modernizing real estate operations.',
                            'image' => '/assets/aistudio/1_961bccc9.png',
                            'to' => '/portfolio/projects',
                        ],
                        [
                            'title' => 'MDMI Devotionals',
                            'description' => 'Making daily devotionals accessible, even without an internet connection.',
                            'image' => '/assets/aistudio/mdmi_devotional_app_launch_e819ee99.jpg',
                            'to' => '/portfolio/projects',
                        ],
                        [
                            'title' => 'TrendNarra',
                            'description' => 'Creating a better digital experience for storytellers, publishers and readers.',
                            'image' => '/assets/aistudio/3_3caac9b4.png',
                            'to' => '/portfolio/projects',
                        ],
                    ],
                ],
                'testimonials' => [
                    'headline' => 'Testimonials',
                    'title' => 'Good technology. Better experiences.',
                    'description' => 'Hear from the people and organizations we have worked with.',
                    'items' => [
                        [
                            'quote' => 'Timothy took our real estate operations from manual spreadsheets to an automated Next.js and MongoDB platform. Investors browse properties effortlessly and book inspections via WhatsApp in one click.',
                            'user' => [
                                'name' => 'Musa Raski',
                                'description' => 'CEO, Big Dream Homes & Apartments Ltd',
                                'to' => 'https://lnkd.in/emxVY_4G',
                                'avatar' => [
                                    'src' => '/assets/portraits/review_portrait_david_1797611512989.jpg',
                                    'alt' => 'Musa Raski',
                                ],
                            ],
                        ],
                        [
                            'quote' => 'Timothy combined thoughtful product design with dependable backend engineering for Edges Africa. Both our student learning portal and instructor curriculum builder handle courses, quizzes, and assignments without friction.',
                            'user' => [
                                'name' => 'Sam I.',
                                'description' => 'Curriculum & Product Lead, Edges Africa',
                                'avatar' => [
                                    'src' => '/assets/portraits/review_portrait_edtech_1797611515170.jpg',
                                    'alt' => 'Sam I.',
                                ],
                            ],
                        ],
                        [
                            'quote' => 'MDMI Devotionals solved real connectivity and usability challenges for our congregation. Offline daily devotionals, a private personal prayer journal, multi-speed audio narration, and scheduled watch alerts in one reliable app have blessed members everywhere.',
                            'user' => [
                                'name' => 'Rev. David Tassa',
                                'description' => 'Pastor, The Master\'s Discipleship Ministries Inc.',
                                'avatar' => [
                                    'src' => '/assets/portraits/review_portrait_mdmi_1797611515254.jpg',
                                    'alt' => 'Rev. David Tassa',
                                ],
                            ],
                        ],
                        [
                            'quote' => 'Collaborating with Timothy on TrendNarra gave our editorial team a fast publishing platform with smooth sign-in, dark and light themes, and a clean writing studio. Reader engagement worked effortlessly from launch.',
                            'user' => [
                                'name' => 'Precious Ibitoye',
                                'description' => 'Founder & Chief Editor, TrendNarra Media',
                                'avatar' => [
                                    'src' => '/assets/portraits/review_portrait_precious_1797611515589.jpg',
                                    'alt' => 'Precious Ibitoye',
                                ],
                            ],
                        ],
                    ],
                ],
                'cta' => [
                    'title' => 'Your next big idea starts here.',
                    'description' => 'Whether you\'re building something new, improving an existing system or exploring the right technology for your business, we\'re here to help.',
                    'links' => [
                        [
                            'label' => 'Start a Project',
                            'to' => '/pricing',
                            'icon' => 'i-lucide-arrow-right',
                            'trailing' => true,
                            'color' => 'primary',
                            'variant' => 'solid',
                        ],
                        [
                            'label' => 'Talk to Our Team',
                            'to' => '/chat',
                            'icon' => 'i-lucide-headphones',
                            'color' => 'neutral',
                            'variant' => 'subtle',
                        ],
                    ],
                ],
            ],
            'pricing' => [
                'title' => 'The right solution. The right investment.',
                'description' => 'Flexible pricing for businesses, teams and individuals at every stage of their digital journey. No unnecessary complexity — just clear expectations and technology built around your needs.',
                'subline' => 'Fixed-Price Projects · Monthly Retainers · Products & Courses',
                'tabs' => [
                    [
                        'label' => 'Fixed Projects',
                        'value' => '0',
                    ],
                    [
                        'label' => 'Monthly Retainers',
                        'value' => '1',
                    ],
                ],
                'plans' => [
                    [
                        'title' => 'Technical Advisory & Optimization',
                        'subtitle' => 'For businesses improving existing systems.',
                        'description' => 'Focused technical expertise without committing to a complete rebuild.',
                        'price' => [
                            'month' => '$500',
                            'year' => '$500',
                        ],
                        'billing_period' => '/project',
                        'billing_cycle' => '/mo retainer',
                        'button' => [
                            'label' => 'Discuss Your Requirements',
                            'to' => '/chat',
                            'color' => 'neutral',
                            'variant' => 'subtle',
                        ],
                        'features' => [
                            'Application and website assessment',
                            'Technical recommendations and roadmap',
                            'Performance and usability improvements',
                            'Targeted bug fixes or feature enhancements',
                            'Two rounds of agreed revisions',
                        ],
                    ],
                    [
                        'title' => 'Custom Web Application',
                        'subtitle' => 'For startups and growing businesses.',
                        'description' => 'A complete digital product designed around your business requirements.',
                        'price' => [
                            'month' => '$2,500',
                            'year' => '$1,500',
                        ],
                        'billing_period' => '/project',
                        'billing_cycle' => '/mo retainer',
                        'highlight' => true,
                        'scale' => true,
                        'button' => [
                            'label' => 'Start Your Project',
                            'to' => 'https://www.upwork.com/freelancers/~0126474bed9f28753e?mp_source=share',
                            'target' => '_blank',
                            'color' => 'primary',
                            'variant' => 'solid',
                        ],
                        'features' => [
                            'Custom UI/UX design',
                            'Responsive full-stack development',
                            'Secure user accounts and authentication',
                            'Database and API integration',
                            'Payment gateway integration',
                            'Cloud deployment setup',
                            '30 days of post-launch support',
                        ],
                    ],
                    [
                        'title' => 'Enterprise Digital Solutions',
                        'subtitle' => 'For organizations with complex requirements.',
                        'description' => 'Connected digital systems that simplify operations and support organizational growth.',
                        'price' => [
                            'month' => '$5,000',
                            'year' => '$3,500',
                        ],
                        'billing_period' => '/project',
                        'billing_cycle' => '/mo retainer',
                        'button' => [
                            'label' => 'Book a Consultation',
                            'to' => 'mailto:tjtechnologiesltd@gmail.com',
                            'color' => 'neutral',
                            'variant' => 'subtle',
                        ],
                        'features' => [
                            'Custom business platform',
                            'AI-powered support and automation',
                            'Advanced administrative dashboards',
                            'Role-based team permissions',
                            'Intelligent document and data management',
                            'Third-party system integrations',
                            'Dedicated support arrangements',
                        ],
                    ],
                ],
                'pricingNote' => 'Final pricing depends on project scope, technical complexity, integrations and delivery requirements.',
                'retainer' => [
                    'title' => 'Your technology partner, beyond launch.',
                    'description' => 'Keep your digital systems running smoothly with ongoing maintenance, bug fixes, feature improvements, security updates and technical consulting.',
                    'button' => [
                        'label' => 'Request a Retainer Proposal',
                        'to' => 'mailto:tjtechnologiesltd@gmail.com',
                        'color' => 'primary',
                        'variant' => 'outline',
                    ],
                ],
                'freelance' => [
                    'title' => 'Freelance & Smaller Projects',
                    'description' => 'Need a focused deliverable? Selected freelance services are also available directly through Timothy Ibitoye\'s marketplace profiles.',
                    'note' => 'Marketplace fees, scope and current availability may affect the final price.',
                    'items' => [
                        [
                            'service' => 'UI/UX design',
                            'startingPrice' => '$150',
                        ],
                        [
                            'service' => 'Single page or feature development',
                            'startingPrice' => '$180',
                        ],
                        [
                            'service' => 'Design and frontend development',
                            'startingPrice' => '$450',
                        ],
                        [
                            'service' => 'Web application MVP',
                            'startingPrice' => '$480',
                        ],
                        [
                            'service' => 'Full product development',
                            'startingPrice' => '$900',
                        ],
                        [
                            'service' => 'Advanced SaaS platform',
                            'startingPrice' => '$950',
                        ],
                    ],
                ],
                'logos' => [
                    'title' => 'Built with Trusted Technologies',
                    'icons' => [
                        'i-simple-icons-nvidia',
                        'i-simple-icons-microsoft',
                        'i-simple-icons-huawei',
                        'i-simple-icons-google',
                        'i-simple-icons-github',
                        'i-lucide-shield-check',
                    ],
                ],
                'faq' => [
                    'title' => 'Frequently Asked Questions',
                    'description' => 'Clear answers about project packages, digital products and working with T-J Technologies.',
                    'items' => [
                        [
                            'category' => 'pricing',
                            'label' => 'How much does a custom software project cost?',
                            'content' => 'Pricing depends on the scope, features, technical requirements and complexity of your project. We provide a clear proposal before development begins.',
                        ],
                        [
                            'category' => 'pricing',
                            'label' => 'How long will my project take?',
                            'content' => 'Delivery timelines vary depending on the size and complexity of the project. Your proposal will include an agreed schedule and milestones.',
                        ],
                        [
                            'category' => 'pricing',
                            'label' => 'Can I pay in installments?',
                            'content' => 'Milestone-based payment arrangements can be discussed for custom development projects.',
                        ],
                        [
                            'category' => 'pricing',
                            'label' => 'Do you provide support after launch?',
                            'content' => 'Yes. Post-launch support is available based on your project agreement. Ongoing maintenance can also be arranged through a retainer.',
                        ],
                        [
                            'category' => 'pricing',
                            'label' => 'Will I own my software?',
                            'content' => 'Ownership and source code delivery are defined in your project agreement, including any applicable third-party licensing requirements.',
                        ],
                        [
                            'category' => 'pricing',
                            'label' => 'Can I hire Timothy through Upwork or Fiverr?',
                            'content' => 'Yes. Selected freelance services are available through Timothy Ibitoye\'s professional marketplace profiles.',
                        ],
                        [
                            'category' => 'billing',
                            'label' => 'Do you provide receipts?',
                            'content' => 'Yes. Store purchases include digital payment receipts. Documentation for custom projects can be arranged as part of your engagement.',
                        ],
                        [
                            'category' => 'general',
                            'label' => 'How do I get started?',
                            'content' => 'Share your requirements with us. We\'ll help you identify the right solution, scope and engagement model.',
                        ],
                    ],
                ],
            ],
            'footer' => [
                'tagline' => 'T-J Technologies — Built For You.',
                'description' => 'Software, intelligent systems and digital experiences that help people and businesses move forward.',
                'portfolioLinkLabel' => 'Founder Portfolio',
                'columns' => [
                    [
                        'label' => 'Solutions',
                        'children' => [
                            [
                                'label' => 'Software Development',
                                'to' => '/pricing',
                            ],
                            [
                                'label' => 'AI & Automation',
                                'to' => '/pricing',
                            ],
                            [
                                'label' => 'Product Design',
                                'to' => '/pricing',
                            ],
                            [
                                'label' => 'Cloud & Security',
                                'to' => '/pricing',
                            ],
                            [
                                'label' => 'Technical Consulting',
                                'to' => '/chat',
                            ],
                        ],
                    ],
                    [
                        'label' => 'Products',
                        'children' => [
                            [
                                'label' => 'Software',
                                'to' => '/products',
                            ],
                            [
                                'label' => 'Hardware',
                                'to' => '/products',
                            ],
                            [
                                'label' => 'Courses & Training',
                                'to' => '/products',
                            ],
                            [
                                'label' => 'Digital Resources',
                                'to' => '/products',
                            ],
                        ],
                    ],
                    [
                        'label' => 'Resources',
                        'children' => [
                            [
                                'label' => 'Help Center',
                                'to' => '/docs',
                            ],
                            [
                                'label' => 'Insights',
                                'to' => '/blog',
                            ],
                            [
                                'label' => 'What\'s New',
                                'to' => '/changelog',
                            ],
                            [
                                'label' => 'Customer Support',
                                'to' => '/chat',
                            ],
                        ],
                    ],
                    [
                        'label' => 'Company',
                        'children' => [
                            [
                                'label' => 'About Us',
                                'to' => '/portfolio/about',
                            ],
                            [
                                'label' => 'Our Founder',
                                'to' => '/portfolio',
                            ],
                            [
                                'label' => 'Our Work',
                                'to' => '/portfolio/projects',
                            ],
                            [
                                'label' => 'Contact Us',
                                'to' => '/chat',
                            ],
                        ],
                    ],
                ],
                'newsletter' => [
                    'heading' => 'Good ideas, straight to your inbox.',
                    'description' => 'Product updates, practical insights and things we\'re building. No unnecessary noise.',
                    'placeholder' => 'Your email address',
                    'buttonLabel' => 'Subscribe',
                    'successMessage' => 'You\'re on the list. Welcome aboard!',
                    'existingMessage' => 'You\'re already subscribed.',
                    'invalidMessage' => 'Please enter a valid email address.',
                ],
                'legalLine' => 'T-J Technologies Limited · Built For You · Serving Clients Worldwide · RC: 9232247',
                'legalLinks' => [
                    [
                        'label' => 'Privacy Policy',
                        'to' => '/privacy',
                    ],
                    [
                        'label' => 'Terms of Service',
                        'to' => '/terms',
                    ],
                ],
                'socials' => [
                    [
                        'icon' => 'i-lucide-briefcase',
                        'to' => '/portfolio',
                        'ariaLabel' => 'Timothy Ibitoye Portfolio',
                    ],
                    [
                        'icon' => 'i-simple-icons-linkedin',
                        'to' => 'https://www.linkedin.com/in/timothyibit/',
                        'target' => '_blank',
                        'ariaLabel' => 'Timothy Ibitoye on LinkedIn',
                    ],
                    [
                        'icon' => 'i-simple-icons-x',
                        'to' => 'https://x.com/TJ_Technologies',
                        'target' => '_blank',
                        'ariaLabel' => 'T-J Technologies on X',
                    ],
                    [
                        'icon' => 'i-simple-icons-instagram',
                        'to' => 'https://www.instagram.com/tj.technologies',
                        'target' => '_blank',
                        'ariaLabel' => 'T-J Technologies on Instagram',
                    ],
                    [
                        'icon' => 'i-simple-icons-upwork',
                        'to' => 'https://www.upwork.com/freelancers/~0126474bed9f28753e?mp_source=share',
                        'target' => '_blank',
                        'ariaLabel' => 'Timothy Ibitoye on Upwork',
                    ],
                    [
                        'icon' => 'i-simple-icons-fiverr',
                        'to' => 'https://www.fiverr.com/timothyibit',
                        'target' => '_blank',
                        'ariaLabel' => 'Timothy Ibitoye on Fiverr',
                    ],
                    [
                        'icon' => 'i-simple-icons-github',
                        'to' => 'https://github.com/Timothyibit',
                        'target' => '_blank',
                        'ariaLabel' => 'Timothy Ibitoye on GitHub',
                    ],
                ],
            ],
            'support' => [
                'brandLabel' => 'T-J Technologies Support',
                'badgeLabel' => 'Customer Support',
                'description' => 'Find quick answers, get help with your purchases or connect directly with our support team.',
                'assistantName' => 'T-J Support Assistant',
                'assistantIntro' => 'Hi! I\'m the T-J Support Assistant. I can help you find product information, understand our services and navigate the Help Center. If you need help with a specific account, order or technical issue, I can guide you to our support team.',
                'promptPlaceholder' => 'Tell us what you need help with...',
                'humanSupportLabel' => 'Contact Support Team',
                'newConversationLabel' => 'New Conversation',
                'searchPlaceholder' => 'Search Conversations',
                'privacyNotice' => 'Never share passwords, PINs or verification codes.',
                'fallbackMessage' => 'I couldn\'t find a reliable answer. Our support team can help.',
                'messageSentNotice' => 'Message received. Our team will get back to you.',
                'quickTopics' => [
                    [
                        'label' => 'Track my order',
                        'icon' => 'i-lucide-receipt',
                        'action' => 'chat',
                    ],
                    [
                        'label' => 'Payment assistance',
                        'icon' => 'i-lucide-credit-card',
                        'action' => 'chat',
                    ],
                    [
                        'label' => 'Access my downloads',
                        'icon' => 'i-lucide-download',
                        'action' => 'chat',
                    ],
                    [
                        'label' => 'Product questions',
                        'icon' => 'i-lucide-package',
                        'action' => 'chat',
                    ],
                    [
                        'label' => 'Technical support',
                        'icon' => 'i-lucide-wrench',
                        'action' => 'chat',
                    ],
                    [
                        'label' => 'Contact our team',
                        'icon' => 'i-lucide-mail',
                        'action' => 'message',
                    ],
                ],
            ],
            'store' => [
                'searchPlaceholder' => 'Find a product...',
                'emptySearch' => 'No products found. Try a different search.',
                'emptyCart' => 'Your cart is waiting for something great.',
                'continueShopping' => 'Continue Shopping',
                'addedToCart' => 'Added to your cart.',
                'checkoutTitle' => 'Secure Checkout',
                'paymentPending' => 'We\'re confirming your payment.',
                'paymentSuccess' => 'You\'re all set! Your payment was successful.',
                'paymentFailed' => 'Your payment couldn\'t be completed. Please try again.',
                'digitalDeliveryReady' => 'Your purchase is ready to access.',
                'orderHistoryLabel' => 'My Orders',
                'downloadsLabel' => 'My Downloads',
                'outOfStockLabel' => 'Currently Unavailable',
                'reviewsLabel' => 'Customer Reviews',
                'noReviewsLabel' => 'Be the first to share your experience.',
                'downloadButton' => 'Download File',
                'courseAccessButton' => 'Start Learning',
            ],
            'changelog' => [
                'title' => 'What\'s New',
                'description' => 'Always getting better. Discover new features, product improvements and important milestones across T-J Technologies.',
                'categories' => [
                    'All Updates',
                    'New Features',
                    'Improvements',
                    'Security',
                    'Company News',
                ],
                'releases' => [
                    [
                        'date' => '2026-03-15',
                        'displayDate' => 'March 15, 2026',
                        'badge' => 'Product Update',
                        'title' => 'A more connected learning experience',
                        'description' => 'Edges Africa is now integrated into the T-J Technologies ecosystem, bringing digital learning and skills development closer to our wider platform.',
                        'body' => 'Learners can access structured course experiences, learning progress and supported completion resources directly through our connected platform.',
                    ],
                    [
                        'date' => '2026-03-01',
                        'displayDate' => 'March 1, 2026',
                        'badge' => 'New Feature',
                        'title' => 'More ways to pay',
                        'description' => 'We\'ve expanded our checkout experience with support for Nigerian Naira and US Dollar payments through Paystack, Flutterwave and Squad.',
                        'body' => 'Customers can enjoy more payment options, digital receipts and clearer order confirmations.',
                    ],
                    [
                        'date' => '2026-02-18',
                        'displayDate' => 'February 18, 2026',
                        'badge' => 'Improvement',
                        'title' => 'Simpler, more secure digital downloads',
                        'description' => 'Purchased digital resources are now delivered through protected access links within customer accounts.',
                        'body' => 'This update improves how customers access courses, software and downloadable resources while keeping files safe.',
                    ],
                    [
                        'date' => '2026-02-05',
                        'displayDate' => 'February 5, 2026',
                        'badge' => 'New Feature',
                        'title' => 'A better way to get help',
                        'description' => 'Our updated Help Center makes it easier to find product information, explore support guides and connect with our team.',
                        'body' => 'The support experience combines knowledge-based assistance with direct human support.',
                    ],
                    [
                        'date' => '2026-01-20',
                        'displayDate' => 'January 20, 2026',
                        'badge' => 'Company News',
                        'title' => 'Introducing T-J Technologies Limited',
                        'description' => 'T-J Technologies Limited has reached an important milestone with its corporate incorporation and the launch of its unified digital platform.',
                        'body' => 'Software, learning resources, hardware and customer support now come together in one connected experience. Built For You — from the beginning.',
                    ],
                ],
            ],
            'blog' => [
                'title' => 'Insights',
                'description' => 'Ideas worth building on. Explore practical insights, fresh perspectives and lessons across software engineering, AI, product design and education.',
                'categories' => [
                    'All Articles',
                    'Software Engineering',
                    'AI & Automation',
                    'Design & UX',
                    'Business & Technology',
                    'Cloud & Security',
                    'Learning & Careers',
                    'Company News',
                ],
            ],
            'helpCenter' => [
                'title' => 'Help Center',
                'description' => 'Find answers. Keep moving. Everything you need to get started, manage your account and make the most of T-J Technologies.',
                'searchPlaceholder' => 'Search articles, guides and answers...',
                'categories' => [
                    [
                        'title' => 'Getting Started',
                        'description' => 'Everything you need to begin.',
                        'icon' => 'i-lucide-rocket',
                        'to' => '/docs/getting-started',
                    ],
                    [
                        'title' => 'Account & Security',
                        'description' => 'Manage and protect your account.',
                        'icon' => 'i-lucide-shield-check',
                        'to' => '/docs/getting-started',
                    ],
                    [
                        'title' => 'Orders & Payments',
                        'description' => 'Purchases, billing and receipts.',
                        'icon' => 'i-lucide-credit-card',
                        'to' => '/docs/getting-started',
                    ],
                    [
                        'title' => 'Digital Products',
                        'description' => 'Access your files and courses.',
                        'icon' => 'i-lucide-download',
                        'to' => '/docs/getting-started',
                    ],
                    [
                        'title' => 'Learning & Training',
                        'description' => 'Learn with Edges Africa.',
                        'icon' => 'i-lucide-graduation-cap',
                        'to' => '/docs/getting-started',
                    ],
                    [
                        'title' => 'Technical Support',
                        'description' => 'Troubleshooting and assistance.',
                        'icon' => 'i-lucide-headphones',
                        'to' => '/chat',
                    ],
                ],
            ],
            'uxCopy' => [
                'auth' => [
                    'signInHeading' => 'Welcome back.',
                    'signInDescription' => 'Sign in to access your account.',
                    'registerHeading' => 'Let\'s get you started.',
                    'registerDescription' => 'Create your T-J Technologies account.',
                    'invalidCredentials' => 'Your email or password is incorrect.',
                    'sessionExpired' => 'Your session has expired. Please sign in again.',
                    'signOutLabel' => 'Sign out',
                ],
                'dashboard' => [
                    'description' => 'Manage your purchases, account and support conversations.',
                    'ordersLabel' => 'My Orders',
                    'downloadsLabel' => 'My Downloads',
                    'billingLabel' => 'Billing & Payments',
                    'securityLabel' => 'Account Security',
                    'profileLabel' => 'Personal Information',
                    'supportLabel' => 'Help & Support',
                    'noOrders' => 'Your orders will appear here.',
                    'noDownloads' => 'Your purchased digital products will appear here.',
                    'saveButton' => 'Save Changes',
                    'savedConfirmation' => 'Your changes have been saved.',
                ],
                'errors' => [
                    'notFound' => 'Looks like you\'ve taken a detour. We couldn\'t find the page you\'re looking for.',
                    'notFoundAction' => 'Back to Home',
                    'serverError' => 'Something went wrong. We\'re having trouble loading this page. Please try again shortly.',
                    'serverErrorAction' => 'Try Again',
                    'offline' => 'You\'re offline. Check your internet connection and try again.',
                    'offlineAction' => 'Retry Connection',
                    'restricted' => 'This area is restricted. You don\'t have permission to access this page.',
                    'restrictedAction' => 'Back to Dashboard',
                ],
            ],
            'seo' => [
                'home' => [
                    'title' => 'T-J Technologies — Software, AI & Digital Solutions',
                    'description' => 'T-J Technologies builds custom software, AI solutions and digital products that help businesses simplify operations, improve experiences and grow.',
                ],
                'solutions' => [
                    'title' => 'Technology Solutions & Software Development — T-J Technologies',
                    'description' => 'Explore custom software development, AI automation, product design, cloud engineering and technical consulting from T-J Technologies.',
                ],
                'products' => [
                    'title' => 'Software, Courses & Hardware — T-J Technologies',
                    'description' => 'Discover software, digital courses, developer workstations and practical technology products from T-J Technologies.',
                ],
                'pricing' => [
                    'title' => 'Pricing & Project Packages — T-J Technologies',
                    'description' => 'Explore flexible project packages, professional technology services and ongoing support tailored to your business requirements.',
                ],
                'support' => [
                    'title' => 'Customer Support — T-J Technologies',
                    'description' => 'Get assistance with your T-J Technologies account, orders, payments, downloads and technical questions.',
                ],
                'helpCenter' => [
                    'title' => 'Help Center & Customer Guides — T-J Technologies',
                    'description' => 'Find practical guides and answers to common questions about T-J Technologies products, services and customer accounts.',
                ],
                'insights' => [
                    'title' => 'Technology Insights & Articles — T-J Technologies',
                    'description' => 'Explore practical articles on software engineering, artificial intelligence, digital business, product design and technology education.',
                ],
                'whatsNew' => [
                    'title' => 'Product Updates & Releases — T-J Technologies',
                    'description' => 'Discover the latest product improvements, platform updates and company milestones from T-J Technologies.',
                ],
                'about' => [
                    'title' => 'About T-J Technologies — Built For You',
                    'description' => 'Learn about T-J Technologies, our people-first philosophy and our commitment to practical, accessible technology.',
                ],
                'portfolio' => [
                    'title' => 'Timothy Ibitoye — Founder & Software Engineer',
                    'description' => 'Meet Timothy Ibitoye, Founder of T-J Technologies and software engineer specializing in digital products, intelligent systems and human-centered technology.',
                ],
                'projects' => [
                    'title' => 'Selected Projects — Timothy Ibitoye',
                    'description' => 'Explore Timothy Ibitoye\'s selected software projects, digital platforms and engineering case studies.',
                ],
                'speaking' => [
                    'title' => 'Speaking & Technical Workshops — Timothy Ibitoye',
                    'description' => 'Explore Timothy Ibitoye\'s technical speaking topics, workshops, mentorship and community engagement.',
                ],
            ],
        ];
    }
}
