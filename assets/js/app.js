/* ============================================================
   EduSkill Marketplace System — Global JavaScript
   ============================================================ */

// ── Theme Toggle ────────────────────────────────────────────
const ThemeManager = {
  init() {
    const saved = localStorage.getItem('ems_theme')
      || (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    this.apply(saved);
    document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const selected = btn.dataset.mode;
        if (selected === 'light' || selected === 'dark') {
          this.apply(selected);
        } else {
          const current = document.documentElement.getAttribute('data-theme') || 'light';
          this.apply(current === 'light' ? 'dark' : 'light');
        }
      });
    });
  },
  apply(theme) {
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem('ems_theme', theme);
    document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
      btn.classList.toggle('active', btn.dataset.mode === theme);
    });
  }
};

// ── Hero Slider ───────────────────────────────────────────────
const HeroSlider = {
  init() {
    const slider = document.querySelector('[data-hero-slider]');
    if (!slider) return;

    const slides = Array.from(slider.querySelectorAll('.hero-slide'));
    const captions = Array.from(slider.querySelectorAll('[data-hero-caption]'));
    const dots = Array.from(slider.querySelectorAll('.hero-dot'));
    const prevBtn = slider.querySelector('[data-hero-prev]');
    const nextBtn = slider.querySelector('[data-hero-next]');
    if (!slides.length) return;

    let current = 0;
    let timer = null;
    const intervalMs = Math.max(
      3000,
      parseInt(String(slider.getAttribute('data-hero-interval') || ''), 10) || 5500
    );
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const show = (index) => {
      current = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => {
        slide.classList.toggle('active', i === current);
      });
      captions.forEach((cap, i) => {
        cap.classList.toggle('active', i === current);
      });
      dots.forEach((dot, i) => {
        dot.classList.toggle('active', i === current);
      });
    };

    const start = () => {
      clearInterval(timer);
      if (reducedMotion) return;
      timer = setInterval(() => {
        show(current + 1);
      }, intervalMs);
    };

    const stop = () => {
      clearInterval(timer);
      timer = null;
    };

    prevBtn?.addEventListener('click', () => {
      show(current - 1);
      start();
    });
    nextBtn?.addEventListener('click', () => {
      show(current + 1);
      start();
    });
    dots.forEach((dot, i) => {
      dot.addEventListener('click', () => {
        show(i);
        start();
      });
    });

    // Pause when tab is hidden; resume automatic advance when visible again
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        stop();
      } else {
        start();
      }
    });

    show(0);
    start();
  }
};

// ── Dropdown Menus ──────────────────────────────────────────
const DropdownManager = {
  init() {
    document.querySelectorAll('[data-dropdown]').forEach(trigger => {
      trigger.addEventListener('click', e => {
        e.stopPropagation();
        const target = document.querySelector(trigger.dataset.dropdown);
        const isOpen = target.classList.contains('show');
        document.querySelectorAll('.dropdown-menu.show').forEach(d => d.classList.remove('show'));
        if (!isOpen) target.classList.add('show');
      });
    });
    document.addEventListener('click', () => {
      document.querySelectorAll('.dropdown-menu.show').forEach(d => d.classList.remove('show'));
    });
  }
};

// ── Modals ──────────────────────────────────────────────────
const ModalManager = {
  open(id) {
    const overlay = document.getElementById(id);
    if (!overlay) return;
    overlay.classList.add('show');
    document.body.style.overflow = 'hidden';
  },
  close(id) {
    const overlay = document.getElementById(id);
    if (!overlay) return;
    overlay.classList.remove('show');
    document.body.style.overflow = '';
  },
  init() {
    document.querySelectorAll('[data-modal-open]').forEach(btn => {
      btn.addEventListener('click', () => this.open(btn.dataset.modalOpen));
    });
    document.querySelectorAll('[data-modal-close]').forEach(btn => {
      btn.addEventListener('click', () => {
        const overlay = btn.closest('.modal-overlay');
        if (overlay) { overlay.classList.remove('show'); document.body.style.overflow = ''; }
      });
    });
    document.querySelectorAll('.modal-overlay').forEach(overlay => {
      overlay.addEventListener('click', e => {
        if (e.target === overlay) { overlay.classList.remove('show'); document.body.style.overflow = ''; }
      });
    });
  }
};

