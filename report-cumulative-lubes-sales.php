<?php
/** Fuel Station ERP | Cumulative Lubes Sales and dated opening stock baselines. */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Cumulative Lubes Sales';
$headStyles=[
 'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
 'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts=[
 'https://code.jquery.com/jquery-3.7.1.min.js',
 'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
 'https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js',
 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js',
 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>">
<title><?php echo web_h($pageTitle); ?> · <?php echo web_h(app_name()); ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<?php foreach($headStyles as $url): ?><link rel="stylesheet" href="<?php echo web_h($url); ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach($headScripts as $url): ?><script src="<?php echo web_h($url); ?>"></script><?php endforeach; ?>
<style>.cl-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px}.cl-kpis .kpi-icon.blue{background:linear-gradient(135deg,#60a5fa,#2563eb)!important;color:white!important}.cl-kpis .kpi-icon.purple{background:linear-gradient(135deg,#a78bfa,#7c3aed)!important;color:white!important}.cl-kpis .kpi-icon.orange{background:linear-gradient(135deg,#fbbf24,#d97706)!important;color:white!important}.cl-kpis .kpi-icon.teal{background:linear-gradient(135deg,#2dd4bf,#0d9488)!important;color:white!important}#clValueModal .app-table-search-row{justify-content:flex-start;padding:0 0 12px}#clValueModal .app-table-search-label{width:min(100%,420px)}#clValueModal .app-table-search-caption{font-weight:600;font-size:13px}#clValueModal .app-table-search-input{width:100%;min-height:42px}#clValueModal .app-table-toolbar{flex-wrap:wrap}#clValueModal .modal-body{min-height:0;overflow-y:auto}#clValueModal .table-scroll{overflow:visible}</style></head><body><div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage">
<?php require __DIR__.'/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229f"></script>
<div class="page-head"><div><h1 class="d-flex align-items-center gap-2"><img src="assets/img/menu/report-cumulative-lubes-sales.webp" width="42" height="42" alt=""><?php echo web_h($pageTitle); ?></h1></div>
  <div class="buttons d-flex flex-wrap gap-2 align-items-center justify-content-end">
    <button id="setOpeningButton" disabled type="button" class="btn btn-success"><i data-lucide="clipboard-plus"></i> Set Opening Stock</button>
    <button id="stockValueButton" disabled type="button" class="btn btn-outline-primary"><i data-lucide="package"></i> Lube Stock Report</button>
  </div></div>
<div id="reportError" class="alert alert-warning" hidden role="status"></div>
<div class="cl-kpis mb-3">

 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex gap-3 align-items-center"><span class="kpi-icon blue"><i data-lucide="boxes"></i></span><div><div class="kpi-label">Opening Stock</div><div class="kpi-value" id="statOpening">0</div></div></div></div></div>
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex gap-3 align-items-center"><span class="kpi-icon green"><i data-lucide="package-plus"></i></span><div><div class="kpi-label">Purchased Qty</div><div class="kpi-value" id="statPurchases">0</div></div></div></div></div>
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex gap-3 align-items-center"><span class="kpi-icon purple"><i data-lucide="shopping-cart"></i></span><div><div class="kpi-label">Sold Qty</div><div class="kpi-value" id="statSales">0</div></div></div></div></div>
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex gap-3 align-items-center"><span class="kpi-icon orange"><i data-lucide="package-check"></i></span><div><div class="kpi-label">Closing Stock</div><div class="kpi-value" id="statClosing">0</div></div></div></div></div>

<div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex gap-3 align-items-center"><span class="kpi-icon teal"><i data-lucide="banknote"></i></span><div><div class="kpi-label">Sales Amount</div><div class="kpi-value" id="statAmount">—</div></div></div></div></div>
</div>
<div class="card mb-3"><div class="card-body"><form id="reportFilters"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 align-items-end">
 <div class="col"><label class="form-label" for="searchLubes">Search Lubes</label><input id="searchLubes" type="search" class="form-control" placeholder="Product name / SKU"></div>
 <div class="col"><label class="form-label" for="fromDate">Start Date</label><input id="fromDate" type="date" class="form-control" required data-working-date-default="month" value="<?php echo web_h(date('Y-m-01')); ?>"></div>
 <div class="col"><label class="form-label" for="toDate">End Date</label><input id="toDate" type="date" class="form-control" required data-working-date-default="day" value="<?php echo web_h(date('Y-m-d')); ?>"></div>
 <div class="col"><label class="form-label" for="stockLocation">Stock Location</label><select id="stockLocation" class="form-select"><option value="2">Bunk / Table</option><option value="1">Godown</option><option value="0">All Locations</option></select></div>


</div></form></div></div>
<div class="card table-card"><div class="card-header"><h2><?php echo web_h($pageTitle); ?></h2><p class="small text-body-secondary mb-0" id="reportRange">Select dates to load report.</p></div>
<div class="table-scroll"><table class="display data-table" style="width:100%" id="lubeReportTable"><thead><tr>
<th>Lube Name</th><th>Opening</th><th>Purchases</th><th>Sales</th><th>Net Transfers</th><th>Adjustments</th><th>Closing</th><th>Sales Amount</th>
</tr></thead><tbody></tbody></table></div>
<div class="card-body"><p class="small text-body-secondary mb-0" id="reportNote">
Closing = Opening + Purchases − Sales + Net Transfers + Adjustments. Godown↔Table transfers cancel when All Locations is selected.
</p></div></div>
<?php require __DIR__.'/model/lubes-opening-stock.php'; ?>
<div class="modal fade" id="clValueModal" tabindex="-1" aria-labelledby="clValueTitle"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h5 id="clValueTitle" class="modal-title">Lube Stock Report</h5><button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row row-cols-1 row-cols-md-3 g-3 align-items-end mb-3"><div class="col"><label class="form-label" for="clValueSearch">Search Lubes</label><input type="search" id="clValueSearch" class="form-control" placeholder="Search lube name..."></div><div class="col"><label class="form-label" for="clValueFrom">Start Date</label><input type="date" id="clValueFrom" class="form-control" required></div><div class="col"><label class="form-label" for="clValueTo">End Date</label><input type="date" id="clValueTo" class="form-control" required></div></div><div id="clValueError" class="alert alert-warning" role="alert" hidden></div><div id="clValueNote" class="small text-body-secondary mb-3"></div><div class="table-scroll"><table id="clValueTable" class="display data-table" style="width:100%"><thead><tr><th>Name</th><th>Opening Stock Qty</th><th>Opening Stock Value</th><th>Closing Stock Qty</th><th>Closing Stock Value</th></tr></thead><tbody></tbody></table></div></div></div></div></div>
<script>
document.addEventListener('DOMContentLoaded',function(){
 'use strict';
 const API='api/lubes-cumulative.php?context=cumulative_report';
 const E=id=>document.getElementById(id),$=window.jQuery;
 if(!window.App||!window.AppDataTable||!$||!AppDataTable.ensureAvailable()){
  E('reportError').hidden=false;E('reportError').textContent='DataTables or ERP scripts did not load. Check your project assets.';return;
 }
 const esc=v=>$('<span>').text(v==null?'':String(v)).html();
 const qty=v=>Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:3,maximumFractionDigits:3});
 const money=v=>'₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const icons=()=>{if(window.lucide)window.lucide.createIcons();};
 const fail=(e,message)=>{if(App.showError)App.showError(e,message);else showMessage((e&&e.message)||message);};
 const toast=t=>{if(window.showToast)showToast(t,{type:'success',duration:3});};
 const showMessage=t=>{let n=E('reportError');n.textContent=t||'';n.hidden=!t;};
 const allExports=(columns,title)=>['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title,exportOptions:{columns}}));
 if(!App.requireAuth())return;
 let perms=[],canSetOpening=false,seq=0;
 const columns=[
  {data:'name',render:(v,t,r)=>t==='display'?'<strong>'+esc(v)+'</strong>':v},
  {data:'opening_qty',className:'text-end',render:(v,t)=>t==='display'?qty(v):Number(v)},
  {data:'purchases',className:'text-end',render:(v,t)=>t==='display'?qty(v):Number(v)},
  {data:'sales',className:'text-end',render:(v,t)=>t==='display'?qty(v):Number(v)},
  {data:'transfers',className:'text-end',render:(v,t)=>t==='display'?qty(v):Number(v)},
  {data:'adjustments',className:'text-end',render:(v,t)=>t==='display'?qty(v):Number(v)},
  {data:'closing_qty',className:'text-end',render:(v,t)=>t==='display'?qty(v):Number(v)},
  {data:'sales_amount',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)}
 ];
 const table=AppDataTable.init('#lubeReportTable',{serverSide:false,searching:true,appSearch:false,autoWidth:false,pageLength:50,
   lengthMenu:[[10,25,50,100],[10,25,50,100]],order:[],buttons:allExports(columns.map((x,i)=>i),<?php echo json_encode($pageTitle); ?>),columns});
 if(table&&table._appControls&&table._appControls.searchRow)table._appControls.searchRow.hidden=true;
 function range(){let from=E('fromDate').value,to=E('toDate').value;if(!from||!to||from>to)throw Error('Select a valid Start and End Date.');return {from,to};}
 async function load(){
   const n=++seq; perms=[]; canSetOpening=false; E('setOpeningButton').disabled=true; E('stockValueButton').disabled=true; AppDataTable.applyExportPermissions(table,[]); table.clear().draw(); for(const id of ['statOpening','statPurchases','statSales','statClosing','statAmount']) E(id).textContent='—';
   const dates=range();
   const params=new URLSearchParams({...dates,view:'cumulative',location:E('stockLocation').value});
   const result=await App.api(API+'&'+params.toString()),data=result.data||{},summary=data.summary||{};
   if(n!==seq)return;
   perms=(data.allowed_actions||[]).map(Number);
   table.clear().rows.add(data.rows||[]).draw();
   if(AppDataTable.applyExportPermissions)AppDataTable.applyExportPermissions(table,perms);
   E('statOpening').textContent=qty(summary.opening_qty);
   E('statPurchases').textContent=qty(summary.purchase_qty);
   E('statSales').textContent=qty(summary.sales_qty);
   E('statClosing').textContent=qty(summary.closing_qty); E('statAmount').textContent=money(summary.sales_amount); E('stockValueButton').disabled=false;
   const btn=E('setOpeningButton');canSetOpening=data.can_set_opening===true;btn.disabled=!canSetOpening;
   btn.title=btn.disabled?'Update permission on Lubes > Cumulative Lubes Sales is required.':'';
   E('reportRange').textContent=dates.from+' to '+dates.to+' · '+E('stockLocation').selectedOptions[0].textContent+
      (summary.baseline_count?' · '+summary.baseline_count+' product(s) using saved opening baselines':'');
   showMessage('');icons();
 }
 E('reportFilters').addEventListener('submit',ev=>{ev.preventDefault();load().catch(e=>fail(e,'Could not load Lubes report.'));});
 E('searchLubes').addEventListener('input',()=>table.search(E('searchLubes').value).draw());
 for(const id of ['fromDate','toDate']) E(id).addEventListener('change',()=>load().catch(e=>fail(e,'Could not load report.')));
 E('stockLocation').addEventListener('change',()=>load().catch(e=>fail(e,'Could not load stock location.')));
 
   if(!window.bootstrap||!bootstrap.Modal){showMessage('Bootstrap modal script is not available. Opening Stock cannot open.');return;}
   let valueTable=null,valueSeq=0,valueLocation='',valueLocationLabel='',valuePeriod='';
   function valueError(message){const el=E('clValueError');el.textContent=message||'';el.hidden=!message;}
   function initValueTable(){
     if(valueTable)return;
     const cols=[{data:'name',render:(v,t)=>t==='display'?esc(v):v},...['opening_qty','opening_value','closing_qty','closing_value'].map(key=>({data:key,className:'text-end',render:(v,t)=>t==='display'?(key.endsWith('qty')?qty(v):money(v)):Number(v)}))];
     valueTable=AppDataTable.init('#clValueTable',{serverSide:false,data:[],pageLength:50,appSearch:false,columns:cols,buttons:allExports([0,1,2,3,4],()=> 'Lube Stock Report '+valuePeriod)});
     if(!valueTable)throw Error('Unable to initialize stock report table.');
   }
   async function loadValue(){
     const n=++valueSeq;
     valueError('');E('clValueNote').textContent='';valuePeriod='';
     try{
       initValueTable();AppDataTable.applyExportPermissions(valueTable,[]);valueTable.clear().draw();
       const from=E('clValueFrom').value,to=E('clValueTo').value;
       if(!from||!to||from>to){valueError('Select a valid date range.');return;}
       E('clValueNote').textContent='Loading…';
       const params=new URLSearchParams({from,to,location:valueLocation,view:'report',context:'cumulative_report'});
       const result=await App.api('api/lubes-stock-value.php?'+params),data=result.data||{};
       if(n!==valueSeq)return;
       valuePeriod=from+' to '+to;
       valueTable.clear().rows.add(data.rows||[]).search(E('clValueSearch').value).draw();
       AppDataTable.applyExportPermissions(valueTable,(data.allowed_actions||[]).map(Number));
       E('clValueNote').textContent=valueLocationLabel+((data.summary?.estimated_rates||0)>0?' · Estimated rates: '+data.summary.estimated_rates:'');
       valueTable.columns.adjust();
     }catch(e){if(n===valueSeq){E('clValueNote').textContent='';valueError(e?.message||'Unable to load stock valuation.');}}
   }
   E('stockValueButton').addEventListener('click',()=>{
     try{
       const dates=range();valueLocation=E('stockLocation').value;valueLocationLabel=E('stockLocation').selectedOptions[0].textContent;
       E('clValueFrom').value=dates.from;E('clValueTo').value=dates.to;E('clValueSearch').value='';
       bootstrap.Modal.getOrCreateInstance(E('clValueModal')).show();loadValue();
     }catch(e){fail(e,'Unable to open stock valuation.');}
   });
   for(const id of ['clValueFrom','clValueTo'])E(id).addEventListener('change',loadValue);
   E('clValueSearch').addEventListener('input',()=>valueTable?.search(E('clValueSearch').value).draw());
   E('clValueModal').addEventListener('shown.bs.modal',()=>valueTable?.columns.adjust());
   E('clValueModal').addEventListener('hidden.bs.modal',()=>{++valueSeq;});
   const warningModal=bootstrap.Modal.getOrCreateInstance(E('lubeOpeningWarning'));
   const openingModal=bootstrap.Modal.getOrCreateInstance(E('lubeOpeningModal'),{backdrop:'static'});
   let drafts=new Map(),openingItems=[];
   const openingError=t=>{let n=E('openingError');n.textContent=t||'';n.hidden=!t;};
   const prevDay=day=>{let x=new Date(day+'T12:00:00');x.setDate(x.getDate()-1);return [x.getFullYear(),String(x.getMonth()+1).padStart(2,'0'),String(x.getDate()).padStart(2,'0')].join('-');};
   function drawRows(){
     const tbody=E('openingTable').querySelector('tbody');tbody.innerHTML='';
     const query=E('openingSearch').value.trim().toLowerCase();
     openingItems.forEach((item,i)=>{if(query&&!((item.name||'')+' '+(item.sku||'')).toLowerCase().includes(query))return;
       const tr=document.createElement('tr');
       let td1=document.createElement('td');td1.textContent=String(i+1);
       let td2=document.createElement('td');td2.textContent=item.name;
       let td3=document.createElement('td');const input=document.createElement('input');
       input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min='0';input.step='0.001';input.placeholder='0';input.className='form-control';input.setAttribute('aria-label','Opening stock for '+item.name);
       input.value=drafts.has(item.ref)?drafts.get(item.ref):'';
       input.addEventListener('input',()=>{if(input.value.trim()==='')drafts.delete(item.ref);else drafts.set(item.ref,input.value.trim());});
       td3.appendChild(input);tr.append(td1,td2,td3);tbody.appendChild(tr);
     });
   }
   async function openForm(){
     openingError('');E('openingReportStart').value=E('fromDate').value;
     E('openingReportDate').value=prevDay(E('fromDate').value);
     E('openingSearch').value='';
     E('openingLocation').value=E('stockLocation').value==='1'?'1':'2';
     await fetchOpenings();openingModal.show();
   }
   async function fetchOpenings(){
     openingError('');drafts.clear();
     const q=new URLSearchParams({view:'opening',report_start_date:E('openingReportStart').value,location:E('openingLocation').value});
     const result=await App.api(API+'&'+q),data=result.data||{};
     openingItems=data.items||[];
     openingItems.forEach(item=>{if(item.quantity!==null&&item.quantity!==undefined)drafts.set(item.ref,String(item.quantity));});
     drawRows();
   }
   E('setOpeningButton').addEventListener('click',()=>{if(!canSetOpening)return;warningModal.show();});
   E('lubeOpeningUnderstood').addEventListener('click',()=>{
     E('lubeOpeningWarning').addEventListener('hidden.bs.modal',function onHide(){
       E('lubeOpeningWarning').removeEventListener('hidden.bs.modal',onHide);
       openForm().catch(e=>{fail(e,'Could not open stock baseline.');});
     });warningModal.hide();
   });
   E('openingLocation').addEventListener('change',()=>fetchOpenings().catch(e=>openingError(e.message||'Unable to load opening values.')));
   E('openingSearch').addEventListener('input',drawRows);
   E('lubeOpeningForm').addEventListener('submit',async ev=>{
     ev.preventDefault();
     if(!drafts.size){openingError('Enter at least one opening quantity. Blank rows are ignored.');return;}
     const items=[];
     for(const [ref,quantity] of drafts.entries()){
       if(!/^(?:0|[1-9]\d{0,8})(?:\.\d{1,3})?$/.test(quantity)){openingError('Opening quantities must be zero or positive, with at most three decimals.');return;}
       items.push({ref,quantity});
     }
     const button=E('openingSave');button.disabled=true;openingError('');
     try{
       const response=await App.api(API,{method:'POST',body:{operation:'set_opening',report_start_date:E('openingReportStart').value,location:Number(E('openingLocation').value),items}});
       openingModal.hide();toast(response.message||'Opening stock saved.');await load();
     }catch(e){openingError((e&&e.message)||'Unable to save opening stock.');}finally{button.disabled=false;}
   });
 load().catch(e=>fail(e,'Unable to load Lubes report.'));
 icons();
});
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
