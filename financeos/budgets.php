<?php
$pageTitle = 'Budgets';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
  <div style="display:flex;align-items:center;gap:10px">
    <label class="form-label" style="margin:0">Month:</label>
    <input class="form-input" type="month" id="budMonth" value="<?= date('Y-m') ?>"
           style="width:155px;padding:8px 12px" onchange="loadBudgets()">
  </div>
  <button class="btn btn-primary btn-sm" onclick="openBudgetModal()">+ New Budget</button>
</div>

<div id="budgetGrid"><div class="loading">⏳ Loading budgets…</div></div>

<script>
async function loadBudgets(){
  const month=document.getElementById('budMonth').value;
  const res=await apiGet('get_budgets',{month});
  const rows=res.data||[];
  if(!rows.length){
    document.getElementById('budgetGrid').innerHTML=
      '<div class="empty-state"><div class="icon">◎</div><p>No budgets yet. Click <b>+ New Budget</b> to start tracking!</p></div>';
    return;
  }
  document.getElementById('budgetGrid').innerHTML=
    `<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:16px">
    ${rows.map(b=>{
      const pct=Math.min(Math.round((parseFloat(b.spent)/parseFloat(b.monthly_limit))*100),100);
      const color=pct>=90?'var(--red)':pct>=70?'var(--amber)':'var(--green)';
      const status=pct>=100?'⚠ Exceeded!':pct>=70?'⚡ Approaching limit':'✓ On track';
      return`<div class="card">
        <div class="card-header">
          <div><div class="card-title">${h(b.category)}</div>
            <div style="font-size:11px;color:var(--text3);margin-top:2px">${fmt(b.spent)} of ${fmt(b.monthly_limit)}</div>
          </div>
          <div style="display:flex;gap:6px">
            <button class="icon-btn" onclick='openEditBudget(${JSON.stringify(b)})' title="Edit">✎</button>
            <button class="icon-btn del" onclick="delBudget(${b.id})" title="Delete">✕</button>
          </div>
        </div>
        <div class="card-body">
          <div style="display:flex;justify-content:space-between;margin-bottom:8px">
            <span style="font-size:13px;color:var(--text2)">Remaining: ${fmt(parseFloat(b.monthly_limit)-parseFloat(b.spent))}</span>
            <span style="font-size:14px;font-weight:700;color:${color}">${pct}%</span>
          </div>
          <div class="progress-bar" style="height:8px"><div class="progress-fill" style="width:${pct}%;background:${color}"></div></div>
          <div style="font-size:11px;color:var(--text3);margin-top:8px">${status}</div>
        </div>
      </div>`;
    }).join('')}</div>`;
}

const BCATS=['Food','Transport','Utilities','Entertainment','Shopping','Health','Other'];

function openBudgetModal(b=null){
  const month=document.getElementById('budMonth').value;
  openModal(`
    <div class="modal-header">
      <div class="modal-title">${b?'Edit':'New'} Budget</div>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-row"><label class="form-label">Category</label>
        <select class="form-input" id="bCat">${BCATS.map(c=>`<option ${b&&b.category===c?'selected':''}>${c}</option>`).join('')}</select></div>
      <div class="form-row"><label class="form-label">Monthly Limit (₱)</label>
        <input class="form-input" type="number" id="bLimit" value="${b?b.monthly_limit:''}" placeholder="0.00" step="0.01" min="0"></div>
      <input type="hidden" id="bMonth" value="${month}">
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" id="bSaveBtn" onclick="saveBudget(${b?b.id:0})">Save Budget</button>
    </div>`);
}
function openEditBudget(b){ openBudgetModal(b); }

async function saveBudget(id){
  const btn=document.getElementById('bSaveBtn');
  btn.disabled=true; btn.textContent='Saving…';
  const params={category:document.getElementById('bCat').value,
    monthly_limit:document.getElementById('bLimit').value,
    month_year:document.getElementById('bMonth').value};
  const r=await api({action:id?'update_budget':'add_budget',...params,...(id?{id}:{})});
  if(r.success){closeModal();toast('Budget saved ✓');loadBudgets();}
  else{toast(r.message,'danger');btn.disabled=false;btn.textContent='Save Budget';}
}

async function delBudget(id){
  if(!confirm('Delete this budget?')) return;
  const r=await api({action:'delete_budget',id});
  if(r.success){toast('Budget deleted','danger');loadBudgets();}
}

function pageInit(){ loadBudgets(); }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
