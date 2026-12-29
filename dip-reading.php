<?php
/** Fuel Station ERP | Dip Reading / Tank Dip Status */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Tank Dip Status';
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="<?= web_h(app_theme_color()) ?>">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
</head><body><div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/datatable.js?v=20261229b"></script>
<div class="page-head dip-head">
  <div class="d-flex align-items-center gap-2"><span class="dip-page-icon"><i data-lucide="fuel"></i></span><h1>Tank Dip Status</h1><a href="bunk-tanks.php" class="btn btn-sm btn-outline-secondary" title="Tank Settings" aria-label="Tank Settings"><i data-lucide="settings"></i></a></div>
  <div class="buttons ms-auto justify-content-end">
    <button class="btn btn-outline-primary" type="button" id="dipOpenStockBook"><i data-lucide="book-open"></i> Stock Book</button>
    <button class="btn btn-success" type="button" id="dipOpenReadings" disabled><i data-lucide="clipboard-edit"></i> Enter Opening / Closing Dip Reading</button>
  </div>
</div>
<div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mb-3">
  <div class="buttons">
    <button class="btn btn-primary" type="button" id="dipOpenSummary"><i data-lucide="file-bar-chart"></i> Dip Summary Report</button>
    <button class="btn btn-outline-success" type="button" id="dipOpenReturn" disabled><i data-lucide="undo-2"></i> Return Testing Litres To Tank</button>
    <button class="btn btn-outline-warning" type="button" id="dipOpenReduce" disabled><i data-lucide="minus-circle"></i> Reduce From Tank</button>
  </div>
  <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end"><label class="form-label mb-0 fw-semibold text-nowrap" for="dipDate">DSR Date</label><input type="date" class="form-control" id="dipDate" style="max-width:175px"><button type="button" class="btn btn-success text-nowrap" id="dipOpenDay" hidden disabled><i data-lucide="calendar-check"></i> Open DSR Day</button></div>
