<?php
/** Fuel Station ERP | Loyalty Program > Draw Now. */
declare(strict_types=1);
require_once __DIR__ . '/include/web-config.php';
$pageTitle='Draw Now';
$headStyles=[
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css',
];
$headScripts=[
    'https://code.jquery.com/jquery-3.7.1.min.js',
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js',
];
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<?php foreach($headStyles as $src): ?><link rel="stylesheet" href="<?= web_h($src) ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach($headScripts as $src): ?><script src="<?= web_h($src) ?>"></script><?php endforeach; ?>
</head><body><div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script>
<script src="assets/js/datatable.js?v=20261229b"></script>
<div id="ldAlert" class="alert alert-danger mb-3" hidden role="alert"></div>
<div class="card mb-3">
 <div class="card-body p-3 p-lg-4">
  <div class="row g-3 align-items-start mb-3">
   <div class="col-12 col-lg-9"><h1 class="fs-3 fw-semibold text-center mb-1">New Lucky Draw</h1></div>
   <div class="col-12 col-lg-3 text-center"><h2 class="fs-5 fw-semibold mb-1">HISTORY</h2><div class="text-muted">No. of customers</div><div id="ldActiveCount" class="fs-3 text-primary fw-semibold" aria-live="polite">—</div></div>
  </div>
  <form id="ldForm" autocomplete="off">
   <div class="row g-3 mb-4">
    <div class="col-12 col-md-6"><label class="form-label fw-semibold" for="ldFrom">Start Date <span class="text-danger">*</span></label><input id="ldFrom" type="date" class="form-control" required></div>
    <div class="col-12 col-md-6"><label class="form-label fw-semibold" for="ldTo">End Date <span class="text-danger">*</span></label><input id="ldTo" type="date" class="form-control" required></div>
   </div>
   <div class="mb-4"><h2 class="fs-6 fw-semibold mb-3">Vehicle Type</h2>
    <div class="row g-3">
     <div class="col-12 col-md-4"><label class="d-flex align-items-center gap-2"><input class="form-check-input ld-vehicle" type="checkbox" value="TWO_WHEELER"><i data-lucide="bike" class="text-warning"></i> Two wheeler</label></div>
     <div class="col-12 col-md-4"><label class="d-flex align-items-center gap-2"><input class="form-check-input ld-vehicle" type="checkbox" value="FOUR_WHEELER"><i data-lucide="car" class="text-info"></i> Four wheeler</label></div>
     <div class="col-12 col-md-4"><label class="d-flex align-items-center gap-2"><input class="form-check-input ld-vehicle" type="checkbox" value="OTHERS"><i data-lucide="bus" class="text-primary"></i> Others</label></div>
    </div>
   </div>
   <div class="mb-3"><h2 class="fs-6 fw-semibold mb-3">Previous Winners</h2>
    <label class="d-inline-flex align-items-center gap-2 mb-3"><input type="checkbox" class="form-check-input" id="ldPrevious"><i data-lucide="shield-check" class="text-primary"></i> Including Previous Winners</label>
    <div class="row align-items-center g-2 mb-2"><div class="col-12 col-md-6"><label class="d-flex align-items-center gap-2" for="ldVisitsRule"><input id="ldVisitsRule" name="ldRule" type="radio" class="form-check-input" value="VISITS"><i data-lucide="arrow-left-right" class="text-primary"></i> Number of visits more than</label></div>
     <div class="col-12 col-md-4"><input type="text" inputmode="numeric" data-validation="number" data-decimal-places="0" min="0" id="ldMinVisits" class="form-control" placeholder="Number of visits" disabled></div></div>
    <div class="row align-items-center g-2 mb-3"><div class="col-12 col-md-6"><label class="d-flex align-items-center gap-2" for="ldPurchaseRule"><input id="ldPurchaseRule" name="ldRule" type="radio" class="form-check-input" value="PURCHASE"><i data-lucide="hand-coins" class="text-primary"></i> Purchase value between</label></div>
     <div class="col-6 col-md-2"><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" id="ldPurchaseMin" class="form-control" placeholder="From ₹" disabled></div>
     <div class="col-6 col-md-2"><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" id="ldPurchaseMax" class="form-control" placeholder="To ₹" disabled></div></div>
    <div class="row align-items-center g-2"><div class="col-12 col-md-6"><label class="d-flex align-items-center gap-2" for="ldAllRule"><input id="ldAllRule" name="ldRule" type="radio" class="form-check-input" value="ALL" checked><i data-lucide="users-round" class="text-primary"></i> All active loyalty customers</label></div></div>
   </div>
   <div class="row g-3 align-items-end">
    <div class="col-12 col-md-6"><label for="ldPrizeCount" class="form-label fw-semibold">Number of prizes to be given <span class="text-danger">*</span></label><input type="text" inputmode="numeric" data-validation="number" data-decimal-places="0" min="1" placeholder="0" id="ldPrizeCount" class="form-control" value="1" required></div>
    <div class="col-12 col-md-6 text-md-end"><div class="small text-muted">Eligible customers: <strong id="ldEligible">—</strong></div><button class="btn btn-success mt-2" type="submit" id="ldDraw" disabled><i data-lucide="dice-5"></i> DRAW NOW</button></div>
   </div>
   <div id="ldPreviewMessage" class="text-muted small mt-2" aria-live="polite"></div>
  </form>
 </div>
