<?php
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'All Vendors / Suppliers';
$headStyles = ['https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css','https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts = ['https://code.jquery.com/jquery-3.7.1.min.js','https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js','https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js','https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?= web_h(app_theme_color()) ?>"><title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<?php foreach($headStyles as $src): ?><link rel="stylesheet" href="<?= web_h($src) ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css"><script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach($headScripts as $src): ?><script src="<?= web_h($src) ?>"></script><?php endforeach; ?></head>
<body><div class="app-shell"><?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229e"></script>
<div class="page-head"><div><h1>All Vendors / Suppliers</h1><p>Manage Lubes vendors, opening balances, purchases and outstanding payments.</p></div>
 <div class="buttons d-flex flex-wrap gap-2 align-items-center">
  <button type="button" class="btn btn-primary" id="vendorQuickButton"><i data-lucide="user-plus"></i> Add Vendor Names</button>
  <button type="button" class="btn btn-outline-primary" id="vendorOpeningButton"><i data-lucide="scale"></i> Set Opening Balance</button>
  <a class="btn btn-outline-primary" href="lubes-credit-ledger.php"><i data-lucide="book-open"></i> Credit Ledger</a>
  <button type="button" class="btn btn-outline-secondary" id="vendorRefreshButton"><i data-lucide="refresh-cw"></i> Refresh</button>
 </div></div>
<div id="vendorMessage" class="alert alert-warning" role="status" hidden></div>
<div class="row row-cols-2 row-cols-xl-4 g-3 mb-3">
 <?php foreach ([['vendorStatTotal','Total Vendors','users','blue'],['vendorStatActive','Active Vendors','user-check','green'],['vendorStatInactive','Inactive','user-x','orange'],['vendorStatOutstanding','Outstanding Due','wallet','teal']] as $stat): ?>
  <div class="col"><div class="card kpi-card h-100"><div class="card-body"><div class="d-flex align-items-center gap-3"><span class="kpi-icon <?= web_h($stat[3]) ?>"><i data-lucide="<?= web_h($stat[2]) ?>"></i></span><div><div class="kpi-label"><?= web_h($stat[1]) ?></div><div id="<?= web_h($stat[0]) ?>" class="kpi-value"><?= $stat[0]==='vendorStatOutstanding'?'₹0.00':'0' ?></div></div></div></div></div></div>
 <?php endforeach; ?>
</div>
<div class="card mb-3"><div class="card-body"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 align-items-end">
 <div class="col"><label for="vendorSearch" class="form-label">Search Vendor</label><input type="search" id="vendorSearch" class="form-control" placeholder="Vendor name, mobile or GSTIN"></div>
 <div class="col"><label for="vendorStatus" class="form-label">Status</label><select id="vendorStatus" class="form-select"><option value="">All Status</option><option value="1">Active</option><option value="0">Inactive</option></select></div>
 <div class="col"><button type="button" class="btn btn-outline-primary" id="vendorClearFilter"><i data-lucide="rotate-ccw"></i> Clear Filters</button></div>
</div></div></div>
<div class="card table-card"><div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h2 class="mb-1">Lubes Vendors &amp; Suppliers</h2><p class="muted mb-0">Click a vendor row to open details and purchase history.</p></div><strong id="vendorRowCount">0 vendors</strong></div>
<div class="table-scroll"><table id="vendorTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Vendor Name</th><th>Mobile Number</th><th>Category</th><th>Purchases</th><th>Outstanding</th><th>Status</th><th>Actions</th></tr></thead><tbody></tbody></table></div></div>
<?php require __DIR__.'/model/lubes-vendor-modals.php'; ?>
<script>
(function(window,document){'use strict';
 const E=id=>document.getElementById(id),$=window.jQuery;
 const esc=v=>$('<span>').text(v==null?'':String(v)).html();
 const money=v=>'₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const icons=()=>window.lucide?.createIcons?.();
 const toast=msg=>{if(window.showToast)showToast(msg,{type:'success',duration:3});};
 const error=(e,fallback)=>{if(App.showError)App.showError(e,fallback);else{E('vendorMessage').textContent=e.message||fallback;E('vendorMessage').hidden=false;}};
 const exports=(cols)=>['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:'All Lubes Vendors',exportOptions:{columns:cols}}));
 let items=[],allowed=[],table=null,editId=0,deleteId=0,pendingOpeningVendor=0;
 const permit=n=>allowed.includes(n),modals={};
 function open(id){modals[id].show();icons();}
 function rowNumber(_v,_t,_r,meta){return meta.row+meta.settings._iDisplayStart+1;}
 function filterRows(settings,data,index){if(settings.nTable.id!=='vendorTable')return true;const row=table.row(index).data();return !row||!E('vendorStatus').value||String(row.status)===E('vendorStatus').value;}
 function quickRow(name=''){const body=E('vendorQuickRows'),i=body.children.length+1;if(i>50)return;const tr=document.createElement('tr');const n=document.createElement('td');n.textContent=String(i);const td=document.createElement('td');const field=document.createElement('input');field.className='form-control';field.type='text';field.maxLength=190;field.placeholder='Enter Vendor Name';field.setAttribute('aria-label','Vendor '+i+' name');field.value=name;td.appendChild(field);tr.append(n,td);body.appendChild(tr);}
 function setOpeningType(type){const n=Number(type),btn=E('vendorOpeningToggle');E('vendorOpeningType').value=String(n);btn.textContent=n===1?'Due (+)':'Excess (−)';btn.classList.toggle('btn-danger',n===1);btn.classList.toggle('btn-success',n===2);}
 function openingForm(){E('vendorOpeningForm').reset();setOpeningType(1);const date=new Date();date.setDate(0);E('vendorOpeningDate').value=[date.getFullYear(),String(date.getMonth()+1).padStart(2,'0'),String(date.getDate()).padStart(2,'0')].join('-');fillVendorSelect(pendingOpeningVendor);open('vendorOpeningModal');}
 function fillVendorSelect(selected=0){const list=E('vendorOpeningSupplier');list.replaceChildren();const placeholder=document.createElement('option');placeholder.value='';placeholder.textContent='Select Vendor';list.appendChild(placeholder);items.filter(x=>Number(x.status)===1).forEach(x=>{const option=document.createElement('option');option.value=String(x.id);option.textContent=x.name;list.appendChild(option);});list.value=String(selected||'');}
 function rowUrl(row){return 'lubes-vendor-view.php?id='+encodeURIComponent(row.id);}
 function initialize(){
  table=AppDataTable.init('#vendorTable',{serverSide:false,searching:true,appSearch:false,autoWidth:false,pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],order:[],buttons:exports([1,2,3,4,5,6]),columns:[
   {data:null,orderable:false,searchable:false,render:rowNumber},
   {data:'name',render:(v,t)=>t==='display'?'<strong>'+esc(v)+'</strong>':v},
   {data:'mobile',render:(v,t)=>t==='display'?esc(v||'—'):v},
   {data:null,render:(_v,t)=>t==='display'?'Lubes':'Lubes'},
   {data:'purchase_count',className:'text-end',render:v=>Number(v||0)},
   {data:'balance',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v||0)},
   {data:'status',render:(v,t)=>t==='display'?(Number(v)?'<span class="dt-status active">Active</span>':'<span class="dt-status inactive">Inactive</span>'):v},
   {data:null,orderable:false,searchable:false,render:(_v,t,r)=>{
      if(t!=='display')return '';const id=Number(r.id);let out='<div class="d-flex flex-wrap align-items-center gap-2">';
      if(permit(3))out+='<button class="btn btn-outline-primary btn-sm" type="button" data-vendor-edit="'+id+'" title="Edit Vendor"><i data-lucide="pencil"></i></button>';
      if(permit(4))out+='<button class="btn btn-outline-danger btn-sm" type="button" data-vendor-delete="'+id+'" title="Delete Vendor"><i data-lucide="trash-2"></i></button>';
      if(permit(3)&&!Number(r.status))out+='<button class="btn btn-outline-success btn-sm" type="button" data-vendor-activate="'+id+'" title="Reactivate Vendor"><i data-lucide="circle-check"></i></button>';
      out+='<a class="btn btn-outline-primary btn-sm" href="lubes-credit-ledger.php?supplier_id='+id+'" title="Credit Ledger"><i data-lucide="book-open"></i></a>';
      out+='<a class="btn btn-outline-secondary btn-sm" href="lubes-purchase.php?supplier_id='+id+'" title="Purchase Report"><i data-lucide="receipt-text"></i></a>';
      return out+'</div>';
   }}
  ],language:{emptyTable:'No vendors found.'}});
  if(table._appControls?.searchRow)table._appControls.searchRow.hidden=true;
  $.fn.dataTable.ext.search.push(filterRows);$('#vendorTable').on('draw.dt',icons);
 }
 async function reload(){const result=await App.api('api/lubes-vendors.php?view=list'),data=result.data||{};items=data.vendors||[];allowed=(data.allowed_actions||[]).map(Number);
  table.clear().rows.add(items).draw();AppDataTable.applyExportPermissions(table,allowed);E('vendorRowCount').textContent=items.length+' vendor(s)';
  const s=data.summary||{};E('vendorStatTotal').textContent=s.total||0;E('vendorStatActive').textContent=s.active||0;E('vendorStatInactive').textContent=s.inactive||0;E('vendorStatOutstanding').textContent=money(s.outstanding);
  E('vendorQuickButton').disabled=!permit(2);E('vendorOpeningButton').disabled=!permit(2);icons();}
 async function call(payload){return App.api('api/lubes-vendors.php',{method:'POST',body:payload});}
 document.addEventListener('DOMContentLoaded',async function(){
  if(!window.App||!window.bootstrap?.Modal||!window.AppDataTable?.ensureAvailable?.()){
   E('vendorMessage').textContent='Required API, Bootstrap or DataTables scripts are not available.';E('vendorMessage').hidden=false;return;
  }
  ['vendorQuickModal','vendorEditModal','vendorOpeningGuideModal','vendorOpeningModal','vendorDeleteModal'].forEach(id=>modals[id]=bootstrap.Modal.getOrCreateInstance(E(id),{backdrop:'static'}));
  initialize();E('vendorSearch').addEventListener('input',()=>table.search(E('vendorSearch').value).draw());
  E('vendorStatus').addEventListener('change',()=>table.draw());E('vendorClearFilter').addEventListener('click',()=>{E('vendorSearch').value='';E('vendorStatus').value='';table.search('').draw();});
  E('vendorRefreshButton').addEventListener('click',()=>reload().catch(e=>error(e,'Unable to refresh vendors.')));
  E('vendorQuickButton').addEventListener('click',()=>{E('vendorQuickRows').replaceChildren();for(let i=0;i<5;i++)quickRow();open('vendorQuickModal');});
  E('vendorAddRow').addEventListener('click',()=>quickRow());
  E('vendorOpeningButton').addEventListener('click',()=>{pendingOpeningVendor=0;open('vendorOpeningGuideModal');});
  E('vendorGuideContinue').addEventListener('click',()=>{E('vendorOpeningGuideModal').addEventListener('hidden.bs.modal',openingForm,{once:true});modals.vendorOpeningGuideModal.hide();});
  E('vendorOpeningToggle').addEventListener('click',()=>setOpeningType(E('vendorOpeningType').value==='1'?2:1));
  E('vendorQuickForm').addEventListener('submit',async ev=>{ev.preventDefault();const names=[...E('vendorQuickRows').querySelectorAll('input')].map(i=>i.value.trim()).filter(Boolean);if(!names.length){error(new Error('Enter at least one vendor name.'),'Enter vendor names.');return;}
    const btn=E('vendorQuickSave');btn.disabled=true;try{const r=await call({operation:'bulk_add',names});modals.vendorQuickModal.hide();toast(r.message);await reload();}catch(e){error(e,'Could not add vendors.');}finally{btn.disabled=false;}});
  E('vendorEditForm').addEventListener('submit',async ev=>{ev.preventDefault();const btn=E('vendorEditSave');btn.disabled=true;try{const r=await call({operation:'save',supplier_id:editId,name:E('vendorEditName').value,mobile:E('vendorEditMobile').value,gstin:E('vendorEditGstin').value,address:E('vendorEditAddress').value});modals.vendorEditModal.hide();toast(r.message);await reload();}catch(e){error(e,'Could not update vendor.');}finally{btn.disabled=false;}});
  E('vendorOpeningForm').addEventListener('submit',async ev=>{ev.preventDefault();const btn=E('vendorOpeningSave');btn.disabled=true;try{const r=await call({operation:'opening',supplier_id:E('vendorOpeningSupplier').value,entry_date:E('vendorOpeningDate').value,amount:E('vendorOpeningAmount').value,entry_type:E('vendorOpeningType').value,narration:E('vendorOpeningNote').value});modals.vendorOpeningModal.hide();toast(r.message);await reload();}catch(e){error(e,'Could not save opening balance.');}finally{btn.disabled=false;}});
  E('vendorDeleteConfirm').addEventListener('click',async()=>{if(!deleteId)return;const btn=E('vendorDeleteConfirm');btn.disabled=true;try{const r=await call({operation:'delete',supplier_id:deleteId});modals.vendorDeleteModal.hide();toast(r.message);deleteId=0;await reload();}catch(e){error(e,'Unable to delete vendor.');}finally{btn.disabled=false;}});
  E('vendorTable').addEventListener('click',ev=>{
    const edit=ev.target.closest('[data-vendor-edit]'),del=ev.target.closest('[data-vendor-delete]');
    const active=ev.target.closest('[data-vendor-activate]');
    if(active){const id=Number(active.dataset.vendorActivate);call({operation:'status',supplier_id:id,status:1}).then(r=>{toast(r.message);return reload();}).catch(e=>error(e,'Could not reactivate vendor.'));return;}
    if(edit){const r=items.find(v=>Number(v.id)===Number(edit.dataset.vendorEdit));if(!r)return;editId=r.id;E('vendorEditName').value=r.name||'';E('vendorEditMobile').value=r.mobile||'';E('vendorEditGstin').value=r.gstin||'';E('vendorEditAddress').value=r.address||'';open('vendorEditModal');return;}
    if(del){const r=items.find(v=>Number(v.id)===Number(del.dataset.vendorDelete));if(!r)return;deleteId=r.id;E('vendorDeleteText').textContent='Delete '+r.name+'?';open('vendorDeleteModal');return;}
    if(ev.target.closest('a,button,input,select,label'))return;const tr=ev.target.closest('tr');const row=tr&&table.row(tr).data();if(row)location.href=rowUrl(row);
  });
  E('vendorTable').addEventListener('keydown',ev=>{if(ev.target.tagName!=='TR'||!['Enter',' '].includes(ev.key))return;const row=table.row(ev.target).data();if(row){ev.preventDefault();location.href=rowUrl(row);}});
  $('#vendorTable').on('draw.dt',()=>{$('#vendorTable tbody tr').attr({tabindex:'0',role:'link'});icons();});
  try{await reload();}catch(e){error(e,'Failed to load vendors.');}icons();
 });
})(window,document);
</script></section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
