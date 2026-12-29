<?php

declare(strict_types=1);

require_once __DIR__ . "/../../config/database.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION["faults_csrf_token"])) {
    $_SESSION["faults_csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["faults_csrf_token"];
$escape = static function ($value): string {
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
};
$priorities = ["Low", "Medium", "High", "Critical"];
$faultStatuses = ["Open", "Under Investigation", "Resolved", "Closed"];
$formData = [
    "equipment_id" => "",
    "title" => "",
    "description" => "",
    "priority" => "Medium",
    "status" => "Open",
    "reported_by" => "",
    "resolved_at" => "",
];
$errors = [];
$editingId = null;
$flashMessage = $_SESSION["faults_flash"] ?? null;
unset($_SESSION["faults_flash"]);

$readPostString = static function (string $key): string {
    $value = $_POST[$key] ?? "";
    return is_string($value) ? trim($value) : "";
};
$characterLength = static function (string $value): int {
    return function_exists("mb_strlen") ? mb_strlen($value, "UTF-8") : strlen($value);
};
$isValidDateTime = static function (string $value): bool {
    if ($value === "") {
        return true;
    }

    $dateTime = DateTimeImmutable::createFromFormat("!Y-m-d\TH:i", $value);
    return $dateTime !== false && $dateTime->format("Y-m-d\TH:i") === $value;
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
                $errors[] = "Identificativo segnalazione non valido.";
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

        if ($formData["title"] === "") {
            $errors[] = "Il titolo è obbligatorio.";
        } elseif ($characterLength($formData["title"]) > 150) {
            $errors[] = "Il titolo può contenere al massimo 150 caratteri.";
        }
        if ($formData["description"] !== "" && strlen($formData["description"]) > 65535) {
            $errors[] = "La descrizione supera la dimensione consentita.";
        }
        if ($formData["reported_by"] !== "" && $characterLength($formData["reported_by"]) > 120) {
            $errors[] = "Il nominativo può contenere al massimo 120 caratteri.";
        }
        if (!in_array($formData["priority"], $priorities, true)) {
            $errors[] = "Seleziona una priorità valida.";
        }
        if (!in_array($formData["status"], $faultStatuses, true)) {
            $errors[] = "Seleziona uno stato valido.";
        }
        if (!$isValidDateTime($formData["resolved_at"])) {
            $errors[] = "Inserisci una data di risoluzione valida.";
        }
        if ($editingId !== null) {
            $recordCheck = $pdo->prepare("SELECT id FROM fault_reports WHERE id = :id");
            $recordCheck->execute(["id" => $editingId]);
            if (!$recordCheck->fetchColumn()) {
                $errors[] = "La segnalazione da modificare non esiste più.";
            }
        }

        if ($errors === []) {
            $resolvedAt = $formData["resolved_at"] !== ""
                ? str_replace("T", " ", $formData["resolved_at"]) . ":00"
                : null;
            $values = [
                "equipment_id" => $equipmentId,
                "title" => $formData["title"],
                "description" => $formData["description"] !== "" ? $formData["description"] : null,
                "priority" => $formData["priority"],
                "status" => $formData["status"],
                "reported_by" => $formData["reported_by"] !== "" ? $formData["reported_by"] : null,
                "resolved_at" => $resolvedAt,
            ];

            try {
                if ($editingId === null) {
                    $saveQuery = $pdo->prepare("
                        INSERT INTO fault_reports (
                            equipment_id,
                            title,
                            description,
                            priority,
                            status,
                            reported_by,
                            resolved_at
                        ) VALUES (
                            :equipment_id,
                            :title,
                            :description,
                            :priority,
                            :status,
                            :reported_by,
                            :resolved_at
                        )
                    ");
                    $saveQuery->execute($values);
                    $successMessage = "Segnalazione registrata.";
                } else {
                    $values["id"] = $editingId;
                    $saveQuery = $pdo->prepare("
                        UPDATE fault_reports
                        SET
                            equipment_id = :equipment_id,
                            title = :title,
                            description = :description,
                            priority = :priority,
                            status = :status,
                            reported_by = :reported_by,
                            resolved_at = :resolved_at
                        WHERE id = :id
                    ");
                    $saveQuery->execute($values);
                    $successMessage = "Segnalazione aggiornata.";
                }

                $_SESSION["faults_flash"] = [
                    "type" => "success",
                    "text" => $successMessage,
                ];
                header("Location: faults.php", true, 303);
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
            $errors[] = "Identificativo segnalazione non valido.";
        } else {
            $editingId = $validatedId;
            $editQuery = $pdo->prepare("
                SELECT
                    equipment_id,
                    title,
                    description,
                    priority,
                    status,
                    reported_by,
                    resolved_at
                FROM fault_reports
                WHERE id = :id
            ");
            $editQuery->execute(["id" => $editingId]);
            $record = $editQuery->fetch(PDO::FETCH_ASSOC);

            if ($record === false) {
                $editingId = null;
                $errors[] = "La segnalazione richiesta non esiste.";
            } else {
                foreach ($formData as $field => $value) {
                    $formData[$field] = (string) ($record[$field] ?? "");
                }
                if ($formData["resolved_at"] !== "") {
                    $formData["resolved_at"] = str_replace(" ", "T", substr($formData["resolved_at"], 0, 16));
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

$faultQuery = $pdo->query("
    SELECT
        f.id,
        f.title,
        f.description,
        f.priority,
        f.status,
        f.reported_by,
        f.reported_at,
        f.resolved_at,
        e.asset_code,
        e.name AS equipment_name
    FROM fault_reports f
    INNER JOIN equipment e ON e.id = f.equipment_id
    ORDER BY f.reported_at DESC, f.id DESC
");
$faultList = $faultQuery->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Segnalazioni guasti | BioTech Monitor</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="app-container">
    <?php include __DIR__ . "/../../includes/sidebar.php"; ?>

    <main class="main-content">
        <header class="topbar">
            <button class="menu-toggle" id="menuToggle" type="button" aria-label="Apri navigazione">☰</button>
            <div class="breadcrumb">Clinical Engineering / <strong>Segnalazioni guasti</strong></div>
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
                    <h1>Segnalazioni guasti</h1>
                    <p class="subtitle">Registra e aggiorna le segnalazioni dimostrative senza cancellarne lo storico.</p>
                </div>
                <div class="date-card">
                    <span>SEGNALAZIONI REGISTRATE</span>
                    <strong><?= count($faultList) ?></strong>
                    <small>Priorità e stato correnti</small>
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

            <section class="content-panel" id="fault-form">
                <div class="panel-header">
                    <div>
                        <h2><?= $editingId === null ? "Nuova segnalazione" : "Modifica segnalazione" ?></h2>
                        <p>La data di segnalazione viene generata dal database; i record non vengono eliminati.</p>
                    </div>
                    <?php if ($editingId !== null): ?><a class="secondary-button" href="faults.php">Annulla modifica</a><?php endif; ?>
                </div>

                <form method="post" action="faults.php<?= $editingId !== null ? "?edit=" . (int) $editingId : "" ?>">
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="id" value="<?= $editingId !== null ? (int) $editingId : "" ?>">
                    <div class="management-form-grid">
                        <div class="form-field management-form-wide">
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
                        <div class="form-field management-form-wide">
                            <label for="title">Titolo *</label>
                            <input id="title" name="title" maxlength="150" required value="<?= $escape($formData["title"]) ?>">
                        </div>
                        <div class="form-field">
                            <label for="priority">Priorità *</label>
                            <select id="priority" name="priority" required>
                                <?php foreach ($priorities as $priority): ?>
                                    <option value="<?= $escape($priority) ?>" <?= $formData["priority"] === $priority ? "selected" : "" ?>><?= $escape($priority) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="status">Stato *</label>
                            <select id="status" name="status" required>
                                <?php foreach ($faultStatuses as $status): ?>
                                    <option value="<?= $escape($status) ?>" <?= $formData["status"] === $status ? "selected" : "" ?>><?= $escape($status) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label for="reported_by">Segnalato da</label>
                            <input id="reported_by" name="reported_by" maxlength="120" value="<?= $escape($formData["reported_by"]) ?>">
                        </div>
                        <div class="form-field">
                            <label for="resolved_at">Data risoluzione</label>
                            <input id="resolved_at" name="resolved_at" type="datetime-local" value="<?= $escape($formData["resolved_at"]) ?>">
                        </div>
                        <div class="form-field management-form-wide">
                            <label for="description">Descrizione</label>
                            <textarea id="description" name="description" rows="3" maxlength="65535"><?= $escape($formData["description"]) ?></textarea>
                        </div>
                    </div>
                    <div class="management-form-actions">
                        <button class="primary-button" type="submit"><?= $editingId === null ? "Registra segnalazione" : "Salva modifiche" ?></button>
                    </div>
                </form>
            </section>

            <section class="content-panel">
                <div class="panel-header">
                    <div><h2>Registro segnalazioni</h2><p>Ricerca e filtri per stato.</p></div>
                    <span class="record-count"><?= count($faultList) ?> RECORD</span>
                </div>
                <div class="table-toolbar">
                    <input type="text" id="equipmentSearch" placeholder="Cerca apparecchiatura, titolo o segnalante...">
                    <div class="filter-buttons">
                        <button class="filter-btn active" type="button" data-filter="all">Tutti</button>
                        <?php foreach ($faultStatuses as $status): ?>
                            <button class="filter-btn" type="button" data-filter="<?= $escape($status) ?>"><?= $escape($status) ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="table-container">
                    <table class="management-table">
                        <thead>
                            <tr><th>APPARECCHIATURA</th><th>SEGNALAZIONE</th><th>PRIORITÀ</th><th>STATO</th><th>SEGNALATO DA</th><th>DATA</th><th>RISOLTO IL</th><th>AZIONI</th></tr>
                        </thead>
                        <tbody id="equipmentTable">
                            <?php foreach ($faultList as $fault): ?>
                                <tr data-status="<?= $escape($fault["status"]) ?>">
                                    <td><strong><?= $escape($fault["asset_code"]) ?></strong><small class="table-subtext"><?= $escape($fault["equipment_name"]) ?></small></td>
                                    <td><strong><?= $escape($fault["title"]) ?></strong><small class="table-subtext"><?= $escape($fault["description"]) ?></small></td>
                                    <td><span class="record-status priority-<?= strtolower($escape($fault["priority"])) ?>"><?= $escape($fault["priority"]) ?></span></td>
                                    <td><span class="record-status"><?= $escape($fault["status"]) ?></span></td>
                                    <td><?= $escape($fault["reported_by"]) ?></td>
                                    <td><?= $escape($fault["reported_at"]) ?></td>
                                    <td><?= $escape($fault["resolved_at"]) ?></td>
                                    <td><a class="secondary-button" href="faults.php?edit=<?= (int) $fault["id"] ?>#fault-form">Modifica</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <p id="emptyMessage" class="empty-message" <?= $faultList === [] ? "" : "hidden" ?>>
                        <?= $faultList === [] ? "Nessuna segnalazione registrata." : "Nessuna segnalazione corrisponde alla ricerca." ?>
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
