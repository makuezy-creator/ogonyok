<?php

declare(strict_types=1);

/**
 * API адресов доставки.
 *
 * Доступные действия:
 * - list   — получение списка адресов;
 * - add    — добавление адреса;
 * - update — изменение адреса;
 * - delete — удаление адреса.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../handlers/session.php';
require_once __DIR__ . '/../handlers/validate.php';

/**
 * Отправляет JSON-ответ и завершает выполнение.
 */
function addressResponse(
    int $status,
    bool $success,
    string $message,
    array $extra = []
): never {
    http_response_code($status);

    echo json_encode(
        array_merge([
            'success' => $success,
            'message' => $message,
        ], $extra),
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );

    exit;
}

/**
 * Возвращает входные данные запроса.
 */
function getAddressInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== false) {
        $rawInput = file_get_contents('php://input');

        if ($rawInput === false || trim($rawInput) === '') {
            return [];
        }

        $input = json_decode($rawInput, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
            addressResponse(
                400,
                false,
                'Некорректный JSON в запросе.'
            );
        }

        return $input;
    }

    return $_POST;
}

/**
 * Проверяет и очищает строковое поле.
 */
function getAddressString(
    array $input,
    string $key,
    ?string $default = ''
): ?string {
    $value = $input[$key] ?? $default;

    if ($value === null) {
        return null;
    }

    if (!is_string($value) && !is_numeric($value)) {
        addressResponse(
            422,
            false,
            'Некорректное значение поля: ' . $key . '.'
        );
    }

    return Validate::clean((string) $value);
}

/**
 * Проверяет положительный идентификатор.
 */
function getAddressId(mixed $value): int
{
    $id = filter_var($value, FILTER_VALIDATE_INT);

    if ($id === false || $id <= 0) {
        addressResponse(
            422,
            false,
            'Указан некорректный ID адреса.'
        );
    }

    return $id;
}

/**
 * Формирует объект адреса для ответа клиенту.
 */
function formatAddress(
    int $id,
    int $userId,
    string $label,
    string $street,
    string $house,
    ?string $entrance,
    ?string $apartment
): array {
    return [
        'id' => $id,
        'user_id' => $userId,
        'label' => $label,
        'city' => 'Ухта',
        'street' => $street,
        'house' => $house,
        'entrance' => $entrance,
        'apartment' => $apartment,
    ];
}

