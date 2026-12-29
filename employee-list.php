<?php
require_once __DIR__ . '/include/web-config.php';

$staffLabels = ['manager'=>'Manager Details','supervisor'=>'Supervisor Details','cashier'=>'Cashier Details',
    'attender'=>'Attender Details','other'=>'Other Staff Details','auditor'=>'Auditor Details'];
$selectedStaff = strtolower(trim((string)($_GET['staff'] ?? '')));
if (!isset($staffLabels[$selectedStaff])) $selectedStaff = '';
$pageTitle = $selectedStaff !== '' ? $staffLabels[$selectedStaff] : 'Employee List';

$headStyles = [
    'https://cdn.datatables.net/1.13.8/css/jquery.dataTables.min.css',
    'https://cdn.datatables.net/buttons/2.4.2/css/buttons.dataTables.min.css'
];

$headScripts = [
    'https://code.jquery.com/jquery-3.7.1.min.js',
    'https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/dataTables.buttons.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js',
    'https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/buttons.html5.min.js',
    'https://cdn.datatables.net/buttons/2.4.2/js/buttons.print.min.js'
];
?>
<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta
        name="viewport"
        content="width=device-width,initial-scale=1"
    >

    <meta
        name="theme-color"
        content="<?php echo web_h(app_theme_color()); ?>"
    >

    <title>
        <?php echo web_h($pageTitle); ?>
        ·
        <?php echo web_h(app_name()); ?>
    </title>

    <?php render_frontend_config_script(); ?>

    <script src="assets/js/runtime.js"></script>

    <?php foreach ($headStyles as $styleUrl): ?>
        <link
            rel="stylesheet"
            href="<?php echo htmlspecialchars($styleUrl, ENT_QUOTES, 'UTF-8'); ?>"
        >
    <?php endforeach; ?>

    <link
        rel="stylesheet"
        href="assets/css/style.css"
    >

    <script
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"
        defer
    ></script>

    <?php foreach ($headScripts as $scriptUrl): ?>
        <script
            src="<?php echo htmlspecialchars($scriptUrl, ENT_QUOTES, 'UTF-8'); ?>"
        ></script>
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
            <script src="assets/js/theme.js"></script>
            <script src="assets/js/layout.js"></script>
            <script src="assets/js/global-select.js"></script>
            <script src="assets/js/datatable.js?v=20261229g"></script>
            <script src="assets/js/validation.js"></script>
            <script src="assets/js/file-upload.js"></script>


            <div class="page-head">

                <div>

                    <h1>
                        Employee List
                    </h1>

                    <p>
                        Employee records, photos, designations and optional login accounts.
                    </p>

                </div>


                <div class="buttons d-flex flex-wrap align-items-center justify-content-end gap-2">
                    <button class="btn btn-outline-secondary" type="button" id="inactiveButton"><i data-lucide="user-x"></i> Inactive List</button>
                    <button class="btn btn-outline-primary" type="button" id="quickAddButton" hidden>
                        <i data-lucide="users-round"></i> Quick Add Names
                    </button>
                <a
                    class="btn btn-primary"
                    id="addButton"
                    href="employee-form.php<?php echo $selectedStaff !== '' ? '?staff='.rawurlencode($selectedStaff) : ''; ?>"
                >
                    <i data-lucide="user-plus"></i>
                    Add Employee
                </a>
                </div>

            </div>


            <div
                class="row row-cols-2 row-cols-md-4 g-3 mb-3"
            >

                <div class="col">

                    <div class="card kpi-card h-100">

                        <div class="card-body">

                            <div
                                class="d-flex align-items-center gap-3"
                            >

                                <span class="kpi-icon blue">
                                    <i data-lucide="users"></i>
                                </span>

                                <div>

                                    <div class="kpi-label">
                                        Total Employees
                                    </div>

                                    <div
                                        class="kpi-value"
                                        id="kpiTotal"
                                    >
                                        0
                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                <div class="col">

                    <div class="card kpi-card h-100">

                        <div class="card-body">

                            <div
                                class="d-flex align-items-center gap-3"
                            >

                                <span class="kpi-icon green">
                                    <i data-lucide="user-check"></i>
                                </span>

                                <div>

                                    <div class="kpi-label">
                                        Active Employees
                                    </div>

                                    <div
                                        class="kpi-value"
                                        id="kpiActive"
                                    >
                                        0
                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                <div class="col">

                    <div class="card kpi-card h-100">

                        <div class="card-body">

                            <div
                                class="d-flex align-items-center gap-3"
                            >

                                <span class="kpi-icon orange">
                                    <i data-lucide="user-x"></i>
                                </span>

                                <div>

                                    <div class="kpi-label">
                                        Inactive Employees
                                    </div>

                                    <div
                                        class="kpi-value"
                                        id="kpiInactive"
                                    >
                                        0
                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>


                <div class="col">

                    <div class="card kpi-card h-100">

                        <div class="card-body">

                            <div
                                class="d-flex align-items-center gap-3"
                            >

                                <span class="kpi-icon teal">
                                    <i data-lucide="key-round"></i>
                                </span>

                                <div>

                                    <div class="kpi-label">
                                        Login Accounts
                                    </div>

                                    <div
                                        class="kpi-value"
                                        id="kpiLogin"
                                    >
                                        0
                                    </div>

                                </div>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <div class="card table-card">

                <div class="card-header d-block">

                    <div
                        class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-2 align-items-end"
                    >

                        <div class="col">

                            <div class="field mb-0">

                                <label
                                    class="form-label"
                                    for="employeeSearch"
                                >
                                    Search
                                </label>

                                <input
                                    class="form-control"
                                    id="employeeSearch"
                                    type="text"
                                    autocomplete="off"
                                    placeholder="Code, employee, contact, username..."
                                >

                            </div>

                        </div>


                        <input type="hidden" id="branchFilter" value="">

                        <div class="col">

                            <div class="field mb-0">

                                <label
                                    class="form-label"
                                    for="roleFilter"
                                >
                                    Role
                                </label>

                                <select
                                    class="form-select"
                                    id="roleFilter"
                                    data-global-select
                                    data-placeholder="All Roles"
                                >
                                    <option value="">
                                        All Roles
                                    </option>
                                </select>

                            </div>

                        </div>


                        <div class="col">

                            <div class="field mb-0">

                                <label
                                    class="form-label"
                                    for="statusFilter"
                                >
                                    Status
                                </label>

                                <select
                                    class="form-select"
                                    id="statusFilter"
                                    data-global-select
                                    data-placeholder="All Status"
                                >

                                    <option value="">
                                        All Status
                                    </option>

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

                </div>


                <div class="table-scroll">

                    <table
                        id="employeeTable"
                        class="display data-table"
                        style="width:100%"
                    >

                        <thead>

                            <tr>

                                <th>
                                    Code
                                </th>

                                <th>
                                    Employee
                                </th>

                                <th>
                                    Role
                                </th>

                                <th>
                                    Username
                                </th>

                                <th>
                                    Contact
                                </th>

                                <th>
                                    Status
                                </th>

                                <th>
                                    Actions
                                </th>

                            </tr>

                        </thead>

                    </table>

                </div>

            </div>


