/**
 * IRSS — validation.js
 * Client-side input validation and shared UI utilities.
 * DSCC 261 | Milestone 3 | Lemuel Koualao
 */

'use strict';

/* ── Toast notifications ───────────────────────────────── */
function showToast(message, type = 'success') {
  const existing = document.querySelector('.toast');
  if (existing) existing.remove();

  const icons = { success: '✓', error: '✗', info: '◉' };
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `<span style="font-size:16px">${icons[type] || '◉'}</span> ${message}`;
  document.body.appendChild(toast);
  requestAnimationFrame(() => {
    requestAnimationFrame(() => toast.classList.add('show'));
  });
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 350);
  }, 3200);
}

/* ── Field-level error display ─────────────────────────── */
function showFieldError(input, message) {
  input.classList.add('invalid');
  let errEl = input.parentElement.querySelector('.field-error');
  if (!errEl) {
    errEl = document.createElement('span');
    errEl.className = 'field-error';
    input.parentElement.appendChild(errEl);
  }
  errEl.textContent = message;
  errEl.classList.add('show');
}

function clearFieldError(input) {
  input.classList.remove('invalid');
  const errEl = input.parentElement.querySelector('.field-error');
  if (errEl) errEl.classList.remove('show');
}

/* ── Generic validators ────────────────────────────────── */
const validators = {
  required: (val) => val.trim().length > 0 || 'This field is required.',
  positiveInt: (val) => {
    const n = Number(val);
    return (Number.isInteger(n) && n > 0) || 'Must be a positive integer.';
  },
  nonNegativeInt: (val) => {
    const n = Number(val);
    return (Number.isInteger(n) && n >= 0) || 'Must be a non-negative integer.';
  },
  probability: (val) => {
    const n = parseFloat(val);
    return (!isNaN(n) && n >= 0 && n <= 1) || 'Must be a number between 0.0 and 1.0.';
  },
  email: (val) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(val.trim()) || 'Enter a valid email address.',
  date: (val) => /^\d{4}-\d{2}-\d{2}$/.test(val) || 'Date must be in YYYY-MM-DD format.',
  float: (val) => !isNaN(parseFloat(val)) || 'Must be a valid number.',
  score: (val) => {
    const n = parseFloat(val);
    return (!isNaN(n) && n >= 0 && n <= 100) || 'Score must be between 0 and 100.';
  },
};

/* ── Validate a single input ────────────────────────────── */
function validateField(input, rules) {
  clearFieldError(input);
  for (const rule of rules) {
    const result = rule(input.value);
    if (result !== true) {
      showFieldError(input, result);
      return false;
    }
  }
  return true;
}

/* ── Wire live validation to an input ──────────────────── */
function attachLiveValidation(input, rules) {
  input.addEventListener('blur', () => validateField(input, rules));
  input.addEventListener('input', () => {
    if (input.classList.contains('invalid')) validateField(input, rules);
  });
}

/* ── User Lookup form (index.html) ─────────────────────── */
function initUserLookup() {
  const form = document.getElementById('user-lookup-form');
  if (!form) return;
  const userIdInput = document.getElementById('user-id');

  attachLiveValidation(userIdInput, [validators.required, validators.positiveInt]);

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const valid = validateField(userIdInput, [validators.required, validators.positiveInt]);
    if (!valid) return;

    const uid = parseInt(userIdInput.value);
    const resultBox = document.getElementById('lookup-result');

    // Fetch from PHP API; fall back to static data if unavailable
    fetch('api/user_lookup.php?id=' + uid)
      .then(r => {
        if (r.status === 404) throw new Error('not_found');
        if (!r.ok) throw new Error('server_error');
        return r.json();
      })
      .then(data => {
        if (data.error) throw new Error(data.error);
        populateLookupResult(uid, data);
        if (resultBox) {
          resultBox.style.display = 'block';
          resultBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        showToast('Loaded profile for User #' + uid, 'success');
      })
      .catch(err => {
        if (err.message === 'not_found') {
          showFieldError(userIdInput, 'No user found with that ID (valid range: 1–60).');
          return;
        }
        // API unavailable — use static fallback for DB users 1–60
        if (uid < 1 || uid > 60) {
          showFieldError(userIdInput, 'No user found with that ID (valid range: 1–60).');
          return;
        }
        populateLookupResult(uid, null);
        if (resultBox) {
          resultBox.style.display = 'block';
          resultBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
        showToast('Loaded profile for User #' + uid + ' (static fallback)', 'info');
      });
  });
}

