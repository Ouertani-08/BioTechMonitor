<?php

declare(strict_types=1);

require_once __DIR__ . "/../../config/database.php";

$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
};

$countQuery = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM equipment) AS equipment_total,
        (SELECT COUNT(*) FROM maintenance) AS maintenance_total,
        (SELECT COUNT(*) FROM fault_reports WHERE status IN ('Open', 'Under Investigation')) AS active_faults,
        (SELECT COUNT(*) FROM monitoring_logs) AS monitoring_total
");
$totals = $countQuery->fetch(PDO::FETCH_ASSOC);

$equipmentStatuses = [
    "Operational" => 0,
    "Attention" => 0,
    "Maintenance" => 0,
    "Out of Service" => 0,
];
$equipmentStatusQuery = $pdo->query("SELECT status, COUNT(*) AS total FROM equipment GROUP BY status");
foreach ($equipmentStatusQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $status = (string) ($row["status"] ?? "");
    if (isset($equipmentStatuses[$status])) {
        $equipmentStatuses[$status] = (int) $row["total"];
    }
}

$maintenanceStatuses = [
    "Scheduled" => 0,
    "In Progress" => 0,
    "Completed" => 0,
    "Cancelled" => 0,
];
$maintenanceStatusQuery = $pdo->query("SELECT status, COUNT(*) AS total FROM maintenance GROUP BY status");
foreach ($maintenanceStatusQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $status = (string) ($row["status"] ?? "");
    if (isset($maintenanceStatuses[$status])) {
        $maintenanceStatuses[$status] = (int) $row["total"];
    }
}

$faultStatuses = [
    "Open" => 0,
    "Under Investigation" => 0,
    "Resolved" => 0,
    "Closed" => 0,
];
$faultStatusQuery = $pdo->query("SELECT status, COUNT(*) AS total FROM fault_reports GROUP BY status");
foreach ($faultStatusQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $status = (string) ($row["status"] ?? "");
    if (isset($faultStatuses[$status])) {
        $faultStatuses[$status] = (int) $row["total"];
    }
}

$faultPriorities = ["Low" => 0, "Medium" => 0, "High" => 0, "Critical" => 0];
$faultPriorityQuery = $pdo->query("SELECT priority, COUNT(*) AS total FROM fault_reports GROUP BY priority");
foreach ($faultPriorityQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $priority = (string) ($row["priority"] ?? "");
    if (isset($faultPriorities[$priority])) {
        $faultPriorities[$priority] = (int) $row["total"];
    }
}

