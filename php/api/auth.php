<?php

declare(strict_types=1);

/**
 * API аутентификации и управления профилем.
 *
 * Доступные действия:
 * - register       — регистрация;
 * - login          — авторизация;
 * - logout         — выход;
 * - update_profile — обновление контактных данных.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../handlers/session.php';
require_once __DIR__ . '/../handlers/validate.php';

/**
 * Отправляет JSON-ответ и завершает выполнение.
 */
function authResponse(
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
 * Читает входные данные из JSON или POST.
 */
function getAuthInput(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== false) {
        $rawInput = file_get_contents('php://input');

        if ($rawInput === false || trim($rawInput) === '') {
            return [];
        }

        $input = json_decode($rawInput, true);

        if (json_last_error() !== JSON_ERROR_NONE || !is_array($input)) {
            authResponse(
                400,
                false,
                'Некорректный формат JSON.'
            );
        }

        return $input;
    }

    return $_POST;
}

/**
 * Получает строковое поле из запроса.
 */
function getAuthString(
    array $input,
    string $key,
    bool $clean = false
): string {
    $value = $input[$key] ?? '';

    if (!is_string($value)) {
        authResponse(
            422,
            false,
            'Некорректное значение поля: ' . $key . '.'
        );
    }

    return $clean ? Validate::clean($value) : trim($value);
}

/**
 * Проверяет, что запрос использует POST.
 */
function requirePost(): void
{
    if (strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        header('Allow: POST');

        authResponse(
            405,
            false,
            'Метод запроса не поддерживается.'
        );
    }
}

/**
 * Формирует безопасный объект пользователя для ответа.
 */
function formatAuthUser(array $user): array
{
    return [
        'id' => (int) $user['id'],
        'name' => (string) $user['name'],
        'email' => (string) $user['email'],
        'phone' => (string) ($user['phone'] ?? ''),
        'role' => (string) $user['role'],
    ];
}

/**
 * Проверяет email на формат и приводит его к нижнему регистру.
 */
function normalizeEmail(string $email): string
{
    return strtolower(trim($email));
}

/**
 * Проверяет уникальность email.
 */
function emailExists(
    PDO $pdo,
    string $email,
    ?int $excludeUserId = null
): bool {
    if ($excludeUserId !== null) {
        $stmt = $pdo->prepare(
            'SELECT id
             FROM users
             WHERE email = ? AND id != ?
             LIMIT 1'
        );

        $stmt->execute([$email, $excludeUserId]);
    } else {
        $stmt = $pdo->prepare(
            'SELECT id
             FROM users
             WHERE email = ?
             LIMIT 1'
        );

        $stmt->execute([$email]);
    }

    return $stmt->fetch(PDO::FETCH_ASSOC) !== false;
}

