<?php

declare(strict_types=1);

require_once __DIR__ . "/../../config/database.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["monitoring_csrf_token"])) {
    $_SESSION["monitoring_csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["monitoring_csrf_token"];
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
};
$simulationStatuses = ["Normal", "Warning", "Anomaly"];
$flashMessage = $_SESSION["monitoring_flash"] ?? null;
unset($_SESSION["monitoring_flash"]);

if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
    $submittedToken = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "";

    if (!is_string($submittedToken) || !hash_equals($csrfToken, $submittedToken)) {
        $_SESSION["monitoring_flash"] = [
            "type" => "error",
            "text" => "La sessione è scaduta. Ricarica la pagina e riprova.",
        ];
    } elseif (!is_string($action) || $action !== "generate") {
        $_SESSION["monitoring_flash"] = [
            "type" => "error",
            "text" => "Azione non riconosciuta.",
        ];
    } else {
        $equipmentQuery = $pdo->query("SELECT id FROM equipment ORDER BY id ASC");
        $equipmentIds = $equipmentQuery->fetchAll(PDO::FETCH_COLUMN);

        if ($equipmentIds === []) {
            $_SESSION["monitoring_flash"] = [
                "type" => "error",
                "text" => "Registra prima almeno un'apparecchiatura.",
            ];
        } else {
            $insertQuery = $pdo->prepare("
                INSERT INTO monitoring_logs (
                    equipment_id,
                    parameter_code,
                    parameter_value,
                    unit,
                    simulation_status
                ) VALUES (
                    :equipment_id,
                    :parameter_code,
                    :parameter_value,
                    :unit,
                    :simulation_status
                )
            ");
            $pdo->beginTransaction();

            try {
                foreach ($equipmentIds as $equipmentId) {
                    $insertQuery->execute([
                        "equipment_id" => (int) $equipmentId,
                        "parameter_code" => "SIMULATED_INDEX",
                        "parameter_value" => random_int(0, 100000) / 1000,
                        "unit" => "demo units",
                        "simulation_status" => $simulationStatuses[random_int(0, count($simulationStatuses) - 1)],
                    ]);
                }

                $pdo->commit();
                $_SESSION["monitoring_flash"] = [
                    "type" => "success",
                    "text" => count($equipmentIds) . " campioni sintetici registrati.",
                ];
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $exception;
            }
        }
    }

    header("Location: monitoring.php", true, 303);
    exit;
}

