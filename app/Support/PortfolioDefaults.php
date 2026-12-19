<?php

namespace App\Support;

class PortfolioDefaults
{
    public static function allowedSections(): array
    {
        return [
            'profile',
            'hero',
            'about',
            'experience',
            'capabilities',
            'projectsPage',
            'projects',
            'credentials',
            'blog',
            'testimonials',
            'faq',
            'cta',
            'aboutPage',
            'speakingPage',
            'footerLinks',
            'seo',
        ];
    }

    public static function all(): array
    {
        return [
            'profile' => [
                'name' => 'Timothy Ibitoye',
                'tagline' => 'Technology Founder · Software Engineer · Digital Innovator',
                'description' => 'Founder of T-J Technologies, building intelligent systems, scalable software and meaningful digital experiences at the intersection of technology, design and business.',
                'portraitLight' => '/assets/aistudio/timothy_photo_66d453d4.jpg',
                'portraitDark' => '/assets/aistudio/timothy_photo_66d453d4.jpg',
                'portraitAlt' => 'Timothy Ibitoye — Founder of T-J Technologies, Software Engineer & AI Solutions Engineer',
                'email' => 'timothyibit@gmail.com',
                'companyEmail' => 'tjtechnologiesltd@gmail.com',
                'cvLink' => 'https://timothyibitoye.cv/',
                'meetingLink' => 'https://www.upwork.com/freelancers/~0126474bed9f28753e?mp_source=share',
                'available' => true,
                'availabilityLabel' => 'Available for Projects & Strategic Collaborations',
                'unavailableLabel' => 'Not available at the moment',
            ],
            'hero' => [
                'links' => [
                    [
                        'label' => 'Explore My Work',
                        'to' => '/portfolio/projects',
                        'color' => 'primary',
                        'variant' => 'solid',
                        'icon' => '',
                        'target' => '',
                    ],
                    [
                        'label' => 'View CV',
                        'to' => 'https://timothyibitoye.cv/',
                        'target' => '_blank',
                        'color' => 'neutral',
                        'variant' => 'subtle',
                        'icon' => 'i-lucide-file-text',
                    ],
                ],
                'images' => [
                    [
                        'src' => '/assets/aistudio/1_961bccc9.png',
                        'alt' => 'Responsive Frontend Development — Big Dream Homes',
                        'fit' => 'contain',
                    ],
                    [
                        'src' => '/assets/aistudio/2_0d71905e.png',
                        'alt' => 'Modern SaaS UI/UX Design — Edges Africa',
                        'fit' => 'contain',
                    ],
                    [
                        'src' => '/assets/aistudio/3_3caac9b4.png',
                        'alt' => 'End-to-End Web Application Development — TrendNarra',
                        'fit' => 'contain',
                    ],
                    [
                        'src' => '/assets/aistudio/3_d4ae025b.png',
                        'alt' => 'Clean Architecture: React, Node & Laravel',
                        'fit' => 'contain',
                    ],
                    [
                        'src' => '/assets/aistudio/2_21d6f95f.png',
                        'alt' => 'Responsive Business Platforms — Big Dream Homes',
                        'fit' => 'contain',
                    ],
                    [
                        'src' => '/assets/aistudio/1_61592023.png',
                        'alt' => 'SaaS & Dashboard Expert — Edges Africa',
                        'fit' => 'contain',
                    ],
                    [
                        'src' => '/assets/aistudio/mdmi_devotional_app_launch_e819ee99.jpg',
                        'alt' => 'MDMI Devotionals — Mobile Application',
                        'fit' => 'cover',
                    ],
                    [
                        'src' => '/assets/aistudio/ft1_428ba7a1.png',
                        'alt' => 'HealthTracker — Digital Wellness & Health Analytics',
                        'fit' => 'cover',
                    ],
                    [
                        'src' => '/assets/aistudio/game1_0290bf38.png',
                        'alt' => 'Assembly: Endgame — Interactive Web Game',
                        'fit' => 'contain',
                    ],
                ],
            ],
            'about' => [
                'title' => 'Engineering Technology. Creating Meaningful Impact.',
                'description' => 'I am Timothy Ibitoye, a multidisciplinary technology professional and Founder of T-J Technologies, partnering with organizations and individuals worldwide—both digitally and on-site. My expertise spans full-stack software engineering, systems engineering, artificial intelligence, technical project management and digital product design. With hands-on experience dating back to 2020, a background in Computer Science at the University of Abuja, and professional credentials from NVIDIA, Microsoft, Huawei and Cisco, I transform complex challenges into practical, reliable and scalable digital solutions guided by Human Profit—technology that empowers people, simplifies experiences and creates lasting value.',
            ],
            'experience' => [
                'title' => 'Work Experience',
                'items' => [
                    [
                        'position' => 'Founder & Lead Software Engineer',
                        'date' => '2024 – Present',
                        'company' => [
                            'name' => 'T-J Technologies Limited',
                            'logo' => 'i-lucide-shield-check',
                            'url' => 'https://www.linkedin.com/company/t-j-tech',
                            'color' => '#2563EB',
                        ],
                    ],
                    [
                        'position' => 'Frontend Engineering & Product Design Lead',
                        'date' => '2025 – 2026',
                        'company' => [
                            'name' => 'GDSC — University of Abuja',
                            'logo' => 'i-lucide-code-2',
                            'url' => 'https://www.linkedin.com/in/timothyibit/',
                            'color' => '#16A34A',
                        ],
                    ],
                    [
                        'position' => 'Full-Stack Software Developer',
                        'date' => '2020 – 2026',
                        'company' => [
                            'name' => 'Lilly Global Links',
                            'logo' => 'i-lucide-layers',
                            'url' => 'https://www.linkedin.com/in/timothyibit/',
                            'color' => '#0EA5E9',
                        ],
                    ],
                    [
                        'position' => 'Digital Designer & Creative Technology Instructor',
                        'date' => '2020 – 2025',
                        'company' => [
                            'name' => 'Lily Press',
                            'logo' => 'i-lucide-pen-tool',
                            'url' => 'https://www.linkedin.com/in/timothyibit/',
                            'color' => '#D97706',
                        ],
                    ],
                ],
            ],
            'capabilities' => [
                'title' => 'Expertise & Services',
                'description' => 'Combining technical leadership, engineering excellence and strategic design to deliver reliable digital solutions from concept to deployment.',
                'items' => [
                    [
                        'title' => 'Technical Project & Product Management',
                        'description' => 'Leading digital initiatives through strategic planning, requirements analysis, agile delivery, stakeholder management and cross-functional collaboration.',
                        'icon' => 'i-lucide-kanban',
                    ],
                    [
                        'title' => 'Full-Stack Software Engineering',
                        'description' => 'Designing and developing secure, scalable and high-performance web applications, enterprise platforms, APIs and database-driven systems using modern technologies.',
                        'icon' => 'i-lucide-code-xml',
                    ],
                    [
                        'title' => 'Artificial Intelligence & Intelligent Automation',
                        'description' => 'Developing AI-powered solutions, Retrieval-Augmented Generation (RAG) systems, intelligent assistants, knowledge management tools and automated business workflows.',
                        'icon' => 'i-lucide-sparkles',
                    ],
                    [
                        'title' => 'Digital Product Design (UI/UX)',
                        'description' => 'Creating intuitive, accessible and visually engaging digital experiences through user research, interface design, interactive prototyping and comprehensive design systems.',
                        'icon' => 'i-lucide-figma',
                    ],
                    [
                        'title' => 'Systems Engineering & Cloud Infrastructure',
                        'description' => 'Architecting reliable digital systems, cloud-based infrastructure, offline-first applications, integrated services and scalable deployment environments.',
                        'icon' => 'i-lucide-cloud',
                    ],
                    [
                        'title' => 'Cybersecurity & Identity Management',
                        'description' => 'Integrating security into the software development lifecycle through secure authentication, access control, data protection, identity management and privacy-focused architecture.',
                        'icon' => 'i-lucide-shield-check',
                    ],
                ],
            ],
            'projectsPage' => [
                'title' => 'Selected Work & Case Studies',
                'description' => 'A collection of products, platforms and digital experiences designed, engineered and brought to life by Timothy Ibitoye and T-J Technologies. Each project represents a real challenge, a thoughtful solution and an opportunity to create meaningful impact.',
                'sectionTitle' => 'Selected Work',
                'sectionDescription' => 'A curated selection of web platforms, mobile applications and software systems developed for businesses, communities and institutions.',
                'exploreAllLabel' => 'Explore All Case Studies',
                'links' => [
                    [
                        'label' => 'Hire on Upwork',
                        'to' => 'https://www.upwork.com/freelancers/~0126474bed9f28753e?mp_source=share',
                        'target' => '_blank',
                        'color' => 'primary',
                        'variant' => 'solid',
                        'icon' => 'i-simple-icons-upwork',
                    ],
                    [
                        'label' => 'View CV',
                        'to' => 'https://timothyibitoye.cv/',
                        'target' => '_blank',
                        'color' => 'neutral',
                        'variant' => 'outline',
                        'icon' => 'i-lucide-file-text',
                    ],
                    [
                        'label' => 'Get in Touch',
                        'to' => 'mailto:timothyibit@gmail.com',
                        'target' => '',
                        'color' => 'neutral',
                        'variant' => 'subtle',
                        'icon' => 'i-lucide-mail',
                    ],
                ],
            ],
            'projects' => [
                [
                    'id' => 'tjtech-cloud-platform',
                    'title' => 'T-J Technologies — Digital Commerce & Customer Experience Platform',
                    'category' => 'E-Commerce',
                    'role' => 'Founder & Lead Software Engineer',
                    'contributors' => '',
                    'description' => 'An integrated digital commerce and customer service platform designed to streamline software distribution, online payments, customer account management and technical support. Incorporates multi-currency payment processing, secure authentication, automated order fulfillment and role-based administrative controls.',
                    'impact' => 'Unified commerce, customer management and support operations within a centralized digital ecosystem.',
                    'image' => '/assets/aistudio/T-J_Technologies_3d_55267ffa.png',
                    'fit' => 'cover',
                    'screenshots' => [
                        '/assets/aistudio/T-J_Technologies_3d_55267ffa.png',
                    ],
                    'url' => '/products',
                    'secondaryUrl' => '',
                    'secondaryLabel' => '',
                    'repoUrl' => 'https://github.com/Timothyibit',
                    'tags' => [
                        'E-Commerce',
                        'Enterprise Software',
                        'Nuxt 4',
                        'Laravel API',
                        'Payment Integrations',
                    ],
                    'date' => '2026-04-01T00:00:00.000Z',
                    'featured' => true,
                ],
                [
                    'id' => 'mdmi-devotionals',
                    'title' => 'MDMI Devotionals — Mobile Application',
                    'category' => 'Mobile Engineering',
                    'role' => 'Lead Mobile & Systems Engineer',
                    'contributors' => '',
                    'description' => 'A mobile devotional application developed for The Master\'s Discipleship Ministries Inc., providing accessible spiritual resources regardless of internet connectivity. Key features include offline devotional access, an encrypted personal prayer journal, customizable reading experiences, adjustable audio narration and scheduled prayer reminders.',
                    'impact' => 'Improved accessibility to devotional resources through a privacy-focused and reliable mobile experience.',
                    'image' => '/assets/aistudio/mdmi_devotional_app_launch_e819ee99.jpg',
                    'fit' => 'cover',
                    'screenshots' => [
                        '/assets/aistudio/mdmi_devotional_app_launch_e819ee99.jpg',
                        '/assets/aistudio/mdmi_app1_a74d235e.png',
                        '/assets/aistudio/mdmi_app2_2516cf30.png',
                        '/assets/aistudio/mdmi_phone1_e5b8dc87.png',
                        '/assets/aistudio/mdmi_phone2_a4dc77c1.png',
                        '/assets/aistudio/mdmi_phone3_6a6aa242.png',
                        '/assets/aistudio/mdmi_phone4_3ca7908c.png',
                        '/assets/aistudio/mdmi_phone5_f082f7d9.png',
                        '/assets/aistudio/mdmi_phone6_cbd06923.png',
                    ],
                    'url' => 'https://lnkd.in/eT4cU2X6',
                    'secondaryUrl' => 'https://lnkd.in/eWpS6dnX',
                    'secondaryLabel' => 'Ministry Site',
                    'repoUrl' => '',
                    'tags' => [
                        'Mobile Engineering',
                        'Offline-First Architecture',
                        'Privacy-Focused',
                        'Audio Narration',
                    ],
                    'date' => '2026-03-01T00:00:00.000Z',
                    'featured' => true,
                ],
                [
                    'id' => 'proptech-solutions',
                    'title' => 'Big Dream Homes & Apartments — Property Management Platform',
                    'category' => 'PropTech',
                    'role' => 'Lead Full-Stack Software Engineer & Digital Product Designer',
                    'contributors' => 'Collaboration with GenNextJs & David Ibitoye',
                    'description' => 'A property technology platform simplifying property discovery, administration and customer engagement. Integrates digital property listings, advanced search and filtering, investor engagement tools, secure administrative workflows and WhatsApp-enabled inspection booking.',
                    'impact' => 'Transformed manual property management processes into a centralized, accessible digital platform.',
                    'image' => '/assets/aistudio/bg3_0ed03a66.png',
                    'fit' => 'cover',
                    'screenshots' => [
                        '/assets/aistudio/1_961bccc9.png',
                        '/assets/aistudio/2_21d6f95f.png',
                        '/assets/aistudio/bg3_0ed03a66.png',
                        '/assets/aistudio/bg4_b7f8c480.png',
                        '/assets/aistudio/bg5_f4da9a2e.png',
                        '/assets/aistudio/bg6_4839d36e.png',
                        '/assets/aistudio/big_dream_892b6fd8.png',
                    ],
                    'url' => 'https://lnkd.in/emxVY_4G',
                    'secondaryUrl' => '',
                    'secondaryLabel' => '',
                    'repoUrl' => 'https://github.com/Timothyibit',
                    'tags' => [
                        'PropTech',
                        'Digital Transformation',
                        'Next.js 14',
                        'MongoDB',
                        'Prisma',
                    ],
                    'date' => '2026-01-15T00:00:00.000Z',
                    'featured' => true,
                ],
                [
                    'id' => 'edges-africa',
                    'title' => 'Edges Africa — Learning Management Platform',
                    'category' => 'EdTech',
                    'role' => 'Full-Stack Software Engineer & Digital Product Designer',
                    'contributors' => '',
                    'description' => 'A comprehensive digital learning ecosystem designed to expand access to practical education and professional development across Africa. Provides dedicated learning and instructor environments, structured course delivery, multimedia content, assessments, curriculum management and performance analytics.',
                    'impact' => 'Enabled structured digital learning and streamlined educational content management through an integrated platform.',
                    'image' => '/assets/aistudio/home_b993fb65.png',
                    'fit' => 'cover',
                    'screenshots' => [
                        '/assets/aistudio/2_0d71905e.png',
                        '/assets/aistudio/1_61592023.png',
                        '/assets/aistudio/home_b993fb65.png',
                        '/assets/aistudio/std_dash_17fd63db.png',
                        '/assets/aistudio/Course_Builder_e540c593.png',
                        '/assets/aistudio/Instructor_Dsh_63f076cf.png',
                        '/assets/aistudio/course__f127f1c8.png',
                        '/assets/aistudio/course_play_12260367.png',
                        '/assets/aistudio/Instructor_659b42f9.png',
                    ],
                    'url' => 'https://dashboard.edgesafrica.org/',
                    'secondaryUrl' => '',
                    'secondaryLabel' => '',
                    'repoUrl' => 'https://github.com/Timothyibit',
                    'tags' => [
                        'EdTech',
                        'SaaS',
                        'Learning Management Platform',
                        'Video.js',
                        'Analytics',
                    ],
                    'date' => '2025-12-01T00:00:00.000Z',
                    'featured' => true,
                ],
                [
                    'id' => 'trendnarra',
                    'title' => 'TrendNarra — Digital Media & Publishing Platform',
                    'category' => 'Digital Media',
                    'role' => 'Full-Stack Software Engineer & Digital Product Designer',
                    'contributors' => 'Built in collaboration with Precious Ibitoye',
                    'description' => 'A modern editorial and digital publishing platform designed to support independent journalism, storytelling and audience engagement. Features an integrated editorial workspace, secure authentication, content discovery, editorial curation, reader engagement and customizable reading experiences.',
                    'impact' => 'Delivered a streamlined publishing environment that supports content creators and improves the digital reading experience.',
                    'image' => '/assets/aistudio/tr_Home_Page_51287f3d.png',
                    'fit' => 'cover',
                    'screenshots' => [
                        '/assets/aistudio/3_3caac9b4.png',
                        '/assets/aistudio/3_d4ae025b.png',
                        '/assets/aistudio/tr_Home_Page_51287f3d.png',
                        '/assets/aistudio/home_page_a797902b.png',
                        '/assets/aistudio/tr_blog_5b88662b.png',
                        '/assets/aistudio/tr_add_blog_5119e667.png',
                        '/assets/aistudio/tr_admin_dashboard_8410dd76.png',
                        '/assets/aistudio/blog_white_theme_698ca81e.png',
                        '/assets/aistudio/blog_comment_80a8f996.png',
                    ],
                    'url' => 'https://lnkd.in/dWkgC-D5',
                    'secondaryUrl' => '',
                    'secondaryLabel' => '',
                    'repoUrl' => 'https://github.com/Timothyibit',
                    'tags' => [
                        'Digital Media',
                        'Content Management',
                        'Next.js',
                        'MongoDB Atlas',
                        'Prisma',
                    ],
                    'date' => '2025-10-15T00:00:00.000Z',
                    'featured' => true,
                ],
                [
                    'id' => 'healthtracker',
                    'title' => 'HealthTracker — Digital Wellness & Health Analytics',
                    'category' => 'HealthTech',
                    'role' => 'Technical Lead & Full-Stack Software Engineer',
                    'contributors' => '',
                    'description' => 'A collaborative academic software engineering project developed by Computer Science students at the University of Abuja. Enables users to monitor nutrition, hydration, physical activity and personal wellness through interactive dashboards, secure user accounts and integrated health calculators.',
                    'impact' => 'Demonstrated the practical application of software engineering and data visualization to personal health and wellness management.',
                    'image' => '/assets/aistudio/ft1_428ba7a1.png',
                    'fit' => 'cover',
                    'screenshots' => [
                        '/assets/aistudio/ft1_428ba7a1.png',
                        '/assets/aistudio/ft2_0961aebd.png',
                        '/assets/aistudio/ft3_773f43f7.png',
                        '/assets/aistudio/ft4_2763dc3f.png',
                        '/assets/aistudio/ft5_e47c0179.png',
                        '/assets/aistudio/ft6_b8299f0b.png',
                        '/assets/aistudio/ft7_ed49b34e.png',
                        '/assets/aistudio/ft8_3a497563.png',
                        '/assets/aistudio/ft9_d9099a76.png',
                        '/assets/aistudio/ft10_70cd41d5.png',
                    ],
                    'url' => 'https://lnkd.in/dCsGGFqu',
                    'secondaryUrl' => '',
                    'secondaryLabel' => '',
                    'repoUrl' => 'https://github.com/Timothyibit',
                    'tags' => [
                        'HealthTech',
                        'Data Visualization & Analytics',
                        'Node.js',
                        'Express',
                        'MongoDB',
                    ],
                    'date' => '2025-06-01T00:00:00.000Z',
                    'featured' => true,
                ],
                [
                    'id' => 'assembly-endgame',
                    'title' => 'Assembly: Endgame — Interactive Web Game',
                    'category' => 'Interactive Development',
                    'role' => 'Frontend Software Engineer & Game UI Designer',
                    'contributors' => '',
                    'description' => 'An interactive word-deduction game that challenges players to identify hidden programming-related terms through strategic guessing and real-time visual feedback. Demonstrates responsive interface development, state management, interactive logic and engaging user experience design.',
                    'impact' => 'Delivered an accessible, responsive and engaging browser-based gaming experience.',
                    'image' => '/assets/aistudio/game1_0290bf38.png',
                    'fit' => 'contain',
                    'screenshots' => [
                        '/assets/aistudio/game1_0290bf38.png',
                        '/assets/aistudio/game2_fc97129c.png',
                        '/assets/aistudio/game3_b0f9a1ba.png',
                        '/assets/aistudio/3_d4ae025b.png',
                    ],
                    'url' => 'https://lnkd.in/dSKHpqKz',
                    'secondaryUrl' => '',
                    'secondaryLabel' => '',
                    'repoUrl' => 'https://github.com/Timothyibit',
                    'tags' => [
                        'Interactive Development',
                        'Game Engineering',
                        'JavaScript',
                        'HTML5 & CSS3',
                    ],
                    'date' => '2025-03-01T00:00:00.000Z',
                    'featured' => true,
                ],
            ],
            'credentials' => [
                'title' => 'Education & Professional Credentials',
                'description' => 'A foundation in Computer Science complemented by industry-recognized technical training and professional certifications across software engineering, artificial intelligence, cloud computing and cybersecurity.',
                'education' => [
                    'institution' => 'University of Abuja',
                    'degree' => 'Bachelor of Science (B.Sc.), Computer Science',
                    'period' => '2023 – 2026',
                    'highlights' => 'Academic foundation complemented by technical leadership, collaborative software development, hackathon participation, peer mentorship and community engagement.',
                ],
                'certifications' => [
                    [
                        'title' => 'Building RAG Agents with LLMs',
                        'issuer' => 'NVIDIA · FRNDiLY FraMe',
                        'issued' => 'Dec 2025',
                        'credentialId' => '1nIOV2xDStuq96d-l6tvKg',
                        'verifyUrl' => '',
                    ],
                    [
                        'title' => 'HCIA Cloud Computing',
                        'issuer' => 'Huawei ICT Academy',
                        'issued' => 'Oct 2025',
                        'credentialId' => '20260322000622',
                        'verifyUrl' => '',
                    ],
                    [
                        'title' => 'Security, Compliance & Identity Fundamentals',
                        'issuer' => 'Microsoft',
                        'issued' => 'Nov 2024',
                        'credentialId' => 'Microsoft Verified',
                        'verifyUrl' => '',
                    ],
                    [
                        'title' => 'Microsoft Certified: Azure Fundamentals',
                        'issuer' => 'Microsoft',
                        'issued' => 'Nov 2024',
                        'credentialId' => 'Microsoft Verified',
                        'verifyUrl' => '',
                    ],
                    [
                        'title' => 'IT Essentials: Hardware & Networking',
                        'issuer' => 'Cisco Networking Academy',
                        'issued' => 'Dec 2024',
                        'credentialId' => 'Cisco Verified',
                        'verifyUrl' => '',
                    ],
                    [
                        'title' => 'Data Scientist / Machine Learning Engineer',
                        'issuer' => 'DIVIC Corp.',
                        'issued' => 'Sep 2025',
                        'credentialId' => 'Python & ML',
                        'verifyUrl' => '',
                    ],
                    [
                        'title' => 'Generative AI & Web Engineering',
                        'issuer' => 'DIVIC Corp.',
                        'issued' => 'Sep 2025',
                        'credentialId' => 'Rails & GenAI',
                        'verifyUrl' => '',
                    ],
                    [
                        'title' => 'Soft Skills & Leadership Training',
                        'issuer' => 'Jobberman · Propel · Mastercard Foundation',
                        'issued' => 'Nov 2025',
                        'credentialId' => 'Leadership & Delivery',
                        'verifyUrl' => '',
                    ],
                ],
                'stack' => [
                    [
                        'label' => 'Software & Frameworks',
                        'value' => 'TypeScript · JavaScript · PHP · Python · React · Next.js · Nuxt · Vue · Node.js · Laravel · Ruby on Rails · Tailwind CSS',
                    ],
                    [
                        'label' => 'Data, Cloud & Security',
                        'value' => 'MySQL · MongoDB · Prisma · Cloudinary · Azure · Huawei Cloud · Microsoft Entra ID · Authentication & Access Control',
                    ],
                    [
                        'label' => 'AI, Design & Delivery',
                        'value' => 'AI-Powered Assistants · RAG Systems · Machine Learning · Data Visualization · Figma · Creative Suite · Agile Delivery',
                    ],
                ],
            ],
            'blog' => [
                'title' => 'Insights & Perspectives',
                'description' => 'Exploring software engineering, emerging technologies, digital transformation, product innovation and the role of technology in shaping a more accessible and connected future.',
                'maxPosts' => 3,
                'featuredArticleIds' => [],
                'autoFallback' => true,
            ],
            'testimonials' => [
                [
                    'quote' => 'Timothy took our real estate operations from manual spreadsheets to an automated Next.js and MongoDB platform. Investors browse Abuja listings effortlessly, book inspections via WhatsApp in one click, and our admin team manages everything securely.',
                    'author' => [
                        'name' => 'Musa Raski',
                        'description' => 'CEO, Big Dream Homes & Apartments Ltd',
                        'avatar' => [
                            'src' => '/assets/portraits/review_portrait_david_1797611512989.jpg',
                            'alt' => 'Musa Raski',
                        ],
                    ],
                ],
                [
                    'quote' => 'Collaborating with Timothy on TrendNarra gave our editorial team a fast publishing platform with smooth sign-in, dark and light themes, and a clean writing studio. Reader engagement worked effortlessly from launch.',
                    'author' => [
                        'name' => 'Precious Ibitoye',
                        'description' => 'Founder & Chief Editor, TrendNarra Media',
                        'avatar' => [
                            'src' => '/assets/portraits/review_portrait_precious_1797611515589.jpg',
                            'alt' => 'Precious Ibitoye',
                        ],
                    ],
                ],
                [
                    'quote' => 'MDMI Devotionals solved real connectivity and usability challenges for our congregation. Offline daily devotionals, an encrypted personal prayer journal, multi-speed audio narration, and scheduled watch alerts in one reliable app have blessed members everywhere.',
                    'author' => [
                        'name' => 'Rev. David Tassa',
                        'description' => 'Pastor, The Master\'s Discipleship Ministries Inc.',
                        'avatar' => [
                            'src' => '/assets/portraits/review_portrait_mdmi_1797611515254.jpg',
                            'alt' => 'Rev. David Tassa',
                        ],
                    ],
                ],
                [
                    'quote' => 'Timothy combined thoughtful product design with dependable backend engineering for Edges Africa. Both our student learning portal and instructor curriculum builder handle courses, quizzes, and assignments without friction.',
                    'author' => [
                        'name' => 'Sam I.',
                        'description' => 'Curriculum & Product Lead, Edges Africa',
                        'avatar' => [
                            'src' => '/assets/portraits/review_portrait_edtech_1797611515170.jpg',
                            'alt' => 'Sam I.',
                        ],
                    ],
                ],
                [
                    'quote' => 'As UI/UX Lead at GDSC University of Abuja, Timothy elevated how we design and ship community software. His Figma prototypes and mentorship helped our teams launch three web projects on schedule and boosted workshop attendance by 40%.',
                    'author' => [
                        'name' => 'Joshua O.',
                        'description' => 'Technical Co-Lead, GDSC University of Abuja',
                        'avatar' => [
                            'src' => '/assets/portraits/review_portrait_joshua_1797613258759.jpg',
                            'alt' => 'Joshua O.',
                        ],
                    ],
                ],
            ],
            'faq' => [
                'title' => 'Frequently Asked Questions',
                'description' => 'Learn more about my expertise, professional approach and opportunities to collaborate with me and T-J Technologies.',
                'categories' => [
                    [
                        'title' => 'Services & Approach',
                        'questions' => [
                            [
                                'label' => 'What services do you provide?',
                                'content' => 'I provide full-stack software development, AI solutions engineering, digital product design, technical project management, systems engineering and cloud infrastructure solutions.',
                            ],
                            [
                                'label' => 'What types of organizations do you work with?',
                                'content' => 'I collaborate with startups, established businesses, educational institutions, nonprofit organizations and individuals seeking reliable and innovative digital solutions.',
                            ],
                            [
                                'label' => 'What roles do you undertake within development teams?',
                                'content' => 'Depending on the project requirements, I contribute as a software engineer, technical project manager, AI solutions engineer, product designer or technical lead.',
                            ],
                            [
                                'label' => 'How do you approach security and reliability?',
                                'content' => 'Security, performance and reliability are integrated throughout my development process, with particular attention to secure authentication, access control, data protection and maintainable system architecture.',
                            ],
                        ],
                    ],
                    [
                        'title' => 'AI, Consulting & Collaboration',
                        'questions' => [
                            [
                                'label' => 'Can you develop AI solutions that protect sensitive business information?',
                                'content' => 'Yes. AI solutions can be designed with privacy-focused architectures, controlled data access and appropriate security measures tailored to organizational requirements.',
                            ],
                            [
                                'label' => 'Are you available for consulting and contract opportunities?',
                                'content' => 'I am open to consulting engagements, contract opportunities, strategic partnerships and collaborative technology projects.',
                            ],
                            [
                                'label' => 'How can I initiate a project?',
                                'content' => 'You can contact me directly to discuss your requirements, project objectives, expected deliverables and potential collaboration opportunities.',
                            ],
                        ],
                    ],
                ],
            ],
            'cta' => [
                'title' => 'Let’s Build Something Meaningful.',
                'description' => 'Partner with Timothy Ibitoye and T-J Technologies on scalable software, AI solutions engineering, digital product design or technical advisory.',
                'links' => [
                    [
                        'label' => 'Get in Touch',
                        'to' => 'mailto:timothyibit@gmail.com',
                        'target' => '',
                        'icon' => 'i-lucide-mail',
                        'color' => 'primary',
                        'variant' => 'solid',
                    ],
                    [
                        'label' => 'Hire on Upwork',
                        'to' => 'https://www.upwork.com/freelancers/~0126474bed9f28753e?mp_source=share',
                        'target' => '_blank',
                        'icon' => 'i-simple-icons-upwork',
                        'color' => 'neutral',
                        'variant' => 'subtle',
                    ],
                ],
            ],
            'aboutPage' => [
                'title' => 'About Timothy Ibitoye',
                'description' => 'Technology Founder, Software Engineer & Digital Solutions Specialist — bridging technology, strategy and human-centered innovation.',
                'portrait' => '/assets/aistudio/timothy_photo_66d453d4.jpg',
                'portraitAlt' => 'Timothy Ibitoye — Founder of T-J Technologies',
                'content' => '## Professional Profile

Timothy Ibitoye is a multidisciplinary technology professional, software engineer and Founder of **T-J Technologies Limited** (RC: 9232247), a technology company focused on developing innovative, secure and accessible digital solutions.

Working globally with clients and teams both digitally and on-site, his professional expertise encompasses full-stack software engineering, systems engineering, AI solutions development, technical project management and digital product design.

With practical experience dating back to 2020 and an academic background in Computer Science at the **University of Abuja** (B.Sc., 2023–2026), Timothy combines technical proficiency with strategic leadership to design and deliver digital products that address real-world challenges.

His work spans enterprise web applications, mobile applications, artificial intelligence, educational technology, property technology, digital commerce and cloud-based systems. He approaches every project with a strong emphasis on usability, performance, security, scalability and long-term sustainability.

As Founder of **T-J Technologies**, he leads the development of technology-driven solutions that enable businesses and communities to operate more efficiently, improve digital experiences and achieve sustainable growth.

## The Human Profit Philosophy

Technology should serve people, not complicate their lives.

At **T-J Technologies**, our approach to innovation is guided by **Human Profit** — a philosophy that prioritizes human value, accessibility, privacy and meaningful impact alongside technical excellence and business growth.

From developing offline-first mobile applications for communities with limited internet connectivity to digitizing business operations and building accessible learning platforms, our focus remains on creating technology that responds to genuine human needs.

We believe the success of a digital product should be measured not only by its technical capabilities but also by its ability to improve experiences, expand opportunities and deliver lasting value.

*Built For You. Engineered for Impact.*

## Leadership, Community & Professional Development

Beyond software engineering, Timothy is actively involved in technical leadership, knowledge sharing, mentorship and community development.

* **Google Developer Student Clubs, University of Abuja:** Frontend Engineering and UI/UX Design Lead, contributing to collaborative product development, technical mentorship and community-led innovation.
* **NACOS & Cowrywise Ambassador:** Supporting technology education, peer mentorship, student engagement and financial literacy initiatives.
* **Lily Press:** Digital design, brand development and creative technology instruction, delivering over 50 brand assets and mentoring more than 20 designers.
* **Professional Development:** Credentials and technical training from NVIDIA, Microsoft, Huawei, Cisco, DIVIC Corp. and Jobberman, covering artificial intelligence, cloud computing, cybersecurity, software engineering and professional leadership.

Timothy remains committed to continuous learning, responsible innovation and the development of technology that creates meaningful opportunities for individuals, businesses and communities.',
                'images' => [
                    [
                        'src' => '/assets/aistudio/timothy_photo_66d453d4.jpg',
                        'alt' => 'Timothy Ibitoye',
                        'caption' => 'Timothy Ibitoye',
                    ],
                    [
                        'src' => '/assets/aistudio/home_b993fb65.png',
                        'alt' => 'Edges Africa LMS',
                        'caption' => 'Edges Africa LMS',
                    ],
                    [
                        'src' => '/assets/aistudio/bg3_0ed03a66.png',
                        'alt' => 'Big Dream Homes',
                        'caption' => 'Big Dream Homes',
                    ],
                    [
                        'src' => '/assets/aistudio/mdmi_devotional_app_launch_e819ee99.jpg',
                        'alt' => 'MDMI Devotionals',
                        'caption' => 'MDMI Devotionals',
                    ],
                ],
            ],
            'speakingPage' => [
                'title' => 'Speaking, Technical Education & Mentorship',
                'description' => 'Sharing knowledge. Inspiring innovation. Empowering the next generation of technology professionals through presentations, workshops and mentorship across software engineering, artificial intelligence, cloud computing, cybersecurity and digital product development.',
                'links' => [
                    [
                        'label' => 'Invite Timothy to Speak',
                        'to' => 'mailto:timothyibit@gmail.com',
                        'target' => '',
                        'icon' => 'i-lucide-mail',
                        'color' => 'primary',
                        'variant' => 'solid',
                    ],
                ],
                'events' => [
                    [
                        'category' => 'Conference',
                        'title' => 'Building Reliable AI Systems with Retrieval-Augmented Generation (RAG)',
                        'date' => '2025-12-12',
                        'location' => 'AI Engineering Showcase',
                        'url' => 'https://www.linkedin.com/in/timothyibit/',
                    ],
                    [
                        'category' => 'Conference',
                        'title' => 'Cloud Architecture and Resilient Digital Payment Systems',
                        'date' => '2025-10-20',
                        'location' => 'Huawei ICT Academy Study Group',
                        'url' => 'https://www.linkedin.com/in/timothyibit/',
                    ],
                    [
                        'category' => 'Conference',
                        'title' => 'Zero-Trust Architecture, Identity Management and Modern Application Security',
                        'date' => '2024-11-18',
                        'location' => 'Microsoft Security & Compliance Track',
                        'url' => 'https://www.linkedin.com/in/timothyibit/',
                    ],
                    [
                        'category' => 'Live talk',
                        'title' => 'From Concept to Production: Bridging Product Design and Software Engineering',
                        'date' => '2025-11-14',
                        'location' => 'Google Developer Student Clubs, University of Abuja',
                        'url' => 'https://www.linkedin.com/in/timothyibit/',
                    ],
                    [
                        'category' => 'Live talk',
                        'title' => 'Human-Centered Engineering: Building Accessible and Offline-First Digital Solutions',
                        'date' => '2025-07-15',
                        'location' => 'NACOS, University of Abuja Chapter',
                        'url' => 'https://www.linkedin.com/company/t-j-tech',
                    ],
                    [
                        'category' => 'Podcast',
                        'title' => 'Building a Career in Technology Through Practical Experience and Systems Thinking',
                        'date' => '2025-10-15',
                        'location' => 'TrendNarra Tech & Career Dialogue',
                        'url' => 'https://lnkd.in/dWkgC-D5',
                    ],
                ],
            ],
            'footerLinks' => [
                'credits' => 'Timothy Ibitoye · T-J Technologies Limited',
                'links' => [
                    [
                        'icon' => 'i-simple-icons-linkedin',
                        'to' => 'https://www.linkedin.com/in/timothyibit/',
                        'target' => '_blank',
                        'ariaLabel' => 'Timothy Ibitoye on LinkedIn',
                        'label' => 'LinkedIn',
                    ],
                    [
                        'icon' => 'i-simple-icons-github',
                        'to' => 'https://github.com/Timothyibit',
                        'target' => '_blank',
                        'ariaLabel' => 'Timothy Ibitoye on GitHub',
                        'label' => 'GitHub',
                    ],
                    [
                        'icon' => 'i-simple-icons-upwork',
                        'to' => 'https://www.upwork.com/freelancers/~0126474bed9f28753e?mp_source=share',
                        'target' => '_blank',
                        'ariaLabel' => 'Timothy Ibitoye on Upwork',
                        'label' => 'Upwork',
                    ],
                    [
                        'icon' => 'i-simple-icons-fiverr',
                        'to' => 'https://www.fiverr.com/timothyibit',
                        'target' => '_blank',
                        'ariaLabel' => 'Timothy Ibitoye on Fiverr',
                        'label' => 'Fiverr',
                    ],
                    [
                        'icon' => 'i-lucide-globe',
                        'to' => 'https://www.freelancer.com/u/timothyibit',
                        'target' => '_blank',
                        'ariaLabel' => 'Timothy Ibitoye on Freelancer',
                        'label' => 'Freelancer',
                    ],
                    [
                        'icon' => 'i-lucide-file-text',
                        'to' => 'https://timothyibitoye.cv/',
                        'target' => '_blank',
                        'ariaLabel' => 'Timothy Ibitoye Online CV',
                        'label' => 'Online CV',
                    ],
                ],
            ],
            'seo' => [
                'home' => [
                    'title' => 'Timothy Ibitoye — Technology Founder & Software Engineer',
                    'description' => 'Timothy Ibitoye is a technology founder, software engineer and AI solutions engineer serving clients worldwide. Founder of T-J Technologies, specializing in scalable software, intelligent systems, digital product design and technology-driven innovation.',
                ],
                'about' => [
                    'title' => 'About Timothy Ibitoye — Founder, T-J Technologies',
                    'description' => 'Timothy Ibitoye is a technology founder, software engineer and AI solutions engineer serving clients worldwide. Founder of T-J Technologies Limited.',
                ],
                'projects' => [
                    'title' => 'Projects & Case Studies — Timothy Ibitoye',
                    'description' => 'Explore digital platforms, mobile applications, PropTech systems, EdTech ecosystems and AI-driven solutions developed by Timothy Ibitoye and T-J Technologies.',
                ],
                'speaking' => [
                    'title' => 'Speaking, Workshops & Mentorship — Timothy Ibitoye',
                    'description' => 'Technical presentations, workshops, mentorship and community conversations led by Timothy Ibitoye across AI, cloud architecture, cybersecurity and product engineering.',
                ],
            ],
        ];
    }
}
