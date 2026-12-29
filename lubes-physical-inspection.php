<?php
/** Fuel Station ERP | Lubes Physical Stock Inspection. */
require_once __DIR__.'/include/web-config.php';
$pageTitle='Lubes Physical Stock Inspection';
$headStyles=['https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css','https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts=['https://code.jquery.com/jquery-3.7.1.min.js','https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js','https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js','https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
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
<?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229d"></script>
<div class="page-head">
  <div><h1>Lubes Physical Stock Inspection</h1><p>Count actual stock and settle differences with the system stock. All changes are recorded in the Lubes Ledger.</p></div>
  <div class="buttons d-flex flex-wrap align-items-center gap-2">
    <a href="lubes-inventory.php" class="btn btn-outline-primary"><i data-lucide="arrow-left"></i> Lubes Inventory</a>
    <button id="inspectionRefresh" class="btn btn-outline-secondary" type="button"><i data-lucide="refresh-cw"></i> Refresh</button>
  </div>
</div>
<div id="inspectionError" class="alert alert-warning" role="status" hidden></div>
<div class="row row-cols-2 row-cols-md-4 g-3 mb-3">
  <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="boxes"></i></span><div><div class="kpi-label">Lubes Listed</div><div class="kpi-value" id="inspectionTotal">0</div></div></div></div></div>
  <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon teal"><i data-lucide="clipboard-check"></i></span><div><div class="kpi-label">Physically Counted</div><div class="kpi-value" id="inspectionCounted">0</div></div></div></div></div>
  <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon orange"><i data-lucide="trending-down"></i></span><div><div class="kpi-label">Shortage (Qty)</div><div class="kpi-value" id="inspectionShortage">0</div></div></div></div></div>
  <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon green"><i data-lucide="trending-up"></i></span><div><div class="kpi-label">Excess (Qty)</div><div class="kpi-value" id="inspectionExcess">0</div></div></div></div></div>
</div>
<div class="card mb-3"><div class="card-body"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 align-items-end">
  <div class="col"><label class="form-label" for="inspectionLocation">Stock Location</label><select id="inspectionLocation" class="form-select"><option value="2">Bunk / Table</option><option value="1">Godown</option></select></div>
  <div class="col"><label class="form-label" for="inspectionDate">Inspection Date</label><input id="inspectionDate" class="form-control" type="date" value="<?php echo web_h(date('Y-m-d')); ?>" readonly></div>
  <div class="col"><label class="form-label" for="inspectionSearch">Search Lubes</label><input id="inspectionSearch" class="form-control" type="search" placeholder="Product name / code" autocomplete="off"></div>
  <div class="col"><label class="form-label" for="inspectionNotes">Settlement Notes</label><input id="inspectionNotes" class="form-control" maxlength="255" placeholder="Optional reason / stock count note"></div>
</div></div></div>
<div class="card table-card mb-3">
  <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2"><div><h2 class="mb-1">Physical Stock Count</h2><p class="small text-body-secondary mb-0">Enter actual stock, including 0 for products counted as empty. Leave untouched products blank.</p></div></div>
  <div class="table-scroll"><table id="inspectionTable" class="display data-table" style="width:100%"><thead><tr>
    <th>SL No</th><th>Lubes Name</th><th>Available Stock</th><th>Physical Stock</th><th>Difference</th><th>Count Status</th>
  </tr></thead><tbody></tbody></table></div>
  <div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-2">
    <span id="inspectionPending" class="small text-body-secondary">No products counted yet</span>
    <button id="inspectionSettle" class="btn btn-success" type="button" disabled><i data-lucide="clipboard-check"></i> Lubes Physical Stock Inspection Settlement</button>
  </div>
</div>
<div class="card mb-3"><div class="card-header"><h2>Previous Physical Stock Inspections</h2></div>
  <div class="card-body"><form id="inspectionHistoryForm"><div class="row row-cols-1 row-cols-md-3 g-3 align-items-end">
    <div class="col"><label for="inspectionFrom" class="form-label">Start Date</label><input id="inspectionFrom" class="form-control" type="date" data-working-date-default="month" value="<?php echo web_h(date('Y-m-01')); ?>"></div>
    <div class="col"><label for="inspectionTo" class="form-label">End Date</label><input id="inspectionTo" class="form-control" type="date" data-working-date-default="day" value="<?php echo web_h(date('Y-m-d')); ?>"></div>
    <div class="col"><button class="btn btn-primary" type="submit"><i data-lucide="search"></i> Show Report</button></div>
  </div></form></div>
  <div class="table-scroll"><table id="inspectionHistory" class="display data-table" style="width:100%"><thead><tr>
    <th>SL No</th><th>Date</th><th>Location</th><th>Counted</th><th>Adjusted</th><th>Shortage</th><th>Excess</th><th>Marked By</th><th>Action</th>
  </tr></thead><tbody></tbody></table></div>
</div>
<?php require __DIR__.'/model/lubes-physical-inspection.php'; ?>
<script>
document.addEventListener('DOMContentLoaded',function(){
 'use strict';
 const E=id=>document.getElementById(id),$=window.jQuery;
 if(!window.App||!window.AppDataTable||!$||!AppDataTable.ensureAvailable()||!window.bootstrap||!bootstrap.Modal){
   E('inspectionError').hidden=false;E('inspectionError').textContent='Page resources are missing. Check app.js, Bootstrap and DataTables.';return;
 }
 const confirmModal=bootstrap.Modal.getOrCreateInstance(E('lubeInspectionConfirmModal'),{backdrop:'static'});
 const detailsModal=bootstrap.Modal.getOrCreateInstance(E('lubeInspectionDetailModal'),{backdrop:'static'});
 const discardModal=bootstrap.Modal.getOrCreateInstance(E('lubeInspectionDiscardModal'),{backdrop:'static'});
 let discardAction=null;
 const API='api/lubes-physical-inspection.php';
 const esc=v=>$('<span>').text(v==null?'':String(v)).html();
 const num=v=>Number(v||0).toLocaleString('en-IN',{maximumFractionDigits:3});
 const icons=()=>{if(window.lucide)window.lucide.createIcons();};
 const note=t=>{let e=E('inspectionError');e.textContent=t||'';e.hidden=!t;};
 const fail=(e,msg)=>{if(App.showError)App.showError(e,msg);else note((e&&e.message)||msg);};
 const toast=t=>{if(window.showToast)showToast(t,{type:'success',duration:3});};
 const draft=new Map();let products=[],allowed=[],snapshot=new Map(),saving=false,payload=null,currentToken='';
 function newToken(){return (window.crypto&&crypto.randomUUID)?crypto.randomUUID():('xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx').replace(/[xy]/g,c=>(Math.random()*16|0).toString(16));}
 function exportButtons(title,cols){return ['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title,exportOptions:{columns:cols}}));}
 function makeTable(id,cols,exportCols,title,ordering){
   let dt=AppDataTable.init('#'+id,{serverSide:false,searching:true,appSearch:false,pageLength:25,
     lengthMenu:[[10,25,50,100],[10,25,50,100]],autoWidth:false,order:ordering||[],
     buttons:exportButtons(title,exportCols),columns:cols});
   if(dt&&dt._appControls&&dt._appControls.searchRow)dt._appControls.searchRow.hidden=true;
   return dt;
 }
 const table=makeTable('inspectionTable',[
  {data:null,orderable:false,searchable:false,render:(v,t,r,m)=>m.row+m.settings._iDisplayStart+1},
  {data:'name',render:(v,t,r)=>t!=='display'?v:('<div class="d-flex align-items-center gap-2">'+
    (r.photo&&/^uploads\/lubes\/[a-z0-9]{32}\.(jpg|png|webp)$/i.test(r.photo)?'<img alt="" class="rounded border" width="38" height="38" src="'+esc(r.photo)+'">':'<i data-lucide="package"></i>')+
    '<div><strong>'+esc(v)+'</strong><div class="small text-body-secondary">'+esc(r.sku)+'</div></div></div>')},
  {data:'system_quantity',render:(v,t)=>t==='display'?num(v):Number(v)},
  {data:null,orderable:false,searchable:false,render:(v,t,r)=>t==='display'?'<input class="form-control" type="text" data-validation="number" inputmode="decimal" min="0" max="999999999" step="0.001" data-count-ref="'+esc(r.ref)+'" aria-label="Physical stock of '+esc(r.name)+'" value="'+esc(draft.get(r.ref)??'')+'" placeholder="Enter count">':''},
  {data:null,orderable:false,searchable:false,render:(v,t,r)=>t==='display'?'<input class="form-control" readonly tabindex="-1" data-diff-ref="'+esc(r.ref)+'" value="'+(draft.has(r.ref)?num(Number(draft.get(r.ref))-Number(r.system_quantity)):'')+'" placeholder="—">':''},
  {data:null,orderable:false,searchable:false,render:(v,t,r)=>t==='display'?'<span data-status-ref="'+esc(r.ref)+'">'+(draft.has(r.ref)?'Counted':'Not Counted')+'</span>':''}
 ],[1,2],'Lubes Physical Stock Count',[]);
 const history=makeTable('inspectionHistory',[
  {data:null,orderable:false,render:(v,t,r,m)=>m.row+m.settings._iDisplayStart+1},
  {data:'inspection_date'},
  {data:'location_type',render:v=>Number(v)===2?'Bunk / Table':'Godown'},
  {data:'products_count'}, {data:'adjusted_count'},
  {data:'shortage',render:(v,t)=>t==='display'?num(v):Number(v)},
  {data:'excess',render:(v,t)=>t==='display'?num(v):Number(v)},
  {data:'inspector',render:v=>esc(v||'—')},
  {data:'id',orderable:false,searchable:false,render:v=>'<button type="button" class="btn btn-outline-primary btn-sm" data-inspection-id="'+Number(v)+'"><i data-lucide="eye"></i> Details</button>'}
 ],[1,2,3,4,5,6,7],'Lubes Physical Inspections',[[1,'desc']]);
 if(!table||!history){note('Unable to initialize DataTables.');return;}
 function renderTotals(){
   let shortage=0,excess=0;
   products.forEach(p=>{if(!draft.has(p.ref))return;let d=Number(draft.get(p.ref))-Number(p.system_quantity);if(d<0)shortage-=d;else excess+=d;});
   E('inspectionTotal').textContent=num(products.length);
   E('inspectionCounted').textContent=num(draft.size);
   E('inspectionShortage').textContent=num(shortage);
   E('inspectionExcess').textContent=num(excess);
   E('inspectionPending').textContent=draft.size?draft.size+' lubricant(s) counted; '+num(shortage)+' shortage, '+num(excess)+' excess':'No products counted yet';
   E('inspectionSettle').disabled=!allowed.includes(3)||draft.size===0;
 }
 function drawLine(ref){
   let row=products.find(p=>p.ref===ref);if(!row)return;
   document.querySelectorAll('[data-diff-ref]').forEach(el=>{if(el.dataset.diffRef===ref)el.value=draft.has(ref)?num(Number(draft.get(ref))-Number(row.system_quantity)):'';});
   document.querySelectorAll('[data-status-ref]').forEach(el=>{if(el.dataset.statusRef===ref)el.textContent=draft.has(ref)?'Counted':'Not Counted';});
 }
 E('inspectionTable').addEventListener('input',event=>{
   let input=event.target.closest('[data-count-ref]');if(!input)return;
   let raw=input.value.trim(),ref=input.dataset.countRef;
   if(raw===''){draft.delete(ref);input.setCustomValidity('');}
   else if(!/^\d+(?:\.\d{1,3})?$/.test(raw)||Number(raw)>999999999){input.setCustomValidity('Enter a non-negative quantity (maximum 3 decimals).');draft.delete(ref);}
   else{input.setCustomValidity('');draft.set(ref,raw);}
   drawLine(ref);renderTotals();
 });
 E('inspectionTable').addEventListener('change',event=>{let inp=event.target.closest('[data-count-ref]');if(inp)window.Validation?.checkNumbers?.(inp);});
 async function loadItems(){
   note('');let r=await App.api(API+'?view=items&location='+encodeURIComponent(E('inspectionLocation').value));
   products=r.data.items||[];allowed=(r.data.allowed_actions||[]).map(Number);
   draft.clear();snapshot=new Map(products.map(p=>[p.ref,p]));
   table.clear().rows.add(products).draw();
   if(table._appControls&&table._appControls.searchRow)table._appControls.searchRow.hidden=true;
   table.search(E('inspectionSearch').value).draw();
   let canEdit=allowed.includes(3)&&AppRuntime.workingDate()===AppRuntime.actualToday();
   document.querySelectorAll('[data-count-ref]').forEach(el=>el.disabled=!canEdit);
   renderTotals();icons();
   if(AppRuntime.workingDate()!==AppRuntime.actualToday()){canEdit=false;note('Historical working date: stock settlement is available only on Today. Historical reports remain available.');}
   else if(!canEdit)note('Your role has View access only. Stock settlement requires Update permission for this module.');
 }
 $('#inspectionTable').on('draw.dt',()=>{
   let canEdit=allowed.includes(3)&&AppRuntime.workingDate()===AppRuntime.actualToday();
   document.querySelectorAll('[data-count-ref]').forEach(el=>el.disabled=!canEdit);
   icons();
 });
 E('inspectionSearch').addEventListener('input',()=>table.search(E('inspectionSearch').value).draw());
 function askDiscard(next){
   if(!draft.size){next();return;}
   discardAction=next;discardModal.show();
 }
 E('lubeInspectionDiscardConfirm').addEventListener('click',()=>{
   const next=discardAction;discardAction=null;discardModal.hide();
   if(next)next();
 });
 E('lubeInspectionDiscardModal').addEventListener('hidden.bs.modal',()=>{discardAction=null;});
 E('inspectionLocation').addEventListener('change',()=>{
   const selected=E('inspectionLocation').value,previous=E('inspectionLocation').dataset.previous||'2';
   E('inspectionLocation').value=previous;
   askDiscard(()=>{
     E('inspectionLocation').value=selected;E('inspectionLocation').dataset.previous=selected;
     loadItems().catch(e=>fail(e,'Unable to load stock.'));
   });
 });
 E('inspectionLocation').dataset.previous='2';
 E('inspectionRefresh').addEventListener('click',()=>askDiscard(()=>loadItems().catch(e=>fail(e,'Unable to refresh stock.'))));
 function buildPayload(){
   const items=[];draft.forEach((actual,ref)=>{
     let p=snapshot.get(ref);if(p)items.push({ref,expected:Number(p.system_quantity).toFixed(3),actual:String(actual)});
   });
   return {operation:'settle',location:Number(E('inspectionLocation').value),inspection_date:E('inspectionDate').value,
     notes:E('inspectionNotes').value.trim(),request_token:currentToken,items};
 }
 E('inspectionSettle').addEventListener('click',()=>{
   if(!allowed.includes(3)||!draft.size||AppRuntime.workingDate()!==AppRuntime.actualToday())return;
   currentToken=newToken();payload=buildPayload();
   let s=0,x=0;
   const changed=payload.items.map(v=>{let p=snapshot.get(v.ref),delta=Number(v.actual)-Number(v.expected);if(delta<0)s-=delta;else x+=delta;
       return {name:p.name,expected:Number(v.expected),actual:Number(v.actual),delta};});
   E('lubeInspectionSummary').textContent='Location: '+(payload.location===2?'Bunk / Table':'Godown')+' · Counted: '+changed.length+' · Shortage: '+num(s)+' · Excess: '+num(x);
   E('lubeInspectionPreviewRows').innerHTML=changed.map(v=>'<tr><td>'+esc(v.name)+'</td><td>'+num(v.expected)+'</td><td>'+num(v.actual)+'</td><td>'+num(v.delta)+'</td></tr>').join('');
   confirmModal.show();icons();
 });
 E('lubeInspectionConfirmSave').addEventListener('click',async()=>{
   if(saving||!payload||AppRuntime.workingDate()!==AppRuntime.actualToday())return;
   saving=true;let btn=E('lubeInspectionConfirmSave');btn.disabled=true;
   try{
      let r=await App.api(API,{method:'POST',body:payload});
      confirmModal.hide();toast(r.message||'Stock inspection settled.');
      payload=null;currentToken='';E('inspectionNotes').value='';
      await loadItems();await loadHistory();
   } catch(e){fail(e,'Could not settle physical stock.');}
   finally{saving=false;btn.disabled=false;}
 });
 async function loadHistory(){
   let from=E('inspectionFrom').value,to=E('inspectionTo').value;
   if(!from||!to||from>to)throw Error('Enter a valid report date range.');
   let r=await App.api(API+'?view=history&'+new URLSearchParams({from,to}).toString());
   history.clear().rows.add(r.data.rows||[]).draw();
   AppDataTable.applyExportPermissions(history,(r.data.allowed_actions||[]).map(Number));icons();
 }
 E('inspectionHistoryForm').addEventListener('submit',async event=>{event.preventDefault();try{await loadHistory();}catch(e){fail(e,'Unable to load inspection history.');}});
 E('inspectionHistory').addEventListener('click',async event=>{
   let btn=event.target.closest('[data-inspection-id]');if(!btn)return;
   try{let r=await App.api(API+'?view=detail&id='+encodeURIComponent(btn.dataset.inspectionId));
     let h=r.data.header;E('lubeInspectionDetailMeta').textContent='Date: '+h.inspection_date+' · '+(Number(h.location_type)===2?'Bunk / Table':'Godown')+' · '+(h.inspector||'')+(h.notes?' · '+h.notes:'');
     E('lubeInspectionDetailRows').innerHTML=(r.data.lines||[]).map(v=>'<tr><td>'+esc(v.name)+'</td><td>'+num(v.system_quantity)+'</td><td>'+num(v.actual_quantity)+'</td><td>'+num(v.variance)+'</td></tr>').join('');
     detailsModal.show();icons();
   }catch(e){fail(e,'Unable to load inspection details.');}
 });
 Promise.all([loadItems(),loadHistory()]).catch(e=>fail(e,'Unable to load inspection records.'));
 icons();
});
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div>
<script>document.addEventListener('DOMContentLoaded',()=>{if(window.lucide)lucide.createIcons();});</script>
</body></html>