<?php require __DIR__ . '/model/staff-quick-add.php'; ?>
<?php require __DIR__ . '/model/employee-edit.php'; ?>
<script>
(function (
    $,
    window,
    document
) {

    "use strict";


    if (
        !window.AppDataTable ||
        !AppDataTable.ensureAvailable()
    ) {
        return;
    }


    var staffCode = <?php echo json_encode($selectedStaff, JSON_UNESCAPED_SLASHES); ?>;
    var staffTypeMap = {manager:1, supervisor:2, cashier:3, attender:4, other:5, auditor:6};
    var staffType = staffTypeMap[staffCode] || '';

    var table =
        null;

    var searchTimer =
        null;

    var listActions =
        [];

    var formActions =
        [];

    var canOpenLedger = false;

    var branches =
        [];

    var roles =
        [];

    var currentUser =
        {};

    var branchSelect =
        null;

    var roleSelect =
        null;

    var statusSelect =
        null;

    var has =
        AppDataTable.has;


    function esc(value) {

        return $("<div>")
            .text(
                value == null
                    ? ""
                    : String(value)
            )
            .html();

    }


    function setSummary(summary) {

        summary =
            summary || {};


        document
            .getElementById(
                "kpiTotal"
            )
            .textContent =
                Number(
                    summary.total_employees || 0
                )
                .toLocaleString(
                    "en-IN"
                );


        document
            .getElementById(
                "kpiActive"
            )
            .textContent =
                Number(
                    summary.active_employees || 0
                )
                .toLocaleString(
                    "en-IN"
                );


        document
            .getElementById(
                "kpiInactive"
            )
            .textContent =
                Number(
                    summary.inactive_employees || 0
                )
                .toLocaleString(
                    "en-IN"
                );


        document
            .getElementById(
                "kpiLogin"
            )
            .textContent =
                Number(
                    summary.login_accounts || 0
                )
                .toLocaleString(
                    "en-IN"
                );

    }


    function selectedValue(id) {

        var element =
            document.getElementById(
                id
            );


        return element
            ? String(
                element.value || ""
            )
            : "";

    }


    function roleItemsForBranch() {
        return roles.map(function (role) {
            return {value: String(role.id), text: role.role_name || '-'};
        });
    }


    function rebuildRoleFilter() {

        if (!roleSelect) {
            return;
        }


        roleSelect.setOptions(
            roleItemsForBranch(
                selectedValue(
                    "branchFilter"
                )
            ),
            ""
        );

    }


    function applyCurrentUser() { /* Scope comes from the authenticated session. */ }


    function requestParams(data) {

        var params =
            new URLSearchParams();


        params.set(
            "datatable",
            "1"
        );

        params.set(
            "draw",
            data.draw
        );

        params.set(
            "start",
            data.start
        );

        params.set(
            "length",
            data.length
        );

        params.set(
            "search[value]",
            data.search.value || ""
        );


        var roleId =
            selectedValue(
                "roleFilter"
            );

        var status =
            selectedValue(
                "statusFilter"
            );
        if (staffType) params.set('staff_type', String(staffType));


        if (roleId !== "") {

            params.set(
                "role_id",
                roleId
            );

        }


        if (status !== "") {

            params.set(
                "status",
                status
            );

        }


        if (
            data.order &&
            data.order[0]
        ) {

            params.set(
                "order[0][column]",
                data.order[0].column
            );

            params.set(
                "order[0][dir]",
                data.order[0].dir
            );

        }


        return params;

    }


    function initTable() {

        table =
            AppDataTable.init(
                "#employeeTable",
                {

                    serverSide:
                        true,

                    searching:
                        true,

                    searchDelay:
                        350,

                    appSearch:
                        false,

                    appLoaderText:
                        "Loading employees...",

                    pageLength:
                        25,

                    lengthMenu: [
                        [
                            10,
                            25,
                            50,
                            100
                        ],
                        [
                            10,
                            25,
                            50,
                            100
                        ]
                    ],

                    order:
                        [],

                    scrollX:
                        false,

                    autoWidth:
                        false,


                    buttons: [

                        {
                            extend:
                                "copyHtml5",

                            text:
                                "Copy",

                            title:
                                "Employee List",

                            action:
                                AppDataTable
                                    .serverSideExportAction,

                            exportOptions: {
                                columns:
                                    [
                                        0,
                                        1,
                                        2,
                                        3,
                                        4,
                                        5,
                                    ]
                            }
                        },

                        {
                            extend:
                                "csvHtml5",

                            text:
                                "CSV",

                            title:
                                "Employee List",

                            action:
                                AppDataTable
                                    .serverSideExportAction,

                            exportOptions: {
                                columns:
                                    [
                                        0,
                                        1,
                                        2,
                                        3,
                                        4,
                                        5,
                                    ]
                            }
                        },

                        {
                            extend:
                                "excelHtml5",

                            text:
                                "Excel",

                            title:
                                "Employee List",

                            action:
                                AppDataTable
                                    .serverSideExportAction,

                            exportOptions: {
                                columns:
                                    [
                                        0,
                                        1,
                                        2,
                                        3,
                                        4,
                                        5,
                                    ]
                            }
                        },

                        {
                            extend:
                                "pdfHtml5",

                            text:
                                "PDF",

                            title:
                                "Employee List",

                            orientation:
                                "landscape",

                            pageSize:
                                "A4",

                            action:
                                AppDataTable
                                    .serverSideExportAction,

                            exportOptions: {
                                columns:
                                    [
                                        0,
                                        1,
                                        2,
                                        3,
                                        4,
                                        5,
                                    ]
                            }
                        },

                        {
                            extend:
                                "print",

                            text:
                                "Print",

                            title:
                                "Employee List",

                            action:
                                AppDataTable
                                    .serverSideExportAction,

                            exportOptions: {
                                columns:
                                    [
                                        0,
                                        1,
                                        2,
                                        3,
                                        4,
                                        5,
                                    ]
                            }
                        }

                    ],


                    ajax:
                        function (
                            data,
                            callback
                        ) {

                            App.api(
                                "api/employees.php?" +
                                requestParams(
                                    data
                                )
                                .toString()
                            )
                            .then(
                                function (result) {

                                    listActions =
                                        (
                                            result.data.list_actions ||
                                            []
                                        )
                                        .map(Number);


                                    formActions =
                                        (
                                            result.data.form_actions ||
                                            []
                                        )
                                        .map(Number);

                                    canOpenLedger = !!result.data.can_view_salary_ledger;


                                    setSummary(
                                        result.data.summary
                                    );


                                    document
                                        .getElementById(
                                            "addButton"
                                        )
                                        .style
                                        .display =
                                            has(formActions, 2)
                                                ? "inline-flex"
                                                : "none";


                                    document.getElementById('quickAddButton').hidden = !has(formActions, 2);

                                    AppDataTable
                                        .applyExportPermissions(
                                            table,
                                            listActions
                                        );


                                    callback(
                                        result.data.datatable
                                    );

                                }
                            )
                            .catch(
                                function (error) {

                                    setSummary(
                                        {}
                                    );


                                    App.showError(
                                        error,
                                        "Unable to load employees."
                                    );


                                    callback(
                                        {
                                            draw:
                                                data.draw,

                                            recordsTotal:
                                                0,

                                            recordsFiltered:
                                                0,

                                            data:
                                                []
                                        }
                                    );

                                }
                            );

                        },


                    columns: [

                        {
                            data:
                                "employee_code",

                            defaultContent:
                                "-"
                        },

                        {
                            data: "name",
                            render: function(value, type, row) {
                                if (type !== 'display') return value || '';
                                var image='';
                                try {
                                    var files=JSON.parse(row.media_files || '[]');
                                    if (Array.isArray(files)) for (var i=0;i<files.length;i++) {
                                        var path=String(files[i].path || '');
                                        if (/^uploads\/employees\/[a-f0-9]{32}\.(?:jpg|jpeg|png|webp|gif)$/i.test(path)) {
                                            image='<img class="avatar" src="'+esc(path)+'" alt="" loading="lazy">'; break;
                                        }
                                    }
                                } catch (e) {}
                                if (!image) image='<i data-lucide="user-round"></i>';
                                var typeName=['','Manager','Supervisor','Cashier','Attender','Other Staff','Auditor'][Number(row.staff_type)] || 'Other Staff';
                                return '<div class="d-flex align-items-center gap-2">'+image+
                                    '<div><strong>'+esc(value || '-')+'</strong><div class="muted">'+esc(typeName)+'</div></div></div>';
                            }
                        },

                        {
                            data:
                                "role_name",

                            defaultContent:
                                "-"
                        },

                        {
                            data:
                                "username",

                            defaultContent:
                                "-"
                        },

                        {
                            data:
                                null,

                            orderable:
                                false,

                            render:
                                function (
                                    data,
                                    type,
                                    row
                                ) {

                                    var value =
                                        [
                                            row.email,
                                            row.mobile
                                        ]
                                            .filter(Boolean)
                                            .join(" · ")
                                        || "-";


                                    return (
                                        type ===
                                        "display"
                                    )
                                        ? esc(value)
                                        : value;

                                }
                        },

                        {
                            data:
                                "status",

                            render:
                                function (
                                    value,
                                    type
                                ) {

                                    if (
                                        type !==
                                        "display"
                                    ) {

                                        return Number(
                                            value
                                        );

                                    }


                                    return (
                                        Number(
                                            value
                                        ) === 1
                                    )
                                        ? '<span class="dt-status active">Active</span>'
                                        : '<span class="dt-status inactive">Inactive</span>';

                                }
                        },

                        {
                            data:
                                null,

                            orderable:
                                false,

                            searchable:
                                false,

                            className:
                                "table-action-icons",

                            render:
                                function (
                                    data,
                                    type,
                                    row
                                ) {

                                    if (
                                        type !==
                                        "display"
                                    ) {

                                        return "";

                                    }


                                    var buttons = '';
                                    if (has(formActions, 3)) {
                                        var state=Number(row.status)===1 ? 0 : 1;
                                        buttons += '<button type="button" class="table-icon-action edit" data-edit-employee="'+esc(row.ref)+'" title="Edit employee" aria-label="Edit employee"><i data-lucide="pencil"></i></button>';
                                        buttons += '<button type="button" class="table-icon-action '+(state?'success':'danger')+'" data-employee-status="'+state+'" data-employee-ref="'+esc(row.ref)+'" data-employee-name="'+esc(row.name)+'" title="'+(state?'Reactivate':'Deactivate')+'" aria-label="'+(state?'Reactivate':'Deactivate')+' employee"><i data-lucide="'+(state?'user-check':'user-x')+'"></i></button>';
                                    }
                                    if (canOpenLedger) {
                                        buttons += '<a class="table-icon-action view" href="salary-ledger.php?employee_ref='+encodeURIComponent(row.ref)+'" title="Employee salary ledger" aria-label="View salary ledger"><i data-lucide="hand-coins"></i></a>';
                                    }
                                    if (has(listActions, 4)) {
                                        buttons += '<button type="button" class="table-icon-action danger" data-delete-employee="'+esc(row.ref)+'" data-employee-name="'+esc(row.name)+'" title="Delete employee" aria-label="Delete employee"><i data-lucide="trash-2"></i></button>';
                                    }
                                    return buttons;

                                }
                        }

                    ],


                    language: {

                        emptyTable:
                            "No employees found.",

                        zeroRecords:
                            "No matching employees found.",

                        processing:
                            "Loading employees..."

                    },


                    createdRow: function (row) {
                        row.setAttribute('tabindex','0');
                        row.setAttribute('title','Click to view employee details');
                    },

                    drawCallback:
                        function () {

                            if (
                                window.lucide
                            ) {

                                window.lucide
                                    .createIcons();

                            }

                        }

                }
            );

    }


    // Open employee details when a table row is clicked; never hijack action controls.
    var employeeTableNode = document.getElementById('employeeTable');
    function openEmployeeDetails(event) {
        if (!table) return;
        if (event.target.closest('a, button, input, select, textarea, label, [data-employee-status], [data-delete-employee], [data-edit-employee]')) return;
        var row = event.target.closest('tbody tr');
        if (!row) return;
        var selected = window.getSelection ? String(window.getSelection()).trim() : '';
        if (selected) return;
        var record = table.row(row).data();
        if (!record || !record.ref) return;
        window.location.href = 'employee-view.php?ref=' + encodeURIComponent(record.ref) + (staffCode ? '&staff=' + encodeURIComponent(staffCode) : '');
    }
    employeeTableNode.addEventListener('click', openEmployeeDetails);
    employeeTableNode.addEventListener('keydown', function (event) {
        if (event.key !== 'Enter' || event.target.tagName !== 'TR') return;
        event.preventDefault();
        openEmployeeDetails(event);
    });

    // Permanent deletion is refused by the API when login, attendance or financial history exists.
    employeeTableNode.addEventListener('click', async function (event) {
        var button = event.target.closest('[data-delete-employee]');
        if (!button) return;
        event.stopPropagation();
        var name = button.getAttribute('data-employee-name') || 'this employee';
        if (!window.AppModal || typeof AppModal.confirm !== 'function') {
            App.showError({message:'The global confirmation modal is unavailable.'},'Unable to confirm deletion.');
            return;
        }
        var accepted = await AppModal.confirm({
            title: 'Delete ' + name + '?',
            message: 'Delete this employee permanently? This cannot be undone. Employees with a login account, attendance, salary ledger, or other linked history cannot be deleted; deactivate them instead.',
            confirmText: 'Delete Employee'
        });
        if (!accepted) return;
        button.disabled = true;
        try {
            var result = await App.api('api/employees.php', {
                method: 'DELETE',
                body: {ref: button.getAttribute('data-delete-employee')}
            });
            if (window.showToast) showToast(result.message || 'Employee deleted.', {type:'success',duration:3});
            if (table) table.ajax.reload(null,false);
        } catch (error) {
            App.showError(error,'Unable to delete employee. Deactivate it if it has saved history.');
        } finally { button.disabled = false; }
    });

    document.getElementById('inactiveButton').addEventListener('click',function(){
        if (!statusSelect) return;
        var currentlyInactive = selectedValue('statusFilter') === '0';
        statusSelect.selectValue(currentlyInactive ? '' : '0');
        this.innerHTML = currentlyInactive ? '<i data-lucide="user-x"></i> Inactive List' : '<i data-lucide="users-round"></i> All Status';
        if(window.lucide)window.lucide.createIcons();
        if(table)table.ajax.reload(null,true);
    });

    // Full Edit form is rendered as native Bootstrap modal markup; no iframe.
    (function setupFullEmployeeEdit(){
        var modalElement=document.getElementById('employeeEditModal');
        if (!modalElement) return;
        var instance=null;
        document.getElementById('employeeTable').addEventListener('click',async function(event){
            var button=event.target.closest('[data-edit-employee]');
            if(!button) return;
            if(!window.bootstrap || !bootstrap.Modal || !window.EmployeeFormEditor){
                App.showError({message:'Employee edit form is unavailable.'},'Cannot open employee editor.');
                return;
            }
            var ref=button.getAttribute('data-edit-employee');
            if (!ref) return;
            instance=bootstrap.Modal.getOrCreateInstance(modalElement,{backdrop:'static',keyboard:true});
            instance.show();
            var loaded = await EmployeeFormEditor.open(ref);
            if (!loaded) { instance.hide(); return; }
            if(window.lucide) window.lucide.createIcons();
        });
        window.addEventListener('employee:saved',function(){
            if (table) table.ajax.reload(null,false);
        });
    })();

    function setupQuickAdd() {
        var element = document.getElementById('staffQuickAddModal');
        var form = document.getElementById('quickAddForm');
        var namesContainer = document.getElementById('quickNameRows');
        var designationSelect = document.getElementById('quickStaffType');
        var saveButton = document.getElementById('quickSaveButton');
        var platform = Number(currentUser.role_type || 0) === 2;
        var modalInstance = null;
        var saving = false;
        if (!element || !form) return;

        function iconRefresh() {
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        }

        function addNameRow(value) {
            if (namesContainer.children.length >= 20) return;
            var number = namesContainer.children.length + 1;
            var row = document.createElement('div');
            row.className = 'd-flex align-items-center gap-2';
            var serial = document.createElement('span');
            serial.className = 'muted';
            serial.textContent = number + '.';
            serial.style.minWidth = '22px';
            var input = document.createElement('input');
            input.type = 'text';
            input.className = 'form-control';
            input.maxLength = 150;
            input.autocomplete = 'off';
            input.placeholder = 'Enter employee name';
            input.setAttribute('aria-label', 'Employee name ' + number);
            input.value = value || '';
            row.appendChild(serial);
            row.appendChild(input);
            namesContainer.appendChild(row);
        }

        function prepareModal() {
            form.reset();
            form.classList.remove('was-validated');
            designationSelect.value = String(staffType || 5);
            document.getElementById('quickAddTitle').textContent =
                'Quick Add ' + (staffCode ? staffCode.charAt(0).toUpperCase() + staffCode.slice(1) : 'Employee') + ' Names';
            namesContainer.replaceChildren();
            for (var i = 0; i < 5; i++) addNameRow('');
            saveButton.disabled = false;
            iconRefresh();
        }

        document.getElementById('quickAddButton').addEventListener('click', function () {
            if (!window.bootstrap || !window.bootstrap.Modal) {
                App.showError({message:'Bootstrap modal component is unavailable.'}, 'Unable to open the staff form.');
                return;
            }
            if (!modalInstance) {
                modalInstance = bootstrap.Modal.getOrCreateInstance(element, {
                    backdrop: 'static', keyboard: true
                });
            }
            prepareModal();
            modalInstance.show();
        });

        document.getElementById('quickAddRow').addEventListener('click', function () {
            addNameRow('');
            var fields = namesContainer.querySelectorAll('input');
            if (fields.length) fields[fields.length - 1].focus();
        });

        element.addEventListener('shown.bs.modal', function () {
            var first = namesContainer.querySelector('input');
            if (first) first.focus();
        });

        element.addEventListener('hide.bs.modal', function (event) {
            if (saving) event.preventDefault();
        });

        form.addEventListener('submit', async function (event) {
            event.preventDefault();
            if (saving) return;
            var names = Array.prototype.map.call(namesContainer.querySelectorAll('input'), function (field) {
                return field.value.trim();
            }).filter(Boolean);
            if (!names.length) {
                App.showError({message:'Enter at least one employee name.'}, 'Enter at least one employee name.');
                namesContainer.querySelector('input').focus();
                return;
            }
            var payload = new FormData();
            payload.set('operation', 'bulk_add');
            payload.set('staff_type', designationSelect.value);
            names.forEach(function (name) { payload.append('names[]', name); });
            saving = true;
            saveButton.disabled = true;
            try {
                var result = await App.api('api/employees.php', {method:'POST', body:payload});
                saving = false;
                modalInstance.hide();
                if (window.showToast) showToast(result.message, {type:'success', duration:3});
                if (table) table.ajax.reload(null, false);
            } catch (error) {
                App.showError(error, 'Unable to add staff names.');
            } finally {
                saving = false;
                saveButton.disabled = false;
            }
        });
    }

    document.getElementById('employeeTable').addEventListener('click', async function (event) {
        var btn = event.target.closest('[data-employee-status]');
        if (!btn) return;
        var activate = btn.getAttribute('data-employee-status') === '1';
        var accepted = await AppModal.confirm({
            title: (activate ? 'Reactivate ' : 'Deactivate ') + btn.getAttribute('data-employee-name') + '?',
            message: activate ? 'Restore this employee as active?' :
                'Deactivate this employee and disable their linked login account? History will be retained.',
            confirmText: activate ? 'Reactivate' : 'Deactivate'
        });
        if (!accepted) return;
        btn.disabled = true;
        var payload = new FormData();
        payload.set('operation','status');
        payload.set('ref',btn.getAttribute('data-employee-ref'));
        payload.set('status',activate ? '1' : '0');
        try {
            var result = await App.api('api/employees.php', {method:'POST', body:payload});
            if (window.showToast) showToast(result.message, {type:'success', duration:3});
            if (table) table.ajax.reload(null,false);
        } catch (error) {
            App.showError(error,'Status update failed.');
        } finally {
            btn.disabled = false;
        }
    });

    async function boot() {

        try {

            var response =
                await App.api(
                    "api/employees.php?list_options=1"
                );


            var data =
                response.data || {};


            branches =
                data.branches || [];


            roles =
                data.roles || [];


            currentUser =
                data.current_user || {};

            // Clarify that the Platform list contains platform-owned employees only.
            if (Number(currentUser.role_type) === 2) {
                var pageHeading = document.querySelector('.page-head h1');
                if (pageHeading) pageHeading.textContent = 'Platform Employee List';
            }

            // Platform uses the original general Employee List, not business staff categories.
            if (Number(currentUser.role_type) === 2 && staffType) {
                window.location.replace('employee-list.php');
                return;
            }


            roleSelect =
                GlobalSelect.init(
                    "#roleFilter",
                    {
                        placeholder:
                            "All Roles"
                    }
                );


            rebuildRoleFilter();


            statusSelect =
                GlobalSelect.init(
                    "#statusFilter",
                    {
                        placeholder:
                            "All Status"
                    }
                );


            applyCurrentUser();


            initTable();
            setupQuickAdd();


            if (
                window.lucide
            ) {

                window.lucide
                    .createIcons();

            }

        } catch (error) {

            App.showError(
                error,
                "Unable to load Employee List filters."
            );

        }

    }


    document
        .getElementById(
            "employeeSearch"
        )
        .addEventListener(
            "input",
            function () {

                var field =
                    this;


                clearTimeout(
                    searchTimer
                );


                searchTimer =
                    setTimeout(
                        function () {

                            if (table) {

                                table
                                    .search(
                                        field.value.trim()
                                    )
                                    .draw();

                            }

                        },
                        350
                    );

            }
        );


    document
        .getElementById(
            "branchFilter"
        )
        .addEventListener(
            "change",
            function () {

                rebuildRoleFilter();


                if (table) {

                    table.ajax
                        .reload(
                            null,
                            true
                        );

                }

            }
        );


    [
        "roleFilter",
        "statusFilter"
    ]
    .forEach(
        function (id) {

            document
                .getElementById(
                    id
                )
                .addEventListener(
                    "change",
                    function () {

                        if (table) {

                            table.ajax
                                .reload(
                                    null,
                                    true
                                );

                        }

                    }
                );

        }
    );


    boot();

})(
    window.jQuery,
    window,
    document
);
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