try {
    $input = getAuthInput();

    $action = $_GET['action']
        ?? $input['action']
        ?? $_POST['action']
        ?? '';

    if (!is_string($action)) {
        authResponse(
            400,
            false,
            'Некорректное действие.'
        );
    }

    switch ($action) {
        /*
         * Регистрация пользователя.
         */
        case 'register':
            requirePost();

            $name = getAuthString($input, 'name', true);
            $email = normalizeEmail(
                getAuthString($input, 'email')
            );
            $phone = Validate::clean(
                getAuthString($input, 'phone')
            );
            $password = getAuthString($input, 'password');

            if (!Validate::string($name, 2)) {
                authResponse(
                    422,
                    false,
                    'Имя должно содержать не менее 2 символов.'
                );
            }

            if (!Validate::email($email)) {
                authResponse(
                    422,
                    false,
                    'Введите корректный E-mail.'
                );
            }

            if (!Validate::phone($phone)) {
                authResponse(
                    422,
                    false,
                    'Введите телефон в формате +7 (XXX) XXX-XX-XX.'
                );
            }

            if (!Validate::string($password, 6)) {
                authResponse(
                    422,
                    false,
                    'Пароль должен содержать не менее 6 символов.'
                );
            }

            if (emailExists($pdo, $email)) {
                authResponse(
                    409,
                    false,
                    'Пользователь с таким E-mail уже зарегистрирован.'
                );
            }

            $passwordHash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            if ($passwordHash === false) {
                throw new RuntimeException(
                    'Не удалось создать хеш пароля.'
                );
            }

            $stmt = $pdo->prepare(
                "INSERT INTO users (
                    name,
                    email,
                    phone,
                    password_hash,
                    role
                ) VALUES (?, ?, ?, ?, 'user')"
            );

            $stmt->execute([
                $name,
                $email,
                $phone,
                $passwordHash,
            ]);

            $userId = (int) $pdo->lastInsertId();

            // Предотвращаем фиксацию идентификатора сессии.
            if (session_status() === PHP_SESSION_ACTIVE) {
                if (!session_regenerate_id(true)) {
                    throw new RuntimeException(
                        'Не удалось обновить идентификатор сессии.'
                    );
                }
            }

            $user = [
                'id' => $userId,
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'role' => 'user',
            ];

            $_SESSION['user'] = $user;

            authResponse(
                201,
                true,
                'Регистрация прошла успешно.',
                [
                    'user' => $user,
                ]
            );

        /*
         * Авторизация пользователя.
         */
        case 'login':
            requirePost();

            $email = normalizeEmail(
                getAuthString($input, 'email')
            );
            $password = getAuthString($input, 'password');

            if ($email === '' || $password === '') {
                authResponse(
                    422,
                    false,
                    'Заполните все поля.'
                );
            }

            if (!Validate::email($email)) {
                authResponse(
                    422,
                    false,
                    'Введите корректный E-mail.'
                );
            }

            $stmt = $pdo->prepare(
                'SELECT id, name, email, phone, password_hash, role
                 FROM users
                 WHERE email = ?
                 LIMIT 1'
            );

            $stmt->execute([$email]);

            $dbUser = $stmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$dbUser
                || !password_verify(
                    $password,
                    $dbUser['password_hash']
                )
            ) {
                authResponse(
                    401,
                    false,
                    'Неверный E-mail или пароль.'
                );
            }

            if (session_status() !== PHP_SESSION_ACTIVE) {
                throw new RuntimeException(
                    'Сессия не была запущена.'
                );
            }

            if (!session_regenerate_id(true)) {
                throw new RuntimeException(
                    'Не удалось обновить идентификатор сессии.'
                );
            }

            $user = formatAuthUser($dbUser);

            $_SESSION['user'] = $user;

            authResponse(
                200,
                true,
                'Вход выполнен успешно.',
                [
                    'user' => $user,
                ]
            );

        /*
         * Выход из аккаунта.
         */
        case 'logout':
            requirePost();

            if (session_status() !== PHP_SESSION_ACTIVE) {
                authResponse(
                    200,
                    true,
                    'Вы успешно вышли из аккаунта.'
                );
            }

            // Удаляем данные пользователя из сессии.
            $_SESSION = [];

            // Удаляем cookie сессии, если cookie используется.
            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    [
                        'expires' => time() - 42000,
                        'path' => $params['path'],
                        'domain' => $params['domain'],
                        'secure' => $params['secure'],
                        'httponly' => $params['httponly'],
                        'samesite' => $params['samesite'] ?? 'Lax',
                    ]
                );
            }

            session_destroy();

            authResponse(
                200,
                true,
                'Вы успешно вышли из аккаунта.'
            );

        /*
         * Обновление контактных данных пользователя.
         */
        case 'update_profile':
            requirePost();

            if (!isLoggedIn()) {
                authResponse(
                    401,
                    false,
                    'Необходима авторизация.'
                );
            }

            $currentUser = getCurrentUser();

            if (
                !is_array($currentUser)
                || !isset($currentUser['id'])
            ) {
                authResponse(
                    401,
                    false,
                    'Не удалось определить пользователя.'
                );
            }

            $userId = filter_var(
                $currentUser['id'],
                FILTER_VALIDATE_INT
            );

            if ($userId === false || $userId <= 0) {
                authResponse(
                    401,
                    false,
                    'Некорректные данные сессии.'
                );
            }

            $email = normalizeEmail(
                getAuthString($input, 'email')
            );

            $phone = Validate::clean(
                getAuthString($input, 'phone')
            );

            if (!Validate::email($email)) {
                authResponse(
                    422,
                    false,
                    'Введите корректный E-mail.'
                );
            }

            if (!Validate::phone($phone)) {
                authResponse(
                    422,
                    false,
                    'Введите телефон в формате +7 (XXX) XXX-XX-XX.'
                );
            }

            if (emailExists($pdo, $email, (int) $userId)) {
                authResponse(
                    409,
                    false,
                    'Пользователь с таким E-mail уже зарегистрирован.'
                );
            }

            $stmt = $pdo->prepare(
                'UPDATE users
                 SET email = ?, phone = ?
                 WHERE id = ?'
            );

            $stmt->execute([
                $email,
                $phone,
                $userId,
            ]);

            $_SESSION['user']['email'] = $email;
            $_SESSION['user']['phone'] = $phone;

            authResponse(
                200,
                true,
                'Профиль успешно обновлён.',
                [
                    'user' => $_SESSION['user'],
                ]
            );

        default:
            authResponse(
                400,
                false,
                'Некорректное или неизвестное действие.'
            );
    }
} catch (PDOException $e) {
    error_log(
        '[Auth API][Database] ' . $e->getMessage()
    );

    // SQLSTATE 23000 часто означает нарушение ограничения уникальности.
    if ($e->getCode() === '23000') {
        authResponse(
            409,
            false,
            'Не удалось сохранить данные. Проверьте E-mail и повторите попытку.'
        );
    }

    authResponse(
        500,
        false,
        'Ошибка базы данных. Попробуйте позже.'
    );
} catch (Throwable $e) {
    error_log(
        '[Auth API] '
        . get_class($e)
        . ': '
        . $e->getMessage()
    );

    authResponse(
        500,
        false,
        'Внутренняя ошибка сервера. Попробуйте позже.'
    );
}