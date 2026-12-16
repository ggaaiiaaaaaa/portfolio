<?php
/**
 * Rhon James Barcelona - Online Portfolio & Resume
 * Clean, Simple, Professional & Data-Driven
 */

require_once __DIR__ . '/api/database.php';

$database = new Database();
$db = $database->getConnection();

if ($db) {
    require_once __DIR__ . '/class/DbTest.php';
    require_once __DIR__ . '/class/Profile.php';
    require_once __DIR__ . '/class/Project.php';
    require_once __DIR__ . '/class/Skill.php';

    $dbTest = new DbTest($db);
    $dbStatus = $dbTest->checkConnection();

    $profileObj = new Profile($db);
    $projectObj = new Project($db);
    $skillObj = new Skill($db);

    $profile = $profileObj->getProfile();
    $projects = $projectObj->getAllProjects();
    $skillsGrouped = $skillObj->getSkillsGrouped();
} else {
    $snapshot = Database::loadSnapshot();
    $profile = $snapshot['profile'] ?? [];
    $projects = $snapshot['projects'] ?? [];
$skillsGrouped = $snapshot['skills_grouped'] ?? [];
}
$site = [];
if (!empty($profile['site_content'])) {
    $site = is_array($profile['site_content'])
        ? $profile['site_content']
        : (json_decode((string)$profile['site_content'], true) ?: []);
}
?>
<!DOCTYPE html>
<html lang="en">

