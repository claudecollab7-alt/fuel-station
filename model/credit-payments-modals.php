<?php
/** Fuel Station ERP: Credit Payment Collections popups; standard Bootstrap modals. */
declare(strict_types=1);
?>
<div class="modal fade" id="cpConfirmModal" tabindex="-1" aria-labelledby="cpConfirmTitle" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
  <div class="modal-header"><h2 class="modal-title fs-5" id="cpConfirmTitle">Confirm Payment Collection</h2>
   <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body">
   <div class="d-flex align-items-center justify-content-between mb-2"><span>Payment Rows</span><strong id="cpConfirmCount">0</strong></div>
   <div class="d-flex align-items-center justify-content-between"><span>Total Amount</span><strong id="cpConfirmTotal">₹0.00</strong></div>
  </div>
  <div class="modal-footer"><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
   <button class="btn btn-success" type="button" id="cpConfirmSave"><i data-lucide="check"></i> Confirm &amp; Save</button></div>
 </div></div>
</div>
<div class="modal fade" id="cpReceiptModal" tabindex="-1" aria-labelledby="cpReceiptTitle" aria-hidden="true">
 <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg"><div class="modal-content">
  <div class="modal-header"><h2 class="modal-title fs-5" id="cpReceiptTitle">Payment Receipt Details</h2>
   <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body">
   <div class="row row-cols-1 row-cols-sm-2 g-3 mb-3">
     <div class="col"><span class="text-muted">Receipt No</span><div class="fw-semibold" id="cpReceiptNumber">—</div></div>
     <div class="col"><span class="text-muted">Credit Customer</span><div class="fw-semibold" id="cpReceiptCustomer">—</div></div>
     <div class="col"><span class="text-muted">Date &amp; Time</span><div class="fw-semibold" id="cpReceiptDate">—</div></div>
     <div class="col"><span class="text-muted">Received By</span><div class="fw-semibold" id="cpReceiptEmployee">—</div></div>
     <div class="col"><span class="text-muted">Amount</span><div class="fw-semibold" id="cpReceiptAmount">₹0.00</div></div>
     <div class="col"><span class="text-muted">Status</span><div class="fw-semibold" id="cpReceiptStatus">—</div></div>
   </div>
   <div class="table-scroll"><table class="table app-table table-bordered mb-0"><thead><tr><th>Payment Mode</th><th>Reference No</th><th>Amount</th></tr></thead>
    <tbody id="cpReceiptModes"></tbody></table></div>
  </div>
  <div class="modal-footer flex-wrap gap-2"><input id="cpReverseReason" class="form-control" style="max-width:320px" maxlength="255" placeholder="Reason for reversing (min 5 characters)" hidden><button class="btn btn-success" type="button" id="cpClearBtn" hidden>Mark Cleared</button><button class="btn btn-warning" type="button" id="cpBounceBtn" hidden>Mark Bounced</button><button class="btn btn-outline-danger" type="button" id="cpReverseBtn" hidden>Reverse Payment</button><button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button></div>
 </div></div>
</div>
