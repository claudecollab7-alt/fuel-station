<?php
/** Fuel Station ERP | Cashiers On Duty. Uses the current ERP theme and shared global toaster. */
declare(strict_types=1);
header('Cache-Control: no-store, private');
require_once __DIR__.'/include/web-config.php';
$pageTitle='Cashiers On Duty';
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
/* Cashier duty page: all colors come from the existing ERP root CSS. */
#codPage{max-width:1580px;margin:0 auto;color:var(--ui-text)}
#codPage .cod-topline{display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:16px;margin-bottom:16px}
#codPage .cod-top-title{display:flex;align-items:center;gap:11px;min-width:0}
#codPage .cod-title-mark{width:42px;height:42px;flex:none;display:grid;place-items:center;border:1px solid var(--ui-brand-border);border-radius:var(--radius-sm);background:var(--ui-brand-soft);color:var(--primary)}
#codPage .cod-title-mark svg{width:21px;height:21px}
#codPage .cod-topline h1{font-size:22px;font-weight:750;margin:0;letter-spacing:-.03em;line-height:1.25;color:var(--ui-text)}
#codPage .cod-asof{display:block;margin-top:4px;font-size:11px;font-weight:500;color:var(--ui-muted)}
#codPage .cod-history-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;white-space:nowrap}
#codPage .cod-panel{border:1px solid var(--ui-border);background:var(--ui-surface);border-radius:var(--radius-sm);box-shadow:var(--ui-shadow-xs);overflow:hidden;margin-bottom:21px}
#codPage .cod-panel-inner{padding:14px}
#codPage .cod-panel-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:14px 16px;background:var(--ui-surface);border-bottom:1px solid var(--ui-border)}
#codPage .cod-panel-head h2{margin:0;color:var(--ui-text);font-size:17px;line-height:1.25;font-weight:750}
#codPage .cod-give-title{display:flex;align-items:center;gap:9px}
#codPage .cod-give-title svg{width:19px;height:19px;color:var(--primary)}
#codPage .cod-table-wrap{width:100%;overflow-x:auto}
#codPage .cod-table{width:100%;border-collapse:separate;border-spacing:0;margin:0;color:var(--ui-text);font-size:12.5px}
#codPage .cod-table th{background:var(--ui-table-head-bg);color:var(--ui-text-2);font-size:11px;font-weight:750;letter-spacing:.012em;padding:11px 13px;border-bottom:1px solid var(--ui-border);white-space:nowrap}
#codPage .cod-table td{padding:11px 13px;background:var(--ui-surface);border-bottom:1px solid var(--ui-border);vertical-align:middle}
#codPage .cod-table tbody tr:last-child td{border-bottom:0}
#codPage .cod-table tbody tr:hover td{background:var(--ui-table-hover-bg)}
#codPage .cod-table .cod-index{width:68px;text-align:center;color:var(--ui-muted)}
#codPage .cod-table .cod-date{width:154px;white-space:nowrap}
#codPage .cod-table .cod-status{width:125px;text-align:center}
#codPage .cod-cashier-link{display:inline-flex;align-items:center;gap:10px;text-decoration:none;color:var(--primary);font-weight:720}
#codPage .cod-cashier-link:hover{text-decoration:underline}
#codPage .cod-cashier-link svg{width:16px;height:16px;flex:none}
#codPage .cod-avatar{width:42px;height:42px;flex:none;border-radius:50%;background:var(--ui-brand-soft);border:1px solid var(--ui-brand-border);display:grid;place-items:center;overflow:hidden}
#codPage .cod-avatar img{width:100%;height:100%;object-fit:contain;padding:3px}
#codPage .cod-gun-list{display:flex;flex-wrap:wrap;gap:6px}
#codPage .cod-gun-pill{display:inline-flex;align-items:center;gap:6px;padding:4px 8px 4px 5px;background:var(--ui-surface-2);border:1px solid var(--ui-border);border-radius:7px;font-size:11.5px;white-space:nowrap}
#codPage .cod-gun-pill img{width:18px;height:18px;object-fit:contain}
#codPage .cod-status-pill{display:inline-flex;align-items:center;gap:5px;padding:5px 9px;background:color-mix(in srgb,var(--success) 9%,var(--ui-surface));color:var(--success);border:1px solid color-mix(in srgb,var(--success) 25%,var(--ui-border));border-radius:99px;font-size:11px;font-weight:700;white-space:nowrap}
#codPage .cod-status-pill:before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
#codPage .cod-duty-date{font-weight:700;color:var(--ui-text)}
#codPage .cod-duty-shift{font-size:11px;color:var(--ui-muted);margin-top:3px}
#codPage .cod-assign-body{display:grid;grid-template-columns:minmax(0,1fr) 86px minmax(0,1fr);gap:13px;align-items:start;padding:15px}
#codPage .cod-assignment-side{min-width:0;border:1px solid var(--ui-border);background:var(--ui-surface);border-radius:var(--radius-sm);overflow:hidden}
#codPage .cod-assignment-head{min-height:52px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;padding:10px 13px;background:var(--ui-surface-2);border-bottom:1px solid var(--ui-border)}
#codPage .cod-assignment-head h3{margin:0;font-size:14px;font-weight:750;color:var(--ui-text)}
#codPage .cod-count{display:inline-grid;min-width:24px;height:24px;place-items:center;padding:0 6px;background:var(--ui-brand-soft);border:1px solid var(--ui-brand-border);border-radius:7px;color:var(--primary);font-size:10px;font-weight:750}
#codPage .cod-employee-table,#codPage .cod-gun-table{font-size:12px}
#codPage .cod-employee-table th,#codPage .cod-gun-table th{padding:9px 12px}
#codPage .cod-employee-table td,#codPage .cod-gun-table td{padding:9px 12px}
#codPage .cod-employee-table .cod-avatar{width:32px;height:32px}
#codPage .cod-person-pick{display:flex;align-items:center;gap:9px;cursor:pointer;margin:0;font-weight:650}
#codPage .cod-person-pick input{flex:none;margin:0;accent-color:var(--primary)}
#codPage .cod-person-pick:has(input:disabled){opacity:.68;cursor:not-allowed}
#codPage .cod-person-pick span:last-child{min-width:0;overflow-wrap:anywhere}
#codPage .cod-employee-state{font-size:11px;white-space:nowrap;color:var(--ui-text-2)}
#codPage .cod-employee-state.is-duty{color:var(--success);font-weight:700}
#codPage .cod-gun-select{display:flex;align-items:center;gap:7px;cursor:pointer;margin:0;font-weight:600}
#codPage .cod-gun-select input{flex:none;margin:0;accent-color:var(--primary)}
#codPage .cod-gun-select img{width:22px;height:22px;object-fit:contain;flex:none}
#codPage .cod-gun-select:has(input:disabled){opacity:.65;cursor:not-allowed}
#codPage .cod-gun-meta{display:block;padding-left:30px;color:var(--ui-muted);font-size:10px;margin-top:3px}
#codPage .cod-gun-table .cod-gun-reading{width:100%;min-width:120px;max-width:200px;min-height:32px;padding:5px 9px;font-size:12px}
#codPage .cod-shift-control{display:flex;align-items:center;gap:11px;padding:12px;border-top:1px solid var(--ui-border)}
#codPage .cod-shift-control label{font-size:12px;font-weight:700;white-space:nowrap}
#codPage .cod-shift-control select{width:100%;max-width:260px;font-size:12px}
#codPage .cod-give-arrow{align-self:center;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:7px;padding:15px 0;color:var(--success)}
#codPage .cod-give-arrow-icon{width:52px;height:52px;background:color-mix(in srgb,var(--success) 12%,var(--ui-surface));border-radius:50%;display:grid;place-items:center}
#codPage .cod-give-arrow-icon svg{width:29px;height:29px;stroke-width:2.8}
#codPage .cod-give-arrow span{font-size:11px;font-weight:750;white-space:nowrap}
#codPage .cod-assign-actions{display:flex;justify-content:center;padding:0 15px 17px}
#codPage .cod-give-button{min-width:190px;display:inline-flex;gap:8px;align-items:center;justify-content:center}
#codPage .cod-give-button svg{width:17px;height:17px}
#codPage .cod-empty{text-align:center;padding:24px 14px;color:var(--ui-muted);font-size:12px}
#codPage .cod-tools-btn{display:inline-flex;align-items:center;justify-content:center;width:32px;height:32px;padding:0;border:1px solid var(--ui-border);background:var(--ui-surface);border-radius:var(--ui-control-radius);color:var(--primary)}
#codPage .cod-tools-btn:hover{background:var(--ui-brand-soft);border-color:var(--ui-brand-border)}
#codPage .cod-tools-btn svg{width:16px;height:16px}
#codPage .cod-notice{margin:12px 14px 0}
@media(max-width:1090px){#codPage .cod-assign-body{grid-template-columns:minmax(0,1fr);gap:6px}#codPage .cod-give-arrow{padding:5px 0;gap:3px}#codPage .cod-give-arrow-icon{width:36px;height:36px}#codPage .cod-give-arrow-icon svg{width:22px;height:22px;transform:rotate(90deg)}#codPage .cod-give-arrow span{display:none}}
@media(max-width:600px){#codPage .cod-topline{grid-template-columns:minmax(0,1fr);gap:12px}#codPage .cod-topline h1{font-size:19px}#codPage .cod-history-btn{justify-self:start}#codPage .cod-panel-inner{padding:9px}#codPage .cod-panel-head{padding:12px}#codPage .cod-assign-body{padding:9px}#codPage .cod-table th,#codPage .cod-table td{padding:9px}#codPage .cod-table .cod-date{min-width:115px}#codPage .cod-table .cod-status{min-width:95px}#codPage .cod-shift-control{flex-wrap:wrap}#codPage .cod-shift-control select{max-width:none}}
</style>
</head><body>
<div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage">
<?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/layout.js"></script>
<script src="assets/js/global-select.js"></script>

<div id="codPage">
 <div class="cod-topline">
  <div class="cod-top-title">
   <span class="cod-title-mark"><i data-lucide="users-round"></i></span>
   <div><h1>Who Are the Cashiers On Duty?</h1><span class="cod-asof" id="codDayLabel"></span></div>
  </div>
  <button id="codHistoryButton" type="button" class="btn btn-outline-primary cod-history-btn" disabled><i data-lucide="history"></i> Duty History</button>
 </div>
 <section class="cod-panel" aria-label="Cashiers on duty">
  <div id="codNotice" class="alert alert-warning cod-notice" role="alert" hidden></div>
  <div class="cod-panel-inner">
   <div id="codActiveBody" class="cod-table-wrap"><div class="cod-empty">Loading active duties...</div></div>
  </div>
 </section>
 <section class="cod-panel" aria-labelledby="codAssignTitle">
    <div class="cod-panel-head"><h2 id="codAssignTitle" class="cod-give-title"><i data-lucide="fuel"></i> Give Guns to Cashier</h2></div>
  <div class="cod-assign-body">
   <div class="cod-assignment-side">
    <div class="cod-assignment-head"><h3>Cashier List</h3><span class="cod-count" id="codEmployeeCount">0</span></div>
    <div class="cod-table-wrap"><table class="cod-table cod-employee-table">
     <thead><tr><th>Name</th><th>Status</th></tr></thead>
     <tbody id="codEmployeeRows"><tr><td colspan="2" class="cod-empty">Loading employees...</td></tr></tbody>
    </table></div>
    <div class="cod-shift-control"><label for="codShift">Shift</label><select id="codShift" class="form-select"><option value="">Select shift</option></select></div>
   </div>
   <div class="cod-give-arrow" aria-hidden="true"><div class="cod-give-arrow-icon"><i data-lucide="arrow-right"></i></div><span>Give Duty</span></div>
   <div class="cod-assignment-side">
    <div class="cod-assignment-head">
     <h3>Available Guns <span class="cod-count" id="codGunCount">0</span></h3>
     <button id="codOpeningButton" class="cod-tools-btn" type="button" disabled title="Change opening readings" aria-label="Change opening readings"><i data-lucide="settings-2"></i></button>
    </div>
    <div class="cod-table-wrap"><table class="cod-table cod-gun-table">
     <thead><tr><th><label class="cod-gun-select"><input type="checkbox" id="codSelectAll" title="Select all available guns"> Gun (select all)</label></th><th>Opening Reading</th></tr></thead>
     <tbody id="codGunRows"><tr><td colspan="2" class="cod-empty">Loading guns...</td></tr></tbody>
    </table></div>
   </div>
  </div>
  <div class="cod-assign-actions"><button class="btn btn-success cod-give-button" type="button" id="codGiveDuty" disabled><i data-lucide="check-circle-2"></i> Yes – Give Duty</button></div>
 </section>
</div>
<?php require __DIR__.'/model/cashiers-on-duty-modals.php'; ?>
<script>
(function(){
 'use strict';
 const el=id=>document.getElementById(id);
 const state={employees:[],guns:[],tanks:[],shifts:[],duties:[],actions:[],closingAllowed:false,historyAllowed:false,revision:'',today:'',dutyDate:'',busy:false,
              importReady:false,historyDate:''};
 let historyAutoOpened=false, loadSequence=0;
 const allowed=id=>state.actions.includes(id);
 const node=(tag,cl,text)=>{const n=document.createElement(tag);if(cl)n.className=cl;if(text!==undefined)n.textContent=String(text);return n;};
 const icons=()=>{if(window.lucide)window.lucide.createIcons();};
 const toast=(txt,type='success')=>{if(window.showToast)window.showToast(String(txt),{type,duration:type==='danger'?0:type==='warning'?8:3,title:type==='danger'?'Cashier Duty Error':undefined});};
 const msg=(id,text)=>{let n=el(id);if(!n)return;n.textContent=text||'';n.hidden=!text;};
 const modal=id=>bootstrap.Modal.getOrCreateInstance(el(id));
 function setBusy(b){state.busy=!!b;el('codShift').disabled=b;
   const p=selectedEmployee(), existing=matchingDuty(p), canAdd=allowed(25)&&validWindow()&&(p?p.attendance_status===1&&!staffConflict(p):state.employees.some(x=>x.attendance_status===1&&!staffConflict(x)))&&state.guns.some(g=>!gunConflict(g)&&!ownGun(g,p));
   const checked=[...document.querySelectorAll('.cod-gun-check:checked')].some(x=>!x.disabled);
   const continuing=existing&&!checked;
   const button=el('codGiveDuty');button.disabled=b||!state.revision||(!continuing&&!canAdd);
   button.textContent=continuing?'Continue Existing Duty #'+existing.id:existing?'Yes – Add Guns to Duty #'+existing.id:'Yes – Give Duty';
   el('codOpeningButton').disabled=b||!state.revision||state.dutyDate!==state.today||!allowed(3)||!state.guns.length;
   el('codOpeningSave').disabled=b||!allowed(3);
   el('codHistoryButton').disabled=b||!state.historyAllowed;
   el('codExcelDownload').disabled=b||!allowed(3);
   el('codExcelChoose').disabled=b||!allowed(3);
   el('codExcelSave').disabled=b||!state.importReady;
 }
 function renderEmployees(refreshShifts=true){
   const previous=document.querySelector('input[name="codCashier"]:checked')?.value;
   const body=el('codEmployeeRows');body.replaceChildren();el('codEmployeeCount').textContent=String(state.employees.length);
   if(!state.employees.length){const tr=node('tr'),td=node('td','cod-empty','No employees found');td.colSpan=2;tr.append(td);body.append(tr);return;}
   for(const p of state.employees){
     const tr=node('tr'),td=node('td'),label=node('label','cod-person-pick');
     const isPresent=p.attendance_status===1;
     const radio=node('input');radio.type='radio';radio.name='codCashier';radio.value=p.ref;
     const current=matchingDuty(p);radio.disabled=!isPresent&&!current;radio.title=current?'Continue existing duty or add available guns':isPresent?'Select cashier':'Mark employee present in Attendance first';
     radio.addEventListener('change',()=>{renderGuns();setBusy(state.busy);});
     const av=node('span','cod-avatar'),img=node('img');img.src=p.avatar||'assets/img/shift/cashier.webp';img.alt='';img.loading='lazy';
     img.onerror=()=>{img.onerror=null;img.src='assets/img/shift/cashier.webp';};av.append(img);
     label.append(radio,av,node('span','',p.name));td.append(label);
     let status=isPresent?(p.day_fraction===2?'Half Day':'Available'):(p.attendance_status===0?'Absent':'Not Marked');
     const conflict=staffConflict(p);
     if(current){status='On Duty #'+current.id;if(conflict)radio.title=conflict;}
     else if(conflict){status='Assigned / unavailable';radio.disabled=true;radio.title=conflict;}
     else if(p.on_duty)status='On Duty (another shift)';
     if(!radio.disabled&&previous===p.ref)radio.checked=true;
     const statusCell=node('td','cod-employee-state'+(p.on_duty?' is-duty':''),status);
     if(current){statusCell.append(node('br'),dutyLink(current,'Continue Duty'));}
     else if(conflict){const detail=node('button','btn btn-link p-0 small','Details');detail.type='button';detail.addEventListener('click',()=>toast(conflict,'warning'));statusCell.append(node('br'),detail);}
     tr.append(td,statusCell);body.append(tr);
   }
   if(!refreshShifts)return;
   const shift=el('codShift');const selected=shift.value;shift.replaceChildren();shift.append(new Option('Select shift',''));
   for(const s of state.shifts)shift.append(new Option(s.name,s.id));
   if(state.shifts.some(s=>String(s.id)===selected))shift.value=selected;
   else if(state.shifts.length)shift.value=String(state.shifts[0].id);
   renderEmployees(false);
 }
 function nextDate(d){const x=new Date(d+'T00:00:00Z');x.setUTCDate(x.getUTCDate()+1);return x.toISOString().slice(0,10);}
 function selectedShift(){return state.shifts.find(s=>String(s.id)===el('codShift').value);}
 function requestedStart(){const t=selectedShift()?.start_time;return state.dutyDate&&t?state.dutyDate+' '+(t.length===5?t+':00':t):'';}
 function requestedEnd(){const s=selectedShift();if(!state.dutyDate||!s?.start_time||!s?.end_time)return '';const d=s.end_time<=s.start_time?nextDate(state.dutyDate):state.dutyDate;return d+' '+(s.end_time.length===5?s.end_time+':00':s.end_time);}
 function validWindow(){const a=requestedStart(),b=requestedEnd();return !!a&&!!b&&b>a&&(Date.parse(b.replace(' ','T')+'Z')-Date.parse(a.replace(' ','T')+'Z'))<=86400000;}
 // Duties are matched by working date and shift, not clock time. A row blocks only when it is still open
 // or it already uses the same working date and shift.
 function isOpen(h){return Number(h.assignment_status??h.status)===1&&h.ended_at==null;}
 function overlap(h){return isOpen(h);}
 function selectedEmployee(){const ref=document.querySelector('input[name="codCashier"]:checked')?.value;return state.employees.find(p=>p.ref===ref);}
 function dutyLink(d,label){if(!state.closingAllowed)return node('span','small text-muted',label);const link=node('a','btn btn-link p-0 small',label);link.href='cashier-shift-closing.php?shift_ref='+encodeURIComponent(d.ref);return link;}
 function matchingDuty(p){if(!p)return null;return state.duties.find(d=>Number(d.employee_id)===Number(p.id)&&String(d.business_date)===state.dutyDate&&Number(d.work_shift_id)===Number(el('codShift').value))||null;}
 function ownGun(g,p){const d=matchingDuty(p);return d?(g.history||[]).find(h=>Number(h.employee_shift_id)===Number(d.id)&&Number(h.assignment_status)===1&&h.ended_at==null)||null:null;}
 function gunConflict(g){if(!validWindow())return 'Select a valid work shift. Check its start/end times in Work Shift settings.';
   const d=(g.history||[]).find(overlap);if(d)return isOpen(d)?g.name+' - '+g.fuel_name+': still on open duty #'+d.employee_shift_id+' ('+d.cashier+', working date '+d.business_date+'). Close that duty in Cashier Shift Closing first.':g.name+' - '+g.fuel_name+': unavailable.';
   if(!g.tank_id)return g.name+' has no tank mapping. Configure Tank to Guns Mapping.';return '';}
 function staffConflict(p){if(!validWindow())return '';const shift=Number(el('codShift').value);const rows=p.history||[];const current=matchingDuty(p);
   const h=rows.find(h=>{const same=String(h.business_date)===state.dutyDate&&Number(h.work_shift_id)===shift;
     if(current&&Number(h.id)===Number(current.id)&&isOpen(h))return false;
     return isOpen(h);});
   if(!h)return '';
   if(isOpen(h))return p.name+': duty #'+h.id+' (working date '+h.business_date+') is still open. Close it in Cashier Shift Closing before giving a new duty.';
   return '';}
 function suggestedOpening(g){const prev=(g.history||[]).filter(h=>!isOpen(h)&&h.started_at<=requestedStart()).sort((a,b)=>b.started_at.localeCompare(a.started_at)||Number(b.employee_shift_id)-Number(a.employee_shift_id))[0];if(prev)return prev.closing_meter_value??'';return !g.initial_date||g.initial_date<=state.dutyDate?g.initial_reading??'':'';}
 function refreshAvailability(){renderEmployees(false);renderGuns();setBusy(state.busy);}

 function tankName(g){const t=state.tanks.find(x=>x.id===g.tank_id);return t?t.name:'Not mapped';}
 function selectableGuns(){return [...document.querySelectorAll('.cod-gun-check')].filter(c=>!c.disabled&&!(c.title&&c.title!=='Select gun'));}
 function syncSelectAll(){const all=el('codSelectAll');if(!all)return;const list=selectableGuns();all.checked=list.length>0&&list.every(c=>c.checked);}
 function renderGuns(){
   const body=el('codGunRows');body.replaceChildren();el('codGunCount').textContent=String(state.guns.filter(g=>!gunConflict(g)).length);
   if(!state.guns.length){const tr=node('tr'),td=node('td','cod-empty','No active fuel guns');td.colSpan=2;tr.append(td);body.append(tr);return;}
   for(const g of state.guns){
     const tr=node('tr'),gunCell=node('td'),label=node('label','cod-gun-select');
     const check=node('input','cod-gun-check');check.type='checkbox';check.dataset.ref=g.ref;const own=ownGun(g,selectedEmployee()), occupied=(g.history||[]).find(overlap), conflict=gunConflict(g);check.checked=!!own;check.disabled=!!own;check.title=own?'Already assigned to selected cashier':conflict||'Select gun';check.addEventListener('change',()=>{if(conflict&&!own&&check.checked){check.checked=false;toast(conflict,'warning');}syncSelectAll();setBusy(state.busy);});
     const icon=node('img');icon.src='assets/img/shift/gun.webp';icon.alt='';icon.loading='lazy';
     label.append(check,icon,node('span','',g.name+' – '+g.fuel_name));gunCell.append(label);
     if(occupied||own){const h=own||occupied, line=node('div','cod-gun-meta');const active=state.duties.find(d=>Number(d.id)===Number(h.employee_shift_id));
       line.append(node('span',active?'text-success':'text-muted',(active?'Assigned to ':'Recorded for ')+h.cashier+' · #'+h.employee_shift_id));
       if(active)line.append(node('br'),dutyLink(active,'View Duty'));gunCell.append(line);
     }else if(conflict){const detail=node('button','btn btn-link p-0 text-danger text-start small','Unavailable · Details');detail.type='button';detail.title=conflict;detail.addEventListener('click',()=>toast(conflict,'warning'));const line=node('div','cod-gun-meta');line.append(detail);gunCell.append(line);}
     const readCell=node('td'),input=node('input','form-control cod-gun-reading');
     input.type='text';input.inputMode='decimal';input.maxLength=19;input.dataset.ref=g.ref;input.value=suggestedOpening(g);
     input.placeholder='Meter reading';input.setAttribute('aria-label','Opening reading for '+g.name);
     input.disabled=!!own||!!conflict;if(own||occupied)input.value=(own||occupied).opening_meter_value??'';else if(conflict)input.value='';
     readCell.append(input);tr.append(gunCell,readCell);body.append(tr);
   }
   syncSelectAll();
 }
 function shortDate(raw){
   const str=String(raw||'');const m=str.match(/^(\d{4})-(\d\d)-(\d\d)/);
   if(!m)return str||'—';
   return new Intl.DateTimeFormat('en-IN',{day:'numeric',month:'short',year:'numeric'}).format(new Date(Number(m[1]),Number(m[2])-1,Number(m[3])));
 }
 function renderActive(){
   const box=el('codActiveBody');box.replaceChildren();
   const visibleDuties=state.duties.filter(d=>String(d.business_date||'').slice(0,10)===state.dutyDate);
   if(!visibleDuties.length){box.append(node('div','cod-empty','No pending duties for '+shortDate(state.dutyDate)+'. Check Duty History for completed duties.'));return;}
   const table=node('table','cod-table');const thead=node('thead'),head=node('tr');
   ['SL No','Cashier Name','Guns Given','Duty Date','Status'].forEach(x=>head.append(node('th','',x)));
   thead.append(head);table.append(thead);
   const tbody=node('tbody');
   for(const [index,duty] of visibleDuties.entries()){
     const tr=node('tr');tr.append(node('td','cod-index',index+1));
     const cashier=node('td'),link=node('a','cod-cashier-link');
     if(state.closingAllowed){link.href='cashier-shift-closing.php?shift_ref='+encodeURIComponent(duty.ref);link.title='Open shift closing for '+duty.name;}
     const av=node('span','cod-avatar'),img=node('img');img.src=duty.avatar||'assets/img/shift/cashier.webp';img.alt='';img.loading='lazy';
     img.onerror=()=>{img.onerror=null;img.src='assets/img/shift/cashier.webp';};av.append(img);
     link.append(av,node('span','',duty.name));
     const chevron=node('i');chevron.dataset.lucide='circle-chevron-right';link.append(chevron);cashier.append(link);tr.append(cashier);
     const guns=node('td'),list=node('div','cod-gun-list');
     const pieces=String(duty.guns||'').split(',').map(s=>s.trim()).filter(Boolean);
     for(const piece of pieces){
       const chip=node('span','cod-gun-pill'),pimg=node('img');pimg.src='assets/img/shift/gun.webp';pimg.alt='';pimg.loading='lazy';
       chip.append(pimg,node('span','',piece));list.append(chip);
     }
     if(!pieces.length)list.append(node('span','text-muted','—'));
     guns.append(list);tr.append(guns);
     const date=node('td','cod-date');date.append(node('div','cod-duty-date',shortDate(duty.started_at)),node('div','cod-duty-shift',duty.shift));tr.append(date);
     const status=node('td','cod-status');status.append(node('span','cod-status-pill','On Duty'),node('br'),dutyLink(duty,'Continue Duty'));tr.append(status);
     tbody.append(tr);
   }
   table.append(tbody);box.append(table);
 }
 async function load(){const sequence=++loadSequence;msg('codNotice','');state.revision='';setBusy(true);
   state.duties=[];state.dutyDate=AppRuntime.workingDate();el('codActiveBody').replaceChildren(node('div','cod-empty','Loading duties for '+shortDate(state.dutyDate)+'...'));
   try{const requestedDate=state.dutyDate;const r=await App.api('api/cashiers-on-duty.php?operation=list&duty_date='+encodeURIComponent(requestedDate)+'&_='+Date.now(),{headers:{'Cache-Control':'no-cache'}});if(sequence!==loadSequence)return;const d=r.data||{};
     if(d.duty_date!==requestedDate||AppRuntime.workingDate()!==requestedDate)throw new Error('Working Date mismatch. Refresh the page.');
     state.employees=Array.isArray(d.employees)?d.employees:[];state.guns=Array.isArray(d.guns)?d.guns:[];
     state.tanks=Array.isArray(d.tanks)?d.tanks:[];state.shifts=Array.isArray(d.shifts)?d.shifts:[];
     state.duties=Array.isArray(d.active_duties)?d.active_duties:[];state.actions=(d.allowed_actions||[]).map(Number);state.closingAllowed=d.closing_allowed===true;state.historyAllowed=d.history_allowed===true;
     state.revision=String(d.revision||'');state.today=String(d.today||'');state.dutyDate=String(d.duty_date||state.today);el('codDayLabel').textContent=state.dutyDate?'Business Date: '+shortDate(state.dutyDate):'';
     renderEmployees();renderGuns();renderActive();
     if(!state.shifts.length)msg('codNotice','No active Work Shift is configured for this branch. Configure a shift before giving duty.');
     else if(!state.employees.some(p=>p.attendance_status===1))msg('codNotice','No employees are marked Present for '+state.dutyDate+'. Mark attendance before giving duty.');
     else if(state.guns.length&&!state.guns.some(g=>!gunConflict(g)))msg('codNotice','No additional guns available for this shift. Continue an existing duty or select another shift.');
     icons();
   }catch(e){if(sequence!==loadSequence)return;state.duties=[];state.revision='';el('codActiveBody').replaceChildren(node('div','cod-empty','Unable to load duties for the selected Working Date.'));msg('codNotice',e.message||'Unable to load cashier duty.');toast(e.message||'Unable to load.','danger');}
   finally{if(sequence===loadSequence){setBusy(false);if(!historyAutoOpened && location.hash==='#duty-history' && state.historyAllowed){historyAutoOpened=true;window.location.replace('cashier-duty-history.php');}}}
 }
 async function submit(op,extra){if(AppRuntime.workingDate()!==state.dutyDate){toast('Working Date changed. Reload before saving.','danger');return false;}setBusy(true);try{const r=await App.api('api/cashiers-on-duty.php',{method:'POST',body:Object.assign({operation:op,revision:state.revision,duty_date:state.dutyDate},extra)});
     toast(r.message);await load();return true;
   }catch(e){msg('codNotice',e.message||'Unable to save.');toast(e.message||'Unable to save.','danger');return false;}finally{setBusy(false);}}
 async function assign(){const staff=selectedEmployee();if(!staff){toast('Select a cashier.','warning');return;}
   if(AppRuntime.workingDate()!==state.dutyDate){toast('Working Date changed. Refresh before continuing.','warning');return;}
   const existing=matchingDuty(staff);
   const guns=[...document.querySelectorAll('.cod-gun-check:checked')].filter(check=>!check.disabled).map(check=>{
      const input=[...document.querySelectorAll('.cod-gun-reading')].find(x=>x.dataset.ref===check.dataset.ref);
      return {ref:check.dataset.ref,opening:input?input.value:''};
   });
   if(existing&&!guns.length){if(!state.closingAllowed){toast('You do not have permission to open shift closing.','warning');return;}window.location.href='cashier-shift-closing.php?shift_ref='+encodeURIComponent(existing.ref);return;}
   if(!allowed(25)){toast('You do not have permission to assign guns.','warning');return;}
   if(staff.attendance_status!==1){toast('Mark the employee Present in Attendance Management before assigning guns.','warning');return;}
   const shift=Number(el('codShift').value);if(!shift){toast('Select a shift.','warning');return;}
   if(!validWindow()){toast('Invalid shift period. Correct the start/end times in Work Shift settings.','danger');return;}
   const conflict=staffConflict(staff);if(conflict){toast(conflict,'danger');return;}
   if(!guns.length){toast('Select at least one available gun.','warning');return;}
   if(!window.confirm(existing?'Add '+guns.length+' available gun(s) to existing Duty #'+existing.id+'?':'Give duty to this cashier for '+guns.length+' selected gun(s)?'))return;
   await submit('give_duty',{employee_ref:staff.ref,shift_id:shift,guns});
 }
 function renderOpening(){const body=el('codOpeningRows');body.replaceChildren();el('codDeleteAll').checked=false;el('codClearPanel').hidden=true;el('codClearText').value='';
   msg('codOpeningError','');state.importReady=false;
   let dates=state.guns.map(g=>g.initial_date).filter(Boolean);
   const priorDay=new Date(state.today+'T12:00:00');priorDay.setDate(priorDay.getDate()-1);
   const suggested=[priorDay.getFullYear(),String(priorDay.getMonth()+1).padStart(2,'0'),String(priorDay.getDate()).padStart(2,'0')].join('-');
   el('codBaselineDate').value=dates.length&&dates.every(d=>d===dates[0])?dates[0]:suggested;
   el('codBaselineDate').max=state.today;
   for(const [i,g] of state.guns.entries()){
     const tr=node('tr');tr.dataset.ref=g.ref;
     tr.append(node('td','',i+1),node('td','fw-semibold',g.name+' - '+g.fuel_name));
     const td=node('td'),input=node('input','form-control cod-opening-reading');
     input.type='text';input.inputMode='decimal';input.maxLength=19;input.placeholder='Opening meter';input.value=g.initial_reading??'';
     input.disabled=!!g.active_assignment;td.append(input);tr.append(td);
     const tt=node('td'),select=node('select','form-select cod-opening-tank');select.append(new Option('Select tank',''));
     for(const tank of state.tanks.filter(t=>t.fuel_type_id===g.fuel_type_id))select.append(new Option(tank.name,tank.id));
     select.value=g.tank_id===null?'':String(g.tank_id);select.disabled=!!g.active_assignment;
     tt.append(select);tr.append(tt);body.append(tr);
   }
   setBusy(false);
 }
 function openOpening(){if(!allowed(3))return;renderOpening();modal('codOpeningModal').show();icons();}
 function openingRows(){return [...el('codOpeningRows').querySelectorAll('tr')].map(tr=>({ref:tr.dataset.ref,
     reading:tr.querySelector('.cod-opening-reading').value,tank_id:tr.querySelector('.cod-opening-tank').value}));}
 async function saveOpening(){const clear=el('codDeleteAll').checked;
   if(clear&&el('codClearText').value.trim()!=='DELETE OPENING READINGS'){msg('codOpeningError','Type DELETE OPENING READINGS to confirm.');return false;}
   const payload={date:el('codBaselineDate').value,guns:openingRows(),clear_all:clear,
       confirmation:clear?'DELETE OPENING READINGS':''};
   const ok=await submit('save_openings',payload);if(ok){modal('codOpeningModal').hide();}return ok;
 }
 function showExcel(){state.importReady=false;setBusy(false);msg('codExcelInfo','');msg('codExcelError','');
   el('codOpeningModal').addEventListener('hidden.bs.modal',()=>modal('codExcelModal').show(),{once:true});
   modal('codOpeningModal').hide();}
 function backExcel(){el('codExcelModal').addEventListener('hidden.bs.modal',()=>modal('codOpeningModal').show(),{once:true});
   modal('codExcelModal').hide();}
 async function downloadExcel(){setBusy(true);try{const blob=await App.api('api/opening-guns.php?operation=download_template',{responseType:'blob'});
     const url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='gun-opening-readings-'+state.today+'.xlsx';
     document.body.appendChild(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
     toast('Excel template downloaded.');
   }catch(e){msg('codExcelError',e.message||'Excel download failed.');toast(e.message||'Download failed.','danger');}
   finally{setBusy(false);}}
 async function importExcel(){const file=el('codExcelFile').files[0];if(!file)return;
   const body=new FormData();body.append('operation','import_preview');body.append('file',file);setBusy(true);
   try{const r=await App.api('api/opening-guns.php',{method:'POST',body});const mapped=r.data.rows||[];
     let count=0;for(const item of mapped){const tr=[...el('codOpeningRows').querySelectorAll('tr')].find(tr=>tr.dataset.ref===item.ref);
       if(tr){tr.querySelector('.cod-opening-reading').value=String(item.reading);count++;}}
     if(!count)throw new Error('No matching guns were imported.');state.importReady=true;
     msg('codExcelError','');msg('codExcelInfo',count+' gun reading(s) imported for review. Click Save to apply.');
     toast(count+' reading(s) imported for review.');
   }catch(e){state.importReady=false;msg('codExcelError',e.message||'Invalid Excel sheet.');toast(e.message||'Import failed.','danger');}
   finally{setBusy(false);el('codExcelFile').value='';}}
 async function saveExcel(){if(!state.importReady)return;const ok=await saveOpening();if(ok){state.importReady=false;modal('codExcelModal').hide();}}
 async function history(){const date=el('codHistoryDate').value||state.today;msg('codHistoryError','');
   try{const r=await App.api('api/cashiers-on-duty.php?operation=history&date='+encodeURIComponent(date));const body=el('codHistoryRows');body.replaceChildren();
      let rows=0;for(const record of (r.data.records||[]))for(const gun of record.guns){const tr=node('tr');
        [record.employee,record.shift,gun.name+' - '+gun.fuel,gun.opening??'—',gun.closing??'—',gun.assigned_at??'—',gun.ended_at??'On duty']
          .forEach(x=>tr.append(node('td','',x)));body.append(tr);rows++;}
      if(!rows){const tr=node('tr'),td=node('td','text-center muted','No duty records for this date.');td.colSpan=7;tr.append(td);body.append(tr);}
   }catch(e){msg('codHistoryError',e.message||'Unable to load duty history.');}}
 document.addEventListener('DOMContentLoaded',()=>{
   const events=[['codSelectAll','change',()=>{const all=el('codSelectAll'),list=selectableGuns();if(all.checked&&!list.length){all.checked=false;toast('No guns can be selected right now. Guns already on an open duty or already recorded for this working date and shift are not available.','warning');return;}list.forEach(c=>{c.checked=all.checked;});setBusy(state.busy);}],['codRefresh','click',load],['codGiveDuty','click',assign],['codOpeningButton','click',openOpening],
      ['codOpeningSave','click',saveOpening],['codImportOpen','click',showExcel],
      ['codExcelBack','click',backExcel],['codExcelDownload','click',downloadExcel],
      ['codExcelChoose','click',()=>el('codExcelFile').click()],['codExcelSave','click',saveExcel],
      ['codHistoryRefresh','click',history]];
   for(const [id,type,handler] of events){const target=el(id);if(target)target.addEventListener(type,handler);}
   el('codShift').addEventListener('change',refreshAvailability);
   el('codDeleteAll').addEventListener('change',()=>{const clear=el('codDeleteAll').checked;el('codClearPanel').hidden=!clear;
     el('codOpeningRows').querySelectorAll('input').forEach(input=>input.disabled=clear);
     el('codOpeningRows').querySelectorAll('select').forEach(select=>select.disabled=clear);});
   el('codExcelFile').addEventListener('change',importExcel);
   el('codHistoryButton').addEventListener('click',()=>{window.location.href='cashier-duty-history.php?date='+encodeURIComponent(state.dutyDate||AppRuntime.workingDate());});
   if(!window.App||!window.bootstrap?.Modal){msg('codNotice','Common application or Bootstrap scripts failed to load.');return;}
   load();icons();
 });
})();
</script>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div></body></html>
