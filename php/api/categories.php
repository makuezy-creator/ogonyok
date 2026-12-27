<?php
declare(strict_types=1);

/**
 * API категорий меню.
 *
 * Действия:
 * - add     — добавление категории;
 * - update  — редактирование категории;
 * - delete  — мягкое удаление категории;
 * - restore — восстановление категории.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../handlers/session.php';
require_once __DIR__ . '/../handlers/validate.php';

/**
 * Отправляет JSON-ответ и завершает выполнение.
 */
function categoryResponse(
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
 * Получает входные данные из JSON или обычной POST-формы.
 */
function getCategoryInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== false) {
        $rawInput = file_get_contents('php://input');

        if ($rawInput === false || trim($rawInput) === '') {
            return [];
        }

        $decoded = json_decode($rawInput, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
            categoryResponse(
                false,
                'Некорректный формат JSON',
                400
            );
        }

        return $decoded;
    }

    return $_POST;
}

/**
 * Возвращает значение из JSON/POST-данных.
 */
function getCategoryValue(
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
 * Проверяет положительный целочисленный идентификатор.
 */
function getCategoryId($value): int
{
    if (
        !is_scalar($value)
        || is_bool($value)
        || filter_var($value, FILTER_VALIDATE_INT) === false
    ) {
        categoryResponse(
            false,
            'Некорректный ID категории',
            400
        );
    }

    $id = (int) $value;

    if ($id <= 0) {
        categoryResponse(
            false,
            'Некорректный ID категории',
            400
        );
    }

    return $id;
}

/**
 * Проверяет и нормализует порядок сортировки.
 */
function getCategorySortOrder($value): int
{
    if ($value === null || $value === '') {
        return 0;
    }

    if (
        !is_scalar($value)
        || is_bool($value)
        || filter_var($value, FILTER_VALIDATE_INT) === false
    ) {
        categoryResponse(
            false,
            'Порядок сортировки должен быть целым числом',
            400
        );
    }

    $sortOrder = (int) $value;

    if ($sortOrder < 0 || $sortOrder > 1000000) {
        categoryResponse(
            false,
            'Порядок сортировки должен быть от 0 до 1000000',
            400
        );
    }

    return $sortOrder;
}

/**
 * Создаёт slug из названия категории.
 */
function generateSlug(string $str): string
{
    $rus = [
        'а', 'б', 'в', 'г', 'д', 'е', 'ё', 'ж', 'з', 'и',
        'й', 'к', 'л', 'м', 'н', 'о', 'п', 'р', 'с', 'т',
        'у', 'ф', 'х', 'ц', 'ч', 'ш', 'щ', 'ъ', 'ы', 'ь',
        'э', 'ю', 'я',
    ];

    $lat = [
        'a', 'b', 'v', 'g', 'd', 'e', 'yo', 'zh', 'z', 'i',
        'y', 'k', 'l', 'm', 'n', 'o', 'p', 'r', 's', 't',
        'u', 'f', 'h', 'ts', 'ch', 'sh', 'shch', '', 'y', '',
        'e', 'yu', 'ya',
    ];

    $str = mb_strtolower(trim($str), 'UTF-8');

    $str = str_replace($rus, $lat, $str);

    $str = preg_replace('/[^a-z0-9]+/i', '-', $str) ?? '';

    return trim(strtolower($str), '-');
}

/**
 * Проверяет формат и длину названия.
 */
function getCategoryName($value): string
{
    if (!is_string($value) && !is_numeric($value)) {
        categoryResponse(
            false,
            'Укажите корректное название категории',
            400
        );
    }

    $name = trim(Validate::clean((string) $value));

    if (!Validate::string($name, 2)) {
        categoryResponse(
            false,
            'Название категории должно содержать не менее 2 символов',
            400
        );
    }

    if (mb_strlen($name, 'UTF-8') > 100) {
        categoryResponse(
            false,
            'Название категории не должно превышать 100 символов',
            400
        );
    }

    return $name;
}

/**
 * Проверяет и нормализует slug.
 */
function getCategorySlug($value, string $name): string
{
    if ($value === null || trim((string) $value) === '') {
        $slug = generateSlug($name);
    } else {
        if (!is_string($value) && !is_numeric($value)) {
            categoryResponse(
                false,
                'Укажите корректный slug',
                400
            );
        }

        $slug = strtolower(trim((string) $value));
    }

    if ($slug === '') {
        categoryResponse(
            false,
            'Не удалось сформировать slug. Укажите его вручную латинскими буквами',
            400
        );
    }

    if (strlen($slug) > 150) {
        categoryResponse(
            false,
            'Slug не должен превышать 150 символов',
            400
        );
    }

    if (!preg_match('/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/', $slug)) {
        categoryResponse(
            false,
            'Slug может содержать латинские буквы, цифры, дефисы и подчёркивания',
            400
        );
    }

    return $slug;
}

/**
 * Проверяет, существует ли категория.
 */
function categoryExists(PDO $pdo, int $id): bool
{
    $stmt = $pdo->prepare(
        'SELECT id
         FROM categories
         WHERE id = ?
         LIMIT 1'
    );

    $stmt->execute([$id]);

    return (bool) $stmt->fetchColumn();
}

/**
 * Проверяет уникальность slug.
 *
 * При редактировании текущая категория исключается из проверки.
 */
function categorySlugExists(
    PDO $pdo,
    string $slug,
    ?int $excludeId = null
): bool {
    if ($excludeId !== null) {
        $stmt = $pdo->prepare(
            'SELECT id
             FROM categories
             WHERE slug = ? AND id != ?
             LIMIT 1'
        );

        $stmt->execute([$slug, $excludeId]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT id
             FROM categories
             WHERE slug = ?
             LIMIT 1'
        );

        $stmt->execute([$slug]);
    }

    return (bool) $stmt->fetchColumn();
}

/**
 * Проверяет HTTP-метод.
 */
function requireCategoryMethod(array $allowedMethods): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    if (!in_array($method, $allowedMethods, true)) {
        header('Allow: ' . implode(', ', $allowedMethods));

        categoryResponse(
            false,
            'Метод запроса не поддерживается',
            405
        );
    }
}