<?php
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'portfolio-ads-tawny.vercel.app';
$baseOrigin = $scheme . '://' . $host;
$ogTitle = ($profile['full_name'] ?? 'Rhon James Barcelona') . ' | ' . ($profile['headline'] ?? 'Junior Developer');
$ogDesc = $profile['sub_headline'] ?? 'Building practical web applications, REST APIs, and clean interfaces with PHP, MySQL, and JavaScript.';
$profileImg = !empty($site['profile_image']) ? $site['profile_image'] : 'assets/img/profile.jpg';
if (strpos($profileImg, 'http://') === 0 || strpos($profileImg, 'https://') === 0) {
    $ogImage = $profileImg;
} elseif (strpos($profileImg, 'data:') === 0) {
    $ogImage = $baseOrigin . '/assets/img/profile.jpg';
} else {
    $ogImage = $baseOrigin . '/' . ltrim($profileImg, '/');
}
?>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($ogTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($ogDesc) ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($baseOrigin . '/') ?>">
    <meta property="og:title" content="<?= htmlspecialchars($ogTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($ogDesc) ?>">
    <meta property="og:image" content="<?= htmlspecialchars($ogImage) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($ogTitle) ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($ogDesc) ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($ogImage) ?>">
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
</head>

<body>
    <div class="split-shell">
        <!-- Sticky Left Sidebar -->
        <aside class="split-sidebar">
            <div class="split-sidebar-top">
                <div class="hero-identity">
                    <div class="hero-photo-wrap">
                        <img src="<?= htmlspecialchars($profileImg) ?>" alt="<?= htmlspecialchars($profile['full_name'] ?? 'Rhon James Barcelona') ?>">
                    </div>
                    <div>
                        <h1 class="hero-name"><?= htmlspecialchars($profile['full_name'] ?? 'Rhon James Barcelona') ?></h1>
                        <p class="hero-sub" style="margin-bottom: 0;"><?= htmlspecialchars($profile['headline'] ?? 'Junior Developer') ?></p>
                    </div>
                </div>

                <p class="hero-pitch">
                    <?= htmlspecialchars($profile['sub_headline'] ?? 'Building practical web applications, REST APIs, and clean interfaces with PHP, MySQL, and JavaScript.') ?>
                </p>

                <nav class="split-nav nav-links" aria-label="Section navigation">
                    <a href="#about" class="active">About</a>
                    <a href="#experience">Experience</a>
                    <a href="#projects">Projects</a>
                    <a href="#skills">Skills</a>
                    <a href="#contact">Contact</a>
                </nav>
            </div>

            <div class="hero-actions">
                <a href="#contact" class="btn btn-primary">Get in Touch</a>
                <a href="<?= htmlspecialchars($profile['github_url'] ?? 'https://github.com/ggaaiiaaaaaa') ?>" target="_blank" rel="noopener" class="hero-icon-link" aria-label="GitHub" title="GitHub">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 19c-5 1.5-5-2.5-7-3m14 6v-3.87a3.37 3.37 0 0 0-.94-2.61c3.14-.35 6.44-1.54 6.44-7A5.44 5.44 0 0 0 20 4.77 5.07 5.07 0 0 0 19.91 1S18.73.65 16 2.48a13.38 13.38 0 0 0-7 0C6.27.65 5.09 1 5.09 1A5.07 5.07 0 0 0 5 4.77a5.44 5.44 0 0 0-1.5 3.78c0 5.42 3.3 6.61 6.44 7A3.37 3.37 0 0 0 9 18.13V22"></path>
                    </svg>
                </a>
                <a href="<?= htmlspecialchars($profile['linkedin_url'] ?? 'https://www.linkedin.com') ?>" target="_blank" rel="noopener" class="hero-icon-link" aria-label="LinkedIn" title="LinkedIn">
                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"></path>
                        <rect x="2" y="9" width="4" height="12"></rect>
                        <circle cx="4" cy="4" r="2"></circle>
                    </svg>
                </a>
            </div>
        </aside>

        <!-- Scrollable Right Content -->
        <main class="split-main">
            <!-- About Me Section -->
            <section id="about" class="split-section">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">About Me</h2>
                        <p class="section-sub"><?= htmlspecialchars($site['about_sub'] ?? 'Background, core focus, and education') ?></p>
                    </div>
                </div>

                <div class="about-card">
                    <p class="about-lead-text">
                        <?= htmlspecialchars($profile['bio'] ?? 'Junior developer focused on building practical web applications, clean user interfaces, modular PHP architectures, and optimized SQL databases. Experienced in delivering client-driven projects and collaborating in team environments.') ?>
                    </p>

                    <div class="about-focus-title">Core Focus</div>
                    <ul class="about-focus-list" style="margin-bottom: 22px;">
                        <li>
                            <span class="focus-check">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            </span>
                            <span><?= htmlspecialchars($site['focus_1'] ?? 'Backend & APIs: Modular PHP, authentication, and RESTful endpoints') ?></span>
                        </li>
                        <li>
                            <span class="focus-check">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            </span>
                            <span><?= htmlspecialchars($site['focus_2'] ?? 'Databases: Schema design and query optimization in MySQL & SQLite') ?></span>
                        </li>
                        <li>
                            <span class="focus-check">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            </span>
                            <span><?= htmlspecialchars($site['focus_3'] ?? 'Front-End: Responsive layouts, clean UI, and vanilla JavaScript') ?></span>
                        </li>
                    </ul>

                    <div class="about-inline-meta">
                        <div>
                            <div class="about-meta-label">Education</div>
                            <div class="about-meta-val"><?= htmlspecialchars($profile['degree'] ?? 'BS Computer Science') ?></div>
                            <div class="about-meta-sub"><?= htmlspecialchars($profile['university'] ?? 'Western Mindanao State University') ?></div>
                        </div>
                        <div>
                            <div class="about-meta-label">Location</div>
                            <div class="about-meta-val"><?= htmlspecialchars($profile['location'] ?? 'Zamboanga City, Philippines') ?></div>
                            <div class="about-meta-sub" style="color: var(--primary); font-weight: 600;"><?= htmlspecialchars($site['availability'] ?? 'Open to Junior Developer Roles') ?></div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Experience Section -->
            <section id="experience" class="split-section">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Experience</h2>
                        <p class="section-sub"><?= htmlspecialchars($site['exp_sub'] ?? 'Front-end & web development at ITMonsters Production Co.') ?></p>
                    </div>
                </div>

                <div class="intern-overview-card">
                    <div class="overview-meta-grid overview-meta-2col">
                        <div class="overview-meta-item">
                            <div class="overview-meta-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
                                    <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
                                </svg>
                            </div>
                            <div>
                                <div class="overview-meta-label">Company</div>
                                <div class="overview-meta-value"><?= htmlspecialchars($profile['company'] ?? 'ITMonsters Production Co.') ?></div>
                            </div>
                        </div>

                        <div class="overview-meta-item">
                            <div class="overview-meta-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                    <circle cx="12" cy="7" r="4"></circle>
                                </svg>
                            </div>
                            <div>
                                <div class="overview-meta-label">Role &amp; Dept</div>
                                <div class="overview-meta-value"><?= htmlspecialchars($profile['role_intern'] ?? 'Intern (Creative Department)') ?></div>
                            </div>
                        </div>

                        <div class="overview-meta-item">
                            <div class="overview-meta-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="16 18 22 12 16 6"></polyline>
                                    <polyline points="8 6 2 12 8 18"></polyline>
                                </svg>
                            </div>
                            <div>
                                <div class="overview-meta-label">Primary Project</div>
                                <div class="overview-meta-value"><?= htmlspecialchars($profile['intern_project'] ?? 'Kings Group Website Redesign') ?></div>
                            </div>
                        </div>

                        <div class="overview-meta-item">
                            <div class="overview-meta-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                            </div>
                            <div>
                                <div class="overview-meta-label">Focus</div>
                                <div class="overview-meta-value" style="color: var(--primary);"><?= htmlspecialchars($site['exp_focus'] ?? 'Front-End & WordPress') ?></div>
                            </div>
                        </div>
                    </div>

                    <div class="overview-summary-text" style="margin-bottom: 0;">
                        <?= htmlspecialchars($site['exp_summary'] ?? 'During this internship at ITMonsters Production Co., I led front-end development and WordPress migration for the Kings Group cooperative website. Core contributions included building responsive page templates from wireframes, creating interactive JavaScript tools (such as real-time pricing estimators and CV upload forms), configuring Advanced Custom Fields (ACF), auditing Core Web Vitals, and implementing asynchronous AJAX email notifications with custom SMTP configurations.') ?>
                    </div>
                </div>
            </section>

            <!-- Projects Section -->
            <section id="projects" class="split-section">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Projects</h2>
                    <p class="section-sub"><?= htmlspecialchars($site['proj_sub'] ?? 'Selected web applications and systems built with PHP, MySQL, SQLite, and JavaScript') ?></p>
                </div>
            </div>

            <!-- Simple Filter & Search Bar -->
            <?php $projectCategories = array_values(array_unique(array_filter(array_column($projects, 'project_type')))); ?>
            <div class="filter-bar">
                <div class="filter-tags">
                    <button class="filter-chip active" onclick="filterCategory('All', this)">All</button>
                    <?php foreach ($projectCategories as $cat): ?>
                        <button class="filter-chip" onclick="filterCategory(<?= htmlspecialchars(json_encode($cat), ENT_QUOTES) ?>, this)"><?= htmlspecialchars($cat) ?></button>
                    <?php endforeach; ?>
                </div>

                <div class="search-box">
                    <span class="search-icon">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="11" cy="11" r="8"></circle>
                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                        </svg>
                    </span>
                    <input type="text" id="projectSearch" placeholder="Search projects..." oninput="handleSearch(this.value)">
                </div>
            </div>

            <!-- Projects Grid -->
            <div class="project-grid" id="projectContainer">
                <?php foreach ($projects as $p): ?>
                    <div class="project-card">
                        <div>
                            <?php if (!empty($p['image_url'])): ?>
                                <div class="project-thumb">
                                    <img src="<?= htmlspecialchars($p['image_url']) ?>" alt="<?= htmlspecialchars($p['title']) ?> preview" loading="lazy">
                                </div>
                            <?php endif; ?>
                            <div class="project-type-tag"><?= htmlspecialchars($p['project_type']) ?></div>
                            <h3 class="project-title"><?= htmlspecialchars($p['title']) ?></h3>
                            <p class="project-desc"><?= htmlspecialchars($p['description']) ?></p>
                        </div>

                        <div>
                            <div class="tags-list">
                                <?php foreach ($p['tags'] as $tag): ?>
                                    <span class="tag-item"><?= htmlspecialchars($tag) ?></span>
                                <?php endforeach; ?>
                            </div>

                            <div class="project-links">
                                <?php if (!empty($p['repo_url']) && $p['repo_url'] !== '#'): ?>
                                    <a href="<?= htmlspecialchars($p['repo_url']) ?>" target="_blank" rel="noopener">
                                        <span>GitHub</span>
                                        <span class="icon">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <line x1="7" y1="17" x2="17" y2="7"></line>
                                                <polyline points="7 7 17 7 17 17"></polyline>
                                            </svg>
                                        </span>
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($p['live_url']) && $p['live_url'] !== '#'): ?>
                                    <a href="<?= htmlspecialchars($p['live_url']) ?>" target="_blank" rel="noopener">
                                        <span>Live Site</span>
                                        <span class="icon">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <line x1="7" y1="17" x2="17" y2="7"></line>
                                                <polyline points="7 7 17 7 17 17"></polyline>
                                            </svg>
                                        </span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

            <!-- Skills Section -->
            <section id="skills" class="split-section">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Technical Skills</h2>
                        <p class="section-sub"><?= htmlspecialchars($site['skills_sub'] ?? 'Languages, databases, and tools') ?></p>
                    </div>
                </div>

                <div class="skills-container">
                    <?php foreach ($skillsGrouped as $category => $list): ?>
                        <?php if (!empty($list)): ?>
                            <div class="skill-category-card">
                                <h3 class="skill-category-title"><?= htmlspecialchars($category) ?></h3>
                                <div class="skills-pill-wrap">
                                    <?php foreach ($list as $s): ?>
                                        <span class="skill-pill"><?= htmlspecialchars($s['name']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <!-- Contact Section -->
            <section id="contact" class="split-section">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Contact</h2>
                        <p class="section-sub"><?= htmlspecialchars($site['contact_sub'] ?? 'Send a message or connect directly') ?></p>
                    </div>
                </div>

                <div class="contact-card">
                    <form id="contactForm" onsubmit="handleContactSubmit(event)">
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Name *</label>
                                <input type="text" id="contactName" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email *</label>
                                <input type="email" id="contactEmail" class="form-input" required>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Subject</label>
                            <input type="text" id="contactSubject" class="form-input" placeholder="Project Inquiry / Job Opportunity">
                        </div>

                        <div class="form-group">
                            <label class="form-label">Message *</label>
                            <textarea id="contactMessage" class="form-textarea" required></textarea>
                        </div>

                        <button type="submit" id="contactBtn" class="btn btn-primary" style="width: 100%; justify-content: center;">
                            Send Message
                        </button>

                        <div id="contactAlert" class="alert-message"></div>
                    </form>

                    <div class="contact-inline-links">
                        <a href="mailto:<?= htmlspecialchars($profile['email'] ?? 'ae202401743@wmsu.edu.ph') ?>" class="contact-inline-item">
                            <span class="icon">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                            </span>
                            <span><?= htmlspecialchars($profile['email'] ?? 'ae202401743@wmsu.edu.ph') ?></span>
                        </a>
                        <?php $phoneVal = $profile['phone'] ?? '+63 962 513 5160'; ?>
                        <?php if (!empty($phoneVal)): ?>
                            <a href="tel:<?= htmlspecialchars(preg_replace('/[^+\d]/', '', $phoneVal)) ?>" class="contact-inline-item">
                                <span class="icon">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                    </svg>
                                </span>
                                <span><?= htmlspecialchars($phoneVal) ?></span>
                            </a>
                        <?php endif; ?>
                        <a href="<?= htmlspecialchars($profile['linkedin_url'] ?? 'https://www.linkedin.com') ?>" target="_blank" rel="noopener" class="contact-inline-item">LinkedIn &rarr;</a>
                        <a href="<?= htmlspecialchars($profile['github_url'] ?? 'https://github.com/ggaaiiaaaaaa') ?>" target="_blank" rel="noopener" class="contact-inline-item">GitHub &rarr;</a>
                    </div>
                </div>
            </section>

            <!-- Footer -->
            <footer class="footer split-footer">
                <div class="footer-inner">
                    <div>
                        <strong>Rhon James Barcelona</strong> · BS Computer Science
                    </div>
                    <div class="footer-links">
                        <a href="#experience">Experience</a>
                        <a href="#projects">Projects</a>
                        <a href="#contact">Contact</a>
                        <a href="admin/index.php" class="footer-admin-link">Admin</a>
                    </div>
                </div>
            </footer>
        </main>
    </div>

    <!-- Project Details Modal -->
    <div class="modal-overlay" id="projectModal" onclick="if(event.target===this)closeModal('projectModal')">
        <div class="modal-box">
            <div class="modal-top">
                <h3 class="modal-heading" id="projectModalTitle">Project Details</h3>
                <button class="modal-close" onclick="closeModal('projectModal')">&times;</button>
            </div>
            <div id="projectModalBody">
                <p style="color: var(--text-muted);">Loading project...</p>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
</body>

</html>
