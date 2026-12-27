<?php
declare(strict_types=1);

/**
 * API заказов.
 *
 * Действия:
 * create        — оформление заказа;
 * list          — история заказов текущего пользователя;
 * update_status — изменение статуса заказа администратором.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../handlers/session.php';
require_once __DIR__ . '/../handlers/validate.php';

const MAX_ITEM_QUANTITY = 10;
const MAX_CART_QUANTITY = 50;

/**
 * Отправляет JSON-ответ и завершает выполнение.
 */
function orderResponse(
    bool $success,
    string $message,
    int $statusCode = 200,
    array $data = []
): void {
    http_response_code($statusCode);

    echo json_encode(
        array_merge(
            [
                'success' => $success,
                'message' => $message,
            ],
            $data
        ),
        JSON_UNESCAPED_UNICODE
        | JSON_UNESCAPED_SLASHES
        | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

/**
 * Читает данные JSON или POST-формы.
 */
function getOrderInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== false) {
        $rawInput = file_get_contents('php://input');

        if ($rawInput === false || trim($rawInput) === '') {
            return [];
        }

        $input = json_decode($rawInput, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
            orderResponse(
                false,
                'Некорректный формат JSON.',
                400
            );
        }

        return $input;
    }

    return $_POST;
}

/**
 * Получает значение из входных данных.
 */
function getOrderValue(
    array $input,
    string $key,
    $default = null
) {
    if (array_key_exists($key, $input)) {
        return $input[$key];
    }

    if (array_key_exists($key, $_POST)) {
        return $_POST[$key];
    }

    return $default;
}

/**
 * Проверяет HTTP-метод.
 */
function requireOrderMethod(array $allowedMethods): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if (!in_array($method, $allowedMethods, true)) {
        header('Allow: ' . implode(', ', $allowedMethods));

        orderResponse(
            false,
            'Метод запроса не поддерживается.',
            405
        );
    }
}

/**
 * Проверяет положительное целое число.
 */
function validatePositiveInteger($value, string $errorMessage): int
{
    if (
        !is_scalar($value)
        || is_bool($value)
        || filter_var($value, FILTER_VALIDATE_INT) === false
    ) {
        orderResponse(false, $errorMessage, 400);
    }

    $number = (int) $value;

    if ($number <= 0) {
        orderResponse(false, $errorMessage, 400);
    }

    return $number;
}

/**
 * Проверяет строковое значение.
 */
function validateOrderString(
    $value,
    string $fieldName,
    int $maxLength,
    bool $required = false
): string {
    if (!is_string($value) && !is_numeric($value)) {
        orderResponse(
            false,
            "Некорректное значение поля «{$fieldName}».",
            400
        );
    }

    $value = trim((string) $value);

    if ($required && $value === '') {
        orderResponse(
            false,
            "Поле «{$fieldName}» обязательно.",
            400
        );
    }

    if (mb_strlen($value, 'UTF-8') > $maxLength) {
        orderResponse(
            false,
            "Поле «{$fieldName}» слишком длинное.",
            400
        );
    }

    return Validate::clean($value);
}

/**
 * Проверяет, что подключение к БД доступно.
 */
function ensureOrderDatabase(): void
{
    global $pdo;

    if (!isset($pdo) || !$pdo instanceof PDO) {
        error_log('[orders.php] PDO connection is not available');

        orderResponse(
            false,
            'Ошибка подключения к базе данных.',
            500
        );
    }
}

/**
 * Создаёт текст адреса доставки.
 */
function formatDeliveryAddress(array $address): string
{
    $street = trim((string) ($address['street'] ?? ''));
    $house = trim((string) ($address['house'] ?? ''));
    $entrance = trim((string) ($address['entrance'] ?? ''));
    $apartment = trim((string) ($address['apartment'] ?? ''));

    $result = "г. Ухта, ул. {$street}, д. {$house}";

    if ($entrance !== '') {
        $result .= ", под. {$entrance}";
    }

    if ($apartment !== '') {
        $result .= ", кв./офис {$apartment}";
    }

    return $result;
}

/**
 * Проверяет данные корзины.
 */
