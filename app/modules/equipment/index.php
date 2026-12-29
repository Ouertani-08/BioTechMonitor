<?php

declare(strict_types=1);

require_once __DIR__ . "/../../config/database.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["equipment_csrf_token"])) {
    $_SESSION["equipment_csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["equipment_csrf_token"];
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
};
$statuses = ["Operational", "Attention", "Maintenance", "Out of Service"];
$statusClasses = [
    "Operational" => "operational",
    "Attention" => "attention",
    "Maintenance" => "maintenance",
    "Out of Service" => "attention",
];
$formData = [
    "asset_code" => "",
    "name" => "",
    "equipment_type" => "",
    "model" => "",
    "serial_number" => "",
    "manufacturer_id" => "",
    "department_id" => "",
    "installation_date" => "",
    "warranty_end" => "",
    "status" => "Operational",
];
$errors = [];
$editingId = null;
$flashMessage = $_SESSION["equipment_flash"] ?? null;
unset($_SESSION["equipment_flash"]);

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

$requestMethod = $_SERVER["REQUEST_METHOD"] ?? "GET";

if ($requestMethod === "POST") {
    $action = $readPostString("action");
    $submittedToken = $readPostString("csrf_token");

    if (!hash_equals($csrfToken, $submittedToken)) {
        $errors[] = "La sessione del modulo è scaduta. Ricarica la pagina e riprova.";
    } elseif ($action === "delete") {
        $deleteId = filter_var($readPostString("id"), FILTER_VALIDATE_INT);

        if ($deleteId === false || $deleteId < 1) {
            $_SESSION["equipment_flash"] = [
                "type" => "error",
                "text" => "Apparecchiatura non valida.",
            ];
        } else {
            try {
                $deleteQuery = $pdo->prepare("DELETE FROM equipment WHERE id = :id");
                $deleteQuery->execute(["id" => $deleteId]);

                $_SESSION["equipment_flash"] = [
                    "type" => $deleteQuery->rowCount() > 0 ? "success" : "error",
                    "text" => $deleteQuery->rowCount() > 0
                        ? "Apparecchiatura eliminata."
                        : "Apparecchiatura non trovata.",
                ];
            } catch (PDOException $exception) {
                if ($exception->getCode() !== "23000") {
                    throw $exception;
                }

                $_SESSION["equipment_flash"] = [
                    "type" => "error",
                    "text" => "Impossibile eliminare l'apparecchiatura: esistono manutenzioni, guasti o dati di monitoraggio collegati.",
                ];
            }

            header("Location: equipment.php", true, 303);
            exit;
        }
    } elseif ($action === "save") {
        foreach (array_keys($formData) as $field) {
            $formData[$field] = $readPostString($field);
        }

        $submittedId = $readPostString("id");
        if ($submittedId !== "") {
            $validatedId = filter_var($submittedId, FILTER_VALIDATE_INT);
            if ($validatedId === false || $validatedId < 1) {
                $errors[] = "Identificativo apparecchiatura non valido.";
            } else {
                $editingId = $validatedId;
            }
        }

        if ($formData["asset_code"] === "") {
            $errors[] = "Il codice cespite è obbligatorio.";
        } elseif ($characterLength($formData["asset_code"]) > 30) {
            $errors[] = "Il codice cespite può contenere al massimo 30 caratteri.";
        }

        if ($formData["name"] === "") {
            $errors[] = "Il nome è obbligatorio.";
        } elseif ($characterLength($formData["name"]) > 120) {
            $errors[] = "Il nome può contenere al massimo 120 caratteri.";
        }

        if ($formData["equipment_type"] === "") {
            $errors[] = "La tipologia è obbligatoria.";
        } elseif ($characterLength($formData["equipment_type"]) > 80) {
            $errors[] = "La tipologia può contenere al massimo 80 caratteri.";
        }

        foreach (["model" => 120, "serial_number" => 80] as $field => $limit) {
            if ($characterLength($formData[$field]) > $limit) {
                $errors[] = "Il campo " . ($field === "model" ? "modello" : "numero di serie")
                    . " può contenere al massimo " . $limit . " caratteri.";
            }
        }

        if (!in_array($formData["status"], $statuses, true)) {
            $errors[] = "Seleziona uno stato valido.";
        }

        foreach (["installation_date", "warranty_end"] as $dateField) {
            if (!$isValidDate($formData[$dateField])) {
                $errors[] = "Inserisci una data valida nel formato anno-mese-giorno.";
            }
        }

        $departmentId = filter_var($formData["department_id"], FILTER_VALIDATE_INT);
        if ($departmentId === false || $departmentId < 1) {
            $errors[] = "Seleziona un reparto.";
        } else {
            $departmentCheck = $pdo->prepare("SELECT id FROM departments WHERE id = :id");
            $departmentCheck->execute(["id" => $departmentId]);
            if (!$departmentCheck->fetchColumn()) {
                $errors[] = "Il reparto selezionato non esiste.";
            }
        }

        $manufacturerId = null;
        if ($formData["manufacturer_id"] !== "") {
            $manufacturerId = filter_var($formData["manufacturer_id"], FILTER_VALIDATE_INT);
            if ($manufacturerId === false || $manufacturerId < 1) {
                $errors[] = "Seleziona un produttore valido.";
            } else {
                $manufacturerCheck = $pdo->prepare("SELECT id FROM manufacturers WHERE id = :id");
                $manufacturerCheck->execute(["id" => $manufacturerId]);
                if (!$manufacturerCheck->fetchColumn()) {
                    $errors[] = "Il produttore selezionato non esiste.";
                }
            }
        }

        if ($editingId !== null) {
            $equipmentCheck = $pdo->prepare("SELECT id FROM equipment WHERE id = :id");
            $equipmentCheck->execute(["id" => $editingId]);
            if (!$equipmentCheck->fetchColumn()) {
                $errors[] = "L'apparecchiatura da modificare non esiste più.";
            }
        }

        if ($errors === []) {
            $values = [
                "asset_code" => $formData["asset_code"],
                "name" => $formData["name"],
                "equipment_type" => $formData["equipment_type"],
                "model" => $formData["model"] !== "" ? $formData["model"] : null,
                "serial_number" => $formData["serial_number"] !== "" ? $formData["serial_number"] : null,
                "manufacturer_id" => $manufacturerId,
                "department_id" => $departmentId,
                "installation_date" => $formData["installation_date"] !== ""
                    ? $formData["installation_date"]
                    : null,
                "warranty_end" => $formData["warranty_end"] !== "" ? $formData["warranty_end"] : null,
                "status" => $formData["status"],
            ];

            try {
                if ($editingId === null) {
                    $saveQuery = $pdo->prepare("
                        INSERT INTO equipment (
                            asset_code,
                            name,
                            equipment_type,
                            model,
                            serial_number,
                            manufacturer_id,
                            department_id,
                            installation_date,
                            warranty_end,
                            status
                        ) VALUES (
                            :asset_code,
                            :name,
                            :equipment_type,
                            :model,
                            :serial_number,
                            :manufacturer_id,
                            :department_id,
                            :installation_date,
                            :warranty_end,
                            :status
                        )
                    ");
                    $saveQuery->execute($values);
                    $successMessage = "Apparecchiatura aggiunta.";
                } else {
                    $values["id"] = $editingId;
                    $saveQuery = $pdo->prepare("
                        UPDATE equipment
                        SET
                            asset_code = :asset_code,
                            name = :name,
                            equipment_type = :equipment_type,
                            model = :model,
                            serial_number = :serial_number,
                            manufacturer_id = :manufacturer_id,
                            department_id = :department_id,
                            installation_date = :installation_date,
                            warranty_end = :warranty_end,
                            status = :status
                        WHERE id = :id
                    ");
                    $saveQuery->execute($values);
                    $successMessage = "Apparecchiatura aggiornata.";
                }

                $_SESSION["equipment_flash"] = [
                    "type" => "success",
                    "text" => $successMessage,
                ];
                header("Location: equipment.php", true, 303);
                exit;
            } catch (PDOException $exception) {
                if ($exception->getCode() !== "23000") {
                    throw $exception;
                }

                $errors[] = "Codice cespite o numero di serie già assegnato.";
            }
        }
    } else {
        $errors[] = "Azione non riconosciuta.";
    }
} else {
    $editValue = $_GET["edit"] ?? "";
    if (is_string($editValue) && $editValue !== "") {
        $validatedId = filter_var($editValue, FILTER_VALIDATE_INT);

        if ($validatedId === false || $validatedId < 1) {
            $errors[] = "Identificativo apparecchiatura non valido.";
        } else {
            $editingId = $validatedId;
            $editQuery = $pdo->prepare("
                SELECT
                    asset_code,
                    name,
                    equipment_type,
                    model,
                    serial_number,
                    manufacturer_id,
                    department_id,
                    installation_date,
                    warranty_end,
                    status
                FROM equipment
                WHERE id = :id
            ");
            $editQuery->execute(["id" => $editingId]);
            $record = $editQuery->fetch(PDO::FETCH_ASSOC);

            if ($record === false) {
                $editingId = null;
                $errors[] = "L'apparecchiatura richiesta non esiste.";
            } else {
                foreach ($formData as $field => $value) {
                    $formData[$field] = (string) ($record[$field] ?? "");
                }
            }
        }
    }
}

$departmentQuery = $pdo->query("SELECT id, name FROM departments ORDER BY name ASC");
$departments = $departmentQuery->fetchAll(PDO::FETCH_ASSOC);
$manufacturerQuery = $pdo->query("SELECT id, name FROM manufacturers ORDER BY name ASC");
$manufacturers = $manufacturerQuery->fetchAll(PDO::FETCH_ASSOC);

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
$equipmentList = $equipmentQuery->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione apparecchiature | BioTech Monitor</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-container">
    <?php include __DIR__ . "/../../includes/sidebar.php"; ?>

    <main class="main-content">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Apri navigazione">
                ☰
            </button>
            <div class="breadcrumb">
                Clinical Engineering / <strong>Gestione apparecchiature</strong>
            </div>
            <div class="topbar-right">
                <div class="environment">
                    <span class="status-dot"></span>
                    DEMO ENVIRONMENT
                </div>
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
                    <h1>Gestione apparecchiature</h1>
                    <p class="subtitle">Inserisci, aggiorna e consulta il registro delle apparecchiature demo.</p>
                </div>
                <div class="date-card">
                    <span>APPARECCHIATURE REGISTRATE</span>
                    <strong><?= count($equipmentList) ?></strong>
                    <small>Database biotech_monitor</small>
                </div>
            </section>

            <?php if ($flashMessage !== null): ?>
                <div class="form-message <?= $escape($flashMessage["type"]) ?>" role="status">
                    <?= $escape($flashMessage["text"]) ?>
                </div>
            <?php endif; ?>

            <?php if ($errors !== []): ?>
                <div class="form-message error" role="alert">
                    <strong>Controlla i dati inseriti:</strong>
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= $escape($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <section class="content-panel" id="equipment-form">
                <div class="panel-header">
                    <div>
                        <h2><?= $editingId === null ? "Nuova apparecchiatura" : "Modifica apparecchiatura" ?></h2>
                        <p>I campi con * sono obbligatori.</p>
                    </div>
                    <?php if ($editingId !== null): ?>
                        <a class="secondary-button" href="equipment.php">Annulla modifica</a>
                    <?php endif; ?>
                </div>

                <form method="post" action="equipment.php<?= $editingId !== null ? "?edit=" . (int) $editingId : "" ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= $editingId !== null ? (int) $editingId : "" ?>">

                    <div class="equipment-form-grid">
                        <div class="form-field">
                            <label for="asset_code">Codice cespite *</label>
                            <input id="asset_code" name="asset_code" maxlength="30" required value="<?= $escape($formData["asset_code"]) ?>">
                        </div>
                        <div class="form-field">
                            <label for="name">Nome apparecchiatura *</label>
                            <input id="name" name="name" maxlength="120" required value="<?= $escape($formData["name"]) ?>">
                        </div>
                        <div class="form-field">
                            <label for="equipment_type">Tipologia *</label>
                            <input id="equipment_type" name="equipment_type" maxlength="80" required value="<?= $escape($formData["equipment_type"]) ?>">
                        </div>
                        <div class="form-field">
                            <label for="model">Modello</label>
                            <input id="model" name="model" maxlength="120" value="<?= $escape($formData["model"]) ?>">
                        </div>
                        <div class="form-field">
                            <label for="serial_number">Numero di serie</label>
                            <input id="serial_number" name="serial_number" maxlength="80" value="<?= $escape($formData["serial_number"]) ?>">
                        </div>
                        <div class="form-field">
                            <label for="department_id">Reparto *</label>
                            <select id="department_id" name="department_id" required>
                                <option value="">Seleziona un reparto</option>
                                <?php foreach ($departments as $department): ?>
                                    <option
                                        value="<?= (int) $department["id"] ?>"
                                        <?= (string) $department["id"] === $formData["department_id"] ? "selected" : "" ?>
                                    ><?= $escape($department["name"]) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="manufacturer_id">Produttore</label>
                            <select id="manufacturer_id" name="manufacturer_id">
                                <option value="">Non specificato</option>
                                <?php foreach ($manufacturers as $manufacturer): ?>
                                    <option
                                        value="<?= (int) $manufacturer["id"] ?>"
                                        <?= (string) $manufacturer["id"] === $formData["manufacturer_id"] ? "selected" : "" ?>
                                    ><?= $escape($manufacturer["name"]) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="status">Stato *</label>
                            <select id="status" name="status" required>
                                <?php foreach ($statuses as $status): ?>
                                    <option value="<?= $escape($status) ?>" <?= $formData["status"] === $status ? "selected" : "" ?>>
                                        <?= $escape($status) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="installation_date">Data installazione</label>
                            <input id="installation_date" name="installation_date" type="date" value="<?= $escape($formData["installation_date"]) ?>">
                        </div>
                        <div class="form-field">
                            <label for="warranty_end">Fine garanzia</label>
                            <input id="warranty_end" name="warranty_end" type="date" value="<?= $escape($formData["warranty_end"]) ?>">
                        </div>
                    </div>

                    <div class="equipment-form-actions">
                        <button class="primary-button" type="submit">
                            <?= $editingId === null ? "Aggiungi apparecchiatura" : "Salva modifiche" ?>
                        </button>
                    </div>
                </form>
            </section>

            <section class="content-panel">
                <div class="panel-header">
                    <div>
                        <h2>Registro apparecchiature</h2>
                        <p>La ricerca e i filtri agiscono sui dati mostrati nella tabella.</p>
                    </div>
                    <span class="record-count"><?= count($equipmentList) ?> RECORD</span>
                </div>

                <div class="table-toolbar">
                    <input type="text" id="equipmentSearch" placeholder="Cerca codice, nome, seriale, reparto o produttore...">
                    <div class="filter-buttons">
                        <button class="filter-btn active" type="button" data-filter="all">Tutti</button>
                        <?php foreach ($statuses as $status): ?>
                            <button class="filter-btn" type="button" data-filter="<?= $escape($status) ?>">
                                <?= $escape($status) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="table-container">
                    <table class="equipment-management-table">
                        <thead>
                            <tr>
                                <th>CODICE / APPARECCHIATURA</th>
                                <th>SERIALE</th>
                                <th>REPARTO</th>
                                <th>PRODUTTORE</th>
                                <th>STATO</th>
                                <th>AZIONI</th>
                            </tr>
                        </thead>
                        <tbody id="equipmentTable">
                            <?php foreach ($equipmentList as $device): ?>
                                <?php
                                $statusClass = $statusClasses[$device["status"] ?? ""] ?? "unknown";
                                $deviceDetails = implode(" · ", array_filter(
                                    [$device["equipment_type"], $device["model"]],
                                    static function ($value): bool {
                                        return $value !== null && $value !== "";
                                    }
                                ));
                                ?>
                                <tr data-status="<?= $escape($device["status"]) ?>">
                                    <td>
                                        <div class="equipment-name">
                                            <strong><?= $escape($device["asset_code"]) ?> · <?= $escape($device["name"]) ?></strong>
                                            <small><?= $escape($deviceDetails) ?></small>
                                        </div>
                                    </td>
                                    <td class="serial"><?= $escape($device["serial_number"]) ?></td>
                                    <td><?= $escape($device["department_name"]) ?></td>
                                    <td><?= $escape($device["manufacturer_name"]) ?></td>
                                    <td>
                                        <span class="status-badge <?= $escape($statusClass) ?>">
                                            <span class="status-dot"></span>
                                            <?= $escape($device["status"]) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="equipment-row-actions">
                                            <a class="secondary-button" href="equipment.php?edit=<?= (int) $device["id"] ?>#equipment-form">Modifica</a>
                                            <form method="post" action="equipment.php" onsubmit="return confirm('Eliminare questa apparecchiatura?')" class="delete-form">
                                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int) $device["id"] ?>">
                                                <button class="danger-button" type="submit">Elimina</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p id="emptyMessage" class="empty-message" <?= $equipmentList === [] ? "" : "hidden" ?>>
                        <?= $equipmentList === [] ? "Nessuna apparecchiatura registrata." : "Nessuna apparecchiatura corrisponde alla ricerca." ?>
                    </p>
                </div>
            </section>

            <footer class="page-footer">
                <span>BioTech Monitor © 2026</span>
                <span>Educational simulation · Not connected to clinical devices</span>
            </footer>
        </div>
    </main>
</div>

<script src="assets/js/app.js?v=2"></script>
</body>
</html>
