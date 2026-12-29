<?php
/** Fuel Station ERP | Incomes / Expenses > All Income.
 * Uses the latest approved shared style.css and AppDataTable.
 */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='All Income';
$common='assets/img/common/';
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=web_h($pageTitle)?> · <?=web_h(app_name())?></title>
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
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/datatable.js?v=20261229b"></script>

<div class="page-head">
 <div><h1 class="ui-visual-heading"><img src="<?=web_h($common.'ledger.webp')?>" alt="" aria-hidden="true"><span>All Income</span></h1></div>
 <div class="buttons ui-visual-actions" aria-label="Income actions">
   <button class="btn btn-primary ui-visual-button" type="button" id="aiOpenTypes"><img src="<?=web_h($common.'document.webp')?>" alt="" aria-hidden="true">Add Income Type</button>
   <button class="btn btn-success ui-visual-button" type="button" id="aiOpenReport"><img src="<?=web_h($common.'ledger.webp')?>" alt="" aria-hidden="true">All Incomes Report</button>
   <a href="module-dashboard.php" class="btn btn-outline-secondary"><i data-lucide="arrow-left"></i> Back</a>
 </div>
</div>
<div id="aiError" class="alert alert-danger" role="alert" hidden></div>

<div class="card mb-3" id="aiEntryCard">
 <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
  <h2>Add Other Income</h2>
  <div class="d-flex align-items-center gap-2">
   <label for="aiDate" class="fw-semibold mb-0">Date</label><input class="form-control form-control-sm" type="date" id="aiDate" required>
  </div>
 </div>
 <div class="card-body">
  <div class="table-responsive"><table class="data-table oer-entry-table" aria-label="Enter other income" id="aiEntryTable">
   <thead><tr><th style="width:58px">SL No</th><th>Income Type</th><th>Mode &amp; Details</th><th>Amount (₹)</th><th>Notes / Staff</th></tr></thead>
   <tbody id="aiInputRows"><tr><td colspan="5" class="text-center py-3">Loading income types…</td></tr></tbody>
  </table></div>
  <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
   <span class="small text-muted">Only fill rows with an amount; empty rows are ignored.</span>
   <button id="aiSave" class="btn btn-primary" type="button" disabled><i data-lucide="check-circle"></i> Save Income</button>
  </div>
 </div>
</div>

<div class="card table-card mb-3" id="aiHistoryCard">
 <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
  <h2>Income Receipts List</h2><div class="oer-summary">Total Receipts: <strong id="aiHistoryTotal">₹0.00</strong></div>
 </div>
 <div class="card-body">
  <form id="aiHistoryForm" class="row row-cols-1 row-cols-md-3 g-3 align-items-end mb-3">
   <div class="col"><label for="aiHistoryFrom" class="form-label fw-semibold text-body">Start Date</label><div class="ui-visual-control"><img src="<?=web_h($common.'calendar.webp')?>" alt="" aria-hidden="true"><input type="date" id="aiHistoryFrom" class="form-control" required></div></div>
   <div class="col"><label for="aiHistoryTo" class="form-label fw-semibold text-body">End Date</label><div class="ui-visual-control"><img src="<?=web_h($common.'calendar.webp')?>" alt="" aria-hidden="true"><input type="date" id="aiHistoryTo" class="form-control" required></div></div>
   <div class="col"><button type="submit" class="btn btn-success w-100"><i data-lucide="search"></i> Show Result</button></div>
  </form>
  <div class="table-responsive"><table id="aiHistoryTable" class="data-table" aria-label="Other income history" style="width:100%">
   <thead><tr><th>SL No</th><th>Date</th><th>Income Type</th><th>Mode</th><th>Amount</th><th>Staff / Notes</th><th>Added By</th></tr></thead><tbody></tbody>
  </table></div>
  <p class="text-muted small mt-2 mb-0">This register records other income receipts. Fuel sales and credit collections stay in their original modules to avoid double counting. Petrocard recharges and recovery receipts should be classified correctly in accounting.</p>
 </div>
</div>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div>

