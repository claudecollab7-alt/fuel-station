<?php
/** Fuel Station ERP | Incomes / Expenses > Cashier Expenses and report.
 * The report is read-only; transactions are posted in Cashier Shift Closing.
 */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$reportMode=($_GET['view']??'')==='report';
$pageTitle=$reportMode?'Cashier Expenses Report':'Cashier Expenses';
$common='assets/img/common/';
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="<?=web_h(app_theme_color())?>">
<title><?=web_h($pageTitle)?> · <?=web_h(app_name())?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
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
<script src="assets/js/datatable.js?v=20261229c"></script>
<script src="assets/js/appearance.js"></script>

<!-- Same header and button layout as Office Expenses / Credit Customers. -->
<div class="page-head">
 <div>
  <h1 class="oer-visual-heading">
   <img class="oer-icon" src="<?=web_h($common.'document.webp')?>" width="38" height="38" alt="" aria-hidden="true">
   <span><?=web_h($pageTitle)?> : <span id="cePageTotal" class="text-primary">₹0.00</span></span>
  </h1>
 </div>
 <div class="buttons oer-action-row d-flex flex-wrap gap-2 align-items-center justify-content-end ms-auto">
 <?php if (!$reportMode): ?>
  <a class="btn btn-success oer-visual-button" href="cashier-expenses.php?view=report"><img class="oer-icon" src="<?=web_h($common.'ledger.webp')?>" width="26" height="26" alt="" aria-hidden="true"> Cashier Expenses Report</a>
  <button class="btn btn-primary oer-visual-button" type="button" id="ceOpenTypes" disabled><img class="oer-icon" src="<?=web_h($common.'document.webp')?>" width="26" height="26" alt="" aria-hidden="true"> Add New Expense Type</button>
  <a class="btn btn-outline-secondary" href="module-dashboard.php"><i data-lucide="arrow-left"></i> Back</a>
 <?php else: ?>
  <a class="btn btn-outline-secondary" href="cashier-expenses.php"><i data-lucide="arrow-left"></i> Cashier Expenses</a>
 <?php endif; ?>
 </div>
</div>
<div id="ceError" class="alert alert-danger" role="alert" hidden></div>

<div class="card mb-3">
 <div class="card-body">
  <form id="ceFilterForm" autocomplete="off">
   <?php if ($reportMode): ?>
   <div class="row row-cols-1 row-cols-md-2 row-cols-xl-6 g-3 align-items-end">
    <div class="col">
     <div class="ce-filter-field d-flex flex-column gap-2">
      <label class="ce-filter-label form-label fw-bold text-body mb-0" for="ceFrom">Start Date <span class="text-danger">*</span></label>
      <div class="ce-input-row d-flex align-items-center gap-2 w-100">
       <img class="ce-filter-icon oer-icon flex-shrink-0" src="<?=web_h($common.'calendar.webp')?>" width="32" height="32" alt="" aria-hidden="true">
       <input type="date" id="ceFrom" class="form-control flex-grow-1" style="min-width:0" required>
      </div>
     </div>
    </div>
    <div class="col">
     <div class="ce-filter-field d-flex flex-column gap-2">
      <label class="ce-filter-label form-label fw-bold text-body mb-0" for="ceTo">End Date <span class="text-danger">*</span></label>
      <div class="ce-input-row d-flex align-items-center gap-2 w-100">
       <img class="ce-filter-icon oer-icon flex-shrink-0" src="<?=web_h($common.'calendar.webp')?>" width="32" height="32" alt="" aria-hidden="true">
       <input type="date" id="ceTo" class="form-control flex-grow-1" style="min-width:0" required>
      </div>
     </div>
    </div>
   <?php else: ?>
   <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 align-items-end">
   <?php endif; ?>
    <div class="col">
     <div class="ce-filter-field d-flex flex-column gap-2">
      <label class="ce-filter-label form-label fw-bold text-body mb-0" for="ceCashier">Cashier Name</label>
      <div class="ce-input-row d-flex align-items-center gap-2 w-100">
       <img class="ce-filter-icon oer-icon flex-shrink-0" src="<?=web_h($common.'customer-group.webp')?>" width="32" height="32" alt="" aria-hidden="true">
       <select id="ceCashier" class="form-select flex-grow-1" style="min-width:0"><option value="0">All</option></select>
      </div>
     </div>
    </div>
    <?php if ($reportMode): ?>
    <div class="col">
     <div class="ce-filter-field d-flex flex-column gap-2">
      <label class="ce-filter-label form-label fw-bold text-body mb-0" for="ceShift">Shift</label>
      <div class="ce-input-row d-flex align-items-center gap-2 w-100">
       <img class="ce-filter-icon oer-icon flex-shrink-0" src="<?=web_h($common.'calendar.webp')?>" width="32" height="32" alt="" aria-hidden="true">
       <select id="ceShift" class="form-select flex-grow-1" style="min-width:0"><option value="0">All</option></select>
      </div>
     </div>
    </div>
    <?php endif; ?>
    <div class="col">
     <div class="ce-filter-field d-flex flex-column gap-2">
      <label class="ce-filter-label form-label fw-bold text-body mb-0" for="ceType">Expense Type</label>
      <div class="ce-input-row d-flex align-items-center gap-2 w-100">
       <img class="ce-filter-icon oer-icon flex-shrink-0" src="<?=web_h($common.'document.webp')?>" width="32" height="32" alt="" aria-hidden="true">
       <select id="ceType" class="form-select flex-grow-1" style="min-width:0"><option value="">All</option></select>
      </div>
     </div>
    </div>
    <div class="col d-flex align-items-end">
     <button id="ceShow" class="btn btn-success w-100" type="submit"><i data-lucide="search"></i> <?= $reportMode?'Show Report':'Show Result'?></button>
    </div>
   </div>
  </form>
 </div>
