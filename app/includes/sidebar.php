<?php
$currentPage = basename($_SERVER["SCRIPT_NAME"] ?? "");
$isEquipmentPage = $currentPage === "equipment.php";
$isMaintenancePage = $currentPage === "maintenance.php";
$isFaultsPage = $currentPage === "faults.php";
$isMonitoringPage = $currentPage === "monitoring.php";
$isReportsPage = $currentPage === "reports.php";
$isModulePage = $isEquipmentPage || $isMaintenancePage || $isFaultsPage || $isMonitoringPage || $isReportsPage;
$equipmentSectionLink = $isModulePage ? "index.php#equipment" : "#equipment";
$monitoringLink = $isModulePage ? "monitoring.php" : "#monitoring";
$maintenanceLink = $isModulePage ? "maintenance.php" : "#maintenance";
$faultsLink = "faults.php";
?>

<aside class="sidebar" id="sidebar">

    <div class="brand">
        <div class="brand-icon">+</div>
        <div class="brand-text">
            <h2>BioTech<span>Monitor</span></h2>
            <small>CLINICAL ENGINEERING</small>
        </div>
    </div>

    <div class="nav-label">WORKSPACE</div>

    <nav class="navigation">

        <a href="index.php" class="nav-item <?= $isModulePage ? "" : "active" ?>">
            <span class="nav-icon">▦</span>
            Dashboard
        </a>

        <a href="<?= $equipmentSectionLink ?>" class="nav-item">
            <span class="nav-icon">▣</span>
            Apparecchiature
        </a>

        <a href="equipment.php" class="nav-item <?= $isEquipmentPage ? "active" : "" ?>">
            <span class="nav-icon">✎</span>
            Gestione apparecchiature
        </a>

        <a href="<?= $monitoringLink ?>" class="nav-item <?= $isMonitoringPage ? "active" : "" ?>">
            <span class="nav-icon">⌁</span>
            Monitoraggio
        </a>

        <a href="<?= $maintenanceLink ?>" class="nav-item <?= $isMaintenancePage ? "active" : "" ?>">
            <span class="nav-icon">⚙</span>
            Manutenzioni
        </a>

        <a href="<?= $faultsLink ?>" class="nav-item <?= $isFaultsPage ? "active" : "" ?>">
            <span class="nav-icon">⚠</span>
            Segnalazioni
        </a>

        <a href="reports.php" class="nav-item <?= $isReportsPage ? "active" : "" ?>">
            <span class="nav-icon">▤</span>
            Analytics e report
        </a>

    </nav>

    <div class="sidebar-bottom">
        <div class="system-status">
            <span class="status-dot"></span>
            <div>
                <strong>System Online</strong>
                <small>Demo environment</small>
            </div>
        </div>

        <div class="sidebar-footer">
            BIOTECH MONITOR · v1.0.0
        </div>
    </div>

</aside>