<?php
/** Credits Sales > Invoice Bills | single page, modal and API workflow; no extra CSS/JS files. */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
// Reuse the same colorful illustrations as My Credit Customers.
const CREDIT_INVOICES_COMMON_ICON_PATH = 'assets/img/common/';
function credit_invoices_ui_icon(string $name): string
{
    static $icons = [
        'customer' => 'customer.webp',
        'customers' => 'customer-group.webp',
        'calendar' => 'calendar.webp',
        'slip' => 'credit-slip.webp',
        'ledger' => 'ledger.webp',
        'payment' => 'payment.webp',
        'search' => 'search.webp',
        'document' => 'document.webp',
    ];
    return CREDIT_INVOICES_COMMON_ICON_PATH . ($icons[$name] ?? $icons['document']);
}
$pageView=strtolower(trim((string)($_GET['view']??'list')));
if(!in_array($pageView,['list','create','bill','letters','letter'],true))$pageView='list';
$pageTitle=match($pageView){'create'=>'Generate Credit Bill','bill'=>'Credit Bill Details','letters'=>'Covering Letters','letter'=>'Covering Letter Details',default=>'Invoice Bills'};
$initialRef=substr(trim((string)($_GET['ref']??'')),0,400);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
</head><body><div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage">
<?php require __DIR__.'/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229d"></script>
<div class="page-head d-flex flex-wrap justify-content-between align-items-center gap-3">
 <div><h1 class="ui-visual-heading"><img src="<?= web_h(credit_invoices_ui_icon('document')) ?>" alt="" aria-hidden="true"><span><?= web_h($pageTitle) ?></span></h1></div>
 <div class="d-flex gap-2 flex-wrap justify-content-end ms-auto ui-visual-actions">
  <a href="credit-invoices.php" class="btn btn-outline-secondary ui-visual-button"><img src="<?= web_h(credit_invoices_ui_icon('ledger')) ?>" alt="" aria-hidden="true"> Invoice Bills</a>
  <a href="credit-invoices.php?view=letters" class="btn btn-secondary ui-visual-button"><img src="<?= web_h(credit_invoices_ui_icon('document')) ?>" alt="" aria-hidden="true"> Covering Letters</a>
  <a href="credit-invoices.php?view=create" class="btn btn-primary ui-visual-button"><img src="<?= web_h(credit_invoices_ui_icon('slip')) ?>" alt="" aria-hidden="true"> Generate Credit Bill</a>
 </div>
</div>
<div id="ciError" class="alert alert-danger" role="alert" hidden></div>
<div id="ciSuccess" class="alert alert-success" role="status" hidden></div>

<?php if($pageView==='list'): ?>
<div class="card mb-3"><div class="card-body"><div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
 <div class="ui-visual-heading"><img src="<?= web_h(credit_invoices_ui_icon('document')) ?>" alt="" aria-hidden="true"><div><div class="kpi-label">All Pending Bills</div><div class="kpi-value" id="ciPendingTotal">₹0.00</div></div></div>
 <div class="d-flex flex-wrap gap-2"><span class="badge bg-warning text-dark" id="ciPendingCount">0 Pending</span><span class="badge bg-success" id="ciPaidCount">0 Paid</span></div>
 </div></div></div>
<div class="card mb-3"><div class="card-body"><form id="ciListFilter" class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 align-items-end">
 <div class="col"><label class="form-label" for="ciFrom">Start Date *</label><div class="ui-visual-control"><img src="<?= web_h(credit_invoices_ui_icon('calendar')) ?>" alt="" aria-hidden="true"><input id="ciFrom" type="date" class="form-control" required></div></div>
 <div class="col"><label class="form-label" for="ciTo">End Date *</label><div class="ui-visual-control"><img src="<?= web_h(credit_invoices_ui_icon('calendar')) ?>" alt="" aria-hidden="true"><input id="ciTo" type="date" class="form-control" required></div></div>
 <div class="col"><label class="form-label" for="ciCustomer">Customer Name</label><div class="ui-visual-control"><img src="<?= web_h(credit_invoices_ui_icon('customers')) ?>" alt="" aria-hidden="true"><select id="ciCustomer" class="form-select"></select></div></div>
 <div class="col"><label class="form-label" for="ciBillType">Bill Type</label><div class="ui-visual-control"><img src="<?= web_h(credit_invoices_ui_icon('document')) ?>" alt="" aria-hidden="true"><select id="ciBillType" class="form-select"><option value="pending">Pending</option><option value="paid">Paid</option><option value="all">All</option><option value="cancelled">Cancelled</option></select></div></div>
 <div class="col"><button class="btn btn-success w-100 ui-visual-button" type="submit"><img src="<?= web_h(credit_invoices_ui_icon('search')) ?>" alt="" aria-hidden="true"> Show Bills</button></div>
 </form></div></div>