</div>

<div class="card table-card oer-history">
 <div class="card-header d-flex justify-content-between align-items-center gap-2 flex-wrap">
  <h2><?= $reportMode?'Cashier Expenses Report':'Cashier Expenses List' ?></h2>
  <div class="oer-summary">Total: <strong id="ceListTotal">₹0.00</strong></div>
 </div>
 <div class="card-body">
  <div class="table-responsive">
   <table class="data-table" id="ceTable" aria-label="Cashier expense records" style="width:100%">
    <thead><tr>
     <th>SL No</th><?php if($reportMode): ?><th>Date</th><?php endif; ?><th>Cashier Name</th><th>Expense Type</th><th class="text-end">Amount</th><th>Notes</th>
    </tr></thead><tbody></tbody>
   </table>
  </div>
  <p class="text-muted small mt-3 mb-0">Cashier expenses are recorded in the existing Shift Closing workflow. This page does not create a second expense transaction.</p>
 </div>
</div>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div>

<?php if (!$reportMode): ?>
<!-- Manage the EXISTING Office Expenses category master: used by Shift Closing too. -->
<div class="modal fade" id="ceTypesModal" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title oer-modal-title"><img class="oer-icon" src="<?=web_h($common.'document.webp')?>" width="34" height="34" alt="" aria-hidden="true"> Add New Attender Expense</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body">
   <form id="ceTypeForm" autocomplete="off">
    <label class="form-label fw-semibold" for="ceTypeName">Enter Expense Name <span class="text-danger">*</span></label>
    <input type="text" id="ceTypeName" class="form-control" placeholder="Enter expense name" maxlength="120" required>
    <input type="hidden" id="ceEditId" value="">
    <div class="d-flex flex-wrap gap-2 justify-content-center mt-3">
     <button type="submit" class="btn btn-success" id="ceTypeSubmit" disabled><i data-lucide="check"></i> Save</button>
     <button type="button" class="btn btn-outline-secondary" id="ceCancelEdit" hidden>Cancel Edit</button>
    </div>
   </form>
   <h6 class="text-center mt-4 mb-3">AVAILABLE EXPENSES</h6>
   <div class="table-responsive"><table class="data-table" id="ceTypesTable" aria-label="Available cashier expense names"><thead><tr><th style="width:65px">SL No</th><th>Expense Type</th><th>Actions</th></tr></thead><tbody id="ceTypesRows"></tbody></table></div>
   <p class="small text-muted mt-2 mb-0">These names are shared with Office Expenses and Cashier Shift Closing. Deleting a name will not delete historical expenses.</p>
  </div>
  <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div>
 </div></div>
</div>
<div class="modal fade" id="ceDeleteModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Delete Expense Type</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body" id="ceDeleteText"></div>
 <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-danger" id="ceDeleteConfirm">Delete</button></div>
</div></div></div>
<?php endif; ?>

