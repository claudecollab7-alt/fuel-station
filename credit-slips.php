<?php
/** Fuel Station ERP | Credit Slips | Existing theme and shared AppDataTable. */
declare(strict_types=1);
require_once __DIR__ . '/include/web-config.php';
require_once __DIR__ . '/include/encryption.php';
// Decrypt account selections server-side; never accept plaintext IDs in navigation.
$selectedCreditGroup = 0;
if (isset($_GET['ref'])) {
    try {
        $selectedCreditGroup = decryptReference((string) $_GET['ref'], 'credit-customer');
    } catch (Throwable $error) {
        http_response_code(400);
        exit('Invalid credit customer reference.');
    }
}
$pageTitle='Credit Slips';
$isCreate=($_GET['view']??'')==='create';
$hasLedger=is_file(__DIR__.'/credit-ledger.php');
$hasCustomers=is_file(__DIR__.'/credit-customers.php');
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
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
/* Credit Slips only: pictorial form accents match the shared ERP theme. */
.cs-visual-title {display:inline-flex;align-items:center;gap:10px;min-width:0;}
.cs-visual-title img {width:33px;height:33px;object-fit:contain;flex-shrink:0;}
.cs-visual-field {min-width:0;}
.cs-visual-control {display:flex;align-items:center;gap:8px;min-width:0;width:100%;}
.cs-visual-control > img {width:35px;height:35px;flex:0 0 35px;object-fit:contain;background:transparent;}
.cs-visual-control > .form-control,.cs-visual-control > .form-select {flex:1 1 auto;width:1%;min-width:0;}
.cs-inline-pic {width:21px;height:21px;object-fit:contain;vertical-align:middle;margin-right:5px;background:transparent;}
.cs-picture-btn img {width:23px;height:23px;object-fit:contain;margin-right:5px;vertical-align:middle;}
.cs-mode-btn {flex:1 1 160px;max-width:370px;}
.cs-mode-btn img {width:21px;height:21px;object-fit:contain;margin-right:4px;vertical-align:middle;}
.cs-visual-field .form-label {display:block;margin-bottom:6px;}
@media (max-width:575.98px) {
  .cs-visual-control > img {width:30px;height:30px;flex-basis:30px;}
  .cs-visual-title img {width:27px;height:27px;}
}
</style>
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
<div class="page-head"><div><h1 class="cs-visual-title"><img src="assets/img/credit-slips-ui/slip.webp" alt="" aria-hidden="true"><span><?= $isCreate?'Add Credit Slips':'All Credit Slips' ?></span></h1></div>
<div class="buttons d-flex flex-wrap justify-content-end gap-2 ms-auto">
<?php if($isCreate): ?>
<a class="btn btn-outline-secondary" href="credit-slips.php"><i data-lucide="arrow-left"></i> Back</a>
<button class="btn btn-outline-success" type="button" id="csImport"><i data-lucide="file-spreadsheet"></i> Import From Excel</button><input type="file" id="csImportFile" accept=".csv,.xlsx" hidden><button class="btn btn-outline-secondary" type="button" id="csTemplate">Template</button><button class="btn btn-primary cs-picture-btn" type="button" id="csOpenCustomerTop"><img src="assets/img/credit-slips-ui/customer.webp" alt="" aria-hidden="true"> Add New Credit Customer</button>
<?php else: ?>
<?php if($hasLedger): ?><a class="btn btn-secondary" href="credit-ledger.php"><i data-lucide="book-open"></i> Credit Ledger</a><?php else: ?><button class="btn btn-secondary" disabled type="button" title="Planned module"><i data-lucide="book-open"></i> Credit Ledger</button><?php endif; ?>
<a class="btn btn-primary" id="csAddLink" href="credit-slips.php?view=create"><i data-lucide="plus-circle"></i> Add Credit Slips</a>
<button type="button" class="btn btn-warning cs-picture-btn" id="csTempOpen"><img src="assets/img/credit-slips-ui/slip.webp" alt="" aria-hidden="true"> Temporary Credit Slips</button>
<?php endif; ?>
</div></div>
<div class="alert alert-warning" role="alert" id="csAlert" hidden></div>

