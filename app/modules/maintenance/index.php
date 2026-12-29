<?php

declare(strict_types=1);

require_once __DIR__ . "/../../config/database.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["maintenance_csrf_token"])) {
    $_SESSION["maintenance_csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["maintenance_csrf_token"];
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
};
$maintenanceTypes = ["Preventive", "Corrective", "Inspection"];
$maintenanceStatuses = ["Scheduled", "In Progress", "Completed", "Cancelled"];
$formData = [
    "equipment_id" => "",
    "maintenance_type" => "Preventive",
    "description" => "",
    "scheduled_date" => "",
    "completed_date" => "",
    "technician" => "",
    "status" => "Scheduled",
];
$errors = [];
$editingId = null;
$flashMessage = $_SESSION["maintenance_flash"] ?? null;
unset($_SESSION["maintenance_flash"]);

$readPostString = static function (string $key): string {
    $value = $_POST[$key] ?? "";
    return is_string($value) ? trim($value) : "";
};
$isValidDate = static function (string $value): bool {
    if ($value === "") {
        return true;
    }

    $date = DateTimeImmutable::createFromFormat("!Y-m-d", $value);
    return $date !== false && $date->format("Y-m-d") === $value;
};
$characterLength = static function (string $value): int {
    return function_exists("mb_strlen") ? mb_strlen($value, "UTF-8") : strlen($value);
};

