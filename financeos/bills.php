<?php
$pageTitle = 'Bill Reminders';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
  <p style="color:var(--text2);font-size:13px">Stay on top of all your upcoming payments</p>
  <button class="btn btn-primary btn-sm" onclick="openBillModal()">+ Add Bill</button>
</div>

<div id="billsWrap"><div class="loading">⏳ Loading bills…</div></div>

<script>
async function loadBills(){
  const res=await apiGet('get_bills');
  const bills=res.data||[];

  // update sidebar dot
  const overdue=bills.filter(b=>b.status==='overdue').length;
  const d=document.getElementById('billDot');
  if(d) d.style.display=overdue>0?'inline-block':'none';

  if(!bills.length){
    document.getElementById('billsWrap').innerHTML=
      '<div class="empty-state"><div class="icon">◷</div><p>No bills tracked. Click <b>+ Add Bill</b> to start!</p></div>';
    return;
  }

  const groups={overdue:'🔴 Overdue',due:'🟡 Due Soon',upcoming:'🟢 Upcoming',paid:'✅ Paid'};
  const bgMap={overdue:'var(--red-bg)',due:'var(--amber-bg)',upcoming:'var(--green-bg)',paid:'var(--bg4)'};
  const amtMap={overdue:'var(--red)',due:'var(--amber)',upcoming:'var(--green)',paid:'var(--text3)'};

  let html='';
  Object.entries(groups).forEach(([status,label])=>{
    const items=bills.filter(b=>b.status===status);
    if(!items.length) return;
    html+=`<div class="card" style="margin-bottom:16px">
      <div class="card-header"><div class="card-title">${label} (${items.length})</div></div>
      ${items.map(b=>`
        <div class="bill-item">
          <div class="bill-icon" style="background:${bgMap[b.status]}">${b.icon}</div>
          <div class="bill-info">
            <div class="bill-name">${h(b.name)}</div>
            <div class="bill-due">Due: ${b.due_date}</div>
          </div>
          <div class="bill-right">
            <div class="bill-amount" style="color:${amtMap[b.status]}">${fmt(b.amount)}</div>
            ${b.status!=='paid'?`<button class="btn btn-ghost btn-sm" onclick="markPaid(${b.id})">Mark Paid</button>`:''}
            <button class="icon-btn del" onclick="delBill(${b.id})" title="Delete">✕</button>
          </div>
        </div>`).join('')}
    </div>`;
  });
  document.getElementById('billsWrap').innerHTML=html;
}

function openBillModal(){
  const today=new Date().toISOString().split('T')[0];
  openModal(`
    <div class="modal-header">
      <div class="modal-title">Add Bill</div>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-grid">
        <div class="form-row"><label class="form-label">Bill Name</label>
          <input class="form-input" id="blName" placeholder="e.g. Meralco"></div>
        <div class="form-row"><label class="form-label">Icon (emoji)</label>
          <input class="form-input" id="blIcon" placeholder="⚡" maxlength="4"></div>
      </div>
      <div class="form-grid">
        <div class="form-row"><label class="form-label">Amount (₱)</label>
          <input class="form-input" type="number" id="blAmt" placeholder="0.00" step="0.01" min="0"></div>
        <div class="form-row"><label class="form-label">Due Date</label>
          <input class="form-input" type="date" id="blDue" value="${today}"></div>
      </div>
      <div class="form-row"><label class="form-label">Status</label>
        <select class="form-input" id="blStatus">
          <option value="upcoming">Upcoming</option>
          <option value="due">Due Soon</option>
          <option value="overdue">Overdue</option>
        </select></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" id="blSaveBtn" onclick="saveBill()">Add Bill</button>
    </div>`);
}

async function saveBill(){
  const btn=document.getElementById('blSaveBtn');
  btn.disabled=true; btn.textContent='Saving…';
  const r=await api({action:'add_bill',
    name:document.getElementById('blName').value,
    icon:document.getElementById('blIcon').value||'📄',
    amount:document.getElementById('blAmt').value,
    due_date:document.getElementById('blDue').value,
    status:document.getElementById('blStatus').value});
  if(r.success){closeModal();toast('Bill added ✓');loadBills();}
  else{toast(r.message,'danger');btn.disabled=false;btn.textContent='Add Bill';}
}

async function markPaid(id){
  const r=await api({action:'mark_bill_paid',id});
  if(r.success){toast('Marked as paid ✓');loadBills();}
}
async function delBill(id){
  if(!confirm('Delete this bill?')) return;
  const r=await api({action:'delete_bill',id});
  if(r.success){toast('Deleted','danger');loadBills();}
}

function pageInit(){ loadBills(); }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
