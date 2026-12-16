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
                document.getElementById('projTags').value = (p.tags || []).join(', ');
                openModal('projModal');
            }
        });
}

function saveProjectItem() {
    const id = document.getElementById('projId').value;
    const title = document.getElementById('projTitle').value.trim();
    const type = document.getElementById('projType').value;
    const desc = document.getElementById('projDesc').value.trim();
    const repo = document.getElementById('projRepo').value.trim();
    const live = document.getElementById('projLive').value.trim();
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

                renderCertList(data.certifications || []);
            }
        });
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
        bio: document.getElementById('profBio').value.trim()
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

function renderCertList(certs) {
    const list = document.getElementById('certList');
    if (!list) return;

    list.innerHTML = certs.map(c => `
        <div style="display:flex; justify-content:space-between; align-items:center; padding:8px 12px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:4px; margin-bottom:6px;">
            <div>
                <strong>${escapeHtml(c.title)}</strong> 
                <span style="color:#64748b; font-size:12px;">– ${escapeHtml(c.organization)} (${escapeHtml(c.year)})</span>
            </div>
            <button class="btn-action btn-delete" onclick="removeCert(${c.id})">Delete</button>
        </div>
    `).join('') || '<div style="color:#64748b; font-size:13px;">No certifications added yet.</div>';
}

function addCertInline() {
    const title = document.getElementById('addCertTitle').value.trim();
    const org = document.getElementById('addCertOrg').value.trim();
    const year = document.getElementById('addCertYear').value.trim();

    if (!title || !org || !year) {
        alert("Please enter Title, Organization, and Year.");
        return;
    }

    fetch('../api/profile_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            action: 'add_cert',
            title: title,
            organization: org,
            year: year
        })
    })
    .then(res => res.json())
    .then(data => {
        showToast(data.message);
        document.getElementById('addCertTitle').value = '';
        document.getElementById('addCertOrg').value = '';
        document.getElementById('addCertYear').value = '';
        loadProfileData();
    });
}

function removeCert(id) {
    if (!confirm("Remove this certification?")) return;
    fetch(`../api/profile_api.php?cert_id=${id}`, { method: 'DELETE' })
        .then(res => res.json())
        .then(data => {
            showToast(data.message);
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
