<?php /** Existing ERP Bootstrap modals for Credit Customer detail. */ ?>
<div class="modal fade" id="cdProfileModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="cdProfileForm">
<div class="modal-header"><h5 class="modal-title">Edit Credit Customer Details</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body"><div class="row row-cols-1 row-cols-md-2 g-3">
<div class="col"><label class="form-label">Customer Name *</label><input class="form-control" id="cdName" maxlength="150" required></div>
<div class="col"><label class="form-label">Mobile Number</label><input class="form-control" id="cdMobile" maxlength="20"></div>
<div class="col"><label class="form-label">Address</label><textarea class="form-control" id="cdAddress" rows="2" maxlength="500"></textarea></div>
<div class="col"><label class="form-label">Email</label><input class="form-control" id="cdEmail" type="email" maxlength="190"></div>
<div class="col"><label class="form-label">GST Number</label><input class="form-control" id="cdGstin" maxlength="15"></div>
<div class="col"><label class="form-label">PAN Number</label><input class="form-control" id="cdPan" maxlength="10"></div>
<div class="col"><label class="form-label">Aadhaar</label><input class="form-control" id="cdAadhaar" maxlength="12"></div>
<div class="col"><label class="form-label">Billing Cycle</label><select class="form-select" id="cdCycle"><option>Daily</option><option>Weekly</option><option>Fortnightly</option><option>Monthly</option><option>Quarterly</option></select></div>
<div class="col"><label class="form-label">Follow-up (Days)</label><input type="text" inputmode="numeric" data-validation="number" data-decimal-places="0" min="0" placeholder="0" class="form-control" id="cdDays"></div>
<div class="col"><label class="form-label">Authorised Person</label><input class="form-control" id="cdAuthName" maxlength="150"></div>
<div class="col"><label class="form-label">Authorised Designation</label><input class="form-control" id="cdAuthRole" maxlength="100"></div>
<div class="col"><label class="form-label">Authorised Mobile</label><input class="form-control" id="cdAuthMobile" maxlength="20"></div>
<div class="col"><label class="form-label">State</label><input class="form-control" id="cdState" maxlength="80"></div>
<div class="col"><label class="form-label">District</label><input class="form-control" id="cdDistrict" maxlength="100"></div>
<div class="col"><label class="form-label">Code Number</label><input class="form-control" id="cdCode" maxlength="50"></div>
<div class="col d-flex align-items-end"><label class="form-check"><input class="form-check-input" type="checkbox" id="cdPersonal"><span class="form-check-label">Mark as Personal</span></label></div>
</div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save</button></div>
</form></div></div>

<div class="modal fade" id="cdOpeningModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="cdOpeningForm">
<div class="modal-header"><h5 class="modal-title">Update Opening Balance</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body">
<div class="alert alert-info">Use the day before your first ledger period. For a ledger starting 01 Nov, enter 31 Oct.</div>
<div class="mb-3"><label class="form-label">Opening Date *</label><input id="cdOpenDate" type="date" class="form-control" required></div>
<div class="mb-3"><label class="form-label">Amount</label><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" placeholder="0" id="cdOpenAmount" class="form-control"></div>
<div class="mb-2"><label class="form-label">Type *</label><select id="cdOpenSide" class="form-select"><option value="1">Due (+)</option><option value="2">Excess (−)</option></select></div>
</div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Update</button></div>
</form></div></div>

<div class="modal fade" id="cdDiscountModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="cdDiscountForm">
<div class="modal-header"><h5 class="modal-title">Customer Discount Settings</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body"><div class="table-scroll"><table class="table app-table table-bordered"><thead><tr><th>Fuel / Product</th><th>Discount Value</th><th>Type</th></tr></thead><tbody id="cdDiscountRows"></tbody></table></div>
<div class="alert alert-info mb-0">Discount preferences are saved here. They are not yet applied automatically to existing fuel slips or posted rate calculations.</div>
</div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Save</button></div>
</form></div></div>

<div class="modal fade" id="cdBookModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="cdBookForm">
<div class="modal-header"><h5 class="modal-title">Issue Credit Slip Book</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body"><div class="row row-cols-1 row-cols-md-2 g-3">
<div class="col"><label class="form-label">Book Series Name *</label><input class="form-control" id="cdBookSeries" maxlength="25" required></div>
<div class="col"><label class="form-label">Book Number Start *</label><input type="text" inputmode="numeric" data-validation="number" data-decimal-places="0" min="0" placeholder="0" class="form-control" id="cdBookStart" required></div>
<div class="col"><label class="form-label">Book Number End *</label><input type="text" inputmode="numeric" data-validation="number" data-decimal-places="0" min="0" placeholder="0" class="form-control" id="cdBookEnd" required></div>
<div class="col"><label class="form-label">Vehicle Number</label><input class="form-control" id="cdBookVehicle" maxlength="30"></div>
<div class="col"><label class="form-label">Issue Date *</label><input class="form-control" type="date" id="cdBookDate" required></div>
</div></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Issue Slips</button></div>
</form></div></div>

<div class="modal fade" id="cdLimitModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="cdLimitForm">
<div class="modal-header"><h5 class="modal-title">Update Credit Limit</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body"><label class="form-label">Credit Limit (₹)</label><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" placeholder="0" id="cdLimit" class="form-control"></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Update</button></div>
</form></div></div>

<div class="modal fade" id="cdDepositModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="cdDepositForm">
<div class="modal-header"><h5 class="modal-title">Add Security Deposit</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body">
<div class="mb-3"><label class="form-label">Date *</label><input id="cdDepositDate" type="date" class="form-control" required></div>
<div class="mb-3"><label class="form-label">Mode *</label><select id="cdDepositMode" class="form-select" required><option value="">Select Payment Mode</option></select></div>
<div class="mb-3"><label class="form-label">Amount (₹) *</label><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" placeholder="0" id="cdDepositAmount" class="form-control" required></div>
<div class="mb-2"><label class="form-label">Ref No</label><input id="cdDepositRef" maxlength="100" class="form-control"></div>
<div class="alert alert-info mt-3 mb-0">Security deposits are recorded separately. They do not reduce customer outstanding or automatically post to the bank/cash ledger.</div>
</div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Save Deposit</button></div>
</form></div></div>

<div class="modal fade" id="cdServiceModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="cdServiceForm">
<div class="modal-header"><h5 class="modal-title">Service Charge Percentage</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body"><label class="form-label">Service Charge (%)</label><input type="text" inputmode="decimal" data-validation="number" data-decimal-places="2" min="0" max="100" placeholder="0" id="cdService" class="form-control"><div class="form-text">Configuration only; no charge is added to posted slips until billing integration is implemented.</div></div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
</form></div></div>

<div class="modal fade" id="cdVehicleModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="cdVehicleForm">
<div class="modal-header"><h5 class="modal-title">Add Customer Vehicle</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
<div class="modal-body">
<div class="mb-3"><label class="form-label">Vehicle Number *</label><input class="form-control" id="cdVehicleNo" maxlength="30" required></div>
<div class="mb-3"><label class="form-label">Driver / Beneficiary</label><input class="form-control" id="cdVehiclePerson" maxlength="150"></div>
<div class="mb-2"><label class="form-label">Contact Number</label><input class="form-control" id="cdVehicleMobile" maxlength="20"></div></div>
<div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save</button></div>
</form></div></div>