/* Static fallback data for all 60 users (from load.sql) */
const STATIC_USERS = {
  1:{country:'United States',sub:'free',     score:72.4,prob:0.10,churned:false},
  2:{country:'Canada',       sub:'premium',  score:81.2,prob:0.08,churned:false},
  3:{country:'United Kingdom',sub:'basic',   score:38.5,prob:0.83,churned:true},
  4:{country:'Germany',      sub:'free',     score:44.1,prob:0.31,churned:false},
  5:{country:'France',       sub:'premium',  score:88.7,prob:0.06,churned:false},
  6:{country:'United States',sub:'basic',    score:31.2,prob:0.80,churned:true},
  7:{country:'Australia',    sub:'free',     score:52.3,prob:0.29,churned:false},
  8:{country:'Canada',       sub:'premium',  score:55.1,prob:0.25,churned:false},
  9:{country:'India',        sub:'free',     score:12.3,prob:0.87,churned:true},
  10:{country:'Japan',       sub:'basic',    score:58.9,prob:0.22,churned:false},
  11:{country:'United States',sub:'free',    score:8.1, prob:0.91,churned:true},
  12:{country:'Brazil',      sub:'free',     score:42.0,prob:0.41,churned:false},
  13:{country:'Mexico',      sub:'basic',    score:61.4,prob:0.18,churned:false},
  14:{country:'United Kingdom',sub:'premium',score:69.3,prob:0.15,churned:false},
  15:{country:'Germany',     sub:'free',     score:5.2, prob:0.94,churned:true},
  16:{country:'United States',sub:'basic',   score:57.8,prob:0.28,churned:false},
  17:{country:'Canada',      sub:'free',     score:35.6,prob:0.76,churned:true},
  18:{country:'France',      sub:'premium',  score:71.3,prob:0.13,churned:false},
  19:{country:'Australia',   sub:'basic',    score:28.4,prob:0.69,churned:true},
  20:{country:'India',       sub:'free',     score:8.5, prob:0.85,churned:true},
  21:{country:'United States',sub:'premium', score:92.1,prob:0.03,churned:false},
  22:{country:'Japan',       sub:'basic',    score:30.2,prob:0.71,churned:true},
  23:{country:'Brazil',      sub:'free',     score:4.8, prob:0.93,churned:true},
  24:{country:'United Kingdom',sub:'premium',score:74.5,prob:0.11,churned:false},
  25:{country:'Canada',      sub:'free',     score:16.9,prob:0.80,churned:true},
  26:{country:'United States',sub:'basic',   score:48.2,prob:0.38,churned:false},
  27:{country:'Germany',     sub:'free',     score:13.1,prob:0.76,churned:true},
  28:{country:'Mexico',      sub:'premium',  score:76.8,prob:0.08,churned:false},
  29:{country:'Australia',   sub:'basic',    score:34.7,prob:0.72,churned:true},
  30:{country:'India',       sub:'free',     score:4.2, prob:0.90,churned:true},
  31:{country:'United States',sub:'premium', score:62.3,prob:0.21,churned:false},
  32:{country:'France',      sub:'free',     score:25.6,prob:0.79,churned:true},
  33:{country:'Japan',       sub:'basic',    score:58.4,prob:0.27,churned:false},
  34:{country:'Canada',      sub:'free',     score:7.9, prob:0.85,churned:true},
  35:{country:'United Kingdom',sub:'premium',score:63.1,prob:0.20,churned:false},
  36:{country:'United States',sub:'basic',   score:45.2,prob:null, churned:false},
  37:{country:'Brazil',      sub:'free',     score:4.1, prob:null, churned:true},
  38:{country:'Germany',     sub:'premium',  score:79.6,prob:0.14,churned:false},
  39:{country:'Australia',   sub:'free',     score:15.3,prob:null, churned:true},
  40:{country:'India',       sub:'basic',    score:64.7,prob:null, churned:false},
  41:{country:'United States',sub:'free',    score:6.3, prob:null, churned:true},
  42:{country:'Mexico',      sub:'premium',  score:60.5,prob:0.30,churned:false},
  43:{country:'France',      sub:'basic',    score:32.1,prob:null, churned:true},
  44:{country:'Japan',       sub:'free',     score:14.8,prob:null, churned:true},
  45:{country:'Canada',      sub:'premium',  score:65.4,prob:0.22,churned:false},
  46:{country:'United States',sub:'free',    score:4.5, prob:null, churned:true},
  47:{country:'United Kingdom',sub:'basic',  score:44.2,prob:null, churned:false},
  48:{country:'Brazil',      sub:'free',     score:24.3,prob:null, churned:true},
  49:{country:'Germany',     sub:'premium',  score:62.9,prob:0.28,churned:false},
  50:{country:'Australia',   sub:'free',     score:7.6, prob:null, churned:true},
  51:{country:'United States',sub:'basic',   score:50.1,prob:0.40,churned:false},
  52:{country:'India',       sub:'free',     score:40.8,prob:null, churned:false},
  53:{country:'France',      sub:'premium',  score:20.5,prob:null, churned:true},
  54:{country:'Mexico',      sub:'basic',    score:13.4,prob:null, churned:true},
  55:{country:'Japan',       sub:'free',     score:4.0, prob:null, churned:true},
  56:{country:'United States',sub:'premium', score:63.7,prob:0.19,churned:false},
  57:{country:'Canada',      sub:'free',     score:20.1,prob:null, churned:true},
  58:{country:'United Kingdom',sub:'basic',  score:31.8,prob:0.35,churned:false},
  59:{country:'Brazil',      sub:'free',     score:6.0, prob:null, churned:true},
  60:{country:'Germany',     sub:'premium',  score:70.2,prob:0.16,churned:false},
};

