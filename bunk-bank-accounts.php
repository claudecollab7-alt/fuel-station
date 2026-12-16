<?php
/** Fuel Station ERP | Settings > Bunk Master Setup > Bank Accounts */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Bunk Bank Accounts';
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="assets/css/style.css">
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
<script src="assets/js/global-select.js"></script>
<div class="page-head">
 <div><h1>Bank Accounts</h1><p>Settings / Bunk Master Setup / Bank Accounts</p></div>
 <div class="buttons d-flex flex-wrap gap-2 justify-content-end">
  <button type="button" class="btn btn-primary" id="bbAddButton" disabled title="Loading permissions"><i data-lucide="plus-circle"></i> Add New Bank</button>
  <button type="button" class="btn btn-outline-secondary" id="bbRefresh"><i data-lucide="refresh-cw"></i> Refresh</button>
 </div>
</div>
<div class="row row-cols-2 row-cols-md-4 g-3 mb-3">
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="landmark"></i></span><div><div class="kpi-label">Active Banks</div><div class="kpi-value" id="bbActive">0</div></div></div></div></div>
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon orange"><i data-lucide="archive"></i></span><div><div class="kpi-label">Inactive Banks</div><div class="kpi-value" id="bbInactive">0</div></div></div></div></div>
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon green"><i data-lucide="credit-card"></i></span><div><div class="kpi-label">OD Accounts</div><div class="kpi-value" id="bbOd">0</div></div></div></div></div>
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon teal"><i data-lucide="wallet"></i></span><div><div class="kpi-label">Total OD Limit (₹)</div><div class="kpi-value" id="bbOdTotal">0.00</div></div></div></div></div>
</div>
<div class="card mb-3">
 <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
  <div><h2>Available Bank Accounts</h2><p>Bank and company names configured for this bunk.</p></div>
  <div class="d-flex flex-wrap gap-2"><button type="button" class="btn btn-outline-primary" id="bbBulkEditButton" disabled><i data-lucide="square-pen"></i> Edit Bank</button><button type="button" class="btn btn-outline-secondary" id="bbInactiveButton"><i data-lucide="archive"></i> Inactive List (<span id="bbInactiveLabel">0</span>)</button></div>
 </div>
 <div class="card-body">
  <div id="bbMessage" class="alert alert-warning" role="alert" hidden></div>
  <div class="table-responsive"><table class="table table-hover align-middle"><thead class="table-light"><tr><th>SL No</th><th>Bank Name</th><th>Account Type</th><th>OD Limit (₹)</th><th>Actions</th></tr></thead><tbody id="bbRows"><tr><td colspan="5" class="text-center muted">Loading...</td></tr></tbody></table></div>
  <p class="small muted mb-0">Bank-name selection is configuration. Use Account Details to connect a genuine bank account for wallet/EDC settlement. OD Limit is not a bank balance.</p>
  <div class="d-flex flex-wrap gap-2 justify-content-end mt-4">
   <a class="btn btn-outline-secondary" href="bunk-wallets.php"><i data-lucide="arrow-left"></i> Back</a>
   <button type="button" class="btn btn-primary" id="bbContinue"><i data-lucide="check-circle"></i> Complete</button>
  </div>
 </div>
