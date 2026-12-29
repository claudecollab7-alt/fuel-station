<?php
/** Fuel Station ERP | Lube Stock Value - dated cost valuation. */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Lube Stock Value';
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
$today=date('Y-m-d');
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>">
<title><?php echo web_h($pageTitle); ?> · <?php echo web_h(app_name()); ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<?php foreach($headStyles as $url): ?><link rel="stylesheet" href="<?php echo web_h($url); ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach($headScripts as $url): ?><script src="<?php echo web_h($url); ?>"></script><?php endforeach; ?>
</head><body><div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage">
<?php require __DIR__.'/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229f"></script>
<div class="page-head">
  <div><h1>Lube Stock Value</h1><p>Opening and closing lubricant stock quantities, purchase-cost rates and values.</p></div>
  <div class="buttons d-flex flex-wrap gap-2 align-items-center justify-content-end">
    <button type="button" class="btn btn-success" id="lsvSetOpening" disabled><i data-lucide="scale"></i> Set Opening Stock</button>
    <button type="button" class="btn btn-outline-primary" id="lsvRefresh"><i data-lucide="refresh-cw"></i> Refresh</button>
  </div>
</div>
<div id="lsvError" class="alert alert-warning" hidden role="alert"></div>
<div class="row row-cols-2 row-cols-md-4 g-3 mb-3">
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="package-open"></i></span><div><div class="kpi-label">Opening Quantity</div><div class="kpi-value" id="lsvOpeningQty">0.000</div></div></div></div></div>
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon orange"><i data-lucide="wallet"></i></span><div><div class="kpi-label">Opening Value (Cost)</div><div class="kpi-value" id="lsvOpeningValue">₹0.00</div></div></div></div></div>
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon green"><i data-lucide="package-check"></i></span><div><div class="kpi-label">Closing Quantity</div><div class="kpi-value" id="lsvClosingQty">0.000</div></div></div></div></div>
 <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon teal"><i data-lucide="indian-rupee"></i></span><div><div class="kpi-label">Closing Value (Cost)</div><div class="kpi-value" id="lsvClosingValue">₹0.00</div></div></div></div></div>
</div>
<div class="card mb-3"><div class="card-body">
  <form id="lsvFilters"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 align-items-end">
   <div class="col"><label for="lsvFrom" class="form-label">Start Date <span class="text-danger">*</span></label><input id="lsvFrom" type="date" class="form-control" required max="<?php echo web_h($today); ?>" data-working-date-default="month" value="<?php echo web_h(date('Y-m-01')); ?>"></div>
   <div class="col"><label for="lsvTo" class="form-label">End Date <span class="text-danger">*</span></label><input id="lsvTo" type="date" class="form-control" required max="<?php echo web_h($today); ?>" data-working-date-default="day" value="<?php echo web_h($today); ?>"></div>
   <div class="col"><label for="lsvLocation" class="form-label">Stock Location</label><select id="lsvLocation" class="form-select"><option value="0">All Locations</option><option value="2">Bunk / Table</option><option value="1">Godown</option></select></div>
   <div class="col"><label for="lsvSearch" class="form-label">Search Lube</label><input id="lsvSearch" type="search" class="form-control" placeholder="Name or SKU"></div>
   <div class="col"><button id="lsvShowReport" type="submit" class="btn btn-primary"><i data-lucide="search"></i> Show Report</button></div>
  </div></form>
</div></div>
<div class="card table-card">
 <div class="card-header"><h2>Lube Stock Value</h2><p class="small text-body-secondary mb-0" id="lsvRange">Select the report period.</p></div>
 <div class="table-scroll"><table id="lsvTable" class="display data-table" style="width:100%">
  <thead><tr><th>Name</th><th>Opening Rate</th><th>Opening Qty</th><th>Opening Value</th><th>Closing Rate</th><th>Closing Qty</th><th>Closing Value</th></tr></thead>
  <tbody></tbody>
  <tfoot><tr><th id="lsvFooterLabel">Total</th><th></th><th id="lsvFootOpenQty" class="text-end">0.000</th><th id="lsvFootOpenValue" class="text-end">₹0.00</th><th></th><th id="lsvFootCloseQty" class="text-end">0.000</th><th id="lsvFootCloseValue" class="text-end">₹0.00</th></tr></tfoot>
 </table></div>
 <div class="card-body"><p id="lsvValueNote" class="small text-body-secondary mb-1">Value = Quantity × Unit Cost. Opening quantities are as of the day before the selected Start Date.</p><p id="lsvEstimateNote" class="small text-body-secondary mb-0" hidden></p></div>
