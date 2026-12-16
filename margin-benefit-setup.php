<?php
/** Fuel Station ERP | Settings > Margin/Benefit Setup | existing UI classes only. */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
$pageTitle='Margin/Benefit Setup';
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
</head><body><div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage">
<?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/layout.js"></script>
<div class="page-head">
 <div>
  <h1>Margin/Benefit Setup</h1>
  <p>Settings / Margin/Benefit Setup</p>
 </div>
 <div class="buttons d-flex gap-2 flex-wrap justify-content-end">
  <button class="btn btn-outline-secondary" type="button" id="fmbRefresh"><i data-lucide="refresh-cw"></i> Refresh</button>
 </div>
</div>
<div class="card mb-3">
 <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
  <div><h2>Fuel Margins</h2><p>Configure the margin amount for each fuel type selected for this branch.</p></div>
  <span class="badge bg-secondary" id="fmbFuelCount">0 fuels</span>
 </div>
 <div class="card-body">
  <div class="alert alert-danger" id="fmbError" role="alert" hidden></div>
  <div class="alert alert-info" id="fmbInfo" role="status" hidden></div>
  <form id="fmbForm" novalidate>
   <div class="table-responsive">
    <table class="table table-bordered table-hover align-middle mb-0">
     <thead class="table-light"><tr><th scope="col">SL No</th><th scope="col">Fuel Name</th><th scope="col">Margin Amount (₹)</th></tr></thead>
     <tbody id="fmbRows"><tr><td colspan="3" class="text-center muted py-4">Loading selected fuels...</td></tr></tbody>
    </table>
   </div>
   <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3">
    <span class="small muted" id="fmbLastSaved"></span>
    <span class="small muted">Saved margins are settings, not posted sales or profit.</span>
   </div>
   <div class="d-flex justify-content-center mt-4">
    <button type="submit" class="btn btn-primary" id="fmbSave" disabled><i data-lucide="save"></i> Save</button>
   </div>
  </form>
 </div>
</div>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div>
<script src="assets/js/appearance.js"></script>
<script>
(function(){
 'use strict';
 const el=id=>document.getElementById(id);
 const state={fuels:[],actions:[],revision:'',busy:false};
 const canUpdate=()=>state.actions.includes(3);
 function alertText(id,message){const box=el(id);box.textContent=message||'';box.hidden=!message;}
 function icons(){window.lucide?.createIcons?.();}
 function controls(){
   el('fmbRefresh').disabled=state.busy;
   el('fmbSave').disabled=state.busy||!canUpdate()||!state.fuels.length;
   el('fmbRows').querySelectorAll('input').forEach(input=>input.disabled=state.busy||!canUpdate());
 }
 function render(){
   const rows=el('fmbRows');rows.replaceChildren();
   el('fmbFuelCount').textContent=state.fuels.length+' selected fuel(s)';
   if(!state.fuels.length){
     const tr=document.createElement('tr'),td=document.createElement('td');td.colSpan=3;
     td.className='text-center muted py-4';
     td.textContent='No selected fuel types. Configure Settings → Bunk Master Setup → Fuel Types first.';
     tr.append(td);rows.append(tr);
   }
   state.fuels.forEach((fuel,index)=>{
     const tr=document.createElement('tr');tr.dataset.id=String(fuel.id);
     const serial=document.createElement('td');serial.textContent=String(index+1);
     const name=document.createElement('td');name.className='fw-semibold';name.textContent=String(fuel.name);
     const amountCell=document.createElement('td');
     const input=document.createElement('input');input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min='0';input.max='999999.9999';
     input.step='0.0001';input.placeholder='0';input.inputMode='decimal';input.className='form-control fmb-margin';
     input.value=Number(fuel.margin_amount)?String(fuel.margin_amount):'';input.setAttribute('aria-label','Margin amount for '+fuel.name);
     amountCell.append(input);tr.append(serial,name,amountCell);rows.append(tr);
   });
   alertText('fmbInfo',state.actions.includes(1)&&!canUpdate()
     ? 'View-only access. Enable Update permission under Roles & Permissions → Margin/Benefit Setup.' : '');
   controls();icons();
 }
 async function load(){
   state.busy=true;controls();alertText('fmbError','');
   try{
     const result=await window.App.api('api/margin-benefit-setup.php');
     const data=result.data||{};
     state.fuels=Array.isArray(data.fuels)?data.fuels:[];
     state.actions=Array.isArray(data.allowed_actions)?data.allowed_actions.map(Number):[];
     state.revision=String(data.revision||'');
     el('fmbLastSaved').textContent=data.updated_at?'Last saved: '+data.updated_at:'';
     render();
   }catch(error){
     state.fuels=[];state.actions=[];render();
     const message=error?.message||'Unable to load margins.';
     alertText('fmbError',message);
     window.showToast?.(message,{type:'danger',duration:3});
   }finally{state.busy=false;controls();}
 }
 async function save(event){
   event.preventDefault();if(state.busy||!canUpdate()||!state.fuels.length)return;
   const rows=[...el('fmbRows').querySelectorAll('tr[data-id]')];
   for(const row of rows){
     const input=row.querySelector('.fmb-margin');
     if(!window.Validation.checkNumbers(input))return;
   }
   const margins=rows.map(row=>({fuel_type_id:Number(row.dataset.id),
     margin_amount:row.querySelector('.fmb-margin').value.trim()||'0'}));
   state.busy=true;controls();alertText('fmbError','');
   try{
     const result=await window.App.api('api/margin-benefit-setup.php',{
       method:'POST',body:{operation:'save',revision:state.revision,margins}
     });
     window.showToast?.(result.message||'Fuel margins saved.',{type:'success',duration:3});
     await load();
   }catch(error){
     const message=error?.message||'Unable to save margins.';
     alertText('fmbError',message);
     window.showToast?.(message,{type:'danger',duration:3});
   }finally{state.busy=false;controls();}
 }
 document.addEventListener('DOMContentLoaded',()=>{
   if(!window.App?.api){alertText('fmbError','ERP application API did not load. Refresh the page.');return;}
   el('fmbRefresh').addEventListener('click',load);
   el('fmbForm').addEventListener('submit',save);
   icons();load();
 });
})();
</script>
</body></html>
