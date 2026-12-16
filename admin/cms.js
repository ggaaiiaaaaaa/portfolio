// ==============================================================================
// Rhon James Barcelona - Simple Resume Content Management System (CMS) Logic
// Plain, Fast & Clean JavaScript CRUD with Fetch API
// ==============================================================================

document.addEventListener("DOMContentLoaded", () => {
    checkDatabase();
    loadDashboardCounts();
    loadProfileData();
    loadProjectsList();
    loadSkillsList();
    loadMessagesList();
});

// Toast notification
function showToast(text) {
    const toast = document.getElementById('toast');
    if (!toast) return;
    toast.textContent = text;
    toast.style.display = 'block';
    setTimeout(() => {
        toast.style.display = 'none';
    }, 3500);
}

// Tab switcher
function showTab(tabId, btn) {
    document.querySelectorAll('.tab-item').forEach(b => b.classList.remove('active'));
    document.querySelectorAll('.panel').forEach(p => p.classList.remove('active'));

    btn.classList.add('active');
    const panel = document.getElementById(tabId);
    if (panel) panel.classList.add('active');
}

// Modal open/close
function openModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.add('open');
}

function closeModal(id) {
    const el = document.getElementById(id);
    if (el) el.classList.remove('open');
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal').forEach(m => m.classList.remove('open'));
    }
});

// ------------------------------------------------------------------------------
// DB Connection & Dashboard Stats
// ------------------------------------------------------------------------------
function checkDatabase() {
    fetch('../api/test_connection.php')
        .then(res => res.json())
        .then(data => {
            const el = document.getElementById('dbStatus');
            if (!el) return;
            if (data.status === 'success') {
                el.textContent = `MySQL Connected (${data.database})`;
                el.style.color = '#16a34a';
            } else {
                el.textContent = 'DB Disconnected';
                el.style.color = '#dc2626';
            }
        })
        .catch(() => {
            const el = document.getElementById('dbStatus');
            if (el) {
                el.textContent = 'DB Error';
                el.style.color = '#dc2626';
            }
        });
}

function loadDashboardCounts() {
    fetch('../api/optimizer_api.php?action=stats')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.stats) {
                const s = data.stats;
                if (document.getElementById('statProjects')) document.getElementById('statProjects').textContent = s.projects ? s.projects.count : '0';
                if (document.getElementById('statSkills')) document.getElementById('statSkills').textContent = s.skills ? s.skills.count : '0';
                if (document.getElementById('statMessages')) document.getElementById('statMessages').textContent = s.messages ? s.messages.count : '0';
            }
        });
}

// ------------------------------------------------------------------------------
// Projects Management (CRUD)
// ------------------------------------------------------------------------------
function loadProjectsList() {
    fetch('../api/project_api.php')
        .then(res => res.json())
        .then(data => {
            const tbody = document.getElementById('projectsTableBody');
            if (!tbody) return;
            tbody.innerHTML = '';

            if (data.status === 'success' && data.projects) {
                data.projects.forEach(p => {
                    const tagPills = (p.tags || []).map(t => `<span class="badge badge-gray" style="margin-right:2px;">${escapeHtml(t)}</span>`).join('');
                    tbody.innerHTML += `
                        <tr>
                            <td>#${p.id}</td>
                            <td><strong>${escapeHtml(p.title)}</strong></td>
                            <td><span class="badge badge-blue">${escapeHtml(p.project_type)}</span></td>
                            <td>${escapeHtml(p.description.substring(0, 65))}...</td>
                            <td>${tagPills}</td>
                            <td>
                                <button class="btn-action btn-edit" onclick="openEditProjectModal(${p.id})">Edit</button>
                                <button class="btn-action btn-delete" onclick="deleteProjectItem(${p.id})">Delete</button>
                            </td>
                        </tr>
                    `;
                });
            }
        });
}

