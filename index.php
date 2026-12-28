<?php

// BioTech Monitor
// Clinical Engineering Management System

$equipment = [
    [
        "name" => "MRI Scanner",
        "model" => "MAGNETIC RESONANCE",
        "serial" => "RM-001",
        "department" => "Radiology",
        "status" => "Operational"
    ],
    [
        "name" => "CT Scanner",
        "model" => "COMPUTED TOMOGRAPHY",
        "serial" => "CT-002",
        "department" => "Radiology",
        "status" => "Attention"
    ],
    [
        "name" => "Ultrasound System",
        "model" => "DIAGNOSTIC ULTRASOUND",
        "serial" => "US-003",
        "department" => "Cardiology",
        "status" => "Operational"
    ],
    [
        "name" => "Digital X-Ray",
        "model" => "RADIOGRAPHY SYSTEM",
        "serial" => "XR-004",
        "department" => "Radiology",
        "status" => "Maintenance"
    ]
];

$totalEquipment = count($equipment);

$operational = 0;
$attention = 0;
$maintenance = 0;

foreach ($equipment as $device) {

    if ($device["status"] === "Operational") {
        $operational++;
    }

    if ($device["status"] === "Attention") {
        $attention++;
    }

    if ($device["status"] === "Maintenance") {
        $maintenance++;
    }
}

$activities = [
    [
        "title" => "MRI Scanner inspection",
        "description" => "Routine inspection recorded",
        "time" => "09:30",
        "type" => "success"
    ],
    [
        "title" => "CT Scanner alert",
        "description" => "Simulated anomaly detected",
        "time" => "10:15",
        "type" => "warning"
    ],
    [
        "title" => "Digital X-Ray maintenance",
        "description" => "Scheduled maintenance",
        "time" => "11:00",
        "type" => "info"
    ]
];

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
                                    data-status="<?= htmlspecialchars($device["status"]) ?>"
                                >

                                    <td>
                                        <div class="equipment-name">

                                            <strong>
                                                <?= htmlspecialchars($device["name"]) ?>
                                            </strong>

                                            <small>
                                                <?= htmlspecialchars($device["model"]) ?>
                                            </small>

                                        </div>
                                    </td>

                                    <td class="serial">
                                        <?= htmlspecialchars($device["serial"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($device["department"]) ?>
                                    </td>

                                    <td>

                                        <span class="status-badge <?= strtolower($device["status"]) ?>">

                                            <span class="status-dot"></span>

                                            <?= htmlspecialchars($device["status"]) ?>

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
                                    style="width: <?= ($operational / $totalEquipment) * 100 ?>%"
                                ></div>
                            </div>

                            <strong><?= $operational ?></strong>
                        </div>

                        <div class="chart-row">
                            <span>Attention</span>

                            <div class="progress-track">
                                <div
                                    class="progress-fill orange"
                                    style="width: <?= ($attention / $totalEquipment) * 100 ?>%"
                                ></div>
                            </div>

                            <strong><?= $attention ?></strong>
                        </div>

                        <div class="chart-row">
                            <span>Maintenance</span>

                            <div class="progress-track">
                                <div
                                    class="progress-fill purple"
                                    style="width: <?= ($maintenance / $totalEquipment) * 100 ?>%"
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

                        <?php foreach ($activities as $activity): ?>

                            <div class="activity-item">

                                <div class="activity-marker <?= $activity["type"] ?>">
                                </div>

                                <div class="activity-description">

                                    <strong>
                                        <?= htmlspecialchars($activity["title"]) ?>
                                    </strong>

                                    <p>
                                        <?= htmlspecialchars($activity["description"]) ?>
                                    </p>

                                </div>

                                <span class="activity-time">
                                    <?= htmlspecialchars($activity["time"]) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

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

<script src="assets/js/app.js"></script>

</body>
</html>