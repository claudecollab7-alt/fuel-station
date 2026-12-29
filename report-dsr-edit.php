<?php

declare(strict_types=1);
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'DSR Edit Report';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
    <?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
    <style>
        .ccr-heading {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .ccr-heading img {
            width: 48px;
            height: 48px;
            object-fit: contain
        }

        .ccr-heading h1 {
            font-size: 24px;
            margin: 0
        }

        .ccr-filter {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
            align-items: end
        }

        .ccr-filter .field {
            min-width: 0
        }

        .ccr-filter input,
        .ccr-filter select {
            width: 100%
        }

        .ccr-kpis {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px
        }

        .ccr-amount {
            text-align: right;
            white-space: nowrap
        }

        .ccr-table th {
            white-space: nowrap
        }

        .ccr-note {
            font-size: 12px;
            color: var(--ui-muted, #64748b)
        }

        @media(max-width:1200px) {

            .ccr-filter,
            .ccr-kpis {
                grid-template-columns: repeat(2, minmax(0, 1fr))
            }
        }

        @media(max-width:575px) {

            .ccr-filter,
            .ccr-kpis {
                grid-template-columns: 1fr
            }
        }

        .ccr .kpi-icon.ccr-blue {
            background: linear-gradient(135deg, #60a5fa, #2563eb) !important;
            color: #fff !important
        }

        .ccr .kpi-icon.ccr-purple {
            background: linear-gradient(135deg, #a78bfa, #7c3aed) !important;
            color: #fff !important
        }

        .ccr .kpi-icon.ccr-orange {
            background: linear-gradient(135deg, #fbbf24, #d97706) !important;
            color: #fff !important
        }

        .ccr-filter {
            grid-template-columns: repeat(3, minmax(0, 1fr))
        }

        .kpi-icon img {
            width: 30px;
            height: 30px;
            object-fit: contain
        }

        @media(max-width:1300px) {
            .ccr-filter {
                grid-template-columns: repeat(3, minmax(0, 1fr))
            }
        }

        @media(max-width:650px) {
            .ccr-filter {
                grid-template-columns: 1fr
            }
        }

        .filter-webp {
            width: 20px;
            height: 20px;
            object-fit: contain;
            margin-right: 6px;
            vertical-align: middle
        }
    </style>
</head>

<body>
    <div class="app-shell"><?php require __DIR__ . '/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__ . '/include/topbar.php'; ?>
            <section class="page-content ccr">
                <script src="assets/js/toaster.js"></script>
                <script src="assets/js/app.js"></script>
                <script src="assets/js/theme.js"></script>
                <script src="assets/js/layout.js"></script>
                <script src="assets/js/datatable.js?v=20261229d"></script>
                <script src="assets/js/global-select.js"></script>
                <div class="card mb-3">
                    <div class="card-body">
                        <div class="ccr-heading"><img src="assets/img/menu/report-dsr-edit.webp" alt="">
                            <h1>DSR Edit Report</h1>
                        </div>
                    </div>
                </div>
                <div id="ccrError" class="alert alert-danger" role="alert" hidden></div>
                <div id="ccrContent" hidden>
                    <div class="ccr-kpis mb-3">
                        <div class="card kpi-card">
                            <div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon green"><img src="assets/img/common/document.webp" alt=""></span>
                                <div>
                                    <div class="kpi-label">Total Edits</div>
                                    <div class="kpi-value" id="edits">—</div>
                                </div>
                            </div>
                        </div>
                        <div class="card kpi-card">
                            <div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon ccr-blue"><img src="assets/img/common/calendar.webp" alt=""></span>
                                <div>
                                    <div class="kpi-label">DSR Days Edited</div>
                                    <div class="kpi-value" id="days">—</div>
                                </div>
                            </div>
                        </div>
                        <div class="card kpi-card">
                            <div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon ccr-purple"><img src="assets/img/common/customer-group.webp" alt=""></span>
                                <div>
                                    <div class="kpi-label">Edited By Users</div>
                                    <div class="kpi-value" id="users">—</div>
                                </div>
                            </div>
                        </div>
                        <div class="card kpi-card">
                            <div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon ccr-orange"><img src="assets/img/common/calendar.webp" alt=""></span>
                                <div>
                                    <div class="kpi-label">Last Edited Date</div>
                                    <div class="kpi-value" id="last">—</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card mb-3">
                        <div class="card-body">
                            <form id="filters" class="ccr-filter">
                                <div class="field mb-0"><label for="search" class="form-label"><img class="filter-webp" src="assets/img/common/search.webp" alt="">Search</label><input id="search" type="search" class="form-control" placeholder="Search..."></div>
                                <div class="field mb-0"><label for="from" class="form-label"><img class="filter-webp" src="assets/img/common/calendar.webp" alt="">Start Date</label><input id="from" type="date" class="form-control"></div>
                                <div class="field mb-0"><label for="to" class="form-label"><img class="filter-webp" src="assets/img/common/calendar.webp" alt="">End Date</label><input id="to" type="date" class="form-control"></div>
                            </form>
                        </div>
                    </div>
                    <div class="card table-card">
                        <div class="card-header">
                            <h2>DSR Edit Details</h2>
                        </div>
                        <div class="table-scroll">
                            <table id="ccrTable" class="display data-table" style="width:100%">
                                <thead>
                                    <tr>
                                        <th>SL No</th>
                                        <th>DSR Date</th>
                                        <th>Edited Date</th>
                                        <th>Name</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section><?php require __DIR__ . '/include/footer.php'; ?>
        </main>
    </div>
    <script>
        (() => {
            'use strict';
            const $ = id => document.getElementById(id),
                API = 'api/report-dsr-edit.php';
            let table, allowed = [],
                loaded = false,
                seq = 0;
            const fmt = (v, n = 2) => Number(v).toLocaleString('en-IN', {
                minimumFractionDigits: n,
                maximumFractionDigits: n
            });
            const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#39;'
            } [c]));

            function totals() {
                const rows = table.rows({
                    search: 'applied'
                }).data().toArray();
                const last = rows.map(r => r.edited).sort().pop();
                for (const [id, v] of Object.entries({
                        edits: rows.length,
                        days: new Set(rows.map(r => r.dsr)).size,
                        users: new Set(rows.map(r => r.user_id)).size,
                        last: last ? dateDisplay(last.slice(0, 10)) : '—'
                    })) $(id).textContent = loaded ? v : '—';
                AppDataTable.applyExportPermissions(table, loaded ? allowed : []);
            }

            function dateDisplay(v) {
                return v.slice(0, 10).split('-').reverse().join('-');
            }

            function dateTime(v) {
                const h = Number(v.slice(11, 13));
                return dateDisplay(v) + ' ' + String(h % 12 || 12).padStart(2, '0') + v.slice(13, 16) + (h >= 12 ? ' PM' : ' AM');
            }

            function error(e) {
                $('ccrError').hidden = false;
                $('ccrError').textContent = e.message || String(e);
            }
            async function load() {
                const token = ++seq;
                loaded = false;
                table.clear().draw();
                $('ccrError').hidden = true;
                try {
                    const body = Object.fromEntries(['from', 'to'].map(k => [k, $(k).value]));
                    if (!body.from || !body.to || body.from > body.to) throw Error('Select a valid date range.');
                    AppDataTable.showLoader(table, 'Loading…');
                    const {
                        data: d
                    } = await App.api(API, {
                        method: 'POST',
                        body
                    });
                    if (token !== seq) return;
                    allowed = d.allowed_actions.map(Number);
                    loaded = true;
                    table.rows.add(d.rows).draw();
                } catch (e) {
                    if (token === seq && !e.silent) error(e);
                } finally {
                    if (token === seq) {
                        AppDataTable.hideLoader(table);
                        totals();
                    }
                }
            }
            document.addEventListener('DOMContentLoaded', () => {
                if (!App.requireAuth()) return;
                try {
                    const date = AppRuntime.workingDate();
                    $('from').value = date.slice(0, 8) + '01';
                    $('to').value = date;
                    const numeric = (data, n) => ({
                        data,
                        render: (v, t) => t === 'display' ? fmt(v, n) : v
                    });
                    const text = data => ({
                        data,
                        render: (v, t) => t === 'display' ? esc(v) : t === 'export' && /^[=+@-]/.test(v) ? "'" + v : v
                    });
                    const buttons = ['copyHtml5', 'csvHtml5', 'excelHtml5', 'pdfHtml5', 'print'].map((extend, i) => ({
                        extend,
                        text: ['Copy', 'CSV', 'Excel', 'PDF', 'Print'][i],
                        title: 'DSR Edit Report',
                        footer: false,
                        exportOptions: {
                            orthogonal: 'export',
                            modifier: {
                                search: 'applied',
                                page: 'all'
                            }
                        },
                        action: async function(e, dt, b, c) {
                            if (!loaded || !allowed.includes(i + 5)) return;
                            const token = seq;
                            try {
                                await App.api(API, {
                                    method: 'POST',
                                    body: {
                                        export_action: i + 5
                                    }
                                });
                                if (loaded && token === seq) jQuery.fn.dataTable.ext.buttons[extend].action.call(this, e, dt, b, c);
                            } catch (err) {
                                if (!err.silent) error(err);
                            }
                        }
                    }));
                    table = AppDataTable.init('#ccrTable', {
                        serverSide: false,
                        appSearch: false,
                        searching: true,
                        pageLength: 50,
                        order: [
                            [2, 'desc']
                        ],
                        buttons,
                        columns: [{
                            data: null,
                            orderable: false,
                            render: (_v, _t, _r, m) => m.row + 1
                        }, {
                            data: 'dsr',
                            render: (v, t) => t === 'display' ? dateDisplay(v) : v
                        }, {
                            data: 'edited',
                            render: (v, t) => t === 'display' ? dateTime(v) : v
                        }, text('name')]
                    });
                    if (!table) throw Error('Shared table library unavailable.');
                    jQuery('#ccrTable').on('draw.dt', () => {
                        table.column(0, {
                            page: 'current'
                        }).nodes().each((cell, i) => cell.textContent = table.page.info().start + i + 1);
                        totals();
                    });
                    $('ccrContent').hidden = false;
                    table.columns.adjust();
                    $('filters').onsubmit = e => e.preventDefault();
                    for (const k of ['from', 'to']) $(k).addEventListener('change', load);
                    $('search').oninput = () => table.search($('search').value).draw();
                    load();
                } catch (e) {
                    error(e);
                }
            });
        })();
    </script>
    <script src="assets/js/appearance.js"></script>
</body>

</html>