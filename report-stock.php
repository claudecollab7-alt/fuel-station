<?php
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Dutywise Stock Report';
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
.st-heading{display:flex;align-items:center;gap:12px}.st-heading img{width:48px;height:48px;object-fit:contain}.st-heading h1{font-size:24px;margin:0}
.st-grid,.st-filter{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;align-items:end}.st-grid{align-items:stretch}.st-filter .field{min-width:0}.st-filter input,.st-filter select{width:100%}
.st-amount{text-align:right;white-space:nowrap}.st-table th{white-space:nowrap}.st-negative{color:#dc2626;font-weight:600}.st-note{font-size:12px;color:var(--ui-muted,#64748b);margin:0}.st-filter img{width:20px;height:20px;object-fit:contain;margin-right:6px;vertical-align:middle}.kpi-icon img{width:30px;height:30px;object-fit:contain}
.st .kpi-icon.st-blue{background:linear-gradient(135deg,#60a5fa,#2563eb);color:#fff}.st .kpi-icon.st-purple{background:linear-gradient(135deg,#a78bfa,#7c3aed);color:#fff}.st .kpi-icon.st-orange{background:linear-gradient(135deg,#fbbf24,#d97706);color:#fff}
@media(max-width:1100px){.st-grid,.st-filter{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:650px){.st-grid,.st-filter{grid-template-columns:1fr}}
</style></head><body><div class="app-shell"><?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content st">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/datatable.js?v=20261229b"></script><script src="assets/js/global-select.js"></script>
<div class="card mb-3"><div class="card-body"><div class="st-heading"><img src="assets/img/menu/report-stock.webp" alt=""><h1>Dutywise Stock Report</h1></div></div></div>
<div id="stError" class="alert alert-danger" hidden role="alert"></div><div id="stContent" hidden>
<div class="st-grid mb-3">
<?php foreach([
 ['bunk-tanks.webp','green','Filtered Opening (L)','kOpening'],
 ['fuel-purchases.webp','st-blue','Filtered Purchases (L)','kPurchase'],
 ['fuel-pump.webp','st-purple','Filtered Sales (L)','kSales'],
 ['bunk-fuel-types.webp','st-orange','Filtered Closing (L)','kClosing']
] as [$image,$color,$label,$id]): ?>
<div class="card kpi-card"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon <?=web_h($color)?>"><img src="assets/img/common/<?=web_h($image)?>" alt=""></span><div><div class="kpi-label"><?=web_h($label)?></div><div class="kpi-value" id="<?=web_h($id)?>">—</div></div></div></div>
<?php endforeach; ?>
</div>
<div class="card mb-3"><div class="card-body"><form id="filters" class="st-filter">
<div class="field mb-0"><label for="search" class="form-label"><img src="assets/img/common/search.webp" alt="">Search</label><input id="search" type="search" placeholder="Search report..." class="form-control"></div>
<div class="field mb-0"><label for="from" class="form-label"><img src="assets/img/common/calendar.webp" alt="">Start Date</label><input id="from" type="date" required class="form-control"></div>
<div class="field mb-0"><label for="to" class="form-label"><img src="assets/img/common/calendar.webp" alt="">End Date</label><input id="to" type="date" required class="form-control"></div>
<div class="field mb-0"><label for="fuel" class="form-label"><img src="assets/img/common/fuel-pump.webp" alt="">Product</label><select id="fuel" required class="form-select"><option value="">Select fuel</option></select></div>
</form></div></div>
<div class="card table-card"><div class="card-header"><h2 id="tableTitle">Dutywise Stock</h2></div>
<div class="card-body"><p class="st-note">Posted book stock, not measured DIP. Closing = opening + receipts − net sales + adjustments. Only dates with product activity are shown; cards cover all filtered rows and the footer totals the current page. Stock endpoints are shown only for consecutive activity rows.</p><p class="st-note" id="stStatus" aria-live="polite"></p></div>
<div class="table-scroll"><table id="stTable" class="display data-table st-table" style="width:100%"><thead><tr><th>SL No</th><th>Date</th><th>Opening Stock (L)</th><th>Purchase Litres</th><th>Purchase Amount (₹)</th><th>Sales Litres</th><th>Sales Amount (₹)</th><th>Net Adjustments (L)</th><th>Closing Stock (L)</th></tr></thead><tbody></tbody>
<tfoot><tr><th colspan="2">Page Total</th><th id="tOpening">—</th><th id="tPurchase">—</th><th id="tPurchaseAmount">—</th><th id="tSales">—</th><th id="tSalesAmount">—</th><th id="tAdjustment">—</th><th id="tClosing">—</th></tr></tfoot></table></div></div>
</div></section><?php require __DIR__.'/include/footer.php'; ?></main></div>
<script>
(()=>{'use strict';
 const $=id=>document.getElementById(id),API='api/report-stock.php';
 let table,allowed=[],loaded=false,seq=0;
 const fmt=(v,d=3)=>v===null||v===undefined?'—':Number(v).toLocaleString('en-IN',{minimumFractionDigits:d,maximumFractionDigits:d});
 const sum=(rows,k,scale)=>rows.reduce((n,r)=>n+Math.round(Number(r[k])*scale),0)/scale;
 function error(e){$('stError').hidden=false;$('stError').textContent=e.message||String(e);}
 function stockTotals(rows){
    const ordered=rows.slice().sort((a,b)=>a.date.localeCompare(b.date));
    // Non-consecutive activity rows (search or sort) cannot reconcile as a period.
    const contiguous=ordered.length>0&&ordered.every((r,i)=>i===0||Number(r.sl)===Number(ordered[i-1].sl)+1);
    return {tOpening:contiguous?ordered[0].opening:null,tPurchase:sum(ordered,'purchase_litres',1000),tPurchaseAmount:sum(ordered,'purchase_amount',100),tSales:sum(ordered,'sales_litres',1000),tSalesAmount:sum(ordered,'sales_amount',100),tAdjustment:sum(ordered,'adjustment',1000),tClosing:contiguous?ordered[ordered.length-1].closing:null};
 }
 function paint(id,v,show,d=3){
    $(id).textContent=show?fmt(v,d):'—';
    $(id).classList.toggle('st-negative',show&&v!==null&&v!==undefined&&Number(v)<0);
 }
 function totals(){
    if(!table)return;
    const rows=table.rows({search:'applied'}).data().toArray(),page=table.rows({page:'current'}).data().toArray();
    const filtered=stockTotals(rows),current=stockTotals(page);
    for(const [k,v] of Object.entries(current))paint(k,v,loaded&&page.length>0,k.endsWith('Amount')?2:3);
    for(const [id,k] of [['kOpening','tOpening'],['kPurchase','tPurchase'],['kSales','tSales'],['kClosing','tClosing']])paint(id,filtered[k],loaded&&rows.length>0);
    AppDataTable.applyExportPermissions(table,loaded?allowed:[]);
 }
 async function load(){
    const token=++seq;loaded=false;table.clear().draw();totals();$('stError').hidden=true;$('stStatus').textContent='';$('tableTitle').textContent='Dutywise Stock';
    try{
      const from=$('from').value,to=$('to').value,fuel=$('fuel').value;
      if(!from||!to||from>to)throw Error('Select a valid date range.');
      if(!fuel){$('stStatus').textContent='Select a fuel product.';return;}
      AppDataTable.showLoader(table,'Loading…');
      const p=new URLSearchParams({view:'rows',from,to,fuel});const {data:d}=await App.api(API+'?'+p);
      if(token!==seq)return;allowed=d.allowed_actions.map(Number);loaded=true;
      $('tableTitle').textContent='Dutywise Stock – '+d.fuel;
      const notes=[];
      if(d.baseline)notes.push('Opening tank baseline: '+d.baseline+'.');else notes.push('No dated duty or receipt history.');
      if(!d.rows.length)notes.push('No recorded fuel activity in the selected dates.');
      if(d.incomplete_duties)notes.push(d.incomplete_duties+' incomplete/unfinalized duty record(s) through End Date; subsequent balances are provisional and include posted values only.');
      if(d.negative_days)notes.push(d.negative_days+' day(s) have negative posted book stock. Check opening stock, receipts and duty readings.');
      $('stStatus').textContent=notes.join(' ');table.rows.add(d.rows).draw();
    }catch(e){if(token===seq&&!e.silent)error(e);}
    finally{if(token===seq){AppDataTable.hideLoader(table);totals();}}
 }
 const num=(data,d=3)=>({data,className:'st-amount',render:(v,t)=>v===null?(t==='display'?'—':t==='export'?'Unavailable':null):t==='display'?(Number(v)<0?'<span class="st-negative">'+fmt(v,d)+'</span>':fmt(v,d)):Number(v)});
 const buttons=['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({
    extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:()=>$('tableTitle').textContent+' | Posted book stock | '+$('from').value+' to '+$('to').value,footer:false,orientation:'landscape',
    exportOptions:{orthogonal:'export',modifier:{search:'applied',page:'all'}},
    action:async function(e,dt,b,c){if(!loaded||!allowed.includes(i+5))return;const token=seq;try{await App.api(API+'?export_action='+(i+5));if(token===seq&&loaded)jQuery.fn.dataTable.ext.buttons[extend].action.call(this,e,dt,b,c);}catch(err){if(!err.silent)error(err);}}
 }));
 document.addEventListener('DOMContentLoaded',async()=>{
    if(!App.requireAuth())return;
    try{
      const day=AppRuntime.workingDate(),year=Number(day.slice(0,4)),month=Number(day.slice(5,7));
      $('from').value=String(month<4?year-1:year)+'-04-01';$('to').value=day;
      table=AppDataTable.init('#stTable',{serverSide:false,appSearch:false,searching:true,pageLength:25,order:[[1,'asc']],buttons,columns:[
        {data:'sl',orderable:false},
        {data:'date',render:(v,t,r)=>{if(t==='display'||t==='export'||t==='filter'){const date=v.split('-').reverse().join('-');return date+(r.provisional?' *':'');}return v;}},
        num('opening'),num('purchase_litres'),num('purchase_amount',2),num('sales_litres'),num('sales_amount',2),num('adjustment'),num('closing')
      ]});
      if(!table)throw Error('Shared DataTables library unavailable.');
      jQuery('#stTable').on('draw.dt',totals);$('stContent').hidden=false;totals();table.columns.adjust();
      const {data:d}=await App.api(API+'?view=setup');allowed=d.allowed_actions.map(Number);
      for(const fuel of d.fuels){const opt=new Option(fuel.name,String(fuel.id));$('fuel').add(opt);}
      if(d.fuels.length)$('fuel').value=String(d.fuels[0].id);
      $('filters').onsubmit=e=>e.preventDefault();
      for(const id of ['from','to','fuel'])$(id).addEventListener('change',load);
      $('search').addEventListener('input',()=>table.search($('search').value).draw());
      load();
    }catch(e){if(!e.silent)error(e);}
 });
})();
</script><script src="assets/js/appearance.js"></script></body></html>