function validateCartItems($items): array
{
    if (!is_array($items) || count($items) === 0) {
        orderResponse(
            false,
            'Корзина пуста.',
            400
        );
    }

    if (count($items) > MAX_CART_QUANTITY) {
        orderResponse(
            false,
            'В одном заказе может быть не более 50 разных позиций.',
            400
        );
    }

    $validatedItems = [];
    $seenProductIds = [];
    $totalQuantity = 0;

    foreach ($items as $item) {
        if (!is_array($item)) {
            orderResponse(
                false,
                'Некорректный состав корзины.',
                400
            );
        }

        $productId = validatePositiveInteger(
            $item['product_id'] ?? null,
            'Некорректный ID товара.'
        );

        $quantity = validatePositiveInteger(
            $item['quantity'] ?? null,
            'Количество товара должно быть положительным числом.'
        );

        if ($quantity > MAX_ITEM_QUANTITY) {
            orderResponse(
                false,
                'Можно заказать не более 10 штук одного блюда.',
                400
            );
        }

        if (isset($seenProductIds[$productId])) {
            orderResponse(
                false,
                'В корзине обнаружены повторяющиеся позиции одного товара.',
                400
            );
        }

        $seenProductIds[$productId] = true;

        $totalQuantity += $quantity;

        if ($totalQuantity > MAX_CART_QUANTITY) {
            orderResponse(
                false,
                'В одном заказе может быть не более 50 товаров.',
                400
            );
        }

        $validatedItems[] = [
            'product_id' => $productId,
            'quantity' => $quantity,
        ];
    }

    return $validatedItems;
}

/**
 * Создаёт заказ.
 */