<!-- Income type manager – add, edit and delete with existing ERP modal design. -->
<div class="modal fade" id="aiTypesModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title oer-modal-title"><img class="oer-icon" src="<?=web_h($common.'document.webp')?>" alt="" aria-hidden="true"> Add Other Income Type</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body">
  <form id="aiTypeForm"><label class="form-label fw-semibold text-body" for="aiTypeName">Enter Other Income Name <span class="text-danger">*</span></label>
   <input id="aiTypeName" class="form-control" type="text" maxlength="120" autocomplete="off" required placeholder="Enter income type name">
   <input type="hidden" id="aiEditTypeId">
   <div class="d-flex justify-content-center flex-wrap gap-2 mt-3"><button class="btn btn-success" id="aiTypeSubmit" type="submit" disabled><i data-lucide="check"></i> Save</button><button class="btn btn-outline-secondary" type="button" id="aiCancelTypeEdit" hidden>Cancel Edit</button></div>
  </form>
  <p id="aiTypeAccessNote" class="alert alert-warning small mt-3 mb-2" role="status" hidden></p>
  <h6 class="mt-4 mb-2 text-center fw-bold text-body">AVAILABLE INCOMES</h6>
  <div class="table-responsive"><table id="aiTypesTable" class="data-table" style="width:100%"><thead><tr><th>SL No</th><th>Other Income Type</th><th>Actions</th></tr></thead><tbody></tbody></table></div>
  <p class="small text-muted mt-2">Special recovery types preserve their underlying accounting code even if renamed. Categories with receipts cannot be deleted.</p>
 </div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Close</button></div>
</div></div></div>
<div class="modal fade" id="aiDeleteModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Delete Income Type</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body" id="aiDeleteText"></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger" type="button" id="aiDeleteYes">Delete</button></div>
</div></div></div>

<!-- All Income Report: compact professional images, no duplicate search. -->
<div class="modal fade" id="aiReportModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title oer-modal-title"><img class="oer-icon" src="<?=web_h($common.'ledger.webp')?>" alt="" aria-hidden="true"> All Incomes Report</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body">
  <form id="aiReportForm" class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 align-items-end mb-3">
   <div class="col"><label for="aiReportFrom" class="form-label fw-semibold text-body">Start Date</label><div class="ui-visual-control"><img src="<?=web_h($common.'calendar.webp')?>" alt="" aria-hidden="true"><input type="date" id="aiReportFrom" class="form-control" required></div></div>
   <div class="col"><label for="aiReportTo" class="form-label fw-semibold text-body">End Date</label><div class="ui-visual-control"><img src="<?=web_h($common.'calendar.webp')?>" alt="" aria-hidden="true"><input type="date" id="aiReportTo" class="form-control" required></div></div>
   <div class="col"><label for="aiReportMode" class="form-label fw-semibold text-body">Mode</label><div class="ui-visual-control"><img src="<?=web_h($common.'payment.webp')?>" alt="" aria-hidden="true"><select id="aiReportMode" class="form-select"><option value="0">All</option></select></div></div>
   <div class="col"><label for="aiReportType" class="form-label fw-semibold text-body">Income Type</label><div class="ui-visual-control"><img src="<?=web_h($common.'document.webp')?>" alt="" aria-hidden="true"><select id="aiReportType" class="form-select"><option value="0">All</option></select></div></div>
   <div class="col ms-auto"><button type="submit" class="btn btn-success w-100"><i data-lucide="search"></i> Show Report</button></div>
  </form>
  <div id="aiPrintArea">
   <div class="table-responsive"><table id="aiReportTable" class="data-table" style="width:100%"><thead><tr><th>Date</th><th>Income Type</th><th>Added By</th><th>Mode</th><th>Amount</th><th>Notes</th></tr></thead><tbody></tbody></table></div>
   <div class="oer-summary mt-3 justify-content-end"><span>Total Receipts:</span> <strong id="aiReportTotal">₹0.00</strong></div>
  </div>
 </div>
 <div class="modal-footer d-flex flex-wrap justify-content-end gap-2">
  <button id="aiCSV" class="btn btn-outline-primary ui-visual-button" type="button"><img src="<?=web_h($common.'document.webp')?>" alt="" aria-hidden="true"> Download CSV</button>
  <button id="aiPrint" class="btn btn-outline-primary ui-visual-button" type="button"><img src="<?=web_h($common.'ledger.webp')?>" alt="" aria-hidden="true"> Print / PDF</button>
  <button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Close</button>
 </div>
