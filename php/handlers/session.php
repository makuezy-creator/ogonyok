<?php

declare(strict_types=1);

date_default_timezone_set('Europe/Moscow');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']);
}

function getCurrentUser(): ?array
{
    return isLoggedIn() ? $_SESSION['user'] : null;
}

function isAjaxRequest(): bool
{
    $requestedWith = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    return strtolower($requestedWith) === 'xmlhttprequest'
        || str_contains($accept, 'application/json')
        || str_contains($contentType, 'application/json');
}

function sendAuthError(int $statusCode, string $message): never
{
    http_response_code($statusCode);

    if (isAjaxRequest()) {
        header('Content-Type: application/json; charset=utf-8');

        echo json_encode(
            [
                'success' => false,
                'message' => $message,
            ],
            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        );
    } else {
        header('Location: login.php');
    }

    exit;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        sendAuthError(401, 'Необходима авторизация');
    }
}

function isAdmin(): bool
{
    return isLoggedIn()
        && ($_SESSION['user']['role'] ?? null) === 'admin';
}

function requireAdmin(): void
{
    if (!isAdmin()) {
        sendAuthError(
            isLoggedIn() ? 403 : 401,
            isLoggedIn() ? 'Доступ запрещён' : 'Необходима авторизация'
        );
    }
}