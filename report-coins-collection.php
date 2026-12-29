<?php
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Coins Collection Report';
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
.cc-heading{display:flex;align-items:center;gap:12px}.cc-heading img{width:48px;height:48px;object-fit:contain}.cc-heading h1{font-size:24px;margin:0}
.cc-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.cc-filter{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;align-items:end}.cc-filter .field{min-width:0}.cc-filter input{width:100%}
.cc-amount{text-align:right;white-space:nowrap}.cc-note{font-size:12px;color:var(--ui-muted,#64748b);margin:0}.cc-filter img{width:20px;height:20px;object-fit:contain;margin-right:6px;vertical-align:middle}.kpi-icon img{width:30px;height:30px;object-fit:contain}
.cc .kpi-icon.cc-blue{background:linear-gradient(135deg,#60a5fa,#2563eb);color:#fff}.cc .kpi-icon.cc-purple{background:linear-gradient(135deg,#a78bfa,#7c3aed);color:#fff}.cc .kpi-icon.cc-orange{background:linear-gradient(135deg,#fbbf24,#d97706);color:#fff}
@media(max-width:1100px){.cc-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:650px){.cc-grid,.cc-filter{grid-template-columns:1fr}}
</style></head><body><div class="app-shell"><?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content cc">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/datatable.js?v=20261229f"></script><script src="assets/js/global-select.js"></script>
<div class="card mb-3"><div class="card-body"><div class="cc-heading"><img src="assets/img/menu/report-coins-collection.webp" alt=""><h1>Coins Collection Report</h1></div></div></div>
<div id="ccError" class="alert alert-danger" hidden role="alert"></div><div id="ccContent" hidden>
<div class="cc-grid mb-3">
<?php foreach([
 ['payment.webp','green','Coin-denomination Total','kAmount'],
 ['calendar.webp','cc-blue','Collection Dates','kDates'],
 ['credit-payments.webp','cc-purple','Counted Receipts','kCounted'],
 ['document.webp','cc-orange','Unverified Receipts','kMissing']
] as [$image,$color,$label,$id]): ?>
<div class="card kpi-card"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon <?=web_h($color)?>"><img src="assets/img/common/<?=web_h($image)?>" alt=""></span><div><div class="kpi-label"><?=web_h($label)?></div><div class="kpi-value" id="<?=web_h($id)?>">—</div></div></div></div>
<?php endforeach; ?>
</div>
<div class="card mb-3"><div class="card-body"><form id="filters" class="cc-filter">
<div class="field mb-0"><label class="form-label" for="search"><img src="assets/img/common/search.webp" alt="">Search</label><input id="search" type="search" placeholder="Search date or amount..." class="form-control"></div>
<div class="field mb-0"><label class="form-label" for="from"><img src="assets/img/common/calendar.webp" alt="">Start Date</label><input id="from" type="date" required class="form-control"></div>
<div class="field mb-0"><label class="form-label" for="to"><img src="assets/img/common/calendar.webp" alt="">End Date</label><input id="to" type="date" required class="form-control"></div>
</form></div></div>
<div class="card table-card"><div class="card-header"><h2>Daily Coins Collection</h2></div>
<div class="card-body"><p class="cc-note">Recorded ₹1, ₹2, ₹5, ₹10 and ₹20 denominations. The system does not distinguish coins from notes of the same value. Totals exclude unverified receipts.</p><p class="cc-note" id="ccStatus" aria-live="polite"></p></div>
<div class="table-scroll"><table id="ccTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Date</th><th>Amount (₹)</th></tr></thead><tbody></tbody>
<tfoot><tr><th colspan="2">Page Total</th><th class="cc-amount" id="tAmount">—</th></tr></tfoot></table></div></div>
</div></section><?php require __DIR__.'/include/footer.php'; ?></main></div>
<script>
(()=>{'use strict';
 const $=id=>document.getElementById(id),API='api/report-coins-collection.php';
 let table,allowed=[],loaded=false,seq=0;
 const fmt=v=>Number(v).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 function error(e){$('ccError').hidden=false;$('ccError').textContent=e.message||String(e);}
 function summarize(rows){return rows.reduce((s,r)=>{s.amount+=r.amount===null?0:Number(r.amount);s.counted+=Number(r.counted);s.unverified+=Number(r.missing)+Number(r.invalid);return s;},{amount:0,counted:0,unverified:0});}
 function amountLabel(s){return !s.counted&&s.unverified?'Unavailable':('₹ '+fmt(s.amount)+(s.unverified?' *':''));}
 function totals(){
    if(!table)return;
    const rows=table.rows({search:'applied'}).data().toArray(),page=table.rows({page:'current'}).data().toArray(),s=summarize(rows),p=summarize(page);
    $('kAmount').textContent=loaded?amountLabel(s):'—';$('kDates').textContent=loaded?String(rows.length):'—';
    $('kCounted').textContent=loaded?String(s.counted):'—';$('kMissing').textContent=loaded?String(s.unverified):'—';
    $('tAmount').textContent=loaded&&page.length?amountLabel(p):'—';
    AppDataTable.applyExportPermissions(table,loaded?allowed:[]);
 }
 async function load(){
    const token=++seq;loaded=false;allowed=[];table.clear().draw();totals();$('ccError').hidden=true;$('ccStatus').textContent='';
    try{
      const from=$('from').value,to=$('to').value;if(!from||!to||from>to)throw Error('Select a valid date range.');
      AppDataTable.showLoader(table,'Loading…');const p=new URLSearchParams({view:'rows',from,to});
      const {data:d}=await App.api(API+'?'+p);if(token!==seq)return;
      allowed=d.allowed_actions.map(Number);loaded=true;
      const s=summarize(d.rows);
      $('ccStatus').textContent=!d.rows.length?'No recorded cash handovers in this date range.':(s.unverified?s.unverified+' receipt(s) have missing or invalid denomination counts. * indicates a partial total. ':'')+'Cards total all filtered records; footer totals the current page.';
      table.rows.add(d.rows).draw();
    }catch(e){if(token===seq&&!e.silent)error(e);}
    finally{if(token===seq){AppDataTable.hideLoader(table);totals();}}
 }
 const buttons=['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({
    extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:()=>'Coin-denomination Collection Report | ₹1,2,5,10,20 | '+$('from').value+' to '+$('to').value,footer:false,
    exportOptions:{orthogonal:'export',modifier:{search:'applied',page:'all'}},
    action:async function(e,dt,b,c){if(!loaded||!allowed.includes(i+5))return;const token=seq;try{await App.api(API+'?export_action='+(i+5));if(token===seq&&loaded)jQuery.fn.dataTable.ext.buttons[extend].action.call(this,e,dt,b,c);}catch(err){if(!err.silent)error(err);}}
 }));
 document.addEventListener('DOMContentLoaded',()=>{
    if(!App.requireAuth())return;
    try{
      const day=AppRuntime.workingDate(),year=Number(day.slice(0,4)),month=Number(day.slice(5,7));
      $('from').value=String(month<4?year-1:year)+'-04-01';$('to').value=day;
      table=AppDataTable.init('#ccTable',{serverSide:false,appSearch:false,searching:true,pageLength:25,order:[[1,'asc']],buttons,columns:[
        {data:'sl',orderable:false},
        {data:'date',render:(v,t)=>t==='display'||t==='filter'||t==='export'?v.split('-').reverse().join('-'):v},
        {data:'amount',className:'cc-amount',render:(v,t,r)=>{
          if(v===null)return t==='display'||t==='export'||t==='filter'?'Not recorded':null;
          const partial=Number(r.missing)+Number(r.invalid)>0;
          return t==='display'?'₹ '+fmt(v)+(partial?' *':''):t==='export'&&partial?String(v)+' (partial)':Number(v);
        }}
      ]});
      if(!table)throw Error('Shared DataTables library unavailable.');
      jQuery('#ccTable').on('draw.dt',totals);$('ccContent').hidden=false;table.columns.adjust();
      $('filters').onsubmit=e=>e.preventDefault();
      for(const id of ['from','to'])$(id).addEventListener('change',load);
      $('search').addEventListener('input',()=>table.search($('search').value).draw());
      load();
    }catch(e){if(!e.silent)error(e);}
 });
})();
</script><script src="assets/js/appearance.js"></script></body></html>
