<?php /** Shared Loans Bootstrap forms. Existing CSS and inline JavaScript only. */ ?>
<div class="modal fade" id="lnQuickModal" tabindex="-1" aria-labelledby="lnQuickTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title" id="lnQuickTitle">Add Loan Party Names</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <form id="lnQuickForm"><div class="modal-body"><div class="table-responsive"><table class="table app-table"><thead><tr><th>SL No</th><th>Party Name</th></tr></thead><tbody id="lnQuickRows"></tbody></table></div><button type="button" id="lnMoreRows" class="btn btn-outline-primary btn-sm"><i data-lucide="plus"></i> Add Row</button></div>
 <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success" id="lnQuickSave">Save</button></div></form>
 </div></div></div>
<div class="modal fade" id="lnEditModal" tabindex="-1" aria-labelledby="lnEditTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title" id="lnEditTitle">Edit Loan Party Details</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <form id="lnEditForm"><div class="modal-body"><div class="row g-3">
 <div class="col-12"><label class="form-label" for="lnEditImage">Party Image (optional)</label><input type="file" id="lnEditImage" class="form-control" accept="image/jpeg,image/png,image/webp"></div>
 <div class="col-12"><label class="form-label" for="lnEditName">Party Name *</label><input type="text" id="lnEditName" class="form-control" maxlength="190" required></div>
 <div class="col-12"><label class="form-label" for="lnEditMobile">Mobile Number</label><input type="tel" id="lnEditMobile" class="form-control" maxlength="20"></div>
 <div class="col-12"><label class="form-label" for="lnEditNotes">Notes</label><textarea id="lnEditNotes" class="form-control" rows="2" maxlength="500"></textarea></div>
 </div></div><div class="modal-footer"><button type="button" class="btn btn-outline-danger" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success" id="lnEditSave">Submit</button></div></form>
 </div></div></div>
<div class="modal fade" id="lnGuideModal" tabindex="-1" aria-labelledby="lnGuideTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
 <div class="modal-header"><h5 id="lnGuideTitle" class="modal-title">Opening Balance Date</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><p>Set an opening balance <strong>one day before</strong> the first reporting date. For example, to start on January 1, use December 31 of the previous year.</p></div>
 <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="button" id="lnGuideNext" class="btn btn-primary">Continue</button></div>
 </div></div></div>
<div class="modal fade" id="lnOpeningModal" tabindex="-1" aria-labelledby="lnOpeningTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
 <div class="modal-header"><h5 id="lnOpeningTitle" class="modal-title">Update Opening Balance</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <form id="lnOpeningForm"><div class="modal-body">
 <div class="mb-3"><label for="lnOpeningDate" class="form-label">Select Date *</label><input type="date" class="form-control" id="lnOpeningDate" required></div>
 <div class="table-responsive"><table class="table app-table"><thead><tr><th>SL No</th><th>Select Party</th><th>Opening Balance</th><th>Type</th></tr></thead><tbody id="lnOpeningRows"></tbody></table></div>
 </div><div class="modal-footer"><button type="button" class="btn btn-outline-danger" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success" id="lnOpeningSave">Update</button></div></form>
 </div></div></div>
<div class="modal fade" id="lnLoanModal" tabindex="-1" aria-labelledby="lnLoanTitle" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title" id="lnLoanTitle">Add Loan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body">
  <form id="lnLoanForm"><input type="hidden" id="lnRequestToken"><div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 align-items-end">
   <div class="col"><label class="form-label" for="lnLoanParty">Party Name *</label><select class="form-select" id="lnLoanParty" required></select></div>
   <div class="col"><label class="form-label" for="lnLoanType">Type *</label><select id="lnLoanType" class="form-select"><option value="TAKEN">Taken</option><option value="GIVEN">Given</option></select></div>
   <div class="col"><label class="form-label" for="lnLoanMethod">Mode *</label><select id="lnLoanMethod" class="form-select" required></select></div>
   <div class="col"><label class="form-label" for="lnLoanAmount">Amount *</label><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" class="form-control" id="lnLoanAmount" placeholder="0.00" required></div>
   <div class="col"><label class="form-label" for="lnLoanDue">Due Date</label><input type="date" class="form-control" id="lnLoanDue"></div>
   <div class="col"><label class="form-label" for="lnLoanReference">Reference No</label><input type="text" class="form-control" id="lnLoanReference" maxlength="100"></div>
   <div class="col-12"><label class="form-label" for="lnLoanNotes">Notes</label><input type="text" class="form-control" id="lnLoanNotes" maxlength="500"></div>
  </div><div class="d-flex justify-content-center mt-3 mb-3"><button type="submit" id="lnLoanSave" class="btn btn-success"><i data-lucide="save"></i> Save</button></div></form>
  <div class="d-flex justify-content-between align-items-center"><h5 class="mb-2">Loan List <span id="lnLoanTotal">₹0.00</span></h5></div>
  <div class="table-responsive"><table id="lnLoanListTable" class="display data-table" style="width:100%"><thead><tr><th>SL No</th><th>Date</th><th>Party Name</th><th>Amount</th><th>Mode</th><th>Type</th><th>Due Date</th><th>Notes</th><th>Actions</th></tr></thead><tbody></tbody></table></div>
 </div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div>
 </div></div></div>