<section id="csCreateArea" <?= !$isCreate?'hidden':'' ?>>
<div class="d-flex flex-wrap justify-content-center gap-2 mb-3" id="csModeTabs">
<button class="btn btn-primary cs-mode-btn" type="button" data-cs-mode="customer"><img src="assets/img/credit-slips-ui/customers.webp" alt="" aria-hidden="true"> Customer Wise</button>
<button class="btn btn-outline-success cs-mode-btn" type="button" data-cs-mode="slip"><img src="assets/img/credit-slips-ui/slip.webp" alt="" aria-hidden="true"> Slip Wise</button>
<button class="btn btn-outline-info cs-mode-btn" type="button" data-cs-mode="vehicle"><img src="assets/img/credit-slips-ui/vehicle.webp" alt="" aria-hidden="true"> Vehicle Wise</button>
</div>
<div class="card mb-3"><div class="card-body"><form id="csEntryForm" autocomplete="off">
<div class="row g-3 align-items-end mb-3">
<div class="col-md-3 cs-visual-field"><label class="form-label" for="csEntryDate">Business Date *</label><div class="cs-visual-control"><img src="assets/img/credit-slips-ui/calendar.webp" alt="" aria-hidden="true"><input type="date" class="form-control" id="csEntryDate" required readonly></div></div>
<div class="col-md-4 cs-visual-field" id="csDefaultGroupArea"><label class="form-label" for="csDefaultGroup">Customer Wise — Credit Account</label><div class="cs-visual-control"><img src="assets/img/credit-slips-ui/customers.webp" alt="" aria-hidden="true"><select class="form-select" id="csDefaultGroup"><option value="">Select Customer</option></select></div></div>
<div class="col-md-3"><label for="csRowCount" class="form-label">No. of Credit Slips *</label><input id="csRowCount" class="form-control" type="text" inputmode="numeric" data-validation="number" min="1" max="50" value="10"></div><div class="col-md-2"><button type="button" id="csGenerate" class="btn btn-success w-100">Submit</button></div></div><div id="csEditor" hidden><div class="d-flex flex-wrap gap-3 mb-3">
<label class="form-check"><input class="form-check-input" type="checkbox" id="csManualSlip"><span class="form-check-label">Manual Slip No</span></label>
<label class="form-check"><input class="form-check-input" type="checkbox" id="csVehicleToggle" checked><span class="form-check-label">Vehicle No</span></label>
<label class="form-check"><input class="form-check-input" type="checkbox" id="csNotesToggle"><span class="form-check-label">Notes</span></label>
</div>
<datalist id="csVehicleList"></datalist>
<div class="table-scroll"><table class="table app-table data-table table-bordered align-middle" id="csEntryTable"><thead><tr>
<th>SL No</th><th>Slip No</th><th><img class="cs-inline-pic" src="assets/img/credit-slips-ui/customers.webp" alt="" aria-hidden="true">Credit Customer *</th><th><img class="cs-inline-pic" src="assets/img/credit-slips-ui/fuel.webp" alt="" aria-hidden="true">Fuel Type *</th><th><img class="cs-inline-pic" src="assets/img/credit-slips-ui/fuel.webp" alt="" aria-hidden="true">Gun / Cashier *</th><th>Rate ₹/L</th><th>Qty (L)</th><th>Amount (₹)</th><th>Vehicle No</th><th>Cash Given</th><th>Driver Name</th><th><img class="cs-inline-pic" src="assets/img/credit-slips-ui/customer.webp" alt="" aria-hidden="true">Personal</th><th>Notes</th><th></th>
</tr></thead><tbody id="csEntryRows"></tbody></table></div>
<div class="d-flex flex-wrap align-items-center justify-content-between mt-3 gap-3">
<div class="d-flex gap-2 flex-wrap"><button class="btn btn-info" id="csMoreRows" type="button"><i data-lucide="plus"></i> Add Rows</button><button class="btn btn-outline-primary cs-picture-btn" id="csOpenCustomer" type="button"><img src="assets/img/credit-slips-ui/customer.webp" alt="" aria-hidden="true"> Add Credit Customer</button></div>
<strong id="csEntryTotal">Total ₹0.00</strong>
<button class="btn btn-success" type="submit" id="csPost" disabled><i data-lucide="check-circle"></i> Save Credit Slips</button>
</div></div></form></div></div>
</section>
<section id="csListArea" class="mt-3">
<div class="row row-cols-2 row-cols-xl-4 g-3 mb-3" <?= $isCreate?'hidden':'' ?>>
<?php foreach([
  ['csTotal','Total Credit Slips','receipt-text','blue'],
  ['csAmount','Credit Amount','indian-rupee','teal'],
  ['csPosted','Posted Slips','check-circle','green'],
  ['csCancelled','Cancelled Slips','ban','orange']
] as $kpi): ?>
<div class="col"><div class="card kpi-card h-100"><div class="card-body"><div class="d-flex align-items-center gap-3">
<span class="kpi-icon <?= web_h($kpi[3]) ?>"><i data-lucide="<?= web_h($kpi[2]) ?>"></i></span>
<div><div class="kpi-label"><?= web_h($kpi[1]) ?></div><div class="kpi-value" id="<?= web_h($kpi[0]) ?>">—</div></div>
</div></div></div></div><?php endforeach; ?>
</div>
<div class="card mb-3" <?= $isCreate?'hidden':'' ?>><div class="card-body"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 align-items-end">
<div class="col cs-visual-field"><label class="form-label" for="csFrom">Start Date</label><div class="cs-visual-control"><img src="assets/img/credit-slips-ui/calendar.webp" alt="" aria-hidden="true"><input type="date" class="form-control" id="csFrom"></div></div>
<div class="col cs-visual-field"><label class="form-label" for="csTo">End Date</label><div class="cs-visual-control"><img src="assets/img/credit-slips-ui/calendar.webp" alt="" aria-hidden="true"><input type="date" class="form-control" id="csTo"></div></div>
<div class="col cs-visual-field"><label class="form-label" for="csGroup">Credit Customer</label><div class="cs-visual-control"><img src="assets/img/credit-slips-ui/customers.webp" alt="" aria-hidden="true"><select class="form-select" id="csGroup"><option value="">All Customers</option></select></div></div>
<div class="col cs-visual-field"><label class="form-label" for="csFuel">Fuel Type</label><div class="cs-visual-control"><img src="assets/img/credit-slips-ui/fuel.webp" alt="" aria-hidden="true"><select class="form-select" id="csFuel"><option value="">All Fuels</option></select></div></div>
<div class="col cs-visual-field"><label class="form-label" for="csPersonal">Personal</label><div class="cs-visual-control"><img src="assets/img/credit-slips-ui/customer.webp" alt="" aria-hidden="true"><select class="form-select" id="csPersonal"><option value="">All</option><option value="1">Personal Only</option><option value="0">Regular Only</option></select></div></div>
</div><div class="d-flex justify-content-end mt-3"><button type="button" class="btn btn-success" id="csShow"><i data-lucide="list-filter"></i> Show Slips</button></div></div></div>
<div class="card table-card"><div class="card-header d-flex justify-content-between flex-wrap gap-2 align-items-center"><h2 class="cs-visual-title"><img src="assets/img/credit-slips-ui/slip.webp" alt="" aria-hidden="true"><span><?= $isCreate?'Credit Slips Total':'All Credit Slips' ?></span></h2><div class="d-flex flex-wrap align-items-center gap-3"><strong id="csListAmount">₹0.00</strong><span id="csSelectedTotal" class="small text-muted">Selected: ₹0.00</span></div></div>
<div class="table-scroll"><table class="display data-table" id="csTable" style="width:100%"><thead><tr>
<th>SL No</th><th>Date</th><th>Customer</th><th>Slip No</th><th>Product</th><th>Qty</th><th>Amount</th>
<th>Veh No</th><th>Driver Name</th><th>Cashier</th><th>Status</th><th>Actions</th><th><input type="checkbox" id="csSelectAll" aria-label="Select visible slips"></th>
</tr></thead><tbody></tbody></table></div>
</div>
</section>

