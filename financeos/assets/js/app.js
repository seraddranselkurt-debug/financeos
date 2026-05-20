// ================================================
//  FinanceOS — assets/js/app.js
//  Shared JavaScript used by ALL pages
// ================================================

const BASE = document.querySelector('meta[name="base-url"]')?.content || '';
const API  = BASE + '/api.php';

// ---- CURRENCY FORMATTER ----
function fmt(n) {
  return '₱' + parseFloat(n || 0).toLocaleString('en-PH', {
    minimumFractionDigits: 2, maximumFractionDigits: 2
  });
}

// ---- HTML ESCAPE ----
function h(str) {
  return String(str || '')
    .replace(/&/g,'&amp;').replace(/</g,'&lt;')
    .replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

// ---- TOAST NOTIFICATION ----
function toast(msg, type = 'success') {
  const el = document.getElementById('toast');
  if (!el) return;
  el.textContent = msg;
  el.className = 'toast toast-' + type + ' show';
  clearTimeout(el._tid);
  el._tid = setTimeout(() => el.classList.remove('show'), 3400);
}

// ---- MODAL ----
function openModal(html) {
  document.getElementById('modalBox').innerHTML = html;
  document.getElementById('modalOverlay').classList.add('open');
}
function closeModal(e) {
  if (!e || e.target === document.getElementById('modalOverlay')) {
    document.getElementById('modalOverlay').classList.remove('open');
  }
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });

// ---- SIDEBAR TOGGLE (mobile) ----
function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
}

// ---- API HELPERS ----
async function api(params) {
  const fd = new FormData();
  Object.entries(params).forEach(([k, v]) => fd.append(k, v));
  const r = await fetch(API, { method: 'POST', body: fd });
  return r.json();
}
async function apiGet(action, params = {}) {
  const qs = new URLSearchParams({ action, ...params }).toString();
  const r  = await fetch(API + '?' + qs);
  return r.json();
}

// ---- CHECK BILL ALERTS (sidebar dot) ----
async function checkBillAlerts() {
  try {
    const res = await apiGet('get_bills');
    const overdue = (res.data || []).filter(b => b.status === 'overdue').length;
    const dot = document.getElementById('billDot');
    if (dot) dot.style.display = overdue > 0 ? 'inline-block' : 'none';
  } catch(e) {}
}

// ================================================
//  ADD ENTRY MODAL  (available on every page)
// ================================================
const CATEGORIES = ['Food','Transport','Utilities','Entertainment',
                    'Shopping','Health','Salary','Freelance','Bonus','Other'];

function openAddModal() {
  const today = new Date().toISOString().split('T')[0];
  openModal(`
    <div class="modal-header">
      <div class="modal-title">Add New Entry</div>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-row">
        <label class="form-label">Type</label>
        <div style="display:flex;gap:8px">
          <button id="btnExp" class="btn btn-primary btn-sm" onclick="setEntryType('expense')">💸 Expense</button>
          <button id="btnInc" class="btn btn-ghost  btn-sm" onclick="setEntryType('income')">💰 Income</button>
        </div>
        <input type="hidden" id="entryType" value="expense">
      </div>
      <div class="form-grid">
        <div class="form-row">
          <label class="form-label">Category</label>
          <select class="form-input" id="aCat">
            ${CATEGORIES.map(c => `<option>${c}</option>`).join('')}
          </select>
        </div>
        <div class="form-row">
          <label class="form-label">Amount (₱)</label>
          <input class="form-input" type="number" id="aAmt"
                 placeholder="0.00" min="0" step="0.01">
        </div>
      </div>
      <div class="form-row">
        <label class="form-label">Description</label>
        <input class="form-input" id="aDesc" placeholder="What was this for?">
      </div>
      <div class="form-grid">
        <div class="form-row">
          <label class="form-label">Date</label>
          <input class="form-input" type="date" id="aDate" value="${today}">
        </div>
        <div class="form-row">
          <label class="form-label">Tags</label>
          <input class="form-input" id="aTags" placeholder="e.g. work, food">
        </div>
      </div>
      <div id="addEntryErr" class="form-error" style="display:none"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" id="addEntryBtn" onclick="saveEntry()">Add Entry</button>
    </div>`);
}

function setEntryType(type) {
  document.getElementById('entryType').value = type;
  document.getElementById('btnExp').className = 'btn btn-sm ' + (type==='expense' ? 'btn-primary':'btn-ghost');
  document.getElementById('btnInc').className = 'btn btn-sm ' + (type==='income'  ? 'btn-primary':'btn-ghost');
}

