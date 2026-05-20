<?php
$pageTitle = 'Savings Goals';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px">
  <p style="color:var(--text2);font-size:13px">Track your savings targets and milestones</p>
  <button class="btn btn-primary btn-sm" onclick="openGoalModal()">+ New Goal</button>
</div>

<div id="goalsWrap"><div class="loading">⏳ Loading goals…</div></div>

<script>
const GOAL_COLORS=['#2dd4a0','#4fc3f7','#7c6fff','#f5a623','#ff6b6b'];

async function loadGoals(){
  const res=await apiGet('get_goals');
  const rows=res.data||[];
  if(!rows.length){
    document.getElementById('goalsWrap').innerHTML=
      '<div class="empty-state"><div class="icon">◆</div><p>No goals yet. Click <b>+ New Goal</b> to set your first savings target!</p></div>';
    return;
  }
  document.getElementById('goalsWrap').innerHTML=rows.map(g=>{
    const pct=Math.min(Math.round((parseFloat(g.saved_amount)/parseFloat(g.target_amount))*100),100);
    const rem=parseFloat(g.target_amount)-parseFloat(g.saved_amount);
    return`<div class="goal-card">
      <div class="goal-header">
        <div>
          <div class="goal-name">${h(g.name)}</div>
          <div class="goal-meta">${fmt(g.saved_amount)} saved of ${fmt(g.target_amount)}</div>
        </div>
        <div class="goal-right">
          <div class="goal-pct" style="color:${g.color}">${pct}%</div>
          <button class="icon-btn" onclick="addSavings(${g.id},${g.saved_amount},${g.target_amount})" title="Add savings">+</button>
          <button class="icon-btn del" onclick="delGoal(${g.id})" title="Delete">✕</button>
        </div>
      </div>
      <div class="progress-bar" style="height:10px">
        <div class="progress-fill" style="width:${pct}%;background:${g.color}"></div>
      </div>
      <div style="font-size:12px;color:var(--text3);margin-top:8px;display:flex;justify-content:space-between">
        <span>${pct>=100?'🎉 Goal reached! Congratulations!':'Need '+fmt(rem)+' more'}</span>
        <span>${pct>=100?'✅ Complete':'In progress…'}</span>
      </div>
    </div>`;
  }).join('');
}

function openGoalModal(g=null){
  openModal(`
    <div class="modal-header">
      <div class="modal-title">${g?'Edit':'New'} Savings Goal</div>
      <button class="modal-close" onclick="closeModal()">✕</button>
    </div>
    <div class="modal-body">
      <div class="form-row"><label class="form-label">Goal Name</label>
        <input class="form-input" id="gName" value="${g?h(g.name):''}" placeholder="e.g. Emergency Fund"></div>
      <div class="form-grid">
        <div class="form-row"><label class="form-label">Target Amount (₱)</label>
          <input class="form-input" type="number" id="gTarget" value="${g?g.target_amount:''}" placeholder="0" min="0"></div>
        <div class="form-row"><label class="form-label">Already Saved (₱)</label>
          <input class="form-input" type="number" id="gSaved" value="${g?g.saved_amount:0}" placeholder="0" min="0"></div>
      </div>
      <div class="form-row"><label class="form-label">Color</label>
        <div style="display:flex;gap:8px;margin-top:4px">
          ${GOAL_COLORS.map(c=>`<div onclick="selectColor('${c}')" id="gc_${c.replace('#','')}"
            style="width:28px;height:28px;border-radius:50%;background:${c};cursor:pointer;border:2px solid ${g&&g.color===c?'#fff':'transparent'};transition:border-color .15s"></div>`).join('')}
        </div>
        <input type="hidden" id="gColor" value="${g?g.color:GOAL_COLORS[0]}">
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" id="gSaveBtn" onclick="saveGoal(${g?g.id:0})">${g?'Save Changes':'Create Goal'}</button>
    </div>`);
}

function selectColor(c){
  document.getElementById('gColor').value=c;
  GOAL_COLORS.forEach(x=>{
    const el=document.getElementById('gc_'+x.replace('#',''));
    if(el) el.style.borderColor=x===c?'#fff':'transparent';
  });
}

async function saveGoal(id){
  const btn=document.getElementById('gSaveBtn');
  btn.disabled=true; btn.textContent='Saving…';
  const r=await api({action:id?'update_goal':'add_goal',
    ...(id?{id}:{}),
    name:document.getElementById('gName').value,
    target_amount:document.getElementById('gTarget').value,
    saved_amount:document.getElementById('gSaved').value,
    color:document.getElementById('gColor').value});
  if(r.success){closeModal();toast(id?'Goal updated ✓':'Goal created ✓');loadGoals();}
  else{toast(r.message,'danger');btn.disabled=false;btn.textContent=id?'Save Changes':'Create Goal';}
}

function addSavings(id,current,target){
  openModal(`
    <div class="modal-header"><div class="modal-title">Add to Savings</div>
      <button class="modal-close" onclick="closeModal()">✕</button></div>
    <div class="modal-body">
      <p style="color:var(--text2);font-size:13px;margin-bottom:16px">Current: <strong>${fmt(current)}</strong> / Target: <strong>${fmt(target)}</strong></p>
      <div class="form-row"><label class="form-label">Amount to Add (₱)</label>
        <input class="form-input" type="number" id="addAmt" placeholder="0.00" min="0" step="0.01"></div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeModal()">Cancel</button>
      <button class="btn btn-primary" id="addSavBtn" onclick="doAddSavings(${id},${current},${target})">Add Savings</button>
    </div>`);
}

async function doAddSavings(id,current,target){
  const add=parseFloat(document.getElementById('addAmt').value)||0;
  if(add<=0){toast('Enter a valid amount','danger');return;}
  const newSaved=Math.min(current+add,target);
  const btn=document.getElementById('addSavBtn');
  btn.disabled=true;btn.textContent='Saving…';
  const r=await api({action:'update_goal',id,saved_amount:newSaved,name:'_keep',target_amount:target});
  // We need the name too — refetch
  const goals=await apiGet('get_goals');
  const g=goals.data.find(x=>x.id==id);
  if(g){
    await api({action:'update_goal',id,name:g.name,target_amount:g.target_amount,saved_amount:newSaved,color:g.color});
  }
  closeModal();toast('Savings updated ✓');loadGoals();
}

async function delGoal(id){
  if(!confirm('Delete this goal?')) return;
  const r=await api({action:'delete_goal',id});
  if(r.success){toast('Goal deleted','danger');loadGoals();}
}

function pageInit(){ loadGoals(); }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
