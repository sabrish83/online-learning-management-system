/**
 * LMS - Online Learning Management System
 * Main JavaScript File
 */

document.addEventListener('DOMContentLoaded', () => {

    // ---- User Dropdown ----
    const userBtn = document.querySelector('.user-btn');
    const dropdownMenu = document.querySelector('.dropdown-menu');

    if (userBtn && dropdownMenu) {
        userBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            dropdownMenu.classList.toggle('open');
        });
        document.addEventListener('click', () => dropdownMenu.classList.remove('open'));
    }

    // ---- Tabs ----
    document.querySelectorAll('.tabs').forEach(tabContainer => {
        const tabs = tabContainer.querySelectorAll('.tab');
        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                const target = tab.dataset.tab;
                // deactivate all
                tabs.forEach(t => t.classList.remove('active'));
                tabContainer.parentElement.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                // activate selected
                tab.classList.add('active');
                const panel = document.getElementById('panel-' + target);
                if (panel) panel.classList.add('active');
            });
        });
    });

    // ---- Modal ----
    window.openModal = (id) => {
        const m = document.getElementById(id);
        if (m) m.classList.add('open');
    };
    window.closeModal = (id) => {
        const m = document.getElementById(id);
        if (m) m.classList.remove('open');
    };

    document.querySelectorAll('[data-modal-open]').forEach(btn => {
        btn.addEventListener('click', () => openModal(btn.dataset.modalOpen));
    });
    document.querySelectorAll('[data-modal-close]').forEach(btn => {
        btn.addEventListener('click', () => closeModal(btn.dataset.modalClose));
    });
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) overlay.classList.remove('open');
        });
    });

    // ---- Toast ----
    window.showToast = (message, type = 'info', duration = 3500) => {
        let container = document.querySelector('.toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'toast-container';
            document.body.appendChild(container);
        }
        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        const icons = { success: '✓', error: '✕', info: 'ℹ' };
        toast.innerHTML = `<span style="font-size:1.1rem">${icons[type] || 'ℹ'}</span> <span>${message}</span>`;
        container.appendChild(toast);
        setTimeout(() => {
            toast.style.animation = 'slideOut .3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        }, duration);
    };

    // ---- AJAX Form Submit ----
    window.submitForm = async (form, url, onSuccess) => {
        const btn = form.querySelector('[type="submit"]');
        const originalText = btn?.innerHTML;
        if (btn) { btn.disabled = true; btn.innerHTML = '<span class="spinner" style="width:18px;height:18px;border-width:2px"></span>'; }
        try {
            const res = await fetch(url, { method: 'POST', body: new FormData(form) });
            const data = await res.json();
            if (data.success) {
                if (onSuccess) onSuccess(data);
                else showToast(data.message || 'Success!', 'success');
            } else {
                showToast(data.error || 'An error occurred.', 'error');
            }
        } catch (e) {
            showToast('Network error. Please try again.', 'error');
        } finally {
            if (btn) { btn.disabled = false; btn.innerHTML = originalText; }
        }
    };

    // ---- Search Bar ----
    const searchInput = document.getElementById('course-search');
    const searchBtn = document.getElementById('search-btn');
    if (searchBtn && searchInput) {
        searchBtn.addEventListener('click', () => {
            const q = searchInput.value.trim();
            if (q) window.location.href = `courses.php?q=${encodeURIComponent(q)}`;
        });
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') searchBtn.click();
        });
    }

    // ---- Rating Stars ----
    document.querySelectorAll('.star-rating').forEach(ratingEl => {
        const stars = ratingEl.querySelectorAll('.star');
        const input = ratingEl.querySelector('input[type="hidden"]');
        stars.forEach((star, i) => {
            star.addEventListener('mouseover', () => stars.forEach((s, j) => s.classList.toggle('hover', j <= i)));
            star.addEventListener('mouseout', () => stars.forEach(s => s.classList.remove('hover')));
            star.addEventListener('click', () => {
                const val = i + 1;
                if (input) input.value = val;
                stars.forEach((s, j) => s.classList.toggle('selected', j < val));
            });
        });
    });

    // ---- Quiz logic ----
    window.LMSQuiz = {
        answers: {},
        submit: async function(quizId) {
            const questions = document.querySelectorAll('.quiz-question');
            let unanswered = false;
            questions.forEach(q => {
                const qid = q.dataset.qid;
                const selected = q.querySelector(`input[name="q_${qid}"]:checked`);
                if (!selected) unanswered = true;
                else this.answers[qid] = selected.value;
            });
            if (unanswered) return showToast('Please answer all questions.', 'error');

            const btn = document.getElementById('submit-quiz');
            btn.disabled = true;
            btn.innerHTML = 'Submitting...';

            const formData = new FormData();
            formData.append('quiz_id', quizId);
            formData.append('answers', JSON.stringify(this.answers));

            try {
                const res = await fetch('php/submit_quiz.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    document.getElementById('quiz-result').innerHTML = `
                        <div class="card card-body text-center" style="margin-top:24px">
                            <div style="font-size:3rem;margin-bottom:12px">${data.passed ? '🎉' : '😔'}</div>
                            <h3>${data.passed ? 'Congratulations!' : 'Keep Trying!'}</h3>
                            <p style="color:var(--muted);margin:8px 0">Your score: <strong>${data.score}/${data.total}</strong> (${data.percent}%)</p>
                            <p>${data.passed ? 'You passed the quiz!' : `You need ${data.pass_percentage}% to pass.`}</p>
                            ${data.passed ? `<a href="dashboard.php" class="btn btn-primary" style="margin-top:16px">Go to Dashboard</a>` : `<button onclick="location.reload()" class="btn btn-outline" style="margin-top:16px">Retry Quiz</button>`}
                        </div>`;
                    document.getElementById('quiz-form')?.remove();
                }
            } catch (e) {
                showToast('Error submitting quiz.', 'error');
                btn.disabled = false;
                btn.innerHTML = 'Submit Quiz';
            }
        }
    };

    // ---- Mark lesson complete ----
    window.markComplete = async (lessonId) => {
        try {
            const res = await fetch('php/mark_complete.php', { method: 'POST', body: new URLSearchParams({ lesson_id: lessonId }) });
            const data = await res.json();
            if (data.success) {
                document.querySelector(`[data-lesson="${lessonId}"] .check`)?.classList.add('done');
                document.getElementById('complete-btn')?.remove();
                showToast('Lesson marked as complete!', 'success');
                if (data.progress !== undefined) {
                    const bar = document.getElementById('course-progress-bar');
                    if (bar) bar.style.width = data.progress + '%';
                    const label = document.getElementById('progress-label');
                    if (label) label.textContent = data.progress + '%';
                }
            }
        } catch (e) {
            showToast('Error updating progress.', 'error');
        }
    };

    // ---- Confirm delete ----
    window.confirmDelete = (url, message = 'Are you sure you want to delete this?') => {
        if (confirm(message)) window.location.href = url;
    };

    // ---- Animated numbers ----
    const animateNumber = (el) => {
        const target = parseInt(el.dataset.count);
        const duration = 1200;
        const step = target / (duration / 16);
        let current = 0;
        const timer = setInterval(() => {
            current = Math.min(current + step, target);
            el.textContent = Math.floor(current).toLocaleString();
            if (current >= target) clearInterval(timer);
        }, 16);
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(e => { if (e.isIntersecting) { animateNumber(e.target); observer.unobserve(e.target); } });
    }, { threshold: 0.3 });

    document.querySelectorAll('[data-count]').forEach(el => observer.observe(el));

    // ---- Mobile nav toggle ----
    const mobileToggle = document.getElementById('mobile-toggle');
    const mobileMenu = document.getElementById('mobile-menu');
    if (mobileToggle && mobileMenu) {
        mobileToggle.addEventListener('click', () => mobileMenu.classList.toggle('open'));
    }

    // ---- File input preview ----
    document.querySelectorAll('input[type="file"][data-preview]').forEach(input => {
        input.addEventListener('change', () => {
            const previewId = input.dataset.preview;
            const preview = document.getElementById(previewId);
            if (preview && input.files[0]) {
                const reader = new FileReader();
                reader.onload = (e) => { preview.src = e.target.result; preview.style.display = 'block'; };
                reader.readAsDataURL(input.files[0]);
            }
        });
    });
});
