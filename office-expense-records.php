<?php
/** Fuel Station ERP | Incomes / Expenses > Office Expenses. */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Office Expenses';
$common='assets/img/common/';
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
</head><body><div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script>
<script src="assets/js/datatable.js?v=20261229f"></script>
<!-- ERP page-head / right-aligned actions: uses the latest shared style.css. -->
<div class="page-head">
  <div><h1 class="oer-visual-heading"><img class="oer-icon" src="<?=web_h($common.'ledger.webp')?>" alt="" aria-hidden="true" width="38" height="38"><span>Office Expenses</span></h1></div>
  <div class="buttons oer-action-row d-flex flex-wrap gap-2 align-items-center justify-content-end ms-auto" role="group" aria-label="Office expense actions">
    <button type="button" class="btn btn-primary oer-visual-button" id="oerAddType"><img class="oer-icon" src="<?=web_h($common.'document.webp')?>" alt="" aria-hidden="true" width="24" height="24"> Add Expense Type</button>
    <button type="button" class="btn btn-secondary oer-visual-button" id="oerSalary"><img class="oer-icon" src="<?=web_h($common.'payment.webp')?>" alt="" aria-hidden="true" width="24" height="24"> Staff Salary</button>
    <button type="button" class="btn btn-success oer-visual-button" id="oerOpenReport"><img class="oer-icon" src="<?=web_h($common.'ledger.webp')?>" alt="" aria-hidden="true" width="24" height="24"> Expenses Report</button>
    <a href="lubes-credit-ledger.php" class="btn btn-warning oer-visual-button" title="Open the existing vendor opening-balance, purchase and payment ledger"><img class="oer-icon" src="<?=web_h($common.'credit-slip.webp')?>" alt="" aria-hidden="true" width="24" height="24"> Vendor Payment</a>
    <a href="module-dashboard.php" class="btn btn-outline-secondary btn-sm"><i data-lucide="arrow-left"></i> Back</a>
  </div>
</div>
<div id="oerMessage" role="alert" class="alert alert-danger" hidden></div>
<div class="card oer-entry-card mb-3">
  <div class="card-header d-flex align-items-center justify-content-between gap-2"><h2>Add Office Expenses</h2><div class="d-flex align-items-center gap-2"><label for="oerDate" class="form-label m-0">Date</label><input id="oerDate" type="date" class="form-control form-control-sm" style="width:155px" required></div></div>
  <div class="card-body">
    <div class="table-responsive"><table class="data-table oer-entry-table" data-no-responsive="1" aria-label="New office expenses"><thead><tr><th style="width:58px">SL No</th><th>Expense Type</th><th>Mode</th><th>Amount (₹)</th><th>Notes</th></tr></thead><tbody id="oerInputRows"><tr><td colspan="5" class="text-center py-4">Loading expense types…</td></tr></tbody></table></div>
    <div class="d-flex justify-content-center mt-3"><button type="button" id="oerSaveBatch" class="btn btn-primary" disabled><i data-lucide="check"></i> Save Expenses</button></div>
  </div>
</div>
<div class="card oer-history mb-3">
  <div class="card-header oer-summary"><h2>Office Expenses List</h2><div>Total: <strong id="oerTotal">₹0.00</strong></div></div>
  <div class="card-body">
    <div class="oer-filters">
      <label class="field">Start Date<input id="oerFrom" type="date" class="form-control"></label>
      <label class="field">End Date<input id="oerTo" type="date" class="form-control"></label>
      <label class="field">Expense Type<select id="oerKind" class="form-select"><option value="">All</option><option value="office">Office Expenses</option><option value="salary">Staff Salary</option></select></label>
    </div>
    <div class="table-responsive"><table id="oerHistoryTable" class="data-table" aria-label="Recorded office expenses"><thead><tr><th>SL No</th><th>Date</th><th>Expense Type</th><th>Added By</th><th>Mode</th><th class="text-end">Amount</th><th>Notes</th><th>Actions</th></tr></thead><tbody></tbody></table></div>
    
  </div>
</div>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div>

