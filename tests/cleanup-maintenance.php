<?php

declare(strict_types=1);

require __DIR__ . "/../app/config/database.php";

$description = $argv[1] ?? "";
if (!is_string($description) || !preg_match('/^Playwright synthetic maintenance E2E [A-F0-9]{12}$/', $description)) {
    fwrite(STDERR, "Invalid test maintenance description.\n");
    exit(2);
}

$deleteQuery = $pdo->prepare("DELETE FROM maintenance WHERE description = :description");
$deleteQuery->execute(["description" => $description]);

if ($deleteQuery->rowCount() > 1) {
    fwrite(STDERR, "Unexpected number of test maintenance rows removed.\n");
    exit(3);
}
