<?php
/**
 * Database Seeder for Rhon James Barcelona Portfolio
 * Automatically loads schema and seeds initial data including all 11 weeks of internship reports.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

echo "=== Portfolio Database Setup & Seeder ===\n";

try {
    // 1. Connect without database first to ensure it exists
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");
    echo "✔ Database " . DB_NAME . " initialized.\n";

    // 2. Execute schema.sql
    $schemaSql = file_get_contents(__DIR__ . '/schema.sql');
    $pdo->exec($schemaSql);
    echo "✔ Database schema applied with indexes.\n";

    // 3. Seed Admin User
    $adminPass = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, 'admin')");
    $stmt->execute(['admin', 'ae202401743@wmsu.edu.ph', $adminPass]);
    echo "✔ Admin user seeded: admin / admin123\n";

    // 4. Seed Profile
    $stmt = $pdo->prepare("INSERT INTO profile (
        full_name, headline, sub_headline, bio, university, degree, location, email, phone, linkedin_url, github_url, company, role_intern, intern_project
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->execute([
        'Rhon James Barcelona',
        'Junior Developer',
        'Bachelor of Science in Computer Science at Western Mindanao State University',
        'Currently studying at WMSU, passionate about building web and mobile applications with modular PHP, robust database schemas, and modern dynamic interfaces.',
        'Western Mindanao State University',
        'Bachelor of Science in Computer Science',
        'Zamboanga City, Philippines',
        'ae202401743@wmsu.edu.ph',
        '+63 962 513 5160',
        'https://www.linkedin.com/in/rhon-james-barcelona-5a506a3a8/',
        'https://github.com/ggaaiiaaaaaa',
        'ITMonsters Production Co.',
        'Intern (Creative Department)',
        'Kings Group Website Redesign'
    ]);
    echo "✔ Profile data seeded.\n";

    // 5. Seed Skills
    $skills = [
        ['PHP', 'Backend & Database', 88, 1],
        ['MySQL / SQL', 'Backend & Database', 85, 2],
        ['HTML5 & CSS3', 'Frontend', 90, 3],
        ['JavaScript (ES6+)', 'Frontend', 85, 4],
        ['Kotlin', 'Mobile & Tools', 80, 5],
        ['Android SDK', 'Mobile & Tools', 75, 6],
        ['RESTful APIs', 'Backend & Database', 85, 7],
        ['Git & GitHub', 'Mobile & Tools', 80, 8],
        ['WordPress & CMS', 'Backend & Database', 82, 9],
        ['Responsive Web Design', 'Frontend', 92, 10],
        ['Query Optimization', 'Backend & Database', 85, 11],
        ['Bootstrap & UI frameworks', 'Frontend', 80, 12]
    ];
    $stmt = $pdo->prepare("INSERT INTO skills (name, category, proficiency, display_order) VALUES (?, ?, ?, ?)");
    foreach ($skills as $s) {
        $stmt->execute($s);
    }
    echo "✔ Skills seeded (" . count($skills) . " records).\n";

    // 6. Seed Certifications
    $certs = [
        ['Google I/O Extended Zamboanga Peninsula 2024', 'Google Developer Groups (GDG) Zamboanga', '2024', 1],
        ['GDG On Campus', 'Google Developers Group Zamboanga', '2025', 2],
        ['DevFest Zampen 2025', 'Google Developers Group Zamboanga', '2025', 3]
    ];
    $stmt = $pdo->prepare("INSERT INTO certifications (title, organization, year, display_order) VALUES (?, ?, ?, ?)");
    foreach ($certs as $c) {
        $stmt->execute($c);
    }
    echo "✔ Certifications seeded.\n";

    // 7. Seed Projects & Tags
    $projects = [
        [
            'title' => 'LogiFlow',
            'slug' => 'logiflow',
            'project_type' => 'Full Stack',
            'description' => 'Logistics and workflow management web application designed to streamline shipment tracking, task coordination, and operational status updates.',
            'repo_url' => 'https://github.com/Neith-non/logiflow',
            'live_url' => '#',
            'image_url' => 'assets/img/projects/logiflow.jpg',
            'is_featured' => 1,
            'display_order' => 1,
            'tags' => ['Full Stack', 'Web App', 'Database', 'REST API']
        ],
        [
            'title' => 'JTYeo Leave & Attendance System',
            'slug' => 'jtyeo-leave-management',
            'project_type' => 'Full Stack',
            'description' => 'Staff and administrator leave and attendance management system for JTYeo CPA featuring leave requests, approvals, attendance corrections, overtime, DTR printing, and ZKTeco ADMS integration.',
            'repo_url' => 'https://github.com/ggaaiiaaaaaa/leave-management',
            'live_url' => 'https://jtyeoaccounting.com/',
            'image_url' => 'assets/img/projects/leave-management.jpg',
            'is_featured' => 1,
            'display_order' => 2,
            'tags' => ['PHP', 'SQLite', 'JavaScript', 'CSS3', 'ZKTeco ADMS']
        ],
        [
            'title' => 'Kings Group Portal',
            'slug' => 'kings-group-redesign',
            'project_type' => 'Full Stack',
            'description' => 'Enterprise cooperative platform featuring multi-step career application wizards, drag-and-drop CV parsing, team builder cost estimator, and advanced ACF integration.',
            'repo_url' => 'https://github.com/ggaaiiaaaaaa',
            'live_url' => '#',
            'image_url' => 'assets/img/projects/kings-manpower.jpg',
            'is_featured' => 1,
            'display_order' => 3,
            'tags' => ['PHP', 'WordPress CMS', 'JavaScript', 'ACF', 'MySQL']
        ]
    ];

    $projStmt = $pdo->prepare("INSERT INTO projects (title, slug, project_type, description, repo_url, live_url, image_url, is_featured, display_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $tagStmt = $pdo->prepare("INSERT INTO project_tags (project_id, tag_name) VALUES (?, ?)");

    foreach ($projects as $p) {
        $projStmt->execute([
            $p['title'],
            $p['slug'],
            $p['project_type'],
            $p['description'],
            $p['repo_url'],
            $p['live_url'],
            $p['image_url'],
            $p['is_featured'],
            $p['display_order']
        ]);
        $projectId = (int)$pdo->lastInsertId();
        foreach ($p['tags'] as $tag) {
            $tagStmt->execute([$projectId, $tag]);
        }
    }
    echo "✔ Projects & Tags seeded (" . count($projects) . " projects).\n";

    // 8. Seed All 11 Weekly Reports & Skills
    $reports = [
        1 => [
            'title' => 'Orientation & Project Planning',
            'date_range' => 'February 19–20, 2026',
            'hours' => 14.0,
            'cumulative_hours' => 14.0,
            'milestone' => 0,
            'activities' => 'This week marked the start of my internship at ITMonsters Production Co. in the Creative Department. The focus was on our first major client project: building a professional website for Kings Group, a cooperative specializing in ethical staffing and member services. On the first day (February 19), I attended orientation with my supervisor, Mr. Ryan F. Camansa, met the team, and reviewed the client brief. During team sessions, we discussed the site structure, listed pages to build (homepage, benefits, careers, network, quote, story), and drafted sitemaps and wireframes. I contributed by sketching initial layouts and researching similar cooperative and staffing websites for design inspiration.',
            'accomplishments' => 'Completed the initial planning phase of the Kings Group website. Attended the client briefing and team orientation, helped create the sitemap, and produced wireframes for the Homepage, Benefits, and Careers pages. Conducted a competitive analysis of similar websites and helped define the site\'s design language. Wireframes received positive feedback from the supervisor.',
            'challenges' => 'The main challenge was adjusting to a professional project workflow, where planning and design are formal deliverables rather than immediately starting with coding. Translating vague client requirements into concrete page structures was addressed by reviewing the brief carefully, asking clarifying questions in team meetings, and referencing the client\'s existing materials.',
            'skills' => [
                ['Communication & Collaboration', 'Participated in the initial client briefing, actively listened, took notes, and asked clarifying questions about the client\'s goals and target audience.'],
                ['Research & Information Gathering', 'Researched competitor websites and industry design trends. Compiled findings into a reference document for team review.'],
                ['UI/UX Design Thinking', 'Drafted initial wireframe sketches for the homepage and key inner pages, considering user flow, content hierarchy, and the client\'s brand identity.'],
                ['Planning & Organization', 'Helped organize the list of required pages into a structured site map and identified components to be shared across pages.'],
                ['Technical Scoping', 'Identified core technologies to be used (HTML5, CSS3, Vanilla JavaScript) and discussed CMS integration possibilities.']
            ]
        ],
        2 => [
            'title' => 'Multi-Page Front-End Development',
            'date_range' => 'February 24–27, 2026',
            'hours' => 16.0,
            'cumulative_hours' => 30.0,
            'milestone' => 0,
            'activities' => 'Continued working on the Kings Group Cooperative website. Built and updated several pages including the homepage, careers page, about/story page, services pages, compliance page, member login, and the interactive pricing tool. Responsible for writing HTML and CSS for each page ensuring visual consistency. Also worked on the JavaScript file handling image slideshow, navigation menu, and scroll animations.',
            'accomplishments' => 'Built and styled multiple pages for the Kings Group website including homepage, careers, story, services, network, quote, and members login page. Created an interactive pricing tool where users pick a role and experience level for cost estimates. Added a working image slideshow and testimonials slider that auto-advances. Ensured full responsiveness and set up a shared CSS file with consistent colors, fonts, and spacing.',
            'challenges' => 'One challenge was getting the sticky navigation header to work correctly — the logo swap and background change were not triggering consistently, causing flickering. Resolved it by adjusting the CSS specificity so the scrolled state styles had higher priority than the default styles.',
            'skills' => [
                ['HTML & CSS', 'Built and styled multiple pages using a shared CSS file ensuring consistent colors, fonts, and spacing across the site.'],
                ['JavaScript — DOM Manipulation', 'Made the header change its background and logo on scroll by adding/removing a CSS class through JavaScript.'],
                ['JavaScript — Event Handling', 'Used a scroll listener and timer to make the hero image slideshow automatically switch photos every few seconds.'],
                ['CSS Animation', 'Made the logo strip on the homepage scroll continuously using a CSS keyframe animation that loops forever.'],
                ['Debugging', 'Tracked down and fixed a bug where sticky header styles were not applying correctly on scroll due to a CSS specificity conflict.']
            ]
        ],
        3 => [
            'title' => 'Advanced UI & Interactive Features',
            'date_range' => 'March 10–13, 2026',
            'hours' => 22.0,
            'cumulative_hours' => 52.0,
            'milestone' => 0,
            'activities' => 'Worked on several parts of the website: benefits.html with Lucky 9 member perks in a card grid, careers.html with multi-step job application form with drag-and-drop CV upload and confirmation modal, network.html Client Engagements page with industry cards and stats section, and quote.html Team Builder tool with real-time cost estimation. Also contributed to script.js for shared features and updated styles.css with new components and CSS variables.',
            'accomplishments' => 'Completed five HTML pages all sharing the same stylesheet and JavaScript. Built the careers application wizard from scratch including drag-and-drop CV upload, file validation, and a confirmation modal using plain JavaScript. Developed the Team Builder tool that calculates costs in real time. Designed seven industry sector cards with image overlays, role tags, and hover effects. Maintained consistent design across all pages using CSS variables.',
            'challenges' => 'The mega-menu was overflowing on smaller screens — fixed by adjusting positioning and limiting inner content width. The drag-and-drop file upload was new, requiring careful testing of all drag events. The Team Builder table was flickering on quantity changes, solved by rebuilding the table content on each change.',
            'skills' => [
                ['HTML5 & CSS3', 'Used semantic HTML tags and CSS features like variables, flexbox, and grid to build organized, responsive layouts across four pages.'],
                ['JavaScript (Vanilla)', 'Built the CV upload wizard, drag-and-drop file handler, modals, and testimonial slider — all without frameworks.'],
                ['Responsive Web Design', 'Ensured all pages look correct on different screen sizes using media queries and fluid grid layouts.'],
                ['UI/UX Design Principles', 'Maintained consistent visual style across all pages using the same color variables, font sizes, and button styles.'],
                ['Problem-Solving', 'Debugged CSS conflicts, fixed mega-menu overflow, figured out the Drag and Drop API, and handled cart re-render flickering.']
            ]
        ],
        4 => [
            'title' => 'Website Approval & Revisions',
            'date_range' => 'March 10–13, 2026',
            'hours' => 22.0,
            'cumulative_hours' => 74.0,
            'milestone' => 1,
            'activities' => 'This week marked a major milestone as the Kings Group website was approved. Addressed all supervisor feedback by refining layouts, improving form accessibility, adjusting color contrast, fixing navigation hover issues, and correcting the Team Builder\'s currency logic. Tracked all changes systematically to ensure full completion.',
            'accomplishments' => 'The website received official approval. Resolved key feedback items including layout improvements, accessibility fixes (contrast ratios and keyboard focus indicators), and a currency logic update in the Team Builder. Enhanced CSS contrast and reorganized the shared stylesheet for safer future edits.',
            'challenges' => 'Some feedback from the supervisor was unclear, requiring clarification through team chat before making changes to avoid rework. Also ensured updates to the shared stylesheet didn\'t break other pages by testing each one and keeping edits modular and well-documented.',
            'skills' => [
                ['HTML5 & CSS3', 'Revised layout, spacing, and accessibility styles across benefits.html, careers.html, and styles.css. Improved contrast ratios and focus indicators.'],
                ['JavaScript (Vanilla)', 'Fixed currency formatting logic in the Team Builder tool and corrected hover state bugs in the navigation menu.'],
                ['Responsive Web Design', 'Re-tested all revised pages across mobile, tablet, and desktop breakpoints after changes.'],
                ['Communication', 'Proactively messaged supervisor through team chat to clarify ambiguous feedback points before implementing changes.'],
                ['Problem-Solving', 'Used browser developer tools to identify CSS conflicts caused by edits to the shared stylesheet and applied targeted fixes.']
            ]
        ],
        5 => [
            'title' => 'WordPress Migration Begins',
            'date_range' => 'March 17, 2026',
            'hours' => 8.0,
            'cumulative_hours' => 82.0,
            'milestone' => 0,
            'activities' => 'Started migrating the Kings Group static website into WordPress. Set up a local environment using LocalWP, created a child theme, and began rebuilding the homepage and about page using the block editor. Applied custom CSS to match the original design and configured the navigation and site structure.',
            'accomplishments' => 'Set up the WordPress development environment and migrated four pages — homepage, about, benefits, and network — ensuring they matched the original designs. Configured navigation and site structure and successfully implemented a child theme with a custom stylesheet.',
            'challenges' => 'The biggest challenge was converting custom HTML/CSS layouts into WordPress blocks. Some complex sections required Custom HTML blocks with inline styles or child theme CSS. Also ensured custom fonts and variables loaded correctly by properly enqueuing the stylesheet, and resolved caching issues by disabling it in the development environment.',
            'skills' => [
                ['WordPress CMS', 'Set up a child theme, configured navigation menus, created pages using block editor, and enqueued custom styles through functions.php.'],
                ['HTML5 & CSS3', 'Used Custom HTML blocks and child theme CSS to recreate complex layout sections like card grids and stats rows.'],
                ['PHP (Basic)', 'Edited functions.php in the child theme to properly load custom stylesheets and register the navigation menu.'],
                ['Attention to Detail', 'Performed side-by-side visual comparisons between static pages and WordPress versions after each migration.'],
                ['Problem-Solving', 'Diagnosed stylesheet loading and browser caching issues and applied targeted fixes without affecting the overall theme setup.']
            ]
        ],
        6 => [
            'title' => 'Full WordPress Migration Complete',
            'date_range' => 'March 24–27, 2026',
            'hours' => 22.0,
            'cumulative_hours' => 104.0,
            'milestone' => 1,
            'activities' => 'Migrated the remaining Kings Group pages to WordPress, including the careers, quote, and story pages. Embedded the multi-step application form using a Custom HTML block with JavaScript and handled submissions via a contact form plugin. The Team Builder tool was added as a custom block with inline JavaScript. Performed cross-browser and mobile testing, documented issues, and fixed most of them.',
            'accomplishments' => 'Completed the full WordPress migration of the Kings Group website — all seven pages finished. Fixed most cross-browser issues and resolved all mobile layout problems using CSS adjustments. The site was fully functional and visually consistent across tested browsers and devices.',
            'challenges' => 'Migrating the careers page multi-step form was the most complex task. File upload broke due to DOM ID conflicts in WordPress, fixed by switching to class-based JavaScript selectors. Resolved cross-browser CSS Grid issues with fallbacks and fixed broken internal links by flushing the WordPress permalink cache.',
            'skills' => [
                ['WordPress CMS', 'Completed migration of careers, quote, and story pages using Custom HTML blocks, embedded JavaScript, and a form plugin.'],
                ['JavaScript (Vanilla)', 'Refactored DOM selector logic from ID-based to class-based targeting to ensure compatibility within the WordPress block editor.'],
                ['CSS3 & Cross-Browser Compatibility', 'Identified and fixed CSS Grid rendering inconsistencies in Edge by adding explicit grid-template-columns declarations and flex fallbacks.'],
                ['Quality Assurance & Testing', 'Conducted structured cross-browser testing across Chrome, Firefox, and Edge plus mobile testing. Compiled a formal bug report.'],
                ['Problem-Solving', 'Diagnosed and resolved a WordPress permalink conflict causing internal navigation links to break by flushing the permalink cache.']
            ]
        ],
        7 => [
            'title' => 'Advanced UI & ACF Integration',
            'date_range' => 'March 31, 2026',
            'hours' => 8.0,
            'cumulative_hours' => 112.0,
            'milestone' => 0,
            'activities' => 'Focused on enhancing the Kings Group website with advanced UI interactions and ensuring ACF data integrity. Implemented tilt effects using vanilla JavaScript, parallax scrolling on hero sections, and a persona toggle feature that dynamically changes the site color scheme based on user selection (employer vs. jobseeker). Also conducted a full ACF metabox audit to fix field groups not loading correctly on specific page templates.',
            'accomplishments' => 'Successfully implemented three major interactive features: a CSS/JS tilt hover effect on service cards, a parallax scrolling system for hero banners, and a persona-based color toggle that switches the entire site palette. Completed the ACF metabox audit, fixing 12 field groups and implementing an intelligent fallback system using a custom kg_get_field() helper.',
            'challenges' => 'The tilt effect required careful calculation of mouse position relative to each card\'s bounding box. The persona toggle needed CSS custom properties scoped to data attributes. The ACF audit required distinguishing intentionally empty fields from missing data, solved with a custom helper function.',
            'skills' => [
                ['JavaScript (Vanilla)', 'Implemented tilt hover effects on service cards using mousemove event listeners and CSS transform: perspective() rotateX() rotateY().'],
                ['CSS3 Custom Properties', 'Built a persona-based color toggle system using CSS custom properties scoped to data-persona attributes, enabling instant site-wide theme switching.'],
                ['Parallax Scrolling', 'Created a performant parallax effect on hero sections using scroll event listeners with requestAnimationFrame.'],
                ['ACF (Advanced Custom Fields)', 'Audited and fixed 12 field groups with incorrect location rules. Built kg_get_field() helper with intelligent fallback logic.'],
                ['WordPress Template Hierarchy', 'Mapped ACF field groups precisely to page template slugs, ensuring metaboxes only appear on their intended admin screens.']
            ]
        ],
        8 => [
            'title' => 'SEO & Liquid Glass Contact Page',
            'date_range' => 'April 7–10, 2026',
            'hours' => 16.0,
            'cumulative_hours' => 128.0,
            'milestone' => 0,
            'activities' => 'Implemented comprehensive SEO enhancements across all nine pages of the Kings Group website and completed a premium redesign of the contact page. Added proper meta tags, canonical URLs, Open Graph and Twitter Card metadata for social sharing, and JSON-LD structured data to enable rich search results. The contact page was redesigned using the Liquid Glass UI design language with glassmorphism effects, an embedded Google Maps iframe, and a modern card-based layout.',
            'accomplishments' => 'Successfully added SEO metadata to all nine pages, including JSON-LD structured data for Organization, JobPosting, and Service schemas enabling Google rich snippets and "Google for Jobs" integration. The contact page redesign was completed with a Liquid Glass card layout featuring backdrop-filter blur effects, rgba overlays, and a responsive two-column grid. Embedded a Google Maps iframe with a custom red pin marker and implemented a functional contact form with client-side validation.',
            'challenges' => 'Ensuring JSON-LD structured data was syntactically valid across all page types required careful schema validation. The glassmorphism contact page had Safari compatibility issues with backdrop-filter that were resolved with a -webkit- prefix and a fallback background color for older browsers.',
            'skills' => [
                ['SEO & Metadata', 'Implemented title tags, meta descriptions, canonical URLs, Open Graph, and Twitter Card metadata across all nine pages.'],
                ['JSON-LD Structured Data', 'Created Organization, JobPosting, and Service schema markup using Schema.org specifications for Google rich snippets.'],
                ['CSS3 Glassmorphism', 'Redesigned the contact page using Liquid Glass UI with backdrop-filter: blur(), rgba overlays, and layered transparency effects.'],
                ['HTML5 Semantic Markup', 'Restructured page templates with proper heading hierarchy and ARIA labels for accessibility compliance.'],
                ['Google Maps Integration', 'Embedded a responsive Google Maps iframe with custom query parameters for address pin placement.']
            ]
        ],
        9 => [
            'title' => 'WordPress Template Hierarchy',
            'date_range' => 'April 14–17, 2026',
            'hours' => 22.0,
            'cumulative_hours' => 150.0,
            'milestone' => 0,
            'activities' => 'Built out the full WordPress template hierarchy for the Kings Group theme. Registered dynamic navigation menus in functions.php, created custom post type templates for job listings and service pages, built archive and single templates for the CPTs, and implemented a custom search results page with filtering. Also set up the WordPress menu system with walker classes for styled dropdowns and breadcrumb navigation.',
            'accomplishments' => 'Successfully implemented the complete WordPress template hierarchy including header.php, footer.php, sidebar.php, front-page.php, page.php, single.php, archive.php, search.php, and 404.php. Registered two navigation menus (primary and footer) with a custom walker class that outputs Liquid Glass-styled dropdowns. Created three custom post type templates with archive views and built a search page that queries across all post types.',
            'challenges' => 'The custom Walker_Nav_Menu subclass required careful understanding of how WordPress generates HTML for nav menus. Getting the breadcrumb navigation to work correctly across CPT archive and single views required mapping the WordPress query variables to the appropriate breadcrumb segments.',
            'skills' => [
                ['WordPress Template Hierarchy', 'Built the complete template structure including front-page.php, page.php, single.php, archive.php, search.php, and 404.php.'],
                ['PHP (Object-Oriented)', 'Created a custom Walker_Nav_Menu subclass to generate Liquid Glass-styled navigation dropdowns with proper ARIA attributes.'],
                ['Custom Post Types', 'Registered job listing and service CPTs with custom rewrite slugs, admin columns, and archive/single templates.'],
                ['WordPress Menus API', 'Registered primary and footer menu locations using register_nav_menus() and styled the output with responsive mobile toggle.'],
                ['Search & Filtering', 'Built a custom search.php that queries across all post types, displays result counts, and highlights search terms.']
            ]
        ],
        10 => [
            'title' => 'Performance Optimization & WebP Images',
            'date_range' => 'April 21–25, 2026',
            'hours' => 22.0,
            'cumulative_hours' => 172.0,
            'milestone' => 0,
            'activities' => 'Focused on performance optimization and image handling for the Kings Group WordPress theme. Built WebP image conversion helpers in PHP, implemented native lazy loading on all images, registered custom image sizes for hero banners, service cards, and team member thumbnails, and optimized CSS and JavaScript delivery with deferred loading. Also added responsive srcset attributes for resolution-based image selection.',
            'accomplishments' => 'Implemented a custom kg_img() helper function that automatically serves WebP images with JPEG fallbacks using the HTML picture element. Registered four custom image sizes (hero-banner 1920x800, card-thumb 400x300, team-photo 300x300, logo-small 200x80) and added WordPress lazy loading via loading="lazy" on all below-the-fold images. JavaScript files moved to deferred loading and CSS optimized by splitting critical above-the-fold styles from the main stylesheet.',
            'challenges' => 'Getting WordPress to automatically generate WebP variants on upload required hooking into wp_generate_attachment_metadata. The critical CSS extraction process needed careful analysis of what was truly "above the fold" to avoid layout shifts. Used Chrome DevTools Lighthouse to identify and fix CLS issues from unsized images.',
            'skills' => [
                ['PHP Image Processing', 'Built kg_img() helper that generates HTML picture elements with WebP sources and JPEG fallbacks, including lazy loading attributes.'],
                ['Performance Optimization', 'Implemented deferred JavaScript loading, critical CSS extraction, and responsive image srcset attributes.'],
                ['WordPress Image API', 'Registered four custom image sizes using add_image_size() and configured WebP generation via wp_generate_attachment_metadata filter.'],
                ['Core Web Vitals', 'Used Chrome DevTools Lighthouse to audit performance metrics, fixing CLS issues and LCP delays.'],
                ['Responsive Images', 'Added srcset and sizes attributes to all image outputs, allowing browsers to select optimal resolution based on viewport.']
            ]
        ],
        11 => [
            'title' => 'Forms, SMTP & Client Handoff',
            'date_range' => 'April 28–30, 2026',
            'hours' => 14.0,
            'cumulative_hours' => 186.0,
            'milestone' => 1,
            'activities' => 'Implemented the complete forms and email system for the Kings Group website. Built three AJAX-powered forms: a contact inquiry form, a careers application form with CV file upload, and a team builder quote request form. Each form sends branded HTML email notifications using a custom SMTP configuration. Created three custom post types (kg_inquiry, kg_application, kg_quote_lead) for tracking all submissions in the WordPress admin dashboard, built a testimonials CPT, and prepared the theme for client handoff with a comprehensive setup guide.',
            'accomplishments' => 'Completed all three AJAX form handlers with nonce verification and honeypot spam protection. Built branded HTML email templates using a reusable kg_email_wrap() function and implemented kg_flush_response() to send JSON responses before the SMTP handshake completes. Created three admin CPTs with custom status workflows, replaced alert() calls with branded modals, and authored SETUP_GUIDE.md.',
            'challenges' => 'Ensuring SMTP authentication worked correctly required setting up Gmail App Passwords and hooking into phpmailer_init. The file upload in the AJAX careers form required careful handling of multipart form data. The kg_flush_response() function was needed to prevent UX delays while waiting for SMTP delivery.',
            'skills' => [
                ['AJAX & Form Handling', 'Built three WordPress AJAX handlers with nonce verification, honeypot filtering, and multipart file upload support.'],
                ['SMTP & Email Delivery', 'Configured Gmail SMTP via phpmailer_init hook with App Password authentication. Built branded HTML email templates.'],
                ['Custom Post Types (Admin)', 'Created kg_inquiry, kg_application, and kg_quote_lead CPTs with custom admin columns and status workflows.'],
                ['UX & Error Handling', 'Replaced all JavaScript alert() calls with branded success modals and inline error messages.'],
                ['Documentation & Handoff', 'Wrote SETUP_GUIDE.md covering installation, activation, SMTP, ACF, and configuration constants.']
            ]
        ]
    ];

    $repStmt = $pdo->prepare("INSERT INTO internship_reports (
        week_number, title, date_range, hours, cumulative_hours, milestone, activities, accomplishments, challenges
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $repSkillStmt = $pdo->prepare("INSERT INTO internship_skills (report_id, skill_name, application_example) VALUES (?, ?, ?)");

    foreach ($reports as $week => $rep) {
        $repStmt->execute([
            $week,
            $rep['title'],
            $rep['date_range'],
            $rep['hours'],
            $rep['cumulative_hours'],
            $rep['milestone'],
            $rep['activities'],
            $rep['accomplishments'],
            $rep['challenges']
        ]);
        $reportId = (int)$pdo->lastInsertId();
        foreach ($rep['skills'] as $s) {
            $repSkillStmt->execute([$reportId, $s[0], $s[1]]);
        }
    }
    echo "✔ Internship reports seeded (Weeks 1 to 11 with normalized skills).\n";

    // 9. Seed Sample Contact Message
    $msgStmt = $pdo->prepare("INSERT INTO messages (name, email, subject, message, is_read) VALUES (?, ?, ?, ?, ?)");
    $msgStmt->execute([
        'Tech Recruiter',
        'recruiter@techinnovations.ph',
        'Internship & Full-time Opportunities',
        'Hi Rhon James, I reviewed your portfolio and was impressed by your SQL query optimization and full-stack PHP architecture. We would love to discuss developer opportunities with you.',
        0
    ]);
    echo "✔ Sample contact message seeded.\n";

    echo "\n=== Database Seeding Complete Successfully! ===\n";

} catch (Throwable $e) {
    echo "❌ Error during database seeding: " . $e->getMessage() . "\n";
    exit(1);
}