try {
    // Все операции требуют авторизации.
    requireLogin();

    $user = getCurrentUser();

    if (!is_array($user) || !isset($user['id'])) {
        addressResponse(
            401,
            false,
            'Необходимо авторизоваться.'
        );
    }

    $userId = filter_var(
        $user['id'],
        FILTER_VALIDATE_INT
    );

    if ($userId === false || $userId <= 0) {
        addressResponse(
            401,
            false,
            'Не удалось определить пользователя.'
        );
    }

    $input = getAddressInput();

    $action = $_GET['action']
        ?? $input['action']
        ?? $_POST['action']
        ?? '';

    if (!is_string($action)) {
        addressResponse(
            400,
            false,
            'Некорректное действие.'
        );
    }

    /*
     * Проверка HTTP-метода.
     *
     * GET используется для списка адресов и удаления по старому
     * интерфейсу совместимости. Для изменения данных предпочтителен POST.
     */
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    switch ($action) {
        /*
         * Получение списка адресов пользователя.
         */
        case 'list':
            if ($method !== 'GET') {
                header('Allow: GET');

                addressResponse(
                    405,
                    false,
                    'Для получения адресов используйте GET.'
                );
            }

            $stmt = $pdo->prepare(
                'SELECT
                    id,
                    user_id,
                    label,
                    street,
                    house,
                    entrance,
                    apartment
                 FROM user_addresses
                 WHERE user_id = ?
                 ORDER BY id DESC'
            );

            $stmt->execute([$userId]);

            $addresses = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($addresses as &$address) {
                $address['id'] = (int) $address['id'];
                $address['user_id'] = (int) $address['user_id'];
                $address['city'] = 'Ухта';
            }

            unset($address);

            addressResponse(
                200,
                true,
                'Адреса успешно получены.',
                [
                    'addresses' => $addresses,
                ]
            );

        /*
         * Добавление нового адреса.
         */
        case 'add':
            if ($method !== 'POST') {
                header('Allow: POST');

                addressResponse(
                    405,
                    false,
                    'Для добавления адреса используйте POST.'
                );
            }

            $label = getAddressString($input, 'label') ?? '';
            $street = getAddressString($input, 'street') ?? '';
            $house = getAddressString($input, 'house') ?? '';
            $entrance = getAddressString($input, 'entrance', null);
            $apartment = getAddressString($input, 'apartment', null);

            if ($label === '') {
                $label = 'Адрес';
            }

            if (
                !Validate::string($street, 1)
                || !Validate::string($house, 1)
            ) {
                addressResponse(
                    422,
                    false,
                    'Улица и дом обязательны для заполнения.'
                );
            }

            $stmt = $pdo->prepare(
                'INSERT INTO user_addresses (
                    user_id,
                    label,
                    street,
                    house,
                    entrance,
                    apartment
                ) VALUES (?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $userId,
                $label,
                $street,
                $house,
                $entrance,
                $apartment,
            ]);

            $addressId = (int) $pdo->lastInsertId();

            addressResponse(
                201,
                true,
                'Адрес успешно добавлен.',
                [
                    'address_id' => $addressId,
                    'address' => formatAddress(
                        $addressId,
                        $userId,
                        $label,
                        $street,
                        $house,
                        $entrance,
                        $apartment
                    ),
                ]
            );

        /*
         * Изменение существующего адреса.
         */
        case 'update':
            if ($method !== 'POST') {
                header('Allow: POST');

                addressResponse(
                    405,
                    false,
                    'Для изменения адреса используйте POST.'
                );
            }

            $id = getAddressId($input['id'] ?? null);

            $label = getAddressString($input, 'label') ?? '';
            $street = getAddressString($input, 'street') ?? '';
            $house = getAddressString($input, 'house') ?? '';
            $entrance = getAddressString($input, 'entrance', null);
            $apartment = getAddressString($input, 'apartment', null);

            if ($label === '') {
                $label = 'Адрес';
            }

            if (
                !Validate::string($street, 1)
                || !Validate::string($house, 1)
            ) {
                addressResponse(
                    422,
                    false,
                    'Улица и дом обязательны для заполнения.'
                );
            }

            $stmt = $pdo->prepare(
                'SELECT id
                 FROM user_addresses
                 WHERE id = ? AND user_id = ?
                 LIMIT 1'
            );

            $stmt->execute([$id, $userId]);

            if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
                addressResponse(
                    404,
                    false,
                    'Адрес не найден.'
                );
            }

            $stmt = $pdo->prepare(
                'UPDATE user_addresses
                 SET
                    label = ?,
                    street = ?,
                    house = ?,
                    entrance = ?,
                    apartment = ?
                 WHERE id = ? AND user_id = ?'
            );

            $stmt->execute([
                $label,
                $street,
                $house,
                $entrance,
                $apartment,
                $id,
                $userId,
            ]);

            addressResponse(
                200,
                true,
                'Адрес успешно изменён.',
                [
                    'address' => formatAddress(
                        $id,
                        $userId,
                        $label,
                        $street,
                        $house,
                        $entrance,
                        $apartment
                    ),
                ]
            );

        /*
         * Удаление адреса.
         */
        case 'delete':
            if ($method !== 'POST' && $method !== 'DELETE') {
                header('Allow: POST, DELETE');

                addressResponse(
                    405,
                    false,
                    'Для удаления адреса используйте POST или DELETE.'
                );
            }

            $id = getAddressId(
                $input['id']
                    ?? $_POST['id']
                    ?? $_GET['id']
                    ?? null
            );

            $stmt = $pdo->prepare(
                'DELETE FROM user_addresses
                 WHERE id = ? AND user_id = ?'
            );

            $stmt->execute([$id, $userId]);

            if ($stmt->rowCount() === 0) {
                addressResponse(
                    404,
                    false,
                    'Адрес не найден.'
                );
            }

            addressResponse(
                200,
                true,
                'Адрес успешно удалён.'
            );

        default:
            addressResponse(
                400,
                false,
                'Некорректное или неизвестное действие.'
            );
    }
} catch (Throwable $e) {
    error_log(
        '[Addresses API] '
        . get_class($e)
        . ': '
        . $e->getMessage()
    );

    addressResponse(
        500,
        false,
        'Внутренняя ошибка сервера. Попробуйте позже.'
    );
}