</div>
<?php require __DIR__.'/model/bunk-bank-accounts-modals.php'; ?>
<script>
(function(){
'use strict';
const $=id=>document.getElementById(id);
const state={data:{banks:[],catalog:[],accounts:[],summary:{}},actions:[],busy:false,draft:new Set(),custom:[],page:0,pageSize:10,bunkUrl:'module-dashboard.php',pending:null};
const can=n=>state.actions.includes(n);
const active=()=>state.data.banks.filter(x=>x.status===1);
const inactive=()=>state.data.banks.filter(x=>x.status!==1);
const make=(tag,classes='',text)=>{const el=document.createElement(tag);if(classes)el.className=classes;if(text!==undefined)el.textContent=String(text);return el;};
const ico=name=>{const i=make('i');i.dataset.lucide=name;return i;};
function icons(){window.lucide?.createIcons?.();}
function modal(id){return window.bootstrap.Modal.getOrCreateInstance($(id),{backdrop:'static'});}
function message(str){$('bbMessage').textContent=str||'';$('bbMessage').hidden=!str;}
function toast(msg,type='success'){if(typeof window.showToast==='function')window.showToast(msg,{type,duration:3});else if(type==='danger')message(msg);}
function error(e){const msg=e?.message||'Request failed.';message(msg);toast(msg,'danger');}
function disabled(v){state.busy=!!v;buttons();}
function buttons(){
 for(const [id,act] of [['bbAddButton',2],['bbSelectSave',2],['bbEditSave',3],['bbBulkEditButton',3],['bbAccountSave',3],['bbCustomAdd',2]]){const b=$(id);if(b)b.disabled=state.busy||!can(act);}
 for(const id of ['bbRefresh','bbInactiveButton','bbContinue','bbConfirmYes']){const b=$(id);if(b)b.disabled=state.busy;}
 document.querySelectorAll('.bb-edit,.bb-account,.bb-delete,.bb-restore').forEach(b=>{
  const action=b.classList.contains('bb-delete')?4:3;b.disabled=state.busy||!can(action);
 });
 $('bbAddButton').title=can(2)?'Select bank names':'Create permission required';
}
async function load(){
 disabled(true);
 try{const r=await App.api('api/bunk-bank-accounts.php?view=list');state.data=r.data||state.data;state.actions=(state.data.allowed_actions||[]).map(Number);render();}
 catch(e){state.actions=[];render();error(e);}finally{disabled(false);}
}
async function save(operation,payload){
 disabled(true);
 try{const r=await App.api('api/bunk-bank-accounts.php',{method:'POST',body:{operation,...payload}});await load();toast(r.message||'Saved.');return true;}
 catch(e){error(e);return false;}finally{disabled(false);}
}
function btn(label,icon,classes,handler){const b=make('button',classes);b.type='button';b.append(ico(icon),document.createTextNode(' '+label));b.addEventListener('click',handler);return b;}
function render(){
 const s=state.data.summary||{};
 $('bbActive').textContent=s.active??0;$('bbInactive').textContent=s.inactive??0;$('bbOd').textContent=s.od_accounts??0;
 $('bbOdTotal').textContent=Number(s.od_limit_total??0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 $('bbInactiveLabel').textContent=s.inactive??0;
 const target=$('bbRows');target.replaceChildren();
 if(!active().length){const tr=make('tr');const td=make('td','text-center muted py-4','No banks configured. Choose Add New Bank.');td.colSpan=5;tr.append(td);target.append(tr);}
 for(const [i,bank] of active().entries()){
  const tr=make('tr');tr.append(make('td','',i+1),make('td','fw-semibold',bank.name),make('td','',bank.account_type),
   make('td','',Number(bank.od_limit??0).toLocaleString('en-IN',{style:'currency',currency:'INR'})));
  const actions=make('td');const wrap=make('div','d-flex gap-2 flex-wrap');
  const edit=btn('Edit','square-pen','btn btn-sm btn-outline-primary bb-edit',()=>openEdit(bank));
  const account=btn(bank.bank_account_id?'Account Details':'Link Account','landmark','btn btn-sm btn-outline-secondary bb-account',()=>openAccount(bank));
  const del=btn('Deactivate','trash-2','btn btn-sm btn-outline-danger bb-delete',()=>confirmStatus(bank,'deactivate'));
  wrap.append(edit,account,del);actions.append(wrap);tr.append(actions);target.append(tr);
 }
 if(state.actions.length&&!can(2)&&!can(3)&&!can(4))message('View-only access. Update your role permissions to manage banks.');else message('');
 buttons();icons();
}
function choices(){
 const all=[...(state.data.catalog||[]),...state.custom,...state.data.banks.map(b=>b.name)];const seen=new Set();
 return all.filter(x=>{if(typeof x!=='string'||!x.trim())return false;const k=x.trim().toLocaleLowerCase();if(seen.has(k))return false;seen.add(k);return true;});
}
function selectRows(){
 const q=$('bbSearch').value.trim().toLocaleLowerCase();const list=choices().filter(x=>x.toLocaleLowerCase().includes(q));
 const total=Math.max(1,Math.ceil(list.length/state.pageSize));state.page=Math.max(0,Math.min(state.page,total-1));
 const offset=state.page*state.pageSize;const current=list.slice(offset,offset+state.pageSize);
 const tbody=$('bbSelectRows');tbody.replaceChildren();
 if(!current.length){const tr=make('tr'),td=make('td','text-center muted','No matching banks. Add a custom name below.');td.colSpan=2;tr.append(td);tbody.append(tr);}
 for(const name of current){
  const tr=make('tr'),td=make('td'),check=make('input','form-check-input');check.type='checkbox';check.checked=state.draft.has(name);
  check.setAttribute('aria-label','Select '+name);
  check.addEventListener('change',()=>{if(check.checked)state.draft.add(name);else state.draft.delete(name);$('bbSelectedCount').textContent=state.draft.size+' selected';selectAllState(current);});
  td.append(check);tr.append(td,make('td','',name));tbody.append(tr);
 }
 $('bbPageLabel').textContent=`Showing ${list.length?offset+1:0}–${Math.min(offset+state.pageSize,list.length)} of ${list.length}`;
 $('bbSelectedCount').textContent=state.draft.size+' selected';
 $('bbPrev').disabled=state.busy||state.page===0;$('bbNext').disabled=state.busy||state.page>=total-1;
 // Same rule across Bank, Wallet and Swiping Machine selectors.
 $('bbCustomSection').hidden=!(list.length===0||state.page===total-1);
 selectAllState(current);icons();
}
function selectAllState(current){
 const c=$('bbPageAll');c.disabled=!current.length;c.checked=!!current.length&&current.every(x=>state.draft.has(x));
 c.indeterminate=current.some(x=>state.draft.has(x))&&!c.checked;
}
function openSelect(){if(state.busy||!can(2))return;
 state.page=0;state.custom=[];state.draft=new Set(active().map(b=>b.name));
 $('bbSearch').value='';$('bbCustomName').value='';selectRows();modal('bbSelectModal').show();
}
function addCustom(){
 const input=$('bbCustomName');const name=input.value.trim().replace(/\s+/g,' ');
 if(!name||name.length>150||/[\x00-\x1F\x7F]/.test(name)){toast('Enter a valid bank/company name (1–150 characters).','danger');input.focus();return false;}
 const found=choices().find(n=>n.toLocaleLowerCase()===name.toLocaleLowerCase());const chosen=found||name;
 if(!found)state.custom.push(chosen);state.draft.add(chosen);
 input.value='';$('bbSearch').value='';state.page=999;selectRows();toast(chosen+' added to selection.');return true;
}
function openEdit(bank=null){if(state.busy||!can(3))return;
 const rows=bank?[bank]:active();
 if(!rows.length){toast('No active banks to edit.','danger');return;}
 const target=$('bbEditRows');target.replaceChildren();
 rows.forEach((b,i)=>{
  const tr=make('tr');tr.dataset.id=b.id;tr.append(make('td','',i+1));
  const ntd=make('td'),name=make('input','form-control bb-edit-name');name.value=b.name;name.maxLength=150;name.required=true;ntd.append(name);tr.append(ntd);
  const ttd=make('td'),type=make('select','form-select bb-edit-type');
  for(const opt of ['Current','OD','Savings','Franchise'])type.append(new Option(opt,opt));type.value=b.account_type;ttd.append(type);tr.append(ttd);
  const ltd=make('td'),limit=make('input','form-control bb-edit-limit');limit.type='text';limit.inputMode='decimal';limit.setAttribute('data-validation','number');limit.min='0';limit.step='0.01';limit.required=true;limit.value=Number(b.od_limit)?b.od_limit:'';limit.placeholder='0';limit.disabled=type.value!=='OD';
  type.addEventListener('change',()=>{const yes=type.value==='OD';limit.disabled=!yes;if(!yes)limit.value='';});ltd.append(limit);tr.append(ltd);target.append(tr);
 });
 modal('bbEditModal').show();
}
function openAccount(b){if(state.busy||!can(3))return;
 $('bbAccountId').value=b.id;$('bbHolder').value='';$('bbNumber').value='';$('bbIfsc').value='';$('bbBankBranch').value='';
 const actual=(state.data.accounts||[]).find(a=>a.id===b.bank_account_id);
 if(actual){$('bbHolder').value=actual.account_holder_name||'';$('bbIfsc').value=actual.ifsc_code||'';$('bbBankBranch').value=actual.bank_branch_name||'';
  $('bbNumber').placeholder=actual.masked_number+' — enter a replacement number only if changing';$('bbNumber').required=false;
 }else{$('bbNumber').placeholder='Actual account number';$('bbNumber').required=true;}
 modal('bbAccountModal').show();
}
function inactiveRows(){const target=$('bbInactiveRows');target.replaceChildren();
 if(!inactive().length){const tr=make('tr'),td=make('td','text-center muted','No inactive banks.');td.colSpan=3;tr.append(td);target.append(tr);}
 for(const b of inactive()){const tr=make('tr');tr.append(make('td','',b.name),make('td','',b.account_type));
  const td=make('td'),restore=btn('Restore','rotate-ccw','btn btn-sm btn-outline-success bb-restore',()=>confirmStatus(b,'restore'));
  restore.disabled=!can(3)||state.busy;td.append(restore);tr.append(td);target.append(tr);
 }icons();
}
function confirmStatus(b,operation){if(state.busy||!can(operation==='deactivate'?4:3))return;
 state.pending={id:b.id,operation};$('bbConfirmTitle').textContent=operation==='restore'?'Restore Bank':'Deactivate Bank';
 $('bbConfirmText').textContent=operation==='restore'?`Restore ${b.name}?`:
  `Deactivate ${b.name} in the bunk setup list? Linked financial records are not changed.`;
 $('bbConfirmYes').className=operation==='restore'?'btn btn-success':'btn btn-danger';modal('bbConfirmModal').show();
}
function findBunk(items){for(const item of items||[]){if(item.menu_path==='bunk-master-setup.php'&&typeof item.module_url==='string')return item.module_url;const child=findBunk(item.children||[]);if(child)return child;}return '';}
function nav(items){const u=findBunk(items);if(/^module-dashboard\.php\?section=[A-Za-z0-9_-]{16,512}$/.test(u))state.bunkUrl=u;}
document.addEventListener('fuel:sidebar-loaded',e=>nav(e.detail?.menus||[]));
document.addEventListener('DOMContentLoaded',async()=>{
 if(!window.App||!window.bootstrap?.Modal){message('ERP scripts or Bootstrap modals failed to load.');return;}
 const required=['bbAddButton','bbRefresh','bbInactiveButton','bbContinue','bbSelectModal','bbSelectForm','bbSearch','bbSelectRows','bbPrev','bbNext','bbCustomSection','bbCustomAdd','bbSelectSave','bbEditForm','bbEditRows','bbBulkEditButton','bbEditSave','bbAccountForm','bbAccountSave','bbInactiveModal','bbConfirmModal','bbConfirmYes'];
 const missing=required.filter(id=>!$(id));if(missing.length){message('Missing modal controls: '+missing.join(', '));return;}
 $('bbAddButton').addEventListener('click',openSelect);$('bbRefresh').addEventListener('click',load);
 $('bbBulkEditButton').addEventListener('click',()=>openEdit());
 $('bbInactiveButton').addEventListener('click',()=>{inactiveRows();modal('bbInactiveModal').show();});
 $('bbContinue').addEventListener('click',()=>{window.location.href=state.bunkUrl;});
 $('bbSearch').addEventListener('input',()=>{state.page=0;selectRows();});
 $('bbPrev').addEventListener('click',()=>{if(state.page>0){state.page--;selectRows();}});
 $('bbNext').addEventListener('click',()=>{state.page++;selectRows();});
 $('bbPageAll').addEventListener('change',()=>{const q=$('bbSearch').value.trim().toLocaleLowerCase();const arr=choices().filter(x=>x.toLocaleLowerCase().includes(q)).slice(state.page*state.pageSize,(state.page+1)*state.pageSize);
  for(const x of arr){if($('bbPageAll').checked)state.draft.add(x);else state.draft.delete(x);}selectRows();
 });
 $('bbCustomAdd').addEventListener('click',addCustom);
 $('bbCustomName').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();addCustom();}});
 $('bbSelectForm').addEventListener('submit',async e=>{e.preventDefault();if(state.busy||!can(2))return;
  if($('bbCustomName').value.trim()&&!addCustom())return;
  const names=[...state.draft];if(!names.length){toast('Select at least one bank name.','danger');return;}
  if(await save('add_selected',{names}))modal('bbSelectModal').hide();
 });
 $('bbEditForm').addEventListener('submit',async e=>{e.preventDefault();if(state.busy||!can(3))return;
  const items=[...$('bbEditRows').querySelectorAll('tr[data-id]')].map(tr=>({
    id:tr.dataset.id,name:tr.querySelector('.bb-edit-name').value,
    account_type:tr.querySelector('.bb-edit-type').value,od_limit:tr.querySelector('.bb-edit-limit').value.trim()||'0'
  }));
  const ok=await save('bulk_update',{items});if(ok)modal('bbEditModal').hide();
 });
 $('bbAccountForm').addEventListener('submit',async e=>{e.preventDefault();if(state.busy||!can(3))return;
  const ok=await save('save_account',{id:$('bbAccountId').value,account_holder_name:$('bbHolder').value,account_number:$('bbNumber').value,
    ifsc_code:$('bbIfsc').value,bank_branch_name:$('bbBankBranch').value});if(ok)modal('bbAccountModal').hide();
 });
 $('bbConfirmYes').addEventListener('click',async()=>{if(!state.pending)return;
  const {operation,id}=state.pending;const ok=await save(operation,{id});if(ok){state.pending=null;modal('bbConfirmModal').hide();inactiveRows();}
 });
 await load();try{const r=await App.api('api/sidebar.php?page=bunk-bank-accounts.php');nav(r.data?.menus||[]);}catch(_){}
 icons();
});
})();
</script>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div></body></html>
