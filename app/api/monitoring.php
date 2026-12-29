<?php

declare(strict_types=1);

require_once __DIR__ . "/../config/database.php";

header("Content-Type: application/json; charset=utf-8");

$respond = static function (int $statusCode, array $body): void {
    http_response_code($statusCode);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
};

$expectedToken = getenv("BTM_SIMULATOR_TOKEN");
if (!is_string($expectedToken) || $expectedToken === "") {
    $respond(503, ["error" => "Simulator API token is not configured."]);
}

$authorization = $_SERVER["HTTP_AUTHORIZATION"]
    ?? $_SERVER["REDIRECT_HTTP_AUTHORIZATION"]
    ?? "";
if ($authorization === "" && function_exists("getallheaders")) {
    $requestHeaders = getallheaders();
    if (is_array($requestHeaders)) {
        foreach ($requestHeaders as $headerName => $headerValue) {
            if (strtolower((string) $headerName) === "authorization") {
                $authorization = $headerValue;
                break;
            }
        }
    }
}
if (!is_string($authorization) || !preg_match('/^Bearer\s+(.+)$/i', $authorization, $matches)
    || !hash_equals($expectedToken, $matches[1])) {
    $respond(401, ["error" => "A valid bearer token is required."]);
}

$method = $_SERVER["REQUEST_METHOD"] ?? "GET";

if ($method === "GET") {
    $equipmentQuery = $pdo->query("
        SELECT id, asset_code, name
        FROM equipment
        ORDER BY asset_code ASC
    ");
    $respond(200, ["equipment" => $equipmentQuery->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($method !== "POST") {
    header("Allow: GET, POST");
    $respond(405, ["error" => "Method not allowed."]);
}

$rawBody = file_get_contents("php://input", false, null, 0, 8193);
if ($rawBody === false || strlen($rawBody) > 8192) {
    $respond(413, ["error" => "Request body is too large."]);
}

$payload = json_decode($rawBody, true);
if (!is_array($payload) || json_last_error() !== JSON_ERROR_NONE) {
    $respond(400, ["error" => "A valid JSON object is required."]);
}

$equipmentId = filter_var($payload["equipment_id"] ?? null, FILTER_VALIDATE_INT);
$parameterCode = $payload["parameter_code"] ?? null;
$parameterValue = $payload["parameter_value"] ?? null;
$unit = $payload["unit"] ?? null;
$simulationStatus = $payload["simulation_status"] ?? null;

if ($equipmentId === false || $equipmentId === null || $equipmentId < 1) {
    $respond(422, ["error" => "equipment_id must be a positive integer."]);
}
if (!is_string($parameterCode) || $parameterCode === "" || strlen($parameterCode) > 80) {
    $respond(422, ["error" => "parameter_code must contain 1 to 80 characters."]);
}
if (!is_numeric($parameterValue) || !is_finite((float) $parameterValue)
    || abs((float) $parameterValue) > 999999999.999) {
    $respond(422, ["error" => "parameter_value must fit the database decimal field."]);
}
if ($unit !== null && (!is_string($unit) || strlen($unit) > 30)) {
    $respond(422, ["error" => "unit must contain at most 30 characters."]);
}
if (!in_array($simulationStatus, ["Normal", "Warning", "Anomaly"], true)) {
    $respond(422, ["error" => "simulation_status is invalid."]);
}

$equipmentCheck = $pdo->prepare("SELECT id FROM equipment WHERE id = :id");
$equipmentCheck->execute(["id" => $equipmentId]);
if (!$equipmentCheck->fetchColumn()) {
    $respond(404, ["error" => "Equipment not found."]);
}

try {
    $insertQuery = $pdo->prepare("
        INSERT INTO monitoring_logs (
            equipment_id,
            parameter_code,
            parameter_value,
            unit,
            simulation_status
        ) VALUES (
            :equipment_id,
            :parameter_code,
            :parameter_value,
            :unit,
            :simulation_status
        )
    ");
    $insertQuery->execute([
        "equipment_id" => $equipmentId,
        "parameter_code" => $parameterCode,
        "parameter_value" => round((float) $parameterValue, 3),
        "unit" => $unit,
        "simulation_status" => $simulationStatus,
    ]);
} catch (PDOException $exception) {
    if ($exception->getCode() !== "23000") {
        throw $exception;
    }

    $respond(409, ["error" => "The equipment reference is no longer valid."]);
}

$respond(201, ["id" => (int) $pdo->lastInsertId(), "message" => "Synthetic log recorded."]);
