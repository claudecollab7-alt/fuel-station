<?php
/** Fuel Station ERP | Loyalty Program > Winners */
declare(strict_types=1);
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'Winners';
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
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
    <?php render_frontend_config_script(); ?>
    <script src="assets/js/runtime.js"></script>
    <?php foreach ($headStyles as $src): ?><link rel="stylesheet" href="<?= web_h($src) ?>"><?php endforeach; ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
    <?php foreach ($headScripts as $src): ?><script src="<?= web_h($src) ?>"></script><?php endforeach; ?>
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
            <script src="assets/js/datatable.js?v=20261229b"></script>

            <div id="lwMessage" class="alert alert-danger mb-3" role="alert" hidden></div>

            <div class="row justify-content-center mb-3">
                <div class="col-12 col-xl-9">
                    <div class="card">
                        <div class="card-body p-3 p-md-4">
                            <h1 class="fs-4 fw-semibold text-center mb-4">Lucky Draw Results</h1>
                            <form id="lwFilter" class="row g-3 align-items-end">
                                <div class="col-12 col-md-4">
                                    <label for="lwFrom" class="form-label fw-semibold">Start Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="lwFrom" name="from" required>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label for="lwTo" class="form-label fw-semibold">End Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="lwTo" name="to" required>
                                </div>
                                <div class="col-12 col-md-4">
                                    <button type="submit" id="lwSort" class="btn btn-success w-100">Sort</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div id="lwResults" class="card table-card" hidden>
                <div class="card-header d-flex justify-content-between align-items-center gap-2">
                    <h2>Lucky Draw Results</h2>
                    <span id="lwCount" class="muted"></span>
                </div>
                <div class="card-body">
                    <div class="table-scroll">
                        <table id="lwTable" class="display data-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>SL No</th>
                                    <th>Draw Date &amp; Time</th>
                                    <th>Draw No</th>
                                    <th>Winner</th>
                                    <th>Mobile</th>
                                    <th>Reward Points</th>
                                    <th>Prize</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <script>
            (function () {
                'use strict';
                const byId = id => document.getElementById(id);
                const safe = value => App.escapeHtml(String(value ?? ''));
                let table = null;
                const exports = ['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map((extend, index) => ({
                    extend: extend,
                    text: ['Copy','CSV','Excel','PDF','Print'][index],
                    title: 'Loyalty Lucky Draw Results',
                    exportOptions: { columns: [1,2,3,4,5,6,7] }
                }));
                function showError(error) {
                    const box = byId('lwMessage');
                    box.textContent = error?.message || String(error);
                    box.hidden = false;
                }
                function setupTable() {
                    if (table) return;
                    table = AppDataTable.init('#lwTable', {
                        appSearch: false,
                        serverSide: false,
                        searching: true,
                        pageLength: 25,
                        lengthMenu: [[10,25,50,100],[10,25,50,100]],
                        order: [],
                        buttons: exports,
                        columns: [
                            {data: null, orderable: false, searchable: false,
                                render: (_value, _type, _row, meta) => meta.row + meta.settings._iDisplayStart + 1},
                            {data: 'drawn_at', defaultContent: ''},
                            {data: 'draw_code', defaultContent: '', render: (value, type) => type === 'display' ? safe(value) : (value ?? '')},
                            {data: 'customer_name', defaultContent: '', render: (value, type) => type === 'display' ? safe(value) : (value ?? '')},
                            {data: 'mobile', defaultContent: '', render: (value, type) => type === 'display' ? safe(value) : (value ?? '')},
                            {data: 'points_at_draw', className: 'text-end', defaultContent: 0},
                            {data: 'prize_name', defaultContent: '', render: (value, type) => type === 'display' ? safe(value || '—') : (value ?? '')},
                            {data: 'status', render: (value, type) => type === 'display'
                                ? (Number(value) === 1 ? '<span class="badge bg-success">Winner</span>' : '<span class="badge bg-secondary">Voided</span>')
                                : (Number(value) === 1 ? 'Winner' : 'Voided')}
                        ],
                        language: {emptyTable: 'No lucky draw results found for the selected dates.'}
                    });
                    if (!table) throw new Error('Could not initialize the results table.');
                }
                document.addEventListener('DOMContentLoaded', () => {
                    if (!window.App || !window.AppDataTable?.ensureAvailable?.()) {
                        showError(new Error('The ERP table library could not be loaded.'));
                        return;
                    }
                    byId('lwFilter').addEventListener('submit', async event => {
                        event.preventDefault();
                        const from = byId('lwFrom').value;
                        const to = byId('lwTo').value;
                        if (!from || !to || from > to) {
                            showError(new Error('Choose a valid Start Date and End Date.'));
                            return;
                        }
                        byId('lwMessage').hidden = true;
                        const button = byId('lwSort');
                        button.disabled = true;
                        try {
                            const response = await App.api('api/loyalty-winners.php?view=list&from='
                                + encodeURIComponent(from) + '&to=' + encodeURIComponent(to));
                            const data = response.data || {};
                            byId('lwResults').hidden = false;
                            setupTable();
                            table.clear().rows.add(data.rows || []).draw();
                            AppDataTable.applyExportPermissions(table, data.allowed_actions || []);
                            byId('lwCount').textContent = String(data.total ?? 0) + ' results';
                            table.columns.adjust();
                            window.lucide?.createIcons?.();
                        } catch (error) {
                            showError(error);
                        } finally {
                            button.disabled = false;
                        }
                    });
                    window.lucide?.createIcons?.();
                });
            })();
            </script>
        </section>
        <?php require __DIR__ . '/include/footer.php'; ?>
    </main>
</div>
</body>
</html>