<div class="modal fade" id="lnInactiveModal" tabindex="-1" aria-labelledby="lnInactiveTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
 <div class="modal-header"><h5 id="lnInactiveTitle" class="modal-title">Deactivate Loan Party</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><p id="lnInactiveText" class="mb-0"></p></div>
 <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="button" id="lnInactiveConfirm" class="btn btn-danger">Deactivate</button></div>
 </div></div></div>
<script>
(function(window,document){'use strict';
const $=window.jQuery,E=id=>document.getElementById(id),esc=s=>$('<span>').text(s==null?'':String(s)).html();
const money=n=>'₹'+Number(n||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
const icons=()=>window.lucide?.createIcons?.();
let parties=[],methods=[],perms=[],businessDate='',loanTable=null,activeParty=0,editParty=0,deactivateParty=0;
const permits=n=>perms.includes(Number(n));const models={};
const notify=(s)=>window.showToast?.(s,{type:'success',duration:3});
const fail=(e)=>{if(window.App?.showError)App.showError(e,'Loans request failed.');else alert(e.message||'Loans request failed.');};
const call=(body)=>App.api('api/loans.php',{method:'POST',body});
const dispatch=()=>document.dispatchEvent(new CustomEvent('loans:changed'));
function modal(id){models[id]?.show();icons();}
function rowNew(name=''){const body=E('lnQuickRows');if(body.children.length>=50)return;const tr=document.createElement('tr'),num=document.createElement('td'),td=document.createElement('td'),input=document.createElement('input');num.textContent=String(body.children.length+1);input.type='text';input.className='form-control';input.maxLength=190;input.placeholder='Enter Name';input.value=name;td.appendChild(input);tr.append(num,td);body.appendChild(tr);}
function makeToken(){return (window.crypto?.randomUUID?.()||'00000000-0000-4000-8000-'+String(Date.now()).padStart(12,'0').slice(-12));}
function partyOptions(selected=0){const sel=E('lnLoanParty');sel.replaceChildren();const p=document.createElement('option');p.value='';p.textContent='Select Party';sel.append(p);parties.filter(x=>Number(x.status)===1).forEach(x=>{const o=document.createElement('option');o.value=String(x.id);o.textContent=x.party_name;sel.append(o);});sel.value=String(selected||'');}
function paymentOptions(){const s=E('lnLoanMethod');s.replaceChildren();methods.forEach(m=>{const opt=document.createElement('option');opt.value=String(m.id);opt.textContent=m.method_name;s.appendChild(opt);});}
function buildOpeningRows(){const tb=E('lnOpeningRows');tb.replaceChildren();parties.filter(p=>Number(p.status)===1).forEach((p,i)=>{const tr=document.createElement('tr');tr.dataset.party=String(p.id);tr.innerHTML='<td>'+(i+1)+'</td><td>'+esc(p.party_name)+'</td><td><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" class="form-control ln-opening-amount" placeholder="Leave blank to skip" aria-label="Opening balance for '+esc(p.party_name)+'"></td><td><select class="form-select ln-opening-type"><option value="TAKEN">Due (+)</option><option value="GIVEN">Excess (-)</option></select></td>';tb.appendChild(tr);});}
function prefillOpening(){
 const date=E('lnOpeningDate').value;
 E('lnOpeningRows').querySelectorAll('tr').forEach(tr=>{
  const p=parties.find(x=>Number(x.id)===Number(tr.dataset.party));
  const amount=tr.querySelector('.ln-opening-amount'),type=tr.querySelector('.ln-opening-type');
  if(p && p.opening_entry_date===date && p.opening_amount!=null){
    amount.value=Number(p.opening_amount).toFixed(2);
    type.value=p.opening_direction==='GIVEN'?'GIVEN':'TAKEN';
  }else{amount.value='';type.value='TAKEN';}
 });
}
async function refreshLoanRows(party){if(!party||!loanTable)return;const res=await App.api('api/loans.php?view=loan_list&party_id='+encodeURIComponent(party));const rows=res.data?.rows||[];loanTable.clear().rows.add(rows).draw();AppDataTable.applyExportPermissions(loanTable,perms);const total=rows.filter(r=>Number(r.status)===1).reduce((s,r)=>s+Number(r.amount||0),0);E('lnLoanTotal').textContent=money(total);icons();}
function ledgerLink(row){
 const partyId=Number(row?.party_id||activeParty);
 const party=parties.find(item=>Number(item.id)===partyId);
 const ref=typeof party?.party_ref==='string'?party.party_ref:'';
 if(!/^r1\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+\.[A-Za-z0-9_-]+$/.test(ref))return '<span class="text-muted small">Ledger unavailable</span>';
 return '<a class="btn btn-outline-primary btn-sm" href="loan-ledger.php?ref='+encodeURIComponent(ref)+'">Ledger</a>';
}
function initLoanTable(){if(loanTable)return;loanTable=AppDataTable.init('#lnLoanListTable',{serverSide:false,appSearch:false,searching:false,autoWidth:false,pageLength:10,order:[],buttons:['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend,i)=>({extend,text:['Copy','CSV','Excel','PDF','Print'][i],title:'Loan List',exportOptions:{columns:[1,2,3,4,5,6,7]}})),columns:[
{data:null,orderable:false,render:(_v,_t,_r,meta)=>meta.row+meta.settings._iDisplayStart+1},
{data:'entry_date',defaultContent:'—'},{data:'party_name',defaultContent:'—'},
{data:'amount',className:'text-end',render:(v,t)=>t==='display'?money(v):Number(v)},
{data:'mode',defaultContent:'—'},{data:'direction',defaultContent:'—'},{data:'due_date',defaultContent:'—',render:v=>esc(v||'—')},
{data:'notes',defaultContent:'—',render:v=>esc(v||'—')},
{data:null,orderable:false,render:(_v,t,r)=>{if(t!=='display')return '';return Number(r.status)===2?'<span class="badge bg-secondary">Reversed</span>':
'<div class="d-flex gap-1">'+ledgerLink(r)+(permits(4)?'<button type="button" class="btn btn-outline-danger btn-sm" data-loan-reverse="'+Number(r.id)+'">Reverse</button>':'')+'</div>';}}
],language:{emptyTable:'No loans recorded.'}});$('#lnLoanListTable').on('draw.dt',icons);}
async function openLoan(party=0){if(!permits(2))return;activeParty=Number(party||0);E('lnLoanForm').reset();E('lnRequestToken').value=makeToken();partyOptions(activeParty);paymentOptions();E('lnLoanDue').min=businessDate||'';modal('lnLoanModal');if(activeParty)await refreshLoanRows(activeParty);else if(loanTable)loanTable.clear().draw();}
function setData(rows,methodsList,actions,day){parties=rows||[];methods=methodsList||[];perms=(actions||[]).map(Number);businessDate=day||'';partyOptions(activeParty);paymentOptions();icons();}
function edit(party){if(!permits(3))return;const p=parties.find(x=>Number(x.id)===Number(party));if(!p)return;editParty=Number(p.id);E('lnEditForm').reset();E('lnEditName').value=p.party_name||'';E('lnEditMobile').value=p.mobile||'';E('lnEditNotes').value=p.notes||'';modal('lnEditModal');}
function opening(party=0,reportStart=''){if(!permits(3))return;activeParty=Number(party||0);E('lnOpeningForm').reset();const chosen=/^\d{4}-\d{2}-\d{2}$/.test(reportStart)?reportStart:(businessDate||new Date().toISOString().slice(0,10));const d=new Date(chosen+'T12:00:00');d.setDate(d.getDate()-1);E('lnOpeningDate').value=[d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');buildOpeningRows();if(activeParty){E('lnOpeningRows').querySelectorAll('tr').forEach(tr=>{tr.hidden=Number(tr.dataset.party)!==activeParty;});}prefillOpening();modal('lnGuideModal');}
function deactivate(party){if(!permits(4))return;const p=parties.find(x=>Number(x.id)===Number(party));if(!p)return;deactivateParty=Number(party);E('lnInactiveText').textContent='Move '+p.party_name+' to the Inactive List? Existing loans and balances will remain unchanged.';modal('lnInactiveModal');}
document.addEventListener('DOMContentLoaded',()=>{
 if(!window.App||!window.bootstrap?.Modal||!window.AppDataTable?.ensureAvailable?.()){console.error('Loans requires App, Bootstrap and AppDataTable.');return;}
 ['lnQuickModal','lnEditModal','lnGuideModal','lnOpeningModal','lnLoanModal','lnInactiveModal'].forEach(id=>models[id]=bootstrap.Modal.getOrCreateInstance(E(id),{backdrop:'static'}));
 E('lnMoreRows').addEventListener('click',()=>rowNew());
 E('lnGuideNext').addEventListener('click',()=>{E('lnGuideModal').addEventListener('hidden.bs.modal',()=>modal('lnOpeningModal'),{once:true});models.lnGuideModal.hide();});
 E('lnQuickForm').addEventListener('submit',async ev=>{ev.preventDefault();const names=[...E('lnQuickRows').querySelectorAll('input')].map(x=>x.value.trim()).filter(Boolean);if(!names.length){fail(new Error('Enter a party name.'));return;}const btn=E('lnQuickSave');btn.disabled=true;try{const res=await call({operation:'bulk_add',names});models.lnQuickModal.hide();notify(res.message);dispatch();}catch(e){fail(e);}finally{btn.disabled=false;}});
 E('lnEditForm').addEventListener('submit',async ev=>{ev.preventDefault();const btn=E('lnEditSave');btn.disabled=true;try{const payload=new FormData();payload.append('operation','edit_party');payload.append('party_id',editParty);payload.append('party_name',E('lnEditName').value);payload.append('mobile',E('lnEditMobile').value);payload.append('notes',E('lnEditNotes').value);if(E('lnEditImage').files[0])payload.append('image',E('lnEditImage').files[0]);const r=await App.api('api/loans.php',{method:'POST',body:payload});models.lnEditModal.hide();notify(r.message);dispatch();}catch(e){fail(e);}finally{btn.disabled=false;}});
 E('lnOpeningDate').addEventListener('change',prefillOpening);
 E('lnOpeningForm').addEventListener('submit',async ev=>{ev.preventDefault();const entries=[...E('lnOpeningRows').querySelectorAll('tr:not([hidden])')].map(tr=>({party_id:tr.dataset.party,amount:tr.querySelector('.ln-opening-amount').value.trim(),direction:tr.querySelector('.ln-opening-type').value})).filter(v=>v.amount!=='');if(!entries.length){fail(new Error('Enter at least one opening balance.'));return;}const btn=E('lnOpeningSave');btn.disabled=true;try{const r=await call({operation:'set_opening',entry_date:E('lnOpeningDate').value,entries});models.lnOpeningModal.hide();notify(r.message);dispatch();}catch(e){fail(e);}finally{btn.disabled=false;}});
 E('lnLoanForm').addEventListener('submit',async ev=>{ev.preventDefault();const btn=E('lnLoanSave');btn.disabled=true;try{const party=Number(E('lnLoanParty').value);const r=await call({operation:'add_loan',entry_date:AppRuntime.workingDate(),party_id:party,direction:E('lnLoanType').value,payment_method_id:E('lnLoanMethod').value,amount:E('lnLoanAmount').value,due_date:E('lnLoanDue').value,reference_no:E('lnLoanReference').value,request_token:E('lnRequestToken').value,notes:E('lnLoanNotes').value});notify(r.message);E('lnRequestToken').value=makeToken();E('lnLoanAmount').value='';E('lnLoanNotes').value='';E('lnLoanReference').value='';activeParty=party;await refreshLoanRows(party);dispatch();}catch(e){fail(e);}finally{btn.disabled=false;}});
 E('lnLoanParty').addEventListener('change',()=>{activeParty=Number(E('lnLoanParty').value||0);if(activeParty)refreshLoanRows(activeParty).catch(fail);else loanTable?.clear().draw();});
 E('lnInactiveConfirm').addEventListener('click',async()=>{const btn=E('lnInactiveConfirm');btn.disabled=true;try{const r=await call({operation:'delete_party',party_id:deactivateParty});models.lnInactiveModal.hide();notify(r.message);dispatch();}catch(e){fail(e);}finally{btn.disabled=false;}});
 E('lnLoanModal').addEventListener('shown.bs.modal',()=>{initLoanTable();if(activeParty)refreshLoanRows(activeParty).catch(fail);});
 E('lnLoanListTable').addEventListener('click',async ev=>{const b=ev.target.closest('[data-loan-reverse]');if(!b)return;if(!confirm('Reverse this loan entry? This affects the ledger balance.'))return;b.disabled=true;try{const r=await call({operation:'reverse_loan',entry_id:b.dataset.loanReverse});notify(r.message);await refreshLoanRows(activeParty);dispatch();}catch(e){fail(e);}finally{b.disabled=false;}});
});
window.LoanForms={setData,quick(){if(!permits(2))return;E('lnQuickRows').replaceChildren();for(let i=0;i<5;i++)rowNew();modal('lnQuickModal');},edit,opening,openLoan,deactivate,permissions:()=>perms,parties:()=>parties};
})(window,document);
</script>
