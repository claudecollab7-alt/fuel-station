<?php
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'Credit Lubes Purchase Ledger';
$headStyles = [
 'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
 'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'
];
$headScripts = [
 'https://code.jquery.com/jquery-3.7.1.min.js',
 'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
 'https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js',
 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js',
 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'
];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>">
<title><?php echo web_h($pageTitle); ?> · <?php echo web_h(app_name()); ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<?php foreach ($headStyles as $u): ?><link rel="stylesheet" href="<?php echo web_h($u); ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach ($headScripts as $u): ?><script src="<?php echo web_h($u); ?>"></script><?php endforeach; ?>
</head>
<body><div class="app-shell">
<?php require __DIR__ . '/include/sidebar.php'; ?>
<main class="main-stage">
<?php require __DIR__ . '/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/layout.js"></script>
<script src="assets/js/global-select.js"></script>
<script src="assets/js/datatable.js?v=20261229c"></script>

<div class="page-head">
 <div><h1>Credit Lubes Purchase Ledger</h1><p>Opening balances · Credit purchases · Vendor payments · Closing outstanding.</p></div>
 <div class="buttons d-flex flex-wrap align-items-center gap-2">
  <button id="addOpening" type="button" class="btn btn-outline-primary"><i data-lucide="scale"></i> Set Opening Balance</button>
  <button id="addPayment" type="button" class="btn btn-primary"><i data-lucide="hand-coins"></i> Give Payment</button>
  <button id="addVendor" type="button" class="btn btn-outline-primary"><i data-lucide="user-plus"></i> Add Vendor</button>
  <a class="btn btn-outline-primary" href="lubes-vendors.php"><i data-lucide="users"></i> All Vendors</a>
  <button id="refreshCredit" type="button" class="btn btn-outline-secondary"><i data-lucide="refresh-cw"></i> Refresh</button>
 </div>
</div>
<div id="pageMessage" class="alert alert-warning" role="status" hidden></div>

<div class="row row-cols-2 row-cols-xl-4 g-3 mb-3">
 <?php foreach ([
  ['statOpening','Opening Balance','wallet','blue'],
  ['statPurchases','Credit Purchases','package-plus','orange'],
  ['statPayments','Payments Given','hand-coins','green'],
  ['statClosing','Closing Balance','scale','teal']
 ] as $stat): ?>
 <div class="col"><div class="card kpi-card h-100"><div class="card-body">
  <div class="d-flex align-items-center gap-3"><span class="kpi-icon <?php echo web_h($stat[3]); ?>"><i data-lucide="<?php echo web_h($stat[2]); ?>"></i></span><div><div class="kpi-label"><?php echo web_h($stat[1]); ?></div><div class="kpi-value" id="<?php echo web_h($stat[0]); ?>">₹0.00</div></div></div>
 </div></div></div>
 <?php endforeach; ?>
</div>

<div class="card mb-3"><div class="card-body">
 <form id="ledgerFilters">
  <div class="row row-cols-1 row-cols-md-2 row-cols-xl-5 g-3 align-items-end">
   <div class="col"><label class="form-label" for="creditFrom">Start Date *</label><input id="creditFrom" type="date" class="form-control" data-working-date-default="month" value="<?php echo web_h(date('Y-m-01')); ?>" required></div>
   <div class="col"><label class="form-label" for="creditTo">End Date *</label><input id="creditTo" type="date" class="form-control" data-working-date-default="day" value="<?php echo web_h(date('Y-m-d')); ?>" required></div>
   <div class="col"><label class="form-label" for="creditSupplier">Vendor Name</label><select id="creditSupplier" class="form-select"><option value="">All Vendors</option></select></div>
   <div class="col"><label class="form-label" for="creditSearch">Search Ledger</label><input id="creditSearch" type="search" class="form-control" placeholder="Search transaction..."></div>
   <div class="col"><button type="submit" class="btn btn-primary"><i data-lucide="search"></i> Show Report</button></div>
  </div>
 </form>
</div></div>

<div class="card table-card mb-3">
 <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
  <div><h2>Supplier Credit Ledger</h2><p class="muted mb-0" id="creditLedgerName">All Vendors</p></div>
  <strong id="ledgerRowCount">0 transactions</strong>
 </div>
 <div class="table-scroll"><table id="creditTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Date</th><th>Vendor</th><th>Narration</th><th>Due (+)</th><th>Paid / Excess (−)</th><th>Balance</th></tr></thead><tbody></tbody></table></div>
</div>

