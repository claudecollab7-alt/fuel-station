<?php
/** Credit Slips modals: existing Bootstrap UI, included from credit-slips.php. */
declare(strict_types=1);
?>
<div class="modal fade" id="csCustomerModal" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Add Credit Customer</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <form id="csNewCustomerForm"><div class="modal-body"><table class="table app-table align-middle"><thead><tr><th>SL No</th><th>Customer Name</th></tr></thead><tbody><?php for($i=1;$i<=5;$i++): ?><tr><td><?= $i ?></td><td><input class="form-control cs-new-name" maxlength="150" placeholder="Customer Name" aria-label="Customer name <?= $i ?>" autocomplete="off"></td></tr><?php endfor; ?></tbody></table></div>
 <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
 <button type="submit" id="csCustomerSave" class="btn btn-primary"><i data-lucide="save"></i> Save</button></div></form>
 </div></div>
</div>
<div class="modal fade" id="csDetailModal" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Credit Slip Details</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><div class="table-responsive"><table class="table table-bordered table-sm align-middle"><tbody>
 <?php foreach([
  ['csDetailNo','Slip No'],['csDetailDate','Date'],['csDetailAccount','Credit Customer'],['csDetailBeneficiary','Beneficiary'],
  ['csDetailProduct','Product'],['csDetailGun','Gun / Cashier'],['csDetailQuantity','Quantity (Litres)'],
  ['csDetailRate','Rate / Litre'],['csDetailAmount','Amount'],['csDetailReceived','Cash Given'],
  ['csDetailVehicle','Vehicle No'],['csDetailDriver','Driver'],['csDetailStatus','Status']
 ] as $row): ?><tr><th><?= web_h($row[1]) ?></th><td id="<?= web_h($row[0]) ?>">—</td></tr><?php endforeach; ?>
 </tbody></table></div></div>
 <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button></div>
 </div></div>
</div>

<!-- Temporary Credit list: uses the existing Bootstrap modal and ERP table styling. -->
<div class="modal fade" id="csTempModal" tabindex="-1" aria-labelledby="csTempTitle" aria-hidden="true">
 <div class="modal-dialog modal-xl modal-dialog-scrollable">
  <div class="modal-content">
   <div class="modal-header d-flex align-items-center flex-wrap gap-2">
    <h5 class="modal-title me-auto" id="csTempTitle">Temporary Credit</h5>
    <button class="btn btn-success btn-sm" type="button" id="csTempNew" disabled title="Loading permissions"><i data-lucide="plus"></i> Add New Amount</button>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
   </div>
   <div class="modal-body">
    <div class="table-responsive"><table class="table app-table table-bordered align-middle" id="csTempTable">
     <thead><tr><th>SL No</th><th>Cashier</th><th>Date</th><th>Customer Name</th>
     <th class="text-end">Actual Amount</th><th class="text-end">Pending Amount</th>
     <th class="text-end">Received Amount</th><th>Payment Mode</th><th>Actions</th></tr></thead>
     <tbody id="csTempRows"><tr><td colspan="9" class="text-center text-muted">No temporary credits.</td></tr></tbody>
     <tfoot><tr><th colspan="4">Total</th><th id="csTempTotalActual" class="text-end">₹0.00</th>
      <th id="csTempTotalPending" class="text-end">₹0.00</th><th id="csTempTotalReceived" class="text-end">₹0.00</th>
      <th colspan="2"></th></tr></tfoot>
    </table></div>
    <div id="csTempAccessNotice" class="alert alert-warning mt-3 mb-0" role="status" hidden>
     <span id="csTempAccessText"></span>
     <a id="csTempDutyLink" class="btn btn-outline-warning btn-sm ms-2" href="cashiers-on-duty.php" hidden>Cashiers On Duty</a>
    </div>
    <div class="text-muted small mt-2" id="csTempNotice" hidden></div>
   </div>
  </div>
 </div>
</div>

<!-- Separate Add New Amount form: opened AFTER the Temporary Credit list has closed. -->
<div class="modal fade" id="csTempNewModal" tabindex="-1" aria-labelledby="csTempNewTitle" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
  <div class="modal-content">
   <div class="modal-header"><h5 class="modal-title" id="csTempNewTitle">Add New White Cash Amount</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
   <form id="csTempNewForm" autocomplete="off">
    <div class="modal-body">
     <div class="mb-3"><label for="csTempCustomer" class="form-label">Customer Name *</label>
      <input id="csTempCustomer" class="form-control" maxlength="150" required placeholder="Enter Customer Name"></div>
     <div class="mb-3"><label for="csTempAmount" class="form-label">Amount *</label>
      <input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" id="csTempAmount" class="form-control" required placeholder="0.00" aria-label="Temporary credit amount"></div>
     <div class="mb-3"><label for="csTempCashier" class="form-label">Cashier Name *</label>
      <select id="csTempCashier" class="form-select" required><option value="">Select Cashier</option></select></div>
     <div class="mb-3"><label for="csTempDate" class="form-label">Business Date</label>
      <input id="csTempDate" type="date" class="form-control" required readonly></div>
     <div class="mb-3"><label for="csTempReceived" class="form-label">Received Amount (Optional)</label>
      <input id="csTempReceived" class="form-control" inputmode="decimal" value="" placeholder="0" data-validation="number" step="0.01" min="0"></div>
     <div id="csTempInitialPayArea" hidden>
      <div class="mb-3"><label for="csTempMethod" class="form-label">Payment Mode *</label>
       <select id="csTempMethod" class="form-select"><option value="">Select Mode</option></select></div>
      <div class="mb-3"><label for="csTempReference" class="form-label">Reference No</label>
       <input id="csTempReference" class="form-control" maxlength="100"></div>
     </div>
     <div><label for="csTempNotes" class="form-label">Notes</label>
      <textarea id="csTempNotes" class="form-control" maxlength="255" rows="2"></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
     <button id="csTempSave" type="submit" class="btn btn-success"><i data-lucide="check"></i> Save Amount</button></div>
   </form>
  </div>
 </div>
</div>

<!-- Receive partial/remaining payment on an existing Temporary Credit. -->
<div class="modal fade" id="csTempPayModal" tabindex="-1" aria-labelledby="csTempPayTitle" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title" id="csTempPayTitle">Receive Temporary Credit Payment</h5>
   <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <form id="csTempPayForm" autocomplete="off"><div class="modal-body">
   <input type="hidden" id="csTempPayId">
   <div class="mb-3"><label class="form-label">Customer</label><div class="form-control" id="csTempPayCustomer">—</div></div>
   <div class="mb-3"><label class="form-label">Pending Amount</label><div class="form-control" id="csTempPayPending">₹0.00</div></div>
   <div class="mb-3"><label for="csTempPayAmount" class="form-label">Payment Amount *</label>
    <input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" placeholder="0" id="csTempPayAmount" class="form-control" required></div>
   <div class="mb-3"><label for="csTempPayCashier" class="form-label">Received By *</label>
    <select id="csTempPayCashier" class="form-select" required><option value="">Select Cashier</option></select></div>
   <div class="mb-3"><label for="csTempPayMethod" class="form-label">Payment Mode *</label>
    <select id="csTempPayMethod" class="form-select" required><option value="">Select Mode</option></select></div>
   <div><label for="csTempPayReference" class="form-label">Ref No</label>
    <input id="csTempPayReference" class="form-control" maxlength="100"></div>
  </div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
   <button type="submit" class="btn btn-success" id="csTempPaySave"><i data-lucide="hand-coins"></i> Save Payment</button></div>
  </form>
 </div></div>
</div>