// ── Drawers ──────────────────────────────────────────────────
const DrawerManager = {
  open(id) {
    document.getElementById(id + '_overlay')?.classList.add('show');
    document.getElementById(id)?.classList.add('show');
    document.body.style.overflow = 'hidden';
  },
  close(id) {
    document.getElementById(id + '_overlay')?.classList.remove('show');
    document.getElementById(id)?.classList.remove('show');
    document.body.style.overflow = '';
  },
  init() {
    document.querySelectorAll('[data-drawer-open]').forEach(btn => {
      btn.addEventListener('click', () => this.open(btn.dataset.drawerOpen));
    });
    document.querySelectorAll('[data-drawer-close]').forEach(btn => {
      btn.addEventListener('click', () => {
        const drawer = btn.closest('.drawer');
        if (drawer) this.close(drawer.id);
      });
    });
    document.querySelectorAll('.drawer-overlay').forEach(overlay => {
      overlay.addEventListener('click', () => {
        const id = overlay.id.replace('_overlay', '');
        this.close(id);
      });
    });
  }
};

// ── Tabs ─────────────────────────────────────────────────────
const TabManager = {
  init(container) {
    const root = container || document;
    root.querySelectorAll('.tab-btn').forEach(btn => {
      btn.addEventListener('click', () => {
        const tabsEl = btn.closest('.tabs');
        const panel = btn.dataset.tab;
        tabsEl.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const contentArea = tabsEl.nextElementSibling || tabsEl.parentElement;
        contentArea.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
        document.getElementById(panel)?.classList.add('active');
      });
    });
  }
};

// ── Accordion ────────────────────────────────────────────────
const AccordionManager = {
  init() {
    document.querySelectorAll('.accordion-header').forEach(header => {
      header.addEventListener('click', () => {
        const body = header.nextElementSibling;
        const isOpen = header.classList.contains('open');
        const parent = header.closest('.accordion');
        if (parent) {
          parent.querySelectorAll('.accordion-header.open').forEach(h => {
            h.classList.remove('open');
            h.nextElementSibling?.classList.remove('show');
          });
        }
        if (!isOpen) {
          header.classList.add('open');
          body?.classList.add('show');
        }
      });
    });
  }
};

// ── Star Rating ──────────────────────────────────────────────
const StarRating = {
  init(container, callback) {
    const stars = container.querySelectorAll('.star');
    let currentRating = 0;
    const labels = ['', 'Poor', 'Fair', 'Good', 'Very Good', 'Excellent'];
    const labelEl = container.querySelector('.star-label');

    stars.forEach((star, i) => {
      star.addEventListener('mouseover', () => {
        stars.forEach((s, j) => s.classList.toggle('filled', j <= i));
        if (labelEl) labelEl.textContent = labels[i + 1];
      });
      star.addEventListener('mouseout', () => {
        stars.forEach((s, j) => s.classList.toggle('filled', j < currentRating));
        if (labelEl) labelEl.textContent = currentRating ? labels[currentRating] : '';
      });
      star.addEventListener('click', () => {
        currentRating = i + 1;
        stars.forEach((s, j) => s.classList.toggle('filled', j < currentRating));
        if (labelEl) labelEl.textContent = labels[currentRating];
        const input = container.querySelector('input[name="rating"]');
        if (input) input.value = currentRating;
        if (callback) callback(currentRating);
      });
    });
  }
};

