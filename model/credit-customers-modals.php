<?php
/** Fuel Station ERP | My Credit Customers - form modals.
 * Matches existing model/*.php approach: markup only, Bootstrap and style.css only.
 */
declare(strict_types=1);
?>
<div class="modal fade" id="ccAddModal" tabindex="-1" aria-labelledby="ccAddLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="ccAddLabel"><i data-lucide="user-plus"></i> Add New Credit Customer Names</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <form id="ccAddForm"><div class="modal-body">
      <div class="table-responsive"><table class="table app-table table-hover align-middle mb-0">
        <thead class="table-light"><tr><th scope="col">SL No</th><th scope="col">Customer Name</th></tr></thead>
        <tbody><?php for ($i=1; $i<=5; $i++): ?><tr>
          <td><?= $i ?></td><td><input type="text" class="form-control cc-bulk-name" maxlength="150" placeholder="Enter Name" autocomplete="off" aria-label="Customer <?= $i ?>"></td>
        </tr><?php endfor; ?></tbody>
      </table></div>
    </div><div class="modal-footer">
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
      <button type="submit" class="btn btn-primary" id="ccAddSave"><i data-lucide="save"></i> Save Customers</button>
    </div></form>
  </div></div>
</div>

<div class="modal fade" id="ccPayModal" tabindex="-1" aria-labelledby="ccPayLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="ccPayLabel"><i data-lucide="hand-coins"></i> Collect Payment</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <form id="ccPayForm"><div class="modal-body">
      <div class="row row-cols-1 row-cols-md-2 g-3">
        <div class="col-12"><label for="ccPaySearch" class="form-label">Search Credit Customer</label>
          <input id="ccPaySearch" type="search" class="form-control" autocomplete="off" placeholder="Search by customer name"></div>
        <div class="col-12"><label for="ccPayCustomer" class="form-label">Select Credit Customer *</label>
          <select id="ccPayCustomer" class="form-select" required><option value="">Select Customer</option></select></div>
        <div class="col"><label for="ccPayDate" class="form-label">Date *</label><input id="ccPayDate" type="date" class="form-control" required></div>
        <div class="col"><label for="ccPayTime" class="form-label">Time *</label><input id="ccPayTime" type="time" class="form-control" required></div>
        <div class="col"><label for="ccPayMethod" class="form-label">Payment Mode *</label><select id="ccPayMethod" class="form-select" required><option value="">Select Mode</option></select></div>
        <div class="col-12" id="ccDenomWrap" hidden><details><summary class="fw-semibold">Currency denominations (optional)</summary><div id="ccDenomGrid" class="d-flex flex-wrap gap-2 py-2"></div><div class="small" id="ccDenomTotal"></div></details></div><div class="col"><label for="ccPayAmount" class="form-label">Amount *</label>
          <input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" id="ccPayAmount" class="form-control" placeholder="0.00" required></div>
        <div class="col"><label for="ccPayReference" class="form-label">Reference Number</label>
          <input id="ccPayReference" type="text" maxlength="100" class="form-control" autocomplete="off"></div>
        <div class="col"><label for="ccPayEmployee" class="form-label">Received By *</label>
          <select id="ccPayEmployee" class="form-select" required><option value="">Select Employee</option></select></div>
      </div>
    </div><div class="modal-footer">
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
      <button type="submit" id="ccPaySave" class="btn btn-success"><i data-lucide="save"></i> Save Payment</button>
    </div></form>
  </div></div>
</div>

<div class="modal fade" id="ccImportModal" tabindex="-1" aria-labelledby="ccImportLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="ccImportLabel"><i data-lucide="file-spreadsheet"></i> Import Credit Customers</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
      <div class="mb-3"><div class="form-label">Step 1 — Download Excel Template</div>
        <button type="button" id="ccDownloadTemplate" class="btn btn-info btn-sm"><i data-lucide="download"></i> Download Excel</button></div>
      <div class="mb-3"><label for="ccImportFile" class="form-label">Step 2 — Select Excel / CSV File</label>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <input id="ccImportFile" type="file" class="form-control" accept=".xlsx,.csv">
          <button type="button" id="ccPreviewImport" class="btn btn-primary btn-sm"><i data-lucide="upload"></i> Preview</button>
        </div></div>
      <div id="ccImportPreview" class="muted mb-3" role="status">No file imported yet.</div>
    </div><div class="modal-footer">
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
      <button type="button" id="ccSaveImport" class="btn btn-success" disabled><i data-lucide="save"></i> Save Imported Customers</button>
    </div>
  </div></div>
</div>

<div class="modal fade" id="ccEditModal" tabindex="-1" aria-labelledby="ccEditLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="ccEditLabel"><i data-lucide="square-pen"></i> Edit Credit Customer</h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <form id="ccEditForm"><div class="modal-body"><input type="hidden" id="ccEditId">
      <div class="row row-cols-1 row-cols-md-2 g-3">
        <div class="col-12"><label for="ccEditName" class="form-label">Customer Name *</label><input id="ccEditName" class="form-control" maxlength="150" required></div>
        <div class="col"><label for="ccEditMobile" class="form-label">Mobile</label><input id="ccEditMobile" class="form-control" maxlength="20" autocomplete="off"></div>
        <div class="col"><label for="ccEditType" class="form-label">Customer Type</label><select id="ccEditType" class="form-select"></select></div>
        <div class="col"><label for="ccEditCycle" class="form-label">Billing Cycle</label><select id="ccEditCycle" class="form-select"></select></div>
        <div class="col"><label for="ccEditLimit" class="form-label">Credit Limit (₹)</label><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" placeholder="0" id="ccEditLimit" class="form-control"></div>
        <div class="col"><label for="ccEditDays" class="form-label">Credit Days</label><input type="text" inputmode="numeric" data-validation="number" data-decimal-places="0" min="0" placeholder="0" id="ccEditDays" class="form-control"></div>
        <div class="col"><label for="ccEditStatus" class="form-label">Status</label><select id="ccEditStatus" class="form-select"><option value="1">Active</option><option value="0">Inactive</option></select></div>
      </div>
    </div><div class="modal-footer">
      <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
      <button type="submit" id="ccEditSave" class="btn btn-warning"><i data-lucide="save"></i> Save Changes</button>
    </div></form>
  </div></div>
</div>

<div class="modal fade" id="ccBalanceModal" tabindex="-1" aria-labelledby="ccBalanceLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 id="ccBalanceLabel" class="modal-title">Customer Balance</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body" id="ccBalanceBody"></div>
    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div>
  </div></div>
</div>

<div class="modal fade" id="ccDeletedModal" tabindex="-1" aria-labelledby="ccDeletedLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 id="ccDeletedLabel" class="modal-title">Deleted / Cancelled Credit Slips</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="table-responsive"><table class="table app-table table-hover align-middle">
      <thead class="table-light"><tr><th>Slip No</th><th>Date</th><th>Customer</th><th>Amount</th></tr></thead>
      <tbody id="ccDeletedRows"><tr><td colspan="4">Loading...</td></tr></tbody>
    </table></div>
    </div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div>
  </div></div>
</div>
