<?php
/** Fuel Station ERP | Credits Sales > Credit Customer Ledger.
 * Uses existing ERP style.css, AppDataTable, Bootstrap modal (model/) and inline JS.
 */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
require_once __DIR__.'/include/encryption.php';
// Common illustrated UI assets shared by Credit Slips and Credit Customers.
const CREDIT_LEDGER_COMMON_ICON_PATH = 'assets/img/common/';
function credit_ledger_ui_icon(string $name): string
{
    static $icons = [
        'calendar' => 'calendar.webp',
        'customer' => 'customer.webp',
        'customers' => 'customer-group.webp',
        'slip' => 'credit-slip.webp',
        'ledger' => 'ledger.webp',
        'payment' => 'payment.webp',
        'fuel' => 'fuel-pump.webp',
        'document' => 'document.webp',
    ];
    return CREDIT_LEDGER_COMMON_ICON_PATH . ($icons[$name] ?? $icons['ledger']);
}
$selectedCreditGroup = 0;
if (isset($_GET['ref'])) {
    try {
        $selectedCreditGroup = decryptReference((string) $_GET['ref'], 'credit-customer');
    } catch (Throwable $error) {
        http_response_code(400);
        exit('Invalid credit customer reference.');
    }
}

$pageTitle='Credit Customer Ledger';
$invoicePage=is_file(__DIR__.'/credit-invoices.php');
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="<?= web_h(app_theme_color()) ?>">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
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
<style>
/* Credit Ledger pictorial visuals: shared asset names and root theme tokens. */
.cl-header-grid {display:grid;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);align-items:center;gap:12px;width:100%;}
.cl-header-left {display:flex;justify-content:flex-start;min-width:0;}
.cl-header-right {display:flex;justify-content:flex-end;min-width:0;}
.cl-illustrated-title {display:inline-flex;align-items:center;justify-content:center;gap:10px;white-space:normal;text-align:center;}
.cl-illustrated-title img {width:38px;height:38px;flex:0 0 38px;object-fit:contain;}
.cl-illustrated-btn {display:inline-flex;align-items:center;justify-content:center;gap:7px;}
.cl-illustrated-btn img {width:23px;height:23px;flex:0 0 23px;object-fit:contain;}
.cl-control-row {display:flex;align-items:center;gap:8px;min-width:0;}
.cl-control-row img {width:31px;height:31px;flex:0 0 31px;object-fit:contain;}
.cl-control-row > .form-select,.cl-control-row > .form-control {flex:1 1 auto;width:1%;min-width:0;}
.cl-control-label {display:block;margin-bottom:6px;font-weight:650;color:var(--ui-text-2);font-size:12px;}
.cl-panel-title {display:inline-flex;align-items:center;gap:9px;}
.cl-panel-title img {width:29px;height:29px;flex:0 0 29px;object-fit:contain;}
@media(max-width:991.98px) {
 .cl-header-grid {grid-template-columns:minmax(0,1fr) minmax(0,1fr);}
 .cl-header-grid > .cl-illustrated-title {grid-column:1 / -1;grid-row:1;}
 .cl-header-left {grid-row:2;grid-column:1;}
 .cl-header-right {grid-row:2;grid-column:2;}
}
@media(max-width:575.98px) {
 .cl-illustrated-title img {width:30px;height:30px;flex-basis:30px;}
 .cl-illustrated-btn img {width:19px;height:19px;flex-basis:19px;}
 .cl-control-row img {width:27px;height:27px;flex-basis:27px;}
 .cl-header-grid {gap:9px;}
 .cl-header-left .btn,.cl-header-right .btn {width:100%;min-width:0;font-size:11px;padding-inline:7px;}
}
</style>
</head><body>
<div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage">
<?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/layout.js"></script>
<script src="assets/js/global-select.js"></script>
<script src="assets/js/datatable.js?v=20261229g"></script>

<div class="page-head">
  <div class="cl-header-grid">
    <div class="cl-header-left"><a class="btn btn-success cl-illustrated-btn" id="clAddSlips" href="credit-slips.php?view=create"><img src="<?= web_h(credit_ledger_ui_icon('slip')) ?>" alt="" aria-hidden="true"> Add Slips</a></div>
    <h1 class="cl-illustrated-title"><img src="<?= web_h(credit_ledger_ui_icon('ledger')) ?>" alt="" aria-hidden="true"><span>Credit Customer Ledger</span></h1>
    <div class="cl-header-right"><button type="button" id="clCollectPayment" class="btn btn-warning cl-illustrated-btn" disabled><img src="<?= web_h(credit_ledger_ui_icon('payment')) ?>" alt="" aria-hidden="true"> Collect Payment</button></div>
  </div>
