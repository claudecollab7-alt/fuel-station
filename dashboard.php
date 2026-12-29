<?php
declare(strict_types=1);
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'Dashboard';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>">
    <title><?php echo web_h($pageTitle); ?> · <?php echo web_h(app_name()); ?></title>
    <?php render_frontend_config_script(); ?>
    <script src="assets/js/runtime.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<style>
#fuelHome{display:grid;gap:16px}#fuelHome[hidden],#legacyDashboard[hidden]{display:none!important}.fh-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}.fh-three{grid-template-columns:repeat(3,minmax(0,1fr))}.fh-four{grid-template-columns:repeat(4,minmax(0,1fr))}.fh-card{padding:18px;min-width:0}.fh-card h2{font-size:1.05rem;margin:0 0 14px}.fh-head,.fh-line,.fh-nav{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}.fh-link{color:inherit;text-decoration:none;display:flex;align-items:center;gap:12px}.fh-link:hover{text-decoration:underline}.fh-link i{width:30px;height:30px}.fh-count{font-size:1.65rem;font-weight:700}.fh-cal{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;text-align:center}.fh-cal button{border:1px solid #94a3b544;border-radius:6px;background:transparent;color:inherit;min-height:38px}.fh-cal button.has{color:#15803d;font-weight:700;background:#16a34a15}.fh-cal button.sel{background:#7c3aed;color:white}.fh-cal button:disabled{opacity:.35}.fh-line{padding:7px 0;border-bottom:1px solid #94a3b533}.fh-tanks{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px}.fh-tank{height:74px;border:3px solid #94a3b8;border-radius:40px;overflow:hidden;position:relative;margin:12px auto;width:85%;display:flex;align-items:center;justify-content:center}.fh-fill{position:absolute;bottom:0;left:0;right:0;background:#0ea5e966}.fh-tank strong{position:relative}.fh-chart{display:flex;align-items:flex-end;gap:8px;min-height:180px;overflow:auto}.fh-group{flex:1;min-width:42px;text-align:center;font-size:11px}.fh-bars{height:155px;display:flex;align-items:flex-end;justify-content:center;gap:3px}.fh-bar{width:18px;max-width:28%;border-radius:4px 4px 0 0}.fh-muted{opacity:.72;font-size:.85rem}.fh-price{display:flex;gap:24px;flex-wrap:wrap}.fh-price strong{color:#15803d}.fh-actions a{justify-content:center;flex-direction:column;text-align:center;min-height:76px}.fh-card input{max-width:160px}.fh-card .btn{white-space:nowrap}@media(max-width:800px){.fh-grid{grid-template-columns:1fr}.fh-three,.fh-four{grid-template-columns:repeat(2,minmax(0,1fr))}.fh-card{padding:12px}} 

