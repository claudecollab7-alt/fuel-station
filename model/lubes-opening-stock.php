<?php
/** Reusable Bootstrap modals for opening stock report baselines; no iframe or additional JS file. */
declare(strict_types=1);
?>
<style>
/* Keep the form within Bootstrap's scrollable modal flex layout. */
#lubeOpeningModal .modal-content {
    min-height: 0;
    max-height: 100%;
    overflow: hidden;
}
#lubeOpeningModal .modal-header,
#lubeOpeningModal .modal-footer {
    flex: 0 0 auto;
}
#lubeOpeningModal #lubeOpeningForm {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 0;
    overflow: hidden;
    margin: 0;
}
#lubeOpeningModal #lubeOpeningForm > .modal-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto !important;
    overscroll-behavior-y: contain;
    -webkit-overflow-scrolling: touch;
}
</style>
<div class="modal fade" id="lubeOpeningWarning" tabindex="-1" aria-labelledby="lubeOpeningWarningTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h5 id="lubeOpeningWarningTitle" class="modal-title"><i data-lucide="alert-triangle"></i> Opening Stock Date</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
      <p>Set the opening stock on <strong>the day before</strong> the report start date.</p>
      <p>For example, a report starting on <strong>1 October 2026</strong> needs an opening figure dated <strong>30 September 2026</strong>.</p>
      <p class="small text-body-secondary mb-0">This creates a dated reporting baseline only. It does not change today's Godown or Bunk/Table stock. To change physical stock, use Opening Purchase or Physical Stock Inspection.</p>
    </div>
    <div class="modal-footer"><button type="button" id="lubeOpeningUnderstood" class="btn btn-primary">OK, I Understand</button></div>
  </div></div>
</div>

<div class="modal fade" id="lubeOpeningModal" tabindex="-1" aria-labelledby="lubeOpeningTitle" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><div><h5 class="modal-title" id="lubeOpeningTitle">Set Lubes Opening Stock</h5><p class="mb-0 small text-body-secondary">Record opening quantities for a dated stock report.</p></div>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <form id="lubeOpeningForm"><div class="modal-body">
      <div class="row row-cols-1 row-cols-md-2 g-3 mb-3">
        <div class="col"><label class="form-label" for="openingReportStart">Report Start Date</label><input id="openingReportStart" type="date" class="form-control" readonly></div>
        <div class="col"><label class="form-label" for="openingReportDate">Opening Stock Date (Previous Day)</label><input id="openingReportDate" type="date" class="form-control" readonly></div>
        <div class="col"><label class="form-label" for="openingLocation">Stock Location</label><select id="openingLocation" class="form-select" required><option value="2">Bunk / Table</option><option value="1">Godown</option></select></div>
        <div class="col"><label class="form-label" for="openingSearch">Search Product</label><input id="openingSearch" type="search" class="form-control" placeholder="Search lube name / SKU"></div>
      </div>
      <div id="openingError" class="alert alert-warning" hidden role="status"></div>
      <div class="table-scroll"><table class="table table-striped align-middle" id="openingTable"><thead><tr><th>SL No</th><th>Lube Name</th><th>Opening Stock</th></tr></thead><tbody></tbody></table></div>
      <p class="small text-body-secondary mt-2 mb-0">Blank quantities are not changed. Enter <strong>0</strong> to explicitly set a zero opening stock. Existing saved values for the selected day are displayed.</p>
    </div><div class="modal-footer">
      <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
      <button id="openingSave" class="btn btn-primary" type="submit"><i data-lucide="save"></i> Save Opening Stock</button>
    </div></form>
  </div></div>
</div>
