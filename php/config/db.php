<?php
declare(strict_types=1);

/**
 * Конфигурация и подключение к MySQL через PDO.
 *
 * Создаёт подключение и сохраняет его в переменной $pdo.
 */

$host = getenv('DB_HOST') ?: 'localhost';
$db   = getenv('DB_NAME') ?: 'ogonyok_db';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') !== false
    ? getenv('DB_PASS')
    : '';

$charset = 'utf8mb4';

$dsn = sprintf(
    'mysql:host=%s;dbname=%s;charset=%s',
    $host,
    $db,
    $charset
);

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
    PDO::ATTR_STRINGIFY_FETCHES  => false,
    PDO::ATTR_PERSISTENT         => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    // Подробности остаются в серверном журнале.
    error_log(
        '[Database] Connection failed: ' . $e->getMessage()
    );

    // Не раскрываем пользователю имя сервера, базы,
    // учётные данные и внутренние детали подключения.
    http_response_code(500);

    if (
        !headers_sent() &&
        stripos(
            $_SERVER['HTTP_ACCEPT'] ?? '',
            'application/json'
        ) !== false
    ) {
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            [
                'success' => false,
                'message' => 'Внутренняя ошибка сервера'
            ],
            JSON_UNESCAPED_UNICODE
        );
    } else {
        echo 'Внутренняя ошибка сервера';
    }

    exit;
}