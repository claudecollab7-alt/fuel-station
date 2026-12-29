<?php
require_once __DIR__ . '/include/web-config.php';
$pageTitle='All Loan Parties';
$headStyles=['https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css','https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts=['https://code.jquery.com/jquery-3.7.1.min.js','https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js','https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js','https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js','https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js','https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?= web_h(app_theme_color()) ?>"><title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<?php foreach($headStyles as $src): ?><link rel="stylesheet" href="<?= web_h($src) ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css"><script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach($headScripts as $src): ?><script src="<?= web_h($src) ?>"></script><?php endforeach; ?></head>
<body><div class="app-shell"><?php require __DIR__.'/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229g"></script>
<div class="page-head"><div><h1>All Loan Parties</h1></div><div class="d-flex flex-wrap gap-2 align-items-center">
 <a class="btn btn-outline-secondary" href="module-dashboard.php" id="lnBackToLoans"><i data-lucide="arrow-left"></i> Back</a>
 <button class="btn btn-outline-danger" id="lnInactiveToggle" type="button">Inactive List (<span id="lnInactiveCount">0</span>)</button>
 <button class="btn btn-primary" id="lnAddParties" type="button"><i data-lucide="user-plus"></i> Add New Party Name</button>
</div></div>
<div id="lnMessage" role="status" class="alert alert-warning" hidden></div>
<div class="card table-card"><div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2"><h2 class="mb-0" id="lnListTitle">All Loan Parties</h2><strong id="lnTotalBalance">₹0.00</strong></div>
<div class="table-scroll"><table id="lnPartiesTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Party Name</th><th>Phone</th><th>Total Outstanding Amount</th><th>Actions</th></tr></thead><tbody></tbody></table></div></div>
<?php require __DIR__.'/model/loans-modals.php'; ?>
<script>
(function(window,document){'use strict';
const $=window.jQuery,E=id=>document.getElementById(id),esc=v=>$('<span>').text(v==null?'':String(v)).html();
const money=v=>'₹'+Math.abs(Number(v||0)).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
let table=null,rows=[],perms=[],inactive=false;
const icons=()=>window.lucide?.createIcons?.();
// The Loans parent has a secure, generated module URL. Keep the logical
// parent menu record (loans.php) for permissions, but do not load that file.
document.addEventListener('fuel:sidebar-loaded',function(event){
 const menus=event?.detail?.menus||[];
 const findLoans=function(items){for(const item of items){
   if(item.menu_path==='loans.php')return item;
   const match=findLoans(item.children||[]);if(match)return match;
 }return null;};
 const parent=findLoans(menus),back=document.getElementById('lnBackToLoans');
 if(parent&&back&&/^module-dashboard\.php\?section=[A-Za-z0-9_-]{16,512}$/.test(parent.module_url||'')){
   back.setAttribute('href',parent.module_url);
 }
});
const can=id=>perms.includes(id);
function rowButton(label,icon,style,action,id){return '<button class="btn btn-'+style+' btn-sm" type="button" data-ln-'+action+'="'+id+'" title="'+label+'"><i data-lucide="'+icon+'"></i> '+label+'</button>';}
function init(){table=AppDataTable.init('#lnPartiesTable',{serverSide:false,appSearch:false,searching:false,autoWidth:false,pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],order:[],buttons:['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:'All Loan Parties',exportOptions:{columns:[1,2,3]}})),columns:[
 {data:null,orderable:false,render:(_v,_t,_r,meta)=>meta.row+meta.settings._iDisplayStart+1},
 {data:'party_name',render:(v,t,r)=>t==='display'?'<span class="d-flex align-items-center gap-2">'+(r.image_path?'<img class="rounded-circle" width="35" height="35" alt="" src="'+esc(r.image_path)+'">':'<span class="avatar">'+esc(String(v||'?').charAt(0).toUpperCase())+'</span>')+'<a href="loan-ledger.php?ref='+encodeURIComponent(r.party_ref||'')+'">'+esc(v)+'</a></span>':v},
 {data:'mobile',defaultContent:'—',render:v=>esc(v||'—')},
 {data:'balance',className:'text-end',render:(v,t)=>t==='display'?'<strong class="'+(Number(v)<0?'text-success':Number(v)>0?'text-danger':'')+'">'+(Number(v)<0?'Given · ':'')+money(v)+'</strong>':Number(v||0)},
 {data:null,orderable:false,searchable:false,render:(_v,t,r)=>{if(t!=='display')return '';let out='<div class="d-flex align-items-center gap-1 flex-wrap">';
 if(Number(r.status)===1){if(can(2))out+=rowButton('Add Loan','plus-circle','outline-primary','add',Number(r.id));if(can(3))out+=rowButton('Edit','pencil','outline-success','edit',Number(r.id));if(can(4))out+=rowButton('Delete','trash-2','outline-danger','del',Number(r.id));}
 else if(can(3))out+=rowButton('Reactivate','circle-check','outline-success','reactivate',Number(r.id));
 out+='<a class="btn btn-outline-primary btn-sm" href="loan-ledger.php?ref='+encodeURIComponent(r.party_ref||'')+'"><i data-lucide="book-open"></i> Loan Ledger</a></div>';return out;}}
 ],language:{emptyTable:'No loan parties found.'}});$('#lnPartiesTable').on('draw.dt',icons);}
function redraw(){const selection=rows.filter(p=>Number(p.status)===(inactive?0:1));table.clear().rows.add(selection).draw();E('lnListTitle').textContent=inactive?'Inactive Loan Parties':'All Loan Parties';E('lnInactiveToggle').classList.toggle('btn-outline-danger',!inactive);E('lnInactiveToggle').classList.toggle('btn-danger',inactive);E('lnInactiveCount').textContent=String(rows.filter(p=>Number(p.status)===0).length);E('lnTotalBalance').textContent=money(selection.reduce((sum,p)=>sum+Number(p.balance||0),0));icons();}
async function reload(){const r=await App.api('api/loans.php?view=parties');const d=r.data||{};rows=d.parties||[];perms=(d.allowed_actions||[]).map(Number);LoanForms.setData(rows,d.payment_methods||[],perms,d.business_date||'');E('lnAddParties').disabled=!can(2);redraw();AppDataTable.applyExportPermissions(table,perms);}
const fail=e=>{if(window.App?.showError)App.showError(e,'Cannot load loan parties.');else{E('lnMessage').textContent=e.message;E('lnMessage').hidden=false;}};
document.addEventListener('DOMContentLoaded',async()=>{if(!window.App||!window.AppDataTable?.ensureAvailable?.())return;init();
 E('lnAddParties').addEventListener('click',()=>LoanForms.quick());E('lnInactiveToggle').addEventListener('click',()=>{inactive=!inactive;redraw();});
 E('lnPartiesTable').addEventListener('click',async ev=>{let b=ev.target.closest('[data-ln-add],[data-ln-edit],[data-ln-del],[data-ln-reactivate]');if(!b)return;
 const n=b.dataset;if(n.lnAdd)LoanForms.openLoan(n.lnAdd).catch(fail);else if(n.lnEdit)LoanForms.edit(n.lnEdit);else if(n.lnDel)LoanForms.deactivate(n.lnDel);else if(n.lnReactivate){b.disabled=true;try{await App.api('api/loans.php',{method:'POST',body:{operation:'set_status',party_id:Number(n.lnReactivate),status:1}});await reload();}catch(e){fail(e);}finally{b.disabled=false;}}});
 document.addEventListener('loans:changed',()=>reload().catch(fail));try{await reload();}catch(e){fail(e);}icons();});
})(window,document);
</script></section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
