<?php
require_once __DIR__.'/include/web-config.php';
$pageTitle='Lubes Sales From Office';
$headStyles=['https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css','https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts=['https://code.jquery.com/jquery-3.7.1.min.js','https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js','https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js','https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>"><title><?php echo web_h($pageTitle); ?> · <?php echo web_h(app_name()); ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<?php foreach($headStyles as $u): ?><link rel="stylesheet" href="<?php echo web_h($u); ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css"><script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach($headScripts as $u): ?><script src="<?php echo web_h($u); ?>"></script><?php endforeach; ?>
</head><body><div class="app-shell"><?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229b"></script>
<div class="page-head"><div><h1>Lubes Sales From Office</h1><p>Record Bunk/Table stock sales and view sales history.</p></div><div class="buttons d-flex flex-wrap align-items-center gap-2"><a class="btn btn-outline-secondary" href="lubes-inventory.php"><i data-lucide="boxes"></i> Inventory</a><a class="btn btn-outline-primary" href="lubes-sales-report.php"><i data-lucide="chart-column"></i> Sales Report</a></div></div>
<div id="pageMessage" class="alert alert-warning" role="status" hidden></div>
<div class="card mb-3"><div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"><div><h2>Record Office Sales</h2><p class="muted mb-0">Selling Price is GST-inclusive. Sales reduce Table stock only.</p></div><span class="badge" id="saleTotal">₹0.00</span></div><div class="card-body"><form id="saleForm">
<div class="row row-cols-1 row-cols-md-3 g-3 mb-3"><div class="col"><label class="form-label" for="saleDate">Date *</label><input id="saleDate" class="form-control" type="date" required data-working-date-default="day" value="<?php echo web_h(date('Y-m-d')); ?>"></div><div class="col"><label class="form-label" for="productSearch">Search Lube</label><input id="productSearch" class="form-control" type="search" placeholder="Name..."></div><div class="col"><label class="form-label" for="saleNotes">Notes</label><input id="saleNotes" class="form-control" maxlength="255"></div></div>
<div class="table-scroll"><table class="table app-table table-bordered" id="salesEntry"><thead><tr><th>SL No</th><th>Lube Name</th><th>Available Stock in Bunk</th><th>Mode</th><th>Selling Price (MRP)</th><th>Sold Qty From Bunk</th><th>Total Amount</th><th>GST %</th></tr></thead><tbody></tbody></table></div>
<div class="d-flex justify-content-end gap-2 mt-3"><button type="submit" class="btn btn-primary" id="saveSale"><i data-lucide="save"></i> Save Sale</button></div>
</form></div></div>
<div class="card mb-3"><div class="card-body"><form id="periodForm"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 align-items-end">
<div class="col"><label class="form-label" for="dateFrom">Start Date</label><input id="dateFrom" type="date" required class="form-control" data-working-date-default="month" value="<?php echo web_h(date('Y-m-01')); ?>"></div>
<div class="col"><label class="form-label" for="dateTo">End Date</label><input id="dateTo" type="date" required class="form-control" data-working-date-default="day" value="<?php echo web_h(date('Y-m-d')); ?>"></div>
<div class="col"><label class="form-label" for="textSearch">Search</label><input id="textSearch" type="search" class="form-control" placeholder="Search records..."></div>
<div class="col"><button class="btn btn-primary" type="submit"><i data-lucide="search"></i> Show Report</button></div>
</div></form></div></div>
<div class="row row-cols-2 row-cols-md-3 g-3 mb-3"><div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="wallet"></i></span><div><div class="kpi-label">Total Sales</div><div class="kpi-value" id="sumSales">₹0.00</div></div></div></div></div><div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon green"><i data-lucide="package-check"></i></span><div><div class="kpi-label">Sold Quantity</div><div class="kpi-value" id="sumQty">0</div></div></div></div></div><div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon orange"><i data-lucide="receipt-text"></i></span><div><div class="kpi-label">Sales Lines</div><div class="kpi-value" id="sumLines">0</div></div></div></div></div></div>
<div class="card table-card"><div class="card-header"><h2>Office Sales History</h2></div><div class="table-scroll"><table class="display data-table" id="salesHistory" style="width:100%"><thead><tr><th>SL No</th><th>Date</th><th>Sold By</th><th>Lube Name</th><th>MRP</th><th>Qty</th><th>Amount</th><th>Mode</th></tr></thead><tbody></tbody></table></div></div>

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
document.addEventListener('DOMContentLoaded',async()=>{
 if(!window.App||!window.AppDataTable||!AppDataTable.ensureAvailable())return;
 let products=[],history=null,token=newToken();
 const h=()=>icons();
 function drawProducts(){let q=E('productSearch').value.toLowerCase();let list=products.filter(x=>x.name.toLowerCase().includes(q));let tbody=E('salesEntry').tBodies[0];let saved={};tbody.querySelectorAll('tr[data-ref]').forEach(tr=>saved[tr.dataset.ref]={qty:tr.querySelector('.qty').value,rate:tr.querySelector('.rate').value,mode:tr.querySelector('.mode').value});
 // Preserve entered quantities across searches by caching all row values.
 Object.assign(formCache,saved);
 tbody.innerHTML=list.map((p,i)=>{let s=formCache[p.ref]||{};return '<tr data-ref="'+escapeHtml(p.ref)+'"><td>'+(i+1)+'</td><td>'+escapeHtml(p.name)+'</td><td>'+fmt(p.table_stock)+'</td><td><select class="form-select mode"><option>Cash</option><option>UPI</option><option>Card</option><option>Bank</option></select></td><td><input class="form-control rate" type="text" inputmode="decimal" data-validation="number" min="0.01" step="0.01" value="'+escapeHtml(s.rate??p.mrp)+'"></td><td><input class="form-control qty" type="text" inputmode="decimal" data-validation="number" min="0" step="0.001" value="'+escapeHtml(s.qty??'')+'"></td><td class="total">₹0.00</td><td>'+Number(p.gst_rate).toFixed(2)+'%</td></tr>';}).join('');
 tbody.querySelectorAll('tr').forEach(tr=>{let s=formCache[tr.dataset.ref];if(s&&s.mode)tr.querySelector('.mode').value=s.mode;let changed=()=>{formCache[tr.dataset.ref]={qty:tr.querySelector('.qty').value,rate:tr.querySelector('.rate').value,mode:tr.querySelector('.mode').value};calc();};tr.querySelectorAll('input,select').forEach(el=>el.addEventListener('input',changed));});calc();}
 let formCache={};function calc(){let total=0;products.forEach(p=>{let r=formCache[p.ref];if(r)total+=Math.max(0,Number(r.qty)||0)*Math.max(0,Number(r.rate)||0);});E('saleTotal').textContent=money(total);
 E('salesEntry').querySelectorAll('tr[data-ref]').forEach(tr=>{let r=formCache[tr.dataset.ref]||{};tr.querySelector('.total').textContent=money(Number(r.qty||0)*Number(r.rate||0));});}
 function cacheCurrent(){E('salesEntry').querySelectorAll('tr[data-ref]').forEach(tr=>{formCache[tr.dataset.ref]={qty:tr.querySelector('.qty').value,rate:tr.querySelector('.rate').value,mode:tr.querySelector('.mode').value};});}
 history=datatable('salesHistory',[{data:null,orderable:false,render:(v,t,r,m)=>m.row+m.settings._iDisplayStart+1},{data:'sale_date'},{data:'sold_by'},{data:'product_name'},{data:'selling_rate',render:(v,t)=>t==='display'?money(v):Number(v)},{data:'sold_qty',render:(v,t)=>t==='display'?fmt(v):Number(v)},{data:'line_total',render:(v,t)=>t==='display'?money(v):Number(v)},{data:'payment_mode'}],[1,2,3,4,5,6,7],'Lubes Office Sales');
 function setPerm(a){permissions=(a||[]).map(Number);E('saveSale').disabled=!allowed(2);AppDataTable.applyExportPermissions(history,permissions);}
 async function loadProducts(){let r=await App.api('api/lubes-operations.php?view=bootstrap&context=sales');products=r.data.products||[];setPerm(r.data.allowed_actions);drawProducts();}
 async function loadHistory(){let d=dates();let r=await App.api('api/lubes-operations.php?view=sales&'+new URLSearchParams(d));let rows=r.data.rows||[];history.clear().rows.add(rows).draw();let s=r.data.summary||{};E('sumSales').textContent=money(s.total);E('sumQty').textContent=fmt(s.qty);E('sumLines').textContent=s.lines||0;h();}
 E('productSearch').addEventListener('input',drawProducts);
 E('periodForm').addEventListener('submit',async ev=>{ev.preventDefault();try{await loadHistory();}catch(e){err(e,'Cannot load sales.');}});
 E('textSearch').addEventListener('input',()=>history.search(E('textSearch').value).draw());
 E('saleForm').addEventListener('submit',async ev=>{ev.preventDefault();if(!allowed(2))return;cacheCurrent();let selected=products.filter(p=>Number(formCache[p.ref]?.qty)>0).map(p=>({ref:p.ref,qty:formCache[p.ref].qty,rate:formCache[p.ref].rate,payment_mode:formCache[p.ref].mode}));if(!selected.length){alertText('Enter at least one sold quantity.');return;}
 let btn=E('saveSale');btn.disabled=true;try{let result=await App.api('api/lubes-operations.php',{method:'POST',body:{operation:'sale',sale_date:E('saleDate').value,notes:E('saleNotes').value,items:selected,request_token:token}});toast(result.message);token=newToken();formCache={};E('saleNotes').value='';await loadProducts();await loadHistory();alertText('');}catch(e){err(e,'Could not save office sale.');}finally{btn.disabled=!allowed(2);}});
 try{await loadProducts();await loadHistory();}catch(e){err(e,'Unable to load Lubes Sales.');}
});
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div><script>document.addEventListener('DOMContentLoaded',()=>{if(window.lucide)lucide.createIcons();});</script></body></html>