</div>
<?php require __DIR__.'/model/lubes-stock-value-modals.php'; ?>
<script>
document.addEventListener('DOMContentLoaded',function(){
 'use strict';
 const API='api/lubes-stock-value.php',E=id=>document.getElementById(id),$=window.jQuery;
 const errorBox=E('lsvError');
 const showError=(e,msg)=>{let text=(e&&e.message)||msg||'Request failed.';errorBox.hidden=false;errorBox.textContent=text;if(window.App&&App.showError)App.showError(e,msg);};
 const hideError=()=>{errorBox.hidden=true;errorBox.textContent='';};
 const info=(text)=>{if(window.showToast)showToast(text,{type:'success',duration:3});};
 const icon=()=>{if(window.lucide)window.lucide.createIcons();};
 const safe=s=>$('<span>').text(s==null?'':String(s)).html();
 const qty=v=>Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:3,maximumFractionDigits:3});
 const rate=v=>Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:4});
 const money=v=>'₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const nextDay=s=>{let d=new Date(s+'T12:00:00');d.setDate(d.getDate()+1);return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');};
 const prevDay=s=>{let d=new Date(s+'T12:00:00');d.setDate(d.getDate()-1);return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');};
 if(!$||!window.App||!window.AppDataTable||!AppDataTable.ensureAvailable()){
  errorBox.hidden=false;errorBox.textContent='The shared ERP JavaScript or DataTables library failed to load.';return;
 }
 let perms=[],lastRows=[],loading=false,reloadPending=false;
 const exportCols=[0,1,2,3,4,5,6];
 const buttons=['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:'Lube Stock Value',footer:true,exportOptions:{columns:exportCols}}));
 const table=AppDataTable.init('#lsvTable',{serverSide:false,searching:true,appSearch:false,autoWidth:false,pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],order:[],buttons,columns:[
  {data:'name',render:(v,t,r)=>t==='display'?'<strong>'+safe(v)+'</strong><div class="small text-body-secondary">'+safe(r.sku)+(r.baseline_used?' · Saved opening':'')+(r.estimated_rate?' · Estimated rate':'')+'</div>':v},
  {data:'opening_rate',className:'text-end',render:(v,t)=>t==='display'?rate(v):Number(v)},
  {data:'opening_qty',className:'text-end',render:(v,t)=>t==='display'?qty(v):Number(v)},
  {data:'opening_value',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)},
  {data:'closing_rate',className:'text-end',render:(v,t)=>t==='display'?rate(v):Number(v)},
  {data:'closing_qty',className:'text-end',render:(v,t)=>t==='display'?qty(v):Number(v)},
  {data:'closing_value',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)}
 ]});
 if(!table){errorBox.hidden=false;errorBox.textContent='Unable to start the stock value table.';return;}
 if(table._appControls&&table._appControls.searchRow)table._appControls.searchRow.hidden=true;
 function footer(){
  const rows=table.rows({search:'applied'}).data().toArray();
  const sum={opening_qty:0,opening_value:0,closing_qty:0,closing_value:0};
  rows.forEach(r=>Object.keys(sum).forEach(key=>sum[key]+=Number(r[key]||0)));
  E('lsvFooterLabel').textContent=rows.length===lastRows.length?'Total':'Filtered Total';
  E('lsvFootOpenQty').textContent=qty(sum.opening_qty);E('lsvFootOpenValue').textContent=money(sum.opening_value);
  E('lsvFootCloseQty').textContent=qty(sum.closing_qty);E('lsvFootCloseValue').textContent=money(sum.closing_value);
 }
 $('#lsvTable').on('draw.dt',footer);
 function dates(){
  const from=E('lsvFrom').value,to=E('lsvTo').value;
  if(!/^\d{4}-\d{2}-\d{2}$/.test(from)||!/^\d{4}-\d{2}-\d{2}$/.test(to)||from>to)throw Error('Select a valid Start Date and End Date.');
  if(to>E('lsvTo').max)throw Error('End Date cannot be in the future.');
  return {from,to};
 }
 async function load(){
  if(loading){reloadPending=true;return;}loading=true;E('lsvShowReport').disabled=true;E('lsvRefresh').disabled=true;
  try{
   const d=dates(),params=new URLSearchParams({...d,view:'report',location:E('lsvLocation').value});
   const result=await App.api(API+'?'+params),data=result.data||{},summary=data.summary||{};
   perms=(data.allowed_actions||[]).map(Number);lastRows=data.rows||[];
   table.clear().rows.add(lastRows).draw();
   AppDataTable.applyExportPermissions(table,perms);
   E('lsvSetOpening').disabled=!perms.includes(3);
   E('lsvSetOpening').title=perms.includes(3)?'Set an opening report baseline.':'Update permission is needed to set opening stock.';
   E('lsvOpeningQty').textContent=qty(summary.opening_qty);E('lsvOpeningValue').textContent=money(summary.opening_value);
   E('lsvClosingQty').textContent=qty(summary.closing_qty);E('lsvClosingValue').textContent=money(summary.closing_value);
   E('lsvRange').textContent=d.from+' to '+d.to+' · '+E('lsvLocation').selectedOptions[0].textContent+' · '+(summary.products||0)+' products';
   E('lsvValueNote').textContent=data.rate_note||'Value = Quantity × Cost Rate.';
   E('lsvEstimateNote').hidden=!(summary.estimated_rates>0);
   E('lsvEstimateNote').textContent=summary.estimated_rates+' products use an estimated historical rate. For reliable dated valuation, maintain complete movement cost history.';
   hideError();footer();icon();
  }finally{loading=false;E('lsvShowReport').disabled=false;E('lsvRefresh').disabled=false;
   if(reloadPending){reloadPending=false;load().catch(e=>showError(e,'Unable to load stock value.'));}
  }
 }
 E('lsvFilters').addEventListener('submit',ev=>{ev.preventDefault();load().catch(e=>showError(e,'Unable to load stock value.'));});
 E('lsvRefresh').addEventListener('click',()=>load().catch(e=>showError(e,'Unable to refresh stock value.')));
 E('lsvLocation').addEventListener('change',()=>load().catch(e=>showError(e,'Unable to load selected location.')));
 E('lsvSearch').addEventListener('input',()=>{table.search(E('lsvSearch').value).draw();});
 if(!window.bootstrap||!bootstrap.Modal){showError(null,'Bootstrap modal is unavailable; opening stock cannot be edited.');return;}
 const warningModal=bootstrap.Modal.getOrCreateInstance(E('lsvWarningModal'));
 const openingModal=bootstrap.Modal.getOrCreateInstance(E('lsvOpeningModal'),{backdrop:'static'});
 let draft=new Map(),openingRows=[],openingLoadSerial=0,loadedOpeningKey='';
 const openingError=t=>{E('lsvOpenError').textContent=t||'';E('lsvOpenError').hidden=!t;};
 function validateOpeningDate(){
  const day=E('lsvSnapshotDate').value;
  if(!/^\d{4}-\d{2}-\d{2}$/.test(day)||day>E('lsvSnapshotDate').max)throw Error('Choose a valid opening stock date, not in the future.');
  return day;
 }
 function renderOpening(){
  const body=E('lsvOpenRows');body.innerHTML='';
  const query=E('lsvOpenSearch').value.trim().toLowerCase();
  openingRows.forEach((p,i)=>{
   if(query&&!(p.name+' '+p.sku).toLowerCase().includes(query))return;
   const tr=document.createElement('tr');
   const number=document.createElement('td');number.textContent=String(i+1);
   const name=document.createElement('td');name.textContent=p.name;
   const cell=document.createElement('td');const input=document.createElement('input');
   input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min='0';input.step='0.001';input.placeholder='0';input.className='form-control';
   input.setAttribute('aria-label','Opening quantity for '+p.name);
   input.value=draft.has(p.ref)?draft.get(p.ref):'';
   input.addEventListener('input',()=>{if(input.value.trim()==='')draft.delete(p.ref);else draft.set(p.ref,input.value.trim());});
   cell.appendChild(input);tr.append(number,name,cell);body.appendChild(tr);
  });
  E('lsvOpenEmpty').hidden=body.childElementCount!==0;
 }
 async function fetchOpening(){
  const serial=++openingLoadSerial;loadedOpeningKey='';openingError('');const day=validateOpeningDate();
  E('lsvSaveOpening').disabled=true;
  E('lsvOpeningApplies').textContent='This snapshot is used as the opening stock for reports beginning '+nextDay(day)+'.';
  const query=new URLSearchParams({view:'opening',snapshot_date:day,location:E('lsvOpeningLocation').value});
  const result=await App.api(API+'?'+query),data=result.data||{};
  if(serial!==openingLoadSerial)return;
  loadedOpeningKey=day+'|'+E('lsvOpeningLocation').value;
  E('lsvSaveOpening').disabled=false;
  openingRows=data.items||[];draft.clear();
  openingRows.forEach(p=>{if(p.quantity!==null&&p.quantity!==undefined)draft.set(p.ref,String(p.quantity));});
  E('lsvOpenSearch').value='';renderOpening();
 }
 async function startOpening(){
  E('lsvSnapshotDate').value=prevDay(E('lsvFrom').value);
  E('lsvOpeningLocation').value=E('lsvLocation').value==='1'?'1':'2';
  await fetchOpening();openingModal.show();icon();
 }
 E('lsvSetOpening').addEventListener('click',()=>{if(perms.includes(3))warningModal.show();});
 E('lsvUnderstood').addEventListener('click',()=>{
  const el=E('lsvWarningModal');
  const onHidden=()=>{el.removeEventListener('hidden.bs.modal',onHidden);startOpening().catch(e=>showError(e,'Unable to load opening quantities.'));};
  el.addEventListener('hidden.bs.modal',onHidden,{once:true});warningModal.hide();
 });
 E('lsvSnapshotDate').addEventListener('change',()=>fetchOpening().catch(e=>openingError(e.message||'Unable to load opening.')));
 E('lsvOpeningLocation').addEventListener('change',()=>fetchOpening().catch(e=>openingError(e.message||'Unable to load opening.')));
 E('lsvOpenSearch').addEventListener('input',renderOpening);
 E('lsvOpeningForm').addEventListener('submit',async ev=>{
  ev.preventDefault();if(!perms.includes(3))return;
  let day;try{day=validateOpeningDate();}catch(e){openingError(e.message);return;}
  if(loadedOpeningKey!==day+'|'+E('lsvOpeningLocation').value){openingError('Opening records are still loading. Reload the selected date and location before saving.');return;}
  if(!draft.size){openingError('Enter at least one opening quantity. Empty fields are ignored.');return;}
  const items=[];
  for(const [ref,quantity] of draft){
   if(!/^(?:0|[1-9]\d{0,8})(?:\.\d{1,3})?$/.test(quantity)){
    openingError('Quantities must be positive or zero, with up to three decimal places.');return;
   }
   items.push({ref,quantity});
  }
  const save=E('lsvSaveOpening');save.disabled=true;openingError('');
  try{
   const response=await App.api(API,{method:'POST',body:{operation:'set_opening',snapshot_date:day,location:Number(E('lsvOpeningLocation').value),items}});
   openingModal.hide();info(response.message||'Opening stock saved.');await load();
  }catch(e){openingError((e&&e.message)||'Unable to save opening quantities.');}
  finally{save.disabled=false;}
 });
 load().catch(e=>showError(e,'Unable to load stock value report.'));
 icon();
});
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
