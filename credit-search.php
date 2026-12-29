<?php
/** Fuel Station ERP | Credits Sales -> Search | Existing theme + shared AppDataTable. */
declare(strict_types=1);
require_once __DIR__ . '/include/web-config.php';
$mode=(string)($_GET['mode']??'slip');if(!in_array($mode,['slip','vehicle'],true))$mode='slip';
$pageTitle=$mode==='vehicle'?'Search Vehicle Number':'Search Credit Slip / Bill Number';
$initialCustomer=substr(trim((string)($_GET['ref']??'')),0,400);
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=web_h($pageTitle)?> · <?=web_h(app_name())?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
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
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229e"></script>
<div class="page-head d-flex flex-wrap align-items-center justify-content-between gap-3">
 <div><h1 class="ui-visual-heading"><img src="assets/img/common/search.webp" alt="" aria-hidden="true"><span><?=web_h($pageTitle)?></span></h1></div>
 <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 ms-auto ui-visual-actions">
  <a href="credit-sales.php" class="btn btn-outline-secondary"><i data-lucide="arrow-left"></i> Back</a>
  <?php if($mode==='slip'): ?><a class="btn btn-primary ui-visual-button" href="credit-search.php?mode=vehicle"><img src="assets/img/common/vehicle.webp" alt="" aria-hidden="true"> Vehicle No Search</a>
  <?php else: ?><a class="btn btn-primary ui-visual-button" href="credit-search.php?mode=slip"><img src="assets/img/common/credit-slip.webp" alt="" aria-hidden="true"> Slip / Bill Search</a><?php endif; ?>
 </div>
</div>
<div id="crsError" class="alert alert-danger" role="alert" hidden></div>
<div class="card mb-3"><div class="card-body">
<?php if($mode==='slip'): ?>
 <form id="crsForm" class="row row-cols-1 row-cols-md-2 row-cols-xl-6 g-3 align-items-end">
  <div class="col"><label for="crsFrom" class="form-label">Start Date *</label><div class="ui-visual-control"><img src="assets/img/common/calendar.webp" alt="" aria-hidden="true"><input id="crsFrom" type="date" class="form-control" required></div></div>
  <div class="col"><label for="crsTo" class="form-label">End Date *</label><div class="ui-visual-control"><img src="assets/img/common/calendar.webp" alt="" aria-hidden="true"><input id="crsTo" type="date" class="form-control" required></div></div>
  <div class="col"><label for="crsCustomer" class="form-label">Customer Name</label><div class="ui-visual-control"><img src="assets/img/common/customer-group.webp" alt="" aria-hidden="true"><select id="crsCustomer" class="form-select"><option value="">All Customers</option></select></div></div>
  <div class="col"><label for="crsNumber" class="form-label">Credit Slip / Bill No</label><input id="crsNumber" class="form-control" maxlength="50" autocomplete="off"></div>
  <div class="col"><label for="crsShift" class="form-label">Duty Shift No</label><input id="crsShift" class="form-control" inputmode="numeric" maxlength="16" autocomplete="off"></div>
  <div class="col"><button id="crsGo" class="btn btn-success w-100 ui-visual-button" type="submit"><img src="assets/img/common/search.webp" alt="" aria-hidden="true"> Search</button></div>
 </form>
<?php else: ?>
 <form id="crsForm" class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 align-items-end">
  <div class="col"><label for="crsFrom" class="form-label">Start Date *</label><div class="ui-visual-control"><img src="assets/img/common/calendar.webp" alt="" aria-hidden="true"><input id="crsFrom" type="date" class="form-control" required></div></div>
  <div class="col"><label for="crsTo" class="form-label">End Date *</label><div class="ui-visual-control"><img src="assets/img/common/calendar.webp" alt="" aria-hidden="true"><input id="crsTo" type="date" class="form-control" required></div></div>
  <div class="col"><label for="crsScope" class="form-label">Search By</label><select id="crsScope" class="form-select"><option value="customer">In Customer Vehicles</option><option value="slips">In Credit Slips</option><option value="both">Both</option></select></div>
  <div class="col"><label for="crsVehicle" class="form-label">Vehicle Number *</label><div class="ui-visual-control"><img src="assets/img/common/vehicle.webp" alt="" aria-hidden="true"><input id="crsVehicle" class="form-control" maxlength="30" autocomplete="off" required></div></div>
  <div class="col"><button id="crsGo" class="btn btn-success w-100 ui-visual-button" type="submit"><img src="assets/img/common/search.webp" alt="" aria-hidden="true"> Search</button></div>
 </form>
