<?php
require_once __DIR__ . '/include/web-config.php';
require_once __DIR__ . '/include/encryption.php';
$selectedLoanPartyId = 0;
if (array_key_exists('party_id', $_GET)) {
    http_response_code(400);
    exit('Loan Ledger links must use an encrypted party reference. Please open the party from the Loans menu.');
}
if (array_key_exists('ref', $_GET)) {
    try {
        if (!is_string($_GET['ref']) || strlen($_GET['ref']) > 512) {
            throw new InvalidArgumentException('Invalid reference');
        }
        $selectedLoanPartyId = decryptReference($_GET['ref'], 'loan-party');
    } catch (Throwable $error) {
        http_response_code(400);
        exit('Invalid loan-party reference. Please open Loan Parties and try again.');
    }
}
$pageTitle = 'Loan Ledger';
$headStyles = ['https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css', 'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'];
$headScripts = ['https://code.jquery.com/jquery-3.7.1.min.js', 'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js', 'https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js', 'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js', 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js', 'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js', 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js', 'https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'];
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="<?= web_h(app_theme_color()) ?>">
    <title><?= web_h($pageTitle) ?> · <?= web_h(app_name()) ?></title>
    <?php render_frontend_config_script(); ?><script src="assets/js/runtime.js"></script>
    <?php foreach ($headStyles as $src): ?>
        <link rel="stylesheet" href="<?= web_h($src) ?>"><?php endforeach; ?>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
    <?php foreach ($headScripts as $src): ?><script src="<?= web_h($src) ?>"></script><?php endforeach; ?>
</head>