/**
 * Обрабатывает исключения базы данных.
 */
function handleCategoryDatabaseError(Throwable $e): void
{
    error_log(
        '[categories.php] ' . get_class($e) . ': ' . $e->getMessage()
    );

    if ($e instanceof PDOException && $e->getCode() === '23000') {
        categoryResponse(
            false,
            'Категория с такими данными уже существует или нарушено ограничение базы данных',
            409
        );
    }

    categoryResponse(
        false,
        'Не удалось выполнить операцию с категорией. Попробуйте позже',
        500
    );
}

/*
|--------------------------------------------------------------------------
| Проверка доступа
|--------------------------------------------------------------------------
*/

requireAdmin();

/*
|--------------------------------------------------------------------------
| Получение действия и входных данных
|--------------------------------------------------------------------------
*/

$input = getCategoryInput();

$action = $_GET['action']
    ?? $input['action']
    ?? $_POST['action']
    ?? '';

if (!is_string($action) || $action === '') {
    categoryResponse(
        false,
        'Не указано действие',
        400
    );
}

if (!isset($pdo) || !$pdo instanceof PDO) {
    error_log('[categories.php] PDO connection is not available');

    categoryResponse(
        false,
        'Ошибка подключения к базе данных',
        500
    );
}

/*
|--------------------------------------------------------------------------
| Обработка действий
|--------------------------------------------------------------------------
*/

