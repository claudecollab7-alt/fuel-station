<?php /** Cash opening-balance templates only. No strict_types, CSS, or embedded scripts. */ ?>
<div class="modal fade" id="ocbWarningModal" tabindex="-1" aria-labelledby="ocbWarningTitle"
     aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="ocbWarningTitle"><i data-lucide="alert-triangle"></i> Warning</h5>
      </div>
      <div class="modal-body text-center py-4">
        <p class="fs-5 fw-semibold">Set Opening Balance One Day Before</p>
        <p>For example, if you need a cash opening balance of <strong>₹25,000</strong> effective on
           <strong>1 January</strong>, select <strong>31 December</strong> of the previous year.</p>
        <p class="small muted mb-0">This is cash already on hand, not a new receipt or sale.</p>
      </div>
      <div class="modal-footer justify-content-center">
        <button type="button" class="btn btn-primary" id="ocbWarningOk" data-bs-dismiss="modal">OK, I Understand</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="ocbEditModal" tabindex="-1" aria-labelledby="ocbEditTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="ocbEditTitle"><i data-lucide="wallet"></i> Update Opening Balance</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="ocbForm" autocomplete="off">
          <div class="row g-3 align-items-center">
            <div class="col-md-5"><label for="ocbDate" class="form-label fw-semibold">Select Date <span class="text-danger">*</span></label></div>
            <div class="col-md-7"><input id="ocbDate" name="date" type="date" class="form-control" required></div>
            <div class="col-md-5"><label for="ocbAmount" class="form-label fw-semibold">Opening Amount (₹) <span class="text-danger">*</span></label></div>
            <div class="col-md-7"><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" id="ocbAmount" name="amount" class="form-control"
                    maxlength="19" placeholder="Enter cash amount" required aria-describedby="ocbAmountNote"></div>
          </div>
          <p id="ocbAmountNote" class="small muted mt-3 mb-0">Enter the cash physically available at the end of the selected day. Use 0 if there is no opening cash.</p>
          <div class="alert alert-danger mt-3" id="ocbModalError" role="alert" hidden></div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" form="ocbForm" class="btn btn-success" id="ocbSave" disabled>
          <i data-lucide="save"></i> Update
        </button>
      </div>
    </div>
  </div>
</div>
