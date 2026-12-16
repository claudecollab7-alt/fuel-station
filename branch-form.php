<?php
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'Branch Form';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>">
    <title><?php echo web_h($pageTitle); ?> · <?php echo web_h(app_name()); ?></title>

    <?php render_frontend_config_script(); ?>
    <script src="assets/js/runtime.js"></script>

    <link rel="stylesheet" href="assets/css/style.css">

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>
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


<div class="page-head">

    <div>
        <h1 id="title">
            Add Branch
        </h1>

        <p>
            Configure the branch, plan and branch administrator.
        </p>
    </div>

    <a
        class="btn btn-outline-secondary"
        href="branch-list.php"
    >
        <i data-lucide="list"></i>
        Branch List
    </a>

</div>


<div class="card">

<form id="form" novalidate>

    <div class="card-header">

        <div>
            <h2>
                Branch Details
            </h2>

            <p>
                Configure the branch, plan and branch administrator.
            </p>
        </div>

    </div>


    <div class="card-body">

        <div
            class="row row-cols-1 row-cols-md-2 g-3"
        >

            <div class="col">
                <div class="field">
                    <label
                        class="form-label"
                        for="companySelect"
                    >
                        Business
                    </label>

                    <select
                        class="form-select"
                        id="companySelect"
                        name="company_id"
                        required
                    >
                        <option value="">
                            Select Business
                        </option>
                    </select>
                </div>
            </div>


            <div class="col">
                <div class="field">
                    <label
                        class="form-label"
                        for="planSelect"
                    >
                        Plan
                    </label>

                    <select
                        class="form-select"
                        id="planSelect"
                        name="plan_role_id"
                        required
                    >
                        <option value="">
                            Select Plan
                        </option>
                    </select>
                </div>
            </div>

        </div>


        <div
            class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 mt-1"
        >

            <div class="col">
                <div class="field">
                    <label
                        class="form-label"
                        for="branchName"
                    >
                        Branch Name
                    </label>

                    <input
                        class="form-control"
                        id="branchName"
                        name="branch_name"
                        type="text"
                        maxlength="150"
                        required
                    >
                </div>
            </div>


            <div class="col">
                <div class="field">
                    <label
                        class="form-label"
                        for="branchCode"
                    >
                        Branch Code
                    </label>

                    <input
                        class="form-control"
                        id="branchCode"
                        name="branch_code"
                        type="text"
                        maxlength="100"
                        required
                    >
                </div>
            </div>


            <div class="col">
                <div class="field">
                    <label
                        class="form-label"
                        for="branchStatus"
                    >
                        Status
                    </label>

                    <select
                        class="form-select"
                        id="branchStatus"
                        name="status"
                    >
                        <option value="1">
                            Active
                        </option>

                        <option value="0">
                            Inactive
                        </option>
                    </select>
                </div>
            </div>

        </div>


        <div class="border-top pt-3 mt-3" id="subscriptionFields" hidden>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h3 class="h6 mb-1">Branch Subscription</h3>
                    <p class="text-body-secondary small mb-0">Independent billing period, expiry, grace period and optional restricted permissions.</p>
                </div>
                <span class="badge text-bg-secondary" id="subscriptionStatus">New subscription</span>
            </div>
            <label class="align-items-center gap-2 mb-3" id="subscriptionEditWrap" hidden>
                <input type="checkbox" id="subscriptionEdit">
                <span>Configure / update this branch subscription</span>
            </label>
            <div id="subscriptionConfig">
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                    <div class="col"><div class="field">
                        <label class="form-label" for="subscriptionCycle">Subscription Period</label>
                        <select class="form-select" id="subscriptionCycle">
                            <option value="monthly">Monthly</option>
                            <option value="yearly">Yearly</option>
                            <option value="custom">Custom Duration</option>
                            <option value="trial">Trial</option>
                        </select>
                    </div></div>
                    <div class="col"><div class="field">
                        <label class="form-label" for="subscriptionStart">Start Date</label>
                        <input class="form-control" type="date" id="subscriptionStart">
                    </div></div>
                    <div class="col" id="subscriptionDaysField" hidden><div class="field">
                        <label class="form-label" for="subscriptionDays">Duration (Days)</label>
                        <input type="text" inputmode="numeric" data-validation="number" data-decimal-places="0" min="1" placeholder="0" class="form-control" id="subscriptionDays" value="90" maxlength="4">
                    </div></div>
                    <div class="col"><div class="field">
                        <label class="form-label" for="subscriptionPrice">Plan Amount (₹)</label>
                        <input class="form-control" type="text" inputmode="decimal" data-validation="number" step="0.01" min="0" max="99999999" id="subscriptionPrice" value="" placeholder="0" maxlength="11">
                    </div></div>
                    <div class="col"><div class="field">
                        <label class="form-label" for="subscriptionGrace">Grace Period (Days, 0–30)</label>
                        <input type="text" inputmode="numeric" data-validation="number" data-decimal-places="0" min="0" placeholder="0" class="form-control" id="subscriptionGrace" value="3" maxlength="2">
                    </div></div>
                </div>
                <div class="d-flex flex-wrap gap-3 mt-3">
                    <label class="d-flex align-items-center gap-2">
                        <input type="checkbox" id="subscriptionSuspended"> Suspend subscription (read-only access)
                    </label>
                    <label class="d-flex align-items-center gap-2">
                        <input type="checkbox" id="subscriptionCustomized"> Restrict selected modules / actions
                    </label>
                </div>
                <div id="subscriptionPermissionWrap" class="border rounded p-3 mt-3" hidden>
                    <div class="fw-semibold mb-1">Customized Plan Permissions</div>
                    <p class="text-body-secondary small">Select allowed actions within the chosen plan tier. Unchecked actions will be denied for this branch.</p>
                    <div id="subscriptionPermissions" class="row row-cols-1 row-cols-md-2 g-3"></div>
                </div>
                <p class="text-body-secondary small mt-3 mb-0">Plan prices are recorded for management purposes; no payment is charged automatically. Renewal is manually approved by Platform users.</p>
            </div>
            <div id="subscriptionLegacy" class="text-body-secondary small" hidden>Existing branch has no subscription configured. Its previous access remains unchanged until you enable one.</div>
            <div id="subscriptionHistoryWrap" class="mt-3" hidden>
                <h4 class="h6">Recent Plan Changes</h4>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered">
                        <thead><tr><th>Updated</th><th>Action</th><th>Plan Period</th><th>Expiry</th><th>Amount</th><th>By</th></tr></thead>
                        <tbody id="subscriptionHistory"></tbody>
                    </table>
                </div>
            </div>
            <div class="mt-3" id="subscriptionRenewWrap" hidden>
                <button class="btn btn-outline-primary" type="button" id="subscriptionRenew">
                    <i data-lucide="calendar-plus"></i> Renew Existing Subscription
                </button>
                <span class="text-body-secondary small ms-2">Extends this subscription from its expiry date, or today when already expired.</span>
            </div>
        </div>

        <div
            class="border-top pt-3 mt-3"
            id="adminFields"
        >

            <div class="mb-3">
                <h3 class="h6 mb-1">
                    Branch Admin
                </h3>

                <p class="text-body-secondary small mb-0">
                    Create the branch administrator while adding a new branch.
                </p>
            </div>


            <div
                class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3"
            >

                <div class="col">
                    <div class="field">
                        <label
                            class="form-label"
                            for="adminName"
                        >
                            Admin Name
                        </label>

                        <input
                            class="form-control"
                            id="adminName"
                            name="admin_name"
                            type="text"
                            maxlength="150"
                            required
                        >
                    </div>
                </div>


                <div class="col">
                    <div class="field">
                        <label
                            class="form-label"
                            for="adminUsername"
                        >
                            Username
                        </label>

                        <input
                            class="form-control"
                            id="adminUsername"
                            name="username"
                            type="text"
                            maxlength="100"
                            autocomplete="username"
                            required
                        >
                    </div>
                </div>


                <div class="col">
                    <div class="field">
                        <label
                            class="form-label"
                            for="adminEmail"
                        >
                            Admin Email
                        </label>

                        <input
                            class="form-control"
                            id="adminEmail"
                            name="admin_email"
                            type="text"
                            inputmode="email"
                            maxlength="190"
                            data-validation="email"
                        >
                    </div>
                </div>

            </div>


            <div
                class="row row-cols-1 row-cols-md-2 g-3 mt-1"
            >

                <div class="col">
                    <div class="field">
                        <label
                            class="form-label"
                            for="adminMobile"
                        >
                            Admin Mobile
                        </label>

                        <input
                            class="form-control"
                            id="adminMobile"
                            name="admin_mobile"
                            type="text"
                            inputmode="numeric"
                            maxlength="10"
                            data-validation="mobile"
                        >
                    </div>
                </div>


                <div class="col">
                    <div class="field">
                        <label
                            class="form-label"
                            for="adminPassword"
                        >
                            Password
                        </label>

                        <div class="password-wrap">

                            <input
                                class="form-control"
                                id="adminPassword"
                                name="password"
                                type="password"
                                autocomplete="new-password"
                                data-validation="password"
                                required
                            >

                            <button
                                class="password-toggle"
                                type="button"
                                data-password-toggle="adminPassword"
                                aria-label="Show password"
                            ></button>

                        </div>
                    </div>
                </div>

            </div>

        </div>

    </div>


    <div class="card-footer">

        <div class="d-flex flex-wrap justify-content-end gap-2">

            <a
                class="btn btn-outline-secondary"
                href="branch-list.php"
            >
                Cancel
            </a>

            <button
                class="btn btn-primary"
                id="save"
                type="submit"
            >
                <i data-lucide="save"></i>
                Save Branch
            </button>

        </div>

    </div>