<?php endif; ?>
</div></div>
<div id="crsResults" hidden><div class="card table-card"><div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2"><h2 class="ui-visual-heading"><img src="assets/img/common/search.webp" alt="" aria-hidden="true"><span>Search Results</span></h2><strong id="crsCount">0 records</strong></div>
<div class="table-scroll"><table id="crsTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Type</th><th>Date</th><th>Slip / Bill No</th><th>Customer</th><th>Vehicle No</th><th>Product</th><th>Qty</th><th>Amount</th><th>Duty Shift</th><th>Status</th><th>Action</th></tr></thead><tbody></tbody></table></div>
</div></div>
<?php require __DIR__.'/model/credit-search-modals.php'; ?>
<script>
(function(){'use strict';
const MODE=<?=json_encode($mode)?>, PRESELECT=<?=json_encode($initialCustomer,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT)?>;
const E=id=>document.getElementById(id),esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const icons=()=>window.lucide?.createIcons?.();
const money=v=>'₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
const day=s=>{const v=String(s||'');return /^\d{4}-\d{2}-\d{2}$/.test(v)?v.split('-').reverse().join('-'):'—';};
const today=()=>new Date().toLocaleDateString('en-CA',{timeZone:'Asia/Kolkata'});
function moveDays(d,n){const x=new Date(d+'T12:00:00');x.setDate(x.getDate()+n);return x.getFullYear()+'-'+String(x.getMonth()+1).padStart(2,'0')+'-'+String(x.getDate()).padStart(2,'0');}
const state={table:null,rows:[],allowed:[]};
function fail(msg){E('crsError').textContent=msg||'';E('crsError').hidden=!msg;}
function validRef(r){return /^r1\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/.test(String(r||''));}
const customerLink=r=>validRef(r)?'credit-customer-detail.php?ref='+encodeURIComponent(r):'credit-customers.php';
const invoiceLink=r=>validRef(r)?'credit-invoices.php?view=bill&ref='+encodeURIComponent(r):'credit-invoices.php';
function textField(label,value){return '<div class="col"><div class="kpi-label">'+esc(label)+'</div><div class="fw-semibold">'+esc(value??'—')+'</div></div>';}
function openDetail(index){const r=state.rows[index];if(!r||r.kind!=='SLIP')return;
 E('crsSlipDetails').innerHTML=textField('Customer',r.customer_name)+textField('Slip No',r.number)+textField('Date',day(r.date))+
 textField('Fuel',r.fuel_name)+textField('Qty (L)',r.quantity)+textField('Rate (₹/L)',r.rate)+
 textField('Amount',money(r.amount))+textField('Vehicle',r.vehicle_no||'—')+
 textField('Driver',r.driver_name||'—')+textField('Cashier',r.cashier||'—')+
 textField('Duty Shift',r.shift||'—')+textField('Status',r.status);
 E('crsCustomerOpen').href=customerLink(r.customer_ref);
 E('crsBillOpen').href=invoiceLink(r.invoice_ref);E('crsBillOpen').hidden=!validRef(r.invoice_ref);
 window.bootstrap.Modal.getOrCreateInstance(E('crsSlipModal')).show();icons();}
function tableInit(){
 if(!window.AppDataTable?.ensureAvailable?.())throw Error('Shared AppDataTable could not load.');
 state.table=AppDataTable.init('#crsTable',{serverSide:false,searching:false,appSearch:false,autoWidth:false,pageLength:25,order:[],data:[],appPageLengths:[10,25,50,100],
  buttons:[
   {extend:'copyHtml5',text:'Copy',exportOptions:{columns:[1,2,3,4,5,6,7,8,9,10]}},
   {extend:'csvHtml5',text:'CSV',filename:'Credit Search Results',exportOptions:{columns:[1,2,3,4,5,6,7,8,9,10]}},
   {extend:'excelHtml5',text:'Excel',title:'Credit Search Results',exportOptions:{columns:[1,2,3,4,5,6,7,8,9,10]}},
   {extend:'pdfHtml5',text:'PDF',title:'Credit Search Results',orientation:'landscape',pageSize:'A3',exportOptions:{columns:[1,2,3,4,5,6,7,8,9,10]}},
   {extend:'print',text:'Print',exportOptions:{columns:[1,2,3,4,5,6,7,8,9,10]}}
  ],
  columns:[
   {data:null,orderable:false,searchable:false,render:(_v,t,_r,m)=>t==='display'?m.row+m.settings._iDisplayStart+1:''},
   {data:'kind',render:(v,t)=>t==='display'?'<span class="badge '+(v==='SLIP'?'bg-primary':v==='BILL'?'bg-info':'bg-secondary')+'">'+esc(v)+'</span>':v},
   {data:'date',render:(v,t)=>t==='display'?day(v):v||''},
   {data:'number',render:(v,t)=>t==='display'?esc(v||'—'):v||''},
   {data:'customer_name',render:(v,t,r)=>t==='display'?'<div class="ui-visual-customer"><img src="assets/img/common/customer.webp" alt="" aria-hidden="true"><span><a href="'+customerLink(r.customer_ref)+'" class="text-primary fw-semibold">'+esc(v)+'</a></span></div>':v},
   {data:'vehicle_no',render:(v,t)=>t==='display'?esc(v||'—'):v||''},
   {data:'fuel_name',render:(v,t,r)=>t==='display'?esc(v||r.beneficiary_name||'—'):v||''},
   {data:'quantity',className:'text-end',render:(v,t)=>t==='display'?esc(v||'—'):Number(v||0)},
   {data:'amount',className:'text-end',render:(v,t)=>t==='display'?(v?money(v):'—'):Number(v||0)},
   {data:'shift',render:(v,t)=>t==='display'?esc(v||'—'):v||''},
   {data:'status',render:(v,t)=>t==='display'?'<span class="badge '+(v==='Posted'||v==='Final'||v==='Active'?'bg-success':v==='Cancelled'?'bg-danger':'bg-warning')+'">'+esc(v)+'</span>':v},
   {data:null,orderable:false,searchable:false,render:(_v,t,r,m)=>{if(t!=='display')return '';
     if(r.kind==='SLIP')return '<button type="button" class="btn btn-info btn-sm" data-crs-detail="'+m.row+'"><i data-lucide="eye"></i> View</button>';
     if(r.kind==='BILL')return '<a class="btn btn-primary btn-sm" href="'+invoiceLink(r.invoice_ref)+'"><i data-lucide="file-text"></i> View Bill</a>';
     return '<a class="btn btn-outline-primary btn-sm" href="'+customerLink(r.customer_ref)+'"><i data-lucide="user-round"></i> Customer</a>';
   }}
  ],language:{emptyTable:'No matching records found.'}
 });
 // Buttons visibility follows existing numeric export permissions; do not enable exports by default.
 AppDataTable.applyExportPermissions(state.table,state.allowed);
 E('crsTable').addEventListener('click',e=>{const b=e.target.closest('[data-crs-detail]');if(b)openDetail(Number(b.dataset.crsDetail));});
 window.jQuery('#crsTable').on('draw.dt',icons);
}
async function search(){
 fail('');const from=E('crsFrom').value,to=E('crsTo').value;
 if(!from||!to||from>to){fail('Select a valid Start Date and End Date.');return;}
 const params={view:'search',mode:MODE,from,to};
 if(MODE==='slip')Object.assign(params,{customer_ref:E('crsCustomer').value,number:E('crsNumber').value.trim(),shift:E('crsShift').value.trim()});
 else Object.assign(params,{scope:E('crsScope').value,vehicle_no:E('crsVehicle').value.trim()});
 if(MODE==='vehicle'&&!params.vehicle_no){fail('Enter a Vehicle Number.');return;}
 const btn=E('crsGo');btn.disabled=true;
 try{
  const resp=await App.api('api/credit-search.php?'+new URLSearchParams(params));const data=resp.data||{};
  state.rows=data.rows||[];
  E('crsResults').hidden=false;
  E('crsCount').textContent=(data.total||0)+' Records · '+(data.counts?.slips||0)+' Slips · '+(data.counts?.bills||0)+' Bills · '+(data.counts?.vehicles||0)+' Vehicles';
  if(!state.table)tableInit();
  state.table.clear().rows.add(state.rows).draw();
  AppDataTable.applyExportPermissions(state.table,state.allowed);icons();
 }catch(err){fail(err.message||'Unable to search records.');}
 finally{btn.disabled=false;}
}
async function boot(){
 E('crsTo').value=AppRuntime.workingDate();E('crsFrom').value=moveDays(AppRuntime.workingDate(),-365);
 try{const result=await App.api('api/credit-search.php?view=options');const data=result.data||{};
  state.allowed=(data.allowed_actions||[]).map(Number);
  if(E('crsCustomer')){
   const select=E('crsCustomer');select.innerHTML='<option value="">All Customers</option>'+
     (data.customers||[]).map(c=>'<option value="'+esc(c.ref)+'">'+esc(c.name)+'</option>').join('');
   if(PRESELECT&&[...select.options].some(o=>o.value===PRESELECT))select.value=PRESELECT;
  }
 }catch(err){fail(err.message||'Unable to load search filters.');E('crsGo').disabled=true;}
 E('crsForm').addEventListener('submit',e=>{e.preventDefault();search();});
 icons();
}
document.addEventListener('DOMContentLoaded',boot);
})();
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
