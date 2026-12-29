<?php
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$isLedger=(defined('FRANCHISE_LEDGER') && FRANCHISE_LEDGER) || ($_GET['view']??'')==='ledger';
$pageTitle=$isLedger?'TDS Tracking Ledger':'Franchise Reports';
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
.fr-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.fr-title{display:flex;align-items:center;gap:12px}.fr-title img{width:44px;height:44px;object-fit:contain}.fr-title h1{font-size:24px;margin:0}.fr-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.fr-filter{display:grid;grid-template-columns:repeat(auto-fit,minmax(155px,1fr));gap:14px;align-items:end}.fr-filter .field{min-width:0}.fr-num{text-align:right;white-space:nowrap}.fr-kpi img{width:30px;height:30px;object-fit:contain}.fr-note{font-size:12px;color:var(--ui-muted,#64748b)}.fr-table th{white-space:nowrap}.fr-filter img{width:20px;height:20px;object-fit:contain;margin-right:6px;vertical-align:middle}@media(max-width:1100px){.fr-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:575px){.fr-grid,.fr-filter{grid-template-columns:1fr}}
</style></head><body><div class="app-shell"><?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content" id="frPage" data-ledger="<?= $isLedger?'1':'0' ?>">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/datatable.js?v=20261229g"></script><script src="assets/js/global-select.js"></script>
<div class="card mb-3"><div class="card-body fr-head"><div class="fr-title"><img src="assets/img/menu/report-franchise.webp" alt=""><h1><?=web_h($pageTitle)?></h1></div><div class="d-flex gap-2 flex-wrap">
<?php if($isLedger): ?><a class="btn btn-outline-secondary" href="report-franchise.php">Franchise Reports</a><button class="btn btn-primary" id="frPaid" disabled>Add TDS Paid</button><button class="btn btn-outline-primary" id="frReturn" disabled>Add TDS Return</button>
<?php else: ?><a class="btn btn-outline-primary" href="report-franchise.php?view=ledger">TDS Tracking Ledger</a><button class="btn btn-primary" id="frMargin" disabled>Set Margin Amount</button><?php endif; ?>
</div></div></div>
<div id="frError" class="alert alert-danger" role="alert" hidden></div>
<div id="frContent" hidden>
<div class="fr-grid mb-3"><?php foreach(($isLedger?['Opening Balance','TDS Paid','TDS Returned','Pending Return']:['Purchase Quantity','Invoice Amount','LFR Amount','Differential Margin']) as $i=>$name): ?>
<div class="card kpi-card"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon <?= ['green','blue','orange','teal'][$i] ?> fr-kpi"><img src="assets/img/menu/report-franchise.webp" alt=""></span><div><div class="kpi-label"><?=web_h($name)?></div><div class="kpi-value" id="frK<?= $i ?>">—</div></div></div></div><?php endforeach; ?></div>
<div class="card mb-3"><div class="card-body"><form id="frFilters" class="fr-filter"><div class="field mb-0"><label class="form-label" for="frSearch"><img src="assets/img/common/search.webp" alt="">Search</label><input class="form-control" type="search" id="frSearch" placeholder="Search records"></div><div class="field mb-0"><label class="form-label" for="frFrom"><img src="assets/img/common/calendar.webp" alt="">Start Date</label><input class="form-control" type="date" id="frFrom" required></div><div class="field mb-0"><label class="form-label" for="frTo"><img src="assets/img/common/calendar.webp" alt="">End Date</label><input class="form-control" type="date" id="frTo" required></div>
<?php if(!$isLedger): ?><div class="field mb-0"><label class="form-label" for="frFuel">Fuel Type</label><select class="form-select" id="frFuel" data-global-select data-placeholder="All Fuels"><option value="0">All Fuels</option></select></div><?php endif; ?>
</form></div></div>
<div class="card table-card mb-3"><div class="card-header"><h2><?= $isLedger?'Ledger Transactions':'Fuel Purchase Details' ?></h2></div><div class="card-body"><p class="fr-note mb-0" id="frNote" aria-live="polite"></p><div class="alert alert-info mt-2 mb-0" role="status" id="frEmpty" hidden></div></div><div class="table-scroll"><table class="display data-table fr-table" id="frTable" style="width:100%"><thead><tr><?php foreach(($isLedger?['S.No','Date','Narration','Transaction ID','Notes','Incoming Amount','Outgoing Amount','Pending Return','Action']:['S.No','Date','Invoice No','Vehicle No','Fuel','Total Invoice Amount','Purchase Qty (L)','Fuel Invoice Amount','LFR','Differential Margin','Estimated TDS']) as $name): ?><th><?=web_h($name)?></th><?php endforeach; ?></tr></thead><tbody></tbody></table></div></div>
<?php if(!$isLedger): ?><div class="card table-card mb-3"><div class="card-header"><h2>Fuel-wise Summary</h2></div><div class="table-scroll"><table class="data-table" style="width:100%"><thead><tr><th>Fuel</th><th class="fr-num">Purchase Qty (L)</th><th class="fr-num">Invoice Amount</th><th class="fr-num">LFR Amount</th><th class="fr-num">Differential Margin</th><th class="fr-num">Estimated TDS</th></tr></thead><tbody id="frSummary"></tbody><tfoot id="frTotals"></tfoot></table></div></div><?php endif; ?>
</div>
<?php require __DIR__.'/model/franchise-modals.php'; ?>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div><script>
(()=>{'use strict';
const $=id=>document.getElementById(id),api='api/report-franchise.php',ledger=$('frPage').dataset.ledger==='1';
const fmt=(v,d=2)=>v==null?'Not configured':Number(v).toLocaleString('en-IN',{minimumFractionDigits:d,maximumFractionDigits:d});
const money=v=>v==null?'Not configured':'₹ '+fmt(v);
const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const safe=(v,t)=>t==='display'?esc(v):t==='export'&&/^[=+@\-\t\r]/.test(String(v??''))?"'"+v:v;
function syncSelect(id){const el=$(id);if(!el)return;const select=el._globalSelect||GlobalSelect.init(el);select.refresh();return select;}
const get=async p=>(await App.api(api+'?'+new URLSearchParams(p))).data;
const post=async p=>App.api(api,{method:'POST',body:p});
let setup,allowed=[],table,loaded=false,seq=0,entry=null,entryToken=null;
const can=a=>allowed.includes(a);
function error(e){if(e.silent)return;$('frError').hidden=false;$('frError').textContent=e.message||String(e);}
function toast(msg){if(window.showToast)showToast(msg,{type:'success'});}
function modal(id){return bootstrap.Modal.getOrCreateInstance($(id),{backdrop:'static'});}
function num(data,d=2){return {data,className:'fr-num',render:(v,t)=>v==null?(t==='display'||t==='export'?'Not configured':''):t==='display'?fmt(v,d):Number(v)};}
const txt=data=>({data,defaultContent:'',render:safe});
function sum(rows,k,d=2){return rows.some(r=>r[k]==null)?null:rows.reduce((a,r)=>a+Math.round(Number(r[k])*10**d),0)/10**d;}
function totals(){
 if(!table||ledger||!loaded)return;
 const rows=table.rows({search:'applied'}).data().toArray(),groups=new Map();
 rows.forEach(r=>{const key=r.fuel_id;if(!groups.has(key))groups.set(key,[]);groups.get(key).push(r);});
 const cells=a=>a.map((x,i)=>'<td class="'+(i?'fr-num':'')+'">'+esc(x)+'</td>').join('');
 function line(name,r){return cells([name,fmt(sum(r,'quantity',3),3),money(sum(r,'amount')),money(sum(r,'lfr')),money(sum(r,'margin')),money(sum(r,'tds'))]);}
 $('frSummary').innerHTML=groups.size?[...groups.values()].map(r=>'<tr>'+line(r[0].fuel,r)+'</tr>').join(''):'<tr><td colspan="6" class="text-center muted">No matching fuel purchase records.</td></tr>';
 $('frTotals').innerHTML='<tr class="fw-bold">'+line('Total',rows)+'</tr>';
 ['quantity','amount','lfr','margin'].forEach((k,i)=>$('frK'+i).textContent=i?money(sum(rows,k)):fmt(sum(rows,k,3),3)+' L');
}
function buttons(){return ['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:ledger?'TDS Tracking Ledger':'Franchise Reports',orientation:'landscape',exportOptions:{orthogonal:'export',columns:ledger?[0,1,2,3,4,5,6,7]:':visible',modifier:{search:'applied',page:'all'}},action:async function(e,dt,b,c){if(!loaded||!can(i+5)||!dt.rows({search:'applied'}).count())return;const token=seq;try{await post({operation:'export',action:i+5});if(loaded&&token===seq)jQuery.fn.dataTable.ext.buttons[extend].action.call(this,e,dt,b,c);}catch(err){error(err);}}}));}
async function load(){
 const token=++seq;loaded=false;$('frError').hidden=true;$('frNote').textContent='';$('frEmpty').hidden=true;$('frEmpty').textContent='';table.clear().draw();
 for(let i=0;i<4;i++)$('frK'+i).textContent='—';
 if(!ledger){$('frSummary').replaceChildren();$('frTotals').replaceChildren();}
 AppDataTable.applyExportPermissions(table,[]);
 try{
  const from=$('frFrom').value,to=$('frTo').value;if(!from||!to||from>to)throw Error('Select a valid date range.');
  AppDataTable.showLoader(table,'Loading…');
  const d=await get({operation:ledger?'ledger':'report',from,to,...(!ledger?{fuel:$('frFuel').value}:{})});
  if(token!==seq)return;
  loaded=true;
  if(ledger){
   [d.opening,d.paid,d.returned,d.balance].forEach((v,i)=>$('frK'+i).textContent=money(v));
   const rows=d.rows.map((r,i)=>({...r,sl:i+1,narration:r.entry_type==='paid'?'TDS Paid':'TDS Return'}));
   rows.unshift({sl:0,entry_date:from,narration:'Opening Balance',transaction_id:'',notes:'',incoming:0,outgoing:0,balance:d.opening});
   rows.push({sl:rows.length,entry_date:to,narration:'Total / Closing Balance',transaction_id:'',notes:'',incoming:d.returned,outgoing:d.paid,balance:d.balance});
   table.rows.add(rows).draw();
   $('frNote').textContent='Pending return = Opening balance + TDS paid − TDS returned. Cards show the full date period; search does not change the running balance.';
  }else{
   table.rows.add(d.rows).draw();totals();
   if(!d.rows.length){$('frEmpty').textContent=d.empty_reason||'No matching posted fuel purchases.';$('frEmpty').hidden=false;}
   $('frNote').textContent='Posted fuel purchases only. Total Invoice Amount repeats for multi-fuel invoices; totals use Fuel Invoice Amount. '+(d.missing?d.missing+' row(s) lack effective-date margin configuration. ':'')+'TDS is a configured estimate, not a ledger posting.';
  }
  AppDataTable.applyExportPermissions(table,table.rows({search:'applied'}).count()?allowed:[]);
 }catch(e){if(token===seq)error(e);}finally{if(token===seq)AppDataTable.hideLoader(table);}
}
async function refresh(){setup=await get({operation:'setup'});allowed=setup.actions.map(Number);if(ledger){$('frPaid').disabled=$('frReturn').disabled=!can(2);}else{$('frMargin').disabled=!can(3);const f=$('frFuel'),old=f.value;f.innerHTML='<option value="0">All Fuels</option>'+setup.fuels.map(r=>'<option value="'+Number(r.id)+'">'+esc(r.name)+'</option>').join('');f.value=[...f.options].some(o=>o.value===old)?old:'0';syncSelect('frFuel');}}
function fillRates(){
 const effective=$('frEffective').value;let cfg;
 Object.keys(setup.history||{}).sort().forEach(d=>{if(d<=effective)cfg=setup.history[d];});
 $('frRates').innerHTML=setup.active_fuels.map(r=>{const id=Number(r.id),v=cfg?.rates?.[id];return '<tr data-fuel="'+id+'"><td>'+esc(r.name)+'</td><td><input aria-label="LFR for '+esc(r.name)+'" class="form-control fr-lfr" type="number" step="0.0001" min="0" max="999999" required value="'+esc(v?.lfr??'')+'"></td><td><input aria-label="Differential margin for '+esc(r.name)+'" class="form-control fr-margin" type="number" step="0.0001" min="0" max="999999" required value="'+esc(v?.margin??'')+'"></td></tr>';}).join('');
 $('frTds').value=cfg?.tds??'';$('frBase').value=cfg?.base??'';syncSelect('frBase');
}
function openEntry(type,r=null){
 entry=r;entryToken=Array.from(crypto.getRandomValues(new Uint8Array(16)),x=>x.toString(16).padStart(2,'0')).join('');
 $('frEntryTitle').textContent=r?'Edit TDS Entry':type==='paid'?'Add TDS Paid':'Add TDS Return';
 $('frEntryDate').value=r?.entry_date??AppRuntime.workingDate();$('frEntryType').value=r?.entry_type??type;syncSelect('frEntryType');
 $('frEntryAmount').value=r?.amount??'';$('frTxn').value=r?.transaction_id??'';$('frNotes').value=r?.notes??'';modal('frEntryModal').show();
}
async function submit(form,fn){const btn=form.querySelector('[type=submit]');if(btn.disabled)return;btn.disabled=true;try{await fn();}catch(e){error(e);if(window.showToast&&!e.silent)showToast(e.message||String(e),{type:'error'});}finally{btn.disabled=false;}}
document.addEventListener('DOMContentLoaded',async()=>{
 if(!App.requireAuth())return;
 try{
  if(!window.GlobalSelect||!window.AppDataTable)throw Error('Shared report components unavailable.');
  for(const [modalId,selectId] of [['frMarginModal','frBase'],['frEntryModal','frEntryType']])$(modalId).addEventListener('hide.bs.modal',()=>$(selectId)._globalSelect?.close(true));
  const cols=ledger?[{data:'sl'},txt('entry_date'),txt('narration'),txt('transaction_id'),txt('notes'),num('incoming'),num('outgoing'),num('balance'),{data:null,orderable:false,searchable:false,render:(v,t,r)=>t!=='display'||!r.id?'':(can(3)?'<button class="btn btn-sm btn-outline-primary fr-edit" data-id="'+Number(r.id)+'">Edit</button> ':'')+(can(4)?'<button class="btn btn-sm btn-outline-danger fr-delete" data-id="'+Number(r.id)+'">Delete</button>':'')}]:[{data:'sl'},txt('date'),txt('invoice'),txt('vehicle'),txt('fuel'),num('total'),num('quantity',3),num('amount'),num('lfr'),num('margin'),num('tds')];
  await refresh();const day=AppRuntime.workingDate();$('frFrom').value=day.slice(0,8)+'01';$('frTo').value=day;
  table=AppDataTable.init('#frTable',{data:[],serverSide:false,appSearch:false,searching:true,pageLength:50,appPageLengths:[10,25,50,100],language:{emptyTable:ledger?'No TDS transactions.':'No posted fuel purchase records.',zeroRecords:'No results match the current search.'},ordering:!ledger,order:[[0,'asc']],buttons:buttons(),columns:cols});
  if(!table)throw Error('Shared DataTable unavailable.');
  $('frContent').hidden=false;table.columns.adjust();
  jQuery('#frTable').on('draw.dt',()=>{totals();AppDataTable.applyExportPermissions(table,loaded&&table.rows({search:'applied'}).count()?allowed:[]);});
  $('frFilters').onsubmit=e=>{e.preventDefault();load();};
  ['frFrom','frTo',...(!ledger?['frFuel']:[])].forEach(id=>$(id).onchange=load);
  $('frSearch').oninput=()=>table.search($('frSearch').value).draw();
  if(ledger){
   $('frPaid').onclick=()=>openEntry('paid');$('frReturn').onclick=()=>openEntry('return');
   $('frTable').onclick=async e=>{const b=e.target.closest('button[data-id]');if(!b)return;const r=table.rows().data().toArray().find(x=>Number(x.id)===Number(b.dataset.id));if(!r)return;if(b.classList.contains('fr-edit'))openEntry(r.entry_type,r);else if(confirm('Delete this TDS entry? It will be removed from the ledger balance.')){b.disabled=true;try{await post({operation:'delete',id:r.id});toast('Entry deleted.');await load();}catch(e){error(e);b.disabled=false;}}};
   $('frEntryForm').onsubmit=e=>{e.preventDefault();submit(e.target,async()=>{await post({operation:entry?'edit':'add',id:entry?.id,token:entryToken,date:$('frEntryDate').value,type:$('frEntryType').value,amount:$('frEntryAmount').value,transaction_id:$('frTxn').value,notes:$('frNotes').value});modal('frEntryModal').hide();toast('TDS entry saved.');await load();});};
  }else{
   $('frMargin').onclick=async()=>{try{await refresh();$('frEffective').value=$('frFrom').value;fillRates();modal('frMarginModal').show();}catch(e){error(e);}};
   $('frEffective').onchange=fillRates;
   $('frMarginForm').onsubmit=e=>{e.preventDefault();submit(e.target,async()=>{const rates={};$('frRates').querySelectorAll('tr').forEach(r=>rates[r.dataset.fuel]={lfr:r.querySelector('.fr-lfr').value,margin:r.querySelector('.fr-margin').value});if(!Object.keys(rates).length)throw Error('No selected active fuel tanks.');if(setup.history?.[$('frEffective').value]&&!confirm('Replace the rates for this effective date? Historical estimates in that interval will change.'))return;await post({operation:'save_margin',effective:$('frEffective').value,revision:setup.revision,rates,base:$('frBase').value,tds:$('frTds').value});modal('frMarginModal').hide();toast('Margin settings saved.');await refresh();await load();});};
  }
  await load();
 }catch(e){error(e);}
});
})();

</script><script src="assets/js/appearance.js"></script></body></html>
