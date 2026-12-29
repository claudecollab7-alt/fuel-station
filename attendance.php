<?php
/** Attendance for tenant businesses only. Punch sessions and daily marks share employee_attendance. */
require_once __DIR__ . '/include/web-config.php';
$pageTitle = 'Attendance Management';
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
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="theme-color" content="<?php echo web_h(app_theme_color()); ?>">
  <title><?php echo web_h($pageTitle); ?> · <?php echo web_h(app_name()); ?></title>
  <?php render_frontend_config_script(); ?>
  <script src="assets/js/runtime.js"></script>
  <?php foreach ($headStyles as $url): ?><link rel="stylesheet" href="<?php echo web_h($url); ?>"><?php endforeach; ?>
  <link rel="stylesheet" href="assets/css/style.css">
  <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js" defer></script>
  <?php foreach ($headScripts as $url): ?><script src="<?php echo web_h($url); ?>"></script><?php endforeach; ?>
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

      <div class="page-head">
        <div><h1>Attendance Management</h1><p>All employees by default · Filter by staff designation · Present / Absent · Full / Half Day.</p></div>
        <div class="buttons d-flex flex-wrap align-items-center justify-content-end gap-2">
          <button type="button" class="btn btn-outline-secondary" id="attendanceRefresh"><i data-lucide="refresh-cw"></i> Refresh</button>
          <button type="button" class="btn btn-outline-primary" id="attendanceReportButton"><i data-lucide="file-bar-chart"></i> Attendance Report</button>
        </div>
      </div>

      <div class="card mb-3"><div class="card-body">
        <div class="row row-cols-1 row-cols-md-2 g-3 align-items-end">
          <div class="col"><div class="field mb-0"><label for="attendanceDate" class="form-label">Attendance Date</label>
            <input type="date" id="attendanceDate" class="form-control" data-working-date-default="day" value="<?php echo web_h(date('Y-m-d')); ?>"></div></div>
          <div class="col"><div class="field mb-0"><label for="attendanceSearch" class="form-label">Search Employee</label>
            <input id="attendanceSearch" type="search" class="form-control" autocomplete="off" placeholder="Employee name or code..."></div></div>
        </div>
      </div></div>

      <!-- Reuse the existing module dashboard card ID and its shared six-color rules. -->
      <section id="moduleShortcuts" class="card mb-3" aria-label="Attendance staff categories">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2"><div><span class="muted">STAFF CATEGORIES</span><h2>Attendance by Designation</h2></div><div class="d-flex flex-wrap align-items-center gap-2"><button type="button" id="attendanceAllStaff" class="btn btn-primary" aria-pressed="true"><i data-lucide="users"></i> All Staff</button><span class="badge" id="attendanceCardCount">6 categories</span></div></div>
        <div id="moduleShortcutCards"><div class="muted">Loading staff designations...</div></div>
      </section>
      <div id="attendanceMessage" class="alert alert-warning" hidden role="status"></div>
      <div class="row row-cols-2 row-cols-md-4 g-3 mb-3">
        <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon blue"><i data-lucide="users"></i></span><div><div class="kpi-label">Staff Listed</div><div class="kpi-value" id="attendanceTotal">0</div></div></div></div></div>
        <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon green"><i data-lucide="check-circle"></i></span><div><div class="kpi-label">Present</div><div class="kpi-value" id="attendancePresent">0</div></div></div></div></div>
        <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon orange"><i data-lucide="user-x"></i></span><div><div class="kpi-label">Absent</div><div class="kpi-value" id="attendanceAbsent">0</div></div></div></div></div>
        <div class="col"><div class="card kpi-card h-100"><div class="card-body d-flex align-items-center gap-3"><span class="kpi-icon teal"><i data-lucide="clipboard-list"></i></span><div><div class="kpi-label">Not Marked</div><div class="kpi-value" id="attendanceUnmarked">0</div></div></div></div></div>
      </div>

      <div id="attendanceDayPanel" class="card table-card">
        <div class="card-header"><div><h2 class="mb-1" id="attendanceHeading">All Staff Attendance</h2><p class="muted mb-0" id="attendanceDayDescription">Mark attendance for all employees, or select a designation above.</p></div></div>
        <div class="table-scroll">
          <table class="display data-table" id="attendanceTable" style="width:100%">
            <thead><tr><th>SL No</th><th>Employee</th><th>Designation</th><th>Attendance</th><th>Full / Half Day</th><th>Notes</th><th>Saved Status</th></tr></thead>
            <tbody></tbody>
          </table>
        </div>
        <div class="card-body d-flex flex-wrap align-items-center justify-content-end gap-3">
          <span class="muted" id="attendanceUnsaved">No unsaved changes</span>
          <button id="attendanceSave" type="button" class="btn btn-primary" disabled><i data-lucide="save"></i> Save Attendance</button>
        </div>
      </div>

      <div id="attendanceReportPanel" class="card table-card" hidden style="display:none">
        <div class="card-header d-block"><div class="row row-cols-1 row-cols-md-3 row-cols-xl-4 g-2 align-items-end">
          <div class="col"><div class="field mb-0"><label class="form-label" for="reportFrom">From Date</label><input type="date" id="reportFrom" class="form-control" data-working-date-default="month" value="<?php echo web_h(date('Y-m-01')); ?>"></div></div>
          <div class="col"><div class="field mb-0"><label class="form-label" for="reportTo">To Date</label><input type="date" id="reportTo" class="form-control" data-working-date-default="day" value="<?php echo web_h(date('Y-m-d')); ?>"></div></div>
          <div class="col"><div class="field mb-0"><label class="form-label" for="reportStaffType">Designation</label><select id="reportStaffType" class="form-select"><option value="">All Designations</option><option value="1">Manager</option><option value="2">Supervisor</option><option value="3">Cashier</option><option value="4">Attender</option><option value="5">Other Staff</option><option value="6">Auditor</option></select></div></div>
          <div class="col"><div class="d-flex flex-wrap gap-2"><button type="button" id="reportApply" class="btn btn-primary"><i data-lucide="search"></i> View Report</button><button type="button" id="reportBack" class="btn btn-outline-secondary">Back</button></div></div>
        </div></div>
        <div class="card-body d-flex flex-wrap align-items-center gap-3"><strong id="reportTitle">Attendance Report</strong><span class="muted" id="reportSummary">Select dates and click View Report</span></div>
        <div class="table-scroll"><table class="display data-table" style="width:100%" id="attendanceReportTable"><thead><tr><th>Date</th><th>Employee Code</th><th>Employee</th><th>Designation</th><th>Attendance</th><th>Full / Half Day</th><th>Notes</th></tr></thead><tbody></tbody></table></div>
      </div>

      <script>
      (function(window, document, $){
        'use strict';
        var el=function(id){return document.getElementById(id);};
        var types={1:'Manager',2:'Supervisor',3:'Cashier',4:'Attender',5:'Other Staff',6:'Auditor'};
        var typeIcons={1:'user-round-cog',2:'users-round',3:'wallet-cards',4:'fuel',5:'user-round',6:'clipboard-check'};
        AppRuntime.applyWorkingDates();
        var state={branch:'',staff:0,date:el('attendanceDate').value,allowed:[],rows:[],counts:{},dirty:false,report:false,loading:false,loaded:false};
        var dayTable=null, reportTable=null, searchTimer=null;
        function esc(s){return String(s==null?'':s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}
        function refreshIcons(){if(window.lucide && typeof window.lucide.createIcons==='function')window.lucide.createIcons();}
        function notify(s){var b=el('attendanceMessage');b.textContent=s||'';b.hidden=!s;}
        function toast(s){if(window.showToast)showToast(s,{type:'success',duration:3});else notify(s);}
        function showError(e,s){if(window.App&&App.showError)App.showError(e,s);else notify((e&&e.message)||s);}
        function has(id){return state.allowed.indexOf(Number(id))>=0;}
        function isWritable(row){return (row._was_marked?has(3):has(2))&&row.employee_status!==0;}
        function writeRestriction(row){
          if(row.employee_status===0)return 'This employee is inactive. Attendance is read-only.';
          return row._was_marked?'Update permission is required to edit saved attendance.':'Create permission is required to mark new attendance.';
        }
        function permissionNotice(){
          if(!state.loaded)return;
          // Permission checks are enforced by the API as well. Never enable controls for view-only users.
          if(!has(2)&&!has(3))notify('Attendance is view-only for your login. Enable Create and Update under Roles & Permissions → Attendance Management.');
          else if(!has(2))notify('New, unmarked attendance requires Create permission under Roles & Permissions → Attendance Management.');
          else if(!has(3))notify('Previously saved attendance requires Update permission under Roles & Permissions → Attendance Management.');
          else notify('');
        }
        function pendingRows(){return state.rows.filter(function(row){return row._changed&&isWritable(row);});} 
        function dirty(flag){state.dirty=!!flag;el('attendanceUnsaved').textContent=state.dirty?'Unsaved changes':'No unsaved changes';}
        async function confirmLeave(){return !state.dirty || !!(window.AppModal&&await AppModal.confirm({title:'Unsaved Attendance',message:'Discard unsaved attendance changes?',confirmText:'Discard Changes'}));}
        function statistics(rows){var n=rows.length,p=0,a=0,u=0;rows.forEach(function(r){if(r.attendance_status===null)u++;else if(Number(r.attendance_status)===1)p++;else a++;});
          el('attendanceTotal').textContent=n;el('attendancePresent').textContent=p;el('attendanceAbsent').textContent=a;el('attendanceUnmarked').textContent=u;}
        function drawCards(){
          var allButton=el('attendanceAllStaff');
          allButton.classList.toggle('btn-primary',state.staff===0);
          allButton.classList.toggle('btn-outline-primary',state.staff!==0);
          allButton.setAttribute('aria-pressed',state.staff===0?'true':'false');
          el('moduleShortcutCards').innerHTML=Object.keys(types).map(function(k){var on=Number(k)===state.staff;var label=types[k];var count=Number(state.counts[k]||0);
            return '<a href="#" class="card" data-type="'+k+'" aria-current="'+on+'" aria-label="View '+esc(label)+' attendance">'+
            '<span class="avatar"><i data-lucide="'+typeIcons[k]+'"'+(Number(k)===6?' class="text-info"':'')+'></i></span><strong>'+esc(label)+' · '+count+'</strong>'+
            (on?'<span class="badge">Selected</span>':'')+'</a>';
          }).join('');refreshIcons();
        }
        function attendanceName(row){var src=String(row.photo||'');var avatar=/^uploads\/employees\/[a-f0-9]{32}\.(?:png|jpg|jpeg|webp|gif)$/i.test(src)?'<img class="avatar" src="'+esc(src)+'" alt="" loading="lazy">':'<span class="avatar"><i data-lucide="user-round"></i></span>';
          return '<div class="d-flex align-items-center gap-2">'+avatar+'<div><strong>'+esc(row.name)+'</strong><div class="muted">'+esc(row.employee_code)+'</div></div></div>';}
        function renderStatus(r){var checked=Number(r.attendance_status)===1,lock=!isWritable(r),mark=r.attendance_status===null;
          var tip=lock?' title="'+esc(writeRestriction(r))+'"':'';
          return '<div class="d-flex flex-wrap align-items-center gap-2"><label class="d-flex align-items-center gap-2"'+tip+'><input class="form-check-input" type="checkbox" data-field="attendance_status" '+(checked?'checked ':'')+(lock?'disabled ':'')+'><span class="'+(mark?'text-secondary':(checked?'text-success':'text-danger'))+'">'+(mark?'Not Marked':(checked?'Present':'Absent'))+'</span></label>'+ 
            (mark&&!lock?'<button type="button" class="btn btn-outline-secondary btn-sm" data-mark-absent="1" aria-label="Mark '+esc(r.name)+' absent">Mark Absent</button>':'')+'</div>';}
        function dayColumns(){return [
          {data:null,orderable:false,searchable:false,render:function(d,t,r,m){return m.row+1;}},
          {data:'name',render:function(d,t,r){return t==='display'?attendanceName(r):r.name+' '+r.employee_code;}},
          {data:'staff_type',render:function(d,t){return t==='display'?esc(types[d]||'Other Staff'):String(types[d]||'');}},
          {data:'attendance_status',render:function(d,t,r){return t==='display'?renderStatus(r):d===null?'Not Marked':Number(d)===1?'Present':'Absent';}},
          {data:'day_fraction',render:function(d,t,r){if(t!=='display')return Number(r.attendance_status)===1?(Number(d)===2?'Half Day':'Full Day'):'—';
            // Allow choosing a duty duration before marking attendance; selecting Half Day marks Present.
            var locked=!isWritable(r);var tip=locked?' title="'+esc(writeRestriction(r))+'"':'';
            return '<select class="form-select" data-field="day_fraction" aria-label="Duty duration for '+esc(r.name)+'" '+(locked?'disabled ':'')+tip+'><option value="1" '+(Number(d)!==2?'selected':'')+'>Full Day</option><option value="2" '+(Number(d)===2?'selected':'')+'>Half Day</option></select>';}},
          {data:'notes',render:function(d,t,r){if(t!=='display')return String(d||'');var locked=!isWritable(r);var tip=locked?' title="'+esc(writeRestriction(r))+'"':'';
            return '<input class="form-control" type="text" data-field="notes" maxlength="255" value="'+esc(d||'')+'" placeholder="Optional notes" '+(locked?'disabled ':'')+tip+'>'; }},
          {data:'attendance_status',render:function(d,t,r){if(r._changed)return '<span class="text-warning">Unsaved</span>';return d===null?'<span class="text-secondary">Not Marked</span>':'<span class="text-success">Saved</span>';}}
        ];}
        function reportColumns(){return [
          {data:'attendance_date',render:function(d,t){return t==='display'?esc(d):d;}}, {data:'employee_code',render:function(d,t){return t==='display'?esc(d):d;}}, {data:'name',render:function(d,t){return t==='display'?esc(d):d;}},
          {data:'staff_type',render:function(d){return types[d]||'';}},
          {data:'attendance_status',render:function(d){return Number(d)===1?'Present':'Absent';}},
          {data:'day_fraction',render:function(d,t,r){return Number(r.attendance_status)===1?(Number(d)===2?'Half Day':'Full Day'):'—';}},
          {data:'notes',defaultContent:'',render:function(d,t){return t==='display'?esc(d):String(d||'');}}
        ];}
        function exportButtons(){return ['copyHtml5','csvHtml5','excelHtml5','pdfHtml5','print'].map(function(ext){return {extend:ext,text:ext==='copyHtml5'?'Copy':ext==='csvHtml5'?'CSV':ext==='excelHtml5'?'Excel':ext==='pdfHtml5'?'PDF':'Print',title:'Attendance Report',exportOptions:{columns:[0,1,2,3,4,5,6]}};});}
        function initTables(){
          if(!window.AppDataTable||!AppDataTable.ensureAvailable())return false;
          dayTable=AppDataTable.init('#attendanceTable',{serverSide:false,appSearch:false,data:[],columns:dayColumns(),pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],order:[[1,'asc']],buttons:[],appLoaderText:'Loading staff attendance...',language:{emptyTable:'No employees found for this date and staff selection.'}});
          reportTable=AppDataTable.init('#attendanceReportTable',{serverSide:false,appSearch:true,appSearchPlaceholder:'Search recorded attendance...',data:[],columns:reportColumns(),pageLength:25,lengthMenu:[[10,25,50,100],[10,25,50,100]],order:[[0,'desc']],buttons:exportButtons(),appLoaderText:'Loading attendance report...',language:{emptyTable:'No attendance records found for these filters.'}});
          if(reportTable)AppDataTable.applyExportPermissions(reportTable,[]);
          return !!dayTable&&!!reportTable;
        }
        function drawDay(){
          el('attendanceHeading').textContent=(state.staff===0?'All Staff':types[state.staff])+' Attendance';
          el('attendanceDayDescription').textContent='Mark / view '+(state.staff===0?'all staff':types[state.staff])+' attendance on '+state.date+' · '+state.rows.length+' employees';
          if(dayTable){dayTable.clear();dayTable.rows.add(state.rows);dayTable.draw(false);}
          el('attendanceSave').disabled=state.loading||!pendingRows().length||!state.branch;
          statistics(state.rows);refreshIcons();
        }
        async function loadDay(){
          if(state.loading)return;state.loading=true;notify('');el('attendanceSave').disabled=true;
          try{
            var p=new URLSearchParams({view:'day',date:state.date,staff_type:String(state.staff)});
            var result=await App.api('api/attendance.php?'+p.toString());var d=result.data||{};
            // Server validates this business role and selects only its authenticated branch.
            if(Number(d.role_type)===2)throw new Error('Platform users must use the normal Employee module.');
            state.branch=String(d.branch_id||'');state.allowed=(d.allowed_actions||[]).map(Number);state.counts=d.staff_counts||{};state.rows=(d.rows||[]).map(function(r){r._was_marked=r.attendance_status!==null;r._changed=false;return r;});state.loaded=true;
            dirty(false);drawCards();drawDay();permissionNotice();
          }catch(e){state.rows=[];state.loaded=false;drawDay();notify('Attendance could not be loaded. Check your business permissions and attendance migration.');showError(e,'Unable to load attendance.');}
          finally{state.loading=false;el('attendanceSave').disabled=!pendingRows().length||!state.branch;}
        }
        function setCell(row,field,value){
          if(field==='attendance_status'){row.attendance_status=value?1:0;if(!value)row.day_fraction=1;}
          else if(field==='day_fraction'){row.day_fraction=Number(value);if(row.day_fraction===2 && row.attendance_status!==1)row.attendance_status=1;}else if(field==='notes'){row.notes=String(value);}
          row._changed=true;dirty(true);statistics(state.rows);
          el('attendanceSave').disabled=state.loading||!pendingRows().length||!state.branch;
        }
        async function saveDay(){
          if(state.loading||!state.branch||!state.rows.length)return;
          // Only save rows explicitly changed on this date. Other staff remain Not Marked.
          var writeRows=pendingRows();
          if(!writeRows.length){notify('No attendance changes to save.');return;}
          if(writeRows.some(function(r){return r.attendance_status===null;})){
            notify('Select Present or click Mark Absent for each edited employee before saving.');return;
          }
          var payload={date:state.date,staff_type:state.staff,rows:writeRows.map(function(r){return {ref:r.ref,attendance_status:r.attendance_status,day_fraction:r.day_fraction||1,notes:r.notes||''};})};
          state.loading=true;el('attendanceSave').disabled=true;notify('');var ok=false;
          try{var response=await App.api('api/attendance.php',{method:'POST',body:payload});toast(response.message||'Attendance saved.');dirty(false);ok=true;}
          catch(e){showError(e,'Unable to save attendance.');}
          finally{state.loading=false;if(ok)await loadDay();else drawDay();}
        }
        function drawReport(rows){
          if(reportTable){reportTable.clear();reportTable.rows.add(rows);reportTable.draw();AppDataTable.applyExportPermissions(reportTable,state.allowed);}
          var present=rows.filter(function(r){return Number(r.attendance_status)===1;}).length;
          var half=rows.filter(function(r){return Number(r.attendance_status)===1&&Number(r.day_fraction)===2;}).length;
          el('reportSummary').textContent=rows.length+' recorded entries · '+present+' Present · '+(rows.length-present)+' Absent · '+half+' Half Day';
        }
        async function loadReport(){
          var p=new URLSearchParams({view:'report',from:el('reportFrom').value,to:el('reportTo').value});
          if(el('reportStaffType').value)p.set('staff_type',el('reportStaffType').value);
          try{var response=await App.api('api/attendance.php?'+p.toString()),d=response.data||{};
            state.allowed=(d.allowed_actions||[]).map(Number);
            el('reportTitle').textContent='Attendance Report · '+el('reportFrom').value+' to '+el('reportTo').value;
            drawReport(d.rows||[]);
          }catch(e){drawReport([]);showError(e,'Unable to load attendance report.');}
        }
        function showReport(on){
          state.report=!!on;el('attendanceReportPanel').hidden=!state.report;el('attendanceDayPanel').hidden=state.report;
          el('attendanceReportPanel').style.display=state.report?'':'none';el('attendanceDayPanel').style.display=state.report?'none':'';
          el('moduleShortcuts').hidden=state.report;el('moduleShortcuts').style.display=state.report?'none':'';el('attendanceSearch').disabled=state.report;
          if(state.report){if(reportTable)reportTable.columns.adjust();loadReport();}else if(dayTable)dayTable.columns.adjust();
        }
        el('attendanceAllStaff').addEventListener('click',async function(){
          if(state.staff===0)return;
          if(!await confirmLeave())return;
          state.staff=0;dirty(false);loadDay();
        });
        el('moduleShortcutCards').addEventListener('click',async function(ev){var card=ev.target.closest('a[data-type]');if(!card)return;ev.preventDefault();
          var type=Number(card.dataset.type);if(type===state.staff)return;if(!await confirmLeave())return;
          state.staff=type;dirty(false);loadDay();});
        el('attendanceDate').addEventListener('change',async function(){if(!await confirmLeave()){this.value=state.date;return;}state.date=this.value;dirty(false);loadDay();});
        el('attendanceSearch').addEventListener('input',function(){clearTimeout(searchTimer);searchTimer=setTimeout(function(){if(dayTable)dayTable.search(el('attendanceSearch').value||'').draw();},250);});
        // DataTables owns table pages and ordering; delegated controls work on any page.
        $('#attendanceTable').on('click','[data-mark-absent]',function(){
          var tr=this.closest('tr'),r=dayTable.row(tr).data();if(!r||!isWritable(r))return;
          setCell(r,'attendance_status',false);
          dayTable.row(tr).invalidate('data');dayTable.draw(false);refreshIcons();
        });
        $('#attendanceTable').on('change','[data-field]',function(){var tr=this.closest('tr');var r=dayTable.row(tr).data();if(!r)return;
          if(!isWritable(r))return;
          setCell(r,this.dataset.field,this.type==='checkbox'?this.checked:this.value);
          dayTable.row(tr).invalidate('data');dayTable.draw(false);refreshIcons();});
        $('#attendanceTable').on('input','[data-field="notes"]',function(){var r=dayTable.row(this.closest('tr')).data();if(r&&isWritable(r))setCell(r,'notes',this.value);});
        el('attendanceSave').addEventListener('click',saveDay);
        el('attendanceRefresh').addEventListener('click',async function(){if(!await confirmLeave())return;dirty(false);state.report?loadReport():loadDay();});
        el('attendanceReportButton').addEventListener('click',async function(){if(!await confirmLeave())return;dirty(false);showReport(!state.report);});
        el('reportBack').addEventListener('click',function(){showReport(false);});
        el('reportApply').addEventListener('click',loadReport);
        window.addEventListener('beforeunload',function(ev){if(state.dirty){ev.preventDefault();ev.returnValue='';}});
        if(initTables()&&window.App&&App.requireAuth&&App.requireAuth())loadDay();
        refreshIcons();document.addEventListener('DOMContentLoaded',refreshIcons,{once:true});
      })(window,document,window.jQuery);
      </script>
    </section>
    <?php require __DIR__ . '/include/footer.php'; ?>
  </main>
</div>
</body>
</html>