$monitoringStatuses = ["Normal" => 0, "Warning" => 0, "Anomaly" => 0];
$monitoringStatusQuery = $pdo->query("
    SELECT simulation_status, COUNT(*) AS total
    FROM monitoring_logs
    GROUP BY simulation_status
");
foreach ($monitoringStatusQuery->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $status = (string) ($row["simulation_status"] ?? "");
    if (isset($monitoringStatuses[$status])) {
        $monitoringStatuses[$status] = (int) $row["total"];
    }
}

$equipmentClass = [
    "Operational" => "green",
    "Attention" => "orange",
    "Maintenance" => "purple",
    "Out of Service" => "orange",
];
$maintenanceClass = [
    "Scheduled" => "blue",
    "In Progress" => "orange",
    "Completed" => "green",
    "Cancelled" => "purple",
];
$faultClass = [
    "Open" => "orange",
    "Under Investigation" => "blue",
    "Resolved" => "green",
    "Closed" => "purple",
];
$monitoringClass = ["Normal" => "green", "Warning" => "orange", "Anomaly" => "purple"];

if (($_GET["export"] ?? "") === "csv") {
    header("Content-Type: text/csv; charset=utf-8");
    header('Content-Disposition: attachment; filename="biotech-monitor-report.csv"');

    $csv = fopen("php://output", "wb");
    if ($csv === false) {
        throw new RuntimeException("Unable to create the CSV response.");
    }

    fwrite($csv, "\xEF\xBB\xBF");
    fputcsv($csv, ["Sezione", "Voce", "Totale"]);
    fputcsv($csv, ["Riepilogo", "Apparecchiature", (int) $totals["equipment_total"]]);
    fputcsv($csv, ["Riepilogo", "Manutenzioni", (int) $totals["maintenance_total"]]);
    fputcsv($csv, ["Riepilogo", "Segnalazioni attive", (int) $totals["active_faults"]]);
    fputcsv($csv, ["Riepilogo", "Log monitoraggio", (int) $totals["monitoring_total"]]);

    foreach ([
        "Stato apparecchiature" => $equipmentStatuses,
        "Stato manutenzioni" => $maintenanceStatuses,
        "Stato segnalazioni" => $faultStatuses,
        "Priorità segnalazioni" => $faultPriorities,
        "Stato log demo" => $monitoringStatuses,
    ] as $section => $rows) {
        foreach ($rows as $label => $count) {
            fputcsv($csv, [$section, $label, (int) $count]);
        }
    }

    fclose($csv);
    exit;
}

?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analytics e report | BioTech Monitor</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-container">
    <?php include __DIR__ . "/../../includes/sidebar.php"; ?>

    <main class="main-content">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Apri navigazione">☰</button>
            <div class="breadcrumb">Clinical Engineering / <strong>Analytics e report</strong></div>
            <div class="topbar-right">
                <div class="environment"><span class="status-dot"></span> DEMO ENVIRONMENT</div>
                <div class="date-card">
                    <span>ORA LOCALE</span>
                    <strong id="currentDate">--</strong>
                    <small id="currentTime">--:--:--</small>
                </div>
            </div>
        </header>

        <div class="page-content">
            <section class="welcome-section">
                <div>
                    <p class="eyebrow">CLINICAL ENGINEERING OVERVIEW</p>
                    <h1>Analytics e report</h1>
                    <p class="subtitle">Riepiloghi aggregati dei dati dimostrativi presenti nel database.</p>
                </div>
                <a class="secondary-button" href="reports.php?export=csv">Scarica report CSV</a>
            </section>

            <div class="form-message" role="note">
                I riepiloghi descrivono dati sintetici per finalità didattiche e non costituiscono indicatori clinici o di sicurezza.
            </div>

            <section class="stats-grid">
                <article class="stat-card">
                    <div class="stat-top"><span>Apparecchiature</span><span class="stat-icon blue">▣</span></div>
                    <h2><?= (int) $totals["equipment_total"] ?></h2>
                    <p>Registrate</p>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span>Manutenzioni</span><span class="stat-icon purple">⚙</span></div>
                    <h2><?= (int) $totals["maintenance_total"] ?></h2>
                    <p>Interventi registrati</p>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span>Segnalazioni attive</span><span class="stat-icon orange">!</span></div>
                    <h2><?= (int) $totals["active_faults"] ?></h2>
                    <p>Aperte o in analisi</p>
                </article>
                <article class="stat-card">
                    <div class="stat-top"><span>Log monitoraggio</span><span class="stat-icon green">⌁</span></div>
                    <h2><?= (int) $totals["monitoring_total"] ?></h2>
                    <p>Campioni sintetici</p>
                </article>
            </section>

            <section class="bottom-grid">
                <article class="content-panel">
                    <div class="panel-header"><div><h2>Stato apparecchiature</h2><p>Distribuzione del parco registrato.</p></div></div>
                    <div class="chart-content">
                        <?php foreach ($equipmentStatuses as $status => $count): ?>
                            <?php $percentage = (int) $totals["equipment_total"] > 0 ? ($count / (int) $totals["equipment_total"]) * 100 : 0; ?>
                            <div class="chart-row">
                                <span><?= $escape($status) ?></span>
                                <div class="progress-track"><div class="progress-fill <?= $equipmentClass[$status] ?>" style="width: <?= $percentage ?>%"></div></div>
                                <strong><?= $count ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>

                <article class="content-panel">
                    <div class="panel-header"><div><h2>Stato manutenzioni</h2><p>Distribuzione degli interventi registrati.</p></div></div>
                    <div class="chart-content">
                        <?php foreach ($maintenanceStatuses as $status => $count): ?>
                            <?php $percentage = (int) $totals["maintenance_total"] > 0 ? ($count / (int) $totals["maintenance_total"]) * 100 : 0; ?>
                            <div class="chart-row">
                                <span><?= $escape($status) ?></span>
                                <div class="progress-track"><div class="progress-fill <?= $maintenanceClass[$status] ?>" style="width: <?= $percentage ?>%"></div></div>
                                <strong><?= $count ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>

                <article class="content-panel">
                    <div class="panel-header"><div><h2>Stato segnalazioni</h2><p>Distribuzione corrente.</p></div></div>
                    <div class="chart-content">
                        <?php foreach ($faultStatuses as $status => $count): ?>
                            <?php $faultTotal = array_sum($faultStatuses); $percentage = $faultTotal > 0 ? ($count / $faultTotal) * 100 : 0; ?>
                            <div class="chart-row">
                                <span><?= $escape($status) ?></span>
                                <div class="progress-track"><div class="progress-fill <?= $faultClass[$status] ?>" style="width: <?= $percentage ?>%"></div></div>
                                <strong><?= $count ?></strong>
                            </div>
                        <?php endforeach; ?>
                        <p class="chart-note">Priorità: <?= $escape(implode(" · ", array_map(
                            static function (string $priority, int $count): string {
                                return $priority . ": " . $count;
                            },
                            array_keys($faultPriorities),
                            array_values($faultPriorities)
                        ))) ?></p>
                    </div>
                </article>

                <article class="content-panel">
                    <div class="panel-header"><div><h2>Stato dei log demo</h2><p>Distribuzione dei valori simulati.</p></div></div>
                    <div class="chart-content">
                        <?php foreach ($monitoringStatuses as $status => $count): ?>
                            <?php $logTotal = array_sum($monitoringStatuses); $percentage = $logTotal > 0 ? ($count / $logTotal) * 100 : 0; ?>
                            <div class="chart-row">
                                <span><?= $escape($status) ?></span>
                                <div class="progress-track"><div class="progress-fill <?= $monitoringClass[$status] ?>" style="width: <?= $percentage ?>%"></div></div>
                                <strong><?= $count ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            </section>

            <footer class="page-footer"><span>BioTech Monitor © 2026</span><span>Educational simulation · Not connected to clinical devices</span></footer>
        </div>
    </main>
</div>
<script src="assets/js/app.js?v=2"></script>
</body>
</html>
