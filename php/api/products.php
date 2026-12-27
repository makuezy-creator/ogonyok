<?php
declare(strict_types=1);

/**
 * API блюд и товаров меню.
 *
 * Действия:
 * add     — добавление блюда;
 * update  — редактирование блюда;
 * delete  — мягкое удаление блюда;
 * restore — восстановление блюда.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../handlers/session.php';
require_once __DIR__ . '/../handlers/validate.php';

/**
 * Отправляет JSON-ответ и завершает выполнение.
 */
function productResponse(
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
 * Получает входные данные из JSON или POST-формы.
 */
function getProductInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== false) {
        $rawInput = file_get_contents('php://input');

        if ($rawInput === false || trim($rawInput) === '') {
            return [];
        }

        $input = json_decode($rawInput, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
            productResponse(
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
 * Получает параметр запроса.
 */
function getProductValue(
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

    if (array_key_exists($key, $_GET)) {
        return $_GET[$key];
    }

    return $default;
}

/**
 * Проверяет HTTP-метод.
 */
function requireProductMethod(array $allowedMethods): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if (!in_array($method, $allowedMethods, true)) {
        header('Allow: ' . implode(', ', $allowedMethods));

        productResponse(
            false,
            'Метод запроса не поддерживается.',
            405
        );
    }
}

/**
 * Проверяет положительное целое число.
 */
function getProductPositiveInt(
    $value,
    string $errorMessage
): int {
    if (
        !is_scalar($value)
        || is_bool($value)
        || filter_var($value, FILTER_VALIDATE_INT) === false
    ) {
        productResponse(
            false,
            $errorMessage,
            400
        );
    }

    $number = (int) $value;

    if ($number <= 0) {
        productResponse(
            false,
            $errorMessage,
            400
        );
    }

    return $number;
}

/**
 * Проверяет строку и очищает её.
 */
function getProductString(
    $value,
    string $fieldName,
    int $maxLength,
    bool $required = false
): string {
    if (!is_string($value) && !is_numeric($value)) {
        productResponse(
            false,
            "Некорректное значение поля «{$fieldName}».",
            400
        );
    }

    $value = trim((string) $value);

    if ($required && $value === '') {
        productResponse(
            false,
            "Поле «{$fieldName}» обязательно.",
            400
        );
    }

    if (mb_strlen($value, 'UTF-8') > $maxLength) {
        productResponse(
            false,
            "Поле «{$fieldName}» не должно превышать {$maxLength} символов.",
            400
        );
    }

    return Validate::clean($value);
}

/**
 * Проверяет цену.
 *
 * Поддерживает значения:
 * 150
 * 150.50
 * 150,50
 *
 * Возвращает строку с двумя знаками после точки.
 */
function getProductPrice($value): string
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        productResponse(
            false,
            'Укажите корректную цену блюда.',
            400
        );
    }

    $price = trim((string) $value);

    /*
     * Запятые поддерживаются для привычного ввода
     * десятичной части в русскоязычном интерфейсе.
     */
    $price = str_replace(',', '.', $price);

    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $price)) {
        productResponse(
            false,
            'Цена должна быть положительным числом с максимум двумя знаками после запятой.',
            400
        );
    }

    $priceInCents = (int) (
        ((int) explode('.', $price, 2)[0]) * 100
        + (int) str_pad(
            explode('.', $price, 2)[1] ?? '0',
            2,
            '0'
        )
    );

    if ($priceInCents <= 0) {
        productResponse(
            false,
            'Цена должна быть больше нуля.',
            400
        );
    }

    return number_format(
        $priceInCents / 100,
        2,
        '.',
        ''
    );
}

/**
 * Проверяет существование активной категории.
 */
function productCategoryExists(PDO $pdo, int $categoryId): bool
{
    $stmt = $pdo->prepare(
        'SELECT id
         FROM categories
         WHERE id = ?
           AND deleted_at IS NULL
         LIMIT 1'
    );

    $stmt->execute([$categoryId]);

    return (bool) $stmt->fetchColumn();
}

/**
 * Проверяет существование блюда.
 */
function productExists(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare(
        'SELECT id
         FROM products
         WHERE id = ?
         LIMIT 1'
    );

    $stmt->execute([$id]);

    return (bool) $stmt->fetchColumn();
}

/**
 * Проверяет путь к изображению.
 *
 * Ожидается относительный путь к файлу на сайте,
 * например images/dishes/pasta.jpg.
 *
 * Внешние URL и пути с обходом директорий запрещены.
 */
