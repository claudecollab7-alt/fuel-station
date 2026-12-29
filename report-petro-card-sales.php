<?php
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Petrocard Sales with Txn No Report';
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
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/datatable.js?v=20261229c"></script><script src="assets/js/global-select.js"></script>
<div class="card mb-3"><div class="card-body"><div class="cc-heading"><img src="assets/img/menu/report-petro-card-sales.webp" alt=""><h1>Petrocard Sales with Txn No Report</h1></div></div></div>
<div id="ccError" class="alert alert-danger" hidden role="alert"></div><div id="ccContent" hidden>
<div class="cc-grid mb-3">
<?php foreach([
 ['payment.webp','green','Petrocard Sales Amount','kAmount'],
 ['document.webp','cc-blue','Recorded Charge Slips','kDates'],
 ['credit-payments.webp','cc-purple','Referenced Transactions','kCounted'],
 ['credit-slip.webp','cc-orange','Missing / Batch References','kMissing']
] as [$image,$color,$label,$id]): ?>
<div class="card kpi-card"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon <?=web_h($color)?>"><img src="assets/img/common/<?=web_h($image)?>" alt=""></span><div><div class="kpi-label"><?=web_h($label)?></div><div class="kpi-value" id="<?=web_h($id)?>">—</div></div></div></div>
<?php endforeach; ?>
</div>
<div class="card mb-3"><div class="card-body"><form id="filters" class="cc-filter">
<div class="field mb-0"><label class="form-label" for="search"><img src="assets/img/common/search.webp" alt="">Search</label><input id="search" type="search" placeholder="Search transaction or date..." class="form-control"></div>
<div class="field mb-0"><label class="form-label" for="from"><img src="assets/img/common/calendar.webp" alt="">Start Date</label><input id="from" type="date" required class="form-control"></div>
<div class="field mb-0"><label class="form-label" for="to"><img src="assets/img/common/calendar.webp" alt="">End Date</label><input id="to" type="date" required class="form-control"></div>
</form></div></div>
<div class="card table-card"><div class="card-header"><h2>Petrocard Sales</h2></div>
<div class="card-body"><p class="cc-note">Finalized Petrocard / Drive Track Plus card sales only. Provider totals with multiple slips or missing references are shown without invented transaction numbers.</p><p class="cc-note" id="ccStatus" aria-live="polite"></p></div>
<div class="table-scroll"><table id="ccTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Date</th><th>Transaction No</th><th>Amount (₹)</th></tr></thead><tbody></tbody>
<tfoot><tr><th colspan="3">Page Total</th><th class="cc-amount" id="tAmount">—</th></tr></tfoot></table></div></div>
</div></section><?php require __DIR__.'/include/footer.php'; ?></main></div>
<script>
(()=>{'use strict';
 const $=id=>document.getElementById(id),API='api/report-petro-card-sales.php';
 let table,allowed=[],loaded=false,seq=0;
 const fmt=v=>Number(v).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 function error(e){$('ccError').hidden=false;$('ccError').textContent=e.message||String(e);}
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 function summarize(rows){return rows.reduce((s,r)=>{s.cents+=Math.round(Number(r.amount)*100);s.slips+=Number(r.slips??0);if(r.slips===null)s.unknownSlips++;if(r.ref_status==='referenced')s.referenced++;else s.unreferenced++;return s;},{cents:0,slips:0,unknownSlips:0,referenced:0,unreferenced:0});}
 function totals(){
    if(!table)return;
    const rows=table.rows({search:'applied'}).data().toArray(),page=table.rows({page:'current'}).data().toArray(),s=summarize(rows),p=summarize(page);
    $('kAmount').textContent=loaded?'₹ '+fmt(s.cents/100):'—';
    $('kDates').textContent=loaded?String(s.slips)+(s.unknownSlips?' + unknown':''):'—';
    $('kCounted').textContent=loaded?String(s.referenced):'—';$('kMissing').textContent=loaded?String(s.unreferenced):'—';
    $('tAmount').textContent=loaded?'₹ '+fmt(p.cents/100):'—';
    AppDataTable.applyExportPermissions(table,loaded?allowed:[]);
 }
 async function load(){
    const token=++seq;loaded=false;allowed=[];table.clear().draw();totals();$('ccError').hidden=true;$('ccStatus').textContent='';
    try{
      const from=$('from').value,to=$('to').value;if(!from||!to||from>to)throw Error('Select a valid date range.');
      AppDataTable.showLoader(table,'Loading…');const p=new URLSearchParams({view:'rows',from,to});
      const {data:d}=await App.api(API+'?'+p);if(token!==seq)return;
      allowed=d.allowed_actions.map(Number);loaded=true;
      const notes=[];
      if(!d.provider_count)notes.push('No configured Petrocard / Drive Track Plus provider in this branch.');
      if(!d.rows.length)notes.push('No finalized Petrocard sales in the selected dates.');
      if(d.incomplete_duties||d.unclassified)notes.push('Some finalized card amounts or providers are incomplete; reported Petrocard totals may be partial. Review Duty History.');
      if(d.pending_duties)notes.push(d.pending_duties+' unfinalized duties excluded.');
      notes.push('Cards total all filtered rows; footer totals the current page.');
      $('ccStatus').textContent=notes.join(' ');
      table.rows.add(d.rows).draw();
    }catch(e){if(token===seq&&!e.silent)error(e);}
    finally{if(token===seq){AppDataTable.hideLoader(table);totals();}}
 }
 const buttons=['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({
    extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:()=>'Petrocard Sales with Txn No Report | '+$('from').value+' to '+$('to').value,footer:false,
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
        {data:'reference',render:(v,t,r)=>{
           const label=r.ref_status==='referenced'?v:r.ref_status==='batch'?(v?'Batch reference: '+v:'Not recorded')+' ('+r.slips+' slips)':'Not recorded';
           if(t==='display')return esc(label);
           if(t==='export'&&/^[=+@-]/.test(label))return "'"+label;
           return label;
        }},
        {data:'amount',className:'cc-amount',render:(v,t)=>t==='display'?'₹ '+fmt(v):Number(v)}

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