<div class="card table-card mb-3">
 <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2"><h2>Payments Given</h2><strong id="paymentsAmount">₹0.00</strong></div>
 <div class="table-scroll"><table id="paymentsTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Date</th><th>Vendor</th><th>Amount</th><th>Mode</th><th>Reference</th><th>Action</th></tr></thead><tbody></tbody></table></div>
</div>

<div class="card table-card">
 <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
  <h2>Vendors / Suppliers</h2><div class="field mb-0"><label class="form-label" for="supplierSearch">Search Vendor</label><input class="form-control" id="supplierSearch" type="search" placeholder="Name / Mobile"></div>
 </div>
 <div class="table-scroll"><table id="suppliersTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Name</th><th>Mobile</th><th>Outstanding</th><th>Status</th><th>Actions</th></tr></thead><tbody></tbody></table></div>
</div>
<?php require __DIR__ . '/model/lubes-credit-modals.php'; ?>

<script>
(function(window,document){'use strict';
 const E=id=>document.getElementById(id), $=window.jQuery;
 const esc=v=>$('<span>').text(v==null?'':String(v)).html();
 const money=v=>'₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const icons=()=>{if(window.lucide)window.lucide.createIcons();};
 const showError=(error,fallback)=>{if(window.App&&App.showError)App.showError(error,fallback);else{E('pageMessage').textContent=error?.message||fallback;E('pageMessage').hidden=false;}};
 const notify=message=>{if(window.showToast)showToast(message,{type:'success',duration:3});};
 const fmtDay=date=>{if(!date)return '—';const d=String(date).slice(0,10).split('-');return d.length===3?d[2]+'-'+d[1]+'-'+d[0]:date;};
 const makeToken=()=>window.crypto?.randomUUID?.()||'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g,c=>{const r=Math.random()*16|0;return(c==='x'?r:(r&3|8)).toString(16);});
 const todayLocal=()=>{const d=new Date();return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');};
 const exportButtons=(cols,title)=>['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title,exportOptions:{columns:cols}}));
 const buildTable=(id,columns,exportCols,title)=>AppDataTable.init('#'+id,{serverSide:false,searching:true,appSearch:false,pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],autoWidth:false,order:[],columns,buttons:exportButtons(exportCols,title)});
 const serial=(_v,_t,_r,m)=>m.row+m.settings._iDisplayStart+1;
 const numberCell=(v,type)=>type==='display'?money(v):Number(v||0);
 const dateCell=(v,type)=>type==='display'?fmtDay(v):v;
 const withinPeriod=()=>{const from=E('creditFrom').value,to=E('creditTo').value;if(!from||!to||from>to)throw Error('Select a valid date range.');return {from,to};};
 document.addEventListener('DOMContentLoaded',async()=>{
  if(!window.App||!window.bootstrap?.Modal||!window.AppDataTable?.ensureAvailable?.()){
    E('pageMessage').textContent='The API, Bootstrap or DataTables dependency did not load.';E('pageMessage').hidden=false;return;
  }
  let permission=[],suppliers=[],payments=[],supplierTable,ledgerTable,paymentsTable,editingSupplier=0,pendingStatus=null,paymentToken=makeToken();
  const permitted=id=>permission.includes(Number(id));
  const modal=id=>bootstrap.Modal.getOrCreateInstance(E(id),{backdrop:'static',keyboard:true});
  const supplierModal=modal('lubeSupplierModal'),openingModal=modal('lubeSupplierOpeningModal'),paymentModal=modal('lubeSupplierPaymentModal');
  const helpModal=modal('lubeOpeningHelpModal'),detailsModal=modal('lubePaymentDetailsModal'),statusModal=modal('lubeSupplierStatusModal');
  const applyExports=(dt,actions)=>{if(dt&&AppDataTable.applyExportPermissions)AppDataTable.applyExportPermissions(dt,actions);};
  supplierTable=buildTable('suppliersTable',[
   {data:null,orderable:false,render:serial},
   {data:'name',render:(v,type)=>type==='display'?'<strong>'+esc(v)+'</strong>':v},
   {data:'mobile',render:(v,type)=>type==='display'?esc(v||'—'):v},
   {data:'balance',render:numberCell},
   {data:'status',render:(v,type)=>type==='display'?(Number(v)?'<span class="dt-status active">Active</span>':'<span class="dt-status inactive">Inactive</span>'):v},
   {data:null,orderable:false,searchable:false,render:(_v,type,r)=>{
    if(type!=='display')return '';
    return '<div class="d-flex align-items-center gap-2 flex-wrap">'
      +'<button type="button" class="btn btn-outline-primary btn-sm" data-ledger-vendor="'+Number(r.id)+'"><i data-lucide="book-open"></i> Ledger</button>'
      +'<a class="btn btn-outline-secondary btn-sm" href="lubes-purchase.php?supplier_id='+Number(r.id)+'" title="Vendor Purchase Report"><i data-lucide="receipt-text"></i> Purchases</a>'
      +(permitted(3)?'<button type="button" class="btn btn-outline-secondary btn-sm" data-edit-vendor="'+Number(r.id)+'"><i data-lucide="pencil"></i> Edit</button>'
      +'<button type="button" class="btn btn-outline-danger btn-sm" data-toggle-vendor="'+Number(r.id)+'">'+(Number(r.status)?'Deactivate':'Activate')+'</button>':'')+'</div>';
   }}
  ],[1,2,3,4],'Lubes Vendors');
  ledgerTable=buildTable('creditTable',[
   {data:null,orderable:false,render:serial},
   {data:'entry_date',render:dateCell},
   {data:'supplier_name',render:(v,type)=>type==='display'?esc(v||'—'):v},
   {data:'narration',render:(v,type)=>type==='display'?esc(v):v},
   {data:'debit',render:numberCell},
   {data:'credit',render:numberCell},
   {data:'balance',render:numberCell}
  ],[1,2,3,4,5,6],'Credit Lubes Purchase Ledger');
  paymentsTable=buildTable('paymentsTable',[
   {data:null,orderable:false,render:serial},
   {data:'entry_date',render:dateCell},
   {data:'supplier_name',render:(v,type)=>type==='display'?esc(v):v},
   {data:'amount',render:numberCell},
   {data:'payment_mode',render:(v,type)=>type==='display'?'<strong>'+esc(v)+'</strong>':v},
   {data:'reference_no',render:(v,type,row)=>type==='display'?esc(v||row.cheque_no||'—'):(v||row.cheque_no||'')},
   {data:null,searchable:false,orderable:false,render:(_v,type,row)=>type==='display'?'<button type="button" class="btn btn-outline-primary btn-sm" data-payment-details="'+Number(row.id)+'"><i data-lucide="eye"></i> Details</button>':''}
  ],[1,2,3,4,5],'Lubes Payments Given');
  const initialVendorFromLink=Number(new URLSearchParams(window.location.search).get('supplier_id')||0);
  let initialVendorApplied=false;
  function fillSelect(id,selected){const select=E(id),current=selected===undefined?select.value:String(selected),allowAll=id==='creditSupplier';select.innerHTML='';
   const initial=document.createElement('option');initial.value='';initial.textContent=allowAll?'All Vendors':'Select Vendor';select.appendChild(initial);
   suppliers.filter(v=>allowAll || Number(v.status)).forEach(v=>{const opt=document.createElement('option');opt.value=String(v.id);opt.textContent=v.name+(Number(v.status)?'':' (Inactive)');select.appendChild(opt);});
   select.value=current;if(select.value!==current)select.value='';
  }
  async function reloadVendors(){
   const result=await App.api('api/lubes-operations.php?view=suppliers');
   suppliers=result.data?.suppliers||[];permission=(result.data?.allowed_actions||[]).map(Number);
   const selection=E('creditSupplier').value;
   ['creditSupplier','openingSupplier','paymentSupplier'].forEach(id=>fillSelect(id,id==='creditSupplier'?selection:undefined));
   if(!initialVendorApplied && initialVendorFromLink>0){
      initialVendorApplied=true;
      const found=suppliers.some(v=>Number(v.id)===initialVendorFromLink);
      if(found)E('creditSupplier').value=String(initialVendorFromLink);
   }
   supplierTable.clear().rows.add(suppliers).draw();
   applyExports(supplierTable,permission);applyExports(ledgerTable,permission);applyExports(paymentsTable,permission);
   E('addVendor').disabled=!permitted(2);E('addOpening').disabled=!permitted(2);E('addPayment').disabled=!permitted(30);
   icons();
  }
  async function loadReport(){
   const {from,to}=withinPeriod();const selected=E('creditSupplier').value;
   const params=new URLSearchParams({view:'supplier_ledger',supplier_id:selected||'0',from,to});
   const result=await App.api('api/lubes-operations.php?'+params.toString());const data=result.data||{};
   const first={entry_date:from,supplier_name:selected?(data.supplier?.name||'Vendor'):'All Vendors',narration:'Opening Balance',debit:0,credit:0,balance:Number(data.opening||0)};
   const last={entry_date:to,supplier_name:selected?(data.supplier?.name||'Vendor'):'All Vendors',narration:'Closing Balance',debit:0,credit:0,balance:Number(data.closing||0)};
   const rows=[first,...(data.rows||[]),last];payments=data.payments||[];
   ledgerTable.clear().rows.add(rows).draw();paymentsTable.clear().rows.add(payments).draw();
   ledgerTable.search(E('creditSearch').value).draw();
   const summary=data.summary||{};
   E('statOpening').textContent=money(summary.opening);E('statPurchases').textContent=money(summary.purchases);E('statPayments').textContent=money(summary.paid);E('statClosing').textContent=money(summary.closing);
   E('paymentsAmount').textContent=money(payments.reduce((n,r)=>n+Number(r.amount||0),0));
   E('creditLedgerName').textContent=(data.supplier?.name||'All Vendors')+' · '+fmtDay(from)+' to '+fmtDay(to);
   E('ledgerRowCount').textContent=(data.rows||[]).length+' transactions';E('pageMessage').hidden=true;icons();
  }
  function openOpeningForm(){
   const from=E('creditFrom').value||new Date().toISOString().slice(0,10);
   const d=new Date(from+'T12:00:00');d.setDate(d.getDate()-1);
   const date=[d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');
   E('lubeOpeningForm').reset();E('openingDate').value=date;
   fillSelect('openingSupplier',E('creditSupplier').value);setOpeningType(1);openingModal.show();icons();
  }
  function setOpeningType(kind){E('openingType').value=String(kind);const btn=E('openingToggle');btn.textContent=kind===1?'Due (+)':'Excess (−)';btn.classList.toggle('btn-danger',kind===1);btn.classList.toggle('btn-success',kind===2);}
  function paymentFields(){
   const mode=E('paymentMode').value;
   const needsBank=['Cheque','Bank','Card','NEFT','RTGS','IMPS'].includes(mode),isCheque=mode==='Cheque';
   E('paymentBankField').hidden=!needsBank;E('paymentBankField').classList.toggle('d-none',!needsBank);E('paymentBank').required=needsBank;
   E('paymentBankLabel').textContent=mode==='Card'?'Card Name *':'Bank Name *';
   E('paymentChequeField').hidden=!isCheque;E('paymentChequeDateField').hidden=!isCheque;E('paymentChequeField').classList.toggle('d-none',!isCheque);E('paymentChequeDateField').classList.toggle('d-none',!isCheque);
   E('paymentCheque').required=isCheque;E('paymentChequeDate').required=isCheque;
  }
  E('paymentMode').addEventListener('change',paymentFields);paymentFields();
  E('openingToggle').addEventListener('click',()=>setOpeningType(E('openingType').value==='1'?2:1));
  E('addVendor').addEventListener('click',()=>{editingSupplier=0;E('lubeSupplierForm').reset();E('lubeSupplierTitle').textContent='Add Vendor / Supplier';supplierModal.show();icons();});
  E('addOpening').addEventListener('click',()=>helpModal.show());
  E('openingHelpContinue').addEventListener('click',()=>{E('lubeOpeningHelpModal').addEventListener('hidden.bs.modal',openOpeningForm,{once:true});helpModal.hide();});
  E('addPayment').addEventListener('click',()=>{E('lubePaymentForm').reset();fillSelect('paymentSupplier',E('creditSupplier').value);E('paymentDate').value=todayLocal();paymentToken=makeToken();paymentFields();paymentModal.show();icons();});
  E('refreshCredit').addEventListener('click',async()=>{try{await reloadVendors();await loadReport();}catch(e){showError(e,'Refresh failed.');}});
  E('ledgerFilters').addEventListener('submit',async ev=>{ev.preventDefault();try{await loadReport();}catch(e){showError(e,'Unable to load Credit Ledger.');}});
  E('creditSearch').addEventListener('input',()=>ledgerTable.search(E('creditSearch').value).draw());
  E('supplierSearch').addEventListener('input',()=>supplierTable.search(E('supplierSearch').value).draw());
  E('suppliersTable').addEventListener('click',ev=>{
   const ledger=ev.target.closest('[data-ledger-vendor]');if(ledger){E('creditSupplier').value=ledger.dataset.ledgerVendor;loadReport().catch(e=>showError(e,'Could not load vendor ledger.'));E('ledgerFilters').scrollIntoView({behavior:'smooth',block:'center'});return;}
   const edit=ev.target.closest('[data-edit-vendor]');if(edit){const r=suppliers.find(s=>Number(s.id)===Number(edit.dataset.editVendor));if(!r)return;editingSupplier=Number(r.id);E('lubeSupplierTitle').textContent='Edit Vendor / Supplier';E('supplierName').value=r.name||'';E('supplierMobile').value=r.mobile||'';E('supplierGstin').value=r.gstin||'';E('supplierAddress').value=r.address||'';supplierModal.show();return;}
   const toggle=ev.target.closest('[data-toggle-vendor]');if(toggle){const r=suppliers.find(s=>Number(s.id)===Number(toggle.dataset.toggleVendor));if(!r)return;pendingStatus={id:Number(r.id),status:Number(r.status)?0:1};E('lubeStatusText').textContent=(r.status?'Deactivate ':'Activate ')+r.name+'? Transaction history will remain available.';statusModal.show();}
  });
  E('paymentsTable').addEventListener('click',ev=>{
   const button=ev.target.closest('[data-payment-details]');if(!button)return;
   const r=payments.find(p=>Number(p.id)===Number(button.dataset.paymentDetails));if(!r)return;
   const info=[['Date',fmtDay(r.entry_date)],['Vendor',r.supplier_name],['Amount',money(r.amount)],['Mode',r.payment_mode],['Bank / Card',r.bank_name||'—'],['Cheque No.',r.cheque_no||'—'],['Cheque Date',r.cheque_date?fmtDay(r.cheque_date):'—'],['Reference',r.reference_no||'—'],['Notes',r.narration||'—']];
   E('paymentDetailsBody').innerHTML='<dl class="row">'+info.map(([k,v])=>'<dt class="col-5">'+esc(k)+'</dt><dd class="col-7">'+esc(v)+'</dd>').join('')+'</dl>';
   detailsModal.show();
  });
  E('lubeStatusConfirm').addEventListener('click',async()=>{if(!pendingStatus)return;const data=pendingStatus,button=E('lubeStatusConfirm');button.disabled=true;
   try{const r=await App.api('api/lubes-operations.php',{method:'POST',body:{operation:'supplier_status',supplier_id:data.id,status:data.status}});statusModal.hide();pendingStatus=null;notify(r.message);await reloadVendors();await loadReport();}catch(e){showError(e,'Unable to change status.');}finally{button.disabled=false;}
  });
  E('lubeSupplierForm').addEventListener('submit',async ev=>{ev.preventDefault();const button=E('saveSupplier');button.disabled=true;
   try{const result=await App.api('api/lubes-operations.php',{method:'POST',body:{operation:editingSupplier?'supplier_update':'supplier',supplier_id:editingSupplier||undefined,name:E('supplierName').value,mobile:E('supplierMobile').value,gstin:E('supplierGstin').value,address:E('supplierAddress').value}});
    notify(result.message);supplierModal.hide();const chosen=editingSupplier||Number(result.data?.id||0);editingSupplier=0;await reloadVendors();E('creditSupplier').value=String(chosen);await loadReport();
   }catch(e){showError(e,'Unable to save Vendor.');}finally{button.disabled=false;}
  });
  E('lubeOpeningForm').addEventListener('submit',async ev=>{ev.preventDefault();const button=E('saveOpening');button.disabled=true;const chosen=E('openingSupplier').value;
   try{const result=await App.api('api/lubes-operations.php',{method:'POST',body:{operation:'supplier_opening',supplier_id:chosen,entry_date:E('openingDate').value,amount:E('openingAmount').value,entry_type:E('openingType').value,narration:E('openingNarration').value}});
    notify(result.message);openingModal.hide();await reloadVendors();E('creditSupplier').value=chosen;await loadReport();
   }catch(e){showError(e,'Unable to save Opening Balance.');}finally{button.disabled=false;}
  });
  E('lubePaymentForm').addEventListener('submit',async ev=>{ev.preventDefault();const button=E('savePayment'),chosen=E('paymentSupplier').value;button.disabled=true;
   try{const result=await App.api('api/lubes-operations.php',{method:'POST',body:{operation:'supplier_payment',supplier_id:chosen,entry_date:E('paymentDate').value,amount:E('paymentAmount').value,payment_mode:E('paymentMode').value,bank_name:E('paymentBank').value,cheque_no:E('paymentCheque').value,cheque_date:E('paymentChequeDate').value,reference_no:E('paymentReference').value,narration:E('paymentNarration').value,request_token:paymentToken}});
    notify(result.message);paymentToken=makeToken();paymentModal.hide();await reloadVendors();E('creditSupplier').value=chosen;await loadReport();
   }catch(e){showError(e,'Unable to save Payment.');}finally{button.disabled=false;}
  });
  try{await reloadVendors();await loadReport();}catch(e){showError(e,'Unable to load Credit Lubes Ledger.');}
  icons();
 });
})(window,document);
</script>
</section>
<?php require __DIR__ . '/include/footer.php'; ?>
</main></div>
</body></html>
