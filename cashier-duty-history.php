<?php
/** Fuel Station ERP | Calendar-based cashier duty history (read only). */
declare(strict_types=1);
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'All Cashier Duty History';
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<style>
/* Duty History uses the existing Fuel Station ERP root design tokens. */
.duty-history {
    color: var(--ui-text);
    --dh-border: var(--ui-border);
    --dh-surface: var(--ui-card-bg, var(--ui-surface));
    --dh-muted: var(--ui-muted);
    --dh-soft: var(--ui-surface-2);
    --dh-accent: var(--primary);
}
.duty-history .dh-page-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 14px;
}
.duty-history .dh-head-left {
    display: flex;
    gap: 11px;
    align-items: center;
    min-width: 0;
}
.duty-history .dh-head-left > svg {width: 22px;height: 22px;flex: 0 0 22px;color: var(--primary)}
.duty-history .dh-head-left > h1 {margin: 0;font-size: 22px;line-height: 1.25;font-weight: 750;color: var(--ui-text)}
.duty-history .dh-panels {
    display: grid;
    grid-template-columns: minmax(0,1fr) minmax(0,1fr);
    gap: var(--ui-card-gap,14px);
    align-items: stretch;
}
.duty-history .dh-panel {
    background: var(--dh-surface);
    border: 1px solid var(--ui-card-border,var(--ui-border));
    border-radius: var(--ui-section-radius,var(--radius-sm));
    box-shadow: var(--ui-card-shadow,var(--ui-shadow-sm));
    min-height: 0;
    min-width: 0;
    padding: 18px;
    overflow: hidden;
}
.duty-history .dh-heading,
.duty-history .dh-day-heading {
    margin: 0 0 18px;
    padding: 0 0 15px;
    border-bottom: 1px solid var(--dh-border);
    color: var(--ui-text);
    font-size: 17px;
    font-weight: 720;
    line-height: 1.35;
    text-align: center;
}
.duty-history .dh-day-heading time {color: var(--primary)}
.duty-history .dh-month-nav {
    display: grid;
    grid-template-columns: 56px minmax(0,1fr) 56px;
    min-height: 56px;
    align-items: center;
    text-align: center;
    color: var(--ui-text);
    background: var(--ui-surface-2);
    border: 1px solid var(--dh-border);
    border-radius: var(--ui-control-radius,var(--radius-sm)) var(--ui-control-radius,var(--radius-sm)) 0 0;
    font-size: 17px;
    font-weight: 700;
    overflow: hidden;
}
.duty-history .dh-month-nav button {
    width: 100%; height: 100%; min-height: 56px;
    display: flex;align-items: center;justify-content: center;
    border: 0; border-right: 1px solid var(--dh-border);
    color: var(--primary);background: transparent;cursor: pointer;
    transition: background var(--transition-fast,150ms ease);
}
.duty-history .dh-month-nav button:last-child {border-left: 1px solid var(--dh-border);border-right: 0}
.duty-history .dh-month-nav button:hover,
.duty-history .dh-month-nav button:focus-visible {background: var(--ui-brand-soft);outline: 2px solid var(--primary);outline-offset: -2px}
.duty-history .dh-month-nav button:disabled {opacity: .45;cursor: default}
.duty-history .dh-calendar {
    display: grid;
    grid-template-columns: repeat(7,minmax(0,1fr));
    width: 100%;
    border: 1px solid var(--dh-border);
    border-top: 0;
    border-radius: 0 0 var(--ui-control-radius,var(--radius-sm)) var(--ui-control-radius,var(--radius-sm));
    overflow: hidden;
    background: var(--ui-surface);
}
.duty-history .dh-calendar .dh-week {
    padding: 12px 0;
    color: var(--ui-text-2);
    background: var(--ui-surface-2);
    border-bottom: 1px solid var(--dh-border);
    text-align: center;
    font-size: 11px;
    font-weight: 740;
}
.duty-history .dh-empty,.duty-history .dh-date {min-height: 49px}
.duty-history .dh-empty {background: var(--ui-surface)}
.duty-history .dh-date {
    position: relative;
    display: flex;flex-direction: column;gap: 1px;
    align-items: center;justify-content: center;
    padding: 5px;
    border: 0;
    background: var(--ui-surface);
    color: var(--ui-text);
    font-size: 14px;
    font-weight: 650;
    cursor: pointer;
    transition: background var(--transition-fast,150ms ease);
}
.duty-history .dh-date.has-duty {color: var(--success);font-weight: 800}
.duty-history .dh-date.selected {
    color: var(--primary);
    background: var(--ui-brand-soft);
    box-shadow: inset 0 0 0 2px var(--primary);
    border-radius: var(--ui-control-radius,var(--radius-sm));
}
.duty-history .dh-date:hover,.duty-history .dh-date:focus-visible {
    background: var(--ui-brand-soft);
    outline: 1px solid var(--primary);
    outline-offset: -1px;
}
.duty-history .dh-date .dh-day-dot {
    position: absolute;bottom: 4px;width: 5px;height: 5px;
    background: var(--success);border-radius: 50%;
}
.duty-history .dh-legend {display:flex;align-items:center;flex-wrap:wrap;gap:18px;padding:16px 2px 0;color:var(--ui-text-2);font-size:12px}
.duty-history .dh-key {display:flex;align-items:center;gap:8px}
.duty-history .dh-key span {width:12px;height:12px;display:inline-block;border-radius:3px;background:var(--success)}
.duty-history .dh-key.sel span {background:var(--primary)}
.duty-history .dh-subheading {text-align:center;font-size:15px;font-weight:750;line-height:1.2;margin:0 0 12px;color:var(--ui-text)}
.duty-history .dh-shift-group {margin:12px 0 19px}
.duty-history .dh-shift-title {margin:0 0 10px;text-align:center;color:var(--ui-text-2);font-size:14px;font-weight:720}
.duty-history .dh-table-scroll {width:100%;overflow-x:auto;border:1px solid var(--dh-border);border-radius:var(--ui-control-radius,var(--radius-sm))}
.duty-history .dh-table {width:100%;border-collapse:collapse;color:var(--ui-text-2);font-size:12px;background:var(--ui-surface)}
.duty-history .dh-table thead th {
    padding:11px 10px;
    color:var(--ui-table-header-color,var(--ui-text-2));
    background:var(--ui-table-head-bg,var(--ui-surface-2));
    border-bottom:1px solid var(--dh-border);
    font-size:11px;font-weight:760;text-align:left;
}
.duty-history .dh-table tbody td {padding:11px 10px;border-bottom:1px solid var(--ui-table-divider,var(--dh-border));vertical-align:middle}
.duty-history .dh-table tbody tr:last-child td {border-bottom:0}
.duty-history .dh-table tbody tr:hover td {background:var(--ui-table-hover-bg,var(--ui-brand-soft))}
.duty-history .dh-name {color:var(--primary);font-weight:700}
.duty-history .dh-actions {display:flex;justify-content:flex-start;align-items:center;gap:5px;flex-wrap:wrap}
.duty-history .dh-action {
    display:inline-flex;flex-direction:column;align-items:center;justify-content:center;gap:3px;
    min-width:64px;min-height:49px;padding:5px 4px;
    border:1px solid transparent;border-radius:var(--ui-control-radius,var(--radius-sm));
    background:transparent;color:var(--primary);font-size:10px;font-weight:600;cursor:pointer;
}
.duty-history .dh-action svg {width:17px;height:17px}
.duty-history .dh-action:hover:not(:disabled),.duty-history .dh-action:focus-visible:not(:disabled) {background:var(--ui-brand-soft);border-color:var(--ui-brand-border);outline:0}
.duty-history .dh-action:disabled {opacity:.4;cursor:not-allowed}
.duty-history .dh-action.view svg {color:var(--success)}
.duty-history .dh-no-data {text-align:center;color:var(--ui-muted);font-size:12px;padding:13px 8px;margin:0}
.duty-history .dh-status {display:inline-block;padding:3px 7px;margin-top:5px;border-radius:var(--ui-badge-radius,var(--radius-sm));font-size:10px;white-space:nowrap}
.duty-history .dh-status.open {color:var(--success);background:color-mix(in srgb,var(--success) 10%,var(--ui-surface))}
.duty-history .dh-status.closed {color:var(--ui-text-2);background:var(--ui-surface-3)}
.duty-history .dh-alert {margin-bottom:12px}
.duty-history .dh-modal-body {max-height:67vh;overflow:auto}
.duty-history .dh-detail-grid {display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
.duty-history .dh-detail-row {border:1px solid var(--dh-border);background:var(--ui-surface);padding:10px;border-radius:var(--ui-section-radius,var(--radius-sm));min-width:0}
.duty-history .dh-detail-row small {display:block;color:var(--ui-muted)}
.duty-history .dh-detail-table {width:100%;border-collapse:collapse;margin-top:10px;color:var(--ui-text-2);font-size:12px}
.duty-history .dh-detail-table th {background:var(--ui-table-head-bg,var(--ui-surface-2));color:var(--ui-table-header-color,var(--ui-text-2));padding:9px;border-bottom:1px solid var(--dh-border)}
.duty-history .dh-detail-table td {border-bottom:1px solid var(--dh-border);padding:9px}
.duty-history .dh-detail-table th,.duty-history .dh-detail-table td {vertical-align:middle}
.duty-history .dh-detail-table td {overflow-wrap:anywhere}
@media(max-width:1150px) {
    .duty-history .dh-panels {grid-template-columns:1fr}
}
@media(max-width:650px) {
    .duty-history .dh-panel {padding:12px}
    .duty-history .dh-head-left > h1 {font-size:18px}
    .duty-history .dh-month-nav {grid-template-columns:44px minmax(0,1fr) 44px;min-height:48px;font-size:15px}
    .duty-history .dh-month-nav button {min-height:48px}
    .duty-history .dh-calendar .dh-week {font-size:10px}
    .duty-history .dh-empty,.duty-history .dh-date {min-height:43px}
    .duty-history .dh-date {font-size:13px}
    .duty-history .dh-table {min-width:500px}
    .duty-history .dh-detail-grid {grid-template-columns:1fr}
    .duty-history .dh-page-head {flex-wrap:wrap}
}
</style>
</head><body>
<div class="app-shell">
<?php require __DIR__ . '/include/sidebar.php'; ?>
<main class="main-stage">
<?php require __DIR__ . '/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/layout.js"></script>
<div class="duty-history">
  <div class="page-head dh-page-head">
    <div class="dh-head-left"><i data-lucide="history"></i><h1>All Cashier Duty History</h1></div>
    <a class="btn btn-outline-primary btn-sm" href="cashiers-on-duty.php"><i data-lucide="arrow-left" class="me-1"></i> Back</a>
  </div>
  <div id="dhError" role="alert" class="alert alert-danger dh-alert" hidden></div>
  <div class="dh-panels">
    <section class="dh-panel" aria-label="Cashier Duty Calendar">
      <h2 class="dh-heading">Cashier Duty Calendar</h2>
      <div class="dh-month-nav">
        <button type="button" id="dhPrevMonth" aria-label="Previous month"><i data-lucide="chevron-left"></i></button>
        <span id="dhMonthName">Loading…</span>
        <button type="button" id="dhNextMonth" aria-label="Next month"><i data-lucide="chevron-right"></i></button>
      </div>
      <div class="dh-calendar" id="dhCalendar" aria-label="Duty dates"></div>
      <div class="dh-legend"><div class="dh-key"><span></span> Duty Recorded</div><div class="dh-key sel"><span></span> Selected Date</div></div>
    </section>
    <section class="dh-panel" aria-label="Daily Cashier Duty Summary">
      <h2 class="dh-day-heading">Summary of the Day <time id="dhDateTitle">—</time></h2>
      <div class="dh-subheading">All Cashiers</div>
      <div id="dhDaily" aria-live="polite" class="text-center text-muted">Loading…</div>
    </section>
  </div>
</div>
<div class="modal fade duty-history" id="dhDetailsModal" tabindex="-1" aria-labelledby="dhDetailsTitle" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header"><h2 class="modal-title fs-5" id="dhDetailsTitle">Duty Details</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
      <div class="modal-body dh-modal-body" id="dhDetailsBody"></div>
      <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button><button class="btn btn-primary" id="dhPrintDetails" type="button"><i data-lucide="printer"></i> Print Details</button></div>
    </div>
  </div>
</div>
<script>
(function(){
'use strict';
const el=id=>document.getElementById(id);
const params=new URLSearchParams(location.search);
function todayLocal(){const parts=new Intl.DateTimeFormat('en-GB',{timeZone:'Asia/Kolkata',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());const m={};parts.forEach(x=>{m[x.type]=x.value;});return m.year+'-'+m.month+'-'+m.day;}
const initDate=/^\d{4}-\d{2}-\d{2}$/.test(params.get('date')||'')?params.get('date'):AppRuntime.workingDate();
let selectedDate=initDate,viewMonth=initDate.slice(0,7),lastData=null,lastDetail=null,busy=false,reqId=0;
const fmtDate=s=>{const a=String(s||'').split('-');if(a.length!==3)return '—';const d=new Date(Date.UTC(Number(a[0]),Number(a[1])-1,Number(a[2])));return new Intl.DateTimeFormat('en-GB',{day:'numeric',month:'short',year:'numeric',timeZone:'UTC'}).format(d);};
const fmtTime=s=>{if(!s)return '—';const time=String(s).split(' ')[1];if(!time)return '—';const m=/^(\d{2}):(\d{2})/.exec(time);if(!m)return time;let h=Number(m[1]);return (h%12||12)+':'+m[2]+' '+(h>=12?'PM':'AM');};
const fmtQty=n=>n===null||n===undefined?'—':Number(n).toLocaleString('en-IN',{minimumFractionDigits:3,maximumFractionDigits:3});
const fmtMeter=n=>n===null||n===undefined?'—':Number(n).toFixed(3);
const fmtMoney=n=>n===null||n===undefined?'—':'₹ '+Number(n).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
const make=(tag,cls,text)=>{const x=document.createElement(tag);if(cls)x.className=cls;if(text!==undefined)x.textContent=String(text);return x;};
const icon=(name)=>{const x=make('i');x.setAttribute('data-lucide',name);return x;};
const icons=()=>{if(window.lucide)window.lucide.createIcons();};
const error=msg=>{const x=el('dhError');x.textContent=msg||'';x.hidden=!msg;};
const api=(query)=>App.api('api/cashier-duty-history.php?'+query);
const historyToast=txt=>window.showToast?.(txt,{type:'danger',duration:0,title:'Duty History Error'});
const setBusy=v=>{busy=v;el('dhPrevMonth').disabled=v;el('dhNextMonth').disabled=v;};
function renderCalendar(data){
 const [y,m]=viewMonth.split('-').map(Number);const start=new Date(y,m-1,1).getDay();const days=new Date(y,m,0).getDate();
 el('dhMonthName').textContent=new Intl.DateTimeFormat('en-GB',{month:'long',year:'numeric'}).format(new Date(y,m-1,1));
 const cal=el('dhCalendar');cal.replaceChildren();
 for(const name of ['SUN','MON','TUE','WED','THU','FRI','SAT'])cal.append(make('div','dh-week',name));
 for(let i=0;i<start;i++)cal.append(make('span','dh-empty'));
 for(let day=1;day<=days;day++){
   const iso=viewMonth+'-'+String(day).padStart(2,'0');const has=!!data.marked?.[iso]?.count;
   const btn=make('button','dh-date'+(has?' has-duty':'')+(selectedDate===iso?' selected':''),day);
   btn.type='button';btn.title=has?(data.marked[iso].count+' duty record(s)'):'No duty recorded';btn.setAttribute('aria-label',fmtDate(iso)+(has?', duty recorded':''));
   btn.setAttribute('aria-pressed',String(selectedDate===iso));
   if(has)btn.append(make('span','dh-day-dot'));
   btn.addEventListener('click',()=>{if(busy||selectedDate===iso)return;selectedDate=iso;load();});cal.append(btn);
 }
 const total=start+days;for(let i=total;i<Math.ceil(total/7)*7;i++)cal.append(make('span','dh-empty'));
}
function action(label,symbol,kind,handler,disabled=false){const b=make('button','dh-action '+kind);b.type='button';b.title=label;b.disabled=disabled;b.append(icon(symbol),make('span','',label));b.addEventListener('click',handler);return b;}
function renderDay(data){
 el('dhDateTitle').textContent=fmtDate(selectedDate);
 const root=el('dhDaily');root.replaceChildren();
 const records=Array.isArray(data.records)?data.records:[];
 const shifts=(Array.isArray(data.shifts)?data.shifts:[]).map(x=>({...x}));
 for(const r of records){if(!shifts.some(s=>s.id===r.work_shift_id))shifts.push({id:r.work_shift_id,name:r.shift});}
 if(shifts.length===0){root.append(make('div','dh-no-data','No Duty Found'));return;}
 for(const shift of shifts){
  const group=make('div','dh-shift-group');const head=make('h3','dh-shift-title',shift.name);group.append(head);
  const entries=records.filter(x=>x.work_shift_id===shift.id);
  if(!entries.length){group.append(make('p','dh-no-data','No Duty Found'));root.append(group);continue;}
  const table=make('table','dh-table');const thead=make('thead');const trh=make('tr');
  ['Cashier','Duty Started','Actions'].forEach(s=>trh.append(make('th','',s)));thead.append(trh);table.append(thead);
  const tbody=make('tbody');
  for(const item of entries){
   const row=make('tr');const tdName=make('td');
   const name=make('span','dh-name',item.cashier);tdName.append(name,make('br'));
   const pending=item.status==='Completed'&&!item.finalized;
   const state=make('span','dh-status '+(item.status==='Completed'?'closed':'open'),pending?'Reconciliation Pending':item.status);
   tdName.append(state);
   const tdTime=make('td');tdTime.append(make('div','','Start: '+fmtDate(String(item.started_at).slice(0,10))+' '+fmtTime(item.started_at)),make('div','small text-muted',item.ended_at?'End: '+fmtDate(String(item.ended_at).slice(0,10))+' '+fmtTime(item.ended_at):'Still open'));
   const tdActions=make('td');const wrap=make('div','dh-actions');
   const permissions=(data.allowed_actions||[]).map(Number);
   const canEditOpen=item.status==='On Duty' && [1,3].every(a=>permissions.includes(a));
   const canEditClosed=item.status==='Completed' && item.finalized && [1,3,12,45].every(a=>permissions.includes(a));
   const edit=action('Edit Duty','square-pen','edit',()=>{
     if(canEditClosed){openDetails(item.ref,true);return;}
     if(!canEditOpen)return;
     if(!AppRuntime.setWorkingDate(data.date||selectedDate)){historyToast('Unable to select the duty working date. Set it in the header and retry.');return;}
     location.href='cashier-shift-closing.php?shift_ref='+encodeURIComponent(item.ref);
   },!canEditOpen&&!canEditClosed);
   edit.title=canEditClosed?'Edit completed duty — reopen for correction':canEditOpen?'Edit ongoing duty':item.status==='Cancelled'?'Cancelled duties cannot be edited':item.status==='Completed'&&!item.finalized?'No finalized reconciliation. Review View Details.':'Missing permission to edit or reopen duty';
   wrap.append(action('Print Summary','printer','summary',()=>printRecord(item.ref,false)),
               action('Print Details','printer','detail',()=>printRecord(item.ref,true)),
               action('View Details','eye','view',()=>openDetails(item.ref)),edit);
   tdActions.append(wrap);row.append(tdName,tdTime,tdActions);tbody.append(row);
  }
  table.append(tbody);const scroll=make('div','dh-table-scroll');scroll.append(table);group.append(scroll);root.append(group);
 }
 icons();
}
async function load(){
 const seq=++reqId;error('');setBusy(true);
 try{
 const res=await api('operation=calendar&month='+encodeURIComponent(viewMonth)+'&date='+encodeURIComponent(selectedDate));
 if(seq!==reqId)return;lastData=res.data||{};renderCalendar(lastData);renderDay(lastData);
 }catch(e){if(seq!==reqId)return;error(e.message||'Unable to load duty history.');historyToast(e.message||'Unable to load duty history.');el('dhDaily').replaceChildren(make('p','dh-no-data','Unable to load duty records.'));}
 finally{if(seq===reqId)setBusy(false);}
}
function moveMonth(delta){if(busy)return;const [y,m]=viewMonth.split('-').map(Number);const newDt=new Date(y,m-1+delta,1);viewMonth=newDt.getFullYear()+'-'+String(newDt.getMonth()+1).padStart(2,'0');selectedDate=viewMonth+'-01';load();}
async function getDetails(ref){const res=await api('operation=details&shift_ref='+encodeURIComponent(ref));return res.data||{};}
const detailField=(name,val)=>{const x=make('div','dh-detail-row');x.append(make('small','',name),make('strong','',val));return x;};
function tableFor(cols,rows){const tab=make('table','dh-detail-table');const head=make('thead'),tr=make('tr');cols.forEach(c=>tr.append(make('th','',c)));head.append(tr);tab.append(head);const body=make('tbody');rows.forEach(arr=>{const r=make('tr');arr.forEach(v=>r.append(make('td','',v)));body.append(r);});tab.append(body);const wrap=make('div','table-responsive');wrap.append(tab);return wrap;}
const gunColumns=['Gun','Fuel','Opening','Closing','Testing','Sales Qty (L)','Sales Amount'];
const creditColumns=['Slip No','Credit Customer Name','Qty (L)','Rate','Amount'];
function gunReportRows(d){
 const guns=d.guns||[];
 const rows=guns.map(g=>[g.name,g.fuel,fmtMeter(g.opening),fmtMeter(g.closing),fmtQty(g.testing),fmtQty(g.sales_qty),fmtMoney(g.sales_amount)]);
 if(guns.length&&guns.every(g=>g.sales_qty!=null&&g.sales_amount!=null)&&d.fuel_sales_qty!=null&&d.fuel_sales_amount!=null){rows.push(['Total Fuel Sales','','','','',fmtQty(d.fuel_sales_qty),fmtMoney(d.fuel_sales_amount)]);}
 return rows;
}
const collectionReportRows=d=>(d.breakdown||[]).map(t=>[t.name,t.amount==null?'—':(t.effect===-1&&Number(t.amount)!==0?'− ':t.effect===1&&Number(t.amount)!==0?'+ ':'')+fmtMoney(t.effect?Math.abs(Number(t.amount)):t.amount)]);
const creditReportRows=d=>(d.credit_lines||[]).map(x=>[x.ref||'—',x.customer_name||'—',fmtQty(x.qty),fmtMoney(x.rate),fmtMoney(x.amount)]);
function printTable(title,columns,rows){return '<h2>'+escapeHtml(title)+'</h2><table><thead><tr>'+columns.map(x=>'<th>'+escapeHtml(x)+'</th>').join('')+'</tr></thead><tbody>'+rows.map(row=>'<tr>'+row.map(x=>'<td>'+escapeHtml(x)+'</td>').join('')+'</tr>').join('')+'</tbody></table>';}
function showDetails(d,editMode=false){const b=el('dhDetailsBody');b.replaceChildren();el('dhDetailsTitle').textContent=d.cashier+' – '+d.shift;
 const fields=make('div','dh-detail-grid');
 [['Cashier',d.cashier],['Duty Date',fmtDate(d.date)],['Shift',d.shift],['Duty Status',d.status],['Started',d.started_at],['Ended',d.ended_at||'Still on duty'],['Net Collection Due',d.finalized?fmtMoney(d.expected):'Not finalized'],['Actual Received',d.finalized?fmtMoney(d.declared):'Not finalized'],['Difference (+ Excess / − Shortage)',d.finalized?fmtMoney(d.difference):'Not finalized']].forEach(([a,v])=>fields.append(detailField(a,v)));
 b.append(fields,make('h3','fs-6 mt-4','Assigned Guns'),tableFor(gunColumns,gunReportRows(d)));
 if(d.finalized){b.append(make('h3','fs-6 mt-4','Amounts You Should Receive'),tableFor(['Particulars','Amount'],collectionReportRows(d)));b.append(make('h3','fs-6 mt-4','Declared Payment Methods'),tableFor(['Method','Amount'],(d.tenders||[]).map(t=>[t.name,fmtMoney(t.amount)])));if(d.cash_handovers!=null)b.append(make('p','small text-muted mt-2','Cash handovers (included in actual receipts): '+fmtMoney(d.cash_handovers)));if((d.credit_lines||[]).length)b.append(make('h3','fs-6 mt-4','Credit Sales'),tableFor(creditColumns,creditReportRows(d)));
 if((d.lube_lines||[]).length)b.append(make('h3','fs-6 mt-4','Lubricant Sales'),tableFor(['Product','Qty','Rate','Amount'],d.lube_lines.map(x=>[x.name,x.qty,fmtMoney(x.rate),fmtMoney(x.amount)])));
 if(d.notes)b.append(make('p','mt-3','Notes: '+d.notes));}
 if(d.finalized && [1,3,12,45].every(a=>(lastData?.allowed_actions||[]).map(Number).includes(a))){
   const panel=make('div','border rounded p-3 mt-3');panel.append(make('h3','fs-6','Reopen Finalized Duty for Correction'));
   panel.append(make('p','small text-muted','Use only if the recorded duty is incorrect. Reopening temporarily removes the final reconciliation, preserves actual receipts and meter inputs, and requires End Duty again. Locked days, conflicting duties and inconsistent reconciliation records can prevent reopening. Subsequent meter readings must remain consistent.'));
   const reason=make('textarea','form-control mb-2');reason.placeholder='Reason for correction (5–255 characters)';reason.maxLength=255;reason.rows=2;panel.append(reason);
   const label=make('label','d-flex gap-2 align-items-start mb-2 small');const confirm=make('input','form-check-input');confirm.type='checkbox';label.append(confirm,make('span','','I confirm the final reconciliation must be reopened and reviewed before posting again.'));panel.append(label);
   const button=make('button','btn btn-warning btn-sm','Reopen for Correction');button.type='button';panel.append(button);
   button.addEventListener('click',async()=>{if(reason.value.trim().length<5||!confirm.checked){historyToast('Enter a correction reason and confirm the reopening.');return;}if(!AppRuntime.setWorkingDate(d.date)){historyToast('Unable to select the duty working date. Set it in the header and retry.');return;}button.disabled=true;
     try{const result=await App.api('api/cashier-shift-closing.php',{method:'POST',body:{operation:'reopen_completed',shift_ref:d.ref,previous_end:d.ended_at,revision:d.reopen_revision,reason:reason.value.trim(),confirm_reopen:true}});window.showToast?.(result.message,{type:'success',duration:5});
       // Open the duty on its original date, not the browser's current date.
       AppRuntime.setWorkingDate(result.data.duty_date);location.href='cashier-shift-closing.php?shift_ref='+encodeURIComponent(result.data.shift_ref);
     }catch(e){historyToast(e.message||'Unable to reopen duty.');button.disabled=false;}
   });if(editMode){b.prepend(panel);b.scrollTop=0;}else{b.append(panel);}
 }
 if(!d.finalized)b.append(make('p','alert alert-warning mt-3',d.status==='Completed'?'Reconciliation pending: the recorded duty has no finalized financial reconciliation. Review actual readings and collections before treating sales as final.':'Final reconciliation is not available for this duty.'));
 icons();
}
async function openDetails(ref,editMode=false){el('dhDetailsTitle').textContent=editMode?'Edit Duty':'Duty Details';el('dhDetailsBody').textContent='Loading…';lastDetail=null;bootstrap.Modal.getOrCreateInstance(el('dhDetailsModal')).show();try{const d=await getDetails(ref);lastDetail=d;showDetails(d,editMode);}catch(e){el('dhDetailsBody').textContent=e.message||'Unable to load duty details.';historyToast(e.message||'Unable to load duty details.');}}
function escapeHtml(value){return String(value??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
function printMarkup(d,detailed){
 const station=String(d.company_name||d.branch_name||'Fuel Station').trim();
 const branch=String(d.branch_name||'').trim();
 const stationSub=branch&&branch!==station?'<div class="branch">'+escapeHtml(branch)+'</div>':'';
 const field=(label,val)=>'<div class="field"><span>'+escapeHtml(label)+'</span><strong>'+escapeHtml(val??'—')+'</strong></div>';
 const fields=[field('Cashier',d.cashier),field('Duty Date',fmtDate(d.date)),field('Shift',d.shift),field('Status',d.status),
   field('Started',d.started_at||'—'),field('Ended',d.ended_at||'On Duty')].join('');
 const delta=Number(d.difference),diffLabel=!d.finalized?'Difference':delta<0?'Cashier Shortage':delta>0?'Cashier Excess':'Balanced';
 const metric=(label,val,style='')=>'<div class="metric '+style+'"><span>'+escapeHtml(label)+'</span><strong>'+escapeHtml(val)+'</strong></div>';
 const totals=metric('Net Collection Due',d.finalized?fmtMoney(d.expected):'Not finalized')+
   metric('Actual Received',d.finalized?fmtMoney(d.declared):'Not finalized')+
   metric(diffLabel,d.finalized?fmtMoney(Math.abs(delta)):'Not finalized',d.finalized?(delta<0?'shortage':'excess'):'');
 let extra=printTable('Gun Readings & Fuel Sales',gunColumns,gunReportRows(d));
 if(d.finalized){
   const breakdownRows=collectionReportRows(d);
   const breakdown=printTable('Net Collection Breakdown',['Particulars','Amount'],breakdownRows.length?breakdownRows:[['Breakdown unavailable','—']]);
   const payments=(d.tenders||[]).map(t=>[t.name,fmtMoney(t.amount)]);
   if(payments.length)payments.push(['Total Received (saved)',fmtMoney(d.declared)]);
   const paymentTable=printTable('Payment Summary',['Payment Method','Amount'],payments.length?payments:[['Declarations unavailable','—']]);
   const cashRows=[['Cash Received / Handovers',fmtMoney(d.cash_handovers)],['Counted Cash',fmtMoney(d.cash_counted)],['Cash Without Denominations',fmtMoney(d.cash_uncounted)]];
   const cashTable=printTable('Cash Summary',['Particulars','Amount'],cashRows);
   const counts=Array.isArray(d.cash_denominations)?d.cash_denominations:[];
   const denominationTable=counts.length?printTable('Cash Denominations',['Denom.','Count','Amount'],counts.map(x=>[fmtMoney(x.value),String(x.count),fmtMoney(Number(x.value)*Number(x.count))])):
     '<p class="mini-note">Cash denominations: '+(Array.isArray(d.cash_denominations)?'None recorded.':'Unavailable for this saved duty.')+'</p>';
   extra+='<div class="financial-grid"><section>'+breakdown+'</section><section>'+paymentTable+cashTable+denominationTable+'<p class="mini-note">Cash handovers are included in actual receipts; not added again.</p></section></div>';
   if((d.credit_lines||[]).length)extra+=printTable('Credit Sales',creditColumns,creditReportRows(d));
   if((d.lube_lines||[]).length)extra+=printTable('Lubricant Sales',['Product','Qty','Rate','Amount'],d.lube_lines.map(x=>[x.name,fmtQty(x.qty),fmtMoney(x.rate),fmtMoney(x.amount)]));
   if(d.notes)extra+='<p class="notes"><strong>Notes:</strong> '+escapeHtml(d.notes)+'</p>';
 }else{
   extra+='<p class="notes">Final reconciliation is not available for this duty. Unverified sales and cash values are shown as —.</p>';
 }
 return '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>'+escapeHtml(d.cashier)+' – Duty '+(detailed?'Details':'Summary')+'</title><style>'+
 `@page{size:A4 portrait;margin:8mm}
 *{box-sizing:border-box}
 html,body{margin:0;padding:0;color:#142b37;font:9pt/1.2 Arial,sans-serif;background:#f3f5f7}
 .sheet{width:194mm;max-width:100%;margin:8mm auto;padding:0;background:white}
 header{text-align:center;padding:2mm 0 2.5mm;border-bottom:1.5pt solid #196477;margin-bottom:2.5mm}
 h1{font-size:16pt;line-height:1.15;margin:0 0 1mm;overflow-wrap:anywhere}
 .branch{font-size:10pt;color:#475761;font-weight:600;margin:0 0 1mm}
 .report-title{font-size:10pt;font-weight:700;text-transform:uppercase;letter-spacing:.3pt}
 .meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1mm 4mm;margin-bottom:2mm}
 .field{display:flex;align-items:baseline;justify-content:space-between;gap:2mm;border-bottom:0.5pt solid #d5dce0;padding:1mm 0;min-width:0}
 .field span{color:#43525a;flex:0 0 auto}.field strong{text-align:right;overflow-wrap:anywhere;min-width:0}
 .totals{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));border:0.7pt solid #a9b9bf;margin:2mm 0 3mm;break-inside:avoid}
 .metric{display:flex;flex-direction:column;gap:1mm;padding:1.8mm 2mm;border-right:.5pt solid #a9b9bf;min-width:0}
 .metric:last-child{border-right:0}.metric span{font-size:8pt;color:#42525a}.metric strong{font-size:11pt;overflow-wrap:anywhere}
 .excess strong{color:#15803d}.shortage strong{color:#b91c1c}
 h2{font-size:10pt;line-height:1.2;margin:2.5mm 0 1mm;break-after:avoid}
 table{width:100%;border-collapse:collapse;margin:0 0 1.8mm;table-layout:auto;font-size:8.25pt;line-height:1.18}
 td,th{border:.5pt solid #acb8be;padding:1.05mm 1.3mm;text-align:left;vertical-align:top;overflow-wrap:anywhere}
 thead th{background:#dceef2;font-weight:700}
 thead{display:table-header-group}tr{break-inside:avoid}
 td:last-child,th:last-child{text-align:right}
 .financial-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:2.8mm;align-items:start}
 .financial-grid section{min-width:0}.financial-grid td:last-child,.financial-grid th:last-child{white-space:nowrap}
 .mini-note{font-size:7.5pt;color:#52636b;margin:1mm 0 2mm;overflow-wrap:anywhere}
 .notes{margin:2mm 0;white-space:pre-wrap;overflow-wrap:anywhere}
 @media screen{.sheet{padding:4mm;width:202mm;box-shadow:0 1px 9px #bac5cd}}
 @media print{html,body{background:#fff;font-size:9pt}.sheet{width:194mm;max-width:none;margin:0 auto;padding:0;box-shadow:none;zoom:var(--print-zoom,1)}thead th,.metric strong{print-color-adjust:exact;-webkit-print-color-adjust:exact}}
 `+'</style></head><body><main class="sheet" id="dutyPrintSheet"><header><h1>'+escapeHtml(station)+'</h1>'+stationSub+'<div class="report-title">Cashier Duty '+(detailed?'Details':'Summary')+'</div></header><div class="meta">'+fields+'</div><div class="totals">'+totals+'</div>'+extra+'</main></body></html>';
}
function fitDutyPrint(w){
 const sheet=w.document.getElementById('dutyPrintSheet');if(!sheet)return;
 // Measure at the A4 printable width. Use a conservative 278mm height for print margins.
 const oldStyle=sheet.getAttribute('style');
 sheet.style.setProperty('width','194mm');sheet.style.setProperty('padding','0');sheet.style.setProperty('max-width','none');
 const height=sheet.getBoundingClientRect().height;
 if(oldStyle===null)sheet.removeAttribute('style');else sheet.setAttribute('style',oldStyle);
 const available=278*96/25.4;
 // Keep very long duties readable instead of hiding lines or shrinking into tiny type.
 const zoom=height>available?Math.max(.72,Math.min(1,available/height)):1;
 sheet.style.setProperty('--print-zoom',String(zoom));
}
async function printRecord(ref,detailed){
 const w=window.open('about:blank','_blank');if(!w){error('Allow pop-ups to print duty records.');return;}
 w.document.write('<p style="font:16px Arial;padding:20px">Preparing duty report…</p>');w.document.close();
 try{const d=await getDetails(ref);w.document.open();w.document.write(printMarkup(d,detailed));w.document.close();if(w.document.fonts?.ready)await w.document.fonts.ready;fitDutyPrint(w);w.focus();w.print();}
 catch(e){w.document.open();w.document.write('<p>Unable to load report. Please close this window.</p>');w.document.close();error(e.message||'Unable to print report.');historyToast(e.message||'Unable to print report.');}
}
document.addEventListener('DOMContentLoaded',()=>{
 if(!window.App){error('Application scripts failed to load.');return;}
 el('dhPrevMonth').addEventListener('click',()=>moveMonth(-1));el('dhNextMonth').addEventListener('click',()=>moveMonth(1));
 el('dhPrintDetails').addEventListener('click',()=>{if(lastDetail)printRecord(lastDetail.ref,true);});
 load();icons();
});
})();
</script>
</section>
<?php require __DIR__ . '/include/footer.php'; ?>
</main></div>
</body></html>