function getProductImagePath($value): string
{
    if (!is_string($value)) {
        productResponse(
            false,
            'Некорректный путь к изображению.',
            400
        );
    }

    $path = trim($value);

    if ($path === '') {
        return '';
    }

    if (strlen($path) > 500) {
        productResponse(
            false,
            'Путь к изображению слишком длинный.',
            400
        );
    }

    if (
        str_contains($path, '..')
        || str_contains($path, '\\')
        || preg_match('/[\x00-\x1F\x7F]/', $path)
        || preg_match('/^(?:[a-z][a-z0-9+.-]*:|\/\/)/i', $path)
        || str_starts_with($path, '/')
    ) {
        productResponse(
            false,
            'Допускается только относительный путь к изображению сайта.',
            400
        );
    }

    if (!preg_match(
        '/^[a-zA-Z0-9_\-\/.]+$/',
        $path
    )) {
        productResponse(
            false,
            'Путь к изображению содержит недопустимые символы.',
            400
        );
    }

    return $path;
}

/**
 * Обрабатывает ошибку базы данных.
 */
function handleProductDatabaseError(Throwable $e): void
{
    error_log(
        '[products.php] '
        . get_class($e)
        . ': '
        . $e->getMessage()
    );

    if ($e instanceof PDOException && $e->getCode() === '23000') {
        productResponse(
            false,
            'Операция нарушает ограничение базы данных.',
            409
        );
    }

    productResponse(
        false,
        'Не удалось выполнить операцию с блюдом. Попробуйте позже.',
        500
    );
}

/*
|--------------------------------------------------------------------------
| Проверка подключения и прав
|--------------------------------------------------------------------------
*/

if (!isset($pdo) || !$pdo instanceof PDO) {
    error_log('[products.php] PDO connection is not available');

    productResponse(
        false,
        'Ошибка подключения к базе данных.',
        500
    );
}

$input = getProductInput();

$action = $_GET['action']
    ?? $input['action']
    ?? $_POST['action']
    ?? '';

if (!is_string($action) || $action === '') {
    productResponse(
        false,
        'Не указано действие.',
        400
    );
}

$allowedActions = [
    'add',
    'update',
    'delete',
    'restore',
];

if (!in_array($action, $allowedActions, true)) {
    productResponse(
        false,
        'Некорректное действие.',
        400
    );
}

/*
 * Все действия этого API изменяют меню.
 * Они доступны только администраторам.
 */
requireAdmin();

/*
|--------------------------------------------------------------------------
| Выполнение действия
|--------------------------------------------------------------------------
*/

