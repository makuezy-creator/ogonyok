<?php
/**
 * Страница регистрации нового пользователя.
 * Авторизованные пользователи перенаправляются в личный кабинет.
 * Обработка формы выполняется в js/auth.js.
 */

require_once 'php/handlers/session.php';

// Авторизованному пользователю регистрация не нужна.
if (isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$currentUser = null;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0b0b0b">

    <title>Регистрация | Ресторан «Огонёк»</title>
    <meta name="description" content="Создайте аккаунт ресторана «Огонёк», чтобы сохранять адреса доставки и отслеживать историю заказов.">

    <link rel="icon" type="image/png" href="images/favicon.png">

    <!-- Стили сайта -->
    <link rel="stylesheet" href="css/fonts.css?v=1.0">
    <link rel="stylesheet" href="css/style.css?v=2.2">
    <link rel="stylesheet" href="css/cart.css?v=1.2">
    <link rel="stylesheet" href="css/auth.css?v=2.1">
    <link rel="stylesheet" href="css/responsive.css?v=1.5">

    <!-- Данные пользователя для клиентского JavaScript -->
    <script>
        window.currentUser = null;
    </script>
</head>
<body>
    <?php include 'php/includes/header.php'; ?>

    <main class="auth-section" aria-labelledby="register-title">
            <div class="auth-container">
                <header class="auth-header">
                    <h1 id="register-title">Регистрация</h1>
                    <p>Создайте аккаунт в ресторане «Огонёк»</p>
                </header>

                <form id="register-form" class="auth-form" novalidate>
                    <div class="form-group">
                        <label for="register-name">Имя</label>
                        <input
                            type="text"
                            id="register-name"
                            name="name"
                            placeholder="Иван"
                            autocomplete="name"
                            minlength="2"
                            maxlength="100"
                            required
                        >
                        <span class="error-message" aria-live="polite"></span>
                    </div>

                    <div class="form-group">
                        <label for="register-email">E-mail</label>
                        <input
                            type="email"
                            id="register-email"
                            name="email"
                            placeholder="example@mail.ru"
                            autocomplete="email"
                            maxlength="254"
                            autocapitalize="none"
                            spellcheck="false"
                            required
                        >
                        <span class="error-message" aria-live="polite"></span>
                    </div>

                    <div class="form-group">
                        <label for="register-phone">Телефон</label>
                        <input
                            type="tel"
                            id="register-phone"
                            name="phone"
                            placeholder="+7 (999) 999-99-99"
                            autocomplete="tel"
                            inputmode="tel"
                            maxlength="18"
                            required
                        >
                        <span class="error-message" aria-live="polite"></span>
                    </div>

                    <div class="form-group">
                        <label for="register-password">Пароль</label>
                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="register-password"
                                name="password"
                                placeholder="Не менее 6 символов"
                                autocomplete="new-password"
                                minlength="6"
                                maxlength="128"
                                required
                            >
                            <button
                                type="button"
                                class="password-toggle"
                                aria-label="Показать пароль"
                                aria-pressed="false"
                            >
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <span class="error-message" aria-live="polite"></span>
                    </div>

                    <div class="form-group">
                        <label for="register-confirm">Подтвердите пароль</label>
                        <div class="password-wrapper">
                            <input
                                type="password"
                                id="register-confirm"
                                name="password_confirmation"
                                placeholder="Повторите пароль"
                                autocomplete="new-password"
                                minlength="6"
                                maxlength="128"
                                required
                            >
                            <button
                                type="button"
                                class="password-toggle"
                                aria-label="Показать пароль"
                                aria-pressed="false"
                            >
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>
                        </div>
                        <span class="error-message" aria-live="polite"></span>
                    </div>

                    <button type="submit" class="auth-btn">Зарегистрироваться</button>
                </form>

                <p class="auth-link-text">
                    Уже есть аккаунт?
                    <a href="login.php">Войти</a>
                </p>
            </div>
    </main>

    <?php include 'php/includes/footer.php'; ?>

</body>
</html>