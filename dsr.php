<?php
/** Fuel Station ERP | DSR Daily Summary Report (first-phase read-only view). */
declare(strict_types=1);
require_once __DIR__.'/include/web-config.php';
// Share the same existing common images and styling conventions as credit-invoices.php.
// These eight files already belong to the project's shared image library.
const DSR_COMMON_ICON_PATH = 'assets/img/common/';
function dsr_ui_icon(string $name): string
{
    static $icons = [
        'customer' => 'customer.webp',
        'customers' => 'customer-group.webp',
        'calendar' => 'calendar.webp',
        'slip' => 'credit-slip.webp',
        'ledger' => 'ledger.webp',
        'payment' => 'payment.webp',
        'search' => 'search.webp',
        'document' => 'document.webp',
    ];
    return DSR_COMMON_ICON_PATH . ($icons[$name] ?? $icons['document']);
}
/** White image-and-text pill for the existing blue DSR section headers. */
function dsr_header_pill(string $title, string $icon = 'document'): string
{
    return '<span class="dsr-header-pill">'
        . '<img class="dsr-header-pill-image" src="' . web_h(dsr_ui_icon($icon)) . '" alt="" aria-hidden="true" decoding="async">'
        . '<span class="dsr-header-pill-text">' . web_h($title) . '</span>'
        . '</span>';
}
$pageTitle='Daily Summary Report';
?>
<!doctype html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="theme-color" content="<?= web_h(app_theme_color()) ?>">
<title>Daily Summary Report · <?= web_h(app_name()) ?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script>
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css">
<link rel="stylesheet" href="assets/css/style.css">
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js"></script>
<style>
/* DSR AppDataTable: keep the page-size selector and search in one compact toolbar.
   These rules are scoped to DSR and do not change AppDataTable elsewhere. */
.dsr-page .app-datatable .app-table-toolbar {
  display:flex !important;
  align-items:center !important;
  justify-content:space-between !important;
  flex-wrap:nowrap !important;
  gap:12px !important;
  padding:8px 12px !important;
  min-height:54px !important;
}
.dsr-page .app-datatable .app-table-toolbar-left {
  flex:0 0 auto !important;
  min-width:0;
}
.dsr-page .app-datatable .app-table-search-row {
  display:flex !important;
  align-items:center !important;
  justify-content:flex-end !important;
  flex:0 1 280px !important;
  width:min(280px, 100%) !important;
  min-width:0;
  margin:0 !important;
  padding:0 !important;
}
.dsr-page .app-datatable .app-table-search-label {
  display:block !important;
  position:relative;
  width:100% !important;
  margin:0 !important;
}
.dsr-page .app-datatable .app-table-search-caption {
  position:absolute;
  width:1px;
  height:1px;
  padding:0;
  margin:-1px;
  overflow:hidden;
  clip:rect(0,0,0,0);
  white-space:nowrap;
  border:0;
}
.dsr-page .app-datatable .app-table-search-label::before {
  content:'';
  position:absolute;
  left:12px;
  top:50%;
  transform:translateY(-50%);
  width:16px;
  height:16px;
  pointer-events:none;
  opacity:.72;
  background:transparent url("<?= web_h(dsr_ui_icon('search')) ?>") center/contain no-repeat;
}
.dsr-page .app-datatable .app-table-search-input {
  box-sizing:border-box;
  width:100% !important;
  min-width:0 !important;
  height:36px !important;
  min-height:36px !important;
  margin:0 !important;
  padding:7px 12px 7px 37px !important;
  font-size:12px !important;
  font-weight:400;
  color:var(--ui-text) !important;
  background-color:var(--ui-surface) !important;
  border:1px solid var(--ui-border) !important;
  border-radius:8px !important;
  outline:none;
  box-shadow:none;
  appearance:none;
}
.dsr-page .app-datatable .app-table-search-input::placeholder {color:var(--ui-muted);opacity:1}
.dsr-page .app-datatable .app-table-search-input:focus {
  border-color:var(--primary) !important;
  box-shadow:0 0 0 3px var(--ui-brand-soft) !important;
}
.dsr-page .app-datatable .app-table-exports[hidden] {display:none !important}
@media (max-width:560px) {
  .dsr-page .app-datatable .app-table-toolbar {
    flex-wrap:wrap !important;
    gap:8px !important;
    padding:9px 10px !important;
  }
  .dsr-page .app-datatable .app-table-search-row {
    flex:1 1 100% !important;
    width:100% !important;
    order:2;
  }
  .dsr-page .app-datatable .app-table-toolbar-left {order:1}
  .dsr-page .app-datatable .app-table-exports {order:3}
}

/* DSR illustrations: reuses approved transparent Fuel Station ERP art. */
.dsr-page .dsr-section-title,.dsr-page .dsr-fuel-title { gap:8px; }
.dsr-page .dsr-section-title { display:flex;justify-content:center;align-items:center; }
.dsr-page .dsr-section-title img,.dsr-page .dsr-fuel-title img { flex:none;object-fit:contain; }
.dsr-page .dsr-heading-image,.dsr-page .dsr-fuel-image {width:28px;height:28px;filter:drop-shadow(0 1px 2px rgba(0,0,0,.12));}
.dsr-page .dsr-fuel-title {display:flex;align-items:center;justify-content:center;}
.dsr-page .dsr-image-label {display:inline-flex;align-items:center;gap:6px;}
.dsr-page .dsr-image-label img {width:21px;height:21px;object-fit:contain;flex:none;}
.dsr-page .dsr-button-image {width:22px;height:22px;object-fit:contain;flex:none;vertical-align:middle;}
.dsr-page .btn:has(>.dsr-button-image) {display:inline-flex;align-items:center;justify-content:center;gap:6px;}
.dsr-page .dsr-modal-heading {display:flex;align-items:center;gap:9px;}
.dsr-page .dsr-modal-image {width:32px;height:32px;object-fit:contain;}
.dsr-page .dsr-calendar-money-label {display:inline-flex;align-items:center;gap:8px;min-width:0;}
.dsr-page .dsr-calendar-image {width:27px;height:27px;object-fit:contain;flex:none;}
.dsr-page .dsr-summary-label,.dsr-page .dsr-cell-label {display:inline-flex;align-items:center;gap:7px;min-width:0;}
.dsr-page .dsr-summary-image {width:23px;height:23px;object-fit:contain;flex:none;}
.dsr-page .dsr-cell-image {width:21px;height:21px;object-fit:contain;flex:none;}
.dsr-page .dsr-duty-name>.dsr-cell-image {margin-right:5px;}
.dsr-page .dsr-duty-image {width:42px;height:42px;object-fit:contain;}
.dsr-page .dsr-duty-action {align-items:center;justify-content:center;}
.dsr-page .dsr-duty-action:hover .dsr-duty-image {transform:translateY(-2px);transition:transform .2s ease;}
.dsr-page .dsr-calendar-mini>div {align-items:center;}
.dsr-page .dsr-title-pic {width:48px;height:48px;}
@media(max-width:740px){
 .dsr-page .dsr-heading-image,.dsr-page .dsr-fuel-image {width:24px;height:24px}
 .dsr-page .dsr-button-image {width:19px;height:19px}
 .dsr-page .dsr-calendar-image {width:22px;height:22px}
 .dsr-page .dsr-summary-image {width:20px;height:20px}
}
@media print {
 .dsr-page .dsr-heading-image,.dsr-page .dsr-fuel-image{width:18px;height:18px;filter:none}
 .dsr-page .dsr-summary-image,.dsr-page .dsr-cell-image{width:14px;height:14px}
}

@media print {
 .dsr-page .app-table-search-row,.dsr-page .app-table-toolbar,.dsr-page .app-table-footer,.dsr-page .dt-engine-buttons {display:none!important}
 .dsr-page .app-datatable,.dsr-page .app-table-frame {overflow:visible!important}
 .dsr-page .dataTables_wrapper {overflow:visible!important}
}

/* Reuse the credit-invoices.php image/control treatment inside DSR only. */
.dsr-page .dsr-title-row .ui-visual-heading {display:inline-flex;align-items:center;justify-content:center;gap:10px;}
.dsr-page .ui-visual-control {width:100%;max-width:270px;}
.dsr-page .dsr-top-side-right .ui-visual-control {justify-content:flex-end;}
.dsr-page .ui-visual-control > img {width:29px;height:29px;flex:0 0 29px;object-fit:contain;}
.dsr-page .dsr-section-title.ui-visual-heading {max-width:none;width:100%;gap:8px;}
.dsr-page .dsr-section-title.ui-visual-heading > img {width:28px;height:28px;flex:0 0 28px;object-fit:contain;}
.dsr-page .btn.ui-visual-button > img {width:22px;height:22px;flex:0 0 22px;object-fit:contain;}
.dsr-page .dsr-calendar-money-label img,.dsr-page .dsr-summary-label img {object-fit:contain;}
@media(max-width:560px){.dsr-page .ui-visual-control {max-width:100%;}.dsr-page .ui-visual-control > img {width:25px;height:25px;flex-basis:25px;}}

/* DSR section headings: same blue strip + white illustrated pill as View Slips.
   Scoped here; the shared stylesheet and every other ERP module stay unchanged. */
