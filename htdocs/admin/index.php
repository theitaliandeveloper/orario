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
require __DIR__ . "/../lib/variables.php";
require_once __DIR__ . "/../lib/csrf.php";
require_once __DIR__ . "/../lib/db.php";
require_once __DIR__ . "/../lib/schema.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$now = time();
if (isset($_SESSION['discard_after']) && $now > $_SESSION['discard_after']) { // https://stackoverflow.com/questions/8311320/how-to-change-the-session-timeout-in-php
    session_unset();
    session_destroy();
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}
$_SESSION['discard_after'] = $now + app_setting('SESSION_LIFETIME'); // https://stackoverflow.com/questions/8311320/how-to-change-the-session-timeout-in-php
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

if (schema_update_required($conn) && MANDATORY_SCHEMA_UPDATE) {
    header("Location: migrate.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo app_setting('APP_NAME'); ?> - Admin Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%23ffffff'%3E%3Cpath d='M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z'/%3E%3Cpath d='M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0'/%3E%3C/svg%3E">
    <link rel="stylesheet" href="../css/fonts.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">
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
                        <a class="nav-link fw-bold text-reset" href="../index.php"><i class="bi bi-house"></i> Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link fw-bold text-reset" href="logout.php?csrf_token=<?php echo generate_csrf_token(); ?>"><i class="bi bi-box-arrow-right"></i> Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Contenuto Dashboard -->
    <div class="container my-4">
        <div class="text-center mb-5">
            <h1 class="fw-bold">Benvenuto, <?php echo htmlspecialchars($_SESSION['admin']); ?>!</h1>
            <p class="text-secondary">Cosa facciamo oggi?</p>
        </div>
        <?php if (schema_update_required($conn)): ?>
            <div class="alert alert-warning text-center" role="alert">
                <strong>Attenzione!</strong> È disponibile un aggiornamento dello schema del database. <a href="migrate.php" class="alert-link">Aggiorna ora</a> per migliorare le prestazioni, la stabilità e la sicurezza della piattaforma.
            </div>
        <?php endif; ?>
        <?php if (app_setting('MAINTENANCE')): ?>
            <div class="alert alert-warning text-center" role="alert">
                <strong>Attenzione!</strong> La modalità di manutenzione è attiva. Gli utenti non amministratori non possono accedere al sito.
            </div>
        <?php endif; ?>

        <div class="row g-4 justify-content-center">
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-primary display-5">
                            <i class="bi bi-building"></i>
                        </div>
                        <h4 class="card-title fw-bold mb-2">Classi</h4>
                        <p class="card-text text-muted">Gestisci l'elenco con tutte le classi e le sezioni scolastiche.</p>
                        <a href="classes.php" class="btn btn-primary w-100">Gestisci Classi</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-primary display-5">
                            <i class="bi bi-book"></i>
                        </div>
                        <h4 class="card-title fw-bold mb-2">Materie & Docenti</h4>
                        <p class="card-text text-muted">Aggiungi, modifica o rimuovi docenti, materie e laboratori.</p>
                        <a href="subjects.php" class="btn btn-primary w-100">Gestisci Materie e Docenti</a>
                    </div>
                </div>
            </div>

            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-primary display-5">
                            <i class="bi bi-calendar3"></i>
                        </div>
                        <h4 class="card-title fw-bold mb-2">Orario Scolastico</h4>
                        <p class="card-text text-muted">Compila e aggiorna la griglia oraria settimanale per ciascuna classe.</p>
                        <a href="timetable.php" class="btn btn-primary w-100">Gestisci Orario</a>
                    </div>
                </div>
            </div>

            <?php if (app_setting('API_URL') != ""): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-warning display-5">
                            <i class="bi bi-cloud-arrow-down"></i>
                        </div>
                        <h4 class="card-title fw-bold mb-2">Importatore</h4>
                        <p class="card-text text-muted">Importa automaticamente l'orario da un sistema esterno tramite API.</p>
                        <a href="importer.php" class="btn btn-warning text-dark fw-bold w-100">Importa Orario</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($_SESSION['auth_type'] === 'local'): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-secondary display-5">
                            <i class="bi bi-key"></i>
                        </div>
                        <h4 class="card-title fw-bold mb-2">Password</h4>
                        <p class="card-text text-muted">Modifica la password di accesso del tuo account di amministrazione.</p>
                        <a href="password.php" class="btn btn-secondary w-100">Cambia Password</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($_SESSION['auth_type'] === 'local' && $_SESSION['admin'] === 'admin'): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-secondary display-5">
                            <i class="bi bi-person-lock"></i>
                        </div>
                        <h4 class="card-title fw-bold mb-2">Utenti Admin</h4>
                        <p class="card-text text-muted">Crea e gestisci gli account con privilegi di amministrazione.</p>
                        <a href="users.php" class="btn btn-secondary w-100">Gestisci Utenti</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($_SESSION['admin'] === 'admin' || $_SESSION['auth_type'] === 'oidc'): ?>
            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-warning display-5">
                            <i class="bi bi-sliders"></i>
                        </div>
                        <h4 class="card-title fw-bold mb-2">Preferenze</h4>
                        <p class="card-text text-muted">Configura le impostazioni generali e di autenticazione della piattaforma.</p>
                        <a href="preferences.php" class="btn btn-warning text-dark fw-bold w-100">Gestisci Preferenze</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="col-12 col-md-6 col-lg-4">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center p-4">
                        <div class="mb-3 text-info display-5">
                            <i class="bi bi-info-circle"></i>
                        </div>
                        <h4 class="card-title fw-bold mb-2">Informazioni Piattaforma</h4>
                        <p class="card-text text-muted">Visualizza lo stato del sistema, telemetria PHP e dettagli del database.</p>
                        <a href="about.php" class="btn btn-info text-white w-100">Informazioni</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="text-center text-body-secondary small mt-3 mb-3">
        Copyright &copy; 2025-<?php echo date("Y"); ?> EmmeV. Rilasciato sotto <a href="https://git.vichingo455.com/emmev-code/orario/src/branch/stable/LICENSE.txt" target="_blank" class="fw-bold text-decoration-none">Licenza GNU AGPL 3.0</a>.
        <br>
        Codice sorgente disponibile su <a href="https://git.vichingo455.com/emmev-code/orario" target="_blank" class="fw-bold text-decoration-none">Gitea</a>.
    </footer>
    <script src="../js/theme.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>
</body>
</html>
