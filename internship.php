<?php
/**
 * Rhon James Barcelona - Dedicated Internship Experience Log
 * Full 11-Week Immersion Reports, Hours & Competencies
 */

require_once __DIR__ . '/api/database.php';
require_once __DIR__ . '/class/Internship.php';
require_once __DIR__ . '/class/Profile.php';

$database = new Database();
$db = $database->getConnection();

$internshipObj = new Internship($db);
$profileObj = new Profile($db);

$reports = $internshipObj->getAllReports();
$totalHours = $internshipObj->getTotalHours();
$profile = $profileObj->getProfile();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Internship Experience Log (Weeks 1–11) | <?= htmlspecialchars($profile['full_name'] ?? 'Rhon James Barcelona') ?></title>
    <meta name="description" content="Detailed 11-week internship report log and competencies at ITMonsters Production Co.">
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>
    <!-- Top Navigation Bar -->
    <nav class="nav">
        <div class="nav-inner">
            <a href="index.php" class="logo">Rhon James Barcelona</a>

            <button class="mobile-toggle" onclick="toggleMobileNav()" aria-label="Toggle navigation menu">&#9776;</button>

            <div class="nav-links" id="navLinks">
                <a href="index.php">&larr; Resume Home</a>
                <a href="index.php#projects">Projects</a>
                <a href="internship.php" class="active">Internship Log</a>
                <a href="index.php#skills">Skills</a>
                <a href="index.php#contact">Contact</a>
                <a href="admin/index.php" class="cms-btn">CMS Admin</a>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <header class="hero" style="padding: 40px 0 32px 0;">
        <div class="container">
            <div style="margin-bottom: 12px;">
                <a href="index.php" style="color: var(--primary); text-decoration: none; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px;">
                    <span class="icon">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="19" y1="12" x2="5" y2="12"></line>
                            <polyline points="12 19 5 12 12 5"></polyline>
                        </svg>
                    </span>
                    <span>Back to Resume</span>
                </a>
            </div>

            <div class="hero-tagline">Industry Immersion Log · ITMonsters Production Co.</div>
            <h1 class="hero-name" style="font-size: 30px; margin-bottom: 8px;">Internship Experience & Weekly Reports</h1>
            <p class="hero-sub" style="margin-bottom: 20px;">
                Kings Group Website Redesign · Creative Department · Total: <?= (float)$totalHours ?> Logged Hours
            </p>

            <div class="overview-meta-grid" style="border: none; padding-bottom: 0; margin-bottom: 0;">
                <div class="overview-meta-item">
                    <div class="overview-meta-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <div>
                        <div class="overview-meta-label">Total Duration</div>
                        <div class="overview-meta-value">11 Structured Weeks</div>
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
                        <div class="overview-meta-label">Total Hours</div>
                        <div class="overview-meta-value" style="color: var(--primary);"><?= (float)$totalHours ?> Hours Completed</div>
                    </div>
                </div>

                <div class="overview-meta-item">
                    <div class="overview-meta-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                    </div>
                    <div>
                        <div class="overview-meta-label">Milestones</div>
                        <div class="overview-meta-value">3 Major Key Approvals</div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="container" style="padding-top: 36px; padding-bottom: 60px;">
        <!-- Filter Controls -->
        <div class="filter-bar">
            <div class="filter-tags">
                <button class="filter-chip active" id="btnAllWeeks" onclick="filterInternWeeks('all', this)">All 11 Weeks</button>
                <button class="filter-chip" id="btnMilestones" onclick="filterInternWeeks('milestones', this)">Milestones Only</button>
            </div>

            <div class="search-box">
                <span class="search-icon">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                </span>
                <input type="text" id="weekSearchInput" placeholder="Filter by week or topic..." oninput="searchInternWeeks(this.value)">
            </div>
        </div>

        <!-- Weekly Reports List -->
        <div class="timeline-list" id="internshipListContainer">
            <?php foreach ($reports as $rep): ?>
                <article class="exp-card intern-week-card <?= $rep['milestone'] ? 'is-milestone' : '' ?>" data-week="<?= (int)$rep['week_number'] ?>" data-text="<?= htmlspecialchars(strtolower($rep['title'] . ' ' . $rep['activities'] . ' ' . $rep['accomplishments'])) ?>">
                    <div class="exp-header">
                        <div>
                            <h3 class="exp-title">Week <?= (int)$rep['week_number'] ?>: <?= htmlspecialchars($rep['title']) ?></h3>
                            <div class="exp-meta" style="display: flex; align-items: center; gap: 8px; margin-top: 4px;">
                                <span class="icon">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                        <line x1="16" y1="2" x2="16" y2="6"></line>
                                        <line x1="8" y1="2" x2="8" y2="6"></line>
                                        <line x1="3" y1="10" x2="21" y2="10"></line>
                                    </svg>
                                </span>
                                <span><?= htmlspecialchars($rep['date_range']) ?></span>
                            </div>
                        </div>

                        <?php if ($rep['milestone']): ?>
                            <span class="milestone-badge">
                                Key Milestone
                            </span>
                        <?php endif; ?>
                    </div>

                    <p class="exp-desc"><?= htmlspecialchars($rep['activities']) ?></p>

                    <div class="exp-footer">
                        <span class="exp-hours" style="display: flex; align-items: center; gap: 6px;">
                            <span class="icon">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="12" r="10"></circle>
                                    <polyline points="12 6 12 12 16 14"></polyline>
                                </svg>
                            </span>
                            <span><?= (float)$rep['hours'] ?> hrs this week (<?= (float)$rep['cumulative_hours'] ?> hrs cumulative)</span>
                        </span>

                        <button class="exp-btn" onclick="openReportModal(<?= (int)$rep['week_number'] ?>)">
                            <span>View Full Report & Competencies</span>
                            <span class="icon">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                    <polyline points="12 5 19 12 12 19"></polyline>
                                </svg>
                            </span>
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-inner">
                <div>
                    <strong>Rhon James Barcelona</strong> · BS Computer Science · Western Mindanao State University
                </div>
                <div>
                    <a href="index.php" style="color: var(--primary); text-decoration: none; font-weight: 600; margin-right: 12px;">Resume Home</a>
                    <a href="admin/index.php" style="color: var(--text-muted); text-decoration: none;">CMS Login</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Weekly Report Details Modal -->
    <div class="modal-overlay" id="reportModal" onclick="if(event.target===this)closeModal('reportModal')">
        <div class="modal-box">
            <div class="modal-top">
                <h3 class="modal-heading" id="reportModalTitle">Weekly Report Details</h3>
                <button class="modal-close" onclick="closeModal('reportModal')">&times;</button>
            </div>
            <div id="reportModalBody">
                <p style="color: var(--text-muted);">Loading report...</p>
            </div>
        </div>
    </div>

    <script src="script.js"></script>
    <script>
        // Dedicated page filter logic
        let currentFilter = 'all';

        function filterInternWeeks(type, btn) {
            currentFilter = type;
            document.querySelectorAll('.filter-chip').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');
            applyInternFilters();
        }

        function searchInternWeeks(query) {
            applyInternFilters(query.toLowerCase().trim());
        }

        function applyInternFilters(searchQuery = '') {
            const query = searchQuery || (document.getElementById('weekSearchInput') ? document.getElementById('weekSearchInput').value.toLowerCase().trim() : '');
            const cards = document.querySelectorAll('.intern-week-card');

            cards.forEach(card => {
                const isMilestone = card.classList.contains('is-milestone');
                const text = card.getAttribute('data-text') || '';

                const matchesType = (currentFilter === 'all') || (currentFilter === 'milestones' && isMilestone);
                const matchesQuery = !query || text.includes(query);

                if (matchesType && matchesQuery) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    </script>
</body>

</html>
