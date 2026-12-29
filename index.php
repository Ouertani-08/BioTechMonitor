
<?php

require_once "app/config/database.php";

// 1. RECUPERO APPARECCHIATURE, REPARTI E PRODUTTORI

$equipmentQuery = $pdo->query("
    SELECT
        e.id,
        e.asset_code,
        e.name,
        e.equipment_type,
        e.model,
        e.serial_number,
        e.status,
        d.name AS department_name,
        m.name AS manufacturer_name
    FROM equipment e
    LEFT JOIN departments d ON e.department_id = d.id
    LEFT JOIN manufacturers m ON e.manufacturer_id = m.id
    ORDER BY e.id ASC
");

$equipment = $equipmentQuery->fetchAll(PDO::FETCH_ASSOC);
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
};

// 2. CALCOLO STATISTICHE

$statusCounts = [
    "Operational" => 0,
    "Attention" => 0,
    "Maintenance" => 0,
    "Out of Service" => 0,
];

foreach ($equipment as $device) {
    $status = (string) ($device["status"] ?? "");

    if (isset($statusCounts[$status])) {
        $statusCounts[$status]++;
    }
}

$totalEquipment = count($equipment);
$operational = $statusCounts["Operational"];
$attention = $statusCounts["Attention"] + $statusCounts["Out of Service"];
$maintenance = $statusCounts["Maintenance"];

$statusClasses = [
    "Operational" => "operational",
    "Attention" => "attention",
    "Maintenance" => "maintenance",
    "Out of Service" => "attention",
];


// 3. RECUPERO MANUTENZIONI RECENTI

