<?php
/** Fuel Station ERP | Settings > Incentive Settings */
declare(strict_types=1);
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'Incentive Settings';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
  <?php render_frontend_config_script(); ?>
  <script src="assets/js/runtime.js"></script>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
</head>
<body>
<div class="app-shell">
  <?php require __DIR__ . '/include/sidebar.php'; ?>
  <main class="main-stage">
    <?php require __DIR__ . '/include/topbar.php'; ?>
    <section class="page-content">
      <script src="assets/js/toaster.js"></script>
      <script src="assets/js/app.js"></script>
      <script src="assets/js/theme.js"></script>
      <script src="assets/js/layout.js"></script>
      <div class="page-head">
        <div>
          <h1>Update Incentive Scale</h1>
          <p>Settings / Incentive Settings · Gun-wise targets and rate per litre</p>
        </div>
        <div class="buttons d-flex align-items-center gap-2 flex-wrap">
          <a class="btn btn-outline-secondary" href="settings.php"><i data-lucide="arrow-left"></i> Settings</a>
          <button type="button" class="btn btn-outline-secondary" id="isRefresh"><i data-lucide="refresh-cw"></i> Refresh</button>
        </div>
      </div>

      <div class="card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div><h2>Gun Incentive Settings</h2><p>Rates and minimum targets are configured independently for each active gun in this branch.</p></div>
          <span class="badge bg-secondary" id="isGunCount">0 guns</span>
        </div>
        <div class="card-body">
          <div class="alert alert-danger" id="isError" role="alert" hidden></div>
          <div class="alert alert-info" id="isInfo" role="status" hidden></div>
          <form id="isForm" novalidate>
            <div class="table-responsive">
              <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                  <tr>
                    <th scope="col">Gun</th>
                    <th scope="col">Incentives per Litre (₹)</th>
                    <th scope="col">Minimum Sales Target (Litres)</th>
                  </tr>
                </thead>
                <tbody id="isRows">
                  <tr><td colspan="3" class="text-center text-secondary py-4">Loading active guns...</td></tr>
                </tbody>
              </table>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
              <div class="form-check form-switch d-flex align-items-center gap-2">
                <input class="form-check-input" type="checkbox" role="switch" id="isEnabled" disabled>
                <label class="form-check-label fw-semibold" for="isEnabled">Incentive Status <span id="isStatusLabel" class="badge bg-secondary">OFF</span></label>
              </div>
              <span class="small muted" id="isLastSaved"></span>
            </div>
            <p class="small muted mt-2 mb-3">A blank minimum target means 0 litres. An incentive applies only after the gun reaches its configured minimum litres for the relevant calculation period. Employee eligibility and final payouts are handled by the attendance/payroll workflow; this page only saves the scale.</p>
            <div class="d-flex justify-content-end">
              <button class="btn btn-primary" id="isSave" type="submit" disabled><i data-lucide="save"></i> Update</button>
            </div>
          </form>
        </div>
      </div>
    </section>
    <?php require __DIR__ . '/include/footer.php'; ?>
  </main>
