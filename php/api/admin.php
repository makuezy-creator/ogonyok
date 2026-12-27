<?php

declare(strict_types=1);

/**
 * API администратора.
 *
 * Доступные действия:
 * - archive_orders — архивация заказов;
 * - archive_bookings — архивация бронирований.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../handlers/session.php';

/**
 * Отправляет JSON-ответ и завершает выполнение скрипта.
 */
function sendJsonResponse(
    int $statusCode,
    bool $success,
    string $message,
    array $extra = []
): never {
    http_response_code($statusCode);

    echo json_encode(
        array_merge([
            'success' => $success,
            'message' => $message,
        ], $extra),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

try {
    // Проверяем права администратора.
    requireAdmin();

    // Изменяющие данные действия разрешены только через POST.
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');

        sendJsonResponse(
            405,
            false,
            'Метод запроса не поддерживается.'
        );
    }

    $action = $_GET['action'] ?? '';

    if (!is_string($action)) {
        sendJsonResponse(
            400,
            false,
            'Некорректное действие.'
        );
    }

    // Определяем разрешённую таблицу и сообщение.
    switch ($action) {
        case 'archive_orders':
            $table = 'orders';
            $successMessage = 'Заказы перенесены в архив.';
            break;

        case 'archive_bookings':
            $table = 'bookings';
            $successMessage = 'Бронирования перенесены в архив.';
            break;

        default:
            sendJsonResponse(
                400,
                false,
                'Некорректное или неизвестное действие.'
            );
    }

    // Начинаем транзакцию.
    $pdo->beginTransaction();

    try {
        // Имя таблицы берётся исключительно из списка разрешённых значений.
        $sql = "UPDATE `{$table}`
                SET `archived_at` = NOW()
                WHERE `archived_at` IS NULL";

        $statement = $pdo->prepare($sql);
        $statement->execute();

        $archivedCount = $statement->rowCount();

        $pdo->commit();

        sendJsonResponse(
            200,
            true,
            $successMessage,
            [
                'archived_count' => $archivedCount,
            ]
        );
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
} catch (Throwable $e) {
    // Подробности ошибки сохраняются на сервере.
    error_log(
        '[Admin API] ' . get_class($e) . ': ' . $e->getMessage()
    );

    sendJsonResponse(
        500,
        false,
        'Внутренняя ошибка сервера. Попробуйте позже.'
    );
}