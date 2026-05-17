// ============================================
// TalentBridge - Student Job Portal
// Main JavaScript
// ============================================

document.addEventListener('DOMContentLoaded', function () {

  // ---- Auto-dismiss alerts ----
  const alerts = document.querySelectorAll('.alert[data-autodismiss]');
  alerts.forEach(alert => {
    setTimeout(() => {
      alert.style.transition = 'opacity 0.4s ease';
      alert.style.opacity = '0';
      setTimeout(() => alert.remove(), 400);
    }, 4000);
  });

  // ---- Mobile sidebar toggle ----
  const toggle = document.getElementById('sidebarToggle');
  const sidebar = document.getElementById('sidebar');
  if (toggle && sidebar) {
    toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', (e) => {
      if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
        sidebar.classList.remove('open');
      }
    });
  }

  // ---- Modals ----
  document.querySelectorAll('[data-modal]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.modal;
      const modal = document.getElementById(id);
      if (modal) modal.classList.add('active');
    });
  });

  document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) overlay.classList.remove('active');
    });
  });

  document.querySelectorAll('.modal-close').forEach(btn => {
    btn.addEventListener('click', () => {
      btn.closest('.modal-overlay').classList.remove('active');
    });
  });

  // ---- Role selector on register ----
  const roleInputs = document.querySelectorAll('input[name="role"]');
  roleInputs.forEach(input => {
    input.addEventListener('change', () => {
      const extraFields = document.querySelectorAll('[data-role-fields]');
      extraFields.forEach(el => {
        el.style.display = el.dataset.roleFields === input.value ? 'block' : 'none';
      });
    });
    // Trigger on load
    if (input.checked) input.dispatchEvent(new Event('change'));
  });

  // ---- Job search filter ----
  const searchInput = document.getElementById('jobSearch');
  const typeFilter  = document.getElementById('jobTypeFilter');
  const jobCards    = document.querySelectorAll('.job-card[data-title]');

  function filterJobs() {
    const query = searchInput ? searchInput.value.toLowerCase() : '';
    const type  = typeFilter  ? typeFilter.value : '';

    jobCards.forEach(card => {
      const title    = (card.dataset.title || '').toLowerCase();
      const company  = (card.dataset.company || '').toLowerCase();
      const jobType  = card.dataset.type || '';
      const location = (card.dataset.location || '').toLowerCase();

      const matchQuery = !query || title.includes(query) || company.includes(query) || location.includes(query);
      const matchType  = !type  || jobType === type;

      card.style.display = (matchQuery && matchType) ? '' : 'none';
    });

    // Empty state
    const grid = document.querySelector('.jobs-grid');
    if (grid) {
      const visible = [...jobCards].filter(c => c.style.display !== 'none');
      const emptyState = document.getElementById('emptyState');
      if (emptyState) emptyState.style.display = visible.length === 0 ? 'block' : 'none';
    }
  }

  if (searchInput) searchInput.addEventListener('input', filterJobs);
  if (typeFilter)  typeFilter.addEventListener('change', filterJobs);

  // ---- Character counters ----
  document.querySelectorAll('[data-maxlength]').forEach(input => {
    const max = parseInt(input.dataset.maxlength);
    const counter = document.createElement('div');
    counter.className = 'text-muted mt-1';
    counter.style.fontSize = '0.75rem';
    counter.textContent = `0 / ${max}`;
    input.parentNode.appendChild(counter);

    input.addEventListener('input', () => {
      const len = input.value.length;
      counter.textContent = `${len} / ${max}`;
      counter.style.color = len > max * 0.9 ? '#ef4444' : '';
    });
  });

  // ---- Status badge update ----
  document.querySelectorAll('select[name="status"]').forEach(sel => {
    sel.addEventListener('change', function () {
      const form = this.closest('form');
      if (form) form.submit();
    });
  });

  // ---- Confirm delete ----
  document.querySelectorAll('[data-confirm]').forEach(btn => {
    btn.addEventListener('click', (e) => {
      if (!confirm(btn.dataset.confirm || 'Are you sure?')) e.preventDefault();
    });
  });

  // ---- Form validation ----
  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', function (e) {
      let valid = true;
      form.querySelectorAll('[required]').forEach(input => {
        if (!input.value.trim()) {
          input.classList.add('is-invalid');
          valid = false;
        } else {
          input.classList.remove('is-invalid');
        }
      });

      // Password match
      const pw1 = form.querySelector('[name="password"]');
      const pw2 = form.querySelector('[name="confirm_password"]');
      if (pw1 && pw2 && pw1.value !== pw2.value) {
        pw2.classList.add('is-invalid');
        valid = false;
        const err = pw2.parentNode.querySelector('.form-error');
        if (err) err.textContent = 'Passwords do not match.';
      }

      if (!valid) e.preventDefault();
    });
  });

  // ---- Sidebar active link ----
  const current = window.location.pathname;
  document.querySelectorAll('.sidebar-nav a').forEach(link => {
    if (link.getAttribute('href') && current.includes(link.getAttribute('href').split('?')[0])) {
      link.closest('li').classList.add('active');
    }
  });

});
