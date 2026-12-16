<?php
/** Fuel Station ERP: Credits Sales > Credit Customer detail (customer-name drill-down). */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
require_once __DIR__.'/include/encryption.php';
// The ID is never accepted in plaintext in the browser URL.
$customerRef = (string) ($_GET['ref'] ?? '');
try {
    if ($customerRef === '' || strlen($customerRef) > 350) {
        throw new InvalidArgumentException('Invalid customer reference.');
    }
    decryptReference($customerRef, 'credit-customer');
} catch (Throwable $error) {
    http_response_code(400);
    exit('Invalid credit customer link. Return to Credit Slips and select a customer.');
}
// Pages available for navigation. The sidebar API remains the source of RBAC.
$creditMenuPages = ['credit-slips.php','credit-ledger.php','credit-payments.php','credit-invoices.php'];
$availableCreditPages = [];
foreach ($creditMenuPages as $creditPath) {
    $availableCreditPages[$creditPath] = is_file(__DIR__ . '/' . $creditPath);
}

$pageTitle='Credit Customer Details';

?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
</head><body><div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script>
<script src="assets/js/global-select.js"></script>
<div class="page-head d-flex flex-wrap align-items-center justify-content-between gap-3">
<div><h1>Credit Customer Details</h1></div>
<div class="d-flex flex-wrap align-items-center justify-content-end gap-2 ms-auto">
<a href="credit-slips.php" id="cdBackToSlips" class="btn btn-outline-secondary"><i data-lucide="arrow-left"></i> Back to Credit Slips</a>
<button class="btn btn-primary" type="button" data-cd-modal="cdOpeningModal" data-cd-action="2"><i data-lucide="wallet"></i> Set Opening Balance</button>
<button class="btn btn-success" type="button" data-cd-modal="cdDiscountModal" data-cd-action="35"><i data-lucide="tag"></i> Discount</button>
</div></div>
<div id="cdMessage" class="alert alert-danger" hidden></div>
<div class="card mb-3"><div class="card-body">
<div class="row align-items-start g-3"><div class="col-12 col-sm-auto"><span class="kpi-icon blue" id="cdInitial">—</span></div>
<div class="col-12 col-sm"><div class="d-flex flex-wrap align-items-center gap-2"><h2 class="mb-0" id="cdCustomerName">Credit Customer</h2><span id="cdStatus" class="badge bg-secondary">—</span></div>
<div class="row row-cols-1 row-cols-lg-2 g-2 mt-2">
<div class="col"><strong>Address:</strong> <span id="cdAddressText">—</span></div>
<div class="col"><strong>Mobile:</strong> <span id="cdMobileText">—</span></div>
<div class="col"><strong>Billing Cycle:</strong> <span id="cdCycleText">—</span></div>
<div class="col"><strong>GSTIN:</strong> <span id="cdGstinText">—</span></div>
<div class="col"><strong>Follow Up:</strong> <span id="cdDaysText">0 days</span></div>
<div class="col"><strong>PAN:</strong> <span id="cdPanText">—</span></div>
</div></div>
<div class="col-12 col-xl-auto ms-xl-auto text-start text-xl-end"><div class="kpi-label">Outstanding Amount</div><div class="kpi-value" id="cdOutstanding">₹0.00</div>
<div class="d-flex flex-wrap gap-2 mt-2 justify-content-start justify-content-xl-end"><button type="button" class="btn btn-primary btn-sm" data-cd-modal="cdProfileModal" data-cd-action="3"><i data-lucide="pencil"></i> Edit</button>
<a href="credit-ledger.php" id="cdLedgerTop" class="btn btn-outline-secondary btn-sm"><i data-lucide="book-open"></i> Ledger</a>
<button type="button" id="cdDeactivate" class="btn btn-outline-danger btn-sm"><i data-lucide="user-x"></i> Deactivate</button></div>
</div></div></div></div>
<section class="mb-3" aria-label="Credit customer quick links">
  <div id="cdCustomerShortcutCards" class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3">
    <div class="col"><div class="card h-100 text-center p-4">Loading customer links…</div></div>
  </div>
