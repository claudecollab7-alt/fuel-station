<?php
/** Fuel Station ERP: employee salary advance, return, opening balance and settlement ledger. */
require_once __DIR__ . '/include/web-config.php';
$pageTitle='Salary Ledger';
$headStyles=[
 'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
 'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'
];
$headScripts=[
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
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>">
<title>Salary Ledger · <?php echo web_h(app_name()); ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<?php foreach($headStyles as $u): ?><link rel="stylesheet" href="<?php echo web_h($u); ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach($headScripts as $u): ?><script src="<?php echo web_h($u); ?>"></script><?php endforeach; ?>
</head><body><div class="app-shell">
<?php require __DIR__ . '/include/sidebar.php'; ?>
<main class="main-stage"><?php require __DIR__ . '/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script>
<script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229c"></script>
<!-- Quick access actions share the existing page header; no additional action card. -->
<div class="page-head">
  <div>
    <h1>Salary Ledger</h1>
    <p>Opening balances · Salary advances · Returned advances · Salary adjustments and waivers.</p>
  </div>
  <div class="buttons d-flex flex-wrap align-items-center justify-content-end gap-2">
    <button type="button" id="salaryOpenOpening" class="btn btn-outline-primary" hidden><i data-lucide="wallet-cards"></i> Set Opening Balance</button>
    <button type="button" id="salaryOpenAdvance" class="btn btn-primary" hidden><i data-lucide="hand-coins"></i> Salary Advance</button>
    <button type="button" id="salaryOpenReturn" class="btn btn-outline-primary" hidden><i data-lucide="undo-2"></i> Return Salary Advance</button>
    <button type="button" id="salaryOpenSettlement" class="btn btn-outline-primary" hidden><i data-lucide="check-check"></i> Update Salary</button>
    <button type="button" class="btn btn-outline-secondary" id="salaryRefresh"><i data-lucide="refresh-cw"></i> Refresh</button>
  </div>
</div>

<!-- Existing shared KPI cards, directly below the header and above the filters. -->
<div class="row row-cols-2 row-cols-md-4 g-3 mb-3">
  <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="wallet"></i></span><div><div class="kpi-label">Opening Due</div><div id="salaryKpiOpening" class="kpi-value">₹0.00</div></div></div></div></div>
  <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon orange"><i data-lucide="hand-coins"></i></span><div><div class="kpi-label">Advance Given</div><div id="salaryKpiAdvances" class="kpi-value">₹0.00</div></div></div></div></div>
  <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon green"><i data-lucide="check-circle"></i></span><div><div class="kpi-label">Returned / Settled</div><div id="salaryKpiRepaid" class="kpi-value">₹0.00</div></div></div></div></div>
  <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon teal"><i data-lucide="scale"></i></span><div><div class="kpi-label">Closing Advance Due</div><div id="salaryKpiClosing" class="kpi-value">₹0.00</div></div></div></div></div>
</div>

<!-- Single search box alongside report filters: disables the duplicate DataTables search. -->
<div class="card mb-3"><div class="card-body"><form id="salaryFilters"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 align-items-end">
  <div class="col"><div class="field mb-0"><label class="form-label" for="salaryFrom">Start Date *</label><input id="salaryFrom" type="date" class="form-control" data-working-date-default="month" value="<?php echo web_h(date('Y-m-01')); ?>" required></div></div>
  <div class="col"><div class="field mb-0"><label class="form-label" for="salaryTo">End Date *</label><input id="salaryTo" type="date" class="form-control" data-working-date-default="day" value="<?php echo web_h(date('Y-m-d')); ?>" required></div></div>
  <div class="col"><div class="field mb-0"><label class="form-label" for="salaryStaff">Staff Name</label><select id="salaryStaff" class="form-select"><option value="">All Staff</option></select></div></div>
  <div class="col"><div class="field mb-0"><label class="form-label" for="salarySearch">Search Ledger</label><input id="salarySearch" class="form-control" type="search" autocomplete="off" placeholder="Staff, narration, date..." aria-label="Search salary ledger rows"></div></div>
  <div class="col"><button type="submit" class="btn btn-primary"><i data-lucide="search"></i> Show Report</button></div>
</div></form></div></div>

<div id="salaryInfo" role="status" class="alert alert-warning" hidden></div>
<div class="card table-card">
  <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div><h2 class="mb-1">Employee Salary Ledger</h2><p class="muted mb-0" id="salaryPeriod">Opening, transactions and closing balance for selected dates</p></div><span class="badge" id="salaryEntries">0 transactions</span></div>
  <div class="table-scroll"><table class="display data-table" id="salaryLedgerTable" style="width:100%"><thead><tr><th>SL No</th><th>Date</th><th>Staff</th><th>Narration</th><th>Taken</th><th>Returned</th><th>Settled</th><th>Waived</th><th>Balance</th></tr></thead><tbody></tbody></table></div>
</div>
<?php require __DIR__.'/model/salary-ledger-modals.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function(){
  'use strict';
  var el=function(id){return document.getElementById(id);};
  if(!window.App || !window.jQuery || !window.AppDataTable || !AppDataTable.ensureAvailable())return;
  var employees=[],allowed=[],table=null,loading=false,openingExisting=false;
  var selectedFromEmployeeList = new URLSearchParams(window.location.search).get('employee_ref') || '';
  var types={1:'Manager',2:'Supervisor',3:'Cashier',4:'Attender',5:'Other Staff',6:'Auditor'};
  var money=function(v){var n=Number(v||0);return (n<0?'−':'')+'₹'+Math.abs(n).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});};
  function notify(msg){el('salaryInfo').hidden=!msg;el('salaryInfo').textContent=msg||'';}
  function showError(e,fallback){if(window.App&&typeof App.showError==='function')App.showError(e,fallback);else notify((e&&e.message)||fallback);}
  function toast(msg){if(typeof window.showToast==='function')showToast(msg,{type:'success',duration:3});}
  function icons(){if(window.lucide)lucide.createIcons();}
  function grant(action){return allowed.indexOf(action)!==-1;}
  function permissions(){
    ['salaryOpenOpening','salaryOpenAdvance','salaryOpenReturn','salaryOpenSettlement'].forEach(function(id){el(id).hidden=!(grant(2)||grant(3));});
    el('salaryOpenAdvance').hidden=!grant(2);el('salaryOpenReturn').hidden=!grant(2);el('salaryOpenSettlement').hidden=!grant(2);
    if(table)AppDataTable.applyExportPermissions(table,allowed);
  }
  function fillEmployees(){
    ['salaryStaff','salaryOpeningEmployee','salaryAdvanceEmployee','salaryReturnEmployee','salarySettlementEmployee'].forEach(function(id){
      var select=el(id);var value=select.value;
      select.textContent='';var first=document.createElement('option');first.value='';first.textContent=id==='salaryStaff'?'All Staff':'Select Staff';select.appendChild(first);
      employees.forEach(function(staff){var option=document.createElement('option');option.value=staff.ref;
        option.textContent=staff.name+' · '+(types[staff.staff_type]||'Staff')+' ('+staff.employee_code+')'+(Number(staff.status)===0?' [Inactive]':'');
        if(Number(staff.status)===0 && (id==='salaryAdvanceEmployee'||id==='salaryOpeningEmployee')) option.disabled=true;
        select.appendChild(option);
      });select.value=value||(id==='salaryStaff'?selectedFromEmployeeList:'');
    });
  }
  function buttonConfig(name,label,columns){return {extend:name,text:label,title:'Salary Ledger',exportOptions:{columns:columns}};}
  function initTable(){
    table=AppDataTable.init('#salaryLedgerTable',{
      serverSide:false,searching:true,appSearch:false,pageLength:25,
      lengthMenu:[[10,25,50,100],[10,25,50,100]],order:[],autoWidth:false,scrollX:false,
      appLoaderText:'Loading salary ledger...',
      buttons:[buttonConfig('copyHtml5','Copy',[1,2,3,4,5,6,7,8]),buttonConfig('csvHtml5','CSV',[1,2,3,4,5,6,7,8]),buttonConfig('excelHtml5','Excel',[1,2,3,4,5,6,7,8]),buttonConfig('pdfHtml5','PDF',[1,2,3,4,5,6,7,8]),buttonConfig('print','Print',[1,2,3,4,5,6,7,8])],
      columns:[
        {data:null,orderable:false,searchable:false,render:function(d,t,r,m){return m.row+1;}},
        {data:'date'},
        {data:'staff',render:function(v,t){return t==='display'?jQuery('<div>').text(v||'').html():v;}},
        {data:'narration',render:function(v,t,r){if(t!=='display')return v;var safe=$('<div>').text(v||'').html();return r.is_boundary?'<strong>'+safe+'</strong>':safe;}},
        {data:'taken',className:'text-end',render:function(v,t){return t==='display'?(Number(v)?money(v):'—'):Number(v)||0;}},
        {data:'returned',className:'text-end',render:function(v,t){return t==='display'?(Number(v)?money(v):'—'):Number(v)||0;}},
        {data:'settled',className:'text-end',render:function(v,t){return t==='display'?(Number(v)?money(v):'—'):Number(v)||0;}},
        {data:'waived',className:'text-end',render:function(v,t){return t==='display'?(Number(v)?money(v):'—'):Number(v)||0;}},
        {data:'balance',className:'text-end',render:function(v,t){return t==='display'?'<strong>'+money(v)+'</strong>':Number(v)||0;}}
      ],
      language:{emptyTable:'No salary transactions for these filters.'}
    });
    AppDataTable.applyExportPermissions(table,[]);
  }
  async function loadOptions(){
    var response=await App.api('api/salary-ledger.php?view=options');var data=response.data||{};
    employees=data.employees||[];allowed=(data.allowed_actions||[]).map(Number);fillEmployees();permissions();
  }
  async function report(){
    if(loading)return;
    var from=el('salaryFrom').value,to=el('salaryTo').value;
    if(!from||!to||from>to){notify('Select valid start and end dates.');return;}
    loading=true;notify('');
    try{
      var params=new URLSearchParams({view:'report',from:from,to:to});
      if(el('salaryStaff').value)params.set('employee_ref',el('salaryStaff').value);
      var response=await App.api('api/salary-ledger.php?'+params.toString());var d=response.data||{},s=d.summary||{};
      allowed=(d.allowed_actions||[]).map(Number);permissions();
      el('salaryKpiOpening').textContent=money(s.opening);el('salaryKpiAdvances').textContent=money(s.taken);
      el('salaryKpiRepaid').textContent=money(Number(s.returned||0)+Number(s.settled||0)+Number(s.waived||0));
      el('salaryKpiClosing').textContent=money(s.closing);
      el('salaryEntries').textContent=(s.transactions||0)+' transactions';
      el('salaryPeriod').textContent=from+' to '+to+' · '+(el('salaryStaff').selectedOptions[0]?.textContent||'All Staff');
      if(table){table.clear();table.rows.add(d.rows||[]);table.draw();AppDataTable.applyExportPermissions(table,allowed);}
      icons();
    }catch(e){showError(e,'Could not load the Salary Ledger. Import its SQL migration and verify permissions.');}
    finally{loading=false;}
  }
  function setFormEmployee(form,ref){var field=form.elements.employee_ref;if(field&&ref)field.value=ref;}
  function openModal(id,formId){
    if(!window.bootstrap||!bootstrap.Modal){notify('Bootstrap modal library could not be loaded.');return;}
    var form=el(formId);form.reset();
    var day=(id==='salaryOpeningModal')?new Date(el('salaryFrom').value+'T12:00:00'):new Date(AppRuntime.workingDate()+'T12:00:00');
    if(id==='salaryOpeningModal')day.setDate(day.getDate()-1);
    form.elements.date.value=day.getFullYear()+'-'+String(day.getMonth()+1).padStart(2,'0')+'-'+String(day.getDate()).padStart(2,'0');
    setFormEmployee(form,el('salaryStaff').value);
    if(id==='salaryAdvanceModal'||id==='salaryReturnModal')updateMode(form);
    if(id==='salaryOpeningModal'){openingExisting=false;el('salaryOpeningTitle').textContent='Set Salary Opening Balance';el('salaryOpeningSave').textContent='Save Opening Balance';
      if(form.elements.employee_ref.value)loadOpening(form.elements.employee_ref.value);
    }
    bootstrap.Modal.getOrCreateInstance(el(id),{backdrop:'static',keyboard:true}).show();icons();
  }
  function updateMode(form){
    var mode=form.elements.payment_mode.value;
    var bank=mode!=='Cash'&&mode!=='UPI';var ref=mode!=='Cash';var cheque=mode==='Cheque';
    form.querySelector('[data-salary-bank-field]').hidden=!bank;form.elements.bank_name.required=bank;
    form.querySelector('[data-salary-reference-field]').hidden=!ref;form.elements.payment_reference.required=ref;
    form.querySelector('[data-salary-cheque-field]').hidden=!cheque;form.elements.cheque_date.required=cheque;
    form.querySelector('[data-salary-reference-field] label').textContent=mode==='Cheque'?'Cheque Number *':'Transaction Reference *';
  }
  async function loadOpening(ref){
    var form=el('salaryOpeningForm');if(!ref){openingExisting=false;return;}
    try{
      var result=await App.api('api/salary-ledger.php?view=opening&employee_ref='+encodeURIComponent(ref));
      if(form.elements.employee_ref.value!==ref)return;
      var opening=result.data?.opening;
      openingExisting=!!opening;
      el('salaryOpeningTitle').textContent=opening?'Update Salary Opening Balance':'Set Salary Opening Balance';
      el('salaryOpeningSave').textContent=opening?'Update Opening Balance':'Save Opening Balance';
      if(opening){form.elements.date.value=opening.date;form.elements.amount.value=opening.amount;
        form.elements.opening_side.value=String(opening.opening_side);}
      else {form.elements.amount.value='';form.elements.opening_side.value='1';}
    }catch(e){showError(e,'Unable to load existing opening balance.');}
  }
  async function submitForm(form,operation){
    if(window.Validation&&!window.Validation.checkNumbers(form))return;if(!form.reportValidity())return;
    var data={operation:operation};new FormData(form).forEach(function(v,k){data[k]=v;});
    if(operation==='opening')data.update_existing=openingExisting?1:0;
    var save=form.querySelector('[type="submit"]');save.disabled=true;
    try{
      var response=await App.api('api/salary-ledger.php',{method:'POST',body:data});
      toast(response.message||'Salary ledger saved.');
      bootstrap.Modal.getOrCreateInstance(form.closest('.modal')).hide();
      await report();
    }catch(e){showError(e,'Unable to save salary transaction.');}
    finally{save.disabled=false;}
  }
  function bind(){
    el('salaryFilters').addEventListener('submit',function(e){e.preventDefault();report();});
    // Filter the currently loaded DataTable locally; do not call the API on every keystroke.
    var salarySearchTimer=null;
    el('salarySearch').addEventListener('input',function(){
      window.clearTimeout(salarySearchTimer);
      salarySearchTimer=window.setTimeout(function(){
        if(table)table.search(el('salarySearch').value.trim()).draw();
      },250);
    });
    el('salaryRefresh').addEventListener('click',function(){loadOptions().then(report).catch(function(e){showError(e,'Could not reload salary data.');});});
    [['salaryOpenOpening','salaryOpeningModal','salaryOpeningForm'],['salaryOpenAdvance','salaryAdvanceModal','salaryAdvanceForm'],
      ['salaryOpenReturn','salaryReturnModal','salaryReturnForm'],['salaryOpenSettlement','salarySettlementModal','salarySettlementForm']]
      .forEach(function(a){el(a[0]).addEventListener('click',function(){openModal(a[1],a[2]);});});
    [['salaryOpeningForm','opening'],['salaryAdvanceForm','advance'],['salaryReturnForm','return'],['salarySettlementForm','settlement']]
      .forEach(function(a){el(a[0]).addEventListener('submit',function(e){e.preventDefault();submitForm(this,a[1]);});});
    el('salaryOpeningEmployee').addEventListener('change',function(){loadOpening(this.value);});
    ['salaryAdvanceForm','salaryReturnForm'].forEach(function(id){var form=el(id);form.elements.payment_mode.addEventListener('change',function(){updateMode(form);});});
  }
  bind();initTable();
  loadOptions().then(report).catch(function(e){showError(e,'Salary Ledger not available. Check role access and install SQL migration.');});
  icons();
});
</script>
</section>
<?php require __DIR__ . '/include/footer.php'; ?>
</main></div>
<script>if(window.lucide)window.lucide.createIcons();</script>
</body></html>