function openAddProjectModal() {
    document.getElementById('projModalHeading').textContent = 'Add New Project';
    document.getElementById('projId').value = '';
    document.getElementById('projTitle').value = '';
    document.getElementById('projType').value = 'Web App';
    document.getElementById('projDesc').value = '';
    document.getElementById('projRepo').value = '';
    document.getElementById('projLive').value = '';
    document.getElementById('projImageUrl').value = '';
    updateProjImgPreview('');
    document.getElementById('projTags').value = '';
    openModal('projModal');
}

function openEditProjectModal(id) {
    fetch(`../api/project_api.php?id=${id}`)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.project) {
                const p = data.project;
                document.getElementById('projModalHeading').textContent = 'Edit Project #' + p.id;
                document.getElementById('projId').value = p.id;
                document.getElementById('projTitle').value = p.title;
                document.getElementById('projType').value = p.project_type;
                document.getElementById('projDesc').value = p.description;
                document.getElementById('projRepo').value = p.repo_url || '';
                document.getElementById('projLive').value = p.live_url || '';
                document.getElementById('projImageUrl').value = p.image_url || '';
                updateProjImgPreview(p.image_url || '');
                document.getElementById('projTags').value = (p.tags || []).join(', ');
                openModal('projModal');
            }
        });
}

function updateProjImgPreview(val) {
    const img = document.getElementById('projImgPreview');
    if (!img) return;
    if (!val) {
        img.style.display = 'none';
        return;
    }
    img.style.display = 'block';
    if (val.startsWith('http') || val.startsWith('data:') || val.startsWith('/')) {
        img.src = val;
    } else {
        img.src = '../' + val;
    }
}

function handleProjectImageUpload(input) {
    const file = input.files && input.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = (e) => {
        const img = new Image();
        img.onload = () => {
            const max = 800;
            const scale = Math.min(1, max / Math.max(img.width, img.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.82);
            document.getElementById('projImageUrl').value = dataUrl;
            updateProjImgPreview(dataUrl);
            showToast('Project image ready — click Save Project.');
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function saveProjectItem() {
    const id = document.getElementById('projId').value;
    const title = document.getElementById('projTitle').value.trim();
    const type = document.getElementById('projType').value;
    const desc = document.getElementById('projDesc').value.trim();
    const repo = document.getElementById('projRepo').value.trim();
    const live = document.getElementById('projLive').value.trim();
    const imageUrl = document.getElementById('projImageUrl').value.trim();
    const tags = document.getElementById('projTags').value.split(',').map(t => t.trim()).filter(t => t !== '');

    if (!title || !desc) {
        alert("Title and Description are required!");
        return;
    }

    const payload = {
        id: id,
        title: title,
        project_type: type,
        description: desc,
        repo_url: repo,
        live_url: live,
        image_url: imageUrl || null,
        tags: tags,
        is_featured: 1
    };

    fetch('../api/project_api.php', {
        method: id ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            showToast(data.message);
            closeModal('projModal');
            loadProjectsList();
            loadDashboardCounts();
        } else {
            alert(data.message);
        }
    });
}

function deleteProjectItem(id) {
    if (!confirm("Delete this project?")) return;
    fetch(`../api/project_api.php?id=${id}`, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            showToast(data.message);
            loadProjectsList();
            loadDashboardCounts();
        });
}

// ------------------------------------------------------------------------------
// Profile & Resume Bio Settings
// ------------------------------------------------------------------------------
function loadProfileData() {
    fetch('../api/profile_api.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.profile) {
                const p = data.profile;
                document.getElementById('profId').value = p.id || 1;
                document.getElementById('profFullName').value = p.full_name || '';
                document.getElementById('profHeadline').value = p.headline || '';
                document.getElementById('profSubHeadline').value = p.sub_headline || '';
                document.getElementById('profEmail').value = p.email || '';
                document.getElementById('profPhone').value = p.phone || '';
                document.getElementById('profLocation').value = p.location || '';
                document.getElementById('profUniversity').value = p.university || '';
                document.getElementById('profDegree').value = p.degree || '';
                document.getElementById('profCompany').value = p.company || '';
                document.getElementById('profRoleIntern').value = p.role_intern || '';
                document.getElementById('profInternProject').value = p.intern_project || '';
                document.getElementById('profLinkedIn').value = p.linkedin_url || '';
                document.getElementById('profGitHub').value = p.github_url || '';
                document.getElementById('profBio').value = p.bio || '';

                let sc = {};
                if (p.site_content) {
                    sc = typeof p.site_content === 'string' ? JSON.parse(p.site_content || '{}') : p.site_content;
                }
                document.getElementById('siteAboutSub').value = sc.about_sub || 'Background, core focus, and education';
                document.getElementById('siteAvailability').value = sc.availability || 'Open to Junior Developer Roles';
                document.getElementById('siteFocus1').value = sc.focus_1 || 'Backend & APIs: Modular PHP, authentication, and RESTful endpoints';
                document.getElementById('siteFocus2').value = sc.focus_2 || 'Databases: Schema design and query optimization in MySQL & SQLite';
                document.getElementById('siteFocus3').value = sc.focus_3 || 'Front-End: Responsive layouts, clean UI, and vanilla JavaScript';
                document.getElementById('siteExpSub').value = sc.exp_sub || 'Front-end & web development at ITMonsters Production Co.';
                document.getElementById('siteExpFocus').value = sc.exp_focus || 'Front-End & WordPress';
                document.getElementById('siteExpSummary').value = sc.exp_summary || 'During this internship at ITMonsters Production Co., I led front-end development and WordPress migration for the Kings Group cooperative website. Core contributions included building responsive page templates from wireframes, creating interactive JavaScript tools (such as real-time pricing estimators and CV upload forms), configuring Advanced Custom Fields (ACF), auditing Core Web Vitals, and implementing asynchronous AJAX email notifications with custom SMTP configurations.';
                document.getElementById('siteProjSub').value = sc.proj_sub || 'Selected web applications and systems built with PHP, MySQL, SQLite, and JavaScript';
                document.getElementById('siteSkillsSub').value = sc.skills_sub || 'Languages, databases, and tools';
                document.getElementById('siteContactSub').value = sc.contact_sub || 'Send a message or connect directly';
                const profImg = sc.profile_image || 'assets/img/profile.jpg';
                document.getElementById('siteProfileImage').value = profImg;
                updateProfileImgPreview(profImg);
            }
        });
}

