<?php
/** Fuel Station ERP | Loyalty Program > Update Reward Value. */
declare(strict_types=1);
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'Update Reward Value';
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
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
<div class="row justify-content-center">
 <div class="col-12 col-lg-10 col-xl-9">
  <div class="card">
   <div class="card-header text-center"><h1 class="fs-4 fw-semibold mb-0">REWARD POINT SETTINGS</h1></div>
   <div class="card-body p-3 p-lg-4">
    <div id="lrError" role="alert" class="alert alert-danger mb-3" hidden></div>
    <form id="lrForm" autocomplete="off">
     <div class="mb-3">
      <label class="form-label fw-semibold" for="lrPetrol">Petrol Reward Value <span class="text-danger">*</span></label>
      <input type="text" inputmode="decimal" data-validation="number" data-decimal-places="3" min="0" class="form-control" id="lrPetrol" name="petrol_points_per_litre" placeholder="0.5" maxlength="8" required aria-describedby="lrUnit">
     </div>
     <div class="mb-4">
      <label class="form-label fw-semibold" for="lrDiesel">Diesel Reward Value <span class="text-danger">*</span></label>
      <input type="text" inputmode="decimal" data-validation="number" data-decimal-places="3" min="0" class="form-control" id="lrDiesel" name="diesel_points_per_litre" placeholder="0.25" maxlength="8" required aria-describedby="lrUnit">
     </div>
     <div class="text-center">
      <button type="submit" id="lrSave" class="btn btn-success" disabled><i data-lucide="check"></i> UPDATE</button>
     </div>
     <div id="lrUnit" class="small text-muted text-center mt-2">Reward points per litre; 0 disables earning for that fuel.</div>
    </form>
   </div>
  </div>
 </div>
</div>
<script>
(function(){
 'use strict';
 const E = id => document.getElementById(id);
 let canUpdate = false, busy = false;
 function setError(message){const box=E('lrError');box.textContent=message||'Unable to update reward values.';box.hidden=false;}
 function clearError(){const box=E('lrError');box.hidden=true;box.textContent='';}
 function valid(v){return /^(?:0|[1-9][0-9]{0,3})(?:\.[0-9]{1,3})?$/.test(v)&&Number(v)<=1000;}
 function refreshButton(){E('lrSave').disabled=busy||!canUpdate;}
 document.addEventListener('DOMContentLoaded',async()=>{
  try{
   const r=await App.api('api/loyalty-rewards.php');
   const d=r.data||{}, settings=d.settings||{};
   E('lrPetrol').value=settings.petrol_points_per_litre==null?'':String(settings.petrol_points_per_litre);
   E('lrDiesel').value=settings.diesel_points_per_litre==null?'':String(settings.diesel_points_per_litre);
   canUpdate=(d.allowed_actions||[]).map(Number).includes(3);
   refreshButton();
  }catch(error){setError(error?.message||'Unable to load reward settings.');}
  E('lrForm').addEventListener('submit',async event=>{
   event.preventDefault();if(busy||!canUpdate)return;
   clearError();const petrol=E('lrPetrol').value.trim(),diesel=E('lrDiesel').value.trim();
   if(!valid(petrol)||!valid(diesel)){setError('Enter values from 0 to 1000, with at most three decimal places.');return;}
   busy=true;refreshButton();
   try{
    const r=await App.api('api/loyalty-rewards.php',{method:'POST',body:{operation:'save',petrol_points_per_litre:petrol,diesel_points_per_litre:diesel}});
    if(window.showToast)window.showToast(r.message||'Reward values updated.',{type:'success',duration:3});
    else E('lrError').hidden=true;
   }catch(error){setError(error?.message||'Could not save the reward values.');}
   finally{busy=false;refreshButton();}
  });
  window.lucide?.createIcons?.();
 });
})();
</script>
</section>
<?php require __DIR__ . '/include/footer.php'; ?>
</main>
</div>
</body>
</html>