function createOrder(array $input, int $userId): void
{
    global $pdo;

    requireOrderMethod(['POST']);

    $addressId = getOrderValue($input, 'address_id', '');

    $comment = validateOrderString(
        getOrderValue($input, 'comment', ''),
        'Комментарий',
        1000
    );

    $items = validateCartItems(
        getOrderValue($input, 'items', [])
    );

    if (!is_string($addressId) && !is_int($addressId)) {
        orderResponse(
            false,
            'Некорректный адрес доставки.',
            400
        );
    }

    $addressId = trim((string) $addressId);

    $pdo->beginTransaction();

    try {
        /*
         * 1. Проверяем адрес и формируем адрес доставки.
         */
        if ($addressId === 'new') {
            $addressData = $input['address_data'] ?? null;

            if (!is_array($addressData)) {
                throw new InvalidArgumentException(
                    'Укажите данные нового адреса.'
                );
            }

            $label = validateOrderString(
                $addressData['label'] ?? 'Адрес',
                'Название адреса',
                100
            );

            $street = validateOrderString(
                $addressData['street'] ?? '',
                'Улица',
                200,
                true
            );

            $house = validateOrderString(
                $addressData['house'] ?? '',
                'Дом',
                50,
                true
            );

            $entrance = validateOrderString(
                $addressData['entrance'] ?? '',
                'Подъезд',
                50
            );

            $apartment = validateOrderString(
                $addressData['apartment'] ?? '',
                'Квартира или офис',
                50
            );

            $saveValue = $addressData['save_to_profile'] ?? false;

            if (!is_scalar($saveValue)) {
                throw new InvalidArgumentException(
                    'Некорректное значение сохранения адреса.'
                );
            }

            $saveToProfile = filter_var(
                $saveValue,
                FILTER_VALIDATE_BOOLEAN
            );

            $address = [
                'street' => $street,
                'house' => $house,
                'entrance' => $entrance,
                'apartment' => $apartment,
            ];

            /*
             * Адрес сохраняется в профиль только по желанию пользователя.
             * Благодаря транзакции запись откатится при ошибке заказа.
             */
            if ($saveToProfile) {
                $addressStmt = $pdo->prepare(
                    'INSERT INTO user_addresses
                        (user_id, label, street, house, entrance, apartment)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );

                $addressStmt->execute([
                    $userId,
                    $label,
                    $street,
                    $house,
                    $entrance,
                    $apartment,
                ]);
            }

            $fullAddress = formatDeliveryAddress($address);
        } else {
            $selectedAddressId = validatePositiveInteger(
                $addressId,
                'Пожалуйста, выберите корректный адрес доставки.'
            );

            /*
             * Проверяем принадлежность адреса текущему пользователю.
             */
            $addressStmt = $pdo->prepare(
                'SELECT street, house, entrance, apartment
                 FROM user_addresses
                 WHERE id = ? AND user_id = ?
                 LIMIT 1'
            );

            $addressStmt->execute([
                $selectedAddressId,
                $userId,
            ]);

            $address = $addressStmt->fetch(PDO::FETCH_ASSOC);

            if (!$address) {
                throw new InvalidArgumentException(
                    'Указанный адрес доставки не найден.'
                );
            }

            $fullAddress = formatDeliveryAddress($address);
        }

        /*
         * 2. Загружаем цены и названия блюд из БД.
         * Данные о цене, переданные браузером, игнорируются.
         */
        $totalPriceInCents = 0;
        $validatedItems = [];

        $productStmt = $pdo->prepare(
            'SELECT id, price, name
             FROM products
             WHERE id = ?
               AND deleted_at IS NULL
             LIMIT 1'
        );

        foreach ($items as $item) {
            $productStmt->execute([
                $item['product_id'],
            ]);

            $product = $productStmt->fetch(PDO::FETCH_ASSOC);

            if (!$product) {
                throw new InvalidArgumentException(
                    "Блюдо с ID {$item['product_id']} недоступно или удалено."
                );
            }

            /*
             * Цена хранится в БД в денежном формате.
             * Для расчётов переводим её в копейки, чтобы избежать
             * накопления ошибок при работе с float.
             */
            $priceString = (string) $product['price'];

            if (!preg_match('/^\d+(?:\.\d{1,2})?$/', $priceString)) {
                throw new RuntimeException(
                    'Обнаружена некорректная цена блюда.'
                );
            }

            $priceParts = explode('.', $priceString, 2);

            $wholePart = (int) $priceParts[0];
            $fractionPart = isset($priceParts[1])
                ? str_pad($priceParts[1], 2, '0')
                : '00';

            $priceInCents = $wholePart * 100 + (int) $fractionPart;

            if ($priceInCents < 0) {
                throw new RuntimeException(
                    'Обнаружена некорректная цена блюда.'
                );
            }

            $lineTotal = $priceInCents * $item['quantity'];

            if ($lineTotal > PHP_INT_MAX - $totalPriceInCents) {
                throw new RuntimeException(
                    'Сумма заказа превышает допустимый предел.'
                );
            }

            $totalPriceInCents += $lineTotal;

            $validatedItems[] = [
                'product_id' => (int) $product['id'],
                'product_name' => (string) $product['name'],
                'quantity' => $item['quantity'],
                'price_in_cents' => $priceInCents,
            ];
        }

        /*
         * 3. Сохраняем заказ.
         *
         * В БД предполагается, что total_price — денежное поле,
         * например DECIMAL(10,2).
         */
        $totalPrice = number_format(
            $totalPriceInCents / 100,
            2,
            '.',
            ''
        );

        $orderStmt = $pdo->prepare(
            "INSERT INTO orders
                (user_id, status, total_price, delivery_address)
             VALUES (?, 'pending', ?, ?)"
        );

        $orderStmt->execute([
            $userId,
            $totalPrice,
            $fullAddress,
        ]);

        $orderId = (int) $pdo->lastInsertId();

        /*
         * 4. Сохраняем позиции заказа.
         */
        $itemInsertStmt = $pdo->prepare(
            'INSERT INTO order_items
                (order_id, product_id, product_name, quantity, price)
             VALUES (?, ?, ?, ?, ?)'
        );

        foreach ($validatedItems as $item) {
            $itemPrice = number_format(
                $item['price_in_cents'] / 100,
                2,
                '.',
                ''
            );

            $itemInsertStmt->execute([
                $orderId,
                $item['product_id'],
                $item['product_name'],
                $item['quantity'],
                $itemPrice,
            ]);
        }

        /*
         * 5. Сохраняем комментарий в поле delivery_address,
         * поскольку исходная структура orders не содержит отдельного
         * поля comment.
         */
        if ($comment !== '') {
            $addressWithComment = $fullAddress
                . ' (Примечание: '
                . $comment
                . ')';

            $updateAddressStmt = $pdo->prepare(
                'UPDATE orders
                 SET delivery_address = ?
                 WHERE id = ? AND user_id = ?'
            );

            $updateAddressStmt->execute([
                $addressWithComment,
                $orderId,
                $userId,
            ]);
        }

        /*
         * 6. Очищаем корзину только после успешного создания заказа.
         */
        $clearCartStmt = $pdo->prepare(
            'DELETE FROM cart_items WHERE user_id = ?'
        );

        $clearCartStmt->execute([$userId]);

        $pdo->commit();

        orderResponse(
            true,
            'Заказ успешно оформлен!',
            201,
            [
                'order_id' => $orderId,
                'total_price' => (float) $totalPrice,
                'address' => $fullAddress,
            ]
        );
    } catch (InvalidArgumentException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        orderResponse(
            false,
            $e->getMessage(),
            400
        );
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        error_log(
            '[orders.php:create] '
            . get_class($e)
            . ': '
            . $e->getMessage()
        );

        orderResponse(
            false,
            'Не удалось оформить заказ. Попробуйте позже.',
            500
        );
    }
}

/**
 * Возвращает историю заказов текущего пользователя.
 */