if (($_SERVER["REQUEST_METHOD"] ?? "GET") === "POST") {
    $submittedToken = $readPostString("csrf_token");
    $action = $readPostString("action");

    if (!hash_equals($csrfToken, $submittedToken)) {
        $errors[] = "La sessione del modulo è scaduta. Ricarica la pagina e riprova.";
    } elseif ($action !== "save") {
        $errors[] = "Azione non riconosciuta.";
    } else {
        foreach (array_keys($formData) as $field) {
            $formData[$field] = $readPostString($field);
        }

        $submittedId = $readPostString("id");
        if ($submittedId !== "") {
            $validatedId = filter_var($submittedId, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[] = "Identificativo manutenzione non valido.";
            } else {
                $editingId = $validatedId;
            }
        }

        $equipmentId = filter_var($formData["equipment_id"], FILTER_VALIDATE_INT);
        if ($equipmentId === false || $equipmentId < 1) {
            $errors[] = "Seleziona un'apparecchiatura.";
        } else {
            $equipmentCheck = $pdo->prepare("SELECT id FROM equipment WHERE id = :id");
            $equipmentCheck->execute(["id" => $equipmentId]);
            if (!$equipmentCheck->fetchColumn()) {
                $errors[] = "L'apparecchiatura selezionata non esiste.";
            }
        }

        if (!in_array($formData["maintenance_type"], $maintenanceTypes, true)) {
            $errors[] = "Seleziona un tipo di manutenzione valido.";
        }
        if (!in_array($formData["status"], $maintenanceStatuses, true)) {
            $errors[] = "Seleziona uno stato valido.";
        }
        if ($formData["description"] === "") {
            $errors[] = "La descrizione è obbligatoria.";
        } elseif (strlen($formData["description"]) > 65535) {
            $errors[] = "La descrizione supera la dimensione consentita.";
        }
        if ($characterLength($formData["technician"]) > 120) {
            $errors[] = "Il tecnico può contenere al massimo 120 caratteri.";
        }
        foreach (["scheduled_date", "completed_date"] as $dateField) {
            if (!$isValidDate($formData[$dateField])) {
                $errors[] = "Inserisci le date nel formato anno-mese-giorno.";
            }
        }
        if ($editingId !== null) {
            $recordCheck = $pdo->prepare("SELECT id FROM maintenance WHERE id = :id");
            $recordCheck->execute(["id" => $editingId]);
            if (!$recordCheck->fetchColumn()) {
                $errors[] = "La manutenzione da modificare non esiste più.";
            }
        }

        if ($errors === []) {
            $values = [
                "equipment_id" => $equipmentId,
                "maintenance_type" => $formData["maintenance_type"],
                "description" => $formData["description"],
                "scheduled_date" => $formData["scheduled_date"] !== ""
                    ? $formData["scheduled_date"]
                    : null,
                "completed_date" => $formData["completed_date"] !== ""
                    ? $formData["completed_date"]
                    : null,
                "technician" => $formData["technician"] !== "" ? $formData["technician"] : null,
                "status" => $formData["status"],
            ];

            try {
                if ($editingId === null) {
                    $saveQuery = $pdo->prepare("
                        INSERT INTO maintenance (
                            equipment_id,
                            maintenance_type,
                            description,
                            scheduled_date,
                            completed_date,
                            technician,
                            status
                        ) VALUES (
                            :equipment_id,
                            :maintenance_type,
                            :description,
                            :scheduled_date,
                            :completed_date,
                            :technician,
                            :status
                        )
                    ");
                    $saveQuery->execute($values);
                    $successMessage = "Manutenzione registrata.";
                } else {
                    $values["id"] = $editingId;
                    $saveQuery = $pdo->prepare("
                        UPDATE maintenance
                        SET
                            equipment_id = :equipment_id,
                            maintenance_type = :maintenance_type,
                            description = :description,
                            scheduled_date = :scheduled_date,
                            completed_date = :completed_date,
                            technician = :technician,
                            status = :status
                        WHERE id = :id
                    ");
                    $saveQuery->execute($values);
                    $successMessage = "Manutenzione aggiornata.";
                }

                $_SESSION["maintenance_flash"] = [
                    "type" => "success",
                    "text" => $successMessage,
                ];
                header("Location: maintenance.php", true, 303);
                exit;
            } catch (PDOException $exception) {
                if ($exception->getCode() !== "23000") {
                    throw $exception;
                }

                $errors[] = "Il riferimento all'apparecchiatura non è più valido.";
            }
        }
    }
} else {
    $editValue = $_GET["edit"] ?? "";
    if (is_string($editValue) && $editValue !== "") {
        $validatedId = filter_var($editValue, FILTER_VALIDATE_INT);
        if ($validatedId === false || $validatedId < 1) {
            $errors[] = "Identificativo manutenzione non valido.";
        } else {
            $editingId = $validatedId;
            $editQuery = $pdo->prepare("
                SELECT
                    equipment_id,
                    maintenance_type,
                    description,
                    scheduled_date,
                    completed_date,
                    technician,
                    status
                FROM maintenance
                WHERE id = :id
            ");
            $editQuery->execute(["id" => $editingId]);
            $record = $editQuery->fetch(PDO::FETCH_ASSOC);

            if ($record === false) {
                $editingId = null;
                $errors[] = "La manutenzione richiesta non esiste.";
            } else {
                foreach ($formData as $field => $value) {
                    $formData[$field] = (string) ($record[$field] ?? "");
                }
            }
        }
    }
}

$equipmentQuery = $pdo->query("
    SELECT id, asset_code, name
    FROM equipment
    ORDER BY asset_code ASC
");
$equipmentList = $equipmentQuery->fetchAll(PDO::FETCH_ASSOC);

$maintenanceQuery = $pdo->query("
    SELECT
        m.id,
        m.maintenance_type,
        m.description,
        m.scheduled_date,
        m.completed_date,
        m.technician,
        m.status,
        e.asset_code,
        e.name AS equipment_name
    FROM maintenance m
    INNER JOIN equipment e ON e.id = m.equipment_id
    ORDER BY m.created_at DESC, m.id DESC
");
$maintenanceList = $maintenanceQuery->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manutenzioni | BioTech Monitor</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-container">
    <?php include __DIR__ . "/../../includes/sidebar.php"; ?>

    <main class="main-content">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Apri navigazione">☰</button>
            <div class="breadcrumb">Clinical Engineering / <strong>Manutenzioni</strong></div>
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
                    <p class="eyebrow">CLINICAL ENGINEERING WORKSPACE</p>
                    <h1>Registro manutenzioni</h1>
                    <p class="subtitle">Pianifica e aggiorna gli interventi dimostrativi sulle apparecchiature.</p>
                </div>
                <div class="date-card">
                    <span>INTERVENTI REGISTRATI</span>
                    <strong><?= count($maintenanceList) ?></strong>
                    <small>Storico conservato</small>
                </div>
            </section>

            <?php if ($flashMessage !== null): ?>
                <div class="form-message <?= $escape($flashMessage["type"]) ?>" role="status"><?= $escape($flashMessage["text"]) ?></div>
            <?php endif; ?>
            <?php if ($errors !== []): ?>
                <div class="form-message error" role="alert">
                    <strong>Controlla i dati inseriti:</strong>
                    <ul><?php foreach ($errors as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <section class="content-panel" id="maintenance-form">
                <div class="panel-header">
                    <div>
                        <h2><?= $editingId === null ? "Nuova manutenzione" : "Modifica manutenzione" ?></h2>
                        <p>I record manutenzione vengono mantenuti come storico e non sono eliminabili da questa pagina.</p>
                    </div>
                    <?php if ($editingId !== null): ?><a class="secondary-button" href="maintenance.php">Annulla modifica</a><?php endif; ?>
                </div>

                <form method="post" action="maintenance.php<?= $editingId !== null ? "?edit=" . (int) $editingId : "" ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= $editingId !== null ? (int) $editingId : "" ?>">
                    <div class="management-form-grid">
                        <div class="form-field">
                            <label for="equipment_id">Apparecchiatura *</label>
                            <select id="equipment_id" name="equipment_id" required>
                                <option value="">Seleziona un'apparecchiatura</option>
                                <?php foreach ($equipmentList as $equipment): ?>
                                    <option value="<?= (int) $equipment["id"] ?>" <?= (string) $equipment["id"] === $formData["equipment_id"] ? "selected" : "" ?>>
                                        <?= $escape($equipment["asset_code"] . " · " . $equipment["name"]) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="maintenance_type">Tipo intervento *</label>
                            <select id="maintenance_type" name="maintenance_type" required>
                                <?php foreach ($maintenanceTypes as $type): ?>
                                    <option value="<?= $escape($type) ?>" <?= $formData["maintenance_type"] === $type ? "selected" : "" ?>><?= $escape($type) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="status">Stato *</label>
                            <select id="status" name="status" required>
                                <?php foreach ($maintenanceStatuses as $status): ?>
                                    <option value="<?= $escape($status) ?>" <?= $formData["status"] === $status ? "selected" : "" ?>><?= $escape($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="technician">Tecnico</label>
                            <input id="technician" name="technician" maxlength="120" value="<?= $escape($formData["technician"]) ?>">
                        </div>
                        <div class="form-field">
                            <label for="scheduled_date">Data pianificata</label>
                            <input id="scheduled_date" name="scheduled_date" type="date" value="<?= $escape($formData["scheduled_date"]) ?>">
                        </div>
                        <div class="form-field">
                            <label for="completed_date">Data completamento</label>
                            <input id="completed_date" name="completed_date" type="date" value="<?= $escape($formData["completed_date"]) ?>">
                        </div>
                        <div class="form-field management-form-wide">
                            <label for="description">Descrizione *</label>
                            <textarea id="description" name="description" rows="3" maxlength="65535" required><?= $escape($formData["description"]) ?></textarea>
                        </div>
                    </div>
                    <div class="management-form-actions">
                        <button class="primary-button" type="submit"><?= $editingId === null ? "Registra manutenzione" : "Salva modifiche" ?></button>
                    </div>
                </form>
            </section>

            <section class="content-panel">
                <div class="panel-header">
                    <div><h2>Storico interventi</h2><p>Ricerca testuale e filtri per stato.</p></div>
                    <span class="record-count"><?= count($maintenanceList) ?> RECORD</span>
                </div>
                <div class="table-toolbar">
                    <input type="text" id="equipmentSearch" placeholder="Cerca apparecchiatura, tecnico o descrizione...">
                    <div class="filter-buttons">
                        <button class="filter-btn active" type="button" data-filter="all">Tutti</button>
                        <?php foreach ($maintenanceStatuses as $status): ?>
                            <button class="filter-btn" type="button" data-filter="<?= $escape($status) ?>"><?= $escape($status) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="table-container">
                    <table class="management-table">
                        <thead>
                            <tr><th>APPARECCHIATURA</th><th>TIPO</th><th>DESCRIZIONE</th><th>TECNICO</th><th>PIANIFICATA</th><th>STATO</th><th>AZIONI</th></tr>
                        </thead>
                        <tbody id="equipmentTable">
                            <?php foreach ($maintenanceList as $record): ?>
                                <tr data-status="<?= $escape($record["status"]) ?>">
                                    <td><strong><?= $escape($record["asset_code"]) ?></strong><small class="table-subtext"><?= $escape($record["equipment_name"]) ?></small></td>
                                    <td><?= $escape($record["maintenance_type"]) ?></td>
                                    <td><?= $escape($record["description"]) ?></td>
                                    <td><?= $escape($record["technician"]) ?></td>
                                    <td><?= $escape($record["scheduled_date"]) ?></td>
                                    <td><span class="record-status"><?= $escape($record["status"]) ?></span></td>
                                    <td><a class="secondary-button" href="maintenance.php?edit=<?= (int) $record["id"] ?>#maintenance-form">Modifica</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p id="emptyMessage" class="empty-message" <?= $maintenanceList === [] ? "" : "hidden" ?>>
                        <?= $maintenanceList === [] ? "Nessuna manutenzione registrata." : "Nessun intervento corrisponde alla ricerca." ?>
                    </p>
                </div>
            </section>

            <footer class="page-footer"><span>BioTech Monitor © 2026</span><span>Educational simulation · Not connected to clinical devices</span></footer>
        </div>
    </main>
</div>
<script src="assets/js/app.js?v=2"></script>
</body>
</html>
