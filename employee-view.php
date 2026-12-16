<?php
/** Fuel Station ERP — Employee Profile (no additional CSS or database changes). */
require_once __DIR__ . '/include/web-config.php';
$employeeRef = trim((string) ($_GET['ref'] ?? ''));
$headStyles = [];
$headScripts = [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>">
    <title>Employee Profile · <?php echo web_h(app_name()); ?></title>
    <?php render_frontend_config_script(); ?>
    <script src="assets/js/runtime.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/include/sidebar.php'; ?>
    <main class="main-stage">
        <?php require __DIR__ . '/include/topbar.php'; ?>
        <section class="page-content">
            <script src="assets/js/toaster.js"></script>
            <script src="assets/js/app.js"></script>
            <script src="assets/js/theme.js"></script>
            <script src="assets/js/layout.js"></script>
            <script src="assets/js/global-select.js"></script>
            <script src="assets/js/validation.js"></script>
            <script src="assets/js/file-upload.js"></script>

            <div class="page-head">
                <div>
                    <h1>Employee Profile</h1>
                    <p>Staff information, employment details, salary and account overview.</p>
                </div>
                <div class="buttons d-flex flex-wrap align-items-center justify-content-end gap-2">
                    <a href="employee-list.php" class="btn btn-outline-secondary" id="employeeBack">
                        <i data-lucide="arrow-left"></i> Employee List
                    </a>
                    <a href="#" class="btn btn-outline-primary" id="employeeLedgerLink" hidden>
                        <i data-lucide="hand-coins"></i> Salary Ledger
                    </a>
                    <button type="button" class="btn btn-outline-primary" id="employeeEditButton" hidden>
                        <i data-lucide="pencil"></i> Edit Employee
                    </button>
                    <button type="button" class="btn btn-primary" id="employeeSalaryCalculatorButton" hidden>
                        <i data-lucide="calculator"></i> Salary Calculator
                    </button>
                </div>
            </div>

            <div id="employeeLoading" class="card">
                <div class="card-body d-flex align-items-center gap-2">
                    <i data-lucide="loader-circle"></i>
                    <span>Loading employee information...</span>
                </div>
            </div>

            <div id="employeeProfile" hidden>
                <!-- Profile identity: full width, without the large empty left panel. -->
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="kpi-icon blue flex-shrink-0" id="employeePhoto" aria-label="Employee photo">
                                    <i data-lucide="user-round"></i>
                                </span>
                                <div>
                                    <div class="muted mb-1">STAFF PROFILE</div>
                                    <h2 class="mb-1" id="profileEmployeeName">—</h2>
                                    <div class="d-flex flex-wrap gap-2 align-items-center">
                                        <span id="profileEmployeeCode" class="muted">—</span>
                                        <span id="employeeDesignation" class="badge primary">—</span>
                                    </div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span id="employeeState" class="dt-status active">—</span>
                                <span id="employeeLoginState" class="badge primary">—</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-xl-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h2><i data-lucide="contact" aria-hidden="true"></i> Personal Information</h2>
                                <p>Contact and identity details</p>
                            </div>
                            <div class="card-body">
                                <div class="row row-cols-1 row-cols-sm-2 g-3" id="employeePersonal"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-xl-6">
                        <div class="card h-100">
                            <div class="card-header">
                                <h2><i data-lucide="briefcase-business" aria-hidden="true"></i> Employment Details</h2>
                                <p>Designation and employment information</p>
                            </div>
                            <div class="card-body">
                                <div class="row row-cols-1 row-cols-sm-2 g-3" id="employeeEmployment"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-xl-6" id="employeeSalarySection" hidden>
                        <div class="card h-100">
                            <div class="card-header">
                                <h2><i data-lucide="wallet" aria-hidden="true"></i> Salary &amp; Benefits</h2>
                                <p>Configured employee compensation</p>
                            </div>
                            <div class="card-body">
                                <div class="row row-cols-1 row-cols-sm-2 g-3" id="employeeSalary"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-xl-6" id="employeeAccountSection">
                        <div class="card h-100">
                            <div class="card-header">
                                <h2><i data-lucide="shield-check" aria-hidden="true"></i> Login &amp; Account</h2>
                                <p>ERP access details</p>
                            </div>
                            <div class="card-body">
                                <div class="row row-cols-1 row-cols-sm-2 g-3" id="employeeAccount"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-12 col-xl-6" id="employeeMediaSection" hidden>
                        <div class="card h-100">
                            <div class="card-header">
                                <h2><i data-lucide="files" aria-hidden="true"></i> Documents</h2>
                                <p>Uploaded employee attachments</p>
                            </div>
                            <div class="card-body">
                                <div id="employeeMediaLinks" class="d-flex flex-wrap gap-2"></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-xl-6" id="employeeAuditSection">
                        <div class="card h-100">
                            <div class="card-header">
                                <h2><i data-lucide="history" aria-hidden="true"></i> Record Information</h2>
                                <p>Employee record timestamps</p>
                            </div>
                            <div class="card-body">
                                <div class="row row-cols-1 row-cols-sm-2 g-3" id="employeeAudit"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php require __DIR__ . '/model/employee-edit.php'; ?>
            <?php require __DIR__ . '/model/employee-salary-calculator.php'; ?>
        </section>
        <?php require __DIR__ . '/include/footer.php'; ?>
    </main>
</div>
<script>
(function () {
    'use strict';
    var reference = <?php echo json_encode($employeeRef, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var params = new URLSearchParams(window.location.search);
    var back = document.getElementById('employeeBack');
    var staff = params.get('staff');
    if (staff && /^(manager|supervisor|cashier|attender|other|auditor)$/.test(staff)) {
        back.href = 'employee-list.php?staff=' + encodeURIComponent(staff);
    }
    var staffTypes = {1:'Manager', 2:'Supervisor', 3:'Cashier', 4:'Attender', 5:'Other Staff', 6:'Auditor'};
    function get(id) { return document.getElementById(id); }
    function display(value) {
        if (value === null || value === undefined || String(value).trim() === '') return '—';
        return String(value);
    }
    function money(value) {
        var n = Number(value);
        if (!Number.isFinite(n)) n = 0;
        return '₹' + n.toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2});
    }
    function detail(container, label, value) {
        var col = document.createElement('div'); col.className = 'col';
        var field = document.createElement('div'); field.className = 'field mb-0';
        var heading = document.createElement('div'); heading.className = 'form-label'; heading.textContent = label;
        var text = document.createElement('div'); text.className = 'fw-semibold text-break'; text.textContent = display(value);
        field.appendChild(heading); field.appendChild(text); col.appendChild(field);
        get(container).appendChild(col);
    }
    function renderPhoto(files) {
        if (!Array.isArray(files)) return;
        for (var i = 0; i < files.length; i++) {
            var path = String(files[i].path || '');
            if (!/^uploads\/employees\/[a-f0-9]{32}\.(?:jpg|jpeg|png|webp|gif)$/i.test(path)) continue;
            var img = document.createElement('img');
            img.className = 'avatar w-100 h-100 object-fit-cover'; img.src = path; img.alt = 'Employee profile photograph';
            img.addEventListener('error', function () {
                var icon = document.createElement('i'); icon.setAttribute('data-lucide', 'user-round');
                get('employeePhoto').replaceChildren(icon);
                if (window.lucide) lucide.createIcons();
            }, {once:true});
            get('employeePhoto').replaceChildren(img);
            return;
        }
    }
    function renderDocuments(files) {
        if (!Array.isArray(files)) files = [];
        var links = get('employeeMediaLinks');
        files.forEach(function (file) {
            var path = String(file.path || '');
            if (!/^uploads\/employees\/[a-f0-9]{32}\.(?:jpg|jpeg|png|webp|gif|mp4|webm|mov)$/i.test(path)) return;
            var link = document.createElement('a');
            link.className = 'btn btn-sm btn-outline-secondary';
            link.href = path;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = display(file.name || 'View Attachment');
            links.appendChild(link);
        });
        get('employeeMediaSection').hidden = !links.children.length;
        if (links.children.length) get('employeeAuditSection').className = 'col-12 col-xl-6';
        else get('employeeAuditSection').className = 'col-12';
    }
    async function load() {
        if (!reference) {
            get('employeeLoading').textContent = 'No employee selected. Please return to Employee List.';
            return;
        }
        try {
            var response = await App.api('api/employees.php?detail_ref=' + encodeURIComponent(reference));
            var data = response.data || {};
            var e = data.employee || {};
            if (!e.ref) throw new Error('The selected employee record is unavailable.');

            var active = Number(e.status) === 1;
            var designation = staffTypes[Number(e.staff_type)] || 'Other Staff';
            get('profileEmployeeName').textContent = display(e.name);
            get('profileEmployeeCode').textContent = display(e.employee_code);
            get('employeeDesignation').textContent = designation;
            get('employeeState').textContent = active ? 'Active' : 'Inactive';
            get('employeeState').className = 'dt-status ' + (active ? 'active' : 'inactive');
            get('employeeLoginState').textContent = e.user_id ? 'ERP Login Linked' : 'No Login Account';
            renderPhoto(e.media_files);

            detail('employeePersonal', 'Full Name', e.name);
            detail('employeePersonal', 'Mobile Number', e.mobile);
            detail('employeePersonal', 'Email Address', e.email);
            if (data.can_view_private) {
                detail('employeePersonal', 'PAN Number', e.pan);
                detail('employeePersonal', 'Aadhaar Number', e.aadhaar);
            }

            detail('employeeEmployment', 'Employee Code', e.employee_code);
            detail('employeeEmployment', 'Designation', designation);
            detail('employeeEmployment', 'Joining Date', e.joining_date);
            detail('employeeEmployment', 'Employment Status', active ? 'Active' : 'Inactive');

            if (data.can_view_private) {
                get('employeeSalarySection').hidden = false;
                var salaryType = Number(e.salary_type) === 2 ? 'Per Shift' : 'Fixed Monthly';
                detail('employeeSalary', 'Salary Type', salaryType);
                detail('employeeSalary', Number(e.salary_type) === 2 ? 'Salary Per Shift' : 'Fixed Monthly Salary', money(e.salary_amount));
                detail('employeeSalary', 'Incentive Status', Number(e.incentive_status) === 1 ? 'Enabled' : 'Disabled');
                detail('employeeSalary', 'Bata Per Duty', money(e.bata_per_duty));
                renderDocuments(e.media_files);
            } else {
                get('employeeAccountSection').className = 'col-12';
            }

            detail('employeeAccount', 'Login Username', e.username);
            detail('employeeAccount', 'Login Role', e.role_name);
            detail('employeeAccount', 'Account Status', e.user_id ? (Number(e.account_status) === 1 ? 'Active' : 'Disabled') : 'No login account');

            detail('employeeAudit', 'Created At', e.created_at);
            detail('employeeAudit', 'Last Updated', e.updated_at);

            if (data.can_view_salary_ledger) {
                var ledger = get('employeeLedgerLink');
                ledger.href = 'salary-ledger.php?employee_ref=' + encodeURIComponent(reference);
                ledger.hidden = false;
            }
            get('employeeEditButton').hidden = !data.can_edit_employee;
            get('employeeSalaryCalculatorButton').hidden = !data.can_calculate_salary;
            get('employeeLoading').hidden = true;
            get('employeeProfile').hidden = false;
        } catch (error) {
            get('employeeLoading').textContent = 'Unable to load employee details. Return to Employee List and try again.';
            if (window.App && App.showError) App.showError(error, 'Unable to load employee details.');
        }
        if (window.lucide) window.lucide.createIcons();
    }
    load();
    document.addEventListener('DOMContentLoaded', function () {
        if (window.lucide) window.lucide.createIcons();
    });
})();
</script>
<script>
(function () {
    "use strict";
    var ref = <?php echo json_encode($employeeRef, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    var editButton = document.getElementById('employeeEditButton');
    var calculatorButton = document.getElementById('employeeSalaryCalculatorButton');
    var modalElement = document.getElementById('employeeEditModal');
    var calcElement = document.getElementById('employeeSalaryCalculatorModal');
    var calcForm = document.getElementById('employeeSalaryCalculatorForm');
    var preview = null;
    var asMoney = function(v) { return '₹'+Number(v || 0).toLocaleString('en-IN', {minimumFractionDigits:2, maximumFractionDigits:2}); };
    var num = function(id) {
        var v = Number(document.getElementById(id).value);
        return Number.isFinite(v) && v >= 0 && v <= 999999999 ? v : 0;
    };
    function numberValue(id, value) { document.getElementById(id).value = Number(value || 0).toFixed(2); }
    function recalculate() {
        if (!preview) return;
        var adjustment = document.getElementById('calculatorAdjustmentType').value;
        var amount = num('calculatorAdjustmentAmount');
        var deduction = num('calculatorDeduction');
        var incentive = preview.employee.incentive_status === 1 ? num('calculatorIncentive') : 0;
        var gross = Number(preview.salary_earned) + Number(preview.bata_earned) + incentive;
        gross += adjustment === 'excess' ? amount : adjustment === 'shortage' ? -amount : 0;
        var available = Math.max(0, gross - deduction);
        var adjust = document.getElementById('calculatorAdjustAdvance').checked
            ? Math.min(available, Number(preview.advance_due)) : 0;
        var net = Math.max(0, available - adjust);
        document.getElementById('calculatorAdvanceAdjusted').textContent = asMoney(adjust);
        document.getElementById('calculatorNetSalary').textContent = asMoney(net);
        var hint = [];
        if (preview.attendance.not_marked > 0) hint.push(preview.attendance.not_marked + ' day(s) are not marked in Attendance; they were not counted as paid.');
        if (preview.advance_excess_credit > 0) hint.push('Advance ledger contains excess credit of ' + asMoney(preview.advance_excess_credit) + ', not automatically added to salary.');
        if (deduction > gross) hint.push('Deductions exceed calculated earnings; payable is capped at zero.');
        if (preview.advance_due > adjust && document.getElementById('calculatorAdjustAdvance').checked) hint.push('Remaining advance due after hypothetical deduction: ' + asMoney(preview.advance_due - adjust) + '.');
        hint.push('Fixed monthly pay is prorated by calendar days marked present. Half Day counts as 0.5. Weekly offs/paid leave are not configured.');
        document.getElementById('calculatorAttendanceHint').textContent = hint.join(' ');
    }
    async function loadCalculation() {
        if (!ref) return;
        var from = document.getElementById('calculatorFrom').value;
        var to = document.getElementById('calculatorTo').value;
        if (!from || !to || from > to) {
            App.showError({message:'Select a valid start and end date.'},'Invalid calculation period.');
            return;
        }
        var submit = document.getElementById('calculatorLoadButton');
        submit.disabled = true;
        try {
            var url = 'api/employee-salary-calculator.php?employee_ref=' + encodeURIComponent(ref)
                + '&from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to);
            var result = await App.api(url);
            preview = result.data || null;
            if (!preview || !preview.employee) throw new Error('Salary data is unavailable.');
            document.getElementById('calculatorEmployeeName').textContent = preview.employee.name + ' · '
                + (preview.employee.salary_type === 2 ? 'Per Shift' : 'Fixed Monthly');
            document.getElementById('calculatorPresentDays').value = String(preview.attendance.present_equivalent);
            numberValue('calculatorBaseSalary', preview.salary_earned);
            numberValue('calculatorBata', preview.bata_earned);
            numberValue('calculatorAdvance', preview.advance_due);
            var incentiveInput = document.getElementById('calculatorIncentive');
            incentiveInput.disabled = preview.employee.incentive_status !== 1;
            if (incentiveInput.disabled) incentiveInput.value = '';
            recalculate();
        } catch(error) {
            preview = null;
            if (window.App && App.showError) App.showError(error,'Unable to calculate employee salary.');
        } finally { submit.disabled = false; }
    }
    editButton.addEventListener('click', async function () {
        if (!ref || !window.bootstrap || !window.EmployeeFormEditor) {
            App.showError({message:'Employee editor is unavailable.'},'Cannot open employee editor.');
            return;
        }
        var modal = bootstrap.Modal.getOrCreateInstance(modalElement,{backdrop:'static',keyboard:true});
        modal.show();
        var ready = await EmployeeFormEditor.open(ref);
        if (!ready) modal.hide();
        if (window.lucide) window.lucide.createIcons();
    });
    window.addEventListener('employee:saved',function(){
        // Reload the profile so its information is read again under current permissions.
        window.location.reload();
    });
    calculatorButton.addEventListener('click', function () {
        if (!ref || !window.bootstrap || !bootstrap.Modal) return;
        calcForm.reset();
        preview = null;
        var today = new Date();
        // Local date rather than UTC date to avoid shifting the default day.
        var toDate = [today.getFullYear(),String(today.getMonth()+1).padStart(2,'0'),String(today.getDate()).padStart(2,'0')].join('-');
        document.getElementById('calculatorFrom').value = toDate.slice(0,8)+'01';
        document.getElementById('calculatorTo').value = toDate;
        document.getElementById('calculatorNetSalary').textContent='₹0.00';
        document.getElementById('calculatorAdvanceAdjusted').textContent='₹0.00';
        document.getElementById('calculatorAttendanceHint').textContent='';
        bootstrap.Modal.getOrCreateInstance(calcElement,{backdrop:'static',keyboard:true}).show();
        loadCalculation();
        if (window.lucide) window.lucide.createIcons();
    });
    calcForm.addEventListener('submit',function(event){ event.preventDefault(); loadCalculation(); });
    ['calculatorIncentive','calculatorAdjustmentType','calculatorAdjustmentAmount','calculatorDeduction','calculatorAdjustAdvance']
        .forEach(function(id){document.getElementById(id).addEventListener('input',recalculate);
                              document.getElementById(id).addEventListener('change',recalculate);});
    ['calculatorFrom','calculatorTo'].forEach(function(id){ document.getElementById(id).addEventListener('change',function(){ preview=null; document.getElementById('calculatorAttendanceHint').textContent='Press Calculate to update for this date range.'; }); });
})();
</script>
</body>
</html>
    