function populateLookupResult(uid, apiData) {
  // Use API data when available, otherwise fall back to STATIC_USERS
  const u = apiData ? {
    country: apiData.country,
    sub:     apiData.subscription_type,
    score:   apiData.engagement_score,
    prob:    apiData.predicted_probability,
    churned: apiData.churned_within_30d,
  } : (STATIC_USERS[uid] || { country: '—', sub: '—', score: null, prob: null, churned: null });

  const el = (id) => document.getElementById(id);
  if (el('res-uid'))     el('res-uid').textContent     = uid;
  if (el('res-country')) el('res-country').textContent = u.country;
  if (el('res-sub'))     el('res-sub').textContent     = u.sub;
  if (el('res-score'))   el('res-score').textContent   = u.score != null ? parseFloat(u.score).toFixed(1) : '—';
  if (el('res-prob'))    el('res-prob').textContent    = u.prob != null ? (u.prob * 100).toFixed(1) + '%' : 'No prediction';
  const label = el('res-churn-label');
  if (label) {
    const isHigh = u.prob != null ? u.prob > 0.5 : u.churned;
    label.textContent = isHigh ? 'HIGH RISK' : 'LOW RISK';
    label.className   = 'badge ' + (isHigh ? 'badge-churned' : 'badge-retained');
  }
}

/* ── Dataset filter form (data_scientist.html) ─────────── */
function initDatasetForm() {
  const form = document.getElementById('dataset-filter-form');
  if (!form) return;
  const startDate = document.getElementById('start-date');
  const endDate   = document.getElementById('end-date');

  if (startDate) attachLiveValidation(startDate, [validators.required, validators.date]);
  if (endDate)   attachLiveValidation(endDate,   [validators.required, validators.date]);

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    let ok = true;
    if (startDate) ok = validateField(startDate, [validators.required, validators.date]) && ok;
    if (endDate)   ok = validateField(endDate,   [validators.required, validators.date]) && ok;
    if (startDate && endDate && startDate.value > endDate.value) {
      showFieldError(endDate, 'End date must be after start date.');
      ok = false;
    }
    if (ok) showToast('Dataset filters applied — 60 rows in ENGAGEMENT_SNAPSHOT', 'success');
  });

  const exportBtn = document.getElementById('export-csv');
  if (exportBtn) {
    exportBtn.addEventListener('click', () => showToast('CSV export initiated (60 rows)', 'info'));
  }
}