</style>
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/include/sidebar.php'; ?>
    <main class="main-stage">
        <?php require __DIR__ . '/include/topbar.php'; ?>
        <section class="page-content">
            <script src="assets/js/toaster.js"></script>
            <script src="assets/js/app.js"></script>
            <script src="assets/js/theme.js"></script>
            <script src="assets/js/layout.js"></script>
            <div id="legacyDashboard">
            <div class="page-head">
                <div>
                    <h1>Dashboard</h1>
                    <p>Business and branch overview · Live system records</p>
                </div>
            </div>
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-3" id="dashboardCards">
                <div class="col"><div class="card h-100"><div class="card-body"><div class="d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="building-2"></i></span><div><div class="kpi-label" id="metricLabel0">BUSINESSES</div><div class="kpi-value" id="metricValue0">—</div></div></div></div></div></div>
                <div class="col"><div class="card h-100"><div class="card-body"><div class="d-flex align-items-center gap-3"><span class="kpi-icon green"><i data-lucide="git-branch"></i></span><div><div class="kpi-label" id="metricLabel1">BRANCHES</div><div class="kpi-value" id="metricValue1">—</div></div></div></div></div></div>
                <div class="col"><div class="card h-100"><div class="card-body"><div class="d-flex align-items-center gap-3"><span class="kpi-icon orange"><i data-lucide="users"></i></span><div><div class="kpi-label" id="metricLabel2">USERS</div><div class="kpi-value" id="metricValue2">—</div></div></div></div></div></div>
                <div class="col"><div class="card h-100"><div class="card-body"><div class="d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="shield-check"></i></span><div><div class="kpi-label" id="metricLabel3">ACTIVE ROLES</div><div class="kpi-value" id="metricValue3">—</div></div></div></div></div></div>
            </div>
            <div class="card table-card">
                <div class="card-header"><h2>Recent Activity</h2></div>
                <div class="table-scroll">
                    <table class="data-table w-100">
                        <thead><tr><th>Date &amp; Time</th><th>User</th><th>Module</th><th>Action</th></tr></thead>
                        <tbody id="recentActivityBody"><tr><td colspan="4" class="text-center text-secondary">Loading live activity...</td></tr></tbody>
                    </table>
                </div>
            </div>
            </div>
            <div id="fuelHome" hidden></div>
        </section>
        <?php require __DIR__ . '/include/footer.php'; ?>
    </main>