</div>
<div class="alert alert-danger" id="clError" role="alert" hidden></div>
<form id="clFilterForm" class="card mb-3"><div class="card-body">
  <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 align-items-end">
    <div class="col"><label class="cl-control-label" for="clFrom">Start Date *</label><div class="cl-control-row"><img src="<?= web_h(credit_ledger_ui_icon('calendar')) ?>" alt="" aria-hidden="true"><input class="form-control" type="date" id="clFrom" required></div></div>
    <div class="col"><label class="cl-control-label" for="clTo">End Date *</label><div class="cl-control-row"><img src="<?= web_h(credit_ledger_ui_icon('calendar')) ?>" alt="" aria-hidden="true"><input class="form-control" type="date" id="clTo" required></div></div>
    <div class="col"><label class="cl-control-label" for="clCustomer">Customer Name *</label><div class="cl-control-row"><img src="<?= web_h(credit_ledger_ui_icon('customer')) ?>" alt="" aria-hidden="true"><select class="form-select" id="clCustomer" required><option value="">Select Customer</option></select></div></div>
    <div class="col"><label class="cl-control-label" for="clLedgerType">Ledger Type *</label><div class="cl-control-row"><img src="<?= web_h(credit_ledger_ui_icon('customers')) ?>" alt="" aria-hidden="true"><select class="form-select" id="clLedgerType"><option value="running">Running Ledger</option><option value="billing">Billing Ledger</option></select></div></div>
    <div class="col"><button class="btn btn-primary w-100 cl-illustrated-btn" type="submit" id="clShowReport"><i data-lucide="list-filter"></i> Show Report</button></div>
  </div>
</div></form>

<div class="text-center py-4" id="clChooseCustomer"><strong>Select a Credit Customer to view the ledger.</strong></div>
<div id="clReport" hidden>
  <div class="row row-cols-2 row-cols-xl-4 g-3 mb-3">
    <?php foreach([
      ['clOpening','Opening Balance','wallet','blue'],
      ['clDebit','Credit Slips Amount','receipt-text','orange'],
      ['clReceived','Payment Received','hand-coins','green'],
      ['clClosing','Closing Balance','indian-rupee','teal']
    ] as $stat): ?>
    <div class="col"><div class="card kpi-card h-100"><div class="card-body"><div class="d-flex align-items-center gap-3">
      <span class="kpi-icon <?= web_h($stat[3]) ?>"><i data-lucide="<?= web_h($stat[2]) ?>"></i></span>
      <div><div class="kpi-label"><?= web_h($stat[1]) ?></div><div class="kpi-value" id="<?= web_h($stat[0]) ?>">₹0.00</div></div>
    </div></div></div></div>
    <?php endforeach; ?>
  </div>
  <div class="card table-card mb-3">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h2 id="clLedgerHeading">Running Ledger</h2><strong id="clLedgerName"></strong>
    </div>
    <div class="table-scroll"><table class="display data-table" id="clLedgerTable" style="width:100%">
      <thead><tr><th>SL No</th><th>Date</th><th>Slip No / Details</th><th>Driver Name</th><th>Vehicle No</th>
        <th>Product</th><th>Qty</th><th>Rate</th><th>Amount</th><th>Received</th><th>Balance</th></tr></thead><tbody></tbody>
    </table></div>
  </div>
  <div class="row row-cols-1 row-cols-xl-2 g-3 mb-3">
    <div class="col"><div class="card h-100 table-card"><div class="card-header"><h2 class="cl-panel-title"><img src="<?= web_h(credit_ledger_ui_icon('fuel')) ?>" alt="" aria-hidden="true"><span>Product Sales</span></h2></div>
      <div class="table-scroll"><table class="table app-table table-hover mb-0" id="clProductsTable">
        <thead><tr><th>SL No</th><th>Product</th><th class="text-end">Quantity</th><th class="text-end">Amount</th></tr></thead>
        <tbody id="clProductRows"></tbody><tfoot><tr><th colspan="3">Total</th><th class="text-end" id="clProductTotal">₹0.00</th></tr></tfoot>
      </table></div></div></div>
    <div class="col"><div class="card h-100 table-card"><div class="card-header"><h2 class="cl-panel-title"><img src="<?= web_h(credit_ledger_ui_icon('payment')) ?>" alt="" aria-hidden="true"><span>Payment Received</span></h2></div>
      <div class="table-scroll"><table class="table app-table table-hover mb-0" id="clPaymentsTable">
        <thead><tr><th>SL No</th><th>Date</th><th>Ref No</th><th>Mode</th><th class="text-end">Amount</th></tr></thead>
        <tbody id="clPaymentRows"></tbody><tfoot><tr><th colspan="4">Total</th><th class="text-end" id="clPaymentTotal">₹0.00</th></tr></tfoot>
      </table></div></div></div>
  </div>
  <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
    <button type="button" class="btn btn-success" id="clExcel" disabled><i data-lucide="file-spreadsheet"></i> Download Excel</button>
    <button type="button" class="btn btn-primary" id="clPrint" disabled><i data-lucide="printer"></i> Print</button>
    <button type="button" class="btn btn-info" id="clPdf" disabled><i data-lucide="file-down"></i> Download PDF</button>
    <button type="button" class="btn btn-secondary" disabled title="Email report integration is planned"><i data-lucide="mail"></i> Send Email</button>
    <?php if($invoicePage): ?>
      <a class="btn btn-warning" href="credit-invoices.php"><i data-lucide="file-text"></i> Invoice Bills</a>
    <?php else: ?>
      <button class="btn btn-warning" type="button" disabled title="Invoice Bills module is planned"><i data-lucide="file-text"></i> Invoice Bills</button>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__.'/model/credit-ledger-modals.php'; ?>
