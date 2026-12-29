<?php

declare(strict_types=1);

require __DIR__ . "/../app/config/database.php";

$logId = filter_var($argv[1] ?? null, FILTER_VALIDATE_INT);
$parameterCode = $argv[2] ?? "";
if ($logId === false || $logId === null || $logId < 1
    || !is_string($parameterCode)
    || !preg_match('/^E2E_[A-F0-9]{12}$/', $parameterCode)) {
    fwrite(STDERR, "Invalid test monitoring log identity.\n");
    exit(2);
}

$deleteQuery = $pdo->prepare("
    DELETE FROM monitoring_logs
    WHERE id = :id
      AND parameter_code = :parameter_code
");
$deleteQuery->execute([
    "id" => $logId,
    "parameter_code" => $parameterCode,
]);

if ($deleteQuery->rowCount() !== 1) {
    fwrite(STDERR, "The expected test monitoring log was not removed.\n");
    exit(3);
}
