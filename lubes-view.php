<?php
/** Lubes product profile + auditable location-wise ledger. */
require_once __DIR__ . '/include/web-config.php';
$pageTitle='Lube Details';
$headStyles=['https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css','https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts=['https://code.jquery.com/jquery-3.7.1.min.js','https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js','https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js','https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?php echo web_h($pageTitle); ?> · <?php echo web_h(app_name()); ?></title><?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script><?php foreach($headStyles as $u): ?><link rel="stylesheet" href="<?php echo web_h($u); ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css"><script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script><?php foreach($headScripts as $u): ?><script src="<?php echo web_h($u); ?>"></script><?php endforeach; ?></head>
<body><div class="app-shell"><?php require __DIR__ . '/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__ . '/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/datatable.js?v=20261229d"></script>
<div class="page-head"><div><h1>Lube Details</h1><p>Product information, Godown and Table stock and movement history</p></div><div class="buttons d-flex gap-2"><a href="lubes-inventory.php" class="btn btn-outline-primary"><i data-lucide="arrow-left"></i> Lubes Inventory</a></div></div>
<div id="lubeViewMessage" class="alert alert-warning" hidden></div>
<div class="card mb-3"><div class="card-body"><div class="row row-cols-1 row-cols-lg-2 g-3 align-items-center">
<div class="col d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="package"></i></span><img id="viewLubePhoto" alt="Lube photo" width="94" height="94" class="rounded border object-fit-contain" hidden><div><h2 id="viewLubeName">Loading...</h2><span class="muted" id="viewLubeCode"></span><div><span id="viewLubeStatus" class="badge">—</span></div></div></div>
<div class="col"><div class="row row-cols-2 g-2"><div class="col"><div class="card"><div class="card-body"><div class="kpi-label">Godown</div><div id="viewGodown" class="kpi-value">0</div></div></div></div><div class="col"><div class="card"><div class="card-body"><div class="kpi-label">Bunk / Table</div><div id="viewTable" class="kpi-value">0</div></div></div></div></div></div></div></div></div>
<div class="row row-cols-2 row-cols-lg-4 g-3 mb-3">
<div class="col"><div class="card"><div class="card-body"><div class="kpi-label">MRP</div><strong id="viewMrp">—</strong></div></div></div>
<div class="col"><div class="card"><div class="card-body"><div class="kpi-label">GST Rate</div><strong id="viewGst">—</strong></div></div></div>
<div class="col"><div class="card"><div class="card-body"><div class="kpi-label">HSN / Unit / Box</div><strong id="viewHsn">—</strong></div></div></div>
<div class="col"><div class="card"><div class="card-body"><div class="kpi-label">Stock Valuation (Purchase Cost)</div><strong id="viewValue">—</strong></div></div></div>
</div>
<div class="card table-card" id="ledger"><div class="card-header"><h2>Stock Ledger</h2><p class="muted mb-0">In (+) / Out (−) are recorded separately for Godown and Bunk/Table.</p></div>
<div class="table-scroll"><table id="lubeLedgerTable" class="display data-table" style="width:100%"><thead><tr><th>Date</th><th>Location</th><th>Transaction</th><th>Reference</th><th>Stock In</th><th>Stock Out</th><th>Balance</th><th>Notes</th></tr></thead><tbody></tbody></table></div></div>
<script>
document.addEventListener('DOMContentLoaded',function(){
 'use strict';if(!window.App||!window.AppDataTable||!window.jQuery)return;
 var $=window.jQuery,E=function(id){return document.getElementById(id);},money=function(v){return '₹'+Number(v||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});};
 var escape=function(v){return $('<div>').text(v===undefined||v===null?'':String(v)).html();};
 var ref=new URLSearchParams(location.search).get('ref');if(!ref){E('lubeViewMessage').hidden=false;E('lubeViewMessage').textContent='Lube product reference is missing.';return;}
 var types={1:'Opening Purchase',2:'Purchase',3:'Transfer',4:'Adjustment',5:'Sale'};
 function init(rows,allowed){var table=AppDataTable.init('#lubeLedgerTable',{serverSide:false,searching:true,appSearch:false,pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],order:[[0,'desc']],buttons:[
  {extend:'copyHtml5',text:'Copy'}, {extend:'csvHtml5',text:'CSV'}, {extend:'excelHtml5',text:'Excel'}, {extend:'pdfHtml5',text:'PDF'}, {extend:'print',text:'Print'}],
  data:rows,columns:[{data:'movement_date'},{data:'location_type',render:function(v){return Number(v)===1?'Godown':'Bunk/Table';}},
  {data:'movement_type',render:function(v){return types[Number(v)]||'Movement';}},
  {data:'reference_no',render:function(v,t){return t==='display'?escape(v):v;}},
  {data:'quantity_delta',className:'text-end',render:function(v){return Number(v)>0?Number(v).toLocaleString('en-IN'):'—';}},
  {data:'quantity_delta',className:'text-end',render:function(v){return Number(v)<0?Math.abs(Number(v)).toLocaleString('en-IN'):'—';}},
  {data:'quantity_after',className:'text-end'},{data:'notes',render:function(v,t){return t==='display'?escape(v||'—'):(v||'');}}]});
  AppDataTable.applyExportPermissions(table,(allowed||[]).map(Number));
 }
 App.api('api/lubes.php?view=ledger&ref='+encodeURIComponent(ref)).then(function(response){var d=response.data||{},p=d.product||{};
  E('viewLubeName').textContent=p.name||'Lube';E('viewLubeCode').textContent=p.code||'';E('viewLubeStatus').textContent=p.status?'Active':'Inactive';
  if(p.photo&&/^uploads\/lubes\/[a-f0-9]{32}\.(jpg|png|webp)$/.test(p.photo)){E('viewLubePhoto').src=p.photo;E('viewLubePhoto').hidden=false;}
  E('viewGodown').textContent=p.godown||0;E('viewTable').textContent=p.table_stock||0;E('viewMrp').textContent=money(p.mrp);
  E('viewGst').textContent=Number(p.gst_rate||0).toFixed(2)+'%';E('viewHsn').textContent=(p.hsn_code||'No HSN')+' · '+(p.unit||'Pieces')+' · '+(p.pieces_per_box||1)+'/box';
  E('viewValue').textContent=money(Number(p.total||0)*Number(p.average_cost||0));init(d.ledger||[],d.allowed_actions||[]);
 }).catch(function(e){E('lubeViewMessage').hidden=false;E('lubeViewMessage').textContent=e.message||'Could not load product.';});
});
</script></section><?php require __DIR__ . '/include/footer.php'; ?></main></div></body></html>
