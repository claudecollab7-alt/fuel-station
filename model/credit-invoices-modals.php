<?php /** Existing Bootstrap 5 / ERP classes only. JavaScript lives in credit-invoices.php. */ ?>
<div class="modal fade" id="ciPaymentModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><form id="ciPaymentForm" class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Collect Invoice Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><div class="row row-cols-1 row-cols-md-2 g-3">
 <div class="col"><label for="ciPaymentDate" class="form-label">Payment Date *</label><input type="date" class="form-control" id="ciPaymentDate" required></div>
 <div class="col"><label for="ciPaymentEmployee" class="form-label">Received By *</label><select class="form-select" id="ciPaymentEmployee" required></select></div>
 <div class="col"><label for="ciPaymentMethod" class="form-label">Payment Mode *</label><select class="form-select" id="ciPaymentMethod" required></select></div>
 <div class="col"><label for="ciPaymentAmount" class="form-label">Amount *</label><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" placeholder="0" class="form-control" id="ciPaymentAmount" required></div>
 <div class="col-12"><label for="ciPaymentReference" class="form-label">Transaction Reference</label><input class="form-control" id="ciPaymentReference" maxlength="100"></div>
 </div><div id="ciPaymentBalance" class="mt-3 fw-semibold"></div></div>
 <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Save Payment</button></div></form></div></div>
<div class="modal fade" id="ciAllocationModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><form id="ciAllocationForm" class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Allocate Existing Customer Receipt</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><label for="ciExistingReceipt" class="form-label">Unallocated Receipt *</label><select class="form-select" id="ciExistingReceipt" required></select>
 <label for="ciAllocateAmount" class="form-label mt-3">Allocation Amount *</label><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" placeholder="0" class="form-control" id="ciAllocateAmount" required>
 </div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Allocate</button></div></form></div></div>
<div class="modal fade" id="ciEditModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><form id="ciEditForm" class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Edit Invoice Details</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><label for="ciEditDue" class="form-label">Due Date *</label><input type="date" class="form-control" id="ciEditDue" required><label for="ciEditNotes" class="form-label mt-3">Notes</label><textarea class="form-control" id="ciEditNotes" maxlength="500" rows="3"></textarea></div>
 <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save Changes</button></div></form></div></div>
<div class="modal fade" id="ciCancelModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form id="ciCancelForm" class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Cancel Credit Invoice</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><label for="ciCancelReason" class="form-label">Cancellation Reason *</label><textarea id="ciCancelReason" class="form-control" required maxlength="255" rows="3"></textarea></div>
 <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Back</button><button class="btn btn-danger" type="submit">Cancel Invoice</button></div></form></div></div>
<div class="modal fade" id="ciOpeningModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><form id="ciOpeningForm" class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Generate Opening Balance Bill</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><div class="row row-cols-1 row-cols-md-2 g-3">
 <div class="col"><label for="ciOpeningCustomer" class="form-label">Customer with Due Opening Balance *</label><select id="ciOpeningCustomer" class="form-select" required></select></div>
 <div class="col"><label for="ciOpeningDate" class="form-label">Bill Date *</label><input id="ciOpeningDate" class="form-control" type="date" required></div>
 <div class="col-12"><label for="ciOpeningNote" class="form-label">Notes</label><textarea class="form-control" id="ciOpeningNote" rows="2" maxlength="500"></textarea></div>
 </div><div id="ciOpeningAmount" class="mt-3 fw-bold"></div></div>
 <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Generate Bill</button></div></form></div></div>
<div class="modal fade" id="ciCoverModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><form id="ciCoverForm" class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Generate Covering Letter</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><div class="row row-cols-1 row-cols-md-2 g-3">
 <div class="col"><label class="form-label" for="ciCoverFrom">Start Date *</label><input type="date" id="ciCoverFrom" class="form-control" required></div>
 <div class="col"><label class="form-label" for="ciCoverTo">End Date *</label><input type="date" id="ciCoverTo" class="form-control" required></div>
 <div class="col-12"><label for="ciCoverTitle" class="form-label">Covering Letter Title *</label><input id="ciCoverTitle" class="form-control" maxlength="190" value="Credit Invoices Covering Letter" required></div>
 <div class="col"><label for="ciCoverCustomer" class="form-label">Customer</label><select id="ciCoverCustomer" class="form-select"></select></div>
 <div class="col"><label for="ciCoverDate" class="form-label">Letter Date *</label><input type="date" id="ciCoverDate" class="form-control" required></div>
 </div></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save Covering Letter</button></div></form></div></div>
<div class="modal fade" id="ciEmailModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form id="ciEmailForm" class="modal-content">
 <div class="modal-header"><h5 class="modal-title">Email Invoice / Covering Letter</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><label class="form-label" for="ciEmailTo">Recipient Email *</label><input type="email" id="ciEmailTo" class="form-control" required>
 </div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success" type="submit">Send Email</button></div></form></div></div>