<div class="card table-card"><div class="card-header d-flex align-items-center justify-content-between"><h2 class="ui-visual-heading"><img src="<?= web_h(credit_invoices_ui_icon('ledger')) ?>" alt="" aria-hidden="true"><span id="ciListHeading">Pending Invoice Bills</span></h2><strong id="ciListAmount">₹0.00</strong></div>
<div class="table-scroll"><table id="ciInvoiceTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Bill No</th><th>Bill Date</th><th>Customer Name</th><th>Bill Amount</th><th>Received</th><th>Balance</th><th>Due Date</th><th>Status</th><th>Actions</th></tr></thead><tbody></tbody></table></div></div>
<?php elseif($pageView==='create'): ?>
<div class="d-flex flex-wrap gap-2 mb-3"><button type="button" id="ciOpeningButton" class="btn btn-info"><i data-lucide="wallet"></i> Generate Opening Balance Bill</button></div>
<div class="card mb-3"><div class="card-body"><form id="ciCreateForm">
<div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-3 align-items-end">
<div class="col"><label class="form-label" for="ciGenCustomer">Select Credit Customer *</label><select id="ciGenCustomer" class="form-select" required></select></div>
<div class="col"><label class="form-label" for="ciGenDate">Bill Date *</label><input id="ciGenDate" class="form-control" type="date" required></div>
<div class="col"><label class="form-label" for="ciGenFrom">Start Date *</label><input id="ciGenFrom" class="form-control" type="date" required></div>
<div class="col"><label class="form-label" for="ciGenTo">End Date *</label><input id="ciGenTo" class="form-control" type="date" required></div>
<div class="col"><label class="form-label">Billing Mode</label><div class="d-flex align-items-center gap-3"><label><input type="radio" name="ciGenScope" value="DATE" checked> By Date</label><label><input type="radio" name="ciGenScope" value="VEHICLE"> By Vehicle Number</label></div></div>
<div class="col" id="ciVehicleWrap" hidden><label class="form-label" for="ciGenVehicle">Vehicle Number *</label><select id="ciGenVehicle" class="form-select"></select></div>
<div class="col"><button type="button" id="ciPreviewButton" class="btn btn-secondary w-100"><i data-lucide="eye"></i> Preview Unbilled Slips</button></div>
</div><div class="table-scroll"><table class="table app-table table-bordered align-middle"><thead><tr><th>Slip No</th><th>Date</th><th>Fuel</th><th>Vehicle</th><th>Quantity</th><th>Rate</th><th>Amount</th></tr></thead><tbody id="ciPreviewRows"><tr><td class="text-center" colspan="7">Select customer and dates, then preview.</td></tr></tbody></table></div>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"><strong id="ciPreviewTotal">Total ₹0.00</strong><button id="ciGenerateButton" class="btn btn-success" type="submit" disabled><i data-lucide="check-circle"></i> Generate Bill</button></div>
</form></div></div>
<?php elseif($pageView==='bill'): ?>
<div class="card mb-3"><div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><h2 id="ciBillHeading">Bill Details</h2>
<div class="d-flex flex-wrap gap-2"><button id="ciBtnPay" class="btn btn-success" type="button"><i data-lucide="hand-coins"></i> Collect Payment</button><button id="ciBtnAllocate" class="btn btn-secondary" type="button"><i data-lucide="wallet"></i> Allocate Receipt</button><button id="ciBtnPrint" class="btn btn-primary" type="button"><i data-lucide="printer"></i> Print</button><button id="ciBtnPDF" class="btn btn-info" type="button"><i data-lucide="file-down"></i> PDF</button><button id="ciBtnEmail" class="btn btn-success" type="button"><i data-lucide="mail"></i> Email</button><button id="ciBtnExcel" class="btn btn-secondary" type="button"><i data-lucide="sheet"></i> Excel</button><button id="ciBtnEdit" class="btn btn-warning" type="button"><i data-lucide="pencil"></i> Edit</button><button id="ciBtnCancel" class="btn btn-outline-danger" type="button"><i data-lucide="ban"></i> Cancel</button></div>
</div><div class="card-body" id="ciInvoiceDocument"><div id="ciBusinessInfo" class="mb-3"></div><div class="row row-cols-1 row-cols-md-2 g-3 mb-3"><div class="col" id="ciBillCustomer"></div><div class="col" id="ciBillMeta"></div></div>
<div class="table-scroll"><table class="table app-table table-bordered align-middle"><thead><tr><th>SL No</th><th>Date</th><th>Credit Slip No</th><th>Fuel / Product</th><th>Vehicle</th><th>Qty</th><th>Rate</th><th>Amount</th></tr></thead><tbody id="ciBillItems"></tbody></table></div>
<div class="d-flex flex-wrap justify-content-end gap-4 fs-6 fw-semibold mt-2"><span id="ciBillTotal">Total ₹0.00</span><span id="ciBillPaid">Received ₹0.00</span><span id="ciBillDue">Balance ₹0.00</span></div></div></div>
<div class="card"><div class="card-header"><h2>Payment History</h2></div><div class="table-scroll"><table class="table app-table align-middle"><thead><tr><th>Receipt No</th><th>Payment Date</th><th>Mode</th><th>Amount</th></tr></thead><tbody id="ciBillPayments"><tr><td colspan="4" class="text-center">No payments found.</td></tr></tbody></table></div></div>
<?php elseif($pageView==='letters'): ?>
<div class="d-flex justify-content-end mb-3"><button type="button" class="btn btn-primary" id="ciCoverNew"><i data-lucide="plus"></i> Generate Covering Letter</button></div>
<div class="card mb-3"><div class="card-body"><form id="ciLetterFilters" class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 align-items-end">
<div class="col"><label class="form-label" for="ciLetterFrom">Start Date *</label><input type="date" id="ciLetterFrom" class="form-control" required></div>
<div class="col"><label class="form-label" for="ciLetterTo">End Date *</label><input type="date" id="ciLetterTo" class="form-control" required></div>
<div class="col"><label class="form-label" for="ciLetterCustomer">Customer Name</label><select id="ciLetterCustomer" class="form-select"></select></div>
<div class="col"><button type="submit" class="btn btn-success w-100">Show Covering Letters</button></div>
</form></div></div>
<div class="card table-card"><div class="card-header"><h2>All Covering Letters</h2></div><div class="table-scroll"><table id="ciLetterTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Letter No</th><th>Date</th><th>Customer Name</th><th>Title</th><th>Amount</th><th>Action</th></tr></thead><tbody></tbody></table></div></div>
<?php elseif($pageView==='letter'): ?>
<div class="card"><div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><h2 id="ciLetterHeading">Covering Letter Details</h2><div class="d-flex gap-2 flex-wrap"><button id="ciLetterPrint" class="btn btn-primary" type="button">Print</button><button id="ciLetterPDF" class="btn btn-info" type="button">PDF</button><button id="ciLetterEmail" class="btn btn-success" type="button">Email</button><button id="ciLetterCSV" class="btn btn-secondary" type="button">Excel</button></div></div>
<div class="card-body" id="ciLetterDocument"><div id="ciLetterMeta"></div><div class="table-scroll"><table class="table app-table table-bordered"><thead><tr><th>SL No</th><th>Bill No</th><th>Bill Date</th><th>Customer</th><th>Amount</th></tr></thead><tbody id="ciLetterItems"></tbody></table></div><div class="text-end fw-bold" id="ciLetterTotal"></div></div></div>
<?php endif; ?>
<?php require __DIR__.'/model/credit-invoices-modals.php'; ?>
<script>
(function(){'use strict';
const API='api/credit-invoices.php',VIEW=<?=json_encode($pageView)?>,REF=<?=json_encode($initialRef,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const E=id=>document.getElementById(id),$=window.jQuery;
const money=v=>'₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const now=()=>AppRuntime.workingDate();
const setError=msg=>{let n=E('ciError');n.hidden=!msg;n.textContent=msg||'';if(msg)n.scrollIntoView({block:'nearest'});};
const notify=msg=>{let n=E('ciSuccess');n.hidden=!msg;n.textContent=msg||'';};
const icons=()=>window.lucide?.createIcons?.();
const modal=id=>window.bootstrap.Modal.getOrCreateInstance(E(id));
const can=n=>(state.options?.allowed_actions||[]).includes(n);
const state={options:null,invoice:null,letter:null,table:null,letterTable:null,selected:[],candidate:null};
async function get(view,params={}){return (await App.api(API+'?'+new URLSearchParams({view,...params}))).data||{};}
async function post(operation,fields){return (await App.api(API,{method:'POST',body:{operation,...fields}})).data||{};}
async function action(fn){setError('');notify('');try{return await fn();}catch(e){setError(e.message||'Unable to complete action.');throw e;}}
function setBusy(btn,b){if(!btn)return;btn.disabled=!!b;}
const fmtDate=s=>String(s||'').slice(0,10);
function isoShift(date,n){const d=new Date(date+'T12:00:00');d.setDate(d.getDate()+n);return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');}
function customerOpts(id,includeAll=true){const el=E(id);if(!el)return;const options=(state.options.customers||[]).map(x=>`<option value="${esc(x.ref)}">${esc(x.name)}</option>`).join('');el.innerHTML=(includeAll?'<option value="">All Customers</option>':'<option value="">Select Customer</option>')+options;const q=new URLSearchParams(location.search).get('ref');if(q&&VIEW!=='bill'&&VIEW!=='letter'&&[...el.options].some(x=>x.value===q))el.value=q;}
function fillSelect(id,items,prompt,render){const el=E(id);if(el)el.innerHTML=`<option value="">${esc(prompt)}</option>`+items.map(render).join('');}
function excelDownload(name,head,rows){const csv=[head,...rows].map(r=>r.map(x=>'"'+String(x??'').replace(/"/g,'""')+'"').join(',')).join('\r\n');const blob=new Blob(['\uFEFF'+csv],{type:'text/csv;charset=utf-8'});const url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download=name;a.click();setTimeout(()=>URL.revokeObjectURL(url),500);}
function printable(title,html){const w=window.open('','_blank');if(!w){setError('Allow popups to print or save PDF.');return;}
 w.document.open();w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>'+esc(title)+'</title><style>body{font-family:Arial,sans-serif;padding:18mm;color:#111;font-size:12px}table{border-collapse:collapse;width:100%;margin-top:15px}th,td{border:1px solid #bbb;padding:7px;text-align:left}th{background:#eee}.text-end{text-align:right}.card-header{display:none}button{display:none}</style></head><body><h1>'+esc(title)+'</h1>'+html+'</body></html>');w.document.close();w.focus();setTimeout(()=>w.print(),350);
}
function doPDF(title,header,rows){if(window.pdfMake){const doc={content:[{text:title,fontSize:16,bold:true,margin:[0,0,0,12]},{table:{headerRows:1,widths:header.map(()=>'*'),body:[header,...rows].map(r=>r.map(x=>String(x??'')))},layout:'lightHorizontalLines'}],pageSize:'A4',pageOrientation:header.length>6?'landscape':'portrait',pageMargins:25,defaultStyle:{fontSize:9}};try{window.pdfMake.createPdf(doc).download(title.replace(/[^\w.-]+/g,'_')+'.pdf');return;}catch(_e){}}
 printable(title,document.querySelector(VIEW==='letter'?'#ciLetterDocument':'#ciInvoiceDocument')?.innerHTML||'');}
function tableInit(id,columns){let t=AppDataTable.init('#'+id,{serverSide:false,searching:false,appSearch:false,autoWidth:false,pageLength:25,order:[],data:[],buttons:[{extend:'excelHtml5',text:'Excel',title:VIEW==='letters'?'Covering Letters':'Credit Invoice Bills',exportOptions:{columns:VIEW==='letters'?[1,2,3,4,5]:[1,2,3,4,5,6,7,8]}},{extend:'pdfHtml5',text:'PDF',title:VIEW==='letters'?'Covering Letters':'Credit Invoice Bills',exportOptions:{columns:VIEW==='letters'?[1,2,3,4,5]:[1,2,3,4,5,6,7,8]}},{extend:'print',text:'Print',exportOptions:{columns:VIEW==='letters'?[1,2,3,4,5]:[1,2,3,4,5,6,7,8]}}],columns,language:{emptyTable:'No records found.'}});if(t._appControls?.searchRow)t._appControls.searchRow.hidden=true;$('#'+id).on('draw.dt',icons);return t;}
function sl(_d,_t,_r,m){return m.row+m.settings._iDisplayStart+1;}
function openBill(ref){location.href='credit-invoices.php?view=bill&ref='+encodeURIComponent(ref);}
function openLetter(ref){location.href='credit-invoices.php?view=letter&ref='+encodeURIComponent(ref);}
function initList(){customerOpts('ciCustomer');E('ciFrom').value=isoShift(now(),-365);E('ciTo').value=now();
 const filters=new URLSearchParams(location.search),from=filters.get('from'),to=filters.get('to');
 const validDate=v=>/^\d{4}-\d{2}-\d{2}$/.test(v||'')&&v>='2000-01-01'&&v<=AppRuntime.actualToday()&&Number.isFinite(Date.parse(v))&&new Date(v).toISOString().slice(0,10)===v;
 if(validDate(from)&&validDate(to)&&from<=to){E('ciFrom').value=from;E('ciTo').value=to;E('ciBillType').value='all';}
 state.table=tableInit('ciInvoiceTable',[
 {data:null,orderable:false,render:sl},{data:'document_no',render:v=>esc(v)},{data:'invoice_date'},{data:'customer_name',render:(v,t)=>t==='display'?'<div class="ui-visual-customer"><img src="assets/img/common/customer.webp" alt="" aria-hidden="true"><span>'+esc(v)+'</span></div>':esc(v)},
 {data:'bill_total',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)},
 {data:'received',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)},
 {data:'balance',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)},
 {data:'due_date',render:v=>esc(v||'—')},{data:'status',render:v=>'<span class="badge '+(v==='Paid'?'bg-success':v==='Cancelled'?'bg-secondary':'bg-warning text-dark')+'">'+esc(v)+'</span>'},
 {data:null,orderable:false,searchable:false,render:(_v,_t,r)=>'<div class="d-flex gap-1"><a class="btn btn-info btn-sm" href="credit-invoices.php?view=bill&ref='+encodeURIComponent(r.ref)+'">View Bill</a>'+(r.balance!=='0.00'&&r.status!=='Cancelled'&&can(29)?'<button type="button" class="btn btn-success btn-sm" data-ci-pay="'+esc(r.ref)+'">Paid / Collect</button>':'')+'</div>'}]);
 E('ciListFilter').addEventListener('submit',e=>{e.preventDefault();loadList();});
 E('ciInvoiceTable').addEventListener('click',e=>{const b=e.target.closest('[data-ci-pay]');if(!b)return;openBill(b.dataset.ciPay);});loadList();}
async function loadList(){await action(async()=>{const p={from:E('ciFrom').value,to:E('ciTo').value,customer_ref:E('ciCustomer').value,bill_type:E('ciBillType').value};const x=await get('list',p);
 state.table.clear().rows.add(x.rows||[]).draw();E('ciPendingTotal').textContent=money(x.totals.pending);E('ciPendingCount').textContent=x.totals.pending_count+' Pending';E('ciPaidCount').textContent=x.totals.paid_count+' Paid';
 E('ciListAmount').textContent=money((x.rows||[]).reduce((s,r)=>s+Number(r.bill_total||0),0));E('ciListHeading').textContent=E('ciBillType').selectedOptions[0].text+' Invoice Bills';icons();});}
function createMode(){return document.querySelector('input[name="ciGenScope"]:checked')?.value||'DATE';}
async function loadCandidates(){const customer=E('ciGenCustomer').value,from=E('ciGenFrom').value,to=E('ciGenTo').value;if(!customer||!from||!to){setError('Select customer and dates first.');return;}
 await action(async()=>{const scope=createMode(),payload={customer_ref:customer,from,to,scope:'DATE'};const raw=await get('candidates',payload);
 const veh=E('ciGenVehicle');const selected=veh.value;veh.innerHTML='<option value="">Select Vehicle</option>'+(raw.vehicles||[]).map(v=>'<option>'+esc(v)+'</option>').join('');
 if(selected&&raw.vehicles.includes(selected))veh.value=selected;
 if(scope==='VEHICLE'&&!veh.value){state.candidate=null;E('ciPreviewRows').innerHTML='<tr><td colspan="7" class="text-center">Select a vehicle and preview again.</td></tr>';return;}
 const x=scope==='VEHICLE'?await get('candidates',{...payload,scope,vehicle_no:veh.value}):raw;
 state.candidate=x;E('ciPreviewRows').innerHTML=(x.rows||[]).map(r=>'<tr><td>'+esc(r.issue_no)+'</td><td>'+esc(fmtDate(r.issued_at))+'</td><td>'+esc(r.product)+'</td><td>'+esc(r.vehicle_no||'—')+'</td><td class="text-end">'+esc(r.quantity)+'</td><td class="text-end">'+esc(r.rate)+'</td><td class="text-end">'+money(r.amount)+'</td></tr>').join('')||'<tr><td colspan="7" class="text-center">No unbilled slips.</td></tr>';
 E('ciPreviewTotal').textContent='Total '+money(x.total);E('ciGenerateButton').disabled=!can(2)||!x.count;icons();});}
function initCreate(){customerOpts('ciGenCustomer',false);E('ciGenDate').value=now();E('ciGenFrom').value=isoShift(now(),-30);E('ciGenTo').value=now();
 document.querySelectorAll('[name="ciGenScope"]').forEach(r=>r.addEventListener('change',()=>{E('ciVehicleWrap').hidden=createMode()!=='VEHICLE';state.candidate=null;E('ciGenerateButton').disabled=true;}));
 E('ciPreviewButton').addEventListener('click',loadCandidates);E('ciGenVehicle').addEventListener('change',loadCandidates);
 ['ciGenCustomer','ciGenFrom','ciGenTo','ciGenDate'].forEach(id=>E(id).addEventListener('change',()=>{state.candidate=null;E('ciGenerateButton').disabled=true;}));
 E('ciCreateForm').addEventListener('submit',async e=>{e.preventDefault();if(!state.candidate?.count)return;const btn=E('ciGenerateButton');setBusy(btn,true);try{const x=await action(()=>post('generate',{customer_ref:E('ciGenCustomer').value,from:E('ciGenFrom').value,to:E('ciGenTo').value,bill_date:E('ciGenDate').value,scope:createMode(),vehicle_no:E('ciGenVehicle').value}));openBill(x.ref);}catch(_e){setBusy(btn,false);}});
 E('ciOpeningButton').disabled=!can(2);E('ciOpeningButton').addEventListener('click',async()=>{try{const x=await get('opening_accounts');state.openings=x.customers||[];fillSelect('ciOpeningCustomer',state.openings,'Select Customer',r=>'<option value="'+esc(r.ref)+'">'+esc(r.name)+'</option>');E('ciOpeningDate').value=now();modal('ciOpeningModal').show();}catch(e){setError(e.message);}});
 E('ciOpeningCustomer').addEventListener('change',()=>{const x=state.openings?.find(v=>v.ref===E('ciOpeningCustomer').value);E('ciOpeningAmount').textContent=x?'Opening Due: '+money(x.amount)+' (as of '+x.opening_date+')':'';});
 E('ciOpeningForm').addEventListener('submit',async e=>{e.preventDefault();const b=e.submitter;setBusy(b,true);try{const x=await action(()=>post('generate_opening',{customer_ref:E('ciOpeningCustomer').value,bill_date:E('ciOpeningDate').value,notes:E('ciOpeningNote').value}));modal('ciOpeningModal').hide();openBill(x.ref);}catch(_e){}finally{setBusy(b,false);}});
}
function invoiceDocumentRows(detail){const x=detail.invoice,items=detail.items||[];E('ciBillHeading').textContent='Bill Details · '+x.document_no;
 E('ciBusinessInfo').innerHTML='<div class="text-center"><h2 class="mb-2">'+esc(detail.business?.company_name||'Fuel Station')+'</h2><div>'+esc(detail.business?.branch_name||'')+'</div><div>'+esc(detail.business?.company_email||'')+'</div></div>';
 E('ciBillCustomer').innerHTML='<strong>Bill To:</strong> '+esc(x.customer_name)+'<div>'+esc(x.customer_address||'')+'</div><div>'+esc(x.customer_gstin||'')+'</div>';
 E('ciBillMeta').innerHTML='<div class="text-md-end"><strong>Bill No:</strong> '+esc(x.document_no)+'<div><strong>Bill Date:</strong> '+esc(fmtDate(x.issued_at))+'</div><div><strong>From:</strong> '+esc(x.period_start||'—')+' <strong>To:</strong> '+esc(x.period_end||'—')+'</div><div><strong>Due Date:</strong> '+esc(x.due_date||'—')+'</div><div><strong>Status:</strong> '+esc(x.payment_status)+'</div></div>';
 E('ciBillItems').innerHTML=items.map((r,i)=>'<tr><td>'+String(i+1)+'</td><td>'+esc(fmtDate(r.date))+'</td><td>'+esc(r.slip_no)+'</td><td>'+esc(r.product)+'</td><td>'+esc(r.vehicle_no||'—')+'</td><td>'+esc(r.quantity||'—')+'</td><td>'+esc(r.rate||'—')+'</td><td class="text-end">'+money(r.amount)+'</td></tr>').join('');
 E('ciBillTotal').textContent='Grand Total '+money(x.total_amount);E('ciBillPaid').textContent='Received '+money(x.received_amount);E('ciBillDue').textContent='Balance '+money(x.balance_amount);
 E('ciBillPayments').innerHTML=(detail.receipts||[]).map(r=>'<tr><td>'+esc(r.receipt_no)+'</td><td>'+esc(r.received_at)+'</td><td>'+esc(r.mode)+'</td><td>'+money(r.amount)+'</td></tr>').join('')||'<tr><td colspan="4" class="text-center">No payments recorded.</td></tr>';
 const active=Number(x.status_id??x.status)===2,due=Number(x.balance_amount)>0;
 E('ciBtnPay').disabled=!active||!due||!can(29);E('ciBtnAllocate').disabled=!active||!due||!can(31)||!(detail.unallocated||[]).length;
 E('ciBtnEdit').disabled=!active||!can(3);E('ciBtnCancel').disabled=!active||!can(14)||Number(x.received_amount)>0;
 E('ciBtnEmail').disabled=!can(19);icons();}
async function refreshBill(){await action(async()=>{const x=await get('invoice',{ref:REF});state.invoice=x;invoiceDocumentRows(x);});}
function initBill(){
 E('ciBtnPrint').onclick=()=>printable('Credit Invoice '+(state.invoice?.invoice.document_no||''),E('ciInvoiceDocument').innerHTML);
 E('ciBtnPDF').onclick=()=>{const x=state.invoice;if(!x)return;doPDF('Credit Invoice '+x.invoice.document_no,['Date','Slip','Product','Qty','Rate','Amount'],(x.items||[]).map(r=>[fmtDate(r.date),r.slip_no,r.product,r.quantity,r.rate,r.amount]));};
 E('ciBtnExcel').onclick=()=>{const x=state.invoice;if(x)excelDownload(x.invoice.document_no+'.csv',['Date','Slip','Product','Vehicle','Qty','Rate','Amount'],(x.items||[]).map(r=>[fmtDate(r.date),r.slip_no,r.product,r.vehicle_no,r.quantity,r.rate,r.amount]));};
 E('ciBtnPay').onclick=()=>{const x=state.invoice.invoice;E('ciPaymentDate').value=now();E('ciPaymentAmount').value=x.balance_amount;E('ciPaymentBalance').textContent='Invoice balance: '+money(x.balance_amount);E('ciPaymentReference').value='';modal('ciPaymentModal').show();};
 E('ciBtnAllocate').onclick=()=>{const x=state.invoice;fillSelect('ciExistingReceipt',x.unallocated,'Select an existing receipt',r=>'<option value="'+r.receipt_id+'">'+esc(r.receipt_no)+' • '+money(r.available)+'</option>');E('ciAllocateAmount').value='';modal('ciAllocationModal').show();};
 E('ciBtnEdit').onclick=()=>{const x=state.invoice.invoice;E('ciEditDue').value=x.due_date||now();E('ciEditNotes').value=x.notes||'';modal('ciEditModal').show();};
 E('ciBtnCancel').onclick=()=>{E('ciCancelReason').value='';modal('ciCancelModal').show();};
 E('ciBtnEmail').onclick=()=>{E('ciEmailTo').value=state.invoice?.invoice?.customer_email||'';modal('ciEmailModal').show();};
 E('ciPaymentForm').onsubmit=e=>submitForm(e,'collect',{ref:REF,date:E('ciPaymentDate').value,employee_id:E('ciPaymentEmployee').value,method_id:E('ciPaymentMethod').value,amount:E('ciPaymentAmount').value,reference_no:E('ciPaymentReference').value},'ciPaymentModal',refreshBill);
 E('ciAllocationForm').onsubmit=e=>submitForm(e,'allocate',{ref:REF,receipt_id:E('ciExistingReceipt').value,amount:E('ciAllocateAmount').value},'ciAllocationModal',refreshBill);
 E('ciEditForm').onsubmit=e=>submitForm(e,'edit',{ref:REF,due_date:E('ciEditDue').value,notes:E('ciEditNotes').value},'ciEditModal',refreshBill);
 E('ciCancelForm').onsubmit=e=>submitForm(e,'cancel',{ref:REF,reason:E('ciCancelReason').value},'ciCancelModal',refreshBill);
 E('ciEmailForm').onsubmit=e=>submitForm(e,'email_invoice',{ref:REF,email:E('ciEmailTo').value},'ciEmailModal',()=>notify('Invoice email sent.'));
 refreshBill();}
async function submitForm(e,op,payload,modalId,success){e.preventDefault();const btn=e.submitter;setBusy(btn,true);try{await action(()=>post(op,payload));modal(modalId).hide();await success();}catch(_e){}finally{setBusy(btn,false);}}
function initLetters(){customerOpts('ciLetterCustomer');E('ciLetterFrom').value=isoShift(now(),-365);E('ciLetterTo').value=now();state.letterTable=tableInit('ciLetterTable',[
 {data:null,orderable:false,render:sl},{data:'letter_no'},{data:'letter_date'},{data:'customer_name',render:esc},{data:'title',render:esc},
 {data:'total_amount',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)},
 {data:null,orderable:false,render:(_v,_t,r)=>'<a class="btn btn-primary btn-sm" href="credit-invoices.php?view=letter&ref='+encodeURIComponent(r.ref)+'">View Letter</a>'}]);
 E('ciLetterFilters').onsubmit=e=>{e.preventDefault();loadLetters();};E('ciCoverNew').disabled=!can(2);E('ciCoverNew').onclick=()=>{customerOpts('ciCoverCustomer');E('ciCoverDate').value=now();E('ciCoverFrom').value=E('ciLetterFrom').value;E('ciCoverTo').value=E('ciLetterTo').value;modal('ciCoverModal').show();};
 E('ciCoverForm').onsubmit=e=>submitForm(e,'covering_create',{title:E('ciCoverTitle').value,from:E('ciCoverFrom').value,to:E('ciCoverTo').value,letter_date:E('ciCoverDate').value,customer_ref:E('ciCoverCustomer').value},'ciCoverModal',()=>loadLetters());loadLetters();}
async function loadLetters(){await action(async()=>{const x=await get('letters',{from:E('ciLetterFrom').value,to:E('ciLetterTo').value,customer_ref:E('ciLetterCustomer').value});state.letterTable.clear().rows.add(x.rows||[]).draw();icons();});}
async function initLetter(){try{const x=await get('letter',{ref:REF});state.letter=x;E('ciLetterHeading').textContent='Covering Letter · '+x.letter_no;
 E('ciLetterMeta').innerHTML='<h2 class="text-center mb-2">'+esc(x.title)+'</h2><div class="mb-3"><strong>Letter No:</strong> '+esc(x.letter_no)+' <strong>Letter Date:</strong> '+esc(x.letter_date)+'<div><strong>Period:</strong> '+esc(x.period_start)+' to '+esc(x.period_end)+'</div><div><strong>Customer:</strong> '+esc(x.customer_name||'All Customers')+'</div></div>';
 E('ciLetterItems').innerHTML=(x.invoices||[]).map((r,i)=>'<tr><td>'+String(i+1)+'</td><td>'+esc(r.document_no)+'</td><td>'+esc(fmtDate(r.issued_at))+'</td><td>'+esc(r.customer_name)+'</td><td>'+money(r.billed_amount)+'</td></tr>').join('');E('ciLetterTotal').textContent='Total '+money(x.total_amount);
 E('ciLetterPrint').onclick=()=>printable(x.title,E('ciLetterDocument').innerHTML);
 E('ciLetterPDF').onclick=()=>doPDF('Covering Letter '+x.letter_no,['Bill No','Date','Customer','Amount'],(x.invoices||[]).map(r=>[r.document_no,fmtDate(r.issued_at),r.customer_name,r.billed_amount]));
 E('ciLetterCSV').onclick=()=>excelDownload(x.letter_no+'.csv',['Bill No','Date','Customer','Amount'],(x.invoices||[]).map(r=>[r.document_no,fmtDate(r.issued_at),r.customer_name,r.billed_amount]));
 E('ciLetterEmail').disabled=!can(19);E('ciLetterEmail').onclick=()=>{E('ciEmailTo').value='';modal('ciEmailModal').show();};
 E('ciEmailForm').onsubmit=e=>submitForm(e,'email_letter',{ref:REF,email:E('ciEmailTo').value},'ciEmailModal',()=>notify('Covering letter email sent.'));
 }catch(e){setError(e.message||'Unable to load covering letter.');}}
async function boot(){try{state.options=await get('bootstrap',REF&&['list','create','letters'].includes(VIEW)?{customer_ref:REF}:{});
 fillSelect('ciPaymentEmployee',state.options.employees||[],'Select Employee',x=>'<option value="'+x.id+'">'+esc(x.name)+'</option>');
 fillSelect('ciPaymentMethod',(state.options.payment_methods||[]).filter(x=>x.method_code!=='CHEQUE'),'Select Payment Mode',x=>'<option value="'+x.id+'">'+esc(x.method_name)+'</option>');
 if(VIEW==='list')initList();else if(VIEW==='create')initCreate();else if(VIEW==='bill')initBill();else if(VIEW==='letters')initLetters();else if(VIEW==='letter')initLetter();icons();
 }catch(e){setError(e.message||'Unable to load Invoice Bills.');}}
 document.addEventListener('DOMContentLoaded',boot);
})();
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
