<?php
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Lubes Stock Variation';
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=web_h($pageTitle)?> · <?=web_h(app_name())?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script><script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script><script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script><script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script><script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script><script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script><script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<style>
.lv-heading{display:flex;align-items:center;gap:12px}.lv-heading img{width:48px;height:48px;object-fit:contain}.lv-heading h1{font-size:24px;margin:0}
.lv-product{display:flex;gap:10px;align-items:center;min-width:180px}.lv-product img{width:36px;height:42px;object-fit:contain}
.lv-input{min-width:105px;max-width:200px;text-align:right;font-variant-numeric:tabular-nums}
.lv-number{text-align:right;white-space:nowrap;font-variant-numeric:tabular-nums}
.lv-difference{display:block;font-weight:600}.lv-difference small{display:block;font-weight:400}
.lv-shortage{color:#b91c1c}.lv-excess{color:#b45309}.lv-match{color:#15803d}
.lv-table th{white-space:nowrap}.lv-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.lv-table .lv-invalid{border-color:#dc2626}
.lv-dialog{width:min(95vw,800px);max-height:90vh;overflow:auto;border:1px solid var(--border,#bfc5ce);border-radius:12px;background:var(--surface,#fff);color:inherit;padding:20px}.lv-dialog::backdrop{background:#0007}
.lv-dialog .table-scroll{max-height:45vh;overflow:auto}
.lv-settle-footer{display:flex;flex-direction:column;align-items:center;gap:8px;padding:18px}
.lv-excess{color:#b45309}.lv-difference{border:1px solid var(--border,#d1d5db);border-radius:6px;padding:8px;min-width:100px;text-align:right}

</style></head><body><div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/datatable.js?v=20261229g"></script><script src="assets/js/global-select.js"></script>
<div class="card mb-3"><div class="card-body lv-toolbar"><div class="lv-heading"><img src="assets/img/menu/report-lubes-sale-variance.webp" alt=""><h1>Lubes Stock Variation</h1></div><button type="button" id="lvRefresh" class="btn btn-outline-primary" disabled><i data-lucide="refresh-cw"></i> Refresh Stock</button></div></div>
<div id="lvError" class="alert alert-danger" role="alert" hidden></div>
<div id="lvContent" hidden>
<div class="row row-cols-2 row-cols-md-4 g-3 mb-3">
<?php foreach ([['Products','lvTotal','package','blue'],['Counted','lvCounted','clipboard-check','teal'],['Matching','lvMatched','check-circle','green'],['Variations','lvVaried','alert-triangle','orange']] as [$label,$id,$icon,$color]): ?>
<div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon <?=web_h($color)?>"><i data-lucide="<?=web_h($icon)?>"></i></span><div><div class="kpi-label"><?=web_h($label)?></div><div class="kpi-value" id="<?=web_h($id)?>">0</div></div></div></div></div>
<?php endforeach; ?>
</div>
<div class="card table-card">
<div class="card-header lv-toolbar"><div><h2>Available Lubes &amp; Stock in Bunk</h2><span class="small text-body-secondary" id="lvAsOf"></span></div><span class="small text-danger">Variation should be zero.</span></div>
<div class="card-body py-2"><p class="small mb-0 text-body-secondary">Enter actual quantities in the displayed units. Negative variation = shortage; positive = excess. Blank counts are ignored. Inventory changes only after confirmed settlement.</p></div>
<div class="card-body py-2"><label for="lvSearch" class="form-label">Search Lubes</label><div class="d-flex gap-2" style="max-width:420px"><input id="lvSearch" type="search" class="form-control" placeholder="Lube name or SKU" autocomplete="off"><button id="lvClearSearch" type="button" class="btn btn-outline-secondary">Clear</button></div></div>
<div class="table-scroll"><table id="lvTable" class="display data-table lv-table" style="width:100%">
<thead><tr><th>SL No</th><th>Lubes Name</th><th>Stock As Per Software</th><th>Physical Stock in Bunk</th><th>Stock Variation</th></tr></thead><tbody></tbody></table></div>
<div class="lv-settle-footer"><button id="lvSettle" type="button" class="btn btn-success" disabled><i data-lucide="clipboard-check"></i> Lubes Physical Stock Inspection Settlement</button><span class="small text-body-secondary" id="lvSettleNote"></span></div>
</div></div>
<dialog id="lvConfirm" class="lv-dialog"><div class="d-flex justify-content-between align-items-center gap-2"><h2>Confirm Physical Stock Settlement</h2><button id="lvClose" type="button" class="btn btn-outline-secondary">Close</button></div>
<p class="small text-body-secondary mt-2">Review all counted items, including other pages. This will set Bunk/Table stock to the entered physical quantity and record the adjustment in the inventory ledger. Blank rows remain unchanged.</p>
<div id="lvConfirmError" class="alert alert-danger" hidden role="alert"></div>
<div class="table-scroll"><table class="data-table" style="width:100%"><thead><tr><th>Lubes Name</th><th>Software</th><th>Physical</th><th>Variation</th></tr></thead><tbody id="lvPreview"></tbody></table></div>
<div class="mt-3"><label for="lvNotes" class="form-label">Notes (optional)</label><textarea id="lvNotes" class="form-control" rows="2" maxlength="255"></textarea></div>
<div class="d-flex justify-content-end gap-2 mt-3"><button type="button" id="lvCancel" class="btn btn-outline-secondary">Cancel</button><button type="button" class="btn btn-success" id="lvSubmit">Confirm Settlement</button></div></dialog>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div>
<script>
document.addEventListener('DOMContentLoaded',function(){
'use strict';
const E=id=>document.getElementById(id),API='api/report-lubes-sale-variance.php',INSPECT='api/lubes-physical-inspection.php';
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const exportText=v=>/^[\s]*[=+@-]/.test(String(v))?"'"+v:String(v);
const fmt=n=>(n/1000).toLocaleString('en-IN',{minimumFractionDigits:3,maximumFractionDigits:3});
const parseCount=v=>{const s=String(v).trim();if(!s)return null;if(!/^(?:0|[1-9][0-9]{0,8})(?:\.\d{1,3})?$/.test(s))return NaN;return Math.round(Number(s)*1000);};
// Only product name and SKU are searched. Normalise spacing and punctuation.
const compact=v=>String(v??'').normalize('NFKC').toLowerCase().replace(/[^\p{L}\p{N}]/gu,'');
function matchesLube(row,query){
 const q=String(query??'').normalize('NFKC').trim().toLowerCase();
 if(!q)return true;
 const fields=[row.name,row.sku].map(v=>String(v??'').normalize('NFKC').toLowerCase());
 const normalized=fields.map(compact), needle=compact(q);
 if(!needle)return fields.some(v=>v.includes(q));
 if(normalized.some(v=>v.includes(needle)))return true;
 const terms=q.split(/[^\p{L}\p{N}]+/u).map(compact).filter(Boolean);
 return terms.every(term=>normalized.some(v=>v.includes(term)));
}
const difference=r=>r.count===null||!Number.isFinite(r.count)?null:r.count-r.system;
const error=e=>{E('lvError').textContent=e.message||String(e);E('lvError').hidden=false;};
let table,rows=[],allowed=[],ready=false,loading=false,saving=false,canSettle=false,serverToday='',pending=null;
const todayAllowed=()=>typeof window.AppRuntime?.workingDate==='function'&&AppRuntime.workingDate()===serverToday;
const eligible=()=>rows.filter(r=>r.count!==null&&Number.isFinite(r.count));
const invalid=()=>rows.some(r=>Number.isNaN(r.count));
function settleControls(){
 const counted=eligible().length;
 E('lvSettle').disabled=!ready||loading||saving||!canSettle||!todayAllowed()||invalid()||!counted||counted>500;
 E('lvSettleNote').textContent=!ready?'':!canSettle?'Update permission required for Lubes Physical Stock Inspection.':!todayAllowed()?'Select today’s working date to settle stock.':invalid()?'Correct invalid quantities.':counted>500?'Count at most 500 items per settlement.':counted+' counted item(s) will be included.';
}
function token(){if(window.crypto?.randomUUID)return crypto.randomUUID();const b=new Uint8Array(16);crypto.getRandomValues(b);b[6]=(b[6]&15)|64;b[8]=(b[8]&63)|128;const h=Array.from(b,n=>n.toString(16).padStart(2,'0')).join('');return h.slice(0,8)+'-'+h.slice(8,12)+'-'+h.slice(12,16)+'-'+h.slice(16,20)+'-'+h.slice(20);}
function showConfirmError(e){E('lvConfirmError').hidden=false;E('lvConfirmError').textContent=e.message||String(e);}
function modalBusy(b){saving=b;for(const id of ['lvClose','lvCancel','lvSubmit','lvNotes','lvRefresh'])E(id).disabled=b;settleControls();}

function updateSummary(){
 const valid=rows.filter(r=>r.count!==null&&Number.isFinite(r.count));
 const matched=valid.filter(r=>difference(r)===0).length;
 E('lvTotal').textContent=rows.length;E('lvCounted').textContent=valid.length;
 E('lvMatched').textContent=matched;E('lvVaried').textContent=valid.length-matched;settleControls();
}
function resultHtml(r){
 const d=difference(r);
 if(d===null)return '<span class="lv-difference text-body-secondary">&nbsp;</span>';
 return '<span class="lv-difference '+(d<0?'lv-shortage':d>0?'lv-excess':'lv-match')+'">'+(d>0?'+':'')+fmt(d)+'<small>'+(d<0?'Shortage':d>0?'Excess':'Matched')+'</small></span>';
}
function updateRow(tr,r){
 const input=tr.querySelector('.lv-input');
 if(input){
  if(input.value!==r.raw)input.value=r.raw;
  const invalid=Number.isNaN(r.count);
  input.classList.toggle('lv-invalid',invalid);
  input.setAttribute('aria-invalid',String(invalid));
  input.title=invalid?'Enter a non-negative quantity with up to 3 decimal places.':'';
 }
 const cell=tr.querySelector('.lv-variance');if(cell)cell.innerHTML=resultHtml(r);
}
function drawRows(){
 if(!table)return;
 let sn=0;
 table.rows({search:'applied',order:'applied'}).every(function(){this.data().sl=++sn;});
 table.rows({page:'current'}).every(function(){
  const tr=this.node(),r=this.data();if(!tr)return;
  tr.cells[0].textContent=r.sl;updateRow(tr,r);
 });
}
function buttons(){
 return ['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({
  extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:'Lubes Stock Variation – Bunk',
  exportOptions:{orthogonal:'export',modifier:{search:'applied',page:'all'},columns:[0,1,2,3,4]},
  action:async function(e,dt,b,c){
   if(!ready||!allowed.includes(i+5))return;
   if(rows.some(r=>Number.isNaN(r.count))){error(new Error('Correct invalid physical quantities before exporting.'));return;}
   const snapshot=rows;
   try{
    await App.api(API+'?export_action='+(i+5));
    if(!ready||snapshot!==rows)return;
    jQuery.fn.dataTable.ext.buttons[extend].action.call(this,e,dt,b,c);
   }catch(err){if(!err.silent)error(err);}
  }
 }));
}
async function load(){
 if(loading||saving)return;
 loading=true;ready=false;allowed=[];canSettle=false;pending=null;E('lvRefresh').disabled=true;E('lvError').hidden=true;
 AppDataTable.applyExportPermissions(table,[]);rows=[];table.clear().draw();updateSummary();
 E('lvAsOf').textContent='Loading current stock…';AppDataTable.showLoader(table,'Loading bunk stock…');
 try{
  const {data}=await App.api(API);
  rows=data.rows.map(r=>({...r,system:Math.round(Number(r.system_quantity)*1000),raw:'',count:null,sl:0}));
  if(rows.some(r=>!Number.isSafeInteger(r.system)))throw new Error('Invalid stock quantity received.');
  allowed=data.allowed_actions.map(Number);canSettle=data.can_settle===true;serverToday=data.today;ready=true;
  table.rows.add(rows).draw();updateSummary();
  E('lvAsOf').textContent='Stock fetched: '+data.as_of;
  AppDataTable.applyExportPermissions(table,allowed);
 }catch(e){rows=[];table.clear().draw();updateSummary();E('lvAsOf').textContent='Stock unavailable';if(!e.silent)error(e);}
 finally{loading=false;AppDataTable.hideLoader(table);E('lvRefresh').disabled=false;settleControls();}
}
try{
 if(!window.App||!App.requireAuth())return;
 if(!window.AppDataTable||!AppDataTable.ensureAvailable())throw new Error('Shared DataTables library failed to load.');
 // Scope this filter to this table; DataTables retains row data and entered
 // counts when drawing the matching rows, including other pages.
 jQuery.fn.dataTable.ext.search.push((settings,data,index,row)=>{
  if(settings.nTable!==E('lvTable'))return true;
  return matchesLube(row||settings.aoData[index]._aData,E('lvSearch').value);
 });
 table=AppDataTable.init('#lvTable',{serverSide:false,searching:true,appSearch:false,pageLength:50,order:[],buttons:buttons(),columns:[
  {data:'sl',orderable:false,searchable:false},
  {data:'name',render:(v,t,r)=>{
   if(t==='export')return exportText(v+' ('+r.unit+')');
   if(t!=='display')return v+' '+r.sku+' '+r.unit;
   const src=r.photo&&/^uploads\/lubes\/[a-z0-9]{32}\.(jpg|png|webp)$/i.test(r.photo)?r.photo:'assets/img/common/lubes-sales.webp';
   return '<div class="lv-product"><img alt="" src="'+esc(src)+'"><div><strong>'+esc(v)+'</strong><div class="small text-body-secondary">'+esc(r.sku)+' · '+esc(r.unit)+(r.status===0?' · Inactive':'')+'</div></div></div>';
  }},
  {data:'system',searchable:false,className:'lv-number',render:(v,t)=>t==='display'?fmt(v):t==='export'?(v/1000).toFixed(3):v},
  {data:null,orderable:false,searchable:false,render:(_,t,r)=>t==='display'?'<input class="form-control lv-input" type="text" inputmode="decimal" autocomplete="off" maxlength="15" aria-label="Physical stock for '+esc(r.name)+'" value="'+esc(r.raw)+'">':t==='export'&&r.count!==null&&Number.isFinite(r.count)?(r.count/1000).toFixed(3):''},
  {data:null,className:'lv-number lv-variance',orderable:false,searchable:false,render:(_,t,r)=>t==='display'?resultHtml(r):difference(r)===null?'':(difference(r)/1000).toFixed(3)}
 ]});
 if(!table)throw new Error('Unable to initialize stock variation table.');
 AppDataTable.applyExportPermissions(table,[]);
 jQuery('#lvTable').on('draw.dt',drawRows);
 const applySearch=()=>table.draw();
 E('lvSearch').addEventListener('input',applySearch);
 E('lvSearch').addEventListener('search',applySearch);
 E('lvClearSearch').addEventListener('click',()=>{E('lvSearch').value='';applySearch();E('lvSearch').focus();});
 
 E('lvTable').addEventListener('input',e=>{
  if(!e.target.classList.contains('lv-input')||!ready||saving)return;
  const tr=e.target.closest('tr'),r=table.row(tr).data();if(!r)return;
  r.raw=e.target.value;r.count=parseCount(r.raw);updateRow(tr,r);updateSummary();
 });
 E('lvRefresh').addEventListener('click',()=>{
  if(rows.some(r=>r.raw.trim())&&!window.confirm('Refresh stock and clear the unsaved physical quantities?'))return;
  load();
 });
 E('lvSettle').addEventListener('click',()=>{
  settleControls();if(E('lvSettle').disabled)return;
  E('lvConfirmError').hidden=true;
  E('lvPreview').innerHTML=eligible().map(r=>'<tr><td>'+esc(r.name)+' <small>'+esc(r.unit)+'</small></td><td class="lv-number">'+fmt(r.system)+'</td><td class="lv-number">'+fmt(r.count)+'</td><td class="lv-number">'+resultHtml(r)+'</td></tr>').join('');
  E('lvConfirm').showModal();
 });
 for(const id of ['lvClose','lvCancel'])E(id).addEventListener('click',()=>{if(!saving)E('lvConfirm').close();});
 E('lvConfirm').addEventListener('cancel',e=>{if(saving)e.preventDefault();});
 E('lvSubmit').addEventListener('click',async()=>{
  if(saving||!ready||!canSettle||!todayAllowed()||invalid()||!eligible().length||eligible().length>500)return;
  E('lvConfirmError').hidden=true;
  const items=eligible().map(r=>({ref:r.ref,expected:(r.system/1000).toFixed(3),actual:(r.count/1000).toFixed(3)}));
  const body={operation:'settle',location:2,inspection_date:serverToday,notes:E('lvNotes').value.trim(),items};
  // Reuse the request token when retrying the same payload after a network failure.
  const key=JSON.stringify(body);
  try{
   if(!pending||pending.key!==key)pending={key,token:token()};
   modalBusy(true);
   const response=await App.api(INSPECT,{method:'POST',body:{...body,request_token:pending.token}});
   E('lvConfirm').close();E('lvNotes').value='';pending=null;ready=false;
   if(window.showToast)showToast(response.message||'Stock inspection settled.',{type:'success',duration:3});
   modalBusy(false);await load();
  }catch(e){if(!e.silent)showConfirmError(e);}
  finally{modalBusy(false);}
 });
 E('lvContent').hidden=false;table.columns.adjust();load();
}catch(e){if(!e.silent)error(e);}
});
</script><script src="assets/js/appearance.js"></script></body></html>
