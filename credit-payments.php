<?php
/** Fuel Station ERP | Credits Sales > Credit Payment Collections.
 * Two entry modes (By Date / By Customer) + posted-receipt history.
 * Reuses assets/css/style.css, AppDataTable and Bootstrap, with inline JS only.
 */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
require_once __DIR__.'/include/encryption.php';
// Reusable pictorial assets shared with Credit Slips and other ERP modules.
const CREDIT_PAYMENTS_COMMON_ICON_PATH = 'assets/img/common/';
function credit_payments_ui_icon(string $name): string
{
    static $icons = [
        'customer'  => 'customer.webp',
        'customers' => 'customer-group.webp',
        'calendar'  => 'calendar.webp',
        'slip'      => 'credit-slip.webp',
        'ledger'    => 'ledger.webp',
        'payment'   => 'payment.webp',
        'search'    => 'search.webp',
        'document'  => 'document.webp',
    ];
    return CREDIT_PAYMENTS_COMMON_ICON_PATH . ($icons[$name] ?? $icons['customers']);
}
$selectedCustomer = 0;
if (isset($_GET['ref'])) {
    try {
        $ref=(string)$_GET['ref'];
        if(strlen($ref)>350)throw new InvalidArgumentException('Reference too long.');
        $selectedCustomer = decryptReference($ref,'credit-customer');
    } catch(Throwable $e){http_response_code(400);exit('Invalid credit customer reference.');}
}
$pageTitle='Credit Payment Collections';
$ledgerUrl = 'credit-ledger.php' . (isset($_GET['ref']) ? '?ref=' . rawurlencode((string)$_GET['ref']) : '');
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
</head><body><div class="app-shell">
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

<div class="page-head d-flex flex-wrap align-items-center justify-content-between gap-3">
  <div><h1 class="ui-visual-heading"><img src="<?= web_h(credit_payments_ui_icon('payment')) ?>" alt="" aria-hidden="true"><span>Credit Payment Collections</span></h1></div>
  <div class="d-flex align-items-center flex-wrap gap-2 justify-content-end ms-auto ui-visual-actions">
    <a class="btn btn-outline-primary ui-visual-button" href="credit-customers.php"><img src="<?= web_h(credit_payments_ui_icon('customers')) ?>" alt="" aria-hidden="true"> All Customers</a>
    <a class="btn btn-success ui-visual-button" href="credit-slips.php?view=create"><img src="<?= web_h(credit_payments_ui_icon('slip')) ?>" alt="" aria-hidden="true"> Add Credit Slips</a>
    <a class="btn btn-secondary ui-visual-button" href="<?= web_h($ledgerUrl) ?>" id="cpLedgerLink"><img src="<?= web_h(credit_payments_ui_icon('ledger')) ?>" alt="" aria-hidden="true"> Credit Ledger</a>
    <button class="btn btn-warning ui-visual-button" type="button" id="cpCollectTop"><img src="<?= web_h(credit_payments_ui_icon('payment')) ?>" alt="" aria-hidden="true"> Collect Payment</button>
  </div>
</div>
<div id="cpError" class="alert alert-danger" role="alert" hidden></div>

