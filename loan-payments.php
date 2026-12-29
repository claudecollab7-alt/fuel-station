<?php
/** Fuel Station ERP | Loans > Loan Payment History, view/filter and controlled reversal. */
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'Loan Payment History';
$headStyles = [
 'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
 'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css',
];
$headScripts = [
 'https://code.jquery.com/jquery-3.7.1.min.js',
 'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
 'https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js',
 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js',
 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js',
 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js',
];
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="<?= web_h(app_theme_color()) ?>"><title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
<?php foreach ($headStyles as $src): ?><link rel="stylesheet" href="<?= web_h($src) ?>"><?php endforeach; ?>
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<?php foreach ($headScripts as $src): ?><script src="<?= web_h($src) ?>"></script><?php endforeach; ?></head>
<body><div class="app-shell"><?php require __DIR__ . '/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__ . '/include/topbar.php'; ?><section class="page-content">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script><script src="assets/js/global-select.js"></script><script src="assets/js/datatable.js?v=20261229e"></script>

<div class="page-head"><div><h1>Loan Payment History</h1></div><strong class="fs-5" id="lphTotal">₹0.00</strong></div>
<div class="card mb-3"><div class="card-body">
  <form id="lphFilters" class="row g-3 align-items-end">
    <div class="col-12 col-sm-6 col-lg-3"><label class="form-label" for="lphFrom">Start Date *</label><input id="lphFrom" class="form-control" type="date" required></div>
    <div class="col-12 col-sm-6 col-lg-3"><label class="form-label" for="lphTo">End Date *</label><input id="lphTo" class="form-control" type="date" required></div>
    <div class="col-12 col-md-6 col-lg-4"><label class="form-label" for="lphParty">Party Name</label><select id="lphParty" class="form-select"><option value="">All Parties</option></select></div>
    <div class="col-12 col-lg-2"><button type="submit" id="lphShow" class="btn btn-primary w-100"><i data-lucide="list-filter"></i> Show Report</button></div>
  </form>
</div></div>
<div id="lphError" class="alert alert-danger" role="alert" hidden></div>
<div class="card table-card"><div class="table-scroll"><table id="lphPaymentsTable" class="display data-table" style="width:100%"><thead><tr>
    <th>SL No</th><th>Date</th><th>Party Name</th><th>Loan No</th><th>Ref. No</th><th>Mode</th><th>Amount</th><th>Notes</th><th>Action</th>
  </tr></thead><tbody></tbody></table></div>