</div>
<script src="assets/js/appearance.js"></script>
<script>
window.renderFuelHome=function(home){
'use strict';const root=document.getElementById('fuelHome'),esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c])),money=v=>v==null?'—':'₹ '+Number(v).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2}),num=v=>v==null?'—':Number(v).toLocaleString('en-IN',{maximumFractionDigits:3}),card=(t,b)=>`<div class="card fh-card"><h2>${t}</h2>${b}</div>`,link=(url,icon,label,extra='')=>`<a class="fh-link" href="${url}"><i data-lucide="${icon}"></i><span>${label}${extra}</span></a>`,line=(a,b)=>`<div class="fh-line"><span>${esc(a)}</span><strong>${esc(b)}</strong></div>`,icons=()=>window.lucide?.createIcons();
let date=home.today,month=date.slice(0,7),days=[],generation=0,chartGen=0;const get=async(url,options)=> (await App.api(url,options)).data;
root.innerHTML=`<div class="fh-head"><div><h1>${esc(home.name)}</h1><div class="fh-muted">Fuel station operational dashboard</div></div><input class="form-control" style="width:auto" id="fhDate" type="date" max="${date}" value="${date}"></div>`+card('Latest Fuel Prices',`<div class="fh-price">${home.prices.map(p=>`<span>${esc(p.name)} <strong>${money(p.rate)}</strong><small class="fh-muted"> · ${esc(p.effective_at)}</small></span>`).join('')||'No prices recorded'}</div>`)+`<div class="fh-grid fh-three">${[['employee-list.php','users','Cashier List','cashiers'],['credit-customers.php','contact','Credit Customers','credit'],['loyalty-customers.php','award','Loyalty Customers','loyalty']].map(x=>card('',link(x[0],x[1],x[2],`<div class="fh-count">${num(home.counts[x[3]])}</div>`))).join('')}</div>`+card('Credit Sales Summary',`<div class="fh-grid fh-four fh-actions">${[['credit-slips.php?view=create','file-plus','Add Credit Slips'],['credit-slips.php','files','Credit Slips'],['credit-ledger.php','book-open','Customer Ledger'],['credit-payments.php','wallet','Collect Payment']].map(x=>link(...x)).join('')}</div>`)+card('Cashiers On Duty',home.duties.length?home.duties.map(x=>line(x.name,x.shift_name+' · '+x.business_date)).join(''):'<span class="fh-muted">No ongoing duty found</span>')+`<div class="fh-grid">${card('DSR Calendar','<div class="fh-nav"><button class="btn btn-outline-secondary" id="fhPrev">‹</button><strong id="fhMonth"></strong><button class="btn btn-outline-secondary" id="fhNext">›</button></div><div id="fhCal" class="fh-cal"></div><p class="fh-muted">Green: DSR available · Purple: selected date</p>')}${card('Daily Sales Summary','<div id="fhSummary">Loading…</div><a class="btn btn-primary" id="fhDsr" href="dsr.php">Show DSR</a>')}</div>`+card('Opening Dip Tank Status','<div id="fhDip"></div><div class="fh-tanks" id="fhTanks"></div>')+card('Fuel Station Performance Chart','<div class="fh-nav"><span class="fh-muted">Finalized fuel sales · litres</span><div id="fhPeriods"><button class="btn btn-outline-secondary" data-period="daily">Daily</button> <button class="btn btn-outline-secondary" data-period="weekly">Weekly</button> <button class="btn btn-outline-secondary" data-period="monthly">Monthly</button></div></div><div id="fhChart">Loading…</div>')+`<div class="fh-grid">${card('Fuel Consumption','<div id="fhConsumption">—</div>')}${card('Vehicle Details · credit slips','<div id="fhVehicles">—</div>')}${card('Expenses · Cashier / Office','<div id="fhExpenses">—</div>')}${card('Credit Customers Outstanding','<div id="fhOutstanding">Loading…</div>')}</div>`;
const el=id=>document.getElementById(id),shift=(d,n)=>{const x=new Date(d+'T12:00:00Z');x.setUTCDate(x.getUTCDate()+n);return x.toISOString().slice(0,10)},monthShift=n=>{const x=new Date(month+'-01T12:00:00Z');x.setUTCMonth(x.getUTCMonth()+n);return x.toISOString().slice(0,7)};
function drawCal(){el('fhMonth').textContent=new Date(month+'-01T12:00:00').toLocaleDateString('en-IN',{month:'long',year:'numeric'});const first=new Date(month+'-01T12:00:00Z').getUTCDay(),end=Number(shift(monthShift(1)+'-01',-1).slice(-2));el('fhCal').innerHTML=['Sun','Mon','Tue','Wed','Thu','Fri','Sat'].map(x=>`<small>${x}</small>`).join('')+'<span></span>'.repeat(first)+Array.from({length:end},(_,i)=>{const d=month+'-'+String(i+1).padStart(2,'0');return `<button data-date="${d}" class="${days.some(x=>x.date===d)?'has':''} ${d===date?'sel':''}" ${d>home.today?'disabled':''}>${i+1}</button>`}).join('');el('fhNext').disabled=month>=home.today.slice(0,7);}
async function calendar(){const m=month;try{const r=await get('api/dsr.php?operation=calendar&month='+m);if(m!==month)return;days=r.days||[];drawCal();}catch(e){if(m===month)el('fhCal').textContent='Calendar unavailable';}}
async function select(d){date=d;month=d.slice(0,7);el('fhDate').value=d;el('fhDsr').href='dsr.php?date='+d;calendar();const g=++generation;for(const id of ['fhSummary','fhTanks','fhConsumption','fhVehicles','fhExpenses'])el(id).textContent='Loading…';el('fhDip').textContent='';try{const r=await get('api/dsr.php?date='+d);if(g!==generation)return;const s=r.summary||{},f=r.fuel||[],l=(r.product_sales||[]).find(x=>x.name==='Lubes'),complete=!!r.day_id&&!r.pending_duties&&f.every(x=>x.amount_complete!==false),total=complete?f.reduce((a,x)=>a+Number(x.amount),0)+Number(l?.amount||0):null;el('fhSummary').innerHTML=line('Selected date',d)+line('Opening balance',money(r.opening_cash))+line('Total finalized meter + lubes sales',money(total))+line('Credit sales',money(s.credit_sales))+line('Expenses',money(s.office_expenses==null?null:Number(s.office_expenses)+Number(s.cashier_expenses||0)))+line('Other incomes',money(s.other_income))+line('Purchases',money(s.purchases))+line('Bank deposits','Loading…')+line('Closing balance',money(r.cash_provisional))+f.map(x=>line(x.name,num(x.litres)+' L · '+money(x.amount_complete===false?null:x.amount))).join('')+(l?line('Lubes',money(l.amount)):'')+(!r.day_id?'<p class="fh-muted">DSR not opened.</p>':!complete?'<p class="fh-muted">Pending or incomplete meter readings.</p>':'');get('api/day-book.php?view=deposits&date='+d).then(v=>{if(g===generation){const a=[...el('fhSummary').querySelectorAll('.fh-line')].find(x=>x.firstChild.textContent==='Bank deposits');if(a)a.lastChild.textContent=money(v.deposit_total);}}).catch(()=>{if(g===generation){const a=[...el('fhSummary').querySelectorAll('.fh-line')].find(x=>x.firstChild.textContent==='Bank deposits');if(a)a.lastChild.textContent='—';}});el('fhDip').innerHTML=(r.dip||[]).some(x=>!x.measured)?'<p class="fh-muted">Closing dip not updated for every tank. <a href="dip-reading.php">Update dip</a></p>':'';el('fhTanks').innerHTML=home.tanks.map(t=>{const x=(r.dip||[]).find(z=>z.tank===t.tank_code&&z.fuel===t.fuel)||{},pct=x.opening==null||!Number(t.capacity_litres)?null:100*Number(x.opening)/Number(t.capacity_litres),avail=x.opening==null||x.gun_sales==null?null:Number(x.opening)+Number(x.purchase)-Number(x.gun_sales);return card(esc(t.fuel+' · '+t.tank_code),`<div class="fh-tank"><div class="fh-fill" style="height:${Math.max(0,Math.min(100,pct||0))}%"></div><strong>${pct==null?'Not measured':pct.toFixed(1)+'%'}</strong></div>`+line('Capacity',num(t.capacity_litres)+' L')+line('Opening stock',num(x.opening))+line('Purchase',num(x.purchase))+line('Gun sales',num(x.gun_sales))+line('Estimated available',num(avail))+line('Closing dip litres',num(x.closing)));}).join('')||'No tanks configured';el('fhConsumption').innerHTML=f.map(x=>line(x.name,num(x.litres)+' L')).join('')||'No finalized fuel data';const vehicles=new Set((r.collection_details?.credit||[]).map(x=>String(x.vehicle_no||'').trim().toUpperCase()).filter(Boolean));el('fhVehicles').innerHTML=r.day_id?line('Unique recorded vehicles',num(vehicles.size))+line('Credit slips',num((r.collection_details?.credit||[]).length)):'No DSR data';el('fhExpenses').innerHTML=line('Cashier expenses',money(s.cashier_expenses))+line('Office expenses',money(s.office_expenses));}catch(e){if(g!==generation)return;for(const id of ['fhSummary','fhTanks','fhConsumption','fhVehicles','fhExpenses'])el(id).textContent='Data unavailable or permission denied.';}}
async function chart(period){const g=++chartGen;el('fhChart').textContent='Loading…';el('fhPeriods').querySelectorAll('button').forEach(b=>b.classList.toggle('active',b.dataset.period===period));const from=shift(home.today,period==='daily'?-6:period==='weekly'?-48:-179);try{const r=await get('api/report-fuel-sales.php',{method:'POST',body:{from,to:home.today}});if(g!==chartGen)return;const groups={},names=new Set();for(const row of r.rows||[]){const key=period==='monthly'?row.date.slice(0,7):period==='weekly'?shift(from,Math.floor((Date.parse(row.date)-Date.parse(from))/604800000)*7):row.date;const group=groups[key]??={};for(const [name,v] of Object.entries(row.fuel||{})){names.add(name);group[name]=(group[name]||0)+Number(v.net||0);}}const labels=[...names],colors=['#38a9c5','#65a30d','#e85d55','#8b5cf6','#f59e0b'],max=Math.max(1,...Object.values(groups).flatMap(Object.values));el('fhChart').innerHTML=Object.keys(groups).length?`<div class="fh-chart">${Object.entries(groups).map(([key,v])=>`<div class="fh-group"><div class="fh-bars">${labels.map((n,i)=>`<div class="fh-bar" title="${esc(n)}: ${num(v[n]||0)} L" style="background:${colors[i%colors.length]};height:${Math.max(0,Number(v[n]||0)/max*100)}%"></div>`).join('')}</div>${esc(key)}</div>`).join('')}</div><div class="fh-price">${labels.map((n,i)=>`<span style="color:${colors[i%colors.length]}">● ${esc(n)}</span>`).join('')}</div>`:'No finalized fuel sales in this period.';}catch(e){if(g===chartGen)el('fhChart').textContent='Fuel sales report unavailable or not permitted.';}}
el('fhCal').onclick=e=>{const b=e.target.closest('[data-date]');if(b&&!b.disabled)select(b.dataset.date);};el('fhPrev').onclick=()=>{month=monthShift(-1);calendar();};el('fhNext').onclick=()=>{if(month<home.today.slice(0,7)){month=monthShift(1);calendar();}};el('fhDate').onchange=e=>{if(e.target.value&&e.target.value<=home.today)select(e.target.value);};el('fhPeriods').onclick=e=>{if(e.target.dataset.period)chart(e.target.dataset.period);};get('api/credit-customers.php').then(r=>el('fhOutstanding').innerHTML=line('Total outstanding',money(r.summary?.outstanding))+line('Advance balance',money(r.summary?.advances))).catch(()=>el('fhOutstanding').textContent='Credit ledger unavailable or not permitted.');select(date);chart('daily');icons();
};

