<?php

function isValidReportDate(?string $date): bool
{
    if (!$date) {
        return false;
    }

    $parsedDate = DateTime::createFromFormat('Y-m-d', $date);

    return $parsedDate && $parsedDate->format('Y-m-d') === $date;
}

function getUserMovementDateRange(PDO $pdo, int $userId): ?array
{
    $stmt = $pdo->prepare("
        SELECT MIN(fecha), MAX(fecha)
        FROM (
            SELECT income_date AS fecha
            FROM incomes
            WHERE user_id = :income_user_id

            UNION ALL

            SELECT e.expense_date AS fecha
            FROM expenses e
            INNER JOIN incomes i ON i.id = e.income_id
            WHERE i.user_id = :expense_user_id
        ) movimientos
    ");
    $stmt->execute([
        'income_user_id' => $userId,
        'expense_user_id' => $userId,
    ]);

    [$startDate, $endDate] = $stmt->fetch(PDO::FETCH_NUM);

    if (!$startDate || !$endDate) {
        return null;
    }

    return [
        'inicio' => $startDate,
        'fin' => $endDate,
    ];
}

function resolveReportPeriod(PDO $pdo, int $userId, ?string $period, ?string $from = null, ?string $to = null): ?array
{
    $today = date('Y-m-d');

    if ($period === 'mes_actual') {
        return [
            'inicio' => date('Y-m-01'),
            'fin' => $today,
            'nombre' => 'Mes actual',
        ];
    }

    if ($period === 'mes_anterior') {
        return [
            'inicio' => date('Y-m-01', strtotime('first day of last month')),
            'fin' => date('Y-m-t', strtotime('last day of last month')),
            'nombre' => 'Mes anterior',
        ];
    }

    if ($period === 'personalizado') {
        if (!isValidReportDate($from) || !isValidReportDate($to) || $from > $to) {
            return null;
        }

        return [
            'inicio' => $from,
            'fin' => $to,
            'nombre' => 'Período personalizado',
        ];
    }

    if ($period === 'todo') {
        $dateRange = getUserMovementDateRange($pdo, $userId);

        if (!$dateRange) {
            return null;
        }

        return [
            'inicio' => $dateRange['inicio'],
            'fin' => $dateRange['fin'],
            'nombre' => 'Todo el historial',
        ];
    }

    return null;
}