</div>
<div class="card table-card mb-3">
 <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"><h2>Winners</h2><a class="btn btn-outline-primary btn-sm" href="loyalty-winners.php"><i data-lucide="award"></i> All Winners</a></div>
 <div class="card-body"><div id="ldLastDraw" class="small fw-semibold mb-2"></div>
  <div class="table-scroll"><table id="ldWinnerTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Draw Date</th><th>Draw No</th><th>Winner</th><th>Mobile</th><th>Points</th><th>Prize</th></tr></thead><tbody></tbody></table></div>
 </div>
</div>
<div class="card table-card">
 <div class="card-header"><h2>Draw History</h2></div>
 <div class="card-body">
  <div class="table-scroll">
   <table id="ldHistoryTable" class="display data-table" style="width:100%">
    <thead><tr><th>Draw No</th><th>Draw Date</th><th>Period</th><th>Eligible Customers</th><th>Winners</th></tr></thead>
    <tbody></tbody>
   </table>
  </div>
 </div>
</div>
<?php require __DIR__.'/model/loyalty-draw-modals.php'; ?>
<script>
(function(){
'use strict';
const E=id=>document.getElementById(id);const esc=v=>App.escapeHtml(String(v??''));
let actions=[],preview=null,table=null,historyTable=null,drawToken=null,previewTimer=null,confirmModal=null,loading=false;
function error(x){E('ldAlert').textContent=x?.message||String(x);E('ldAlert').hidden=false;E('ldAlert').scrollIntoView({block:'nearest'});}
function clearError(){E('ldAlert').hidden=true;E('ldAlert').textContent='';}
function toast(message){if(window.showToast)showToast(message,{type:'success',duration:3});}
function collect(){const rule=document.querySelector('[name="ldRule"]:checked')?.value||'ALL';return {
 from:E('ldFrom').value,to:E('ldTo').value,vehicle_types:Array.from(document.querySelectorAll('.ld-vehicle:checked'),x=>x.value),
 include_previous:E('ldPrevious').checked,rule_type:rule,
 min_visits:rule==='VISITS'?(E('ldMinVisits').value.trim()||'0'):null,
 min_purchase:rule==='PURCHASE'?(E('ldPurchaseMin').value.trim()||'0'):null,
 max_purchase:rule==='PURCHASE'?E('ldPurchaseMax').value:null
};}
function isValid(f){if(!f.from||!f.to||f.from>f.to)return false;
 if(f.rule_type==='VISITS'&&!/^\d+$/.test(f.min_visits||''))return false;
 if(f.rule_type==='PURCHASE'&&(!/^\d+(?:\.\d{1,2})?$/.test(f.min_purchase||'')||!/^\d+(?:\.\d{1,2})?$/.test(f.max_purchase||'')||Number(f.min_purchase)>Number(f.max_purchase)))return false;
 return true;}
function permitted(){return actions.includes(12);}
function disableDraw(){preview=null;E('ldDraw').disabled=true;E('ldEligible').textContent='—';}
function ruleChange(){const rule=collect().rule_type;E('ldMinVisits').disabled=rule!=='VISITS';E('ldPurchaseMin').disabled=rule!=='PURCHASE';E('ldPurchaseMax').disabled=rule!=='PURCHASE';schedulePreview();}
function query(f){const q=new URLSearchParams();q.set('view','preview');q.set('from',f.from);q.set('to',f.to);q.set('vehicle_types',f.vehicle_types.join(','));q.set('include_previous',f.include_previous?'1':'0');q.set('rule_type',f.rule_type);
 if(f.rule_type==='VISITS')q.set('min_visits',f.min_visits);
 if(f.rule_type==='PURCHASE'){q.set('min_purchase',f.min_purchase);q.set('max_purchase',f.max_purchase);}return q.toString();}
function schedulePreview(){disableDraw();clearTimeout(previewTimer);const f=collect();if(!isValid(f)){E('ldPreviewMessage').textContent='Choose dates and complete the selected eligibility filter.';return;}
 E('ldPreviewMessage').textContent='Checking eligible customers…';previewTimer=setTimeout(async()=>{const request=query(f);try{const r=await App.api('api/loyalty-draw.php?'+request);if(query(collect())!==request)return;
 const d=r.data||{};preview={fingerprint:d.fingerprint,count:Number(d.eligible_count||0)};
 E('ldEligible').textContent=String(preview.count);E('ldDraw').disabled=!permitted()||preview.count<1;
 E('ldPreviewMessage').textContent=d.classification_note||(!permitted()?'Your login cannot finalize lucky draws.':'');
 }catch(x){if(query(collect())===request){disableDraw();E('ldPreviewMessage').textContent=x?.message||String(x);}}},300);}
function ensureTable(){if(table)return;if(!window.AppDataTable?.ensureAvailable?.())throw Error('DataTable library not loaded.');
 table=AppDataTable.init('#ldWinnerTable',{appSearch:false,serverSide:false,searching:false,order:[],pageLength:25,buttons:[],
 columns:[{data:null,orderable:false,render:(_v,_t,_r,m)=>m.row+m.settings._iDisplayStart+1},
 {data:'drawn_at',defaultContent:''},{data:'draw_code',defaultContent:'',render:(v,t)=>t==='display'?esc(v):v},
 {data:'name',defaultContent:'',render:(v,t)=>t==='display'?esc(v):v},
 {data:'mobile',defaultContent:'',render:(v,t)=>t==='display'?esc(v):v},
 {data:'points',defaultContent:0,className:'text-end'},
 {data:'prize_name',defaultContent:'',render:(v,t)=>t==='display'?esc(v||'Not assigned'):(v||'')}],
 language:{emptyTable:'No lucky draw winners yet.'}});
 if(!table)throw Error('Could not initialize Winners table.');}
function renderWinners(rows,code){ensureTable();table.clear().rows.add(rows||[]).draw();E('ldLastDraw').textContent=code?'Draw No: '+code:'';window.lucide?.createIcons?.();}
function ensureHistoryTable(){
 if(historyTable)return;
 if(!window.AppDataTable?.ensureAvailable?.())throw Error('DataTable library not loaded.');
 const sortable=['draw_code','drawn_at','start_date','eligible_count','winner_count'];
 historyTable=AppDataTable.init('#ldHistoryTable',{
  appSearch:false,searching:false,serverSide:true,processing:false,
  pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],
  order:[[1,'desc']],buttons:[],
  ajax:async function(request,callback){
   const o=request.order?.[0]||{};
   const sort=sortable[Number(o.column)]||'drawn_at';
   const direction=String(o.dir).toLowerCase()==='asc'?'asc':'desc';
   const params=new URLSearchParams({view:'history',start:String(request.start||0),length:String(request.length||25),sort_by:sort,sort_dir:direction});
   try{
    const response=await App.api('api/loyalty-draw.php?'+params.toString());
    const d=response.data||{};
    callback({draw:request.draw,recordsTotal:Number(d.total||0),recordsFiltered:Number(d.total||0),data:d.rows||[]});
   }catch(x){
    callback({draw:request.draw,recordsTotal:0,recordsFiltered:0,data:[]});
    error(x);
   }
  },
  columns:[
   {data:'draw_code',defaultContent:'',render:(v,t)=>t==='display'?esc(v):v},
   {data:'drawn_at',defaultContent:'',render:(v,t)=>t==='display'?esc(v):v},
   {data:null,orderable:true,render:(_v,t,r)=>t==='display'?esc(r.start_date)+' to '+esc(r.end_date):(r.start_date||'')},
   {data:'eligible_count',defaultContent:0,className:'text-end'},
   {data:'winner_count',defaultContent:0,className:'text-end'}
  ],
  language:{emptyTable:'No draws recorded.'}
 });
 if(!historyTable)throw Error('Could not initialize Draw History table.');
}

async function refresh(){const r=await App.api('api/loyalty-draw.php?view=init');const d=r.data||{};actions=(d.allowed_actions||[]).map(Number);E('ldActiveCount').textContent=String(d.active_customers??0);renderWinners(d.last_winners||[],d.recent_draws?.[0]?.draw_code||'');if(historyTable)historyTable.ajax.reload(null,true);else ensureHistoryTable();schedulePreview();}
function newToken(){if(!window.crypto?.randomUUID)throw Error('Secure browser crypto is required. Open the ERP over HTTPS or localhost.');return window.crypto.randomUUID();}
document.addEventListener('DOMContentLoaded',async()=>{
 try{confirmModal=bootstrap.Modal.getOrCreateInstance(E('ldConfirmModal'),{backdrop:'static'});ensureTable();await refresh();}
 catch(x){error(x);}
 Array.from(E('ldForm').querySelectorAll('input')).forEach(input=>input.addEventListener('change',()=>{if(input.name==='ldRule')ruleChange();else schedulePreview();}));
 Array.from(E('ldForm').querySelectorAll('input')).forEach(input=>input.addEventListener('input',()=>{schedulePreview();}));
 E('ldForm').addEventListener('submit',e=>{e.preventDefault();clearError();const f=collect();const count=parseInt(E('ldPrizeCount').value,10);
 if(!isValid(f)||!preview||!permitted()||!Number.isInteger(count)||count<1||count>100||count>preview.count){error(new Error('Enter a valid prize count no greater than the eligible customer count.'));return;}
 E('ldConfirmSummary').textContent='Randomly select '+count+' unique winner(s) from '+preview.count+' eligible customer(s). This draw will be saved as a permanent historical record.';
 confirmModal.show();});
 E('ldConfirmDraw').addEventListener('click',async()=>{if(loading||!preview)return;loading=true;const b=E('ldConfirmDraw');b.disabled=true;const f=collect();try{
 if(!isValid(f))throw Error('Filters changed. Preview again.');
 drawToken=drawToken||newToken();
 const r=await App.api('api/loyalty-draw.php',{method:'POST',body:{operation:'draw',...f,prize_count:E('ldPrizeCount').value,request_token:drawToken,fingerprint:preview.fingerprint}});
 confirmModal.hide();drawToken=null;toast(r.message||'Lucky Draw saved.');await refresh();
 }catch(x){confirmModal.hide();error(x);}finally{loading=false;b.disabled=false;}});
 window.lucide?.createIcons?.();
});
})();
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
