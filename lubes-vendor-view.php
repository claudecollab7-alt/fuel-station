<?php
require_once __DIR__.'/include/web-config.php';
$pageTitle='Vendor Details';
$headStyles=['https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css','https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts=['https://code.jquery.com/jquery-3.7.1.min.js','https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js','https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js','https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script><?php foreach($headStyles as $url): ?><link rel="stylesheet" href="<?= web_h($url) ?>"><?php endforeach; ?><link rel="stylesheet" href="assets/css/style.css"><script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script><?php foreach($headScripts as $url): ?><script src="<?= web_h($url) ?>"></script><?php endforeach; ?>
</head><body><div class="app-shell"><?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/datatable.js?v=20261229e"></script>
<div class="page-head"><div><h1>Vendor Details</h1><p>Supplier profile, purchase history and ledger transactions.</p></div><div class="buttons d-flex flex-wrap gap-2"><a class="btn btn-outline-primary" href="lubes-vendors.php"><i data-lucide="arrow-left"></i> All Vendors</a><a id="vendorLedgerLink" class="btn btn-primary" href="lubes-credit-ledger.php"><i data-lucide="book-open"></i> Credit Ledger</a><a id="vendorPurchasesLink" class="btn btn-outline-primary" href="lubes-purchase.php"><i data-lucide="receipt-text"></i> Purchase Report</a></div></div>
<div class="alert alert-warning" hidden id="vendorDetailMessage"></div>
<div class="card mb-3"><div class="card-body"><div class="row row-cols-1 row-cols-lg-2 g-3 align-items-center"><div class="col"><div class="d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="building-2"></i></span><div><h2 id="detailVendorName">Loading...</h2><p class="muted mb-1">Lubes Supplier</p><span class="badge" id="detailVendorStatus">—</span></div></div></div>
<div class="col"><div class="row row-cols-2 g-2"><div class="col"><div class="card"><div class="card-body"><div class="kpi-label">Purchase Invoices</div><div class="kpi-value" id="detailVendorInvoices">0</div></div></div></div><div class="col"><div class="card"><div class="card-body"><div class="kpi-label">Outstanding Due</div><div class="kpi-value" id="detailVendorBalance">₹0.00</div></div></div></div></div></div></div></div></div>
<div class="row row-cols-1 row-cols-md-2 g-3 mb-3"><div class="col"><div class="card h-100"><div class="card-header"><h2>Contact Information</h2></div><div class="card-body"><dl class="row mb-0"><dt class="col-5">Mobile</dt><dd class="col-7" id="detailVendorMobile">—</dd><dt class="col-5">GSTIN</dt><dd class="col-7" id="detailVendorGstin">—</dd><dt class="col-5">Address</dt><dd class="col-7" id="detailVendorAddress">—</dd></dl></div></div></div><div class="col"><div class="card h-100"><div class="card-header"><h2>Financial Summary</h2></div><div class="card-body"><dl class="row mb-0"><dt class="col-6">Total Purchased</dt><dd class="col-6 text-end" id="detailVendorPurchased">₹0.00</dd><dt class="col-6">Credit Purchases</dt><dd class="col-6 text-end" id="detailVendorCredit">₹0.00</dd><dt class="col-6">Payments Given</dt><dd class="col-6 text-end" id="detailVendorPaid">₹0.00</dd><dt class="col-6">Opening Due / Excess</dt><dd class="col-6 text-end" id="detailVendorOpening">₹0.00</dd></dl></div></div></div></div>
<div class="card table-card mb-3"><div class="card-header"><h2>Purchase History</h2></div><div class="table-scroll"><table id="vendorPurchaseTable" class="display data-table" style="width:100%"><thead><tr><th>Date</th><th>Invoice Number</th><th>Payment Mode</th><th>Amount</th><th>Notes</th></tr></thead><tbody></tbody></table></div></div>
<div class="card table-card"><div class="card-header"><h2>Opening Balances &amp; Payments</h2></div><div class="table-scroll"><table id="vendorHistoryTable" class="display data-table" style="width:100%"><thead><tr><th>Date</th><th>Type</th><th>Amount</th><th>Payment Mode</th><th>Reference / Notes</th></tr></thead><tbody></tbody></table></div></div>
<script>
(function(window,document){'use strict';document.addEventListener('DOMContentLoaded',async()=>{
 const E=id=>document.getElementById(id),$=window.jQuery,fmt=n=>'₹'+Number(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2}),esc=v=>$('<span>').text(v==null?'':String(v)).html();
 const id=Number(new URLSearchParams(location.search).get('id')||0);
 if(!Number.isSafeInteger(id)||id<1){E('vendorDetailMessage').textContent='Invalid vendor reference.';E('vendorDetailMessage').hidden=false;return;}
 if(!window.App||!window.AppDataTable?.ensureAvailable?.())return;
 const opts=cols=>['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:'Vendor Details',exportOptions:{columns:cols}}));
 const table1=AppDataTable.init('#vendorPurchaseTable',{serverSide:false,searching:true,appSearch:false,pageLength:25,order:[],buttons:opts([0,1,2,3,4]),columns:[
  {data:'purchase_date'}, {data:'invoice_no',render:(v,t)=>t==='display'?esc(v):v},{data:'payment_mode'},
  {data:'grand_total',className:'text-end',render:(v,t)=>t==='display'?fmt(v):Number(v)},{data:'notes',render:(v,t)=>t==='display'?esc(v||'—'):v}]});
 const table2=AppDataTable.init('#vendorHistoryTable',{serverSide:false,searching:true,appSearch:false,pageLength:25,order:[],buttons:opts([0,1,2,3,4]),columns:[
  {data:'entry_date'}, {data:'entry_type',render:v=>({1:'Opening Due (+)',2:'Opening Excess (−)',3:'Payment Given'})[Number(v)]||'Transaction'},
  {data:'amount',className:'text-end',render:(v,t)=>t==='display'?fmt(v):Number(v)},
  {data:'payment_mode',render:(v,t)=>t==='display'?esc(v||'—'):v},{data:null,render:(v,t,r)=>t==='display'?esc(r.reference_no||r.narration||'—'):(r.reference_no||r.narration||'')} ]});
 try{const result=await App.api('api/lubes-vendors.php?view=detail&id='+id),d=result.data||{},v=d.vendor||{};
  E('detailVendorName').textContent=v.name||'Vendor';E('detailVendorStatus').textContent=Number(v.status)?'Active':'Inactive';
  E('detailVendorMobile').textContent=v.mobile||'—';E('detailVendorGstin').textContent=v.gstin||'—';E('detailVendorAddress').textContent=v.address||'—';
  E('detailVendorInvoices').textContent=Number(v.purchase_count||0);E('detailVendorBalance').textContent=fmt(v.balance);
  E('detailVendorPurchased').textContent=fmt(v.purchase_total);E('detailVendorCredit').textContent=fmt(v.credit_purchases);E('detailVendorPaid').textContent=fmt(v.payments);E('detailVendorOpening').textContent=fmt(Number(v.opening_due||0)-Number(v.opening_excess||0));
  E('vendorLedgerLink').href='lubes-credit-ledger.php?supplier_id='+id;E('vendorPurchasesLink').href='lubes-purchase.php?supplier_id='+id;
  table1.clear().rows.add(d.purchases||[]).draw();table2.clear().rows.add(d.ledger_entries||[]).draw();
  AppDataTable.applyExportPermissions(table1,d.allowed_actions||[]);AppDataTable.applyExportPermissions(table2,d.allowed_actions||[]);
  window.lucide?.createIcons?.();
 }catch(e){E('vendorDetailMessage').hidden=false;E('vendorDetailMessage').textContent=e.message||'Vendor details could not be loaded.';}
});})(window,document);
</script></section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