<script>
(function(){'use strict';
 const API='api/cashier-expenses.php';
 const MASTER='api/office-expenses.php';
 const REPORT=<?= $reportMode?'true':'false' ?>;
 const $=id=>document.getElementById(id);
 const S={table:null,rows:[],types:[],cashiers:[],shifts:[],masterActions:[],masterRevision:0,masterItems:[],allowed:[],busy:false,deleteId:0};
 const esc=v=>String(v??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
 const money=n=>'₹'+Number(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const canMaster=id=>S.masterActions.includes(id);
 const icons=()=>{try{window.lucide?.createIcons();}catch(_e){}};
 function notice(message,kind='danger'){
  const msg=String(message||'Unable to process request.');
  const alert=$('ceError');if(alert){alert.textContent=kind==='success'?'':msg;alert.hidden=kind==='success';}
  if(typeof window.showToast==='function')window.showToast(msg,{type:kind,duration:5});
 }
 function setBusy(value){S.busy=value;$('ceShow').disabled=value;const b=$('ceTypeSubmit');if(b)b.disabled=value||!canMaster($('ceEditId').value?3:2);}
 function dates(){
  if(!REPORT)return;
  const today=AppRuntime.workingDate(),local=new Date(today+'T12:00:00Z');
  const prev=new Date(local);prev.setFullYear(prev.getFullYear()-1);
  $('ceFrom').value=prev.toISOString().slice(0,10);$('ceTo').value=today;
  const dsrDate=new URLSearchParams(location.search).get('date')||'';
  if(/^\d{4}-\d{2}-\d{2}$/.test(dsrDate)&&Number.isFinite(Date.parse(dsrDate))&&new Date(dsrDate).toISOString().slice(0,10)===dsrDate&&dsrDate<=today){$('ceFrom').value=dsrDate;$('ceTo').value=dsrDate;}
 }
 function rebuild(id,items,placeholder,selected){
  const select=$(id);if(!select)return;const existing=selected===undefined?select.value:selected;
  select.replaceChildren(new Option(placeholder, id==='ceType'?'':'0'));
  for(const x of items)select.add(new Option(x.name,String(x.id??x.name)));
  if([...select.options].some(x=>x.value===existing))select.value=existing;
 }
 function populateFilters(){
  rebuild('ceCashier',S.cashiers,'All');
  if(REPORT)rebuild('ceShift',S.shifts,'All');
  const types=S.types.map(x=>({name:x.name}));
  rebuild('ceType',types,'All');
 }
 function initTable(){
  const columns=[
   {data:null,orderable:false,searchable:false,render:()=>''},
   ...(REPORT?[{data:'date',render:(v,t)=>t==='display'?esc(displayDate(v)):v}]:[]),
   {data:'cashier_name',render:(v,t,r)=>t==='display'?esc(v)+(REPORT? ' <span class="text-muted">('+esc(r.shift_name||'')+')</span>':''):v},
   {data:'expense_type',render:(v,t)=>t==='display'?esc(v):v},
   {data:'amount',className:'text-end',render:(v,t)=>t==='display'?esc(money(v)):Number(v||0)},
   {data:'notes',render:(v,t)=>t==='display'?esc(v||'—'):v||''}
  ];
  S.table=AppDataTable.init('#ceTable',{
   data:[],serverSide:false,searching:true,appSearch:false,autoWidth:false,
   pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],
   order:REPORT?[[1,'desc']]:[[1,'asc']],columns,
   language:{emptyTable:'No cashier expenses found.'}
  });
  window.jQuery('#ceTable').on('draw.dt',()=>{
   const info=S.table.page.info();S.table.column(0,{page:'current'}).nodes().each((cell,i)=>{cell.textContent=String(info.start+i+1);});
  });
 }
 function displayDate(value){const p=String(value||'').split('-');return p.length===3?p[2]+'-'+p[1]+'-'+p[0]:value;}
 async function loadSetup(){
  const r=await App.api(API+'?view=setup'),d=r.data||{};
  S.cashiers=d.cashiers||[];S.shifts=d.shifts||[];S.types=d.types||[];
  S.allowed=(d.allowed_actions||[]).map(Number);
  S.masterActions=(d.master_actions||[]).map(Number);
  if(!REPORT){$('ceOpenTypes').disabled=!canMaster(1);$('ceOpenTypes').title=canMaster(1)?'Manage existing expense names':'Office Expense Types master permission required';}
  populateFilters();
 }
 function requestUrl(){
  const p=new URLSearchParams({view:'rows',cashier_id:$('ceCashier').value,expense_type:$('ceType').value});
  if(REPORT){p.set('shift_id',$('ceShift').value);p.set('from',$('ceFrom').value);p.set('to',$('ceTo').value);}
  return API+'?'+p.toString();
 }
 async function loadRows(){
  if(REPORT && $('ceFrom').value>$('ceTo').value){notice('Start Date must not be after End Date.');return;}
  setBusy(true);
  try{
   const response=await App.api(requestUrl()),data=response.data||{};
   S.rows=Array.isArray(data.rows)?data.rows:[];
   S.table.clear().rows.add(S.rows).draw();
   $('cePageTotal').textContent=money(data.total);$('ceListTotal').textContent=money(data.total);
   // Keep historical expense categories selectable after they are renamed or retired.
   const known=new Set(S.types.map(x=>x.name.toLocaleLowerCase()));
   for(const label of data.historical_types||[]){if(!known.has(String(label).toLocaleLowerCase())){known.add(String(label).toLocaleLowerCase());S.types.push({id:0,name:String(label)});}}
   populateFilters();$('ceError').hidden=true;icons();
  }catch(e){notice(e.message||'Unable to load cashier expenses.');}
  finally{setBusy(false);}
 }
 function modal(id){return bootstrap.Modal.getOrCreateInstance($(id));}
 function resetTypeForm(){if(REPORT)return;$('ceTypeForm').reset();$('ceEditId').value='';$('ceTypeSubmit').textContent='Save';$('ceCancelEdit').hidden=true;$('ceTypeSubmit').disabled=S.busy||!canMaster(2);}
 function paintTypes(){
  if(REPORT)return;const tbody=$('ceTypesRows');tbody.replaceChildren();
  if(!S.masterItems.length){const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=3;td.className='text-center py-3';td.textContent='No expense types configured.';tr.append(td);tbody.append(tr);return;}
  S.masterItems.forEach((x,i)=>{
   const tr=document.createElement('tr'),num=document.createElement('td'),name=document.createElement('td'),acts=document.createElement('td');
   num.textContent=i+1;name.textContent=x.name;
   const group=document.createElement('div');group.className='table-action-icons';
   const edit=document.createElement('button');edit.type='button';edit.className='table-icon-action success';edit.title='Edit '+x.name;edit.disabled=!canMaster(3);edit.innerHTML='<i data-lucide="square-pen"></i>';
   edit.addEventListener('click',()=>{$('ceEditId').value=String(x.id);$('ceTypeName').value=x.name;$('ceTypeSubmit').textContent='Update';$('ceCancelEdit').hidden=false;$('ceTypeSubmit').disabled=!canMaster(3);$('ceTypeName').focus();});
   const del=document.createElement('button');del.type='button';del.className='table-icon-action danger';del.title='Delete '+x.name;del.disabled=!canMaster(4);del.innerHTML='<i data-lucide="trash-2"></i>';
   del.addEventListener('click',()=>{S.deleteId=Number(x.id);$('ceDeleteText').textContent='Delete the expense type “'+x.name+'”? Existing shift expenses will not be deleted.';const parent=$('ceTypesModal');parent.addEventListener('hidden.bs.modal',function next(){parent.removeEventListener('hidden.bs.modal',next);modal('ceDeleteModal').show();},{once:true});modal('ceTypesModal').hide();});
   group.append(edit,del);acts.append(group);tr.append(num,name,acts);tbody.append(tr);
  });icons();
 }
 async function loadMaster(){
  const r=await App.api(MASTER),d=r.data||{};S.masterItems=d.items||[];S.masterRevision=Number(d.revision||0);
  S.masterActions=(d.allowed_actions||[]).map(Number);paintTypes();resetTypeForm();
 }
 async function saveType(e){
  e.preventDefault();if(S.busy)return;
  const id=Number($('ceEditId').value||0);const name=$('ceTypeName').value.trim();if(!name||(!canMaster(id?3:2)))return;
  setBusy(true);
  try{
   const r=await App.api(MASTER,{method:'POST',body:{operation:id?'update':'create',id:id||undefined,name,revision:S.masterRevision}});
   notice(r.message||'Expense type saved.','success');await loadMaster();await loadSetup();await loadRows();paintTypes();
  }catch(err){notice(err.message||'Unable to save expense type.');}
  finally{setBusy(false);}
 }
 async function deleteType(){
  if(!S.deleteId||!canMaster(4)||S.busy)return;setBusy(true);
  try{
   const r=await App.api(MASTER,{method:'POST',body:{operation:'delete',id:S.deleteId,revision:S.masterRevision}});
   notice(r.message||'Expense type deleted.','success');modal('ceDeleteModal').hide();await loadMaster();await loadSetup();await loadRows();
  }catch(err){notice(err.message||'Unable to delete expense type.');}
  finally{S.deleteId=0;setBusy(false);}
 }
 function wire(){
  $('ceFilterForm').addEventListener('submit',e=>{e.preventDefault();if(!e.currentTarget.reportValidity())return;loadRows();});
  if(!REPORT){
   $('ceOpenTypes').addEventListener('click',async()=>{try{await loadMaster();modal('ceTypesModal').show();}catch(e){notice(e.message||'Unable to open the Expense Types master.');}});
   $('ceTypeForm').addEventListener('submit',saveType);
   $('ceCancelEdit').addEventListener('click',resetTypeForm);
   $('ceDeleteConfirm').addEventListener('click',deleteType);
   $('ceDeleteModal').addEventListener('hidden.bs.modal',()=>{modal('ceTypesModal').show();});
  }
 }
 document.addEventListener('DOMContentLoaded',async()=>{
  if(!App.requireAuth())return;
  if(!window.AppDataTable?.ensureAvailable?.())return;
  dates();initTable();wire();icons();
  try{await loadSetup();await loadRows();}catch(e){notice(e.message||'Unable to load Cashier Expenses.');}
 });
})();
</script>
</body></html>
