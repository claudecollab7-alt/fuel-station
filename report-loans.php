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
<style>.loan-filter-icon{width:20px;height:20px;object-fit:contain;margin-right:6px;vertical-align:middle}</style>
<style>.report-stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px}.report-stats-grid .kpi-icon img{object-fit:contain}.report-stats-grid .kpi-value{overflow-wrap:anywhere}</style>
<style>
.page-content .kpi-card .kpi-icon.ccr-blue{background:linear-gradient(135deg,#60a5fa,#2563eb)!important;color:#fff!important}
.page-content .kpi-card .kpi-icon.ccr-purple{background:linear-gradient(135deg,#a78bfa,#7c3aed)!important;color:#fff!important}
.page-content .kpi-card .kpi-icon.ccr-orange{background:linear-gradient(135deg,#fbbf24,#d97706)!important;color:#fff!important}
.page-content .kpi-card .kpi-icon.ccr-teal{background:linear-gradient(135deg,#2dd4bf,#0d9488)!important;color:#fff!important}
</style>
</head>

<body>
    <div class="app-shell"><?php require __DIR__ . '/include/sidebar.php'; ?><main class="main-stage"><?php require __DIR__ . '/include/topbar.php'; ?><section class="page-content">
                <script src="assets/js/toaster.js"></script>
                <script src="assets/js/app.js"></script>
                <script src="assets/js/theme.js"></script>
                <script src="assets/js/layout.js"></script>
                <script src="assets/js/global-select.js"></script>
                <script src="assets/js/datatable.js?v=20261229e"></script>
                <div class="page-head">
                    <div>
                        <h1 class="d-flex align-items-center gap-2"><img src="assets/img/menu/report-loans.webp" alt="" width="42" height="42"> Loan Ledger</h1>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        
                        
                        <button type="button" class="btn btn-primary" id="lnAddLoan" disabled><i data-lucide="plus"></i> Add Loan</button>
                    </div>
                </div>
                <div id="lnLedgerMessage" class="alert alert-warning" hidden role="status"></div>
                <div class="report-stats-grid mb-3"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon green"><img src="assets/img/common/opening-cash-balance.webp" alt="" width="28" height="28"></span><div><div class="kpi-label">Opening Balance</div><div class="kpi-value" id="reportStat0">—</div></div></div></div><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon ccr-blue"><img src="assets/img/common/fuel-pump.webp" alt="" width="28" height="28"></span><div><div class="kpi-label">Total Taken (Ledger)</div><div class="kpi-value" id="reportStat1">—</div></div></div></div><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon ccr-purple"><img src="assets/img/common/opening-cash-balance.webp" alt="" width="28" height="28"></span><div><div class="kpi-label">Total Given (Ledger)</div><div class="kpi-value" id="reportStat2">—</div></div></div></div><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon ccr-orange"><img src="assets/img/common/customer.webp" alt="" width="28" height="28"></span><div><div class="kpi-label">Loan Repayments</div><div class="kpi-value" id="reportStat3">—</div></div></div></div><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon ccr-teal"><img src="assets/img/common/opening-cash-balance.webp" alt="" width="28" height="28"></span><div><div class="kpi-label">Closing Balance</div><div class="kpi-value" id="reportStat4">—</div></div></div></div></div><div class="card mb-3">
                    <div class="card-body">
                        <form id="lnLedgerForm">
                            <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-3 align-items-end">
                                <div class="col"><label for="lnSearch" class="form-label"><img class="loan-filter-icon" src="assets/img/common/search.webp" alt="">Search</label><input type="search" id="lnSearch" class="form-control" placeholder="Search..."></div><div class="col"><label for="lnFrom" class="form-label"><img class="loan-filter-icon" src="assets/img/common/calendar.webp" alt="">Start Date</label><input type="date" id="lnFrom" class="form-control" required></div>
                                <div class="col"><label for="lnTo" class="form-label"><img class="loan-filter-icon" src="assets/img/common/calendar.webp" alt="">End Date</label><input type="date" id="lnTo" class="form-control" required></div>
                                <div class="col"><label for="lnLedgerParty" class="form-label"><img class="loan-filter-icon" src="assets/img/common/customer.webp" alt="">Party Name</label><select id="lnLedgerParty" class="form-select" required>
                                        <option value="all">All Parties</option>
                                    </select></div>
                                
                            </div>
                        </form>
                    </div>
                </div>
                <div class="card table-card">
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
                            optionsInitialized = false, seq = 0, loaded = false;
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
                            window.GlobalSelect?.init(sel)?.refresh?.();
                        }

                        function initialize() {
                            table = AppDataTable.init('#lnLedgerTable', {
                                serverSide: false,
                                appSearch: false,
                                searching: true,
                                autoWidth: false,
                                pageLength: 50,
                                lengthMenu: [
                                    [10, 25, 50, 100],
                                    [10, 25, 50, 100]
                                ],
                                order: [], ordering: false,
                                buttons: ['copyHtml5', 'csvHtml5', 'excelHtml5', 'pdfHtml5', 'print'].map((extend, i) => ({
                                    extend,
                                    text: ['Copy', 'CSV', 'Excel', 'PDF', 'Print'][i],
                                    title: 'Loan Ledger',
                                    action: async function(e,dt,b,c){const n=seq;if(!loaded||!can(i+5))return;try{await App.api('api/report-loans.php?export_action='+(i+5));if(loaded&&n===seq)$.fn.dataTable.ext.buttons[extend].action.call(this,e,dt,b,c);}catch(err){fail(err);}},
                                    exportOptions: {
                                        columns: [1, 2, 3, 4, 5], orthogonal: "export", format: {body: (v,row,col)=> col===2 && /^[=+@-]/.test(String(v)) ? "'"+v : v}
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
                                    emptyTable: 'No data available in table'
                                }
                            });
                            $('#lnLedgerTable').on('draw.dt', icons);
                        }
                        async function reloadOptions() {
                            const r = await App.api('api/report-loans.php?view=ledger_options');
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

                            E('lnAddLoan').disabled = !partyActions.includes(2);
                        }
                        function reportStats(d){const r=d?.rows||[],sum=(a,k)=>a.reduce((t,x)=>t+Number(x[k]||0),0);const values=d?[d.opening,d.taken,d.given,d.repaid,d.closing]:[];const types='mmmmm';for(let i=0;i<types.length;i++){const v=values[i],el=document.getElementById('reportStat'+i);el.textContent=v==null||!Number.isFinite(Number(v))?'—':(types[i]==='m'?'₹ ':'')+Number(v).toLocaleString('en-IN',{minimumFractionDigits:types[i]==='m'?2:0,maximumFractionDigits:types[i]==='m'?2:3});}}
async function report() {reportStats(null);
                            const n=++seq;loaded=false;actions=[];AppDataTable.applyExportPermissions(table,[]);table.clear().draw();
                            if(!E('lnLedgerForm').checkValidity()||E('lnFrom').value>E('lnTo').value){throw new Error('Select a valid date range.');}
                            const id = E('lnLedgerParty').value;
                            if (!id) return;
                            const reference = E('lnLedgerParty').selectedOptions[0]?.dataset.ref || '';
                            if (id !== 'all' && !reference) throw new Error('Invalid loan-party reference. Reload the page.');
                            const scope = id === 'all' ? '&scope=all' : '&ref=' + encodeURIComponent(reference);
                            const r = await App.api('api/report-loans.php?view=ledger' + scope + '&from=' + encodeURIComponent(E('lnFrom').value) + '&to=' + encodeURIComponent(E('lnTo').value));
                            if(n!==seq)return;
                            const d = r.data || {};
                            loaded=true;
                            actions = (d.allowed_actions || []).map(Number);
                            table.clear().rows.add(d.rows || []).draw();reportStats(d);
                            AppDataTable.applyExportPermissions(table, actions);
                            icons();
                        }
                        document.addEventListener('DOMContentLoaded', async () => {
                            if (!window.App || !window.AppDataTable?.ensureAvailable?.()) return;
                            if(!App.requireAuth())return;
                            dates();
                            initialize();
                            const url = new URLSearchParams(location.search);
                            loadedParty = <?= json_encode($selectedLoanPartyId, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                            E('lnLedgerForm').addEventListener('submit', ev => {
                                ev.preventDefault();
                                report().catch(fail);
                            });
                            E('lnSearch').addEventListener('input',()=>table.search(E('lnSearch').value).draw());
                            for(const key of ['lnFrom','lnTo','lnLedgerParty']) E(key).addEventListener('change',()=>report().catch(fail));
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