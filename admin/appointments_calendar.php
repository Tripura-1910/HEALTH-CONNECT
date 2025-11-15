<?php
session_start();
include("../includes/db/config2.php");

// Optional: restrict access
// if(!isset($_SESSION['user_id'])){ header('Location: ../login.php'); exit; }

// Fetch appointments and attach the latest note_text from patient_note for that patient+doctor
$appointments = [];
$sql = "SELECT a.appointment_id, a.patient_id, a.doctor_id, a.appointment_date, a.appointment_time, a.status, a.purpose_of_visit AS appt_notes,  a.booked_at,
               p.first_name AS p_first, p.last_name AS p_last,
               d.title AS d_title, d.first_name AS d_first, d.last_name AS d_last,
               -- Subquery: latest note_text from patient_note for this patient & doctor
               (SELECT pn.note_text FROM patient_notes pn 
                    WHERE pn.patient_id = p.patient_id AND pn.doctor_id = d.doctor_id
                    ORDER BY pn.note_id DESC LIMIT 1
               ) AS patient_note_text
        FROM appointments a
        LEFT JOIN patients p ON a.patient_id = p.patient_id
        LEFT JOIN doctors d ON a.doctor_id = d.doctor_id
        ORDER BY a.appointment_date ASC, a.appointment_time ASC";
$res = $conn->query($sql);
if($res){
    while($r = $res->fetch_assoc()){
        $date = $r['appointment_date'];
        if(!isset($appointments[$date])) $appointments[$date] = [];
        $appointments[$date][] = [
            'appointment_id' => $r['appointment_id'],
            'time' => $r['appointment_time'],
            'status' => $r['status'],
            // use appointment-specific notes (if any) or fall back to patient_note_text
            'notes' => $r['appt_notes'] ?? $r['patient_note_text'] ?? '',
            
            'booked_at' => $r['booked_at'],
            'patient_name' => trim($r['p_first'].' '.$r['p_last']),
            'doctor_name' => trim($r['d_title'].' '.$r['d_first'].' '.$r['d_last']),
            'patient_note_text' => $r['patient_note_text'] ?? ''
        ];
    }
}