</section>
<div class="row row-cols-1 row-cols-xl-2 g-3 mb-3">
<div class="col"><div class="card h-100"><div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2"><h2>Credit Slips Status</h2>
<button type="button" class="btn btn-info btn-sm" data-cd-modal="cdBookModal" data-cd-action="25"><i data-lucide="plus"></i> Issue Slips</button></div>
<div class="card-body"><div class="row row-cols-3 g-2 mb-3 text-center">
<div class="col"><div class="kpi-label">Slips Issued</div><div class="kpi-value" id="cdIssued">0</div></div>
<div class="col"><div class="kpi-label">Slips Used</div><div class="kpi-value" id="cdUsed">0</div></div>
<div class="col"><div class="kpi-label">Slips Pending</div><div class="kpi-value" id="cdPending">0</div></div></div>
<div class="table-scroll"><table class="table app-table table-bordered align-middle"><thead><tr><th>Book Series</th><th>Numbers</th><th>Date</th><th>Used / Total</th></tr></thead><tbody id="cdBooksRows"><tr><td colspan="4">No book records</td></tr></tbody></table></div></div></div></div>
<div class="col"><div class="card h-100"><div class="card-header"><h2>Credit Limit &amp; Deposits</h2></div><div class="card-body">
<div class="d-flex align-items-center justify-content-between gap-3 mb-3"><div>Current Credit Limit: <strong id="cdCreditLimit">₹0.00</strong></div><button class="btn btn-primary btn-sm" type="button" data-cd-modal="cdLimitModal" data-cd-action="3">Update Credit Limit</button></div>
<div class="d-flex align-items-center justify-content-between gap-3 mb-3"><div>Security Deposit: <strong id="cdDepositTotal">₹0.00</strong></div><button class="btn btn-success btn-sm" type="button" data-cd-modal="cdDepositModal" data-cd-action="29">Add Deposit</button></div>
<div class="d-flex align-items-center justify-content-between gap-3"><div>Service Charge: <strong id="cdServiceValue">0%</strong></div><button class="btn btn-warning btn-sm" type="button" data-cd-modal="cdServiceModal" data-cd-action="3">Update %</button></div>
</div></div></div>
</div>
<div class="row row-cols-1 row-cols-xl-2 g-3 mb-3">
<div class="col"><div class="card h-100"><div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2"><h2>Vehicle Details</h2><button type="button" class="btn btn-primary btn-sm" data-cd-modal="cdVehicleModal" data-cd-action="3"><i data-lucide="plus"></i> Add Vehicle</button></div>
<div class="card-body"><div class="mb-2"><strong>Registered Vehicles: </strong><span id="cdVehicleCount">0</span></div>
<div class="table-scroll"><table class="table app-table table-bordered align-middle"><thead><tr><th>Vehicle Number</th><th>Driver / Beneficiary</th><th>Mobile</th></tr></thead><tbody id="cdVehicleRows"><tr><td colspan="3">No vehicles found.</td></tr></tbody></table></div></div></div></div>
<div class="col"><div class="card h-100"><div class="card-header"><h2>Security Deposit History</h2></div><div class="table-scroll"><table class="table app-table table-bordered align-middle"><thead><tr><th>Date</th><th>Mode</th><th>Reference</th><th>Amount</th></tr></thead><tbody id="cdDepositRows"><tr><td colspan="4">No deposits recorded.</td></tr></tbody></table></div></div></div>
</div>
<div class="card mb-3"><div class="card-header"><h2>Last 6 Months Credit Sales</h2></div><div class="card-body" id="cdMonthly"><div class="text-muted">Loading…</div></div></div>
<?php require __DIR__.'/model/credit-customer-detail-modals.php'; ?>
<script>
(function(){'use strict';
const API='api/credit-customer-detail.php',LEDGER='api/credit-ledger.php';
const E=id=>document.getElementById(id),params=new URLSearchParams(window.location.search);
const GROUP_REF=<?= json_encode($customerRef, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const CREDIT_PAGES=<?= json_encode($availableCreditPages, JSON_UNESCAPED_SLASHES) ?>;let state=null,busy=false;
const fmt=x=>'₹'+Number(x||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const value=id=>E(id).value.trim();
const icons=()=>window.lucide?.createIcons?.();
const modal=id=>bootstrap.Modal.getOrCreateInstance(E(id));
function msg(s,type='danger'){const n=E('cdMessage');n.hidden=!s;n.className='alert alert-'+type;n.textContent=s||'';if(s)n.scrollIntoView({block:'nearest'});}
const can=x=>state?.allowed_actions?.includes(Number(x))||false;
function fill(id,key){E(id).value=state?.profile?.[key]??'';}
function asText(id,x){E(id).textContent=x||'—';}
function rowTable(id,rows,render,colspan){E(id).innerHTML=rows.length?rows.map(render).join(''):'<tr><td colspan="'+colspan+'" class="text-center text-muted">No records found.</td></tr>';}
function render(){const d=state,g=d.customer,p=d.profile||{},sum=d.summary||{};
asText('cdCustomerName',g.name);E('cdInitial').textContent=(String(g.name||'?').trim().split(/\s+/).slice(0,2).map(s=>s[0]).join('')||'?').toUpperCase();
asText('cdAddressText',p.address);asText('cdMobileText',g.contact_mobile);asText('cdCycleText',g.billing_cycle);asText('cdGstinText',p.gstin);asText('cdPanText',p.pan);
E('cdDaysText').textContent=String(g.credit_days||0)+' days';E('cdStatus').textContent=Number(g.status)?'Active':'Inactive';
E('cdStatus').className='badge '+(Number(g.status)?'bg-success':'bg-secondary');
E('cdOutstanding').textContent=fmt(sum.outstanding);E('cdCreditLimit').textContent=fmt(g.credit_limit);E('cdDepositTotal').textContent=fmt(sum.deposit);
E('cdServiceValue').textContent=Number(p.service_charge_pct||0).toFixed(3).replace(/\.?0+$/,'')+'%';
E('cdVehicleCount').textContent=Number(sum.vehicle_count||0).toLocaleString('en-IN');
E('cdBackToSlips').href='credit-slips.php?ref='+encodeURIComponent(GROUP_REF);
E('cdLedgerTop').href='credit-ledger.php?ref='+encodeURIComponent(GROUP_REF);
if(!d.books.length){E('cdIssued').textContent='0';E('cdUsed').textContent='0';E('cdPending').textContent='0';}
else{const total=d.books.reduce((n,x)=>n+Number(x.issued_count||0),0),used=d.books.reduce((n,x)=>n+Number(x.used_count||0),0);
E('cdIssued').textContent=total;E('cdUsed').textContent=used;E('cdPending').textContent=Math.max(0,total-used);}
rowTable('cdBooksRows',d.books,r=>'<tr><td>'+esc(r.series)+'</td><td>'+esc(r.number_start)+'–'+esc(r.number_end)+'</td><td>'+esc(r.issued_on)+'</td><td>'+esc(r.used_count)+' / '+esc(r.issued_count)+'</td></tr>',4);
rowTable('cdVehicleRows',d.vehicles,r=>'<tr><td>'+esc(r.vehicle_no)+'</td><td>'+esc(r.name)+'</td><td>'+esc(r.mobile||'—')+'</td></tr>',3);
rowTable('cdDepositRows',d.deposits,r=>'<tr><td>'+esc(r.deposit_date)+'</td><td>'+esc(r.method_name)+'</td><td>'+esc(r.reference_no||'—')+'</td><td>'+fmt(r.amount)+'</td></tr>',4);
const max=Math.max(1,...d.months.map(x=>Number(x.amount||0)));
E('cdMonthly').innerHTML=d.months.map(x=>'<div class="row align-items-center g-2 mb-2"><div class="col-3 col-md-2">'+esc(x.label)+'</div><div class="col"><div class="progress" role="progressbar" aria-valuenow="'+Math.round(Number(x.amount)/max*100)+'" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:'+Math.max(0,Math.min(100,Number(x.amount)/max*100))+'%"></div></div></div><div class="col-auto text-end">'+fmt(x.amount)+'</div></div>').join('');
E('cdName').value=g.name||'';E('cdMobile').value=g.contact_mobile||'';E('cdCycle').value=g.billing_cycle||'Monthly';E('cdDays').value=Number(g.credit_days)?g.credit_days:'';
for(const [id,key] of [['cdAddress','address'],['cdEmail','email'],['cdGstin','gstin'],['cdPan','pan'],['cdAadhaar','aadhaar'],['cdAuthName','authorised_name'],['cdAuthRole','authorised_designation'],['cdAuthMobile','authorised_mobile'],['cdState','state_name'],['cdDistrict','district'],['cdCode','code_number']])fill(id,key);
E('cdPersonal').checked=Number(p.is_personal||0)===1;
E('cdLimit').value=Number(g.credit_limit)?g.credit_limit:'';E('cdService').value=Number(p.service_charge_pct)?p.service_charge_pct:'';
E('cdDepositDate').value=d.business_date;E('cdBookDate').value=d.business_date;
const mode=E('cdDepositMode');mode.replaceChildren(new Option('Select Payment Mode',''));d.methods.forEach(m=>mode.append(new Option(m.method_name,m.id)));
for(const b of document.querySelectorAll('[data-cd-action]'))b.disabled=!can(b.dataset.cdAction);
E('cdDeactivate').disabled=!can(4)||!Number(g.status);
if(!can(1))msg('Your login has no access to the customer details.');
icons();}
async function load(){
try{const r=await App.api(API+'?ref='+encodeURIComponent(GROUP_REF));state=r.data||{};render();msg('');}catch(err){msg(err.message||'Unable to load this account.');}}
async function save(body,id){if(busy)return;busy=true;const form=id?E(id):null;const submit=form?.querySelector('button[type="submit"]');if(submit)submit.disabled=true;
try{const r=await App.api(API,{method:'POST',body:{...body,ref:GROUP_REF}});if(id)modal(id.replace('Form','Modal')).hide();await load();if(typeof showToast==='function')showToast(r.message||'Saved',{type:'success'});}
catch(e){msg(e.message||'Unable to save.');}finally{busy=false;if(submit)submit.disabled=false;}}
async function saveOpening(e){e.preventDefault();if(busy)return;busy=true;
try{const r=await App.api(LEDGER,{method:'POST',body:{operation:'save_opening',group_id:Number(state?.customer?.id||0),opening_date:value('cdOpenDate'),opening_amount:value('cdOpenAmount')||'0',balance_side:Number(value('cdOpenSide'))}});
modal('cdOpeningModal').hide();await load();if(typeof showToast==='function')showToast(r.message||'Opening Balance updated',{type:'success'});}
catch(err){msg(err.message||'Opening balance was not saved.');}finally{busy=false;}}
function renderDiscounts(){const rows=[...(state.fuels||[]).map(x=>({kind:'FUEL',...x})),...(state.lubes||[]).map(x=>({kind:'LUBE',...x}))];
E('cdDiscountRows').innerHTML=rows.map(x=>{const saved=(state.discounts||[]).find(d=>d.product_kind===x.kind&&Number(d.product_id)===Number(x.id))||{};
return '<tr data-kind="'+x.kind+'" data-id="'+Number(x.id)+'"><td>'+esc(x.name)+'</td><td><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" placeholder="0" class="form-control cd-discount-value" value="'+(Number(saved.discount_value)?esc(saved.discount_value):'')+'"></td><td><select class="form-select cd-discount-type"><option value="AMOUNT" '+(saved.discount_type==='PERCENT'?'':'selected')+'>Amount</option><option value="PERCENT" '+(saved.discount_type==='PERCENT'?'selected':'')+'>Percent</option></select></td></tr>';}).join('')||'<tr><td colspan="3">No active products.</td></tr>';}
async function openOpening(){try{const r=await App.api(LEDGER+'?'+new URLSearchParams({view:'opening',group_id:Number(state?.customer?.id||0)}));
const d=r.data||{};E('cdOpenDate').value=d.opening_date||'';E('cdOpenAmount').value=Number(d.opening_amount)?d.opening_amount:'';E('cdOpenSide').value=String(d.balance_side||1);
modal('cdOpeningModal').show();}catch(e){msg(e.message||'Could not load opening balance.');}}

// Only the four customer-specific shortcuts are displayed here.
// The six Credits Sales submenu entries remain unchanged in the actual sidebar.
const CUSTOMER_SHORTCUTS=[
  {title:'Credit Slips',path:'credit-slips.php',icon:'receipt-text',tone:'blue'},
  {title:'Credit Ledger',path:'credit-ledger.php',icon:'book-open',tone:'green'},
  {title:'Payment Collections',path:'credit-payments.php',icon:'hand-coins',tone:'orange'},
  {title:'Credit Sale',path:'credit-invoices.php',icon:'file-text',tone:'teal'}
];
function renderCreditMenus(nodes){
  const host=E('cdCustomerShortcutCards');
  const find=(items)=>{
    for(const m of items||[]){
      if(String(m.menu_path||'').split('?')[0]==='credit-sales.php')return m;
      const nested=find(m.children||[]);if(nested)return nested;
    }
    return null;
  };
  const root=find(nodes);
  const permitted=new Set((root?.children||[]).map(m=>String(m.menu_path||'').split('?')[0]));
  host.innerHTML=CUSTOMER_SHORTCUTS.map(item=>{
    const label=esc(item.title),available=CREDIT_PAGES[item.path]===true;
    const canOpen=available&&permitted.has(item.path);
    const inner='<span class="kpi-icon '+item.tone+'"><i data-lucide="'+item.icon+'"></i></span>'+
      '<strong>'+label+'</strong>';
    const classes='card h-100 d-flex flex-column align-items-center justify-content-center gap-3 p-4 text-center';
    if(!canOpen){
      const reason=available?'Access not granted':'Planned module';
      return '<div class="col"><div class="'+classes+' opacity-50" aria-disabled="true" title="'+reason+'">'+inner+'</div></div>';
    }
    const target=item.path+'?ref='+encodeURIComponent(GROUP_REF);
    return '<div class="col"><a class="'+classes+' text-decoration-none" href="'+esc(target)+'" title="Open '+label+'">'+inner+'</a></div>';
  }).join('');
  icons();
}
async function loadCreditMenus(){
  try{
    const res=await App.api('api/sidebar.php?page=credit-customer-detail.php');
    renderCreditMenus(res.data?.menus||[]);
  }catch(err){
    renderCreditMenus([]);
  }
}
function connect(){E('cdDeactivate').addEventListener('click',async()=>{if(!can(4)||!confirm('Deactivate this customer? Existing credit slips, payments and balances will be preserved.'))return;await save({operation:'deactivate'},'');});
document.querySelectorAll('[data-cd-modal]').forEach(b=>b.addEventListener('click',()=>{if(b.disabled)return;let id=b.dataset.cdModal;
if(id==='cdDiscountModal')renderDiscounts();if(id==='cdOpeningModal'){openOpening();return;}
modal(id).show();}));
E('cdProfileForm').addEventListener('submit',e=>{e.preventDefault();save({operation:'profile',name:value('cdName'),contact_mobile:value('cdMobile'),billing_cycle:value('cdCycle'),credit_days:value('cdDays')||'0',address:value('cdAddress'),email:value('cdEmail'),gstin:value('cdGstin'),pan:value('cdPan'),aadhaar:value('cdAadhaar'),authorised_name:value('cdAuthName'),authorised_designation:value('cdAuthRole'),authorised_mobile:value('cdAuthMobile'),state_name:value('cdState'),district:value('cdDistrict'),code_number:value('cdCode'),is_personal:E('cdPersonal').checked?1:0},'cdProfileForm');});
E('cdOpeningForm').addEventListener('submit',saveOpening);
E('cdLimitForm').addEventListener('submit',e=>{e.preventDefault();save({operation:'credit_limit',credit_limit:value('cdLimit')||'0'},'cdLimitForm');});
E('cdServiceForm').addEventListener('submit',e=>{e.preventDefault();save({operation:'service_charge',service_charge_pct:value('cdService')||'0'},'cdServiceForm');});
E('cdDepositForm').addEventListener('submit',e=>{e.preventDefault();save({operation:'deposit',date:value('cdDepositDate'),method_id:value('cdDepositMode'),amount:value('cdDepositAmount'),reference_no:value('cdDepositRef')},'cdDepositForm');});
E('cdBookForm').addEventListener('submit',e=>{e.preventDefault();save({operation:'issue_book',series:value('cdBookSeries'),start:value('cdBookStart'),end:value('cdBookEnd'),vehicle_no:value('cdBookVehicle'),issued_on:value('cdBookDate')},'cdBookForm');});
E('cdVehicleForm').addEventListener('submit',e=>{e.preventDefault();save({operation:'vehicle',vehicle_no:value('cdVehicleNo'),name:value('cdVehiclePerson'),mobile:value('cdVehicleMobile')},'cdVehicleForm');});
E('cdDiscountForm').addEventListener('submit',e=>{e.preventDefault();const rows=[...E('cdDiscountRows').querySelectorAll('tr[data-kind]')].map(tr=>({product_kind:tr.dataset.kind,product_id:Number(tr.dataset.id),discount_type:tr.querySelector('.cd-discount-type').value,discount_value:tr.querySelector('.cd-discount-value').value.trim()||'0'}));save({operation:'discounts',rows},'cdDiscountForm');});
}
document.addEventListener('DOMContentLoaded',()=>{if(!window.App?.requireAuth?.())return;connect();load();loadCreditMenus();icons();});
})();
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