function listOrders(int $userId): void
{
    global $pdo;

    requireOrderMethod(['GET']);

    try {
        $ordersStmt = $pdo->prepare(
            'SELECT id, status, total_price, delivery_address, created_at
             FROM orders
             WHERE user_id = ?
             ORDER BY id DESC'
        );

        $ordersStmt->execute([$userId]);

        $orders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

        $itemsStmt = $pdo->prepare(
            'SELECT
                oi.product_id,
                oi.product_name,
                oi.quantity,
                oi.price,
                p.name AS current_product_name,
                p.image_path
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?
             ORDER BY oi.id ASC'
        );

        $result = [];

        foreach ($orders as $order) {
            $itemsStmt->execute([
                $order['id'],
            ]);

            $orderItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            $storedAddress = (string) (
                $order['delivery_address'] ?? ''
            );

            $address = $storedAddress;
            $comment = '';

            /*
             * Поддерживаем прежний формат комментария в delivery_address.
             * Разбор сохраняет совместимость со старыми заказами.
             */
            if (
                preg_match(
                    '/\s\(Примечание: (.*)\)$/us',
                    $storedAddress,
                    $matches
                )
            ) {
                $comment = $matches[1];

                $address = substr(
                    $storedAddress,
                    0,
                    -strlen($matches[0])
                );

                $address = rtrim($address);
            }

            $createdAt = strtotime((string) $order['created_at']);

            $formattedItems = [];

            foreach ($orderItems as $item) {
                $productName = $item['product_name']
                    ?? $item['current_product_name']
                    ?? 'Блюдо';

                $formattedItems[] = [
                    'product_id' => (int) $item['product_id'],
                    'name' => (string) $productName,
                    'price' => (float) $item['price'],
                    'image' => $item['image_path'],
                    'qty' => (int) $item['quantity'],
                ];
            }

            $result[] = [
                'id' => (int) $order['id'],
                'date' => $createdAt !== false
                    ? date('d.m.Y H:i', $createdAt)
                    : '',
                'status' => (string) $order['status'],
                'total_price' => (float) $order['total_price'],
                'address' => $address,
                'comment' => $comment,
                'items' => $formattedItems,
            ];
        }

        orderResponse(
            true,
            'История заказов загружена.',
            200,
            [
                'orders' => $result,
            ]
        );
    } catch (Throwable $e) {
        error_log(
            '[orders.php:list] '
            . get_class($e)
            . ': '
            . $e->getMessage()
        );

        orderResponse(
            false,
            'Не удалось получить историю заказов.',
            500
        );
    }
}

/**
 * Меняет статус заказа. Только для администратора.
 */
function updateOrderStatus(array $input): void
{
    global $pdo;

    requireAdmin();
    requireOrderMethod(['POST']);

    $id = validatePositiveInteger(
        getOrderValue($input, 'id'),
        'Неверный ID заказа.'
    );

    $status = getOrderValue($input, 'status', '');

    if (!is_string($status)) {
        orderResponse(
            false,
            'Недопустимый статус.',
            400
        );
    }

    $status = trim($status);

    $allowedStatuses = [
        'pending',
        'processing',
        'completed',
        'cancelled',
    ];

    if (!in_array($status, $allowedStatuses, true)) {
        orderResponse(
            false,
            'Недопустимый статус.',
            400
        );
    }

    try {
        $checkStmt = $pdo->prepare(
            'SELECT id FROM orders WHERE id = ? LIMIT 1'
        );

        $checkStmt->execute([$id]);

        if (!$checkStmt->fetchColumn()) {
            orderResponse(
                false,
                'Заказ не найден.',
                404
            );
        }

        $stmt = $pdo->prepare(
            'UPDATE orders SET status = ? WHERE id = ?'
        );

        $stmt->execute([
            $status,
            $id,
        ]);

        orderResponse(
            true,
            'Статус заказа успешно обновлён.',
            200,
            [
                'id' => $id,
                'status' => $status,
            ]
        );
    } catch (Throwable $e) {
        error_log(
            '[orders.php:update_status] '
            . get_class($e)
            . ': '
            . $e->getMessage()
        );

        orderResponse(
            false,
            'Не удалось обновить статус заказа.',
            500
        );
    }
}

/*
|--------------------------------------------------------------------------
| Проверки и маршрутизация
|--------------------------------------------------------------------------
*/

ensureOrderDatabase();

requireLogin();

$user = getCurrentUser();
$userId = (int) ($user['id'] ?? 0);

if ($userId <= 0) {
    orderResponse(
        false,
        'Не удалось определить пользователя.',
        401
    );
}

$input = getOrderInput();

$action = $_GET['action']
    ?? $input['action']
    ?? $_POST['action']
    ?? '';

if (!is_string($action) || $action === '') {
    orderResponse(
        false,
        'Не указано действие.',
        400
    );
}

switch ($action) {
    case 'create':
        createOrder($input, $userId);
        break;

    case 'list':
        listOrders($userId);
        break;

    case 'update_status':
        updateOrderStatus($input);
        break;

    default:
        orderResponse(
            false,
            'Некорректное действие.',
            400
        );
}