<div class="card mb-3">
 <div class="card-header d-flex justify-content-center gap-2 flex-wrap">
    <button type="button" id="cpByDate" data-ui-visual-button class="btn btn-primary" aria-pressed="true"><img src="<?= web_h(credit_payments_ui_icon('calendar')) ?>" alt="" aria-hidden="true"> By Date</button>
    <button type="button" id="cpByCustomer" data-ui-visual-button class="btn btn-outline-primary" aria-pressed="false"><img src="<?= web_h(credit_payments_ui_icon('customers')) ?>" alt="" aria-hidden="true"> By Customer</button>
 </div>
 <div class="card-body">
    <form id="cpEntryForm" novalidate>
      <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mb-3 align-items-end">
        <div class="col" id="cpFixedDateWrap"><label for="cpFixedDate" class="form-label">Payment Date *</label>
          <div class="ui-visual-control"><img src="<?= web_h(credit_payments_ui_icon('calendar')) ?>" alt="" aria-hidden="true"><input id="cpFixedDate" type="date" class="form-control" required></div></div>
        <div class="col" id="cpFixedCustomerWrap" hidden><label for="cpFixedCustomer" class="form-label">Credit Customer *</label>
          <div class="ui-visual-control"><img src="<?= web_h(credit_payments_ui_icon('customers')) ?>" alt="" aria-hidden="true"><select id="cpFixedCustomer" class="form-select"><option value="">Select Customer</option></select></div></div>
        <div class="col"><label for="cpEmployee" class="form-label">Received By *</label>
          <div class="ui-visual-control"><img src="<?= web_h(credit_payments_ui_icon('customer')) ?>" alt="" aria-hidden="true"><select id="cpEmployee" class="form-select" required><option value="">Select Employee</option></select></div></div>
        <div class="col"><label for="cpTime" class="form-label">Payment Time *</label>
          <input type="time" id="cpTime" class="form-control" required></div>
        <div class="col"><label class="form-label">Total Payment</label><div id="cpEntryTotal" class="fw-bold fs-5">₹0.00</div></div>
      </div>
      <div class="d-flex justify-content-end mb-2"><button class="btn btn-success btn-sm" id="cpSaveTop" type="submit" disabled><i data-lucide="check"></i> Save</button></div>
      <div class="table-scroll">
        <table class="table app-table align-middle table-bordered mb-0" id="cpEntryTable" data-no-responsive="1">
          <thead><tr><th style="width:55px">SL No</th><th id="cpEntryFirstHeading">Credit Customer *</th><th>Amount *</th><th>Mode *</th><th>Ref No</th><th style="width:60px">Action</th></tr></thead>
          <tbody id="cpEntryRows"></tbody>
        </table>
      </div>
      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
        <button class="btn btn-outline-primary" type="button" id="cpAddRows"><i data-lucide="plus"></i> Add Rows</button>
        <button class="btn btn-success" type="submit" id="cpSave" disabled><i data-lucide="check-circle"></i> Save Payments</button>
      </div>
      <div class="text-danger small mt-2" id="cpDayInfo" hidden></div>
    </form>
 </div>
</div>

<div class="card mb-3">
  <div class="card-header"><h2 class="ui-visual-heading"><img src="<?= web_h(credit_payments_ui_icon('ledger')) ?>" alt="" aria-hidden="true"><span>Payment Collection History</span></h2></div>
  <div class="card-body">
    <form id="cpFilterForm" class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 align-items-end mb-3">
      <div class="col"><label class="form-label" for="cpFrom">Start Date *</label><div class="ui-visual-control"><img src="<?= web_h(credit_payments_ui_icon('calendar')) ?>" alt="" aria-hidden="true"><input class="form-control" id="cpFrom" type="date" required></div></div>
      <div class="col"><label class="form-label" for="cpTo">End Date *</label><div class="ui-visual-control"><img src="<?= web_h(credit_payments_ui_icon('calendar')) ?>" alt="" aria-hidden="true"><input class="form-control" id="cpTo" type="date" required></div></div>
      <div class="col"><label class="form-label" for="cpFilterCustomer">Customer Name</label><div class="ui-visual-control"><img src="<?= web_h(credit_payments_ui_icon('customers')) ?>" alt="" aria-hidden="true"><select class="form-select" id="cpFilterCustomer"><option value="">All Customers</option></select></div></div>
      <div class="col"><button type="submit" id="cpShowHistory" class="btn btn-primary w-100 ui-visual-button"><img src="<?= web_h(credit_payments_ui_icon('search')) ?>" alt="" aria-hidden="true"> Show Payment</button></div>
    </form>
    <div class="text-center mb-3"><strong>All Credit Payment Collections: <span id="cpHistoryTotal">₹0.00</span></strong></div>
    <div id="cpHistoryNotice" class="alert alert-warning" hidden></div>
    <div class="table-scroll"><table class="display data-table" id="cpHistoryTable" style="width:100%">
      <thead><tr><th>SL No</th><th>Customer Name</th><th>Date</th><th>Amount</th><th>Mode</th><th>Ref No</th><th>Receipt No</th><th>Status</th><th>Action</th></tr></thead><tbody></tbody>
    </table></div>
  </div>
</div>

