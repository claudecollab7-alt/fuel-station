<?php
/** Fuel Station ERP Lubes product / Godown / Bunk inventory. */
require_once __DIR__ . '/include/web-config.php';
$pageTitle='Lubes Inventory';
$headStyles=['https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css','https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts=['https://code.jquery.com/jquery-3.7.1.min.js','https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js','https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js','https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo web_h($pageTitle); ?> · <?php echo web_h(app_name()); ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<?php foreach($headStyles as $url): ?><link rel="stylesheet" href="<?php echo web_h($url); ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css"><script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach($headScripts as $url): ?><script src="<?php echo web_h($url); ?>"></script><?php endforeach; ?></head>
<body><div class="app-shell"><?php require __DIR__ . '/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__ . '/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229c"></script>
<div class="page-head">
  <div class="flex-grow-1">
    <h1>Lubes Inventory</h1>
    <p>Products · Godown stock · Bunk/Table stock · transfers and product ledger</p>
    <!-- Ordinary compact action buttons; moduleShortcutCards is reserved for the module menu only. -->
    <div class="d-flex flex-wrap align-items-center gap-2 mt-3">
      <button class="btn btn-primary" id="lubeQuickAddButton" type="button" disabled title="Checking access permissions"><i data-lucide="plus-circle"></i> Quick Add Lube</button>
      <button class="btn btn-success" id="lubeBulkButton" type="button" disabled title="Checking access permissions"><i data-lucide="list-plus"></i> Quick Add Multiple</button>
      <button class="btn btn-info" id="lubeBulkUpdateButton" type="button" disabled title="Checking access permissions"><i data-lucide="table-properties"></i> Bulk Update</button>
      <button class="btn btn-warning" id="lubeImportButton" type="button" disabled title="Checking access permissions"><i data-lucide="file-spreadsheet"></i> Import Excel</button>
      <button class="btn btn-success" id="lubePurchaseButton" type="button" disabled title="Checking access permissions"><i data-lucide="package-plus"></i> Opening Lubes</button>
      <button class="btn btn-primary" id="lubeToTableButton" type="button" disabled title="Checking access permissions"><i data-lucide="arrow-right-left"></i> Transfer to Table</button>
      <button class="btn btn-secondary" id="lubeToGodownButton" type="button" disabled title="Checking access permissions"><i data-lucide="warehouse"></i> Transfer to Godown</button>
      <button class="btn btn-outline-primary" id="lubeOrderButton" type="button" disabled title="Checking access permissions"><i data-lucide="list-ordered"></i> Change Order</button>
    </div>
  </div>
  <button class="btn btn-outline-secondary" id="lubeRefresh" type="button"><i data-lucide="refresh-cw"></i> Refresh</button>
</div>
<div class="row row-cols-2 row-cols-lg-4 g-3 mb-3">
<div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="package"></i></span><div><div class="kpi-label">Lube Products</div><div class="kpi-value" id="lubeCount">0</div></div></div></div></div>
<div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon teal"><i data-lucide="warehouse"></i></span><div><div class="kpi-label">Godown Pieces</div><div class="kpi-value" id="lubeGodown">0</div></div></div></div></div>
<div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon green"><i data-lucide="shopping-basket"></i></span><div><div class="kpi-label">Bunk / Table Pieces</div><div class="kpi-value" id="lubeTable">0</div></div></div></div></div>
<div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon orange"><i data-lucide="wallet"></i></span><div><div class="kpi-label">Total Cost Stock Value</div><div class="kpi-value" id="lubeValue">₹0.00</div></div></div></div></div>
</div>
<div class="card mb-3"><div class="card-body"><div class="row row-cols-1 row-cols-md-3 g-3 align-items-end">
<div class="col"><div class="field mb-0"><label class="form-label" for="lubeSearch">Search Lubes</label><input id="lubeSearch" class="form-control" type="search" autocomplete="off" placeholder="Name, product code, HSN..."></div></div>
<div class="col"><div class="field mb-0"><label class="form-label" for="lubeStatusFilter">Status</label><select id="lubeStatusFilter" class="form-select"><option value="">All Status</option><option value="1">Active</option><option value="0">Inactive</option></select></div></div>
<div class="col"><div class="field mb-0"><label class="form-label" for="lubeStockFilter">Available Stock</label><select id="lubeStockFilter" class="form-select"><option value="">All Products</option><option value="with">In Stock</option><option value="without">Zero Stock</option></select></div></div>
</div></div></div>
<div id="lubeMessage" class="alert alert-warning" hidden role="alert"></div>
<div class="card table-card"><div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"><div><h2 class="mb-1">Available Lubes &amp; Stock in Bunk</h2><p class="muted mb-0">Click a product row to open stock history and details</p></div></div>
<div class="table-scroll"><table id="lubesTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Lube Name</th><th>Selling Price (MRP)</th><th>GST %</th><th>Godown Stock</th><th>Current Stock in Bunk</th><th>Total Stock</th><th>Stock Value (Cost)</th><th>Actions</th></tr></thead><tbody></tbody></table></div></div>
<?php require __DIR__ . '/model/lubes-modals.php'; ?>
<?php require __DIR__ . '/model/lubes-opening-purchase.php'; ?>
<script>
document.addEventListener('DOMContentLoaded',function(){
 'use strict';
 if(!window.App||!window.AppDataTable||!window.jQuery){
   var startupNotice=document.getElementById('lubeMessage');
   if(startupNotice){startupNotice.hidden=false;startupNotice.textContent='Lubes Inventory could not initialize: one of app.js, datatable.js or jQuery is missing. Please check browser Network/Console.';}
   return;
 }
 var $=window.jQuery, E=function(id){return document.getElementById(id);}, items=[],table=null,allowed=[],editRef='',dragRef='',tableInitFailure='';
 // Both model PHP files must be present. Do not instantiate Bootstrap on a missing element:
 // Bootstrap otherwise throws a misleading `reading backdrop` error.
 var requiredModalIds=['lubeBulkModal','lubeEditModal','lubeImportModal','lubeTransferModal',
   'lubeOrderModal','lubeBulkUpdateModal','lubeStatusModal','lubePurchaseModal'];
 var missing=requiredModalIds.filter(function(id){return !E(id);});
 if(missing.length || !window.bootstrap || !window.bootstrap.Modal){
   var alertBox=E('lubeMessage');
   if(alertBox){alertBox.hidden=false;alertBox.textContent=missing.length
     ? 'Required Lubes modal is missing: '+missing.join(', ')+'. Replace model/lubes-modals.php and model/lubes-opening-purchase.php together with this page.'
     : 'Bootstrap modal library is not loaded. Check the Bootstrap bundle include.';}
   return;
 }
 function modal(id){return bootstrap.Modal.getOrCreateInstance(E(id),{backdrop:'static'});}
 var m={bulk:modal('lubeBulkModal'),edit:modal('lubeEditModal'),importer:modal('lubeImportModal'),
   transfer:modal('lubeTransferModal'),order:modal('lubeOrderModal'),bulkUpdate:modal('lubeBulkUpdateModal'),
   status:modal('lubeStatusModal'),purchase:modal('lubePurchaseModal')},pendingStatus=null;
 function html(s){return $('<div>').text(s===null||s===undefined?'':String(s)).html();}
 function rupees(n){return '₹'+Number(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});}
 function nfmt(n){return Number(n||0).toLocaleString('en-IN',{maximumFractionDigits:3});}
 function icons(){if(window.lucide)lucide.createIcons();}
 function grant(a){return allowed.includes(Number(a));}
 var purchaseAllowed=false;
 function error(e,msg){if(App.showError)App.showError(e,msg);else E('lubeMessage').textContent=(e&&e.message)||msg;}
 function success(msg){if(window.showToast)showToast(msg,{type:'success',duration:3});}
 function modalOpen(mod){mod.show();setTimeout(icons,30);}
 // Keep action buttons visible at all times. The API controls what a login may do.
 // Never hide actions because the API could not load or a role is view-only.
 function permissionButtons(){
   var map={
     lubeQuickAddButton:2,lubeBulkButton:2,lubeImportButton:2,
     lubeToTableButton:3,lubeToGodownButton:3,lubeOrderButton:3,lubeBulkUpdateButton:3
   };
   var missingCreate=false,missingUpdate=false;
   Object.keys(map).forEach(function(id){
     var btn=E(id),required=map[id],permitted=grant(required);
     if(!btn)return;
     btn.hidden=false;
     btn.disabled=!permitted;
     btn.title=permitted?'':('Requires '+(required===2?'Create':'Update')+' permission for Lubes Inventory');
     btn.setAttribute('aria-disabled',String(!permitted));
     if(!permitted && required===2)missingCreate=true;
     if(!permitted && required===3)missingUpdate=true;
   });
   var purchaseButton=E('lubePurchaseButton');
   if(purchaseButton){
     purchaseButton.hidden=false;
     purchaseButton.disabled=!purchaseAllowed;
     purchaseButton.title=purchaseAllowed?'':'Requires Create permission for Lubes Purchase';
     purchaseButton.setAttribute('aria-disabled',String(!purchaseAllowed));
   }
   if(table)AppDataTable.applyExportPermissions(table,allowed);
   var notice=E('lubeMessage');
   if(notice){
     if(missingCreate||missingUpdate){
       var missing=[];
       if(missingCreate)missing.push('Create');
       if(missingUpdate)missing.push('Update');
       notice.textContent='Lubes Inventory is view-only for some actions. Missing '+missing.join(' / ')+' permission for this login. The buttons remain visible but disabled. Check Roles & Permissions for Lubes Inventory.';
       notice.hidden=false;
     } else if(tableInitFailure){notice.hidden=false;notice.textContent=tableInitFailure;}
     else {notice.hidden=true;notice.textContent='';}
   }
 }

 function setStats(s){E('lubeCount').textContent=Number(s.products||0).toLocaleString('en-IN');E('lubeGodown').textContent=nfmt(s.godown);E('lubeTable').textContent=nfmt(s.table_stock);E('lubeValue').textContent=rupees(s.stock_value);}
 function controls(){
  return [{extend:'copyHtml5',text:'Copy',exportOptions:{columns:[1,2,3,4,5,6,7]}},
    {extend:'csvHtml5',text:'CSV',exportOptions:{columns:[1,2,3,4,5,6,7]}},
    {extend:'excelHtml5',text:'Excel',exportOptions:{columns:[1,2,3,4,5,6,7]}},
    {extend:'pdfHtml5',text:'PDF',exportOptions:{columns:[1,2,3,4,5,6,7]}},
    {extend:'print',text:'Print',exportOptions:{columns:[1,2,3,4,5,6,7]}}];
 }
 function showRows(){
  if(!table)return;table.clear().rows.add(items).draw(false);icons();
 }
 function createTable(){
  table=AppDataTable.init('#lubesTable',{serverSide:false,searching:true,appSearch:false,pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],autoWidth:false,order:[],buttons:controls(),
   columns:[
    {data:null,orderable:false,searchable:false,render:function(d,t,r,meta){return meta.row+meta.settings._iDisplayStart+1;}},
    {data:'name',render:function(v,t,r){if(t!=='display')return v;var img=r.photo&&/^uploads\/lubes\/[a-f0-9]{32}\.(jpg|png|webp)$/.test(r.photo)?'<img src="'+html(r.photo)+'" alt="" width="38" height="38" class="rounded border object-fit-contain">':'<i data-lucide="package"></i>';return '<div class="d-flex align-items-center gap-2">'+img+'<div><strong>'+html(v)+'</strong><div class="muted small">'+html(r.code)+'</div></div></div>'; }},
    {data:'mrp',className:'text-end',render:function(v,t){return t==='display'?rupees(v):Number(v);}},
    {data:'gst_rate',className:'text-end',render:function(v,t){return t==='display'?Number(v).toFixed(2)+'%':Number(v);}},
    {data:'godown',className:'text-end',render:function(v,t){return t==='display'?nfmt(v):Number(v);}},
    {data:'table_stock',className:'text-end',render:function(v,t){return t==='display'?nfmt(v):Number(v);}},
    {data:'total',className:'text-end',render:function(v,t){return t==='display'?nfmt(v):Number(v);}},
    {data:null,className:'text-end',render:function(v,t,r){var val=r.total*r.average_cost;return t==='display'?rupees(val):val;}},
    {data:null,orderable:false,searchable:false,className:'table-action-icons',render:function(v,t,r){if(t!=='display')return '';var h='';if(grant(3))h+='<button class="table-icon-action edit" type="button" data-lube-action="edit" data-ref="'+html(r.ref)+'" title="Edit"><i data-lucide="pencil"></i></button>';
       h+='<a class="table-icon-action" href="lubes-view.php?ref='+encodeURIComponent(r.ref)+'#ledger" title="Stock Ledger"><i data-lucide="list-ordered"></i></a>';
       if(grant(3))h+='<button class="table-icon-action '+(r.status?'danger':'success')+'" type="button" data-lube-action="status" data-ref="'+html(r.ref)+'" title="'+(r.status?'Deactivate':'Activate')+'"><i data-lucide="'+(r.status?'trash-2':'circle-check')+'"></i></button>';
       return h;}}
   ],language:{emptyTable:'No lubricant products found.'}});
  if(table._appControls&&table._appControls.searchRow)table._appControls.searchRow.hidden=true;
  AppDataTable.applyExportPermissions(table,[]);
  $.fn.dataTable.ext.search.push(function(settings,data,index){if(settings.nTable.id!=='lubesTable')return true;
    var row=table.row(index).data();if(!row)return true;
    if(E('lubeStatusFilter').value!==''&&String(row.status)!==E('lubeStatusFilter').value)return false;
    var stock=E('lubeStockFilter').value;if(stock==='with'&&row.total<=0)return false;if(stock==='without'&&row.total>0)return false;return true;
  });
  $('#lubesTable').on('draw.dt',icons);
 }
 async function reload(){
   try{var res=await App.api('api/lubes.php?view=list'),data=res.data||{};
     items=data.products||[];allowed=(data.allowed_actions||[]).map(Number);
     try{
       var pr=await App.api('api/lubes-operations.php?view=bootstrap&context=purchase');
       purchaseAllowed=(pr.data.allowed_actions||[]).map(Number).includes(2);
     }catch(_permissionError){purchaseAllowed=false;}
     setStats(data.summary||{});permissionButtons();showRows();
   }catch(e){
     var notice=E('lubeMessage');
     if(notice){notice.hidden=false;notice.textContent='Lubes Inventory could not load permissions or products: '+(e&&e.message?e.message:'Check api/lubes.php and your login access.');}
     error(e,'Unable to load lubes inventory.');
   }
 }
 function item(ref){return items.find(function(p){return p.ref===ref;});}
 function bulkRow(i){var tr=document.createElement('tr');tr.innerHTML='<td>'+i+'</td><td><input class="form-control" maxlength="190" placeholder="Lube name" data-name></td><td><input class="form-control" min="0" step="0.01" type="text" inputmode="decimal" data-validation="number" placeholder="MRP" data-mrp></td>';E('lubeBulkRows').appendChild(tr);}
 function resetBulk(){E('lubeBulkRows').innerHTML='';for(var i=1;i<=10;i++)bulkRow(i);}
 E('lubeQuickAddButton').addEventListener('click',function(){openEdit('');});
 E('lubeBulkButton').addEventListener('click',function(){resetBulk();modalOpen(m.bulk);});
 E('lubeBulkRowAdd').addEventListener('click',function(){var n=E('lubeBulkRows').children.length;if(n<20)bulkRow(n+1);});
 async function submitForm(form,operation,modal,after){var fd=new FormData(form);fd.set('operation',operation);var btn=form.querySelector('[type=submit]');btn.disabled=true;
   try{var result=await App.api('api/lubes.php',{method:'POST',body:fd});modal.hide();success(result.message);await reload();if(after)after(result);}
   catch(e){error(e,'Unable to save.');}finally{btn.disabled=false;}
 }
 E('lubeBulkForm').addEventListener('submit',async function(ev){ev.preventDefault();var rows=Array.from(E('lubeBulkRows').children),vals=[];
   rows.forEach(function(tr){var name=tr.querySelector('[data-name]').value.trim(),mrp=tr.querySelector('[data-mrp]').value.trim();if(name)vals.push({name:name,mrp:mrp||'0',gst_rate:18,unit:'Pieces',product_type:1,pieces_per_box:1});});
   if(!vals.length){error({message:'Enter at least one lubricant name.'},'No products.');return;}
   var button=this.querySelector('[type=submit]');button.disabled=true;
   try{var response=await App.api('api/lubes.php',{method:'POST',body:{operation:'bulk_add',items:vals}});m.bulk.hide();success(response.message);await reload();}
   catch(e){error(e,'Unable to add products.');}finally{button.disabled=false;}
 });
 function openEdit(ref){var p=ref?item(ref):null;editRef=ref||'';E('lubeEditForm').reset();E('lubeEditRef').value=editRef;
  E('lubeEditTitle').textContent=p?'Edit Lube':'Add Lube';E('lubeCode').value=p?p.code:'';E('lubeName').value=p?p.name:'';
  E('lubeMrp').value=p?p.mrp:'';E('lubeGst').value=p?p.gst_rate:18;E('lubeType').value=p?p.product_type:1;
  E('lubeUnit').value=p?p.unit:'Pieces';E('lubeHsn').value=p?p.hsn_code||'':'';E('lubeBox').value=p?p.pieces_per_box:1;
  E('lubePhotoPreview').hidden=!(p&&p.photo);if(p&&p.photo)E('lubePhotoPreview').src=p.photo;
  modalOpen(m.edit);
 }
 E('lubeEditForm').addEventListener('submit',function(ev){ev.preventDefault();submitForm(this,editRef?'update':'add',m.edit);});
 E('lubeImportButton').addEventListener('click',function(){E('lubeImportForm').reset();modalOpen(m.importer);});
 E('lubeImportForm').addEventListener('submit',function(ev){ev.preventDefault();submitForm(this,'import',m.importer);});
 function openTransfer(from){E('lubeTransferForm').reset();E('lubeTransferSource').value=from;
  E('lubeTransferTitle').textContent=from===1?'Move Lubes to Table':'Move Lubes to Godown';
  E('lubeTransferFromHeader').textContent=from===1?'Godown Stock':'Table Stock';E('lubeTransferToHeader').textContent=from===1?'Table Stock':'Godown Stock';
  E('lubeTransferRows').innerHTML='';items.filter(function(p){return p.status===1;}).forEach(function(p,i){var tr=document.createElement('tr');tr.dataset.ref=p.ref;
    var parts=[String(i+1),html(p.name)+'<div class="muted small">'+html(p.code)+'</div>',nfmt(from===1?p.godown:p.table_stock),nfmt(from===1?p.table_stock:p.godown)];
    tr.innerHTML=parts.map(function(part){return '<td>'+part+'</td>';}).join('')+'<td><input class="form-control" type="text" inputmode="decimal" data-validation="number" min="0" step="0.001" max="'+(from===1?p.godown:p.table_stock)+'" placeholder="Qty" data-transfer-qty></td>';
    E('lubeTransferRows').appendChild(tr);
  });modalOpen(m.transfer);
 }
 E('lubeToTableButton').addEventListener('click',function(){openTransfer(1);});
 E('lubeToGodownButton').addEventListener('click',function(){openTransfer(2);});
 E('lubeTransferForm').addEventListener('submit',async function(ev){ev.preventDefault();var vals=[];E('lubeTransferRows').querySelectorAll('tr').forEach(function(tr){var v=Number(tr.querySelector('[data-transfer-qty]').value||0);if(v>0)vals.push({ref:tr.dataset.ref,quantity:v});});
   if(!vals.length){error({message:'Enter at least one transfer quantity.'},'No stock selected.');return;}
   var button=this.querySelector('[type=submit]');button.disabled=true;try{var res=await App.api('api/lubes.php',{method:'POST',body:{operation:'transfer',from_location:E('lubeTransferSource').value,notes:E('lubeTransferNotes').value,items:vals}});m.transfer.hide();success(res.message);await reload();}
   catch(e){error(e,'Stock transfer failed.');}finally{button.disabled=false;}
 });
 // Bulk Update edits product master fields only; stock changes must use the audited transfer/purchase flow.
 var bulkOriginal=new Map();
 function bulkUpdateRow(p,index){
   var tr=document.createElement('tr'); tr.dataset.ref=p.ref;
   tr.innerHTML='<td>'+(index+1)+'</td>'+
     '<td><input class="form-control" data-bu="name" maxlength="150" required></td>'+
     '<td><input class="form-control" data-bu="mrp" type="text" inputmode="decimal" data-validation="number" min="0" step="0.01" required></td>'+
     '<td><input class="form-control" data-bu="gst_rate" type="text" inputmode="decimal" data-validation="number" min="0" max="100" step="0.01" required></td>'+
     '<td><select class="form-select" data-bu="unit"><option value="Pieces">Pieces</option><option value="Bottles">Bottles</option><option value="Litres">Litres</option></select></td>'+
     '<td><select class="form-select" data-bu="product_type"><option value="1">Lube</option><option value="2">Other</option></select></td>'+
     '<td><input class="form-control" data-bu="hsn_code" maxlength="12" inputmode="numeric"></td>'+
     '<td><input class="form-control" data-bu="product_code" maxlength="60" required></td>'+
     '<td><input class="form-control" data-bu="pieces_per_box" type="text" inputmode="numeric" data-validation="number" min="1" step="1" required></td>';
   var values={name:p.name,mrp:Number(p.mrp).toFixed(2),gst_rate:Number(p.gst_rate).toFixed(2),
     unit:p.unit,product_type:String(p.product_type),hsn_code:p.hsn_code||'',product_code:p.code,
     pieces_per_box:String(p.pieces_per_box)};
   Object.keys(values).forEach(function(key){tr.querySelector('[data-bu="'+key+'"]').value=values[key];});
   bulkOriginal.set(p.ref,values);
   return tr;
 }
 function bulkUpdateValues(tr){
   var value={}; tr.querySelectorAll('[data-bu]').forEach(function(field){value[field.dataset.bu]=field.value.trim();});
   return value;
 }
 function openBulkUpdate(){
   var tbody=E('lubeBulkUpdateRows');tbody.innerHTML='';bulkOriginal.clear();
   E('lubeBulkUpdateSearch').value='';
   items.forEach(function(p,i){tbody.appendChild(bulkUpdateRow(p,i));});
   E('lubeBulkUpdateCount').textContent=String(items.length)+' products · Changes to product details only (no stock changes)';
   modalOpen(m.bulkUpdate);
 }
 E('lubeBulkUpdateButton').addEventListener('click',openBulkUpdate);
 E('lubeBulkUpdateSearch').addEventListener('input',function(){
   var term=this.value.trim().toLocaleLowerCase();
   E('lubeBulkUpdateRows').querySelectorAll('tr').forEach(function(tr){
     var p=item(tr.dataset.ref),match=!term || (p.name+' '+p.code).toLocaleLowerCase().includes(term);
     tr.hidden=!match;
   });
 });
 E('lubeBulkUpdateForm').addEventListener('submit',async function(event){
   event.preventDefault();
   // Include hidden rows: edits made before filtering must never be silently discarded.
   var changed=[],message=E('lubeBulkUpdateError');message.hidden=true;
   E('lubeBulkUpdateRows').querySelectorAll('tr').forEach(function(tr){
     var values=bulkUpdateValues(tr),prior=bulkOriginal.get(tr.dataset.ref);
     if(!prior)return;
     if(Object.keys(values).some(function(key){return values[key]!==prior[key];})){
       changed.push(Object.assign({ref:tr.dataset.ref},values));
     }
   });
   if(!changed.length){message.textContent='No product details were changed.';message.hidden=false;return;}
   var save=E('lubeBulkUpdateSave');save.disabled=true;
   try{
     var result=await App.api('api/lubes.php',{method:'POST',body:{operation:'bulk_update',items:changed}});
     m.bulkUpdate.hide();success(result.message);await reload();
   }catch(err){message.textContent=err&&err.message?err.message:'Unable to bulk update products.';message.hidden=false;error(err,'Bulk update failed.');}
   finally{save.disabled=false;}
 });
 function orderRow(p){var row=document.createElement('div');row.className='card';row.draggable=true;row.dataset.ref=p.ref;
  row.innerHTML='<div class="card-body d-flex align-items-center gap-2"><i data-lucide="grip-vertical"></i><strong class="flex-grow-1">'+html(p.name)+'</strong><button class="btn btn-outline-secondary btn-sm" type="button" data-move="up" aria-label="Move up"><i data-lucide="arrow-up"></i></button><button class="btn btn-outline-secondary btn-sm" type="button" data-move="down" aria-label="Move down"><i data-lucide="arrow-down"></i></button></div>';
  row.addEventListener('dragstart',function(ev){dragRef=p.ref;if(ev.dataTransfer){ev.dataTransfer.effectAllowed='move';ev.dataTransfer.setData('text/plain',p.ref);}});
  row.addEventListener('dragover',function(ev){ev.preventDefault();if(ev.dataTransfer)ev.dataTransfer.dropEffect='move';});
  row.addEventListener('drop',function(ev){ev.preventDefault();var parent=E('lubeOrderRows'),dragged=Array.from(parent.children).find(function(r){return r.dataset.ref===dragRef;});
    if(dragged&&dragged!==row){var rect=row.getBoundingClientRect();parent.insertBefore(dragged,ev.clientY>rect.top+rect.height/2?row.nextSibling:row);}
    dragRef='';});
  row.addEventListener('dragend',function(){dragRef='';});
  row.querySelectorAll('[data-move]').forEach(function(b){b.addEventListener('click',function(){if(b.dataset.move==='up'&&row.previousElementSibling)row.parentNode.insertBefore(row,row.previousElementSibling);if(b.dataset.move==='down'&&row.nextElementSibling)row.parentNode.insertBefore(row.nextElementSibling,row);});});return row;
 }
 E('lubeOrderButton').addEventListener('click',function(){E('lubeOrderRows').innerHTML='';items.forEach(function(p){E('lubeOrderRows').appendChild(orderRow(p));});modalOpen(m.order);});
 E('lubeOrderSave').addEventListener('click',async function(){var b=this;b.disabled=true;try{var refs=Array.from(E('lubeOrderRows').children).map(function(row){return row.dataset.ref;});var result=await App.api('api/lubes.php',{method:'POST',body:{operation:'reorder',refs:refs}});m.order.hide();success(result.message);await reload();}catch(e){error(e,'Could not reorder.');}finally{b.disabled=false;}});
 E('lubesTable').addEventListener('click',async function(ev){var button=ev.target.closest('[data-lube-action]');if(button){ev.preventDefault();ev.stopPropagation();var ref=button.dataset.ref,p=item(ref);if(!p)return;
    if(button.dataset.lubeAction==='edit'){openEdit(ref);return;}
    if(button.dataset.lubeAction==='status'){
      var next=p.status?0:1;pendingStatus={ref:ref,status:next};
      E('lubeStatusTitle').textContent=next?'Activate Lube':'Deactivate Lube';
      E('lubeStatusMessage').textContent=(next?'Activate ':'Deactivate ')+p.name+'?';
      modalOpen(m.status);
    }return;
   }
   if(ev.target.closest('a,button,input,select'))return;
   var tr=ev.target.closest('tr');if(!tr||!table)return;var p=table.row(tr).data();if(p)location.href='lubes-view.php?ref='+encodeURIComponent(p.ref);
 });
 E('lubeStatusConfirm').addEventListener('click',async function(){if(!pendingStatus)return;var b=this;b.disabled=true;try{var res=await App.api('api/lubes.php',{method:'POST',body:{operation:'status',ref:pendingStatus.ref,status:pendingStatus.status}});m.status.hide();pendingStatus=null;success(res.message);await reload();}catch(e){error(e,'Unable to update status.');}finally{b.disabled=false;}});
 E('lubeRefresh').addEventListener('click',reload);
 E('lubeSearch').addEventListener('input',function(){if(table)table.search(this.value).draw();});
 ['lubeStatusFilter','lubeStockFilter'].forEach(function(id){E(id).addEventListener('change',function(){if(table)table.draw();});});

 // Opening Lubes Purchase: complete purchase entry rendered in model/lubes-opening-purchase.php.
 // Reuse the current inventory products and the existing authenticated purchase API.
 var purchaseLimit=100;
 function purchaseMessage(message){
   var el=E('luPurchaseAlert');el.textContent=message||'';el.hidden=!message;
 }
 function purchaseMoney(value){return rupees(value);}
 function purchaseRound(value){return Math.round((Number(value)+Number.EPSILON)*100)/100;}
 function purchaseProducts(){return items.filter(function(p){return Number(p.status)===1;});}
 function purchaseRow(){
   var holder=E('luPurchaseRows'),index=holder.children.length;
   if(index>=purchaseLimit){purchaseMessage('Maximum '+purchaseLimit+' purchase lines allowed.');return;}
   var tr=document.createElement('tr');
   var options='<option value="">Select product</option>';
   purchaseProducts().forEach(function(p){options+='<option value="'+html(p.ref)+'">'+html(p.name)+' · '+html(p.code)+'</option>';});
   tr.innerHTML='<td data-line-no>'+(index+1)+'</td>'+
     '<td><select class="form-select" data-purchase-product>'+options+'</select><div data-purchase-box class="small muted"></div></td>'+
     '<td><input class="form-control" data-purchase-value="boxes" type="text" inputmode="numeric" data-validation="number" min="0" step="1" value="" placeholder="0"></td>'+
     '<td><input class="form-control" data-purchase-value="pieces" type="text" inputmode="decimal" data-validation="number" min="0" step="0.001" value="" placeholder="0"></td>'+
     '<td><input class="form-control" data-purchase-value="rate" type="text" inputmode="decimal" data-validation="number" min="0" step="0.0001" placeholder="0.00"></td>'+
     '<td><input class="form-control" data-purchase-value="discount" type="text" inputmode="decimal" data-validation="number" min="0" step="0.01" value="" placeholder="0"></td>'+
     '<td data-purchase-taxable>₹0.00</td><td data-purchase-cgst>₹0.00</td><td data-purchase-sgst>₹0.00</td><td data-purchase-total>₹0.00</td>'+
     '<td><button class="btn btn-outline-secondary btn-sm" type="button" data-remove-purchase aria-label="Remove row"><i data-lucide="x"></i></button></td>';
   holder.appendChild(tr);
   tr.addEventListener('input',purchaseCalc);
   tr.addEventListener('change',function(event){
     if(event.target.matches('[data-purchase-product]')){
       var selected=purchaseProduct(tr),label=tr.querySelector('[data-purchase-box]');
       label.textContent=selected?('1 box = '+selected.pieces_per_box+' pcs · GST '+selected.gst_rate+'%'):'';
     }
     purchaseCalc();
   });
   tr.querySelector('[data-remove-purchase]').addEventListener('click',function(){
     tr.remove();Array.from(holder.children).forEach(function(row,i){row.querySelector('[data-line-no]').textContent=String(i+1);});purchaseCalc();
   });
   icons();
 }
 function purchaseProduct(tr){
   var ref=tr.querySelector('[data-purchase-product]').value;
   return items.find(function(p){return p.ref===ref;});
 }
 function purchaseCalc(){
   var taxable=0,gstTotal=0;
   Array.from(E('luPurchaseRows').children).forEach(function(tr){
     var p=purchaseProduct(tr),cells=tr.querySelectorAll('[data-purchase-value]');
     var boxes=Number(cells[0].value||0),loose=Number(cells[1].value||0),rate=Number(cells[2].value||0),discount=Number(cells[3].value||0);
     var qty=boxes*(p?Number(p.pieces_per_box):1)+loose;
     var gross=purchaseRound(qty*rate),base=purchaseRound(Math.max(0,gross-discount));
     var gst=p?purchaseRound(base*Number(p.gst_rate)/100):0;
     var cgst=purchaseRound(gst/2),sgst=purchaseRound(gst-cgst);
     tr.querySelector('[data-purchase-taxable]').textContent=purchaseMoney(base);
     tr.querySelector('[data-purchase-cgst]').textContent=purchaseMoney(cgst);
     tr.querySelector('[data-purchase-sgst]').textContent=purchaseMoney(sgst);
     tr.querySelector('[data-purchase-total]').textContent=purchaseMoney(base+gst);
     if(p&&qty>0){taxable+=base;gstTotal+=gst;}
   });
   taxable=purchaseRound(taxable);gstTotal=purchaseRound(gstTotal);
   E('luTaxable').textContent=purchaseMoney(taxable);
   E('luGst').textContent=purchaseMoney(gstTotal);
   E('luGrand').textContent=purchaseMoney(taxable+gstTotal);
 }
 function openPurchase(){
   E('lubePurchaseForm').reset();purchaseMessage('');E('luPurchaseRows').innerHTML='';
   E('luDate').value=E('luDate').defaultValue;
   if(!purchaseProducts().length){
     purchaseMessage('No active lubricant products found. Create a lube using Quick Add first.');
   }
   for(var i=0;i<3;i++)purchaseRow();
   purchaseCalc();modalOpen(m.purchase);
 }
 E('lubePurchaseButton').addEventListener('click',openPurchase);
 E('luAddLine').addEventListener('click',purchaseRow);
 E('lubePurchaseForm').addEventListener('submit',async function(ev){
   ev.preventDefault();purchaseMessage('');
   var form=this; if(window.Validation&&!window.Validation.checkNumbers(form))return; if(!form.reportValidity())return;
   var lines=[],seen=new Set(),invalid='';
   Array.from(E('luPurchaseRows').children).forEach(function(tr){
     var ref=tr.querySelector('[data-purchase-product]').value,inputs=tr.querySelectorAll('[data-purchase-value]');
     var boxes=Number(inputs[0].value||0),loose=Number(inputs[1].value||0),rate=Number(inputs[2].value||0),discount=Number(inputs[3].value||0);
     if(!ref&&!boxes&&!loose&&!rate&&!discount)return;
     if(!ref||seen.has(ref)||!Number.isInteger(boxes)||boxes<0||loose<0||rate<=0||discount<0||boxes+loose<=0){
       invalid='Select unique products and enter valid boxes, pieces and purchase rate.';return;
     }
     var p=purchaseProduct(tr),gross=purchaseRound((boxes*(p?p.pieces_per_box:1)+loose)*rate);
     if(discount>gross){invalid='Discount cannot exceed the purchase amount.';return;}
     seen.add(ref);lines.push({ref:ref,boxes:boxes,pieces:loose,rate:rate,discount:discount});
   });
   if(invalid||!lines.length){purchaseMessage(invalid||'Enter at least one valid purchase product.');return;}
   var save=E('luSave');save.disabled=true;
   try{
     var result=await App.api('api/lubes.php',{method:'POST',body:{
       operation:'purchase',supplier_name:E('luSupplier').value.trim(),invoice_no:E('luInvoice').value.trim(),
       purchase_date:E('luDate').value,purchase_kind:E('luKind').value,location_type:E('luDestination').value,
       payment_mode:E('luMode').value,notes:E('luNotes').value.trim(),items:lines
     }});
     m.purchase.hide();success(result.message);await reload();
   }catch(error){purchaseMessage(error.message||'Unable to save purchase.');if(App.showError)App.showError(error,'Could not save Lubes purchase.');}
   finally{save.disabled=false;}
 });
 try{createTable();}catch(tableError){
   tableInitFailure='Inventory table could not initialize: '+(tableError&&tableError.message?tableError.message:'Unknown DataTables error');
   var tableNotice=E('lubeMessage');
   if(tableNotice){tableNotice.hidden=false;tableNotice.textContent=tableInitFailure;}
   if(window.console&&console.error)console.error('Lubes DataTables initialization failed',tableError);
 }
 // Permissions must still load even if DataTables initialization fails.
 reload();
 icons();
});
</script>
</section><?php require __DIR__ . '/include/footer.php'; ?></main></div></body></html>
  