function updateProfileImgPreview(val) {
    const img = document.getElementById('profImgPreview');
    if (!img) return;
    if (!val) {
        img.src = '../assets/img/profile.jpg';
    } else if (val.startsWith('http') || val.startsWith('data:') || val.startsWith('/')) {
        img.src = val;
    } else {
        img.src = '../' + val;
    }
}

function handleProfileImageUpload(input) {
    const file = input.files && input.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.onload = (e) => {
        const img = new Image();
        img.onload = () => {
            const max = 400;
            const scale = Math.min(1, max / Math.max(img.width, img.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            const dataUrl = canvas.toDataURL('image/jpeg', 0.85);
            document.getElementById('siteProfileImage').value = dataUrl;
            updateProfileImgPreview(dataUrl);
            showToast('Photo ready — click Save Changes to apply.');
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function saveProfileChanges() {
    const payload = {
        id: document.getElementById('profId').value,
        full_name: document.getElementById('profFullName').value.trim(),
        headline: document.getElementById('profHeadline').value.trim(),
        sub_headline: document.getElementById('profSubHeadline').value.trim(),
        email: document.getElementById('profEmail').value.trim(),
        phone: document.getElementById('profPhone').value.trim(),
        location: document.getElementById('profLocation').value.trim(),
        university: document.getElementById('profUniversity').value.trim(),
        degree: document.getElementById('profDegree').value.trim(),
        company: document.getElementById('profCompany').value.trim(),
        role_intern: document.getElementById('profRoleIntern').value.trim(),
        intern_project: document.getElementById('profInternProject').value.trim(),
        linkedin_url: document.getElementById('profLinkedIn').value.trim(),
        github_url: document.getElementById('profGitHub').value.trim(),
        bio: document.getElementById('profBio').value.trim(),
        site_content: {
            profile_image: document.getElementById('siteProfileImage').value.trim() || 'assets/img/profile.jpg',
            about_sub: document.getElementById('siteAboutSub').value.trim() || 'Background, core focus, and education',
            availability: document.getElementById('siteAvailability').value.trim() || 'Open to Junior Developer Roles',
            focus_1: document.getElementById('siteFocus1').value.trim() || 'Backend & APIs: Modular PHP, authentication, and RESTful endpoints',
            focus_2: document.getElementById('siteFocus2').value.trim() || 'Databases: Schema design and query optimization in MySQL & SQLite',
            focus_3: document.getElementById('siteFocus3').value.trim() || 'Front-End: Responsive layouts, clean UI, and vanilla JavaScript',
            exp_sub: document.getElementById('siteExpSub').value.trim() || 'Front-end & web development at ITMonsters Production Co.',
            exp_focus: document.getElementById('siteExpFocus').value.trim() || 'Front-End & WordPress',
            exp_summary: document.getElementById('siteExpSummary').value.trim() || 'During this internship at ITMonsters Production Co., I led front-end development and WordPress migration for the Kings Group cooperative website.',
            proj_sub: document.getElementById('siteProjSub').value.trim() || 'Selected web applications and systems built with PHP, MySQL, SQLite, and JavaScript',
            skills_sub: document.getElementById('siteSkillsSub').value.trim() || 'Languages, databases, and tools',
            contact_sub: document.getElementById('siteContactSub').value.trim() || 'Send a message or connect directly'
        }
    };

    if (!payload.full_name || !payload.headline || !payload.email) {
        alert("Full Name, Headline, and Email are required!");
        return;
    }

    fetch('../api/profile_api.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        showToast(data.message || 'Profile updated successfully!');
        loadProfileData();
    });
}

// ------------------------------------------------------------------------------
// Skills Matrix Management (CRUD)
// ------------------------------------------------------------------------------
function loadSkillsList() {
    fetch('../api/skill_api.php')
        .then(res => res.json())
        .then(data => {
            const tbody = document.getElementById('skillsTableBody');
            if (!tbody) return;
            tbody.innerHTML = '';

            if (data.status === 'success' && data.skills) {
                data.skills.forEach(s => {
                    tbody.innerHTML += `
                        <tr>
                            <td>#${s.id}</td>
                            <td><strong>${escapeHtml(s.name)}</strong></td>
                            <td><span class="badge badge-blue">${escapeHtml(s.category)}</span></td>
                            <td><strong>${s.proficiency}%</strong></td>
                            <td>
                                <button class="btn-action btn-edit" onclick="openEditSkillModal(${s.id})">Edit</button>
                                <button class="btn-action btn-delete" onclick="deleteSkillItem(${s.id})">Delete</button>
                            </td>
                        </tr>
                    `;
                });
            }
        });
}

function openAddSkillModal() {
    document.getElementById('skillModalHeading').textContent = 'Add Technical Skill';
    document.getElementById('skillId').value = '';
    document.getElementById('skillName').value = '';
    document.getElementById('skillCategory').value = 'Backend & Database';
    document.getElementById('skillProf').value = 80;
    document.getElementById('skillValLabel').textContent = '80%';
    openModal('skillModal');
}

function openEditSkillModal(id) {
    fetch(`../api/skill_api.php?id=${id}`)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.skill) {
                const s = data.skill;
                document.getElementById('skillModalHeading').textContent = 'Edit Skill #' + s.id;
                document.getElementById('skillId').value = s.id;
                document.getElementById('skillName').value = s.name;
                document.getElementById('skillCategory').value = s.category;
                document.getElementById('skillProf').value = s.proficiency;
                document.getElementById('skillValLabel').textContent = s.proficiency + '%';
                openModal('skillModal');
            }
        });
}

function saveSkillItem() {
    const id = document.getElementById('skillId').value;
    const name = document.getElementById('skillName').value.trim();
    const cat = document.getElementById('skillCategory').value;
    const prof = document.getElementById('skillProf').value;

    if (!name) {
        alert("Skill Name is required!");
        return;
    }

    const payload = {
        id: id,
        name: name,
        category: cat,
        proficiency: parseInt(prof)
    };

    fetch('../api/skill_api.php', {
        method: id ? 'PUT' : 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'success') {
            showToast(data.message);
            closeModal('skillModal');
            loadSkillsList();
            loadDashboardCounts();
        } else {
            alert(data.message);
        }
    });
}

