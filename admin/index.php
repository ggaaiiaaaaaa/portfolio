<?php
/**
 * Rhon James Barcelona - Simple Resume Content Management System (CMS)
 * Simple, Clean, Responsive Design (Patterned after Employee Management System)
 */

require_once __DIR__ . '/../api/database.php';
require_once __DIR__ . '/../api/auth_helper.php';

$loginError = cmsHandleAuthRequest();

if (!cmsIsAuthenticated()):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CMS Login | RJB Portfolio</title>
    <link rel="stylesheet" href="cms.css">
    <style>
        .login-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            width: 100%;
            max-width: 380px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 28px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
        }
        .login-title {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .login-sub {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 20px;
        }
        .login-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #dc2626;
            font-size: 13px;
            padding: 8px 12px;
            border-radius: 6px;
            margin-bottom: 14px;
        }
        .login-back {
            display: inline-block;
            margin-top: 14px;
            font-size: 13px;
            color: #64748b;
            text-decoration: none;
        }
        .login-back:hover { color: #0f172a; }
    </style>
</head>
<body>
    <div class="login-wrap">
        <div class="login-card">
            <div class="login-title">RJB CMS Login</div>
            <p class="login-sub">Sign in to manage portfolio projects, profile, and skills.</p>

            <?php if ($loginError !== ''): ?>
                <div class="login-error"><?= htmlspecialchars($loginError) ?></div>
            <?php endif; ?>

            <form method="POST" action="index.php">
                <input type="hidden" name="cms_login" value="1">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="cms_username" class="input" required autofocus>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="cms_password" class="input" required>
                </div>
                <button type="submit" class="btn-save" style="width: 100%; margin-top: 6px;">Sign In</button>
            </form>

            <a href="../" class="login-back">&larr; Back to Portfolio</a>
        </div>
    </div>
</body>
</html>
<?php
exit;
endif;

$database = new Database();
$db = $database->getConnection();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resume Content Management System</title>
    <link rel="stylesheet" href="cms.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>
    <div class="cms-shell">
        <!-- Sticky Left Sidebar (Matches Portfolio Split-Screen) -->
        <aside class="cms-sidebar">
            <div>
                <div class="cms-brand">
                    <a href="index.php" class="cms-logo">RJB CMS</a>
                    <div>
                        <div class="cms-title">Portfolio CMS</div>
                        <div class="cms-sub">Content Manager</div>
                    </div>
                </div>

                <div style="margin-bottom: 24px;">
                    <span id="dbStatus" class="db-pill">Checking DB...</span>
                </div>

                <nav class="cms-nav" aria-label="CMS sections">
                    <button class="tab-item active" onclick="showTab('heroTab', this)">Hero &amp; Sidebar</button>
                    <button class="tab-item" onclick="showTab('aboutTab', this)">About Me</button>
                    <button class="tab-item" onclick="showTab('experienceTab', this)">Experience</button>
                    <button class="tab-item" onclick="showTab('projectsTab', this)">Projects</button>
                    <button class="tab-item" onclick="showTab('skillsTab', this)">Technical Skills</button>
                    <button class="tab-item" onclick="showTab('contactTab', this)">Contact &amp; Inbox</button>
                </nav>
            </div>

            <div class="cms-sidebar-actions">
                <a href="../" target="_blank" class="cms-link primary" style="flex: 1; text-align: center;">View Portfolio</a>
                <a href="?logout=1" class="cms-link cms-logout">Logout</a>
            </div>
        </aside>

        <!-- Scrollable Right Main -->
        <main class="cms-main">
            <!-- Summary Stats Bar -->
            <div class="stats-bar">
                <div class="stat-box">
                    <div class="stat-num" id="statProjects">--</div>
                    <div class="stat-name">Active Projects</div>
                </div>
                <div class="stat-box">
                    <div class="stat-num" id="statSkills">--</div>
                    <div class="stat-name">Technical Skills</div>
                </div>
                <div class="stat-box">
                    <div class="stat-num" id="statMessages" style="color: #059669;">--</div>
                    <div class="stat-name">Inquiries Received</div>
                </div>
            </div>

            <input type="hidden" id="profId" value="1">

            <!-- SECTION 1: HERO & SIDEBAR -->
            <div id="heroTab" class="panel active">
                <div class="panel-top">
                    <div class="panel-title">Hero &amp; Sidebar</div>
                    <button class="btn-add" onclick="saveProfileChanges()">Save Changes</button>
                </div>

                <div class="form-group">
                    <label>Profile Picture (Upload or URL)</label>
                    <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                        <img id="profImgPreview" src="../assets/img/profile.jpg" alt="Profile preview" style="width: 56px; height: 56px; border-radius: 6px; object-fit: cover; border: 1px solid #cbd5e1; background: #f8fafc;">
                        <div style="flex: 1; min-width: 220px; display: flex; gap: 8px; align-items: center;">
                            <input type="text" id="siteProfileImage" class="input" placeholder="assets/img/profile.jpg" oninput="updateProfileImgPreview(this.value)">
                            <label class="btn-cancel" style="margin: 0; cursor: pointer; white-space: nowrap;">
                                Upload
                                <input type="file" accept="image/*" style="display: none;" onchange="handleProfileImageUpload(this)">
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" id="profFullName" class="input">
                    </div>
                    <div class="form-group">
                        <label>Headline / Role *</label>
                        <input type="text" id="profHeadline" class="input">
                    </div>
                </div>

                <div class="form-group">
                    <label>Sidebar Pitch</label>
                    <input type="text" id="profSubHeadline" class="input">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>GitHub URL</label>
                        <input type="text" id="profGitHub" class="input">
                    </div>
                    <div class="form-group">
                        <label>LinkedIn URL</label>
                        <input type="text" id="profLinkedIn" class="input">
                    </div>
                </div>
            </div>

            <!-- SECTION 2: ABOUT ME -->
            <div id="aboutTab" class="panel">
                <div class="panel-top">
                    <div class="panel-title">About Me</div>
                    <button class="btn-add" onclick="saveProfileChanges()">Save Changes</button>
                </div>

                <div class="form-group">
                    <label>Section Subtitle</label>
                    <input type="text" id="siteAboutSub" class="input">
                </div>

                <div class="form-group">
                    <label>About Bio</label>
                    <textarea id="profBio" class="textarea" style="min-height: 100px;"></textarea>
                </div>

                <div class="form-group">
                    <label>Core Focus 1</label>
                    <input type="text" id="siteFocus1" class="input">
                </div>
                <div class="form-group">
                    <label>Core Focus 2</label>
                    <input type="text" id="siteFocus2" class="input">
                </div>
                <div class="form-group">
                    <label>Core Focus 3</label>
                    <input type="text" id="siteFocus3" class="input">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Degree</label>
                        <input type="text" id="profDegree" class="input">
                    </div>
                    <div class="form-group">
                        <label>University</label>
                        <input type="text" id="profUniversity" class="input">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Location</label>
                        <input type="text" id="profLocation" class="input">
                    </div>
                    <div class="form-group">
                        <label>Availability Text</label>
                        <input type="text" id="siteAvailability" class="input">
                    </div>
                </div>
            </div>

            <!-- SECTION 3: EXPERIENCE -->
            <div id="experienceTab" class="panel">
                <div class="panel-top">
                    <div class="panel-title">Experience</div>
                    <button class="btn-add" onclick="saveProfileChanges()">Save Changes</button>
                </div>

                <div class="form-group">
                    <label>Section Subtitle</label>
                    <input type="text" id="siteExpSub" class="input">
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Company</label>
                        <input type="text" id="profCompany" class="input">
                    </div>
                    <div class="form-group">
                        <label>Role</label>
                        <input type="text" id="profRoleIntern" class="input">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Primary Project</label>
                        <input type="text" id="profInternProject" class="input">
                    </div>
                    <div class="form-group">
                        <label>Focus</label>
                        <input type="text" id="siteExpFocus" class="input">
                    </div>
                </div>

                <div class="form-group">
                    <label>Experience Summary</label>
                    <textarea id="siteExpSummary" class="textarea" style="min-height: 110px;"></textarea>
                </div>
            </div>

            <!-- SECTION 4: PROJECTS -->
            <div id="projectsTab" class="panel">
                <div class="panel-top">
                    <div class="panel-title">Projects</div>
                    <button class="btn-add" onclick="openAddProjectModal()">+ Add New Project</button>
                </div>

                <div style="display: flex; gap: 10px; align-items: flex-end; margin-bottom: 18px;">
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label>Section Subtitle</label>
                        <input type="text" id="siteProjSub" class="input">
                    </div>
                    <button class="btn-save" onclick="saveProfileChanges()">Save Text</button>
                </div>

                <div class="table-responsive">
                    <table class="simple-table">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Description</th>
                                <th>Tags</th>
                                <th style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="projectsTableBody">
                            <tr><td colspan="6" style="text-align: center; color: #64748b;">Loading projects...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SECTION 5: TECHNICAL SKILLS -->
            <div id="skillsTab" class="panel">
                <div class="panel-top">
                    <div class="panel-title">Technical Skills</div>
                    <button class="btn-add" onclick="openAddSkillModal()">+ Add New Skill</button>
                </div>

                <div style="display: flex; gap: 10px; align-items: flex-end; margin-bottom: 18px;">
                    <div class="form-group" style="flex: 1; margin-bottom: 0;">
                        <label>Section Subtitle</label>
                        <input type="text" id="siteSkillsSub" class="input">
                    </div>
                    <button class="btn-save" onclick="saveProfileChanges()">Save Text</button>
                </div>

                <div class="table-responsive">
                    <table class="simple-table">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th>Skill Name</th>
                                <th>Category</th>
                                <th>Proficiency</th>
                                <th style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="skillsTableBody">
                            <tr><td colspan="5" style="text-align: center; color: #64748b;">Loading skills...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SECTION 6: CONTACT & INBOX -->
            <div id="contactTab" class="panel">
                <div class="panel-top">
                    <div class="panel-title">Contact &amp; Inquiries Inbox</div>
                    <div style="display: flex; gap: 8px;">
                        <button class="btn-cancel" onclick="loadMessages()">Refresh Inbox</button>
                        <button class="btn-add" onclick="saveProfileChanges()">Save Contact Info</button>
                    </div>
                </div>

                <div class="form-group">
                    <label>Section Subtitle</label>
                    <input type="text" id="siteContactSub" class="input">
                </div>

                <div class="form-grid-2" style="margin-bottom: 22px;">
                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" id="profEmail" class="input">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="text" id="profPhone" class="input">
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="simple-table">
                        <thead>
                            <tr>
                                <th style="width: 50px;">ID</th>
                                <th>Sender</th>
                                <th>Email</th>
                                <th>Subject</th>
                                <th>Status</th>
                                <th style="width: 140px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="messagesTableBody">
                            <tr><td colspan="6" style="text-align: center; color: #64748b;">Loading messages...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- MODAL: ADD / EDIT PROJECT -->
    <div class="modal" id="projModal" onclick="if(event.target===this)closeModal('projModal')">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="projModalHeading">Add Project</h3>
                <button class="modal-close" onclick="closeModal('projModal')">&times;</button>
            </div>
            <div>
                <input type="hidden" id="projId">
                <div class="form-grid-2">
                    <div class="form-group">
                        <label>Title *</label>
                        <input type="text" id="projTitle" class="input" placeholder="e.g. RentEasy">
                    </div>
                    <div class="form-group">
                        <label>Category *</label>
                        <select id="projType" class="select">
                            <option value="Web App">Web App</option>
                            <option value="Full Stack">Full Stack</option>
                            <option value="Mobile App">Mobile App</option>
                            <option value="Personal">Personal</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label>Description *</label>
                    <textarea id="projDesc" class="textarea" placeholder="Project details..."></textarea>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label>GitHub Repository URL</label>
                        <input type="text" id="projRepo" class="input" placeholder="https://github.com/...">
                    </div>
                    <div class="form-group">
                        <label>Live URL</label>
                        <input type="text" id="projLive" class="input" placeholder="https://...">
                    </div>
                </div>

                <div class="form-group">
                    <label>Project Image (Upload or URL)</label>
                    <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <img id="projImgPreview" src="../assets/img/projects/logiflow.jpg" alt="Project preview" style="width: 80px; height: 45px; border-radius: 6px; object-fit: cover; border: 1px solid #cbd5e1; background: #f8fafc; display: none;">
                        <div style="flex: 1; min-width: 220px; display: flex; gap: 8px; align-items: center;">
                            <input type="text" id="projImageUrl" class="input" placeholder="assets/img/projects/example.jpg" oninput="updateProjImgPreview(this.value)">
                            <label class="btn-cancel" style="margin: 0; cursor: pointer; white-space: nowrap;">
                                Upload
                                <input type="file" accept="image/*" style="display: none;" onchange="handleProjectImageUpload(this)">
                            </label>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <label>Tags (comma separated)</label>
                    <input type="text" id="projTags" class="input" placeholder="PHP, MySQL, JavaScript">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-cancel" onclick="closeModal('projModal')">Cancel</button>
                <button class="btn-save" onclick="saveProjectItem()">Save Project</button>
            </div>
        </div>
    </div>

    <!-- MODAL: ADD / EDIT SKILL -->
    <div class="modal" id="skillModal" onclick="if(event.target===this)closeModal('skillModal')">
        <div class="modal-content" style="max-width: 440px;">
            <div class="modal-header">
                <h3 class="modal-title" id="skillModalHeading">Add Skill</h3>
                <button class="modal-close" onclick="closeModal('skillModal')">&times;</button>
            </div>
            <div>
                <input type="hidden" id="skillId">
                <div class="form-group">
                    <label>Skill Name *</label>
                    <input type="text" id="skillName" class="input" placeholder="e.g. PHP, MySQL">
                </div>

                <div class="form-group">
                    <label>Category *</label>
                    <select id="skillCategory" class="select">
                        <option value="Frontend">Frontend</option>
                        <option value="Backend & Database">Backend & Database</option>
                        <option value="Mobile & Tools">Mobile & Tools</option>
                        <option value="Soft Skills">Soft Skills</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Proficiency (0-100%): <strong id="skillValLabel">80%</strong></label>
                    <input type="range" id="skillProf" min="10" max="100" value="80" class="input"
                        oninput="document.getElementById('skillValLabel').textContent = this.value + '%'">
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn-cancel" onclick="closeModal('skillModal')">Cancel</button>
                <button class="btn-save" onclick="saveSkillItem()">Save Skill</button>
            </div>
        </div>
    </div>

    <!-- MODAL: VIEW MESSAGE -->
    <div class="modal" id="msgModal" onclick="if(event.target===this)closeModal('msgModal')">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">Inquiry Details</h3>
                <button class="modal-close" onclick="closeModal('msgModal')">&times;</button>
            </div>
            <div id="msgModalBody"></div>
            <div class="modal-footer">
                <button class="btn-cancel" onclick="closeModal('msgModal')">Close</button>
            </div>
        </div>
    </div>

    <!-- Simple Toast -->
    <div id="toast" class="toast"></div>

    <script src="cms.js"></script>
</body>

</html>
