<?php
$pageTitle = 'Profile';
require_once __DIR__ . '/includes/header.php';
$u = getSessionUser();
?>

<div style="max-width:640px">

  <!-- PHOTO + IDENTITY -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><div class="card-title">Profile Photo &amp; Identity</div></div>
    <div class="card-body" style="display:flex;align-items:center;gap:20px;flex-wrap:wrap">
      <div class="avatar-upload" id="avatarBtn" onclick="document.getElementById('photoInput').click()" title="Click to upload photo">
        <?php if ($u['avatar']): ?>
          <img src="<?= esc(UPLOADS_URL . $u['avatar']) ?>" alt="avatar" id="avatarImg">
        <?php else: ?>
          <span id="avatarIcon">📷</span>
        <?php endif; ?>
      </div>
      <input type="file" id="photoInput" accept="image/*" style="display:none" onchange="uploadPhoto(event)">
      <div>
        <div style="font-size:18px;font-weight:600;margin-bottom:4px" id="profileNameDisplay"><?= esc($u['name']) ?></div>
        <div style="font-size:13px;color:var(--text2);margin-bottom:14px"><?= esc($u['email']) ?></div>
        <div style="display:flex;gap:8px">
          <button class="btn btn-ghost btn-sm" onclick="document.getElementById('photoInput').click()">📁 Upload Photo</button>
          <button class="btn btn-danger btn-sm" onclick="removePhoto()">✕ Remove</button>
        </div>
        <p style="font-size:11px;color:var(--text3);margin-top:8px">JPG, PNG, GIF or WEBP · Max 5 MB</p>
      </div>
    </div>
  </div>

  <!-- PERSONAL INFO -->
  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><div class="card-title">Personal Information</div></div>
    <div class="card-body">
      <div class="form-grid">
        <div class="form-row">
          <label class="form-label">Full Name</label>
          <input class="form-input" id="pName" value="<?= esc($u['name']) ?>" placeholder="Your name">
        </div>
        <div class="form-row">
          <label class="form-label">Currency</label>
          <select class="form-input" id="pCurrency">
            <option value="PHP" selected>PHP (₱)</option>
            <option value="USD">USD ($)</option>
            <option value="EUR">EUR (€)</option>
          </select>
        </div>
      </div>
      <div class="form-row">
        <label class="form-label">Gmail (cannot change)</label>
        <input class="form-input" value="<?= esc($u['email']) ?>" disabled style="opacity:.5">
      </div>
      <div class="form-row">
        <label class="form-label">Monthly Income (₱)</label>
        <input class="form-input" type="number" id="pIncome" placeholder="0.00" step="0.01" min="0">
      </div>
      <div style="display:flex;gap:10px;margin-top:4px">
        <button class="btn btn-primary" id="saveProfileBtn" onclick="saveProfile()">💾 Save Changes</button>
        <button class="btn btn-danger" onclick="doLogout()">🚪 Sign Out</button>
      </div>
    </div>
  </div>

  <!-- ACCOUNT STATS -->
  <div class="card">
    <div class="card-header"><div class="card-title">Account Stats</div></div>
    <div class="card-body">
      <div id="statsGrid"><div class="loading">Loading…</div></div>
    </div>
  </div>

</div>

<script>
// Load current profile data
async function pageInit(){
  const res=await apiGet('get_profile');
  if(res.data){
    const d=res.data;
    document.getElementById('pName').value=d.name||'';
    document.getElementById('pIncome').value=d.monthly_income||0;
    if(d.currency){
      const sel=document.getElementById('pCurrency');
      for(let o of sel.options) if(o.value===d.currency){o.selected=true;break;}
    }
  }

  // Stats
  const [txRes,budRes,goalRes,subRes]=await Promise.all([
    apiGet('get_transactions'),apiGet('get_budgets',{month:new Date().toISOString().slice(0,7)}),
    apiGet('get_goals'),apiGet('get_subscriptions')
  ]);
  document.getElementById('statsGrid').innerHTML=`
    <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:12px">
      <div class="stat-card"><div class="stat-label">Transactions</div><div class="stat-value" style="font-size:22px">${(txRes.data||[]).length}</div></div>
      <div class="stat-card"><div class="stat-label">Budgets</div><div class="stat-value" style="font-size:22px">${(budRes.data||[]).length}</div></div>
      <div class="stat-card"><div class="stat-label">Goals</div><div class="stat-value" style="font-size:22px">${(goalRes.data||[]).length}</div></div>
      <div class="stat-card"><div class="stat-label">Subscriptions</div><div class="stat-value" style="font-size:22px">${(subRes.data||[]).length}</div></div>
    </div>`;
}

async function saveProfile(){
  const btn=document.getElementById('saveProfileBtn');
  btn.disabled=true; btn.textContent='Saving…';
  const r=await api({action:'update_profile',
    name:document.getElementById('pName').value,
    currency:document.getElementById('pCurrency').value,
    monthly_income:document.getElementById('pIncome').value});
  if(r.success){
    toast('Profile saved ✓');
    document.getElementById('profileNameDisplay').textContent=document.getElementById('pName').value;
    document.getElementById('sidebarName').textContent=document.getElementById('pName').value;
  } else toast(r.message,'danger');
  btn.disabled=false; btn.textContent='💾 Save Changes';
}

async function uploadPhoto(e){
  const file=e.target.files[0]; if(!file) return;
  const fd=new FormData();
  fd.append('action','upload_avatar');
  fd.append('avatar',file);
  const res=await fetch('<?= BASE_URL ?>/api.php',{method:'POST',body:fd});
  const r=await res.json();
  if(r.success){
    // Update all avatar images on page
    const ts='?t='+Date.now();
    document.getElementById('avatarBtn').innerHTML=`<img src="${r.avatar_url+ts}" id="avatarImg">`;
    const sa=document.getElementById('sidebarAvatar');
    if(sa) sa.innerHTML=`<img src="${r.avatar_url+ts}">`;
    toast('Photo updated ✓');
  } else toast(r.message,'danger');
}

async function removePhoto(){
  if(!confirm('Remove profile photo?')) return;
  const r=await api({action:'remove_avatar'});
  if(r.success){
    document.getElementById('avatarBtn').innerHTML='<span id="avatarIcon">📷</span>';
    const sa=document.getElementById('sidebarAvatar');
    if(sa) sa.textContent=document.getElementById('pName').value[0].toUpperCase();
    toast('Photo removed');
  }
}

async function doLogout(){
  if(!confirm('Sign out of FinanceOS?')) return;
  await api({action:'logout'});
  window.location.href='<?= BASE_URL ?>/index.php';
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