<body>
    <div class="app-shell"><?php require __DIR__ . '/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__ . '/include/topbar.php'; ?><section class="page-content">
                <script src="assets/js/toaster.js"></script>
                <script src="assets/js/app.js"></script>
                <script src="assets/js/theme.js"></script>
                <script src="assets/js/layout.js"></script>
                <script src="assets/js/global-select.js"></script>
                <script src="assets/js/datatable.js?v=20261229g"></script>
                <div class="page-head">
                    <div>
                        <h1>Loan Ledger</h1>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <a class="btn btn-outline-secondary" href="loan-parties.php"><i data-lucide="arrow-left"></i> Loan Parties</a>
                        <button type="button" class="btn btn-success" id="lnSetOpening"><i data-lucide="scale"></i> Set Opening Balance</button>
                        <button type="button" class="btn btn-primary" id="lnAddLoan"><i data-lucide="plus"></i> Add Loan</button>
                    </div>
                </div>
                <div id="lnLedgerMessage" class="alert alert-warning" hidden role="status"></div>
                <div class="card mb-3">
                    <div class="card-body">
                        <form id="lnLedgerForm">
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 align-items-end">
                                <div class="col"><label for="lnFrom" class="form-label">Start Date *</label><input type="date" id="lnFrom" class="form-control" required></div>
                                <div class="col"><label for="lnTo" class="form-label">End Date *</label><input type="date" id="lnTo" class="form-control" required></div>
                                <div class="col"><label for="lnLedgerParty" class="form-label">Party Name *</label><select id="lnLedgerParty" class="form-select" required>
                                        <option value="all">All Parties</option>
                                    </select></div>
                                <div class="col"><button type="submit" class="btn btn-primary" id="lnShowLedger"><i data-lucide="list-filter"></i> Show</button></div>
                            </div>
                        </form>
                    </div>
                </div>
                <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-3">
                    <?php foreach ([['lnOpenSum', 'Opening Balance', 'wallet-cards', 'blue'], ['lnTakeSum', 'Taken', 'arrow-down-left', 'orange'], ['lnGiveSum', 'Given', 'arrow-up-right', 'green'], ['lnCloseSum', 'Closing Balance', 'landmark', 'teal']] as $item): ?>
                        <div class="col">
                            <div class="card kpi-card h-100">
                                <div class="card-body d-flex gap-3 align-items-center"><span class="kpi-icon <?= web_h($item[3]) ?>"><i data-lucide="<?= web_h($item[2]) ?>"></i></span>
                                    <div>
                                        <div class="kpi-label"><?= web_h($item[1]) ?></div><strong class="kpi-value" id="<?= web_h($item[0]) ?>">₹0.00</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="card table-card">
                    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <h2 class="mb-0">Loan Ledger</h2><strong id="lnLedgerRange"></strong>
                    </div>
                    <div class="table-scroll">
                        <table id="lnLedgerTable" class="display data-table" style="width:100%">
                            <thead>
                                <tr>
                                    <th>SL No</th>
                                    <th>Date</th>
                                    <th>Narration</th>
                                    <th>Taken</th>
                                    <th>Given</th>
                                    <th>Balance</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <?php require __DIR__ . '/model/loans-modals.php'; ?>
                <script>
                    (function(window, document) {
                        'use strict';
                        const $ = window.jQuery,
                            E = id => document.getElementById(id),
                            esc = s => $('<span>').text(s == null ? '' : String(s)).html(),
                            icons = () => window.lucide?.createIcons?.();
                        const money = v => '₹' + Math.abs(Number(v || 0)).toLocaleString('en-IN', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });
                        let table, rows = [],
                            actions = [],
                            methodRows = [],
                            day = '',
                            loadedParty = 0,
                            optionsInitialized = false;
                        const can = n => actions.includes(n),
                            fail = e => {
                                if (window.App?.showError) App.showError(e, 'Cannot load loan ledger.');
                                else {
                                    E('lnLedgerMessage').textContent = e.message;
                                    E('lnLedgerMessage').hidden = false;
                                }
                            };

                        function dates() {
                            const dt = new Date(AppRuntime.workingDate()+'T12:00:00'),
                                first = new Date(dt.getFullYear(), dt.getMonth(), 1);
                            const fmt = x => [x.getFullYear(), String(x.getMonth() + 1).padStart(2, '0'), String(x.getDate()).padStart(2, '0')].join('-');
                            E('lnFrom').value = fmt(first);
                            E('lnTo').value = fmt(dt);
                        }

                        function setOptions() {
                            const sel = E('lnLedgerParty'),
                                chosen = sel.value;
                            sel.replaceChildren();
                            const head = document.createElement('option');
                            head.value = 'all';
                            head.textContent = 'All Parties';
                            sel.append(head);
                            rows.forEach(r => {
                                const option = document.createElement('option');
                                option.value = String(r.id);
                                option.dataset.ref = String(r.party_ref || '');
                                option.textContent = r.party_name;
                                sel.append(option);
                            });
                            sel.value = optionsInitialized ? (chosen || 'all') : String(loadedParty || 'all');
                            if (!sel.value) sel.value = 'all';
                            optionsInitialized = true;
                        }

                        function initialize() {
                            table = AppDataTable.init('#lnLedgerTable', {
                                serverSide: false,
                                appSearch: false,
                                searching: false,
                                autoWidth: false,
                                pageLength: 25,
                                lengthMenu: [
                                    [10, 25, 50, 100],
                                    [10, 25, 50, 100]
                                ],
                                order: [],
                                buttons: ['copyHtml5', 'csvHtml5', 'excelHtml5', 'pdfHtml5', 'print'].map((extend, i) => ({
                                    extend,
                                    text: ['Copy', 'CSV', 'Excel', 'PDF', 'Print'][i],
                                    title: 'Loan Ledger',
                                    exportOptions: {
                                        columns: [1, 2, 3, 4, 5]
                                    }
                                })),
                                columns: [{
                                        data: null,
                                        orderable: false,
                                        render: (_v, _t, _r, meta) => meta.row + meta.settings._iDisplayStart + 1
                                    },
                                    {
                                        data: 'entry_date',
                                        defaultContent: '—',
                                        render: (v, t) => t === 'display' && /^\d{4}-\d{2}-\d{2}$/.test(v || '') ? esc(v.slice(8, 10) + '-' + v.slice(5, 7) + '-' + v.slice(0, 4)) : esc(v || '—')
                                    },
                                    {
                                        data: 'narration',
                                        defaultContent: '—',
                                        render: v => esc(v || '—')
                                    },
                                    {
                                        data: 'taken',
                                        className: 'text-end',
                                        render: (v, t) => t === 'display' ? (v == null ? '—' : money(v)) : (v == null ? '' : Number(v))
                                    },
                                    {
                                        data: 'given',
                                        className: 'text-end',
                                        render: (v, t) => t === 'display' ? (v == null ? '—' : money(v)) : (v == null ? '' : Number(v))
                                    },
                                    {
                                        data: 'balance',
                                        className: 'text-end',
                                        render: (v, t) => t === 'display' ? '<strong class="' + (Number(v) > 0 ? 'text-danger' : Number(v) < 0 ? 'text-success' : '') + '">' + (Number(v) < 0 ? '−' : '') + money(v) + '</strong>' : Number(v || 0)
                                    }
                                ],
                                language: {
                                    emptyTable: 'Select a party and date range to view the ledger.'
                                }
                            });
                            $('#lnLedgerTable').on('draw.dt', icons);
                        }
                        async function reloadOptions() {
                            const r = await App.api('api/loans.php?view=ledger_options');
                            const d = r.data || {};
                            rows = d.parties || [];
                            day = d.business_date || '';
                            setOptions();
                            // This is intentionally independent of Ledger VIEW: financial write actions
                            // must use permission grants on the Loan Parties module.
                            let partiesForForms = rows,
                                partyActions = [],
                                paymentMethods = [];
                            try {
                                const partyResult = await App.api('api/loans.php?view=parties');
                                const pd = partyResult.data || {};
                                partiesForForms = pd.parties || rows;
                                partyActions = (pd.allowed_actions || []).map(Number);
                                paymentMethods = pd.payment_methods || [];
                            } catch (_error) {
                                /* Ledger-only users can still view reports. */ }
                            LoanForms.setData(partiesForForms, paymentMethods, partyActions, day);
                            E('lnSetOpening').disabled = !partyActions.includes(3);
                            E('lnAddLoan').disabled = !partyActions.includes(2);
                        }
                        async function report() {
                            const id = E('lnLedgerParty').value;
                            if (!id) return;
                            const reference = E('lnLedgerParty').selectedOptions[0]?.dataset.ref || '';
                            if (id !== 'all' && !reference) throw new Error('Invalid loan-party reference. Reload the page.');
                            const scope = id === 'all' ? '&scope=all' : '&ref=' + encodeURIComponent(reference);
                            const r = await App.api('api/loans.php?view=ledger' + scope + '&from=' + encodeURIComponent(E('lnFrom').value) + '&to=' + encodeURIComponent(E('lnTo').value));
                            const d = r.data || {};
                            actions = (d.allowed_actions || []).map(Number);
                            table.clear().rows.add(d.rows || []).draw();
                            AppDataTable.applyExportPermissions(table, actions);
                            E('lnOpenSum').textContent = (Number(d.opening) < 0 ? '−' : '') + money(d.opening);
                            E('lnTakeSum').textContent = money(d.taken);
                            E('lnGiveSum').textContent = money(d.given);
                            E('lnCloseSum').textContent = (Number(d.closing) < 0 ? '−' : '') + money(d.closing);
                            E('lnLedgerRange').textContent = (d.party?.party_name || '') + ' · ' + E('lnFrom').value + ' to ' + E('lnTo').value;
                            icons();
                        }
                        document.addEventListener('DOMContentLoaded', async () => {
                            if (!window.App || !window.AppDataTable?.ensureAvailable?.()) return;
                            dates();
                            initialize();
                            const url = new URLSearchParams(location.search);
                            loadedParty = <?= json_encode($selectedLoanPartyId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                            E('lnLedgerForm').addEventListener('submit', ev => {
                                ev.preventDefault();
                                report().catch(fail);
                            });
                            E('lnSetOpening').addEventListener('click', () => LoanForms.opening(E('lnLedgerParty').value === 'all' ? 0 : Number(E('lnLedgerParty').value || 0), E('lnFrom').value));
                            E('lnAddLoan').addEventListener('click', () => LoanForms.openLoan(E('lnLedgerParty').value === 'all' ? 0 : Number(E('lnLedgerParty').value || 0)).catch(fail));
                            document.addEventListener('loans:changed', () => reloadOptions().then(() => report()).catch(fail));
                            try {
                                await reloadOptions();
                                await report();
                            } catch (e) {
                                fail(e);
                            }
                            icons();
                        });
                    })(window, document);
                </script>
            </section><?php require __DIR__ . '/include/footer.php'; ?></main>
    </div>
</body>

</html>