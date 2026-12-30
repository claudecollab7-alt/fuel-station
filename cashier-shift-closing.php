<?php
/** Separate Cashier Shift Closing page. All calculations are validated again by the API. */
declare(strict_types=1);
header('Cache-Control: no-store, private');
require_once __DIR__.'/include/web-config.php';
$pageTitle='Cashier Shift Closing';
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?=web_h($pageTitle)?> · <?=web_h(app_name())?></title>
<?php render_frontend_config_script(); ?>
<script src="assets/js/runtime.js"></script><link rel="stylesheet" href="assets/css/style.css">
<script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
<style>
/* Scoped to this new page; no additional stylesheet or theme override. */
.shift-close-page {--sc-accent:#26b2d6;--sc-pale:#eaf1fc;}
.shift-close-page .sc-hero {display:flex;align-items:center;justify-content:space-between;gap:14px;flex-wrap:wrap;margin-bottom:14px}
.shift-close-page .sc-pic {width:33px;height:33px;object-fit:contain;flex:none;mix-blend-mode:normal}
.shift-close-page .sc-avatar {width:68px;height:68px;object-fit:contain;border-radius:50%;background:var(--sc-pale);padding:8px}
.shift-close-page .sc-identity {display:flex;align-items:center;gap:14px;flex-wrap:wrap}
.shift-close-page .sc-tile {border:1px solid var(--bs-border-color,#dee2e6);background:var(--bs-body-bg,#fff);border-radius:12px;margin-bottom:15px;overflow:hidden;box-shadow:0 2px 8px rgba(18,34,65,.055)}
.shift-close-page .sc-title {display:flex;align-items:center;gap:9px;padding:13px 16px;font-weight:700;border-bottom:1px solid var(--bs-border-color,#e5e7eb);font-size:16px}
.shift-close-page .sc-tile-content {padding:13px 16px}
.shift-close-page .sc-table thead th {background:var(--sc-accent);color:#112b37;white-space:nowrap;vertical-align:middle}
.shift-close-page .sc-table td {vertical-align:middle}
.shift-close-page .sc-table input {min-width:100px;max-width:155px}
.shift-close-page .sc-amount {font-variant-numeric:tabular-nums;white-space:nowrap;font-weight:700}
.shift-close-page .sc-summary-row {display:flex;align-items:center;justify-content:space-between;gap:10px;min-height:46px;border-bottom:1px solid rgba(148,163,184,.17);padding:7px 0}
.shift-close-page .sc-summary-name {display:flex;align-items:center;gap:9px}
.shift-close-page .sc-summary-label {font-weight:600}
.shift-close-page .sc-payment {display:grid;grid-template-columns:38px minmax(80px,1fr) 130px;align-items:center;gap:10px;margin:7px 0}
.shift-close-page .sc-payment input {text-align:right}
.shift-close-page .sc-total {border:2px solid #16a34a;border-radius:13px;padding:14px 16px;background:rgba(22,163,74,.035)}
.shift-close-page .sc-muted {color:var(--bs-secondary-color,#6b7280);font-size:12px}
.shift-close-page .sc-pill {font-size:11px;padding:4px 8px;border-radius:999px;background:var(--sc-pale);font-weight:700}
.shift-close-page .sc-actions {display:flex;gap:9px;flex-wrap:wrap}
.shift-close-page .sc-foot {display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.shift-close-page .sc-link {text-decoration:none}
.shift-close-page .sc-clickable {cursor:pointer}
.shift-close-page .sc-warning {color:#ba3b12;font-size:12px}
@media(max-width:720px){.shift-close-page .sc-payment{grid-template-columns:30px minmax(80px,1fr) 115px}.shift-close-page .sc-identity{align-items:flex-start}}
@media print {aside,.sidebar,.topbar,.sc-no-print,.btn,.modal,.page-head{display:none!important}.main-stage{margin:0!important}.shift-close-page .sc-tile{break-inside:avoid;box-shadow:none}.shift-close-page .sc-table input{border:0;max-width:100px}}

/* Screenshot-inspired dialogs, scoped to the existing page. */
.shift-close-page .sc-table tbody tr:nth-child(odd){background:rgba(148,163,184,.055)}
.shift-close-page .sc-table thead th{background:#24b4d9!important;color:#102d3b!important}
.shift-close-page .sc-pop .modal-content{border:2px solid #e842a0;border-radius:13px;overflow:hidden}
.shift-close-page .sc-pop .modal-header{background:#eff6f9;gap:10px;min-height:68px}
.shift-close-page .sc-pop .modal-title{display:flex;gap:10px;align-items:center;font-weight:700}
.shift-close-page .sc-pop .modal-title img{width:40px;height:40px;object-fit:contain}
.shift-close-page .sc-pop .modal-body{max-height:68vh;overflow-y:auto}
.shift-close-page .sc-pop .modal-footer{background:#f8fafc}
.shift-close-page .sc-form-heading{font-size:13px;font-weight:700;color:var(--bs-body-color,#253140)}
.shift-close-page .sc-ledger{border-radius:10px;padding:11px;margin-top:12px;background:var(--bs-body-bg,#fff);border:1px solid var(--bs-border-color,#dce4ee)}
.shift-close-page .sc-ledger h5{font-weight:700;text-align:center;margin:0 0 10px}
.shift-close-page .sc-table .form-control,.shift-close-page .sc-table .form-select{min-width:90px;max-width:none}
/* Match the ERP's small input size; override global button dimensions only in this group. */
.shift-close-page #scReadingsModal {
  --sc-reading-height: var(--ui-control-sm-height,32px);
  --sc-reading-radius: var(--ui-control-radius,var(--bs-border-radius,6px));
  --sc-reading-border: var(--ui-control-border,var(--bs-border-color,#cbd5e1));
}
.shift-close-page #scReadingsModal .sc-reading-group {display:flex;align-items:stretch;flex-wrap:nowrap;gap:0;width:100%;min-width:0}
.shift-close-page #scReadingsModal .sc-reading-group > .sc-reading-closing,
.shift-close-page #scReadingsModal .sc-reading-testing {
  box-sizing:border-box;height:var(--sc-reading-height)!important;min-height:var(--sc-reading-height)!important;
}
.shift-close-page #scReadingsModal .sc-reading-group > .sc-reading-closing {
  flex:1 1 0%;width:1%;min-width:0;border-radius:var(--sc-reading-radius) 0 0 var(--sc-reading-radius)!important;
}
.shift-close-page #scReadingsModal .sc-reading-group > .sc-reading-copy {
  box-sizing:border-box;flex:0 0 var(--sc-reading-height);width:var(--sc-reading-height);
  height:var(--sc-reading-height)!important;min-height:var(--sc-reading-height)!important;
  display:inline-flex;align-items:center;justify-content:center;padding:0!important;
  margin:0 0 0 -1px!important;border:1px solid var(--sc-reading-border)!important;
  border-radius:0 var(--sc-reading-radius) var(--sc-reading-radius) 0!important;
  background:var(--ui-control-bg,var(--bs-body-bg,#fff));color:var(--ui-muted,var(--bs-secondary-color,#64748b));
  box-shadow:none;
}
.shift-close-page #scReadingsModal .sc-reading-group > .sc-reading-copy:hover,
.shift-close-page #scReadingsModal .sc-reading-group > .sc-reading-copy:focus-visible {
  color:var(--primary,#0d6efd);background:var(--ui-surface-2,var(--bs-tertiary-bg,#f1f5f9));
  border-color:var(--primary,#0d6efd)!important;z-index:3;
}
.shift-close-page #scReadingsModal .sc-reading-copy svg {display:block;width:16px;height:16px;flex-shrink:0}
.shift-close-page .sc-pop .sc-pic{width:34px;height:34px;object-fit:contain}
.shift-close-page .sc-mini-avatar{width:38px;height:38px;object-fit:cover;border-radius:50%;background:#deedf8}
.shift-close-page .sc-denom-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:9px}
.shift-close-page .sc-denom-grid label{display:flex;align-items:center;gap:8px;border:1px solid var(--bs-border-color,#ddd);border-radius:8px;padding:7px}
.shift-close-page .sc-denom-grid input{max-width:70px;text-align:right}
.shift-close-page .sc-action-link{border:none;background:transparent;color:var(--bs-link-color,#2673bb);font-size:13px;text-decoration:underline;cursor:pointer;padding:5px}
.shift-close-page .sc-final-summary{display:grid;grid-template-columns:1fr auto;gap:7px}
.shift-close-page .sc-final-summary strong{font-variant-numeric:tabular-nums}
@media(max-width:680px){.shift-close-page .sc-pop .modal-body{max-height:72vh}.shift-close-page .sc-hero{align-items:stretch}}

/* The main page is a read-only reconciliation summary; payment editing is modal-first. */
.shift-close-page .sc-tender-summary {display:grid;gap:7px;margin-bottom:12px}
.shift-close-page .sc-tender-summary-row {display:grid;grid-template-columns:32px minmax(80px,1fr) auto;align-items:center;gap:9px;padding:7px 9px;border:1px solid var(--bs-border-color,#dde4ee);border-radius:8px;background:var(--bs-tertiary-bg,rgba(148,163,184,.06))}
.shift-close-page .sc-tender-summary-row img {width:30px;height:30px;object-fit:contain}
.shift-close-page .sc-tender-summary-row strong {font-variant-numeric:tabular-nums}
.shift-close-page .sc-tender-edit {white-space:nowrap}
.shift-close-page .sc-tender-pop .sc-payment {grid-template-columns:36px minmax(120px,1fr) minmax(100px,175px);padding:6px;border-bottom:1px solid var(--bs-border-color,#e5e7eb)}
@media(max-width:480px){.shift-close-page .sc-tender-pop .sc-payment{grid-template-columns:29px minmax(75px,1fr) 98px}}

/* Screenshot-matched view: main page is read-only, actions remain modal-first. */
.shift-close-page{--sc-accent:#23b5dc;--sc-legacy-green:#008a16;--sc-legacy-bg:#ebeff4;background:var(--sc-legacy-bg);padding:14px 16px 24px;border-radius:10px;color:var(--bs-body-color,#243449)}
.shift-close-page .sc-reference-banner{min-height:54px;display:grid;grid-template-columns:minmax(80px,1fr) minmax(240px,2fr) minmax(80px,1fr);gap:12px;align-items:center;margin-bottom:13px;padding:4px 10px;background:var(--bs-body-bg,#f4f6f8);border-bottom:1px solid #ddd}
.shift-close-page .sc-reference-banner h1{font-size:clamp(18px,2vw,27px);line-height:1.2;margin:0;text-align:center;font-weight:500}
.shift-close-page .sc-reference-banner>a:first-child{justify-self:start}.shift-close-page .sc-reference-banner>a:last-child{justify-self:end}
.shift-close-page .sc-title-illustration{width:26px;height:26px;object-fit:contain;vertical-align:middle}
.shift-close-page .sc-green{background:var(--sc-legacy-green)!important;color:#fff!important;border-color:var(--sc-legacy-green)!important;font-weight:700;border-radius:4px;display:inline-flex;align-items:center;justify-content:center;gap:7px;box-shadow:none}
.shift-close-page .sc-green:hover{filter:brightness(.93)}
.shift-close-page .sc-btn-pic{width:21px;height:21px;object-fit:contain}
.shift-close-page .sc-tile{background:var(--bs-body-bg,#fff);border-radius:5px;margin-bottom:15px;box-shadow:none;border-color:var(--bs-border-color,#e1e7ef)}
.shift-close-page .sc-tile-content{padding:13px 15px}
.shift-close-page .sc-identity-panel .sc-tile-content{padding:16px 18px}
.shift-close-page .sc-identity{display:grid;grid-template-columns:130px minmax(0,1fr) auto;gap:24px;align-items:center}
.shift-close-page .sc-avatar{height:110px;width:110px;border:1px solid #99a9bc;border-radius:50%;padding:8px;object-fit:contain;background:#e5eff9;justify-self:center}
.shift-close-page .sc-cashier-heading{font-size:clamp(17px,1.7vw,24px);font-weight:400;display:flex;flex-wrap:wrap;align-items:baseline;gap:5px}
.shift-close-page .sc-cashier-heading strong{font-weight:500;color:#e22327}
.shift-close-page .sc-cashier-phone{font-size:13px;padding-left:8px}
.shift-close-page .sc-duty-start{font-size:15px;margin:4px 0;font-weight:600}.shift-close-page .sc-duty-shift{display:flex;align-items:center;gap:18px;font-size:15px;margin-top:10px}
.shift-close-page .sc-duty-shift span{display:inline-block;min-width:140px;padding:7px 12px;border:1px solid var(--bs-border-color,#dce4ec);background:var(--bs-tertiary-bg,#f8fafc);font-weight:500;font-size:14px}
.shift-close-page .sc-refresh{display:flex;flex-direction:column;align-items:center;gap:2px;background:#dfebf5;border:0;border-radius:4px;color:#113149;font-weight:700;padding:6px 13px}
.shift-close-page .sc-refresh svg{color:#13bc3e;width:25px;height:25px}
.shift-close-page .sc-identity-aside{text-align:center;align-self:start;font-size:12px}
.shift-close-page .sc-title{border-bottom:none;min-height:53px}
.shift-close-page .sc-title-center{justify-content:center;text-align:center;position:relative;font-size:20px;gap:8px}
.shift-close-page .sc-title-center>.sc-pill{position:absolute;right:13px;font-size:11px}
.shift-close-page .sc-heading-action{border:0;background:transparent;color:var(--bs-body-color,#243449);font-size:20px;font-weight:700;display:inline-flex;align-items:center;gap:8px;cursor:pointer}
.shift-close-page .sc-heading-action:hover{color:#218ec2}
.shift-close-page .sc-heading-action svg{color:#258ec7;width:22px;height:22px}
.shift-close-page .sc-readings-panel .sc-tile-content{padding-top:4px}
.shift-close-page .sc-table{width:100%;margin-bottom:8px}
.shift-close-page .sc-table th{background:#24b6da!important;color:#102a38!important;font-size:14px;font-weight:700;border-right:1px solid rgba(255,255,255,.6);padding:11px 9px!important}
.shift-close-page .sc-table td{font-size:13px;padding:11px 9px!important}
.shift-close-page #scGunTable tbody tr:nth-child(odd){background:rgba(157,171,182,.085)}
.shift-close-page #scGunTable .sc-gun-name{color:#3285bb;white-space:nowrap}
.shift-close-page #scGunTable .sc-amount{text-align:right}
.shift-close-page #scGunTable .sc-readonly-meter,.shift-close-page #scGunTable .sc-testing-static{max-width:135px!important;min-width:92px!important;width:100%;font-weight:600;text-align:right;background:transparent!important;border:0!important;box-shadow:none;padding:0;color:#e5232a;opacity:1;-webkit-text-fill-color:currentColor}
.shift-close-page #scGunTable .sc-testing-static{color:var(--bs-body-color,#253246)}
.shift-close-page #scGunTable input:disabled{opacity:1}
.shift-close-page .sc-money-section .sc-summary-row{min-height:44px}
.shift-close-page .sc-money-section .sc-summary-name img{height:32px;width:32px}
.shift-close-page .sc-money-section .sc-amount{font-size:15px}
.shift-close-page .sc-summary-row:last-child{border-bottom:0}
.shift-close-page .sc-math-breakdown{font-size:12px;background:var(--bs-tertiary-bg,#f6f8fb);border-radius:5px;padding:7px 10px;margin-top:8px}
.shift-close-page .sc-math-breakdown summary{cursor:pointer;font-weight:600;color:#266a9d}
.shift-close-page .sc-math-breakdown .sc-summary-row{min-height:35px}
.shift-close-page .sc-collection-section .sc-title{font-size:21px}
.shift-close-page .sc-print-heading{display:none}
.shift-close-page .sc-tender-summary{gap:0}
.shift-close-page .sc-tender-summary-row{background:transparent;border:0;border-bottom:1px solid rgba(148,163,184,.16);border-radius:0;min-height:47px;padding:6px 9px}
.shift-close-page .sc-tender-summary-row:nth-child(2){background:rgba(47,181,218,.11)}
.shift-close-page .sc-tender-summary-row:nth-child(3),.shift-close-page .sc-tender-summary-row:nth-child(4){background:rgba(120,100,221,.08)}
.shift-close-page .sc-tender-summary-row img{width:34px;height:34px;object-fit:contain;mix-blend-mode:normal}
.shift-close-page .sc-tender-summary-row strong{font-size:15px}
.shift-close-page .sc-tender-summary-row.sc-informational{background:transparent;font-size:13px}
.shift-close-page .sc-total{border:2px solid #078b15;background:var(--bs-body-bg,#fff);border-radius:16px;margin-top:12px;padding:12px 15px}
.shift-close-page .sc-total .sc-summary-row strong{font-size:clamp(14px,1.35vw,19px)}
.shift-close-page .sc-total .sc-summary-row svg{color:#088d19}
.shift-close-page .sc-end-duty{min-width:210px;padding:8px 25px}
.shift-close-page .sc-cash-section .sc-title{text-transform:uppercase}
.shift-close-page .sc-cash-overview{display:flex;align-items:center;justify-content:space-between;gap:12px}
.shift-close-page .sc-cash-overview strong{font-size:18px}
.shift-close-page .sc-cash-empty{text-align:center;color:#ed2424;font-size:15px;padding:16px 4px 10px}
.shift-close-page .sc-source-details summary{cursor:pointer;list-style:none}.shift-close-page .sc-source-details summary::-webkit-details-marker{display:none}
.shift-close-page .sc-reference-downloads{display:flex;gap:15px;justify-content:center;align-items:center;flex-wrap:wrap;padding:12px 8px 20px}
.shift-close-page .sc-reference-downloads>.btn{min-width:195px}
/* Legacy screenshot popups: bright cyan headers, magenta edges, grey-white backdrops. */
.shift-close-page .sc-pop .modal-content{border:2px solid #ef3097;border-radius:12px;box-shadow:0 8px 28px rgba(10,23,49,.2);background:var(--bs-body-bg,#fff)}
.shift-close-page .sc-pop .modal-header{background:var(--bs-tertiary-bg,#eef2f5);border-bottom:0;position:relative;justify-content:space-between;min-height:64px}
.shift-close-page .sc-pop .modal-title{font-size:21px;font-weight:500;gap:10px}
.shift-close-page .sc-pop .modal-title img{width:34px;height:34px}
.shift-close-page .sc-pop .modal-body{max-height:min(72vh,670px);overflow-y:auto}
.shift-close-page .sc-pop .modal-footer{border:0;background:var(--bs-tertiary-bg,#fafafa);justify-content:center;gap:12px}
.shift-close-page .sc-pop .modal-footer .btn{min-width:125px;font-weight:700}
.shift-close-page .sc-pop .sc-ledger h5{font-size:19px}
.shift-close-page #scEndConfirmModal .modal-title{justify-content:center;width:100%;font-size:20px}
.shift-close-page #scEndConfirmModal .modal-body{text-align:center}
.shift-close-page #scEndConfirmModal .sc-final-summary{text-align:left}
.shift-close-page #scEndConfirmModal .modal-footer{justify-content:center}
.shift-close-page #scCashModal .modal-header .sc-mini-avatar{width:44px;height:44px}
.shift-close-page #scCashModal .modal-title{flex:1;justify-content:center}
.shift-close-page .sc-identity-details{min-width:0}
@media(max-width:1090px){.shift-close-page .sc-identity{grid-template-columns:96px minmax(0,1fr) auto;gap:14px}.shift-close-page .sc-avatar{width:90px;height:90px}.shift-close-page .sc-table th{font-size:12px}.shift-close-page #scGunTable .sc-readonly-meter,.shift-close-page #scGunTable .sc-testing-static{min-width:70px!important}}
@media(max-width:650px){.shift-close-page{padding:8px}.shift-close-page .sc-reference-banner{grid-template-columns:1fr 1fr;gap:7px}.shift-close-page .sc-reference-banner h1{grid-column:1/-1;grid-row:1;font-size:19px}.shift-close-page .sc-reference-banner>a:first-child{grid-column:1;grid-row:2}.shift-close-page .sc-reference-banner>a:last-child{grid-column:2;grid-row:2}.shift-close-page .sc-identity{grid-template-columns:74px minmax(0,1fr);gap:9px}.shift-close-page .sc-avatar{height:68px;width:68px}.shift-close-page .sc-identity-aside{grid-column:1/-1;display:flex;justify-content:space-between;align-items:center}.shift-close-page .sc-duty-shift{gap:7px;flex-wrap:wrap}.shift-close-page .sc-title-center{font-size:16px}.shift-close-page .sc-heading-action{font-size:16px}.shift-close-page .sc-title-center>.sc-pill{position:static}}
@media print{.shift-close-page{padding:0;background:transparent}.shift-close-page .sc-reference-banner{display:none}.shift-close-page .sc-print-heading{display:inline}.shift-close-page .sc-source-details{display:none}.shift-close-page .sc-source-details[open]{display:block}.shift-close-page .sc-tile{border:1px solid #ccc}}


/* Use the ERP light/dark theme surfaces; default light matches the legacy white panels. */
.shift-close-page{background:var(--ui-bg,#ebeff4);color:var(--ui-text,#172033)}
.shift-close-page .sc-tile{background:var(--ui-surface,#fff);color:var(--ui-text,#172033)}
.shift-close-page .sc-reference-banner{background:var(--ui-surface-2,#f4f6f8)}
.shift-close-page .sc-pop .modal-content{background:var(--ui-surface,#fff)}
.shift-close-page .sc-pop .modal-header{background:var(--ui-surface-2,#eff2f5)}
.shift-close-page .sc-pop .modal-footer{background:var(--ui-surface-2,#fafafa)}
.shift-close-page .sc-math-breakdown{background:var(--ui-surface-2,#f8fafc)}
.shift-close-page .visually-hidden{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important}


/* Exact legacy light surfaces without breaking the ERP dark appearance toggle. */
html:not([data-appearance="dark"]) .shift-close-page{background:#ebeff4;color:#202b3b}
html:not([data-appearance="dark"]) .shift-close-page .sc-tile{background:#fff!important;color:#202b3b}
html:not([data-appearance="dark"]) .shift-close-page .sc-reference-banner{background:#f3f5f7}
html:not([data-appearance="dark"]) .shift-close-page .sc-total{background:#fff}
html[data-appearance="dark"] .shift-close-page .sc-tile{background:var(--ui-surface,#111827)!important}


/* Screenshot-style editable cashier/duty header. All edits are modal-confirmed. */
.shift-close-page .sc-header-edit{border:0;background:transparent;color:#008b1b;padding:2px 5px;display:inline-flex;align-items:center;justify-content:center;vertical-align:middle;cursor:pointer}
.shift-close-page .sc-header-edit:hover,.shift-close-page .sc-header-edit:focus-visible{background:#dcfce7;border-radius:5px}
.shift-close-page .sc-header-edit svg{width:19px;height:19px;stroke-width:2.8}
.shift-close-page .sc-header-edit[hidden]{display:none!important}
.shift-close-page .sc-header-line{display:flex;align-items:center;flex-wrap:wrap;gap:6px}
.shift-close-page .sc-edit-dialog .modal-header{background:#25b6dc;color:#102b3b;justify-content:center}
.shift-close-page .sc-edit-dialog .modal-header .modal-title{font-size:20px}
.shift-close-page .sc-edit-dialog .modal-body{max-height:70vh;overflow-y:auto}
.shift-close-page .sc-edit-help{font-size:12px;color:var(--bs-secondary-color,#667085)}
.shift-close-page .sc-duty-edit-all{font-size:12px;padding:5px 10px;margin-top:6px;display:inline-flex;gap:6px;align-items:center;width:max-content;max-width:100%}
.shift-close-page .sc-duty-edit-all svg{width:15px;height:15px}
@media (max-width:640px){.shift-close-page .sc-cashier-heading{gap:2px}.shift-close-page .sc-edit-dialog .modal-header .modal-title{font-size:17px}}

/* Compact aligned cashier header. Use existing modal handlers and the ERP theme. */
.shift-close-page .sc-identity-panel .sc-tile-content{padding:12px 18px}
.shift-close-page .sc-identity{grid-template-columns:94px minmax(0,1fr) 100px;gap:17px;align-items:center}
.shift-close-page .sc-avatar{width:86px;height:86px;padding:5px}
.shift-close-page .sc-identity-details{display:grid;gap:5px;min-width:0}
.shift-close-page .sc-identity-row{display:grid;grid-template-columns:138px minmax(0,1fr) 32px;align-items:center;gap:10px;min-height:30px;max-width:570px}
.shift-close-page .sc-identity-label{font-weight:700;font-size:14px;white-space:nowrap;line-height:1.3}
.shift-close-page .sc-identity-value{min-width:0;font-size:14px;font-weight:500;line-height:1.3;overflow-wrap:anywhere}
.shift-close-page .sc-cashier-value{display:flex;flex-wrap:wrap;align-items:center;gap:10px}
.shift-close-page .sc-cashier-value strong{color:#df242a;font-size:19px;font-weight:600}
.shift-close-page .sc-cashier-phone{padding:0;font-size:12px;font-weight:400;color:var(--bs-secondary-color,#667085)}
.shift-close-page .sc-identity-row .sc-header-edit{width:29px;height:29px;padding:4px;justify-self:center;align-self:center}
.shift-close-page .sc-identity-row .sc-header-edit svg{width:18px;height:18px}
.shift-close-page .sc-identity-aside{align-self:center;text-align:center}
.shift-close-page .sc-identity-aside #scStatus{white-space:nowrap}
@media(max-width:760px){
 .shift-close-page .sc-identity{grid-template-columns:66px minmax(0,1fr);column-gap:12px;row-gap:6px}
 .shift-close-page .sc-avatar{width:62px;height:62px}
 .shift-close-page .sc-identity-row{grid-template-columns:110px minmax(0,1fr) 28px;gap:5px;min-height:31px}
 .shift-close-page .sc-identity-label,.shift-close-page .sc-identity-value{font-size:12px}
 .shift-close-page .sc-cashier-value strong{font-size:15px}
 .shift-close-page .sc-identity-aside{grid-column:1 / -1;display:flex;justify-content:flex-end;align-items:center;gap:10px}
 .shift-close-page .sc-refresh{flex-direction:row;gap:5px;padding:5px 9px;font-size:12px}
 .shift-close-page .sc-refresh svg{width:18px;height:18px}
 .shift-close-page .sc-identity-aside #scStatus{margin:0!important}
}
@media(max-width:395px){
 .shift-close-page .sc-identity{grid-template-columns:52px minmax(0,1fr);gap:8px}
 .shift-close-page .sc-avatar{width:50px;height:50px}
 .shift-close-page .sc-identity-row{grid-template-columns:92px minmax(0,1fr) 24px;gap:3px}
 .shift-close-page .sc-identity-label{white-space:normal}
}

/* Screenshot-aligned, individual section popups: no new stylesheet required. */
.shift-close-page .sc-tender-action{width:100%;font:inherit;color:inherit;text-align:left;cursor:pointer;transition:background .15s,transform .15s}
.shift-close-page .sc-tender-action:hover,.shift-close-page .sc-tender-action:focus-visible{background:rgba(32,172,215,.13);outline:1px solid var(--sc-accent)}
.shift-close-page .sc-section-modal .modal-dialog{max-width:min(1080px,96vw)}
.shift-close-page .sc-section-modal .modal-header{display:grid;grid-template-columns:minmax(110px,1fr) minmax(180px,2fr) minmax(100px,1fr) 20px;gap:12px;align-items:center;background:#f0f4f6;padding:12px 16px}
.shift-close-page .sc-section-modal .sc-modal-person{display:flex;gap:7px;align-items:center;min-width:0;color:#2586c2;font-weight:700}
.shift-close-page .sc-section-modal .modal-title{justify-content:center;font-size:22px;white-space:normal;text-align:center}
.shift-close-page .sc-section-modal .sc-duty-date{text-align:right}
.shift-close-page .sc-section-modal .modal-body{padding:16px;max-height:70vh;overflow-y:auto;background:#f0f4f6}
.shift-close-page .sc-section-modal .sc-section-table tbody tr{background:#fff}
.shift-close-page .sc-section-modal .sc-section-table th,.shift-close-page .sc-section-modal .sc-section-table td{padding:10px 8px}
.shift-close-page .sc-section-modal .sc-section-table input{min-width:95px;width:100%;max-width:none}
.shift-close-page .sc-section-modal .sc-method-total{text-align:center;font-size:20px}
.shift-close-page .sc-section-modal .sc-method-save{min-width:180px}
.shift-close-page .sc-tender-summary-row.sc-informational{opacity:1}
.shift-close-page .sc-tender-summary-row{width:100%;text-align:left;cursor:pointer}
.shift-close-page .sc-tender-summary-row:hover,.shift-close-page .sc-tender-summary-row:focus-visible{background:rgba(35,181,220,.11)}
.shift-close-page .sc-provider-name{display:flex;align-items:center;gap:7px;font-weight:600;min-width:145px}
.shift-close-page .sc-provider-name img{width:27px;height:27px;object-fit:contain}
.shift-close-page .sc-bank-options{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:8px}
.shift-close-page .sc-bank-options button{padding:10px;text-align:left}
.shift-close-page .sc-credit-top{display:flex;gap:10px;align-items:center;justify-content:space-between;flex-wrap:wrap;margin-bottom:10px}
.shift-close-page .sc-credit-top .sc-amount{font-size:18px}
.shift-close-page .sc-credit-table[hidden]{display:none!important}
@media(max-width:760px){.shift-close-page .sc-section-modal .modal-header{grid-template-columns:minmax(0,1fr) auto}.shift-close-page .sc-section-modal .modal-title{grid-row:2;grid-column:1/-1}.shift-close-page .sc-section-modal .sc-duty-date{text-align:right}.shift-close-page .sc-section-modal .modal-header>.btn-close{grid-column:2;grid-row:1}}


.shift-close-page .sc-cash-table td{padding:6px 10px}
.shift-close-page .sc-cash-table input{max-width:none;min-width:110px}
.shift-close-page .sc-extra-payment summary{color:var(--bs-link-color,#2673bb);font-size:13px;cursor:pointer}
.shift-close-page .sc-extra-payment[open]{padding:8px;background:var(--bs-tertiary-bg,#f5f7fa);border-radius:6px}
/* Never show stale totals before the selected-date duty has been validated. */
.shift-close-page.sc-date-unavailable > :not(.sc-reference-banner):not(#scAlert):not(script){display:none!important}

.shift-close-page #scCreditSalesModal .modal-dialog{max-width:min(1580px,97vw);height:calc(100dvh - 2rem);margin:1rem auto}
.shift-close-page #scCreditSalesModal .modal-content{max-height:100%;min-height:0}
.shift-close-page #scCreditSalesModal .modal-body{max-height:none;min-height:0;overflow:auto}
.shift-close-page #scCreditSalesModal .modal-header,.shift-close-page #scCreditSalesModal .modal-footer{flex-shrink:0}
.sc-cs-toolbar{display:flex;gap:12px;flex-wrap:wrap;align-items:end;justify-content:space-between;padding:12px;border:1px solid var(--bs-border-color);border-radius:8px;background:var(--bs-tertiary-bg)}
.sc-cs-disable{display:flex;gap:12px;align-items:center;flex-wrap:wrap;padding:12px 0}
#scCsGrid{min-width:1250px;table-layout:fixed} #scCsGrid th,#scCsGrid td{padding:6px!important}
#scCsGrid .form-control,#scCsGrid .form-select{min-width:0;max-width:none;width:100%;font-size:13px}
#scCsGrid .sc-cs-rate{display:block;font-size:11px;white-space:normal}
#scCsGrid th:nth-child(1){width:120px} #scCsGrid th:nth-child(2){width:220px} #scCsGrid th:nth-child(3){width:190px}
#scCreditSalesModal .sc-cs-error{white-space:normal;overflow-wrap:anywhere} #scCreditSalesModal [hidden]{display:none!important}
@media(max-width:760px){.shift-close-page #scCreditSalesModal .modal-dialog{height:calc(100dvh - 1rem);margin:.5rem auto}.sc-cs-toolbar>*{flex:1 1 145px}}

/* Credit-customer quick add: child dialog within the existing Bootstrap focus trap. */
#scCreditSalesModal .modal-content{position:relative}
#scCsCustomerPopup{position:absolute;inset:0;z-index:10;background:rgba(0,0,0,.58);display:flex;align-items:center;justify-content:center;padding:18px;overflow:hidden}
#scCsCustomerPopup .sc-customer-dialog{width:min(750px,100%);max-height:100%;min-height:0;display:flex;flex-direction:column;background:var(--bs-body-bg,#fff);color:var(--bs-body-color,#182333);border:2px solid #e83e98;border-radius:14px;box-shadow:0 18px 52px #0004;overflow:hidden;margin:0}
#scCsCustomerPopup .sc-customer-heading{position:relative;flex:none;padding:18px 44px;border-bottom:1px solid var(--bs-border-color);text-align:center}
#scCsCustomerPopup .sc-customer-heading h5{font-size:clamp(19px,2.2vw,28px);font-weight:500;display:flex;align-items:center;justify-content:center;gap:8px;margin:0}
#scCsCustomerPopup .sc-customer-heading img{width:54px;height:54px;object-fit:contain}
#scCsCustomerPopup .sc-customer-heading .btn-close{position:absolute;right:16px;top:20px}
#scCsCustomerPopup .sc-customer-body{min-height:0;overflow:auto;padding:18px 20px}
#scCsCustomerPopup .sc-customer-table{table-layout:fixed;width:100%;color:inherit}
#scCsCustomerPopup .sc-customer-table th{background:#20b1ce;color:#102c40;font-weight:700;padding:12px 10px;border:0}
#scCsCustomerPopup .sc-customer-table th:first-child{width:22%}
#scCsCustomerPopup .sc-customer-table td{vertical-align:middle;padding:12px 10px;border:0;background:transparent;color:inherit}
#scCsCustomerPopup .sc-customer-table input{width:100%;min-width:0;max-width:none;min-height:42px;border-radius:4px}
#scCsCustomerPopup .sc-customer-footer{flex:none;text-align:center;padding:16px 20px 20px}
#scCsCustomerPopup .sc-customer-footer button{min-width:185px;max-width:100%;font-weight:700}
@media(max-width:760px){#scCsCustomerPopup{padding:8px}#scCsCustomerPopup .sc-customer-heading{padding:12px 35px}#scCsCustomerPopup .sc-customer-heading img{width:36px;height:36px}#scCsCustomerPopup .sc-customer-body{padding:10px}#scCsCustomerPopup .sc-customer-table td{padding:8px 5px}#scCsCustomerPopup .sc-customer-table th:first-child{width:20%}#scCsCustomerPopup .sc-customer-footer{padding:10px}}
</style>
</head><body><div class="app-shell">
<?php require __DIR__.'/include/sidebar.php'; ?>
<main class="main-stage"><?php require __DIR__.'/include/topbar.php'; ?>
<section class="page-content shift-close-page sc-date-unavailable">
<script src="assets/js/toaster.js"></script><script src="assets/js/app.js"></script><script src="assets/js/theme.js"></script><script src="assets/js/layout.js"></script>
<!-- Reference layout: Back / centered title / Duty History -->
<div class="sc-reference-banner sc-no-print">
 <a class="btn sc-green" href="cashiers-on-duty.php"><i data-lucide="arrow-left"></i> Back</a>
 <h1>Cashier Shift Closing Page <img src="assets/img/shift/cashier.webp" alt="" class="sc-title-illustration"></h1>
 <a class="btn sc-green" href="cashier-duty-history.php"><i data-lucide="history"></i> Duty History</a>
</div>
<div id="scAlert" class="alert alert-danger" data-keep-inline hidden role="alert"></div>
<div class="sc-tile sc-identity-panel"><div class="sc-tile-content">
 <div class="sc-identity">
  <img class="sc-avatar" id="scAvatar" src="assets/img/shift/cashier.webp" alt="Cashier avatar">
  <div class="sc-identity-details flex-grow-1">
   <div class="sc-identity-row">
    <span class="sc-identity-label">Cashier Name</span>
    <span class="sc-identity-value sc-cashier-value"><strong id="scCashier">Loading cashier...</strong><span class="sc-cashier-phone" id="scCashierMobile" hidden></span></span>
    <button type="button" class="sc-header-edit sc-no-print" data-duty-edit="cashier" aria-label="Edit cashier" title="Edit cashier"><i data-lucide="square-pen"></i></button>
   </div>
   <div class="sc-identity-row">
    <span class="sc-identity-label">Duty Start Day</span>
    <span class="sc-identity-value" id="scDutyDay">—</span>
    <button type="button" class="sc-header-edit sc-no-print" data-duty-edit="date" aria-label="Edit duty date" title="Edit duty date"><i data-lucide="square-pen"></i></button>
   </div>
   <div class="sc-identity-row">
    <span class="sc-identity-label">Shift Name</span>
    <span class="sc-identity-value" id="scShiftName">—</span>
    <button type="button" class="sc-header-edit sc-no-print" data-duty-edit="shift" aria-label="Edit shift" title="Edit shift"><i data-lucide="square-pen"></i></button>
   </div>
   <span id="scShiftMeta" class="visually-hidden">Loading shift details...</span>
  </div>
  <div class="sc-identity-aside sc-no-print"><button class="btn sc-refresh" type="button" id="scReload"><i data-lucide="refresh-cw"></i><span>Refresh</span></button><div class="mt-2" id="scStatus"></div></div>
 </div>
</div></div>
<div class="sc-tile sc-readings-panel">
 <div class="sc-title sc-title-center"><button class="sc-heading-action sc-no-print" id="scChangeReadings" type="button">Change Readings <i data-lucide="chevron-right-circle"></i></button><span class="sc-pill sc-no-print" id="scGunCount">0 guns</span></div>
 <div class="sc-tile-content"><div class="table-responsive"><table class="table table-hover sc-table" id="scGunTable"><thead><tr><th>SL No</th><th>Gun Name</th><th>Opening Reading</th><th>Closing Reading</th><th>Sales</th><th>Testing</th><th>Litres Sold</th><th>Price</th><th>Amount</th></tr></thead><tbody id="scGunRows"></tbody></table></div>
 <div id="scMeterNote" class="sc-warning" role="status"></div>
 <button class="d-none" id="scSaveReadings" type="button" hidden>Change Readings</button>
 </div></div>
<div class="row g-3 sc-reconciliation-columns">
 <div class="col-xl-6"><div class="sc-tile h-auto sc-money-section"><div class="sc-title sc-title-center"><img class="sc-pic" src="assets/img/shift/ledger.webp" alt=""> Amounts You Should Receive</div><div class="sc-tile-content">
   <div class="sc-summary-row"><span class="sc-summary-name"><img class="sc-pic" src="assets/img/shift/gun.webp" alt=""><span class="sc-summary-label">Total Fuel Sales</span></span><span class="sc-amount" id="scFuelTotal">₹0.00</span></div>
   <div class="sc-summary-row"><span class="sc-summary-name"><img class="sc-pic" src="assets/img/shift/lube.webp" alt=""><span class="sc-summary-label">Lube Sales</span></span><div class="text-end"><span class="sc-amount" id="scLubeTotal">₹0.00</span><button id="scOpenLube" type="button" class="btn btn-link btn-sm sc-no-print">Add</button></div></div>
   <div class="sc-summary-row"><span class="sc-summary-name"><img class="sc-pic" src="assets/img/shift/cash.webp" alt=""><span class="sc-summary-label">Office Amount Given</span></span><div class="text-end"><span class="sc-amount" id="scOfficeTotal">₹0.00</span><button class="btn btn-link btn-sm sc-no-print" data-adjust="office_given" type="button">Add</button></div></div>
   <div class="sc-summary-row"><span class="sc-summary-name"><img class="sc-pic" src="assets/img/shift/credit.webp" alt=""><span class="sc-summary-label">Credit Collections</span></span><div class="text-end"><span class="sc-amount" id="scCollections">₹0.00</span><button id="scOpenCredit" class="btn btn-link btn-sm sc-no-print" type="button">Add</button></div></div>
   <div class="sc-summary-row"><strong>Grand Total</strong><strong class="sc-amount" id="scExpected">₹0.00</strong></div>

   </div></div>
   <div class="sc-tile sc-product-section"><div class="sc-title sc-title-center">TOTAL SALES - PRODUCT WISE</div><div class="sc-tile-content"><div class="table-responsive"><table class="table sc-table table-sm"><thead><tr><th>SL No</th><th>Product</th><th>Total Litres</th><th>Total Amount</th></tr></thead><tbody id="scProducts"></tbody></table></div></div></div>
   <div class="sc-tile sc-cash-section"><div class="sc-title sc-title-center">CASH RECEIVED <img class="sc-pic" src="assets/img/shift/cash.webp" alt=""></div><div class="sc-tile-content">
    <div class="sc-cash-overview"><strong id="scCashHandover">₹0.00</strong><button type="button" class="btn sc-green sc-no-print" data-adjust="cash_handover"><img class="sc-btn-pic" src="assets/img/shift/cash.webp" alt=""> Add Cash Received</button></div>
    <div id="scCashEmpty" class="sc-cash-empty" hidden>You Have Not Received Any Cash Amount From Your Cashier</div>
    <div class="table-responsive mt-3" id="scCashHistoryWrap"><table class="table table-sm sc-table"><thead><tr><th>SL No</th><th>Date</th><th>Amount</th><th>Notes</th><th class="sc-no-print">Actions</th></tr></thead><tbody id="scCashList"></tbody></table></div>
   </div></div>
 </div>
 <div class="col-xl-6"><div class="sc-tile sc-collection-section"><div class="sc-title sc-title-center"><img class="sc-pic" src="assets/img/shift/cash.webp" alt=""><span class="sc-heading-action">Enter Collection Details</span><button type="button" id="scClosingNotesOpen" class="btn btn-outline-secondary btn-sm sc-no-print ms-auto">Notes</button></div>
   <div class="sc-tile-content"><div class="sc-tender-summary" id="scTenderSummary" aria-live="polite"></div>
    <div class="sc-total mt-3"><div class="sc-summary-row"><strong><i data-lucide="check-circle" class="text-success"></i> You Totally Received:</strong><strong id="scDeclared" class="sc-amount">₹0.00</strong></div>
      <div class="sc-summary-row"><strong id="scDifferenceLabel">Cashier Shortage Amt:</strong><strong id="scDifference" class="sc-amount">₹0.00</strong></div>
      <div class="sc-summary-row"><strong>Net Collection Due</strong><strong id="scGrand" class="sc-amount">₹0.00</strong></div>
      <div id="scFinalWarning" class="sc-warning"></div>
      <input type="hidden" id="scActualClosingDate"><input type="hidden" id="scActualClosingTime"><div class="sc-actions justify-content-center sc-no-print mt-3"><button id="scSaveDraft" class="d-none" type="button" hidden>Save Draft</button><button id="scEndDuty" class="btn sc-green sc-end-duty" type="button"><i data-lucide="check"></i> End Duty</button></div>
    </div>

   </div></div>
 </div>
</div>
<details class="sc-tile sc-source-details" hidden><summary class="sc-title"><img src="assets/img/shift/receipt.webp" class="sc-pic" alt=""> Shift Transactions & Supporting Records </summary>
 <div class="sc-tile-content"><div class="table-responsive"><table class="table table-sm table-hover sc-table"><thead><tr><th>Type</th><th>Reference / Details</th><th>Amount</th><th class="sc-no-print">Actions</th></tr></thead><tbody id="scSources"></tbody></table></div>
 <div class="sc-actions sc-no-print mt-2"><button class="btn btn-outline-secondary btn-sm" id="scLinkExisting" type="button"><i data-lucide="link"></i> Link Existing Transaction</button>
 </div></div></details>
<div class="sc-reference-downloads sc-no-print">
 <button class="btn sc-green" id="scDownloadDuty" type="button"><i data-lucide="download"></i> Download Duty Sheet</button>
 <button class="btn sc-green" id="scDownloadCredit" type="button"><i data-lucide="download"></i> Download Credits Sheet</button>
 <button class="btn sc-green" id="scDownloadLube" type="button"><i data-lucide="download"></i> Download Lubes Sheet</button>
 <button class="btn btn-outline-secondary" type="button" onclick="window.print()"><i data-lucide="printer"></i> Print</button>
</div>

<!-- Editable cashier header: select a value, then confirm before changing shift custody. -->
<div class="modal fade sc-pop sc-edit-dialog" id="scHeaderEditModal" tabindex="-1" aria-hidden="true">
 <div class="modal-dialog modal-md modal-dialog-centered"><form class="modal-content" id="scHeaderEditForm">
  <div class="modal-header"><h5 class="modal-title" id="scHeaderEditTitle">Change Cashier On Duty</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body">
   <div class="d-flex gap-2 align-items-center mb-3"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong><span class="small text-muted ms-auto sc-duty-date"></span></div>
   <div class="sc-edit-row" data-edit-field="cashier"><label class="form-label fw-semibold" for="scHeaderEmployee">Select Cashier *</label><select class="form-select" id="scHeaderEmployee"></select></div>
   <div class="sc-edit-row" data-edit-field="date"><label class="form-label fw-semibold" for="scHeaderDate">Select Duty Date *</label><input class="form-control" type="date" id="scHeaderDate"></div>
   <div class="sc-edit-row" data-edit-field="shift"><label class="form-label fw-semibold" for="scHeaderShift">Select Shift *</label><select class="form-select" id="scHeaderShift"></select></div>
   <div class="sc-edit-row" data-edit-field="mobile" hidden><label class="form-label fw-semibold" for="scHeaderMobile">Cashier Mobile</label><input class="form-control" id="scHeaderMobile" type="tel" inputmode="numeric" maxlength="10" placeholder="10-digit mobile number"></div>
   <div data-reason-wrap><label class="form-label fw-semibold mt-2" for="scHeaderReason">Reason for Change *</label><textarea class="form-control" id="scHeaderReason" rows="2" maxlength="255" placeholder="Reason for correcting active duty details"></textarea></div>
   <div class="small text-warning-emphasis mt-2" id="scHeaderRule" hidden></div>
   <div id="scLegacyReceiptReview" class="border rounded p-2 mt-2" hidden><div class="fw-semibold text-danger">Review saved cash handovers</div><div id="scLegacyReceiptList" class="small mb-2"></div><div class="form-check"><input type="checkbox" id="scLegacyReceiptConfirm" class="form-check-input"><label for="scLegacyReceiptConfirm" class="form-check-label small">I confirm these handovers belong to the corrected working date and their saved timestamps are not the actual operating times. Use the corrected shift's opening as the operational timestamp; retain the original timestamps in the audit history.</label></div></div>
  </div>
  <div class="modal-footer justify-content-center"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn sc-green" id="scHeaderReview">Review Change</button></div>
 </form></div>
</div>
<div class="modal fade sc-pop sc-edit-dialog" id="scHeaderConfirmModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
 <div class="modal-header"><h5 class="modal-title" id="scHeaderConfirmTitle">Confirm Duty Change</h5></div>
 <div class="modal-body text-center"><p class="mb-2" id="scHeaderConfirmMessage">Are you sure?</p><strong id="scHeaderConfirmBefore"></strong><div class="my-1">↓</div><strong class="text-success" id="scHeaderConfirmAfter"></strong></div>
 <div class="modal-footer justify-content-center"><button type="button" class="btn btn-danger" id="scHeaderConfirmNo">No</button><button type="button" class="btn sc-green" id="scHeaderConfirmYes">Save</button></div>
 </div></div></div>

<div class="modal fade sc-pop sc-section-modal" id="scUpiModal" data-payment-code="UPI" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content sc-method-form" data-payment-code="UPI">
    <div class="modal-header"><div class="sc-modal-person"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong></div><h5 class="modal-title"><img src="assets/img/shift/wallet.webp" alt="">Wallet Sales</h5><span class="sc-duty-date small fw-semibold"></span><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="table-responsive"><table class="table table-sm sc-table sc-section-table"><thead class="sc-method-thead"></thead><tbody class="sc-method-body"></tbody></table></div>
     <div class="sc-method-actions text-center"><button type="button" class="btn btn-outline-primary btn-sm sc-method-add" hidden>Add Row</button></div>
     <div class="sc-ledger"><h5 class="sc-method-total">Wallet Sales: ₹0.00</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead class="sc-method-history-head"></thead><tbody class="sc-method-history"></tbody></table></div></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button><button class="btn sc-green sc-method-save" type="submit">Save</button></div>
  </form></div></div>
<div class="modal fade sc-pop sc-section-modal" id="scCardModal" data-payment-code="CARD" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content sc-method-form" data-payment-code="CARD">
    <div class="modal-header"><div class="sc-modal-person"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong></div><h5 class="modal-title"><img src="assets/img/shift/wallet.webp" alt="">Card / EDC Sales</h5><span class="sc-duty-date small fw-semibold"></span><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="table-responsive"><table class="table table-sm sc-table sc-section-table"><thead class="sc-method-thead"></thead><tbody class="sc-method-body"></tbody></table></div>
     <div class="sc-method-actions text-center"><button type="button" class="btn btn-outline-primary btn-sm sc-method-add" hidden>Add Row</button></div>
     <div class="sc-ledger"><h5 class="sc-method-total">Card / EDC Sales: ₹0.00</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead class="sc-method-history-head"></thead><tbody class="sc-method-history"></tbody></table></div></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button><button class="btn sc-green sc-method-save" type="submit">Save</button></div>
  </form></div></div>
<div class="modal fade sc-pop sc-section-modal" id="scBankModal" data-payment-code="BANK" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content sc-method-form" data-payment-code="BANK">
    <div class="modal-header"><div class="sc-modal-person"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong></div><h5 class="modal-title"><img src="assets/img/shift/cash.webp" alt="">Bank Transfer</h5><span class="sc-duty-date small fw-semibold"></span><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="table-responsive"><table class="table table-sm sc-table sc-section-table"><thead class="sc-method-thead"></thead><tbody class="sc-method-body"></tbody></table></div>
     <div class="sc-method-actions text-center"><button type="button" class="btn btn-outline-primary btn-sm sc-method-add" hidden>Add Row</button></div>
     <div class="sc-ledger"><h5 class="sc-method-total">Bank Transfer: ₹0.00</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead class="sc-method-history-head"></thead><tbody class="sc-method-history"></tbody></table></div></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button><button class="btn sc-green sc-method-save" type="submit">Save</button></div>
  </form></div></div>
<div class="modal fade sc-pop sc-section-modal" id="scChequeModal" data-payment-code="CHEQUE" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content sc-method-form" data-payment-code="CHEQUE">
    <div class="modal-header"><div class="sc-modal-person"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong></div><h5 class="modal-title"><img src="assets/img/shift/receipt.webp" alt="">Cheque Sales</h5><span class="sc-duty-date small fw-semibold"></span><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="table-responsive"><table class="table table-sm sc-table sc-section-table"><thead class="sc-method-thead"></thead><tbody class="sc-method-body"></tbody></table></div>
     <div class="sc-method-actions text-center"><button type="button" class="btn btn-outline-primary btn-sm sc-method-add" hidden>Add Row</button></div>
     <div class="sc-ledger"><h5 class="sc-method-total">Cheque Sales: ₹0.00</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead class="sc-method-history-head"></thead><tbody class="sc-method-history"></tbody></table></div></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button><button class="btn sc-green sc-method-save" type="submit">Save</button></div>
  </form></div></div>
<div class="modal fade sc-pop sc-section-modal" id="scNeftModal" data-payment-code="NEFT" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content sc-method-form" data-payment-code="NEFT">
    <div class="modal-header"><div class="sc-modal-person"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong></div><h5 class="modal-title"><img src="assets/img/shift/receipt.webp" alt="">NEFT Collections</h5><span class="sc-duty-date small fw-semibold"></span><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="table-responsive"><table class="table table-sm sc-table sc-section-table"><thead class="sc-method-thead"></thead><tbody class="sc-method-body"></tbody></table></div>
     <div class="sc-method-actions text-center"><button type="button" class="btn btn-outline-primary btn-sm sc-method-add" hidden>Add Row</button></div>
     <div class="sc-ledger"><h5 class="sc-method-total">NEFT Collections: ₹0.00</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead class="sc-method-history-head"></thead><tbody class="sc-method-history"></tbody></table></div></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button><button class="btn sc-green sc-method-save" type="submit">Save</button></div>
  </form></div></div>
<div class="modal fade sc-pop sc-section-modal" id="scRtgsModal" data-payment-code="RTGS" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content sc-method-form" data-payment-code="RTGS">
    <div class="modal-header"><div class="sc-modal-person"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong></div><h5 class="modal-title"><img src="assets/img/shift/receipt.webp" alt="">RTGS Collections</h5><span class="sc-duty-date small fw-semibold"></span><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="table-responsive"><table class="table table-sm sc-table sc-section-table"><thead class="sc-method-thead"></thead><tbody class="sc-method-body"></tbody></table></div>
     <div class="sc-method-actions text-center"><button type="button" class="btn btn-outline-primary btn-sm sc-method-add" hidden>Add Row</button></div>
     <div class="sc-ledger"><h5 class="sc-method-total">RTGS Collections: ₹0.00</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead class="sc-method-history-head"></thead><tbody class="sc-method-history"></tbody></table></div></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button><button class="btn sc-green sc-method-save" type="submit">Save</button></div>
  </form></div></div>
<div class="modal fade sc-pop sc-section-modal" id="scImpsModal" data-payment-code="IMPS" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content sc-method-form" data-payment-code="IMPS">
    <div class="modal-header"><div class="sc-modal-person"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong></div><h5 class="modal-title"><img src="assets/img/shift/receipt.webp" alt="">IMPS Collections</h5><span class="sc-duty-date small fw-semibold"></span><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body"><div class="table-responsive"><table class="table table-sm sc-table sc-section-table"><thead class="sc-method-thead"></thead><tbody class="sc-method-body"></tbody></table></div>
     <div class="sc-method-actions text-center"><button type="button" class="btn btn-outline-primary btn-sm sc-method-add" hidden>Add Row</button></div>
     <div class="sc-ledger"><h5 class="sc-method-total">IMPS Collections: ₹0.00</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead class="sc-method-history-head"></thead><tbody class="sc-method-history"></tbody></table></div></div></div>
    <div class="modal-footer"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Close</button><button class="btn sc-green sc-method-save" type="submit">Save</button></div>
  </form></div></div>
<div class="modal fade sc-pop sc-section-modal" id="scCreditSalesModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
 <div class="modal-header"><div class="sc-modal-person"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong></div><h5 class="modal-title"><img src="assets/img/shift/credit.webp" alt=""> Credit Sales</h5><span class="sc-duty-date small fw-semibold"></span><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body">
 <div id="scCsAlert" class="alert sc-cs-error" role="alert" hidden></div>
 <div id="scCsEntry" hidden>
 <div class="sc-cs-toolbar"><button type="button" class="btn sc-green" id="scCsAddCustomer">+ Add New Credit Customer</button>
 <div><label class="form-label fw-semibold" for="scCsCount">Select No of Lines</label><select class="form-select" id="scCsCount"><option>5</option><option selected>10</option><option>15</option><option>20</option><option>25</option><option>30</option><option>50</option></select></div>
 <div><label class="form-label" for="scCsSearch">Search Credit Customer</label><input class="form-control" id="scCsSearch" type="search" placeholder="Name or vehicle"></div>
 <button type="button" class="btn sc-green" id="scCsMore">+ Add New Credit Slips</button></div>

 <div class="sc-cs-disable"><strong>Disable Fields?</strong>
 <label class="form-check mb-0"><input type="checkbox" class="form-check-input sc-cs-disable-check" value="issue"><span class="form-check-label">Credit No</span></label><label class="form-check mb-0"><input type="checkbox" class="form-check-input sc-cs-disable-check" value="customer"><span class="form-check-label">Customer Name</span></label><label class="form-check mb-0"><input type="checkbox" class="form-check-input sc-cs-disable-check" value="product"><span class="form-check-label">Product</span></label><label class="form-check mb-0"><input type="checkbox" class="form-check-input sc-cs-disable-check" value="vehicle"><span class="form-check-label">Veh No</span></label><label class="form-check mb-0"><input type="checkbox" class="form-check-input sc-cs-disable-check" value="qty"><span class="form-check-label">Quantity</span></label><label class="form-check mb-0"><input type="checkbox" class="form-check-input sc-cs-disable-check" value="amount"><span class="form-check-label">Amount</span></label><label class="form-check mb-0"><input type="checkbox" class="form-check-input sc-cs-disable-check" value="cash"><span class="form-check-label">Cash Given</span></label>
 </div><p class="small text-muted mb-2">Blank rows are ignored. Disabled fields retain their values; required fields must still be supplied. Credit No may be left blank for automatic numbering. Quantity is rounded to the nearest 0.001 L and Amount is shown to the nearest whole rupee. Cash Given is cash paid out to the customer from the cashier's drawer, not linked to fuel: the customer owes it on top of the slip amount, and it reduces the cash the cashier must hand over. A row may have only Customer and Cash Given, with no product or quantity.</p>
 <div class="table-responsive"><table class="table sc-table sc-section-table" id="scCsGrid"><thead><tr><th>Credit No</th><th>Credit Customer *</th><th>Product *</th><th>Qty (L) *</th><th>Amount (₹) *</th><th>Vehicle No</th><th>Cash Given</th><th>Driver Name</th></tr></thead><tbody id="scCsRows"></tbody></table></div>
 <div class="d-flex gap-3 justify-content-end flex-wrap mb-3"><strong>Entry Total: <span id="scCsTotal">₹0.00</span></strong><strong>Cash Given: <span id="scCsCashTotal">₹0.00</span></strong><strong>Customer Owes: <span id="scCsDue">₹0.00</span></strong></div>
 </div>
 <div class="sc-credit-top"><strong>Saved Credit Sales + Cash Given: <span class="sc-amount" id="scCreditIssuedModalTotal">₹0.00</span></strong></div>
 <div id="scCreditEmpty" class="text-muted text-center py-3" hidden>No credit sales recorded for this duty.</div>
 <div class="table-responsive sc-credit-table" id="scCreditIssuedTable"><table class="table sc-table table-sm"><thead><tr><th>SL No</th><th>Credit No</th><th>Customer</th><th>Product</th><th>Qty</th><th>Amount</th><th>Cash Given</th><th>Vehicle / Driver</th><th>Date</th><th>Actions</th></tr></thead><tbody id="scCreditIssuedRows"></tbody></table></div></div>
 <div class="modal-footer justify-content-between"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn sc-green" id="scSaveCreditBatch" hidden>Save Credit Sales</button></div>
 <div id="scCsCustomerPopup" class="sc-customer-overlay" hidden>
  <form id="scCsCustomerForm" class="sc-customer-dialog" role="dialog" aria-modal="true" aria-labelledby="scCsCustomerTitle">
   <div class="sc-customer-heading"><h5 id="scCsCustomerTitle"><img src="assets/img/menu/credit-customers.webp" alt=""> Add Credit Customer</h5><button type="button" class="btn-close" id="scCsCustomerCancel" aria-label="Close add credit customer"></button></div>
   <div class="sc-customer-body">
    <div id="scCsCustomerAlert" class="alert sc-cs-error" role="alert" hidden></div>
    <table class="table sc-customer-table mb-0"><thead><tr><th scope="col">SL No</th><th scope="col">Customer Name</th></tr></thead><tbody>
    <?php for ($customerRow = 1; $customerRow <= 5; $customerRow++): ?>
      <tr><td><?= $customerRow ?></td><td><input type="text" name="customer_names[]" id="scCsCustomerName<?= $customerRow ?>" class="form-control sc-customer-name" maxlength="150" placeholder="Customer Name" aria-label="Customer name <?= $customerRow ?>" autocomplete="off"></td></tr>
    <?php endfor; ?>
    </tbody></table>
   </div>
   <div class="sc-customer-footer"><button type="submit" class="btn sc-green" id="scSaveCreditCustomers">✓ SAVE</button></div>
  </form>
 </div>
</div></div></div>
<div class="modal fade sc-pop sc-section-modal" id="scClosingNotesModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form id="scNotesForm" class="modal-content"><div class="modal-header"><h5 class="modal-title">Closing Notes</h5><button class="btn-close" data-bs-dismiss="modal" type="button" aria-label="Close"></button></div><div class="modal-body"><textarea id="scNotes" class="form-control" rows="3" maxlength="1000"></textarea></div><div class="modal-footer"><button class="btn btn-danger" data-bs-dismiss="modal" type="button">Close</button><button type="submit" class="btn sc-green" id="scNotesSave">Save</button></div></form></div></div>
<div id="scTenderInputs" hidden aria-hidden="true"></div>
<!-- Reuse Bootstrap shipped with the existing ERP; no additional modal library. -->
<div class="modal fade sc-pop" id="scAdjustmentModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" id="scAdjustmentForm"><div class="modal-header"><h5 class="modal-title" id="scAdjustmentTitle">Add Amount</h5><button class="btn-close" data-bs-dismiss="modal" type="button" aria-label="Close"></button></div>
 <div class="modal-body"><div class="mb-3"><label class="form-label">Amount (₹) *</label><input class="form-control" id="scAdjustAmount" type="text" inputmode="decimal" data-validation="number" min="0.01" step="0.01" required></div>
 <div class="mb-3"><label class="form-label">Payment Method *</label><select id="scAdjustMethod" class="form-select" required></select></div>
 <div class="mb-3"><label class="form-label">Reference No.</label><input class="form-control" id="scAdjustRef" maxlength="100"></div>
 <div><label class="form-label">Description / Notes</label><textarea class="form-control" rows="2" id="scAdjustNotes" maxlength="255"></textarea></div><div class="sc-ledger mt-3"><h5>Saved Entries</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>Date</th><th>Amount</th><th>Notes</th><th>Actions</th></tr></thead><tbody id="scOfficeHistory"></tbody></table></div></div></div>
 <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Cancel</button><button class="btn btn-success" type="submit">Save Entry</button></div></form></div></div>
<div class="modal fade sc-pop" id="scLubeModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><form id="scLubeForm" class="modal-content"><div class="modal-header"><h5 class="modal-title"><img src="assets/img/shift/lube.webp" class="sc-pic" alt=""> Add Lubes Sales</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
 <div class="modal-body"><div class="table-responsive"><table class="table sc-table table-sm"><thead><tr><th>Product</th><th>Table Stock</th><th>Qty Sold</th><th>Price</th><th>Mode</th></tr></thead><tbody id="scLubeProducts"></tbody></table></div><div class="sc-ledger mt-3"><h5>Saved Lubes Sales</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>Reference</th><th>Product</th><th>Qty</th><th>Rate</th><th>Total</th><th>Actions</th></tr></thead><tbody id="scLubeHistory"></tbody></table></div></div></div>
 <div class="modal-footer"><a href="lubes-sales.php" class="btn btn-outline-secondary">Open Full Lubes Sales</a><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Save & Link Sale</button></div></form></div></div>
<div class="modal fade sc-pop" id="scCreditModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form id="scCreditForm" class="modal-content"><div class="modal-header"><h5 class="modal-title"><img src="assets/img/shift/credit.webp" class="sc-pic" alt=""> Credit Payment Collection</h5><button class="btn-close" data-bs-dismiss="modal" type="button"></button></div>
 <div class="modal-body"><div class="mb-3"><label class="form-label">Credit Customer *</label><select id="scCreditCustomer" class="form-select" required></select></div>
 <div class="mb-3"><label class="form-label">Mode *</label><select id="scCreditMethod" class="form-select" required></select></div>
 <div id="scCreditExtra"></div>
 <div class="mb-3"><label class="form-label">Amount *</label><input id="scCreditAmount" class="form-control" type="text" inputmode="decimal" data-validation="number" min="0.01" step="0.01" required></div>
 <div class="mb-3"><label class="form-label">Reference No.</label><input id="scCreditRef" class="form-control" maxlength="100"></div><div class="sc-ledger mt-3"><h5>Saved Credit Collections</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>Receipt</th><th>Amount</th><th>Actions</th></tr></thead><tbody id="scCollectionHistory"></tbody></table></div></div></div>
 <div class="modal-footer"><a class="btn btn-outline-secondary" href="credit-payments.php">Full Payments Page</a><button class="btn sc-green" type="submit">Add Payment Collection</button></div></form></div></div>
<div class="modal fade sc-pop" id="scLinkModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form id="scLinkForm" class="modal-content"><div class="modal-header"><h5 class="modal-title">Link Posted Transaction</h5><button class="btn-close" type="button" data-bs-dismiss="modal"></button></div><div class="modal-body">
 <label class="form-label">Transaction Type</label><select id="scLinkKind" class="form-select mb-3"><option value="lube_sale">Lube Sale</option><option value="collection">Credit Collection</option></select>
 <label class="form-label">Transaction ID</label><input id="scLinkId" class="form-control" type="text" inputmode="numeric" data-validation="number" min="1" step="1" required></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Link Transaction</button></div></form></div></div>

<!-- Dedicated dialogs modeled on the legacy cashier duty workflow. All posting uses the existing authenticated APIs. -->
<div class="modal fade sc-pop" id="scReadingsModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="scReadingsForm">
 <div class="modal-header"><h5 class="modal-title"><img src="assets/img/shift/gun.webp" alt=""> Change Readings</h5><button class="btn-close" data-bs-dismiss="modal" type="button" aria-label="Close"></button></div>
 <div class="modal-body"><div class="d-flex flex-wrap justify-content-between gap-2 align-items-center mb-2"><button type="button" id="scRateOpen" class="btn btn-outline-primary btn-sm">Duty Price Change</button></div>
 <div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>SL No</th><th>Gun / Fuel</th><th>Opening</th><th>Closing Reading</th><th>Testing (L)</th></tr></thead><tbody id="scReadingEditRows"></tbody></table></div><div id="scTestingPeriods" class="mt-3"></div><div class="sc-warning" id="scReadingError"></div></div>
 <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn sc-green" type="submit">Save Readings</button></div></form></div></div>
<div class="modal fade sc-pop" id="scCashModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="scCashForm">
 <div class="modal-header"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><h5 class="modal-title"><img src="assets/img/shift/cash.webp" alt=""> Add New Cash Received</h5><button class="btn-close" data-bs-dismiss="modal" type="button" aria-label="Close"></button></div>
 <div class="modal-body"><div class="d-flex flex-wrap justify-content-between gap-2 align-items-center mb-2"><span class="fw-semibold sc-cashier-name"></span><span class="small text-muted sc-duty-date"></span></div>

 <div class="small text-muted mb-2">Saved cash receipts automatically update the Cash collection total.</div>
 <div class="d-flex gap-2 align-items-center mb-2"><button type="button" id="scDenomButton" class="btn btn-outline-secondary btn-sm">🧮 Currency denominations</button></div>
 <div id="scDenomPanel" class="sc-ledger" hidden><strong class="d-block mb-2" id="scDenomTitle">Denomination Calculator (₹)</strong><div id="scDenomGrid" class="sc-denom-grid"></div><div class="d-flex justify-content-between align-items-center mt-2"><strong id="scDenomTotal">₹0.00</strong><button class="btn btn-outline-success btn-sm" type="button" id="scApplyDenom">Use this amount</button></div></div>
 <div class="table-responsive"><table class="table table-sm sc-table sc-cash-table"><thead><tr><th>Date *</th><th>Amount</th><th>Denominations</th></tr></thead><tbody id="scCashEntryRows"></tbody></table></div>
 <div class="mb-2"><label class="form-label fw-semibold" for="scCashBatchNotes">Notes</label><textarea id="scCashBatchNotes" class="form-control" maxlength="255" rows="2"></textarea></div>
 <button class="btn btn-outline-primary btn-sm" type="button" id="scAddCashRow" hidden>+ Add Another Row</button>
 <div class="sc-ledger"><h5>Cash Received: <span id="scCashModalTotal">₹0.00</span></h5><div class="small mb-2" id="scDenomSummary"></div><div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>SL No</th><th>Date</th><th>Amount</th><th>Notes</th><th class="sc-no-print">Actions</th></tr></thead><tbody id="scCashModalHistory"></tbody></table></div></div></div>
 <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button><button class="btn sc-green" type="submit">Save</button></div></form></div></div>
<div class="modal fade sc-pop" id="scAdvanceModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><form class="modal-content" id="scAdvanceForm"><div class="modal-header"><h5 class="modal-title"><img src="assets/img/shift/cash.webp" alt=""> Advance Amount Returned to Office</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><div class="d-flex align-items-center gap-2 mb-2"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong><span class="ms-auto small sc-duty-date"></span></div><div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>SL No</th><th>Amount</th><th>Notes</th></tr></thead><tbody><tr><td>1</td><td><input id="scAdvanceAmount" class="form-control" type="text" inputmode="decimal" data-validation="number" min="0.01" step="0.01" required></td><td><input id="scAdvanceNotes" class="form-control" maxlength="255"></td></tr></tbody></table></div><details class="mt-2 sc-extra-payment"><summary>Payment Method</summary><div class="row g-2 mt-1"><div class="col-sm-5"><select id="scAdvanceMethod" class="form-select" required></select></div><div class="col-sm-7"><input id="scAdvanceRef" class="form-control" maxlength="100" placeholder="Reference number"></div></div></details>
 <div class="sc-ledger"><h5>Advance Returned: <span id="scAdvanceModalTotal">₹0.00</span></h5><div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>SL No</th><th>Amount</th><th>Notes</th><th>Date</th><th>Actions</th></tr></thead><tbody id="scAdvanceHistory"></tbody></table></div></div></div>
 <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Close</button><button class="btn sc-green" type="submit">Submit</button></div></form></div></div>
<div class="modal fade sc-pop" id="scExpenseModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="scExpenseForm"><div class="modal-header"><h5 class="modal-title"><img src="assets/img/shift/expense.webp" alt=""> Cashier Expenses</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><div class="d-flex justify-content-between gap-2 flex-wrap mb-2 align-items-center"><div><strong class="sc-cashier-name"></strong> <span class="small sc-duty-date"></span></div><button id="scExpenseManage" type="button" class="btn btn-outline-success btn-sm">Add or Edit Expense Name</button></div>
 
 <div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>SL No</th><th>Expense Type</th><th>Amount</th><th>Notes</th></tr></thead><tbody id="scExpenseRows"></tbody></table></div><details class="mt-2 sc-extra-payment"><summary>Payment Method</summary><div class="row g-2 mt-1"><div class="col-sm-5"><select id="scExpensePaymentMethod" class="form-select" required></select></div><div class="col-sm-7"><input id="scExpenseRef" class="form-control" maxlength="100" placeholder="Reference number"></div></div></details>
 <div class="sc-ledger"><h5>Expenses List: <span id="scExpenseModalTotal">₹0.00</span></h5><div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>SL No</th><th>Expense Type</th><th>Amount</th><th>Notes</th><th>Actions</th></tr></thead><tbody id="scExpenseHistory"></tbody></table></div></div></div>
 <div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal" type="button">Close</button><button class="btn sc-green" type="submit">Save</button></div></form></div></div>
<div class="modal fade sc-pop" id="scExpenseMasterModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="scExpenseMasterForm"><div class="modal-header"><h5 class="modal-title"><img src="assets/img/shift/expense.webp" alt=""> Add / Edit Expense Names</h5><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
 <div class="modal-body"><label class="form-label fw-semibold" for="scExpenseMasterName">Expense Name *</label><input id="scExpenseMasterName" class="form-control" maxlength="120" required placeholder="e.g., Water Can"><input type="hidden" id="scExpenseMasterId"><div class="d-flex align-items-center gap-2 mt-2"><button class="btn btn-success" type="submit" id="scExpenseMasterSave">Save Name</button><button class="btn btn-outline-secondary" type="button" id="scExpenseMasterCancel" hidden>Cancel Edit</button></div>
 <div class="sc-ledger"><h5>Available Expenses</h5><div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>SL No</th><th>Expense Type</th><th>Actions</th></tr></thead><tbody id="scExpenseMasterRows"></tbody></table></div></div></div></form></div></div>
<div class="modal fade sc-pop" id="scRateModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable"><form class="modal-content" id="scRateForm"><div class="modal-header"><h5 class="modal-title"><img src="assets/img/shift/gun.webp" alt=""> Duty Price Change</h5><button class="btn-close" data-bs-dismiss="modal" type="button" aria-label="Close"></button></div>
 <div class="modal-body"><div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>Select</th><th>Fuel</th><th>Current Rate</th><th>New Rate *</th></tr></thead><tbody id="scRateRows"></tbody></table></div>
 <h6 class="fw-bold mt-3">Active Gun Meter Readings (for selected fuels)</h6><div class="table-responsive"><table class="table table-sm sc-table"><thead><tr><th>Gun</th><th>Fuel</th><th>Latest Minimum</th><th>Current Meter Reading *</th></tr></thead><tbody id="scRateMeterRows"></tbody></table></div></div>
 <div class="modal-footer"><a href="fuel-rate.php" target="_blank" rel="noopener" class="btn btn-outline-secondary">Open Fuel Rate Master</a><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Change Rate</button></div></form></div></div>
<div class="modal fade sc-pop" id="scAdjustmentDatesModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Correct Adjustment Dates</h5><button class="btn-close" data-bs-dismiss="modal" type="button" aria-label="Close"></button></div><div class="modal-body"><div class="alert alert-warning">Some saved adjustments have a Working Date outside this duty. Review each date before correcting it. A payment entered after shift end is allowed; do not change a valid receipt date just to close a shift. Amounts and denominations will not change.</div><div id="scAdjustmentDateRows"></div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button></div></div></div></div>
<div class="modal fade sc-pop" id="scEndConfirmModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Are You Sure Want To End This Duty?</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="d-flex align-items-center gap-2 mb-3"><img class="sc-mini-avatar sc-cashier-photo" src="assets/img/shift/cashier.webp" alt=""><strong class="sc-cashier-name"></strong><span class="sc-duty-date small ms-auto"></span></div><div class="small text-muted mb-2">Working Date: <strong id="scConfirmWorkingDate"></strong></div><div class="sc-final-summary"><span>Expected</span><strong id="scConfirmExpected">₹0.00</strong><span>Declared</span><strong id="scConfirmDeclared">₹0.00</strong><span>Difference</span><strong id="scConfirmDifference">₹0.00</strong></div><div class="form-check mt-3" id="scConfirmVarianceWrap" hidden><input class="form-check-input" type="checkbox" id="scConfirmVariance"><label for="scConfirmVariance" class="form-check-label text-danger">I confirm this shortage / excess after reviewing the shift.</label></div></div><div class="modal-footer justify-content-center"><button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-info" id="scConfirmPrint">Print</button><button type="button" class="btn sc-green" id="scConfirmYes">Yes - End Duty</button></div></div></div></div>
<script>
(function(){'use strict';
 const $=id=>document.getElementById(id),money=v=>'₹ '+(Number(v)||0).toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2});
 const pic=name=>'assets/img/shift/'+name+'.webp',ic=()=>window.lucide?.createIcons();
 const state={testingAllocations:{},headerField:null,headerPending:null,headerEditable:false,data:null,allowed:[],adjustKind:'',busy:false,adjustToken:'',lubeToken:'',creditToken:'',master:null,rateData:null,denomTarget:null,cashRows:[],expenseTokens:{},tenderDetails:{},selectedMethod:null};
 const ref=new URLSearchParams(location.search).get('shift_ref')||'';
 let closingErrorToast=null,closingErrorText='';
 const notice=(txt,type='danger')=>{const n=$('scAlert'),hasToast=typeof window.showToast==='function';n.hidden=hasToast||!txt;n.textContent=txt;n.className='alert alert-'+type;
   const live=closingErrorToast?.element?.isConnected&&!closingErrorToast.element.classList.contains('is-closing');
   if(txt&&type==='danger'&&live&&closingErrorText===txt)return;
   if(live)closingErrorToast.close();closingErrorToast=null;closingErrorText='';
   if(!txt||!hasToast)return;
   const toast=window.showToast(txt,{type,duration:type==='danger'?0:4,title:type==='danger'?'Shift Closing Error':undefined});
   if(type==='danger'){closingErrorToast=toast;closingErrorText=txt;}
 };
 const mk=(tag,cls,txt)=>{const n=document.createElement(tag);if(cls)n.className=cls;if(txt!==undefined)n.textContent=String(txt);return n;};
 const uuid=()=>Array.from(crypto.getRandomValues(new Uint8Array(16)),v=>v.toString(16).padStart(2,'0')).join('');
 const modal=id=>bootstrap.Modal.getOrCreateInstance($(id));
 const api=(op,data={})=>{const date=AppRuntime.workingDate();if(!state.data||state.data.working_date!==date)return Promise.reject(new Error('Working Date changed. Open the duty again from Cashiers On Duty.'));return App.api('api/cashier-shift-closing.php',{method:'POST',body:{operation:op,shift_ref:ref,...data,working_date:date}});};
 const sum=(o={})=>Object.values(o).reduce((a,v)=>a+Number(v||0),0);
 const edit=()=>state.allowed.includes(3) && state.data?.shift?.status===1;
 const finalPerm=()=>state.allowed.includes(12)&&state.data?.shift?.status===1;
 function setBusy(v){state.busy=!!v;document.querySelectorAll('.shift-close-page button').forEach(b=>{if(b.id==='scReload')b.disabled=v;else if(b.id==='scEndDuty')b.disabled=v||!finalPerm();else if(b.id.startsWith('scSave')||b.dataset.adjust)b.disabled=v||!edit();else if(b.dataset.masterPermission)b.disabled=v||!((state.master?.allowed_actions||[]).map(Number).includes(Number(b.dataset.masterPermission)));else b.disabled=v;});}
 function option(select,labels){select.replaceChildren();for(const [title,id] of labels)select.add(new Option(title,id));}

 // PHP serializes an empty associative array as []; method IDs must stay object keys.
 function paymentDetailsMap(raw){return Object.assign({},structuredClone(raw||{}));}
 function methodFor(code){return (state.data?.methods||[]).find(m=>String(m.code).toUpperCase()===code);}
 const blank0=v=>v===undefined||v===null||v===''||Number(v)===0?'':String(v);
 function creditAmt(id){return state.data&&Number(state.data.shift.status)===1?Number(state.data.finances.credit_tenders?.[String(id)]||0):0;}
 function withCredit(id,v){const a=creditAmt(id);return a?(Number(v||0)+a).toFixed(2):v;}
 function tenderInput(id){return document.querySelector('[data-tender-id="'+String(id)+'"]');}
 function availableRows(code){
   if(code==='UPI')return state.data?.wallet_accounts||[];
   if(code==='CARD')return state.data?.edc_machines||[];
   return [];
 }
 function paymentRow(tr,code,entry,idx,provider){
   const fields=[];
   function field(name,type='text',value='',options={}){
     const el=mk('input','form-control form-control-sm sc-field');el.type=type==='number'?'text':type;if(type==='number'){el.inputMode='decimal';el.setAttribute('data-validation','number');}el.dataset.field=name;
     el.value=value===null?'':String(value);el.maxLength=options.maxLength||120;
     if(type==='number'){el.min=options.min??'0';el.step=options.step??'.01';}
     if(type==='date')el.maxLength=10;
     // Blank provider rows are allowed; nonblank amounts are validated on Save.
     const td=mk('td');td.append(el);tr.append(td);fields.push(el);return el;
   }
   tr.dataset.providerId=provider?.id||'';
   tr.append(mk('td','',idx+1));
   if(code==='UPI'||code==='CARD'){
     const td=mk('td');const wrap=mk('div','sc-provider-name');const symbol=mk('img');symbol.alt='';symbol.src=pic(code==='UPI'?'wallet':'receipt');
     wrap.append(symbol,mk('span','',provider?.name||entry.provider_name||'—'));td.append(wrap);tr.append(td);
     field('amount','number',entry.amount||'',{min:'0',step:'.01'});
     field('slips','number',entry.slips??'1',{min:0,step:1});
     field('notes','text',entry.notes||'',{maxLength:255});
   }else if(code==='CHEQUE'){
     field('party','text',entry.party||'',{maxLength:120});
     field('bank','text',entry.bank||'',{maxLength:120});
     field('reference','text',entry.reference||'',{maxLength:100});
     field('amount','number',entry.amount||'',{min:'0',step:'.01'});
     field('date','date',entry.date||state.data.shift.date);
     field('notes','text',entry.notes||'',{maxLength:255});
   }else{
     field('bank','text',entry.bank||'',{maxLength:120});
     field('reference','text',entry.reference||'',{maxLength:100});
     field('amount','number',entry.amount||'',{min:'0',step:'.01'});
     field('notes','text',entry.notes||'',{maxLength:255});
   }
   for(const el of fields){el.disabled=!edit();el.addEventListener('input',()=>updateMethodTotal(code));}
   if(code!=='UPI'&&code!=='CARD'){
     const td=mk('td');const del=mk('button','btn btn-outline-danger btn-sm sc-method-delete','×');del.type='button';del.disabled=!edit();del.title='Remove row';del.addEventListener('click',()=>{tr.remove();renumberMethodRows(code);updateMethodTotal(code);});td.append(del);tr.append(td);
   }
 }
 function methodColumns(code){
   return code==='UPI'||code==='CARD'?['SL No',code==='UPI'?'Wallet':'EDC Machine','Amount','No. of Charge Slips','Notes']:
     code==='CHEQUE'?['SL No','Party Name','Bank Name','Cheque Number','Amount','Cheque Date','Notes','']:
     ['SL No','Bank Name','Reference No','Amount','Notes',''];
 }
 function tableHead(table,labels){table.replaceChildren();const tr=mk('tr');labels.forEach(label=>tr.append(mk('th','',label)));table.append(tr);}
 function renumberMethodRows(code){const form=document.querySelector('.sc-method-form[data-payment-code="'+code+'"]');[...form.querySelectorAll('.sc-method-body tr')].forEach((tr,i)=>{tr.firstChild.textContent=i+1;});}
 function methodTotals(code){const form=document.querySelector('.sc-method-form[data-payment-code="'+code+'"]');
   return [...form.querySelectorAll('.sc-method-body tr')].reduce((a,tr)=>a+Number(tr.querySelector('[data-field="amount"]')?.value||0),0);
 }
 function updateMethodTotal(code){const form=document.querySelector('.sc-method-form[data-payment-code="'+code+'"]');if(!form)return;
   const sum=methodTotals(code);form.querySelector('.sc-method-total').textContent=(state.selectedMethod?.name||code)+' : '+money(sum);
 }
 function addMethodEntry(code,entry={},provider=null){const form=document.querySelector('.sc-method-form[data-payment-code="'+code+'"]');if(!form)return;
   const body=form.querySelector('.sc-method-body');if(body.children.length>=30)return;
   const tr=mk('tr');paymentRow(tr,code,entry,body.children.length,provider);body.append(tr);
 }
 const BANK_TYPES=[['CHEQUE','Cheque'],['NEFT','NEFT'],['RTGS','RTGS'],['IMPS','IMPS'],['BANK','Bank Transfer']];
 function openBankCheque(){
   if(!state.data)return;
   const first=BANK_TYPES.find(t=>methodFor(t[0]));if(!first){notice('Payment method is not configured.');return;}
   openMethod(first[0]);
 }
 function bankTypeSwitch(code,form){
   const old=form.querySelector('.sc-type-switch');if(old)old.remove();
   if(!BANK_TYPES.some(t=>t[0]===code))return;
   const avail=BANK_TYPES.filter(t=>methodFor(t[0]));if(avail.length<2)return;
   const wrap=mk('div','sc-type-switch mb-2 d-flex align-items-center gap-2'),sel=mk('select','form-select form-select-sm');
   sel.style.maxWidth='220px';sel.setAttribute('aria-label','Payment Type');
   avail.forEach(t=>{const o=mk('option','',t[1]);o.value=t[0];if(t[0]===code)o.selected=true;sel.append(o);});
   sel.addEventListener('change',()=>{const next=sel.value,m=form.closest('.modal');
     m.addEventListener('hidden.bs.modal',()=>openMethod(next),{once:true});modal(m.id).hide();});
   wrap.append(mk('label','fw-semibold small mb-0','Payment Type'),sel);
   form.querySelector('.modal-body').prepend(wrap);
 }
 function openMethod(code){
   if(!state.data)return;const method=methodFor(code);if(!method){notice('Payment method is not configured.');return;}
   const form=document.querySelector('.sc-method-form[data-payment-code="'+code+'"]');if(!form)return;
   state.selectedMethod=method;bankTypeSwitch(code,form);
   const cols=methodColumns(code);tableHead(form.querySelector('.sc-method-thead'),cols);tableHead(form.querySelector('.sc-method-history-head'),[...cols.filter(c=>c!==''),'Actions']);
   const body=form.querySelector('.sc-method-body');body.replaceChildren();
   const saved=Array.isArray(state.tenderDetails[String(method.id)])?state.tenderDetails[String(method.id)]:[];
   const providers=availableRows(code);
   if(code==='UPI'||code==='CARD'){
     providers.forEach(provider=>{const entry=saved.find(e=>Number(e.provider_id)===Number(provider.id))||{};addMethodEntry(code,entry,provider);});saved.filter(e=>!providers.some(p=>Number(p.id)===Number(e.provider_id))).forEach(entry=>addMethodEntry(code,entry,{id:entry.provider_id,name:'Inactive provider #'+entry.provider_id}));
     if(!providers.length&&!saved.length){const tr=mk('tr'),td=mk('td','text-muted',code==='UPI'?'Configure wallets in Wallet Master.':'Configure EDC machines in Bunk Master.');td.colSpan=cols.length;tr.append(td);body.append(tr);}
   }else if(saved.length){saved.forEach(entry=>addMethodEntry(code,entry));}
   else addMethodEntry(code);
   form.querySelector('.sc-method-add').hidden=!edit()||['UPI','CARD'].includes(code);
   form.querySelector('.sc-method-save').hidden=!edit();
   renderMethodHistory(code);creditNote(form,method);
   updateMethodTotal(code);refreshModalContext();modal('sc'+code.charAt(0)+code.slice(1).toLowerCase()+'Modal').show();
 }
 function creditNote(form,method){let n=form.querySelector('.sc-credit-note');if(!n){n=mk('div','alert alert-info py-2 small sc-credit-note');form.querySelector('.modal-body')?.prepend(n);}
   const list=(state.data.finances.credit_detail||{})[String(method.id)]||[];n.hidden=!list.length;n.textContent=list.length?'Added automatically from credit collections: '+list.map(r=>r.label+' '+money(r.amount)).join(', ')+'. This is included in the row total.':'';}
 function methodRows(code){const form=document.querySelector('.sc-method-form[data-payment-code="'+code+'"]');
   const rows=[];for(const tr of form.querySelectorAll('.sc-method-body tr')){
     const obj={};tr.querySelectorAll('[data-field]').forEach(el=>obj[el.dataset.field]=el.value.trim());
     if(tr.dataset.providerId)obj.provider_id=Number(tr.dataset.providerId);
     if(!obj.amount||Number(obj.amount)===0){
       const otherInput=['party','bank','reference','notes'].some(k=>String(obj[k]||'').trim()!=='');
       if(otherInput)throw Error('Enter an amount for this entry, or clear the other fields.');
       if(obj.amount&&Number(obj.amount)===0)continue;
       continue;
     }
     if(!/^\d+(?:\.\d{1,2})?$/.test(obj.amount)||Number(obj.amount)<=0)throw Error('Enter a valid amount.');
     if((code==='UPI'||code==='CARD')&&(!/^\d{1,6}$/.test(obj.slips)||Number(obj.slips)<1))throw Error('Enter the number of charge slips.');
     if(code==='CHEQUE'&&(!obj.bank||!obj.reference||!obj.date))throw Error('Enter bank, cheque number and cheque date.');
     if(['BANK','NEFT','RTGS','IMPS'].includes(code)&&!obj.reference)throw Error('Enter the transaction reference number.');
     rows.push(obj);
   }return rows;
 }
 function renderMethodHistory(code){const method=methodFor(code);const form=document.querySelector('.sc-method-form[data-payment-code="'+code+'"]');
   if(!method||!form)return;const body=form.querySelector('.sc-method-history');body.replaceChildren();
   const cols=methodColumns(code),rows=Array.isArray(state.tenderDetails[String(method.id)])?state.tenderDetails[String(method.id)]:[];
   for(const [i,entry] of rows.entries()){const tr=mk('tr');const get=k=>entry[k]||'—';const provider=availableRows(code).find(p=>Number(p.id)===Number(entry.provider_id));
     const vals=code==='UPI'||code==='CARD'?[i+1,provider?.name||get('provider_name'),money(entry.amount),get('slips'),get('notes')]:
       code==='CHEQUE'?[i+1,get('party'),get('bank'),get('reference'),money(entry.amount),get('date'),get('notes')]:
       [i+1,get('bank'),get('reference'),money(entry.amount),get('notes')];
     vals.forEach(v=>tr.append(mk('td','',v)));const amountCell=tr.children[code==='UPI'||code==='CARD'?2:code==='CHEQUE'?4:3];attachCorrection(tr,amountCell,entry.amount,(del,amount)=>correctTender(method,i,entry,del,amount),2);body.append(tr);
   }
   // Empty history has just the table headers; no unnecessary filler row.
 }
 async function saveMethod(e){e.preventDefault();const code=e.currentTarget.dataset.paymentCode;const method=methodFor(code);if(!edit()||!method)return;
   let rows;try{rows=methodRows(code);}catch(err){notice(err.message);return;}
   const prev=state.tenderDetails[String(method.id)];const input=tenderInput(method.id);const previousAmount=input.value;
   state.tenderDetails[String(method.id)]=rows;input.value=(rows.reduce((a,r)=>a+Number(r.amount),0)+creditAmt(method.id)).toFixed(2);
   recalc();if(await saveDraft()){
     modal('sc'+code.charAt(0)+code.slice(1).toLowerCase()+'Modal').hide();renderMethodHistory(code);tenderSummary();
   }else{if(prev===undefined)delete state.tenderDetails[String(method.id)];else state.tenderDetails[String(method.id)]=prev;input.value=previousAmount;recalc();}
 }
 // Bulk credit slip editor: reuse the existing posting API and its permission/ledger rules.
 const csFields=['issue','customer','product','qty','amount','vehicle','cash','driver'];
 function csMessage(message,type='danger'){const n=$('scCsAlert');n.hidden=!message;n.className='alert alert-'+type+' sc-cs-error';n.textContent=message||'';}
 function csRows(){return [...$('scCsRows').querySelectorAll('tr')];}
 function csField(tr,key){return tr.querySelector('[data-cs-field="'+key+'"]');}
 function csAssignments(){return state.csOptions?.assignments||[];}
 function csCustomers(){return (state.csOptions?.beneficiaries||[]).filter(c=>Number(c.status)===1&&(state.csOptions.groups||[]).some(g=>String(g.id)===String(c.indent_group_id)&&Number(g.status)===1));}
 function csRefreshCustomers(tr){const el=csField(tr,'customer'),prev=el.value,search=$('scCsSearch').value.trim().toLowerCase();const customers=csCustomers().filter(c=>String(c.id)===prev||[c.group_name,c.name,c.vehicle_no].join(' ').toLowerCase().includes(search));option(el,[['Select customer',''],...customers.map(c=>[c.group_name===c.name?c.name:c.group_name+' / '+c.name+(c.vehicle_no?' · '+c.vehicle_no:''),c.id])]);el.value=prev;}
 // Credit is entered by fuel type; the legacy schema still requires a duty assignment ID.
 // Use the earliest eligible assignment as a stable internal link, not a measured nozzle sale.
 function csRate(tr){
   const fuel=csField(tr,'product').value;
   if(!fuel)return undefined;
   const rows=csAssignments().filter(g=>String(g.fuel_type_id)===fuel).sort((a,b)=>String(a.started_at||'').localeCompare(String(b.started_at||''))||Number(a.id)-Number(b.id));
   if(!rows.length)return {rate:null,rate_warning:'No assigned gun for this product on the Working Date.'};
   const warning=rows.find(g=>g.rate_warning||!(Number(g.rate)>0));
   if(warning)return {rate:null,rate_warning:warning.rate_warning||'No verified fuel rate for this date.'};
   if(new Set(rows.map(g=>Number(g.rate))).size!==1)return {rate:null,rate_warning:'Multiple rates apply to this product. Use a verified time-specific credit slip entry.'};
   return rows[0];
 }
 function csUpdateRate(tr){const r=csRate(tr),hint=tr.querySelector('.sc-cs-rate');hint.textContent=r?(r.rate_warning||('₹'+Number(r.rate).toFixed(3)+'/L')):'';hint.classList.toggle('text-danger',!!r?.rate_warning);}
 function csRecalc(tr,fromAmount=false){const rate=Number(csRate(tr)?.rate||0),qty=csField(tr,'qty'),amt=csField(tr,'amount');if(rate<=0){if(!fromAmount)amt.value='';csTotals();return;}if(fromAmount){const n=Number(amt.value);if(amt.value!==''&&Number.isFinite(n)&&n>0)qty.value=(Math.round(n/rate*1000)/1000).toFixed(3);else qty.value='';}if(qty.value!==''&&Number.isFinite(Number(qty.value))&&Number(qty.value)>0)amt.value=String(Math.round(Math.round(Number(qty.value)*rate*100+1e-7)/100));else amt.value='';csTotals();}
 function csTotals(){let total=0,cash=0;for(const tr of csRows()){total+=Number(csField(tr,'amount').value)||0;cash+=Number(csField(tr,'cash').value)||0;}$('scCsTotal').textContent=money(total);$('scCsCashTotal').textContent=money(cash);$('scCsDue').textContent=money(total+cash);}
 function csFilled(tr){return ['issue','customer','qty','amount','vehicle','cash','driver'].some(k=>{const v=csField(tr,k).value.trim();return v!==''&&(k!=='cash'||Number(v)!==0);});}
 function csApplyDisabled(){const disabled=new Set([...document.querySelectorAll('.sc-cs-disable-check:checked')].map(el=>el.value));if(disabled.has('qty')&&disabled.has('amount')){const el=document.querySelector('.sc-cs-disable-check[value="amount"]');el.checked=false;disabled.delete('amount');csMessage('Quantity and Amount cannot both be disabled.','warning');}for(const tr of csRows())for(const k of csFields){const el=csField(tr,k);const locked=disabled.has(k);if(el.tagName==='SELECT')el.disabled=locked;else el.readOnly=locked;}}
 function csNewRow(){const tr=mk('tr');const add=(key,tag='input',type='text',max=0)=>{const td=mk('td'),el=mk(tag,tag==='select'?'form-select form-select-sm':'form-control form-control-sm');el.dataset.csField=key;el.setAttribute('aria-label',key);if(tag==='input'){el.type=type==='number'?'text':type;if(max)el.maxLength=max;if(type==='number'){el.inputMode='decimal';el.setAttribute('data-validation','number');el.min='0';el.step=key==='qty'?'0.001':key==='amount'?'1':'0.01';}}td.append(el);tr.append(td);return el;};
   add('issue','input','text',50);const customer=add('customer','select');const product=add('product','select');product.parentElement.append(mk('small','sc-cs-rate text-muted'));const qty=add('qty','input','number'),amount=add('amount','input','number'),vehicle=add('vehicle','input','text',30),cash=add('cash','input','number'),driver=add('driver','input','text',150);
   const allowed=new Set(csAssignments().map(a=>String(a.fuel_type_id)));const fuels=(state.csOptions?.fuels||[]).filter(f=>allowed.has(String(f.id)));option(product,[['Select product',''],...fuels.map(f=>[f.name,f.id])]);if(fuels.length===1)product.value=String(fuels[0].id);csRefreshCustomers(tr);csUpdateRate(tr);
   customer.addEventListener('change',()=>{const c=csCustomers().find(c=>String(c.id)===customer.value);if(c?.vehicle_no&&!vehicle.value)vehicle.value=c.vehicle_no;});product.addEventListener('change',()=>{csUpdateRate(tr);csRecalc(tr);});qty.addEventListener('input',()=>csRecalc(tr));amount.addEventListener('change',()=>csRecalc(tr,true));cash.addEventListener('input',csTotals);$('scCsRows').append(tr);return tr;
 }
 function csResize(count){count=Math.max(1,Math.min(50,Number(count)||10));let rows=csRows();const min=rows.reduce((n,r,i)=>csFilled(r)?i+1:n,0);if(count<min){csMessage('Filled rows are retained. Clear them before reducing the number of lines.','warning');count=min;}while(rows.length>count)rows.pop().remove();while(rows.length<count)rows.push(csNewRow());const select=$('scCsCount');if(![...select.options].some(o=>Number(o.value)===count))select.add(new Option(String(count),String(count)));select.value=String(count);csApplyDisabled();csTotals();}
 async function csLoadOptions(){const date=AppRuntime.workingDate();const res=await App.api('api/credit-slips.php?view=options&date='+encodeURIComponent(date)+'&shift_ref='+encodeURIComponent(ref));if(!state.data||state.data.working_date!==date||AppRuntime.workingDate()!==date||res.data.business_date!==date)throw Error('Working Date changed. Open the duty again.');if(!(res.data.allowed_actions||[]).map(Number).includes(11))throw Error('Credit Slips Post permission is required.');state.csOptions=res.data;}
 async function openCreditSales(){if(!state.data)return;renderCreditHistory();refreshModalContext();$('scCreditSalesModal').querySelector('.sc-duty-date').textContent='Working Date: '+state.data.working_date;$('scCsEntry').hidden=true;$('scSaveCreditBatch').hidden=true;csMessage('');modal('scCreditSalesModal').show();if(!edit()||!state.data.header_editable)return;
   setBusy(true);try{await csLoadOptions();if(!csAssignments().length)throw Error('No available assigned guns for this Working Date.');$('scCsEntry').hidden=false;$('scSaveCreditBatch').hidden=false;if(state.csDate===state.data.working_date&&csRows().length){csRows().forEach(tr=>{csRefreshCustomers(tr);csUpdateRate(tr);});csApplyDisabled();csTotals();}else{$('scCsRows').replaceChildren();$('scCsSearch').value='';$('scCsCount').value='10';document.querySelectorAll('.sc-cs-disable-check').forEach(c=>c.checked=false);csCloseCustomer(false);$('scCsCustomerForm').reset();csResize(10);}state.csDate=state.data.working_date;}catch(e){csMessage(e.message||'Unable to load credit entry options.');}finally{setBusy(false);}}
 function csCustomerAlert(message,type='danger'){const n=$('scCsCustomerAlert');n.hidden=!message;n.className='alert alert-'+type+' sc-cs-error';n.textContent=message||'';}
 function csCustomerInputs(){return [...$('scCsCustomerForm').querySelectorAll('.sc-customer-name')];}
 function csCustomerBackground(){return [...$('scCsCustomerPopup').parentElement.children].filter(n=>n!==$('scCsCustomerPopup'));}
 function csOpenCustomer(){if(!edit()||!state.data?.header_editable||state.busy)return;csCustomerAlert('');$('scCsCustomerPopup').hidden=false;for(const n of csCustomerBackground())n.inert=true;csCustomerInputs()[0].focus();}
 function csCloseCustomer(restoreFocus=true){const popup=$('scCsCustomerPopup');if(popup.hidden)return;popup.hidden=true;for(const n of csCustomerBackground())n.inert=false;csCustomerAlert('');if(restoreFocus&&$('scCreditSalesModal').classList.contains('show'))$('scCsAddCustomer').focus();}
 function csCustomerKey(e){if($('scCsCustomerPopup').hidden)return;if(e.key==='Escape'){e.preventDefault();e.stopImmediatePropagation();if(!state.busy)csCloseCustomer();return;}if(e.key==='Tab'){const nodes=[...$('scCsCustomerForm').querySelectorAll('button:not(:disabled), input:not(:disabled)')];if(!nodes.length){e.preventDefault();return;}const first=nodes[0],last=nodes[nodes.length-1];if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}}}
 async function csAddCustomer(e){
   e.preventDefault();if(!edit()||!state.data?.header_editable||state.busy)return;
   if(state.data.working_date!==AppRuntime.workingDate()){csCustomerAlert('Working Date changed. Reopen the duty.');return;}
   const rows=[],seen=new Set();for(const input of csCustomerInputs()){const name=input.value.trim().replace(/\s+/g,' ');if(!name)continue;const key=name.toLowerCase();if(seen.has(key)){csCustomerAlert('Duplicate customer name: '+name);input.focus();return;}seen.add(key);rows.push({name});}
   if(!rows.length){csCustomerAlert('Enter at least one customer name.');csCustomerInputs()[0].focus();return;}
   setBusy(true);csCustomerInputs().forEach(n=>n.readOnly=true);csCustomerAlert('');let saved=false;
   try{const r=await App.api('api/credit-customers.php',{method:'POST',body:{operation:'bulk_add',rows}});saved=true;$('scCsCustomerForm').reset();
     const created=Number(r.data?.created||0),skipped=r.data?.skipped||[];await csLoadOptions();$('scCsSearch').value='';csRows().forEach(csRefreshCustomers);csCloseCustomer(false);
     csMessage(created+' credit customer(s) saved.'+(skipped.length?' Already exists: '+skipped.join(', ')+'.':''),created?'success':'warning');
   }catch(err){if(saved){csCloseCustomer(false);csMessage('Customers were saved, but the list could not be refreshed. Close and reopen Credit Sales before entering more slips.','warning');}else{csCustomerAlert(err.message||'Unable to add customers.');}}
   finally{csCustomerInputs().forEach(n=>n.readOnly=false);setBusy(false);if($('scCsCustomerPopup').hidden)$('scCsAddCustomer').focus();}
 }
 async function csSaveBatch(){if(!edit()||!state.data?.header_editable||state.busy||!state.csOptions)return;const rows=[];try{for(const [i,tr] of csRows().entries()){if(!csFilled(tr))continue;const v=k=>csField(tr,k).value.trim(),r=csRate(tr),n=i+1;if(!v('customer'))throw Error('Row '+n+': select customer.');if(v('cash')&&!/^\d+(?:\.\d{1,2})?$/.test(v('cash')))throw Error('Row '+n+': invalid Cash Given.');
     // Cash Given is cash paid out to the customer, not fuel. A row may carry only Cash Given.
     if(Number(v('cash')||0)>0&&!(Number(v('qty')||0)>0)&&!(Number(v('amount')||0)>0)){rows.push({issue_no:v('issue'),beneficiary_id:v('customer'),fuel_type_id:'',assignment_id:'',quantity:'',vehicle_no:v('vehicle'),cash_given:v('cash'),driver_name:v('driver')});continue;}
     if(!v('product'))throw Error('Row '+n+': select product, or enter only Cash Given.');if(!r||!r.id||r.rate_warning||!(Number(r.rate)>0))throw Error('Row '+n+': '+(r?.rate_warning||'Fuel rate is unavailable.'));if(!/^\d+(?:\.\d{1,3})?$/.test(v('qty'))||Number(v('qty'))<=0||Number(v('qty'))>=100000)throw Error('Row '+n+': enter valid quantity (up to 3 decimals).');if(v('cash')&&!/^\d+(?:\.\d{1,2})?$/.test(v('cash')))throw Error('Row '+n+': invalid Cash Given.');const amount=(Math.round(Number(v('qty'))*Number(r.rate)*100+1e-7)/100).toFixed(2);if(Number(amount)<=0)throw Error('Row '+n+': amount must be positive.');if(v('amount')!==''&&Math.abs(Number(v('amount'))-Number(amount))>0.5)throw Error('Row '+n+': quantity and amount differ. Re-enter quantity to refresh the calculated amount.');rows.push({issue_no:v('issue'),beneficiary_id:v('customer'),fuel_type_id:v('product'),assignment_id:String(r.id),quantity:v('qty'),expected_amount:amount,vehicle_no:v('vehicle'),cash_given:v('cash')||'0',driver_name:v('driver')});}if(!rows.length)throw Error('Enter at least one credit slip.');}catch(e){csMessage(e.message);return;}
   if(state.data.working_date!==AppRuntime.workingDate()){csMessage('Working Date changed. Reopen the duty.');return;}setBusy(true);let posted=false;try{const r=await App.api('api/credit-slips.php',{method:'POST',body:{operation:'bulk_post',shift_ref:ref,date:state.data.working_date,rows}});posted=true;$('scCsRows').replaceChildren();await load(true);if(state.data){await csLoadOptions();csResize(Number($('scCsCount').value));renderCreditHistory();csMessage(r.message||'Credit sales saved.','success');}else csMessage('Credit sales were saved. Reload the duty to view them.','warning');}catch(e){csMessage(posted?'Credit sales were saved; reload the duty before adding more.':(e.message||'Could not save credit slips. Check saved history before retrying.'));}finally{setBusy(false);}}
 function tenderSummary(){
   if(!state.data)return;
   const summary=$('scTenderSummary');summary.replaceChildren();
   const methods=state.data.methods||[];
   const groups=[
     {label:'Cash',codes:['CASH'],image:'cash',open:()=>openCash()},
     {label:'Card / EDC',codes:['CARD'],image:'wallet',open:()=>openMethod('CARD')},
     {label:'UPI / Wallets',codes:['UPI'],image:'wallet',open:()=>openMethod('UPI')},
     {label:'Cheque / RTGS',codes:BANK_TYPES.map(t=>t[0]),image:'receipt',open:openBankCheque}
  ];
   const row=(label,image,amount,open)=>{
     const button=mk('button','sc-tender-summary-row sc-tender-action'),img=mk('img');
     button.type='button';button.disabled=state.busy;img.src=pic(image);img.alt='';
     button.append(img,mk('span','fw-semibold',label),mk('strong','',money(amount)));
     button.addEventListener('click',open);summary.append(button);
   };
   for(const group of groups){
     const matching=methods.filter(m=>group.codes.includes(String(m.code).toUpperCase()));
     if(!matching.length)continue;
     // A digital-provider group appears only if its provider master has active records.
     // Previously posted amounts still remain visible even if a provider is deactivated.
     const value=matching.reduce((n,m)=>n+Number(tenderInput(m.id)?.value||0),0);
     if(group.codes.includes('CARD') && !(state.data.edc_machines||[]).length && value===0)continue;
     if(group.codes.includes('UPI') && !(state.data.wallet_accounts||[]).length && value===0)continue;
     row(group.label,group.image,value,group.open);
   }
   row(Number(state.data.finances.cash_given||0)?'Credit Sales + Cash Given':'Credit Sales','credit',Number(state.data.finances.credit_issued||0)+Number(state.data.finances.cash_given||0),openCreditSales);
   row('Cashier Expenses','expense',state.data.finances.adjustment_sums?.cashier_expense||0,openExpense);
   row('Advance Returned','cash',state.data.finances.adjustment_sums?.advance_returned||0,openAdvance);
 }
 function testMilli(v){return String(v??'').trim()===''?0:meterMilli(v);}
 function meterMilli(v){const raw=String(v??'').trim();if(!/^(?:0|[1-9][0-9]{0,13})(?:\.[0-9]{1,3})?$/.test(raw))return NaN;const n=Math.round(Number(raw)*1000);return Number.isSafeInteger(n)?n:NaN;}
 function testSegments(g,closing){const end=meterMilli(closing);let from=meterMilli(g.opening),rate=g.starting_rate;const parts=[];if(!Number.isFinite(end)||!Number.isFinite(from)||end<from)return null;
   for(const e of [...(g.changes||[]),{meter:closing,rate:null}]){const to=meterMilli(e.meter);if(!Number.isFinite(to)||to<from||to>end)return null;if(to>from)parts.push({key:from+':'+to,from,to,rate});from=to;rate=e.rate;}return parts;}
 function calculateTest(g,closing,test,allocation){const parts=testSegments(g,closing),total=testMilli(test);if(!parts||!Number.isFinite(total))return {error:'Invalid rate boundary or testing litres'};let amount=0,used=0;const saved={};if(total>0&&parts.length>1&&Object.keys(allocation||{}).length!==parts.length)return {error:'Allocate testing litres for each rate period in Change Readings'};
   for(const part of parts){if(part.rate===null||!Number.isFinite(Number(part.rate))||Number(part.rate)<=0)return {error:'Missing historical fuel rate'};const n=total===0?0:parts.length===1?total:testMilli(allocation?.[part.key]);if(!Number.isFinite(n))return {error:'Allocate testing litres for each rate period in Change Readings'};if(n>part.to-part.from)return {error:'Testing exceeds rate-period meter movement'};used+=n;saved[part.key]=(n/1000).toFixed(3);amount+=(part.to-part.from-n)/1000*Number(part.rate);}
   if(used!==total)return {error:'Rate-period testing must equal total testing litres'};return {amount:Math.round(amount*100)/100,allocation:saved};}
 function renderTestingPeriods(){const box=$('scTestingPeriods');const existing={};box.querySelectorAll('input[data-test-key]').forEach(n=>{(existing[n.dataset.assignment]??={})[n.dataset.testKey]=n.value;});box.replaceChildren();
   for(const tr of $('scReadingEditRows').querySelectorAll('tr[data-assignment]')){const g=state.data.guns.find(x=>String(x.assignment_id)===tr.dataset.assignment),closing=tr.querySelector('.sc-reading-closing').value,test=tr.querySelector('.sc-reading-testing').value;const parts=testSegments(g,closing);if(!parts||parts.length<2||!(Number(test)>0))continue;
     const wrap=mk('div','border rounded p-2 mb-2');wrap.append(mk('div','fw-semibold mb-1',g.name+' – Testing by rate period (total '+test+' L)'),mk('div','small text-muted mb-2','Enter actual testing for each period; enter 0 if none.'));
     for(const part of parts){const row=mk('div','d-flex align-items-center justify-content-between gap-2 mb-1');const input=mk('input','form-control form-control-sm');input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min='0';input.max=((part.to-part.from)/1000).toFixed(3);input.step='.001';input.placeholder='0';input.style.maxWidth='140px';input.dataset.assignment=String(g.assignment_id);input.dataset.testKey=part.key;input.value=existing[g.assignment_id]?.[part.key]??state.testingAllocations[g.assignment_id]?.[part.key]??'';const label=mk('label','small', (part.from/1000).toFixed(3)+' – '+(part.to/1000).toFixed(3)+' · '+(part.rate===null?'Rate missing':money(part.rate)+'/L'));input.id='scTestPeriod'+g.assignment_id+'_'+part.from+'_'+part.to;label.htmlFor=input.id;row.append(label,input);wrap.append(row);}box.append(wrap);
   }
 }
 function account(){if(!state.data)return {lines:[],fuel:0,errors:[],expected:0,declared:0,diff:0,products:[]};
   if(state.data.closed && Array.isArray(state.data.fuel?.rows)){
     const lines=state.data.fuel.rows,groups={};for(const line of lines){const key=line.fuel;if(!groups[key])groups[key]={fuel:key,litres:0,amount:0};groups[key].litres+=Number(line.litres||0);groups[key].amount+=Number(line.amount||0);}
     const c=state.data.closed;return {lines,fuel:Number(state.data.fuel.total),errors:state.data.fuel.errors||[],expected:Number(c.expected_amount),declared:Number(c.declared_amount),diff:Number(c.difference_amount),products:Object.values(groups)};
   }
   let fuel=0,lines=[],errors=[],byProduct={};
   for(const g of state.data.guns){const input=$('scClosing'+g.assignment_id),testing=$('scTest'+g.assignment_id);
     const entered=input?.value?.trim()??'';
     const opening=Number(g.opening),closing=entered===''?opening:Number(entered),test=Number(testing?.value||0);
     const om=meterMilli(g.opening),cm=meterMilli(entered),tm=meterMilli(testing?.value||'0');
     let amount=0,prev=opening,rate=g.starting_rate,err='';
     if(g.has_reset)err=g.name+': meter reset needs manual reconciliation';
     else if(entered==='')err=g.name+': closing reading required';
     else if(!Number.isFinite(om))err=g.name+': missing opening meter reading';
     else if(!Number.isFinite(cm)||cm<om)err=g.name+': closing below opening or invalid';
     else if(!Number.isFinite(tm)||tm>cm-om)err=g.name+': testing exceeds meter movement';
     else {const calc=calculateTest(g,entered,testing?.value||'0',state.testingAllocations[g.assignment_id]);if(calc.error)err=g.name+': '+calc.error;else amount=calc.amount;}
     if(err)errors.push(err);amount=err?0:Math.max(0,Math.round(amount*100)/100);
     const qty=Number.isFinite(cm-om-tm)?Math.max(0,(cm-om-tm)/1000):0;lines.push({assignment_id:g.assignment_id,name:g.name,fuel:g.fuel,opening,closing,testing:test,litres:qty,amount,warning:err});fuel+=amount;
     if(!byProduct[g.fuel])byProduct[g.fuel]={fuel:g.fuel,litres:0,amount:0};byProduct[g.fuel].litres+=qty;byProduct[g.fuel].amount+=amount;
   }
   const f=state.data.finances,a=f.adjustment_sums||{};
   const expected=Math.round((fuel-Number(f.credit_issued)-Number(f.cash_given||0)+Number(f.lube_sales)+Number(f.credit_collections)+Number(a.office_given||0)-Number(a.cashier_expense||0)-Number(a.advance_returned||0))*100)/100;
   const declared=Array.from(document.querySelectorAll('[data-tender-id]')).reduce((total,x)=>total+Number(x.value||0),0);
   return {lines,fuel,errors,expected,declared,diff:declared-expected,products:Object.values(byProduct)};
 }
 function syncCashReceived(){
   if(!state.data||Number(state.data.shift.status)!==1)return;
   const inputs=(state.data.methods||[]).filter(m=>String(m.code).toUpperCase()==='CASH').map(m=>tenderInput(m.id)).filter(Boolean);
   const received=Math.round((Number(state.data.finances.cash_handovers||0)+Number(state.data.finances.credit_cash||0))*100);
   inputs.forEach((input,index)=>{input.value=(index===0?received/100:0).toFixed(2);});
 }
 function recalc(){if(!state.data)return;syncCashReceived();const a=account();
   if(state.data.shift.status!==1 && state.data.closed){a.expected=Number(state.data.closed.expected_amount);a.declared=Number(state.data.closed.declared_amount);a.diff=Number(state.data.closed.difference_amount);}
for(const x of a.lines){const g=state.data.guns.find(g=>g.assignment_id===x.assignment_id);if(!g)continue;
   $('scLitres'+g.assignment_id).textContent=x.litres.toFixed(3);
   $('scGross'+g.assignment_id).textContent=Math.max(0,x.closing-x.opening).toFixed(3);
   $('scPrice'+g.assignment_id).textContent=x.warning?'—':(x.litres>0?(x.amount/x.litres).toFixed(2):g.starting_rate===null?'—':Number(g.starting_rate).toFixed(2));
   $('scAmount'+g.assignment_id).textContent=x.warning?'—':money(x.amount);
 }
   $('scFuelTotal').textContent=money(a.fuel);$('scExpected').textContent=money(a.expected);$('scDeclared').textContent=money(a.declared);$('scGrand').textContent=money(a.expected);
   $('scDifference').textContent=money(Math.abs(a.diff));$('scDifferenceLabel').textContent=Math.abs(a.diff)<0.009?'Cashier Shortage Amt:':a.diff<0?'Cashier Shortage Amt:':'Cashier Excess Amt:';
   $('scDifference').style.color=a.diff<=-0.009?'#dc2626':'#15803d';
   $('scMeterNote').textContent=a.errors.join(' · ');$('scFinalWarning').textContent=a.expected<0?'Accountable amount is negative – check linked transactions and readings.':a.errors.length?'Resolve the meter warnings before ending duty.':'';
   const p=$('scProducts');p.replaceChildren();for(const [idx,i] of a.products.entries()){const tr=mk('tr');[idx+1,i.fuel,i.litres.toFixed(3),money(i.amount)].forEach(t=>tr.append(mk('td','',t)));p.append(tr);}
   if(!a.products.length){const tr=mk('tr'),td=mk('td','text-muted','No readings');td.colSpan=4;tr.append(td);p.append(tr);}
   tenderSummary();
 }
 function payload(){syncCashReceived();let readings={},tenders={};for(const g of state.data.guns)readings[g.assignment_id]={closing:($('scClosing'+g.assignment_id)?.value||'').trim(),testing:($('scTest'+g.assignment_id)?.value||'0').trim(),testing_allocations:state.testingAllocations[g.assignment_id]||{}};
   document.querySelectorAll('[data-tender-id]').forEach(x=>{const a=creditAmt(x.dataset.tenderId);tenders[x.dataset.tenderId]=a?Math.max(0,Number(x.value||0)-a).toFixed(2):(x.value||'0');});
   return {closing_date:$('scActualClosingDate').value,closing_time:$('scActualClosingTime').value,readings,tenders,tender_details:paymentDetailsMap(state.tenderDetails),notes:$('scNotes').value};}
 function formatDutyDate(s){if(!/^\d{4}-\d{2}-\d{2}$/.test(String(s||'')))return s||'—';
   const [y,m,d]=s.split('-').map(Number),dt=new Date(y,m-1,d,12),day=dt.toLocaleDateString('en-GB',{weekday:'long'}),month=dt.toLocaleDateString('en-GB',{month:'short'});
   const suffix=(d%100>=11&&d%100<=13)?'th':d%10===1?'st':d%10===2?'nd':d%10===3?'rd':'th';return day+', '+d+suffix+', '+month+' '+y;
 }
 function headerOptions(){
   const opts=state.data?.edit_options||{};
   option($('scHeaderEmployee'),(opts.cashiers||[]).map(x=>[x.name,x.id]));
   option($('scHeaderShift'),(opts.shifts||[]).map(x=>[x.shift_name,x.id]));
 }
 function headerPeriod(){const d=$('scHeaderDate').value,w=(state.data?.edit_options?.shifts||[]).find(x=>Number(x.id)===Number($('scHeaderShift').value));if(!w||!/^\d{4}-\d{2}-\d{2}$/.test(d)||!w.start_time||!w.end_time)return null;const sec=t=>String(t).length===5?t+':00':String(t);const st=sec(w.start_time),et=sec(w.end_time);if(st===et)return null;let ed=d;if(et<st){const dt=new Date(d+'T00:00:00Z');dt.setUTCDate(dt.getUTCDate()+1);ed=dt.toISOString().slice(0,10);}return {start:d+' '+st,end:ed+' '+et,date:d};}
 function legacyReceiptReview(){const period=headerPeriod(),s=state.data?.shift;if(!period||!s||!state.data.retime_editable||state.headerField==='mobile')return [];
   if(period.start===s.started_at&&period.end===s.shift_end_at&&Number($('scHeaderShift').value)===Number(s.work_shift_id))return [];
   return (state.data.finances.adjustments||[]).filter(r=>r.adjustment_kind==='cash_handover'&&(!r.transaction_date||r.transaction_date<period.date||r.transaction_date>period.end.slice(0,10)));}
 function renderLegacyReceiptReview(){const rows=legacyReceiptReview(),box=$('scLegacyReceiptReview'),list=$('scLegacyReceiptList');box.hidden=!rows.length;list.replaceChildren();$('scLegacyReceiptConfirm').checked=false;const p=headerPeriod();if(rows.length){list.append(mk('div','mb-1','Corrected period: '+p.start+' to '+p.end));for(const r of rows)list.append(mk('div','mb-1','Receipt #'+r.id+' · '+money(r.amount)+' · saved '+(r.operational_stamp||'unknown')+' · working date '+(r.transaction_date||'unknown')));}}
 function headerOpen(field){
   if(state.busy||!state.data)return;
   if(!edit()){notice('Update permission is required to edit duty details.');return;}
   if(field!=='mobile'&&!state.headerEditable&&!state.data.reopen_revision){notice('This duty cannot be edited.');return;}
   if(field!=='mobile'&&!state.headerEditable){headerOpenReopen();return;}
   state.headerField=field==='mobile'?'mobile':'details';state.headerPending=null;
   $('scHeaderEditTitle').textContent=field==='mobile'?'Edit Cashier Mobile':'Change Employee, Shift and Duty Date';
   document.querySelectorAll('[data-edit-field]').forEach(row=>{
     row.hidden=field==='mobile'?row.dataset.editField!=='mobile':row.dataset.editField==='mobile';
   });
   $('scHeaderRule').hidden=field==='mobile';
   document.querySelector('[data-reason-wrap]').hidden=field==='mobile';
   headerOptions();const s=state.data.shift;
   $('scHeaderEmployee').value=String(s.employee_id);
   $('scHeaderShift').value=String(s.work_shift_id);
   $('scHeaderDate').value=field==='mobile'?s.date:(AppRuntime.workingDate()||s.date);
   const now=new Date();$('scHeaderDate').max=[now.getFullYear(),String(now.getMonth()+1).padStart(2,'0'),String(now.getDate()).padStart(2,'0')].join('-');
   $('scHeaderMobile').value=s.mobile||'';$('scHeaderReason').value='';
   if(field!=='mobile'){
     const locked=!state.data.identity_editable;
     $('scHeaderEmployee').disabled=locked;
     $('scHeaderDate').disabled=!state.data.retime_editable;$('scHeaderShift').disabled=!state.data.retime_editable;
     $('scHeaderRule').hidden=false;
   $('scHeaderRule').textContent=locked
       ?(state.data.retime_editable?'Cashier is locked, but you may correct the working date and shift. Review any old receipt timestamps together with the corrected duty.':(state.data.retime_reason||'Posted entries must be reconciled before retiming.'))
       :(state.data.retime_editable?'':(state.data.retime_reason?state.data.retime_reason+' ':''))+'Cashier, duty date and shift can be changed together in one save. Date/shift use the configured shift timings. The cashier must be marked Present on the new date, and the business day must be open.';
     if(field==='shift')$('scHeaderShift').focus();
   }
   renderLegacyReceiptReview();modal('scHeaderEditModal').show();
 }
 function headerOpenReopen(){
   state.headerField='reopen';state.headerPending=null;
   $('scHeaderEditTitle').textContent='Reopen Duty to Edit Employee, Shift or Date';
   document.querySelectorAll('[data-edit-field]').forEach(row=>{row.hidden=true;});
   document.querySelector('[data-reason-wrap]').hidden=false;
   $('scHeaderRule').hidden=false;$('scHeaderRule').textContent='This duty is completed. Reopening removes the final reconciliation (receipts and meter inputs are kept), lets you correct the details, and you must End Duty again. The reason is audited.';
   $('scHeaderReason').value='';$('scHeaderReason').placeholder='Reason for reopening this duty';
   renderLegacyReceiptReview();modal('scHeaderEditModal').show();
 }
 ['scHeaderDate','scHeaderShift','scHeaderEmployee'].forEach(id=>$(id).addEventListener('change',renderLegacyReceiptReview));
 function headerReview(ev){
   ev.preventDefault();if(!state.data||state.busy)return;
   const s=state.data.shift,opts=state.data.edit_options||{};
   const kind=state.headerField;
   let before='',after='',data={};
   if(kind==='reopen'){
     const reason=$('scHeaderReason').value.trim();
     if(reason.length<5){notice('Enter a reason of at least 5 characters.');return;}
     data={reason,confirm_reopen:true,previous_end:s.ended_at,revision:state.data.reopen_revision};before='Completed duty (final reconciliation saved)';after='Reopened for correction (End Duty required again)';
   }else if(kind==='mobile'){
     const phone=$('scHeaderMobile').value.trim();
     if(phone&&!/^[6-9]\d{9}$/.test(phone)){notice('Enter a valid 10-digit Indian mobile number.');return;}
     data={mobile:phone};before=s.mobile||'—';after=phone||'—';
   }else{
     const employeeId=Number($('scHeaderEmployee').value),shiftId=Number($('scHeaderShift').value),date=$('scHeaderDate').value;
     const employee=(opts.cashiers||[]).find(x=>Number(x.id)===employeeId);
     const work=(opts.shifts||[]).find(x=>Number(x.id)===shiftId);
     if(!employee||!work||!/^\d{4}-\d{2}-\d{2}$/.test(date)){notice('Select an employee, duty date and shift.');return;}
     const reason=$('scHeaderReason').value.trim();
     if(reason.length<5){notice('Enter a reason of at least 5 characters.');return;}
     data={employee_id:employeeId,work_shift_id:shiftId,business_date:date,reason};
     before=[s.name,formatDutyDate(s.date),s.shift_name].join(' | ');
     after=[employee.name,formatDutyDate(date),work.shift_name].join(' | ');
     if(state.data.retime_editable){
       const start=date+' '+(String(work.start_time).length===5?work.start_time+':00':work.start_time);
       if(date!==s.date||shiftId!==Number(s.work_shift_id)||start!==s.started_at||!s.shift_end_at){data.reset_shift_timing=true;before+=' | '+s.started_at;after+=' | '+start+' (shift master)';}
     }
   }
   if(data.reset_shift_timing){const rows=legacyReceiptReview();if(rows.length){if(!$('scLegacyReceiptConfirm').checked){notice('Review the listed cash handovers and confirm their actual working date before saving.');return;}data.confirm_handover_redate=true;data.confirmed_handover_dates=rows.map(r=>({id:r.id,recorded_at:r.operational_stamp,transaction_date:r.transaction_date,amount:Number(r.amount).toFixed(2)}));after+=' | '+rows.length+' confirmed cash handover date correction(s)';}}
   if(before===after){notice('No changes selected.');return;}
   state.headerPending={kind,data,before,after};
   $('scHeaderConfirmTitle').textContent=kind==='mobile'?'Confirm Mobile Change':kind==='reopen'?'Confirm Reopen Duty':'Confirm Duty Details';
   const isIdentityChange=kind!=='mobile' && (data.employee_id!==Number(s.employee_id)||data.business_date!==s.date);
   const hasDraft=Object.keys(state.data.saved?.readings||{}).length>0 || Object.keys(state.data.saved?.tenders||{}).length>0 || Boolean(state.data.saved?.notes);
   $('scHeaderConfirmMessage').textContent=kind==='mobile'?'Change the cashier mobile number?':kind==='reopen'?'Reopen this completed duty for correction? You will need to End Duty again.':
     'Save the selected duty details?' + (data.reset_shift_timing?' Existing cash amounts and draft readings will be preserved. Any explicitly confirmed legacy receipt timestamps will be corrected and audited; verify and finalize again.':(isIdentityChange&&hasDraft?' The saved, unposted closing draft will be reset.':''));
   $('scHeaderConfirmBefore').textContent=before;
   $('scHeaderConfirmAfter').textContent=after;
   $('scHeaderEditModal').addEventListener('hidden.bs.modal',()=>modal('scHeaderConfirmModal').show(),{once:true});
   modal('scHeaderEditModal').hide();
 }
 async function headerSave(){
   const pending=state.headerPending;if(!pending||state.busy)return;
   setBusy(true);
   try{
     const result=await api(pending.kind==='mobile'?'update_mobile':pending.kind==='reopen'?'reopen_completed':'update_duty_details',pending.data);
     if(pending.kind==='reopen'&&result.data?.shift_ref){modal('scHeaderConfirmModal').hide();AppRuntime.setWorkingDate(result.data.duty_date);location.href='cashier-shift-closing.php?shift_ref='+encodeURIComponent(result.data.shift_ref);return;}
     modal('scHeaderConfirmModal').hide();state.headerPending=null;
     notice(result.message,'success');if(result.data?.new_working_date){if(!AppRuntime.setWorkingDate(result.data.new_working_date)){notice('Duty updated. Select '+result.data.new_working_date+' in the Working Date header.');return;}location.reload();return;}await load();
   }catch(err){notice(err.message||'Duty update failed.');}
   finally{setBusy(false);}
 }
 function fill(){const d=state.data,shift=d.shift,saved=d.saved||{},finance=d.finances;state.testingAllocations={};for(const g of d.guns)state.testingAllocations[g.assignment_id]=saved.readings?.[g.assignment_id]?.testing_allocations||{};
   $('scCashier').textContent=shift.name;$('scAvatar').src=shift.avatar||pic('cashier');$('scAvatar').addEventListener('error',()=>{$('scAvatar').src=pic('cashier');},{once:true});
   state.headerEditable=Boolean(d.header_editable)&&edit();
   document.querySelectorAll('[data-duty-edit]').forEach(btn=>{
     btn.hidden=!edit()||(btn.dataset.dutyEdit==='mobile'?!d.can_edit_mobile:!(state.headerEditable||d.reopen_revision));
   });
   $('scCashierMobile').textContent=shift.mobile||'';
   $('scCashierMobile').hidden=!shift.mobile;
   // Internal values only: the normal closing screen has no independent date/time fields.
   const actualEnd=shift.ended_at||shift.shift_end_at||'';$('scActualClosingDate').value=actualEnd.slice(0,10);$('scActualClosingTime').value=actualEnd.slice(11,19);
   $('scDutyDay').textContent=formatDutyDate(shift.date);
   $('scShiftName').textContent=shift.shift_name||'—';
   $('scShiftMeta').textContent=[shift.code,shift.mobile,'Date: '+shift.date,'Shift: '+shift.shift_name,'Started: '+shift.started_at].filter(Boolean).join(' · ');
   $('scStatus').textContent=shift.status===1?'● On Duty':'✓ Duty Closed';$('scStatus').style.color=shift.status===1?'#16a34a':'#64748b';
   $('scGunCount').textContent=d.guns.length+' guns';$('scGunRows').replaceChildren();
   d.guns.forEach((g,i)=>{const tr=mk('tr');tr.append(mk('td','',i+1));
     const gn=mk('td');const img=mk('img','sc-pic');img.src=pic('gun');img.alt='';gn.append(img,mk('span','ms-1 sc-gun-name',g.name+' - '+g.fuel));tr.append(gn);
     tr.append(mk('td','sc-amount',Number(g.opening).toFixed(3)));
     const rCell=mk('td'),r=mk('input','form-control form-control-sm sc-readonly-meter');r.readOnly=true;r.type='text';r.inputMode='decimal';r.setAttribute('data-validation','number');r.step='.001';r.min=g.opening;r.id='scClosing'+g.assignment_id;
     r.value=saved.readings?.[g.assignment_id]?.closing??g.closing??'';r.disabled=shift.status!==1||!state.allowed.includes(3);rCell.append(r);tr.append(rCell);
     const gross=mk('td','sc-amount','0.000');gross.id='scGross'+g.assignment_id;tr.append(gross);
     const tCell=mk('td'),t=mk('input','form-control form-control-sm sc-testing-static');t.type='text';t.inputMode='decimal';t.setAttribute('data-validation','number');t.readOnly=true;t.min='0';t.step='.001';t.id='scTest'+g.assignment_id;t.placeholder='0';t.value=blank0(saved.readings?.[g.assignment_id]?.testing);t.disabled=r.disabled;tCell.append(t);tr.append(tCell);
     const litres=mk('td','sc-amount','0.000');litres.id='scLitres'+g.assignment_id;tr.append(litres);
     const price=mk('td','sc-amount','—');price.id='scPrice'+g.assignment_id;tr.append(price);
     const amt=mk('td','sc-amount','₹ 0.00');amt.id='scAmount'+g.assignment_id;tr.append(amt);
     $('scGunRows').append(tr);
   });
   const makeTotal=(id,v)=>$(id).textContent=money(v);
   makeTotal('scLubeTotal',finance.lube_sales);makeTotal('scCollections',finance.credit_collections);
   makeTotal('scOfficeTotal',finance.adjustment_sums.office_given);makeTotal('scCashHandover',finance.cash_handovers||0);
   const list=$('scTenderInputs');list.replaceChildren();state.tenderDetails=paymentDetailsMap(saved.tender_details);d.methods.forEach((m)=>{const div=mk('div','sc-payment');const img=mk('img','sc-pic');img.src=pic(['CASH'].includes(m.code)?'cash':['UPI','CARD'].includes(m.code)?'wallet':'receipt');img.alt='';div.append(img,mk('label','fw-semibold',m.name));
     const input=mk('input','form-control form-control-sm');input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min='0';input.step='0.01';input.dataset.tenderId=m.id;input.placeholder='0';input.value=blank0(withCredit(m.id,saved.tenders?.[m.id]));input.readOnly=String(m.code).toUpperCase()==='CASH';input.disabled=shift.status!==1||!state.allowed.includes(3);input.addEventListener('input',recalc);div.append(input);list.append(div);});
   $('scNotes').value=saved.notes||'';$('scNotes').disabled=shift.status!==1||!state.allowed.includes(3);
   option($('scAdjustMethod'),d.methods.map(x=>[x.name,x.id]));
   renderSourceHistory();
   $('scClosingNotesOpen').title=shift.status===1?'Edit closing notes':'View closing notes';
   $('scEndDuty').hidden=shift.status!==1;$('scSaveDraft').hidden=shift.status!==1;$('scSaveReadings').hidden=shift.status!==1;$('scChangeReadings').hidden=shift.status!==1;
   if(d.closed){$('scMeterNote').textContent='Full duty totals (not daily sales). Closed: '+(shift.ended_at||d.closed.closed_at)+' · Final difference: '+money(d.closed.difference_amount);}
   renderAdjustmentHistory();refreshModalContext();recalc();ic();setBusy(false);
 }
 async function load(preserveInputs=false,correctedMethod=null){const prior=preserveInputs&&state.data?payload():null;document.querySelector('.shift-close-page').classList.add('sc-date-unavailable');if(!ref){notice('Invalid cashier shift link. Open a cashier from Cashiers On Duty.');return;}setBusy(true);try{const requestedDate=AppRuntime.workingDate();const r=await App.api('api/cashier-shift-closing.php?operation=detail&shift_ref='+encodeURIComponent(ref)+'&working_date='+encodeURIComponent(requestedDate),{headers:{'Cache-Control':'no-cache'}});const detail=r.data,shift=detail?.shift;const actualStart=String(shift?.started_at||'').slice(0,10);if(!shift||!actualStart||!shift.date||detail.working_date!==requestedDate||AppRuntime.workingDate()!==requestedDate||requestedDate<shift.date||requestedDate<actualStart){throw new Error('No applicable duty for the selected Working Date. Open Cashiers On Duty again.');}state.data=detail;state.allowed=(r.data.allowed_actions||[]).map(Number);notice('');fill();document.querySelector('.shift-close-page').classList.remove('sc-date-unavailable');if(prior&&state.data.shift.status===1){for(const g of state.data.guns){const val=prior.readings[g.assignment_id];if(val){$('scClosing'+g.assignment_id).value=val.closing;$('scTest'+g.assignment_id).value=val.testing;state.testingAllocations[g.assignment_id]=val.testing_allocations||{};}}document.querySelectorAll('[data-tender-id]').forEach(x=>{if(Number(x.dataset.tenderId)!==correctedMethod&&prior.tenders[x.dataset.tenderId]!==undefined){const m=state.data.methods.find(m=>String(m.id)===x.dataset.tenderId);if(String(m?.code).toUpperCase()!=='CASH')x.value=withCredit(x.dataset.tenderId,prior.tenders[x.dataset.tenderId]);}});$('scNotes').value=prior.notes;state.tenderDetails=paymentDetailsMap(prior.tender_details);if(correctedMethod!==null){state.tenderDetails[String(correctedMethod)]=detail.saved.tender_details?.[correctedMethod]||[];}recalc();}}catch(e){state.data=null;state.allowed=[];document.querySelector('.shift-close-page').classList.add('sc-date-unavailable');notice(e.message||'Could not load shift.');}finally{setBusy(false);}}
 function validClosingWorkingDate(){
   const date=AppRuntime.workingDate(),shift=state.data?.shift;
   if(!shift||!AppRuntime.validWorkingDate(date)||date>shift.today){notice('Select a valid Working Date in the header.');return false;}
   if(date!==shift.date){notice('Select this duty’s Working Date ('+shift.date+') in the header before closing. Overnight closing is calculated automatically.');return false;}
   return true;
 }
 async function saveDraft(){if(!edit()||!validClosingWorkingDate())return false;setBusy(true);try{const r=await api('save_draft',payload());notice(r.message,'success');return true;}catch(e){notice(e.message);return false;}finally{setBusy(false);}}
 let closingPreview=null;
 function showClosingPreview(a){
   closingPreview={expected:Number(a.expected),declared:Number(a.declared),diff:Number(a.difference),time:$('scActualClosingTime').value,date:$('scActualClosingDate').value};
   const x=closingPreview;
   $('scConfirmWorkingDate').textContent=formatDutyDate(state.data.shift.date);$('scConfirmExpected').textContent=money(x.expected);$('scConfirmDeclared').textContent=money(x.declared);
   $('scConfirmDifference').textContent=(x.diff<0?'Shortage: ':x.diff>0?'Excess: ':'Balanced: ')+money(Math.abs(x.diff));
   $('scConfirmVarianceWrap').hidden=Math.abs(x.diff)<0.009;$('scConfirmVariance').checked=false;
 }
 function adjustmentDateConflicts(){const date=$('scActualClosingDate').value,shift=state.data?.shift;if(!shift||!date)return [];const start=[shift.date,String(shift.started_at||'').slice(0,10)].sort().pop();return (state.data.finances.adjustments||[]).filter(r=>!r.transaction_date||r.transaction_date<start||r.transaction_date>date);}
 function showAdjustmentDates(){const body=$('scAdjustmentDateRows');body.replaceChildren();const rows=adjustmentDateConflicts(),date=AppRuntime.workingDate();
   if(!rows.length){body.append(mk('div','alert alert-success','All adjustment dates are valid. Close this popup and click End Duty again.'));return;}
   for(const r of rows){const panel=mk('div','border rounded p-3 mb-2');panel.append(mk('div','fw-semibold',r.adjustment_kind.replace(/_/g,' ')+' #'+r.id+' · '+money(r.amount)),mk('div','small text-danger mb-2','Saved transaction date: '+(r.transaction_date||'Unknown')+' · Recorded: '+(r.operational_stamp||'Unknown')));
     if(!edit()||!state.data.header_editable){panel.append(mk('div','small text-muted','Update permission is required to correct this entry.'));body.append(panel);continue;}
     const label=mk('label','form-label','Actual transaction date');const input=mk('input','form-control mb-2');input.type='date';input.min=[state.data.shift.date,String(state.data.shift.started_at||'').slice(0,10)].sort().pop();input.max=date;input.value=date;label.append(input);panel.append(label);
     const reason=mk('input','form-control mb-2');reason.placeholder='Reason for correcting the date';reason.maxLength=255;panel.append(reason);
     const button=mk('button','btn btn-sm btn-success','Confirm & Save Date');button.type='button';button.addEventListener('click',async()=>{if(state.busy)return;if(!input.value||input.value<input.min||input.value>input.max||reason.value.trim().length<5){notice('Enter the actual date and a correction reason (at least 5 characters).');return;}button.disabled=true;setBusy(true);try{const result=await api('correct_adjustment_date',{kind:r.adjustment_kind,entry_id:r.id,previous_date:r.transaction_date,previous_amount:Number(r.amount).toFixed(2),transaction_date:input.value,reason:reason.value.trim()});await load(true);if(state.data){showAdjustmentDates();notice(result.message,'success');}}catch(e){notice(e.message||'Date correction failed.');}finally{setBusy(false);button.disabled=false;}});panel.append(button);body.append(panel);
   }
 }
 async function endDuty(){
   if(!finalPerm()||state.busy)return;
   if(!$('scActualClosingDate').value||!$('scActualClosingTime').value){const s=state.data.shift;notice('Duty #'+s.id+' ('+s.name+'): saved opening '+s.started_at+' does not match the configured '+s.shift_name+' on '+s.date+'. Confirm the correct working date and shift.');if(state.data.retime_editable&&edit())headerOpen('date');else if(state.data.retime_reason)notice(state.data.retime_reason);return;}
   if(!validClosingWorkingDate())return;
   if(adjustmentDateConflicts().length){showAdjustmentDates();modal('scAdjustmentDatesModal').show();return;}
   setBusy(true);try{const r=await api('preview_closing',payload());showClosingPreview(r.data);modal('scEndConfirmModal').show();}
   catch(e){notice(e.message);}finally{setBusy(false);}
 }
 async function confirmEndDuty(){
   if(!finalPerm()||state.busy||!validClosingWorkingDate()||!closingPreview)return;
   setBusy(true);try{
     const data=payload();const r=await api('preview_closing',data);const a=r.data;
     if(data.closing_date!==closingPreview.date||data.closing_time!==closingPreview.time||Math.abs(Number(a.expected)-closingPreview.expected)>0.005||Math.abs(Number(a.declared)-closingPreview.declared)>0.005||Math.abs(Number(a.difference)-closingPreview.diff)>0.005){showClosingPreview(a);notice('Closing totals changed. Review and confirm again.');return;}
     const variance=Math.abs(Number(a.difference))>=0.009;
     if(variance&&!$('scConfirmVariance').checked){notice('Confirm the shortage/excess before ending duty.');return;}
     const result=await api('finalize',{...data,confirm_difference:variance});modal('scEndConfirmModal').hide();notice(result.message,'success');closingPreview=null;await load();
   }catch(e){notice(e.message);}finally{setBusy(false);}
 }
 function adjust(kind){if(!edit())return;if(kind==='cashier_expense'){openExpense();return;}if(kind==='advance_returned'){openAdvance();return;}if(kind==='cash_handover'){openCash();return;}state.adjustKind=kind;state.adjustToken=uuid();$('scAdjustmentTitle').textContent={office_given:'Office Amount Given to Cashier',cashier_expense:'Cashier Expense',advance_returned:'Advance Returned',cash_handover:'Cash Received by Office'}[kind];$('scAdjustmentForm').reset();
   if(kind==='cash_handover') {const cash=state.data.methods.find(m=>m.code==='CASH');if(!cash){notice('Cash payment method must be configured.');return;} $('scAdjustMethod').value=cash.id;$('scAdjustMethod').disabled=true;} else $('scAdjustMethod').disabled=false;
   modal('scAdjustmentModal').show();}
 async function submitAdjustment(evt){evt.preventDefault();setBusy(true);try{const r=await api('add_adjustment',{kind:state.adjustKind,transaction_date:state.data.working_date,amount:$('scAdjustAmount').value,payment_method_id:$('scAdjustMethod').value,reference_no:$('scAdjustRef').value,notes:$('scAdjustNotes').value,request_token:state.adjustToken});
     modal('scAdjustmentModal').hide();state.adjustToken=uuid();notice(r.message,'success');await load(true);}catch(e){notice(e.message);}finally{setBusy(false);}}
 async function lubeOpen(){if(!edit())return;state.lubeToken=uuid();setBusy(true);try{const r=await App.api('api/lubes-operations.php?view=bootstrap&context=sales');if(!(r.data.allowed_actions||[]).map(Number).includes(2))throw Error('Lube Sales create permission required.');
   const tbody=$('scLubeProducts');tbody.replaceChildren();for(const p of (r.data.products||[])){const tr=mk('tr');tr.dataset.ref=p.ref;tr.append(mk('td','',p.name),mk('td','',Number(p.table_stock).toFixed(3)));
     const qty=mk('td'),input=mk('input','form-control form-control-sm sc-lube-qty');input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min='0';input.step='0.001';input.placeholder='0';input.value='';qty.append(input);tr.append(qty);
     const price=mk('td'),rate=mk('input','form-control form-control-sm sc-lube-rate');rate.type='text';rate.inputMode='decimal';rate.setAttribute('data-validation','number');rate.step='.01';rate.min='.01';rate.value=p.mrp;price.append(rate);tr.append(price);
     const td=mk('td'),mode=mk('select','form-select form-select-sm sc-lube-mode');option(mode,['Cash','UPI','Card','Bank'].map(x=>[x,x]));td.append(mode);tr.append(td);tbody.append(tr);}
   modal('scLubeModal').show();}catch(e){notice(e.message||'Cannot load Lubes Sales. Open the full module to check permissions.');}finally{setBusy(false);}}
 async function submitLube(evt){evt.preventDefault();const items=[...$('scLubeProducts').querySelectorAll('tr[data-ref]')].filter(tr=>Number(tr.querySelector('.sc-lube-qty').value)>0).map(tr=>({ref:tr.dataset.ref,qty:tr.querySelector('.sc-lube-qty').value,rate:tr.querySelector('.sc-lube-rate').value,payment_mode:tr.querySelector('.sc-lube-mode').value}));if(!items.length){notice('Enter quantity for at least one lube product.');return;}
   setBusy(true);try{const sale=await App.api('api/lubes-operations.php',{method:'POST',body:{operation:'sale',sale_date:state.data.shift.date,request_token:state.lubeToken,items,notes:'Cashier duty '+state.data.shift.name}});
     state.lubeToken=uuid();const saleId=sale.data.sale_id;
     try{await api('link_source',{kind:'lube_sale',source_id:saleId});}catch(e){notice('Lube sale saved (ID '+saleId+'), but could not link to the duty. Use Link Existing Transaction: '+e.message);modal('scLubeModal').hide();return;}
     modal('scLubeModal').hide();notice('Lubes sale saved and linked.','success');await load(true);
   }catch(e){notice(e.message||'Could not save lube sale.');}finally{setBusy(false);}}
 function creditCode(){return ((state.creditOpts?.payment_methods||[]).find(x=>String(x.id)===$('scCreditMethod').value)||{}).method_code||'';}
 function creditExtra(){const c=creditCode(),o=state.creditOpts||{},box=$('scCreditExtra');
    const sel=(id,label,items)=>'<div class="mb-3"><label class="form-label">'+label+' *</label><select id="'+id+'" class="form-select"><option value="">Select</option>'+(items||[]).map(i=>'<option value="'+Number(i.id)+'">'+String(i.name).replace(/[&<>"]/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[ch]))+'</option>').join('')+'</select></div>';
    if(c==='UPI')box.innerHTML=sel('scCreditWallet','Select Wallet',o.wallets);
    else if(c==='CARD')box.innerHTML=sel('scCreditCard','Select Card',o.cards);
    else if(c==='CHEQUE')box.innerHTML='<div class="mb-3"><label class="form-label">Cheque Number *</label><input id="scCreditChqNo" class="form-control" maxlength="40" autocomplete="off"></div><div class="mb-3"><label class="form-label">Cheque Date *</label><input id="scCreditChqDate" class="form-control" type="date"></div>'+sel('scCreditChqBank','Select Bank',o.banks);
    else box.innerHTML='';}
 async function creditOpen(){if(!edit())return;state.creditToken=uuid();setBusy(true);try{const r=await App.api('api/credit-payments.php?view=options');if(!(r.data.allowed_actions||[]).map(Number).includes(29))throw Error('Receive Payment permission required for credit collections.');
    state.creditToday=AppRuntime.workingDate();
    option($('scCreditCustomer'),[['Select customer',''],...(r.data.customers||[]).filter(x=>Number(x.status)===1).map(x=>[x.name,x.id])]);
    state.creditOpts=r.data;option($('scCreditMethod'),[['Select',''],...(r.data.payment_methods||[]).map(x=>[x.method_name,x.id])]);
    $('scCreditForm').reset();creditExtra();modal('scCreditModal').show();}catch(e){notice(e.message||'Unable to load credit customers.');}finally{setBusy(false);}}
 async function submitCredit(evt){evt.preventDefault();if(!state.data)return;setBusy(true);try{const now=new Date(),hours=String(now.getHours()).padStart(2,'0')+':'+String(now.getMinutes()).padStart(2,'0');
    const c=creditCode(),g=id=>($(id)?$(id).value.trim():'');
    if(!$('scCreditCustomer').value)throw Error('Select credit customer.');if(!$('scCreditMethod').value)throw Error('Select mode.');
    if(c==='UPI'&&!g('scCreditWallet'))throw Error('Select wallet.');if(c==='CARD'&&!g('scCreditCard'))throw Error('Select card.');
    if(c==='CHEQUE'){if(!g('scCreditChqNo'))throw Error('Enter cheque number.');if(!g('scCreditChqDate'))throw Error('Select cheque date.');if(!g('scCreditChqBank'))throw Error('Select bank.');}
    const raw={operation:'bulk_collect',entry_mode:'customer',request_token:state.creditToken,employee_id:state.data.shift.employee_id,
      group_id:$('scCreditCustomer').value,time:hours,rows:[{date:state.creditToday||state.data.shift.date,method_id:$('scCreditMethod').value,
      amount:$('scCreditAmount').value,reference_no:$('scCreditRef').value,wallet_id:g('scCreditWallet'),card_machine_id:g('scCreditCard'),cheque_no:g('scCreditChqNo'),cheque_date:g('scCreditChqDate'),cheque_bank_id:g('scCreditChqBank')}]};
    const receipt=await App.api('api/credit-payments.php',{method:'POST',body:raw});state.creditToken=uuid();
    const ids=(receipt.data.saved||[]).map(x=>x.id);if(!ids.length)throw Error('Payment saved but receipt ID was not returned. Check Payment History before retrying.');
    try{for(const id of ids)await api('link_source',{kind:'collection',source_id:id});}catch(e){notice('Credit payment saved (ID '+ids.join(',')+'), but not linked. Use Link Existing Transaction: '+e.message);modal('scCreditModal').hide();return;}
    modal('scCreditModal').hide();notice(c==='CHEQUE'?'Cheque saved as Pending and linked. It reduces the customer balance and counts in this closing only after it is marked Cleared on the Credit Payments page.':'Credit payment saved and linked.','success');await load(true);
   }catch(e){notice(e.message||'Could not collect credit payment.');}finally{setBusy(false);}}
 async function submitLink(evt){evt.preventDefault();setBusy(true);try{const r=await api('link_source',{kind:$('scLinkKind').value,source_id:Number($('scLinkId').value)});modal('scLinkModal').hide();notice(r.message,'success');await load(true);}catch(e){notice(e.message);}finally{setBusy(false);}}
 function csv(filename,rows){const encode=v=>'"'+String(v??'').replace(/"/g,'""')+'"';const data=rows.map(row=>row.map(encode).join(',')).join('\r\n');const blob=new Blob(['\ufeff'+data],{type:'text/csv;charset=utf-8;'});let url=URL.createObjectURL(blob),a=mk('a');a.href=url;a.download=filename;a.click();setTimeout(()=>URL.revokeObjectURL(url),1500);}
 function download(kind){if(!state.data)return;const d=state.data,f=d.finances,a=account(),s=d.shift.date;
   if(kind==='duty'){csv('cashier-duty-'+s+'.csv',[['Cashier',d.shift.name],['Shift',d.shift.shift_name],['Business Date',s],['Gun','Fuel','Opening','Closing','Testing','Litres','Amount'],...a.lines.map(x=>[x.name,x.fuel,x.opening,x.closing,x.testing,x.litres.toFixed(3),x.amount]),['Fuel Sales',a.fuel],['Lube Sales',Number(f.lube_sales||0)],['Office Amount Given',Number(f.adjustment_sums?.office_given||0)],['Credit Collections',Number(f.credit_collections||0)],['Credit Sales',-Number(f.credit_issued||0)],['Cash Given',-Number(f.cash_given||0)],['Cashier Expenses',-Number(f.adjustment_sums?.cashier_expense||0)],['Advance Returned',-Number(f.adjustment_sums?.advance_returned||0)],['Net Collection Due',a.expected],['Actual Received',a.declared],['Difference',a.diff]]);return;}
   if(kind==='credit')csv('cashier-credit-'+s+'.csv',[['Cashier',d.shift.name],['Credit Fuel Issued',f.credit_issued],['Cash Given',f.cash_given||0],['Credit Collections',f.credit_collections],['Credit Slip','Fuel Gun','Quantity','Rate','Amount'],...(f.credit_issues||[]).map(x=>[x.issue_no,x.gun_code,x.quantity,x.rate,x.amount]),['Linked Type','ID','Reference','Amount'],...f.sources.filter(x=>x.source_kind==='collection').map(x=>['Collection',x.source_id,x.ref,x.amount])]);
   if(kind==='lube')csv('cashier-lubes-'+s+'.csv',[['Cashier',d.shift.name],['Linked Lube Sales Total',f.lube_sales],['Sale Reference','Product','Qty','Rate','Mode','Total'],...(f.lube_lines||[]).map(x=>[x.sale_ref,x.product_name,x.sold_qty,x.selling_rate,x.payment_mode,x.line_total])]);
 }
 // Enhanced controls use the existing API; no duplicate payment or fuel master records.
 function ctxName(){return state.data?.shift?.name||'Cashier';}
 function refreshModalContext(){
   document.querySelectorAll('.sc-cashier-name').forEach(x=>x.textContent=ctxName());
   document.querySelectorAll('.sc-duty-date').forEach(x=>x.textContent=x.closest('#scCreditSalesModal')?'Working Date: '+(state.data?.working_date||''):'Duty Date: '+(state.data?.shift?.date||''));
   document.querySelectorAll('.sc-cashier-photo').forEach(x=>{x.src=state.data?.shift?.avatar||pic('cashier');x.onerror=()=>{x.onerror=null;x.src=pic('cashier');};});
 }
 function putRows(bodyId,records,columns){const tbody=$(bodyId);if(!tbody)return;tbody.replaceChildren();
   if(!records.length){const tr=mk('tr'),td=mk('td','text-muted text-center','No records yet.');td.colSpan=columns.length;tr.append(td);tbody.append(tr);return;}
   records.forEach((row,i)=>{const tr=mk('tr');columns.forEach(col=>tr.append(mk('td','',col(row,i))));tbody.append(tr);});
 }
 // Inline corrections avoid nesting dialogs inside the existing Cash Received form.
 function renderCashHistory(bodyId,records){
   const tbody=$(bodyId);if(!tbody)return;tbody.replaceChildren();
   if(!records.length){const tr=mk('tr'),td=mk('td','text-muted text-center','No records yet.');td.colSpan=5;tr.append(td);tbody.append(tr);return;}
   const allowed=edit()&&Boolean(state.data?.header_editable);
   records.forEach((receipt,index)=>{
     const tr=mk('tr'),amountCell=mk('td','sc-amount',money(receipt.amount)),actions=mk('td','sc-no-print');
     tr.append(mk('td','',index+1),mk('td','',receipt.transaction_date||String(receipt.created_at).slice(0,10)),amountCell,mk('td','',receipt.notes||'—'),actions);tbody.append(tr);
     if(receipt.denominations){amountCell.append(mk('div','small text-muted',denomText(receipt.denominations)));}
     else amountCell.append(mk('div','small text-muted','Denominations not recorded'));
     if(!allowed){actions.textContent='—';return;}
     const wrap=mk('div','d-flex flex-wrap gap-1 justify-content-center');actions.append(wrap);
     const button=(label,cls,handler)=>{const b=mk('button','btn btn-sm '+cls,label);b.type='button';b.addEventListener('click',()=>{if(!state.busy)handler();});wrap.append(b);return b;};
     const normal=()=>{amountCell.textContent=money(receipt.amount);amountCell.append(mk('div','small text-muted',receipt.denominations?denomText(receipt.denominations):'Denominations not recorded'));wrap.replaceChildren();
       button('Edit','btn-outline-primary',()=>{
         wrap.replaceChildren();amountCell.replaceChildren();
         const input=mk('input','form-control form-control-sm');input.type='text';input.inputMode='decimal';input.value=Number(receipt.amount).toFixed(2);input.setAttribute('aria-label','Correct cash receipt amount');input.style.minWidth='110px';amountCell.append(input);
         const countsBox=mk('div','sc-denom-grid mt-2');amountCell.append(countsBox);const editor=denomEditor(countsBox,receipt.denominations||{},()=>{const d=readDenom(countsBox);if(d&&Object.keys(d.counts).length)input.value=d.total.toFixed(2);});
         const save=()=>{const d=readDenom(countsBox);if(!d){notice('Enter whole nonnegative denomination counts.');return;}const amount=input.value.trim();if(!/^(?:0|[1-9][0-9]{0,13})(?:\.[0-9]{1,2})?$/.test(amount)||Number(amount)<=0){notice('Enter a positive cash amount with up to two decimal places.');input.focus();return;}if(Object.keys(d.counts).length&&d.total.toFixed(2)!==Number(amount).toFixed(2)){notice('Denominations must equal the receipt amount.');return;}changeCashReceipt(receipt,'edit_cash_receipt',amount,d.counts);};
         button('Save','btn-success',save);button('Cancel','btn-outline-secondary',normal);
         input.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();e.stopPropagation();if(!state.busy)save();}else if(e.key==='Escape'){e.preventDefault();e.stopPropagation();normal();}});input.focus();input.select();
       });
       button('Delete','btn-outline-danger',()=>{wrap.replaceChildren();wrap.append(mk('span','small text-danger w-100','Delete '+money(receipt.amount)+'?'));button('Confirm','btn-danger',()=>changeCashReceipt(receipt,'delete_cash_receipt'));button('Cancel','btn-outline-secondary',normal);});
     };normal();
   });
 }
 async function changeCashReceipt(receipt,operation,amount,counts){
   if(!edit()||!state.data?.header_editable||state.busy)return;
   setBusy(true);
   try{
     const data={receipt_id:receipt.id,previous_amount:Number(receipt.amount).toFixed(2)};if(amount!==undefined)data.amount=amount;if(counts!==undefined){data.denominations=counts;data.previous_denominations=receipt.denominations??null;}
     const r=await api(operation,data);
     await load(true);
     if(state.data)notice(r.message,'success');
   }catch(err){notice(err.message||'Could not update cash receipt.');}finally{setBusy(false);}
 }
 // All corrections are inline; avoid nested modal focus traps.
 function attachCorrection(tr,cell,value,submit,precision=2,label='amount'){
   const action=mk('td','sc-no-print'),wrap=mk('div','d-flex flex-wrap gap-1 justify-content-center');tr.append(action);action.append(wrap);
   if(!edit()||!state.data?.header_editable){action.textContent='—';return;}
   const original=cell.textContent;
   const button=(name,cls,fn)=>{const b=mk('button','btn btn-sm '+cls,name);b.type='button';b.addEventListener('click',()=>{if(!state.busy)fn();});wrap.append(b);};
   const normal=()=>{cell.textContent=original;wrap.replaceChildren();
     button('Edit','btn-outline-primary',()=>{wrap.replaceChildren();cell.replaceChildren();const input=mk('input','form-control form-control-sm');input.type='text';input.inputMode='decimal';input.value=Number(value).toFixed(precision);input.setAttribute('aria-label','Correct '+label);input.style.minWidth='100px';cell.append(input);
       const save=()=>{const v=input.value.trim();const parts=v.split('.');if(!/^\d+(?:\.\d+)?$/.test(v)||parts[0].length>12||(parts[1]||'').length>precision||Number(v)<=0){notice('Enter a positive '+label+' with up to '+precision+' decimal places.');input.focus();return;}submit(false,v);};
       button('Save','btn-success',save);button('Cancel','btn-outline-secondary',normal);input.addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();e.stopPropagation();if(!state.busy)save();}else if(e.key==='Escape'){e.preventDefault();e.stopPropagation();normal();}});input.focus();input.select();});
     button('Delete','btn-outline-danger',()=>{wrap.replaceChildren();wrap.append(mk('span','small text-danger w-100','Delete this entry?'));button('Confirm','btn-danger',()=>submit(true));button('Cancel','btn-outline-secondary',normal);});
   };normal();
 }
 function emptyHistory(body,span){if(body.children.length)return;const tr=mk('tr'),td=mk('td','text-muted text-center','No records yet.');td.colSpan=span;tr.append(td);body.append(tr);}
 async function correctEntry(kind,entry,value,del,amount,precision=2){
   if(!edit()||!state.data?.header_editable||state.busy)return;setBusy(true);
   try{const r=await api('correct_entry',{kind,entry_id:entry,previous_amount:Number(value).toFixed(precision),delete:del,amount});await load(true);if(state.data){if(kind==='lube_line')modal('scLubeModal').hide();notice(r.message,'success');}}
   catch(e){notice(e.message||'Correction failed.');}finally{setBusy(false);}
 }
 async function correctTender(method,index,entry,del,amount){
   if(!edit()||!state.data?.header_editable||state.busy)return;setBusy(true);
   try{const r=await api('correct_tender',{method_id:method.id,row_index:index,previous:entry,delete:del,amount});
     // Read the saved correction from the server; do not restore the old tender snapshot.
     await load(true,Number(method.id));if(state.data){modal('sc'+String(method.code).charAt(0)+String(method.code).slice(1).toLowerCase()+'Modal').hide();notice(r.message,'success');}}
   catch(e){notice(e.message||'Payment correction failed.');}finally{setBusy(false);}
 }
 function renderEditableHistory(id,records,columns,amountIndex,kind){const body=$(id);if(!body)return;body.replaceChildren();records.forEach((r,i)=>{const tr=mk('tr');columns.forEach(fn=>tr.append(mk('td','',fn(r,i))));attachCorrection(tr,tr.children[amountIndex],r.amount,(del,amount)=>correctEntry(kind,r.id,r.amount,del,amount));body.append(tr);});emptyHistory(body,columns.length+1);}
 function attachCreditEdit(tr,r){
   const action=mk('td','sc-no-print'),wrap=mk('div','d-flex flex-wrap gap-1 justify-content-center');tr.append(action);action.append(wrap);
   if(!edit()||!state.data?.header_editable){action.textContent='—';return;}
   const original=[...tr.children].slice(2,8).map(c=>c.textContent);
   const btn=(name,cls,fn)=>{const b=mk('button','btn btn-sm '+cls,name);b.type='button';b.addEventListener('click',()=>{if(!state.busy)fn();});wrap.append(b);};
   const normal=()=>{[...tr.children].slice(2,8).forEach((c,i)=>{c.textContent=original[i];});wrap.replaceChildren();
     btn('Edit','btn-outline-primary',startEdit);
     btn('Delete','btn-outline-danger',()=>{wrap.replaceChildren();wrap.append(mk('span','small text-danger w-100','Delete this entry?'));btn('Confirm','btn-danger',()=>correctEntry('credit_issue',r.id,r.quantity,true,undefined,3));btn('Cancel','btn-outline-secondary',normal);});};
   const startEdit=async()=>{
     try{if(!state.csOptions)await csLoadOptions();}catch(e){notice(e.message||'Unable to load credit options.');return;}
     const cells=[...tr.children],mkIn=(type,val,step)=>{const i=mk('input','form-control form-control-sm');i.type=type==='number'?'text':type;if(type==='number'){i.inputMode='decimal';i.setAttribute('data-validation','number');}if(step)i.step=step;if(type==='number')i.min='0';i.value=val??'';return i;};
     const customer=mk('select','form-select form-select-sm');option(customer,csCustomers().map(c=>[c.group_name===c.name?c.name:c.group_name+' / '+c.name+(c.vehicle_no?' · '+c.vehicle_no:''),c.id]));customer.value=String(r.indent_customer_id);
     const product=mk('select','form-select form-select-sm');const fuels=(state.csOptions?.fuels||[]);option(product,fuels.map(f=>[f.name,f.id]));product.value=String(r.fuel_type_id);
     const qty=mkIn('number',Number(r.quantity).toFixed(3),'0.001'),amount=mkIn('number',String(Math.round(Number(r.amount))),'1'),cash=mkIn('number',Number(r.cash_given||0)>0?Number(r.cash_given).toFixed(2):'','0.01');
     const vehicle=mkIn('text',r.vehicle_no||''),driver=mkIn('text',r.driver_name||'');vehicle.maxLength=30;driver.maxLength=150;vehicle.placeholder='Vehicle';driver.placeholder='Driver';
     const rate=()=>{const rows=csAssignments().filter(g=>String(g.fuel_type_id)===product.value);const g=rows[0];return g&&Number(g.rate)>0?Number(g.rate):Number(r.rate);};
     const recalcFromQty=()=>{const q=Number(qty.value);amount.value=q>0?String(Math.round(Math.round(q*rate()*100+1e-7)/100)):'';};
     qty.addEventListener('input',recalcFromQty);product.addEventListener('change',recalcFromQty);
     amount.addEventListener('change',()=>{const n=Number(amount.value),rt=rate();if(n>0&&rt>0){qty.value=(Math.round(n/rt*1000)/1000).toFixed(3);amount.value=String(Math.round(Math.round(Number(qty.value)*rt*100+1e-7)/100));}});
     cells[2].replaceChildren(customer);cells[3].replaceChildren(product);cells[4].replaceChildren(qty);cells[5].replaceChildren(amount);cells[6].replaceChildren(cash);
     const vd=mk('div','d-flex flex-column gap-1');vd.append(vehicle,driver);cells[7].replaceChildren(vd);
     wrap.replaceChildren();
     const save=async()=>{
       if(!customer.value){notice('Select customer.');return;}if(!product.value){notice('Select product.');return;}
       if(!/^\d{1,5}(?:\.\d{1,3})?$/.test(qty.value.trim())||Number(qty.value)<=0){notice('Enter a valid quantity (up to 3 decimals).');qty.focus();return;}
       if(cash.value.trim()!==''&&!/^\d+(?:\.\d{1,2})?$/.test(cash.value.trim())){notice('Enter a valid Cash Given amount.');cash.focus();return;}
       if(!edit()||!state.data?.header_editable||state.busy)return;setBusy(true);
       try{const res=await api('correct_entry',{kind:'credit_issue',entry_id:r.id,previous_amount:Number(r.quantity).toFixed(3),delete:false,edit:{beneficiary_id:customer.value,fuel_type_id:product.value,quantity:qty.value.trim(),expected_amount:amount.value,cash_given:cash.value.trim()||'0',vehicle_no:vehicle.value.trim(),driver_name:driver.value.trim()}});await load(true);if(state.data)notice(res.message,'success');}
       catch(e){notice(e.message||'Correction failed.');}finally{setBusy(false);}
     };
     btn('Save','btn-success',save);btn('Cancel','btn-outline-secondary',normal);
   };
   normal();
 }
 function renderCreditHistory(){const body=$('scCreditIssuedRows');if(!body||!state.data)return;body.replaceChildren();for(const [i,r] of (state.data.finances.credit_issues||[]).entries()){const tr=mk('tr');[i+1,r.issue_no||'—',r.customer_name||r.beneficiary_name||'—',r.product||'—',Number(r.quantity||0).toFixed(3),money(r.amount||0),r.cash_given==null?'—':money(r.cash_given),[r.vehicle_no,r.driver_name].filter(Boolean).join(' / ')||'—',r.issued_at||'—'].forEach(x=>tr.append(mk('td','',x)));if(r.id)attachCreditEdit(tr,r);else if(r.cash_given_id)attachCorrection(tr,tr.children[6],r.cash_given,(del,amount)=>correctEntry('cash_given',r.cash_given_id,r.cash_given,del,amount),2,'Cash Given');else tr.append(mk('td','','—'));body.append(tr);} $('scCreditIssuedModalTotal').textContent=money(Number(state.data.finances.credit_issued||0)+Number(state.data.finances.cash_given||0));$('scCreditEmpty').hidden=body.children.length>0;$('scCreditIssuedTable').hidden=!body.children.length;}
 function renderSourceHistory(){const f=state.data.finances,body=$('scSources');body.replaceChildren();for(const r of f.adjustments||[]){const tr=mk('tr');tr.append(mk('td','',r.adjustment_kind.replace(/_/g,' ')),mk('td','',r.notes||r.reference_no||r.created_at),mk('td','sc-amount',money(r.amount)));if(r.adjustment_kind==='cash_handover')attachCorrection(tr,tr.children[2],r.amount,(del,amount)=>changeCashReceipt(r,del?'delete_cash_receipt':'edit_cash_receipt',amount));else attachCorrection(tr,tr.children[2],r.amount,(del,amount)=>correctEntry(r.adjustment_kind,r.id,r.amount,del,amount));body.append(tr);}
   for(const r of (f.sources||[]).filter(r=>r.source_kind==='collection')){const tr=mk('tr');tr.append(mk('td','','Credit Collection'),mk('td','',r.ref||r.source_id),mk('td','sc-amount',money(r.amount)));attachCorrection(tr,tr.children[2],r.amount,(del,amount)=>correctEntry('collection',r.source_id,r.amount,del,amount));body.append(tr);}
   for(const r of f.lube_lines||[]){const tr=mk('tr');tr.append(mk('td','','Lube Sale'),mk('td','',r.sale_ref+' · '+r.product_name+' · '+r.sold_qty),mk('td','sc-amount',money(r.line_total)));if(r.id){tr.children[1].append(mk('div','small text-muted','Rate: '+money(r.selling_rate)));attachCorrection(tr,tr.children[1],r.selling_rate,(del,amount)=>correctEntry('lube_line',r.id,r.selling_rate,del,amount),2,'selling rate');}else tr.append(mk('td','','—'));body.append(tr);}
   emptyHistory(body,4);
 }
 function renderLubeHistory(){const body=$('scLubeHistory');if(!body||!state.data)return;body.replaceChildren();for(const r of state.data.finances.lube_lines||[]){const tr=mk('tr');[r.sale_ref,r.product_name,Number(r.sold_qty).toFixed(3),money(r.selling_rate),money(r.line_total)].forEach(v=>tr.append(mk('td','',v)));if(r.id)attachCorrection(tr,tr.children[3],r.selling_rate,(del,amount)=>correctEntry('lube_line',r.id,r.selling_rate,del,amount),2,'selling rate');else tr.append(mk('td','','—'));body.append(tr);}emptyHistory(body,6);}
 function renderCollectionsHistory(){const records=(state.data.finances.sources||[]).filter(r=>r.source_kind==='collection').map(r=>({...r,id:r.source_id}));renderEditableHistory('scCollectionHistory',records,[r=>r.ref||r.id,r=>money(r.amount)],1,'collection');}
 function renderAdjustmentHistory(){if(!state.data)return;const all=state.data.finances.adjustments||[];
   const cash=all.filter(x=>x.adjustment_kind==='cash_handover');
   const advanced=all.filter(x=>x.adjustment_kind==='advance_returned');
   const expenses=all.filter(x=>x.adjustment_kind==='cashier_expense');
   renderCashHistory('scCashList',cash);renderCashHistory('scCashModalHistory',cash);$('scCashEmpty').hidden=cash.length>0;$('scCashHistoryWrap').hidden=cash.length===0;
   renderEditableHistory('scAdvanceHistory',advanced,[(r,i)=>i+1,r=>money(r.amount),r=>r.notes||'—',r=>r.transaction_date||String(r.created_at).slice(0,10)],1,'advance_returned');
   renderEditableHistory('scExpenseHistory',expenses,[(r,i)=>i+1,r=>r.expense_type||'Expense',r=>money(r.amount),r=>r.notes||'—'],2,'cashier_expense');
   renderEditableHistory('scOfficeHistory',all.filter(x=>x.adjustment_kind==='office_given'),[r=>r.transaction_date||String(r.created_at).slice(0,10),r=>money(r.amount),r=>r.notes||'—'],1,'office_given');
   renderCreditHistory();renderCollectionsHistory();renderLubeHistory();
   $('scCashModalTotal').textContent=money(state.data.finances.cash_handovers||0);$('scDenomSummary').textContent='Duty denominations: '+(denomText(state.data.finances.cash_denominations)||'None recorded')+' · Counted '+money(state.data.finances.cash_counted||0)+' · Not counted '+money(Number(state.data.finances.cash_handovers||0)-Number(state.data.finances.cash_counted||0));
   $('scAdvanceModalTotal').textContent=money(state.data.finances.adjustment_sums.advance_returned||0);
   $('scExpenseModalTotal').textContent=money(state.data.finances.adjustment_sums.cashier_expense||0);
 }
 function showOnly(id){modal(id).show();}
 function addCashRow(dateValue){const tbody=$('scCashEntryRows');if(tbody.children.length>=20)return;
   const tr=mk('tr');tr.dataset.token=uuid();
   const dc=mk('td'),date=mk('input','form-control form-control-sm sc-cash-date');date.type='date';date.required=true;date.value=dateValue||state.data?.working_date||'';date.min=state.data?.shift?.date||'';date.max=state.data?.working_date||'';dc.append(date);tr.append(dc);
   const ac=mk('td'),amount=mk('input','form-control form-control-sm sc-cash-amount');amount.type='text';amount.inputMode='decimal';amount.setAttribute('data-validation','number');amount.min='.01';amount.step='.01';amount.placeholder='0.00';amount.addEventListener('focus',()=>{if($('scDenomPanel').hidden)state.denomTarget=amount;});ac.append(amount);tr.append(ac);const dc2=mk('td'),btn=mk('button','btn btn-sm btn-outline-secondary','Count cash');btn.type='button';btn.addEventListener('click',()=>openDenom(amount));dc2.append(btn,mk('div','small text-muted sc-row-denom','Not recorded'));tr.append(dc2);tr._denominations=null;tbody.append(tr);
 }
 function openCash(){if(!edit()||state.busy)return;const cash=state.data.methods.find(x=>x.code==='CASH');if(!cash){notice('Cash payment method is not configured in this branch.');return;}
   syncCashReceived();$('scCashEntryRows').replaceChildren();
   $('scCashBatchNotes').value='';for(let i=0;i<3;i++)addCashRow();$('scDenomPanel').hidden=true;$('scDenomGrid').replaceChildren();state.denomTarget=null;renderAdjustmentHistory();refreshModalContext();showOnly('scCashModal');
 }
 const denomValues=[500,200,100,50,20,10,5,2,1];
 function denomText(counts){return denomValues.filter(v=>Number(counts?.[v])>0).map(v=>'₹'+v+' × '+counts[v]).join(' · ');}
 function denomEditor(grid,counts,onChange){grid.replaceChildren();denomValues.forEach(value=>{const label=mk('label');label.append(mk('span','fw-semibold','₹'+value));const inp=mk('input','form-control form-control-sm');inp.type='text';inp.inputMode='decimal';inp.setAttribute('data-validation','number');inp.min=0;inp.max=999999999;inp.step=1;inp.value=counts?.[value]>0?String(counts[value]):'';inp.dataset.denom=value;inp.addEventListener('input',onChange);label.append(inp);grid.append(label);});return grid;}
 function readDenom(grid){let total=0;const counts={};for(const inp of grid.querySelectorAll('[data-denom]')){const raw=inp.value||'0';if(!/^(?:0|[1-9][0-9]{0,8})$/.test(raw))return null;const n=Number(raw);if(n){counts[inp.dataset.denom]=n;total+=Number(inp.dataset.denom)*n;}}return {counts,total};}
 function openDenom(target){if(!target)return;state.denomTarget=target;const tr=target.closest('tr');$('scDenomPanel').hidden=false;$('scDenomTitle').textContent='Denominations — cash row '+(tr.sectionRowIndex+1);denomEditor($('scDenomGrid'),tr._denominations||{},recalcDenom);recalcDenom();}
 function recalcDenom(){const d=readDenom($('scDenomGrid'));$('scDenomTotal').textContent=d?money(d.total):'Invalid count';return d;}
 async function submitCash(e){e.preventDefault();if(!edit()||state.busy)return;if(!$('scDenomPanel').hidden){notice('Apply the denomination counts before saving.');return;}const cash=state.data.methods.find(x=>x.code==='CASH');if(!cash)return notice('Cash payment method missing.');
   const entries=[...$('scCashEntryRows').children].filter(tr=>tr.querySelector('.sc-cash-amount')?.value.trim()!=='').map(tr=>({kind:'cash_handover',amount:tr.querySelector('.sc-cash-amount').value,request_token:tr.dataset.token,
      transaction_date:tr.querySelector('.sc-cash-date').value,notes:$('scCashBatchNotes').value.trim(),payment_method_id:cash.id,denominations:tr._denominations}));
   if(!entries.length){notice('Enter at least one cash amount.');return;}
   setBusy(true);try{const r=await api('add_adjustments_batch',{entries});modal('scCashModal').hide();notice(r.message,'success');await load(true);}
   catch(err){notice(err.message||'Could not record cash handover.');}finally{setBusy(false);}
 }
 function openAdvance(){if(!edit()||state.busy)return;option($('scAdvanceMethod'),state.data.methods.map(x=>[x.name,x.id]));
   const cash=state.data.methods.find(x=>x.code==='CASH');if(cash)$('scAdvanceMethod').value=cash.id;
   $('scAdvanceAmount').value='';$('scAdvanceNotes').value='';$('scAdvanceRef').value='';state.advanceToken=uuid();renderAdjustmentHistory();refreshModalContext();showOnly('scAdvanceModal');
 }
 async function submitAdvance(e){e.preventDefault();if(!edit()||state.busy)return;setBusy(true);try{
   const r=await api('add_adjustment',{kind:'advance_returned',transaction_date:state.data.working_date,amount:$('scAdvanceAmount').value,notes:$('scAdvanceNotes').value,
     request_token:state.advanceToken,payment_method_id:$('scAdvanceMethod').value,reference_no:$('scAdvanceRef').value});
   modal('scAdvanceModal').hide();state.advanceToken=uuid();notice(r.message,'success');await load(true);
 }catch(err){notice(err.message||'Could not save advance returned.');}finally{setBusy(false);}}
 function renderExpenseRows(){const body=$('scExpenseRows');body.replaceChildren();const types=state.data?.expense_types||[];state.expenseTokens={};
   if(!types.length){const tr=mk('tr'),td=mk('td','text-muted','No expense names configured. Use Add or Edit Expense Name.');td.colSpan=4;tr.append(td);body.append(tr);return;}
   types.forEach((type,i)=>{const tr=mk('tr');tr.dataset.typeId=type.id;tr.dataset.token=uuid();
     tr.append(mk('td','',i+1),mk('td','fw-semibold',type.name));
     const ac=mk('td'),amount=mk('input','form-control form-control-sm sc-expense-amount');amount.type='text';amount.inputMode='decimal';amount.setAttribute('data-validation','number');amount.min='.01';amount.step='.01';amount.placeholder='0.00';ac.append(amount);tr.append(ac);
     const nc=mk('td'),note=mk('input','form-control form-control-sm sc-expense-note');note.maxLength=200;note.placeholder='Optional';nc.append(note);tr.append(nc);body.append(tr);
   });
 }
 function openExpense(){if(!edit()||state.busy)return;option($('scExpensePaymentMethod'),state.data.methods.map(x=>[x.name,x.id]));
   const cash=state.data.methods.find(x=>x.code==='CASH');if(cash)$('scExpensePaymentMethod').value=cash.id;
   $('scExpenseRef').value='';renderExpenseRows();renderAdjustmentHistory();refreshModalContext();showOnly('scExpenseModal');
 }
 async function submitExpense(e){e.preventDefault();if(!edit()||state.busy)return;const entries=[...$('scExpenseRows').querySelectorAll('tr[data-type-id]')].filter(tr=>tr.querySelector('.sc-expense-amount')?.value.trim()!=='').map(tr=>({
   kind:'cashier_expense',transaction_date:state.data.working_date,expense_type_id:tr.dataset.typeId,amount:tr.querySelector('.sc-expense-amount').value,notes:tr.querySelector('.sc-expense-note').value,
   payment_method_id:$('scExpensePaymentMethod').value,reference_no:$('scExpenseRef').value,request_token:tr.dataset.token}));
   if(!entries.length){notice('Enter at least one cashier expense amount.');return;}
   setBusy(true);try{const r=await api('add_adjustments_batch',{entries});modal('scExpenseModal').hide();notice(r.message,'success');await load(true);}
   catch(err){notice(err.message||'Could not save expenses.');}finally{setBusy(false);}
 }
 async function refreshExpenseMaster(){const r=await App.api('api/office-expenses.php');state.master=r.data;
   const body=$('scExpenseMasterRows');body.replaceChildren();const acts=(state.master.allowed_actions||[]).map(Number);
   for(const [i,t] of (state.master.items||[]).entries()){
     const tr=mk('tr');tr.append(mk('td','',i+1),mk('td','',t.name));const ac=mk('td');
     const editBtn=mk('button','btn btn-link btn-sm','Edit');editBtn.type='button';editBtn.dataset.masterPermission='3';editBtn.disabled=!acts.includes(3);
     editBtn.addEventListener('click',()=>{$('scExpenseMasterId').value=t.id;$('scExpenseMasterSave').dataset.masterPermission='3';$('scExpenseMasterName').value=t.name;$('scExpenseMasterSave').textContent='Update Name';$('scExpenseMasterCancel').hidden=false;});
     const delBtn=mk('button','btn btn-link btn-sm text-danger','Delete');delBtn.type='button';delBtn.dataset.masterPermission='4';delBtn.disabled=!acts.includes(4);
     delBtn.addEventListener('click',async()=>{if(!confirm('Delete expense name "'+t.name+'"? Previously posted transactions are not deleted.'))return;
       setBusy(true);try{const done=await App.api('api/office-expenses.php',{method:'POST',body:{operation:'delete',id:t.id,revision:state.master.revision}});notice(done.message,'success');await refreshExpenseMaster();await load(true);}
       catch(e){notice(e.message);}finally{setBusy(false);}});ac.append(editBtn,delBtn);tr.append(ac);body.append(tr);
   }
   if(!body.children.length){const tr=mk('tr'),td=mk('td','text-muted','No expense names.');td.colSpan=3;tr.append(td);body.append(tr);}
   $('scExpenseMasterSave').dataset.masterPermission=Number($('scExpenseMasterId').value)>0?'3':'2';$('scExpenseMasterSave').disabled=!acts.includes(Number($('scExpenseMasterSave').dataset.masterPermission));
 }
 function resetMasterForm(){$('scExpenseMasterForm').reset();$('scExpenseMasterId').value='';$('scExpenseMasterSave').dataset.masterPermission='2';$('scExpenseMasterSave').textContent='Save Name';$('scExpenseMasterCancel').hidden=true;}
 async function openMaster(){if(!edit())return;
   // Do not stack two Bootstrap modal backdrops.
   const current=$('scExpenseModal');current.addEventListener('hidden.bs.modal',async function once(){current.removeEventListener('hidden.bs.modal',once);
     try{await refreshExpenseMaster();resetMasterForm();showOnly('scExpenseMasterModal');}
     catch(err){notice('Expense master permissions are required. '+err.message);showOnly('scExpenseModal');}
   });modal('scExpenseModal').hide();
 }
 async function submitMaster(e){e.preventDefault();if(state.busy)return;
   const id=Number($('scExpenseMasterId').value),name=$('scExpenseMasterName').value.trim();if(!name)return;
   setBusy(true);try{const r=await App.api('api/office-expenses.php',{method:'POST',body:{operation:id?'update':'create',id:id||undefined,name,revision:state.master.revision}});
     notice(r.message,'success');resetMasterForm();await refreshExpenseMaster();await load(true);}
   catch(err){notice(err.message||'Could not update expense name.');}finally{setBusy(false);}
 }
 function openReadings(){if(!edit()||state.busy)return;const body=$('scReadingEditRows');body.replaceChildren();$('scTestingPeriods').replaceChildren();
   state.data.guns.forEach((g,i)=>{const tr=mk('tr');tr.dataset.assignment=g.assignment_id;tr.append(mk('td','',i+1),mk('td','fw-semibold',g.name+' – '+g.fuel),mk('td','',g.opening));
     const cc=mk('td'),closing=mk('input','form-control form-control-sm sc-reading-closing');closing.type='text';closing.inputMode='decimal';closing.setAttribute('data-validation','number');closing.min=g.opening;closing.step='.001';closing.required=true;
     closing.value=$('scClosing'+g.assignment_id)?.value||'';
     const closingGroup=mk('div','input-group input-group-sm flex-nowrap sc-reading-group'),copyReading=mk('button','btn btn-outline-secondary sc-reading-copy'),copyIcon=mk('i');
     copyReading.type='button';copyReading.title='Copy opening reading to closing reading';copyReading.setAttribute('aria-label','Copy opening reading for '+g.name);copyIcon.setAttribute('data-lucide','copy');copyIcon.setAttribute('aria-hidden','true');copyReading.append(copyIcon);
     copyReading.addEventListener('click',()=>{
       if(!edit()||state.busy)return;
       if(!Number.isFinite(meterMilli(g.opening))){notice(g.name+': missing or invalid opening meter reading.');return;}
       closing.value=String(g.opening);closing.dispatchEvent(new Event('input',{bubbles:true}));closing.focus();
     });
     closingGroup.append(closing,copyReading);cc.append(closingGroup);tr.append(cc);
     const tc=mk('td'),testing=mk('input','form-control form-control-sm sc-reading-testing');testing.type='text';testing.inputMode='decimal';testing.setAttribute('data-validation','number');testing.min=0;testing.step='.001';
     testing.placeholder='0';testing.value=blank0($('scTest'+g.assignment_id)?.value);tc.append(testing);tr.append(tc);body.append(tr);closing.addEventListener('input',renderTestingPeriods);testing.addEventListener('input',renderTestingPeriods);
   });renderTestingPeriods();$('scReadingError').textContent='';showOnly('scReadingsModal');ic();
 }
 async function submitReadings(e){e.preventDefault();if(!edit()||state.busy)return;const updates=[];
   for(const tr of $('scReadingEditRows').querySelectorAll('tr[data-assignment]')){
     const g=state.data.guns.find(x=>String(x.assignment_id)===tr.dataset.assignment);
     const closing=tr.querySelector('.sc-reading-closing').value,testing=tr.querySelector('.sc-reading-testing').value;
     const om=meterMilli(g.opening),cm=meterMilli(closing),tm=testMilli(testing);
     if(!Number.isFinite(om)||!Number.isFinite(cm)||cm<om||!Number.isFinite(tm)||tm>cm-om){
       notice(g.name+': enter a valid closing meter (at least '+g.opening+') and testing litres not exceeding meter movement.');return;
     }
     const boundary=(g.changes||[]).find(x=>meterMilli(x.meter)>cm);
     if(boundary){notice(g.name+': closing below recorded rate-change meter '+Number(boundary.meter).toFixed(3));return;}
     const allocation={};$('scTestingPeriods').querySelectorAll('input[data-test-key]').forEach(n=>{if(n.dataset.assignment===String(g.assignment_id))allocation[n.dataset.testKey]=n.value;});const calc=calculateTest(g,closing,testing,allocation);if(calc.error){notice(g.name+': '+calc.error);return;}updates.push({id:g.assignment_id,closing,testing:testing.trim()||'0',allocation:calc.allocation});
   }
   for(const x of updates){$('scClosing'+x.id).value=x.closing;$('scTest'+x.id).value=x.testing;state.testingAllocations[x.id]=x.allocation;}
   recalc();const a=account();if(a.errors.length){notice(a.errors.join(' · '));return;}
   setBusy(true);try{const r=await api('save_draft',payload());modal('scReadingsModal').hide();notice(r.message,'success');await load(true);}
   catch(err){notice(err.message||'Could not save readings.');}finally{setBusy(false);}
 }
 function renderRateRows(){const d=state.rateData;if(!d)return;const selected=new Set(state.data.guns.map(g=>Number(g.fuel_type_id)));
   const body=$('scRateRows');body.replaceChildren();for(const x of d.items.filter(x=>x.kind==='fuel'&&selected.has(Number(x.id)))){
     const tr=mk('tr');tr.dataset.fuelId=x.id;
     const checkbox=mk('input','form-check-input sc-rate-check');checkbox.type='checkbox';checkbox.dataset.fuel=x.id;
     const cc=mk('td');cc.append(checkbox);tr.append(cc,mk('td','',x.name),mk('td','',x.rate==null?'Not set':money(x.rate)));
     const nc=mk('td'),input=mk('input','form-control form-control-sm sc-rate-new');input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.step='.001';input.min='.001';input.placeholder='New rate';nc.append(input);tr.append(nc);body.append(tr);
     checkbox.addEventListener('change',renderRateMeters);
   }
   if(!body.children.length){const tr=mk('tr'),td=mk('td','text-danger','Fuel products for this duty are not configured in the Fuel Rate master.');td.colSpan=4;tr.append(td);body.append(tr);}
   renderRateMeters();
 }
 function renderRateMeters(){const active=new Set([...$('scRateRows').querySelectorAll('.sc-rate-check:checked')].map(x=>Number(x.dataset.fuel)));
   const body=$('scRateMeterRows');body.replaceChildren();const gunRows=(state.rateData?.active_guns||[]).filter(g=>active.has(Number(g.fuel_type_id)));
   for(const gun of gunRows){const tr=mk('tr');tr.dataset.gunId=gun.id;tr.dataset.fuelId=gun.fuel_type_id;
     tr.append(mk('td','fw-semibold',gun.name),mk('td','',state.rateData.items.find(x=>x.kind==='fuel'&&Number(x.id)===Number(gun.fuel_type_id))?.name||gun.fuel_type_id),mk('td','',gun.minimum??'—'));
     const td=mk('td'),input=mk('input','form-control form-control-sm sc-rate-meter');input.type='text';input.inputMode='decimal';input.setAttribute('data-validation','number');input.min=gun.minimum??0;input.step='.001';input.placeholder='Actual current reading';input.required=true;td.append(input);tr.append(td);body.append(tr);
   }
   if(!body.children.length){const tr=mk('tr'),td=mk('td','text-muted','Select a fuel above to enter readings for all its active guns.');td.colSpan=4;tr.append(td);body.append(tr);}
 }
 async function openRate(){if(!edit()||state.busy)return;if(AppRuntime.workingDate()!==AppRuntime.actualToday()){notice('For a historical rate, use the Fuel Rate page with the selected Working Date.');return;}
   setBusy(true);try{const r=await App.api('api/fuel-rate.php');if(!(r.data.allowed_actions||[]).map(Number).includes(3))throw Error('Fuel Rate Update permission is required.');
     state.rateData=r.data;renderRateRows();const reading=$('scReadingsModal');reading.addEventListener('hidden.bs.modal',function once(){reading.removeEventListener('hidden.bs.modal',once);showOnly('scRateModal');});
     modal('scReadingsModal').hide();
   }catch(err){notice(err.message||'Fuel rates could not be loaded.');}finally{setBusy(false);}
 }
 async function submitRate(e){e.preventDefault();if(state.busy||!state.rateData)return;const rates={},meters={};const selected=[...$('scRateRows').querySelectorAll('.sc-rate-check:checked')];
   if(!selected.length){notice('Select at least one fuel for rate change.');return;}
   for(const chk of selected){const tr=chk.closest('tr'),rate=tr.querySelector('.sc-rate-new').value.trim();if(!rate||Number(rate)<=0){notice('Enter a positive new rate for selected fuel.');return;}rates['fuel:'+chk.dataset.fuel]=rate;}
   for(const tr of $('scRateMeterRows').querySelectorAll('tr[data-gun-id]')){const value=tr.querySelector('.sc-rate-meter').value.trim();if(!value){notice('Enter the actual meter reading for every active gun of the selected fuel.');return;}meters[tr.dataset.gunId]=value;}
   if(!confirm('Record this rate change now for the entire branch? Rates will not be backdated.'))return;
   setBusy(true);try{const r=await App.api('api/fuel-rate.php',{method:'POST',body:{operation:'save',revision:state.rateData.revision,rates,meters}});
     modal('scRateModal').hide();state.rateData=null;notice(r.message,'success');await load();}
   catch(err){notice(err.message||'Could not update fuel rates.');}finally{setBusy(false);}
 }

 document.addEventListener('DOMContentLoaded',()=>{
   document.querySelectorAll('.sc-method-form').forEach(form=>{form.addEventListener('submit',saveMethod);const code=form.dataset.paymentCode;
     form.querySelector('.sc-method-add').addEventListener('click',()=>{addMethodEntry(code);updateMethodTotal(code);});});
   $('scClosingNotesOpen').addEventListener('click',()=>{$('scNotesSave').hidden=!edit();modal('scClosingNotesModal').show();});
   $('scNotesForm').addEventListener('submit',async(e)=>{e.preventDefault();if(!edit())return;if(await saveDraft())modal('scClosingNotesModal').hide();});
   document.querySelectorAll('[data-duty-edit]').forEach(btn=>btn.addEventListener('click',()=>headerOpen(btn.dataset.dutyEdit)));
   $('scHeaderEditForm').addEventListener('submit',headerReview);
   $('scHeaderConfirmNo').addEventListener('click',()=>{$('scHeaderConfirmModal').addEventListener('hidden.bs.modal',()=>modal('scHeaderEditModal').show(),{once:true});modal('scHeaderConfirmModal').hide();});
   $('scHeaderConfirmYes').addEventListener('click',headerSave);
   $('scReload').addEventListener('click',()=>load());$('scSaveDraft').addEventListener('click',saveDraft);$('scSaveReadings').addEventListener('click',openReadings);$('scChangeReadings').addEventListener('click',openReadings);$('scEndDuty').addEventListener('click',endDuty);
   document.querySelectorAll('[data-adjust]').forEach(el=>el.addEventListener('click',()=>adjust(el.dataset.adjust)));
   $('scAdjustmentForm').addEventListener('submit',submitAdjustment);$('scOpenLube').addEventListener('click',lubeOpen);$('scLubeForm').addEventListener('submit',submitLube);
   $('scCsCount').addEventListener('change',()=>csResize(Number($('scCsCount').value)));$('scCsMore').addEventListener('click',()=>{csResize(Math.min(50,csRows().length+5));});$('scCsSearch').addEventListener('input',()=>csRows().forEach(csRefreshCustomers));document.querySelectorAll('.sc-cs-disable-check').forEach(el=>el.addEventListener('change',csApplyDisabled));$('scCsAddCustomer').addEventListener('click',csOpenCustomer);$('scCsCustomerCancel').addEventListener('click',()=>{if(!state.busy)csCloseCustomer();});$('scCsCustomerForm').addEventListener('submit',csAddCustomer);$('scCreditSalesModal').addEventListener('keydown',csCustomerKey,true);$('scCreditSalesModal').addEventListener('hide.bs.modal',e=>{if(!$('scCsCustomerPopup').hidden){e.preventDefault();if(!state.busy)csCloseCustomer();}});$('scSaveCreditBatch').addEventListener('click',csSaveBatch);$('scOpenCredit').addEventListener('click',creditOpen);$('scCreditForm').addEventListener('submit',submitCredit);$('scCreditMethod').addEventListener('change',creditExtra);
   $('scLinkExisting').addEventListener('click',()=>modal('scLinkModal').show());$('scLinkForm').addEventListener('submit',submitLink);
   $('scReadingsForm').addEventListener('submit',submitReadings);$('scRateOpen').addEventListener('click',openRate);$('scRateForm').addEventListener('submit',submitRate);
   $('scCashForm').addEventListener('submit',submitCash);$('scAddCashRow').addEventListener('click',()=>addCashRow());$('scDenomButton').addEventListener('click',()=>openDenom(state.denomTarget||$('scCashEntryRows').querySelector('.sc-cash-amount')));
   $('scApplyDenom').addEventListener('click',()=>{const target=state.denomTarget,d=recalcDenom();if(!d){notice('Enter whole nonnegative counts.');return;}if(target){const tr=target.closest('tr');tr._denominations=Object.keys(d.counts).length?d.counts:null;tr.querySelector('.sc-row-denom').textContent=denomText(d.counts)||'Not recorded';if(tr._denominations)target.value=d.total.toFixed(2);target.focus();}$('scDenomPanel').hidden=true;});
   $('scAdvanceForm').addEventListener('submit',submitAdvance);$('scExpenseForm').addEventListener('submit',submitExpense);$('scExpenseManage').addEventListener('click',openMaster);$('scExpenseMasterForm').addEventListener('submit',submitMaster);$('scExpenseMasterCancel').addEventListener('click',resetMasterForm);
   $('scExpenseMasterModal').addEventListener('hidden.bs.modal',()=>{if(state.data?.shift?.status===1){renderExpenseRows();showOnly('scExpenseModal');}});
   $('scConfirmYes').addEventListener('click',confirmEndDuty);$('scConfirmPrint').addEventListener('click',()=>window.print());
   $('scDownloadDuty').addEventListener('click',()=>download('duty'));$('scDownloadCredit').addEventListener('click',()=>download('credit'));$('scDownloadLube').addEventListener('click',()=>download('lube'));
   if(!window.App||!window.bootstrap?.Modal){notice('Shared ERP scripts did not load.');return;}load();ic();
 });
})();
</script>
</section><?php require __DIR__.'/include/footer.php'; ?></main></div></body></html>