function deleteSkillItem(id) {
    if (!confirm("Delete this skill?")) return;
    fetch(`../api/skill_api.php?id=${id}`, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            showToast(data.message);
            loadSkillsList();
            loadDashboardCounts();
        });
}

// ------------------------------------------------------------------------------
// Inquiries Inbox (CRUD)
// ------------------------------------------------------------------------------
function loadMessagesList() {
    fetch('../api/message_api.php')
        .then(res => res.json())
        .then(data => {
            const tbody = document.getElementById('messagesTableBody');
            if (!tbody) return;
            tbody.innerHTML = '';

            if (data.status === 'success' && data.messages) {
                if (data.messages.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" style="text-align:center; color:#64748b; padding:20px;">No messages in inbox.</td></tr>';
                    return;
                }

                data.messages.forEach(m => {
                    const statusTag = m.is_read == 1 ? '<span class="badge badge-gray">Read</span>' : '<span class="badge badge-green">New</span>';
                    tbody.innerHTML += `
                        <tr style="${m.is_read == 0 ? 'background:#f0fdf4;' : ''}">
                            <td>#${m.id}</td>
                            <td><strong>${escapeHtml(m.name)}</strong></td>
                            <td>${escapeHtml(m.email)}</td>
                            <td>${escapeHtml(m.subject)}</td>
                            <td>${statusTag}</td>
                            <td>
                                <button class="btn-action btn-edit" onclick="viewMessageItem(${m.id}, '${escapeHtml(m.name)}', '${escapeHtml(m.email)}', '${escapeHtml(m.subject)}', '${escapeHtml(m.message)}', '${m.created_at}')">View</button>
                                <button class="btn-action btn-delete" onclick="deleteMessageItem(${m.id})">Delete</button>
                            </td>
                        </tr>
                    `;
                });
            }
        });
}

