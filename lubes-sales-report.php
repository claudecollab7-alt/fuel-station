<?php
require_once __DIR__.'/include/web-config.php';
$pageTitle='Lubes Sales Report';
$headStyles=['https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css','https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts=['https://code.jquery.com/jquery-3.7.1.min.js','https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js','https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js','https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>"><title><?php echo web_h($pageTitle); ?> · <?php echo web_h(app_name()); ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<?php foreach($headStyles as $u): ?><link rel="stylesheet" href="<?php echo web_h($u); ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css"><script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach($headScripts as $u): ?><script src="<?php echo web_h($u); ?>"></script><?php endforeach; ?>
</head><body><div class="app-shell"><?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229c"></script>
<div class="page-head"><div><h1>Lubes Sales Report</h1><p>Date-wise sales, quantities and revenue.</p></div><div class="buttons d-flex flex-wrap gap-2"><a href="lubes-sales.php" class="btn btn-outline-primary"><i data-lucide="arrow-left"></i> Office Sales</a></div></div>
<div id="pageMessage" class="alert alert-warning" hidden role="status"></div><div class="card mb-3"><div class="card-body"><form id="periodForm"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 align-items-end">
<div class="col"><label class="form-label" for="dateFrom">Start Date</label><input id="dateFrom" type="date" required class="form-control" data-working-date-default="month" value="<?php echo web_h(date('Y-m-01')); ?>"></div>
<div class="col"><label class="form-label" for="dateTo">End Date</label><input id="dateTo" type="date" required class="form-control" data-working-date-default="day" value="<?php echo web_h(date('Y-m-d')); ?>"></div>
<div class="col"><label class="form-label" for="textSearch">Search</label><input id="textSearch" type="search" class="form-control" placeholder="Search records..."></div>
<div class="col"><button class="btn btn-primary" type="submit"><i data-lucide="search"></i> Show Report</button></div>
</div></form></div></div>
<div class="row row-cols-2 row-cols-md-3 g-3 mb-3"><div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="indian-rupee"></i></span><div><div class="kpi-label">Sales Amount</div><div class="kpi-value" id="reportSales">₹0.00</div></div></div></div></div><div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon green"><i data-lucide="package-check"></i></span><div><div class="kpi-label">Quantity Sold</div><div class="kpi-value" id="reportQty">0</div></div></div></div></div><div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon orange"><i data-lucide="receipt-text"></i></span><div><div class="kpi-label">Sale Lines</div><div class="kpi-value" id="reportLines">0</div></div></div></div></div></div>
<div class="card table-card"><div class="card-header"><h2>Lubes Sales Report</h2></div><div class="table-scroll"><table id="reportTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Date</th><th>Lube Name</th><th>Qty</th><th>Rate</th><th>Amount</th><th>Sold By</th><th>Mode</th></tr></thead><tbody></tbody></table></div></div>
<script>
let permissions=[];
const E=id=>document.getElementById(id), escapeHtml=v=>window.jQuery('<span>').text(v==null?'':String(v)).html();
const money=v=>'₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
const fmt=v=>Number(v||0).toLocaleString('en-IN',{maximumFractionDigits:3});
const icons=()=>{if(window.lucide)window.lucide.createIcons();};
function toast(msg){if(window.showToast)showToast(msg,{type:'success',duration:3});}
function err(e,msg){if(window.App&&App.showError)App.showError(e,msg);else E('pageMessage').textContent=(e&&e.message)||msg;}
function alertText(text){let n=E('pageMessage');if(n){n.textContent=text||'';n.hidden=!text;}}
const allowed=a=>permissions.map(Number).includes(a);
function exportsCols(cols,title){return ['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title,exportOptions:{columns:cols}}));}
function datatable(id,cols,buttons,title){let t=AppDataTable.init('#'+id,{serverSide:false,searching:true,appSearch:false,autoWidth:false,pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],order:[],buttons:exportsCols(buttons,title),columns:cols});
 if(t&&t._appControls&&t._appControls.searchRow)t._appControls.searchRow.hidden=true;return t;}
const dates=()=>{let from=E('dateFrom').value,to=E('dateTo').value;if(!from||!to||from>to)throw Error('Select a valid date range.');return {from,to};};
function newToken(){return (window.crypto&&crypto.randomUUID)?crypto.randomUUID():('xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx').replace(/[xy]/g,c=>(Math.random()*16|0).toString(16));}
document.addEventListener('DOMContentLoaded',async()=>{if(!window.App||!window.AppDataTable||!AppDataTable.ensureAvailable())return;
 let table=datatable('reportTable',[{data:null,orderable:false,render:(v,t,r,m)=>m.row+m.settings._iDisplayStart+1},{data:'sale_date'},{data:'product_name'},{data:'sold_qty',render:(v,t)=>t==='display'?fmt(v):Number(v)},{data:'selling_rate',render:(v,t)=>t==='display'?money(v):Number(v)},{data:'line_total',render:(v,t)=>t==='display'?money(v):Number(v)},{data:'sold_by'},{data:'payment_mode'}],[1,2,3,4,5,6,7],'Lubes Sales Report');
 async function load(){let d=dates(),r=await App.api('api/lubes-operations.php?view=sales_report&'+new URLSearchParams(d));permissions=(r.data.allowed_actions||[]).map(Number);table.clear().rows.add(r.data.rows||[]).draw();AppDataTable.applyExportPermissions(table,permissions);let s=r.data.summary||{};E('reportSales').textContent=money(s.total);E('reportQty').textContent=fmt(s.qty);E('reportLines').textContent=s.lines||0;if(r.data.details_truncated&&window.showToast)showToast('Only the first 10,000 sale lines are listed. Totals include all sale lines.',{type:'warning',duration:6});icons();}
 E('periodForm').addEventListener('submit',async ev=>{ev.preventDefault();try{await load();}catch(e){err(e,'Cannot load sales report.');}});E('textSearch').addEventListener('input',()=>table.search(E('textSearch').value).draw());try{await load();}catch(e){err(e,'Cannot load sales report.');}
});
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div><script>document.addEventListener('DOMContentLoaded',()=>{if(window.lucide)lucide.createIcons();});</script></body></html>