</script>
<script>
(function () {
    'use strict';
    function h(value) {
        return String(value === undefined || value === null ? '' : value).replace(/[&<>"']/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];
        });
    }
    function setText(id, value) {
        var e = document.getElementById(id);
        if (e) e.textContent = String(value);
    }
    async function load() {
        try { const home=(await App.api("api/dashboard.php?view=home")).data; if(home.mode==="branch"){ document.getElementById("legacyDashboard").hidden=true; document.getElementById("fuelHome").hidden=false; window.renderFuelHome(home); return; } } catch(error) { App.showError(error,"Unable to load fuel overview."); }
        try {
            var response = await App.api('api/dashboard.php');
            var data = response.data || {};
            var summary = data.summary || {};
            var platform = data.mode === 'platform';
            var columns = platform ? [
                ['BUSINESSES',summary.businesses],['BRANCHES',summary.branches],
                ['USERS',summary.users],['ACTIVE ROLES',summary.roles]
            ] : [
                ['BRANCH USERS',summary.users],['EMPLOYEES',summary.employees],
                ['ACTIVE ROLES',summary.roles],['RECENT ACTIVITY',summary.activity]
            ];
            columns.forEach(function (col,i) {
                setText('metricLabel'+i,col[0]);
                setText('metricValue'+i,Number(col[1]||0).toLocaleString('en-IN'));
            });
            var rows = (data.recent || []).map(function(r) {
                return '<tr><td>'+h(r.created_at)+'</td><td>'+h(r.user_name)+'</td><td>'+h(r.menu_name)+'</td><td>'+h(r.action_name)+'</td></tr>';
            });
            document.getElementById('recentActivityBody').innerHTML = rows.join('') ||
                '<tr><td colspan="4" class="text-center text-secondary">No activity recorded yet.</td></tr>';
            if (window.lucide) window.lucide.createIcons();
        } catch (error) {
            document.getElementById('recentActivityBody').innerHTML =
                '<tr><td colspan="4" class="text-center text-secondary">Unable to load activity.</td></tr>';
            App.showError(error,'Unable to load dashboard.');
        }
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded',load,{once:true});
    else load();
}());
</script>
</body>
</html>
