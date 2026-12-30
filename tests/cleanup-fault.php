<?php

declare(strict_types=1);

require __DIR__ . "/../app/config/database.php";

$title = $argv[1] ?? "";
if (!is_string($title) || !preg_match('/^Playwright synthetic fault E2E [A-F0-9]{12}$/', $title)) {
    fwrite(STDERR, "Invalid test fault title.\n");
    exit(2);
}

$deleteQuery = $pdo->prepare("DELETE FROM fault_reports WHERE title = :title");
$deleteQuery->execute(["title" => $title]);

if ($deleteQuery->rowCount() > 1) {
    fwrite(STDERR, "Unexpected number of test fault rows removed.\n");
    exit(3);
}