try {
    switch ($action) {
        /*
        |--------------------------------------------------------------------------
        | Добавление категории
        |--------------------------------------------------------------------------
        */
        case 'add':
            requireCategoryMethod(['POST']);

            $name = getCategoryName(
                getCategoryValue($input, 'name', '')
            );

            $slug = getCategorySlug(
                getCategoryValue($input, 'slug', ''),
                $name
            );

            $sortOrder = getCategorySortOrder(
                getCategoryValue($input, 'sort_order', 0)
            );

            if (categorySlugExists($pdo, $slug)) {
                categoryResponse(
                    false,
                    'Этот slug уже используется другой категорией',
                    409
                );
            }

            $stmt = $pdo->prepare(
                'INSERT INTO categories (name, slug, sort_order)
                 VALUES (?, ?, ?)'
            );

            $stmt->execute([
                $name,
                $slug,
                $sortOrder,
            ]);

            categoryResponse(
                true,
                'Категория успешно создана',
                201,
                [
                    'id' => (int) $pdo->lastInsertId(),
                    'category' => [
                        'name' => $name,
                        'slug' => $slug,
                        'sort_order' => $sortOrder,
                    ],
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | Редактирование категории
        |--------------------------------------------------------------------------
        */
        case 'update':
            requireCategoryMethod(['POST']);

            $id = getCategoryId(
                getCategoryValue($input, 'id')
            );

            $name = getCategoryName(
                getCategoryValue($input, 'name', '')
            );

            $slug = getCategorySlug(
                getCategoryValue($input, 'slug', ''),
                $name
            );

            $sortOrder = getCategorySortOrder(
                getCategoryValue($input, 'sort_order', 0)
            );

            if (!categoryExists($pdo, $id)) {
                categoryResponse(
                    false,
                    'Категория не найдена',
                    404
                );
            }

            if (categorySlugExists($pdo, $slug, $id)) {
                categoryResponse(
                    false,
                    'Этот slug уже используется другой категорией',
                    409
                );
            }

            $stmt = $pdo->prepare(
                'UPDATE categories
                 SET name = ?, slug = ?, sort_order = ?
                 WHERE id = ?'
            );

            $stmt->execute([
                $name,
                $slug,
                $sortOrder,
                $id,
            ]);

            categoryResponse(
                true,
                'Категория успешно обновлена',
                200,
                [
                    'id' => $id,
                    'category' => [
                        'name' => $name,
                        'slug' => $slug,
                        'sort_order' => $sortOrder,
                    ],
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | Мягкое удаление категории
        |--------------------------------------------------------------------------
        */
        case 'delete':
            requireCategoryMethod(['POST']);

            $id = getCategoryId(
                getCategoryValue($input, 'id')
            );

            if (!categoryExists($pdo, $id)) {
                categoryResponse(
                    false,
                    'Категория не найдена',
                    404
                );
            }

            $checkStmt = $pdo->prepare(
                'SELECT COUNT(*)
                 FROM products
                 WHERE category_id = ?
                   AND deleted_at IS NULL'
            );

            $checkStmt->execute([$id]);

            $productsCount = (int) $checkStmt->fetchColumn();

            if ($productsCount > 0) {
                categoryResponse(
                    false,
                    "Нельзя удалить категорию: в ней находятся активные блюда ({$productsCount} шт.). Сначала удалите или переместите блюда.",
                    409,
                    [
                        'products_count' => $productsCount,
                    ]
                );
            }

            $stmt = $pdo->prepare(
                'UPDATE categories
                 SET deleted_at = NOW()
                 WHERE id = ?
                   AND deleted_at IS NULL'
            );

            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                categoryResponse(
                    false,
                    'Категория уже удалена',
                    409
                );
            }

            categoryResponse(
                true,
                'Категория успешно удалена'
            );

        /*
        |--------------------------------------------------------------------------
        | Восстановление категории
        |--------------------------------------------------------------------------
        */
        case 'restore':
            requireCategoryMethod(['POST']);

            $id = getCategoryId(
                getCategoryValue($input, 'id')
            );

            if (!categoryExists($pdo, $id)) {
                categoryResponse(
                    false,
                    'Категория не найдена',
                    404
                );
            }

            $stmt = $pdo->prepare(
                'UPDATE categories
                 SET deleted_at = NULL
                 WHERE id = ?
                   AND deleted_at IS NOT NULL'
            );

            $stmt->execute([$id]);

            if ($stmt->rowCount() === 0) {
                categoryResponse(
                    false,
                    'Категория уже активна',
                    409
                );
            }

            categoryResponse(
                true,
                'Категория успешно восстановлена'
            );

        /*
        |--------------------------------------------------------------------------
        | Неизвестное действие
        |--------------------------------------------------------------------------
        */
        default:
            categoryResponse(
                false,
                'Некорректное действие',
                400
            );
    }
} catch (Throwable $e) {
    handleCategoryDatabaseError($e);
}