<?php
$pageTitle = 'AI Analysis';
require_once __DIR__ . '/includes/header.php';
?>

<div style="margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
  <p style="color:var(--text2);font-size:13px">Smart insights powered by your real financial data</p>
  <div style="display:flex;align-items:center;gap:10px">
    <label class="form-label" style="margin:0">Month:</label>
    <input class="form-input" type="month" id="aiMonth" value="<?= date('Y-m') ?>"
           style="width:155px;padding:8px 12px" onchange="runAnalysis()">
    <button class="btn btn-primary btn-sm" onclick="runAnalysis()">🔄 Refresh</button>
  </div>
</div>

<div class="ai-block" id="aiLoading">
  <div class="ai-tag">✦ AI Finance Assistant</div>
  <div class="ai-text">Analyzing your spending patterns…
    <span class="typing-dots"><span></span><span></span><span></span></span>
  </div>
</div>

<div id="aiResults"></div>

<script>
async function runAnalysis(){
  document.getElementById('aiLoading').style.display='block';
  document.getElementById('aiResults').innerHTML='';

  const month=document.getElementById('aiMonth').value;
  const [s,goalsRes,subRes,billRes]=await Promise.all([
    apiGet('get_summary',{month}),
    apiGet('get_goals'),
    apiGet('get_subscriptions'),
    apiGet('get_bills')
  ]);

  const income=parseFloat(s.income||0);
  const expense=parseFloat(s.expense||0);
  const balance=parseFloat(s.balance||0);
  const savRate=income>0?Math.round((balance/income)*100):0;
  const cats=s.categories||[];
  const topCat=cats[0];
  const goals=goalsRes.data||[];
  const subs=subRes.data||[];
  const bills=billRes.data||[];
  const overdue=bills.filter(b=>b.status==='overdue');
  const monthlySubCost=subs.filter(s=>s.cycle==='Monthly').reduce((a,s)=>a+parseFloat(s.amount),0);
  const bestGoal=goals.sort((a,b)=>(parseFloat(b.saved_amount)/parseFloat(b.target_amount))-(parseFloat(a.saved_amount)/parseFloat(a.target_amount)))[0];

  const insights=[
    {
      icon:'📊',tag:'Spending Overview',
      text:`You earned <strong>${fmt(income)}</strong> and spent <strong>${fmt(expense)}</strong> this month, leaving a net balance of <strong style="color:${balance>=0?'var(--green)':'var(--red)'}">${fmt(balance)}</strong>. Your savings rate is <strong>${savRate}%</strong> — ${savRate>=20?'🎉 excellent! You\'re beating the recommended 20% benchmark.':savRate>=10?'⚡ decent, but try to reach 20% for stronger financial health.':'⚠️ consider reducing expenses to improve your savings rate.'}`
    },
    {
      icon:'🔍',tag:'Top Spending Category',
      text: topCat
        ? `Your biggest expense is <strong>${topCat.category}</strong> at <strong>${fmt(topCat.total)}</strong> (${expense>0?Math.round((parseFloat(topCat.total)/expense)*100):0}% of total expenses). ${parseFloat(topCat.total)>income*0.3?'⚠️ This is over 30% of your income — consider if this is an area you can cut back.':'✅ This looks within reasonable limits for your income.'}`
        : 'No expense data found for this month.'
    },
    {
      icon:'💡',tag:'Subscription Audit',
      text:`You're spending <strong>${fmt(monthlySubCost)}/month</strong> on ${subs.length} subscription${subs.length!==1?'s':''}, totaling <strong>${fmt(monthlySubCost*12)}/year</strong>. ${monthlySubCost>income*0.1?'⚠️ Subscriptions exceed 10% of your income. Review which ones you actually use.':'✅ Subscription spending looks manageable.'} ${subs.length>5?'Consider consolidating or cancelling underused services.':''}`
    },
    {
      icon:'🎯',tag:'Goal Progress',
      text: goals.length
        ? `You have <strong>${goals.length} active savings goal${goals.length!==1?'s':''}</strong>. ${bestGoal?`Your most progressed goal is <strong>${h(bestGoal.name)}</strong> at <strong>${Math.round((parseFloat(bestGoal.saved_amount)/parseFloat(bestGoal.target_amount))*100)}%</strong> complete. `:''} ${balance>0?`Consider allocating part of this month's savings (${fmt(balance)}) toward your goals.`:'Focus on reducing expenses to free up money for goals.'}`
        : 'No savings goals set. Create one to start tracking!'
    },
    {
      icon:'⚠️',tag:'Bill Alerts',
      text: overdue.length
        ? `You have <strong style="color:var(--red)">${overdue.length} overdue bill${overdue.length!==1?'s':''}</strong> totaling <strong style="color:var(--red)">${fmt(overdue.reduce((a,b)=>a+parseFloat(b.amount),0))}</strong>. Pay these immediately to avoid penalties and fees! Overdue: ${overdue.map(b=>b.name).join(', ')}.`
        : `✅ Great job! You have no overdue bills this month. ${bills.filter(b=>b.status==='due').length>0?`You have ${bills.filter(b=>b.status==='due').length} bill(s) due soon — stay on top of them!`:''}`
    },
    {
      icon:'💰',tag:'Recommendation',
      text: savRate>=20
        ? `You're doing great! With a ${savRate}% savings rate, consider investing the surplus in a high-yield savings account or index funds for long-term wealth building.`
        : income>0
          ? `To reach a 20% savings rate, aim to save at least <strong>${fmt(income*0.2)}</strong> per month. ${expense>income*0.8?'Start by reducing discretionary spending in your top expense categories.':'You\'re close — small adjustments can make a big difference.'}`
          : 'Record your income transactions to get personalized recommendations.'
    }
  ];

  document.getElementById('aiLoading').style.display='none';
  document.getElementById('aiResults').innerHTML=insights.map(i=>`
    <div class="ai-block" style="margin-bottom:14px">
      <div class="ai-tag">${i.icon} ${i.tag}</div>
      <div class="ai-text">${i.text}</div>
    </div>`).join('');
}

function pageInit(){ runAnalysis(); }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
