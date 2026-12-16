// ==============================================================================
// Rhon James Barcelona - Clean & Simple Portfolio JavaScript
// Fetch API Integration, Real-Time Filtering & Modal Handlers
// ==============================================================================

// Highlight active nav link on scroll
document.addEventListener('DOMContentLoaded', () => {
    const sections = document.querySelectorAll('section[id]');
    const navLinks = document.querySelectorAll('.nav-links a[href^="#"]');
    if (!sections.length || !navLinks.length || !('IntersectionObserver' in window)) return;

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const id = entry.target.getAttribute('id');
                navLinks.forEach(link => {
                    link.classList.toggle('active', link.getAttribute('href') === `#${id}`);
                });
            }
        });
    }, { rootMargin: '-35% 0px -55% 0px' });

    sections.forEach(section => observer.observe(section));
});

// Mobile Navigation Toggle
function toggleMobileNav() {
    const navLinks = document.getElementById('navLinks');
    if (navLinks) {
        navLinks.classList.toggle('mobile-open');
    }
}

function closeMobileNav() {
    const navLinks = document.getElementById('navLinks');
    if (navLinks) {
        navLinks.classList.remove('mobile-open');
    }
}

// Modal Helpers
function openModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.add('open');
        document.body.style.overflow = 'hidden';
    }
}

function closeModal(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.classList.remove('open');
        document.body.style.overflow = '';
    }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeModal('reportModal');
        closeModal('projectModal');
    }
});

// ------------------------------------------------------------------------------
// Projects Dynamic Category Filter & Search
// ------------------------------------------------------------------------------
let selectedCategory = 'All';
let searchTimer = null;

function filterCategory(category, button) {
    selectedCategory = category;

    document.querySelectorAll('.filter-chip').forEach(b => b.classList.remove('active'));
    if (button) button.classList.add('active');

    const searchKeyword = document.getElementById('projectSearch') ? document.getElementById('projectSearch').value.trim() : '';
    loadFilteredProjects(category, searchKeyword);
}

function handleSearch(keyword) {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        loadFilteredProjects(selectedCategory, keyword.trim());
    }, 200);
}

function loadFilteredProjects(category, search) {
    let url = 'api/project_api.php?';
    const params = [];
    if (category && category !== 'All') {
        params.push('type=' + encodeURIComponent(category));
    }
    if (search) {
        params.push('search=' + encodeURIComponent(search));
    }
    url += params.join('&');

    const container = document.getElementById('projectContainer');
    if (!container) return;

    fetch(url)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.projects) {
                renderProjects(data.projects);
            }
        })
        .catch(err => console.error('Error filtering projects:', err));
}

