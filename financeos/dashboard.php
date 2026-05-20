<?php
// ================================================
//  dashboard.php  —  MAIN APP AFTER LOGIN
// ================================================
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';
?>

<div id="dashContent"><div class="loading">⏳ Loading dashboard…</div></div>

<script>
async function pageInit() {
  const month = new Date().toISOString().slice(0,7);
  const [sumRes, txRes, billRes] = await Promise.all([
    apiGet('get_summary',      { month }),
    apiGet('get_transactions', { month }),
    apiGet('get_bills')
  ]);

  const s   = sumRes;
  const txs = (txRes.data  || []).slice(0,6);
  const overdue = (billRes.data||[]).filter(b=>b.status==='overdue').length;
  if (overdue > 0) {
    const d = document.getElementById('billDot');
    if(d) d.style.display='inline-block';
  }

  const trend  = s.trend || [];
  const maxBar = Math.max(...trend.map(t=>parseFloat(t.amount)),1);
  const savRate = parseFloat(s.income)>0 ? Math.round((parseFloat(s.balance)/parseFloat(s.income))*100) : 0;

  document.getElementById('dashContent').innerHTML = `
  <div class="stats-grid">
    <div class="stat-card s-green">
      <div class="stat-label">💰 Total Income</div>
      <div class="stat-value">${fmt(s.income||0)}</div>
      <div class="stat-sub">This month</div>
    </div>
    <div class="stat-card s-red">
      <div class="stat-label">📤 Total Expenses</div>
      <div class="stat-value">${fmt(s.expense||0)}</div>
      <div class="stat-sub">This month</div>
    </div>
    <div class="stat-card">
      <div class="stat-label">⚖ Net Balance</div>
      <div class="stat-value" style="color:${parseFloat(s.balance)>=0?'var(--green)':'var(--red)'}">${fmt(s.balance||0)}</div>
      <div class="stat-sub">Available</div>
    </div>
    <div class="stat-card s-amber">
      <div class="stat-label">📊 Savings Rate</div>
      <div class="stat-value">${savRate}%</div>
      <div class="stat-sub">Of income</div>
    </div>
  </div>

  <div class="two-col" style="margin-bottom:20px">
    <div class="card">
      <div class="card-header">
        <div class="card-title">Spending Trend</div>
        <span style="font-size:11px;color:var(--text3)">Last 6 months</span>
      </div>
      <div class="card-body">
        <div class="chart-bars">
          ${trend.map((t,i)=>`
            <div class="chart-bar-wrap">
              <div class="chart-bar" style="height:${Math.round((parseFloat(t.amount)/maxBar)*95)+5}px;background:${i===trend.length-1?'var(--accent)':'var(--bg4)'}"></div>
              <div class="chart-label">${t.month}</div>
            </div>`).join('')}
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><div class="card-title">Top Expense Categories</div></div>
      <div class="card-body">
        ${(s.categories||[]).slice(0,4).map(c=>{
          const pct = parseFloat(s.expense)>0 ? Math.round((parseFloat(c.total)/parseFloat(s.expense))*100) : 0;
          return `<div style="margin-bottom:14px">
            <div style="display:flex;justify-content:space-between;margin-bottom:6px">
              <span style="font-size:13px;font-weight:500">${c.category}</span>
              <span style="font-size:13px;color:var(--text2)">${fmt(c.total)}</span>
            </div>
            <div class="progress-bar"><div class="progress-fill" style="width:${pct}%;background:var(--accent)"></div></div>
            <div style="font-size:11px;color:var(--text3);margin-top:3px">${pct}% of expenses</div>
          </div>`;
        }).join('') || '<p style="color:var(--text3);font-size:13px">No expenses this month.</p>'}
      </div>
    </div>
  </div>

  <div class="card">
    <div class="card-header">
      <div class="card-title">Recent Transactions</div>
      <a href="transactions.php" class="btn btn-ghost btn-sm">View All →</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Description</th><th>Category</th><th>Date</th><th>Amount</th></tr></thead>
        <tbody>
          ${txs.length ? txs.map(t=>`<tr>
            <td class="td-main">${h(t.description)}</td>
            <td><span class="badge ${t.type==='income'?'b-green':'b-amber'}">${h(t.category)}</span></td>
            <td>${t.transaction_date}</td>
            <td class="${t.type==='income'?'td-income':'td-expense'}">${t.type==='income'?'+':'-'}${fmt(t.amount)}</td>
          </tr>`).join('') : '<tr><td colspan="4"><div class="empty-state"><div class="icon">📂</div><p>No transactions yet. Click <b>+ Add Entry</b> to start!</p></div></td></tr>'}
        </tbody>
      </table>
    </div>
  </div>`;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