<?php require __DIR__.'/model/credit-payments-modals.php'; ?>
<script src="assets/js/appearance.js"></script>
<script>
(function(){'use strict';
 const API='api/credit-payments.php',preselected=<?= json_encode((int)$selectedCustomer) ?>;
 const E=id=>document.getElementById(id),state={mode:preselected?'customer':'date',options:null,table:null,busy:false,token:null,preview:[],rowCount:10};
 const money=v=>'₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const displayDate=v=>{const s=String(v||'').slice(0,10).split('-');return s.length===3?s[2]+'-'+s[1]+'-'+s[0]:String(v||'');};
 const icons=()=>{try{window.lucide?.createIcons();}catch(_){}};
 const modal=id=>bootstrap.Modal.getOrCreateInstance(E(id));
 const allowed=id=>(state.options?.allowed_actions||[]).map(Number).includes(id);
 const option=(s,value,label)=>s.append(new Option(label,String(value)));
 function fail(message){const m=typeof message==='string'?message:message?.message||'Unable to process payment.';
   E('cpError').textContent=m;E('cpError').hidden=false;if(window.showToast)showToast(m,{type:'danger',duration:5});}
 function clearError(){E('cpError').hidden=true;E('cpError').textContent='';}
 function changeToken(){if(!state.busy)state.token=null;}
 function canSave(){return allowed(29)&&state.options?.employees?.length>0&&state.options?.payment_methods?.length>0;}
 function syncPermissions(){E('cpSave').disabled=state.busy||!canSave();E('cpSaveTop').disabled=state.busy||!canSave();
   const info=E('cpDayInfo');info.hidden=true;
   // The backend still enforces ACTION_RECEIVE_PAYMENT (29).
   // Avoid displaying a lengthy view-only instruction in the form.
   // Keep Save disabled when the current user lacks permission.
   for (const id of ['cpSave','cpSaveTop']) {
     E(id).title = allowed(29) ? '' : 'Receive Payment permission required';
   }
   if(allowed(29) && !state.options.employees.length){info.textContent='Configure an active employee before recording payments.';info.hidden=false;}
   else if(allowed(29) && !state.options.payment_methods.length){info.textContent='Configure an active payment method before recording payments.';info.hidden=false;}
 }
 function fillSelect(s,items,placeholder,property='name',filterActive=false){const keep=s.value;s.replaceChildren();option(s,'',placeholder);
   for(const item of items||[]){if(filterActive&&Number(item.status)!==1)continue;option(s,item.id,item[property]+(Number(item.status)===0?' (Inactive)':''));}
   if([...s.options].some(o=>o.value===keep))s.value=keep;
 }
 function cpCountText(c){return [500,200,100,50,20,10,5,2,1].filter(v=>Number(c?.[v])>0).map(v=>'₹'+v+' × '+c[v]).join(' · ');}
 function cpRowCounts(tr){let total=0;const counts={};for(const inp of tr.querySelectorAll('[data-denom]')){const raw=inp.value||'0';if(!/^(?:0|[1-9][0-9]{0,8})$/.test(raw))throw Error('Enter whole nonnegative cash counts.');const n=Number(raw);if(n){counts[inp.dataset.denom]=n;total+=n*Number(inp.dataset.denom);}}return {counts,total};}
 function cpSetupCounts(tr){const cell=tr.querySelector('.cp-amount').parentElement,details=document.createElement('details'),summary=document.createElement('summary'),grid=document.createElement('div'),label=document.createElement('small');summary.textContent='Count cash';summary.className='small';grid.className='d-flex flex-wrap gap-1';details.append(summary,grid,label);cell.append(details);for(const value of [500,200,100,50,20,10,5,2,1]){const l=document.createElement('label'),input=document.createElement('input');l.className='small';l.textContent='₹'+value;input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min=0;input.max=999999999;input.step=1;input.placeholder='0';input.style.width='74px';input.className='form-control form-control-sm';input.dataset.denom=value;l.append(input);grid.append(l);input.addEventListener('input',()=>{try{const d=cpRowCounts(tr);label.textContent=money(d.total);if(d.total)tr.querySelector('.cp-amount').value=d.total.toFixed(2);}catch(e){window.showToast&&window.showToast(e.message,{type:'danger',duration:4});}});}const sync=()=>{const cash=state.options.payment_methods.find(x=>String(x.id)===tr.querySelector('.cp-method').value)?.method_code==='CASH';details.hidden=!cash;if(!cash){grid.querySelectorAll('input').forEach(x=>x.value='');label.textContent='';details.open=false;}};tr.querySelector('.cp-method').addEventListener('change',sync);sync();}
 function cpCode(tr){return (state.options.payment_methods.find(x=>String(x.id)===tr.querySelector('.cp-method').value)||{}).method_code||'';}
 function cpSelect(cls,label,items,fmt){return '<select class="form-select form-select-sm mb-1 '+cls+'"><option value="">'+label+'</option>'+(items||[]).map(i=>'<option value="'+Number(i.id)+'">'+esc(fmt(i))+'</option>').join('')+'</select>';}
 function cpSetupExtra(tr){const box=tr.querySelector('.cp-extra'),sel=tr.querySelector('.cp-method');
   const sync=()=>{const c=cpCode(tr),o=state.options;
     if(c==='UPI')box.innerHTML=cpSelect('cp-wallet','Select Wallet *',o.wallets,i=>i.name);
     else if(c==='CARD')box.innerHTML=cpSelect('cp-card','Select Card *',o.cards,i=>i.name);
     else if(c==='CHEQUE')box.innerHTML='<input class="form-control form-control-sm mb-1 cp-chqno" maxlength="40" placeholder="Cheque Number *" autocomplete="off"><input type="date" class="form-control form-control-sm mb-1 cp-chqdate" title="Cheque Date *">'+cpSelect('cp-chqbank','Select Bank *',o.banks,i=>i.name);
     else box.innerHTML='';};
   sel.addEventListener('change',sync);sync();}
 function row(){if(E('cpEntryRows').children.length>=50)return;
   const tr=document.createElement('tr');tr.className='cp-entry-row';
   tr.innerHTML='<td class="cp-serial"></td><td><select class="form-select form-select-sm cp-customer"><option value="">Select Customer</option></select><input type="date" class="form-control form-control-sm cp-date" hidden></td>'+
     '<td><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" class="form-control form-control-sm cp-amount" placeholder="0.00" autocomplete="off"></td>'+
     '<td><select class="form-select form-select-sm cp-method"><option value="">Select Mode</option></select><div class="cp-extra mt-1"></div></td>'+
     '<td><input class="form-control form-control-sm cp-reference" maxlength="100" placeholder="Reference"></td>'+
     '<td><button type="button" class="btn btn-outline-danger btn-sm cp-remove" title="Remove row"><i data-lucide="trash-2"></i></button></td>';
   E('cpEntryRows').append(tr);
   fillSelect(tr.querySelector('.cp-customer'),state.options?.customers,'Select Customer','name',true);
   fillSelect(tr.querySelector('.cp-method'),state.options?.payment_methods,'Select Mode','method_name');
   const cash=(state.options?.payment_methods||[]).find(m=>m.method_code==='CASH');
   if(cash)tr.querySelector('.cp-method').value=String(cash.id);cpSetupCounts(tr);cpSetupExtra(tr);
   tr.querySelector('.cp-date').value=AppRuntime.workingDate();
   tr.querySelector('.cp-remove').addEventListener('click',()=>{tr.remove();numberRows();changeToken();sumRows();});
   tr.addEventListener('input',()=>{changeToken();sumRows();});tr.addEventListener('change',()=>{changeToken();sumRows();});
   numberRows();syncModeRow(tr);icons();
 }
 function numberRows(){[...E('cpEntryRows').children].forEach((tr,i)=>tr.querySelector('.cp-serial').textContent=i+1);}
 function syncModeRow(tr){const byDate=state.mode==='date';tr.querySelector('.cp-customer').hidden=!byDate;tr.querySelector('.cp-date').hidden=byDate;}
 function mode(next){state.mode=next;E('cpByDate').className='btn '+(next==='date'?'btn-primary':'btn-outline-primary');
   E('cpByCustomer').className='btn '+(next==='customer'?'btn-primary':'btn-outline-primary');
   E('cpByDate').setAttribute('aria-pressed',String(next==='date'));
   E('cpByCustomer').setAttribute('aria-pressed',String(next==='customer'));
   E('cpFixedDateWrap').hidden=next!=='date';E('cpFixedCustomerWrap').hidden=next!=='customer';
   E('cpEntryFirstHeading').textContent=next==='date'?'Credit Customer *':'Date *';
   [...E('cpEntryRows').children].forEach(syncModeRow);changeToken();
 }
 function sumRows(){let sum=0;for(const tr of E('cpEntryRows').children){const n=tr.querySelector('.cp-amount').value.trim();if(/^\d+(?:\.\d{1,2})?$/.test(n))sum+=Number(n);}E('cpEntryTotal').textContent=money(sum);}
 function getRows(){const result=[];let index=0;
   for(const tr of E('cpEntryRows').children){index++;const v=s=>tr.querySelector(s).value.trim();
     const amount=(x=>x!==''&&Number(x)===0?'':x)(v('.cp-amount')),ref=v('.cp-reference'),group=v('.cp-customer'),date=v('.cp-date'),method=v('.cp-method');
     // Entirely untouched rows are ignored; partial rows must be corrected.
     const untouched=!amount&&!ref&&(state.mode==='date'?!group:!date||date===AppRuntime.workingDate());
     if(untouched)continue;
     if(!/^(?:0|[1-9]\d{0,11})(?:\.\d{1,2})?$/.test(amount)||Number(amount)<=0)throw Error('Enter a valid amount on row '+index+'.');
     if(!method)throw Error('Select payment mode on row '+index+'.');
     const selected=(state.options.payment_methods||[]).find(x=>String(x.id)===method);
     const code=selected?.method_code,x=c=>tr.querySelector(c)?.value.trim()||'';
     if(code==='UPI'&&!x('.cp-wallet'))throw Error('Select wallet on row '+index+'.');
     if(code==='CARD'&&!x('.cp-card'))throw Error('Select card on row '+index+'.');
     if(code==='CHEQUE'){if(!x('.cp-chqno'))throw Error('Enter cheque number on row '+index+'.');if(!x('.cp-chqdate'))throw Error('Select cheque date on row '+index+'.');if(!x('.cp-chqbank'))throw Error('Select bank on row '+index+'.');}
     if(state.mode==='date'&&!group)throw Error('Select credit customer on row '+index+'.');
     if(state.mode==='customer'&&!date)throw Error('Select date on row '+index+'.');
     result.push({group_id:state.mode==='date'?group:E('cpFixedCustomer').value,
       date:state.mode==='customer'?date:E('cpFixedDate').value,
       amount,method_id:method,reference_no:ref,wallet_id:x('.cp-wallet'),card_machine_id:x('.cp-card'),cheque_no:x('.cp-chqno'),cheque_date:x('.cp-chqdate'),cheque_bank_id:x('.cp-chqbank'),denominations:(()=>{const d=cpRowCounts(tr);if(d.total&&Number(amount)!==d.total)throw Error('Denomination total must match payment amount on row '+index+'.');return d.total?d.counts:null;})()});
   }
   return result;
 }
 function collectRows(e){e?.preventDefault();clearError();if(state.busy||!canSave())return;
   try{
     if(!E('cpEmployee').value)throw Error('Select Received By employee.');
     if(!E('cpTime').value)throw Error('Select Payment Time.');
     if(state.mode==='date'&&!E('cpFixedDate').value)throw Error('Select Payment Date.');
     if(state.mode==='customer'&&!E('cpFixedCustomer').value)throw Error('Select Credit Customer.');
     const rows=getRows();if(!rows.length)throw Error('Enter at least one payment row.');
     if(rows.length>50)throw Error('Only 50 payments can be saved at once.');
     const total=rows.reduce((x,r)=>x+Math.round(Number(r.amount)*100),0)/100;
     state.preview=rows;
     E('cpConfirmCount').textContent=rows.length;
     E('cpConfirmTotal').textContent=money(total);
     modal('cpConfirmModal').show();
   }catch(err){fail(err);}
 }
 function newToken(){if(!window.crypto?.getRandomValues)throw Error('Secure browser randomness is unavailable.');
   const a=crypto.getRandomValues(new Uint8Array(16));return [...a].map(b=>b.toString(16).padStart(2,'0')).join('');}
 async function save(){if(state.busy)return;state.busy=true;E('cpConfirmSave').disabled=true;syncPermissions();clearError();
   try{
     if(!state.token)state.token=newToken();
     const result=await App.api(API,{method:'POST',body:{operation:'bulk_collect',entry_mode:state.mode,
       group_id:E('cpFixedCustomer').value,date:E('cpFixedDate').value,
       employee_id:E('cpEmployee').value,time:E('cpTime').value,rows:state.preview,request_token:state.token}});
     modal('cpConfirmModal').hide();state.token=null;E('cpEntryRows').replaceChildren();
     for(let i=0;i<10;i++)row();sumRows();
     if(window.showToast)showToast(result.message||'Payments saved successfully.',{type:'success',duration:4});
     await loadHistory();
   }catch(err){fail(err);}finally{state.busy=false;E('cpConfirmSave').disabled=false;syncPermissions();}
 }
 function initTable(){
   state.table=AppDataTable.init('#cpHistoryTable',{appSearch:false,searching:false,
     serverSide:false,order:[],autoWidth:false,pageLength:25,
     lengthMenu:[[10,25,50,100],[10,25,50,100]],drawCallback:icons,
     buttons:['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((ext,i)=>({extend:ext,text:['Copy','CSV','Excel','PDF','Print'][i],title:'Credit Payment Collections'})),
     columnDefs:[{targets:'_all',defaultContent:''}],
     columns:[
       {data:'serial',orderable:false},{data:'customer_name',render:v=>esc(v||'')},
       {data:'received_at',render:(v,t)=>t==='display'?esc(displayDate(v)):v},
       {data:'amount',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)||0},
       {data:'modes',render:v=>esc(v||'—')},{data:'reference_no',render:v=>esc(v||'—')},
       {data:'receipt_no',render:v=>esc(v||'—')},
       {data:'status',render:(v,t,row)=>t==='display'?(Number(v)===1?'<span class="badge bg-success">Posted</span>':Number(v)===3?'<span class="badge bg-warning text-dark">Cheque Pending</span>':(row.bounced?'<span class="badge bg-danger">Bounced</span>':'<span class="badge bg-danger">Reversed</span>')):Number(v)},
       {data:'id',orderable:false,searchable:false,render:(v,t)=>t==='display'?'<button class="btn btn-outline-primary btn-sm" type="button" data-cp-view="'+Number(v)+'" title="View receipt"><i data-lucide="eye"></i></button>':v}
     ],language:{emptyTable:'No payment collections found.'}
   });
 }
 async function loadHistory(){const from=E('cpFrom').value,to=E('cpTo').value,group=E('cpFilterCustomer').value;
   if(!from||!to||from>to){fail('Choose valid Start Date and End Date.');return;}
   E('cpShowHistory').disabled=true;clearError();
   try{
     const p=new URLSearchParams({view:'list',from,to});if(group)p.set('group_id',group);
     const result=await App.api(API+'?'+p.toString());const data=result.data||{};
     E('cpHistoryTotal').textContent=money(data.totals?.posted);
     E('cpHistoryNotice').hidden=!data.truncated;
     E('cpHistoryNotice').textContent=data.truncated?'Showing the latest 500 receipts. Narrow your date range to view all entries.':'';
     state.table.clear().rows.add((data.rows||[]).map((r,i)=>({...r,serial:i+1}))).draw();
     AppDataTable.applyExportPermissions(state.table,state.options.allowed_actions||[]);
     icons();
   }catch(err){fail(err);}finally{E('cpShowHistory').disabled=false;}
 }
 async function viewReceipt(id){clearError();try{const r=await App.api(API+'?'+new URLSearchParams({view:'receipt',id}));const x=r.data||{};
   E('cpReceiptNumber').textContent=x.receipt_no||'—';E('cpReceiptCustomer').textContent=x.customer_name||'—';
   E('cpReceiptDate').textContent=String(x.received_at||'—');E('cpReceiptEmployee').textContent=x.cashier||'—';
   E('cpReceiptAmount').textContent=money(x.amount);let counts=null;try{counts=JSON.parse(x.denominations_json||'null');}catch(e){}E('cpReceiptAmount').textContent+=counts?' · '+cpCountText(counts):'';E('cpReceiptStatus').textContent=Number(x.status)===1?'Posted':Number(x.status)===3?'Cheque Pending - balance not reduced yet':'Reversed';state.receiptId=Number(x.id);const canRev=[1,3].includes(Number(x.status))&&allowed(29);E('cpReverseBtn').hidden=!canRev;E('cpReverseReason').hidden=!canRev;const pend=Number(x.status)===3&&allowed(29);E('cpClearBtn').hidden=!pend;E('cpBounceBtn').hidden=!pend;E('cpReverseReason').value='';
   const body=E('cpReceiptModes');body.replaceChildren();for(const entry of x.allocations||[]){const tr=document.createElement('tr');
     for(const item of [entry.method_name||'—',entry.reference_no||'—',money(entry.amount)]){
       const td=document.createElement('td');td.textContent=item;tr.append(td);}
     body.append(tr);
   }if(!body.children.length){const tr=document.createElement('tr');const td=document.createElement('td');td.colSpan=3;td.textContent='No payment allocations.';tr.append(td);body.append(tr);}
   modal('cpReceiptModal').show();
 }catch(err){fail(err);}}
 async function boot(){try{const r=await App.api(API+'?view=options');state.options=r.data||{};
   fillSelect(E('cpFixedCustomer'),state.options.customers,'Select Customer','name',true);
   fillSelect(E('cpFilterCustomer'),state.options.customers,'All Customers');
   fillSelect(E('cpEmployee'),state.options.employees,'Select Employee');
   const logged=state.options.employees?.find(e=>Number(e.user_id)>0&&Number(e.user_id)===Number(state.options.logged_in_user_id));
   if(logged)E('cpEmployee').value=String(logged.id);
   else if(state.options.employees?.length===1)E('cpEmployee').value=String(state.options.employees[0].id);
   const today=AppRuntime.workingDate();E('cpFixedDate').value=today;E('cpFrom').value=today.slice(0,8)+'01';E('cpTo').value=today;
   const d=new Date();E('cpTime').value=String(d.getHours()).padStart(2,'0')+':'+String(d.getMinutes()).padStart(2,'0');
   for(let i=0;i<10;i++)row();
   if(preselected&&[...E('cpFixedCustomer').options].some(o=>o.value===String(preselected))){E('cpFixedCustomer').value=String(preselected);E('cpFilterCustomer').value=String(preselected);}
   mode(state.mode);syncPermissions();await loadHistory();
 }catch(err){fail(err);E('cpSave').disabled=true;}}
 E('cpByDate').addEventListener('click',()=>mode('date'));
 E('cpByCustomer').addEventListener('click',()=>mode('customer'));
 E('cpCollectTop').addEventListener('click',()=>{E('cpEntryForm').scrollIntoView({block:'start',behavior:'smooth'});E(state.mode==='date'?'cpFixedDate':'cpFixedCustomer').focus();});
 E('cpAddRows').addEventListener('click',()=>{for(let i=0;i<5;i++)row();});
 E('cpEntryForm').addEventListener('submit',collectRows);
 E('cpConfirmSave').addEventListener('click',save);
 E('cpFilterForm').addEventListener('submit',e=>{e.preventDefault();loadHistory();});
 for(const [btn,to] of [['cpClearBtn','cleared'],['cpBounceBtn','bounced']])E(btn).addEventListener('click',async()=>{const reason=E('cpReverseReason').value.trim();if(to==='bounced'&&reason.length<5){fail('Enter a reason of at least 5 characters for a bounced cheque.');return;}E(btn).disabled=true;try{await App.api(API,{method:'POST',body:{operation:'cheque_status',receipt_id:state.receiptId,to,reason}});modal('cpReceiptModal').hide();await loadHistory();}catch(err){fail(err);}finally{E(btn).disabled=false;}});
 E('cpReverseBtn').addEventListener('click',async()=>{const reason=E('cpReverseReason').value.trim();if(reason.length<5){fail('Enter a reason of at least 5 characters.');return;}E('cpReverseBtn').disabled=true;try{const r=await App.api(API,{method:'POST',body:{operation:'reverse',receipt_id:state.receiptId,reason}});modal('cpReceiptModal').hide();await loadHistory();}catch(err){fail(err);}finally{E('cpReverseBtn').disabled=false;}});
 E('cpHistoryTable').addEventListener('click',e=>{const button=e.target.closest('[data-cp-view]');if(button)viewReceipt(button.dataset.cpView);});
 for(const id of ['cpFixedDate','cpFixedCustomer','cpEmployee','cpTime'])E(id).addEventListener('change',changeToken);
 initTable();boot();icons();
})();
</script>
</section></main></div><script src="assets/js/validation.js" data-numeric-only></script></body></html>
