<?php

/*
| Límite de intentos fallidos de inicio de sesión.
|
| Se cuenta por combinación de IP y cuenta: 5 fallos en 15 minutos bloquean
| esa combinación durante 15 minutos. Si la tabla login_attempts todavía no
| existe, el login sigue funcionando sin límite y se deja aviso en el log.
*/

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_WINDOW_MINUTES = 15;

function loginThrottleKey(string $subject): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';

    return hash('sha256', $ip . '|' . strtolower(trim($subject)));
}

function loginIsBlocked(PDO $pdo, string $subject): bool
{
    try {
        $stmt = $pdo->prepare("
            SELECT 1
            FROM login_attempts
            WHERE identifier_hash = :identifier
              AND blocked_until > NOW()
        ");
        $stmt->execute(['identifier' => loginThrottleKey($subject)]);

        return (bool) $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log('Login throttle no disponible: ' . $e->getMessage());

        return false;
    }
}

function recordFailedLogin(PDO $pdo, string $subject): void
{
    $window = LOGIN_WINDOW_MINUTES;
    $max = LOGIN_MAX_ATTEMPTS;

    try {
        $pdo->exec("DELETE FROM login_attempts WHERE window_started < NOW() - INTERVAL 1 DAY");

        // El orden de las asignaciones importa: blocked_until usa el valor
        // ya actualizado de attempts y window_started se modifica al final.
        $stmt = $pdo->prepare("
            INSERT INTO login_attempts (identifier_hash, attempts, window_started)
            VALUES (:identifier, 1, NOW())
            ON DUPLICATE KEY UPDATE
                attempts = IF(window_started <= NOW() - INTERVAL {$window} MINUTE, 1, attempts + 1),
                blocked_until = IF(attempts >= {$max}, NOW() + INTERVAL {$window} MINUTE, NULL),
                window_started = IF(window_started <= NOW() - INTERVAL {$window} MINUTE, NOW(), window_started)
        ");
        $stmt->execute(['identifier' => loginThrottleKey($subject)]);
    } catch (PDOException $e) {
        error_log('Login throttle no disponible: ' . $e->getMessage());
    }
}

function clearFailedLogins(PDO $pdo, string $subject): void
{
    try {
        $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE identifier_hash = :identifier");
        $stmt->execute(['identifier' => loginThrottleKey($subject)]);
    } catch (PDOException $e) {
        error_log('Login throttle no disponible: ' . $e->getMessage());
    }
}
