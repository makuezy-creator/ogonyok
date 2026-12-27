<?php
/**
 * Страница авторизации и личного кабинета ресторана «Огонёк».
 *
 * Для гостей отображается форма входа.
 * Для авторизованных пользователей отображается личный кабинет.
 *
 * Логика взаимодействия с интерфейсом находится в js/auth.js.
 */

require_once __DIR__ . '/php/handlers/session.php';

$currentUser = getCurrentUser();

$userForFrontend = null;

if ($currentUser) {
    $userForFrontend = [
        'id' => $currentUser['id'] ?? null,
        'name' => $currentUser['name'] ?? '',
        'email' => $currentUser['email'] ?? '',
        'phone' => $currentUser['phone'] ?? '',
        'role' => $currentUser['role'] ?? 'user',
    ];
}
?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Личный кабинет | Ресторан «Огонёк»</title>

    <link rel="icon" type="image/png" href="images/favicon.png">

    <link rel="stylesheet" href="css/fonts.css?v=1.0">
    <link rel="stylesheet" href="css/style.css?v=2.2">
    <link rel="stylesheet" href="css/cart.css?v=1.2">
    <link rel="stylesheet" href="css/auth.css?v=2.1">
    <link rel="stylesheet" href="css/responsive.css?v=1.5">

    <script>
        window.currentUser = <?= json_encode(
            $userForFrontend,
            JSON_UNESCAPED_UNICODE
            | JSON_HEX_TAG
            | JSON_HEX_AMP
            | JSON_HEX_APOS
            | JSON_HEX_QUOT
        ) ?>;
    </script>
</head>