</div>
<div class="alert alert-danger" id="dipError" hidden role="alert"></div>
<div class="alert alert-warning" id="dipWarnings" hidden role="status"></div>
<div class="text-center mb-3"><h2 class="dip-business-date" id="dipBusinessDate">—</h2><span class="text-secondary small" id="dipDayState">Loading...</span></div>
<div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 mb-4" id="dipTankCards"></div>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2"><h2 class="dip-section-title m-0">Dip Summary Status</h2><span class="text-secondary small" id="dipSummaryNote"></span></div>
<div class="row row-cols-1 row-cols-xl-2 g-3 mb-4" id="dipGroupReports"></div>
<?php require __DIR__.'/model/dip-reading-modals.php'; ?>
<script src="assets/js/appearance.js"></script>
<script>
(function(){'use strict';
 const E=id=>document.getElementById(id),API='api/dip-reading.php';
 const S={data:null,actions:[],busy:false,adjOp:'',saveToken:null,adjustToken:null,returnToken:null,worksheet:null,reportToken:null,historyTable:null,historyRows:[],historyBusy:false,historyRequest:0};
 const h=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const f=n=>n===null||n===undefined?'—':Number(n).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:3});
 const fmt=n=>n===null||n===undefined?'—':Number(n).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const icons=()=>{try{window.lucide?.createIcons()}catch(e){}};
 const show=id=>bootstrap.Modal.getOrCreateInstance(E(id)).show();
 const hide=id=>bootstrap.Modal.getOrCreateInstance(E(id)).hide();
 const allow=id=>S.actions.includes(id);
 const toast=(message,type='success')=>{if(typeof window.showToast==='function')showToast(message,{type,duration:5});};
 function fail(error){const msg=error?.message||String(error||'Unable to load tank data.');E('dipError').textContent=msg;E('dipError').hidden=false;toast(msg,'danger');}
 function resetError(){E('dipError').hidden=true;E('dipError').textContent='';}
 function token(){if(window.crypto?.randomUUID)return crypto.randomUUID();const a=new Uint8Array(20);crypto.getRandomValues(a);return [...a].map(v=>v.toString(16).padStart(2,'0')).join('');}
 function busy(on){S.busy=on;const open=Number(S.data?.day?.status)===1;
   const needsDay=Boolean(S.data)&&Number(S.data.day?.id)===0;
   E('dipOpenDay').hidden=!needsDay;
   E('dipOpenDay').disabled=on||!needsDay||!allow(11);
   E('dipOpenReadings').disabled=on||!allow(3)||!open;
   E('dipOpenReturn').disabled=on||!allow(11)||!open;
   E('dipOpenReduce').disabled=on||!allow(11)||!open;
   E('dipSaveReadings').disabled=on||!allow(3)||!open;
   E('dipAdjSave').disabled=on||!allow(11)||!open;
   E('dipReturnSave').disabled=on||!allow(11)||!open;
   E('dipOpenSummary').disabled=on||!S.data;E('dipOpenStockBook').disabled=on||!S.data;
   if(E('dipStockBookSave')) E('dipStockBookSave').disabled=on||!allow(3)||!open;
 }
 function dateWords(d){const dt=new Date(d+'T12:00:00');return Number.isFinite(dt.getTime())?dt.toLocaleDateString('en-IN',{day:'numeric',month:'short',year:'numeric'}):d;}
 function selectOptions(id,values,selected=''){E(id).innerHTML='<option value="">Select Staff</option>'+(values||[]).map(x=>'<option value="'+Number(x.id)+'">'+h(x.name)+'</option>').join('');E(id).value=selected;}
 function inputValue(v){return v===null||v===undefined?'':String(v);}
 function cards(){const rows=S.data?.tanks||[];
   E('dipTankCards').innerHTML=rows.map(r=>{
     const raw=r.display_stock,percentage=raw===null||!Number(r.capacity)?null:100*Number(raw)/Number(r.capacity);
     const fill=percentage===null?0:Math.min(100,Math.max(0,percentage));
     const color=percentage===null?'#64748b':percentage<10?'#dc2626':percentage<25?'#f59e0b':'#16a34a';
     const label=Number(r.capacity)<=0?'Capacity missing':raw===null?'Stock not established':(percentage<0?'Negative stock':percentage.toFixed(1)+'% full');
     const line=(name,value,style='')=>'<div class="dip-stock-line"><span>'+name+'</span><strong'+(style?' class="'+style+'"':'')+'>'+f(value)+'</strong></div>';
     return '<div class="col"><div class="card dip-tank-card h-100"><div class="card-header d-flex justify-content-between align-items-center"><h2>'+h(r.name)+'</h2><span class="badge text-bg-light">'+h(r.fuel_name)+'</span></div><div class="card-body">'+
     '<div class="dip-gauge-wrap"><div class="dip-gauge"><div class="dip-gauge-liquid" style="height:'+fill.toFixed(2)+'%;background:'+color+'"></div></div><div class="dip-gauge-caption" style="color:'+color+'">'+h(label)+'</div></div>'+
     line('Tank Capacity (L)',r.capacity)+line('Opening Stock (L)',r.opening)+line('Purchases (L)',r.purchases)+line('Meter Sale / Testing (L)',r.gross_meter)+line(r.measured?'Measured Closing (L)':'Calculated Stock (L)',r.display_stock,r.display_stock!==null&&r.display_stock<0?'text-danger':'')+
     (r.warning?'<div class="small text-warning-emphasis mt-2">'+h(r.warning)+'</div>':'')+
     '</div><div class="card-footer d-flex justify-content-between align-items-center"><span class="small '+(r.variation===null?'text-secondary':Math.abs(r.variation)<.0005?'text-success':'text-danger')+'">Variation: '+f(r.variation)+' L</span><button type="button" data-dip-var="'+Number(r.id)+'" class="btn btn-sm btn-outline-primary"><i data-lucide="chart-no-axes-column"></i> Details</button></div></div></div>';
   }).join('')||'<div class="col-12"><div class="alert alert-warning">No active tanks. Configure the tank master in Bunk Tanks first.</div></div>';
 }
 function row(label,value,color=''){return '<tr><td colspan="4" class="'+(color?'text-'+color:'')+'">'+h(label)+'</td><td class="text-end fw-semibold '+(color?'text-'+color:'')+'">'+f(value)+'</td></tr>';}
 function groups(){const rows=S.data?.groups||[],tanks=S.data?.tanks||[];
   E('dipGroupReports').innerHTML=rows.map((g,i)=>{
     const sub=tanks.filter(t=>Number(t.fuel_type_id)===Number(g.fuel_type_id));
     const sw=['#22b8cf','#65c700','#f59e0b','#7c3aed'][i%4];
     let table='<div class="table-scroll"><table class="table app-table dip-summary-table mb-0"><thead><tr><th>Tank Name</th><th class="text-end">Opening</th><th class="text-end">Purchase</th><th class="text-end">Closing</th><th class="text-end">Sales</th></tr></thead><tbody>';
     table+=sub.map(t=>'<tr><td><button type="button" class="btn btn-link btn-sm text-start p-0" data-dip-var="'+Number(t.id)+'">'+h(t.name)+' <i data-lucide="circle-arrow-right"></i></button></td><td class="text-end">'+f(t.opening)+'</td><td class="text-end">'+f(t.purchases)+'</td><td class="text-end">'+f(t.closing??t.expected_closing)+'</td><td class="text-end">'+f(t.gun_sales)+'</td></tr>').join('');
     table+='<tr class="fw-bold"><td>Total</td><td class="text-end">'+f(g.opening)+'</td><td class="text-end">'+f(g.purchases)+'</td><td class="text-end">'+f(g.closing)+'</td><td class="text-end">'+f(g.gun_sales)+'</td></tr>';
     table+=row('Total '+g.name+' Sales As Per Tank Dip',g.dip_sales,'danger');
     table+=row('Total '+g.name+' Sales From Closed Gun Shifts',g.gun_sales,'danger');
     table+=row('Total '+g.name+' Testing From All Guns',g.testing);
     table+=row('Total '+g.name+' Testing Returned To Tank',sub.reduce((s,t)=>s+Number(t.testing_return),0));
     table+=row('Total '+g.name+' Reduction From Tank',sub.reduce((s,t)=>s+Number(t.reduce),0));
     table+=row('Total '+g.name+' Variation',g.variation,g.variation===null?'secondary':Math.abs(g.variation)<.001?'success':'danger');
     table+='</tbody></table></div>';
     return '<div class="col"><div class="card h-100 table-card"><div class="dip-group-heading" style="background:'+sw+'">'+h(g.name)+'</div>'+table+(!g.complete?'<div class="card-footer small text-warning-emphasis">Record actual closing dips and finalize gun shifts to calculate variation.</div>':'')+'</div></div>';
   }).join('')||'<div class="col-12"><p class="text-secondary">No fuel types are linked to active tanks.</p></div>';
 }
 function variation(tank){
  const details=[['Opening Stock',tank.opening],['Purchases',tank.purchases],['Testing Returned To Tank',tank.testing_return],['Transfer / Manual Stock Net',tank.stock_net],['Expected Closing Stock',tank.expected_closing],['Measured Closing Dip',tank.closing],['Sales As Per Tank Dip',tank.dip_sales],['Sales From Closed Guns',tank.gun_sales],['Testing From All Guns',tank.testing],['Variation (L)',tank.variation],['Variation (%)',tank.variation_pct]];
  E('dipVariationTitle').textContent='Tank Variation — '+tank.name;
  E('dipVariationBody').innerHTML='<div class="table-scroll"><table class="table app-table"><thead><tr><th>Tank Name</th><th>Opening Stock</th><th>Purchase</th><th>Measured Closing Stock</th></tr></thead><tbody><tr><td>'+h(tank.name)+'</td><td>'+f(tank.opening)+'</td><td>'+f(tank.purchases)+'</td><td>'+f(tank.closing)+'</td></tr></tbody></table></div>'+
    '<table class="table app-table"><tbody>'+details.map(([name,value])=>'<tr><th>'+h(name)+'</th><td class="text-end">'+f(value)+'</td></tr>').join('')+'</tbody></table>'+
    '<h3 class="fs-6 fw-bold mt-3">Gun-wise Readings</h3><div class="table-scroll"><table class="table app-table"><thead><tr><th>Gun</th><th>Opening</th><th>Closing</th><th>Testing</th><th>Sold</th><th>Status</th></tr></thead><tbody>'+
    (tank.gun_rows||[]).map(r=>'<tr><td>'+h(r.gun_code)+'</td><td>'+f(r.opening)+'</td><td>'+f(r.closing)+'</td><td>'+f(r.testing)+'</td><td>'+f(r.sold)+'</td><td>'+(r.posted?'Closed':'Pending')+'</td></tr>').join('')+'</tbody></table></div>';
  show('dipVariationModal');
 }
 // Editable Stock Book is a *worksheet*: source sales / purchases / finalized meter readings
 // stay unchanged. Only measured opening / closing litres can be posted through save_readings.
 // Preview cells recompute instantly and are never mistaken for posted financial records.
 const dipRound=n=>Math.round((Number(n)+Number.EPSILON)*1000)/1000;
 const dipVal=v=>v===null||v===undefined||v===''?null:Number(v);
 const dipSame=(a,b)=>a==null&&b==null || a!=null&&b!=null&&Math.abs(Number(a)-Number(b))<0.0005;
 function newWorksheet(){
   S.worksheet={date:S.data.date,revision:S.data.revision,overrides:new Map(),tanks:(S.data.tanks||[]).map(t=>({
     ...t,gun_rows:(t.gun_rows||[]).map(g=>({...g,worksheet_sold:null}))
   }))};
   S.reportToken=token();
 }
 // All numeric Stock Book cells can be edited. Manually entered totals are local
 // overrides only; automatic results resume when a cell is cleared or Reset is used.
 function overrideKey(scope,id,field){return String(scope)+':'+String(id)+':'+String(field);}
 function reportValue(scope,id,field,calculated){
   const key=overrideKey(scope,id,field);
   return S.worksheet.overrides.has(key)?S.worksheet.overrides.get(key):calculated;
 }
 function worksheetGroups(){
   const map=new Map();
   for(const t of S.worksheet.tanks){
     const key=String(t.fuel_type_id);
     if(!map.has(key))map.set(key,{fuel_type_id:t.fuel_type_id,name:t.fuel_name,tanks:[],gun_sales:0,testing:0,dip_sales:0,complete:true});
     const g=map.get(key);g.tanks.push(t);g.gun_sales+=Number(t.gun_sales||0);g.testing+=Number(t.testing||0);
     if(t.dip_sales===null)g.complete=false;
     else g.dip_sales+=t.dip_sales;
   }
   return [...map.values()].map(g=>{
     const id=g.fuel_type_id;
     const computedTesting=dipRound(g.testing);
     g.gun_sales=reportValue('group',id,'gun_sales',dipRound(g.gun_sales));
     g.testing=reportValue('group',id,'testing',computedTesting);
     // A manually edited product testing subtotal also changes the preview dip sale.
     const computedDip=g.complete?dipRound(g.dip_sales-(Number(g.testing)-computedTesting)):null;
     g.dip_sales=reportValue('group',id,'dip_sales',computedDip);
     g.variation=reportValue('group',id,'variation',g.dip_sales===null?null:dipRound(g.dip_sales-g.gun_sales));
     return g;
   });
 }
 function recalcWorksheet(){
   if(!S.worksheet)return;
   for(const t of S.worksheet.tanks){
     let gross=0,testing=0,sales=0;
     for(const g of t.gun_rows){
       const op=dipVal(g.opening),cl=dipVal(g.closing),test=dipVal(g.testing);
       const valid=g.posted||g.worksheet_edited;
       const meter=op!==null&&cl!==null&&cl>=op?dipRound(cl-op):null;
       g.worksheet_gross=meter;
       const defaultSold=meter!==null&&test!==null&&test<=meter?dipRound(meter-test):null;
       const sold=g.worksheet_sold!==null?dipVal(g.worksheet_sold):defaultSold;
       g.worksheet_display_sold=sold;
       if(valid&&meter!==null&&test!==null&&sold!==null&&test>=0){gross+=meter;testing+=test;sales+=sold;}
     }
     t.gross_meter=reportValue('tank',t.id,'gross_meter',dipRound(gross));
     t.testing=reportValue('tank',t.id,'testing',dipRound(testing));
     t.gun_sales=reportValue('tank',t.id,'gun_sales',dipRound(sales));
     const opening=dipVal(t.opening),closing=dipVal(t.closing),purchases=dipVal(t.purchases),net=dipVal(t.stock_net);
     t.expected_closing=reportValue('tank',t.id,'expected_closing',opening===null?null:dipRound(opening+(purchases||0)+(net||0)-t.gross_meter));
     t.dip_sales=reportValue('tank',t.id,'dip_sales',opening===null||closing===null?null:dipRound(opening+(purchases||0)+(net||0)-closing-t.testing));
     t.variation=reportValue('tank',t.id,'variation',t.dip_sales===null||Number(t.pending_guns)>0?null:dipRound(t.dip_sales-t.gun_sales));
     t.variation_pct=t.variation===null||!t.gun_sales?null:dipRound(100*t.variation/t.gun_sales);
   }
 }
 function wInput(value,field,id,gunId=null,options={}){
   const v=dipVal(value),name=options.name||field.replaceAll('_',' ');
   const scope=options.scope||(gunId===null?'tank':'gun');
   const attrs=' data-dip-w-scope="'+h(scope)+'" data-dip-w-id="'+h(String(id))+'"'+
     (gunId===null?'':' data-dip-w-gun="'+Number(gunId)+'"');
   const min=options.signed?'':' min="0"';
   const max=options.max&&Number(options.max)>0?' max="'+Number(options.max)+'"':'';
   const override=(scope==='tank'||scope==='group'||scope==='grand')&&S.worksheet.overrides.has(overrideKey(scope,id,field));
   const title=override?' title="Manually overridden for this report. Clear the field to restore automatic calculation."':'';
   return '<input aria-label="'+h(name)+'" class="form-control form-control-sm text-end w-100'+(override?' border-warning':'')+'" style="min-width:92px;max-width:180px" type="text" inputmode="decimal" data-validation="number" step="0.001"'+attrs+' data-dip-w-field="'+h(field)+'" value="'+(v===null?'':h(String(v)))+'"'+min+max+title+'>';
 }
 function calcInput(value,scope,id,field,name,options={}){
   return wInput(value,field,id,null,{...options,scope,name});
 }
 function worksheetGunTable(group){
   const rows=group.tanks.flatMap(t=>t.gun_rows.map(g=>({t,g})));
   if(!rows.length)return '<p class="small text-secondary mb-2">No gun readings for '+h(group.name)+'.</p>';
   return '<h3 class="dip-section-title mt-3 mb-2">'+h(group.name)+' – Gun Readings</h3><div class="table-scroll"><table class="table app-table align-middle"><thead><tr><th>Gun Name</th><th>Opening Reading</th><th>Closing Reading</th><th>Testing Litres</th><th>Litres Sold</th><th>Status</th></tr></thead><tbody>'+
     rows.map(({t,g})=>'<tr><td>'+h(g.gun_code)+' <small class="d-block text-secondary">'+h(t.name)+'</small></td><td>'+wInput(g.opening,'opening',t.id,g.assignment_id,{name:'Gun opening reading'})+'</td><td>'+wInput(g.closing,'closing',t.id,g.assignment_id,{name:'Gun closing reading'})+'</td><td>'+wInput(g.testing,'testing',t.id,g.assignment_id,{name:'Testing litres'})+'</td><td>'+wInput(g.worksheet_display_sold,'sold',t.id,g.assignment_id,{name:'Litres sold'})+'</td><td><span class="badge '+(g.posted?'text-bg-success':'text-bg-warning')+'">'+(g.posted?'Finalized':'Not finalized')+'</span></td></tr>').join('')+
     '<tr class="fw-semibold"><td>Total '+h(group.name)+'</td><td colspan="2"></td><td>'+calcInput(group.testing,'group',group.fuel_type_id,'testing','Total testing')+'</td><td>'+calcInput(group.gun_sales,'group',group.fuel_type_id,'gun_sales','Total litres sold')+'</td><td></td></tr></tbody></table></div>';
 }
 function worksheetSaleTable(groups){
   return '<div class="table-scroll"><table class="table app-table align-middle"><thead><tr><th>SL No</th><th>Product</th><th>Litres Sold</th><th>Testing Litres</th></tr></thead><tbody>'+groups.map((g,i)=>'<tr><td>'+(i+1)+'</td><td>'+h(g.name)+'</td><td>'+calcInput(g.gun_sales,'group',g.fuel_type_id,'gun_sales','Total '+g.name+' sales')+'</td><td>'+calcInput(g.testing,'group',g.fuel_type_id,'testing','Total '+g.name+' testing')+'</td></tr>').join('')+
   '<tr class="fw-semibold"><td colspan="2">Grand Total</td><td>'+calcInput(reportValue('grand','all','gun_sales',dipRound(groups.reduce((a,g)=>a+Number(g.gun_sales||0),0))),'grand','all','gun_sales','Grand total litres sold')+'</td><td>'+calcInput(reportValue('grand','all','testing',dipRound(groups.reduce((a,g)=>a+Number(g.testing||0),0))),'grand','all','testing','Grand total testing')+'</td></tr></tbody></table></div>';
 }
 function worksheetStockTable(tanks,kind){
   const dip=kind==='dip';
   return '<div class="table-scroll"><table class="table app-table align-middle"><thead><tr><th>SL No</th><th>Tank Name</th>'+(dip?'<th>Measured Dip</th>':'')+'<th>Opening Stock</th><th>Purchase</th><th>Sale / Testing</th><th>Closing Stock</th></tr></thead><tbody>'+tanks.map((t,i)=>'<tr><td>'+(i+1)+'</td><td>'+h(t.name)+'</td>'+
     (dip?'<td>'+wInput(t.closing,'closing',t.id,null,{max:t.capacity,name:'Measured closing dip litres'})+'</td>':'')+
     '<td>'+wInput(t.opening,'opening',t.id,null,{max:t.capacity,name:'Opening tank stock litres'})+'</td><td>'+wInput(t.purchases,'purchases',t.id,null,{name:'Purchase litres (report preview only)'})+'</td><td>'+calcInput(t.gross_meter,'tank',t.id,'gross_meter','Total meter sale and testing')+'</td><td>'+(dip?wInput(t.closing,'closing',t.id,null,{max:t.capacity,name:'Measured closing stock'}):calcInput(t.expected_closing,'tank',t.id,'expected_closing','Calculated closing stock',{signed:true}))+'</td></tr>').join('')+'</tbody></table></div>';
 }
 function worksheetVariationTables(groups){
   const tanks=S.worksheet.tanks;
   const tankRows=tanks.map((t,i)=>'<tr><td>'+(i+1)+'</td><td>'+h(t.name)+'</td><td>'+calcInput(t.dip_sales,'tank',t.id,'dip_sales','Dip sales',{signed:true})+'</td><td>'+calcInput(t.gun_sales,'tank',t.id,'gun_sales','Gun sales')+'</td><td>'+calcInput(t.variation,'tank',t.id,'variation','Tank variation',{signed:true})+'</td></tr>').join('');
   const groupRows=groups.map((g,i)=>'<tr><td>'+(i+1)+'</td><td>'+h(g.name)+'</td><td>'+calcInput(g.dip_sales,'group',g.fuel_type_id,'dip_sales','Product dip sales',{signed:true})+'</td><td>'+calcInput(g.gun_sales,'group',g.fuel_type_id,'gun_sales','Product gun sales')+'</td><td>'+calcInput(g.variation,'group',g.fuel_type_id,'variation','Product variation',{signed:true})+'</td></tr>').join('');
   const heading='<thead><tr><th>SL No</th><th>Name</th><th>Dip Sale</th><th>Gun Sale</th><th>Variation</th></tr></thead>';
   return '<div class="row row-cols-1 row-cols-lg-2 g-3 mt-3"><div class="col"><h3 class="fs-5 fw-semibold text-center">Tank Wise Variation</h3><div class="table-scroll"><table class="table app-table align-middle">'+heading+'<tbody>'+tankRows+'</tbody></table></div></div><div class="col"><h3 class="fs-5 fw-semibold text-center">Product Wise Variation</h3><div class="table-scroll"><table class="table app-table align-middle">'+heading+'<tbody>'+groupRows+'</tbody></table></div></div></div>';
 }
 // Refresh derived worksheet cells without replacing the table or moving keyboard focus.
 // All original inputs/overrides remain editable, but only dip opening/closing
 // measurements can be saved: posted gun, purchase and stock transactions never change here.
 function worksheetLiveUpdate(active=null){
   if(!S.worksheet)return;
   recalcWorksheet();
   const groups=worksheetGroups(),groupById=new Map(groups.map(g=>[String(g.fuel_type_id),g]));
   const tanks=new Map(S.worksheet.tanks.map(t=>[String(t.id),t]));
   const grand={gun_sales:reportValue('grand','all','gun_sales',dipRound(groups.reduce((n,g)=>n+Number(g.gun_sales||0),0))),
     testing:reportValue('grand','all','testing',dipRound(groups.reduce((n,g)=>n+Number(g.testing||0),0)))};
   for(const el of E('dipStockBookBody').querySelectorAll('input[data-dip-w-field]')){
     const scope=el.dataset.dipWScope||'tank',field=el.dataset.dipWField,id=el.dataset.dipWId;
     let value=null;
     if(scope==='gun'){
       const g=tanks.get(id)?.gun_rows.find(x=>Number(x.assignment_id)===Number(el.dataset.dipWGun));
       value=field==='sold'?g?.worksheet_display_sold:g?.[field];
     }else if(scope==='tank')value=tanks.get(id)?.[field];
     else if(scope==='group')value=groupById.get(id)?.[field];
     else if(scope==='grand')value=grand[field];
     if(el!==active)el.value=value===null||value===undefined?'':String(value);
     const overridden=scope!=='gun'&&S.worksheet.overrides.has(overrideKey(scope,id,field));
     el.classList.toggle('border-warning',overridden);
     if(overridden)el.title='Manual worksheet preview override. Clear this field to return to automatic calculation.';
     else el.removeAttribute('title');
   }
   const node=E('dipStockLiveTotals');
   if(node){
     const sum=field=>S.worksheet.tanks.every(t=>t[field]!==null&&t[field]!==undefined)?dipRound(S.worksheet.tanks.reduce((n,t)=>n+Number(t[field]),0)):null;
     const parts=[['Purchases',sum('purchases')],['Gross meter',sum('gross_meter')],['Testing',sum('testing')],
       ['Gun sales',sum('gun_sales')],['Calculated closing',sum('expected_closing')],
       ['Measured closing',sum('closing')],['Dip sales',sum('dip_sales')],['Variation',sum('variation')]];
     node.innerHTML=parts.map(([name,value])=>'<span class="badge text-bg-light border me-2 mb-2 p-2">'+h(name)+': <strong>'+f(value)+' L</strong></span>').join('');
   }
 }
 // Immediate worksheet input handling. Incomplete values stay in the focused field
 // until the user finishes; never coerce an invalid entry to zero.
 function worksheetTyping(event){
   const el=event.target.closest('input[data-dip-w-field]');
   if(!el||!S.worksheet)return;
   const scope=el.dataset.dipWScope||'tank',field=el.dataset.dipWField,id=el.dataset.dipWId;
   const tank=(scope==='tank'||scope==='gun')?S.worksheet.tanks.find(t=>Number(t.id)===Number(id)):null;
   if((scope==='tank'||scope==='gun')&&!tank)return;
   const raw=el.value.trim(),validRaw=raw===''||/^-?(?:0|[1-9]\d{0,9})(?:\.\d{1,3})?$/.test(raw);
   const value=raw===''?null:Number(raw);
   const valid=validRaw&&(value===null||(Number.isFinite(value)&&Math.abs(value)<=1e9&&
     (value>=0||!el.hasAttribute('min'))&&(!el.hasAttribute('max')||value<=Number(el.max))));
   el.classList.toggle('is-invalid',!valid);
   el.setAttribute('aria-invalid',valid?'false':'true');
   if(!valid)return;
   if(scope==='gun'){
     const gun=tank.gun_rows.find(g=>Number(g.assignment_id)===Number(el.dataset.dipWGun));
     if(!gun)return;
     if(field==='sold')gun.worksheet_sold=value;
     else{gun[field]=value;gun.worksheet_edited=true;gun.worksheet_sold=null;}
   }else if(scope==='tank'&&['opening','closing','purchases'].includes(field))tank[field]=value;
   else{
     const key=overrideKey(scope,id,field);
     if(value===null)S.worksheet.overrides.delete(key);else S.worksheet.overrides.set(key,value);
   }
   worksheetLiveUpdate(el);
 }
 function renderWorksheet(){
   if(!S.worksheet)return;
   recalcWorksheet();
   const tanks=S.worksheet.tanks,groups=worksheetGroups();
   E('dipStockBookBody').innerHTML='<div class="alert alert-info small" role="note"><strong>Live automatic calculations:</strong> Meter sale = closing totaliser − opening totaliser − testing. Calculated stock = opening + purchases + stock movements − gross meter. Dip sales and variation update while typing. <strong>All worksheet numbers remain editable for preview.</strong> Yellow outlines mark manual calculated-field overrides; clear to restore automatic values. Only actual opening and measured closing dip readings are posted on Save.</div>'+ 
     '<div id="dipStockLiveTotals" class="mb-2" aria-live="polite"></div>'+
     groups.map(worksheetGunTable).join('')+
     '<h3 class="dip-section-title mt-4 mb-2">Total Sale</h3>'+worksheetSaleTable(groups)+
     '<h3 class="dip-section-title mt-4 mb-2">Stock As Per Sale</h3>'+worksheetStockTable(tanks,'sale')+
     '<h3 class="dip-section-title mt-4 mb-2">Stock As Per Dip</h3>'+worksheetStockTable(tanks,'dip')+
     worksheetVariationTables(groups)+
     ((S.data?.unmapped_guns||[]).length?'<p class="alert alert-warning mt-3">'+S.data.unmapped_guns.length+' unmapped gun assignment(s) are excluded from reconciliation until corrected in the gun mapping master.</p>':'');
   worksheetLiveUpdate();
 }
 function stockBook(){
   if(!S.data)return;
   newWorksheet();
   E('dipStockBookTitle').textContent='Stock Book — Editable Worksheet — '+dateWords(S.data.date);
   selectOptions('dipStockBookStaff',S.data.staff);
   E('dipStockBookStaffWrap').hidden=!allow(3)||Number(S.data.day?.status)!==1;
   E('dipStockBookSave').hidden=!allow(3)||Number(S.data.day?.status)!==1;
   E('dipStockBookSave').disabled=!allow(3)||Number(S.data.day?.status)!==1;
   renderWorksheet();
   show('dipStockBookModal');
 }
 function worksheetChange(event){
   const input=event.target.closest('input[data-dip-w-field]');
   if(!input||!S.worksheet)return;
   const scope=input.dataset.dipWScope||'tank', id=input.dataset.dipWId;
   const field=input.dataset.dipWField;
   const tank=(scope==='tank'||scope==='gun')?S.worksheet.tanks.find(t=>Number(t.id)===Number(id)):null;
   if((scope==='tank'||scope==='gun')&&!tank)return;
   let value=null;
   if(input.value.trim()!==''){
     if(!/^-?(?:0|[1-9]\d{0,9})(?:\.\d{1,3})?$/.test(input.value.trim())){
       toast('Enter a valid number with at most 3 decimal places.','danger');renderWorksheet();return;
     }
     value=Number(input.value);
     if(!Number.isFinite(value)||Math.abs(value)>1e9||(value<0&&input.hasAttribute('min'))){
       toast('Quantity is outside the permitted range.','danger');renderWorksheet();return;
     }
     if(scope==='tank'&&(field==='opening'||field==='closing')&&Number(tank.capacity)>0&&value>Number(tank.capacity)){
       toast(h(tank.name)+' measurement exceeds tank capacity.','danger');renderWorksheet();return;
     }
   }
   if(scope==='gun'){
     const gun=tank.gun_rows.find(g=>Number(g.assignment_id)===Number(input.dataset.dipWGun));if(!gun)return;
     if(field==='sold')gun.worksheet_sold=value;
     else {gun[field]=value;gun.worksheet_edited=true;gun.worksheet_sold=null;}
   }else if(scope==='tank'&&['opening','closing','purchases'].includes(field)){
     tank[field]=value;
   }else if(['tank','group','grand'].includes(scope)){
     const key=overrideKey(scope,id,field);
     if(value===null)S.worksheet.overrides.delete(key);
     else S.worksheet.overrides.set(key,value);
   }else return;
   renderWorksheet();
 }
 async function saveWorksheetDipReadings(){
   if(!S.worksheet)return;
   const invalid=E('dipStockBookBody').querySelector('input[data-dip-w-field].is-invalid');
   if(invalid){toast('Correct the invalid Stock Book input before saving.','danger');invalid.focus();return;}
   const source=new Map((S.data.tanks||[]).map(t=>[Number(t.id),t]));
   const items=S.worksheet.tanks.map(t=>{
     const before=source.get(Number(t.id));if(!before)return null;
     const item={tank_id:Number(t.id),opening:'',closing:''};
     if(!dipSame(t.opening,before.opening)&&t.opening!==null)item.opening=String(t.opening);
     if(!dipSame(t.closing,before.closing)&&t.closing!==null)item.closing=String(t.closing);
     return item.opening!==''||item.closing!==''?item:null;
   }).filter(Boolean);
   if(!items.length){toast('No opening or closing dip changes to save. Other worksheet edits are preview-only.','warning');return;}
   const staff=Number(E('dipStockBookStaff').value);
   if(!Number.isInteger(staff)||staff<1){toast('Select staff to save the measured dip readings.','danger');E('dipStockBookStaff').focus();return;}
   const payload={operation:'save_readings',date:S.data.date,staff_id:staff,request_token:S.reportToken,revision:S.data.revision,items};
   busy(true);
   try{
     const result=await App.api(API,{method:'POST',body:payload});
     toast(result.message||'Dip readings saved.');
     await load();
     // Refresh from authoritative records; intentionally discards other preview-only edits.
     if(S.data){newWorksheet();renderWorksheet();selectOptions('dipStockBookStaff',S.data.staff,String(staff));}
   }catch(error){fail(error);}
   finally{busy(false);}
 }
 function worksheetCsv(){
   if(!S.worksheet)return;
   recalcWorksheet();
   const groups=worksheetGroups();
   const rows=[
     ['Stock Book — Worksheet Preview (litres)'],
     ['DSR Date','Tank','Fuel','Opening (L)','Purchases (L)','Stock Adjustments (L)','Measured Closing (L)','Gross Meter (L)','Testing (L)','Gun Sales (L)','Calculated Closing (L)','Dip Sales (L)','Variation (L)'],
     ...S.worksheet.tanks.map(t=>[S.worksheet.date,t.name,t.fuel_name,t.opening,t.purchases,t.stock_net,t.closing,t.gross_meter,t.testing,t.gun_sales,t.expected_closing,t.dip_sales,t.variation]),
     [],['Gun Readings — Worksheet Preview (litres)'],
     ['Tank','Gun','Opening Reading','Closing Reading','Testing','Litres Sold','Finalized'],
     ...S.worksheet.tanks.flatMap(t=>t.gun_rows.map(g=>[t.name,g.gun_code,g.opening,g.closing,g.testing,g.worksheet_display_sold,g.posted?'Yes':'No'])),
     [],['Product Totals — Worksheet Preview (litres)'],
     ['Product','Total Gun Sales','Testing','Dip Sales','Variation'],
     ...groups.map(g=>[g.name,g.gun_sales,g.testing,g.dip_sales,g.variation]),
     ['Grand Total',reportValue('grand','all','gun_sales',dipRound(groups.reduce((n,g)=>n+Number(g.gun_sales||0),0))),reportValue('grand','all','testing',dipRound(groups.reduce((n,g)=>n+Number(g.testing||0),0)))],
     [],['Manual Report Overrides (preview only)'],['Scope / ID / Field','Entered Value'],
     ...[...S.worksheet.overrides.entries()].map(([k,v])=>[k,v])
   ];
   const safe=v=>{const s=v===null||v===undefined?'':String(v);return '"'+(/^\s*[=+@\-\t\r]/.test(s)?"'"+s:s).replaceAll('"','""')+'"';};
   const blob=new Blob(['\ufeff'+rows.map(r=>r.map(safe).join(',')).join('\r\n')],{type:'text/csv;charset=utf-8;'});
   const url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='stock-book-worksheet-'+S.worksheet.date+'.csv';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1200);
 }
 // The historical Dip Summary is separate from the editable Stock Book worksheet.
 // It loads recorded days through the branch-scoped Dip Reading API; the table is read-only.
 function dipHistoryParams(){
   const from=E('dipHistoryFrom').value,to=E('dipHistoryTo').value;
   if(!from||!to||from>to)throw Error('Choose a valid Start Date and End Date.');
   const days=Math.round((Date.parse(to+'T12:00:00')-Date.parse(from+'T12:00:00'))/86400000);
   if(days>61)throw Error('Select a date range of 62 days or fewer.');
   return new URLSearchParams({from,to,fuel_id:E('dipHistoryFuel').value||'0',tank_id:E('dipHistoryTank').value||'0'});
 }
 function dipHistoryTankOptions(){
   const fuel=Number(E('dipHistoryFuel').value||0),previous=E('dipHistoryTank').value;
   const tanks=(S.data?.tanks||[]).filter(t=>!fuel||Number(t.fuel_type_id)===fuel);
   E('dipHistoryTank').innerHTML='<option value="0">All Tanks</option>'+tanks.map(t=>'<option value="'+Number(t.id)+'">'+h(t.name)+'</option>').join('');
   E('dipHistoryTank').value=tanks.some(t=>String(t.id)===previous)?previous:'0';
 }
 function dipHistoryInit(){
   if(S.historyTable)return true;
   if(!window.AppDataTable?.ensureAvailable?.()){
     E('dipHistoryError').textContent='DataTables could not be loaded. Check your network or shared library.';
     E('dipHistoryError').hidden=false;return false;
   }
   S.historyTable=AppDataTable.init('#dipHistoryTable',{
     // Rows are fetched through App.api() and loaded with rows.add().
     // Override AppDataTable's server-side default (which expects an Ajax source).
     serverSide:false,searching:true,appSearch:true,searchDelay:250,autoWidth:false,pageLength:25,
     appPageLengths:[10,25,50,100],order:[[1,'asc']],data:[],
     columns:[
       {data:null,orderable:false,searchable:false,render:(_v,_type,_row,meta)=>meta.row+1},
       {data:'date',render:(v,type)=>{
         if(type==='display')return h(dateWords(v));
         if(type==='filter'){
           const parts=String(v||'').split('-');
           const local=parts.length===3?parts[2]+'-'+parts[1]+'-'+parts[0]:'';
           const slash=local.replaceAll('-','/');
           return [v,dateWords(v),local,slash].join(' ');
         }
         return v;
       }},
       {data:'staff_name',defaultContent:'—',render:(v,type)=>type==='display'?h(v||'—'):(v||'')},
       {data:'tank_name',render:(v,type)=>type==='display'?h(v):v},
       ...['opening','purchases','closing','dip_sales','gun_sales','testing'].map(key=>({data:key,className:'text-end',render:(v,type)=>{
         if(type==='display')return f(v);
         if(v===null||v===undefined)return '';
         if(type==='filter')return String(v)+' '+f(v);
         return Number(v);
       }})),
       {data:'variation',className:'text-end',render:(v,type)=>type==='display'?(v===null||v===undefined?'<span class="text-secondary">—</span>':'<strong class="'+(Number(v)<-0.0005?'text-danger':Number(v)>0.0005?'text-success':'text-secondary')+'">'+f(v)+'</strong>'):(v===null||v===undefined?'':type==='filter'?String(v)+' '+f(v):Number(v))},
       {data:'carry_forward',className:'text-end',render:(v,type)=>type==='display'?(v===null||v===undefined?'<span class="text-secondary">—</span>':'<strong class="'+(Number(v)<-0.0005?'text-danger':Number(v)>0.0005?'text-success':'text-secondary')+'">'+f(v)+'</strong>'):(v===null||v===undefined?'':type==='filter'?String(v)+' '+f(v):Number(v))}
     ],language:{emptyTable:'No recorded dip data found for the selected filters.'}
   });
   // Reuse the ONE AppDataTable search input. The shared component renders
   // it in a separate row by default; position it beside Show entries for this
   // report instead. Its existing debounced .search().draw() listener is kept.
   const controls=S.historyTable?._appControls;
   if(controls?.searchRow&&controls.searchInput&&controls.toolbar){
     const row=controls.searchRow,input=controls.searchInput;
     const label=input.closest('label');
     row.className='d-flex align-items-center gap-2 ms-auto';
     row.style.flex='0 1 300px';
     row.style.minWidth='175px';
     row.style.maxWidth='100%';
     if(label){
       label.className='d-flex align-items-center gap-2 mb-0 w-100';
       const caption=label.querySelector('.app-table-search-caption');
       if(caption){caption.textContent='Search';caption.className='fw-semibold text-body-secondary text-nowrap';}
     }
     input.className='form-control form-control-sm';
     input.style.width='100%';
     input.style.minWidth='0';
     input.placeholder='Date, staff, tank, amount...';
     input.setAttribute('aria-label','Search the Dip Summary Report');
     controls.toolbar.style.setProperty('flex-wrap','wrap','important');
     controls.toolbar.appendChild(row);
   }
   window.jQuery('#dipHistoryTable').on('draw.dt',()=>{
     const info=S.historyTable.page.info();
     S.historyTable.column(0,{page:'current'}).nodes().each((cell,i)=>{cell.textContent=String(info.start+i+1);});
   });
   return true;
 }
 async function dipHistoryLoad(){
   const error=E('dipHistoryError');error.hidden=true;error.textContent='';
   let params;try{params=dipHistoryParams();}catch(ex){error.textContent=ex.message;error.hidden=false;return;}
   const seq=++S.historyRequest;S.historyBusy=true;E('dipHistoryRun').disabled=true;E('dipSummaryCsv').disabled=true;
   E('dipHistoryState').textContent='Loading the recorded dip history…';
   try{
     const response=await App.api(API+'?view=history&'+params.toString());
     if(seq!==S.historyRequest)return;
     const payload=response.data||{};
     S.historyRows=Array.isArray(payload.rows)?payload.rows:[];
     if(dipHistoryInit()){
       S.historyTable.clear().rows.add(S.historyRows).draw();
       S.historyTable.columns.adjust();
     }
     const missing=S.historyRows.filter(r=>r.variation===null||r.variation===undefined).length;
     E('dipHistoryState').textContent=S.historyRows.length+' tank/day records'+(missing?' · '+missing+' incomplete':'');
     E('dipHistoryWarnings').hidden=!(payload.warnings||[]).length;
     E('dipHistoryWarnings').textContent=(payload.warnings||[]).join(' ');
   }catch(ex){if(seq!==S.historyRequest)return;error.textContent=ex.message||'Unable to load Dip Summary Report.';error.hidden=false;S.historyRows=[];if(S.historyTable)S.historyTable.clear().draw();E('dipHistoryState').textContent='Report unavailable';}
   finally{if(seq===S.historyRequest){S.historyBusy=false;E('dipHistoryRun').disabled=false;E('dipSummaryCsv').disabled=false;}}
 }
 function report(){
   if(!S.data)return;
   const chosen=S.data.date,from=chosen.slice(0,7)+'-01';
   E('dipHistoryFrom').value=from;
   E('dipHistoryTo').value=chosen;
   const types=[...new Map((S.data.tanks||[]).map(t=>[String(t.fuel_type_id),{id:Number(t.fuel_type_id),name:String(t.fuel_name)}])).values()];
   E('dipHistoryFuel').innerHTML='<option value="0">All Fuel Types</option>'+types.map(t=>'<option value="'+t.id+'">'+h(t.name)+'</option>').join('');
   E('dipHistoryFuel').value='0';dipHistoryTankOptions();
   E('dipHistoryError').hidden=true;
   E('dipHistoryWarnings').hidden=true;
   E('dipHistoryState').textContent='';
   show('dipSummaryModal');
   dipHistoryLoad();
 }
 async function dipHistoryCsv(){
   try{const params=dipHistoryParams();
     const blob=await App.api(API+'?view=history_csv&'+params.toString(),{responseType:'blob'});
     const u=URL.createObjectURL(blob),a=document.createElement('a');a.href=u;
     a.download='dip-summary-'+E('dipHistoryFrom').value+'-to-'+E('dipHistoryTo').value+'.csv';document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(u),1500);
   }catch(ex){E('dipHistoryError').textContent=ex.message||'Unable to download report.';E('dipHistoryError').hidden=false;}
 }
 function dipHistoryPrint(){
   if(!S.historyTable||!S.historyRows.length){toast('Load a report before printing.','warning');return;}
   // Show every filtered row during print rather than just the current DataTable page.
   const old=S.historyTable.page.len();S.historyTable.page.len(-1).draw();
   const restore=()=>{S.historyTable.page.len(old).draw(false);window.removeEventListener('afterprint',restore);};
   window.addEventListener('afterprint',restore);
   printReport('dipSummaryModal');
 }
 function reading(){
   const tanks=S.data.tanks||[];
   E('dipReadingModalTitle').textContent='Enter Opening / Closing Dip Reading — '+dateWords(S.data.date);
   E('dipEntryRows').innerHTML=tanks.map((r,i)=>'<tr data-tank="'+Number(r.id)+'"><td>'+(i+1)+'</td><td><strong>'+h(r.name)+'</strong></td><td class="text-end">'+f(r.capacity)+'</td><td>'+h(r.fuel_name)+'</td>'+ 
      '<td><input type="text" data-validation="number" inputmode="decimal" step="0.001" min="0" max="'+Number(r.capacity)+'" style="min-width:115px" class="form-control form-control-sm text-end dip-open-input" placeholder="'+(r.opening===null?'Required':String(r.opening))+'" value="'+inputValue(r.saved_opening)+'" aria-label="Opening litres for '+h(r.name)+'"><small class="text-secondary">'+(r.saved_opening===null&&r.opening!==null?'Auto carry: '+f(r.opening)+' L':'')+'</small></td>'+ 
      '<td class="text-end">'+f(r.purchases)+'</td><td class="text-end">'+f(r.gross_meter)+' <small class="d-block text-secondary">Testing: '+f(r.testing)+'</small></td>'+ 
      '<td class="text-end fw-semibold" data-dip-entry="expected">'+f(r.expected_closing)+'</td>'+ 
      '<td><input type="text" data-validation="number" inputmode="decimal" step="0.001" min="0" max="'+Number(r.capacity)+'" style="min-width:120px" class="form-control form-control-sm text-end dip-close-input" placeholder="Actual measured" value="'+inputValue(r.closing)+'" aria-label="Measured closing litres for '+h(r.name)+'"></td>'+ 
      '<td class="text-end" data-dip-entry="sales">'+f(r.dip_sales)+'</td><td class="text-end" data-dip-entry="variation">'+f(r.variation)+'</td></tr>').join('');
   selectOptions('dipReadingStaff',S.data.staff);S.saveToken=token();dipEntryPreview();show('dipReadingModal');
 }
 // The figures below are only previews. Calculated closing must never be
 // copied into the measured closing field or silently saved as a physical dip.
 function dipEntryPreview(){
   if(!S.data)return;
   const byId=new Map((S.data.tanks||[]).map(r=>[Number(r.id),r]));
   const totals={purchases:0,gross:0,testing:0,dipSales:0,variance:0,expected:0},known={dipSales:true,variance:true,expected:true};
   let missing=0,invalid=0,pending=0;
   for(const tr of E('dipEntryRows').querySelectorAll('tr[data-tank]')){
     const tank=byId.get(Number(tr.dataset.tank));if(!tank)continue;
     const opInput=tr.querySelector('.dip-open-input'),closeInput=tr.querySelector('.dip-close-input');
     const check=el=>{
       const raw=el.value.trim(),valid=raw===''||(/^(?:0|[1-9]\d{0,9})(?:\.\d{1,3})?$/.test(raw)&&Number(raw)>=0&&Number(raw)<=Number(tank.capacity));
       el.classList.toggle('is-invalid',!valid);el.setAttribute('aria-invalid',valid?'false':'true');
       if(!valid)invalid++;return valid;
     };
     const okOpening=check(opInput),okClosing=check(closeInput);
     const opening=okOpening&&opInput.value.trim()!==''?Number(opInput.value):dipVal(tank.opening);
     const closing=okClosing&&closeInput.value.trim()!==''?Number(closeInput.value):dipVal(tank.closing);
     const purchases=Number(tank.purchases||0),net=Number(tank.stock_net||0),gross=Number(tank.gross_meter||0),testing=Number(tank.testing||0);
     const expected=okOpening&&opening!==null?dipRound(opening+purchases+net-gross):null;
     const dipSales=okOpening&&okClosing&&opening!==null&&closing!==null?dipRound(opening+purchases+net-closing-testing):null;
     const isPending=Number(tank.pending_guns||0)>0||(S.data.unmapped_guns||[]).some(g=>Number(g.fuel_type_id)===Number(tank.fuel_type_id));
     const variance=dipSales!==null&&!isPending?dipRound(dipSales-Number(tank.gun_sales||0)):null;
     tr.querySelector('[data-dip-entry="expected"]').textContent=f(expected);
     tr.querySelector('[data-dip-entry="sales"]').textContent=f(dipSales);
     tr.querySelector('[data-dip-entry="variation"]').textContent=f(variance);
     if(dipSales===null)missing++;
     if(isPending)pending++;
     totals.purchases+=purchases;totals.gross+=gross;totals.testing+=testing;
     if(expected===null)known.expected=false;else totals.expected+=expected;
     if(dipSales===null)known.dipSales=false;else totals.dipSales+=dipSales;
     if(variance===null)known.variance=false;else totals.variance+=variance;
   }
   const pairs=[['Purchases',totals.purchases],['Gross meter',totals.gross],['Testing',totals.testing],
     ['Calculated closing',known.expected?totals.expected:null],['Dip sales',known.dipSales?totals.dipSales:null],['Variation',known.variance?totals.variance:null]];
   E('dipEntryTotals').innerHTML='<div class="d-flex flex-wrap gap-1">'+pairs.map(([label,num])=>'<span class="badge text-bg-light border p-2 me-1">'+h(label)+': <strong>'+f(num)+' L</strong></span>').join('')+'</div>'+ 
     (missing?'<div class="text-secondary mt-2">Measured closing reading is needed to calculate actual dip sales for '+missing+' tank(s).</div>':'')+
     (pending?'<div class="text-warning-emphasis mt-2">'+pending+' tank(s) include pending or unmapped gun duties; variation is unavailable until finalized.</div>':'');
 }
 // Screenshot-based tank-wise Return Testing modal. Values come from posted
 // gun testing minus already returned litres; no stock change until Save.
 function openReturnTesting(){
   if(!S.data||!allow(11)||Number(S.data.day?.status)!==1){toast('This DSR day is not open for testing returns.','danger');return;}
   S.returnToken=token();E('dipReturnForm').reset();
   E('dipReturnTitle').textContent='Return Testing Litres To Tank for : '+dateWords(S.data.date);
   const rows=S.data.tanks||[];
   E('dipReturnRows').innerHTML=rows.map((tank,index)=>{
     const testing=Math.max(0,Number(tank.testing||0));
     const returned=Math.max(0,Number(tank.testing_return||0));
     const available=Math.max(0,Math.round((testing-returned)*1000)/1000);
     const extra=returned>0?'<small class="d-block text-secondary">Returned: '+f(returned)+' L · Remaining: '+f(available)+' L</small>':'';
     return '<tr data-dip-return-tank="'+Number(tank.id)+'" data-max="'+available+'">'+
       '<td>'+(index+1)+'</td>'+
       '<td><span class="d-inline-flex gap-2 align-items-center"><img src="assets/img/common/fuel-pump.webp" width="30" height="30" style="width:30px;height:30px;object-fit:contain;flex-shrink:0" alt="" aria-hidden="true"><span>'+h(tank.name)+'</span></span></td>'+
       '<td>'+h(tank.fuel_name)+'</td>'+
       '<td class="text-end text-nowrap">'+f(testing)+extra+'</td>'+
       '<td><input type="text" data-validation="number" class="form-control form-control-sm dip-return-qty" min="0.001" max="'+available+'" step="0.001" inputmode="decimal" placeholder="0.000" aria-label="Return litres for '+h(tank.name)+'"></td></tr>';
   }).join('')||'<tr><td colspan="5" class="text-center text-secondary">No active tanks found.</td></tr>';
   selectOptions('dipReturnStaff',S.data.staff);
   E('dipReturnError').hidden=true;E('dipReturnError').textContent='';
   dipReturnPreview();show('dipReturnTestingModal');icons();
 }
 function dipReturnPreview(){
   let testing=0,previous=0,returnNow=0,available=0,invalid=0;
   for(const tr of E('dipReturnRows').querySelectorAll('tr[data-dip-return-tank]')){
     const tank=(S.data?.tanks||[]).find(t=>Number(t.id)===Number(tr.dataset.dipReturnTank));if(!tank)continue;
     const el=tr.querySelector('.dip-return-qty'),raw=el.value.trim(),max=Number(tr.dataset.max);
     const ok=raw===''||(/^(?:0|[1-9]\d{0,9})(?:\.\d{1,3})?$/.test(raw)&&Number(raw)>0&&Number(raw)<=max+0.00001);
     el.classList.toggle('is-invalid',!ok);el.setAttribute('aria-invalid',ok?'false':'true');if(!ok)invalid++;
     const entered=ok&&raw!==''?Number(raw):0;
     testing+=Number(tank.testing||0);previous+=Number(tank.testing_return||0);
     returnNow+=entered;available+=max;
   }
   E('dipReturnTotals').innerHTML='<strong>Automatic return summary (L):</strong> Total testing '+f(testing)+' · Previously returned '+f(previous)+' · Remaining before this return '+f(available)+' · <strong>New return '+f(returnNow)+'</strong> · Remaining after '+f(dipRound(available-returnNow));
 }
 function returnTestingPayload(){
   const items=[];
   for(const tr of E('dipReturnRows').querySelectorAll('tr[data-dip-return-tank]')){
     const raw=tr.querySelector('.dip-return-qty').value.trim();
     if(raw===''||Number(raw)===0)continue;
     if(!/^(?:0|[1-9]\d{0,9})(?:\.\d{1,3})?$/.test(raw))throw Error('Enter a valid return quantity with at most three decimals.');
     const quantity=Number(raw),max=Number(tr.dataset.max);
     if(!Number.isFinite(quantity)||quantity<=0)throw Error('Testing Return Litres must be greater than zero.');
     if(quantity>max+0.00001)throw Error('Return exceeds the remaining testing litres for the selected tank.');
     items.push({tank_id:Number(tr.dataset.dipReturnTank),quantity:raw});
   }
   if(!items.length)throw Error('Enter testing return litres for at least one tank.');
   const staff=Number(E('dipReturnStaff').value);
   if(!Number.isInteger(staff)||staff<1)throw Error('Select the staff member who returned the fuel.');
   return {operation:'return_testing_bulk',date:S.data.date,staff_id:staff,request_token:S.returnToken,items};
 }
 function openAdjustment(op){S.adjOp=op;S.adjustToken=token();E('dipAdjustmentForm').reset();
   const returned=op==='return_testing';E('dipAdjustmentTitle').textContent=returned?'Return Testing Litres To Tank':'Reduce Stock From Tank';
   E('dipAdjustmentHint').textContent=returned?'This records returned testing fuel once. The same stock movement is included in dip reconciliation.':'This posts an approved physical tank reduction (not a sale). Explain the reason.';
   E('dipAdjTank').innerHTML='<option value="">Select Tank</option>'+(S.data.tanks||[]).map(t=>'<option value="'+Number(t.id)+'">'+h(t.name)+' — '+h(t.fuel_name)+'</option>').join('');
   selectOptions('dipAdjStaff',S.data.staff);dipAdjustmentPreview();show('dipAdjustmentModal');
 }
 function dipAdjustmentPreview(){
   const node=E('dipAdjustmentPreview');if(!node)return;
   const tank=(S.data?.tanks||[]).find(t=>Number(t.id)===Number(E('dipAdjTank').value));
   if(!tank){node.textContent='Select a tank to preview the calculated stock after reduction.';return;}
   const qtyRaw=E('dipAdjQty').value.trim(),qty=qtyRaw!==''?Number(qtyRaw):0;
   const before=dipVal(tank.expected_closing),after=before===null?null:dipRound(before-(Number.isFinite(qty)?qty:0));
   node.innerHTML='<strong>'+h(tank.name)+'</strong> · Calculated available stock: '+f(before)+' L · Reduction: '+(Number.isFinite(qty)?f(qty):'—')+' L · <strong>After reduction: '+f(after)+' L</strong>'+ 
     (Number(tank.pending_guns)>0?' <span class="text-warning-emphasis">Finalize gun shifts before reducing.</span>':'')+
     (after!==null&&after<0?' <span class="text-danger">Insufficient stock.</span>':'');
 }
 async function openDsrDay(){
   if(S.busy||!S.data||Number(S.data.day?.id)!==0||!allow(11))return;
   const date=E('dipDate').value;
   if(!window.confirm('Open the DSR operational day for '+dateWords(date)+'?\n\nThis creates the official day record for the selected branch and date. It does not post sales or stock movements.'))return;
   busy(true);resetError();
   try {
     const result=await App.api(API,{method:'POST',body:{operation:'open_day',date}});
     toast(result.message||'DSR day opened.');
     await load();
   }catch(error){fail(error);}finally{busy(false);}
 }
 async function load(){resetError();busy(true);
   try{const result=await App.api(API+'?view=dashboard&date='+encodeURIComponent(E('dipDate').value));S.data=result.data;S.actions=(S.data.allowed_actions||[]).map(Number);
     E('dipBusinessDate').textContent=dateWords(S.data.date);E('dipDayState').textContent=['Not opened','Open','Pending Close','Closed'][Number(S.data.day.status)]||'Unknown';
     const warnings=[...(S.data.warnings||[])];if(!Number(S.data.day.id))warnings.unshift(allow(11)?'This date has no operational day yet. Select Open DSR Day to start it before saving dip data.':'This date has no operational day yet. Ask an authorised user with Dip Reading Post permission to open it.');
     E('dipWarnings').hidden=!warnings.length;E('dipWarnings').textContent=warnings.join(' ');
     E('dipSummaryNote').textContent='Units: litres (L) · measured closing and calculated closing shown separately';
     cards();groups();icons();
   }catch(ex){S.data=null;S.actions=[];fail(ex);E('dipTankCards').innerHTML='';E('dipGroupReports').innerHTML='';}
   finally{busy(false);}
 }
 function payloadReadings(){
   dipEntryPreview();
   if(E('dipEntryRows').querySelector('input.is-invalid'))throw Error('Correct the invalid dip quantities before saving.');
   const items=[...E('dipEntryRows').querySelectorAll('tr[data-tank]')].map(tr=>{
      const id=Number(tr.dataset.tank),saved=(S.data.tanks||[]).find(t=>Number(t.id)===id);
      const opening=tr.querySelector('.dip-open-input').value,closing=tr.querySelector('.dip-close-input').value;
      const changed=(v,old)=>v!==''&&(old===null||old===undefined||Math.abs(Number(v)-Number(old))>0.000001);
      return {tank_id:id,opening:changed(opening,saved?.saved_opening)?opening:'',closing:changed(closing,saved?.closing)?closing:''};
    }).filter(t=>t.opening!==''||t.closing!=='');
   if(!items.length)throw Error('Enter at least one opening or measured closing reading.');
   return {operation:'save_readings',date:E('dipDate').value,staff_id:Number(E('dipReadingStaff').value),request_token:S.saveToken,revision:S.data.revision,items};
 }
 async function send(payload,modal){busy(true);try{const result=await App.api(API,{method:'POST',body:payload});toast(result.message||'Saved successfully.');hide(modal);await load();return true;}
   catch(ex){fail(ex);return false;}finally{busy(false);}}
 async function csv(){try{const blob=await App.api(API+'?view=csv&date='+encodeURIComponent(E('dipDate').value),{responseType:'blob'});
   const u=URL.createObjectURL(blob),a=document.createElement('a');a.href=u;a.download='dip-reading-'+E('dipDate').value+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(u),1500);
 }catch(e){fail(e);}}
 function printReport(modalId){
   const panel=E(modalId);
   if(!panel)return;
   document.querySelectorAll('.dip-print-target').forEach(n=>n.classList.remove('dip-print-target'));
   panel.classList.add('dip-print-target');
   document.body.classList.add('dip-printing');
   const cleanup=()=>{
     document.body.classList.remove('dip-printing');
     panel.classList.remove('dip-print-target');
     window.removeEventListener('afterprint',cleanup);
   };
   window.addEventListener('afterprint',cleanup);
   try{window.print();}catch(error){cleanup();fail(error);}
 }

 document.addEventListener('DOMContentLoaded',()=>{if(!App.requireAuth())return;
   const d=new Date(),pad=n=>String(n).padStart(2,'0');E('dipDate').value=AppRuntime.workingDate();
   E('dipDate').addEventListener('change',load);E('dipOpenDay').addEventListener('click',openDsrDay);E('dipOpenReadings').addEventListener('click',reading);
   E('dipOpenReturn').addEventListener('click',openReturnTesting);
   E('dipOpenReduce').addEventListener('click',()=>openAdjustment('reduce_stock'));
   E('dipOpenSummary').addEventListener('click',report);E('dipOpenStockBook').addEventListener('click',stockBook);
   document.addEventListener('click',event=>{const b=event.target.closest('[data-dip-var]');if(!b||!S.data)return;
     const r=(S.data.tanks||[]).find(t=>Number(t.id)===Number(b.dataset.dipVar));if(r)variation(r);});
   E('dipEntryRows').addEventListener('input',dipEntryPreview);
   E('dipReadingForm').addEventListener('submit',async event=>{event.preventDefault();try{await send(payloadReadings(),'dipReadingModal');}catch(e){fail(e);}});
   E('dipReturnRows').addEventListener('input',dipReturnPreview);
   E('dipReturnForm').addEventListener('submit',async event=>{
     event.preventDefault();if(S.busy)return;
     try{
       const body=returnTestingPayload();
       E('dipReturnError').hidden=true;
       const saved=await send(body,'dipReturnTestingModal');
       if(!saved)E('dipReturnError').textContent=E('dipError').textContent,E('dipReturnError').hidden=false;
     }catch(error){E('dipReturnError').textContent=error.message||'Invalid return quantity.';E('dipReturnError').hidden=false;toast(E('dipReturnError').textContent,'danger');}
   });
   E('dipAdjTank').addEventListener('change',dipAdjustmentPreview);
   E('dipAdjQty').addEventListener('input',dipAdjustmentPreview);
   E('dipAdjustmentForm').addEventListener('submit',async event=>{event.preventDefault();const p={operation:S.adjOp,date:E('dipDate').value,tank_id:Number(E('dipAdjTank').value),staff_id:Number(E('dipAdjStaff').value),quantity:E('dipAdjQty').value,reason:E('dipAdjReason').value,request_token:S.adjustToken};
     await send(p,'dipAdjustmentModal');});
   E('dipStockBookBody').addEventListener('input',worksheetTyping);
   E('dipStockBookBody').addEventListener('change',worksheetChange);
   E('dipStockBookReset').addEventListener('click',()=>{if(S.data){newWorksheet();renderWorksheet();toast('Worksheet restored to saved transaction values.');}});
   E('dipStockBookSave').addEventListener('click',saveWorksheetDipReadings);
   E('dipStockBookCsv').addEventListener('click',worksheetCsv);E('dipStockBookPrint').addEventListener('click',()=>printReport('dipStockBookModal'));
   E('dipHistoryFuel').addEventListener('change',dipHistoryTankOptions);
   E('dipHistoryFilterForm').addEventListener('submit',event=>{event.preventDefault();dipHistoryLoad();});
   E('dipSummaryCsv').addEventListener('click',dipHistoryCsv);
   E('dipSummaryPrint').addEventListener('click',dipHistoryPrint);
   E('dipSummaryModal').addEventListener('shown.bs.modal',()=>{if(S.historyTable)S.historyTable.columns.adjust();});
   load();icons();
 });
})();
</script></section>
<?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
