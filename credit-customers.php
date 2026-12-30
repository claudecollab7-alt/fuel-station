<?php
/** Fuel Station ERP | Credits Sales > My Credit Customers.
 * Uses approved ERP style.css, shared topbar/sidebar/footer, and Bootstrap modals from model/.
 * No page-specific CSS or external page JavaScript file.
 */
declare(strict_types=1);
require_once __DIR__ . '/include/web-config.php';
// Reusable pictorial assets shared with Credit Slips and other ERP modules.
const CREDIT_CUSTOMERS_COMMON_ICON_PATH = 'assets/img/common/';
function credit_customers_ui_icon(string $name): string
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
    return CREDIT_CUSTOMERS_COMMON_ICON_PATH . ($icons[$name] ?? $icons['customers']);
}
$pageTitle = 'My Credit Customers';
$hasLedger = is_file(__DIR__ . '/credit-ledger.php');
$hasSlips = is_file(__DIR__ . '/credit-slips.php');
$headStyles = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'
];
$headScripts = [
    'https://code.jquery.com/jquery-3.7.1.min.js',
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="<?= web_h(app_theme_color()) ?>">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<?php foreach ($headStyles as $url): ?><link rel="stylesheet" href="<?= web_h($url) ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach ($headScripts as $url): ?><script src="<?= web_h($url) ?>"></script><?php endforeach; ?>
<style>
/* Credit Customers: compact professional illustration layout, uses root theme tokens. */
.cc-visual-heading {display:inline-flex;align-items:center;gap:10px;min-width:0;}
.cc-visual-heading img {width:33px;height:33px;object-fit:contain;flex:0 0 33px;}
.cc-visual-button {display:inline-flex;align-items:center;justify-content:center;gap:7px;white-space:normal;}
.cc-visual-button img {width:21px;height:21px;object-fit:contain;flex:0 0 21px;}
.cc-visual-control {display:flex;align-items:center;gap:9px;min-width:0;width:100%;}
.cc-visual-control img {width:32px;height:32px;flex:0 0 32px;object-fit:contain;}
.cc-visual-control .form-control,.cc-visual-control .form-select {flex:1 1 auto;width:1%;min-width:0;}
.cc-filter-label {display:block;margin-bottom:6px;color:var(--ui-text-2);font-weight:650;font-size:12px;}
.cc-initial-avatar {width:35px;height:35px;flex:0 0 35px;display:inline-flex;align-items:center;justify-content:center;
  border-radius:50%;background:var(--ui-brand-soft);color:var(--primary);border:1px solid var(--ui-brand-border);font-size:12px;font-weight:750;}
.cc-visual-kpi {width:39px;height:39px;object-fit:contain;}
@media(max-width:575.98px){
 .cc-visual-heading img {width:27px;height:27px;flex-basis:27px;}
 .cc-visual-button img {width:18px;height:18px;flex-basis:18px;}
 .cc-visual-control img {width:28px;height:28px;flex-basis:28px;}
 .cc-visual-button {white-space:normal;}
}
</style>
</head>
<body>
<div class="app-shell">
<?php require __DIR__ . '/include/sidebar.php'; ?>
<main class="main-stage">
<?php require __DIR__ . '/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/layout.js"></script>
<script src="assets/js/global-select.js"></script>
<script src="assets/js/datatable.js?v=20261229g"></script>

<div class="page-head">
  <div>
    <h1 class="cc-visual-heading"><img src="<?= web_h(credit_customers_ui_icon('customers')) ?>" alt="" aria-hidden="true"><span>My Credit Customers</span></h1>
  </div>
  <div class="buttons d-flex flex-wrap gap-2 align-items-center">
    <button type="button" class="btn btn-primary cc-visual-button" id="ccOpenAdd" disabled><img src="<?= web_h(credit_customers_ui_icon('customer')) ?>" alt="" aria-hidden="true"> Add Customer Names</button>
    <?php if ($hasLedger): ?>
      <a class="btn btn-secondary cc-visual-button" href="credit-ledger.php"><img src="<?= web_h(credit_customers_ui_icon('ledger')) ?>" alt="" aria-hidden="true"> Customer Ledger</a>
    <?php else: ?>
      <button type="button" class="btn btn-secondary cc-visual-button" disabled title="Customer Ledger is under development"><img src="<?= web_h(credit_customers_ui_icon('ledger')) ?>" alt="" aria-hidden="true"> Customer Ledger</button>
    <?php endif; ?>
    <?php if ($hasSlips): ?>
      <a class="btn btn-success cc-visual-button" href="credit-slips.php"><img src="<?= web_h(credit_customers_ui_icon('slip')) ?>" alt="" aria-hidden="true"> Add Credit Slips</a>
    <?php else: ?>
      <button type="button" class="btn btn-success cc-visual-button" disabled title="Credit Slips is under development"><img src="<?= web_h(credit_customers_ui_icon('slip')) ?>" alt="" aria-hidden="true"> Add Credit Slips</button>
    <?php endif; ?>
    <button type="button" class="btn btn-warning cc-visual-button" id="ccOpenPay" disabled><img src="<?= web_h(credit_customers_ui_icon('payment')) ?>" alt="" aria-hidden="true"> Collect Payment</button>
    <button type="button" class="btn btn-info cc-visual-button" id="ccOpenImport" disabled><img src="<?= web_h(credit_customers_ui_icon('document')) ?>" alt="" aria-hidden="true"> Import Excel</button>
    <button type="button" class="btn btn-danger" id="ccOpenDeleted"><i data-lucide="trash-2"></i> Deleted Slips</button>
  </div>
</div>

<div id="ccMessage" class="alert alert-warning" role="alert" hidden></div>

<!-- Existing Fuel Station ERP KPI-card structure (employee-list.php / lubes-vendors.php). -->
<div class="row row-cols-2 row-cols-xl-4 g-3 mb-3">
  <?php foreach ([
    ['ccTotalCount','Total Credit Customers','users','blue'],
    ['ccActiveCount','Active Customers','user-check','green'],
    ['ccInactiveCount','Inactive Customers','user-x','orange'],
    ['ccTotalOutstanding','Total Outstanding','wallet','teal']
  ] as $stat): ?>
  <div class="col"><div class="card kpi-card h-100"><div class="card-body"><div class="d-flex align-items-center gap-3">
    <span class="kpi-icon <?= web_h($stat[3]) ?>"><?php if ($stat[0] === 'ccTotalCount'): ?><img class="cc-visual-kpi" src="<?= web_h(credit_customers_ui_icon('customers')) ?>" alt="" aria-hidden="true"><?php elseif ($stat[0] === 'ccTotalOutstanding'): ?><img class="cc-visual-kpi" src="<?= web_h(credit_customers_ui_icon('payment')) ?>" alt="" aria-hidden="true"><?php else: ?><i data-lucide="<?= web_h($stat[2]) ?>"></i><?php endif; ?></span>
    <div><div class="kpi-label"><?= web_h($stat[1]) ?></div><div class="kpi-value" id="<?= web_h($stat[0]) ?>"><?= $stat[0]==='ccTotalOutstanding'?'₹0.00':'0' ?></div></div>
  </div></div></div></div>
  <?php endforeach; ?>
</div>

<div class="card mb-3"><div class="card-body"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 align-items-end">
  <div class="col"><label class="cc-filter-label" for="ccSearch">Search Customer</label><div class="cc-visual-control"><img src="<?= web_h(credit_customers_ui_icon('search')) ?>" alt="" aria-hidden="true"><input type="search" id="ccSearch" class="form-control" maxlength="80" autocomplete="off" placeholder="Name, mobile, type..." /></div></div>
  <div class="col"><label class="cc-filter-label" for="ccFilterType">Customer Type</label><div class="cc-visual-control"><img src="<?= web_h(credit_customers_ui_icon('customers')) ?>" alt="" aria-hidden="true"><select class="form-select" id="ccFilterType"><option value="">All Types</option></select></div></div>
  <div class="col"><label class="cc-filter-label" for="ccFilterCycle">Billing Cycle</label><div class="cc-visual-control"><img src="<?= web_h(credit_customers_ui_icon('calendar')) ?>" alt="" aria-hidden="true"><select class="form-select" id="ccFilterCycle"><option value="">All Cycles</option></select></div></div>
  <div class="col"><label class="form-check d-inline-flex align-items-center gap-2 mb-2"><input class="form-check-input" type="checkbox" id="ccShowInactive"><span class="form-check-label">Show Inactive Customers</span></label></div>
</div></div></div>

<!-- AppDataTable renders the project's standard Show/exports/pagination controls. -->
<div class="card table-card">
  <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h2 class="cc-visual-heading"><img src="<?= web_h(credit_customers_ui_icon('customers')) ?>" alt="" aria-hidden="true"><span>Credit Customer List</span></h2>
    <strong id="ccRowCount">0 customer(s)</strong>
  </div>
  <div class="table-scroll"><table class="display data-table" id="ccCustomersTable" style="width:100%">
    <thead><tr>
      <th>SL No</th><th>Credit Customer Name</th><th>Mobile Number</th>
      <th>Customer Type</th><th>Billing Cycle</th>
      <th>Outstanding</th><th>Credit Limit</th><th>Status</th><th>Actions</th>
    </tr></thead><tbody></tbody>
  </table></div>
</div>

<?php require __DIR__ . '/model/credit-customers-modals.php'; ?>
<script src="assets/js/appearance.js"></script>
<script>
(function(){'use strict';
  const API='api/credit-customers.php';
  const $=id=>document.getElementById(id);
  const S={rows:[],options:{},actions:[],summary:{},busy:false,importRows:[],requestNo:null,requestSequence:0,table:null};
  const TYPE=['Regular','Individual','Business','Corporate','Fleet','Institution','Government','Other'];
  const CYCLE=['Daily','Weekly','Fortnightly','Monthly','Quarterly'];
  const html=s=>String(s??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
  const currency=n=>'₹'+Number(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
  const can=id=>S.actions.includes(id);
  function icons(){try{window.lucide?.createIcons()}catch(e){}}
  function modal(id){return bootstrap.Modal.getOrCreateInstance($(id));}
  function alertText(msg,kind='danger'){
    const el=$('ccMessage');el.textContent=msg||'';el.className='alert alert-'+kind;el.hidden=!msg;
    if(msg && typeof window.showToast==='function')window.showToast(msg,{type:kind,duration:4});
  }
  function showError(e){if(e?.silent)return;alertText(e?.message||'Unable to complete request.');}
  function busy(on){S.busy=on;syncButtons();}
  function syncButtons(){
    $('ccOpenAdd').disabled=S.busy||!can(2);
    $('ccOpenImport').disabled=S.busy||!can(2);
    $('ccOpenPay').disabled=S.busy||!can(29)||!S.options.employees?.length||!S.options.methods?.length;
    $('ccAddSave').disabled=S.busy||!can(2);
    $('ccEditSave').disabled=S.busy||!can(3);
    $('ccPaySave').disabled=S.busy||!can(29);
    $('ccDownloadTemplate').disabled=S.busy||!can(7);
    $('ccPreviewImport').disabled=S.busy||!can(2);
    $('ccSaveImport').disabled=S.busy||!can(2)||S.importRows.length===0;
  }
  function opt(value,text){const o=document.createElement('option');o.value=String(value);o.textContent=String(text);return o;}
  function rebuildSelect(id,options,empty,selected=''){
    const node=$(id);if(!node)return;node.replaceChildren();if(empty!==null)node.append(opt('',empty));
    for(const r of options)node.append(opt(r.value,r.text));node.value=String(selected??'');
  }
  function customerOptions(search=''){
    const needle=search.trim().toLocaleLowerCase();
    const rows=(S.options.accounts||[]).filter(a=>Number(a.status)===1 && (!needle||String(a.name).toLocaleLowerCase().includes(needle)));
    const selected=$('ccPayCustomer').value;
    rebuildSelect('ccPayCustomer',rows.map(a=>({value:a.id,text:a.name})), 'Select',selected);
  }
  function summary(){
    const data=S.summary||{};
    $('ccTotalCount').textContent=Number(data.total||0).toLocaleString('en-IN');
    $('ccActiveCount').textContent=Number(data.active||0).toLocaleString('en-IN');
    $('ccInactiveCount').textContent=Number(data.inactive||0).toLocaleString('en-IN');
    $('ccTotalOutstanding').textContent=currency(data.outstanding);
  }
  function exportsConfig(){
    return ['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({
      extend,text:['Copy','CSV','Excel','PDF','Print'][i],
      title:'Fuel Station - Credit Customers',
      exportOptions:{columns:[1,2,3,4,5,6,7], modifier:{search:'applied'}}
    }));
  }
  function dtFilter(settings,_data,index){
    if(settings.nTable.id!=='ccCustomersTable')return true;
    const row=settings.aoData[index]?._aData;
    if(!row)return true;
    if(!$('ccShowInactive').checked && Number(row.status)!==1)return false;
    if($('ccFilterType').value && row.customer_type!==$('ccFilterType').value)return false;
    if($('ccFilterCycle').value && row.billing_cycle!==$('ccFilterCycle').value)return false;
    return true;
  }
  function dtRowName(v,type,row){
    if(type!=='display')return v||'';
    const initials=String(v||'?').trim().split(/\s+/).slice(0,2).map(x=>x[0]?.toUpperCase()||'').join('');
    return '<div class="d-flex align-items-center gap-2"><span class="cc-initial-avatar" aria-hidden="true">'+html(initials)+'</span>'+
      '<button type="button" class="btn btn-link p-0 text-start text-decoration-none fw-semibold" data-cc-customer="'+Number(row.id)+'">'+html(v)+'</button></div>';
  }
  function initializeTable(){
    S.table=AppDataTable.init('#ccCustomersTable',{
      serverSide:false,searching:true,appSearch:false,autoWidth:false,
      pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],
      order:[[1,'asc']],buttons:exportsConfig(),
      columns:[
        {data:null,orderable:false,searchable:false,render:(_v,_t,_row,meta)=>meta.row+1},
        {data:'name',render:dtRowName},
        {data:'contact_mobile',render:(v,t)=>t==='display'?html(v||'—'):(v||'')},
        {data:'customer_type',render:(v,t)=>t==='display'?html(v||'Regular'):(v||'')},
        {data:'billing_cycle',render:(v,t)=>t==='display'?html(v||'Monthly'):(v||'')},
        {data:'outstanding',className:'text-end',render:(v,t,row)=>t==='display'?'<button type="button" class="btn btn-link btn-sm p-0 text-decoration-none '+(Number(v)>0?'text-danger':'')+'" data-cc-balance="'+Number(row.id)+'">'+currency(v)+'</button>':Number(v||0)},
        {data:'credit_limit',className:'text-end',render:(v,t)=>t==='display'?(Number(v)>0?currency(v):'—'):Number(v||0)},
        {data:'status',render:(v,t)=>t==='display'?(Number(v)===1?'<span class="dt-status active">Active</span>':'<span class="dt-status inactive">Inactive</span>'):Number(v)},
        {data:null,orderable:false,searchable:false,render:(_v,t,row)=>t==='display'?(can(3)?'<button type="button" class="btn btn-primary btn-sm" data-cc-edit="'+Number(row.id)+'" title="Edit Customer"><i data-lucide="pencil"></i></button>':'<button type="button" class="btn btn-info btn-sm" data-cc-balance="'+Number(row.id)+'" title="View Balance"><i data-lucide="eye"></i></button>'):''}
      ],language:{emptyTable:'No credit customers found.'}
    });
    if(S.table?._appControls?.searchRow)S.table._appControls.searchRow.hidden=true;
    window.jQuery.fn.dataTable.ext.search.push(dtFilter);
    window.jQuery('#ccCustomersTable').on('draw.dt',()=>{
      const info=S.table.page.info();
      S.table.column(0,{page:'current'}).nodes().each((cell,i)=>{cell.textContent=String(info.start+i+1);});
      $('ccRowCount').textContent=S.table.rows({search:'applied'}).count()+' customer(s)';
      icons();
    });
  }
  async function load(updateFilters=false){
    const sequence=++S.requestSequence;
    busy(true);
    try{
      // Fetch the complete branch list once; the shared DataTable handles
      // search, sorting, pagination and permitted exports without truncation.
      const response=await App.api(API+'?view=table&show_inactive=1');
      if(sequence!==S.requestSequence)return;
      const data=response.data||{};
      S.rows=Array.isArray(data.rows)?data.rows:[];
      S.actions=(data.allowed_actions||[]).map(Number);
      S.summary=data.summary||{};
      S.options.employees=data.employees||[];
      S.options.methods=data.methods||[];
      S.options.accounts=S.rows;
      if(updateFilters){
        const type=$('ccFilterType').value,cycle=$('ccFilterCycle').value;
        rebuildSelect('ccFilterType',(data.customer_types||[]).map(t=>({value:t,text:t})),'All Types',type);
        rebuildSelect('ccFilterCycle',(data.billing_cycles||[]).map(t=>({value:t,text:t})),'All Cycles',cycle);
      }
      rebuildSelect('ccPayEmployee',S.options.employees.map(e=>({value:e.id,text:e.name})), 'Select Employee',S.options.employees.length===1?S.options.employees[0].id:'');
      rebuildSelect('ccPayMethod',S.options.methods.map(m=>({value:m.id,text:m.method_name})), 'Select');
      customerOptions($('ccPaySearch').value);
      summary();
      S.table.clear().rows.add(S.rows).draw(false);
      S.table.search($('ccSearch').value.trim()).draw();
      AppDataTable.applyExportPermissions(S.table,S.actions);
      alertText('');syncButtons();icons();
    }catch(e){if(sequence===S.requestSequence)showError(e);}
    finally{if(sequence===S.requestSequence)busy(false);}
  }
  function balance(r){
    $('ccBalanceLabel').textContent='Balance — '+r.name;
    $('ccBalanceBody').innerHTML='<div class="row row-cols-1 row-cols-md-3 g-2"><div class="col"><div class="card h-100"><div class="card-body"><div class="kpi-label">Credit Sales</div><strong>'+currency(r.debit_amount)+'</strong></div></div></div><div class="col"><div class="card h-100"><div class="card-body"><div class="kpi-label">Payments</div><strong>'+currency(r.received_amount)+'</strong></div></div></div><div class="col"><div class="card h-100"><div class="card-body"><div class="kpi-label">Net Balance</div><strong>'+currency(r.outstanding)+'</strong></div></div></div></div>';
    modal('ccBalanceModal').show();
  }
  function edit(r){
    $('ccEditId').value=r.id;$('ccEditName').value=r.name;$('ccEditMobile').value=r.contact_mobile||'';
    $('ccEditLimit').value=Number(r.credit_limit)?r.credit_limit:'';$('ccEditDays').value=Number(r.credit_days)?r.credit_days:'';$('ccEditStatus').value=r.status;
    rebuildSelect('ccEditType',TYPE.map(t=>({value:t,text:t})),null,r.customer_type||'Regular');
    rebuildSelect('ccEditCycle',CYCLE.map(t=>({value:t,text:t})),null,r.billing_cycle||'Monthly');
    modal('ccEditModal').show();
  }

 const ccDenomValues=[500,200,100,50,20,10,5,2,1];
 function ccDenomText(counts){return ccDenomValues.filter(v=>Number(counts?.[v])>0).map(v=>'₹'+v+' × '+counts[v]).join(' · ');}
 function ccDenomFields(grid,counts,onChange){grid.replaceChildren();for(const value of ccDenomValues){const label=document.createElement('label');label.className='small';label.textContent='₹'+value;const input=document.createElement('input');input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min='0';input.max='999999999';input.step='1';input.placeholder='0';input.value=String(counts?.[value]||'');input.className='form-control form-control-sm';input.style.width='82px';input.dataset.value=value;input.addEventListener('input',onChange);label.append(input);grid.append(label);}}
 function ccReadCounts(grid){const counts={};let total=0;for(const input of grid.querySelectorAll('[data-value]')){const raw=input.value||'0';if(!/^(?:0|[1-9][0-9]{0,8})$/.test(raw))throw Error('Denomination counts must be whole nonnegative numbers.');const n=Number(raw);if(n){counts[input.dataset.value]=n;total+=Number(input.dataset.value)*n;}}return {counts,total};}
 function ccSyncDenom(reset=false){const grid=$('ccDenomGrid'),wrap=$('ccDenomWrap');const isCash=(S.options.methods?.find(m=>String(m.id)===$('ccPayMethod').value)?.method_code)==='CASH';wrap.hidden=!isCash;if(reset||!isCash||!grid.children.length){ccDenomFields(grid,{},()=>{try{const d=ccReadCounts(grid);$('ccDenomTotal').textContent='Counted: ₹'+d.total.toFixed(2);if(d.total>0)$('ccPayAmount').value=d.total.toFixed(2);}catch(e){window.showToast&&window.showToast(e.message,{type:'danger',duration:4});}});$('ccDenomTotal').textContent='Counted: ₹0.00';}}
 function ccPaymentCounts(){if($('ccDenomWrap').hidden)return null;const d=ccReadCounts($('ccDenomGrid'));if(!d.total)return null;if(Number($('ccPayAmount').value)!==d.total)throw Error('Denomination total must match payment amount.');return d.counts;}
  function newReceipt(){if(!window.crypto?.getRandomValues)throw new Error('Secure browser randomness is unavailable.');const a=new Uint8Array(8);window.crypto.getRandomValues(a);const hex=[...a].map(v=>v.toString(16).padStart(2,'0')).join('').toUpperCase();const date=$('ccPayDate').value.replaceAll('-','');return 'CR-'+date+'-'+hex;}
  async function save(op,payload,closeModal){busy(true);try{
    const r=await App.api(API,{method:'POST',body:{operation:op,...payload}});
    if(closeModal)modal(closeModal).hide();
    alertText(r.message||'Saved.','success');await load(true);return r.data||{};
  }catch(e){showError(e);return null;}finally{busy(false);}}
  async function previewImport(){
    const f=$('ccImportFile').files?.[0];if(!f){alertText('Choose an Excel or CSV file.');return;}
    S.importRows=[];$('ccSaveImport').disabled=true;
    busy(true);
    try{
      const form=new FormData();form.append('operation','import_preview');form.append('file',f);
      const res=await App.api(API,{method:'POST',body:form});S.importRows=res.data?.rows||[];
      const box=$('ccImportPreview');box.replaceChildren();
      const label=document.createElement('div');label.className='mb-2 fw-semibold';label.textContent=S.importRows.length+' customer(s) ready to save';box.append(label);
      const wrapper=document.createElement('div');wrapper.className='table-responsive';wrapper.style.maxHeight='180px';wrapper.style.overflowY='auto';
      const tab=document.createElement('table');tab.className='table table-sm table-striped';
      const body=document.createElement('tbody');for(const x of S.importRows.slice(0,20)){const tr=document.createElement('tr');for(const key of ['name','contact_mobile','customer_type','billing_cycle','credit_limit']){const td=document.createElement('td');td.textContent=String(x[key]??'');tr.append(td);}body.append(tr);}
      tab.innerHTML='<thead><tr><th>Name</th><th>Mobile</th><th>Type</th><th>Cycle</th><th>Credit Limit</th></tr></thead>';tab.append(body);wrapper.append(tab);box.append(wrapper);
      if(S.importRows.length>20){const more=document.createElement('small');more.textContent='Showing first 20 rows in preview.';box.append(more);}
    }catch(e){showError(e);$('ccImportPreview').textContent='Import failed. Please correct the file.';}finally{busy(false);}
  }
  async function downloadTemplate(){
    busy(true);
    try{const blob=await App.api(API+'?view=template',{responseType:'blob'});const extension=blob.type.includes('csv')?'csv':'xlsx';const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download='credit-customers-template.'+extension;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1500);}catch(e){showError(e);}finally{busy(false);}
  }
  function setup(){
    $('ccOpenAdd').addEventListener('click',()=>{$('ccAddForm').reset();modal('ccAddModal').show();});
    $('ccOpenPay').addEventListener('click',()=>{ $('ccPayForm').reset();ccSyncDenom(true);$('ccPayDate').value=AppRuntime.workingDate();$('ccPayTime').value=new Date().toTimeString().slice(0,5);if(S.options.employees?.length===1)$('ccPayEmployee').value=S.options.employees[0].id;customerOptions();S.requestNo=null;modal('ccPayModal').show();});
    $('ccOpenImport').addEventListener('click',()=>{S.importRows=[];$('ccImportFile').value='';$('ccImportPreview').textContent='No file imported yet.';syncButtons();modal('ccImportModal').show();});
    $('ccOpenDeleted').addEventListener('click',async()=>{modal('ccDeletedModal').show();const box=$('ccDeletedRows');box.innerHTML='<tr><td colspan="4">Loading...</td></tr>';try{
      const r=await App.api(API+'?view=deleted_slips');const slips=r.data?.slips||[];box.replaceChildren();if(!slips.length){box.innerHTML='<tr><td colspan="4" class="text-center py-3">No cancelled slips found.</td></tr>';}else for(const s of slips){const tr=document.createElement('tr');for(const v of [s.issue_no,s.issued_at,s.account_name,currency(Number(s.quantity)*Number(s.rate))]){const td=document.createElement('td');td.textContent=v;tr.append(td);}box.append(tr);}}
      catch(e){box.innerHTML='<tr><td colspan="4" class="text-center">Unable to load deleted slips.</td></tr>';showError(e);}});
    $('ccAddForm').addEventListener('submit',async e=>{e.preventDefault();const names=[...document.querySelectorAll('.cc-bulk-name')].map(x=>x.value.trim()).filter(Boolean);if(!names.length){alertText('Enter at least one customer name.');return;}await save('bulk_add',{rows:names.map(name=>({name}))},'ccAddModal');});
    $('ccEditForm').addEventListener('submit',async e=>{e.preventDefault();await save('update',{id:$('ccEditId').value,name:$('ccEditName').value,contact_mobile:$('ccEditMobile').value,customer_type:$('ccEditType').value,billing_cycle:$('ccEditCycle').value,credit_limit:$('ccEditLimit').value.trim()||'0',credit_days:$('ccEditDays').value.trim()||'0',status:$('ccEditStatus').value},'ccEditModal');});
    $('ccPayMethod').addEventListener('change',()=>ccSyncDenom(true));$('ccPayForm').addEventListener('submit',async e=>{e.preventDefault();let counts;try{counts=ccPaymentCounts();if(!S.requestNo)S.requestNo=newReceipt();}catch(err){showError(err);return;}
      const r=await save('collect',{group_id:$('ccPayCustomer').value,date:$('ccPayDate').value,time:$('ccPayTime').value,method_id:$('ccPayMethod').value,amount:$('ccPayAmount').value,payment_reference:$('ccPayReference').value,employee_id:$('ccPayEmployee').value,receipt_no:S.requestNo,denominations:counts},'ccPayModal');if(r)S.requestNo=null;});
    $('ccDownloadTemplate').addEventListener('click',downloadTemplate);$('ccPreviewImport').addEventListener('click',previewImport);
    $('ccSaveImport').addEventListener('click',async()=>{if(!S.importRows.length)return;const r=await save('bulk_add',{rows:S.importRows},'ccImportModal');if(r){S.importRows=[];$('ccImportFile').value='';$('ccImportPreview').textContent='No file imported yet.';}});
    $('ccImportFile').addEventListener('change',()=>{S.importRows=[];$('ccImportPreview').textContent='File selected; click Import Excel to preview.';syncButtons();});
    let timer;
    $('ccPaySearch').addEventListener('input',e=>{clearTimeout(timer);timer=setTimeout(()=>customerOptions(e.target.value),200);});
    ['ccFilterType','ccFilterCycle','ccShowInactive'].forEach(id=>$(id).addEventListener('change',()=>S.table.draw()));
    $('ccSearch').addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>S.table.search($('ccSearch').value.trim()).draw(),250);});
    $('ccCustomersTable').addEventListener('click',event=>{
      const node=event.target.closest('[data-cc-customer],[data-cc-edit],[data-cc-balance]');
      if(!node)return;
      const id=Number(node.dataset.ccCustomer||node.dataset.ccEdit||node.dataset.ccBalance);
      const row=S.rows.find(r=>Number(r.id)===id);
      if(!row)return;
      if(node.hasAttribute('data-cc-edit')||(node.hasAttribute('data-cc-customer')&&can(3)))edit(row);
      else balance(row);
    });

  }
  document.addEventListener('DOMContentLoaded',()=>{if(!App.requireAuth())return;if(!window.AppDataTable?.ensureAvailable?.()){alertText('The ERP DataTables library could not be loaded.');return;}initializeTable();setup();load(true);icons();});
})();
</script>
</section>
<?php require __DIR__ . '/include/footer.php'; ?>
</main>
</div>
<script>/* Collect Payment now always opens the Credit Payments page, so Cash, Card, Cheque and Wallet are recorded the same way everywhere. */document.getElementById('ccOpenPay')?.addEventListener('click',function(e){e.preventDefault();e.stopImmediatePropagation();location.href='credit-payments.php';},true);</script>
</body>
</html>
