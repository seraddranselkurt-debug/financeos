<?php
$pageTitle = 'Subscriptions';
require_once __DIR__ . '/includes/header.php';
?>

<div id="subStats" style="margin-bottom:20px"></div>

<div class="card">
  <div class="card-header">
    <div class="card-title">Active Subscriptions</div>
    <button class="btn btn-primary btn-sm" onclick="openSubModal()">+ Add Subscription</button>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Service</th><th>Category</th><th>Billing</th><th>Next Date</th><th>Amount</th><th>Actions</th></tr>
      </thead>
      <tbody id="subBody"><tr><td colspan="6"><div class="loading">Loading…</div></td></tr></tbody>
    </table>
  </div>
</div>

<script>
async function loadSubs(){
  const res=await apiGet('get_subscriptions');
  const rows=res.data||[];

  const monthly=rows.filter(s=>s.cycle==='Monthly').reduce((a,s)=>a+parseFloat(s.amount),0);
  const yearly=rows.filter(s=>s.cycle==='Yearly').reduce((a,s)=>a+parseFloat(s.amount),0);

  document.getElementById('subStats').innerHTML=`
    <div class="stats-grid" style="grid-template-columns:repeat(3,1fr)">
      <div class="stat-card s-accent"><div class="stat-label">Monthly Cost</div><div class="stat-value">${fmt(monthly)}</div><div class="stat-sub">per month</div></div>
      <div class="stat-card s-amber"><div class="stat-label">Annual Cost</div><div class="stat-value">${fmt(monthly*12+yearly)}</div><div class="stat-sub">per year</div></div>
      <div class="stat-card"><div class="stat-label">Active Subs</div><div class="stat-value">${rows.length}</div><div class="stat-sub">total</div></div>
    </div>`;

  if(!rows.length){
    document.getElementById('subBody').innerHTML='<tr><td colspan="6"><div class="empty-state"><div class="icon">↻</div><p>No subscriptions tracked yet.</p></div></td></tr>';
    return;
  }
  document.getElementById('subBody').innerHTML=rows.map(s=>`
    <tr>
      <td class="td-main">${h(s.name)}</td>
      <td><span class="badge b-blue">${h(s.category)}</span></td>
      <td>${s.cycle}</td>
      <td style="color:var(--text2)">${s.next_billing}</td>
      <td style="color:var(--accent);font-weight:600">${fmt(s.amount)}</td>
      <td><div class="action-btns">
        <button class="icon-btn del" onclick="delSub(${s.id})" title="Remove">✕</button>
      </div></td>
    </tr>`).join('');
}

function openSubModal(){
  const today=new Date().toISOString().split('T')[0];
  openModal(`
    <div class="modal-header">
      <div class="modal-title">Add Subscription</div>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-row"><label class="form-label">Service Name</label>
        <input class="form-input" id="sName" placeholder="e.g. Netflix"></div>
      <div class="form-grid">
        <div class="form-row"><label class="form-label">Amount (₱)</label>
          <input class="form-input" type="number" id="sAmt" placeholder="0.00" step="0.01" min="0"></div>
        <div class="form-row"><label class="form-label">Billing Cycle</label>
          <select class="form-input" id="sCycle">
            <option>Monthly</option><option>Yearly</option><option>Weekly</option>
          </select></div>
      </div>
      <div class="form-grid">
        <div class="form-row"><label class="form-label">Category</label>
          <select class="form-input" id="sCat">
            <option>Entertainment</option><option>Productivity</option>
            <option>Health</option><option>Storage</option><option>Design</option><option>Other</option>
          </select></div>
        <div class="form-row"><label class="form-label">Next Billing Date</label>
          <input class="form-input" type="date" id="sNext" value="${today}"></div>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" id="sSaveBtn" onclick="saveSub()">Add Subscription</button>
    </div>`);
}

async function saveSub(){
  const btn=document.getElementById('sSaveBtn');
  btn.disabled=true; btn.textContent='Saving…';
  const r=await api({action:'add_subscription',
    name:document.getElementById('sName').value,
    amount:document.getElementById('sAmt').value,
    cycle:document.getElementById('sCycle').value,
    category:document.getElementById('sCat').value,
    next_billing:document.getElementById('sNext').value});
  if(r.success){closeModal();toast('Subscription added ✓');loadSubs();}
  else{toast(r.message,'danger');btn.disabled=false;btn.textContent='Add Subscription';}
}

async function delSub(id){
  if(!confirm('Remove this subscription?')) return;
  const r=await api({action:'delete_subscription',id});
  if(r.success){toast('Removed','danger');loadSubs();}
}

function pageInit(){ loadSubs(); }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