/* ── Admin: Insert User form ────────────────────────────── */
function initAdminUserForm() {
  const form = document.getElementById('add-user-form');
  if (!form) return;

  const fields = {
    country:  { el: document.getElementById('new-country'),  rules: [validators.required] },
    device:   { el: document.getElementById('new-device'),   rules: [validators.required] },
    channel:  { el: document.getElementById('new-channel'),  rules: [] },
    sub:      { el: document.getElementById('new-sub'),      rules: [validators.required] },
    signup:   { el: document.getElementById('new-signup'),   rules: [validators.required, validators.date] },
  };

  Object.values(fields).forEach(({ el, rules }) => {
    if (el && rules.length) attachLiveValidation(el, rules);
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    let allOk = true;
    Object.values(fields).forEach(({ el, rules }) => {
      if (el && rules.length) allOk = validateField(el, rules) && allOk;
    });
    // Actual submission is handled by the inline script in admin.html
  });
}

/* ── Admin: Event Log form ──────────────────────────────── */
function initEventForm() {
  const form = document.getElementById('event-log-form');
  if (!form) return;

  const uidEl   = document.getElementById('ev-user-id');
  const tsEl    = document.getElementById('ev-timestamp');
  const valEl   = document.getElementById('ev-value');

  if (uidEl)  attachLiveValidation(uidEl,  [validators.required, validators.positiveInt]);
  if (tsEl)   attachLiveValidation(tsEl,   [validators.required]);
  if (valEl)  attachLiveValidation(valEl,  [validators.float]);

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    let ok = true;
    if (uidEl) ok = validateField(uidEl, [validators.required, validators.positiveInt]) && ok;
    if (tsEl)  ok = validateField(tsEl,  [validators.required]) && ok;
    // Actual submission is handled by the inline script in admin.html
  });
}

/* ── Admin: Engagement Snapshot form ───────────────────── */
function initSnapshotForm() {
  const form = document.getElementById('snapshot-form');
  if (!form) return;

  const fields = {
    uid:     { el: document.getElementById('snap-uid'),      rules: [validators.required, validators.positiveInt] },
    date:    { el: document.getElementById('snap-date'),     rules: [validators.required, validators.date] },
    sess:    { el: document.getElementById('snap-sessions'), rules: [validators.required, validators.nonNegativeInt] },
    avgDur:  { el: document.getElementById('snap-avg-dur'),  rules: [validators.required, validators.float] },
    events:  { el: document.getElementById('snap-events'),   rules: [validators.required, validators.nonNegativeInt] },
    purch:   { el: document.getElementById('snap-purch'),    rules: [validators.required, validators.nonNegativeInt] },
    score:   { el: document.getElementById('snap-score'),    rules: [validators.required, validators.score] },
  };

  Object.values(fields).forEach(({ el, rules }) => {
    if (el) attachLiveValidation(el, rules);
  });

  form.addEventListener('submit', (e) => {
    e.preventDefault();
    let allOk = true;
    Object.values(fields).forEach(({ el, rules }) => {
      if (el) allOk = validateField(el, rules) && allOk;
    });
    // Actual submission is handled by the inline script in admin.html
  });
}

/* ── Threshold slider (dashboard.html) ─────────────────── */
/* Logic moved to dashboard.html inline script to use real DB predicted probabilities. */
function initThresholdSlider() {
  /* No-op: dashboard.html handles threshold slider with actual data from api/dashboard_stats.php */
}

/* ── Initialize on DOM ready ────────────────────────────── */
document.addEventListener('DOMContentLoaded', () => {
  initUserLookup();
  initDatasetForm();
  initAdminUserForm();
  initEventForm();
  initSnapshotForm();
  initThresholdSlider();

  // Animate stat cards in
  document.querySelectorAll('.stat-card, .panel').forEach((el, i) => {
    el.style.opacity = '0';
    el.style.transform = 'translateY(14px)';
    setTimeout(() => {
      el.style.transition = 'opacity 0.35s ease, transform 0.35s ease';
      el.style.opacity = '1';
      el.style.transform = 'translateY(0)';
    }, 80 + i * 40);
  });

  // Bar chart fill animation
  document.querySelectorAll('.bar-fill').forEach(bar => {
    const target = bar.getAttribute('data-width') || bar.style.width;
    bar.style.width = '0%';
    setTimeout(() => { bar.style.width = target; }, 300);
  });
});
