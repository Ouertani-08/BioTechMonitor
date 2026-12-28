<?php
$isEquipmentPage = basename($_SERVER["SCRIPT_NAME"] ?? "") === "equipment.php";
$equipmentSectionLink = $isEquipmentPage ? "index.php#equipment" : "#equipment";
$monitoringLink = $isEquipmentPage ? "index.php#monitoring" : "#monitoring";
$maintenanceLink = $isEquipmentPage ? "index.php#maintenance" : "#maintenance";
$faultsLink = $isEquipmentPage ? "index.php#faults" : "#faults";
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

        <a href="index.php" class="nav-item <?= $isEquipmentPage ? "" : "active" ?>">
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

        <a href="<?= $monitoringLink ?>" class="nav-item">
            <span class="nav-icon">⌁</span>
            Monitoraggio
        </a>

        <a href="<?= $maintenanceLink ?>" class="nav-item">
            <span class="nav-icon">⚙</span>
            Manutenzioni
        </a>

        <a href="<?= $faultsLink ?>" class="nav-item">
            <span class="nav-icon">⚠</span>
            Segnalazioni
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