function viewMessageItem(id, name, email, subject, text, date) {
    // Mark as read
    fetch('../api/message_api.php', {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: id })
    }).then(() => {
        loadMessagesList();
        loadDashboardCounts();
    });

    const bodyEl = document.getElementById('msgModalBody');
    bodyEl.innerHTML = `
        <div style="margin-bottom:12px; font-size:13px; color:#64748b;">
            <span>From: <strong>${name}</strong> &lt;${email}&gt;</span> · <span>Date: ${date}</span>
        </div>
        <h4 style="font-size:15px; margin-bottom:10px;">Subject: ${subject}</h4>
        <div style="background:#f8fafc; border:1px solid #e2e8f0; padding:12px; border-radius:4px; font-size:13px; line-height:1.6; white-space:pre-wrap;">
            ${text}
        </div>
        <div style="margin-top:14px;">
            <a href="mailto:${email}?subject=Re: ${encodeURIComponent(subject)}" class="btn-action btn-edit" style="text-decoration:none; padding:6px 12px;">Reply via Email &rarr;</a>
        </div>
    `;
    openModal('msgModal');
}

function deleteMessageItem(id) {
    if (!confirm("Delete this message?")) return;
    fetch(`../api/message_api.php?id=${id}`, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            showToast(data.message);
            loadMessagesList();
            loadDashboardCounts();
        });
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}