$latestQuery = $pdo->query("
    SELECT
        e.id AS equipment_id,
        e.asset_code,
        e.name AS equipment_name,
        e.status AS equipment_status,
        ml.id AS log_id,
        ml.parameter_code,
        ml.parameter_value,
        ml.unit,
        ml.simulation_status,
        ml.recorded_at
    FROM equipment e
    LEFT JOIN monitoring_logs ml ON ml.id = (
        SELECT l.id
        FROM monitoring_logs l
        WHERE l.equipment_id = e.id
        ORDER BY l.recorded_at DESC, l.id DESC
        LIMIT 1
    )
    ORDER BY e.asset_code ASC
");
$latestReadings = $latestQuery->fetchAll(PDO::FETCH_ASSOC);

$statusCounts = array_fill_keys($simulationStatuses, 0);
foreach ($latestReadings as $reading) {
    if ($reading["simulation_status"] !== null && isset($statusCounts[$reading["simulation_status"]])) {
        $statusCounts[$reading["simulation_status"]]++;
    }
}
$latestCount = count($latestReadings);

$historyQuery = $pdo->query("
    SELECT
        ml.id,
        ml.parameter_code,
        ml.parameter_value,
        ml.unit,
        ml.simulation_status,
        ml.recorded_at,
        e.asset_code,
        e.name AS equipment_name
    FROM monitoring_logs ml
    INNER JOIN equipment e ON e.id = ml.equipment_id
    ORDER BY ml.recorded_at DESC, ml.id DESC
    LIMIT 30
");
$recentLogs = $historyQuery->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitoraggio demo | BioTech Monitor</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-container">
    <?php include __DIR__ . "/../../includes/sidebar.php"; ?>

    <main class="main-content">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Apri navigazione">☰</button>
            <div class="breadcrumb">Clinical Engineering / <strong>Monitoraggio demo</strong></div>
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
                    <p class="eyebrow">SIMULATED MONITORING</p>
                    <h1>Monitoraggio apparecchiature</h1>
                    <p class="subtitle">Campioni dimostrativi casuali, non provenienti da sensori o dispositivi clinici.</p>
                </div>
                <form method="post" action="monitoring.php">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="action" value="generate">
                    <button class="primary-button" type="submit">Genera campioni demo</button>
                </form>
            </section>

            <?php if ($flashMessage !== null): ?>
                <div class="form-message <?= $escape($flashMessage["type"]) ?>" role="status"><?= $escape($flashMessage["text"]) ?></div>
            <?php endif; ?>

            <div class="form-message" role="note">
                I valori e gli stati sono generati casualmente a scopo didattico; non sono applicate soglie cliniche e non rappresentano misure reali.
            </div>

            <section class="stats-grid">
                <?php foreach ($simulationStatuses as $status): ?>
                    <article class="stat-card">
                        <div class="stat-top"><span>Ultimo campione: <?= $escape($status) ?></span></div>
                        <h2><?= $statusCounts[$status] ?></h2>
                        <p>Apparecchiature con questo stato più recente</p>
                    </article>
                <?php endforeach; ?>
                <article class="stat-card">
                    <div class="stat-top"><span>Apparecchiature</span></div>
                    <h2><?= $latestCount ?></h2>
                    <p>Totale nel registro</p>
                </article>
            </section>

            <section class="content-panel">
                <div class="panel-header">
                    <div><h2>Ultimo campione per apparecchiatura</h2><p>Una riga per dispositivo; i campioni senza log sono segnalati come non disponibili.</p></div>
                    <span class="live-label">SINTETICO</span>
                </div>
                <div class="table-container">
                    <table class="management-table">
                        <thead><tr><th>APPARECCHIATURA</th><th>STATO APPARECCHIO</th><th>PARAMETRO DEMO</th><th>VALORE</th><th>STATO SIMULAZIONE</th><th>REGISTRATO IL</th></tr></thead>
                        <tbody>
                            <?php foreach ($latestReadings as $reading): ?>
                                <tr>
                                    <td><strong><?= $escape($reading["asset_code"]) ?></strong><small class="table-subtext"><?= $escape($reading["equipment_name"]) ?></small></td>
                                    <td><?= $escape($reading["equipment_status"]) ?></td>
                                    <?php if ($reading["log_id"] === null): ?>
                                        <td colspan="4">Nessun campione registrato.</td>
                                    <?php else: ?>
                                        <td><?= $escape($reading["parameter_code"]) ?></td>
                                        <td><?= $escape($reading["parameter_value"]) ?> <?= $escape($reading["unit"]) ?></td>
                                        <td><span class="record-status <?= strtolower($escape($reading["simulation_status"])) ?>"><?= $escape($reading["simulation_status"]) ?></span></td>
                                        <td><?= $escape($reading["recorded_at"]) ?></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="content-panel">
                <div class="panel-header">
                    <div><h2>Campioni recenti</h2><p>Ultimi <?= count($recentLogs) ?> log, ordinati per data.</p></div>
                </div>
                <div class="table-container">
                    <table class="management-table">
                        <thead><tr><th>APPARECCHIATURA</th><th>PARAMETRO DEMO</th><th>VALORE</th><th>STATO SIMULAZIONE</th><th>DATA</th></tr></thead>
                        <tbody>
                            <?php foreach ($recentLogs as $log): ?>
                                <tr>
                                    <td><strong><?= $escape($log["asset_code"]) ?></strong><small class="table-subtext"><?= $escape($log["equipment_name"]) ?></small></td>
                                    <td><?= $escape($log["parameter_code"]) ?></td>
                                    <td><?= $escape($log["parameter_value"]) ?> <?= $escape($log["unit"]) ?></td>
                                    <td><span class="record-status <?= strtolower($escape($log["simulation_status"])) ?>"><?= $escape($log["simulation_status"]) ?></span></td>
                                    <td><?= $escape($log["recorded_at"]) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php if ($recentLogs === []): ?><p class="empty-message">Nessun log di monitoraggio.</p><?php endif; ?>
                </div>
            </section>

            <footer class="page-footer"><span>BioTech Monitor © 2026</span><span>Educational simulation · Not connected to clinical devices</span></footer>
        </div>
    </main>
</div>
<script src="assets/js/app.js?v=2"></script>
</body>
</html>
