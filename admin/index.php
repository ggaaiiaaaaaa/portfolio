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
</head>

<body>
    <!-- Top Header -->
    <header class="cms-header">
        <div class="cms-brand">
            <a href="index.php" class="cms-logo">RJB CMS</a>
            <span class="cms-title">Resume Content Management</span>
        </div>

        <div class="cms-header-actions">
            <span id="dbStatus" class="db-pill">Checking DB...</span>
            <a href="../api/test_connection.php" target="_blank" class="cms-link">Test DB API</a>
            <a href="../" target="_blank" class="cms-link primary">View Live Resume</a>
            <a href="?logout=1" class="cms-link" style="color: #dc2626;">Logout</a>
        </div>
    </header>

    <div class="container">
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
                <div class="stat-num" id="statMessages" style="color: #2563eb;">--</div>
                <div class="stat-name">Inquiries Received</div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="tabs">
            <button class="tab-item active" onclick="showTab('projectsTab', this)">Projects</button>
            <button class="tab-item" onclick="showTab('profileTab', this)">Profile & Bio</button>
            <button class="tab-item" onclick="showTab('skillsTab', this)">Skills Matrix</button>
            <button class="tab-item" onclick="showTab('messagesTab', this)">Inquiries Inbox</button>
        </div>

        <!-- TAB 1: PROJECTS -->
        <div id="projectsTab" class="panel active">
            <div class="panel-top">
                <div class="panel-title">Projects List</div>
                <button class="btn-add" onclick="openAddProjectModal()">+ Add New Project</button>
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

        <!-- TAB 2: PROFILE & RESUME BIO -->
        <div id="profileTab" class="panel">
            <div class="panel-top">
                <div class="panel-title">Profile & Resume Bio Settings</div>
                <button class="btn-add" onclick="saveProfileChanges()">Save Changes</button>
            </div>

            <input type="hidden" id="profId" value="1">
            <div class="form-grid-2">
                <div class="form-group">
                    <label>Full Name *</label>
                    <input type="text" id="profFullName" class="input">
                </div>
                <div class="form-group">
                    <label>Headline *</label>
                    <input type="text" id="profHeadline" class="input">
                </div>
            </div>

            <div class="form-group">
                <label>Sub-Headline</label>
                <input type="text" id="profSubHeadline" class="input">
            </div>

            <div class="form-grid-3">
                <div class="form-group">
                    <label>Email *</label>
                    <input type="email" id="profEmail" class="input">
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="text" id="profPhone" class="input">
                </div>
                <div class="form-group">
                    <label>Location</label>
                    <input type="text" id="profLocation" class="input">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label>University</label>
                    <input type="text" id="profUniversity" class="input">
                </div>
                <div class="form-group">
                    <label>Degree</label>
                    <input type="text" id="profDegree" class="input">
                </div>
            </div>

            <div class="form-grid-3">
                <div class="form-group">
                    <label>Company (Internship)</label>
                    <input type="text" id="profCompany" class="input">
                </div>
                <div class="form-group">
                    <label>Role (Internship)</label>
                    <input type="text" id="profRoleIntern" class="input">
                </div>
                <div class="form-group">
                    <label>Project (Internship)</label>
                    <input type="text" id="profInternProject" class="input">
                </div>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label>LinkedIn URL</label>
                    <input type="text" id="profLinkedIn" class="input">
                </div>
                <div class="form-group">
                    <label>GitHub URL</label>
                    <input type="text" id="profGitHub" class="input">
                </div>
            </div>

            <div class="form-group">
                <label>Resume Bio</label>
                <textarea id="profBio" class="textarea" style="min-height: 100px;"></textarea>
            </div>

            <!-- Certifications Section -->
            <div style="margin-top: 24px; padding-top: 18px; border-top: 1px solid #e2e8f0;">
                <div class="panel-title" style="margin-bottom: 12px;">Certifications & Seminars</div>
                <div id="certList" style="margin-bottom: 16px;"></div>

                <div class="form-grid-3" style="align-items: flex-end;">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Title</label>
                        <input type="text" id="addCertTitle" class="input" placeholder="Google I/O Extended...">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label>Organization</label>
                        <input type="text" id="addCertOrg" class="input" placeholder="GDG Zamboanga...">
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <div style="flex: 1;">
                            <label>Year</label>
                            <input type="text" id="addCertYear" class="input" placeholder="2025">
                        </div>
                        <button class="btn-add" style="margin-top: 19px;" onclick="addCertInline()">+ Add</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 4: SKILLS MATRIX -->
        <div id="skillsTab" class="panel">
            <div class="panel-top">
                <div class="panel-title">Technical Skills Matrix</div>
                <button class="btn-add" onclick="openAddSkillModal()">+ Add New Skill</button>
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

        <!-- TAB 5: INQUIRIES INBOX -->
        <div id="messagesTab" class="panel">
            <div class="panel-top">
                <div class="panel-title">Contact Messages & Inquiries</div>
                <button class="btn-cancel" onclick="loadMessages()">Refresh</button>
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