$maintenanceQuery = $pdo->query("
    SELECT
        e.name AS equipment_name,
        m.description,
        m.status,
        m.scheduled_date
    FROM maintenance m
    INNER JOIN equipment e
        ON m.equipment_id = e.id
    ORDER BY m.id DESC
    LIMIT 5
");
$maintenanceRecords = $maintenanceQuery->fetchAll(PDO::FETCH_ASSOC);


// 4. PREPARAZIONE ATTIVITÀ

$activities = [];

foreach ($maintenanceRecords as $record) {

    $activities[] = [
        "title" => $record["equipment_name"],
        "description" => $record["description"],
        "time" => $record["scheduled_date"],
        "type" => $record["status"] === "Completed"
            ? "success"
            : ($record["status"] === "Cancelled" ? "warning" : "info")
    ];

}

foreach ($equipment as &$device) {
    $device["status_class"] = $statusClasses[$device["status"]] ?? "unknown";
    $device["details"] = implode(" · ", array_filter(
        [
            $device["equipment_type"],
            $device["model"],
            $device["manufacturer_name"],
        ],
        static function ($value): bool {
            return $value !== null && $value !== "";
        }
    ));
}
unset($device);

?>


<!DOCTYPE html>
<html lang="it">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>BioTech Monitor | Clinical Engineering</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<div class="app-container">

    <?php include "app/includes/sidebar.php"; ?>

    <main class="main-content">

        <header class="topbar">

            <button class="menu-toggle" id="menuToggle">
                ☰
            </button>

            <div class="breadcrumb">
                Clinical Engineering / <strong>Dashboard</strong>
            </div>

            <div class="topbar-right">

                <div class="environment">
                    <span class="status-dot"></span>
                    DEMO ENVIRONMENT
                </div>

                <div class="user-profile">
                    <div class="avatar">BE</div>
                    <div>
                        <strong>Biomedical Engineer</strong>
                        <small>Technical Department</small>
                    </div>
                </div>

            </div>

        </header>

        <div class="page-content">

            <section class="welcome-section">

                <div>
                    <p class="eyebrow">CLINICAL ENGINEERING OVERVIEW</p>

                    <h1>Equipment Dashboard</h1>

                    <p class="subtitle">
                        Monitoraggio e gestione del parco tecnologico biomedicale.
                    </p>
                </div>

                <div class="date-card">
                    <span>LOCAL SYSTEM TIME</span>
                    <strong id="currentDate">--</strong>
                    <small id="currentTime">--:--:--</small>
                </div>

            </section>


            <!-- KPI CARDS -->

            <section class="stats-grid">

                <article class="stat-card">

                    <div class="stat-top">
                        <span>Total Equipment</span>
                        <span class="stat-icon blue">▣</span>
                    </div>

                    <h2><?= $totalEquipment ?></h2>

                    <p>Registered devices</p>

                </article>


                <article class="stat-card">

                    <div class="stat-top">
                        <span>Operational</span>
                        <span class="stat-icon green">✓</span>
                    </div>

                    <h2><?= $operational ?></h2>

                    <p>Devices operational</p>

                </article>


                <article class="stat-card">

                    <div class="stat-top">
                        <span>Attention Required</span>
                        <span class="stat-icon orange">!</span>
                    </div>

                    <h2><?= $attention ?></h2>

                    <p>Devices to inspect</p>

                </article>


                <article class="stat-card">

                    <div class="stat-top">
                        <span>Maintenance</span>
                        <span class="stat-icon purple">⚙</span>
                    </div>

                    <h2><?= $maintenance ?></h2>

                    <p>Devices under maintenance</p>

                </article>

            </section>


            <!-- EQUIPMENT TABLE -->

            <section class="content-panel" id="equipment">

                <div class="panel-header">

                    <div>
                        <h2>Medical Equipment Registry</h2>

                        <p>
                            Overview of registered biomedical devices
                        </p>
                    </div>

                    <span class="record-count">
                        <?= $totalEquipment ?> RECORDS
                    </span>

                </div>


                <div class="table-toolbar">

                    <input
                        type="text"
                        id="equipmentSearch"
                        placeholder="Search equipment, serial or department..."
                    >

                    <div class="filter-buttons">

                        <button class="filter-btn active" data-filter="all">
                            All
                        </button>

                        <button class="filter-btn" data-filter="Operational">
                            Operational
                        </button>

                        <button class="filter-btn" data-filter="Attention">
                            Attention
                        </button>

                        <button class="filter-btn" data-filter="Maintenance">
                            Maintenance
                        </button>

                        <button class="filter-btn" data-filter="Out of Service">
                            Out of Service
                        </button>

                    </div>

                </div>


                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>EQUIPMENT</th>
                                <th>SERIAL NUMBER</th>
                                <th>DEPARTMENT</th>
                                <th>STATUS</th>
                            </tr>
                        </thead>

                        <tbody id="equipmentTable">

                            <?php foreach ($equipment as $device): ?>

                                <tr
                                    data-status="<?= $escape($device["status"]) ?>"
                                >

                                    <td>
                                        <div class="equipment-name">

                                            <strong>
                                                <?= $escape($device["name"]) ?>
                                            </strong>

                                            <small>
                                                <?= $escape($device["details"]) ?>
                                            </small>

                                        </div>
                                    </td>

                                    <td class="serial">
                                        <?= $escape($device["serial_number"]) ?>
                                    </td>

                                    <td>
                                        <?= $escape($device["department_name"]) ?>
                                    </td>

                                    <td>

                                        <span class="status-badge <?= $escape($device["status_class"]) ?>">

                                            <span class="status-dot"></span>

                                            <?= $escape($device["status"]) ?>

                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                    <p id="emptyMessage" class="empty-message" hidden>
                        No equipment found.
                    </p>

                </div>

            </section>


            <!-- LOWER PANELS -->

            <section class="bottom-grid">

                <article class="content-panel" id="monitoring">

                    <div class="panel-header">

                        <div>
                            <h2>Equipment Status Overview</h2>
                            <p>Current equipment distribution</p>
                        </div>

                    </div>

                    <div class="chart-content">

                        <div class="chart-row">
                            <span>Operational</span>

                            <div class="progress-track">
                                <div
                                    class="progress-fill green"
                                    style="width: <?= $totalEquipment > 0 ? ($operational / $totalEquipment) * 100 : 0 ?>%"
                                ></div>
                            </div>

                            <strong><?= $operational ?></strong>
                        </div>

                        <div class="chart-row">
                            <span>Attention</span>

                            <div class="progress-track">
                                <div
                                    class="progress-fill orange"
                                    style="width: <?= $totalEquipment > 0 ? ($attention / $totalEquipment) * 100 : 0 ?>%"
                                ></div>
                            </div>

                            <strong><?= $attention ?></strong>
                        </div>

                        <div class="chart-row">
                            <span>Maintenance</span>

                            <div class="progress-track">
                                <div
                                    class="progress-fill purple"
                                    style="width: <?= $totalEquipment > 0 ? ($maintenance / $totalEquipment) * 100 : 0 ?>%"
                                ></div>
                            </div>

                            <strong><?= $maintenance ?></strong>
                        </div>

                    </div>

                    <p class="chart-note">
                        Based on demonstration equipment records.
                    </p>

                </article>


                <article class="content-panel" id="maintenance">

                    <div class="panel-header">

                        <div>
                            <h2>Technical Activity</h2>
                            <p>Recent recorded events</p>
                        </div>

                        <span class="live-label">DEMO LOG</span>

                    </div>

                    <div class="activity-list">

                        <?php if (count($activities) === 0): ?>

                            <p class="empty-message">No recent maintenance records.</p>

                        <?php else: ?>

                            <?php foreach ($activities as $activity): ?>

                                <div class="activity-item">

                                    <div class="activity-marker <?= $escape($activity["type"]) ?>">
                                    </div>

                                    <div class="activity-description">

                                        <strong>
                                            <?= $escape($activity["title"]) ?>
                                        </strong>

                                        <p>
                                            <?= $escape($activity["description"]) ?>
                                        </p>

                                    </div>

                                    <span class="activity-time">
                                        <?= $escape($activity["time"]) ?>
                                    </span>

                                </div>

                            <?php endforeach; ?>

                        <?php endif; ?>

                    </div>

                </article>

            </section>


            <footer class="page-footer">

                <span>BioTech Monitor © 2026</span>

                <span>
                    Educational simulation · Not connected to clinical devices
                </span>

            </footer>

        </div>

    </main>

</div>

<script src="assets/js/app.js?v=2"></script>

</body>
</html>