</div>
<script src="assets/js/appearance.js"></script>
<script>
(function(){
  'use strict';
  const byId = id => document.getElementById(id);
  const state = {guns:[],actions:[],busy:false};
  const canEdit = () => state.actions.includes(3);
  const icons = () => {if (window.lucide?.createIcons) window.lucide.createIcons();};
  const errorBox = byId('isError'), infoBox = byId('isInfo');
  function message(text,kind='error') {
    const box=kind==='error'?errorBox:infoBox;
    box.textContent=text||'';box.hidden=!text;
    if(text && kind==='error')box.scrollIntoView({block:'nearest',behavior:'smooth'});
  }
  function toast(text,type='success') {
    if(typeof window.showToast==='function') window.showToast(text,{type,duration:3});
    else if(type==='danger') message(text);
  }
  function sync(){
    const disabled=state.busy||!canEdit();
    byId('isSave').disabled=disabled||!state.guns.length;
    byId('isEnabled').disabled=disabled;
    byId('isRefresh').disabled=state.busy;
    byId('isRows').querySelectorAll('input').forEach(input=>input.disabled=disabled);
    byId('isSave').title=!canEdit()?'Update permission required':(state.guns.length?'Save scale':'Add active guns first');
  }
  function td(){return document.createElement('td');}
  function render(){
    const tbody=byId('isRows');tbody.replaceChildren();
    byId('isGunCount').textContent=state.guns.length+' active gun(s)';
    if(!state.guns.length){
      const row=document.createElement('tr'),cell=td();cell.colSpan=3;cell.className='text-center text-secondary py-4';
      cell.textContent='No active guns. Configure them in Settings → Bunk Master Setup → Guns.';
      row.appendChild(cell);tbody.appendChild(row);
    }
    for(const gun of state.guns){
      const row=document.createElement('tr');row.dataset.id=String(gun.id);
      const name=td();name.className='fw-semibold';
      const glyph=document.createElement('i');glyph.dataset.lucide='fuel';glyph.setAttribute('aria-hidden','true');
      name.appendChild(glyph);name.appendChild(document.createTextNode(' '+gun.name+' - '+gun.fuel_name));
      const rateCell=td();const rate=document.createElement('input');rate.type='text';rate.inputMode='decimal';rate.setAttribute('data-validation','number');rate.className='form-control is-rate';
      rate.min='0';rate.max='9999.9999';rate.step='0.0001';rate.inputMode='decimal';rate.placeholder='0';
      rate.value=Number(gun.rate_per_litre)?String(gun.rate_per_litre):'';rate.setAttribute('aria-label','Incentive per litre for '+gun.name);
      rateCell.appendChild(rate);
      const targetCell=td();const target=document.createElement('input');target.type='text';target.inputMode='decimal';target.setAttribute('data-validation','number');target.className='form-control is-target';
      target.min='0';target.max='99999999.999';target.step='0.001';target.inputMode='decimal';
      target.placeholder='0';target.value=Number(gun.min_sales_litres)?String(gun.min_sales_litres):'';
      target.setAttribute('aria-label','Minimum sales target in litres for '+gun.name);
      targetCell.appendChild(target);
      row.append(name,rateCell,targetCell);tbody.appendChild(row);
    }
    if(!canEdit()&&state.actions.includes(1))message('View-only access. Enable Update permission for Incentive Settings in Roles & Permissions.','info');
    else message('','info');
    sync();icons();
  }
  async function load(){
    state.busy=true;sync();message('');message('','info');
    try{
      const result=await App.api('api/incentive-settings.php');const data=result.data||{};
      state.guns=Array.isArray(data.guns)?data.guns:[];
      state.actions=Array.isArray(data.allowed_actions)?data.allowed_actions.map(Number):[];
      byId('isEnabled').checked=data.enabled===true;
      byId('isStatusLabel').textContent=data.enabled===true?'ON':'OFF';
      byId('isStatusLabel').className='badge '+(data.enabled===true?'bg-success':'bg-secondary');
      byId('isLastSaved').textContent=data.updated_at?'Last updated: '+data.updated_at:'';
      render();
    } catch(err){
      state.actions=[];state.guns=[];render();message(err?.message||'Unable to load incentive settings.');
    } finally {state.busy=false;sync();}
  }
  byId('isEnabled').addEventListener('change',event=>{
    const on=event.target.checked;byId('isStatusLabel').textContent=on?'ON':'OFF';
    byId('isStatusLabel').className='badge '+(on?'bg-success':'bg-secondary');
  });
  byId('isForm').addEventListener('submit',async event=>{
    event.preventDefault();
    if(state.busy||!canEdit()||!state.guns.length)return;
    const list=[...byId('isRows').querySelectorAll('tr[data-id]')];
    for(const row of list){
      for(const input of row.querySelectorAll('input')){
        if(!window.Validation.checkNumbers(input))return;
      }
    }
    const guns=list.map(row=>({id:Number(row.dataset.id),
      rate_per_litre:row.querySelector('.is-rate').value.trim()||'0',
      min_sales_litres:row.querySelector('.is-target').value.trim()||'0'}));
    state.busy=true;sync();message('');
    try{
      const response=await App.api('api/incentive-settings.php',{
        method:'POST',body:{operation:'save',enabled:byId('isEnabled').checked,guns}
      });
      toast(response.message||'Incentive scale saved.');await load();
    }catch(err){const msg=err?.message||'Unable to update incentives.';message(msg);toast(msg,'danger');}
    finally{state.busy=false;sync();}
  });
  byId('isRefresh').addEventListener('click',load);
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',load,{once:true});else load();
  icons();
})();
</script>
</body>
</html>