<?php require __DIR__.'/model/credit-slips-modals.php'; ?>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div>
<script src="assets/js/appearance.js"></script>
<script>
(function(){'use strict';
const API='api/credit-slips.php';
const CREATE=<?= $isCreate?'true':'false' ?>;
const URL_GROUP=<?= json_encode($selectedCreditGroup ? (string)$selectedCreditGroup : null) ?>;
const $=id=>document.getElementById(id);
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const cash=v=>'₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
const state={groups:[],beneficiaries:[],fuels:[],assignments:[],rates:{},allowed:[],table:null,entryTable:null,rows:[],busy:false,mode:'customer',dayOpen:false,request:0,selected:new Set(),generated:false};
const can=id=>state.allowed.includes(Number(id));
function icons(){try{window.lucide?.createIcons()}catch(e){}}
function toast(msg,type='success'){if(window.showToast)window.showToast(msg,{type,duration:4});}
function alertMsg(message='',type='danger'){const n=$('csAlert');n.hidden=!message;n.textContent=message;n.className='alert alert-'+type;if(message&&type==='danger')toast(message,'danger');}
function modal(id){return bootstrap.Modal.getOrCreateInstance($(id));}
function opt(v,txt){const x=document.createElement('option');x.value=String(v);x.textContent=String(txt);return x;}
function fill(id,rows,placeholder,selected=''){let s=$(id);s.replaceChildren(opt('',placeholder));rows.forEach(r=>s.append(opt(r.value,r.text)));s.value=String(selected??'');s._globalSelect?.refresh();}
function moneyCents(raw){const v=String(raw??'').trim();if(!/^\d+(?:\.\d{1,2})?$/.test(v))return 0;return Math.round(Number(v)*100);}
function number3(v){return Number(v||0).toFixed(3);}
function setupOptions(data){state.groups=data.groups||[];state.beneficiaries=data.beneficiaries||[];state.fuels=data.fuels||[];state.assignments=data.assignments||[];
state.rates=data.rates||{};
if($('csVehicleList')){const names=[...new Set(state.beneficiaries.map(x=>String(x.vehicle_no||'').trim()).filter(Boolean))];$('csVehicleList').replaceChildren(...names.map(v=>opt(v,v)));}
state.allowed=(data.allowed_actions||[]).map(Number);state.dayOpen=!!data.day_open;
if($('csGroup'))fill('csGroup',state.groups.map(x=>({value:x.id,text:x.name})),'All Customers',$('csGroup').value);
if($('csFuel'))fill('csFuel',state.fuels.map(x=>({value:x.id,text:x.name})),'All Fuels',$('csFuel').value);
if($('csDefaultGroup'))fill('csDefaultGroup',state.groups.filter(x=>Number(x.status)===1).map(x=>({value:x.id,text:x.name})),'Select Customer',$('csDefaultGroup').value);
if(CREATE){$('csEntryDate').value=data.business_date;$('csEntryDate').max=data.business_date;$('csEntryDate').min=data.business_date;
$('csPost').disabled=!can(11)||!state.dayOpen;
if(!state.dayOpen)alertMsg('Open the selected business day and assign an active gun in Cashiers On Duty before posting slips.','warning');
if(!state.assignments.length)alertMsg('No active gun assignments found for the selected date. Set up Cashiers On Duty first.','warning');
}
if($('csAddLink'))$('csAddLink').classList.toggle('disabled',!can(11));
}
function entryActive(){return state.beneficiaries.filter(x=>(state.mode!=='customer'||!$('csDefaultGroup').value||String(x.indent_group_id)===$('csDefaultGroup').value)&&Number(x.status)===1&&state.groups.some(g=>Number(g.id)===Number(x.indent_group_id)&&Number(g.status)===1));}
// Ignore the empty-state placeholder row inserted by DataTables after deleting all entries.
function entryRows(){return [...$('csEntryRows').querySelectorAll('tr')].filter(tr=>tr.querySelector('.cs-quantity'));}
function newRow(data={}){
const body=$('csEntryRows');if(entryRows().length>=50){toast('Maximum 50 rows per batch.','warning');return;}
const tr=document.createElement('tr');tr.innerHTML=`
<td class="cs-count"></td>
<td><input class="form-control form-control-sm cs-slip-no" maxlength="50" placeholder="Auto" disabled></td>
<td><select class="form-select form-select-sm cs-beneficiary"><option value="">Select Customer</option></select></td>
<td><select class="form-select form-select-sm cs-fuel-select"><option value="">Select Fuel</option></select></td>
<td><select class="form-select form-select-sm cs-assignment"><option value="">Select Gun</option></select></td>
<td><input class="form-control form-control-sm cs-rate" readonly value="—" tabindex="-1"></td>
<td><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="3" min="0" class="form-control form-control-sm cs-quantity" placeholder="0.000"></td>
<td><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" class="form-control form-control-sm cs-amount" placeholder="0.00"></td>
<td><input class="form-control form-control-sm cs-vehicle" maxlength="30" list="csVehicleList"></td>
<td><input class="form-control form-control-sm cs-cash" inputmode="decimal" value="" placeholder="0" data-validation="number" step="0.01" min="0"></td>
<td><input class="form-control form-control-sm cs-driver" maxlength="150"></td>
<td class="text-center"><input type="checkbox" class="form-check-input cs-personal" aria-label="Personal credit slip"></td>
<td><input class="form-control form-control-sm cs-notes" maxlength="255"></td>
<td><button type="button" class="btn btn-outline-danger btn-sm cs-delete" title="Remove row"><i data-lucide="trash-2"></i></button></td>`;
const ben=tr.querySelector('.cs-beneficiary');ben.append(...entryActive().map(x=>opt(x.id,x.group_name+' / '+x.name)));
const fuel=tr.querySelector('.cs-fuel-select');fuel.append(...state.fuels.map(x=>opt(x.id,x.name)));const defaultFuel=state.fuels.find(x=>x.name==='HSD'&&state.assignments.some(a=>String(a.fuel_type_id)===String(x.id)))||state.fuels.find(x=>state.assignments.some(a=>String(a.fuel_type_id)===String(x.id)));if(defaultFuel)fuel.value=String(defaultFuel.id);
tr.querySelector('.cs-delete').addEventListener('click',()=>{if(state.entryTable)state.entryTable.row(tr).remove().draw(false);else tr.remove();renumber();total();});
ben.addEventListener('change',()=>{const selected=state.beneficiaries.find(x=>String(x.id)===ben.value);if(selected&&selected.vehicle_no&&!tr.querySelector('.cs-vehicle').value)tr.querySelector('.cs-vehicle').value=selected.vehicle_no;});
fuel.addEventListener('change',()=>{renderAssignment(tr);calc(tr);});
tr.querySelector('.cs-assignment').addEventListener('change',()=>calc(tr));
tr.querySelector('.cs-quantity').addEventListener('input',()=>{tr.dataset.entryBasis='qty';calc(tr);});
tr.querySelector('.cs-amount').addEventListener('input',()=>{tr.dataset.entryBasis='amount';calc(tr);});
tr.querySelector('.cs-amount').addEventListener('blur',()=>normalizeAmount(tr));
tr.querySelector('.cs-vehicle').addEventListener('input',()=>{tr.dataset.vehicleEntered='1';});
tr.querySelector('.cs-vehicle').addEventListener('change',()=>{const number=tr.querySelector('.cs-vehicle').value.trim().toUpperCase();
if(!number)return;const matches=entryActive().filter(x=>String(x.vehicle_no||'').trim().toUpperCase()===number);
if(matches.length===1){ben.value=String(matches[0].id);ben._globalSelect?.refresh();}
});
tr.querySelector('.cs-cash').addEventListener('input',total);
if(state.mode==='customer'&&$('csDefaultGroup').value){const x=entryActive().find(v=>String(v.indent_group_id)===$('csDefaultGroup').value);if(x){ben.value=String(x.id);ben.dispatchEvent(new Event('change'));}}
if(data.beneficiary)ben.value=data.beneficiary;
renderAssignment(tr);
if(state.entryTable)state.entryTable.row.add(tr).draw(false);else body.append(tr);
toggleFields();renumber();calc(tr);icons();
}
function renderAssignment(tr){const s=tr.querySelector('.cs-assignment');const previous=s.value;const fuel=tr.querySelector('.cs-fuel-select').value;
s.replaceChildren(opt('','Select Gun'));
const matches=state.assignments.filter(a=>String(a.fuel_type_id)===fuel);
matches.forEach(a=>s.append(opt(a.id,a.gun_code+' / '+a.employee_name)));
if(matches.some(x=>String(x.id)===previous))s.value=previous;
else if(matches.length===1)s.value=String(matches[0].id);
}
// Keep the same integer rounding as the API: quantity and rate in thousandths,
// money in paise. The stored slip amount is always round(quantity * rate, 2).
function csScaled(raw,places,maxWhole){
 const v=String(raw??'').trim();
 if(!new RegExp('^\\d+(?:\\.\\d{1,'+places+'})?$').test(v))return null;
 const [whole,frac='']=v.split('.');
 if(Number(whole)>maxWhole)return null;
 const n=Number(whole)*10**places+Number(frac.padEnd(places,'0'));
 return Number.isSafeInteger(n)?n:null;
}
function csRateMills(tr){return csScaled(state.rates[tr.querySelector('.cs-fuel-select').value],3,9999)||0;}
function csSaleCents(qty,rate){return Math.floor((qty*rate+5000)/10000);}
function csQtyFromAmount(cents,rate){return Math.floor((cents*10000+Math.floor(rate/2))/rate);}
function csFormat(n,places){return (n/10**places).toFixed(places);}
function calc(tr){
 const rate=csRateMills(tr),qty=tr.querySelector('.cs-quantity'),amount=tr.querySelector('.cs-amount');
 tr.querySelector('.cs-rate').value=rate?csFormat(rate,3):'—';
 if(tr.dataset.entryBasis==='amount'){
   const cents=csScaled(amount.value,2,99999999);
   const q=rate&&cents!==null&&cents>0?csQtyFromAmount(cents,rate):0;
   qty.value=q>0&&q<=99999999?csFormat(q,3):'';
 }else{
   const q=csScaled(qty.value,3,99999);
   amount.value=rate&&q!==null&&q>0?csFormat(csSaleCents(q,rate),2):'';
 }
 total();
}
function normalizeAmount(tr){
 if(tr.dataset.entryBasis!=='amount')return false;
 const amount=tr.querySelector('.cs-amount'),rate=csRateMills(tr),q=csScaled(tr.querySelector('.cs-quantity').value,3,99999),requested=csScaled(amount.value,2,99999999);
 if(!rate||!q||requested===null||requested<=0)return false;
 const cents=csSaleCents(q,rate);
 amount.value=csFormat(cents,2);total();
 if(cents!==requested){toast('Amount adjusted to '+cash(cents/100)+' to match the quantity rounded to 3 decimals.','warning');return true;}
 return false;
}
function renumber(){entryRows().forEach((r,i)=>r.querySelector('.cs-count').textContent=String(i+1));}
function total(){let cents=0,given=0;for(const tr of entryRows()){cents+=moneyCents(tr.querySelector('.cs-amount').value);given+=moneyCents(tr.querySelector('.cs-cash').value);}
// Cash Given is paid out to the customer, so the customer owes it on top of the fuel amount.
$('csEntryTotal').textContent='Total '+cash(cents/100)+(given?' + Cash Given '+cash(given/100)+' = Customer Owes '+cash((cents+given)/100):'');}
function toggleFields(){
const manual=$('csManualSlip').checked,vehicle=$('csVehicleToggle').checked,notes=$('csNotesToggle').checked;
for(const tr of entryRows()){tr.querySelector('.cs-slip-no').disabled=!manual;
tr.querySelector('.cs-vehicle').disabled=!vehicle;
tr.querySelector('.cs-notes').disabled=!notes;}
}
function rowUsed(tr){return !!(tr.querySelector('.cs-quantity').value.trim()||tr.querySelector('.cs-amount').value.trim()||tr.querySelector('.cs-slip-no').value.trim()||tr.querySelector('.cs-driver').value.trim()||tr.querySelector('.cs-notes').value.trim()||(!/^0*(?:\.0*)?$/.test(tr.querySelector('.cs-cash').value.trim()))||tr.dataset.vehicleEntered==='1'||tr.querySelector('.cs-personal').checked);}
function clearEntry(){if(state.entryTable)state.entryTable.clear().draw(false);else $('csEntryRows').replaceChildren();total();}
function generate(){if(!state.dayOpen||!can(11)){alertMsg('Open the selected day and ensure posting permission.');return;}if(state.mode==='customer'&&!$('csDefaultGroup').value){alertMsg('Select a credit customer.');return;}
 const n=Number($('csRowCount').value);if(!Number.isInteger(n)||n<1||n>50){alertMsg('Enter a row count from 1 to 50.');return;}
 if(entryRows().some(rowUsed)){toast('Save or remove the existing entered rows before generating a new batch.','warning');return;}
 clearEntry();state.generated=true;$('csEditor').hidden=false;for(let i=0;i<n;i++)newRow();state.entryTable?.columns.adjust();const first=entryRows()[0];if(first&&state.mode==='vehicle')first.querySelector('.cs-vehicle').focus();else if(first&&state.mode==='slip')first.querySelector('.cs-slip-no').focus();}
function setMode(mode){if(mode!==state.mode&&entryRows().some(rowUsed)){toast('Save or remove entered rows before switching mode.','warning');return;}
 if(mode!==state.mode){clearEntry();state.generated=false;$('csEditor').hidden=true;}state.mode=mode;
 for(const b of document.querySelectorAll('[data-cs-mode]')){const on=b.dataset.csMode===mode;b.className='btn cs-mode-btn '+(on?'btn-success':'btn-info');b.setAttribute('aria-pressed',String(on));}
 $('csDefaultGroupArea').hidden=mode!=='customer';$('csManualSlip').checked=mode==='slip'||mode==='vehicle';$('csVehicleToggle').checked=true;toggleFields();}
function updateSelected(){const sum=state.rows.filter(r=>Number(r.status)===1&&state.selected.has(String(r.id))).reduce((a,r)=>a+moneyCents(r.amount),0);$('csSelectedTotal').textContent='Selected: '+cash(sum/100);const visible=state.table?.rows({page:'current',search:'applied'}).data().toArray().filter(r=>Number(r.status)===1)||[];$('csSelectAll').checked=visible.length>0&&visible.every(r=>state.selected.has(String(r.id)));$('csSelectAll').indeterminate=visible.some(r=>state.selected.has(String(r.id)))&&!$('csSelectAll').checked;}
function loadTable(data){
$('csTotal').textContent=Number(data.summary?.total||0).toLocaleString('en-IN');
$('csAmount').textContent=cash(data.summary?.amount);
$('csPosted').textContent=Number(data.summary?.posted||0).toLocaleString('en-IN');
$('csCancelled').textContent=Number(data.summary?.cancelled||0).toLocaleString('en-IN');
$('csListAmount').textContent=cash(data.summary?.amount);
state.rows=data.rows||[];state.selected.clear();
if(data.truncated)alertMsg('Showing the latest 5,000 slips for these filters. Narrow the date range for a complete list.','warning');else if(!CREATE)alertMsg('');
if(state.table){state.table.clear().rows.add(state.rows).draw();AppDataTable.applyExportPermissions(state.table,state.allowed);}
icons();
}
function initTable(){
if(!window.AppDataTable){alertMsg('Shared ERP DataTable component could not load.');return;}
state.table=AppDataTable.init('#csTable',{serverSide:false,searching:true,appSearch:true,autoWidth:false,pageLength:50,
  order:[[1,'desc']],appPageLengths:[10,25,50,100],
  columns:[
    {data:null,orderable:false,searchable:false,render:(_v,_t,_r,m)=>m.row+1},
    {data:'issued_at',render:(v,t)=>t==='display'?esc(String(v||'').slice(0,10).split('-').reverse().join('-')):v},
    {data:'customer_name',render:(v,t,r)=>{
      if(t!=='display')return v??'';
      const ref=String(r.group_ref||'');
      return /^r1\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/.test(ref)
        ? '<a class="text-primary fw-semibold" href="credit-ledger.php?ref='+encodeURIComponent(ref)+'&date='+encodeURIComponent(String(r.issued_at).slice(0,10))+'" title="Open Customer Ledger">'+esc(v||'—')+'</a>'
        : esc(v||'—');
    }},
    {data:'issue_no',render:(v,t)=>t==='display'?esc(v):v},
    {data:'fuel_name',render:(v,t)=>t==='display'?esc(v):v},
    {data:'quantity',className:'text-end',render:(v,t)=>t==='display'?number3(v):Number(v)},
    {data:'amount',className:'text-end',render:(v,t)=>t==='display'?cash(v):Number(v)},
    {data:'vehicle_no',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
    {data:'driver_name',render:(v,t)=>t==='display'?esc(v||'—'):(v||'')},
    {data:'cashier_name',render:(v,t)=>t==='display'?esc(v):v},
    {data:'status',render:(v,t)=>t==='display'?(Number(v)===1?'<span class="dt-status active">Posted</span>':'<span class="dt-status inactive">Cancelled</span>'):Number(v)},
    {data:null,orderable:false,searchable:false,render:(_v,t,r)=>{if(t!=='display')return '';let html='<button type="button" class="btn btn-info btn-sm" data-cs-detail="'+Number(r.id)+'" title="View"><i data-lucide="eye"></i></button>';if(Number(r.status)===1&&r.group_ref){const url='credit-ledger.php?ref='+encodeURIComponent(r.group_ref)+'&slip='+Number(r.id)+'&date='+encodeURIComponent(String(r.issued_at).slice(0,10));if(can(3))html+=' <a class="btn btn-outline-success btn-sm" href="'+esc(url+'&action=edit')+'" title="Edit"><i data-lucide="square-pen"></i></a>';if(can(4))html+=' <a class="btn btn-outline-danger btn-sm" href="'+esc(url+'&action=delete')+'" title="Delete"><i data-lucide="trash-2"></i></a>';}return html;}},
    {data:null,orderable:false,searchable:false,render:(_v,t,r)=>t==='display'&&Number(r.status)===1?'<input type="checkbox" class="cs-select" data-id="'+Number(r.id)+'" aria-label="Select slip" '+(state.selected.has(String(r.id))?'checked':'')+'>':''}
  ],language:{emptyTable:'No credit slips found.'}
});
window.jQuery('#csTable').on('draw.dt',()=>{let p=state.table.page.info();state.table.column(0,{page:'current'}).nodes().each((c,i)=>c.textContent=String(p.start+i+1));for(const cb of $('csTable').querySelectorAll('.cs-select'))cb.checked=state.selected.has(cb.dataset.id);updateSelected();icons();});
$('csTable').addEventListener('change',e=>{if(!e.target.matches('.cs-select'))return;const id=e.target.dataset.id;if(e.target.checked)state.selected.add(id);else state.selected.delete(id);updateSelected();});
$('csSelectAll').addEventListener('change',e=>{for(const r of state.table.rows({page:'current',search:'applied'}).data().toArray()){if(Number(r.status)!==1)continue;if(e.target.checked)state.selected.add(String(r.id));else state.selected.delete(String(r.id));}for(const cb of $('csTable').querySelectorAll('.cs-select'))cb.checked=state.selected.has(cb.dataset.id);updateSelected();});
$('csTable').addEventListener('click',e=>{const b=e.target.closest('[data-cs-detail]');if(!b)return;const r=state.rows.find(x=>String(x.id)===b.dataset.csDetail);if(!r)return;
for(const [id,value] of Object.entries({csDetailNo:r.issue_no,csDetailDate:r.issued_at,csDetailAccount:r.customer_name,csDetailBeneficiary:r.beneficiary_name,
csDetailProduct:r.fuel_name,csDetailGun:r.gun_code+' / '+r.cashier_name,csDetailQuantity:number3(r.quantity),csDetailRate:cash(r.rate),
csDetailAmount:cash(r.amount),csDetailReceived:cash(r.cash_given||0),csDetailVehicle:r.vehicle_no||'—',csDetailDriver:r.driver_name||'—',csDetailStatus:Number(r.status)===1?'Posted':'Cancelled'}))$(id).textContent=value;
modal('csDetailModal').show();});
}
async function loadList(first=false){const seq=++state.request;
try{const params=new URLSearchParams({view:'list',from:$('csFrom').value,to:$('csTo').value});
for(const [id,key] of [['csGroup','group_id'],['csFuel','fuel_type_id'],['csPersonal','personal']]){if($(id).value)params.set(key,$(id).value);}
const response=await App.api(API+'?'+params);if(seq!==state.request)return;const data=response.data||{};
if(!CREATE)setupOptions(data);loadTable(data);}
catch(e){alertMsg(e.message||'Unable to load Credit Slips.');}}
async function startCreate(){try{const response=await App.api(API+'?view=options&date='+encodeURIComponent(AppRuntime.workingDate()));const data=response.data||{};setupOptions(data);
// Keep the selected customer when opening Add Credit Slips from Customer Details.
if(URL_GROUP && /^\d+$/.test(URL_GROUP) && state.groups.some(g=>String(g.id)===URL_GROUP && Number(g.status)===1)){
  $('csDefaultGroup').value=URL_GROUP;state.previousGroup=URL_GROUP;$('csDefaultGroup')._globalSelect?.refresh();
}
setMode('customer');if(URL_GROUP&&$('csDefaultGroup').value)generate();await loadList();}
catch(e){alertMsg(e.message||'Unable to load Credit Slips form.');await loadList();}}
function captureRows(){const rows=[];
for(const [i,tr] of entryRows().entries()){
 const get=cl=>tr.querySelector('.'+cl),v=cl=>get(cl).value.trim(),enabled=cl=>get(cl).disabled?'':v(cl),n=i+1;
 const qty=v('cs-quantity'),amount=v('cs-amount'),cashRaw=v('cs-cash');
 const cashValue=csScaled(cashRaw||'0',2,99999999);
 // Ignore untouched/default-only rows, including a prefilled customer/vehicle.
 // A partially entered transaction is NOT silently skipped.
 const used=qty!==''||amount!==''||enabled('cs-slip-no')!==''||v('cs-driver')!==''||enabled('cs-notes')!==''||cashValue!==0||get('cs-personal').checked||(tr.dataset.vehicleEntered==='1'&&enabled('cs-vehicle')!=='');
 if(!used)continue;
 const fail=(message,cl)=>{get(cl)?.focus();throw Error('Row '+n+': '+message);};
 if(!v('cs-beneficiary'))fail('Select a credit customer.','cs-beneficiary');
 if(state.mode==='customer'&&!entryActive().some(b=>String(b.id)===v('cs-beneficiary')))fail('Select a beneficiary belonging to the selected customer.','cs-beneficiary');
 if(cashValue===null)fail('Cash Given must be a valid amount.','cs-cash');
 // Cash Given is cash paid out to the customer, not fuel. A row may carry only Cash Given;
 // the gun / cashier still says which cashier paid it out.
 if(cashValue>0&&csScaled(qty||'0',3,99999)===0&&csScaled(amount||'0',2,99999999)===0){
   if(!v('cs-assignment'))fail('Select the gun / cashier who gave the cash.','cs-assignment');
   rows.push({issue_no:enabled('cs-slip-no'),beneficiary_id:v('cs-beneficiary'),fuel_type_id:'',assignment_id:v('cs-assignment'),quantity:'',
   vehicle_no:enabled('cs-vehicle'),cash_given:csFormat(cashValue,2),driver_name:v('cs-driver'),notes:enabled('cs-notes'),is_personal:get('cs-personal').checked?1:0});
   continue;
 }
 if(!v('cs-fuel-select'))fail('Select a fuel type.','cs-fuel-select');
 if(!v('cs-assignment'))fail('Select a gun / cashier.','cs-assignment');
 const rate=csRateMills(tr);
 if(!rate)fail('Fuel rate is not available.','cs-fuel-select');
 const q=csScaled(qty,3,99999),a=csScaled(amount,2,99999999);
 if(tr.dataset.entryBasis==='amount'&&(!a||!q))fail('Enter a valid positive amount that gives a valid quantity.','cs-amount');
 if(!q)fail('Enter a positive quantity (up to 3 decimal places) or amount.','cs-quantity');
 const cents=csSaleCents(q,rate);
 if(cents<1||cents>9999999999)fail('Calculated amount is outside the permitted range.','cs-amount');
 if(a!==cents){
   get('cs-amount').value=csFormat(cents,2);total();
   fail('Amount adjusted to '+cash(cents/100)+' to match the recorded quantity. Verify and click Save again.','cs-amount');
 }
 rows.push({issue_no:enabled('cs-slip-no'),beneficiary_id:v('cs-beneficiary'),fuel_type_id:v('cs-fuel-select'),
 assignment_id:v('cs-assignment'),quantity:csFormat(q,3),expected_amount:csFormat(cents,2),vehicle_no:enabled('cs-vehicle'),
 cash_given:csFormat(cashValue,2),driver_name:v('cs-driver'),notes:enabled('cs-notes'),is_personal:get('cs-personal').checked?1:0});
}
return rows;
}
async function post(e){e.preventDefault();if(state.busy||!state.generated||!can(11)||!state.dayOpen)return;
let rows;try{rows=captureRows();}catch(err){alertMsg(err.message);return;}if(!rows.length){alertMsg('Enter at least one valid credit slip row.');return;}
if(rows.length>50){alertMsg('Maximum 50 slips per batch.');return;}
state.busy=true;$('csPost').disabled=true;
try{const res=await App.api(API,{method:'POST',body:{operation:'bulk_post',date:$('csEntryDate').value,rows}});
toast(res.message||'Credit Slips saved.');const count=Math.min(50,Math.max(1,Number($('csRowCount').value)||10));clearEntry();for(let i=0;i<count;i++)newRow();await loadList();}
catch(e){alertMsg(e.message||'Unable to save Credit Slips.');}finally{state.busy=false;$('csPost').disabled=!can(11)||!state.dayOpen;}}
async function addCustomer(e){e.preventDefault();const names=[...$('csNewCustomerForm').querySelectorAll('.cs-new-name')].map(x=>x.value.trim()).filter(Boolean);if(!names.length){alertMsg('Enter at least one customer name.');return;}
$('csCustomerSave').disabled=true;
try{const res=await App.api('api/credit-customers.php',{method:'POST',body:{operation:'bulk_add',rows:names.map(name=>({name}))}});
modal('csCustomerModal').hide();toast(res.message||'Credit customers processed.');await startCreateReload();}
catch(err){alertMsg(err.message||'Unable to add customer.');}finally{$('csCustomerSave').disabled=false;}}
async function startCreateReload(){const old=entryRows().map(tr=>({beneficiary:tr.querySelector('.cs-beneficiary').value,fuel:tr.querySelector('.cs-fuel-select').value,
assignment:tr.querySelector('.cs-assignment').value,qty:tr.querySelector('.cs-quantity').value,amount:tr.querySelector('.cs-amount').value,basis:tr.dataset.entryBasis||'qty',vehicleEntered:tr.dataset.vehicleEntered||'',vehicle:tr.querySelector('.cs-vehicle').value,
cash:tr.querySelector('.cs-cash').value,driver:tr.querySelector('.cs-driver').value,slip:tr.querySelector('.cs-slip-no').value,personal:tr.querySelector('.cs-personal').checked,notes:tr.querySelector('.cs-notes').value}));
const res=await App.api(API+'?view=options&date='+encodeURIComponent(AppRuntime.workingDate()));setupOptions(res.data||{});if(state.entryTable)state.entryTable.clear().draw(false);else $('csEntryRows').replaceChildren();
for(const v of old){newRow();const tr=$('csEntryRows').lastElementChild;for(const [className,val] of Object.entries({'cs-beneficiary':v.beneficiary,'cs-fuel-select':v.fuel,'cs-quantity':v.qty,'cs-amount':v.amount,'cs-vehicle':v.vehicle,'cs-cash':v.cash,'cs-driver':v.driver,'cs-slip-no':v.slip,'cs-notes':v.notes}))tr.querySelector('.'+className).value=val;
tr.dataset.entryBasis=v.basis;tr.dataset.vehicleEntered=v.vehicleEntered;tr.querySelector('.cs-personal').checked=v.personal;renderAssignment(tr);tr.querySelector('.cs-assignment').value=v.assignment;calc(tr);}
}
function initEntryTable(){
// Existing ERP AppDataTable provides responsive labels/cards. Editing rows must
// never be sorted, filtered or paged or the submitted batch could be incomplete.
if(!window.AppDataTable?.ensureAvailable?.()){alertMsg('Shared ERP DataTable component could not load.');return;}
state.entryTable=AppDataTable.init('#csEntryTable',{
 serverSide:false,searching:false,appSearch:false,ordering:false,paging:false,
 info:false,autoWidth:false,order:[],buttons:[],columnDefs:[{targets:'_all',orderable:false,searchable:false}],
 language:{emptyTable:'Add credit slips using Add Rows.'}
});
// The input grid is an editor, not a report: use only AppDataTable's responsive
// table layout, without list controls (Show entries, Search, Export, footer).
const controls=state.entryTable?._appControls;
if(controls){controls.searchRow?.remove();controls.toolbar?.remove();controls.footer?.remove();}
window.jQuery('#csEntryTable').on('draw.dt',()=>{renumber();icons();});
}
function parseCSV(raw){let rows=[],row=[],field='',quoted=false;raw=raw.replace(/^\uFEFF/,'');for(let i=0;i<raw.length;i++){const c=raw[i];if(c==='"'){if(quoted&&raw[i+1]==='"'){field+='"';i++;}else quoted=!quoted;}else if(c===','&&!quoted){row.push(field);field='';}else if((c==='\n'||c==='\r')&&!quoted){if(c==='\r'&&raw[i+1]==='\n')i++;row.push(field);rows.push(row);row=[];field='';}else field+=c;}if(quoted)throw Error('Invalid CSV quotes.');if(field||row.length){row.push(field);rows.push(row);}return rows;}
async function readImport(file){if(file.size>2*1024*1024)throw Error('Choose a file smaller than 2 MB.');if(/\.csv$/i.test(file.name))return parseCSV(await file.text());if(!/\.xlsx$/i.test(file.name)||!window.JSZip)throw Error('Choose an Excel .xlsx or CSV file.');const zip=await JSZip.loadAsync(await file.arrayBuffer());const parse=raw=>{const x=new DOMParser().parseFromString(raw,'application/xml');if(x.querySelector('parsererror'))throw Error('Invalid workbook XML.');return x;};const entry=zip.file('xl/worksheets/sheet1.xml');if(!entry)throw Error('Use a workbook with data on its first worksheet.');const shared=zip.file('xl/sharedStrings.xml');const strings=shared?[...parse(await shared.async('string')).getElementsByTagName('si')].map(x=>[...x.getElementsByTagName('t')].map(t=>t.textContent).join('')):[];const xml=parse(await entry.async('string'));return [...xml.getElementsByTagName('row')].map(r=>{const arr=[];for(const c of r.getElementsByTagName('c')){const m=(c.getAttribute('r')||'').match(/^[A-Z]+/);if(!m)continue;let n=0;for(const a of m[0])n=n*26+a.charCodeAt(0)-64;if(n>30)continue;const v=c.getElementsByTagName('v')[0]?.textContent||'';arr[n-1]=c.getAttribute('t')==='s'?(strings[Number(v)]||''):c.getAttribute('t')==='inlineStr'?[...c.getElementsByTagName('t')].map(x=>x.textContent).join(''):v;}return arr;});}
function initImport(){const headers=['Customer','Product','Gun','Quantity','Amount','Slip No','Vehicle No','Cash Given','Driver Name'];$('csTemplate').addEventListener('click',()=>{const url=URL.createObjectURL(new Blob([headers.join(',')+'\r\n'],{type:'text/csv'}));const a=document.createElement('a');a.href=url;a.download='credit-slips-template.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);});$('csImport').addEventListener('click',()=>{if(entryRows().some(rowUsed)){toast('Save or remove entered rows before importing.','warning');return;}$('csImportFile').click();});$('csImportFile').addEventListener('change',async e=>{const file=e.target.files[0];e.target.value='';if(!file)return;try{if(!state.dayOpen||!can(11))throw Error('Open the business day before importing.');const data=await readImport(file);const norm=x=>String(x||'').trim().toLowerCase();const header=data.shift()||[];const columns=headers.map(h=>header.findIndex(v=>norm(v)===norm(h)));if(columns[0]<0||columns[1]<0||(columns[3]<0&&columns[4]<0))throw Error('Use the template: Customer, Product and Quantity or Amount are required.');const rows=data.filter(r=>r.some(v=>String(v||'').trim()));if(!rows.length||rows.length>50)throw Error('Import 1 to 50 slips per batch.');const planned=rows.map((r,i)=>{const get=n=>String(r[columns[n]]??'').trim();const customers=state.beneficiaries.filter(b=>Number(b.status)===1&&state.groups.some(g=>Number(g.id)===Number(b.indent_group_id)&&Number(g.status)===1)&&(norm(b.group_name+' / '+b.name)===norm(get(0))||norm(b.group_name)===norm(get(0))||norm(b.name)===norm(get(0))));if(customers.length!==1)throw Error('Import row '+(i+2)+': customer is missing or ambiguous. Use the exact customer / beneficiary name.');const fuel=state.fuels.find(f=>norm(f.name)===norm(get(1)));if(!fuel)throw Error('Import row '+(i+2)+': invalid product.');const guns=state.assignments.filter(a=>String(a.fuel_type_id)===String(fuel.id)&&(!get(2)||norm(a.gun_code)===norm(get(2))));if(guns.length!==1)throw Error('Import row '+(i+2)+': select an unambiguous assigned gun.');return {customer:customers[0].id,fuel:fuel.id,gun:guns[0].id,qty:get(3),amount:get(4),slip:get(5),vehicle:get(6),cash:get(7)||'0.00',driver:get(8)};});setMode('slip');clearEntry();$('csEditor').hidden=false;state.generated=true;$('csRowCount').value=String(planned.length);for(const v of planned){newRow({beneficiary:String(v.customer)});const tr=entryRows().at(-1);tr.querySelector('.cs-fuel-select').value=String(v.fuel);renderAssignment(tr);tr.querySelector('.cs-assignment').value=String(v.gun);for(const [cl,val] of Object.entries({'cs-quantity':v.qty,'cs-amount':v.amount,'cs-slip-no':v.slip,'cs-vehicle':v.vehicle,'cs-cash':v.cash,'cs-driver':v.driver}))tr.querySelector('.'+cl).value=val;tr.dataset.entryBasis=v.amount&&!v.qty?'amount':'qty';calc(tr);normalizeAmount(tr);}toast('Imported '+planned.length+' rows. Review and click Save.');}catch(err){alertMsg(err.message);}});}
function initCreate(){
initEntryTable();
$('csGenerate').addEventListener('click',generate);$('csMoreRows').addEventListener('click',()=>{for(let i=0;i<5&&entryRows().length<50;i++)newRow();});
$('csEntryForm').addEventListener('submit',post);
$('csManualSlip').addEventListener('change',toggleFields);
$('csVehicleToggle').addEventListener('change',toggleFields);
$('csNotesToggle').addEventListener('change',toggleFields);
$('csDefaultGroup').addEventListener('change',()=>{if(entryRows().some(rowUsed)){$('csDefaultGroup').value=state.previousGroup||'';$('csDefaultGroup')._globalSelect?.refresh();toast('Save or remove entered rows before changing the customer.','warning');return;}state.previousGroup=$('csDefaultGroup').value;clearEntry();$('csEditor').hidden=true;state.generated=false;});
for(const id of ['csOpenCustomer','csOpenCustomerTop'])$(id)?.addEventListener('click',()=>{$('csNewCustomerForm').reset();modal('csCustomerModal').show();});
$('csNewCustomerForm').addEventListener('submit',addCustomer);
for(const b of document.querySelectorAll('[data-cs-mode]'))b.addEventListener('click',()=>setMode(b.dataset.csMode));
startCreate();
}
function initList(){
const today=AppRuntime.actualToday(), d=new Date(AppRuntime.workingDate()+'T12:00:00');
const from=new Date(d.getTime()-6*86400000);const start=from.getFullYear()+'-'+String(from.getMonth()+1).padStart(2,'0')+'-'+String(from.getDate()).padStart(2,'0');
$('csFrom').value=start;$('csTo').value=AppRuntime.workingDate();
const dsrDate=new URLSearchParams(location.search).get('date')||'';
if(/^\d{4}-\d{2}-\d{2}$/.test(dsrDate)&&Number.isFinite(Date.parse(dsrDate))&&new Date(dsrDate).toISOString().slice(0,10)===dsrDate&&dsrDate<=today){$('csFrom').value=dsrDate;$('csTo').value=dsrDate;}
const dsrParams=new URLSearchParams(location.search),dsrFrom=dsrParams.get('from')||'',dsrTo=dsrParams.get('to')||'';
const validDsrDate=v=>/^\d{4}-\d{2}-\d{2}$/.test(v)&&Number.isFinite(Date.parse(v))&&new Date(v).toISOString().slice(0,10)===v&&v<=today&&v>='2000-01-01';
if(validDsrDate(dsrFrom)&&validDsrDate(dsrTo)&&dsrFrom<=dsrTo){$('csFrom').value=dsrFrom;$('csTo').value=dsrTo;}

if(URL_GROUP && /^\d+$/.test(URL_GROUP) && Number(URL_GROUP)>0){$('csGroup').append(opt(URL_GROUP,'Selected customer'));$('csGroup').value=URL_GROUP;}
$('csShow').addEventListener('click',()=>loadList());
initTable();loadList(true);
}
// Temporary Credit extension: keep ordinary credit slips and temporary advances separate.
const temp={rows:[],employees:[],methods:[],allowed:[],dayOpen:false,businessDate:'',busy:false};
const cents=v=>Math.round(Number(v||0)*100);
function tempBusy(b,id){temp.busy=b;if($(id))$(id).disabled=b;}
function tempMethodOptions(id,previous=''){
 const el=$(id);if(!el)return;
 fill(id,temp.methods.map(x=>({value:x.id,text:x.method_name})),'Select Mode',previous);
 if(!el.value){const cashMode=temp.methods.find(x=>x.method_code==='CASH');if(cashMode)el.value=String(cashMode.id);}
}
function tempReceivedToggle(){
 const show=cents($('csTempReceived').value)>0;
 $('csTempInitialPayArea').hidden=!show;
 $('csTempMethod').required=show;
 if(show)tempMethodOptions('csTempMethod',$('csTempMethod').value);
}
function tempLoadOptions(data){
 temp.allowed=(data.allowed_actions||[]).map(Number);
 temp.employees=data.employees||[];
 temp.methods=data.payment_methods||[];
 temp.dayOpen=!!data.day_open;
 temp.businessDate=String(data.business_date||'');
 $('csTempDate').value=temp.businessDate;
 for(const id of ['csTempCashier','csTempPayCashier'])
  fill(id,temp.employees.map(e=>({value:e.id,text:e.name})),'Select Cashier',$(id).value);
 for(const id of ['csTempMethod','csTempPayMethod'])tempMethodOptions(id,$(id).value);
 const permitted=temp.allowed.includes(2);
 const enabled=permitted&&temp.dayOpen;
 $('csTempNew').disabled=!enabled;
 $('csTempNew').title=enabled?'Add New Amount':(!permitted?'Create permission is required':'Open the current business day before adding an amount');
 const notice=$('csTempAccessNotice');
 notice.hidden=enabled;
 $('csTempAccessText').textContent=permitted?'Current business day is not open. Open it through Cashiers On Duty before adding an amount.':'Create permission is not available for this login.';
 $('csTempDutyLink').hidden=!permitted||temp.dayOpen;
}
function tempRender(data){
 const rows=data.rows||[];temp.rows=rows;
 const body=$('csTempRows');body.replaceChildren();
 if(!rows.length){const tr=document.createElement('tr');tr.innerHTML='<td colspan="9" class="text-center text-muted">No temporary credits found.</td>';body.append(tr);}
 else for(const [i,r] of rows.entries()){
  const pending=cents(r.pending_amount);
  const canReceive=temp.allowed.includes(29)&&temp.dayOpen&&pending>0&&Number(r.status)===1;
  const tr=document.createElement('tr');
  tr.innerHTML=`<td data-label="SL No">${i+1}</td>
   <td data-label="Cashier">${esc(r.cashier_name)}</td>
   <td data-label="Date">${esc(String(r.entry_date).split('-').reverse().join('-'))}</td>
   <td data-label="Customer Name">${esc(r.customer_name)}</td>
   <td data-label="Actual Amount" class="text-end">${cash(r.actual_amount)}</td>
   <td data-label="Pending Amount" class="text-end">${cash(r.pending_amount)}</td>
   <td data-label="Received Amount" class="text-end">${cash(r.received_amount)}</td>
   <td data-label="Payment Mode">${esc(r.payment_mode||'—')}</td>
   <td data-label="Actions">${canReceive?`<button class="btn btn-success btn-sm" type="button" data-cs-temp-receive="${Number(r.id)}">Receive</button>`:(Number(r.status)===2?'<span class="dt-status inactive">Cancelled</span>':'—')}</td>`;
  body.append(tr);
 }
 $('csTempTotalActual').textContent=cash(data.totals?.actual);
 $('csTempTotalPending').textContent=cash(data.totals?.pending);
 $('csTempTotalReceived').textContent=cash(data.totals?.received);
 $('csTempNotice').hidden=!data.truncated;
 $('csTempNotice').textContent=data.truncated?'Showing the latest 1,000 records. Review earlier entries in the ledger.':'';
 icons();
}
async function tempLoad(){
 $('csTempNew').disabled=true;
 $('csTempNew').title='Loading Temporary Credit';
 $('csTempAccessNotice').hidden=true;
 $('csTempRows').innerHTML='<tr><td colspan="9" class="text-center text-muted">Loading temporary credits...</td></tr>';
 try{
  const result=await App.api(API+'?view=temp&date='+encodeURIComponent(AppRuntime.workingDate()));
  tempLoadOptions(result.data||{});tempRender(result.data||{});
 }catch(error){
  $('csTempRows').innerHTML='<tr><td colspan="9" class="text-center text-danger">Unable to load temporary credits.</td></tr>';
  $('csTempAccessNotice').hidden=false;
  $('csTempAccessText').textContent=error.message||'Unable to load Temporary Credit.';
  $('csTempDutyLink').hidden=true;
  alertMsg(error.message||'Unable to load Temporary Credit.');
 }
}
// Show one Bootstrap modal at a time. Keep the list and entry/payment forms
// as separate sibling modals (never nest one modal inside another).
let tempNextModal = null;
let tempReturnBusy = false;
function tempChild(modalId){
 if(temp.busy)return;
 const list=$('csTempModal');
 if(!list.classList.contains('show')){modal(modalId).show();return;}
 tempNextModal=modalId;
 modal('csTempModal').hide();
}
async function tempReturnToList(){
 if(tempReturnBusy)return;
 tempReturnBusy=true;
 try{
  modal('csTempModal').show();
  await tempLoad();
 }finally{tempReturnBusy=false;}
}
function tempInitNew(){
 if(!temp.allowed.includes(2)||!temp.dayOpen)return;
 $('csTempNewForm').reset();$('csTempDate').value=temp.businessDate;
 fill('csTempCashier',temp.employees.map(e=>({value:e.id,text:e.name})),'Select Cashier');
 $('csTempReceived').value='';tempMethodOptions('csTempMethod');tempReceivedToggle();
 tempChild('csTempNewModal');
}
function tempInitReceive(id){
 const r=temp.rows.find(x=>Number(x.id)===Number(id));if(!r)return;
 $('csTempPayForm').reset();
 $('csTempPayId').value=String(r.id);
 $('csTempPayCustomer').textContent=String(r.customer_name);
 $('csTempPayPending').textContent=cash(r.pending_amount);
 $('csTempPayAmount').value=Number(r.pending_amount).toFixed(2);
 fill('csTempPayCashier',temp.employees.map(e=>({value:e.id,text:e.name})),'Select Cashier',r.cashier_employee_id);
 tempMethodOptions('csTempPayMethod');tempChild('csTempPayModal');
}
async function tempCreate(e){e.preventDefault();if(temp.busy)return;
 const amount=$('csTempAmount').value.trim(),received=$('csTempReceived').value.trim()||'0';
 if(!temp.dayOpen){alertMsg('Open the current business day first.');return;}
 if(cents(received)>cents(amount)){alertMsg('Received Amount cannot exceed Amount.');return;}
 const payload={operation:'temp_create',date:$('csTempDate').value,customer_name:$('csTempCustomer').value.trim(),
  actual_amount:amount,cashier_employee_id:$('csTempCashier').value,received_amount:received,
  payment_method_id:cents(received)>0?$('csTempMethod').value:'',reference_no:$('csTempReference').value.trim(),notes:$('csTempNotes').value.trim()};
 tempBusy(true,'csTempSave');
 try{const res=await App.api(API,{method:'POST',body:payload});toast(res.message||'Temporary Credit saved.');modal('csTempNewModal').hide();}
 catch(error){alertMsg(error.message||'Unable to save Temporary Credit.');}
 finally{tempBusy(false,'csTempSave');}
}
async function tempReceive(e){e.preventDefault();if(temp.busy)return;
 const payload={operation:'temp_receive',date:temp.businessDate,id:$('csTempPayId').value,
  amount:$('csTempPayAmount').value.trim(),cashier_employee_id:$('csTempPayCashier').value,
  payment_method_id:$('csTempPayMethod').value,reference_no:$('csTempPayReference').value.trim()};
 tempBusy(true,'csTempPaySave');
 try{const res=await App.api(API,{method:'POST',body:payload});toast(res.message||'Payment saved.');modal('csTempPayModal').hide();}
 catch(error){alertMsg(error.message||'Unable to save Temporary Credit payment.');}
 finally{tempBusy(false,'csTempPaySave');}
}
function tempInit(){
 const button=$('csTempOpen');if(!button)return;
 button.addEventListener('click',()=>{modal('csTempModal').show();tempLoad();});
 $('csTempNew').addEventListener('click',tempInitNew);
 $('csTempNewForm').addEventListener('submit',tempCreate);
 $('csTempPayForm').addEventListener('submit',tempReceive);
 $('csTempReceived').addEventListener('input',tempReceivedToggle);
 $('csTempRows').addEventListener('click',e=>{
  const btn=e.target.closest('[data-cs-temp-receive]');if(btn)tempInitReceive(btn.dataset.csTempReceive);
 });
 // The next modal opens only after the list has completely closed.
 $('csTempModal').addEventListener('hidden.bs.modal',()=>{
  if(!tempNextModal)return;
  const next=tempNextModal;tempNextModal=null;
  modal(next).show();
 });
 $('csTempNewModal').addEventListener('shown.bs.modal',()=>$('csTempCustomer').focus());
 $('csTempPayModal').addEventListener('shown.bs.modal',()=>$('csTempPayAmount').focus());
 // Save, Cancel, X and Esc all return to a fresh Temporary Credit list.
 for(const id of ['csTempNewModal','csTempPayModal']){
  $(id).addEventListener('hidden.bs.modal',tempReturnToList);
 }
}

if(CREATE){$('csFrom').value=AppRuntime.workingDate();$('csTo').value=AppRuntime.workingDate();initTable();initCreate();initImport();}else {initList();tempInit();}icons();
})();
</script></body></html>