<body>

    <?php include __DIR__ . '/php/includes/header.php'; ?>

    <main class="auth-section">
        <div class="auth-container">

            <!-- =================================================
                 ЛИЧНЫЙ КАБИНЕТ
                 ================================================= -->

            <section
                id="profile-view"
                class="profile-grid"
                aria-label="Личный кабинет"
                style="display: none;"
            >

                <!-- Боковая панель профиля -->

                <aside class="profile-sidebar">

                    <header class="auth-header profile-header">
                        <h1>Личный кабинет</h1>
                        <p>Информация об аккаунте</p>
                    </header>

                    <div
                        class="profile-avatar"
                        id="profile-avatar"
                        aria-hidden="true"
                    >?</div>

                    <div
                        class="profile-name"
                        id="profile-name"
                    >Имя Фамилия</div>

                    <!-- Просмотр данных -->

                    <div
                        class="profile-info-view"
                        id="profile-info-view"
                    >

                        <div
                            class="profile-email"
                            id="profile-email"
                        >email@example.com</div>

                        <div
                            class="profile-phone"
                            id="profile-phone"
                        >Телефон не указан</div>

                        <button
                            type="button"
                            class="edit-profile-btn"
                            id="edit-profile-btn"
                        >
                            Редактировать профиль
                        </button>

                    </div>

                    <!-- Редактирование данных -->

                    <form
                        class="profile-info-edit"
                        id="profile-info-edit"
                        style="display: none;"
                        novalidate
                    >

                        <div class="form-group">
                            <label for="profile-edit-email">
                                E-mail
                            </label>

                            <input
                                type="email"
                                id="profile-edit-email"
                                autocomplete="email"
                                required
                            >

                            <span class="error-message"></span>
                        </div>

                        <div class="form-group">
                            <label for="profile-edit-phone">
                                Телефон
                            </label>

                            <input
                                type="tel"
                                id="profile-edit-phone"
                                placeholder="+7 (XXX) XXX-XX-XX"
                                autocomplete="tel"
                                required
                            >

                            <span class="error-message"></span>
                        </div>

                        <div class="profile-edit-buttons">

                            <button
                                type="submit"
                                class="save-profile-btn"
                            >
                                Сохранить
                            </button>

                            <button
                                type="button"
                                class="cancel-profile-btn"
                                id="cancel-profile-btn"
                            >
                                Отмена
                            </button>

                        </div>

                    </form>

                    <!-- Панель администратора -->

                    <?php if (
                        $currentUser
                        && ($currentUser['role'] ?? '') === 'admin'
                    ): ?>

                        <a
                            href="admin.php"
                            class="admin-panel-btn-profile"
                        >
                            Панель управления
                        </a>

                    <?php endif; ?>

                </aside>

                <!-- Основная область кабинета -->

                <div class="profile-content">

                    <!-- Адреса доставки -->

                    <section class="profile-section">

                        <div class="profile-section-header">

                            <h2 class="address-title">
                                Адреса доставки
                            </h2>

                            <button
                                type="button"
                                class="add-address-btn"
                                id="add-address-toggle-btn"
                            >
                                + Добавить адрес
                            </button>

                        </div>

                        <div
                            id="profile-addresses-list"
                            class="profile-addresses-list"
                        ></div>

                        <!-- Форма добавления и редактирования адреса -->

                        <form
                            id="profile-address-form"
                            class="profile-address-form"
                            style="display: none;"
                            data-edit-id=""
                        >

                            <h3 id="address-form-title">
                                Добавить новый адрес
                            </h3>

                            <div class="form-group">
                                <label for="profile-address-label">
                                    Название адреса
                                </label>

                                <input
                                    type="text"
                                    id="profile-address-label"
                                    placeholder="Дом"
                                    autocomplete="off"
                                    required
                                >

                                <span class="error-message"></span>
                            </div>

                            <div class="form-group">
                                <label for="profile-city">
                                    Город
                                </label>

                                <input
                                    type="text"
                                    id="profile-city"
                                    value="Ухта"
                                    readonly
                                    required
                                >
                            </div>

                            <div class="form-group">
                                <label for="profile-street">
                                    Улица
                                </label>

                                <input
                                    type="text"
                                    id="profile-street"
                                    placeholder="ул. Ленина"
                                    autocomplete="address-line1"
                                    required
                                >

                                <span class="error-message"></span>
                            </div>

                            <div class="profile-address-row">

                                <div class="form-group">
                                    <label for="profile-house">
                                        Дом
                                    </label>

                                    <input
                                        type="text"
                                        id="profile-house"
                                        placeholder="10"
                                        required
                                    >

                                    <span class="error-message"></span>
                                </div>

                                <div class="form-group">
                                    <label for="profile-entrance">
                                        Подъезд
                                    </label>

                                    <input
                                        type="text"
                                        id="profile-entrance"
                                        placeholder="1"
                                    >
                                </div>

                                <div class="form-group">
                                    <label for="profile-apartment">
                                        Квартира / офис
                                    </label>

                                    <input
                                        type="text"
                                        id="profile-apartment"
                                        placeholder="45"
                                    >
                                </div>

                            </div>

                            <div class="profile-address-form-buttons">

                                <button
                                    type="submit"
                                    class="auth-btn"
                                    id="profile-address-save-btn"
                                >
                                    Сохранить адрес
                                </button>

                                <button
                                    type="button"
                                    class="cancel-address-btn"
                                    id="profile-address-cancel-btn"
                                >
                                    Отмена
                                </button>

                            </div>

                        </form>

                    </section>

                    <!-- История заказов -->

                    <section class="profile-section profile-history-section">

                        <header class="profile-section-header">
                            <h2 class="address-title">
                                История заказов
                            </h2>
                        </header>

                        <div
                            id="profile-orders-list"
                            class="profile-orders-list"
                        ></div>

                    </section>

                    <!-- История бронирований -->

                    <section class="profile-section profile-history-section">

                        <header class="profile-section-header">

                            <h2 class="address-title">
                                История бронирований
                            </h2>

                            <a
                                href="booking.php"
                                class="add-address-btn profile-booking-btn"
                            >
                                + Забронировать стол
                            </a>

                        </header>

                        <div
                            id="profile-bookings-list"
                            class="profile-orders-list"
                        ></div>

                    </section>

                </div>

            </section>

            <!-- =================================================
                 ФОРМА ВХОДА
                 ================================================= -->

            <section
                id="login-view"
                class="login-view"
                aria-label="Вход в аккаунт"
            >

                <header class="auth-header">
                    <h1>Войти</h1>
                    <p>Добро пожаловать в «Огонёк»</p>
                </header>

                <form
                    id="login-form"
                    class="auth-form"
                    novalidate
                >

                    <div class="form-group">

                        <label for="login-email">
                            E-mail
                        </label>

                        <input
                            type="email"
                            id="login-email"
                            placeholder="example@mail.ru"
                            autocomplete="email"
                            required
                        >

                        <span class="error-message"></span>

                    </div>

                    <div class="form-group">

                        <label for="login-password">
                            Пароль
                        </label>

                        <div class="password-wrapper">

                            <input
                                type="password"
                                id="login-password"
                                placeholder="Введите пароль"
                                autocomplete="current-password"
                                required
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                aria-label="Показать или скрыть пароль"
                                aria-pressed="false"
                            >
                                <svg
                                    width="20"
                                    height="20"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                            </button>

                        </div>

                        <span class="error-message"></span>

                    </div>

                    <button
                        type="submit"
                        class="auth-btn"
                    >
                        Войти
                    </button>

                </form>

                <p class="auth-link-text">
                    Нет аккаунта?
                    <a href="register.php">
                        Зарегистрироваться
                    </a>
                </p>

            </section>

        </div>
    </main>

    <!-- =====================================================
         МОДАЛЬНОЕ ОКНО ПОДТВЕРЖДЕНИЯ
         ===================================================== -->

    <div
        class="confirm-modal"
        id="confirm-modal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-modal-title"
        aria-describedby="confirm-modal-message"
    >

        <div class="confirm-dialog">

            <header class="confirm-dialog__header">

                <div
                    class="confirm-dialog__icon"
                    aria-hidden="true"
                >
                    <svg viewBox="0 0 24 24">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                    </svg>
                </div>

                <h2
                    class="confirm-dialog__title"
                    id="confirm-modal-title"
                >
                    Подтверждение
                </h2>

            </header>

            <div
                class="confirm-dialog__body"
                id="confirm-modal-message"
            >
                Вы действительно хотите выполнить это действие?
            </div>

            <footer class="confirm-dialog__footer">

                <button
                    type="button"
                    class="confirm-dialog__btn confirm-dialog__btn--cancel"
                    id="confirm-modal-cancel"
                >
                    Отмена
                </button>

                <button
                    type="button"
                    class="confirm-dialog__btn confirm-dialog__btn--confirm"
                    id="confirm-modal-confirm"
                >
                    Да, продолжить
                </button>

            </footer>

        </div>

    </div>

    <!-- =====================================================
         ИНИЦИАЛИЗАЦИЯ ИНТЕРФЕЙСА
         ===================================================== -->

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const currentUser = window.currentUser;
            const loginView = document.getElementById('login-view');
            const profileView = document.getElementById('profile-view');
            const container = document.querySelector('.auth-container');

            if (!currentUser) {
                return;
            }

            if (container) {
                container.classList.add('profile-mode');
            }

            if (loginView) {
                loginView.style.display = 'none';
            }

            if (profileView) {
                profileView.style.display = 'grid';
            }

            const profileName = document.getElementById('profile-name');
            const profileEmail = document.getElementById('profile-email');
            const profilePhone = document.getElementById('profile-phone');
            const profileAvatar = document.getElementById('profile-avatar');

            const name = currentUser.name || 'Пользователь';

            if (profileName) {
                profileName.textContent = name;
            }

            if (profileEmail) {
                profileEmail.textContent = currentUser.email || '';
            }

            if (profilePhone) {
                profilePhone.textContent =
                    currentUser.phone || 'Телефон не указан';
            }

            if (profileAvatar) {
                profileAvatar.textContent = name.charAt(0).toUpperCase();
            }
        });
    </script>

    <?php include __DIR__ . '/php/includes/footer.php'; ?>

</body>
</html>