<?php

declare(strict_types=1);


function loadEnvFile(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) {
        return;
    }

    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#')) {
            continue;
        }

        $eqPos = strpos($trimmed, '=');
        if ($eqPos === false) {
            continue;
        }

        $key = trim(substr($trimmed, 0, $eqPos));
        $val = trim(substr($trimmed, $eqPos + 1));

        if ($key === '') {
            continue;
        }

        if (
            (str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))
        ) {
            $val = substr($val, 1, -1);
        }

        if (getenv($key) === false && !array_key_exists($key, $_ENV)) {
            putenv($key . '=' . $val);
            $_ENV[$key] = $val;
            $_SERVER[$key] = $val;
        }
    }
}

function envValue(string $key, string $default = ''): string
{
    $val = getenv($key);
    if ($val !== false) {
        return (string)$val;
    }
    if (isset($_ENV[$key])) {
        return (string)$_ENV[$key];
    }
    if (isset($_SERVER[$key])) {
        return (string)$_SERVER[$key];
    }
    return $default;
}


function sendJson(array $data, int $statusCode = 200): void
{
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($statusCode);
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}


function sendError(string $message, int $statusCode = 400, array $extra = []): void
{
    sendJson(array_merge(['error' => true, 'message' => $message], $extra), $statusCode);
}


function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    if (!empty($_POST)) {
        return $_POST;
    }
    return [];
}


function normalizeGrade(?string $grade): ?string
{
    if ($grade === null) {
        return null;
    }
    $clean = strtoupper(trim($grade));
    if (in_array($clean, ['A', 'B', 'C'], true)) {
        return $clean;
    }
    return null;
}


function normalizeStatus(?string $status): ?string
{
    if ($status === null) {
        return null;
    }
    $clean = strtolower(trim($status));
    if (in_array($clean, ['available', 'sold'], true)) {
        return $clean;
    }
    return null;
}


function formatProductRow(array $row): array
{
    $row['id'] = (int)$row['id'];
    $row['category_id'] = (int)$row['category_id'];
    $row['price'] = (float)$row['price'];
    return $row;
}