</form>

</div>


<script>
(function () {
    "use strict";

    var form =
        document.getElementById(
            "form"
        );

    var id =
        Number(
            new URLSearchParams(
                location.search
            ).get("id") || 0
        );

    var user =
        App.getUser();

    var sub = null;
    var subEdit = document.getElementById("subscriptionEdit");
    var subWrap = document.getElementById("subscriptionConfig");
    var subCustom = document.getElementById("subscriptionCustomized");
    var subOptions = [];
    var subPermissionRequest = 0;
    function localDate() {
        var d = new Date();
        return d.getFullYear() + "-" + String(d.getMonth() + 1).padStart(2,"0") + "-" + String(d.getDate()).padStart(2,"0");
    }
    document.getElementById("subscriptionStart").value = localDate();
    function displaySubscriptionControls() {
        var active = !id || subEdit.checked;
        subWrap.hidden = !active;
        document.getElementById("subscriptionLegacy").hidden = !id || !!(sub && sub.configured) || active;
        var cycle = document.getElementById("subscriptionCycle").value;
        document.getElementById("subscriptionDaysField").hidden = !["custom", "trial"].includes(cycle);
        if (cycle === "trial") {
            document.getElementById("subscriptionPrice").value = "";
        }
        document.getElementById("subscriptionPrice").readOnly = cycle === "trial";
        document.getElementById("subscriptionPermissionWrap").hidden = !active || !subCustom.checked;
        if (active && subCustom.checked) loadSubscriptionPermissionOptions();
    }
    function buildSubscriptionPermissions() {
        var holder = document.getElementById("subscriptionPermissions");
        holder.replaceChildren();
        subOptions.forEach(function (menu) {
            var col = document.createElement("div"); col.className = "col";
            var panel = document.createElement("div"); panel.className = "border rounded p-2 h-100";
            var heading = document.createElement("div"); heading.className = "fw-semibold small mb-2";
            heading.textContent = menu.name; panel.appendChild(heading);
            menu.actions.forEach(function (action) {
                var label = document.createElement("label");
                label.className = "d-flex align-items-center gap-2 mb-1 small";
                var input = document.createElement("input");
                input.type = "checkbox"; input.dataset.menu = String(menu.id); input.value = String(action.id);
                var map = sub && sub.custom_permissions;
                input.checked = !map || (Array.isArray(map[String(menu.id)]) && map[String(menu.id)].map(Number).includes(Number(action.id)));
                label.appendChild(input);
                var caption = document.createElement("span"); caption.textContent = action.name;
                label.appendChild(caption); panel.appendChild(label);
            });
            col.appendChild(panel); holder.appendChild(col);
        });
    }
    async function loadSubscriptionPermissionOptions() {
        if (!subCustom.checked || subWrap.hidden) return;
        var planId = Number(form.plan_role_id.value || 0);
        if (!planId) return;
        var request = ++subPermissionRequest;
        try {
            var result = await App.api("api/branches.php?subscription_options=1&plan_role_id=" + planId);
            if (request !== subPermissionRequest) return;
            subOptions = result.data.menus || [];
            buildSubscriptionPermissions();
        } catch (err) { App.showError(err,"Unable to load plan permissions."); }
    }
    function readSubscription() {
        var permissionMap = null;
        if (subCustom.checked) {
            permissionMap = {};
            subOptions.forEach(function(menu) { permissionMap[String(menu.id)] = []; });
            document.querySelectorAll("#subscriptionPermissions input[data-menu]:checked").forEach(function(c) {
                permissionMap[c.dataset.menu].push(Number(c.value));
            });
        }
        return {
            cycle:document.getElementById("subscriptionCycle").value,
            start_date:document.getElementById("subscriptionStart").value,
            custom_days:document.getElementById("subscriptionDays").value,
            price:document.getElementById("subscriptionPrice").value.trim() || "0.00",
            grace_days:document.getElementById("subscriptionGrace").value,
            suspended:document.getElementById("subscriptionSuspended").checked,
            custom_permissions:permissionMap
        };
    }
    function showSubscriptionHistory(items) {
        var wrap = document.getElementById("subscriptionHistoryWrap");
        var body = document.getElementById("subscriptionHistory");
        body.replaceChildren();
        wrap.hidden = !Array.isArray(items) || !items.length || Number(user.role_type) !== 2;
        if (wrap.hidden) return;
        items.forEach(function(item) {
            var row = document.createElement("tr");
            [item.date, item.action, item.cycle, item.end_date, "₹" + (item.price || "0.00"), item.actor]
                .forEach(function(value) {
                    var cell = document.createElement("td");
                    cell.textContent = String(value || "-");
                    row.appendChild(cell);
                });
            body.appendChild(row);
        });
    }
    function populateSubscription(subscription) {
        sub = subscription && subscription.configured ? subscription : null;
        document.getElementById("subscriptionStatus").textContent = sub
            ? String(sub.status).toUpperCase() + " · ends " + sub.end_date
            : "Legacy / unconfigured";
        document.getElementById("subscriptionRenewWrap").hidden = !sub || Number(user.role_type) !== 2;
        if (sub) {
            document.getElementById("subscriptionCycle").value = sub.cycle;
            document.getElementById("subscriptionStart").value = sub.start_date;
            document.getElementById("subscriptionDays").value = String(sub.custom_days || 90);
            document.getElementById("subscriptionPrice").value = Number(sub.price || 0) > 0 ? String(sub.price) : "";
            document.getElementById("subscriptionGrace").value = String(sub.grace_days ?? 0);
            document.getElementById("subscriptionSuspended").checked = !!sub.suspended;
            subCustom.checked = sub.custom_permissions !== null && typeof sub.custom_permissions === "object";
        }
        displaySubscriptionControls();
    }
    subEdit.addEventListener("change",displaySubscriptionControls);
    subCustom.addEventListener("change",displaySubscriptionControls);
    document.getElementById("subscriptionCycle").addEventListener("change",displaySubscriptionControls);
    form.plan_role_id.addEventListener("change",function () {
        if (subCustom.checked) { subOptions=[]; loadSubscriptionPermissionOptions(); }
    });
    document.getElementById("subscriptionRenew").addEventListener("click", async function () {
        if (!id || !confirm("Renew this branch's existing subscription?")) return;
        var button = this; button.disabled = true;
        try {
            var bytes = new Uint8Array(16); window.crypto.getRandomValues(bytes);
            var requestId = Array.from(bytes).map(function(n){return n.toString(16).padStart(2,"0");}).join("");
            var result = await App.api("api/branches.php", {
                method:"PUT",body:{id:id,subscription_action:"renew",request_id:requestId}
            });
            populateSubscription(result.data.subscription);
            try {
                var refreshed = await App.api("api/branches.php?id=" + id);
                showSubscriptionHistory(refreshed.data.subscription_history || []);
            } catch (ignored) {}
            if (typeof showToast === "function") showToast(result.message,{type:"success",duration:3});
        } catch (err) { App.showError(err,"Unable to renew subscription."); }
        finally { button.disabled = false; }
    });


    var companySelect =
        GlobalSelect.init(
            "#companySelect",
            {
                placeholder:
                    "Select Business"
            }
        );


    var planSelect =
        GlobalSelect.init(
            "#planSelect",
            {
                placeholder:
                    "Select Plan"
            }
        );


    var statusSelect =
        GlobalSelect.init(
            "#branchStatus",
            {
                placeholder:
                    "Select Status"
            }
        );


    async function loadOptions() {

        var businesses =
            await App.api(
                "api/businesses.php"
            );


        companySelect.setOptions(
            (businesses.data.businesses || [])
                .filter(
                    function (item) {
                        return (
                            Number(
                                item.status
                            ) === 1
                        );
                    }
                )
                .map(
                    function (item) {
                        return {
                            value:
                                String(
                                    item.id
                                ),

                            text:
                                item.company_name
                        };
                    }
                ),
            ""
        );


        var roles =
            await App.api(
                "api/roles.php"
            );


        planSelect.setOptions(
            (roles.data.roles || [])
                .filter(
                    function (item) {
                        return (
                            Number(
                                item.role_type
                            ) === 1 &&
                            Number(
                                item.status
                            ) === 1
                        );
                    }
                )
                .map(
                    function (item) {
                        return {
                            value:
                                String(
                                    item.id
                                ),

                            text:
                                item.role_name
                        };
                    }
                ),
            ""
        );

    }


    async function load() {

        try {

            await loadOptions();


            statusSelect.selectValue(
                "1"
            );

            document.getElementById("subscriptionFields").hidden = Number(user.role_type) !== 2;
            document.getElementById("subscriptionEditWrap").hidden = !id;
            if (!id) { subEdit.checked = true; populateSubscription(null); }


            if (id) {

                document
                    .getElementById(
                        "title"
                    )
                    .textContent =
                        "Edit Branch";


                var admin =
                    document.getElementById(
                        "adminFields"
                    );


                admin.hidden =
                    true;


                Array.prototype
                    .forEach.call(
                        admin.querySelectorAll(
                            "input,select,button"
                        ),
                        function (control) {
                            control.disabled =
                                true;
                        }
                    );


                var result =
                    await App.api(
                        "api/branches.php?id=" +
                        id
                    );


                var item =
                    result.data.branch;

                populateSubscription(item.subscription);
                showSubscriptionHistory(result.data.subscription_history || []);


                companySelect.selectValue(
                    String(
                        item.company_id
                    )
                );


                planSelect.selectValue(
                    String(
                        item.role_id
                    )
                );


                form.branch_name.value =
                    item.branch_name;

                form.branch_code.value =
                    item.branch_code;


                statusSelect.selectValue(
                    String(
                        Number(
                            item.status
                        ) === 0
                            ? 0
                            : 1
                    )
                );


                if (
                    Number(
                        user.role_type
                    ) !== 2
                ) {

                    form.company_id.disabled =
                        true;

                    form.plan_role_id.disabled =
                        true;

                    form.status.disabled =
                        true;


                    companySelect.refresh();
                    planSelect.refresh();
                    statusSelect.refresh();

                }

            } else if (
                Number(
                    user.role_type
                ) !== 2
            ) {

                throw new Error(
                    "Only Platform users can create branches."
                );

            }

        } catch (error) {

            App.showError(
                error,
                "Unable to load branch form."
            );

        }

    }


    form.addEventListener(
        "submit",
        async function (event) {

            event.preventDefault();


            Validation.clearForm(
                form
            );


            if (
                !Validation.validateForm(
                    form
                )
            ) {
                return;
            }


            var data = {

                id:
                    id || undefined,

                company_id:
                    Number(
                        form.company_id.value
                    ),

                plan_role_id:
                    Number(
                        form.plan_role_id.value
                    ),

                branch_name:
                    form.branch_name
                        .value
                        .trim(),

                branch_code:
                    form.branch_code
                        .value
                        .trim(),

                status:
                    Number(
                        form.status.value
                    )

            };


            if (Number(user.role_type) === 2 && (!id || subEdit.checked)) {
                if (subCustom.checked && !subOptions.length) {
                    App.showError(new Error("Load customized plan permissions before saving."),
                        "Unable to save branch.");
                    return;
                }
                data.subscription = readSubscription();
            }

            if (!id) {

                data.admin_name =
                    form.admin_name
                        .value
                        .trim();

                data.username =
                    form.username
                        .value
                        .trim();

                data.admin_email =
                    form.admin_email
                        .value
                        .trim();

                data.admin_mobile =
                    form.admin_mobile
                        .value
                        .trim();

                data.password =
                    form.password.value;

            }


            var button =
                document.getElementById(
                    "save"
                );


            button.disabled =
                true;


            try {

                var result =
                    await App.api(
                        "api/branches.php",
                        {
                            method:
                                id
                                    ? "PUT"
                                    : "POST",

                            body:
                                data
                        }
                    );


                showToast(
                    result.message,
                    {
                        type:
                            "success",

                        duration:
                            2
                    }
                );


                setTimeout(
                    function () {
                        location.href =
                            "branch-list.php";
                    },
                    650
                );

            } catch (error) {

                Validation.applyErrors(
                    form,
                    error.errors || {}
                );


                App.showError(
                    error,
                    "Unable to save branch."
                );


                button.disabled =
                    false;

            }

        }
    );


    load();

})();
</script>

</section>

<?php require __DIR__ . '/include/footer.php'; ?>

</main>

</div>

<script>
if (window.lucide) {
    window.lucide.createIcons();
}
</script>

</body>
</html>