function renderProjects(projects) {
    const container = document.getElementById('projectContainer');
    if (!container) return;

    if (projects.length === 0) {
        container.innerHTML = '<div style="grid-column: 1/-1; text-align: center; padding: 30px; color: var(--text-muted);">No projects found matching the criteria.</div>';
        return;
    }

    container.innerHTML = projects.map(p => `
        <div class="project-card">
            <div>
                ${p.image_url ? `<div class="project-thumb"><img src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.title)} preview" loading="lazy"></div>` : ''}
                <div class="project-type-tag">${escapeHtml(p.project_type)}</div>
                <h3 class="project-title">${escapeHtml(p.title)}</h3>
                <p class="project-desc">${escapeHtml(p.description)}</p>
            </div>
            <div>
                <div class="tags-list">
                    ${(p.tags || []).map(t => `<span class="tag-item">${escapeHtml(t)}</span>`).join('')}
                </div>
                <div class="project-links">
                    ${p.repo_url && p.repo_url !== '#' ? `<a href="${escapeHtml(p.repo_url)}" target="_blank" rel="noopener"><span>GitHub</span><span class="icon"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg></span></a>` : ''}
                    ${p.live_url && p.live_url !== '#' ? `<a href="${escapeHtml(p.live_url)}" target="_blank" rel="noopener"><span>Live Site</span><span class="icon"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="7" y1="17" x2="17" y2="7"></line><polyline points="7 7 17 7 17 17"></polyline></svg></span></a>` : ''}
                </div>
            </div>
        </div>
    `).join('');
}

// Project Details Modal Loader
function openProjectModal(id) {
    const bodyEl = document.getElementById('projectModalBody');
    const titleEl = document.getElementById('projectModalTitle');
    if (!bodyEl) return;

    bodyEl.innerHTML = '<p style="color: var(--text-muted);">Loading project details...</p>';
    openModal('projectModal');

    fetch(`api/project_api.php?id=${id}`)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.project) {
                const p = data.project;
                titleEl.textContent = p.title;

                const tags = (p.tags || []).map(t => `<span class="tag-item">${escapeHtml(t)}</span>`).join(' ');

                bodyEl.innerHTML = `
                    ${p.image_url ? `<div class="modal-project-thumb"><img src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.title)} preview"></div>` : ''}
                    <div style="margin-bottom: 12px;">
                        <span class="project-type-tag">${escapeHtml(p.project_type)}</span>
                    </div>
                    <div style="margin-bottom: 16px; line-height: 1.7; color: var(--text-secondary);">
                        ${escapeHtml(p.description)}
                    </div>
                    <div style="margin-bottom: 20px;">
                        <div style="font-size: 13px; font-weight: 600; margin-bottom: 6px;">Technologies Used:</div>
                        <div class="tags-list">${tags}</div>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        ${p.repo_url && p.repo_url !== '#' ? `<a href="${escapeHtml(p.repo_url)}" target="_blank" rel="noopener" class="btn btn-primary">View GitHub Repository</a>` : ''}
                        ${p.live_url && p.live_url !== '#' ? `<a href="${escapeHtml(p.live_url)}" target="_blank" rel="noopener" class="btn btn-outline">Live Demo</a>` : ''}
                    </div>
                `;
            }
        });
}

// ------------------------------------------------------------------------------
// Weekly Report Details Modal (REST API via api/internship_api.php)
// ------------------------------------------------------------------------------
function openReportModal(week) {
    const bodyEl = document.getElementById('reportModalBody');
    const titleEl = document.getElementById('reportModalTitle');
    if (!bodyEl) return;

    bodyEl.innerHTML = '<p style="color: var(--text-muted);">Loading week report from database...</p>';
    openModal('reportModal');

    fetch(`api/internship_api.php?week=${week}`)
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.report) {
                const r = data.report;
                titleEl.textContent = `Week ${r.week_number}: ${r.title}`;

                const skillsHtml = (r.skills || []).map(s => {
                    const name = Array.isArray(s) ? s[0] : (s.name || '');
                    const ex = Array.isArray(s) ? s[1] : (s.example || '');
                    return `<li style="margin-bottom: 8px;"><strong>${escapeHtml(name)}:</strong> ${escapeHtml(ex)}</li>`;
                }).join('');

                bodyEl.innerHTML = `
                    <div style="font-size: 13px; color: var(--text-muted); margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid var(--border); display: flex; flex-wrap: wrap; gap: 14px; align-items: center;">
                        <span style="display: inline-flex; align-items: center; gap: 4px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                            ${escapeHtml(r.date_range)}
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 4px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            ${r.hours} Hours this week
                        </span>
                        <span style="display: inline-flex; align-items: center; gap: 4px;">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                            ${r.cumulative_hours} Hours total
                        </span>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <h4 style="font-size: 14px; font-weight: 700; margin-bottom: 6px;">Activities & Assignments</h4>
                        <p style="font-size: 14px; color: #334155; line-height: 1.6;">${escapeHtml(r.activities)}</p>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <h4 style="font-size: 14px; font-weight: 700; margin-bottom: 6px;">Accomplishments</h4>
                        <p style="font-size: 14px; color: #334155; line-height: 1.6;">${escapeHtml(r.accomplishments)}</p>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <h4 style="font-size: 14px; font-weight: 700; margin-bottom: 6px;">Challenges & Solutions</h4>
                        <p style="font-size: 14px; color: #334155; line-height: 1.6;">${escapeHtml(r.challenges)}</p>
                    </div>

                    ${skillsHtml ? `
                        <div>
                            <h4 style="font-size: 14px; font-weight: 700; margin-bottom: 8px;">Skills Applied</h4>
                            <ul style="padding-left: 20px; font-size: 13px; color: #334155; line-height: 1.6;">
                                ${skillsHtml}
                            </ul>
                        </div>
                    ` : ''}
                `;
            }
        });
}

// ------------------------------------------------------------------------------
// Contact Form Submission
// ------------------------------------------------------------------------------
function handleContactSubmit(e) {
    e.preventDefault();

    const name = document.getElementById('contactName').value.trim();
    const email = document.getElementById('contactEmail').value.trim();
    const subject = document.getElementById('contactSubject').value.trim();
    const message = document.getElementById('contactMessage').value.trim();
    const alertBox = document.getElementById('contactAlert');
    const btn = document.getElementById('contactBtn');

    if (!name || !email || !message) {
        showContactAlert('Name, Email, and Message are required.', 'error');
        return;
    }

    btn.disabled = true;
    btn.textContent = 'Sending...';

    fetch('api/message_api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            name: name,
            email: email,
            subject: subject || 'Website Message',
            message: message
        })
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        btn.textContent = 'Send Message';

        if (data.status === 'success') {
            showContactAlert(data.message || 'Your message has been sent successfully.', 'success');
            document.getElementById('contactForm').reset();
        } else {
            showContactAlert(data.message || 'Failed to send message.', 'error');
        }
    })
    .catch(err => {
        btn.disabled = false;
        btn.textContent = 'Send Message';
        showContactAlert('Network error. Please try again.', 'error');
    });
}

function showContactAlert(text, type) {
    const alertBox = document.getElementById('contactAlert');
    if (!alertBox) return;

    alertBox.textContent = text;
    alertBox.className = `alert-message ${type}`;
    alertBox.style.display = 'block';

    setTimeout(() => {
        alertBox.style.display = 'none';
    }, 5000);
}

// HTML escape helper
function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}