</div>
<?php require __DIR__ . '/model/loan-payments-modals.php'; ?>
<script>
(function (window, document) {
'use strict';
const $ = window.jQuery, el = id => document.getElementById(id);
const escaped = value => $('<span>').text(value == null ? '' : String(value)).html();
const cash = value => '₹' + Number(value || 0).toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2});
const displayDate = value => /^\d{4}-\d{2}-\d{2}$/.test(String(value || '')) ? value.substring(8, 10) + '-' + value.substring(5, 7) + '-' + value.substring(0, 4) : (value || '—');
const icons = () => window.lucide?.createIcons?.();
let table, payments = [], permissions = [], day = null, reverseModal = null;
const allowed = action => permissions.includes(Number(action));
function showError(error) {
    const message = error?.message || 'Unable to load loan payment history.';
    el('lphError').textContent = message;
    el('lphError').hidden = false;
    if (window.App?.showError) window.App.showError(error, 'Loan payment operation failed.');
}
function clearError() { el('lphError').hidden = true; el('lphError').textContent = ''; }
function toast(message) { window.showToast?.(message, {type:'success', duration:3}); }
function initTable() {
    table = AppDataTable.init('#lphPaymentsTable', {
        serverSide: false, appSearch: false, searching: false, autoWidth: false,
        order: [], pageLength: 25, lengthMenu: [[10, 25, 50, 100], [10, 25, 50, 100]],
        buttons: ['copyHtml5', 'csvHtml5', 'excelHtml5', 'pdfHtml5', 'print'].map((extend, i) => ({
            extend, text: ['Copy', 'CSV', 'Excel', 'PDF', 'Print'][i],
            title: 'Loan Payment History', exportOptions: {columns: [1, 2, 3, 4, 5, 6, 7]}
        })),
        columns: [
            {data: null, orderable: false, render: (_v, _t, _row, meta) => meta.row + meta.settings._iDisplayStart + 1},
            {data: 'entry_date', defaultContent: '—', render: (v, t) => t === 'display' ? displayDate(v) : v},
            {data: 'party_name', defaultContent: '—', render: (v, t, r) => t === 'display' ? '<a href="loan-ledger.php?ref=' + encodeURIComponent(r.party_ref || '') + '">' + escaped(v) + '</a>' : v},
            {data: 'loan_no', defaultContent: '—', render: (v, t) => t === 'display' ? escaped(v) : v},
            {data: 'reference_no', defaultContent: '—', render: (v, t) => t === 'display' ? (v ? escaped(v) : '—') : (v || '')},
            {data: 'method_name', defaultContent: '—', render: (v, t) => t === 'display' ? escaped(v || '—') : v},
            {data: 'amount', defaultContent: '0.00', className: 'text-end', render: (v, t) => t === 'display' ? cash(v) : Number(v || 0)},
            {data: 'notes', defaultContent: '—', render: (v, t) => t === 'display' ? (v ? escaped(v) : '—') : (v || '')},
            {data: null, orderable: false, searchable: false, render: (_v, type, row) => {
                if (type !== 'display') return '';
                if (!allowed(13) || !day) return '—';
                return '<button type="button" class="btn btn-outline-danger btn-sm" data-lph-reverse="' + Number(row.id) + '" title="Reverse payment" aria-label="Reverse payment"><i data-lucide="trash-2"></i></button>';
            }}
        ],
        language: {emptyTable: 'No loan payments found for the selected dates.'}
    });
    $('#lphPaymentsTable').on('draw.dt', icons);
}
async function load() {
    clearError();
    if (el('lphFrom').value > el('lphTo').value) throw new Error('Start Date cannot be after End Date.');
    const ref = el('lphParty').value;
    const query = new URLSearchParams({view:'list', from:el('lphFrom').value, to:el('lphTo').value});
    if (ref) query.set('ref', ref);
    const response = await App.api('api/loan-payments.php?' + query.toString());
    const data = response.data || {};
    const old = el('lphParty').value;
    const options = el('lphParty');
    options.replaceChildren(new Option('All Parties', ''));
    for (const p of data.parties || []) options.add(new Option(p.party_name, p.ref));
    // The API echoes the selected valid reference so the dropdown survives a refresh.
    if (!old) options.value = '';
    else if ([...options.options].some(x => x.value === old)) options.value = old;
    payments = Array.isArray(data.rows) ? data.rows : [];
    permissions = (data.allowed_actions || []).map(Number);
    day = data.business_date || null;
    table.clear().rows.add(payments).draw();
    AppDataTable.applyExportPermissions(table, permissions);
    el('lphTotal').textContent = cash(data.total_amount);
    icons();
}
function openReverse(id) {
    if (!allowed(13) || !day) return;
    const payment = payments.find(row => Number(row.id) === Number(id));
    if (!payment) return;
    el('lphReverseForm').reset();
    el('lphReverseId').value = payment.id;
    el('lphReverseParty').value = payment.party_name;
    el('lphReverseLoan').value = payment.loan_no;
    el('lphReverseAmount').value = cash(payment.amount);
    reverseModal.show();
}
function wire() {
    el('lphFilters').addEventListener('submit', event => { event.preventDefault(); load().catch(showError); });
    el('lphPaymentsTable').addEventListener('click', event => {
        const btn = event.target.closest('[data-lph-reverse]');
        if (btn) openReverse(btn.dataset.lphReverse);
    });
    el('lphReverseForm').addEventListener('submit', async event => {
        event.preventDefault();
        const button = el('lphConfirmReverse');
        button.disabled = true;
        try {
            const response = await App.api('api/loan-payments.php', {method:'POST', body:{
                operation:'reverse_payment', payment_id:el('lphReverseId').value, reason:el('lphReverseReason').value.trim()
            }});
            reverseModal.hide(); toast(response.message); await load();
        } catch (error) { showError(error); }
        finally { button.disabled = false; }
    });
}
document.addEventListener('DOMContentLoaded', async () => {
    if (!window.App || !window.AppDataTable?.ensureAvailable?.() || !window.bootstrap?.Modal) return;
    const now = new Date(AppRuntime.workingDate()+'T12:00:00');
    const iso = date => [date.getFullYear(), String(date.getMonth() + 1).padStart(2, '0'), String(date.getDate()).padStart(2, '0')].join('-');
    el('lphFrom').value = iso(new Date(now.getFullYear(), now.getMonth(), 1));
    el('lphTo').value = iso(now);
    initTable(); wire();
    reverseModal = bootstrap.Modal.getOrCreateInstance(el('lphReverseModal'), {backdrop:'static'});
    try { await load(); } catch (error) { showError(error); }
    icons();
});
})(window, document);
</script>
</section><?php require __DIR__ . '/include/footer.php'; ?></main></div></body></html>