.dsr-page .dsr-section-title.ui-visual-heading {
  position:relative;
  display:flex;
  justify-content:center;
  align-items:center;
  flex-wrap:wrap;
  gap:10px;
  width:100%;
  max-width:none;
  min-height:61px;
  margin:0;
  padding:10px 13px;
  background:var(--dsr-header-bg,#2563eb);
  color:#fff;
  text-align:center;
  box-sizing:border-box;
}
.dsr-page .dsr-header-pill {
  display:inline-flex;
  align-items:center;
  justify-content:center;
  gap:9px;
  max-width:100%;
  min-height:40px;
  padding:7px 15px;
  border-radius: 5px;
  border:1px solid #dce5f2;
  background:#fff;
  color:#2563eb;
  box-shadow:0 2px 7px rgba(13,43,92,.13);
  font-size:14px;
  font-weight:750;
  line-height:1.25;
  letter-spacing:.01em;
  white-space:normal;
  vertical-align:middle;
  box-sizing:border-box;
}
.dsr-page .dsr-header-pill-text {min-width:0;overflow-wrap:anywhere;}
.dsr-page .dsr-header-pill-image,
.dsr-page .dsr-section-title .dsr-header-pill-image {
  display:block;
  width:25px;
  height:25px;
  flex:0 0 25px;
  object-fit:contain;
  filter:none;
}
/* Reserve right-hand space for the existing functional action buttons. */
.dsr-page .dsr-section-title:has(>a) {padding-left:145px;padding-right:145px;}
.dsr-page .dsr-section-title > a.ui-visual-button {
  position:absolute;
  right:12px;
  top:50%;
  transform:translateY(-50%);
  margin:0 !important;
  display:inline-flex;
  justify-content:center;
  align-items:center;
  gap:7px;
  min-height:39px;
  padding:7px 12px;
  background:#fff;
  color:#2563eb;
  border-color:#dce5f2;
  border-radius:10px;
  box-shadow:0 2px 7px rgba(13,43,92,.10);
  white-space:nowrap;
  font-size:12px;
}
.dsr-page .dsr-section-title > a.ui-visual-button:hover,
.dsr-page .dsr-section-title > a.ui-visual-button:focus-visible {
  color:#1843aa;
  background:#f2f7ff;
  border-color:#acc5fd;
}
.dsr-page .dsr-fuel-title {
  display:flex;
  align-items:center;
  justify-content:center;
  gap:10px;
  min-height:61px;
  padding:10px 12px;
  text-align:center;
}
/* Header colors for MS/HSD/Lubes remain owned by your existing theme. */
.dsr-page .dsr-fuel-title .dsr-header-pill {font-size:14px;}
@media(max-width:900px){
  .dsr-page .dsr-section-title:has(>a){padding-left:12px;padding-right:12px;}
  .dsr-page .dsr-section-title > a.ui-visual-button{
    position:static;
    transform:none;
  }
}
@media(max-width:560px){
  .dsr-page .dsr-section-title.ui-visual-heading {min-height:54px;padding:9px 8px;}
  .dsr-page .dsr-header-pill {min-height:36px;padding:7px 11px;gap:7px;font-size:12px;border-radius:9px;}
  .dsr-page .dsr-header-pill-image,
  .dsr-page .dsr-section-title .dsr-header-pill-image {width:21px;height:21px;flex-basis:21px;}
  .dsr-page .dsr-section-title > a.ui-visual-button {min-height:35px;font-size:12px;}
  .dsr-page .dsr-fuel-title{min-height:54px;padding:8px;}
}
@media print{
  .dsr-page .dsr-section-title.ui-visual-heading,.dsr-page .dsr-fuel-title{
    print-color-adjust:exact;-webkit-print-color-adjust:exact;
  }
  .dsr-page .dsr-header-pill {color:#1f4ea7!important;background:#fff!important;border-color:#d4d4d4!important;box-shadow:none;}
}


/* Cashier collection drill-downs: reuse the DSR tables and shared theme. */
.dsr-page .dsr-collection-trigger {display:inline-flex;align-items:center;gap:8px;border:0;background:transparent;color:inherit;padding:0;text-align:left;font:inherit;cursor:pointer;}
.dsr-page .dsr-collection-trigger:hover .dsr-summary-label {text-decoration:underline;}
.dsr-page .dsr-collection-arrow {display:inline-flex;align-items:center;justify-content:center;flex:0 0 23px;width:23px;height:23px;border-radius:50%;background:var(--primary);color:var(--ui-on-brand);}
.dsr-page .dsr-collection-arrow svg {width:16px;height:16px;}
.dsr-page .dsr-collection-modal .modal-dialog {max-width:1140px;}
.dsr-page .dsr-collection-modal .modal-content {border:1px solid var(--ui-brand-border);overflow:hidden;}
.dsr-page .dsr-collection-modal .modal-header {background:var(--primary);color:var(--ui-on-brand);position:relative;justify-content:center;padding:14px 46px;}
.dsr-page .dsr-collection-modal .modal-title {display:flex;align-items:center;justify-content:center;gap:9px;font-size:clamp(17px,2vw,23px);font-weight:650;text-align:center;}
.dsr-page .dsr-collection-modal .modal-header .btn-close {position:absolute;right:16px;filter:brightness(0) invert(1);opacity:1;}
.dsr-page .dsr-collection-modal .modal-body {padding:16px;}
.dsr-page .dsr-collection-modal .dsr-collection-arrow {background:var(--ui-on-brand);color:var(--primary);text-decoration:none;cursor:pointer;pointer-events:auto;position:relative;z-index:2;}
.dsr-page .dsr-collection-modal .dsr-collection-section + .dsr-collection-section {margin-top:20px;}
.dsr-page .dsr-collection-modal .dsr-collection-subtitle {display:flex;align-items:center;justify-content:center;gap:8px;font-size:17px;font-weight:700;margin:0 0 10px;}
.dsr-page .dsr-collection-modal .dsr-data-table {min-width:520px;}
.dsr-page .dsr-collection-modal .dsr-data-table th {white-space:nowrap;}
.dsr-page .dsr-collection-modal .dsr-data-table .text-end {white-space:nowrap;}
.dsr-page .dsr-collection-modal .dsr-collection-date {text-align:center;color:var(--ui-muted);font-size:12px;margin:0 0 14px;}
@media(max-width:575px){.dsr-page .dsr-collection-modal .modal-body {padding:9px;}.dsr-page .dsr-collection-modal .modal-header {padding:12px 35px;}}
@media print{.dsr-page .dsr-collection-trigger .dsr-collection-arrow {display:none!important;}}

/* Credit Sale drill-down: page-local styles, shared theme and table components. */
.dsr-page .dsr-credit-heading.ui-visual-heading {display:grid;grid-template-columns:1fr auto 1fr;gap:10px;align-items:center;padding:10px 12px;}
.dsr-page .dsr-credit-heading-main,.dsr-page .dsr-credit-tools {display:flex;align-items:center;gap:8px;}
.dsr-page .dsr-credit-tools {justify-content:flex-end;flex-wrap:wrap;}
.dsr-page .dsr-credit-heading>#dsrCreditCumulative {justify-self:start;}
.dsr-page .dsr-credit-tool {display:inline-flex;align-items:center;justify-content:center;gap:5px;white-space:nowrap;font-size:12px;min-height:34px;}
.dsr-page .dsr-credit-tool svg {width:15px;height:15px;}
.dsr-page .dsr-credit-head-arrow {display:inline-flex;align-items:center;justify-content:center;border:0;background:var(--ui-surface);color:var(--primary);border-radius:8px;padding:6px;cursor:pointer;}
.dsr-page .dsr-credit-head-arrow svg {width:25px;height:25px;}
.dsr-page .dsr-credit-customer {color:var(--primary);text-decoration:underline;text-underline-offset:3px;}
.dsr-page .dsr-credit-modal-tools {display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:14px;}
.dsr-page .dsr-credit-modal-tools label {font-size:12px;color:var(--ui-muted);}
.dsr-page .dsr-credit-modal-tools input {min-width:130px;}
.dsr-page .dsr-credit-modal-tools[hidden],.dsr-page #dsrCreditBack[hidden],.dsr-page #dsrCreditModalReport[hidden] {display:none!important;}
.dsr-page .dsr-credit-action-col {width:65px;}
@media(max-width:1000px){.dsr-page .dsr-credit-heading.ui-visual-heading {grid-template-columns:1fr 1fr;}.dsr-page .dsr-credit-heading-main {grid-column:1/-1;grid-row:1;justify-content:center;}.dsr-page .dsr-credit-tools {grid-column:2;}}
@media print{.dsr-page .dsr-credit-tool,.dsr-page .dsr-credit-head-arrow,.dsr-page .dsr-credit-action-col,.dsr-page #dsrCreditTable td:last-child{display:none!important;}}
.dsr-page #dsrCollectionReport[hidden] {display:none!important;}
.dsr-page .dsr-collection-trigger:focus-visible {outline:2px solid var(--primary);outline-offset:3px;border-radius:4px;}
.dsr-page #dsrBusinessSummary .dsr-collection-trigger {max-width:100%;}
</style>
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
</head><body>
<div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage">
<?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content dsr-page">
<script src="assets/js/toaster.js"></script>
<script src="assets/js/app.js"></script>
<script src="assets/js/theme.js"></script>
<script src="assets/js/layout.js"></script>
<script src="assets/js/duty-print.js"></script>
<script src="assets/js/datatable.js?v=20261229g"></script>

<div class="dsr-top card mb-3">
  <div class="card-body">
    <div class="dsr-top-grid">
      <div class="dsr-top-side">
        <button type="button" id="dsrCalendarOpen" class="btn btn-warning ui-visual-button"><img src="<?= web_h(dsr_ui_icon('calendar')) ?>" class="dsr-button-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> DSR Calendar</button>
        <label class="dsr-mini-label" for="dsrShift">Duty Shift</label>
        <div class="ui-visual-control"><img src="<?= web_h(dsr_ui_icon('document')) ?>" alt="" aria-hidden="true"><select class="form-select" id="dsrShift"><option value="0">All Shifts</option></select></div>
      </div>
      <div class="dsr-center-heading">
        <div class="dsr-title-row"><h1 class="ui-visual-heading"><img src="<?= web_h(dsr_ui_icon('document')) ?>" class="dsr-title-pic" alt="" aria-hidden="true"><span>Daily Summary Report</span></h1></div>
        <strong class="dsr-selected-date" id="dsrDateTitle"></strong>
        <span class="dsr-subtitle">Daily fuel sales, receipts, expenses and stock reconciliation</span>
      </div>
      <div class="dsr-top-side dsr-top-side-right">
        <button type="button" id="dsrScrollSummary" class="btn btn-success ui-visual-button"><img src="<?= web_h(dsr_ui_icon('document')) ?>" class="dsr-button-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> SUMMARY</button>
        <label class="dsr-mini-label" for="dsrCashier">Cashier</label>
        <div class="ui-visual-control"><img src="<?= web_h(dsr_ui_icon('customers')) ?>" alt="" aria-hidden="true"><select class="form-select" id="dsrCashier"><option value="0">All Cashiers</option></select></div>
      </div>
    </div>
    <p class="dsr-filter-scope">Shift and Cashier filters affect gun-duty readings only. Financial totals stay branch-wide.</p>
    <div class="dsr-nav-strip">
      <button type="button" class="btn btn-outline-primary btn-sm" id="dsrPrevDate"><i data-lucide="chevron-left"></i> Previous Day</button>
      <span id="dsrDayStatus" class="dsr-day-status">Loading DSR...</span>
      <button type="button" class="btn btn-outline-primary btn-sm" id="dsrNextDate">Next Day <i data-lucide="chevron-right"></i></button>
    </div>
  </div>
</div>
<div class="alert alert-danger" id="dsrAlert" role="alert" hidden></div>
<div class="dsr-table-section card mb-3" id="dsrFuelCard">
  <div class="card-body" id="dsrFuelGroups"><p class="text-muted mb-0">Loading fuel-wise gun readings...</p></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-xl-6"><div class="card dsr-section h-100"><h2 class="dsr-section-title ui-visual-heading"><?= dsr_header_pill('Total Product Sales', 'document') ?></h2>
    <div class="table-responsive"><table id="dsrProductTable" class="table table-striped table-sm dsr-data-table mb-0"><thead><tr><th>Product</th><th class="text-end">Quantity</th><th class="text-end">Amount</th></tr></thead><tbody id="dsrProducts"></tbody><tfoot><tr><th colspan="2">Total Sale Amount</th><th id="dsrProductsTotal" class="text-end">—</th></tr></tfoot></table></div>
  </div></div>
  <div class="col-xl-6"><div class="card dsr-section h-100"><h2 class="dsr-section-title ui-visual-heading"><?= dsr_header_pill('Cashier Collection Summary', 'customers') ?></h2>
    <div class="table-responsive"><table class="table table-striped table-sm dsr-data-table mb-0"><tbody id="dsrCollectionSummary"></tbody></table></div>
  </div></div>
</div>
<div class="card dsr-section mb-3" id="dsrCreditSection"><h2 class="dsr-section-title ui-visual-heading dsr-credit-heading">
    <button type="button" class="btn btn-light btn-sm dsr-credit-tool" id="dsrCreditCumulative">Cumulative</button>
    <span class="dsr-credit-heading-main"><?= dsr_header_pill('Credit Sale', 'slip') ?><button type="button" id="dsrCreditOpen" class="dsr-credit-head-arrow" aria-label="Open Credit Sales Report" title="Open Credit Sales Report"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"/></svg></button></span>
    <span class="dsr-credit-tools"><button type="button" class="btn btn-light btn-sm dsr-credit-tool" data-dsr-credit-export="customer" title="Download customer-wise CSV"><i data-lucide="download"></i> Customer Report</button><button type="button" class="btn btn-light btn-sm dsr-credit-tool" data-dsr-credit-export="detail" title="Download detailed CSV"><i data-lucide="download"></i> Detailed Report</button></span>
  </h2>
  <div class="table-responsive"><table id="dsrCreditTable" class="table table-striped table-sm dsr-data-table mb-0"><thead><tr><th>SL No</th><th>Customer Name</th><th>Slip Count</th><th>Product</th><th class="text-end">Quantity</th><th class="text-end">Amount</th><th class="dsr-credit-action-col">Action</th></tr></thead><tbody id="dsrCreditRows"></tbody><tfoot><tr><th colspan="5">Total Credit Sale</th><th id="dsrCreditTotal" class="text-end">—</th><th class="dsr-credit-action-col"></th></tr></tfoot></table></div>
</div>
<div class="row g-3 mb-3">
  <div class="col-xl-6"><div class="card dsr-section h-100"><h2 class="dsr-section-title ui-visual-heading"><?= dsr_header_pill('Shortages / Excess', 'ledger') ?><button type="button" class="dsr-credit-head-arrow" data-dsr-financial-report="cashier-shortages-report.php" aria-label="Open Shortages / Excess report" title="Open Shortages / Excess report"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"/></svg></button></h2>
    <div class="table-responsive"><table id="dsrShortageTable" class="table table-striped table-sm dsr-data-table mb-0"><thead><tr><th>SL No</th><th>Cashier Name</th><th class="text-end">Amount</th></tr></thead><tbody id="dsrShortages"></tbody><tfoot><tr><th colspan="2">Total Shortages / Excess</th><th id="dsrShortagesTotal" class="text-end">—</th></tr></tfoot></table></div></div></div>
  <div class="col-xl-6"><div class="card dsr-section h-100"><h2 class="dsr-section-title ui-visual-heading"><?= dsr_header_pill('Credit Collections & Other Incomes', 'payment') ?><button type="button" class="dsr-credit-head-arrow" data-dsr-financial-report="all-incomes-report.php" aria-label="Open Credit Collections & Other Incomes report" title="Open Credit Collections & Other Incomes report"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"/></svg></button></h2>
    <div class="table-responsive"><table id="dsrIncomeTable" class="table table-striped table-sm dsr-data-table mb-0"><thead><tr><th>SL No</th><th>Income Type</th><th class="text-end">Amount</th></tr></thead><tbody id="dsrIncome"></tbody><tfoot><tr><th colspan="2">Total All Incomes Amount</th><th id="dsrIncomeTotal" class="text-end">—</th></tr></tfoot></table></div></div></div>
</div>
<div class="row g-3 mb-3 dsr-expense-row">
  <div class="col-12 col-xl-6"><div class="card dsr-section h-100"><h2 class="dsr-section-title ui-visual-heading"><?= dsr_header_pill('Office Expenses', 'payment') ?><button type="button" class="dsr-credit-head-arrow" data-dsr-financial-report="office-expense-records.php" aria-label="Open Office Expenses report" title="Open Office Expenses report"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"/></svg></button></h2>
    <div class="table-responsive"><table id="dsrOfficeExpenseTable" class="table table-striped table-sm dsr-data-table mb-0"><thead><tr><th>SL No</th><th>Expense Type</th><th class="text-end">Amount</th></tr></thead><tbody id="dsrOfficeExpenses"></tbody><tfoot><tr><th colspan="2">Total Office Expense Amount</th><th id="dsrOfficeExpenseTotal" class="text-end">—</th></tr></tfoot></table></div></div></div>
  <div class="col-12 col-xl-6"><div class="card dsr-section h-100"><h2 class="dsr-section-title ui-visual-heading"><?= dsr_header_pill('Cashier Expenses', 'payment') ?><button type="button" class="dsr-credit-head-arrow" data-dsr-financial-report="cashier-expenses.php?view=report" aria-label="Open Cashier Expenses report" title="Open Cashier Expenses report"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"/></svg></button></h2>
    <div class="table-responsive"><table id="dsrCashierExpenseTable" class="table table-striped table-sm dsr-data-table mb-0"><thead><tr><th>SL No</th><th>Particulars</th><th>Cashier Name</th><th class="text-end">Amount</th></tr></thead><tbody id="dsrCashierExpenses"></tbody><tfoot><tr><th colspan="3">Total Cashier Expense Amount</th><th id="dsrCashierExpenseTotal" class="text-end">—</th></tr></tfoot></table></div></div></div>
</div>
<div class="card dsr-section mb-3 dsr-purchases-section"><h2 class="dsr-section-title ui-visual-heading"><span class="dsr-credit-heading-main"><?= dsr_header_pill('Fuel Purchases', 'document') ?><a href="fuel-purchases.php" class="dsr-credit-head-arrow" aria-label="Open Fuel Purchases" title="Open Fuel Purchases"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"/></svg></a></span></h2>
  <div class="table-responsive"><table id="dsrPurchaseTable" class="table table-striped table-sm dsr-data-table mb-0"><thead><tr><th>Invoice No</th><th>Fuel Type</th><th class="text-end">Litres</th><th class="text-end">Amount</th><th>Vehicle No</th></tr></thead><tbody id="dsrPurchases"></tbody><tfoot><tr><th colspan="3">Total Purchase Amount</th><th id="dsrPurchaseTotal" class="text-end">—</th><th></th></tr></tfoot></table></div>
</div>
<div class="card dsr-section mb-3" id="dsrDipSection"><h2 class="dsr-section-title ui-visual-heading"><?= dsr_header_pill('Dip Summary Status', 'ledger') ?> <a href="dip-reading.php" class="btn btn-outline-primary btn-sm ms-auto ui-visual-button"><img src="<?= web_h(dsr_ui_icon('ledger')) ?>" class="dsr-button-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> Dip Reading</a></h2>
  <div class="row g-3 p-2" id="dsrDipCards"></div>
</div>
<div class="row g-3 mb-3" id="dsrPaymentsReceived">
  <div class="col-12"><div class="card dsr-section h-100"><h2 class="dsr-section-title ui-visual-heading"><?= dsr_header_pill('Payments Received (by method)', 'payment') ?></h2>
    <div class="table-responsive"><table class="table table-striped table-sm dsr-data-table mb-0"><thead><tr><th>SL No</th><th>Payment Method</th><th class="text-end">Cashier Duties</th><th class="text-end">Credit Collections</th><th class="text-end">Total Received</th><th class="text-end">Pending Cheques (not counted)</th></tr></thead><tbody id="dsrPaymentRows"></tbody><tfoot><tr><th colspan="4">Total Payments Received</th><th id="dsrPaymentsTotal" class="text-end">—</th><th id="dsrPaymentsPending" class="text-end">—</th></tr></tfoot></table></div>
    <p class="small text-muted px-3 pb-2 mb-0">Finalized duties and recorded credit collections of this day. Cashier cheques are as declared, not bank-cleared.</p></div></div>
</div>
<div class="row g-3 mb-3" id="dsrBusinessSummary">
  <div class="col-xl-6"><div class="card dsr-section h-100"><h2 class="dsr-section-title ui-visual-heading"><?= dsr_header_pill('TOTAL BUSINESS SUMMARY', 'document') ?></h2>
    <div class="table-responsive"><table class="table table-striped table-sm dsr-data-table mb-0"><tbody id="dsrBusinessRows"></tbody></table></div></div></div>
  <div class="col-xl-6"><div class="card dsr-section h-100"><h2 class="dsr-section-title ui-visual-heading"><?= dsr_header_pill('CASH BOOK', 'payment') ?><button type="button" class="dsr-credit-head-arrow" data-dsr-financial-report="day-book.php" aria-label="Open Day Book" title="Open Day Book"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"/></svg></button></h2>
    <div class="table-responsive"><table class="table table-striped table-sm dsr-data-table mb-0"><tbody id="dsrCashbookRows"></tbody></table></div>
  </div></div>
</div>
<div class="d-flex flex-wrap justify-content-center gap-2 my-3 dsr-actions">
  <button type="button" class="btn btn-success ui-visual-button" id="dsrCsv"><img src="<?= web_h(dsr_ui_icon('document')) ?>" class="dsr-button-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> Download CSV</button>
  <button type="button" class="btn btn-primary ui-visual-button" id="dsrPrint"><img src="<?= web_h(dsr_ui_icon('ledger')) ?>" class="dsr-button-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> Print / PDF</button>
  <a href="dip-reading.php" class="btn btn-outline-primary ui-visual-button"><img src="<?= web_h(dsr_ui_icon('ledger')) ?>" class="dsr-button-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> Stock Book</a>
  <button type="button" class="btn btn-danger ui-visual-button" id="dsrLockBtn" hidden title="Lock this day: nothing for this date can be added, edited, deleted or reversed anywhere"><img src="<?= web_h(dsr_ui_icon('ledger')) ?>" class="dsr-button-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> Lock DSR</button>
  <button type="button" class="btn btn-warning ui-visual-button" id="dsrUnlockBtn" hidden title="Unlock this day so everything for this date can be edited again"><img src="<?= web_h(dsr_ui_icon('ledger')) ?>" class="dsr-button-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> Unlock DSR</button>
</div>
<div id="dsrLockNote" class="alert alert-secondary py-2 small text-center" hidden></div>

<!-- DSR calendar: two reference actions. Deletion is restricted to an empty open day. -->
<div class="modal fade" id="dsrCalendarModal" tabindex="-1" aria-labelledby="dsrCalendarHeading" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title dsr-modal-heading" id="dsrCalendarHeading"><img src="<?= web_h(dsr_ui_icon('calendar')) ?>" class="dsr-modal-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> DSR Calendar</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="row g-3">
      <div class="col-lg-7"><div class="dsr-calendar-toolbar"><button type="button" id="dsrMonthPrev" class="btn btn-outline-primary" aria-label="Previous month"><i data-lucide="chevron-left"></i></button><strong id="dsrCalendarMonth"></strong><button type="button" id="dsrMonthNext" class="btn btn-outline-primary" aria-label="Next month"><i data-lucide="chevron-right"></i></button></div>
        <div class="dsr-calendar-weekdays"><span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span></div><div class="dsr-calendar-days" id="dsrCalendarDays"></div>
        <div class="dsr-calendar-key"><span><i class="dsr-legend-open"></i> Day opened</span><span><i class="dsr-legend-closed"></i> Day closed</span><span><i class="dsr-legend-selected"></i> Selected day</span></div>
      </div>
      <div class="col-lg-5"><h3 class="h5" id="dsrCalendarSelected"></h3><div id="dsrCalendarInfo" class="mb-3 text-muted small">Select a day from the calendar.</div>
        <div class="dsr-calendar-mini" id="dsrCalendarTotals"></div>
        <div class="d-flex flex-wrap gap-2 mt-3 justify-content-end"><button type="button" class="btn btn-danger ui-visual-button" id="dsrCalendarDelete"><img src="<?= web_h(dsr_ui_icon('slip')) ?>" class="dsr-button-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> Delete DSR</button><button type="button" class="btn btn-success ui-visual-button" id="dsrCalendarShow"><img src="<?= web_h(dsr_ui_icon('ledger')) ?>" class="dsr-button-image" alt="" aria-hidden="true" loading="lazy" decoding="async"> Show DSR</button></div>
      </div>
    </div></div>
  </div></div>
</div>
<?php require __DIR__.'/model/dsr-collection-modals.php'; ?>
<!-- Gun duty row action modal: four shortcuts, reference design. -->
<div class="modal fade dsr-duty-modal" id="dsrDutyModal" tabindex="-1" aria-labelledby="dsrDutyHeading" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <div class="modal-header dsr-duty-modal-header">
      <h2 class="modal-title" id="dsrDutyHeading">Duty Details</h2>
      <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    </div>
    <div class="modal-body">
      <div class="dsr-duty-actions" role="group" aria-label="Duty details actions">
        <button type="button" class="dsr-duty-action edit" data-dsr-duty-action="edit" title="Open this cashier duty in Shift Closing">
          <img src="<?= web_h(dsr_ui_icon('document')) ?>" class="dsr-duty-image" alt="" aria-hidden="true" loading="lazy" decoding="async"><span>Edit</span>
        </button>
        <button type="button" class="dsr-duty-action summary" data-dsr-duty-action="summary" title="Print duty summary">
          <img src="<?= web_h(dsr_ui_icon('document')) ?>" class="dsr-duty-image" alt="" aria-hidden="true" loading="lazy" decoding="async"><span>Summary</span>
        </button>
        <button type="button" class="dsr-duty-action detail" data-dsr-duty-action="detail" title="Print detailed duty readings">
          <img src="<?= web_h(dsr_ui_icon('ledger')) ?>" class="dsr-duty-image" alt="" aria-hidden="true" loading="lazy" decoding="async"><span>Detail</span>
        </button>
        <button type="button" class="dsr-duty-action cashier" data-dsr-duty-action="cashier" title="View cashier profile">
          <img src="<?= web_h(dsr_ui_icon('customers')) ?>" class="dsr-duty-image" alt="" aria-hidden="true" loading="lazy" decoding="async"><span>Cashier</span>
        </button>
      </div>
      <p class="dsr-duty-context" id="dsrDutyContext"></p>
    </div>
  </div></div>
</div>
</section>
<?php require __DIR__.'/include/footer.php'; ?>
</main></div>
<script>
/* Fuel Station ERP | Daily Summary Report Phase 1.
 * Display-only financial report; operational-day creation requires server permission.
 */
(function(){'use strict';
 const byId=(id)=>document.getElementById(id), API='api/dsr.php';
 const dateToday=()=>{const d=new Date();return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-');};
 const requestedDate=new URLSearchParams(location.search).get('date')||'';
 const initialDate=/^\d{4}-\d{2}-\d{2}$/.test(requestedDate)&&requestedDate<=dateToday()&&Number.isFinite(Date.parse(requestedDate))&&new Date(requestedDate).toISOString().slice(0,10)===requestedDate?requestedDate:AppRuntime.workingDate();
 const state={date:initialDate,month:initialDate.slice(0,7),calendar:[],data:null,filtersReady:false,busy:false,calendarSummaries:new Map(),calendarSummaryRequest:0,selectedDuty:null};
 const dsrRecordTables=new Map();
 const dsrGunTables=[];
 const dsrDipTables=[];
 const recordTableDefinitions=[
   ['dsrProductTable','dsrProducts',3,[1,2]],
   ['dsrCreditTable','dsrCreditRows',7,[4,5]],
   ['dsrShortageTable','dsrShortages',3,[2]],
   ['dsrIncomeTable','dsrIncome',3,[2]],
   ['dsrOfficeExpenseTable','dsrOfficeExpenses',3,[2]],
   ['dsrCashierExpenseTable','dsrCashierExpenses',4,[3]],
   ['dsrPurchaseTable','dsrPurchases',5,[2,3]]
 ];
 const dtCell=(value,type)=>{
   if(value===null||value===undefined)return '';
   if(typeof value!=='object')return type==='display'?html(value):String(value);
   if(type==='display')return String(value.html??'');
   if(type==='filter')return String(value.filter??value.sort??'');
   return value.sort??value.filter??'';
 };
 /* Reuse AppDataTable's search control, moving it into the existing
    toolbar rather than creating another input or changing the shared helper. */
 function compactTableSearch(dt){
   const controls=dt?dt._appControls:null;
   if(!controls||!controls.toolbar||!controls.searchRow)return;
   if(controls.searchRow.parentElement!==controls.toolbar){
     controls.toolbar.appendChild(controls.searchRow);
   }
 }
 function makeRecordTable(tableId,cols,numericColumns){
   const dt=window.AppDataTable.init('#'+tableId,{
     serverSide:false,processing:false,searching:true,appSearch:true,
     appSearchPlaceholder:'Search records...',autoWidth:false,
     pageLength:10,lengthMenu:[[10,25,50,100],[10,25,50,100]],
     order:[],buttons:[],
     columns:Array.from({length:cols},(_,index)=>({
       data:index,defaultContent:'',
       className:numericColumns.includes(index)?'text-end':'',
       render:(value,type)=>dtCell(value,type)
     })),
     language:{emptyTable:'No posted records for this DSR date.',zeroRecords:'No matching records found.'}
   });
   compactTableSearch(dt);
   // AppDataTable shows its loader before DataTables' initial draw but binds
   // its draw listener afterwards. Client-side DSR tables have no follow-up
   // AJAX event to dismiss that first loader, so explicitly finish init.
   window.AppDataTable.hideLoader(dt);
   return dt;
 }
 function initRecordTables(){
   if(!window.AppDataTable?.ensureAvailable?.()){
     showError('AppDataTable could not load. Showing basic DSR tables without search or pagination.');
     return;
   }
   recordTableDefinitions.forEach(([tableId,bodyId,cols,numeric])=>{
     const dt=makeRecordTable(tableId,cols,numeric);
     if(dt)dsrRecordTables.set(bodyId,dt);
   });
 }
 function reportRows(bodyId,records,colCount){
   const table=dsrRecordTables.get(bodyId);
   if(table){table.clear();if(records.length)table.rows.add(records);table.draw();return;}
   // Graceful fallback if the network blocks DataTables assets.
   td(bodyId,records.length?records.map(cells=>row(cells)).join(''):empty(colCount));
 }
 function disposeDynamicTables(tables){
   tables.forEach(dt=>{try{dt.destroy();}catch(e){console.warn('Could not release DSR table',e);}});
   tables.length=0;
 }
 function initDynamicTables(scope,kind,bucket){
   if(!window.AppDataTable?.ensureAvailable?.())return;
   byId(scope).querySelectorAll('table[data-dsr-table="'+kind+'"]').forEach(element=>{
     const dt=window.AppDataTable.init(element,{
       serverSide:false,searching:true,appSearch:true,
       appSearchPlaceholder:'Search '+(kind==='gun'?'gun duties':'tank readings')+'...',
       pageLength:10,lengthMenu:[[10,25,50,100],[10,25,50,100]],
       order:[],buttons:[],autoWidth:false,
       language:{emptyTable:kind==='gun'?'No gun duties found.':element.classList.contains('dsr-lubes-table')?'No Lubes Barrel mapping is configured for this branch.':'No dip readings recorded.',zeroRecords:'No matching records.'}
     });
     if(dt){
       compactTableSearch(dt);
       // Dynamic gun/dip tables are already rendered synchronously. Their
       // initial draw occurred before the shared helper attached its listener.
       window.AppDataTable.hideLoader(dt);
       bucket.push(dt);
     }
   });
 }
 function allReportTables(){return [...dsrRecordTables.values(),...dsrGunTables,...dsrDipTables];}
 const printLengths=new Map();
 function expandForPrint(){
   allReportTables().forEach(dt=>{
     try{if(!printLengths.has(dt))printLengths.set(dt,dt.page.len());dt.page.len(-1).draw();}catch(_e){}
   });
 }
 function restoreAfterPrint(){
   printLengths.forEach((length,dt)=>{try{dt.page.len(length).draw();}catch(_e){}});
   printLengths.clear();
 }

 const html=(v)=>String(v??'').replace(/[&<>"']/g,(c)=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const n=(v,dec=2)=>v===null||v===undefined||v===''?'—':Number(v).toLocaleString('en-IN',{minimumFractionDigits:dec,maximumFractionDigits:dec});
 const DSR_IMAGES=Object.freeze({
   gun:'document',hsd:'document',ms:'document',lubes:'document',
   tank:'document',product:'document',cashier:'customer',
   credit:'slip',shortage:'ledger',income:'payment',
   office:'payment',cashierExpense:'payment',purchase:'document',
   opening:'payment',closing:'payment',sales:'document',
   expenses:'payment',bank:'payment',cash:'payment',
   cards:'payment',other:'ledger'
 });
 const DSR_ICON_URLS=Object.freeze(<?= json_encode([
   'customer'=>dsr_ui_icon('customer'), 'customers'=>dsr_ui_icon('customers'),
   'calendar'=>dsr_ui_icon('calendar'), 'slip'=>dsr_ui_icon('slip'),
   'ledger'=>dsr_ui_icon('ledger'), 'payment'=>dsr_ui_icon('payment'),
   'search'=>dsr_ui_icon('search'), 'document'=>dsr_ui_icon('document'),
 ], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>);
 function dsrPic(key,cssClass='dsr-cell-image'){
   const imgKey=DSR_IMAGES[key]||DSR_IMAGES.other;
   return '<img src="'+html(DSR_ICON_URLS[imgKey]||DSR_ICON_URLS.document)+'" class="'+html(cssClass)+'" alt="" aria-hidden="true" loading="lazy" decoding="async">';
 }
 function dsrLabel(value,key,cssClass='dsr-cell-label',imgClass='dsr-cell-image'){
   return '<span class="'+cssClass+'">'+dsrPic(key,imgClass)+'<span>'+html(value)+'</span></span>';
 }
 function dsrSummaryKey(label){
   if(/bank|deposit|cheque|card|tender/i.test(label))return 'bank';
   if(/opening|closing|cash hand|cash received|cash baseline|cash movement/i.test(label))return 'opening';
   if(/credit|receipt/i.test(label))return 'credit';
   if(/cashier expense/i.test(label))return 'cashierExpense';
   if(/expense/i.test(label))return 'office';
   if(/purchase/i.test(label))return 'purchase';
   if(/income|collection/i.test(label))return 'income';
   if(/shortage|excess/i.test(label))return 'shortage';
   if(/sale/i.test(label))return 'sales';
   return 'other';
 }
 const money=(v)=>v===null||v===undefined?'—':'₹ '+n(v);
 const dateLabel=(v)=>{const d=new Date(String(v)+'T12:00:00');return Number.isNaN(d.getTime())?String(v):new Intl.DateTimeFormat('en-IN',{weekday:'long',day:'numeric',month:'short',year:'numeric'}).format(d);};
 const icon=()=>{try{window.lucide?.createIcons();}catch(_e){}};
 function showError(message){const el=byId('dsrAlert');el.hidden=!message;el.textContent=message||'';}
 function row(items,footer=false){return '<tr'+(footer?' class="dsr-total-row"':'')+'>'+items.map(i=>'<td'+(i.right?' class="text-end"':'')+(i.span?' colspan="'+Number(i.span)+'"':'')+(i.sort!==undefined&&i.sort!==null?' data-order="'+html(i.sort)+'"':'')+'>'+i.html+'</td>').join('')+'</tr>';}

 const text=(v)=>({html:html(v),sort:String(v??''),filter:String(v??'')}),
   num=(v,dec=2)=>({html:n(v,dec),sort:v===null||v===undefined?'':Number(v),filter:n(v,dec),right:true}),
   rupees=(v)=>({html:money(v),sort:v===null||v===undefined?'':Number(v),filter:money(v),right:true});

 function empty(columns,label='No posted records for this DSR date.'){
   return '<tr><td class="text-center text-muted py-3" colspan="'+columns+'">'+html(label)+'</td></tr>';
 }
 const td=(id,value)=>{byId(id).innerHTML=value;};
 function renderGunRows(d){
   disposeDynamicTables(dsrGunTables);
   const byFuel={};(d.gun_rows||[]).forEach(g=>(byFuel[g.fuel]??=[]).push(g));
   const head=['Gun Name','Cashier / Shift','Opening','Closing','Testing','Price','Litres Sold','Amount'];
   let out='';
   const order=Object.keys(byFuel).sort((a,b)=>a.localeCompare(b));
   for(const fuel of order){
     const rows=byFuel[fuel],totals=rows.reduce((t,g)=>{
       if(g.litres!==null){t.litres+=Number(g.litres);t.testing+=Number(g.testing||0);t.valid++;}
       if(g.amount!==null)t.amount+=Number(g.amount);else if(g.litres!==null)t.noAmount++;
       return t;
     },{litres:0,testing:0,amount:0,valid:0,noAmount:0});
     const shade=/\b(MS|PETROL)\b/i.test(fuel)?'ms':/\b(HSD|DIESEL)\b/i.test(fuel)?'hsd':'other';
     out+='<div class="dsr-fuel-title '+shade+'"><span class="dsr-header-pill">'+dsrPic(shade==='ms'?'ms':shade==='hsd'?'hsd':'gun','dsr-header-pill-image')+'<span class="dsr-header-pill-text">'+html(fuel)+'</span></span></div>';
     out+='<div class="table-responsive"><table data-dsr-table="gun" class="table table-striped table-sm dsr-data-table mb-0"><thead><tr>'+head.map(h=>'<th'+(['Opening','Closing','Testing','Price','Litres Sold','Amount'].includes(h)?' class="text-end"':'')+'>'+h+'</th>').join('')+'</tr></thead><tbody>';
     rows.forEach(g=>{
       const action='<button type="button" class="dsr-duty-trigger" data-dsr-assignment="'+Number(g.assignment_id)+'" aria-label="Duty Details of '+html(g.cashier)+'" title="Duty Details of '+html(g.cashier)+'"><i data-lucide="ellipsis-vertical" aria-hidden="true"></i></button>';
       out+=row([{html:dsrLabel(g.gun,'gun')},{html:'<div class="dsr-duty-name">'+action+dsrPic('cashier','dsr-cell-image')+'<span>'+html(g.cashier)+'<span class="dsr-subcell d-block">'+html(g.shift)+'</span></span></div>'},num(g.opening,3),num(g.closing,3),num(g.testing,3),rupees(g.price),num(g.litres,3),rupees(g.amount)]);
     });
     out+='</tbody><tfoot>';
     out+=row([{html:'<strong>Total</strong>',span:4},{html:'<strong>'+n(totals.valid?totals.testing:null,3)+'</strong>',right:true},text(''),{html:'<strong>'+n(totals.valid?totals.litres:null,3)+'</strong>',right:true},{html:'<strong>'+money(totals.valid&&!totals.noAmount?totals.amount:null)+'</strong>',right:true}],true);
     out+='</tfoot></table></div>';
   }
   if(!out)out='<p class="text-muted mb-0">No gun assignments match the selected date, shift and cashier.</p>';
   td('dsrFuelGroups',out);
   initDynamicTables('dsrFuelGroups','gun',dsrGunTables);
 }

 function openDutyDetails(assignmentId){
   const record=(state.data?.gun_rows||[]).find(g=>Number(g.assignment_id)===Number(assignmentId));
   if(!record||!record.shift_ref){showError('This cashier duty is unavailable. Refresh DSR.');return;}
   state.selectedDuty=record;
   byId('dsrDutyHeading').textContent='Duty Details Of '+String(record.cashier||'Cashier');
   byId('dsrDutyContext').textContent=''+dateLabel(state.date)+'  •  '+String(record.shift||'Shift')+(record.final?'  •  Finalized':'  •  Pending finalization');
   bootstrap.Modal.getOrCreateInstance(byId('dsrDutyModal')).show();icon();
 }
 function dutyRows(){
   const selected=state.selectedDuty;
   if(!selected||!state.data)return [];
   return (state.data.gun_rows||[]).filter(g=>g.shift_ref===selected.shift_ref);
 }
 // The rows are the exact DSR values; never recompute missing/unfinalized totals as zero.
 function buildDutyPrint(detailed){
   const selected=state.selectedDuty;
   const items=dutyRows();
   if(!selected||!items.length)throw new Error('No duty records available. Refresh DSR.');
   const valid=items.filter(g=>g.final&&g.litres!==null&&g.amount!==null);
   const hasPending=valid.length!==items.length;
   const sum=(field)=>items.reduce((total,g)=>g.final&&g[field]!==null?total+Number(g[field]):total,0);
   const safe=(value)=>html(String(value??'—'));
   const tbody=detailed
     ? items.map(g=>'<tr>'+[
         safe(g.gun),safe(g.fuel),safe(g.opening===null?'—':Number(g.opening).toFixed(3)),
         safe(g.closing===null?'—':Number(g.closing).toFixed(3)),safe(g.testing===null?'—':n(g.testing,3)),
         safe(g.price===null?'—':money(g.price)),safe(g.litres===null?'Pending':n(g.litres,3)),
         safe(g.amount===null?'Pending':money(g.amount))
       ].map(s=>'<td>'+s+'</td>').join('')+'</tr>').join('')
     : (()=>{
         const fuelNames=[...new Set(items.map(g=>String(g.fuel||'Other')))];
         return fuelNames.map(fuel=>{
           const list=items.filter(g=>String(g.fuel||'Other')===fuel);
           const ready=list.filter(g=>g.final&&g.litres!==null&&g.amount!==null);
           const mixed=ready.length!==list.length;
           const volume=ready.reduce((t,g)=>t+Number(g.litres),0);
           const amt=ready.reduce((t,g)=>t+Number(g.amount),0);
           return '<tr><td>'+safe(fuel)+'</td><td>'+list.length+'</td><td>'+safe(mixed?'Pending':n(volume,3))+'</td><td>'+safe(mixed?'Pending':money(amt))+'</td></tr>';
         }).join('');
       })();
   const cols=detailed?['Gun','Fuel','Opening','Closing','Testing','Price','Litres Sold','Amount']:['Fuel','Guns','Litres Sold','Amount'];
   const title=detailed?'Duty Detail':'Duty Summary';
   const totals=hasPending?'<p><strong>Finalized totals:</strong> '+valid.length+' of '+items.length+' gun(s) complete. Full duty total is unavailable.</p>':
          '<p><strong>Total:</strong> '+n(sum('litres'),3)+' Ltr | '+money(sum('amount'))+'</p>';
   return '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>'+safe(title+' - '+selected.cashier)+'</title>'+
      '<style>body{font-family:Arial,sans-serif;color:#171b20;margin:24px;font-size:12px}h1{text-align:center;font-size:20px;margin:0 0 14px}p{margin:7px 0}table{width:100%;border-collapse:collapse;margin-top:14px}th,td{border:1px solid #a2a9b1;padding:7px;text-align:left}th{background:#e8edf5}td:nth-last-child(-n+2),th:nth-last-child(-n+2){text-align:right}@page{size:A4;margin:12mm}@media print{button{display:none}}</style></head><body>'+
      '<h1>'+safe(title)+'</h1><p><b>Cashier:</b> '+safe(selected.cashier)+'</p><p><b>DSR Date:</b> '+safe(dateLabel(state.date))+'</p><p><b>Shift:</b> '+safe(selected.shift)+'</p>'+
      '<table><thead><tr>'+cols.map(c=>'<th>'+safe(c)+'</th>').join('')+'</tr></thead><tbody>'+tbody+'</tbody></table>'+totals+'</body></html>';
 }
 function printDuty(detailed){
   const d=state.selectedDuty;
   // Summary uses the same one-page sheet as the Cashier Duty History page. Users without History access, or duties
   // that are not finalized, fall back to the fuel-only sheet below.
   if(!detailed&&d&&d.shift_ref&&window.DutyPrint){
     const w=window.open('about:blank','_blank');
     if(!w){showError('Allow pop-ups to print the duty report.');return;}
     w.document.write('<p style="font:16px Arial;padding:20px">Preparing duty summary…</p>');w.document.close();
     App.api('api/cashier-duty-history.php?operation=details&shift_ref='+encodeURIComponent(d.shift_ref))
       .then(res=>{const x=res.data||{};if(!x.finalized)throw new Error('not finalized');return window.DutyPrint.show(w,x,false);})
       .catch(()=>{try{w.document.open();w.document.write(buildDutyPrint(false));w.document.close();w.focus();w.print();}catch(e){w.close();showError(e.message||'Duty details are unavailable.');}});
     return;
   }
   let markup;
   try{markup=buildDutyPrint(detailed);}catch(e){showError(e.message||'Duty details are unavailable.');return;}
   const w=window.open('about:blank','_blank');
   if(!w){showError('Allow pop-ups to print the duty report.');return;}
   w.document.open();w.document.write(markup);w.document.close();w.focus();w.print();
 }
 function handleDutyAction(action){
   const d=state.selectedDuty;
   if(!d)return;
   if(action==='summary'||action==='detail'){printDuty(action==='detail');return;}
   if(action==='edit'&&d.shift_ref){
     // The shift-closing page decides which inputs a finalized duty permits editing.
     window.location.href='cashier-shift-closing.php?shift_ref='+encodeURIComponent(d.shift_ref);
   } else if(action==='cashier'&&d.employee_ref){
     window.location.href='employee-view.php?ref='+encodeURIComponent(d.employee_ref);
   }
 }

 function renderProduct(d){
   reportRows('dsrProducts',(d.product_sales||[]).map(x=>[{html:dsrLabel(x.name,'product'),sort:String(x.name??''),filter:String(x.name??'')},num(x.quantity,3),rupees(x.amount)]),3);
   td('dsrProductsTotal',money(d.summary.sales));
 }
 function summaryTable(pairs){return pairs.map(p=>row([{html:dsrLabel(p[0],dsrSummaryKey(p[0]),'dsr-summary-label','dsr-summary-image')},rupees(p[1])],p[2]===true)).join('');}
 const collectionArrow='<span class="dsr-collection-arrow" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m9 6 6 6-6 6"/></svg></span>';
 function collectionSummaryRow(label,value,key,footer=false){
   const labelHtml=dsrLabel(label,dsrSummaryKey(label),'dsr-summary-label','dsr-summary-image');
   return row([{html:key?'<button type="button" class="dsr-collection-trigger" data-dsr-collection="'+key+'" aria-label="View '+html(label)+' details">'+labelHtml+collectionArrow+'</button>':labelHtml},rupees(value)],footer);
 }
 const collectionConfig={
   cash:{title:'Cash Received From Duties',image:'payment.webp',report:'dsr-collection-report.php?type=cash'},
   credit:{title:'Credit Sale Total',image:'credit-slip.webp',report:'credit-sales-report.php'},
   cheque:{title:'Cheque Sale Total',image:'payment.webp',report:'dsr-collection-report.php?type=cheque'},
   shortage:{title:'Cashier Shortages',image:'ledger.webp',report:'cashier-shortages-report.php'},
   expense:{title:'Cashier Expenses',image:'payment.webp',report:'cashier-expenses.php?view=report'},
   sales:{title:'Total Sale Amount',image:'document.webp'},
   direct:{title:'Direct Sale Amount',image:'document.webp'},
   receipts:{title:'Credit Collections',image:'payment.webp',report:'credit-payments.php'},
   income:{title:'Other Incomes',image:'payment.webp',report:'all-incomes-report.php'},
   cashIncome:{title:'All Incomes (Cash)',image:'payment.webp',report:'all-incomes-report.php'},
   office:{title:'Office Expenses',image:'payment.webp',report:'office-expense-records.php'},
   cashOffice:{title:'Office Expenses (Cash)',image:'payment.webp',report:'office-expense-records.php'},
   bank:{title:'Cash Deposit To Bank',image:'payment.webp',report:'day-book.php#dbkBankLedger'},
   cashbook:{title:'Cash Book',image:'ledger.webp'}
 };
 function detailDate(value){
   if(!value)return '—';const parts=String(value).split(' '),date=parts[0].split('-');
   return date.length===3?date.reverse().join('-')+(parts[1]?' '+parts[1]:''):String(value);
 }
 function collectionTable(title,headers,rows,amountIndex,total,notes=''){
   let out='<section class="dsr-collection-section">';
   if(title)out+='<h3 class="dsr-collection-subtitle">'+html(title)+'</h3>';
   out+='<div class="table-responsive"><table class="table table-striped table-sm dsr-data-table mb-0"><thead><tr>'+headers.map((h,i)=>'<th'+(i===amountIndex?' class="text-end"':'')+'>'+html(h)+'</th>').join('')+'</tr></thead><tbody>';
   out+=rows.length?rows.map((r,i)=>row([text(i+1),...r])).join(''):empty(headers.length,'No Entries Here');
   out+='</tbody>';
   if(total!==undefined){
     const cells=[{html:'Total Amount',span:amountIndex},rupees(total)];
     if(headers.length>amountIndex+1)cells.push({html:'',span:headers.length-amountIndex-1});
     out+='<tfoot>'+row(cells,true)+'</tfoot>';
   }
   out+='</table></div>';
   if(notes)out+='<p class="small text-muted mt-2 mb-0">'+html(notes)+'</p>';
   return out+'</section>';
 }
 function openCollectionDetails(key){
   const cfg=collectionConfig[key],d=state.data;
   if(!cfg||!d||state.busy||d.date!==state.date)return;
   const details=d.collection_details;
   byId('dsrCollectionTitle').textContent=cfg.title;
   byId('dsrCollectionIcon').src='assets/img/common/'+cfg.image;
   const reportLink=byId('dsrCollectionReport');
   reportLink.hidden=!cfg.report;
   delete reportLink.dataset.reportUrl;
   reportLink.removeAttribute('href');
   if(cfg.report){
     const reportUrl=new URL(cfg.report,window.location.href);
     reportUrl.searchParams.set('date',d.date);
     reportLink.href=reportUrl.href;
     reportLink.dataset.reportUrl=reportUrl.href;
     reportLink.title='Open '+cfg.title+' report';
     reportLink.setAttribute('aria-label',reportLink.title);
   }
   byId('dsrCollectionDate').textContent=dateLabel(d.date);
   let out='';
   if(['sales','direct','receipts','income','cashIncome','office','cashOffice','bank','cashbook'].includes(key)){
     out=businessDetail(key,d);
   }else if(!details){out='<p class="text-muted text-center">Collection details are unavailable. Update the DSR API.</p>';}
   else {
     const cash=details.cash||[],credit=details.credit||[],cheque=details.cheque||[],shortage=details.shortage||[],expense=details.expense||[];
     const expenseRows=expense.map(x=>[text(x.cashier),text(x.name),rupees(x.amount),text(x.notes||'—')]);
     const shortageRows=shortage.map(x=>[text(x.cashier),rupees(x.amount),text(x.notes||'—')]);
     if(key==='cash'){
       out=collectionTable('Cash Deposit To Office',['SL No','Cashier Name','Amount','Notes'],cash.map(x=>[text(x.cashier),rupees(x.amount),text(x.notes||'—')]),2,d.cash_handover);
       out+=collectionTable('Cashier Expense',['SL No','Cashier Name','Expense Type','Amount','Notes'],expenseRows,3,d.summary.cashier_expenses);
       out+=collectionTable('Cashier Shortage',['SL No','Cashier Name','Shortage Amount','Notes'],shortageRows,2,d.summary.shortage);
     }else if(key==='credit'){
       out=collectionTable('',creditDetailHeaders,creditDetailsRows(credit),6,d.summary.credit_sales);
     }else if(key==='cheque'){
       out=collectionTable('',['SL No','Date & Time','Cashier Name','Party Name','Bank Name','Cheque No','Amount','Cheque Date','Notes'],cheque.map(x=>[text(detailDate(x.recorded_at)),text(x.cashier),text(x.party||'—'),text(x.bank||'—'),text(x.reference||'—'),rupees(x.amount),text(detailDate(x.date)),text(x.notes||'—')]),6,d.summary.cheque_sales,'Finalized duty cheque declarations; not bank-cleared amounts.');
     }else if(key==='shortage'){
       out=collectionTable('',['SL No','Date','Cashier Name','Shortage Amount','Balance','Notes'],shortage.map(x=>[text(detailDate(x.date)),text(x.cashier),rupees(x.amount),rupees(x.balance),text(x.notes||'—')]),3,d.summary.shortage,'Outstanding recovery balances are not available in the current database.');
     }else if(key==='expense'){
       out=collectionTable('',['SL No','Date','Cashier Name','Expenses Name','Amount','Notes'],expense.map(x=>[text(detailDate(x.date)),text(x.cashier),text(x.name),rupees(x.amount),text(x.notes||'—')]),4,d.summary.cashier_expenses);
     }
   }
   byId('dsrCollectionDetails').innerHTML=out;
   bootstrap.Modal.getOrCreateInstance(byId('dsrCollectionModal')).show();
 }
 function renderCollections(d){
   const gross=d.cash_handover??0;
   td('dsrCollectionSummary',[
     collectionSummaryRow('Cash Received From Duties',d.day_id?gross:null,'cash'),
     collectionSummaryRow('Credit Sale Total',d.summary.credit_sales,'credit'),
     collectionSummaryRow('Cheque Sale Total',d.summary.cheque_sales,'cheque'),
     collectionSummaryRow('Recorded Cash Handovers (gross)',d.day_id?gross:null,null,true),
     collectionSummaryRow('Cashier Shortages',d.summary.shortage,'shortage'),
     collectionSummaryRow('Cashier Expenses',d.summary.cashier_expenses,'expense'),
     collectionSummaryRow('Net Collection (pending reconciliation)',null,null,true)
   ].join(''));
 }
 function creditAction(group,customer){
   return '<button type="button" class="dsr-collection-trigger'+(customer?' dsr-credit-customer':'')+'" data-dsr-credit-group="'+html(group.group_id??'')+'" aria-label="View credit slips for '+html(group.customer)+'">'+(customer?dsrLabel(group.customer,'credit'):collectionArrow)+'</button>';
 }
 function renderCredit(d){
   const rows=d.credit||[];
   reportRows('dsrCreditRows',rows.map((r,i)=>[text(i+1),{html:creditAction(r,true),sort:String(r.customer??''),filter:String(r.customer??'')},text(r.count),text(r.products),num(r.quantity,3),rupees(r.amount),{html:creditAction(r,false),sort:'',filter:''}]),7);
   td('dsrCreditTotal',money(d.summary.credit_sales));
 }
 let creditView=null, creditRequest=0;
 const dailyCredit=()=>{
   const d=state.data;if(!d||state.busy||d.date!==state.date)return null;
   return {from:d.date,to:d.date,credit:d.credit||[],details:d.collection_details?.credit||[],total:d.summary.credit_sales??0};
 };
 const creditDetailHeaders=['SL No','Date','Customer Name','Slip No','Product','Qty','Amount','Driver Name','Cashier Name','Veh No'];
 const creditGroupHeaders=['SL No','Customer Name','Slip Count','Product','Quantity','Amount','Action'];
 const creditDetailsRows=rows=>rows.map(x=>[text(detailDate(x.date)),text(x.customer),text(x.issue_no),text(x.fuel_name),num(x.quantity,3),rupees(x.amount),text(x.driver_name||'—'),text(x.cashier||'—'),text(x.vehicle_no||'—')]);
 const creditTotal=rows=>Math.round(rows.reduce((a,x)=>a+Number(x.amount||0),0)*100)/100;
 function creditReportUrl(data,group){
   const url=new URL('credit-sales-report.php',location.href);
   url.searchParams.set('from',data.from);url.searchParams.set('to',data.to);
   if(data.from===data.to)url.searchParams.set('date',data.from);
   if(group?.group_id)url.searchParams.set('group_id',group.group_id);return url.href;
 }
 function drawCreditModal(){
   if(!creditView?.data)return;
   const {data,groupId,cumulative,grouped}=creditView;
   const group=data.credit.find(x=>String(x.group_id)===String(groupId));
   const details=groupId===null?data.details:data.details.filter(x=>String(x.group_id)===String(groupId));
   const title=(cumulative?'Cumulative Credit Sale':'Credit Sale')+(group?' — '+group.customer:'');
   byId('dsrCreditModalTitle').textContent=title;
   byId('dsrCreditModalDate').textContent=data.from===data.to?dateLabel(data.from):dateLabel(data.from)+' – '+dateLabel(data.to);
   byId('dsrCreditBack').hidden=!cumulative||grouped;
   byId('dsrCreditModalReport').href=creditReportUrl(data,group);
   byId('dsrCreditModalReport').hidden=false;
   const rows=data.credit.map(r=>[{html:creditAction(r,true)},text(r.count),text(r.products),num(r.quantity,3),rupees(r.amount),{html:creditAction(r,false)}]);
   byId('dsrCreditModalBody').innerHTML=grouped?collectionTable('',creditGroupHeaders,rows,5,data.total):collectionTable('',creditDetailHeaders,creditDetailsRows(details),6,creditTotal(details));
   byId('dsrCreditModalCustomerExport').disabled=false;byId('dsrCreditModalDetailExport').disabled=false;
 }
 function openCreditModal(groupId=null,cumulative=false){
   const data=dailyCredit();if(!data)return;
   if(groupId!==null&&!data.credit.some(x=>String(x.group_id)===String(groupId)))return;
   creditRequest++;creditView={data,groupId,cumulative,grouped:false};
   byId('dsrCreditRange').hidden=!cumulative;
   bootstrap.Modal.getOrCreateInstance(byId('dsrCreditModal')).show();
   if(cumulative){
     byId('dsrCreditFrom').value=data.to.slice(0,7)+'-01';byId('dsrCreditTo').value=data.to;
     byId('dsrCreditFrom').max=dateToday();byId('dsrCreditTo').max=dateToday();
     loadCreditRange();
   }else drawCreditModal();
 }
 async function loadCreditRange(){
   const from=byId('dsrCreditFrom').value,to=byId('dsrCreditTo').value;
   const token=++creditRequest;
   creditView={data:null,groupId:null,cumulative:true,grouped:true};
   byId('dsrCreditModalTitle').textContent='Cumulative Credit Sale';byId('dsrCreditModalDate').textContent='';
   byId('dsrCreditBack').hidden=true;byId('dsrCreditModalReport').hidden=true;
   byId('dsrCreditModalCustomerExport').disabled=true;byId('dsrCreditModalDetailExport').disabled=true;
   const body=byId('dsrCreditModalBody');
   if(!from||!to||from>to||to>dateToday()||from<'2000-01-01'||(Date.parse(to)-Date.parse(from))/86400000>365){body.textContent='Select a valid date range of up to 366 days.';return;}
   body.textContent='Loading cumulative credit sales…';byId('dsrCreditRangeShow').disabled=true;
   try{
     const result=await App.api(API+'?'+new URLSearchParams({operation:'credit_range',from,to}));
     if(token!==creditRequest)return;
     creditView.data=result.data;drawCreditModal();
   }catch(e){if(token===creditRequest)body.textContent=e.message||'Unable to load cumulative credit sales.';}
   finally{if(token===creditRequest)byId('dsrCreditRangeShow').disabled=false;}
 }
 function creditCsv(kind,modal=false){
   const data=modal?creditView?.data:dailyCredit();if(!data)return;
   const groupId=modal?creditView.groupId:null;
   const groups=groupId===null?data.credit:data.credit.filter(x=>String(x.group_id)===String(groupId));
   const details=groupId===null?data.details:data.details.filter(x=>String(x.group_id)===String(groupId));
   const isCustomer=kind==='customer';
   const lines=[[isCustomer?'Customer Credit Sale Report':'Detailed Credit Sale Report',data.from,data.to],isCustomer?creditGroupHeaders.slice(0,-1):creditDetailHeaders];
   if(isCustomer)groups.forEach((x,i)=>lines.push([i+1,x.customer,Number(x.count),x.products,Number(x.quantity),Number(x.amount).toFixed(2)]));
   else details.forEach((x,i)=>lines.push([i+1,x.date,x.customer,x.issue_no,x.fuel_name,Number(x.quantity),Number(x.amount).toFixed(2),x.driver_name,x.cashier,x.vehicle_no]));
   lines.push(isCustomer?['','Total Credit Sale','','','',creditTotal(details).toFixed(2)]:['','Total Credit Sale','','','','',creditTotal(details).toFixed(2)]);
   // Protect Excel/Sheets from formula injection in customer-entered text.
   const cell=v=>{let val=String(v??'');if(typeof v==='string'&&/^[\s]*[=+@-]/.test(val))val="'"+val;return '"'+val.replaceAll('"','""')+'"';};
   const url=URL.createObjectURL(new Blob(['\ufeff'+lines.map(cols=>cols.map(cell).join(',')).join('\r\n')],{type:'text/csv;charset=utf-8;'}));
   const link=document.createElement('a');link.href=url;link.download='Credit-Sale-'+kind+'-'+data.from+(data.from===data.to?'':'-to-'+data.to)+'.csv';document.body.appendChild(link);link.click();link.remove();setTimeout(()=>URL.revokeObjectURL(url),1000);
 }
 function renderShortages(d){
   const grouped=new Map();for(const x of d.shortages||[]){const key=String(x.employee_id??x.cashier);const g=grouped.get(key)||{cashier:x.cashier,difference:0};g.difference+=Number(x.difference||0);grouped.set(key,g);}
   reportRows('dsrShortages',[...grouped.values()].map((x,i)=>[i+1,{html:dsrLabel(x.cashier,'shortage'),sort:String(x.cashier??''),filter:String(x.cashier??'')},rupees(x.difference)]),3);
   td('dsrShortagesTotal',money(d.day_id?Number(d.summary.excess||0)-Number(d.summary.shortage||0):null));
 }
 function renderIncome(d){
   const entries=new Map();const add=(key,label,amount)=>{const x=entries.get(key)||{label,amount:0};x.amount+=Number(amount||0);entries.set(key,x);};
   for(const c of d.collections||[])add('credit','Credit Customer Collections',c.amount);
   for(const i of d.income||[])add('income:'+i.name,i.name,i.amount);
   reportRows('dsrIncome',[...entries.values()].map((x,i)=>[i+1,{html:dsrLabel(x.label,'income'),sort:x.label,filter:x.label},rupees(x.amount)]),3);
   td('dsrIncomeTotal',money(d.day_id&&d.summary.other_income!=null?Number(d.summary.other_income)+Number(d.summary.credit_collections||0):null));
 }
 function renderExpense(d){
   const all=d.expenses||[],office=all.filter(x=>x.employee_shift_id===null),cashier=all.filter(x=>x.employee_shift_id!==null);
   reportRows('dsrOfficeExpenses',office.map((x,i)=>[i+1,{html:dsrLabel(x.name,'office'),sort:String(x.name??''),filter:String(x.name??'')},rupees(x.amount)]),3);
   reportRows('dsrCashierExpenses',cashier.map((x,i)=>[i+1,{html:dsrLabel(x.name,'cashierExpense'),sort:String(x.name??''),filter:String(x.name??'')},text(x.cashier),rupees(x.amount)]),4);
   td('dsrOfficeExpenseTotal',money(d.summary.office_expenses));
   td('dsrCashierExpenseTotal',money(d.summary.cashier_expenses));
 }
 function renderPurchases(d){
   const a=d.purchases||[];
   reportRows('dsrPurchases',a.map(x=>[{html:dsrLabel(x.invoice_no,'purchase'),sort:String(x.invoice_no??''),filter:String(x.invoice_no??'')},text(x.fuel_name),num(x.quantity,3),rupees(x.amount),text(x.vehicle_no||'—')]),5);
   td('dsrPurchaseTotal',money(d.summary.purchases));
 }
 function renderDip(d){
   disposeDynamicTables(dsrDipTables);
   const map={};(d.dip||[]).forEach(x=>(map[x.fuel]??=[]).push(x));
   const container=byId('dsrDipCards');let out='';
   const fuels=Object.keys(map).sort((a,b)=>{
     const rank=(v)=>/\b(HSD|DIESEL)\b/i.test(v)?0:/\b(MS|PETROL)\b/i.test(v)?1:2;
     return rank(a)-rank(b)||a.localeCompare(b);
   });
   for(const fuel of fuels){
     const rows=map[fuel];const typ=/\b(MS|PETROL)\b/i.test(fuel)?'ms':/\b(HSD|DIESEL)\b/i.test(fuel)?'hsd':'other';
     out+='<div class="col-12 col-xl-6"><div class="card dsr-dip-card dsr-dip-'+typ+' h-100"><div class="dsr-fuel-title"><span class="dsr-header-pill">'+dsrPic(typ==='ms'?'ms':typ==='hsd'?'hsd':'tank','dsr-header-pill-image')+'<span class="dsr-header-pill-text">'+html(fuel)+'</span></span></div><div class="table-responsive"><table data-dsr-table="dip" class="table table-sm dsr-data-table mb-0 dsr-dip-table"><colgroup><col style="width:40%"><col style="width:20%"><col style="width:20%"><col style="width:20%"></colgroup><thead><tr><th>Tank Name</th><th class="text-end">Opening</th><th class="text-end">Purchase</th><th class="text-end">Closing</th></tr></thead><tbody>';
     rows.forEach(x=>{out+=row([{html:dsrLabel(x.tank,'tank'),sort:String(x.tank??''),filter:String(x.tank??'')},num(x.opening,3),num(x.purchase,3),num(x.closing,3)]);});
     const complete=rows.every(x=>x.opening!==null&&x.closing!==null);
     const opening=complete?rows.reduce((t,x)=>t+Number(x.opening),0):null;
     const closing=complete?rows.reduce((t,x)=>t+Number(x.closing),0):null;
     const purchase=rows.reduce((t,x)=>t+Number(x.purchase),0);
     out+='</tbody><tfoot>';
     out+=row([text('Total'),num(opening,3),num(purchase,3),num(closing,3)],true);
     const allGun=rows.every(x=>x.gun_sales!==null);
     const gunSale=allGun?rows.reduce((t,x)=>t+Number(x.gun_sales),0):null;
     const gunTest=allGun?rows.reduce((t,x)=>t+Number(x.testing||0),0):null;
     const dipSale=complete?opening+purchase-closing:null;
     out+=row([{html:'Sales As Per Tank Dip',span:3},num(dipSale,3)]);
     out+=row([{html:'Sales From Finalized Guns',span:3},num(gunSale,3)]);
     out+=row([{html:'Testing Litres From Guns',span:3},num(gunTest,3)]);
     out+=row([{html:'Measured Variation (Dip − Gun)',span:3},num(dipSale!==null&&gunSale!==null?dipSale-gunSale:null,3)],true);
     out+='</tfoot></table></div></div></div>';
   }
   // Lubricant barrels live in app_settings + lube_products, not fuel_tanks.
   // Never label lubricant pieces as litres or infer a historical dip from current stock.
   const barrels=d.lube_barrels||[];
   out+='<div class="col-12 col-xl-6"><div class="card dsr-dip-card dsr-dip-lubes h-100"><div class="dsr-fuel-title"><span class="dsr-header-pill">'+dsrPic('lubes','dsr-header-pill-image')+'<span class="dsr-header-pill-text">Lubes Barrel</span></span></div><div class="table-responsive"><table data-dsr-table="dip" class="table table-sm dsr-data-table dsr-lubes-table mb-0"><colgroup><col style="width:40%"><col style="width:38%"><col style="width:22%"></colgroup><thead><tr><th>Barrel Name</th><th>Mapped Lube Product</th><th>Dip Stock</th></tr></thead><tbody>';
   if(barrels.length){
     barrels.forEach(x=>{out+=row([{html:dsrLabel(x.name,'lubes'),sort:String(x.name??''),filter:String(x.name??'')},text(x.product),text('—')]);});
   }else{
     // DataTables needs an empty tbody; preserve the original message in fallback mode.
     if(!window.AppDataTable?.init)out+=empty(3,'No Lubes Barrel mapping is configured for this branch.');
   }
   out+='</tbody></table></div><p class="dsr-dip-note">Lubes inventory uses product stock units, not fuel tank dip litres. A measured barrel opening/closing reading is not recorded in this DSR source. Refer to Lubes Inventory for quantities.</p></div></div>';
   container.innerHTML=out;
   initDynamicTables('dsrDipCards','dip',dsrDipTables);
 }

 // These are read-only details for the same selected branch and operational day.
 const officeCashValue=(d)=>d.cash_office_expenses==null?null:-Number(d.cash_office_expenses);
 function businessDetail(key,d){
   const sm=d.summary||{}, details=d.business_details||{};
   const unavailable=message=>'<p class="text-muted text-center py-3 mb-0">'+html(message)+'</p>';
   if(!d.day_id&&key!=='bank'&&key!=='cashbook')return unavailable('This DSR date has not been opened.');
   const notes=x=>text(x.notes||'—');
   if(key==='sales'||key==='direct'){
     const rows=key==='sales'?d.product_sales:details.direct_sales;
     if(!Array.isArray(rows))return unavailable('Direct sale details require the DSR API detail update.');
     return collectionTable('', ['SL No','Product','Quantity','Amount'],rows.map(x=>[text(x.name),num(x.quantity,3),rupees(x.amount)]),3,key==='sales'?sm.sales:sm.direct_sales,key==='direct'?'Direct sales include all payment modes. Credit receipts are not new sales.':'Product sales as recorded by the DSR.');
   }
   if(key==='receipts'){
     return collectionTable('', ['SL No','Receipt No','Date & Time','Customer Name','Amount'],(d.collections||[]).map(x=>[text(x.receipt_no),text(detailDate(x.received_at)),text(x.customer),rupees(x.amount)]),4,sm.credit_collections);
   }
   if(key==='income'||key==='cashIncome'){
     if(d.day_id&&sm.other_income==null)return unavailable('Other income records are unavailable in the current data source.');
     const rows=Array.isArray(details.income)?details.income:(d.income||[]);
     const cashOnly=key==='cashIncome';
     const filtered=cashOnly?rows.filter(x=>String(x.method_code||'').toUpperCase()==='CASH'):rows;
     return collectionTable('', ['SL No','Recorded By','Income Type','Mode','Amount','Notes'],filtered.map(x=>[text(x.received_by||'—'),text(x.name),text(x.method_name||x.method_code||'—'),rupees(x.amount),notes(x)]),4,cashOnly?d.cash_income:sm.other_income,Array.isArray(details.income)?'':'Recorded user and notes are available after applying the DSR API detail update.');
   }
   if(key==='office'||key==='cashOffice'){
     const cashOnly=key==='cashOffice';
     if(cashOnly&&!Array.isArray(details.cash_office))return unavailable('Cash-paid expense details are not available in this API response. Apply the DSR API detail update.');
     const rows=cashOnly?details.cash_office:(Array.isArray(details.office)?details.office:(d.expenses||[]).filter(x=>x.employee_shift_id===null));
     return collectionTable('', ['SL No','Office Expense Type','Amount','Payment Type','Notes'],rows.map(x=>[text(x.name),rupees(x.amount),text(x.payment_type||'—'),notes(x)]),2,cashOnly?d.cash_office_expenses:sm.office_expenses,cashOnly?'Only the cash portion of each expense is included.':'');
   }
   if(key==='bank'){if(!d.day_book_deposits?.deposit_installed)return unavailable('Bank deposit records are unavailable. Open Day Book to check setup.');const rows=(d.day_book_deposits.deposits||[]).filter(x=>Number(x.status)===1);return collectionTable('', ['SL No','Bank','Amount','Transaction ID','Notes'],rows.map(x=>[text(x.bank_name),rupees(x.amount),text(x.transaction_id),notes(x)]),2,d.day_book_deposits.deposit_total);}
   if(key==='cashbook'){
     const rows=[['Opening Cash Baseline',d.opening_cash],['Cash Received From Duties',d.cash_handover],['Other Incomes (Cash)',d.cash_income],['Office Expenses Paid in Cash',officeCashValue(d)],['Bank Deposits (unlinked)',null],['Provisional Cash Movement Balance',d.cash_provisional]];
     return collectionTable('', ['SL No','Particulars','Amount'],rows.map(x=>[text(x[0]),rupees(x[1])]),2,undefined,'Closing cash cannot be finalized until bank deposits and tender reconciliation are linked. Cashier expenses and shortages are not deducted a second time from recorded handovers.');
   }
   return unavailable('Details are unavailable.');
 }
 function renderPayments(d){
   const rows=(d.day_id&&d.payments_received)||[];
   reportRows('dsrPaymentRows',rows.map((x,i)=>[text(i+1),text(x.name),rupees(x.duty),rupees(x.credit),rupees(x.total),x.pending>0?rupees(x.pending):text('—')]),6);
   td('dsrPaymentsTotal',money(d.day_id?d.summary.payments_received:null));
   td('dsrPaymentsPending',money(d.day_id?d.summary.payments_pending:null));
 }
 function renderBusiness(d){
   const s=d.summary||{};
   td('dsrBusinessRows',[
      collectionSummaryRow('Total Sale Amount',s.sales,'sales'),
      collectionSummaryRow('Direct Sale Amount',s.direct_sales,'direct'),
      collectionSummaryRow('Credit Sale Amount',s.credit_sales,'credit'),
      collectionSummaryRow('Credit Collections (receipts, not new sales)',s.credit_collections,'receipts'),
      collectionSummaryRow('Other Incomes',s.other_income,'income'),
      collectionSummaryRow('Office Expenses',s.office_expenses,'office'),
      collectionSummaryRow('Cashier Expenses',s.cashier_expenses,'expense'),
      collectionSummaryRow('Total Fuel Purchases',s.purchases,'purchases')
   ].join(''));
   td('dsrCashbookRows',[
      collectionSummaryRow('Opening Cash Baseline',d.opening_cash,null),
      collectionSummaryRow('Cash Received From Duties',d.cash_handover,'cash'),
      collectionSummaryRow('Other Incomes (Cash)',d.cash_income,'cashIncome'),
      collectionSummaryRow('Office Expenses Paid in Cash',officeCashValue(d),'cashOffice'),
      collectionSummaryRow('Bank Deposits',d.day_book_deposits?.deposit_installed?-Number(d.day_book_deposits.deposit_total||0):null,'bank'),
      collectionSummaryRow('Provisional Cash Movement Balance',d.cash_provisional,null,true)
   ].join(''));
 }
 function statusText(status){return {0:'DSR day not yet opened',1:'DSR day open',2:'DSR pending close',3:'DSR day closed'}[Number(status)]||'DSR status unknown';}
 function setFilters(data){
   const names=['dsrShift','dsrCashier'],dataSets=[data.shifts||[],data.cashiers||[]];
   names.forEach((name,i)=>{const sel=byId(name),value=sel.value||'0';
     sel.innerHTML='<option value="0">All '+(i?'Cashiers':'Shifts')+'</option>'+dataSets[i].map(x=>'<option value="'+Number(x.id)+'">'+html(x.name)+'</option>').join('');
     if([...sel.options].some(x=>x.value===value))sel.value=value;
   });
 }
 async function load(){
   if(state.busy)return;state.busy=true;const target=state.date;
   showError('');byId('dsrDayStatus').textContent='Loading...';
   try{
     const url=API+'?operation=report&date='+encodeURIComponent(target)+'&shift_id='+byId('dsrShift').value+'&employee_id='+byId('dsrCashier').value;
     const result=await App.api(url);const d=result.data;
     try{const deposits=await App.api('api/day-book.php?view=deposits&date='+encodeURIComponent(target));d.day_book_deposits=deposits.data;d.bank_deposits=deposits.data?.deposit_installed?deposits.data.deposit_total:null;}catch(_e){d.day_book_deposits=null;d.bank_deposits=null;}
     state.data=d;state.date=d.date;
     // Calendar totals are branch-wide even when the visible gun table is filtered.
     state.calendarSummaries.set(d.date,d);
     byId('dsrDateTitle').textContent=dateLabel(d.date);
     byId('dsrDayStatus').textContent=statusText(d.day_status);
     if(!state.filtersReady){setFilters(d.filters);state.filtersReady=true;}
     renderGunRows(d);renderProduct(d);renderCollections(d);renderCredit(d);renderShortages(d);
     renderIncome(d);renderExpense(d);renderPurchases(d);renderDip(d);renderBusiness(d);renderPayments(d);
     // Operational warnings remain in the API for validation/auditing but are not displayed on DSR.
     byId('dsrNextDate').disabled=state.date>=dateToday();
     const stateLabel=(d.day_status===0)?'Not Opened':(d.day_status===3?'Closed':'Available');
     byId('dsrDayStatus').textContent=statusText(d.day_status)+' · '+stateLabel;
     lockRefresh(d);
     icon();
   }catch(err){state.data=null;showError(err.message||'Unable to display DSR.');byId('dsrDayStatus').textContent='DSR load failed';}
   finally{state.busy=false;}
 }
 function lockRefresh(d){
   const lock=byId('dsrLockBtn'),unlock=byId('dsrUnlockBtn'),note=byId('dsrLockNote');
   lock.hidden=!d.can_lock;unlock.hidden=!d.can_unlock;
   const parts=[];
   if(d.locked){parts.push('<strong>DSR LOCKED.</strong> Nothing for this date can be added, edited, deleted or reversed. '+(d.frozen?'These figures are the frozen copy taken when the day was locked':'')+(d.lock_info?(' (locked by '+html(d.lock_info.locked_by_name)+' on '+html(d.lock_info.locked_at)+').'):'.'));}
   const h=(d.lock_history||[]);
   if(h.length)parts.push('History: '+h.slice(0,5).map(x=>(Number(x.action)===1?'Locked':'Unlocked')+' by '+html(x.user_name)+' on '+html(x.created_at)+(x.reason?(' — '+html(x.reason)):'')).join('; ')+'.');
   note.hidden=!parts.length;note.innerHTML=parts.join('<br>');
 }
 async function lockDay(){
   const date=state.date;if(!confirm('Lock DSR for '+dateLabel(date)+'? After this nothing for this date can be added, edited, deleted or reversed anywhere until it is unlocked.'))return;
   try{const r=await App.api(API,{method:'POST',body:{operation:'lock_day',date}});window.showToast?.(r.message||'DSR locked.',{type:'success'});await load();calendarLoad();}
   catch(e){window.showToast?.(e.message||'Unable to lock DSR.',{type:'danger'});}
 }
 async function unlockDay(){
   const date=state.date;const reason=prompt('Reason for unlocking DSR '+dateLabel(date)+' (required):');if(reason===null)return;
   if(reason.trim().length<5){window.showToast?.('Enter a reason of at least 5 characters.',{type:'danger'});return;}
   try{const r=await App.api(API,{method:'POST',body:{operation:'unlock_day',date,reason:reason.trim()}});window.showToast?.(r.message||'DSR unlocked.',{type:'success'});await load();calendarLoad();}
   catch(e){window.showToast?.(e.message||'Unable to unlock DSR.',{type:'danger'});}
 }
 function nextDay(value,days){const date=new Date(value+'T12:00:00');date.setDate(date.getDate()+days);return [date.getFullYear(),String(date.getMonth()+1).padStart(2,'0'),String(date.getDate()).padStart(2,'0')].join('-');}
 function setDay(date){if(date>dateToday())return;state.date=date;state.month=date.slice(0,7);load();}
 function monthOffset(month,step){let [yy,mm]=month.split('-').map(Number);const dt=new Date(yy,mm-1+step,1);return dt.getFullYear()+'-'+String(dt.getMonth()+1).padStart(2,'0');}
 function drawCalendar(){
   const [year,m]=state.month.split('-').map(Number),start=new Date(year,m-1,1),end=new Date(year,m,0).getDate();
   const statuses={};state.calendar.forEach(v=>statuses[v.date]=Number(v.status));
   byId('dsrCalendarMonth').textContent=new Intl.DateTimeFormat('en-IN',{month:'long',year:'numeric'}).format(start);
   let str='';for(let x=0;x<start.getDay();x++)str+='<span aria-hidden="true"></span>';
   for(let day=1;day<=end;day++){
     const v=state.month+'-'+String(day).padStart(2,'0');const status=statuses[v]??0;
     str+='<button type="button" class="dsr-calendar-day'+(status===1?' opened':status===3?' closed':status===2?' pending':'')+(v===state.date?' selected':'')+'" data-day="'+v+'"'+(v>dateToday()?' disabled':'')+'>'+day+'</button>';
   }
   byId('dsrCalendarDays').innerHTML=str;
   byId('dsrCalendarDays').querySelectorAll('button[data-day]').forEach(b=>b.addEventListener('click',()=>{state.date=b.dataset.day;drawCalendar();}));
   selectedCalendarDay();
 }
 /** Eight reference fields; amount figures come from the selected day's posted records.
  * Missing cash reconciliation is intentionally not displayed as a fabricated zero.
  */
 function calendarFinancialRows(d){
   const valid=Number(d?.day_id||0)>0;
   const s=(valid&&d.summary)||{};
   const expenses=(s.office_expenses!==undefined&&s.cashier_expenses!==undefined)
     ?Number(s.office_expenses)+Number(s.cashier_expenses):null;
   return [
     ['Opening Balance','opening',valid?d.opening_cash:null],
     ['Total Sales','sales',valid?s.sales:null],
     ['Credit Sales','credit',valid?s.credit_sales:null],
     ['Expenses','expenses',valid?expenses:null],
     ['Other Incomes','income',valid?s.other_income:null],
     ['Purchases','purchase',valid?s.purchases:null],
     ['Bank Deposits','bank',valid?(d.bank_deposits??null):null],
     ['Payments Received','bank',valid?s.payments_received:null],
     ['Closing Balance','closing',valid?(d.cash_closing??null):null]
   ];
 }
 function calendarFinancialHtml(data,note){
   const rows=calendarFinancialRows(data);
   // Display the eight financial values without advisory or incomplete-data warnings.
   // Unavailable figures remain "—"; this never converts missing amounts into zero.
   return rows.map(([label,iconName,amount])=>
     '<div><span class="dsr-calendar-money-label">'+
       dsrPic(iconName,'dsr-calendar-image')+html(label)+
     '</span><strong class="text-end">'+(amount===null||amount===undefined?'—':money(amount))+'</strong></div>'
   ).join('');
 }
 async function calendarLoadSelectedSummary(date,status){
   const request=++state.calendarSummaryRequest;
   const container=byId('dsrCalendarTotals');
   if(status===0||date>dateToday()){
     container.innerHTML=calendarFinancialHtml(null,date>dateToday()
       ?'Future dates do not have DSR figures.'
       :'This date has not been opened. Figures will be available after operational activity is posted.');
     icon();return;
   }
   const cached=state.calendarSummaries.get(date)||(state.data?.date===date?state.data:null);
   if(cached){container.innerHTML=calendarFinancialHtml(cached);icon();return;}
   container.innerHTML=calendarFinancialHtml(null,'Loading this date’s recorded totals…');
   try{
     // This is read-only: selecting a date MUST NOT open or modify its DSR.
     const r=await App.api(API+'?operation=report&date='+encodeURIComponent(date));
     if(request!==state.calendarSummaryRequest||date!==state.date)return;
     state.calendarSummaries.set(date,r.data);
     container.innerHTML=calendarFinancialHtml(r.data);icon();
   }catch(e){
     if(request!==state.calendarSummaryRequest||date!==state.date)return;
     container.innerHTML=calendarFinancialHtml(null,'Could not load the selected day. Retry by selecting the date.')+
       '<p class="small text-danger mt-2">'+html(e.message||'Unable to load this date’s totals.')+'</p>';
     icon();
   }
 }
 function selectedCalendarDay(){
   const record=state.calendar.find(d=>d.date===state.date);
   const status=Number(record?.status||0),isFuture=state.date>dateToday();
   byId('dsrCalendarSelected').textContent=dateLabel(state.date);
   const del=byId('dsrCalendarDelete'),show=byId('dsrCalendarShow');
   // Exactly two actions. The API forbids deleting a day with posted activity.
   del.disabled=isFuture||status!==1;
   del.title=status===0?'There is no DSR day to delete':status!==1?'Only an open, empty DSR day can be deleted':'Delete this day only if no financial or operational records exist';
   show.disabled=isFuture;
   show.title=isFuture?'Future dates cannot be opened':status===0?'Open this DSR operational day and then show the report':'Show the recorded DSR';
   byId('dsrCalendarInfo').textContent=isFuture?'Future date — DSR cannot be opened.':status===0?'Not Opened — click Show DSR to open this date and view its report.':statusText(status)+'.';
   calendarLoadSelectedSummary(state.date,status);
 }
 async function calendarLoad(){
   try{const r=await App.api(API+'?operation=calendar&month='+encodeURIComponent(state.month));state.calendar=r.data.days||[];drawCalendar();}
   catch(e){showError(e.message||'Could not load DSR calendar.');window.showToast?.(e.message||'Could not load DSR calendar.',{type:'danger'});}
 }
 async function calendarShowDay(){
   const date=state.date;
   if(date>dateToday())return;
   const status=Number(state.calendar.find(x=>x.date===date)?.status||0);
   if(status===0){
     if(!confirm('DSR for '+dateLabel(date)+' is not opened. Open this operational day and show the DSR?'))return;
     const show=byId('dsrCalendarShow');show.disabled=true;
     try{
       const result=await App.api(API,{method:'POST',body:{operation:'open_day',date}});
       // The API is authoritative: do not reopen a closed/pending date.
       if([2,3].includes(Number(result.data?.status))){window.showToast?.('This day is pending or closed. Its report is view-only.',{type:'info'});}
       state.calendarSummaries.delete(date);
       await calendarLoad();
       window.showToast?.(result.message||'DSR day opened.',{type:'success'});
     }catch(e){showError(e.message||'Could not open DSR day.');window.showToast?.(e.message||'Could not open DSR day.',{type:'danger',duration:7});return;}
     finally{selectedCalendarDay();}
   }
   // No opening prompt for existing days: Show DSR just changes the report date.
   bootstrap.Modal.getOrCreateInstance(byId('dsrCalendarModal')).hide();
   await load();
 }
 async function calendarDeleteDay(){
   const date=state.date;
   if(date>dateToday()||Number(state.calendar.find(x=>x.date===date)?.status||0)!==1)return;
   if(!confirm('Delete the EMPTY DSR operational day for '+dateLabel(date)+'? This is blocked when transactions, dip readings, shifts or other records exist.'))return;
   const del=byId('dsrCalendarDelete');del.disabled=true;
   try{
     await App.api(API,{method:'POST',body:{operation:'delete_day',date}});
     state.data=null;
     state.calendarSummaries.delete(date);
     await calendarLoad();
     await load();
     window.showToast?.('Empty DSR day deleted.',{type:'success'});
   }catch(e){showError(e.message||'Unable to delete DSR day.');window.showToast?.(e.message||'Unable to delete DSR day.',{type:'danger',duration:8});}
   finally{selectedCalendarDay();}
 }
 function csv(){
   const d=state.data;if(!d)return;
   const lines=[['DSR Daily Summary',d.date],['Section','Label','Quantity','Amount']];
   for(const x of d.product_sales||[])lines.push(['Product Sales',x.name,x.quantity,x.amount]);
   for(const x of d.credit||[])lines.push(['Credit Sales',x.customer,x.quantity,x.amount]);
   for(const x of d.expenses||[])lines.push([x.employee_shift_id?'Cashier Expense':'Office Expense',x.name,'',x.amount]);
   for(const x of d.income||[])lines.push(['Other Income',x.name,'',x.amount]);
   for(const x of d.purchases||[])lines.push(['Fuel Purchase',x.invoice_no+' / '+x.fuel_name,x.quantity,x.amount]);
   for(const x of d.dip||[])lines.push(['Dip',x.tank+' / '+x.fuel,x.opening,x.closing]);
   lines.push(['Summary','Sales', '',d.summary.sales],['Summary','Credit Sales','',d.summary.credit_sales]);
   const csvText='\ufeff'+lines.map(cols=>cols.map(v=>'"'+String(v??'').replaceAll('"','""')+'"').join(',')).join('\r\n');
   const url=URL.createObjectURL(new Blob([csvText],{type:'text/csv;charset=utf-8;'}));
   const a=document.createElement('a');a.href=url;a.download='DSR-'+d.date+'.csv';a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
 }
 document.addEventListener('DOMContentLoaded',()=>{
   initRecordTables();
   document.querySelectorAll('[data-dsr-financial-report]').forEach(button=>button.addEventListener('click',()=>{
     const url=new URL(button.dataset.dsrFinancialReport,location.href);url.searchParams.set('date',state.date);window.location.assign(url.href);
   }));
   byId('dsrCreditSection').addEventListener('click',event=>{
     const group=event.target.closest('[data-dsr-credit-group]');
     const exp=event.target.closest('[data-dsr-credit-export]');
     if(group)openCreditModal(group.dataset.dsrCreditGroup);
     else if(exp)creditCsv(exp.dataset.dsrCreditExport);
   });
   byId('dsrCreditOpen').addEventListener('click',()=>{
     window.location.assign(creditReportUrl({from:state.date,to:state.date},null));
   });
   byId('dsrCreditModalReport').addEventListener('click',function(event){
     if(!creditView?.data){event.preventDefault();return;}
     if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
     event.preventDefault();event.stopPropagation();
     const group=creditView.data.credit.find(x=>String(x.group_id)===String(creditView.groupId));
     window.location.assign(creditReportUrl(creditView.data,group));
   });
   byId('dsrCreditCumulative').addEventListener('click',()=>openCreditModal(null,true));
   byId('dsrCreditRangeShow').addEventListener('click',loadCreditRange);
   byId('dsrCreditBack').addEventListener('click',()=>{if(creditView?.data){creditView.groupId=null;creditView.grouped=true;drawCreditModal();}});
   byId('dsrCreditModalCustomerExport').addEventListener('click',()=>creditCsv('customer',true));
   byId('dsrCreditModalDetailExport').addEventListener('click',()=>creditCsv('detail',true));
   byId('dsrCreditModalBody').addEventListener('click',event=>{
     const group=event.target.closest('[data-dsr-credit-group]');
     if(group&&creditView?.data&&creditView.grouped){creditView.groupId=group.dataset.dsrCreditGroup;creditView.grouped=false;drawCreditModal();}
   });
   byId('dsrCreditModal').addEventListener('hidden.bs.modal',()=>{creditRequest++;creditView=null;byId('dsrCreditRangeShow').disabled=false;});
   ['dsrCollectionSummary','dsrBusinessSummary'].forEach(id=>byId(id).addEventListener('click',event=>{
     const button=event.target.closest('[data-dsr-collection]');
     if(!button)return;
     const key=button.dataset.dsrCollection;
     if(key==='purchases'){window.location.assign('fuel-purchases.php');return;}
     openCollectionDetails(key);
   }));
   byId('dsrCollectionReport').addEventListener('click',function(event){
     const destination=this.dataset.reportUrl;
     if(!destination){event.preventDefault();return;}
     if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
     event.preventDefault();
     event.stopPropagation();
     window.location.assign(destination);
   });
   window.addEventListener('beforeprint',expandForPrint);
   window.addEventListener('afterprint',restoreAfterPrint);
   byId('dsrFuelGroups').addEventListener('click',(event)=>{
     const btn=event.target.closest('[data-dsr-assignment]');
     if(!btn||!byId('dsrFuelGroups').contains(btn))return;
     openDutyDetails(Number(btn.dataset.dsrAssignment));
   });
   byId('dsrDutyModal').addEventListener('click',(event)=>{
     const btn=event.target.closest('[data-dsr-duty-action]');
     if(btn)handleDutyAction(btn.dataset.dsrDutyAction);
   });
   byId('dsrDutyModal').addEventListener('hidden.bs.modal',()=>{state.selectedDuty=null;});
   byId('dsrShift').addEventListener('change',load);byId('dsrCashier').addEventListener('change',load);
   byId('dsrPrevDate').addEventListener('click',()=>setDay(nextDay(state.date,-1)));
   byId('dsrNextDate').addEventListener('click',()=>setDay(nextDay(state.date,1)));
   byId('dsrScrollSummary').addEventListener('click',()=>byId('dsrBusinessSummary').scrollIntoView({behavior:'smooth'}));
   byId('dsrCalendarOpen').addEventListener('click',()=>{state.month=state.date.slice(0,7);calendarLoad();bootstrap.Modal.getOrCreateInstance(byId('dsrCalendarModal')).show();});
   byId('dsrMonthPrev').addEventListener('click',()=>{state.month=monthOffset(state.month,-1);calendarLoad();});
   byId('dsrMonthNext').addEventListener('click',()=>{const next=monthOffset(state.month,1);if(next<=dateToday().slice(0,7)){state.month=next;calendarLoad();}});
   byId('dsrCalendarShow').addEventListener('click',calendarShowDay);
   byId('dsrCalendarDelete').addEventListener('click',calendarDeleteDay);
   byId('dsrLockBtn').addEventListener('click',lockDay);byId('dsrUnlockBtn').addEventListener('click',unlockDay);byId('dsrCsv').addEventListener('click',csv);byId('dsrPrint').addEventListener('click',()=>window.print());
   byId('dsrDateTitle').textContent=dateLabel(state.date);load();icon();
 });
})();
</script>
<script src="assets/js/appearance.js"></script>
</body></html>
