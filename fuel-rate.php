<?php
/** Fuel Station ERP | Fuel Rate Update: reference-style rate grid and history. */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Fuel Rate Update';
$rateDate=(new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('l, jS M Y');
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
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

<div class="page-head">
 <div><h1 class="ui-visual-heading"><img src="assets/img/common/fuel-pump.webp" alt="" aria-hidden="true"><span>Fuel Rate Update</span></h1></div>
</div>
<div id="frNotice" class="alert alert-warning mb-3" hidden role="alert"></div>
<div class="card mb-3">
 <div class="card-header d-flex justify-content-between align-items-start gap-3 flex-wrap">
  <div class="ui-visual-heading"><img src="assets/img/common/calendar.webp" alt="" aria-hidden="true"><div><h2>Update Fuel Rate</h2><div class="fw-semibold text-primary mt-1" id="frWorkingDate"><?= web_h($rateDate) ?></div></div></div>
  <span class="badge bg-secondary" id="frProductCount">Loading...</span>
 </div>
 <div class="card-body">
  <form id="frForm" autocomplete="off">
   <div class="table-responsive">
    <table class="table table-bordered table-hover align-middle mb-0">
     <thead class="table-light"><tr><th scope="col">Product</th><th scope="col">Last Updated Rate (₹)</th><th scope="col">New Rate (₹)</th></tr></thead>
     <tbody id="frRates"><tr><td colspan="3" class="text-center muted py-4">Loading configured fuels...</td></tr></tbody>
    </table>
   </div>
   <div class="d-flex justify-content-end flex-wrap gap-2 mt-3">
    <button type="button" id="frCopy" class="btn btn-outline-success ui-visual-button" disabled><img src="assets/img/common/document.webp" alt="" aria-hidden="true"> Copy Old Rate</button>
    <button type="button" id="frClear" class="btn btn-outline-secondary" disabled><i data-lucide="x"></i> Clear New Rates</button>
   </div>
   <div id="frLivePanel" class="card mt-3" hidden>
    <div class="card-header"><h3 class="ui-visual-heading"><img src="assets/img/shift/gun.webp" alt="" aria-hidden="true"><span>Rate-change Meter Readings</span></h3></div>
    <div class="card-body">
     <div class="alert alert-warning">Enter the actual totaliser at the rate-change boundary. For a historical date, use the opening-of-day reading from your records, not today’s meter. Never estimate a reading.</div>
     <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3" id="frLiveRows"></div>
    </div>
   </div>
   <div id="frCorrection" class="card mt-3" hidden>
    <div class="card-header"><h3>Historical Rate Correction</h3></div>
    <div class="card-body">
     <div id="frCorrectionInfo" class="alert alert-warning"></div>
     <div id="frTestingPeriods" class="mb-3"></div><label for="frReason" class="form-label">Correction reason</label>
     <textarea id="frReason" class="form-control" maxlength="500" rows="2" placeholder="Reason for entering or correcting the historical rate"></textarea>
     <div class="form-check mt-3"><input class="form-check-input" type="checkbox" id="frConfirm"><label class="form-check-label" for="frConfirm">Confirm the actual rates and readings. Recalculate eligible finalized duties; leave incomplete duties pending and retain actual payments.</label></div>
    </div>
   </div>
   <div id="frScopeNote" class="small muted mt-3" hidden>Lubes Barrel is linked to a company-wide Lubes Inventory product. Updating its price also affects other branches of the same company.</div>
   <div class="d-flex justify-content-center mt-4 mb-1">
    <button type="submit" class="btn btn-success px-5" id="frSave" disabled><i data-lucide="check"></i> Save</button>
   </div>
  </form>
 </div>
</div>

<div class="card table-card mb-4">
 <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
  <div><h2 class="ui-visual-heading"><img src="assets/img/common/ledger.webp" alt="" aria-hidden="true"><span>Rate Change History</span></h2></div>
  <span class="badge bg-secondary" id="frHistoryCount">0 updates</span>
 </div>
 <div class="card-body">
  <div class="table-responsive">
   <table class="table table-striped table-hover align-middle" id="frHistoryTable">
    <thead class="table-light" id="frHistoryHead"><tr><th>SL No</th><th>Date &amp; Time</th><th>Updated By</th><th>Rates</th></tr></thead>
    <tbody id="frHistoryBody"><tr><td colspan="4" class="text-center muted py-4">Loading history...</td></tr></tbody>
   </table>
  </div>
  <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mt-3">
    <span class="muted" id="frHistoryPage">Page 1</span>
    <div class="d-flex gap-2">
     <button class="btn btn-sm btn-outline-secondary" id="frPrevious" disabled type="button"><i data-lucide="chevron-left"></i> Previous</button>
     <button class="btn btn-sm btn-outline-secondary" id="frNext" disabled type="button">Next <i data-lucide="chevron-right"></i></button>
    </div>
  </div>
 </div>
</div>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div>
<script src="assets/js/appearance.js"></script>
<script>
(function(){
 'use strict';
 const $=id=>document.getElementById(id);
 const S={items:[],active:[],actions:[],revision:'',history:null,busy:false,page:1,plans:{},canCorrect:false,correction:false};
 const canUpdate=()=>S.actions.includes(3);
 const text=(tag,value,cls='')=>{const el=document.createElement(tag);el.textContent=String(value??'');if(cls)el.className=cls;return el;};
 const productImage=kind=>{const el=document.createElement('img');el.src=kind==='fuel'?'assets/img/common/fuel-pump.webp':'assets/img/shift/lube.webp';el.alt='';el.setAttribute('aria-hidden','true');return el;};
 const icons=()=>window.lucide?.createIcons?.();
 const notice=value=>{const node=$('frNotice');node.textContent=String(value||'');node.hidden=!value;};
 const toast=(msg,type='success')=>window.showToast?.(String(msg),{type,duration:3});
 const numberRate=value=>{
   if(value===null || value===undefined || value==='')return 'Not set';
   const n=Number(value);if(!Number.isFinite(n))return String(value);
   return n.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:3});
 };
 const asMoney=value=>value===null?'—':numberRate(value);
 const timeLabel=s=>{
   if(!s)return '—';
   const date=new Date(String(s).replace(' ','T')+'+05:30');
   return Number.isNaN(date.getTime())?String(s):new Intl.DateTimeFormat('en-IN',{
       timeZone:'Asia/Kolkata',day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit',hour12:true
   }).format(date);
 };
 function valueFor(key){return [...document.querySelectorAll('#frRates input[data-rate-key]')].find(n=>n.dataset.rateKey===key)?.value.trim()??'';}
 function modifiedRows(){
   const changed=new Set();
   for(const item of S.items){const raw=valueFor(item.key);if(!raw)continue;
     const amount=Number(raw);if(!Number.isFinite(amount)||amount<=0 || item.rate===null || Math.abs(amount-Number(item.rate))>0.00001)changed.add(item.key);
   }return changed;
 }
 function sync(){
   const change=modifiedRows();
   const activeFuel=new Set([...change].filter(k=>k.startsWith('fuel:')).map(k=>Number(k.split(':')[1])));
   const historical=AppRuntime.workingDate()!==AppRuntime.actualToday();
   const plans=historical?[...change].filter(k=>S.plans[k]).map(k=>({key:k,...S.plans[k]})):[];
   const affected=[...new Set(plans.flatMap(p=>p.closed||[]))];
   const pending=[...new Set(plans.flatMap(p=>p.pending||[]))];
   S.correction=plans.some(p=>p.existing||(p.closed||[]).length||(p.pending||[]).length);
   $('frCorrection').hidden=!S.correction;
   $('frCorrectionInfo').textContent=(S.canCorrect?'Authorized correction: ':'Cashiers On Duty Finalize permission is required. ')+(affected.length?'Affected finalized duties: #'+affected.join(', #')+'. ':'')+'Eligible finalized closing totals will be corrected. Actual payment records will not change.'+(pending.length?' Duties #'+pending.join(', #')+' have no finalized reconciliation and will remain pending review. No sales or payments will be invented.':'');
   const needed=historical?plans.flatMap(p=>(p.boundaries||[]).filter(b=>!b.next||Math.abs(Number(b.next_rate)-Number(valueFor(p.key)))>0.000001).map(b=>({...b,id:b.key,historical:true,fuel_type_id:Number(p.key.split(':')[1])}))):S.active.filter(g=>activeFuel.has(Number(g.fuel_type_id)));
   const panel=$('frLivePanel'),grid=$('frLiveRows');
   const existing=new Map([...grid.querySelectorAll('[data-gun-id]')].map(el=>[el.dataset.gunId,el.value]));
   grid.replaceChildren();
   needed.forEach(g=>{
     const wrap=text('div','', 'col');const field=text('div','', 'field mb-0');
     const fuel=S.items.find(x=>x.key==='fuel:'+Number(g.fuel_type_id));
     const isInitial=fuel?.rate===null;
     const label=text('label',g.name+(g.historical?' · Duty #'+g.shift_id:'')+(isInitial&&!g.historical?' · Duty opening '+numberRate(g.opening):' · Minimum '+numberRate(g.minimum))+(g.historical&&g.maximum!==null?' · Maximum '+numberRate(g.maximum):''),'form-label fw-semibold');
     const inp=document.createElement('input');inp.type='text';inp.inputMode='decimal';inp.setAttribute('data-validation','number');inp.setAttribute('data-decimal-places','3');inp.min='0';inp.autocomplete='off';
     inp.className='form-control';inp.dataset.gunId=String(g.id);inp.placeholder=g.historical?'Actual recorded boundary meter':'Actual current totaliser';inp.value=existing.get(String(g.id))||'';
     inp.disabled=S.busy||!canUpdate();inp.addEventListener('input',()=>{renderTesting();updateButtons();});
     field.append(label,inp);
     if(g.historical)field.appendChild(text('small','Rate boundary: '+g.boundary+(g.next?' · Subsequent rate':'')+(g.closed?' · Completed duty':''),'text-warning d-block mt-1'));
     else if(isInitial)field.appendChild(text('small','First-time rate: current reading must equal the opening reading. If fuel was dispensed, close and reconcile duty first.','text-warning d-block mt-1'));
     wrap.appendChild(field);grid.appendChild(wrap);
   });
   panel.hidden=!needed.length;
   renderTesting();updateButtons();icons();
 }
 function frMilli(raw){const str=String(raw??'').trim();if(!/^(?:0|[1-9][0-9]{0,13})(?:\.[0-9]{1,3})?$/.test(str))return NaN;const n=Math.round(Number(str)*1000);return Number.isSafeInteger(n)?n:NaN;}
 function renderTesting(){const box=$('frTestingPeriods'),old={};box.querySelectorAll('input[data-test-key]').forEach(n=>{(old[n.dataset.assignment]??={})[n.dataset.testKey]=n.value;});box.replaceChildren();if(!S.correction||!S.canCorrect)return;
   for(const key of modifiedRows()){const plan=S.plans[key];if(!plan)continue;for(const gun of plan.testing||[]){const from=frMilli(gun.opening),end=frMilli(gun.closing),points=[from,end,...gun.events.map(e=>frMilli(e.meter_value))];let ready=true;
     for(const b of plan.boundaries||[]){if(Number(b.assignment_id)!==Number(gun.assignment_id)||b.next&&Math.abs(Number(b.next_rate)-Number(valueFor(key)))<=0.000001)continue;const input=[...$('frLiveRows').querySelectorAll('input[data-gun-id]')].find(n=>n.dataset.gunId===b.key);const v=frMilli(input?.value);if(!Number.isFinite(v)){ready=false;break;}points.push(v);}
     if(!ready||points.some(n=>!Number.isFinite(n)||n<from||n>end))continue;const meters=[...new Set(points)].sort((a,b)=>a-b);if(meters.length<=2)continue;
     const wrap=text('div','','border rounded p-2 mb-2');wrap.dataset.testingGroup=String(gun.assignment_id);wrap.dataset.total=String(gun.testing);wrap.append(text('div',gun.name+' · Duty #'+gun.shift_id+' · Testing '+gun.testing+' L','fw-semibold'),text('small','Allocate the recorded testing litres to these meter periods. Enter 0 if none.','text-muted d-block mb-2'));
     for(let i=1;i<meters.length;i++){const a=meters[i-1],b=meters[i],id=a+':'+b,row=text('div','','d-flex align-items-center gap-2 justify-content-between mb-1'),label=text('label',(a/1000).toFixed(3)+' – '+(b/1000).toFixed(3),'small'),input=document.createElement('input');input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.className='form-control form-control-sm';input.style.maxWidth='140px';input.min='0';input.max=((b-a)/1000).toFixed(3);input.step='.001';input.required=true;input.dataset.assignment=String(gun.assignment_id);input.dataset.testKey=id;input.id='frTest'+gun.assignment_id+'_'+a+'_'+b;label.htmlFor=input.id;input.value=old[gun.assignment_id]?.[id]??gun.saved?.[id]??'';input.addEventListener('input',updateButtons);row.append(label,input);wrap.append(row);}box.append(wrap);
   }}
 }
 function updateButtons(){
   const edited=modifiedRows();
   const hasData=S.items.length>0;
   $('frCopy').disabled=S.busy||!canUpdate()||!S.items.some(x=>x.rate!==null&&Number(x.rate)>0&&x.can_edit);
   $('frClear').disabled=S.busy||!S.items.length;
   const inputs=[...document.querySelectorAll('#frRates input')];
   inputs.forEach(n=>n.disabled=S.busy||!canUpdate()||n.dataset.canEdit!=='1');
   let metersFilled=true;
   for(const n of $('frLiveRows').querySelectorAll('input'))if(!n.value.trim())metersFilled=false;
   for(const group of $('frTestingPeriods').querySelectorAll('[data-testing-group]')){let sum=0;for(const n of group.querySelectorAll('input')){const v=frMilli(n.value);if(!Number.isFinite(v)||v>frMilli(n.max))metersFilled=false;sum+=v;}if(sum!==frMilli(group.dataset.total))metersFilled=false;}
   $('frSave').disabled=S.busy||!canUpdate()||!hasData||!S.items.some(x=>x.can_edit && valueFor(x.key)!=='')||!metersFilled||(S.correction&&(!S.canCorrect||$('frReason').value.trim().length<5||!$('frConfirm').checked));
   $('frPrevious').disabled=S.busy||!S.history||S.history.page<=1;
   $('frNext').disabled=S.busy||!S.history||S.history.page>=S.history.pages;
 }
 function renderRates(){
   const body=$('frRates');body.replaceChildren();
   $('frProductCount').textContent=S.items.length+' products';
   $('frScopeNote').hidden=!S.items.some(x=>x.kind==='lube');
   if(!S.items.length){const tr=document.createElement('tr');const td=text('td','No selected fuel types or linked Lubes Barrels. Configure them under Bunk Master Setup / Lubes Barrels.','text-center muted py-4');td.colSpan=3;tr.appendChild(td);body.appendChild(tr);updateButtons();return;}
   for(const item of S.items){
     const tr=document.createElement('tr');
     const name=document.createElement('td');const line=text('div','', 'ui-visual-customer');
     line.append(productImage(item.kind),text('span',item.name,'fw-semibold'));name.appendChild(line);
     const rate=text('td',numberRate(item.rate),'fw-semibold');
     const cell=document.createElement('td');const inp=document.createElement('input');
     inp.type='text';inp.inputMode='decimal';inp.setAttribute('data-validation','number');inp.setAttribute('data-decimal-places',item.kind==='fuel'?'3':'2');inp.min='0';inp.autocomplete='off';inp.className='form-control';
     inp.dataset.rateKey=item.key;inp.dataset.canEdit=item.can_edit?'1':'0';
     inp.placeholder=item.can_edit?'Enter new rate':'Update permission required';
     inp.setAttribute('aria-label','New rate for '+item.name);
     inp.addEventListener('input',sync);cell.appendChild(inp);
     if(item.kind==='lube'&&!item.can_edit)cell.appendChild(text('small','Lubes Inventory Update permission required','text-warning d-block mt-1'));
     tr.append(name,rate,cell);body.appendChild(tr);
   }
   sync();
 }
 function renderHistory(){
   const head=$('frHistoryHead'),body=$('frHistoryBody');head.replaceChildren();body.replaceChildren();
   const htr=document.createElement('tr');['SL No','Date & Time','Updated By',...S.items.map(x=>x.name)].forEach(title=>htr.appendChild(text('th',title)));
   head.appendChild(htr);
   const h=S.history||{rows:[],total:0,page:1,page_size:20,pages:1};
   $('frHistoryCount').textContent=h.total+' updates';$('frHistoryPage').textContent='Page '+h.page+' of '+h.pages;
   if(!h.rows.length){const tr=document.createElement('tr');const td=text('td','No fuel rate updates have been saved yet.','text-center muted py-4');td.colSpan=3+S.items.length;tr.appendChild(td);body.appendChild(tr);updateButtons();return;}
   h.rows.forEach((row,i)=>{
     const tr=document.createElement('tr');
     tr.append(text('td',(h.page-1)*h.page_size+i+1),text('td',timeLabel(row.changed_at)),text('td',row.updated_by));
     S.items.forEach(item=>{
       const historic=row.rates?.[item.key];const td=text('td',asMoney(historic?.rate??null),row.changed_keys?.includes(item.key)?'fw-bold':'');
       if(row.changed_keys?.includes(item.key))td.title='Changed in this update';tr.appendChild(td);
     });body.appendChild(tr);
   });updateButtons();
 }
 async function load(page=1){
   S.busy=true;updateButtons();notice('');
   try{
     const response=await App.api('api/fuel-rate.php?page='+encodeURIComponent(page)+'&rate_date='+encodeURIComponent(AppRuntime.workingDate()));const data=response.data||{};
     $('frWorkingDate').textContent=AppRuntime.workingDate();S.items=Array.isArray(data.items)?data.items:[];S.active=Array.isArray(data.active_guns)?data.active_guns:[];
     S.plans=data.historical_plans||{};S.canCorrect=Boolean(data.can_correct);$('frReason').value='';$('frConfirm').checked=false;
     S.actions=Array.isArray(data.allowed_actions)?data.allowed_actions.map(Number):[];
     S.revision=data.revision||'';S.history=data.history||null;S.page=Number(S.history?.page)||page;
     S.busy=false;renderRates();renderHistory();
     if(!canUpdate())notice('Your login has View-only access. Enable Update under Roles & Permissions → Fuel Rate Update.');
     else if(AppRuntime.workingDate()!==AppRuntime.actualToday())notice('Historical date: enter the actual daily rates. Open duties are supported; finalized duties on unlocked days require authorized correction and recorded meter readings. Locked days must be reopened. Lubricant prices remain current-day only.');
   }catch(err){S.busy=false;notice(err?.message||'Failed to load fuel rates.');toast(err?.message||'Failed to load fuel rates.','danger');updateButtons();}
   icons();
 }
 async function save(event){
   event.preventDefault();if(S.busy||!canUpdate())return;
   const rates={};S.items.forEach(item=>{const v=valueFor(item.key);if(v!=='')rates[item.key]=v;});
   const meters={};$('frLiveRows').querySelectorAll('input[data-gun-id]').forEach(el=>{meters[el.dataset.gunId]=el.value.trim();});
   const testing_allocations={};$('frTestingPeriods').querySelectorAll('input[data-test-key]').forEach(n=>{(testing_allocations[n.dataset.assignment]??={})[n.dataset.testKey]=n.value;});
   S.busy=true;updateButtons();notice('');
   try{
     const result=await App.api('api/fuel-rate.php',{method:'POST',body:{operation:'save',rates,meters,testing_allocations,revision:S.revision,rate_date:AppRuntime.workingDate(),correction_reason:$('frReason').value.trim(),confirm_correction:$('frConfirm').checked}});
     toast(result.message||'Rates updated successfully.');await load(1);if(result.data?.pending_duties?.length)notice('Rates saved. Reconciliation pending for duty #'+result.data.pending_duties.join(', #')+'. Review Cashier Duty History.');
   }catch(err){S.busy=false;notice(err?.message||'Could not save rates.');toast(err?.message||'Could not save rates.','danger');updateButtons();}
 }
 $('frForm').addEventListener('submit',save);
 $('frReason').addEventListener('input',updateButtons);$('frConfirm').addEventListener('change',updateButtons);
 $('frCopy').addEventListener('click',()=>{
   S.items.forEach(item=>{if(!item.can_edit || item.rate===null || Number(item.rate)<=0)return;
     const el=[...$('frRates').querySelectorAll('input[data-rate-key]')].find(n=>n.dataset.rateKey===item.key);
     if(el)el.value=numberRate(item.rate).replace(/,/g,'');});sync();
 });
 $('frClear').addEventListener('click',()=>{for(const el of $('frRates').querySelectorAll('input[data-rate-key]'))el.value='';sync();});
 $('frPrevious').addEventListener('click',()=>{if(S.history?.page>1)load(S.history.page-1);});
 $('frNext').addEventListener('click',()=>{if(S.history?.page<S.history?.pages)load(S.history.page+1);});
 load();
})();
</script>
</body></html>