</div></div></div>

<script src="assets/js/appearance.js"></script>
<script>
(function(){'use strict';
 const API='api/all-income.php', $=id=>document.getElementById(id);
 const S={types:[],methods:[],employees:[],banks:[],wallets:[],cards:[],actions:[],revision:0,table:null,masterTable:null,reportTable:null,reportRows:[],busy:false,targetType:0};
 const esc=v=>String(v??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
 const money=n=>'₹'+Number(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const icons=()=>{try{window.lucide?.createIcons();}catch(_e){}};
 const can=id=>S.actions.includes(id);
 const modal=id=>bootstrap.Modal.getOrCreateInstance($(id));
 function notify(msg,kind='danger'){
  const a=$('aiError');a.textContent=kind==='danger'?msg:'';a.hidden=kind!=='danger';
  if(typeof window.showToast==='function')window.showToast(msg,{type:kind,duration:6});
 }
 function setBusy(value){
  S.busy=value;
  $('aiSave').disabled=value||!can(2);
  $('aiTypeSubmit').disabled=value||!can($('aiEditTypeId').value?3:2);
  $('aiDeleteYes').disabled=value||!can(4);
 }
 function option(select,text,value){select.add(new Option(String(text),String(value)));}
 function rebuild(id,list,label='All',selected='0'){
  const s=$(id);if(!s)return;s.replaceChildren(new Option(label,label==='All'?'0':''));
  for(const r of list)option(s,r.method_name||r.name,r.id);
  if([...s.options].some(x=>x.value===String(selected)))s.value=String(selected);
 }
 function dt(selector,opts){
  const table=AppDataTable.init(selector,{serverSide:false,autoWidth:false,searching:true,appSearch:false,pageLength:15,lengthMenu:[[10,15,25,50,100],[10,15,25,50,100]],language:{emptyTable:'No records found.'},...opts});
  if(!table)throw Error('Unable to initialize income DataTable.');
  if(table._appControls?.searchRow)table._appControls.searchRow.remove();
  return table;
 }
 function setupTables(){
  S.table=dt('#aiHistoryTable',{order:[[1,'desc']],columns:[
   {data:null,orderable:false,searchable:false,render:()=>''},
   {data:'income_date',render:(v,t)=>t==='display'?esc(v):v},
   {data:'income_type',render:(v,t)=>t==='display'?esc(v):v},
   {data:'method_name',render:(v,t)=>t==='display'?esc(v):v},
   {data:'amount',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)},
   {data:null,render:(_v,t,r)=>t==='display'?esc([r.employee_name,r.notes].filter(Boolean).join(' · ')||'—'):[r.employee_name,r.notes].filter(Boolean).join(' ')},
   {data:'added_by',render:(v,t)=>t==='display'?esc(v):v}
  ]});
  window.jQuery('#aiHistoryTable').on('draw.dt',()=>{
   const info=S.table.page.info();S.table.column(0,{page:'current'}).nodes().each((cell,i)=>{cell.textContent=String(info.start+i+1);});
  });
  S.masterTable=dt('#aiTypesTable',{pageLength:10,order:[[1,'asc']],columns:[
   {data:null,orderable:false,searchable:false,render:()=>''},
   {data:'name',render:(v,t)=>t==='display'?esc(v):v},
   {data:null,orderable:false,searchable:false,render:(_v,t,r)=>{
    if(t!=='display')return '';
    const protectedType=r.code==='salary_return'||r.code==='shortage_return';
    const editTip=can(3)?'Edit income type':'Update permission is not enabled for All Income';
    const deleteTip=protectedType?'Linked return types cannot be deleted':(can(4)?'Delete income type':'Delete permission is not enabled for All Income');
    return '<div class="table-action-icons">'+
     '<button type="button" class="table-icon-action" data-ai-edit="'+Number(r.id)+'" aria-label="'+esc(editTip)+'" title="'+esc(editTip)+'" '+(!can(3)?'disabled':'')+'><i data-lucide="pencil"></i></button>'+ 
     '<button type="button" class="table-icon-action danger" data-ai-delete="'+Number(r.id)+'" aria-label="'+esc(deleteTip)+'" title="'+esc(deleteTip)+'" '+(!can(4)||protectedType?'disabled':'')+'><i data-lucide="trash-2"></i></button></div>';
   }}
  ]});
  window.jQuery('#aiTypesTable').on('draw.dt',()=>{const info=S.masterTable.page.info();S.masterTable.column(0,{page:'current'}).nodes().each((cell,i)=>{cell.textContent=String(info.start+i+1);});icons();});
  S.reportTable=dt('#aiReportTable',{pageLength:25,order:[[0,'desc']],columns:[
   {data:'income_date',render:(v,t)=>t==='display'?esc(v):v},
   {data:'income_type',render:(v,t)=>t==='display'?esc(v):v},
   {data:'added_by',render:(v,t)=>t==='display'?esc(v):v},
   {data:'method_name',render:(v,t)=>t==='display'?esc(v):v},
   {data:'amount',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)},
   {data:null,render:(_v,t,r)=>t==='display'?esc([r.employee_name,r.notes].filter(Boolean).join(' · ')||'—'):[r.employee_name,r.notes].filter(Boolean).join(' ')}
  ]});
  ['aiTypesModal','aiReportModal'].forEach(id=>$(id).addEventListener('shown.bs.modal',()=>{(id==='aiTypesModal'?S.masterTable:S.reportTable)?.columns?.adjust?.();icons();}));
 }
 function localDay(){const n=new Date();return new Date(n.getTime()-n.getTimezoneOffset()*60000).toISOString().slice(0,10);}
 function dates(day){const today=localDay(),last=day||today;
  $('aiDate').value=last;$('aiHistoryFrom').value=last.slice(0,7)+'-01';$('aiHistoryTo').value=last;
  $('aiReportFrom').value=last.slice(0,7)+'-01';$('aiReportTo').value=last;
 }
 function methodFamily(m){const c=String(m?.method_code||'').toUpperCase();
  if(c==='CARD')return 'card';if(c==='UPI'||c==='WALLET')return 'wallet';
  if(['BANK','NEFT','RTGS','IMPS','CHEQUE'].includes(c))return c==='CHEQUE'?'cheque':'bank';
  return 'other';
 }
 function node(tag,cls='',text=''){const x=document.createElement(tag);if(cls)x.className=cls;if(text)x.textContent=text;return x;}
 function select(name,items,placeholder){const s=node('select','form-select form-select-sm');s.dataset.field=name;s.append(new Option(placeholder||'Select',''));for(const x of items)option(s,x.method_name||x.name,x.id);return s;}
 function input(name,kind='text',placeholder=''){const i=node('input','form-control form-control-sm');i.dataset.field=name;i.type=kind==='number'?'text':kind;if(kind==='number'){i.inputMode='decimal';i.setAttribute('data-validation','number');}i.placeholder=placeholder;return i;}
 function details(tr){
  const slot=tr.querySelector('[data-ai-mode-details]');slot.replaceChildren();
  const method=S.methods.find(m=>String(m.id)===tr.querySelector('[data-field="method_id"]').value);
  const code=String(method?.method_code||'').toUpperCase();
  const family=methodFamily({method_code:code});
  const wrap=node('div','d-flex align-items-center flex-wrap gap-2 mt-2');
  function addSelect(field,list,label){const s=select(field,list,label);s.classList.add('ai-subfield');s.setAttribute('aria-label',label);wrap.append(s);}
  function addInput(field,label,type='text'){const i=input(field,type,label);i.classList.add('ai-subfield');i.setAttribute('aria-label',label);if(field==='cheque_date')i.value=$('aiDate').value||localDay();wrap.append(i);}
  if(family==='card')addSelect('card_machine_id',S.cards,'Select Card / EDC');
  if(family==='wallet')addSelect('wallet_id',S.wallets,'Select Wallet');
  if(family==='bank'||family==='cheque')addSelect('bank_ref',S.banks,'Select Bank');
  if(family==='cheque'){addInput('cheque_no','Cheque Number');addInput('cheque_date','Cheque Date','date');}
  if(['CARD','UPI','WALLET','BANK','NEFT','RTGS','IMPS'].includes(code)||Number(method?.requires_reference)===1&&code!=='CHEQUE')addInput('reference_no','Payment / Transaction Ref.');
  if(family==='cheque')addInput('reference_no','Optional Payment Ref.');
  slot.append(wrap);
 }
 function renderEntryRows(){
  const body=$('aiInputRows');body.replaceChildren();
  if(!S.types.length){const td=node('td','text-center py-3','Add an income type to begin.');td.colSpan=5;const tr=node('tr');tr.append(td);body.append(tr);return;}
  S.types.forEach((type,index)=>{
   const tr=node('tr');tr.dataset.typeId=String(type.id);tr.dataset.typeCode=type.code;
   const number=node('td','text-center',String(index+1));const name=node('td','fw-semibold',type.name);
   const modeTd=node('td');const mode=select('method_id',S.methods,'Select mode');mode.classList.add('ai-method-select');
   const cash=S.methods.find(m=>String(m.method_code).toUpperCase()==='CASH');if(cash)mode.value=String(cash.id);
   modeTd.append(mode);const sub=node('div');sub.dataset.aiModeDetails='';modeTd.append(sub);
   const amountTd=node('td');const amount=input('amount','number','0.00');amount.min='0.01';amount.step='0.01';amount.classList.add('ai-amount');amountTd.append(amount);
   const notesTd=node('td');const notes=input('notes','text','Notes');notes.maxLength=255;notes.classList.add('ai-notes');
   if(type.code==='salary_return'||type.code==='shortage_return'){
    const emp=select('employee_id',S.employees,'Select Staff');emp.classList.add('mb-2');notesTd.append(emp);
   }
   notesTd.append(notes);tr.append(number,name,modeTd,amountTd,notesTd);body.append(tr);
   mode.addEventListener('change',()=>details(tr));details(tr);
  });
  $('aiSave').disabled=!can(2);
 }
 function renderMaster(){
  S.masterTable.clear().rows.add(S.types).draw();
  $('aiOpenTypes').disabled=!can(1);
  $('aiTypeSubmit').disabled=S.busy||!can($('aiEditTypeId').value?3:2);
  $('aiDeleteYes').disabled=S.busy||!can(4);
  const missing=[];
  if(!can(3))missing.push('Update (3)');
  if(!can(4))missing.push('Delete (4)');
  const note=$('aiTypeAccessNote');
  note.hidden=missing.length===0;
  note.textContent=missing.length?'Edit/Delete is unavailable because your role does not have '+missing.join(' and ')+' permission for All Income. An administrator must enable these actions in the All Income menu and your role permissions.':'';
  icons();
 }
 function options(){rebuild('aiReportMode',S.methods);rebuild('aiReportType',S.types);renderEntryRows();renderMaster();}
 async function setup(){const r=await App.api(API+'?view=setup'),d=r.data||{};
  S.types=d.types||[];S.methods=d.methods||[];S.employees=d.employees||[];S.banks=d.banks||[];S.wallets=d.wallets||[];S.cards=d.cards||[];
  S.actions=(d.allowed_actions||[]).map(Number);S.revision=Number(d.revision||0);
  dates(AppRuntime.workingDate());options();
 }
 function query(from,to,type='0',mode='0'){
  const u=new URLSearchParams({view:'report',from,to,income_type_id:type,payment_method_id:mode});return API+'?'+u.toString();
 }
 async function history(){if($('aiHistoryFrom').value>$('aiHistoryTo').value){notify('Start Date cannot exceed End Date.');return;}
  try{const r=await App.api(query($('aiHistoryFrom').value,$('aiHistoryTo').value)),d=r.data||{};S.table.clear().rows.add(d.rows||[]).draw();$('aiHistoryTotal').textContent=money(d.total);}
  catch(e){notify(e.message||'Unable to load income history.');}
 }
 async function report(){if($('aiReportFrom').value>$('aiReportTo').value){notify('Start Date cannot exceed End Date.');return;}
  try{const r=await App.api(query($('aiReportFrom').value,$('aiReportTo').value,$('aiReportType').value,$('aiReportMode').value)),d=r.data||{};
   S.reportRows=d.rows||[];S.reportTable.clear().rows.add(S.reportRows).draw();$('aiReportTotal').textContent=money(d.total);
  }catch(e){notify(e.message||'Unable to load income report.');}
 }
 function read(tr,field){return tr.querySelector('[data-field="'+field+'"]')?.value?.trim()||'';}
 function newToken(){
  const c=globalThis.crypto;
  if(c?.randomUUID)return c.randomUUID();
  if(c?.getRandomValues){
   const bytes=new Uint8Array(16);c.getRandomValues(bytes);
   bytes[6]=(bytes[6]&15)|64;bytes[8]=(bytes[8]&63)|128;
   const hex=[...bytes].map(x=>x.toString(16).padStart(2,'0')).join('');
   return hex.slice(0,8)+'-'+hex.slice(8,12)+'-'+hex.slice(12,16)+'-'+hex.slice(16,20)+'-'+hex.slice(20);
  }
  throw Error('Secure browser randomness unavailable. Open the ERP using HTTPS or localhost.');
 }
 async function saveBatch(){if(S.busy||!can(2))return;const rows=[];
  try{
   for(const tr of $('aiInputRows').querySelectorAll('tr[data-type-id]')){
    const amount=read(tr,'amount');if(amount===''||Number(amount)===0)continue;
    if(!/^\d+(?:\.\d{1,2})?$/.test(amount)||Number(amount)<=0){notify('Enter a valid amount for '+tr.cells[1].textContent+'.');return;}
    if(!read(tr,'method_id')){notify('Select payment mode for '+tr.cells[1].textContent+'.');return;}
    if(!tr.dataset.token)tr.dataset.token=newToken();
    rows.push({income_type_id:Number(tr.dataset.typeId),payment_method_id:Number(read(tr,'method_id')),amount,notes:read(tr,'notes'),
     employee_id:read(tr,'employee_id'),bank_ref:read(tr,'bank_ref'),wallet_id:read(tr,'wallet_id'),card_machine_id:read(tr,'card_machine_id'),
     cheque_no:read(tr,'cheque_no'),cheque_date:read(tr,'cheque_date'),reference_no:read(tr,'reference_no'),request_token:tr.dataset.token});
   }
  }catch(e){notify(e.message);return;}
  if(!rows.length){notify('Enter at least one income amount.');return;}
  if(!$('aiDate').value){notify('Select income date.');return;}
  setBusy(true);
  try{const r=await App.api(API,{method:'POST',body:{operation:'save_batch',income_date:$('aiDate').value,items:rows}});
   notify(r.message||'Income receipts saved.','success');renderEntryRows();await history();
  }catch(e){notify(e.message||'Unable to save income receipts.');}
  finally{setBusy(false);}
 }
 async function saveType(op,body){if(S.busy)return false;setBusy(true);
  try{const r=await App.api(API,{method:'POST',body:{operation:op,revision:S.revision,...body}}),d=r.data||{};
   S.revision=Number(d.revision||S.revision+1);S.types=d.types||S.types;options();notify('Income type updated.','success');return true;
  }catch(e){notify(e.message||'Unable to update income types.');return false;}
  finally{setBusy(false);}
 }
 function typeReset(){
  $('aiEditTypeId').value='';$('aiTypeName').value='';$('aiCancelTypeEdit').hidden=true;
  $('aiTypeSubmit').disabled=S.busy||!can(2);
  $('aiTypeSubmit').innerHTML='<i data-lucide="check"></i> Save';
  icons();
 }
 function dataCSV(v){const s=String(v??'');return '"'+(/^[\s]*[=+@\-]/.test(s)?'\t':'')+s.replaceAll('"','""')+'"';}
 function csv(){if(!can(6)){notify('CSV export permission is required.');return;}
  const cols=['Date','Income Type','Added By','Mode','Amount','Staff','Notes','Payment Reference'];
  const lines=[cols.map(dataCSV).join(',')];for(const r of S.reportRows){
   lines.push([r.income_date,r.income_type,r.added_by,r.method_name,Number(r.amount).toFixed(2),r.employee_name,r.notes,r.payment_reference].map(dataCSV).join(','));
  }
  const blob=new Blob(['\ufeff'+lines.join('\r\n')],{type:'text/csv;charset=utf-8'}),url=URL.createObjectURL(blob),a=node('a');
  a.href=url;a.download='other-income-report-'+$('aiReportFrom').value+'-to-'+$('aiReportTo').value+'.csv';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
 }
 function bind(){
  $('aiHistoryForm').addEventListener('submit',e=>{e.preventDefault();history();});
  $('aiReportForm').addEventListener('submit',e=>{e.preventDefault();report();});
  $('aiSave').addEventListener('click',saveBatch);
  $('aiDate').addEventListener('change',()=>{for(const tr of $('aiInputRows').querySelectorAll('tr')){const d=tr.querySelector('[data-field="cheque_date"]');if(d)d.value=$('aiDate').value;}});
  $('aiOpenTypes').addEventListener('click',()=>{typeReset();modal('aiTypesModal').show();});
  $('aiOpenReport').addEventListener('click',()=>{modal('aiReportModal').show();report();});
  $('aiTypeForm').addEventListener('submit',async e=>{
   e.preventDefault();
   const id=$('aiEditTypeId').value;
   if(!can(id?3:2)){notify('You do not have permission to '+(id?'edit':'add')+' an income type.');return;}
   const name=$('aiTypeName').value.trim();
   if(!name){notify('Enter an income type name.');return;}
   const ok=await saveType(id?'edit_type':'add_type',{id:id||undefined,name});
   if(ok)typeReset();
  });
  $('aiCancelTypeEdit').addEventListener('click',typeReset);
  $('aiTypesTable').addEventListener('click',e=>{
   const button=e.target.closest('button[data-ai-edit],button[data-ai-delete]');
   if(!button||S.busy)return;
   const isEdit=button.hasAttribute('data-ai-edit');
   if(!can(isEdit?3:4)){notify('Your role needs '+(isEdit?'Update':'Delete')+' permission for All Income.');return;}
   const id=Number(isEdit?button.dataset.aiEdit:button.dataset.aiDelete);
   const t=S.types.find(x=>Number(x.id)===id);
   if(!t)return;
   if(isEdit){
    $('aiEditTypeId').value=String(id);
    $('aiTypeName').value=t.name;
    $('aiTypeSubmit').disabled=false;
    $('aiTypeSubmit').innerHTML='<i data-lucide="save"></i> Update';
    $('aiCancelTypeEdit').hidden=false;
    icons();$('aiTypeName').focus();return;
   }
   if(t.code==='salary_return'||t.code==='shortage_return'){
    notify('This income type is linked to a recovery ledger and cannot be deleted.');return;
   }
   S.targetType=id;
   $('aiDeleteText').textContent='Delete income type “'+t.name+'”? Types with saved receipts cannot be deleted.';
   $('aiTypesModal').addEventListener('hidden.bs.modal',()=>modal('aiDeleteModal').show(),{once:true});
   modal('aiTypesModal').hide();
  });
  $('aiDeleteYes').addEventListener('click',async()=>{
   if(!S.targetType||S.busy)return;
   if(!can(4)){notify('Your role needs Delete permission for All Income.');return;}
   const ok=await saveType('delete_type',{id:S.targetType});
   if(ok){S.targetType=0;typeReset();modal('aiDeleteModal').hide();}
  });
  $('aiDeleteModal').addEventListener('hidden.bs.modal',()=>{
   S.targetType=0;
   if(!document.querySelector('.modal.show'))modal('aiTypesModal').show();
  });
  $('aiCSV').addEventListener('click',csv);
  $('aiPrint').addEventListener('click',()=>{
   if(!can(8)&&!can(9)){notify('Print or PDF permission is required.');return;}
   const old=S.reportTable.page.len();
   S.reportTable.page.len(-1).draw(); // Print every matching row, not just page 1.
   window.addEventListener('afterprint',()=>{S.reportTable.page.len(old).draw();},{once:true});
   window.print();
  });
  $('aiReportModal').addEventListener('shown.bs.modal',()=>S.reportTable?.columns?.adjust?.());
 }
 document.addEventListener('DOMContentLoaded',async()=>{
  if(!App.requireAuth())return;
  if(!window.AppDataTable?.ensureAvailable?.()){notify('Shared ERP DataTable library could not be loaded.');return;}
  try{setupTables();bind();await setup();await history();$('aiCSV').disabled=!can(6);$('aiPrint').disabled=!can(8)&&!can(9);icons();}
  catch(e){notify(e.message||'Failed to load Income module.');}
 });
})();
</script>
</body></html>