<div class="modal fade" id="oerTypesModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title oer-modal-title"><img class="oer-icon" src="<?=web_h($common.'document.webp')?>" alt="" width="32" height="32"> Office Expense Types</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">
 <form id="oerTypeForm" class="d-flex flex-wrap gap-2 mb-3"><input id="oerTypeName" class="form-control flex-grow-1" style="max-width:400px" maxlength="120" placeholder="Expense type name" required><button id="oerTypeSubmit" class="btn btn-primary" type="submit">Add Type</button></form>
 <div class="table-responsive"><table id="oerTypesTable" class="data-table"><thead><tr><th>SL No</th><th>Expense Type</th><th>Actions</th></tr></thead><tbody></tbody></table></div>
 </div></div></div></div>

<div class="modal fade" id="oerTypeEditModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="oerTypeEditForm"><div class="modal-header"><h5 class="modal-title">Edit Expense Type</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><label class="form-label" for="oerTypeEditName">Expense Type *</label><input id="oerTypeEditName" class="form-control" maxlength="120" required></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save Changes</button></div></form></div></div></div>
<div class="modal fade" id="oerTypeDeleteModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Delete Expense Type</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body" id="oerTypeDeleteText"></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" type="button" id="oerTypeDeleteConfirm">Delete</button></div></div></div></div>
<div class="modal fade" id="oerSalaryModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form id="oerSalaryForm"><div class="modal-header"><h5 class="modal-title oer-modal-title"><img class="oer-icon" src="<?=web_h($common.'customer.webp')?>" alt="" width="32" height="32"> Add Staff Salary</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">
<div class="row g-3"><div class="col-12"><label for="oerSalaryEmployee" class="form-label">Select Staff *</label><select id="oerSalaryEmployee" class="form-select" required></select></div><div class="col-6"><label for="oerSalaryDate" class="form-label">Date *</label><input id="oerSalaryDate" class="form-control" type="date" required></div><div class="col-6"><label for="oerSalaryMode" class="form-label">Mode *</label><select id="oerSalaryMode" class="form-select" required></select></div><div class="col-6"><label for="oerSalaryAmount" class="form-label">Amount *</label><input id="oerSalaryAmount" class="form-control" type="text" inputmode="decimal" data-validation="number" min="0.01" step="0.01" required></div><div class="col-6"><label for="oerSalaryRef" class="form-label">Reference</label><input id="oerSalaryRef" class="form-control" maxlength="100"></div><div class="col-12"><label for="oerSalaryNotes" class="form-label">Notes</label><textarea id="oerSalaryNotes" class="form-control" rows="2" maxlength="255"></textarea></div></div>
</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" id="oerSalarySubmit" class="btn btn-primary">Save Salary</button></div></form></div></div></div>

<div class="modal fade" id="oerReportModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title oer-modal-title"><img class="oer-icon" src="<?=web_h($common.'ledger.webp')?>" alt="" width="32" height="32"> Office Expenses Report</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">
<div class="oer-filters oer-report-filters">
 <label class="field"><span class="oer-report-field-label d-inline-flex align-items-center gap-2"><img src="<?=web_h($common.'calendar.webp')?>" alt="" aria-hidden="true" class="flex-shrink-0" width="26" height="26">Start Date</span><input type="date" id="oerReportFrom" class="form-control"></label>
 <label class="field"><span class="oer-report-field-label d-inline-flex align-items-center gap-2"><img src="<?=web_h($common.'calendar.webp')?>" alt="" aria-hidden="true" class="flex-shrink-0" width="26" height="26">End Date</span><input type="date" id="oerReportTo" class="form-control"></label>
 <label class="field"><span class="oer-report-field-label d-inline-flex align-items-center gap-2"><img src="<?=web_h($common.'payment.webp')?>" alt="" aria-hidden="true" class="flex-shrink-0" width="26" height="26">Payment Mode</span><select id="oerReportMode" class="form-select"></select></label>
 <label class="field"><span class="oer-report-field-label d-inline-flex align-items-center gap-2"><img src="<?=web_h($common.'document.webp')?>" alt="" aria-hidden="true" class="flex-shrink-0" width="26" height="26">Expense Type</span><select id="oerReportType" class="form-select"></select></label>
