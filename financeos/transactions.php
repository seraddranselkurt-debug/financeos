<?php
$pageTitle = 'Transactions';
require_once __DIR__ . '/includes/header.php';
?>

<div class="tabs" id="txTabs">
  <div class="tab active" onclick="filterBy('all',this)">All</div>
  <div class="tab" onclick="filterBy('income',this)">Income</div>
  <div class="tab" onclick="filterBy('expense',this)">Expenses</div>
</div>

<div class="card">
  <div class="card-header">
    <div class="card-title">Transactions <span id="txCount" style="color:var(--text3);font-weight:400"></span></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <input class="form-input" id="txSearch" placeholder="Search…"
             style="width:160px;padding:7px 12px;font-size:12px" oninput="loadTx()">
      <input class="form-input" id="txMonth" type="month" value="<?= date('Y-m') ?>"
             style="width:150px;padding:7px 12px;font-size:12px" onchange="loadTx()">
      <button class="btn btn-primary btn-sm" onclick="openAddModal()">+ Add</button>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Description</th><th>Category</th><th>Date</th><th>Tags</th><th>Amount</th><th>Actions</th></tr>
      </thead>
      <tbody id="txBody"><tr><td colspan="6"><div class="loading">Loading…</div></td></tr></tbody>
    </table>
  </div>
</div>

<script>
const CATS = ['Food','Transport','Utilities','Entertainment','Shopping','Health','Salary','Freelance','Bonus','Other'];
let txFilter = 'all';

async function loadTx() {
  const search = document.getElementById('txSearch').value;
  const month  = document.getElementById('txMonth').value;
  const res    = await apiGet('get_transactions',{type:txFilter==='all'?'':txFilter,search,month});
  const rows   = res.data || [];
  document.getElementById('txCount').textContent = `(${rows.length})`;
  const tbody = document.getElementById('txBody');
  if (!rows.length) {
    tbody.innerHTML = '<tr><td colspan="6"><div class="empty-state"><div class="icon">📭</div><p>No transactions found.</p></div></td></tr>';
    return;
  }
  tbody.innerHTML = rows.map(t=>`
    <tr>
      <td class="td-main">${h(t.description)}</td>
      <td><span class="badge ${t.type==='income'?'b-green':'b-amber'}">${h(t.category)}</span></td>
      <td>${t.transaction_date}</td>
      <td style="font-size:11px;color:var(--text3)">${h(t.tags||'—')}</td>
      <td class="${t.type==='income'?'td-income':'td-expense'}">${t.type==='income'?'+':'-'}${fmt(t.amount)}</td>
      <td><div class="action-btns">
        <button class="icon-btn" onclick='editTx(${JSON.stringify(t)})' title="Edit">✎</button>
        <button class="icon-btn del" onclick="deleteTx(${t.id})" title="Delete">✕</button>
      </div></td>
    </tr>`).join('');
}

function filterBy(type,el){
  txFilter=type;
  document.querySelectorAll('#txTabs .tab').forEach(t=>t.classList.remove('active'));
  el.classList.add('active');
  loadTx();
}

async function deleteTx(id){
  if(!confirm('Delete this entry?')) return;
  const r=await api({action:'delete_transaction',id});
  if(r.success){toast('Deleted','danger');loadTx();}
  else toast(r.message,'danger');
}

function editTx(t){
  openModal(`
    <div class="modal-header">
      <div class="modal-title">Edit Transaction</div>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-row"><label class="form-label">Type</label>
        <select class="form-input" id="eType">
          <option value="expense" ${t.type==='expense'?'selected':''}>Expense</option>
          <option value="income"  ${t.type==='income' ?'selected':''}>Income</option>
        </select></div>
      <div class="form-grid">
        <div class="form-row"><label class="form-label">Category</label>
          <select class="form-input" id="eCat">${CATS.map(c=>`<option ${t.category===c?'selected':''}>${c}</option>`).join('')}</select></div>
        <div class="form-row"><label class="form-label">Amount (₱)</label>
          <input class="form-input" type="number" id="eAmt" value="${t.amount}" step="0.01" min="0"></div>
      </div>
      <div class="form-row"><label class="form-label">Description</label>
        <input class="form-input" id="eDesc" value="${h(t.description)}"></div>
      <div class="form-grid">
        <div class="form-row"><label class="form-label">Date</label>
          <input class="form-input" type="date" id="eDate" value="${t.transaction_date}"></div>
        <div class="form-row"><label class="form-label">Tags</label>
          <input class="form-input" id="eTags" value="${h(t.tags||'')}"></div>
      </div>
      <div id="eErr" class="form-error" style="display:none"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" id="eSaveBtn" onclick="saveEdit(${t.id})">Save Changes</button>
    </div>`);
}

async function saveEdit(id){
  const btn=document.getElementById('eSaveBtn');
  btn.disabled=true; btn.textContent='Saving…';
  const r=await api({action:'update_transaction',id,
    type:document.getElementById('eType').value,
    category:document.getElementById('eCat').value,
    amount:document.getElementById('eAmt').value,
    description:document.getElementById('eDesc').value,
    transaction_date:document.getElementById('eDate').value,
    tags:document.getElementById('eTags').value});
  if(r.success){closeModal();toast('Updated ✓');loadTx();}
  else{document.getElementById('eErr').textContent=r.message;document.getElementById('eErr').style.display='block';btn.disabled=false;btn.textContent='Save Changes';}
}

function pageInit(){ loadTx(); }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
