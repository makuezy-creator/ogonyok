<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../handlers/session.php';
require_once __DIR__ . '/../handlers/validate.php';

const MAX_ITEM_QUANTITY = 10;
const MAX_CART_QUANTITY = 50;

function sendJson(array $data, int $status = 200): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

function getPositiveInt(mixed $value): int|false
{
    $result = filter_var($value, FILTER_VALIDATE_INT);

    return $result !== false && $result > 0 ? $result : false;
}

if (!isLoggedIn()) {
    sendJson([
        'success' => false,
        'message' => 'Необходима авторизация'
    ], 401);
}

$user = getCurrentUser();
$userId = getPositiveInt($user['id'] ?? null);

if ($userId === false) {
    sendJson([
        'success' => false,
        'message' => 'Не удалось определить пользователя'
    ], 401);
}

$rawInput = file_get_contents('php://input');
$input = [];

if ($rawInput !== false && $rawInput !== '') {
    $decoded = json_decode($rawInput, true);

    if (!is_array($decoded)) {
        sendJson([
            'success' => false,
            'message' => 'Некорректный формат JSON'
        ], 400);
    }

    $input = $decoded;
}

$action = $_GET['action'] ?? $input['action'] ?? $_POST['action'] ?? '';

if (!is_string($action)) {
    sendJson([
        'success' => false,
        'message' => 'Некорректное действие'
    ], 400);
}

try {
    switch ($action) {
        case 'get':
            $stmt = $pdo->prepare(
                'SELECT
                    c.product_id AS id,
                    p.name,
                    p.price,
                    p.image_path AS image,
                    c.quantity AS qty
                FROM cart_items c
                INNER JOIN products p ON p.id = c.product_id
                WHERE c.user_id = :user_id
                ORDER BY c.product_id ASC'
            );

            $stmt->execute(['user_id' => $userId]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $totalQuantity = 0;

            foreach ($items as &$item) {
                $item['id'] = (int) $item['id'];
                $item['price'] = (float) $item['price'];
                $item['qty'] = (int) $item['qty'];

                if (
                    $item['qty'] < 1
                    || $item['qty'] > MAX_ITEM_QUANTITY
                ) {
                    $item['qty'] = min(
                        max($item['qty'], 1),
                        MAX_ITEM_QUANTITY
                    );
                }

                $totalQuantity += $item['qty'];
            }
            unset($item);

            if ($totalQuantity > MAX_CART_QUANTITY) {
                $remaining = MAX_CART_QUANTITY;

                foreach ($items as &$item) {
                    $item['qty'] = min($item['qty'], $remaining);
                    $remaining -= $item['qty'];
                }
                unset($item);

                $items = array_values(array_filter(
                    $items,
                    static fn(array $item): bool => $item['qty'] > 0
                ));
            }

            sendJson([
                'success' => true,
                'cart' => $items
            ]);

        case 'save':
            $cart = $input['cart'] ?? $_POST['cart'] ?? [];

            if (is_string($cart)) {
                $decodedCart = json_decode($cart, true);

                if (!is_array($decodedCart)) {
                    sendJson([
                        'success' => false,
                        'message' => 'Некорректный формат корзины'
                    ], 400);
                }

                $cart = $decodedCart;
            }

            if (!is_array($cart)) {
                sendJson([
                    'success' => false,
                    'message' => 'Некорректный формат корзины'
                ], 400);
            }

            if (count($cart) > MAX_CART_QUANTITY) {
                sendJson([
                    'success' => false,
                    'message' => 'В корзине слишком много позиций'
                ], 400);
            }

            $normalizedCart = [];
            $totalQuantity = 0;

            foreach ($cart as $item) {
                if (!is_array($item)) {
                    sendJson([
                        'success' => false,
                        'message' => 'Некорректный товар в корзине'
                    ], 400);
                }

                $productId = getPositiveInt($item['id'] ?? null);
                $quantity = getPositiveInt($item['qty'] ?? null);

                if ($productId === false || $quantity === false) {
                    sendJson([
                        'success' => false,
                        'message' => 'Некорректный идентификатор или количество товара'
                    ], 400);
                }

                if ($quantity > MAX_ITEM_QUANTITY) {
                    sendJson([
                        'success' => false,
                        'message' => 'Нельзя добавить более 10 единиц одного товара'
                    ], 400);
                }

                $normalizedCart[$productId] =
                    ($normalizedCart[$productId] ?? 0) + $quantity;

                if ($normalizedCart[$productId] > MAX_ITEM_QUANTITY) {
                    sendJson([
                        'success' => false,
                        'message' => 'Нельзя добавить более 10 единиц одного товара'
                    ], 400);
                }

                $totalQuantity += $quantity;

                if ($totalQuantity > MAX_CART_QUANTITY) {
                    sendJson([
                        'success' => false,
                        'message' => 'В корзине может быть не более 50 единиц товара'
                    ], 400);
                }
            }

            $pdo->beginTransaction();

            $productCheckStmt = $pdo->prepare(
                'SELECT id
                FROM products
                WHERE id = :product_id'
            );

            foreach ($normalizedCart as $productId => $quantity) {
                $productCheckStmt->execute([
                    'product_id' => $productId
                ]);

                if (!$productCheckStmt->fetchColumn()) {
                    throw new InvalidArgumentException(
                        'Один из товаров не найден'
                    );
                }
            }

            $deleteStmt = $pdo->prepare(
                'DELETE FROM cart_items
                WHERE user_id = :user_id'
            );

            $deleteStmt->execute([
                'user_id' => $userId
            ]);

            if ($normalizedCart !== []) {
                $insertStmt = $pdo->prepare(
                    'INSERT INTO cart_items (
                        user_id,
                        product_id,
                        quantity
                    ) VALUES (
                        :user_id,
                        :product_id,
                        :quantity
                    )'
                );

                foreach ($normalizedCart as $productId => $quantity) {
                    $insertStmt->execute([
                        'user_id' => $userId,
                        'product_id' => $productId,
                        'quantity' => $quantity
                    ]);
                }
            }

            $pdo->commit();

            sendJson([
                'success' => true,
                'message' => 'Корзина успешно синхронизирована'
            ]);

        default:
            sendJson([
                'success' => false,
                'message' => 'Некорректное действие'
            ], 400);
    }
} catch (InvalidArgumentException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    sendJson([
        'success' => false,
        'message' => $e->getMessage()
    ], 400);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log('Cart API error: ' . $e->getMessage());

    sendJson([
        'success' => false,
        'message' => 'Не удалось обработать запрос корзины'
    ], 500);
}