<?php /** Loans > Outstanding: repayment/edit modal forms; uses existing global Bootstrap styles. */ ?>
<div class="modal fade" id="olPaymentModal" tabindex="-1" aria-labelledby="olPaymentTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title" id="olPaymentTitle"><i data-lucide="hand-coins"></i> Loan Payment</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<form id="olPayForm"><input type="hidden" id="olPayId"><input type="hidden" id="olPayToken"><div class="modal-body"><div class="row g-3">
 <div class="col-12 col-md-6"><label class="form-label" for="olPayDate">Date *</label><input class="form-control" id="olPayDate" type="date" readonly required></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olPayParty">Party Name *</label><input class="form-control" id="olPayParty" type="text" readonly></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olPayNumber">Loan Number *</label><input class="form-control" id="olPayNumber" type="text" readonly></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olPayPending">Total Amount Pending *</label><input class="form-control" id="olPayPending" type="text" readonly></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olPayAmount">Amount Paid Now *</label><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" class="form-control" id="olPayAmount" placeholder="0.00" required></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olPayMode">Mode *</label><select class="form-select" id="olPayMode" required></select></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olPayReference">Ref No</label><input class="form-control" id="olPayReference" type="text" maxlength="100"></div>
 <div class="col-12"><label class="form-label" for="olPayNotes">Note</label><textarea class="form-control" id="olPayNotes" maxlength="500" rows="2"></textarea></div>
</div></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success" type="submit" id="olPaySave"><i data-lucide="check-circle"></i> Save Payment</button></div></form>
</div></div></div>
<div class="modal fade" id="olEditModal" tabindex="-1" aria-labelledby="olEditTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title" id="olEditTitle">Edit Loan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<form id="olEditForm"><input type="hidden" id="olEditId"><div class="modal-body"><div class="row g-3">
 <div class="col-12 col-md-6"><label class="form-label" for="olEditParty">Party Name</label><input class="form-control" id="olEditParty" type="text" readonly></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olEditNumber">Loan Number</label><input class="form-control" id="olEditNumber" type="text" readonly></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olEditPrincipal">Principal Amount</label><input class="form-control" id="olEditPrincipal" type="text" readonly></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olEditPaid">Already Paid</label><input class="form-control" id="olEditPaid" type="text" readonly></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olEditInterest">Interest Amount</label><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" placeholder="0" class="form-control" id="olEditInterest"></div>
 <div class="col-12 col-md-6"><label class="form-label" for="olEditDue">Due Date</label><input class="form-control" id="olEditDue" type="date"></div>
 <div class="col-12"><label class="form-label" for="olEditNotes">Notes</label><textarea class="form-control" id="olEditNotes" maxlength="500" rows="3"></textarea></div>
</div></div><div class="modal-footer"><button class="btn btn-outline-danger" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success" type="submit" id="olEditSave">Save Changes</button></div></form>
</div></div></div>