try {
    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | Добавление блюда
        |--------------------------------------------------------------------------
        */
        case 'add':
            requireProductMethod(['POST']);

            $categoryId = getProductPositiveInt(
                getProductValue($input, 'category_id'),
                'Выберите корректную категорию.'
            );

            $name = getProductString(
                getProductValue($input, 'name', ''),
                'Название блюда',
                150,
                true
            );

            $description = getProductString(
                getProductValue($input, 'description', ''),
                'Описание',
                5000
            );

            $price = getProductPrice(
                getProductValue($input, 'price')
            );

            $imageValue = getProductValue(
                $input,
                'image_path',
                'images/steak-bg.webp'
            );

            $imagePath = getProductImagePath($imageValue);

            if ($imagePath === '') {
                $imagePath = 'images/steak-bg.webp';
            }

            if (!productCategoryExists($pdo, $categoryId)) {
                productResponse(
                    false,
                    'Выбранная категория не существует или удалена.',
                    400
                );
            }

            $stmt = $pdo->prepare(
                'INSERT INTO products
                    (category_id, name, description, price, image_path)
                 VALUES (?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $categoryId,
                $name,
                $description,
                $price,
                $imagePath,
            ]);

            productResponse(
                true,
                'Блюдо успешно добавлено в меню.',
                201,
                [
                    'id' => (int) $pdo->lastInsertId(),
                    'product' => [
                        'category_id' => $categoryId,
                        'name' => $name,
                        'description' => $description,
                        'price' => (float) $price,
                        'image_path' => $imagePath,
                    ],
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | Редактирование блюда
        |--------------------------------------------------------------------------
        */
        case 'update':
            requireProductMethod(['POST']);

            $id = getProductPositiveInt(
                getProductValue($input, 'id'),
                'Неверный ID блюда.'
            );

            $categoryId = getProductPositiveInt(
                getProductValue($input, 'category_id'),
                'Выберите корректную категорию.'
            );

            $name = getProductString(
                getProductValue($input, 'name', ''),
                'Название блюда',
                150,
                true
            );

            $description = getProductString(
                getProductValue($input, 'description', ''),
                'Описание',
                5000
            );

            $price = getProductPrice(
                getProductValue($input, 'price')
            );

            if (!productExists($pdo, $id)) {
                productResponse(
                    false,
                    'Блюдо не найдено.',
                    404
                );
            }

            if (!productCategoryExists($pdo, $categoryId)) {
                productResponse(
                    false,
                    'Выбранная категория не существует или удалена.',
                    400
                );
            }

            /*
             * Если image_path не передан, сохраняем существующее
             * изображение. Если передана пустая строка, тоже сохраняем
             * существующее изображение.
             */
            $imageWasProvided = array_key_exists('image_path', $input)
                || array_key_exists('image_path', $_POST);

            if ($imageWasProvided) {
                $imagePath = getProductImagePath(
                    getProductValue($input, 'image_path', '')
                );

                if ($imagePath === '') {
                    $stmt = $pdo->prepare(
                        'UPDATE products
                         SET category_id = ?,
                             name = ?,
                             description = ?,
                             price = ?
                         WHERE id = ?'
                    );

                    $stmt->execute([
                        $categoryId,
                        $name,
                        $description,
                        $price,
                        $id,
                    ]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE products
                         SET category_id = ?,
                             name = ?,
                             description = ?,
                             price = ?,
                             image_path = ?
                         WHERE id = ?'
                    );

                    $stmt->execute([
                        $categoryId,
                        $name,
                        $description,
                        $price,
                        $imagePath,
                        $id,
                    ]);
                }
            } else {
                $stmt = $pdo->prepare(
                    'UPDATE products
                     SET category_id = ?,
                         name = ?,
                         description = ?,
                         price = ?
                     WHERE id = ?'
                );

                $stmt->execute([
                    $categoryId,
                    $name,
                    $description,
                    $price,
                    $id,
                ]);
            }

            productResponse(
                true,
                'Блюдо успешно обновлено.',
                200,
                [
                    'id' => $id,
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | Мягкое удаление блюда
        |--------------------------------------------------------------------------
        */
        case 'delete':
            requireProductMethod(['POST']);

            $id = getProductPositiveInt(
                getProductValue($input, 'id'),
                'Неверный ID блюда.'
            );

            if (!productExists($pdo, $id)) {
                productResponse(
                    false,
                    'Блюдо не найдено.',
                    404
                );
            }

            $stmt = $pdo->prepare(
                'UPDATE products
                 SET deleted_at = NOW()
                 WHERE id = ?
                   AND deleted_at IS NULL'
            );

            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                productResponse(
                    false,
                    'Блюдо уже удалено.',
                    409
                );
            }

            productResponse(
                true,
                'Блюдо успешно удалено.',
                200,
                [
                    'id' => $id,
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | Восстановление блюда
        |--------------------------------------------------------------------------
        */
        case 'restore':
            requireProductMethod(['POST']);

            $id = getProductPositiveInt(
                getProductValue($input, 'id'),
                'Неверный ID блюда.'
            );

            if (!productExists($pdo, $id)) {
                productResponse(
                    false,
                    'Блюдо не найдено.',
                    404
                );
            }

            /*
             * Не разрешаем восстановить блюдо в удалённую категорию.
             */
            $categoryStmt = $pdo->prepare(
                'SELECT c.deleted_at
                 FROM products p
                 INNER JOIN categories c ON c.id = p.category_id
                 WHERE p.id = ?
                 LIMIT 1'
            );

            $categoryStmt->execute([$id]);

            $categoryDeletedAt = $categoryStmt->fetchColumn();

            if ($categoryDeletedAt === false) {
                productResponse(
                    false,
                    'Категория блюда не найдена.',
                    409
                );
            }

            if ($categoryDeletedAt !== null) {
                productResponse(
                    false,
                    'Нельзя восстановить блюдо: его категория удалена. Сначала восстановите категорию.',
                    409
                );
            }

            $stmt = $pdo->prepare(
                'UPDATE products
                 SET deleted_at = NULL
                 WHERE id = ?
                   AND deleted_at IS NOT NULL'
            );

            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                productResponse(
                    false,
                    'Блюдо уже находится в меню.',
                    409
                );
            }

            productResponse(
                true,
                'Блюдо успешно восстановлено в меню.',
                200,
                [
                    'id' => $id,
                ]
            );
    }
} catch (Throwable $e) {
    handleProductDatabaseError($e);
}