<script src="assets/js/appearance.js"></script>
<script>
(function(){'use strict';
 const $=id=>document.getElementById(id), API='api/credit-ledger.php', PAY_API='api/credit-customers.php';
 const state={options:{},report:null,actions:[],table:null,paying:false,requestNo:null,busy:false,opening:null,slip:null,afterWarning:false};
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const cash=v=>(Number(v)<0?'-₹':'₹')+Math.abs(Number(v||0)).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const day=v=>{const s=String(v||'').slice(0,10).split('-');return s.length===3?s[2]+'-'+s[1]+'-'+s[0]:String(v||'');};
 const icons=()=>{try{window.lucide?.createIcons();}catch(e){}};
 const modal=()=>bootstrap.Modal.getOrCreateInstance($('clPaymentModal'));
 const modalBy=id=>bootstrap.Modal.getOrCreateInstance($(id));
 const allow=id=>state.actions.includes(id);
 const canOpening=()=>[2,3].some(a=>(state.options.opening_actions||[]).map(Number).includes(a));
 const canSlip=a=>(state.options.slip_actions||[]).map(Number).includes(a);
 const setOption=(select,value,label)=>{const node=document.createElement('option');node.value=String(value);node.textContent=String(label);select.append(node);};
 function showError(e){const msg=typeof e==='string'?e:(e?.message||'Unable to complete the request.');const box=$('clError');box.textContent=msg;box.hidden=false;if(window.showToast)showToast(msg,{type:'danger',duration:5});}
 function clearError(){$('clError').hidden=true;$('clError').textContent='';}
 function setBusy(b){state.busy=b;$('clShowReport').disabled=b;$('clCollectPayment').disabled=b||!state.options.payment_enabled||!state.options.employees?.length||!state.options.payment_methods?.length;}
 function fillCustomers(){const current=$('clCustomer').value;
   for(const id of ['clCustomer','clPayCustomer']){const s=$(id);s.replaceChildren();setOption(s,'','Select Customer');
     (state.options.customers||[]).forEach(c=>setOption(s,c.id,c.name+(Number(c.status)?'':' (Inactive)')));}
   $('clCustomer').value=current;
 }
 function syncAddLink(){const c=(state.options.customers||[]).find(x=>String(x.id)===$('clCustomer').value);$('clAddSlips').href='credit-slips.php?view=create'+(c?.ref?'&ref='+encodeURIComponent(c.ref):'');}
 function initTable(){const exportButtons=['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:'Credit Customer Ledger',exportOptions:{columns:':visible'}}));
   state.table=AppDataTable.init('#clLedgerTable',{serverSide:false,appSearch:false,searching:false,autoWidth:false,
     order:[],drawCallback:icons,pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],buttons:exportButtons,
     columnDefs:[{targets:'_all',defaultContent:''}],
     columns:[
       {data:'serial',orderable:false},{data:'date',render:(v,t)=>t==='display'?esc(day(v)):v},
       {data:'slip_no',render:(v,t,row)=>{
         if(t!=='display')return v;
         if(row.kind==='opening'&&canOpening())return esc(v)+' <button class="btn btn-sm btn-outline-primary p-1" type="button" data-open-balance="1" title="Update Opening Balance"><i data-lucide="pencil"></i></button>';
         
         return esc(v);
       }},
       {data:'driver_name',render:(v,t)=>t==='display'?esc(v||'—'):v},
       {data:'vehicle_no',render:(v,t)=>t==='display'?esc(v||'—'):v},
       {data:'product',render:(v,t,row)=>t==='display'?esc(v||'—')+(row.kind==='slip'&&Number(row.slip_id)>0?' <button class="btn btn-sm btn-outline-primary p-1" type="button" data-slip-id="'+Number(row.slip_id)+'" title="Action On Slip"><i data-lucide="ellipsis-vertical"></i></button>':''):v},
       {data:'quantity',className:'text-end',render:(v,t)=>t==='display'?esc(v||'—'):(Number(v)||0)},
       {data:'rate',className:'text-end',render:(v,t)=>t==='display'?esc(v||'—'):(Number(v)||0)},
       {data:'amount',className:'text-end',render:(v,t)=>t==='display'?(Number(v)?cash(v):'—'):(Number(v)||0)},
       {data:'received',className:'text-end',render:(v,t)=>t==='display'?(Number(v)?cash(v):'—'):(Number(v)||0)},
       {data:'balance',className:'text-end fw-semibold',render:(v,t)=>t==='display'?cash(v):(Number(v)||0)}
     ],language:{emptyTable:'No transactions found in this period.'}
   });
   // Page controls provide exports below the report, as in the reference UI.
   if(state.table?._appControls)state.table._appControls.exports.hidden=true;
 }
 function renderMiniTable(id,rows,columns){const body=$(id);body.replaceChildren();
   if(!rows.length){const tr=document.createElement('tr');const td=document.createElement('td');td.colSpan=columns.length;td.textContent='No records found.';td.className='text-center py-3';tr.append(td);body.append(tr);return;}
   rows.forEach((row,index)=>{const tr=document.createElement('tr');columns.forEach((key,col)=>{const td=document.createElement('td');
     const value=key==='serial'?String(index+1):(key==='date'?day(row[key]):key==='amount'?cash(row[key]):String(row[key]??'—'));
     td.textContent=value;if(key==='amount'||key==='quantity')td.className='text-end';tr.append(td);});body.append(tr);});
 }
 function renderReport(r){state.report=r;syncAddLink();$('clChooseCustomer').hidden=true;$('clReport').hidden=false;
   $('clLedgerHeading').textContent=r.ledger_type==='billing'?'Billing Ledger':'Running Ledger';
   $('clLedgerName').textContent=r.customer.name+' · '+day(r.from)+' to '+day(r.to);
   $('clOpening').textContent=cash(r.opening);$('clDebit').textContent=cash(r.debit_total);
   $('clReceived').textContent=cash(r.received_total);$('clClosing').textContent=cash(r.closing);
   // Every AppDataTable row uses the same schema, including synthetic balance rows.
   // Without this, DataTables requests missing properties such as driver_name from row 0.
   const blank={slip_id:0,driver_name:'',vehicle_no:'',product:'',quantity:'',rate:'',
     amount:'',received:'',reference:'',balance:'0.00'};
   const main=[{...blank,kind:'opening',date:r.from,slip_no:'Opening Balance',balance:r.opening},
     ...(r.rows||[]).map(x=>({...blank,...x,slip_no:x.kind==='payment'?'Payment • '+(x.reference||'Receipt'):x.slip_no})),
     {...blank,kind:'closing',date:r.to,slip_no:'Closing Balance',amount:r.debit_total,received:r.received_total,balance:r.closing}];
   main.forEach((x,i)=>x.serial=i+1);
   state.table.clear().rows.add(main).draw();
   renderMiniTable('clProductRows',r.products||[],['serial','product','quantity','amount']);
   renderMiniTable('clPaymentRows',r.payments||[],['serial','date','reference','payment_mode','amount']);renderPaymentDenoms();
   $('clProductTotal').textContent=cash((r.products||[]).reduce((sum,x)=>sum+Math.round(Number(x.amount)*100),0)/100);$('clPaymentTotal').textContent=cash(r.received_total);
   for(const [id,permission] of [['clExcel',7],['clPdf',8],['clPrint',9]])$(id).disabled=!allow(permission);
   if(state.table?._appControls){AppDataTable.applyExportPermissions(state.table,state.actions);state.table._appControls.exports.hidden=true;}
   icons();
 }
 async function report(){const customer=$('clCustomer').value,from=$('clFrom').value,to=$('clTo').value;
   if(!customer){showError('Select the Credit Customer Name.');return;}
   if(!from||!to||from>to){showError('Select a valid start and end date.');return;}
   setBusy(true);clearError();
   try{const params=new URLSearchParams({view:'report',group_id:customer,from,to,ledger_type:$('clLedgerType').value});const result=await App.api(API+'?'+params);
     renderReport(result.data||{});
   }catch(e){showError(e);}finally{setBusy(false);}
 }

 const clDenomValues=[500,200,100,50,20,10,5,2,1];
 function clDenomText(counts){return clDenomValues.filter(v=>Number(counts?.[v])>0).map(v=>'₹'+v+' × '+counts[v]).join(' · ');}
 function clDenomFields(grid,counts,onChange){grid.replaceChildren();for(const value of clDenomValues){const label=document.createElement('label');label.className='small';label.textContent='₹'+value;const input=document.createElement('input');input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min='0';input.max='999999999';input.step='1';input.placeholder='0';input.value=String(counts?.[value]||'');input.className='form-control form-control-sm';input.style.width='82px';input.dataset.value=value;input.addEventListener('input',onChange);label.append(input);grid.append(label);}}
 function clReadCounts(grid){const counts={};let total=0;for(const input of grid.querySelectorAll('[data-value]')){const raw=input.value||'0';if(!/^(?:0|[1-9][0-9]{0,8})$/.test(raw))throw Error('Denomination counts must be whole nonnegative numbers.');const n=Number(raw);if(n){counts[input.dataset.value]=n;total+=Number(input.dataset.value)*n;}}return {counts,total};}
 function clSyncDenom(reset=false){const grid=$('clDenomGrid'),wrap=$('clDenomWrap');const isCash=(state.options.payment_methods?.find(m=>String(m.id)===$('clPayMethod').value)?.method_code)==='CASH';wrap.hidden=!isCash;if(reset||!isCash||!grid.children.length){clDenomFields(grid,{},()=>{try{const d=clReadCounts(grid);$('clDenomTotal').textContent='Counted: ₹'+d.total.toFixed(2);if(d.total>0)$('clPayAmount').value=d.total.toFixed(2);}catch(e){window.showToast&&window.showToast(e.message,{type:'danger',duration:4});}});$('clDenomTotal').textContent='Counted: ₹0.00';}}
 function clPaymentCounts(){if($('clDenomWrap').hidden)return null;const d=clReadCounts($('clDenomGrid'));if(!d.total)return null;if(Number($('clPayAmount').value)!==d.total)throw Error('Denomination total must match payment amount.');return d.counts;}
 function renderPaymentDenoms(){const rows=$('clPaymentRows').children;for(const [i,p] of (state.report.payments||[]).entries()){const cell=rows[i]?.lastElementChild;if(!cell||!p.cash_only)continue;const panel=document.createElement('div');panel.className='small text-muted text-start mt-1';panel.textContent=clDenomText(p.denominations)||'Denominations not recorded';cell.append(panel);if(!state.options.denomination_edit_enabled)continue;
 const btn=document.createElement('button');btn.type='button';btn.className='btn btn-sm btn-outline-secondary mt-1';btn.textContent='Edit denominations';cell.append(btn);btn.addEventListener('click',()=>{btn.disabled=true;const grid=document.createElement('div');grid.className='d-flex flex-wrap gap-1';panel.replaceChildren(grid);clDenomFields(grid,p.denominations||{},()=>{});const save=document.createElement('button'),cancel=document.createElement('button');save.type=cancel.type='button';save.className='btn btn-sm btn-success mt-1';cancel.className='btn btn-sm btn-outline-secondary mt-1';save.textContent='Save counts';cancel.textContent='Cancel';panel.append(save,cancel);cancel.onclick=()=>renderReport(state.report);save.onclick=async()=>{save.disabled=true;try{const d=clReadCounts(grid);if(d.total&&d.total!==Number(p.amount))throw Error('Counts must equal the saved payment amount.');await App.api(PAY_API,{method:'POST',body:{operation:'correct_denominations',receipt_id:p.id,group_id:$('clCustomer').value,previous_amount:p.amount,previous_denominations:p.denominations??null,denominations:d.counts}});await report();}catch(e){showError(e);save.disabled=false;}};});}}
 function openPayment(){if(!state.options.payment_enabled)return;
   $('clPaymentForm').reset();clSyncDenom(true);$('clPayCustomer').value=$('clCustomer').value||'';
   const today=new Date();$('clPayDate').value=AppRuntime.workingDate();$('clPayDate').max=AppRuntime.actualToday();
   $('clPayTime').value=[String(today.getHours()).padStart(2,'0'),String(today.getMinutes()).padStart(2,'0')].join(':');
   if(state.options.employees.length===1)$('clPayEmployee').value=String(state.options.employees[0].id);
   state.requestNo=null;modal().show();
 }
 function newReceipt(){if(!window.crypto?.getRandomValues)throw Error('Secure browser randomness is unavailable.');
   const arr=new Uint8Array(8);crypto.getRandomValues(arr);
   return 'CR-'+$('clPayDate').value.replaceAll('-','')+'-'+[...arr].map(x=>x.toString(16).padStart(2,'0')).join('').toUpperCase();}
 async function collect(e){e.preventDefault();if(state.paying||!state.options.payment_enabled)return;
   if(!state.requestNo){try{state.requestNo=newReceipt();}catch(err){showError(err);return;}}
   state.paying=true;$('clPaySave').disabled=true;clearError();
   try{
     const customer=$('clPayCustomer').value;
     const result=await App.api(PAY_API,{method:'POST',body:{operation:'collect',group_id:customer,
       date:$('clPayDate').value,time:$('clPayTime').value,method_id:$('clPayMethod').value,
       amount:$('clPayAmount').value,payment_reference:$('clPayReference').value,
       employee_id:$('clPayEmployee').value,receipt_no:state.requestNo,denominations:clPaymentCounts()}});
     const paidDate=$('clPayDate').value;state.requestNo=null;modal().hide();$('clCustomer').value=customer;$('clCustomer')._globalSelect?.refresh();if(paidDate<$('clFrom').value)$('clFrom').value=paidDate;if(paidDate>$('clTo').value)$('clTo').value=paidDate;
     if(window.showToast)showToast(result.message||'Payment recorded.',{type:'success',duration:3});
     await report();
   }catch(err){showError(err);}finally{state.paying=false;$('clPaySave').disabled=false;}
 }
 function yesterday(date){const d=new Date(date+'T12:00:00');d.setDate(d.getDate()-1);return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');}
 async function openingInfo(){
   if(!canOpening()||!$('clCustomer').value)return;
   clearError();
   try{const r=await App.api(API+'?'+new URLSearchParams({view:'opening',group_id:$('clCustomer').value}));
     state.opening=r.data||{};
     $('clOpenDate').value=state.opening.opening_date||yesterday($('clFrom').value);
     $('clOpenAmount').value=Number(state.opening.opening_amount)?state.opening.opening_amount:'';
     $('clOpenSide').value=String(state.opening.balance_side||1);
     $('clOpenNotes').value=state.opening.notes||'';
     updateOpeningSide();
     if(!state.opening.exists&&!state.afterWarning)modalBy('clOpeningWarningModal').show();
     else modalBy('clOpeningModal').show();
   }catch(err){showError(err);}
 }
 function updateOpeningSide(){for(const type of [1,2]){$('clOpenSide'+type).classList.toggle('active',String(type)===$('clOpenSide').value);}}
 async function saveOpening(e){e.preventDefault();const btn=$('clOpenSave');btn.disabled=true;clearError();
   try{const body={operation:'save_opening',group_id:$('clCustomer').value,opening_date:$('clOpenDate').value,
     opening_amount:$('clOpenAmount').value.trim()||'0',balance_side:$('clOpenSide').value,notes:$('clOpenNotes').value};
     const r=await App.api(API,{method:'POST',body});modalBy('clOpeningModal').hide();
     if(window.showToast)showToast(r.message||'Opening balance saved.',{type:'success',duration:3});await report();
   }catch(err){showError(err);}finally{btn.disabled=false;}
 }
 async function slipActions(id,requested=''){clearError();
   try{const r=await App.api(API+'?'+new URLSearchParams({view:'slip',slip_id:id}));state.slip=r.data||{};
     const v=state.slip;if(String(v.group_id)!==$('clCustomer').value)throw Error('Selected slip does not belong to this customer.');
     $('clSlipSummary').textContent=v.customer_name+' • '+v.issue_no+' • '+cash(v.amount);
     $('clSlipEditBtn').disabled=!v.can_correct||!canSlip(3);
     $('clSlipCancelBtn').disabled=!v.can_correct||!canSlip(4);$('clSlipRestriction').hidden=!!v.can_correct;
     $('clAttachmentFile').value='';$('clAttachmentFile').disabled=!v.attachment_enabled||!canSlip(3)||Number(v.status)!==1;$('clAttachmentSave').disabled=$('clAttachmentFile').disabled;$('clAttachmentDownload').hidden=!v.attachment;
     $('clAttachmentName').textContent=v.attachment?.file_name||(!v.attachment_enabled?'Import the optional attachment SQL migration to enable uploads.':'No attachment saved.');
     if(requested==='edit'&&!$('clSlipEditBtn').disabled){fillEdit();modalBy('clSlipEditModal').show();}
     else if(requested==='delete'&&!$('clSlipCancelBtn').disabled){$('clCancelReason').value='';modalBy('clSlipCancelModal').show();}
     else modalBy('clSlipActionsModal').show();
   }catch(e){showError(e);}
 }
 function fillEdit(){const v=state.slip;if(!v)return;
   for(const [id,value] of Object.entries({clEditCustomer:v.customer_name,clEditSlipNo:v.issue_no,
     clEditFuel:v.fuel_name,clEditQty:v.quantity,clEditRate:v.rate,clEditAmount:v.amount,
     clEditVehicle:v.vehicle_no,clEditDriver:v.driver_name,clEditTerminal:v.terminal_bill_no,clEditNotes:v.notes}))$(id).value=value||'';
 }
 function editScaled(v,n,max){const m=String(v).trim().match(/^(\d+)(?:\.(\d+))?$/);if(!m||m[1].length>max||(m[2]||'').length>n)return null;return Number(m[1])*10**n+Number((m[2]||'').padEnd(n,'0'));}
 function editCalc(source,normalize=false){const rate=editScaled($('clEditRate').value,3,4);if(!rate)return;const q=$('clEditQty'),a=$('clEditAmount');if(source==='amount'&&!normalize){const cents=editScaled(a.value,2,8);const mills=cents>0?Math.floor((cents*10000+Math.floor(rate/2))/rate):0;q.value=mills>0&&mills<=99999999?(mills/1000).toFixed(3):'';}else{const mills=editScaled(q.value,3,5);a.value=mills>0?(Math.floor((mills*rate+5000)/10000)/100).toFixed(2):'';}}
 async function uploadAttachment(){const file=$('clAttachmentFile').files[0];if(!file||!state.slip){showError('Choose an attachment.');return;}if(file.size>2097152){showError('Attachment exceeds 2 MB.');return;}const btn=$('clAttachmentSave');btn.disabled=true;try{const body=new FormData();body.append('operation','upload_attachment');body.append('slip_id',state.slip.id);body.append('attachment',file);const res=await App.api(API,{method:'POST',body});state.slip.attachment=res.data;$('clAttachmentName').textContent=res.data.file_name;$('clAttachmentDownload').hidden=false;$('clAttachmentFile').value='';if(window.showToast)showToast('Attachment saved.',{type:'success'});}catch(e){showError(e);}finally{btn.disabled=false;}}
 async function downloadAttachment(){if(!state.slip?.attachment)return;try{const blob=await App.api(API+'?'+new URLSearchParams({view:'attachment',slip_id:state.slip.id}),{responseType:'blob'});const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download=state.slip.attachment.file_name;a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}catch(e){showError(e);}}
 async function saveSlip(e){e.preventDefault();if(!state.slip)return;const btn=$('clSlipSave');btn.disabled=true;clearError();
   try{const body={operation:'update_slip',slip_id:state.slip.id,snapshot:state.slip.snapshot,
     issue_no:$('clEditSlipNo').value,vehicle_no:$('clEditVehicle').value,driver_name:$('clEditDriver').value,
     terminal_bill_no:$('clEditTerminal').value,notes:$('clEditNotes').value,quantity:$('clEditQty').value,expected_amount:$('clEditAmount').value};
     const r=await App.api(API,{method:'POST',body});modalBy('clSlipEditModal').hide();state.slip=null;
     if(window.showToast)showToast(r.message||'Updated.',{type:'success',duration:3});await report();
   }catch(err){showError(err);}finally{btn.disabled=false;}
 }
 async function cancelSlip(e){e.preventDefault();if(!state.slip)return;const btn=$('clCancelSave');btn.disabled=true;clearError();
   try{const r=await App.api(API,{method:'POST',body:{operation:'cancel_slip',slip_id:state.slip.id,
     snapshot:state.slip.snapshot,reason:$('clCancelReason').value}});
     modalBy('clSlipCancelModal').hide();state.slip=null;
     if(window.showToast)showToast(r.message||'Cancelled.',{type:'success',duration:3});await report();
   }catch(err){showError(err);}finally{btn.disabled=false;}
 }
 function exportAs(index){if(!state.report||!state.table)return;try{state.table.button(index).trigger();}catch(e){showError('The export library could not generate this report.');}}
 async function initialize(){if(!App.requireAuth())return;
   if(!window.AppDataTable?.ensureAvailable?.()){showError('Shared ERP AppDataTable library is unavailable.');return;}
   initTable();
   const today=AppRuntime.workingDate();
   $('clFrom').value=today.slice(0,8)+'01';$('clTo').value=today;
   setBusy(true);
   try{const r=await App.api(API+'?view=options');state.options=r.data||{};state.actions=(state.options.allowed_actions||[]).map(Number);
     fillCustomers();
     for(const x of state.options.employees||[])setOption($('clPayEmployee'),x.id,x.name);
     for(const x of state.options.payment_methods||[])setOption($('clPayMethod'),x.id,x.method_name);
     const selected=<?= json_encode($selectedCreditGroup ? (string)$selectedCreditGroup : null) ?>;
     if(selected && (state.options.customers||[]).some(c=>String(c.id)===selected)){$('clCustomer').value=selected;$('clCustomer')._globalSelect?.refresh();const params=new URLSearchParams(location.search),clicked=params.get('date')||'';if(/^\d{4}-\d{2}-\d{2}$/.test(clicked)&&clicked<=AppRuntime.actualToday()&&!isNaN(Date.parse(clicked))){$('clFrom').value=clicked.slice(0,8)+'01';$('clTo').value=clicked.slice(0,7)===today.slice(0,7)&&today>=clicked?today:clicked;}const rangeFrom=params.get('from'),rangeTo=params.get('to');const validRangeDate=v=>/^\d{4}-\d{2}-\d{2}$/.test(v||'')&&v>='2000-01-01'&&v<=AppRuntime.actualToday()&&Number.isFinite(Date.parse(v))&&new Date(v).toISOString().slice(0,10)===v;const exactRange=validRangeDate(rangeFrom)&&validRangeDate(rangeTo)&&rangeFrom<=rangeTo;if(exactRange){$('clFrom').value=rangeFrom;$('clTo').value=rangeTo;}const account=(state.options.customers||[]).find(c=>String(c.id)===selected);if(!exactRange&&account?.opening_date&&$('clFrom').value<=account.opening_date&&account.opening_date<$('clTo').value){const d=new Date(account.opening_date+'T00:00:00Z');d.setUTCDate(d.getUTCDate()+1);$('clFrom').value=d.toISOString().slice(0,10);}await report();const slip=params.get('slip'),action=params.get('action');if(/^\d+$/.test(slip||'')&&['edit','delete'].includes(action))await slipActions(Number(slip),action);}
     syncAddLink();
   }catch(e){showError(e);}finally{setBusy(false);icons();}
 }
 document.addEventListener('DOMContentLoaded',()=>{
   $('clFilterForm').addEventListener('submit',e=>{e.preventDefault();report();});$('clCustomer').addEventListener('change',syncAddLink);
   $('clEditQty').addEventListener('input',()=>editCalc('qty'));$('clEditAmount').addEventListener('input',()=>editCalc('amount'));$('clEditAmount').addEventListener('blur',()=>editCalc('qty',true));$('clAttachmentSave').addEventListener('click',uploadAttachment);$('clAttachmentDownload').addEventListener('click',downloadAttachment);
   $('clLedgerTable').addEventListener('click',e=>{
      const opening=e.target.closest('[data-open-balance]');if(opening){openingInfo();return;}
      const slip=e.target.closest('[data-slip-id]');if(slip)slipActions(Number(slip.dataset.slipId));
   });
   $('clOpenSide1').addEventListener('click',()=>{$('clOpenSide').value='1';updateOpeningSide();});
   $('clOpenSide2').addEventListener('click',()=>{$('clOpenSide').value='2';updateOpeningSide();});
   $('clOpenUnderstand').addEventListener('click',()=>{state.afterWarning=true;modalBy('clOpeningWarningModal').hide();});
   $('clOpeningWarningModal').addEventListener('hidden.bs.modal',()=>{if(state.afterWarning)modalBy('clOpeningModal').show();});
   $('clOpenForm').addEventListener('submit',saveOpening);
   $('clSlipEditBtn').addEventListener('click',()=>{fillEdit();$('clSlipEditModal').dataset.pending='1';modalBy('clSlipActionsModal').hide();});
   $('clSlipActionsModal').addEventListener('hidden.bs.modal',()=>{if($('clSlipEditModal').dataset.pending==='1'){$('clSlipEditModal').dataset.pending='';modalBy('clSlipEditModal').show();}
     if($('clSlipCancelModal').dataset.pending==='1'){$('clSlipCancelModal').dataset.pending='';modalBy('clSlipCancelModal').show();}});
   $('clSlipCancelBtn').addEventListener('click',()=>{$('clCancelReason').value='';$('clSlipCancelModal').dataset.pending='1';modalBy('clSlipActionsModal').hide();});
   $('clSlipEditForm').addEventListener('submit',saveSlip);
   $('clSlipCancelForm').addEventListener('submit',cancelSlip);
   $('clCollectPayment').addEventListener('click',openPayment);
   $('clPaymentForm').addEventListener('submit',collect);$('clPayMethod').addEventListener('change',()=>clSyncDenom(true));
   $('clExcel').addEventListener('click',()=>exportAs(2));$('clPrint').addEventListener('click',()=>exportAs(4));$('clPdf').addEventListener('click',()=>exportAs(3));
   initialize();
 });
})();
</script>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div><script>/* Collect Payment now always opens the Credit Payments page, so Cash, Card, Cheque and Wallet are recorded the same way everywhere. */document.getElementById('clCollectPayment')?.addEventListener('click',function(e){e.preventDefault();e.stopImmediatePropagation();location.href='credit-payments.php'+location.search;},true);</script>
</body></html>
