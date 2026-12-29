<?php

declare(strict_types=1);

require __DIR__ . "/../app/config/database.php";

$assetCode = $argv[1] ?? "";
if (!is_string($assetCode) || !preg_match('/^BTM-E2E-[A-F0-9]{12}$/', $assetCode)) {
    fwrite(STDERR, "Invalid test equipment code.\n");
    exit(2);
}

$deleteQuery = $pdo->prepare("DELETE FROM equipment WHERE asset_code = :asset_code");
$deleteQuery->execute(["asset_code" => $assetCode]);

if ($deleteQuery->rowCount() > 1) {
    fwrite(STDERR, "Unexpected number of test rows removed.\n");
    exit(3);
}
