<?php
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Fuel Margins Report';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=web_h($pageTitle)?> · <?=web_h(app_name())?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script><script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script><script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script><script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script><script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script><script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script><script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<style>
.fm-heading{display:flex;align-items:center;gap:12px}.fm-heading img{width:48px;height:48px;object-fit:contain}.fm-heading h1{font-size:24px;margin:0}
.fm-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.fm-filter{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:end}
.fm-filter .field{min-width:0}.fm-filter input{width:100%}.fm-amount{text-align:right;white-space:nowrap}.kpi-icon img{width:30px;height:30px;object-fit:contain}
.fm .kpi-icon.fm-blue{background:linear-gradient(135deg,#60a5fa,#2563eb);color:#fff}.fm .kpi-icon.fm-purple{background:linear-gradient(135deg,#a78bfa,#7c3aed);color:#fff}.fm .kpi-icon.fm-orange{background:linear-gradient(135deg,#fbbf24,#d97706);color:#fff}
.fm-filter img{width:20px;height:20px;object-fit:contain;margin-right:6px;vertical-align:middle}.fm-note{font-size:12px;color:var(--ui-muted,#64748b);margin:0}
@media(max-width:1100px){.fm-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:650px){.fm-filter,.fm-grid{grid-template-columns:1fr}}
</style></head><body><div class="app-shell"><?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content fm">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/datatable.js?v=20261229c"></script><script src="assets/js/global-select.js"></script>
<div class="card mb-3"><div class="card-body"><div class="fm-heading"><img src="assets/img/menu/report-fuel-margin.webp" alt=""><h1>Fuel Margins Report</h1></div></div></div>
<div id="fmError" class="alert alert-danger" hidden role="alert"></div>
<div id="fmContent" hidden>
<div class="fm-grid mb-3">
<?php foreach ([
    ['fuel-pump.webp','green','Fuel Types','kTypes'],
    ['bunk-fuel-types.webp','fm-blue','Net Fuel Sales (L)','kLitres'],
    ['payment.webp','fm-purple','Fuel Sales Amount','kSales'],
    ['all-income.webp','fm-orange','Estimated Fuel Margin','kMargin'],
] as [$image,$color,$label,$id]): ?>
<div class="card kpi-card"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon <?=web_h($color)?>"><img src="assets/img/common/<?=web_h($image)?>" alt=""></span><div><div class="kpi-label"><?=web_h($label)?></div><div class="kpi-value" id="<?=web_h($id)?>">—</div></div></div></div>
<?php endforeach; ?>
</div>
<div class="card mb-3"><div class="card-body"><form id="filters" class="fm-filter">
<div class="field mb-0"><label class="form-label" for="search"><img src="assets/img/common/search.webp" alt="">Search</label><input id="search" type="search" placeholder="Search fuel..." class="form-control"></div>
<div class="field mb-0"><label class="form-label" for="from"><img src="assets/img/common/calendar.webp" alt="">Start Date</label><input id="from" type="date" class="form-control" required></div>
<div class="field mb-0"><label class="form-label" for="to"><img src="assets/img/common/calendar.webp" alt="">End Date</label><input id="to" type="date" class="form-control" required></div>
</form></div></div>
<div class="card table-card"><div class="card-header"><h2>Sales</h2></div>
<div class="card-body"><p class="fm-note">Estimated using finalized net litres and the current margin per litre in Margin/Benefit Setup. Historical margin rates are not stored.</p><p class="fm-note" id="fmStatus" aria-live="polite"></p></div>
<div class="table-scroll"><table id="fmTable" class="display data-table" style="width:100%">
<thead><tr><th>SL No</th><th>Fuel</th><th>Net Sales (L)</th><th>Sales Amount (₹)</th><th>Margin / L (₹)</th><th>Estimated Margin (₹)</th></tr></thead><tbody></tbody>
<tfoot><tr><th colspan="2">Total</th><th id="tLitres" class="fm-amount">—</th><th id="tSales" class="fm-amount">—</th><th>—</th><th id="tMargin" class="fm-amount">—</th></tr></tfoot></table></div></div></div></section>
<?php require __DIR__.'/include/footer.php'; ?></main></div>
<script>
(()=>{'use strict';
 const $=id=>document.getElementById(id),API='api/report-fuel-margin.php';
 let table,allowed=[],loaded=false,seq=0;
 const fmt=(v,d=2)=>Number(v).toLocaleString('en-IN',{minimumFractionDigits:d,maximumFractionDigits:d});
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const sum=(rows,key,scale)=>rows.reduce((n,r)=>n+Math.round(Number(r[key])*scale),0)/scale;
 function error(e){$('fmError').hidden=false;$('fmError').textContent=e.message||String(e);}
 function totals(){
    if(!table)return;
    const rows=table.rows({search:'applied'}).data().toArray();
    const qty=sum(rows,'litres',1000),sales=sum(rows,'sales',100),missing=rows.some(r=>r.amount===null);
    const margin=missing?null:sum(rows,'amount',100);
    $('kTypes').textContent=loaded?String(rows.length):'—';
    $('kLitres').textContent=$('tLitres').textContent=loaded?fmt(qty,3):'—';
    $('tSales').textContent=loaded?fmt(sales):'—';$('kSales').textContent=loaded?'₹ '+fmt(sales):'—';
    $('tMargin').textContent=loaded?(margin===null?'Unavailable':fmt(margin)):'—';
    $('kMargin').textContent=loaded?(margin===null?'Unavailable':'₹ '+fmt(margin)):'—';
    AppDataTable.applyExportPermissions(table,loaded?allowed:[]);
 }
 async function load(){
    const token=++seq;loaded=false;allowed=[];$('fmError').hidden=true;$('fmStatus').textContent='';
    table.clear().draw();totals();
    try{
      const from=$('from').value,to=$('to').value;
      if(!from||!to||from>to)throw Error('Select a valid date range.');
      AppDataTable.showLoader(table,'Loading…');
      const {data:d}=await App.api(API,{method:'POST',body:{from,to}});
      if(token!==seq)return;
      allowed=d.allowed_actions.map(Number);loaded=true;
      const notes=[];
      if(d.missing_margins)notes.push(d.missing_margins+' fuel type(s) with sales have no configured margin. Set the rate in Margin/Benefit Setup.');
      if(d.pending_duties)notes.push(d.pending_duties+' unfinalized duty/duties excluded.');
      if(d.margin_updated_at)notes.push('Margin setup last updated: '+d.margin_updated_at);
      $('fmStatus').textContent=notes.join(' ');
      table.rows.add(d.rows).draw();
    }catch(e){if(token===seq&&!e.silent)error(e);}
    finally{if(token===seq){AppDataTable.hideLoader(table);totals();}}
 }
 const numeric=(data,d=2)=>({data,className:'fm-amount',render:(v,t)=>v===null?(t==='display'||t==='export'?'Not configured':null):(t==='display'?fmt(v,d):Number(v))});
 const buttons=['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({
    extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:'Fuel Margins Report - Current-rate estimate',footer:true,orientation:'landscape',
    exportOptions:{orthogonal:'export',modifier:{search:'applied',page:'all'}},
    action:async function(e,dt,b,c){if(!loaded||!allowed.includes(i+5))return;const token=seq;try{
      await App.api(API,{method:'POST',body:{export_action:i+5}});
      if(loaded&&token===seq)jQuery.fn.dataTable.ext.buttons[extend].action.call(this,e,dt,b,c);
    }catch(err){if(!err.silent)error(err);}}
 }));
 document.addEventListener('DOMContentLoaded',()=>{
   if(!App.requireAuth())return;
   try{
      const day=AppRuntime.workingDate(),year=Number(day.slice(0,4)),month=Number(day.slice(5,7));
      $('from').value=String(month<4?year-1:year)+'-04-01';$('to').value=day;
      table=AppDataTable.init('#fmTable',{serverSide:false,appSearch:false,searching:true,pageLength:25,order:[[1,'asc']],buttons,columns:[
        {data:'sl',orderable:false},
        {data:'fuel',render:(v,t)=>t==='display'?esc(v):(t==='export'&&/^[=+@-]/.test(v)?"'"+v:v)},
        numeric('litres',3),numeric('sales'),numeric('rate',4),numeric('amount')
      ]});
      if(!table)throw Error('Shared DataTables library unavailable.');
      jQuery('#fmTable').on('draw.dt',totals);
      $('fmContent').hidden=false;table.columns.adjust();
      $('filters').onsubmit=e=>e.preventDefault();
      for(const id of ['from','to'])$(id).addEventListener('change',load);
      $('search').addEventListener('input',()=>table.search($('search').value).draw());
      load();
   }catch(e){if(!e.silent)error(e);}
 });
})();
</script><script src="assets/js/appearance.js"></script></body></html>
