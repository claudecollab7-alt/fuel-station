<?php
/** Fuel Station ERP | Premium Reports > Credit Customer Ledger.
 * Uses existing ERP style.css, AppDataTable, Bootstrap modal (model/) and inline JS.
 */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
require_once __DIR__.'/include/encryption.php';
$selectedCreditGroup = 0;
if (isset($_GET['ref'])) {
    try {
        $selectedCreditGroup = decryptReference((string) $_GET['ref'], 'credit-customer');
    } catch (Throwable $error) {
        http_response_code(400);
        exit('Invalid credit customer reference.');
    }
}

$pageTitle='Credit Ledger Report';
$invoicePage=is_file(__DIR__.'/credit-invoices.php');
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="<?= web_h(app_theme_color()) ?>">
<title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<style>
/* Same compact report layout as Cumulative Credit. */
.cl-heading{display:flex;align-items:center;gap:12px;min-width:0}.cl-heading img{width:48px;height:48px;object-fit:contain}.cl-heading h1{font-size:24px;margin:0}
.cl-kpis{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.cl-kpi-content{min-width:0}.cl-kpi-content .kpi-value{overflow-wrap:anywhere;font-variant-numeric:tabular-nums}
.cl-filter{display:grid;grid-template-columns:minmax(120px,1fr) repeat(2,minmax(125px,1fr)) minmax(165px,1.3fr) minmax(140px,1fr) auto;gap:14px;align-items:end}
.cl-filter .field{min-width:0}.cl-filter .form-control,.cl-filter .form-select,.cl-filter .global-select{width:100%}.cl-filter .btn{white-space:nowrap}
#clLedgerTable th{white-space:nowrap}#clLedgerTable td{vertical-align:middle}#clLedgerName{font-size:12px;color:var(--ui-muted,#64748b);font-weight:400}
#clKpis[hidden],#clFilterForm[hidden],#clReport[hidden],#clOpeningAction[hidden],#clInvoiceLink[hidden],#clAddSlips[hidden],#clError[hidden]{display:none!important}
@media(max-width:1200px){.cl-kpis,.cl-filter{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:575px){.cl-filter{grid-template-columns:1fr}.cl-heading h1{font-size:20px}}
</style>
</head><body>
<div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage">
<?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content">
<script src="assets/js/toaster.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/layout.js"></script>
<script src="assets/js/global-select.js"></script>
<script src="assets/js/datatable.js?v=20261229g"></script>

<div class="card mb-3"><div class="card-body d-flex align-items-center justify-content-between flex-wrap gap-2">
  <div class="cl-heading"><img src="assets/img/menu/report-credit-ledger.webp" alt="" onerror="this.hidden=true"><h1>Credit Customer Ledger</h1></div>
  <div class="d-flex align-items-center flex-wrap gap-2">
    <a class="btn btn-success" id="clAddSlips" hidden href="credit-slips.php?view=create"><i data-lucide="plus-circle"></i> Add Slips</a>
    <button type="button" id="clCollectPayment" class="btn btn-primary" disabled><i data-lucide="hand-coins"></i> Collect Payment</button>
    <button type="button" class="btn btn-outline-primary" id="clOpeningAction" hidden disabled><i data-lucide="pencil"></i> Opening Balance</button>
  </div>
</div></div>
<div class="alert alert-danger" id="clError" role="alert" hidden></div>
<div id="clKpis" class="cl-kpis mb-3" hidden>
    <?php foreach([
      ['clOpening','Opening Balance','wallet','blue'],
      ['clDebit','Credit Sales','receipt-text','orange'],
      ['clReceived','Payment Received','hand-coins','green'],
      ['clClosing','Closing Balance','book-open','purple']
    ] as $stat): ?>
    <div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3">
      <span class="kpi-icon <?= web_h($stat[3]) ?>"><i data-lucide="<?= web_h($stat[2]) ?>"></i></span>
      <div class="cl-kpi-content"><div class="kpi-label"><?= web_h($stat[1]) ?></div><div class="kpi-value" id="<?= web_h($stat[0]) ?>">—</div></div>
    </div></div>
    <?php endforeach; ?>
</div>
<form id="clFilterForm" class="card mb-3" hidden><div class="card-body cl-filter">
    <div class="field mb-0"><label class="form-label" for="clSearch">Search Ledger</label><input type="search" id="clSearch" class="form-control" autocomplete="off" placeholder="Search ledger..."></div>
    <div class="field mb-0"><label class="form-label" for="clFrom">From Date</label><input class="form-control" type="date" id="clFrom" required></div>
    <div class="field mb-0"><label class="form-label" for="clTo">To Date</label><input class="form-control" type="date" id="clTo" required></div>
    <div class="field mb-0"><label class="form-label" for="clCustomer">Customer Name</label><select class="form-select" id="clCustomer" data-global-select data-placeholder="Select Customer" required><option value="">Select Customer</option></select></div>
    <div class="field mb-0"><label class="form-label" for="clLedgerType">Ledger Type</label><select class="form-select" id="clLedgerType" data-global-select data-placeholder="Select Ledger Type" required><option value="running">Running Ledger</option><option value="billing">Billing Ledger</option></select></div>
    <button class="btn btn-primary" type="submit" id="clShowReport" disabled><i data-lucide="search"></i> Show Report</button>
</div></form>
<div id="clChooseCustomer" hidden></div>
<div id="clReport" hidden>
  <div class="card table-card mb-3">
    <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
      <h2 id="clLedgerHeading">Running Ledger</h2><strong id="clLedgerName"></strong>
    </div>
    <div class="table-scroll"><table class="display data-table" id="clLedgerTable" style="width:100%">
      <thead><tr><th>SL No</th><th>Date</th><th id="clNarrationHead">Slip No</th><th>Driver Name</th><th>Vehicle No</th>
        <th>Product</th><th>Qty</th><th>Rate</th><th id="clDebitHead">Amount</th><th id="clCreditHead">Received</th><th id="clBalanceHead">Balance</th></tr></thead><tbody></tbody>
    </table></div>
  </div>
  <div class="row row-cols-1 row-cols-xl-2 g-3 mb-3">
    <div class="col"><div class="card h-100 table-card"><div class="card-header"><h2 class="mb-0">Product Sales</h2></div>
      <div class="table-scroll"><table class="table app-table table-hover mb-0" id="clProductsTable">
        <thead><tr><th>SL No</th><th>Product</th><th class="text-end">Quantity</th><th class="text-end">Amount</th></tr></thead>
        <tbody id="clProductRows"></tbody><tfoot><tr><th colspan="3">Total</th><th class="text-end" id="clProductTotal">₹0.00</th></tr></tfoot>
      </table></div></div></div>
    <div class="col"><div class="card h-100 table-card"><div class="card-header"><h2 class="mb-0">Payment Received</h2></div>
      <div class="table-scroll"><table class="table app-table table-hover mb-0" id="clPaymentsTable">
        <thead><tr><th>SL No</th><th>Date</th><th>Ref No</th><th>Mode</th><th class="text-end">Amount</th></tr></thead>
        <tbody id="clPaymentRows"></tbody><tfoot><tr><th colspan="4">Total</th><th class="text-end" id="clPaymentTotal">₹0.00</th></tr></tfoot>
      </table></div></div></div>
  </div>
  <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
    <?php if($invoicePage): ?>
      <a class="btn btn-warning" id="clInvoiceLink" hidden href="credit-invoices.php"><i data-lucide="file-text"></i> Invoice Bills</a>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__.'/model/credit-ledger-modals.php'; ?>
<script src="assets/js/appearance.js"></script>
<script>
(function(){'use strict';
 const $=id=>document.getElementById(id), API='api/report-credit-ledger.php', LEDGER_API='api/credit-ledger.php', PAY_API='api/credit-customers.php';
 const state={options:{},report:null,actions:[],table:null,paying:false,requestNo:null,busy:false,opening:null,slip:null,afterWarning:false};
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const cash=v=>(Number(v)<0?'-₹':'₹')+Math.abs(Number(v||0)).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const day=v=>{const s=String(v||'').slice(0,10).split('-');return s.length===3?s[2]+'-'+s[1]+'-'+s[0]:String(v||'');};
 const icons=()=>{try{window.lucide?.createIcons();}catch(e){}};
 const modal=()=>bootstrap.Modal.getOrCreateInstance($('clPaymentModal'));
 const modalBy=id=>bootstrap.Modal.getOrCreateInstance($(id));
 const allow=id=>state.actions.includes(id);
 const canOpening=()=>[2,3].some(a=>(state.options.opening_actions||[]).map(Number).includes(a))&&(state.options.opening_actions||[]).map(Number).includes(1);
 const canSlip=a=>(state.options.slip_actions||[]).map(Number).includes(a);
 const setOption=(select,value,label)=>{const node=document.createElement('option');node.value=String(value);node.textContent=String(label);select.append(node);};
 function showError(e){const msg=typeof e==='string'?e:(e?.message||'Unable to complete the request.');const box=$('clError');box.textContent=msg;box.hidden=false;if(window.showToast)showToast(msg,{title:'Credit Ledger Error',type:'danger',duration:0});}
 function clearError(){$('clError').hidden=true;$('clError').textContent='';}
 function setBusy(b){state.busy=b;for(const id of ['clFrom','clTo','clCustomer','clLedgerType','clShowReport']){$(id).disabled=b;$(id)._globalSelect?.refresh();}
   $('clShowReport').innerHTML=b?'Loading…':'<i data-lucide="search"></i> Show Report';icons();
   $('clCollectPayment').disabled=b||!$('clCustomer').value||!(state.options.customers||[]).some(c=>String(c.id)===$('clCustomer').value&&Number(c.status)===1)||!state.options.payment_enabled||!state.options.employees?.length||!state.options.payment_methods?.length;
   $('clOpeningAction').disabled=b||!$('clCustomer').value; $('clOpeningAction').hidden=!canOpening();
   if(state.table)AppDataTable.applyExportPermissions(state.table,!b&&state.report?state.actions:[]);}
 function invalidateReport(){state.report=null;for(const id of ['clOpening','clDebit','clReceived','clClosing'])$(id).textContent='—';$('clReport').hidden=true;state.table?.clear().draw();if(state.table)AppDataTable.applyExportPermissions(state.table,[]);}

 function fillCustomers(){const current=$('clCustomer').value;
   for(const id of ['clCustomer','clPayCustomer']){const s=$(id);s.replaceChildren();setOption(s,'','Select Customer');
     (state.options.customers||[]).forEach(c=>setOption(s,c.id,c.name+(Number(c.status)?'':' (Inactive)')));}
   $('clCustomer').value=current;$('clCustomer')._globalSelect?.refresh();$('clPayCustomer')._globalSelect?.refresh();
 }
 function syncAddLink(){const c=(state.options.customers||[]).find(x=>String(x.id)===$('clCustomer').value);
   $('clAddSlips').hidden=!state.options.add_slips_enabled;$('clAddSlips').href='credit-slips.php?view=create'+(c?.ref?'&ref='+encodeURIComponent(c.ref):'');
   const link=$('clInvoiceLink');if(link){link.hidden=!state.options.invoice_enabled||!c;link.href=c?'credit-invoices.php?'+new URLSearchParams({view:'list',ref:c.ref,from:state.report?.from||$('clFrom').value,to:state.report?.to||$('clTo').value}):'credit-invoices.php';}}

 const exportText=v=>/^\s*[=+\-@\t\r\n]/.test(String(v??''))?"'"+String(v):String(v??'');
 function initTable(){const exportButtons=['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:()=>state.report?state.report.customer.name+' - '+state.report.ledger_type+' ledger '+state.report.from+' to '+state.report.to:'Credit Customer Ledger',filename:()=>`Credit-Ledger-${state.report?.from||''}-${state.report?.to||''}`,orientation:'landscape',pageSize:'A4',exportOptions:{columns:':visible',orthogonal:'export',modifier:{search:'none',order:'index',page:'all'}},
   action:async function(e,dt,button,config){if(!state.report||state.busy||!allow(i+5))return;const saved=state.report,self=this;const w=i===4?window.open('','_blank'):null;if(i===4&&!w){showError('Allow popups to print the ledger.');return;}try{await App.api(API,{method:'POST',body:{export_action:i+5}});if(state.report!==saved||state.busy){w?.close();return;}if(w){const data=dt.buttons.exportData(config.exportOptions),line=(r,t)=>'<tr>'+r.map(v=>'<'+t+'>'+esc(v)+'</'+t+'>').join('')+'</tr>';const summary=(id)=>{const clone=$(id).cloneNode(true);clone.querySelectorAll('button,input,details').forEach(x=>x.remove());return clone.outerHTML;};w.opener=null;w.document.write('<!doctype html><html><head><meta charset="utf-8"><title>Credit Customer Ledger</title><style>body{font:12px Arial;padding:12px}table{border-collapse:collapse;width:100%;margin-bottom:14px}td,th{border:1px solid #aaa;padding:5px}thead{display:table-header-group}tr{break-inside:avoid}@page{size:landscape;margin:10mm}</style></head><body><h2>'+esc(saved.customer.name)+' - '+esc(saved.ledger_type)+' ledger</h2><p>'+esc(saved.from)+' to '+esc(saved.to)+'</p><table><thead>'+line(data.header,'th')+'</thead><tbody>'+data.body.map(r=>line(r,'td')).join('')+'</tbody></table><h2>Product Sales</h2>'+summary('clProductsTable')+'<h2>Payment Received</h2>'+summary('clPaymentsTable')+'</body></html>');w.document.close();w.focus();w.print();}else{window.jQuery.fn.dataTable.ext.buttons[extend].action.call(self,e,dt,button,config);}}catch(err){w?.close();if(!err.silent)showError(err);}}}));
   state.table=AppDataTable.init('#clLedgerTable',{serverSide:false,appSearch:false,searching:true,ordering:false,autoWidth:false,
     order:[],drawCallback:icons,pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],buttons:exportButtons,
     columnDefs:[{targets:'_all',defaultContent:''}],
     columns:[
       {data:'serial',orderable:false},{data:'date',render:(v,t)=>t==='display'?esc(day(v)):v},
       {data:'slip_no',render:(v,t,row)=>{
         if(t==='export')return exportText(v);if(t!=='display')return v;
         if(row.kind==='opening'&&canOpening())return esc(v)+' <button class="btn btn-sm btn-outline-primary p-1" type="button" data-open-balance="1" title="Update Opening Balance"><i data-lucide="pencil"></i></button>';
         
         return esc(v);
       }},
       {data:'driver_name',render:(v,t)=>t==='display'?esc(v||''):t==='export'?exportText(v):v},
       {data:'vehicle_no',render:(v,t)=>t==='display'?esc(v||''):t==='export'?exportText(v):v},
       {data:'product',render:(v,t,row)=>t==='display'?esc(v||'')+(row.kind==='slip'&&Number(row.slip_id)>0&&(state.options.slip_actions||[]).map(Number).includes(1)&&[3,4].some(canSlip)?' <button class="btn btn-sm btn-outline-primary p-1" type="button" data-slip-id="'+Number(row.slip_id)+'" title="Action On Slip"><i data-lucide="ellipsis-vertical"></i></button>':''):t==='export'?exportText(v):v},
       {data:'quantity',className:'text-end',render:(v,t)=>t==='display'?esc(v||''):t==='export'?String(v??''):(Number(v)||0)},
       {data:'rate',className:'text-end',render:(v,t)=>t==='display'?esc(v||''):t==='export'?String(v??''):(Number(v)||0)},
       {data:'amount',className:'text-end',render:(v,t)=>t==='display'?(v===''?'':cash(v)):t==='export'?String(v??''):(Number(v)||0)},
       {data:'received',className:'text-end',render:(v,t)=>t==='display'?(v===''?'':cash(v)):t==='export'?String(v??''):(Number(v)||0)},
       {data:'balance',className:'text-end fw-semibold',render:(v,t)=>t==='display'?cash(v):t==='export'?String(v??''):(Number(v)||0)}
     ],language:{emptyTable:'No transactions found in this period.'}
   });
   if(!state.table)throw Error('Unable to initialize the shared DataTable.');
   AppDataTable.applyExportPermissions(state.table,[]);AppDataTable.hideLoader(state.table);
 }
 function renderMiniTable(id,rows,columns){const body=$(id);body.replaceChildren();
   if(!rows.length){const tr=document.createElement('tr');const td=document.createElement('td');td.colSpan=columns.length;td.textContent='No records found.';td.className='text-center py-3';tr.append(td);body.append(tr);return;}
   rows.forEach((row,index)=>{const tr=document.createElement('tr');columns.forEach((key,col)=>{const td=document.createElement('td');
     const value=key==='serial'?String(index+1):(key==='date'?day(row[key]):key==='amount'?cash(row[key]):String(row[key]??'—'));
     td.textContent=value;if(key==='amount'||key==='quantity')td.className='text-end';tr.append(td);});body.append(tr);});
 }
 function renderReport(r){state.report=r;syncAddLink();$('clChooseCustomer').hidden=true;$('clReport').hidden=false;
   const billing=r.ledger_type==='billing';$('clLedgerHeading').textContent=billing?'Billing Ledger':'Running Ledger';
   for(const [idx,label] of [[2,billing?'Narration':'Slip No'],[8,billing?'Billed':'Amount'],[9,billing?'Paid':'Received'],[10,billing?'Due Balance':'Balance']])state.table.column(idx).header().textContent=label;
   for(const idx of [3,4,5,6,7])state.table.column(idx).visible(!billing,false);
   $('clLedgerName').textContent=r.customer.name+' · '+day(r.from)+' to '+day(r.to);
   $('clOpening').textContent=cash(r.opening);$('clDebit').textContent=cash(r.debit_total);
   $('clReceived').textContent=cash(r.received_total);$('clClosing').textContent=cash(r.closing);
   // Every AppDataTable row uses the same schema, including synthetic balance rows.
   // Without this, DataTables requests missing properties such as driver_name from row 0.
   const blank={slip_id:0,driver_name:'',vehicle_no:'',product:'',quantity:'',rate:'',
     amount:'',received:'',reference:'',balance:'0.00'};
   const main=[{...blank,kind:'opening',date:r.from,slip_no:'Opening Balance',balance:r.opening},
     ...(r.rows||[]).map(x=>({...blank,...x,slip_no:x.kind==='payment'?'Payment • '+(x.reference||'Receipt'):x.slip_no})),
     {...blank,kind:'closing',date:r.to,slip_no:billing?'Total':'Closing Balance',amount:r.debit_total,received:r.received_total,balance:r.closing}];
   main.forEach((x,i)=>x.serial=i+1);
   state.table.search($('clSearch').value).clear().rows.add(main).draw();state.table.columns.adjust();
   renderMiniTable('clProductRows',r.products||[],['serial','product','quantity','amount']);
   renderMiniTable('clPaymentRows',r.payments||[],['serial','date','reference','payment_mode','amount']);renderPaymentDenoms();
   $('clProductTotal').textContent=cash(r.debit_total);$('clPaymentTotal').textContent=cash(r.received_total);
   AppDataTable.applyExportPermissions(state.table,state.actions);
   icons();
 }
 async function report(){if(state.busy)return;const customer=$('clCustomer').value,from=$('clFrom').value,to=$('clTo').value,ledger_type=$('clLedgerType').value;
   if(!customer){showError('Select the Credit Customer Name.');return;}
   if(!from||!to||from>to){showError('Select a valid start and end date.');return;}
   invalidateReport();setBusy(true);clearError();
   try{const result=await App.api(API,{method:'POST',body:{view:'report',group_id:customer,from,to,ledger_type}});
     if(customer!==$('clCustomer').value||from!==$('clFrom').value||to!==$('clTo').value||ledger_type!==$('clLedgerType').value)throw Error('Report filters changed. Click Show Report again.');
     if(!result.data||!Array.isArray(result.data.rows))throw Error('Invalid ledger report response.');
     state.actions=(result.data.allowed_actions||[]).map(Number);renderReport(result.data);
   }catch(e){invalidateReport();if(!e.silent)showError(e);}finally{setBusy(false);}
 }


 const clDenomValues=[500,200,100,50,20,10,5,2,1];
 function clDenomText(counts){return clDenomValues.filter(v=>Number(counts?.[v])>0).map(v=>'₹'+v+' × '+counts[v]).join(' · ');}
 function clDenomFields(grid,counts,onChange){grid.replaceChildren();for(const value of clDenomValues){const label=document.createElement('label');label.className='small';label.textContent='₹'+value;const input=document.createElement('input');input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min='0';input.max='999999999';input.step='1';input.placeholder='0';input.value=String(counts?.[value]||'');input.className='form-control form-control-sm';input.style.width='82px';input.dataset.value=value;input.addEventListener('input',onChange);label.append(input);grid.append(label);}}
 function clReadCounts(grid){const counts={};let total=0;for(const input of grid.querySelectorAll('[data-value]')){const raw=input.value||'0';if(!/^(?:0|[1-9][0-9]{0,8})$/.test(raw))throw Error('Denomination counts must be whole nonnegative numbers.');const n=Number(raw);if(n){counts[input.dataset.value]=n;total+=Number(input.dataset.value)*n;}}return {counts,total};}
 function clSyncDenom(reset=false){const grid=$('clDenomGrid'),wrap=$('clDenomWrap');const isCash=(state.options.payment_methods?.find(m=>String(m.id)===$('clPayMethod').value)?.method_code)==='CASH';wrap.hidden=!isCash;if(reset||!isCash||!grid.children.length){clDenomFields(grid,{},()=>{try{const d=clReadCounts(grid);$('clDenomTotal').textContent='Counted: ₹'+d.total.toFixed(2);if(d.total>0)$('clPayAmount').value=d.total.toFixed(2);}catch(e){window.showToast&&window.showToast(e.message,{type:'danger',duration:4});}});$('clDenomTotal').textContent='Counted: ₹0.00';}}
 function clPaymentCounts(){if($('clDenomWrap').hidden)return null;const d=clReadCounts($('clDenomGrid'));if(!d.total)return null;if(Number($('clPayAmount').value)!==d.total)throw Error('Denomination total must match payment amount.');return d.counts;}
 function renderPaymentDenoms(){const rows=$('clPaymentRows').children;for(const [i,p] of (state.report.payments||[]).entries()){const cell=rows[i]?.lastElementChild;if(!cell||!p.cash_only)continue;const panel=document.createElement('div');panel.className='small text-muted text-start mt-1';panel.textContent=clDenomText(p.denominations)||'Denominations not recorded';cell.append(panel);if(!state.options.denomination_edit_enabled)continue;
 const btn=document.createElement('button');btn.type='button';btn.className='btn btn-sm btn-outline-secondary mt-1';btn.textContent='Edit denominations';cell.append(btn);btn.addEventListener('click',()=>{btn.disabled=true;const grid=document.createElement('div');grid.className='d-flex flex-wrap gap-1';panel.replaceChildren(grid);clDenomFields(grid,p.denominations||{},()=>{});const save=document.createElement('button'),cancel=document.createElement('button');save.type=cancel.type='button';save.className='btn btn-sm btn-success mt-1';cancel.className='btn btn-sm btn-outline-secondary mt-1';save.textContent='Save counts';cancel.textContent='Cancel';panel.append(save,cancel);cancel.onclick=()=>renderReport(state.report);save.onclick=async()=>{save.disabled=true;try{const d=clReadCounts(grid);if(d.total&&d.total!==Number(p.amount))throw Error('Counts must equal the saved payment amount.');await App.api(PAY_API,{method:'POST',body:{operation:'correct_denominations',receipt_id:p.id,group_id:$('clCustomer').value,previous_amount:p.amount,previous_denominations:p.denominations??null,denominations:d.counts}});await report();}catch(e){showError(e);save.disabled=false;}};});}}
 function openPayment(){if(state.busy||!state.options.payment_enabled||!$('clCustomer').value)return;
   $('clPaymentForm').reset();clSyncDenom(true);$('clPayCustomer').value=$('clCustomer').value||'';$('clPayCustomer')._globalSelect?.refresh();
   const today=new Date();$('clPayDate').value=AppRuntime.workingDate();$('clPayDate').max=AppRuntime.actualToday();
   $('clPayTime').value=[String(today.getHours()).padStart(2,'0'),String(today.getMinutes()).padStart(2,'0')].join(':');
   if(state.options.employees.length===1)$('clPayEmployee').value=String(state.options.employees[0].id);
   for(const id of ['clPayCustomer','clPayEmployee','clPayMethod'])$(id)._globalSelect?.refresh();
   state.requestNo=null;modal().show();
 }
 function newReceipt(){if(!window.crypto?.getRandomValues)throw Error('Secure browser randomness is unavailable.');
   const arr=new Uint8Array(8);crypto.getRandomValues(arr);
   return 'CR-'+$('clPayDate').value.replaceAll('-','')+'-'+[...arr].map(x=>x.toString(16).padStart(2,'0')).join('').toUpperCase();}
 async function collect(e){e.preventDefault();if(state.paying||!state.options.payment_enabled)return;
   if(!state.requestNo){try{state.requestNo=newReceipt();}catch(err){showError(err);return;}}
   state.paying=true;$('clPaySave').disabled=true;clearError();
   try{
     const customer=$('clPayCustomer').value;
     const result=await App.api(PAY_API,{method:'POST',body:{operation:'collect',group_id:customer,
       date:$('clPayDate').value,time:$('clPayTime').value,method_id:$('clPayMethod').value,
       amount:$('clPayAmount').value,payment_reference:$('clPayReference').value,
       employee_id:$('clPayEmployee').value,receipt_no:state.requestNo,denominations:clPaymentCounts()}});
     const paidDate=$('clPayDate').value;state.requestNo=null;modal().hide();$('clCustomer').value=customer;$('clCustomer')._globalSelect?.refresh();if(paidDate<$('clFrom').value)$('clFrom').value=paidDate;if(paidDate>$('clTo').value)$('clTo').value=paidDate;
     if(window.showToast)showToast(result.message||'Payment recorded.',{type:'success',duration:3});
     await report();
   }catch(err){showError(err);}finally{state.paying=false;$('clPaySave').disabled=false;}
 }
 function yesterday(date){const d=new Date(date+'T12:00:00');d.setDate(d.getDate()-1);return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');}
 async function openingInfo(){
   if(state.busy||!canOpening()||!$('clCustomer').value)return;
   const group=$('clCustomer').value;clearError();setBusy(true);
   try{const r=await App.api(LEDGER_API+'?'+new URLSearchParams({view:'opening',group_id:group}));
     if(group!==$('clCustomer').value)throw Error('Customer changed. Reopen the opening balance dialog.');
     state.opening={...(r.data||{}),group_id:group};
     const needed=state.opening.exists?3:2;if(!(state.options.opening_actions||[]).map(Number).includes(needed))throw Error('You do not have permission to '+(state.opening.exists?'update':'create')+' this opening balance.');
     const label=$('clOpeningTitle');const customer=(state.options.customers||[]).find(c=>String(c.id)===group);label.textContent='Update Opening Balance'+(customer?' — '+customer.name:'');
     $('clOpenDate').value=state.opening.opening_date||yesterday($('clFrom').value);$('clOpenDate').max=yesterday(AppRuntime.actualToday());
     $('clOpenAmount').value=Number(state.opening.opening_amount)?state.opening.opening_amount:'';
     $('clOpenSide').value=String(state.opening.balance_side||1);
     $('clOpenNotes').value=state.opening.notes||'';
     updateOpeningSide();
     state.afterWarning=false;if(!state.opening.exists)modalBy('clOpeningWarningModal').show();
     else modalBy('clOpeningModal').show();
   }catch(err){if(!err.silent)showError(err);}finally{setBusy(false);}
 }
 function updateOpeningSide(){for(const type of [1,2]){$('clOpenSide'+type).classList.toggle('active',String(type)===$('clOpenSide').value);}}
 async function saveOpening(e){e.preventDefault();const btn=$('clOpenSave');btn.disabled=true;clearError();
   try{if(!state.opening||state.opening.group_id!==$('clCustomer').value)throw Error('Customer changed. Reopen the opening balance dialog.');const body={operation:'save_opening',group_id:state.opening.group_id,opening_date:$('clOpenDate').value,
     opening_amount:$('clOpenAmount').value.trim()||'0',balance_side:$('clOpenSide').value,notes:$('clOpenNotes').value};
     const r=await App.api(LEDGER_API,{method:'POST',body});modalBy('clOpeningModal').hide();
     if(window.showToast)showToast(r.message||'Opening balance saved.',{type:'success',duration:3});await report();
   }catch(err){showError(err);}finally{btn.disabled=false;}
 }
 async function slipActions(id,requested=''){clearError();
   try{const r=await App.api(LEDGER_API+'?'+new URLSearchParams({view:'slip',slip_id:id}));state.slip=r.data||{};
     const v=state.slip;if(String(v.group_id)!==$('clCustomer').value)throw Error('Selected slip does not belong to this customer.');
     $('clSlipSummary').textContent=v.customer_name+' • '+v.issue_no+' • '+cash(v.amount);
     $('clSlipEditBtn').disabled=!v.can_correct||!canSlip(3);
     $('clSlipCancelBtn').disabled=!v.can_correct||!canSlip(4);$('clSlipRestriction').hidden=!!v.can_correct;
     $('clAttachmentFile').value='';$('clAttachmentFile').disabled=!v.attachment_enabled||!canSlip(3)||Number(v.status)!==1;$('clAttachmentSave').disabled=$('clAttachmentFile').disabled;$('clAttachmentDownload').hidden=!v.attachment;
     $('clAttachmentName').textContent=v.attachment?.file_name||(!v.attachment_enabled?'Import the optional attachment SQL migration to enable uploads.':'No attachment saved.');
     if(requested==='edit'&&!$('clSlipEditBtn').disabled){fillEdit();modalBy('clSlipEditModal').show();}
     else if(requested==='delete'&&!$('clSlipCancelBtn').disabled){$('clCancelReason').value='';modalBy('clSlipCancelModal').show();}
     else modalBy('clSlipActionsModal').show();
   }catch(e){showError(e);}
 }
 function fillEdit(){const v=state.slip;if(!v)return;
   for(const [id,value] of Object.entries({clEditCustomer:v.customer_name,clEditSlipNo:v.issue_no,
     clEditFuel:v.fuel_name,clEditQty:v.quantity,clEditRate:v.rate,clEditAmount:v.amount,
     clEditVehicle:v.vehicle_no,clEditDriver:v.driver_name,clEditTerminal:v.terminal_bill_no,clEditNotes:v.notes}))$(id).value=value||'';
 }
 function editScaled(v,n,max){const m=String(v).trim().match(/^(\d+)(?:\.(\d+))?$/);if(!m||m[1].length>max||(m[2]||'').length>n)return null;return Number(m[1])*10**n+Number((m[2]||'').padEnd(n,'0'));}
 function editCalc(source,normalize=false){const rate=editScaled($('clEditRate').value,3,4);if(!rate)return;const q=$('clEditQty'),a=$('clEditAmount');if(source==='amount'&&!normalize){const cents=editScaled(a.value,2,8);const mills=cents>0?Math.floor((cents*10000+Math.floor(rate/2))/rate):0;q.value=mills>0&&mills<=99999999?(mills/1000).toFixed(3):'';}else{const mills=editScaled(q.value,3,5);a.value=mills>0?(Math.floor((mills*rate+5000)/10000)/100).toFixed(2):'';}}
 async function uploadAttachment(){const file=$('clAttachmentFile').files[0];if(!file||!state.slip){showError('Choose an attachment.');return;}if(file.size>2097152){showError('Attachment exceeds 2 MB.');return;}const btn=$('clAttachmentSave');btn.disabled=true;try{const body=new FormData();body.append('operation','upload_attachment');body.append('slip_id',state.slip.id);body.append('attachment',file);const res=await App.api(LEDGER_API,{method:'POST',body});state.slip.attachment=res.data;$('clAttachmentName').textContent=res.data.file_name;$('clAttachmentDownload').hidden=false;$('clAttachmentFile').value='';if(window.showToast)showToast('Attachment saved.',{type:'success'});}catch(e){showError(e);}finally{btn.disabled=false;}}
 async function downloadAttachment(){if(!state.slip?.attachment)return;try{const blob=await App.api(LEDGER_API+'?'+new URLSearchParams({view:'attachment',slip_id:state.slip.id}),{responseType:'blob'});const url=URL.createObjectURL(blob);const a=document.createElement('a');a.href=url;a.download=state.slip.attachment.file_name;a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);}catch(e){showError(e);}}
 async function saveSlip(e){e.preventDefault();if(!state.slip)return;const btn=$('clSlipSave');btn.disabled=true;clearError();
   try{const body={operation:'update_slip',slip_id:state.slip.id,snapshot:state.slip.snapshot,
     issue_no:$('clEditSlipNo').value,vehicle_no:$('clEditVehicle').value,driver_name:$('clEditDriver').value,
     terminal_bill_no:$('clEditTerminal').value,notes:$('clEditNotes').value,quantity:$('clEditQty').value,expected_amount:$('clEditAmount').value};
     const r=await App.api(LEDGER_API,{method:'POST',body});modalBy('clSlipEditModal').hide();state.slip=null;
     if(window.showToast)showToast(r.message||'Updated.',{type:'success',duration:3});await report();
   }catch(err){showError(err);}finally{btn.disabled=false;}
 }
 async function cancelSlip(e){e.preventDefault();if(!state.slip)return;const btn=$('clCancelSave');btn.disabled=true;clearError();
   try{const r=await App.api(LEDGER_API,{method:'POST',body:{operation:'cancel_slip',slip_id:state.slip.id,
     snapshot:state.slip.snapshot,reason:$('clCancelReason').value}});
     modalBy('clSlipCancelModal').hide();state.slip=null;
     if(window.showToast)showToast(r.message||'Cancelled.',{type:'success',duration:3});await report();
   }catch(err){showError(err);}finally{btn.disabled=false;}
 }
 async function initialize(){if(!App.requireAuth())return;
   if(!window.AppDataTable?.ensureAvailable?.()){showError('Shared ERP AppDataTable library is unavailable.');return;}
   initTable();
   if(!window.GlobalSelect?.init){showError('Shared ERP GlobalSelect library is unavailable.');return;}
   for(const [id,placeholder] of [['clCustomer','Select Customer'],['clLedgerType','Select Ledger Type'],['clPayCustomer','Select Customer'],['clPayMethod','Select Mode'],['clPayEmployee','Select Employee']]){const select=$(id);const instance=GlobalSelect.init(select,{placeholder});instance.input.setAttribute('aria-label',placeholder);select.addEventListener('invalid',e=>{if(select.disabled)return;e.preventDefault();instance.focus();});}
   const today=AppRuntime.workingDate(),actual=AppRuntime.actualToday(),params=new URLSearchParams(location.search);
   if(location.search)history.replaceState(history.state,'',location.pathname+location.hash);
   $('clFrom').value=today.slice(0,8)+'01';$('clTo').value=today;$('clFrom').max=$('clTo').max=actual;
   setBusy(true);let auto=false;
   try{const r=await App.api(API,{method:'POST',body:{view:'options'}});state.options=r.data||{};state.actions=(state.options.allowed_actions||[]).map(Number);
     fillCustomers();
     for(const x of state.options.employees||[])setOption($('clPayEmployee'),x.id,x.name);
     for(const x of state.options.payment_methods||[])setOption($('clPayMethod'),x.id,x.method_name);
     for(const id of ['clPayEmployee','clPayMethod'])$(id)._globalSelect?.refresh();
     const selected=<?= json_encode($selectedCreditGroup ? (string)$selectedCreditGroup : null) ?>;
     const valid=v=>/^\d{4}-\d{2}-\d{2}$/.test(v||'')&&v<=actual&&!isNaN(Date.parse(v));
     if(valid(params.get('from'))&&valid(params.get('to'))&&params.get('from')<=params.get('to')){$('clFrom').value=params.get('from');$('clTo').value=params.get('to');}
     if(selected&&(state.options.customers||[]).some(c=>String(c.id)===selected)){$('clCustomer').value=selected;$('clCustomer')._globalSelect?.refresh();auto=true;}
     $('clKpis').hidden=false;$('clFilterForm').hidden=false;$('clChooseCustomer').hidden=false;syncAddLink();
   }catch(e){if(!e.silent)showError(e);}finally{setBusy(false);icons();}
   if(auto)await report();
 }
 document.addEventListener('DOMContentLoaded',()=>{
   $('clFilterForm').addEventListener('submit',e=>{e.preventDefault();report();});for(const id of ['clCustomer','clFrom','clTo','clLedgerType'])$(id).addEventListener('change',()=>{if(state.busy)return;invalidateReport();syncAddLink();setBusy(false);});$('clSearch').addEventListener('input',e=>state.table?.search(e.target.value).draw());$('clOpeningAction').addEventListener('click',openingInfo);
   $('clEditQty').addEventListener('input',()=>editCalc('qty'));$('clEditAmount').addEventListener('input',()=>editCalc('amount'));$('clEditAmount').addEventListener('blur',()=>editCalc('qty',true));$('clAttachmentSave').addEventListener('click',uploadAttachment);$('clAttachmentDownload').addEventListener('click',downloadAttachment);
   $('clLedgerTable').addEventListener('click',e=>{
      const opening=e.target.closest('[data-open-balance]');if(opening){openingInfo();return;}
      const slip=e.target.closest('[data-slip-id]');if(slip)slipActions(Number(slip.dataset.slipId));
   });
   $('clOpenSide1').addEventListener('click',()=>{$('clOpenSide').value='1';updateOpeningSide();});
   $('clOpenSide2').addEventListener('click',()=>{$('clOpenSide').value='2';updateOpeningSide();});
   $('clOpenUnderstand').addEventListener('click',()=>{state.afterWarning=true;modalBy('clOpeningWarningModal').hide();});
   $('clOpeningWarningModal').addEventListener('hidden.bs.modal',()=>{if(state.afterWarning){state.afterWarning=false;modalBy('clOpeningModal').show();}});
   $('clOpenForm').addEventListener('submit',saveOpening);
   $('clSlipEditBtn').addEventListener('click',()=>{fillEdit();$('clSlipEditModal').dataset.pending='1';modalBy('clSlipActionsModal').hide();});
   $('clSlipActionsModal').addEventListener('hidden.bs.modal',()=>{if($('clSlipEditModal').dataset.pending==='1'){$('clSlipEditModal').dataset.pending='';modalBy('clSlipEditModal').show();}
     if($('clSlipCancelModal').dataset.pending==='1'){$('clSlipCancelModal').dataset.pending='';modalBy('clSlipCancelModal').show();}});
   $('clSlipCancelBtn').addEventListener('click',()=>{$('clCancelReason').value='';$('clSlipCancelModal').dataset.pending='1';modalBy('clSlipActionsModal').hide();});
   $('clSlipEditForm').addEventListener('submit',saveSlip);
   $('clSlipCancelForm').addEventListener('submit',cancelSlip);
   $('clCollectPayment').addEventListener('click',openPayment);
   $('clPaymentForm').addEventListener('submit',collect);$('clPayMethod').addEventListener('change',()=>clSyncDenom(true));
   initialize().catch(e=>{if(!e.silent)showError(e);});
 });
})();
</script>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div><script>/* Collect Payment now always opens the Credit Payments page, so Cash, Card, Cheque and Wallet are recorded the same way everywhere. */document.getElementById('clCollectPayment')?.addEventListener('click',function(e){e.preventDefault();e.stopImmediatePropagation();location.href='credit-payments.php'+location.search;},true);</script></body></html>
