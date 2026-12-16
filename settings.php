<?php

require_once __DIR__ . '/include/web-config.php';

$pageTitle = 'Settings';

?>

<!doctype html>

<html lang="en">

<head>

    <meta charset="utf-8">

    <meta name="viewport" content="width=device-width,initial-scale=1">

    <meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>">

    <title><?php echo web_h((string)($pageTitle ?? app_name())); ?> · <?php echo web_h(app_name()); ?></title>



    <?php render_frontend_config_script(); ?>

    <script src="assets/js/runtime.js"></script>



    <?php foreach ((isset($headStyles) && is_array($headStyles) ? $headStyles : []) as $styleUrl): ?>

    <link rel="stylesheet" href="<?php echo htmlspecialchars((string)$styleUrl, ENT_QUOTES, 'UTF-8'); ?>">

    <?php endforeach; ?>



    <link rel="stylesheet" href="assets/css/style.css">
    <style>
      /* Settings navigation only; reuse the existing ERP theme tokens. */
      .settings-tab-card {overflow:hidden}
      .settings-tab-card .tab-row {display:flex;align-items:stretch;gap:4px;padding:7px 9px 0;
        overflow-x:auto;scrollbar-width:thin;border-bottom:1px solid var(--ui-border,#dce4ee)}
      .settings-tab-card .tab-button {appearance:none;background:transparent;border:0;
        border-bottom:3px solid transparent;color:var(--ui-text-2,#475569);
        border-radius:7px 7px 0 0;padding:11px 16px;font:600 13px/1.25 inherit;
        font-size:13px;font-weight:600;font-family:inherit;display:inline-flex;align-items:center;
        gap:8px;white-space:nowrap;cursor:pointer;min-height:42px;
        transition:color .15s ease,background .15s ease,border-color .15s ease}
      .settings-tab-card .tab-button:hover {color:var(--primary,#2563eb);background:var(--ui-brand-soft,#eff6ff)}
      .settings-tab-card .tab-button.active,
      .settings-tab-card .tab-button[aria-selected="true"] {color:var(--primary,#2563eb);
        border-bottom-color:var(--primary,#2563eb);background:var(--ui-brand-soft,#eff6ff)}
      .settings-tab-card .tab-button:focus-visible {outline:2px solid var(--primary,#2563eb);outline-offset:-3px}
      .settings-tab-card .tab-button svg {height:16px;width:16px;flex:none}
      .settings-panel[hidden], #branchStateCodeField[hidden] {display:none !important}
      @media (max-width:575px) {.settings-tab-card .tab-row {padding:6px 6px 0;gap:0}
        .settings-tab-card .tab-button {padding:10px 11px;font-size:12px}}
    </style>



    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>



    <?php foreach ((isset($headScripts) && is_array($headScripts) ? $headScripts : []) as $scriptUrl): ?>

    <script src="<?php echo htmlspecialchars((string)$scriptUrl, ENT_QUOTES, 'UTF-8'); ?>"></script>

    <?php endforeach; ?>

</head>

<body>



<div class="app-shell">

<?php require __DIR__ . '/include/sidebar.php'; ?>



<main class="main-stage">

<?php require __DIR__ . '/include/topbar.php'; ?>



<section class="page-content">



<script src="assets/js/toaster.js"></script>

<script src="assets/js/app.js"></script>

<?php $themeJsVersion = @filemtime(__DIR__ . '/assets/js/theme.js') ?: time(); ?>

<script src="assets/js/theme.js?v=<?php echo (int)$themeJsVersion; ?>"></script>

<script src="assets/js/layout.js"></script>

<script src="assets/js/validation.js"></script>

<script src="assets/js/file-upload.js"></script>



<div class="page-head">

    <div>

        <h1>Settings</h1>

        <p>Manage business identity, session security, theme and outgoing mail from one place.</p>

    </div>

</div>



<!-- SETTINGS SCOPE --------------------------------------------------------- -->

<div class="card form-card">

    <div class="card-header">

        <div>

            <h2>Settings Scope</h2>

            <p>Platform users can manage the platform default or a branch-specific configuration.</p>

        </div>

    </div>



    <div class="card-body">

        <div class="row row-cols-1 row-cols-md-2 g-3">



            <div class="col" id="settingsScopeField">

                <div class="field mb-0">

                    <label for="settingsBranchSelect" class="form-label">Setting scope</label>

                    <select id="settingsBranchSelect" class="form-select">

                        <option value="">Platform Default</option>

                    </select>

                </div>

            </div>



            <div class="col hidden" id="settingsTenantScope">

                <div class="field mb-0">

                    <label class="form-label">Setting scope</label>

                    <div class="muted" id="settingsTenantScopeName">Current Branch</div>

                </div>

            </div>



        </div>

    </div>

</div>



<!-- TABS ------------------------------------------------------------------- -->

<div class="card settings-tab-card">

    <div class="tab-row" role="tablist" aria-label="Settings sections">

        <button class="tab-button active" type="button" role="tab" aria-selected="true" data-settings-tab="general">

            <i data-lucide="building-2"></i><span>General</span>

        </button>



        <button class="tab-button" type="button" role="tab" aria-selected="false" data-settings-tab="security">

            <i data-lucide="shield-check"></i><span>Security</span>

        </button>



        <button class="tab-button" type="button" role="tab" aria-selected="false" data-settings-tab="theme">

            <i data-lucide="palette"></i><span>Theme</span>

        </button>



        <button class="tab-button" type="button" role="tab" aria-selected="false" data-settings-tab="mail">

            <i data-lucide="mail"></i><span>Mail</span>

        </button>

    </div>

</div>



<!-- GENERAL ---------------------------------------------------------------- -->

<section class="settings-panel pt-3" data-settings-panel="general">

<form id="generalSettingsForm" novalidate enctype="multipart/form-data">



<div class="card form-card">



    <div class="card-header">

        <div>

            <h2>General Settings</h2>

            <p id="generalScopeNote">Loading general settings...</p>

        </div>

    </div>



    <div class="card-body p-3 p-lg-4">



        <!-- BUSINESS IDENTITY -->

        <div class="card-section-title">

            <div>

                <strong>Business Identity</strong>

                <small>Common identity used by invoices, PDFs, reports and other modules.</small>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-md-2 g-3">



            <div class="col">

                <div class="field">

                    <label for="businessName" class="form-label">Business Name</label>

                    <input id="businessName" name="business_name" class="form-control" type="text" maxlength="190" required>

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="businessShortName" class="form-label">Short Name</label>

                    <input id="businessShortName" name="business_short_name" class="form-control" type="text" maxlength="100">

                </div>

            </div>



        </div>



        <div class="row g-3 mt-0">

            <div class="col">

                <div class="field">

                    <label for="legalName" class="form-label">Legal Name</label>

                    <input id="legalName" name="legal_name" class="form-control" type="text" maxlength="190">

                </div>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-lg-2 g-3 mt-0">



            <div class="col">

                <div class="field">

                    <label for="companyLogo" class="form-label">Company Logo</label>

                    <input id="companyLogo" name="company_logo" class="form-control" type="file"

                           accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">

                    <input id="removeCompanyLogo" name="remove_logo" type="hidden" value="0">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="digitalSignature" class="form-label">Digital Signature</label>

                    <input id="digitalSignature" name="digital_signature" class="form-control" type="file"

                           accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp">

                    <input id="removeDigitalSignature" name="remove_signature" type="hidden" value="0">

                </div>

            </div>



        </div>



        <!-- TAX -->

        <div class="card-section-title">

            <div>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-md-2 g-3">



            <div class="col">

                <div class="field">

                    <label for="gstNumber" class="form-label">GST Number</label>

                    <input id="gstNumber" name="gst_number" class="form-control" type="text"

                           maxlength="15" data-validation="gst" autocomplete="off">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="panNumber" class="form-label">PAN Number</label>

                    <input id="panNumber" name="pan_number" class="form-control" type="text"

                           maxlength="10" data-validation="pan" autocomplete="off">

                </div>

            </div>



        </div>



        <!-- CONTACT -->

        <div class="card-section-title">

            <div>

                <strong>Contact Information</strong>

                <small>Primary business contact details.</small>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">



            <div class="col">

                <div class="field">

                    <label for="businessEmail" class="form-label">Email</label>

                    <input id="businessEmail" name="business_email" class="form-control" type="email"

                           maxlength="190" data-validation="email">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="businessMobile" class="form-label">Mobile</label>

                    <input id="businessMobile" name="business_mobile" class="form-control" type="text"

                           maxlength="10" inputmode="numeric" data-validation="mobile">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="businessWebsite" class="form-label">Website</label>

                    <input id="businessWebsite" name="website" class="form-control" type="text"

                           maxlength="190" placeholder="https://example.com">

                </div>

            </div>



        </div>



        <!-- ADDRESS -->

        <div class="card-section-title">

            <div>

                <strong>Address</strong>

                <small>Default address used on invoices and reports.</small>

            </div>

        </div>



        <div class="row g-3">

            <div class="col">

                <div class="field">

                    <label for="addressLine1" class="form-label">Address Line 1</label>

                    <input id="addressLine1" name="address_line_1" class="form-control" type="text" maxlength="255">

                </div>

            </div>

        </div>



        <div class="row g-3 mt-0">

            <div class="col">

                <div class="field">

                    <label for="addressLine2" class="form-label">Address Line 2</label>

                    <input id="addressLine2" name="address_line_2" class="form-control" type="text" maxlength="255">

                </div>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3 mt-0">



            <div class="col">

                <div class="field">

                    <label for="businessCity" class="form-label">City</label>

                    <input id="businessCity" name="city" class="form-control" type="text" maxlength="100">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="businessState" class="form-label">State</label>

                    <select id="businessState" name="state" class="form-select">
                        <option value="">Select State / Union Territory</option>
                    </select>

                </div>

            </div>



            <div class="col" id="branchStateCodeField">
                <div class="field">
                    <label for="branchStateCode" class="form-label">GST State Code</label>
                    <input id="branchStateCode" name="branch_state_code" class="form-control"
                           type="text" maxlength="2" readonly placeholder="Select State">
                    <small class="muted" id="branchStateCodeHelp">Saved to Branch Master for CGST/SGST/IGST.</small>
                </div>
            </div>

            <div class="col">

                <div class="field">

                    <label for="businessPincode" class="form-label">Pincode</label>

                    <input id="businessPincode" name="pincode" class="form-control" type="text"

                           maxlength="6" inputmode="numeric" data-validation="pincode">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="businessCountry" class="form-label">Country</label>

                    <input id="businessCountry" name="country" class="form-control" type="text" maxlength="100">

                </div>

            </div>



        </div>



        <!-- APPLICATION DEFAULTS -->

        <div class="card-section-title">

            <div>

                <strong>Application Defaults</strong>

                <small>Shared formatting and financial defaults.</small>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">



            <div class="col">

                <div class="field">

                    <label for="currencyCode" class="form-label">Currency Code</label>

                    <input id="currencyCode" name="currency_code" class="form-control" type="text" maxlength="3">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="currencySymbol" class="form-label">Currency Symbol</label>

                    <input id="currencySymbol" name="currency_symbol" class="form-control" type="text" maxlength="12">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="timezone" class="form-label">Timezone</label>

                    <select id="timezone" name="timezone" class="form-select">

                        <option value="Asia/Kolkata">Asia/Kolkata</option>

                        <option value="UTC">UTC</option>

                        <option value="Asia/Dubai">Asia/Dubai</option>

                        <option value="Asia/Singapore">Asia/Singapore</option>

                        <option value="Europe/London">Europe/London</option>

                        <option value="America/New_York">America/New_York</option>

                    </select>

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="dateFormat" class="form-label">Date Format</label>

                    <select id="dateFormat" name="date_format" class="form-select">

                        <option value="d-m-Y">DD-MM-YYYY</option>

                        <option value="d/m/Y">DD/MM/YYYY</option>

                        <option value="Y-m-d">YYYY-MM-DD</option>

                        <option value="m/d/Y">MM/DD/YYYY</option>

                    </select>

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="financialYearStart" class="form-label">Financial Year Start</label>

                    <input id="financialYearStart" name="financial_year_start" class="form-control"

                           type="text" maxlength="5" placeholder="04-01">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="authorizedSignatory" class="form-label">Authorized Signatory</label>

                    <input id="authorizedSignatory" name="authorized_signatory" class="form-control"

                           type="text" maxlength="150">

                </div>

            </div>



        </div>



        <!-- DOCUMENT DEFAULTS -->

        <div class="card-section-title">

            <div>

                <strong>Document Defaults</strong>

                <small>Optional default content for invoices, quotations and PDFs.</small>

            </div>

        </div>



        <div class="row g-3">



            <div class="col">

                <div class="field">

                    <label for="invoiceFooter" class="form-label">Invoice Footer</label>

                    <textarea id="invoiceFooter" name="invoice_footer" class="form-control"

                              rows="3" maxlength="2000"></textarea>

                </div>

            </div>



        </div>



        <div class="row g-3 mt-0">



            <div class="col">

                <div class="field">

                    <label for="termsConditions" class="form-label">Terms &amp; Conditions</label>

                    <textarea id="termsConditions" name="terms_conditions" class="form-control"

                              rows="4" maxlength="5000"></textarea>

                </div>

            </div>



        </div>



    </div>



    <div class="card-footer">

        <div class="buttons">

            <button class="btn btn-outline-secondary" id="resetGeneralButton" type="button">

                <i data-lucide="rotate-ccw"></i> Reset / Inherit

            </button>



            <button class="btn btn-primary" id="saveGeneralButton" type="submit">

                <i data-lucide="save"></i> Save General Settings

            </button>

        </div>

    </div>



</div>



</form>

</section>



<!-- SECURITY --------------------------------------------------------------- -->

<section class="settings-panel pt-3" data-settings-panel="security" hidden>

<form id="securitySettingsForm" novalidate>



<div class="card form-card">



    <div class="card-header">

        <div>

            <h2>Session Security</h2>

            <p id="securityScopeNote">Loading security settings...</p>

        </div>

    </div>



    <div class="card-body p-3 p-lg-4">



        <div class="card-section-title">

            <div>

                <strong>Absolute Login Expiry</strong>

                <small>Maximum lifetime of one login. User activity never extends this limit.</small>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-md-2 g-3">



            <div class="col">

                <div class="field">

                    <label for="expiryValue" class="form-label">Absolute login expiry</label>

                    <input id="expiryValue" class="form-control" type="text" inputmode="numeric" data-validation="number" min="1" required>

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="expiryUnit" class="form-label">Unit</label>

                    <select id="expiryUnit" class="form-select">

                        <option value="1">Minutes</option>

                        <option value="60">Hours</option>

                        <option value="1440">Days</option>

                    </select>

                </div>

            </div>



        </div>



        <p class="muted mt-2 mb-0">Allowed range: 5 minutes to 30 days. Default from .env is 24 hours.</p>



        <div class="card-section-title">

            <div>

                <strong>Idle Expiry</strong>

                <small>Automatically logs out when the user performs no real action for this period.</small>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-md-2 g-3">



            <div class="col">

                <div class="field">

                    <label for="idleValue" class="form-label">Idle expiry</label>

                    <input id="idleValue" class="form-control" type="text" inputmode="numeric" data-validation="number" min="1" required>

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="idleUnit" class="form-label">Unit</label>

                    <select id="idleUnit" class="form-select">

                        <option value="1">Minutes</option>

                        <option value="60">Hours</option>

                        <option value="1440">Days</option>

                    </select>

                </div>

            </div>



        </div>



        <p class="muted mt-2 mb-0">Allowed range: 5 minutes to 7 days. Background layout requests must not renew real user activity.</p>



    </div>



    <div class="card-footer">

        <div class="buttons">

            <button class="btn btn-outline-secondary" id="resetSecurityButton" type="button">

                <i data-lucide="rotate-ccw"></i> Reset / Inherit

            </button>



            <button class="btn btn-primary" id="saveSecurityButton" type="submit">

                <i data-lucide="save"></i> Save Security Settings

            </button>

        </div>

    </div>



</div>



</form>

</section>



<!-- THEME ------------------------------------------------------------------ -->

<section class="settings-panel pt-3" data-settings-panel="theme" hidden>



<div class="card form-card">



    <div class="card-header">

        <div>

            <h2>Theme</h2>

            <p>Choose one primary color. The complete ERP brand color updates automatically.</p>

        </div>

    </div>



    <div class="card-body p-3 p-lg-4">



        <div class="theme-scope-note mb-3" id="themeScopeNote">

            Loading theme settings...

        </div>



        <div class="row row-cols-1 row-cols-lg-2 g-3 align-items-stretch">



            <div class="col">

                <div class="field h-100">

                    <label for="themeColorPicker" class="form-label">Primary Theme Color</label>



                    <div class="theme-single-color-control">

                        <input

                            id="themeColorPicker"

                            class="theme-single-color-picker"

                            type="color"

                            value="#2563EB"

                            aria-label="Choose primary theme color"

                        >



                        <input

                            id="themeColorText"

                            class="form-control"

                            type="text"

                            maxlength="7"

                            value="#2563EB"

                            autocomplete="off"

                            spellcheck="false"

                            placeholder="#2563EB"

                        >

                    </div>



                    <small class="muted">

                        This one color controls sidebar accents, buttons, links, focus states,

                        active tabs, KPI accents, pagination, charts and other brand UI.

                    </small>

                </div>

            </div>



            <div class="col">

                <div class="theme-single-preview h-100">

                    <div class="theme-single-preview-swatch" id="themeColorPreview"></div>



                    <div>

                        <strong>Live Preview</strong>

                        <p>

                            Success, warning and danger colors remain fixed so status meanings stay clear.

                        </p>



                        <div class="buttons mt-3">

                            <span class="btn btn-primary">Primary Button</span>

                            <span class="badge primary">Active</span>

                        </div>

                    </div>

                </div>

            </div>



        </div>



    </div>



    <div class="card-footer">

        <div class="buttons">



            <button class="btn btn-outline-secondary" id="resetThemeButton" type="button">

                <i data-lucide="rotate-ccw"></i>

                Reset / Inherit

            </button>



            <button class="btn btn-primary" id="saveThemeButton" type="button">

                <i data-lucide="save"></i>

                Save Theme

            </button>



        </div>

    </div>



</div>



</section>



<!-- MAIL ------------------------------------------------------------------- -->

<section class="settings-panel pt-3" data-settings-panel="mail" hidden>

<form id="mailSettingsForm" novalidate>



<div class="card form-card">



    <div class="card-header">

        <div>

            <h2>SMTP Settings</h2>

            <p id="mailScopeNote">Loading mail settings...</p>

        </div>

    </div>



    <div class="card-body p-3 p-lg-4">



        <div id="mailInheritNotice" class="muted hidden">

            This branch is using the Platform Default SMTP configuration.

            Saving creates a branch-specific override.

        </div>



        <!-- SMTP SERVER -->

        <div class="card-section-title">

            <div>

                <strong>SMTP Server</strong>

                <small>Outgoing mail server connection and authentication.</small>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3">



            <div class="col">

                <div class="field">

                    <label for="smtpHost" class="form-label">SMTP Host</label>

                    <input id="smtpHost" class="form-control" type="text"

                           maxlength="190" placeholder="smtp.example.com" required>

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="smtpPort" class="form-label">SMTP Port</label>

                    <input id="smtpPort" class="form-control" type="text" inputmode="numeric" data-validation="number"

                           min="1" max="65535" value="587" required>

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="smtpEncryption" class="form-label">Encryption</label>

                    <select id="smtpEncryption" class="form-select">

                        <option value="tls">TLS / STARTTLS</option>

                        <option value="ssl">SSL / SMTPS</option>

                        <option value="none">None</option>

                    </select>

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="timeoutSeconds" class="form-label">Connection Timeout</label>

                    <input id="timeoutSeconds" class="form-control" type="text" inputmode="numeric" data-validation="number"

                           min="5" max="120" value="20">

                </div>

            </div>



        </div>



        <div class="field mt-3">

            <label class="switch" for="smtpAuth">

                <input id="smtpAuth" type="checkbox" checked>

                <span class="switch-track"></span>

                <span>Use SMTP authentication</span>

            </label>

        </div>



        <div class="row row-cols-1 row-cols-md-2 g-3 mt-0" id="mailAuthFields">



            <div class="col">

                <div class="field">

                    <label for="smtpUsername" class="form-label">SMTP Username</label>

                    <input id="smtpUsername" class="form-control" type="text"

                           maxlength="190" autocomplete="off" placeholder="mail@example.com">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="smtpPassword" class="form-label">SMTP Password</label>



                    <div class="password-wrap">

                        <input id="smtpPassword" class="form-control" type="password"

                               autocomplete="new-password"

                               placeholder="Leave blank to keep current password">



                        <button class="password-toggle" type="button"

                                data-password-toggle="smtpPassword"

                                aria-label="Show password"></button>

                    </div>



                    <small id="smtpPasswordHelp" class="muted">

                        Required for the first authenticated SMTP configuration.

                    </small>

                </div>

            </div>



        </div>



        <!-- SENDER -->

        <div class="card-section-title">

            <div>

                <strong>Sender Identity</strong>

                <small>These values appear on emails sent by the application.</small>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-md-2 row-cols-xl-4 g-3">



            <div class="col">

                <div class="field">

                    <label for="fromName" class="form-label">From Name</label>

                    <input id="fromName" class="form-control" type="text" maxlength="150" required>

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="fromEmail" class="form-label">From Email</label>

                    <input id="fromEmail" class="form-control" type="email" maxlength="190" required>

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="replyName" class="form-label">Reply-To Name</label>

                    <input id="replyName" class="form-control" type="text" maxlength="150">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label for="replyEmail" class="form-label">Reply-To Email</label>

                    <input id="replyEmail" class="form-control" type="email" maxlength="190">

                </div>

            </div>



        </div>



        <!-- TEST EMAIL -->

        <div class="card-section-title">

            <div>

                <strong>Test Email</strong>

                <small>Uses the values currently entered above. You can test before saving.</small>

            </div>

        </div>



        <div class="row row-cols-1 row-cols-md-2 g-3 align-items-end">



            <div class="col">

                <div class="field">

                    <label for="testEmail" class="form-label">Send test to</label>

                    <input id="testEmail" class="form-control" type="email"

                           maxlength="190" placeholder="you@example.com">

                </div>

            </div>



            <div class="col">

                <div class="field">

                    <label class="form-label">&nbsp;</label>

                    <button class="btn btn-outline-secondary" id="testMailButton" type="button">

                        <i data-lucide="send"></i> Send Test Email

                    </button>

                </div>

            </div>



        </div>



        <p id="mailerStatus" class="muted mt-2 mb-0"></p>



    </div>



    <div class="card-footer">

        <div class="buttons">

            <button class="btn btn-outline-secondary" id="resetMailButton" type="button">

                <i data-lucide="rotate-ccw"></i> Reset / Inherit

            </button>



            <button class="btn btn-primary" id="saveMailButton" type="submit">

                <i data-lucide="save"></i> Save Mail Settings

            </button>

        </div>

    </div>



</div>



</form>

</section>



<script>

(function (window, document) {

    "use strict";



    var bootstrapData = null;

    var activeTab = "general";

    var loaded = { general: false, security: false, theme: false, mail: false };



    var branchSelect = document.getElementById("settingsBranchSelect");

    var scopeField = document.getElementById("settingsScopeField");

    var tenantScope = document.getElementById("settingsTenantScope");

    var tenantScopeName = document.getElementById("settingsTenantScopeName");



    function refreshIcons() {

        if (window.lucide && window.lucide.createIcons) window.lucide.createIcons();

    }



    function userIsPlatform() {

        return bootstrapData && bootstrapData.user && Number(bootstrapData.user.role_type) === 2;

    }



    function currentBranchId() {

        if (!bootstrapData || !bootstrapData.user) return null;

        if (userIsPlatform()) return branchSelect.value ? Number(branchSelect.value) : null;

        return bootstrapData.user.branch_id ? Number(bootstrapData.user.branch_id) : null;

    }



    function sectionUrl(section) {

        var url = "api/settings.php?section=" + encodeURIComponent(section);

        var branchId = currentBranchId();

        if (userIsPlatform() && branchId) url += "&branch_id=" + encodeURIComponent(branchId);

        return url;

    }



    function addScope(body) {

        if (userIsPlatform()) body.branch_id = currentBranchId();

        return body;

    }



    function scopeText(data, platformText, branchText) {

        if (!data) return "";

        if (data.branch_id === null || data.branch_id === undefined) return platformText || "Platform Default";

        var name = [data.company_name, data.branch_name].filter(Boolean).join(" · ") || "Current Branch";

        return name + (branchText ? " · " + branchText : "");

    }



    function setFormControls(form, enabled, exceptions) {

        exceptions = exceptions || [];

        Array.prototype.forEach.call(form.querySelectorAll("input,select,textarea,button"), function (control) {

            if (exceptions.indexOf(control) !== -1) return;

            control.disabled = !enabled;

        });

    }



    function invalidateAll() {

        loaded.general = false;

        loaded.security = false;

        loaded.theme = false;

        loaded.mail = false;

    }



    function showTab(name) {

        activeTab = name;

        document.querySelectorAll("[data-settings-tab]").forEach(function (button) {

            var active = button.getAttribute("data-settings-tab") === name;

            button.classList.toggle("active", active);

            button.setAttribute("aria-selected", active ? "true" : "false");

        });

        document.querySelectorAll("[data-settings-panel]").forEach(function (panel) {

            panel.hidden = panel.getAttribute("data-settings-panel") !== name;

        });

        if (!loaded[name]) loadSection(name);

        refreshIcons();

    }



    async function loadSection(name) {

        if (!bootstrapData) return;

        if (name === "general") return loadGeneral();

        if (name === "security") return loadSecurity();

        if (name === "theme") return loadTheme();

        if (name === "mail") return loadMail();

    }



    document.querySelectorAll("[data-settings-tab]").forEach(function (button) {

        button.addEventListener("click", function () {

            showTab(button.getAttribute("data-settings-tab"));

        });

    });



    branchSelect.addEventListener("change", function () {

        invalidateAll();

        showTab(activeTab);

    });



    /* GENERAL -------------------------------------------------------------- */



    var generalForm = document.getElementById("generalSettingsForm");

    var generalFields = {

        business_name: document.getElementById("businessName"),

        business_short_name: document.getElementById("businessShortName"),

        legal_name: document.getElementById("legalName"),

        gst_number: document.getElementById("gstNumber"),

        pan_number: document.getElementById("panNumber"),

        business_email: document.getElementById("businessEmail"),

        business_mobile: document.getElementById("businessMobile"),

        website: document.getElementById("businessWebsite"),

        address_line_1: document.getElementById("addressLine1"),

        address_line_2: document.getElementById("addressLine2"),

        city: document.getElementById("businessCity"),

        state: document.getElementById("businessState"),

        pincode: document.getElementById("businessPincode"),

        country: document.getElementById("businessCountry"),

        currency_code: document.getElementById("currencyCode"),

        currency_symbol: document.getElementById("currencySymbol"),

        timezone: document.getElementById("timezone"),

        date_format: document.getElementById("dateFormat"),

        financial_year_start: document.getElementById("financialYearStart"),

        invoice_footer: document.getElementById("invoiceFooter"),

        terms_conditions: document.getElementById("termsConditions"),

        authorized_signatory: document.getElementById("authorizedSignatory")

    };

    // Keep state names and GST codes identical to server-side validation.
    var gstStateCodes = {"Jammu and Kashmir": "01", "Himachal Pradesh": "02", "Punjab": "03", "Chandigarh": "04", "Uttarakhand": "05", "Haryana": "06", "Delhi": "07", "Rajasthan": "08", "Uttar Pradesh": "09", "Bihar": "10", "Sikkim": "11", "Arunachal Pradesh": "12", "Nagaland": "13", "Manipur": "14", "Mizoram": "15", "Tripura": "16", "Meghalaya": "17", "Assam": "18", "West Bengal": "19", "Jharkhand": "20", "Odisha": "21", "Chhattisgarh": "22", "Madhya Pradesh": "23", "Gujarat": "24", "Dadra and Nagar Haveli and Daman and Diu": "26", "Maharashtra": "27", "Karnataka": "29", "Goa": "30", "Lakshadweep": "31", "Kerala": "32", "Tamil Nadu": "33", "Puducherry": "34", "Andaman and Nicobar Islands": "35", "Telangana": "36", "Andhra Pradesh": "37", "Ladakh": "38"};
    var businessStateSelect = document.getElementById("businessState");
    var branchStateCodeField = document.getElementById("branchStateCodeField");
    var branchStateCode = document.getElementById("branchStateCode");
    var branchStateCodeHelp = document.getElementById("branchStateCodeHelp");

    Object.keys(gstStateCodes).forEach(function (stateName) {
        var option = document.createElement("option");
        option.value = stateName;
        option.textContent = stateName + " (" + gstStateCodes[stateName] + ")";
        businessStateSelect.appendChild(option);
    });

    function syncStateCode() {
        branchStateCode.value = gstStateCodes[businessStateSelect.value] || "";
    }
    businessStateSelect.addEventListener("change", syncStateCode);

    var removeLogo = document.getElementById("removeCompanyLogo");

    var removeSignature = document.getElementById("removeDigitalSignature");



    /* Images are handled globally by assets/js/file-upload.js using the common AppModal. */

    var companyLogoUploader = FileUpload.init("#companyLogo", {

        multiple: false,

        minFiles: 0,

        maxFiles: 1,

        minSizeMB: 0,

        maxSizeMB: 10,

        maxImageSizeMB: 10,

        allowedTypes: ["jpg", "jpeg", "png", "webp"],

        prompt: "Drag and drop company logo here",

        chooseText: "or click to choose",

        clearText: "Clear",

        removeInput: "#removeCompanyLogo"

    });

    var digitalSignatureUploader = FileUpload.init("#digitalSignature", {

        multiple: false,

        minFiles: 0,

        maxFiles: 1,

        minSizeMB: 0,

        maxSizeMB: 10,

        maxImageSizeMB: 10,

        allowedTypes: ["jpg", "jpeg", "png", "webp"],

        prompt: "Drag and drop digital signature here",

        chooseText: "or click to choose",

        clearText: "Clear",

        removeInput: "#removeDigitalSignature"

    });



    var saveGeneralButton = document.getElementById("saveGeneralButton");

    var resetGeneralButton = document.getElementById("resetGeneralButton");

    var generalScopeNote = document.getElementById("generalScopeNote");



    function applyGeneral(data) {

        var values = data.values || {};



        /* Keep the Timezone field reusable even when the database contains a

           valid timezone that is not one of the common quick options above. */

        var timezoneValue = values.timezone || "Asia/Kolkata";

        var timezoneExists = Array.prototype.some.call(generalFields.timezone.options, function (option) {

            return String(option.value) === String(timezoneValue);

        });

        if (!timezoneExists) {

            var timezoneOption = document.createElement("option");

            timezoneOption.value = timezoneValue;

            timezoneOption.textContent = timezoneValue;

            generalFields.timezone.appendChild(timezoneOption);

        }



        Object.keys(generalFields).forEach(function (key) {

            generalFields[key].value = values[key] === undefined || values[key] === null ? "" : String(values[key]);

        });

        // State Code is a branch-master value, never a platform default setting.
        var rawState = String(values.state || "");
        if (rawState && !gstStateCodes[rawState] && !Array.prototype.some.call(
            businessStateSelect.options, function (option) { return option.value === rawState; }
        )) {
            // Show old arbitrary text without treating it as a valid GST State.
            var priorOption = document.createElement("option");
            priorOption.value = rawState;
            priorOption.textContent = rawState + " (legacy value - select valid State)";
            businessStateSelect.appendChild(priorOption);
        }
        generalFields.state.value = rawState;
        syncStateCode();
        var branchScope = data.branch_id !== null && data.branch_id !== undefined;
        branchStateCodeField.hidden = !branchScope;
        if (branchScope) {
            // If no stored State has been chosen, show the real Branch Master code
            // but require an explicit State choice before saving changes.
            if (!generalFields.state.value) branchStateCode.value = String(data.branch_state_code || "");
            branchStateCodeHelp.textContent = "Branch Master GST code (used to calculate CGST/SGST/IGST).";
        }




        companyLogoUploader.setCurrentFile(

            data.logo_url ? { url: data.logo_url, name: "Company Logo" } : null

        );

        digitalSignatureUploader.setCurrentFile(

            data.signature_url ? { url: data.signature_url, name: "Digital Signature" } : null

        );



        generalScopeNote.textContent = data.branch_id === null

            ? "Platform Default general configuration."

            : (data.has_scope_override

                ? scopeText(data, "", "Branch overrides are active.")

                : scopeText(data, "", "Inheriting Platform Default values."));



        var canManage = Boolean(data.can_manage);

        setFormControls(generalForm, canManage);

        saveGeneralButton.hidden = !canManage;

        resetGeneralButton.hidden = !canManage;

        refreshIcons();

    }



    async function loadGeneral() {

        try {

            var result = await App.api(sectionUrl("general"));

            applyGeneral(result.data || {});

            loaded.general = true;

        } catch (error) {

            App.showError(error, "Unable to load general settings.");

        }

    }





    generalForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        if (window.Validation) {

            Validation.clearForm(generalForm);

            if (!Validation.validateForm(generalForm)) return;

        } else if (!generalForm.checkValidity()) {

            generalForm.reportValidity();

            return;

        }



        var formData = new FormData(generalForm);

        formData.set("section", "general");

        if (userIsPlatform()) formData.set("branch_id", currentBranchId() || "");

        formData.set("remove_logo", removeLogo.value === "1" ? "1" : "0");

        formData.set("remove_signature", removeSignature.value === "1" ? "1" : "0");



        saveGeneralButton.disabled = true;

        try {

            var result = await App.api("api/settings.php", { method: "POST", body: formData });

            showToast(result.message || "General settings saved.", { type: "success", duration: 3 });

            loaded.general = false;

            await loadGeneral();

        } catch (error) {

            App.showError(error, "Unable to save general settings.");

        } finally {

            saveGeneralButton.disabled = false;

        }

    });



    resetGeneralButton.addEventListener("click", async function () {

        if (!window.confirm("Reset the General settings for this scope?")) return;

        resetGeneralButton.disabled = true;

        try {

            var result = await App.api("api/settings.php", {

                method: "POST",

                body: addScope({ section: "general", action: "reset" })

            });

            showToast(result.message || "General settings reset.", { type: "success", duration: 3 });

            loaded.general = false;

            await loadGeneral();

        } catch (error) {

            App.showError(error, "Unable to reset general settings.");

        } finally {

            resetGeneralButton.disabled = false;

        }

    });



    /* SECURITY ------------------------------------------------------------- */



    var securityForm = document.getElementById("securitySettingsForm");

    var expiryValue = document.getElementById("expiryValue");

    var expiryUnit = document.getElementById("expiryUnit");

    var idleValue = document.getElementById("idleValue");

    var idleUnit = document.getElementById("idleUnit");

    var saveSecurityButton = document.getElementById("saveSecurityButton");

    var resetSecurityButton = document.getElementById("resetSecurityButton");

    var securityScopeNote = document.getElementById("securityScopeNote");



    function displayMinutes(minutes, value, unit) {

        minutes = Number(minutes || 0);

        if (minutes % 1440 === 0) {

            unit.value = "1440";

            value.value = minutes / 1440;

        } else if (minutes % 60 === 0) {

            unit.value = "60";

            value.value = minutes / 60;

        } else {

            unit.value = "1";

            value.value = minutes;

        }

    }



    function applySecurity(data) {

        displayMinutes(data.absolute_login_expiry_minutes || data.token_expiry_minutes, expiryValue, expiryUnit);

        displayMinutes(data.idle_expiry_minutes || data.idle_timeout_minutes, idleValue, idleUnit);

        securityScopeNote.textContent = data.branch_id === null

            ? "Platform Default security configuration."

            : (data.has_scope_override

                ? scopeText(data, "", "Branch security override is active.")

                : scopeText(data, "", "Inheriting Platform Default security."));

        var canManage = Boolean(data.can_manage);

        setFormControls(securityForm, canManage);

        saveSecurityButton.hidden = !canManage;

        resetSecurityButton.hidden = !canManage;

        refreshIcons();

    }



    async function loadSecurity() {

        try {

            var result = await App.api(sectionUrl("security"));

            applySecurity(result.data || {});

            loaded.security = true;

        } catch (error) {

            App.showError(error, "Unable to load security settings.");

        }

    }



    securityForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        var tokenMinutes = Math.round(Number(expiryValue.value) * Number(expiryUnit.value));

        var idleMinutes = Math.round(Number(idleValue.value) * Number(idleUnit.value));



        if (!Number.isFinite(tokenMinutes) || tokenMinutes < 5 || tokenMinutes > 43200) {

            showToast("Absolute login expiry must be between 5 minutes and 30 days.", { type: "warning", duration: 4 });

            return;

        }

        if (!Number.isFinite(idleMinutes) || idleMinutes < 5 || idleMinutes > 10080) {

            showToast("Idle expiry must be between 5 minutes and 7 days.", { type: "warning", duration: 4 });

            return;

        }

        if (idleMinutes > tokenMinutes) {

            showToast("Idle expiry cannot be greater than the absolute login expiry.", { type: "warning", duration: 4 });

            return;

        }



        saveSecurityButton.disabled = true;

        try {

            var result = await App.api("api/settings.php", {

                method: "PUT",

                body: addScope({

                    section: "security",

                    absolute_login_expiry_minutes: tokenMinutes,

                    idle_expiry_minutes: idleMinutes

                })

            });

            showToast(result.message || "Security settings saved.", { type: "success", duration: 3 });

            loaded.security = false;

            await loadSecurity();

        } catch (error) {

            App.showError(error, "Unable to save security settings.");

        } finally {

            saveSecurityButton.disabled = false;

        }

    });



    resetSecurityButton.addEventListener("click", async function () {

        if (!window.confirm("Reset the Security settings for this scope?")) return;

        resetSecurityButton.disabled = true;

        try {

            var result = await App.api("api/settings.php", {

                method: "POST",

                body: addScope({ section: "security", action: "reset" })

            });

            showToast(result.message || "Security settings reset.", { type: "success", duration: 3 });

            loaded.security = false;

            await loadSecurity();

        } catch (error) {

            App.showError(error, "Unable to reset security settings.");

        } finally {

            resetSecurityButton.disabled = false;

        }

    });



    /* THEME ---------------------------------------------------------------- */



    var themeScopeNote = document.getElementById("themeScopeNote");

    var themeColorPicker = document.getElementById("themeColorPicker");

    var themeColorText = document.getElementById("themeColorText");

    var themeColorPreview = document.getElementById("themeColorPreview");

    var saveThemeButton = document.getElementById("saveThemeButton");

    var resetThemeButton = document.getElementById("resetThemeButton");



    var currentThemeData = null;

    var currentThemeColor = "#2563eb";



    function validThemeHex(value) {

        return /^#[0-9a-fA-F]{6}$/.test(

            String(value || "").trim()

        );

    }



    function normalizeThemeHex(value) {

        value = String(value || "").trim();



        return validThemeHex(value)

            ? value.toLowerCase()

            : null;

    }



    function effectiveThemeColor(data) {

        data = data || {};



        return normalizeThemeHex(

            data.theme_color ||

            (data.values && data.values.theme_color) ||

            (data.css_variables && data.css_variables["--primary"])

        ) || "#2563eb";

    }



    function previewThemeColor(color) {

        color = normalizeThemeHex(color);



        if (!color) return false;



        currentThemeColor = color;



        themeColorPicker.value = color;

        themeColorText.value = color.toUpperCase();



        if (themeColorPreview) {

            themeColorPreview.style.background = color;

        }



        if (

            window.Theme &&

            typeof Theme.setThemeColor === "function"

        ) {

            Theme.setThemeColor(color);

        } else {

            document.documentElement.style.setProperty(

                "--primary",

                color

            );



            var metaThemeColor = document.querySelector(

                'meta[name="theme-color"]'

            );



            if (metaThemeColor) {

                metaThemeColor.setAttribute(

                    "content",

                    color

                );

            }

        }



        return true;

    }



    function applyTheme(data) {

        currentThemeData = data || {};



        var color = effectiveThemeColor(currentThemeData);

        previewThemeColor(color);



        if (

            window.Theme &&

            typeof Theme.applyPayload === "function"

        ) {

            Theme.applyPayload(currentThemeData, true);

        }



        if (currentThemeData.branch_id === null) {

            themeScopeNote.textContent =

                "Platform Default · " +

                color.toUpperCase();

        } else if (currentThemeData.source === "branch") {

            themeScopeNote.textContent =

                scopeText(

                    currentThemeData,

                    "",

                    color.toUpperCase() + " (branch override)."

                );

        } else {

            themeScopeNote.textContent =

                scopeText(

                    currentThemeData,

                    "",

                    "Inheriting " +

                    color.toUpperCase() +

                    " from platform."

                );

        }



        saveThemeButton.hidden =

            currentThemeData.can_update === false;



        resetThemeButton.hidden =

            currentThemeData.can_update === false;



        themeColorPicker.disabled =

            currentThemeData.can_update === false;



        themeColorText.disabled =

            currentThemeData.can_update === false;



        refreshIcons();

    }



    async function loadTheme() {

        themeScopeNote.textContent =

            "Loading theme settings...";



        try {

            var result = await App.api(

                sectionUrl("theme")

            );



            applyTheme(result.data || {});

            loaded.theme = true;

        } catch (error) {

            themeScopeNote.textContent =

                "Unable to load theme settings.";



            App.showError(

                error,

                "Unable to load theme settings."

            );

        }

    }



    themeColorPicker.addEventListener(

        "input",

        function () {

            previewThemeColor(

                themeColorPicker.value

            );

        }

    );



    themeColorText.addEventListener(

        "input",

        function () {

            var value = themeColorText.value.trim();



            if (validThemeHex(value)) {

                previewThemeColor(value);

            }

        }

    );



    themeColorText.addEventListener(

        "blur",

        function () {

            if (validThemeHex(themeColorText.value.trim())) {

                return;

            }



            themeColorText.value =

                currentThemeColor.toUpperCase();



            showToast(

                "Enter a valid HEX color such as #2563EB.",

                {

                    type: "warning",

                    duration: 3

                }

            );

        }

    );



    saveThemeButton.addEventListener(

        "click",

        async function () {

            var color = normalizeThemeHex(

                themeColorText.value

            );



            if (!color) {

                showToast(

                    "Enter a valid HEX color such as #2563EB.",

                    {

                        type: "warning",

                        duration: 3

                    }

                );

                return;

            }



            saveThemeButton.disabled = true;



            try {

                var result = await App.api(

                    "api/settings.php",

                    {

                        method: "PUT",

                        body: addScope({

                            section: "theme",

                            theme_color: color

                        })

                    }

                );



                applyTheme(result.data || {});

                loaded.theme = true;



                if (

                    window.Theme &&

                    typeof Theme.currentBranchId === "function" &&

                    typeof Theme.cacheTheme === "function" &&

                    String((result.data || {}).branch_id || "") ===

                    String(Theme.currentBranchId() || "")

                ) {

                    Theme.cacheTheme(

                        result.data.branch_id,

                        result.data

                    );

                }



                showToast(

                    result.message ||

                    "Theme color saved successfully.",

                    {

                        type: "success",

                        duration: 3

                    }

                );

            } catch (error) {

                App.showError(

                    error,

                    "Unable to save theme color."

                );

            } finally {

                saveThemeButton.disabled = false;

            }

        }

    );



    resetThemeButton.addEventListener(

        "click",

        async function () {

            if (

                !window.confirm(

                    "Reset the Theme Color for this scope?"

                )

            ) {

                return;

            }



            resetThemeButton.disabled = true;



            try {

                var result = await App.api(

                    "api/settings.php",

                    {

                        method: "PUT",

                        body: addScope({

                            section: "theme",

                            reset: true,

                            action: "reset"

                        })

                    }

                );



                applyTheme(result.data || {});

                loaded.theme = true;



                if (

                    window.Theme &&

                    typeof Theme.currentBranchId === "function" &&

                    typeof Theme.cacheTheme === "function" &&

                    String((result.data || {}).branch_id || "") ===

                    String(Theme.currentBranchId() || "")

                ) {

                    Theme.cacheTheme(

                        result.data.branch_id,

                        result.data

                    );

                }



                showToast(

                    result.message ||

                    "Theme color reset successfully.",

                    {

                        type: "success",

                        duration: 3

                    }

                );

            } catch (error) {

                App.showError(

                    error,

                    "Unable to reset theme color."

                );

            } finally {

                resetThemeButton.disabled = false;

            }

        }

    );



    /* MAIL ----------------------------------------------------------------- */



    var mailForm = document.getElementById("mailSettingsForm");

    var mailScopeNote = document.getElementById("mailScopeNote");

    var mailInheritNotice = document.getElementById("mailInheritNotice");

    var smtpHost = document.getElementById("smtpHost");

    var smtpPort = document.getElementById("smtpPort");

    var smtpEncryption = document.getElementById("smtpEncryption");

    var smtpAuth = document.getElementById("smtpAuth");

    var mailAuthFields = document.getElementById("mailAuthFields");

    var smtpUsername = document.getElementById("smtpUsername");

    var smtpPassword = document.getElementById("smtpPassword");

    var smtpPasswordHelp = document.getElementById("smtpPasswordHelp");

    var fromName = document.getElementById("fromName");

    var fromEmail = document.getElementById("fromEmail");

    var replyName = document.getElementById("replyName");

    var replyEmail = document.getElementById("replyEmail");

    var timeoutSeconds = document.getElementById("timeoutSeconds");

    var testEmail = document.getElementById("testEmail");

    var testMailButton = document.getElementById("testMailButton");

    var saveMailButton = document.getElementById("saveMailButton");

    var resetMailButton = document.getElementById("resetMailButton");

    var mailerStatus = document.getElementById("mailerStatus");

    var mailCanManage = false;



    function toggleMailAuth() {

        mailAuthFields.classList.toggle("hidden", !smtpAuth.checked);

        smtpUsername.required = smtpAuth.checked;

    }



    function mailPayload(action) {

        var body = {

            section: "mail",

            smtp_host: smtpHost.value.trim(),

            smtp_port: Number(smtpPort.value),

            smtp_encryption: smtpEncryption.value,

            smtp_auth: smtpAuth.checked ? 1 : 0,

            smtp_username: smtpUsername.value.trim(),

            smtp_password: smtpPassword.value,

            from_email: fromEmail.value.trim(),

            from_name: fromName.value.trim(),

            reply_to_email: replyEmail.value.trim(),

            reply_to_name: replyName.value.trim(),

            timeout_seconds: Number(timeoutSeconds.value || 20),

            status: 1

        };

        if (action) body.action = action;

        return addScope(body);

    }



    function applyMail(data) {

        var settings = data.settings || {};

        mailCanManage = Boolean(data.can_manage);

        smtpHost.value = settings.smtp_host || "";

        smtpPort.value = settings.smtp_port || 587;

        smtpEncryption.value = settings.smtp_encryption || "tls";

        smtpAuth.checked = settings.smtp_auth === undefined ? true : Number(settings.smtp_auth) === 1;

        smtpUsername.value = settings.smtp_username || "";

        smtpPassword.value = "";

        fromName.value = settings.from_name || "";

        fromEmail.value = settings.from_email || "";

        replyName.value = settings.reply_to_name || "";

        replyEmail.value = settings.reply_to_email || "";

        timeoutSeconds.value = settings.timeout_seconds || 20;

        smtpPasswordHelp.textContent = settings.smtp_password_configured

            ? "Password is configured. Leave blank to keep it unchanged."

            : "Required for the first authenticated SMTP configuration.";

        toggleMailAuth();



        mailInheritNotice.classList.toggle("hidden", !data.is_inherited);

        mailScopeNote.textContent = data.branch_id === null

            ? "Platform Default SMTP configuration."

            : (data.has_scope_override

                ? scopeText(data, "", "Branch SMTP override is active.")

                : scopeText(data, "", "Inheriting Platform Default SMTP."));



        saveMailButton.hidden = !mailCanManage;

        testMailButton.hidden = !mailCanManage;

        resetMailButton.hidden = !mailCanManage;

        setFormControls(mailForm, mailCanManage, [testEmail]);

        testEmail.disabled = false;

        mailerStatus.textContent = data.phpmailer_installed

            ? "PHPMailer is installed and available."

            : "PHPMailer is not installed yet. Run composer install before sending email.";

        refreshIcons();

    }



    async function loadMail() {

        try {

            var result = await App.api(sectionUrl("mail"));

            applyMail(result.data || {});

            loaded.mail = true;

        } catch (error) {

            App.showError(error, "Unable to load mail settings.");

        }

    }



    smtpAuth.addEventListener("change", toggleMailAuth);



    mailForm.addEventListener("submit", async function (event) {

        event.preventDefault();

        if (!mailCanManage) return;

        if (window.Validation && !window.Validation.checkNumbers(mailForm)) return;

        if (!mailForm.checkValidity()) {

            mailForm.reportValidity();

            return;

        }

        saveMailButton.disabled = true;

        try {

            var result = await App.api("api/settings.php", { method: "PUT", body: mailPayload() });

            showToast(result.message || "Mail settings saved.", { type: "success", duration: 3 });

            smtpPassword.value = "";

            loaded.mail = false;

            await loadMail();

        } catch (error) {

            App.showError(error, "Unable to save mail settings.");

        } finally {

            saveMailButton.disabled = false;

        }

    });



    testMailButton.addEventListener("click", async function () {

        if (!mailCanManage) return;

        if (!testEmail.value.trim()) {

            showToast("Enter the test recipient email address.", { type: "warning", duration: 3 });

            testEmail.focus();

            return;

        }

        testMailButton.disabled = true;

        try {

            var body = mailPayload("test");

            body.test_email = testEmail.value.trim();

            var result = await App.api("api/settings.php", { method: "POST", body: body });

            showToast(result.message || "Test email sent successfully.", { type: "success", duration: 4 });

        } catch (error) {

            App.showError(error, "Unable to send test email.");

        } finally {

            testMailButton.disabled = false;

        }

    });



    resetMailButton.addEventListener("click", async function () {

        if (!mailCanManage) return;

        if (!window.confirm("Reset the Mail settings for this scope?")) return;

        resetMailButton.disabled = true;

        try {

            var result = await App.api("api/settings.php", {

                method: "POST",

                body: addScope({ section: "mail", action: "reset" })

            });

            showToast(result.message || "Mail settings reset.", { type: "success", duration: 3 });

            loaded.mail = false;

            await loadMail();

        } catch (error) {

            App.showError(error, "Unable to reset mail settings.");

        } finally {

            resetMailButton.disabled = false;

        }

    });



    /* BOOTSTRAP ------------------------------------------------------------ */



    async function init() {

        try {

            var result = await App.api("api/settings.php?section=bootstrap");

            bootstrapData = result.data || {};



            if (userIsPlatform()) {

                branchSelect.innerHTML = '<option value="">Platform Default</option>';

                (bootstrapData.branches || []).forEach(function (item) {

                    var option = document.createElement("option");

                    option.value = item.id;

                    option.textContent = item.company_name + " — " + item.branch_name;

                    branchSelect.appendChild(option);

                });

                scopeField.classList.remove("hidden");

                tenantScope.classList.add("hidden");

            } else {

                scopeField.classList.add("hidden");

                tenantScope.classList.remove("hidden");

                tenantScopeName.textContent = [bootstrapData.user.company_name, bootstrapData.user.branch_name].filter(Boolean).join(" · ") || "Current Branch";

            }



            showTab("general");

            refreshIcons();

        } catch (error) {

            App.showError(error, "Unable to load Settings.");

        }

    }



    init();

})(window, document);

</script>



        </section>

<?php require __DIR__ . '/include/footer.php'; ?>

    </main>

</div>

<script>if(window.lucide){window.lucide.createIcons();}</script>

</body>

</html>