</div>
<div class="d-flex justify-content-end mb-2"><button id="oerRunReport" class="btn btn-primary oer-report-icon-button d-inline-flex align-items-center justify-content-center gap-2" type="button"><img src="<?=web_h($common.'ledger.webp')?>" alt="" aria-hidden="true" class="flex-shrink-0 bg-white rounded p-1" width="27" height="27"> Show Report</button></div>
<div class="table-responsive"><table id="oerReportTable" class="data-table"><thead><tr><th>Date</th><th>Expense Type</th><th>Added By</th><th>Mode</th><th class="text-end">Amount</th><th>Notes</th></tr></thead><tbody></tbody></table></div><div class="text-end fw-bold mt-3">Total: <span id="oerReportTotal">₹0.00</span></div>
</div><div class="modal-footer"><button type="button" id="oerCSV" class="btn btn-outline-primary oer-report-icon-button d-inline-flex align-items-center justify-content-center gap-2"><img src="<?=web_h($common.'document.webp')?>" alt="" aria-hidden="true" class="flex-shrink-0" width="23" height="23"> Download CSV</button><button type="button" id="oerPrint" class="btn btn-outline-primary oer-report-icon-button d-inline-flex align-items-center justify-content-center gap-2"><img src="<?=web_h($common.'ledger.webp')?>" alt="" aria-hidden="true" class="flex-shrink-0" width="23" height="23"> Print / PDF</button><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div></div></div></div>
<script src="assets/js/appearance.js"></script>
<script>
(() => {
'use strict';
const $=id=>document.getElementById(id), R={types:[],methods:[],employees:[],actions:[],revision:0,items:[],report:[],busy:false,masterActions:[],typeTarget:0,historyTable:null,typesTable:null,reportTable:null};
const monetary=n=>'₹'+Number(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
const can=n=>R.actions.includes(n), masterCan=n=>R.masterActions.includes(n);
const icon=()=>window.lucide?.createIcons?.();
const tell=(msg,error=false)=>{
 const details=String(msg||'Unknown error.');
 const m=$('oerMessage');
 // Error toasts remain open long enough to read SQLSTATE and copy the message.
 if(window.showToast){m.hidden=true;m.textContent='';window.showToast(details,{type:error?'danger':'success',title:error?'Office Expenses - Error':undefined,duration:error?14:3});}
 else {m.hidden=!error;m.textContent=error?details:'';if(!error)window.alert(details);}
};
const show=id=>{if(!window.bootstrap?.Modal)throw new Error('Bootstrap modal not loaded. Refresh the page.');window.bootstrap.Modal.getOrCreateInstance($(id)).show();};
const hide=id=>window.bootstrap?.Modal?.getOrCreateInstance($(id))?.hide();
function el(tag,text,cls){const n=document.createElement(tag);if(text!==undefined)n.textContent=String(text);if(cls)n.className=cls;return n;}

const esc=v=>String(v??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
function datatable(selector,options){
 if(!window.AppDataTable?.ensureAvailable?.())throw Error('The shared ERP DataTable component could not load.');
 const dt=AppDataTable.init(selector,{serverSide:false,autoWidth:false,pageLength:15,appPageLengths:[10,15,25,50,100],appSearch:false,language:{emptyTable:'No records found.'},...options});
 if(!dt)throw Error('Unable to initialise the expense records table.');
 // Match credit-customers.php: the ERP toolbar stays, but the duplicate
 // Search control is never shown. Some older AppDataTable versions ignore
 // appSearch:false, so remove just that optional control when present.
 if(dt._appControls?.searchRow) dt._appControls.searchRow.remove();
 return dt;
}
function setupTables(){
 R.historyTable=datatable('#oerHistoryTable',{order:[[1,'desc']],columns:[
  {data:null,orderable:false,searchable:false,render:(_v,t,r,m)=>t==='display'?m.row+1:0},
  {data:'expense_date',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
  {data:'description',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
  {data:'added_by',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
  {data:'method_name',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
  {data:'amount',className:'text-end',render:(v,t)=>t==='display'?esc(monetary(v)):Number(v||0)},
  {data:'notes',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
  {data:null,orderable:false,searchable:false,render:(_v,t,r)=>{
   if(t!=='display')return '';
   return Number(r.status)===2?'<span class="badge text-bg-secondary">Cancelled</span>':
    '<button type="button" class="btn btn-sm btn-outline-danger" data-oer-cancel="'+Number(r.id)+'" '+(!can(4)?'disabled':'')+'>Cancel</button>';
  }}
 ]});
 R.typesTable=datatable('#oerTypesTable',{appSearch:false,pageLength:10,order:[[1,'asc']],columns:[
  {data:null,orderable:false,searchable:false,render:(_v,t,r,m)=>t==='display'?m.row+1:0},
  {data:'name',render:(v,t)=>t==='display'?esc(v||''):(v||'')},
  {data:null,orderable:false,searchable:false,render:(_v,t,r)=>{
   if(t!=='display')return '';
   return '<div class="table-action-icons"><button type="button" class="table-icon-action" data-oer-edit-type="'+Number(r.id)+'" title="Edit" '+(!masterCan(3)?'disabled':'')+'><span aria-hidden="true">✎</span></button>'+ 
   '<button type="button" class="table-icon-action danger" data-oer-delete-type="'+Number(r.id)+'" title="Delete" '+(!masterCan(4)?'disabled':'')+'><span aria-hidden="true">×</span></button></div>';
  }}
 ]});
 R.reportTable=datatable('#oerReportTable',{pageLength:25,appPageLengths:[10,25,50,100],order:[[0,'desc']],columns:[
  {data:'expense_date',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
  {data:'description',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
  {data:'added_by',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
  {data:'method_name',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
  {data:'amount',className:'text-end',render:(v,t)=>t==='display'?esc(monetary(v)):Number(v||0)},
  {data:'notes',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')}
 ]});
 $('oerHistoryTable').addEventListener('click',e=>{
  const b=e.target.closest('[data-oer-cancel]');if(!b)return;
  const r=R.items.find(x=>Number(x.id)===Number(b.dataset.oerCancel));if(r)cancelRecord(r);
 });
 $('oerTypesTable').addEventListener('click',e=>{
  const edit=e.target.closest('[data-oer-edit-type]'),del=e.target.closest('[data-oer-delete-type]');
  const b=edit||del;if(!b)return;
  const r=R.types.find(x=>Number(x.id)===Number(edit?edit.dataset.oerEditType:del.dataset.oerDeleteType));if(!r)return;
  R.typeTarget=r.id;
  if(edit){$('oerTypeEditName').value=r.name;$('oerTypesModal').addEventListener('hidden.bs.modal',()=>show('oerTypeEditModal'),{once:true});}
  else{$('oerTypeDeleteText').textContent='Delete expense type “'+r.name+'”? Existing saved transactions will not be deleted.';$('oerTypesModal').addEventListener('hidden.bs.modal',()=>show('oerTypeDeleteModal'),{once:true});}
  hide('oerTypesModal');
 });
 ['oerTypesModal','oerReportModal'].forEach(id=>$(id).addEventListener('shown.bs.modal',()=>{
  const t=id==='oerTypesModal'?R.typesTable:R.reportTable;
  t?.columns?.adjust?.();
 }));
}

function opts(select,items,label,value){select.replaceChildren(new Option(label||'Select',''));for(const r of items)select.add(new Option(String(r[label==='All'?'method_name':'name']||r.name||r.method_name||'—'),String(r[value])));}
function methodOptions(selected){const sel=el('select',undefined,'form-select oer-row-mode');sel.append(new Option('Select mode',''));for(const m of R.methods)sel.append(new Option(m.method_name,String(m.id)));if(selected)sel.value=selected;return sel;}
function input(v='',type='text',cls='form-control'){const n=el('input',undefined,cls);n.type=type==='number'?'text':type;if(type==='number'){n.inputMode='decimal';n.setAttribute('data-validation','number');}n.value=v;return n;}
function fields(){
 const body=$('oerInputRows');body.replaceChildren();
 if(!R.types.length){const tr=el('tr'),td=el('td','No office expense types yet. Add a type to begin.','text-center py-4');td.colSpan=5;tr.append(td);body.append(tr);return;}
 R.types.forEach((r,i)=>{
  const tr=el('tr');tr.dataset.typeId=r.id;
  const cells=[el('td',i+1),el('td',r.name),el('td'),el('td'),el('td')];
  const mode=methodOptions();mode.dataset.field='method';cells[2].append(mode);
  const amt=input('','number','form-control oer-row-amt');amt.min='.01';amt.step='.01';amt.placeholder='0.00';amt.dataset.field='amount';cells[3].append(amt);
  const ref=input('','text','form-control mt-1');ref.maxLength=100;ref.placeholder='Payment reference';ref.dataset.field='reference';ref.hidden=true;cells[2].append(ref);mode.addEventListener('change',()=>{const m=R.methods.find(x=>String(x.id)===mode.value);ref.hidden=!m||Number(m.requires_reference)!==1;if(ref.hidden)ref.value='';});
  const notes=input('','text','form-control oer-row-notes');notes.maxLength=255;notes.placeholder='Notes';notes.dataset.field='notes';cells[4].append(notes);
  tr.append(...cells);body.append(tr);
 });
 $('oerSaveBatch').disabled=!can(2);
}
function setupSelects(){
 const salEmp=$('oerSalaryEmployee');salEmp.replaceChildren(new Option('Select staff',''));for(const v of R.employees)salEmp.add(new Option(v.name,String(v.id)));
 const salMode=$('oerSalaryMode');salMode.replaceChildren(new Option('Select method',''));for(const m of R.methods)salMode.add(new Option(m.method_name,String(m.id)));
 const mode=$('oerReportMode');mode.replaceChildren(new Option('All','0'));for(const m of R.methods)mode.add(new Option(m.method_name,String(m.id)));
 const typ=$('oerReportType');typ.replaceChildren(new Option('All','0'));for(const t of R.types)typ.add(new Option(t.name,String(t.id)));
 fields();
 $('oerSalary').disabled=!can(2);$('oerAddType').disabled=false;
 $('oerCSV').disabled=!can(6);$('oerPrint').disabled=!can(9)&&!can(8);
}
async function loadSetup(){
 const r=await App.api('api/office-expense-records.php?view=setup'),d=r.data||{};
 R.types=d.types||[];R.methods=d.methods||[];R.employees=d.employees||[];R.actions=(d.allowed_actions||[]).map(Number);
 setupSelects();
}
async function loadMaster(){
 const r=await App.api('api/office-expenses.php'),d=r.data||{};R.masterActions=(d.allowed_actions||[]).map(Number);R.revision=Number(d.revision||0);R.types=d.items||[];setupSelects();paintTypes();
}
function paintTypes(){
 if(R.typesTable)R.typesTable.clear().rows.add(R.types).draw(false);
 $('oerTypeName').disabled=!masterCan(2);$('oerTypeSubmit').disabled=!masterCan(2);
}
async function saveMaster(operation,details){try{await App.api('api/office-expenses.php',{method:'POST',body:{operation,revision:R.revision,...details}});await loadMaster();tell('Expense type updated.');return true;}catch(e){tell(e.message||'Expense type update failed.',true);return false;}}
function listQuery(extra={}){
 const p=new URLSearchParams({view:'report',from:$('oerFrom').value,to:$('oerTo').value,...extra});return 'api/office-expense-records.php?'+p;
}
async function loadList(){
 try{const r=await App.api(listQuery()),d=r.data||{};R.items=d.rows||[];paintList();}
 catch(e){tell(e.message||'Failed to load expenses.',true);}
}
function paintList(){
 const kind=$('oerKind').value;
 const rows=R.items.filter(r=>!kind||r.expense_kind===kind);
 if(R.historyTable)R.historyTable.clear().rows.add(rows).draw();
 const cents=rows.reduce((sum,r)=>sum+(Number(r.status)===1?Math.round(Number(r.amount||0)*100):0),0);
 $('oerTotal').textContent=monetary(cents/100);
}
async function cancelRecord(r){if(!can(4)||!window.confirm('Cancel this expense? The transaction remains in history.'))return;
 try{await App.api('api/office-expense-records.php',{method:'POST',body:{operation:'cancel',id:r.id}});tell('Expense cancelled.');await loadList();}catch(e){tell(e.message||'Unable to cancel.',true);}}
async function saveBatch(){if(!can(2)||R.busy)return;
 const rows=[...$('oerInputRows').querySelectorAll('tr[data-type-id]')],items=[];
 for(const row of rows){const v=n=>row.querySelector(`[data-field="${n}"]`)?.value.trim()||'',amount=v('amount');if(amount===''||Number(amount)===0)continue;
  if(!Number.isFinite(Number(amount))||Number(amount)<=0){tell('Enter a valid amount.',true);return;}
  const method=R.methods.find(m=>String(m.id)===v('method'));if(!method){tell('Select a payment method for every amount.',true);return;}
  if(Number(method.requires_reference)===1&&!v('reference')){tell('Reference number is required for '+method.method_name+'.',true);return;}
  if(!row.dataset.token)row.dataset.token=crypto.randomUUID();
  items.push({expense_type_id:Number(row.dataset.typeId),amount,payment_method_id:Number(method.id),reference_no:v('reference'),notes:v('notes'),request_token:row.dataset.token});
 }
 if(!items.length){tell('Enter at least one expense amount.',true);return;}
 if(!$('oerDate').value){tell('Choose expense date.',true);return;}
 R.busy=true;$('oerSaveBatch').disabled=true;
 try{const r=await App.api('api/office-expense-records.php',{method:'POST',body:{operation:'save_batch',expense_date:$('oerDate').value,items}});tell(r.message||'Expenses saved.');fields();await loadList();}
 catch(e){tell(e.message||'Could not save office expenses.',true);}
 finally{R.busy=false;$('oerSaveBatch').disabled=!can(2);}
}
async function saveSalary(event){event.preventDefault();const form=$('oerSalaryForm');if(window.Validation&&!window.Validation.checkNumbers(form))return;if(!form.reportValidity())return;
 const mode=R.methods.find(x=>String(x.id)===$('oerSalaryMode').value);if(!mode)return;
 if(Number(mode.requires_reference)&&!$('oerSalaryRef').value.trim()){tell('Payment reference required for this mode.',true);return;}
 const body={operation:'save_salary',employee_id:Number($('oerSalaryEmployee').value),expense_date:$('oerSalaryDate').value,payment_method_id:Number(mode.id),amount:$('oerSalaryAmount').value,reference_no:$('oerSalaryRef').value.trim(),notes:$('oerSalaryNotes').value.trim(),request_token:form.dataset.token||crypto.randomUUID()};form.dataset.token=body.request_token;
 $('oerSalarySubmit').disabled=true;
 try{const r=await App.api('api/office-expense-records.php',{method:'POST',body});tell(r.message||'Salary payment saved.');hide('oerSalaryModal');form.reset();delete form.dataset.token;await loadList();}
 catch(e){tell(e.message||'Salary payment failed.',true);}
 finally{$('oerSalarySubmit').disabled=false;}
}
async function runReport(){
 const p=new URLSearchParams({view:'report',from:$('oerReportFrom').value,to:$('oerReportTo').value,payment_method_id:$('oerReportMode').value,expense_type_id:$('oerReportType').value});
 try{
  const r=await App.api('api/office-expense-records.php?'+p),d=r.data||{};
  R.report=d.rows||[];
  if(R.reportTable)R.reportTable.clear().rows.add(R.report).draw();
  $('oerReportTotal').textContent=monetary(d.total);
 }catch(e){tell(e.message||'Unable to create report.',true);}
}
function csv(){if(!can(6))return;const clean=v=>{let s=String(v==null?'':v);if(/^[=+\-@\t\r]/.test(s))s="'"+s;return '"'+s.replace(/"/g,'""')+'"';};
 const data=[['Date','Expense','Added By','Mode','Amount','Notes','Status'],...R.report.map(r=>[r.expense_date,r.description,r.added_by||'',r.method_name||'',r.amount,r.notes||'',Number(r.status)===1?'Posted':'Cancelled'])];
 const blob=new Blob(['\ufeff'+data.map(r=>r.map(clean).join(',')).join('\r\n')],{type:'text/csv;charset=utf-8'});const url=URL.createObjectURL(blob),a=el('a');a.href=url;a.download='office-expenses.csv';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
}
function printReport(){
 if(!can(8)&&!can(9))return;
 const w=window.open('','_blank','width=1060,height=780');
 if(!w){tell('Please allow popups to print the expense report.',true);return;}
 w.document.open();w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Office Expenses Report</title><style>body{font:13px Arial,sans-serif;padding:24px;color:#172033}h1{text-align:center;font-size:20px}table{width:100%;border-collapse:collapse}th,td{padding:8px;border:1px solid #dae4f0;text-align:left}th{background:#eef3f9}.total{text-align:right;font-weight:bold;margin-top:15px}@media print{body{padding:0}}</style></head><body><h1>Office Expenses Report</h1><p id="period"></p><table><thead><tr><th>Date</th><th>Expense Type</th><th>Added By</th><th>Payment Mode</th><th>Amount</th><th>Notes</th><th>Status</th></tr></thead><tbody id="reportBody"></tbody></table><p class="total" id="reportTotal"></p></body></html>');w.document.close();
 w.document.getElementById('period').textContent=$('oerReportFrom').value+' to '+$('oerReportTo').value;
 const body=w.document.getElementById('reportBody');let total=0;
 R.report.forEach(r=>{const tr=w.document.createElement('tr');[r.expense_date,r.description,r.added_by||'—',r.method_name||'—',monetary(r.amount),r.notes||'—',Number(r.status)===1?'Posted':'Cancelled'].forEach(v=>{const td=w.document.createElement('td');td.textContent=String(v);tr.append(td);});body.append(tr);if(Number(r.status)===1)total+=Math.round(Number(r.amount)*100);});
 w.document.getElementById('reportTotal').textContent='Total: '+monetary(total/100);
 w.focus();w.print();
}
function start(){const local=AppRuntime.workingDate();$('oerDate').value=local;$('oerTo').value=local;$('oerSalaryDate').value=local;$('oerFrom').value=local.slice(0,8)+'01';$('oerReportFrom').value=$('oerFrom').value;$('oerReportTo').value=local;
 const dsrDate=new URLSearchParams(location.search).get('date')||'';if(/^\d{4}-\d{2}-\d{2}$/.test(dsrDate)&&dsrDate<=local&&Number.isFinite(Date.parse(dsrDate))&&new Date(dsrDate).toISOString().slice(0,10)===dsrDate){$('oerFrom').value=$('oerTo').value=$('oerReportFrom').value=$('oerReportTo').value=dsrDate;}
 $('oerAddType').onclick=async()=>{try{await loadMaster();show('oerTypesModal');}catch(e){tell(e.message||'Unable to open types.',true);}};
 $('oerTypeForm').onsubmit=async e=>{e.preventDefault();if(!masterCan(2))return;const name=$('oerTypeName').value.trim();if(name){await saveMaster('create',{name});$('oerTypeName').value='';}};
 $('oerTypeEditForm').onsubmit=async e=>{e.preventDefault();if(!masterCan(3))return;if(await saveMaster('update',{id:R.typeTarget,name:$('oerTypeEditName').value.trim()}))hide('oerTypeEditModal');};
 $('oerTypeDeleteConfirm').onclick=async()=>{if(!masterCan(4))return;if(await saveMaster('delete',{id:R.typeTarget}))hide('oerTypeDeleteModal');};
 $('oerSalary').onclick=()=>show('oerSalaryModal');$('oerSalaryForm').onsubmit=saveSalary;
 $('oerSaveBatch').onclick=saveBatch;$('oerFrom').onchange=loadList;$('oerTo').onchange=loadList;
 $('oerKind').onchange=paintList;
 $('oerOpenReport').onclick=()=>{show('oerReportModal');runReport();};$('oerRunReport').onclick=runReport;
 $('oerCSV').onclick=csv;$('oerPrint').onclick=printReport;
 try{setupTables();}catch(e){tell(e.message||'Could not load DataTables.',true);return;}
 Promise.all([loadSetup(),loadList()]).catch(e=>tell(e.message||'Office expenses failed to load.',true));icon();
}
document.addEventListener('DOMContentLoaded',start);
})();
</script>
</body></html>
