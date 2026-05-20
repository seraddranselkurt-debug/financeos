<?php
$pageTitle = 'Monthly Reports';
require_once __DIR__ . '/includes/header.php';
?>

<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px">
  <div style="display:flex;align-items:center;gap:10px">
    <label class="form-label" style="margin:0;white-space:nowrap">Select Month:</label>
    <input class="form-input" type="month" id="repMonth" value="<?= date('Y-m') ?>"
           style="width:160px;padding:8px 12px" onchange="loadReport()">
  </div>
  <button class="btn btn-primary" onclick="printReceipt()">🖨 Print / Save PDF</button>
</div>

<div id="reportContent"><div class="loading">⏳ Loading report…</div></div>

<script>
async function loadReport(){
  const month=document.getElementById('repMonth').value;
  const [s,txRes]=await Promise.all([
    apiGet('get_summary',{month}),
    apiGet('get_transactions',{month})
  ]);
  const txs=txRes.data||[];

  // income sources
  const incMap={};
  txs.filter(t=>t.type==='income').forEach(t=>{
    incMap[t.category]=incMap[t.category]||{total:0,count:0};
    incMap[t.category].total+=parseFloat(t.amount);
    incMap[t.category].count++;
  });

  document.getElementById('reportContent').innerHTML=`
  <div class="stats-grid" style="margin-bottom:24px">
    <div class="stat-card s-green"><div class="stat-label">Total Income</div><div class="stat-value">${fmt(s.income||0)}</div></div>
    <div class="stat-card s-red"><div class="stat-label">Total Expenses</div><div class="stat-value">${fmt(s.expense||0)}</div></div>
    <div class="stat-card"><div class="stat-label">Net Savings</div>
      <div class="stat-value" style="color:${parseFloat(s.balance)>=0?'var(--green)':'var(--red)'}">${fmt(s.balance||0)}</div></div>
    <div class="stat-card s-blue"><div class="stat-label">Transactions</div><div class="stat-value">${s.count||0}</div></div>
  </div>

  <div class="two-col" style="margin-bottom:20px">
    <div class="card">
      <div class="card-header"><div class="card-title">Expense Breakdown</div></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Category</th><th>#</th><th>Amount</th><th>Share</th></tr></thead>
        <tbody>${(s.categories||[]).map(c=>{
          const pct=parseFloat(s.expense)>0?Math.round((parseFloat(c.total)/parseFloat(s.expense))*100):0;
          const cnt=txs.filter(t=>t.category===c.category&&t.type==='expense').length;
          return`<tr><td class="td-main">${c.category}</td><td>${cnt}</td><td class="td-expense">${fmt(c.total)}</td>
          <td><div style="display:flex;align-items:center;gap:6px">
            <div class="progress-bar" style="flex:1"><div class="progress-fill" style="width:${pct}%;background:var(--accent)"></div></div>
            <span style="font-size:11px;min-width:26px">${pct}%</span>
          </div></td></tr>`;
        }).join('')||'<tr><td colspan="4" style="text-align:center;padding:20px;color:var(--text3)">No expenses.</td></tr>'}
        </tbody>
      </table></div>
    </div>
    <div class="card">
      <div class="card-header"><div class="card-title">Income Sources</div></div>
      <div class="table-wrap"><table>
        <thead><tr><th>Category</th><th>#</th><th>Amount</th></tr></thead>
        <tbody>${Object.entries(incMap).sort((a,b)=>b[1].total-a[1].total).map(([cat,v])=>
          `<tr><td class="td-main">${cat}</td><td>${v.count}</td><td class="td-income">${fmt(v.total)}</td></tr>`
        ).join('')||'<tr><td colspan="3" style="text-align:center;padding:20px;color:var(--text3)">No income.</td></tr>'}
        </tbody>
      </table></div>
    </div>
  </div>

  <div class="card">
    <div class="card-header"><div class="card-title">All Transactions</div></div>
    <div class="table-wrap"><table>
      <thead><tr><th>Date</th><th>Description</th><th>Category</th><th>Type</th><th>Amount</th></tr></thead>
      <tbody>${txs.map(t=>`<tr>
        <td>${t.transaction_date}</td>
        <td class="td-main">${h(t.description)}</td>
        <td><span class="badge ${t.type==='income'?'b-green':'b-amber'}">${h(t.category)}</span></td>
        <td><span class="badge ${t.type==='income'?'b-green':'b-red'}">${t.type}</span></td>
        <td class="${t.type==='income'?'td-income':'td-expense'}">${t.type==='income'?'+':'-'}${fmt(t.amount)}</td>
      </tr>`).join('')||'<tr><td colspan="5" style="text-align:center;padding:28px;color:var(--text3)">No transactions.</td></tr>'}
      </tbody>
    </table></div>
  </div>`;
}

function pageInit(){ loadReport(); }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