async function saveEntry() {
  const type = document.getElementById('entryType').value;
  const cat  = document.getElementById('aCat').value;
  const amt  = document.getElementById('aAmt').value;
  const desc = document.getElementById('aDesc').value.trim();
  const date = document.getElementById('aDate').value;
  const tags = document.getElementById('aTags').value.trim();
  const err  = document.getElementById('addEntryErr');

  if (!desc) { err.textContent='Please enter a description.'; err.style.display='block'; return; }
  if (!amt || parseFloat(amt) <= 0) { err.textContent='Please enter a valid amount.'; err.style.display='block'; return; }

  const btn = document.getElementById('addEntryBtn');
  btn.disabled = true; btn.textContent = 'Saving…';

  const r = await api({ action:'add_transaction', type, category:cat,
                         description:desc, amount:amt, transaction_date:date, tags });
  if (r.success) {
    closeModal();
    toast((type === 'income' ? '💰 Income' : '💸 Expense') + ' added ✓');
    if (typeof pageInit === 'function') pageInit(); // refresh current page
  } else {
    err.textContent = r.message || 'Failed to save.';
    err.style.display = 'block';
    btn.disabled = false; btn.textContent = 'Add Entry';
  }
}

// ================================================
//  PRINT MONTHLY RECEIPT
// ================================================
async function printReceipt() {
  const month = new Date().toISOString().slice(0, 7);
  const monthLabel = new Date().toLocaleDateString('en-PH', { month:'long', year:'numeric' });

  const [sumRes, txRes] = await Promise.all([
    apiGet('get_summary',      { month }),
    apiGet('get_transactions', { month })
  ]);

  const txs = txRes.data || [];
  const s   = sumRes;

  const rows = txs.map(t => `
    <div class="print-row">
      <span>${t.transaction_date} — ${h(t.description)}
        <small style="color:#888">(${h(t.category)})</small>
      </span>
      <span style="font-weight:600;color:${t.type==='income'?'#16a34a':'#dc2626'}">
        ${t.type==='income'?'+':'-'}₱${parseFloat(t.amount).toLocaleString('en-PH',{minimumFractionDigits:2})}
      </span>
    </div>`).join('');

  openModal(`
    <div class="modal-header">
      <div class="modal-title">📄 Receipt — ${monthLabel}</div>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body" style="max-height:65vh;overflow-y:auto">
      <div class="print-area" id="printContent">
        <div class="print-logo">Finance<span>OS</span></div>
        <div class="print-meta">
          Period: ${monthLabel}<br>
          Printed: ${new Date().toLocaleString('en-PH')}
        </div>
        <div class="print-section-title">TRANSACTIONS (${txs.length})</div>
        ${rows || '<p style="color:#888;font-size:13px;padding:8px 0">No transactions this month.</p>'}
        <div style="border-top:2px solid #111;margin-top:16px;padding-top:4px">
          <div class="print-total">
            <span>Total Income</span>
            <span style="color:#16a34a">+₱${parseFloat(s.income||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</span>
          </div>
          <div class="print-total">
            <span>Total Expenses</span>
            <span style="color:#dc2626">-₱${parseFloat(s.expense||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</span>
          </div>
          <div class="print-total" style="border-top:1px solid #ccc;margin-top:6px;padding-top:10px;font-size:17px">
            <span>Net Balance</span>
            <span>₱${parseFloat(s.balance||0).toLocaleString('en-PH',{minimumFractionDigits:2})}</span>
          </div>
        </div>
        <div class="print-footer">FinanceOS · Personal Finance Tracker · ${new Date().toLocaleDateString('en-PH')}</div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal()">Close</button>
      <button class="btn btn-primary" onclick="doPrint()">🖨 Print / Save as PDF</button>
    </div>`);
}

function doPrint() {
  const content = document.getElementById('printContent').outerHTML;
  const w = window.open('', '_blank');
  w.document.write(`<!DOCTYPE html><html><head>
    <title>FinanceOS Receipt</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;600&family=Syne:wght@800&display=swap" rel="stylesheet">
    <style>
      body{font-family:'DM Sans',Arial,sans-serif;margin:40px;color:#111;background:#fff}
      .print-logo{font-family:'Syne',sans-serif;font-size:24px;font-weight:800;margin-bottom:6px}
      .print-logo span{color:#7c6fff}
      .print-meta{font-size:12px;color:#555;margin-bottom:20px}
      .print-section-title{font-size:14px;font-weight:700;border-top:2px solid #111;padding-top:14px;margin-bottom:12px}
      .print-row{display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid #eee;font-size:13px;gap:12px}
      .print-row span:first-child{flex:1}
      .print-total{display:flex;justify-content:space-between;padding:10px 0;font-size:15px;font-weight:700}
      .print-footer{font-size:11px;color:#999;text-align:center;margin-top:24px;border-top:1px solid #eee;padding-top:12px}
      @media print{body{margin:20px}}
    </style>
  </head><body>${content}</body></html>`);
  w.document.close();
  w.focus();
  setTimeout(() => w.print(), 500);
}