// Pass appointments to JS as JSON
$appointments_json = json_encode($appointments);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Appointments Calendar - Health Connect</title>
<style>
    :root{
        --bg:#f5f7fb; --card:#ffffff; --accent:#0ea5a2; --muted:#6b7280;
    }
    body { font-family: Arial, sans-serif; background:var(--bg); margin:0; padding:24px; display:flex; justify-content:center; }
    .card { background:var(--card); width:1000px; max-width:98%; border-radius:12px; padding:18px; box-shadow:0 6px 26px rgba(17,24,39,0.06); display:flex; gap:18px; flex-direction:column; }
    h2 { margin:0 0 6px 0; font-size:20px; color:#111827; text-align:center; }
    .toolbar { display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:8px; }
    .nav { display:flex; gap:8px; align-items:center; }
    button { padding:8px 10px; border-radius:8px; border:none; cursor:pointer; font-weight:600; }
    .btn { background:#e6f6f4; color:var(--accent); }
    .btn-primary { background:var(--accent); color:#fff; }
    .layout { display:flex; gap:18px; }
    .calendar { width: 670px; }
    .side { width: calc(100% - 690px); min-width:250px; max-width:320px; }
    .month-header { display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; }
    .month-title { font-size:18px; font-weight:700; color:#0f172a; }
    .grid { display:grid; grid-template-columns:repeat(7,1fr); gap:6px; }
    .dow { text-align:center; font-weight:700; color:var(--muted); padding:8px 0; }
    .cell { min-height:90px; background:#fff; border:1px solid #eef2f7; border-radius:8px; padding:8px; box-sizing:border-box; position:relative; }
    .cell.out { background:#fbfdff; color:#9aa5b1; opacity:0.7; }
    .date-num { position:absolute; top:8px; left:8px; font-weight:700; }
    .badge { position:absolute; top:8px; right:8px; background:#ef4444; color:#fff; padding:2px 7px; border-radius:999px; font-size:12px; font-weight:700; }
    .appt-list { margin-top:30px; display:flex; flex-direction:column; gap:6px; }
    .appt { background:#fbfdff; border-radius:8px; padding:6px 8px; border:1px solid #eef2f7; cursor:pointer; }
    .appt .time { font-weight:700; margin-right:8px; }
    .appt .meta { font-size:13px; color:var(--muted); }
    .side .panel { background:#fff; border-radius:10px; padding:12px; border:1px solid #eef2f7; }
    .side h3 { margin:0 0 8px 0; font-size:16px; }
    .empty { color:var(--muted); text-align:center; padding:24px 8px; }
    /* Modal */
    .modal-back { position:fixed; inset:0; background:rgba(2,6,23,0.5); display:none; align-items:center; justify-content:center; z-index:999; }
    .modal { background:#fff; border-radius:10px; padding:18px; width:520px; max-width:94%; box-shadow:0 10px 40px rgba(2,6,23,0.4); }
    .modal h4 { margin:0 0 8px 0; }
    .modal .row { display:flex; gap:12px; margin-top:8px; }
    .meta-line { font-size:14px; color:#374151; margin-top:6px; }
    .muted { color:var(--muted); font-size:13px; }
    @media(max-width:980px){ .layout{ flex-direction:column; } .calendar{ width:100%; } .side{ width:100%; } }
</style>
</head>
<body>
<div class="card" role="application" aria-label="Appointments calendar">
    <h2>Appointments Calendar</h2>

    <div class="toolbar">
        <div class="nav">
            <button class="btn" id="prevBtn">&larr; Prev</button>
            <button class="btn" id="todayBtn">Today</button>
            <button class="btn" id="nextBtn">Next &rarr;</button>
        </div>

        <div>
            <button class="btn-primary" onclick="location.href='appointment_add.php'">+ New Appointment</button>
        </div>
    </div>

    <div class="layout">
        <div class="calendar">
            <div class="month-header">
                <div class="month-title" id="monthTitle">Month</div>
                <div class="muted" id="yearTitle">Year</div>
            </div>

            <div class="grid" id="dowRow" aria-hidden="false">
                <div class="dow">Sun</div><div class="dow">Mon</div><div class="dow">Tue</div><div class="dow">Wed</div><div class="dow">Thu</div><div class="dow">Fri</div><div class="dow">Sat</div>
            </div>

            <div class="grid" id="calendarGrid" role="grid" aria-label="Calendar days"></div>
        </div>

        <div class="side">
            <div class="panel">
                <h3 id="selectedDateTitle">Select a date</h3>
                <div id="dayAppts" class="appt-list">
                    <div class="empty">No date selected.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal-back" id="modalBack" role="dialog" aria-modal="true" aria-hidden="true">
    <div class="modal" id="modal">
        <h4 id="modalTitle">Appointment</h4>
        <div id="modalBody"></div>
        <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:12px;">
            <button onclick="closeModal()" class="btn-ghost">Close</button>
            <a id="editLink" class="btn" style="text-decoration:none; color:inherit;">Edit</a>
            <a id="deleteLink" class="btn" style="background:#ef4444; color:#fff; text-decoration:none;">Delete</a>
        </div>
    </div>
</div>

<script>
    // Appointments data from PHP
    const appointments = <?= $appointments_json ?: '{}' ?>;

    // Helpers
    function formatDateYMD(dt){ // Date object -> YYYY-MM-DD
        const y = dt.getFullYear();
        const m = String(dt.getMonth()+1).padStart(2,'0');
        const d = String(dt.getDate()).padStart(2,'0');
        return ${y}-${m}-${d};
    }

    // Calendar state
    let current = new Date(); // will be used to track displayed month
    let selectedDate = null;

    const monthTitle = document.getElementById('monthTitle');
    const yearTitle = document.getElementById('yearTitle');
    const calendarGrid = document.getElementById('calendarGrid');
    const dayAppts = document.getElementById('dayAppts');
    const selectedDateTitle = document.getElementById('selectedDateTitle');

    // Modal controls
    const modalBack = document.getElementById('modalBack');
    const modalTitle = document.getElementById('modalTitle');
    const modalBody = document.getElementById('modalBody');
    const editLink = document.getElementById('editLink');
    const deleteLink = document.getElementById('deleteLink');

    function renderCalendar(){
        calendarGrid.innerHTML = '';
        const year = current.getFullYear();
        const month = current.getMonth();

        // Title
        const monthNames = ['January','February','March','April','May','June','July','August','September','October','November','December'];
        monthTitle.textContent = monthNames[month];
        yearTitle.textContent = year;

        // First day of month weekday (0=Sun)
        const first = new Date(year, month, 1);
        const startWeekday = first.getDay();

        // Days in month
        const daysInMonth = new Date(year, month+1, 0).getDate();

        // Days in previous month to fill
        const prevDays = startWeekday;
        const totalCells = Math.ceil((prevDays + daysInMonth) / 7) * 7;

        // First visible day (may be from prev month)
        const startDate = new Date(year, month, 1 - prevDays);

        for(let i=0;i<totalCells;i++){
            const dt = new Date(startDate.getFullYear(), startDate.getMonth(), startDate.getDate() + i);
            const ymd = formatDateYMD(dt);
            const cell = document.createElement('div');
            cell.className = 'cell';
            if(dt.getMonth() !== month) cell.classList.add('out');

            // date number
            const dn = document.createElement('div');
            dn.className = 'date-num';
            dn.textContent = dt.getDate();
            cell.appendChild(dn);

            // if appointments exist on that date
            const apts = appointments[ymd];
            if(apts && apts.length > 0){
                const badge = document.createElement('div');
                badge.className = 'badge';
                badge.textContent = apts.length;
                cell.appendChild(badge);

                // show first few appointments summary inside cell
                const list = document.createElement('div');
                list.style.marginTop = '28px';
                apts.slice(0,2).forEach(ap => {
                    const apDiv = document.createElement('div');
                    apDiv.style.fontSize = '12px';
                    apDiv.style.marginBottom = '4px';
                    apDiv.textContent = ${ap.time} • ${ap.patient_name || '—'} → ${ap.doctor_name || '—'};
                    list.appendChild(apDiv);
                });
                cell.appendChild(list);
            }

            // click handler
            cell.addEventListener('click', () => {
                selectedDate = ymd;
                renderDayPanel(ymd);
                // highlight selected cell visually
                const cells = document.querySelectorAll('.cell');
                cells.forEach(c=> c.style.boxShadow = '');
                cell.style.boxShadow = '0 4px 14px rgba(14,165,162,0.12)';
            });

            calendarGrid.appendChild(cell);
        }
    }

    function renderDayPanel(ymd){
        selectedDateTitle.textContent = (new Date(ymd)).toDateString();
        dayAppts.innerHTML = '';
        const apts = appointments[ymd] || [];
        if(apts.length === 0){
            dayAppts.innerHTML = '<div class="empty">No appointments for this date.</div>';
            return;
        }
        apts.forEach(ap => {
            const apEl = document.createElement('div');
            apEl.className = 'appt';
            apEl.setAttribute('data-id', ap.appointment_id);

            const top = document.createElement('div');
            top.innerHTML = <span class="time">${ap.time}</span> <span class="muted">${escapeHtml(ap.patient_name)} — ${escapeHtml(ap.doctor_name)}</span>;
            const meta = document.createElement('div');
            meta.className = 'meta';
            // show appointment notes (or patient's latest note) inline preview
            const notePreview = ap.notes ? ` • ${escapeHtml(String(ap.notes).substring(0,80))}` : '';
            meta.innerHTML = <span class="muted">Status:</span> ${escapeHtml(ap.status)} • <span class="muted">Fee:</span> ${ap.fee !== null ? ap.fee : '0.00'}${notePreview};

            apEl.appendChild(top);
            apEl.appendChild(meta);

            apEl.addEventListener('click', () => { openModal(ap, ymd); });

            dayAppts.appendChild(apEl);
        });
    }

    function openModal(ap, ymd){
        modalBack.style.display = 'flex';
        modalBack.setAttribute('aria-hidden','false');
        modalTitle.textContent = Appointment — ${ap.time} (${ymd});
        const appointmentNotes = ap.notes || '';
        const patientNoteText = ap.patient_note_text || '';
        modalBody.innerHTML = `
            <div class="meta-line"><strong>Patient:</strong> ${escapeHtml(ap.patient_name || '—')}</div>
            <div class="meta-line"><strong>Doctor:</strong> ${escapeHtml(ap.doctor_name || '—')}</div>
            <div class="meta-line"><strong>Status:</strong> ${escapeHtml(ap.status)}</div>
            <div class="meta-line"><strong>Fee:</strong> ${ap.fee !== null ? ap.fee : '0.00'}</div>
            <div class="meta-line"><strong>Appointment Notes:</strong><div class="muted" style="margin-top:6px;">${escapeHtml(appointmentNotes)}</div></div>
            <div class="meta-line"><strong>Latest Patient Note (for this patient & doctor):</strong><div class="muted" style="margin-top:6px;">${escapeHtml(patientNoteText)}</div></div>
            <div class="meta-line"><small class="muted">Created at: ${escapeHtml(ap.created_at || '')}</small></div>
        `;
        // Edit / Delete links - point to edit page if exists; implement endpoints as needed
        editLink.href = appointment_edit.php?id=${encodeURIComponent(ap.appointment_id)};
        deleteLink.href = appointment_delete.php?id=${encodeURIComponent(ap.appointment_id)};
    }

    function closeModal(){
        modalBack.style.display = 'none';
        modalBack.setAttribute('aria-hidden','true');
    }

    // Navigation
    document.getElementById('prevBtn').addEventListener('click', ()=> {
        current.setMonth(current.getMonth() - 1);
        renderCalendar();
    });
    document.getElementById('nextBtn').addEventListener('click', ()=> {
        current.setMonth(current.getMonth() + 1);
        renderCalendar();
    });
    document.getElementById('todayBtn').addEventListener('click', ()=> {
        current = new Date();
        renderCalendar();
    });

    // Utility: escape html
    function escapeHtml(s){
        if(!s) return '';
        return String(s).replace(/[&<>"'\/]/g, function (c) {
            return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;','/':'&#x2F;'}[c];
        });
    }

    // Init
    renderCalendar();

    // If there is at least one appointment, pre-select first appointment's date
    (function selectInitial(){
        const keys = Object.keys(appointments);
        if(keys.length > 0){
            // try to find one in current month
            const currYMDs = keys.filter(k => {
                const d = new Date(k);
                return d.getFullYear() === current.getFullYear() && d.getMonth() === current.getMonth();
            });
            const pick = currYMDs.length ? currYMDs[0] : keys[0];
            selectedDate = pick;
            // highlight matching cell (best-effort)
            const cells = document.querySelectorAll('.cell');
            let highlighted = false;
            cells.forEach(c => {
                const dayNumEl = c.querySelector('.date-num');
                if(!dayNumEl) return;
                const cellDay = parseInt(dayNumEl.textContent,10);
                const dt = new Date(pick);
                if(cellDay === dt.getDate()){
                    c.style.boxShadow = '0 4px 14px rgba(14,165,162,0.12)';
                    highlighted = true;
                }
            });
            renderDayPanel(pick);
        }
    })();

    // Close modal when clicking backdrop
    modalBack.addEventListener('click', (ev) => {
        if(ev.target === modalBack) closeModal();
    });
</script>
</body>
</html>