/**
 * AGRIVA Core Application JavaScript
 */

const AgrivaApp = {
  init() {
    this.initToastContainer();
    this.bindDemoSwitcher();
    this.bindModals();
    this.bindThemeToggle();
    this.pollNotifications();
  },

  initToastContainer() {
    if (!document.querySelector('.toast-container')) {
      const container = document.createElement('div');
      container.className = 'toast-container';
      document.body.appendChild(container);
    }
  },

  showToast(type = 'success', title = '', desc = '') {
    this.initToastContainer();
    const container = document.querySelector('.toast-container');

    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
      <div class="toast-content">
        <div class="toast-title">${title}</div>
        <div class="toast-desc">${desc}</div>
      </div>
    `;

    container.appendChild(toast);

    setTimeout(() => {
      toast.style.opacity = '0';
      toast.style.transform = 'translateY(10px)';
      setTimeout(() => toast.remove(), 300);
    }, 4000);
  },

  async quickLogin(roleOrEmail) {
    try {
      this.showToast('info', 'Demo Switcher', `Switching to ${roleOrEmail}...`);
      const res = await fetch('/api/auth/quick-login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `role_or_email=${encodeURIComponent(roleOrEmail)}`
      });

      const data = await res.json();
      if (data.success) {
        this.showToast('success', 'Logged In', data.message);
        setTimeout(() => {
          window.location.href = data.redirect || '/';
        }, 600);
      } else {
        this.showToast('error', 'Login Failed', data.message);
      }
    } catch (err) {
      this.showToast('error', 'Error', err.message);
    }
  },

  bindDemoSwitcher() {
    document.addEventListener('click', e => {
      const pill = e.target.closest('.demo-pill');
      if (pill && pill.dataset.role) {
        this.quickLogin(pill.dataset.role);
      }
    });
  },

  bindModals() {
    document.addEventListener('click', e => {
      // Open modal trigger
      const trigger = e.target.closest('[data-modal-target]');
      if (trigger) {
        const modalId = trigger.getAttribute('data-modal-target');
        const modal = document.getElementById(modalId);
        if (modal) modal.classList.add('open');
      }

      // Close modal
      if (e.target.closest('.modal-close') || e.target.classList.contains('modal-overlay')) {
        const modal = e.target.closest('.modal-overlay');
        if (modal) modal.classList.remove('open');
      }
    });
  },

  bindThemeToggle() {
    const theme = localStorage.getItem('agriva_theme') || 'light';
    document.documentElement.setAttribute('data-theme', theme);

    document.addEventListener('click', e => {
      const toggle = e.target.closest('#theme-toggle-btn');
      if (toggle) {
        const current = document.documentElement.getAttribute('data-theme') || 'light';
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('agriva_theme', next);
        this.showToast('info', 'Theme Updated', `Switched to ${next} mode`);
      }
    });
  },

  async pollNotifications() {
    try {
      const res = await fetch('/api/notifications');
      const data = await res.json();
      if (data.success) {
        const badge = document.querySelector('.nav-notif-badge');
        if (badge) {
          badge.textContent = data.unread_count || 0;
          badge.style.display = data.unread_count > 0 ? 'inline-flex' : 'none';
        }
      }
    } catch (e) {
      // Background poll silent catch
    }
  }
};

document.addEventListener('DOMContentLoaded', () => AgrivaApp.init());