// ── Password Strength ────────────────────────────────────────
const PasswordStrength = {
  check(password) {
    let score = 0;
    if (password.length >= 8) score++;
    if (/[A-Z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;
    if (/[^A-Za-z0-9]/.test(password)) score++;
    if (password.length >= 12) score++;
    return score;
  },
  labels: ['', 'Weak', 'Weak', 'Fair', 'Strong', 'Very Strong'],
  colors: ['', '#E03131', '#E03131', '#F39C12', '#27AE60', '#1FA34A'],
  init(inputEl, barEl, labelEl) {
    inputEl.addEventListener('input', () => {
      const score = this.check(inputEl.value);
      if (barEl) {
        barEl.style.width = (score * 20) + '%';
        barEl.style.background = this.colors[score];
      }
      if (labelEl) {
        labelEl.textContent = inputEl.value ? this.labels[score] : '';
        labelEl.style.color = this.colors[score];
      }
    });
  }
};

// ── Form Validation ──────────────────────────────────────────
const Validator = {
  rules: {
    required: (v) => v.trim() !== '' || 'This field is required.',
    email: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || 'Enter a valid email address.',
    minLen: (n) => (v) => v.length >= n || `Minimum ${n} characters required.`,
    phone:  (v) => v === '' || /^[0-9+\-\s]{8,15}$/.test(v) || 'Enter a valid phone number.',
    match:  (ref) => (v) => v === ref() || 'Passwords do not match.',
    number: (v) => !isNaN(v) && v !== '' || 'Enter a valid number.',
    min:    (n) => (v) => parseFloat(v) >= n || `Minimum value is ${n}.`,
  },
  validate(field, fieldRules) {
    const errorEl = field.parentElement.querySelector('.form-error') ||
                    field.closest('.form-group')?.querySelector('.form-error');
    let error = null;
    for (const rule of fieldRules) {
      const result = rule(field.value);
      if (result !== true) { error = result; break; }
    }
    if (error) {
      field.classList.add('error'); field.classList.remove('success');
      if (errorEl) { errorEl.textContent = error; errorEl.classList.add('show'); }
      return false;
    } else {
      field.classList.remove('error'); field.classList.add('success');
      if (errorEl) { errorEl.classList.remove('show'); }
      return true;
    }
  },
  validateForm(formEl, schema) {
    let valid = true;
    for (const [name, rules] of Object.entries(schema)) {
      const field = formEl.querySelector(`[name="${name}"]`);
      if (field && !this.validate(field, rules)) valid = false;
    }
    return valid;
  }
};

// ── Toast Notifications ──────────────────────────────────────
const Toast = {
  container: null,
  init() {
    this.container = document.getElementById('toast-container');
    if (!this.container) {
      this.container = document.createElement('div');
      this.container.id = 'toast-container';
      this.container.className = 'toast-container';
      document.body.appendChild(this.container);
    }
  },
  show(message, type = 'default', duration = 4000) {
    const icons = {
      success: '<i class="fas fa-check-circle"></i>',
      danger: '<i class="fas fa-circle-xmark"></i>',
      warning: '<i class="fas fa-triangle-exclamation"></i>',
      info: '<i class="fas fa-circle-info"></i>',
      default: '<i class="fas fa-circle"></i>'
    };
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
      <span style="font-size:16px">${icons[type] || icons.default}</span>
      <span class="toast-text">${message}</span>
      <span class="toast-close"><i class="fas fa-xmark"></i></span>`;
    this.container.appendChild(toast);
    setTimeout(() => toast.classList.add('show'), 10);
    toast.querySelector('.toast-close').addEventListener('click', () => this.remove(toast));
    if (duration > 0) setTimeout(() => this.remove(toast), duration);
    return toast;
  },
  remove(toast) {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 300);
  }
};

// ── File Drop Zone ────────────────────────────────────────────
const FileDrop = {
  init(zoneEl, inputEl, previewEl) {
    zoneEl.addEventListener('click', () => inputEl.click());
    zoneEl.addEventListener('dragover', e => { e.preventDefault(); zoneEl.classList.add('drag-over'); });
    zoneEl.addEventListener('dragleave', () => zoneEl.classList.remove('drag-over'));
    zoneEl.addEventListener('drop', e => {
      e.preventDefault(); zoneEl.classList.remove('drag-over');
      const files = e.dataTransfer.files;
      if (files.length) this.showPreview(files[0], previewEl, zoneEl);
    });
    inputEl.addEventListener('change', () => {
      if (inputEl.files.length) this.showPreview(inputEl.files[0], previewEl, zoneEl);
    });
  },
  showPreview(file, previewEl, zoneEl) {
    const size = (file.size / 1024).toFixed(1) + ' KB';
    if (previewEl) {
      previewEl.innerHTML = `<div class="flex flex-gap-8 mt-8" style="align-items:center;background:var(--bg);padding:10px 14px;border-radius:6px;border:1px solid var(--border)"><span style="font-size:20px;color:var(--red);"><i class="fas fa-file-lines"></i></span><div><div style="font-weight:600;font-size:13px">${file.name}</div><div style="font-size:11px;color:var(--text-3)">${size}</div></div><span onclick="this.closest('.file-preview-wrap').innerHTML=''" style="margin-left:auto;cursor:pointer;color:var(--red);font-size:18px"><i class="fas fa-xmark"></i></span></div>`;
    }
  }
};

// ── Sidebar Toggle (mobile) ──────────────────────────────────
const SidebarManager = {
  init() {
    const sidebar = document.querySelector('.sidebar');
    const hamburger = document.querySelector('.hamburger');
    if (!sidebar || !hamburger) return;
    let overlay = document.querySelector('.sidebar-overlay');
    if (!overlay) {
      overlay = document.createElement('div');
      overlay.className = 'sidebar-overlay';
      document.body.appendChild(overlay);
    }
    hamburger.addEventListener('click', () => {
      sidebar.classList.toggle('open');
      overlay.classList.toggle('show');
    });
    overlay.addEventListener('click', () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('show');
    });
  }
};

// ── Char Counter ─────────────────────────────────────────────
function initCharCounters() {
  document.querySelectorAll('[data-max-chars]').forEach(el => {
    const max = parseInt(el.dataset.maxChars);
    const counter = el.parentElement.querySelector('.char-counter');
    el.addEventListener('input', () => {
      if (counter) {
        counter.textContent = `${el.value.length}/${max}`;
        counter.style.color = el.value.length > max * 0.9 ? 'var(--red)' : 'var(--text-3)';
      }
      if (el.value.length > max) el.value = el.value.slice(0, max);
    });
  });
}

// ── Table Sort ───────────────────────────────────────────────
function initTableSort() {
  document.querySelectorAll('.sortable-th').forEach(th => {
    th.style.cursor = 'pointer';
    th.innerHTML += ' <span class="sort-icon"><i class="fas fa-sort"></i></span>';
    th.addEventListener('click', () => {
      const table = th.closest('table');
      const idx = Array.from(th.parentElement.children).indexOf(th);
      const asc = th.dataset.sortDir !== 'asc';
      th.dataset.sortDir = asc ? 'asc' : 'desc';
      th.querySelector('.sort-icon').innerHTML = asc
        ? '<i class="fas fa-sort-up"></i>'
        : '<i class="fas fa-sort-down"></i>';
      const tbody = table.querySelector('tbody');
      const rows = Array.from(tbody.querySelectorAll('tr'));
      rows.sort((a, b) => {
        const aVal = a.cells[idx]?.textContent.trim() || '';
        const bVal = b.cells[idx]?.textContent.trim() || '';
        return asc ? aVal.localeCompare(bVal, undefined, {numeric:true}) : bVal.localeCompare(aVal, undefined, {numeric:true});
      });
      rows.forEach(r => tbody.appendChild(r));
    });
  });
}

// ── AJAX helper ──────────────────────────────────────────────
const Ajax = {
  async post(url, data) {
    const form = new FormData();
    for (const [k, v] of Object.entries(data)) form.append(k, v);
    const res = await fetch(url, { method: 'POST', body: form });
    return res.json();
  },
  async get(url) {
    const res = await fetch(url);
    return res.json();
  }
};

// ── Init All ─────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  ThemeManager.init();
  DropdownManager.init();
  ModalManager.init();
  DrawerManager.init();
  TabManager.init();
  AccordionManager.init();
  Toast.init();
  SidebarManager.init();
  HeroSlider.init();
  initCharCounters();
  initTableSort();

  // Password strength on any #password field
  const pwEl = document.querySelector('#password, [name="password"]');
  if (pwEl) {
    const bar = pwEl.closest('.form-group')?.querySelector('.strength-bar-fill');
    const lbl = pwEl.closest('.form-group')?.querySelector('.strength-label');
    if (bar || lbl) PasswordStrength.init(pwEl, bar, lbl);
  }

  // Confirm password match
  const cpEl = document.querySelector('#confirm_password, [name="confirm_password"]');
  if (cpEl && pwEl) {
    cpEl.addEventListener('input', () => {
      const ok = cpEl.value === pwEl.value;
      cpEl.classList.toggle('success', ok && cpEl.value !== '');
      cpEl.classList.toggle('error', !ok && cpEl.value !== '');
      const err = cpEl.closest('.form-group')?.querySelector('.form-error');
      if (err) {
        err.textContent = 'Passwords do not match.';
        err.classList.toggle('show', !ok && cpEl.value !== '');
      }
    });
  }

  // Star rating widgets
  document.querySelectorAll('.star-rating-widget').forEach(w => StarRating.init(w));

  // File drop zones
  document.querySelectorAll('.file-drop-zone').forEach(zone => {
    const input = zone.querySelector('input[type="file"]') || document.getElementById(zone.dataset.input);
    const preview = zone.closest('.file-group')?.querySelector('.file-preview-wrap');
    if (input) FileDrop.init(zone, input, preview);
  });
});
