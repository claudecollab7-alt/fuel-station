<?php
/** Fuel Station ERP | Loans > All Outstanding Loans. No additional CSS/JS files. */
require_once __DIR__.'/include/web-config.php';
$pageTitle='All Outstanding Loans';
$headStyles=['https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css','https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts=['https://code.jquery.com/jquery-3.7.1.min.js','https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js','https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js','https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?= web_h(app_theme_color()) ?>"><title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<?php foreach($headStyles as $src): ?><link rel="stylesheet" href="<?= web_h($src) ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css"><script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach($headScripts as $src): ?><script src="<?= web_h($src) ?>"></script><?php endforeach; ?></head>
<body><div class="app-shell"><?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229b"></script>
<div class="page-head"><div><h1>All Outstanding Loans</h1></div><div class="d-flex align-items-center flex-wrap gap-2">
 <strong class="fs-5" id="olOutstandingTotal">₹0.00</strong>
 <button type="button" id="olAddLoan" class="btn btn-success"><i data-lucide="plus-circle"></i> Add Loan</button>
</div></div>
<div class="card mb-3"><div class="card-body"><form id="olFilterForm" class="row g-3 align-items-end">
 <div class="col-12 col-sm-6 col-lg-2"><label class="form-label" for="olFrom">Start Date *</label><input type="date" class="form-control" id="olFrom" required></div>
 <div class="col-12 col-sm-6 col-lg-2"><label class="form-label" for="olTo">End Date *</label><input type="date" class="form-control" id="olTo" required></div>
 <div class="col-12 col-md-5 col-lg-3"><label class="form-label" for="olParty">Party Name</label><select class="form-select" id="olParty"><option value="">All Parties</option></select></div>
 <div class="col-12 col-md-4 col-lg-3"><label class="form-label" for="olDirection">Loan Type</label><select class="form-select" id="olDirection"><option value="ALL">All</option><option value="TAKEN">Amount You Have Taken</option><option value="GIVEN">Amount You Have Given</option></select></div>
 <div class="col-12 col-md-3 col-lg-2"><button class="btn btn-primary w-100" type="submit"><i data-lucide="list-filter"></i> Show Loans</button></div>
 </form></div></div>
<div id="olError" class="alert alert-danger" role="alert" hidden></div>
<div class="card table-card"><div class="card-header d-flex flex-wrap gap-2 align-items-center justify-content-between"><h2 class="mb-0">Outstanding Loan List</h2><div class="d-flex gap-3 small"><span>Payable: <strong id="olTaken">₹0.00</strong></span><span>Receivable: <strong id="olGiven">₹0.00</strong></span></div></div>
<div class="table-scroll"><table id="olOutstandingTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Party Name</th><th>Loan No</th><th>Type</th><th>Date</th><th>Actual Amt</th><th>Interest Amt</th><th>Final Amt</th><th>Paid Amount</th><th>Pending Amt</th><th>Pay / Actions</th></tr></thead><tbody></tbody></table></div></div>
<?php require __DIR__.'/model/loans-modals.php'; ?>
<?php require __DIR__.'/model/loan-outstanding-modals.php'; ?>
<script>
(function(window,document){'use strict';
const $=window.jQuery,E=id=>document.getElementById(id),escapeHtml=v=>$('<span>').text(v==null?'':String(v)).html();
const cash=n=>'₹'+Number(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
const dateDisplay=v=>{if(!v)return '—';const m=/^(\d{4})-(\d{2})-(\d{2})$/.exec(v);return m?m[3]+'-'+m[2]+'-'+m[1]:String(v);};
const icons=()=>window.lucide?.createIcons?.();
let table=null,rows=[],methods=[],parties=[],permissions=[],partyPermissions=[],businessDate='',modals={};
const allowed=n=>permissions.includes(Number(n));
const error=e=>{E('olError').hidden=false;E('olError').textContent=e?.message||'Unable to load loans.';if(window.App?.showError)App.showError(e,'Loans operation failed.');};
const clearError=()=>{E('olError').hidden=true;E('olError').textContent='';};
const notice=s=>window.showToast?.(s,{type:'success',duration:3});
const token=()=>window.crypto?.randomUUID?.()||'00000000-0000-4000-8000-'+String(Date.now()).padStart(12,'0').slice(-12);
function selected(id){return rows.find(r=>Number(r.id)===Number(id));}
function put(id,text){E(id).textContent=text;}
function buildOptions(){const select=E('olParty'),sel=select.value;select.replaceChildren();select.add(new Option('All Parties',''));
  for(const p of parties)select.add(new Option(p.party_name,String(p.id)));
  select.value=sel;
  const pm=E('olPayMode');pm.replaceChildren();pm.add(new Option('Select Mode',''));
  for(const m of methods)pm.add(new Option(m.method_name,String(m.id)));
}
function initTable(){table=AppDataTable.init('#olOutstandingTable',{
  serverSide:false,appSearch:false,searching:false,autoWidth:false,order:[],pageLength:25,
  lengthMenu:[[10,25,50,100],[10,25,50,100]],
  buttons:['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:'Outstanding Loans',exportOptions:{columns:[1,2,3,4,5,6,7,8,9]}})),
  columns:[
   {data:null,orderable:false,render:(_v,_t,_r,meta)=>meta.row+meta.settings._iDisplayStart+1},
   {data:'party_name',defaultContent:'—',render:(v,t,r)=>t==='display'?'<a href="loan-ledger.php?ref='+encodeURIComponent(r.party_ref||'')+'">'+escapeHtml(v)+'</a>':v},
   {data:'loan_no',defaultContent:'—',render:v=>escapeHtml(v)},
   {data:'direction',render:(v,t)=>t==='display'?'<span class="badge '+(v==='TAKEN'?'bg-danger':'bg-success')+'">'+(v==='TAKEN'?'Taken':'Given')+'</span>':v},
   {data:'entry_date',render:(v,t)=>t==='display'?dateDisplay(v):v},
   {data:'amount',className:'text-end',render:(v,t)=>t==='display'?cash(v):Number(v)},
   {data:'interest_amount',className:'text-end',render:(v,t,r)=>{if(t!=='display')return Number(v||0);if(!allowed(3))return cash(v);return '<input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" placeholder="0" class="form-control form-control-sm" data-ol-interest="'+Number(r.id)+'" value="'+escapeHtml(Number(v||0)?Number(v).toFixed(2):'')+'" aria-label="Interest for '+escapeHtml(r.loan_no)+'" style="min-width:90px;max-width:125px">';}},
   {data:'final_amount',className:'text-end',render:(v,t)=>t==='display'?cash(v):Number(v)},
   {data:'paid_amount',className:'text-end',render:(v,t)=>t==='display'?cash(v):Number(v)},
   {data:'pending_amount',className:'text-end',render:(v,t)=>t==='display'?'<strong class="text-danger">'+cash(v)+'</strong>':Number(v)},
   {data:null,orderable:false,searchable:false,render:(_v,t,r)=>{if(t!=='display')return '';let html='<div class="d-flex flex-wrap gap-1">';
     if(allowed(11)&&businessDate&&Number(r.pending_amount)>0)html+='<button type="button" class="btn btn-primary btn-sm" data-ol-pay="'+Number(r.id)+'"><i data-lucide="wallet"></i> Pay</button>';
     if(allowed(3))html+='<button type="button" class="btn btn-outline-success btn-sm" data-ol-edit="'+Number(r.id)+'"><i data-lucide="pencil"></i> Edit</button>';
     if(allowed(4))html+='<button type="button" class="btn btn-outline-danger btn-sm" data-ol-reverse="'+Number(r.id)+'"><i data-lucide="trash-2"></i> Delete</button>';
     html+='<a class="btn btn-outline-secondary btn-sm" href="loan-ledger.php?ref='+encodeURIComponent(r.party_ref||'')+'"><i data-lucide="book-open"></i> Ledger</a></div>';return html;}}
  ],language:{emptyTable:'No outstanding loans found for the selected filters.'}});
  $('#olOutstandingTable').on('draw.dt',icons);
}
async function load(){clearError();const query=new URLSearchParams({view:'outstanding',from:E('olFrom').value,to:E('olTo').value,party_id:E('olParty').value||'0',loan_type:E('olDirection').value});
  const result=await App.api('api/loan-outstanding.php?'+query.toString());const data=result.data||{};
  rows=data.rows||[];parties=data.parties||[];methods=data.payment_methods||[];permissions=(data.allowed_actions||[]).map(Number);businessDate=data.business_date||'';
  buildOptions();table.clear().rows.add(rows).draw();AppDataTable.applyExportPermissions(table,permissions);
  put('olOutstandingTotal',cash(data.totals?.pending_total));put('olTaken',cash(data.totals?.pending_taken));put('olGiven',cash(data.totals?.pending_given));
  E('olAddLoan').disabled=!partyPermissions.includes(2)||!businessDate;
  icons();
}
async function loadAddLoanAccess(){try{const r=await App.api('api/loans.php?view=parties');const d=r.data||{};partyPermissions=(d.allowed_actions||[]).map(Number);LoanForms.setData(d.parties||[],d.payment_methods||[],partyPermissions,d.business_date||'');}
 catch(e){partyPermissions=[];E('olAddLoan').disabled=true;} }
function openPay(id){const r=selected(id);if(!r||!allowed(11)||!businessDate)return;
  E('olPayForm').reset();E('olPayId').value=r.id;E('olPayDate').value=AppRuntime.workingDate();
  E('olPayParty').value=r.party_name;E('olPayNumber').value=r.loan_no;E('olPayPending').value=Number(r.pending_amount).toFixed(2);
  E('olPayAmount').value='';E('olPayToken').value=token();modals.olPaymentModal.show();}
function openEdit(id){const r=selected(id);if(!r||!allowed(3))return;
 E('olEditForm').reset();E('olEditId').value=r.id;E('olEditParty').value=r.party_name;E('olEditNumber').value=r.loan_no;
 E('olEditPrincipal').value=Number(r.amount).toFixed(2);E('olEditPaid').value=Number(r.paid_amount).toFixed(2);
 E('olEditInterest').value=Number(r.interest_amount||0)?Number(r.interest_amount).toFixed(2):'';E('olEditDue').value=r.due_date||'';E('olEditDue').min=r.entry_date;
 E('olEditNotes').value=r.notes||'';modals.olEditModal.show();}
async function updateInterest(input){const r=selected(input.dataset.olInterest);if(!r||!allowed(3))return;
 if((Number(String(input.value).trim()||0)).toFixed(2)===Number(r.interest_amount||0).toFixed(2))return;
 input.disabled=true;try{const result=await App.api('api/loan-outstanding.php',{method:'POST',body:{operation:'edit_loan',loan_id:r.id,interest_amount:String(input.value).trim()||'0',due_date:r.due_date||'',notes:r.notes||''}});notice(result.message);await load();}
 catch(e){input.value=Number(r.interest_amount||0).toFixed(2);error(e);}finally{input.disabled=false;}}
function wire(){E('olFilterForm').addEventListener('submit',ev=>{ev.preventDefault();load().catch(error);});
 E('olAddLoan').addEventListener('click',()=>LoanForms.openLoan().catch(error));
 E('olOutstandingTable').addEventListener('change',ev=>{const input=ev.target.closest('[data-ol-interest]');if(input)updateInterest(input).catch(error);});
 E('olOutstandingTable').addEventListener('click',ev=>{const pay=ev.target.closest('[data-ol-pay]'),edit=ev.target.closest('[data-ol-edit]'),reverse=ev.target.closest('[data-ol-reverse]');
  if(pay)openPay(pay.dataset.olPay);else if(edit)openEdit(edit.dataset.olEdit);
  else if(reverse){const r=selected(reverse.dataset.olReverse);if(!r||!allowed(4))return;
    if(!confirm('Reverse loan '+r.loan_no+'? The entry will remain in audit history. This is only allowed before any payment is posted.'))return;
    reverse.disabled=true;App.api('api/loan-outstanding.php',{method:'POST',body:{operation:'reverse_loan',loan_id:r.id}}).then(x=>{notice(x.message);return load();}).catch(error).finally(()=>{reverse.disabled=false;});
  }
 });
 E('olPayMode').addEventListener('change',()=>{const m=methods.find(x=>Number(x.id)===Number(E('olPayMode').value));E('olPayReference').required=!!m&&Number(m.requires_reference)===1;});
 E('olPayForm').addEventListener('submit',async ev=>{ev.preventDefault();const button=E('olPaySave');button.disabled=true;
  try{const resp=await App.api('api/loan-outstanding.php',{method:'POST',body:{operation:'pay_loan',loan_id:E('olPayId').value,payment_date:E('olPayDate').value,amount:E('olPayAmount').value,payment_method_id:E('olPayMode').value,reference_no:E('olPayReference').value,notes:E('olPayNotes').value,request_token:E('olPayToken').value}});
    modals.olPaymentModal.hide();notice(resp.message);await load();}catch(e){error(e);}finally{button.disabled=false;}
 });
 E('olEditForm').addEventListener('submit',async ev=>{ev.preventDefault();const button=E('olEditSave');button.disabled=true;
  try{const resp=await App.api('api/loan-outstanding.php',{method:'POST',body:{operation:'edit_loan',loan_id:E('olEditId').value,interest_amount:E('olEditInterest').value.trim()||'0',due_date:E('olEditDue').value,notes:E('olEditNotes').value}});
    modals.olEditModal.hide();notice(resp.message);await load();}catch(e){error(e);}finally{button.disabled=false;}
 });
 document.addEventListener('loans:changed',()=>load().catch(error));
}
document.addEventListener('DOMContentLoaded',async()=>{if(!window.App||!window.AppDataTable?.ensureAvailable?.()||!window.bootstrap?.Modal)return;
 const today=new Date(AppRuntime.workingDate()+'T12:00:00'),date=y=>[y.getFullYear(),String(y.getMonth()+1).padStart(2,'0'),String(y.getDate()).padStart(2,'0')].join('-');
 E('olTo').value=date(today);E('olFrom').value=date(new Date(today.getFullYear(),today.getMonth(),1));
 ['olPaymentModal','olEditModal'].forEach(id=>modals[id]=bootstrap.Modal.getOrCreateInstance(E(id),{backdrop:'static'}));
 E('olAddLoan').disabled=true;initTable();wire();await loadAddLoanAccess();try{await load();}catch(e){error(e);}icons();
});
})(window,document);
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
