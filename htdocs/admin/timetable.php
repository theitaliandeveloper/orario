<?php
/*
Orario Scuola, Copyright (C) 2025-2026 EmmeV.

This program is free software: you can redistribute it and/or modify
it under the terms of the GNU Affero General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
GNU Affero General Public License for more details.

You should have received a copy of the GNU Affero General Public License
along with this program.  If not, see https://www.gnu.org/licenses/.
*/
require_once __DIR__ . "/../lib/db.php";
require_once __DIR__ . "/../lib/csrf.php";
require_once __DIR__ . "/../lib/schema.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$now = time();
if (isset($_SESSION['discard_after']) && $now > $_SESSION['discard_after']) {
    session_unset();
    session_destroy();
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
$_SESSION['discard_after'] = $now + app_setting('SESSION_LIFETIME');
if (!isset($_SESSION['admin'])) { header("Location: login.php"); exit; }
if (schema_update_required($conn) && MANDATORY_SCHEMA_UPDATE) {
    header("Location: migrate.php?backto=timetable.php");
    exit;
}
$initial_class_id = isset($_GET['class_id']) ? intval($_GET['class_id']) : 0;
$timetablePreferences = get_timetable_preferences($conn);
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo app_setting('APP_NAME'); ?> - Gestisci Orario</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23ffffff'%3E%3Cpath d='M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z'/%3E%3Cpath d='M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="../css/fonts.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
    <style>
        .subject-row .subject-select { min-width: 180px; }
        .subject-row .resource-select { min-width: 145px; }
        .subject-row select[multiple] { min-height: 58px; }
        .subject-field {
            min-width: 180px;
        }
        .subject-field .subject-select {
            width: 100%;
        }
        .teacher-checkboxes {
            min-width: 180px;
            max-width: 240px;
            max-height: 90px;
            overflow-y: auto;
            text-align: left;
        }
        .teacher-checkboxes .form-check {
            min-height: 1.25rem;
        }
        .room-checkboxes {
            min-width: 180px;
            max-width: 240px;
            max-height: 90px;
            overflow-y: auto;
            text-align: left;
        }
        .room-checkboxes .form-check {
            min-height: 1.25rem;
        }
    </style>
    <script>
        const CSRF_TOKEN = "<?php echo generate_csrf_token(); ?>";
        const INITIAL_CLASS_ID = <?php echo $initial_class_id; ?>;
        const TIMETABLE_HOURS = <?php echo json_encode($timetablePreferences['TIMETABLE_HOURS'], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    </script>
</head>
<body>
  <!-- Navbar -->
  <nav class="navbar navbar-expand-md bg-primary shadow-sm rounded-bottom mb-4 px-3 text-light sticky-top">
      <div class="container-fluid">
          <a class="navbar-brand fw-bold text-reset text-wrap text-break d-block" href="index.php">
              <i class="bi bi-clock"></i>&nbsp;
            <?php echo app_setting('APP_NAME'); ?> <?php echo app_setting('YEAR'); ?> - Admin
          </a>
          <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
              <span class="navbar-toggler-icon"></span>
          </button>
          <div class="collapse navbar-collapse justify-content-end" id="mainNavbar">
              <ul class="navbar-nav">
                  <li class="nav-item">
                      <a class="nav-link fw-bold text-reset" href="index.php"><i class="bi bi-speedometer2"></i> Dashboard</a>
                  </li>
                  <li class="nav-item">
                      <a class="nav-link fw-bold text-reset" href="logout.php?csrf_token=<?php echo generate_csrf_token(); ?>"><i class="bi bi-box-arrow-right"></i> Logout</a>
                  </li>
              </ul>
          </div>
      </div>
  </nav>

<div class="container-fluid px-4 my-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="fw-bold mb-0"><i class="bi bi-calendar3"></i> Gestisci Orario</h1>
        <a href="index.php" class="btn btn-outline-info"><i class="bi bi-arrow-left"></i> Torna alla Dashboard</a>
    </div>

    <!-- Alert container -->
    <div id="alert-container"></div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-body-tertiary fw-bold">
            <i class="bi bi-funnel me-1"></i> Editor Classe
        </div>
        <div class="card-body">
            <div class="row align-items-center g-3 mb-4">
                <div class="col-12 col-md-4 col-lg-3">
                    <label for="class_id_select" class="form-label fw-bold mb-0">Seleziona la classe:</label>
                </div>
                <div class="col-12 col-md-6 col-lg-4">
                    <select id="class_id_select" name="class_id" class="form-select" required>
                        <option value="" disabled selected>-- Scegli una classe --</option>
                    </select>
                </div>
            </div>

            <form id="timetable-form" class="d-none">
                <hr class="my-4">
                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle text-center mb-4">
                        <thead class="table-primary">
                            <tr>
                                <th style="width: 100px;">Ora</th>
                                <th>Lunedì</th>
                                <th>Martedì</th>
                                <th>Mercoledì</th>
                                <th>Giovedì</th>
                                <th>Venerdì</th>
                                <th>Sabato</th>
                            </tr>
                        </thead>
                        <tbody id="timetable-grid">
                            <!-- JS Will Render Grid here -->
                        </tbody>
                    </table>
                </div>

                <div class="text-end">
                    <button type="submit" class="btn btn-primary px-4 fw-bold"><i class="bi bi-floppy me-1"></i> Salva orario</button>
                </div>
            </form>
        </div>
    </div>
</div>

<footer class="text-center text-body-secondary small mt-5 mb-3">
    Copyright &copy; 2025-<?php echo date("Y"); ?>
    EmmeV. Rilasciato sotto
    <a href="https://git.vichingo455.com/emmev-code/orario/src/branch/stable/LICENSE.txt"
        target="_blank"
        class="fw-bold text-decoration-none">
        Licenza GNU AGPL 3.0
    </a>.
    <br>
    Codice sorgente disponibile su
    <a href="https://git.vichingo455.com/emmev-code/orario"
        target="_blank"
        class="fw-bold text-decoration-none">
        Gitea
    </a>.
</footer>

<script>
document.addEventListener("DOMContentLoaded", async function() {
    const classSelect = document.getElementById("class_id_select");
    const timetableForm = document.getElementById("timetable-form");
    const timetableGrid = document.getElementById("timetable-grid");
    const alertContainer = document.getElementById("alert-container");

    const days = ['Lunedì', 'Martedì', 'Mercoledì', 'Giovedì', 'Venerdì', 'Sabato'];
    
    let subjects = [];
    let teachers = [];
    let rooms = [];

    function showAlert(message, type = "success") {
        alertContainer.innerHTML = `<div class="alert alert-${type} alert-dismissible fade show shadow-sm" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>`;
    }

    // Load initial data (classes and subjects)
    try {
        const [classesRes, subjectsRes, teachersRes, roomsRes] = await Promise.all([
            fetch("../api/admin/classes.php", { signal: AbortSignal.timeout(10000) }),
            fetch("../api/admin/subjects.php", { signal: AbortSignal.timeout(10000) }),
            fetch("../api/admin/teachers.php", { signal: AbortSignal.timeout(10000) }),
            fetch("../api/admin/rooms.php", { signal: AbortSignal.timeout(10000) })
        ]);

        if (!classesRes.ok || !subjectsRes.ok || !teachersRes.ok || !roomsRes.ok) {
            throw new Error("Errore nel caricamento delle configurazioni.");
        }

        const classes = await classesRes.json();
        subjects = await subjectsRes.json();
        teachers = await teachersRes.json();
        rooms = await roomsRes.json();

        classes.forEach(c => {
            const opt = document.createElement("option");
            opt.value = c.id;
            opt.innerText = c.name;
            classSelect.appendChild(opt);
        });

        if (INITIAL_CLASS_ID > 0) {
            classSelect.value = INITIAL_CLASS_ID;
            loadClassTimetable(INITIAL_CLASS_ID);
        }

    } catch (e) {
        showAlert(e.message, "danger");
    }

    // Class selection changed
    classSelect.addEventListener("change", function() {
        const classId = this.value;
        if (classId) {
            loadClassTimetable(classId);
            // Optional: update URL query parameter quietly
            history.pushState(null, "", `timetable.php?class_id=${classId}`);
        } else {
            timetableForm.classList.add("d-none");
        }
    });

    async function loadClassTimetable(classId) {
        try {
            timetableForm.classList.add("d-none");
            const res = await fetch(`../api/admin/timetable.php?class_id=${classId}`, { signal: AbortSignal.timeout(10000) });
            if (!res.ok) throw new Error("Errore nel caricamento dell'orario.");
            const preselected = await res.json();

            // Build grid
            let html = "";
            TIMETABLE_HOURS.forEach((hourDefinition, hourIndex) => {
                const hour = hourIndex + 1;
                html += `<tr>`;
                html += `<td class="fw-bold bg-body-tertiary">
                    <div>${escapeHtml(hourDefinition.label)}</div>
                    <small class="text-body-secondary">${escapeHtml(hourDefinition.start)} - ${escapeHtml(hourDefinition.end)}</small>
                </td>`;
                days.forEach(day => {
                    const cellSubjects = preselected.filter(item => item.day === day && item.hour === hour);
                    
                    // We must have at least one slot select element
                    const slots = cellSubjects.length > 0 ? cellSubjects : [{ subject_id: 0, teacher_ids: [], room_ids: [] }];

                    html += `<td class="p-2">
                        <div class="subject-container" data-day="${day}" data-hour="${hour}">`;
                    
                    slots.forEach(lesson => {
                        html += buildSelectRow(lesson.subject_id, lesson.teacher_ids || [], lesson.room_ids || []);
                    });

                    html += `<button type="button" class="btn btn-sm btn-outline-success add-subject py-0 px-2 mt-1" title="Aggiungi compresenza / materia">+</button>
                        </div>
                    </td>`;
                });
                html += `</tr>`;
            });

            timetableGrid.innerHTML = html;
            timetableForm.classList.remove("d-none");

        } catch (e) {
            showAlert(e.message, "danger");
        }
    }

    function buildSelectRow(selectedId = 0, selectedTeacherIds = [], selectedRoomIds = []) {
        let html = `<div class="subject-row d-flex align-items-center justify-content-center gap-1 mb-1">
            <div class="subject-field">
                <div class="small text-body-secondary mb-1">Materia</div>
                <select class="form-select form-select-sm subject-select" title="Materia">
                <option value="">-- Nessuna --</option>`;
        subjects.forEach(s => {
            const sel = s.id === selectedId ? "selected" : "";
            html += `<option value="${s.id}" ${sel}>${escapeHtml(s.name)}</option>`;
        });
        html += `</select>
            </div>
            <div class="teacher-checkboxes border rounded p-1" title="Docenti">
                <div class="small text-body-secondary mb-1">Docenti</div>`;
        if (teachers.length === 0) {
            html += `<div class="small text-body-tertiary">Nessun docente</div>`;
        } else {
            teachers.forEach(t => {
                const checked = selectedTeacherIds.includes(Number(t.id)) ? "checked" : "";
                html += `<label class="form-check small mb-0">
                    <input class="form-check-input teacher-checkbox" type="checkbox" value="${t.id}" ${checked}>
                    <span class="form-check-label">${escapeHtml(t.name)}</span>
                </label>`;
            });
        }
        html += `</div>
            <div class="room-checkboxes border rounded p-1" title="Laboratori e aule">
                <div class="small text-body-secondary mb-1">Laboratori/Aule</div>`;
        if (rooms.length === 0) {
            html += `<div class="small text-body-tertiary">Nessun laboratorio</div>`;
        } else {
            rooms.forEach(r => {
                const checked = selectedRoomIds.includes(Number(r.id)) ? "checked" : "";
                html += `<label class="form-check small mb-0">
                    <input class="form-check-input room-checkbox" type="checkbox" value="${r.id}" ${checked}>
                    <span class="form-check-label">${escapeHtml(r.name)}</span>
                </label>`;
            });
        }
        html += `</div>
            <button type="button" class="btn btn-sm btn-outline-danger remove-subject py-0 px-2" title="Rimuovi materia">−</button>
        </div>`;
        return html;
    }

    function escapeHtml(str) {
        return String(str ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
    }

    // Dynamic grid interactions
    document.addEventListener("click", function(e) {
        if (e.target.classList.contains("add-subject")) {
            const container = e.target.closest(".subject-container");
            const tempDiv = document.createElement("div");
            tempDiv.innerHTML = buildSelectRow(0);
            container.insertBefore(tempDiv.firstChild, e.target);
        }

        if (e.target.classList.contains("remove-subject")) {
            const container = e.target.closest(".subject-container");
            const rows = container.querySelectorAll(".subject-row");
            if (rows.length > 1) {
                e.target.closest(".subject-row").remove();
            } else {
                rows[0].querySelector("select").value = "";
            }
        }
    });

    // Form Submit (Save Timetable)
    timetableForm.addEventListener("submit", async function(e) {
        e.preventDefault();
        const classId = classSelect.value;
        if (!classId) return;

        const saveButton = timetableForm.querySelector("button[type=submit]");
        saveButton.disabled = true;
        const originalButtonHtml = saveButton.innerHTML;
        saveButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Salvataggio...';

        const assignments = [];
        document.querySelectorAll(".subject-container").forEach(container => {
            const day = container.getAttribute("data-day");
            const hour = parseInt(container.getAttribute("data-hour"));
            container.querySelectorAll(".subject-row").forEach(row => {
                const subjectId = parseInt(row.querySelector(".subject-select").value);
                if (subjectId) {
                    const teacherIds = Array.from(row.querySelectorAll(".teacher-checkbox:checked"))
                        .map(checkbox => Number(checkbox.value));
                    const roomIds = Array.from(row.querySelectorAll(".room-checkbox:checked"))
                        .map(checkbox => Number(checkbox.value));
                    assignments.push({
                        day,
                        hour,
                        subject_id: Number(subjectId),
                        teacher_ids: teacherIds,
                        room_ids: roomIds
                    });
                }
            });
        });

        try {
            const res = await fetch("../api/admin/timetable.php", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-Token": CSRF_TOKEN
                },
                body: JSON.stringify({ class_id: Number(classId), assignments }),
                signal: AbortSignal.timeout(10000)
            });

            const responseText = await res.text();
            let data;
            try {
                data = responseText ? JSON.parse(responseText) : {};
            } catch (parseError) {
                throw new Error(responseText || "Risposta non valida dal server.");
            }
            if (!res.ok) throw new Error(data.error || "Errore durante il salvataggio.");

            showAlert("Orario salvato con successo!", "success");
            await loadClassTimetable(classId);
        } catch (e) {
            showAlert(e.message, "danger");
        } finally {
            saveButton.disabled = false;
            saveButton.innerHTML = originalButtonHtml;
        }
    });
});
</script>
<script src="../js/theme.js"></script>
</body>
</html>
