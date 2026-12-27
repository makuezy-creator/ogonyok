<?php

declare(strict_types=1);

require_once __DIR__ . '/php/handlers/session.php';
require_once __DIR__ . '/php/handlers/validate.php';

$currentUser = getCurrentUser();

?>
<!DOCTYPE html>
<html lang="ru">

<head>
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Забронировать стол | Ресторан «Огонёк»</title>

    <link rel="stylesheet" href="css/fonts.css?v=1.0">
    <link rel="stylesheet" href="css/style.css?v=2.2">
    <link rel="stylesheet" href="css/cart.css?v=1.2">
    <link rel="stylesheet" href="css/booking.css?v=1.4">
    <link rel="stylesheet" href="css/responsive.css?v=1.3">

    <link rel="icon" type="image/png" href="images/favicon.png">

    <script>
        window.currentUser = <?= json_encode(
            $currentUser,
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE
        ) ?: 'null' ?>;
    </script>
</head>

<body>

    <?php include __DIR__ . '/php/includes/header.php'; ?>

    <main>
        <section class="booking-hero">
        <img
            src="images/restouran-bg.webp"
            alt="Зал ресторана"
            class="booking-hero__image"
            fetchpriority="high"
            decoding="async"
        >

        <div class="booking-hero__overlay"></div>

        <div class="container">
            <div class="booking-hero__content">
                <h1>ЗАБРОНИРОВАТЬ <span>СТОЛ</span></h1>

                <p>
                    Проведите незабываемый вечер в уютной атмосфере ресторана «Огонёк».
                    Пожалуйста, заполните форму ниже, чтобы зарезервировать столик.
                </p>
            </div>
        </div>
    </section>

    <section class="booking-section">
        <div class="container">
            <div class="booking-wrapper">

                <h2 class="booking-title">РЕЗЕРВ СТОЛА</h2>

                <p class="booking-subtitle">
                    Заполните данные, и мы подготовим всё к вашему визиту
                </p>

                <form
                    id="table-booking-form"
                    class="booking-form"
                    novalidate
                >

                    <div class="form-group">
                        <label for="booking-name">Ваше имя *</label>

                        <input
                            type="text"
                            id="booking-name"
                            placeholder="Иван"
                            autocomplete="name"
                            required
                        >

                        <span class="error-message"></span>
                    </div>

                    <div class="form-group">
                        <label for="booking-phone">Номер телефона *</label>

                        <input
                            type="tel"
                            id="booking-phone"
                            placeholder="+7 (999) 999-99-99"
                            autocomplete="tel"
                            required
                        >

                        <span class="error-message"></span>
                    </div>

                    <div class="form-group">
                        <label for="booking-email">E-mail *</label>

                        <input
                            type="email"
                            id="booking-email"
                            placeholder="example@mail.ru"
                            autocomplete="email"
                            required
                        >

                        <span class="error-message"></span>
                    </div>

                    <div class="form-group">
                        <label for="booking-guests">Количество гостей *</label>

                        <input
                            type="number"
                            id="booking-guests"
                            min="1"
                            max="6"
                            step="1"
                            placeholder="2"
                            required
                        >

                        <span class="error-message"></span>
                    </div>

                    <div class="form-group date-picker-group">
                        <label for="booking-date">Дата визита *</label>

                        <div class="custom-date-input-wrapper">
                            <input
                                type="text"
                                id="booking-date"
                                placeholder="— выберите дату —"
                                readonly
                                required
                                autocomplete="off"
                            >

                            <span class="calendar-trigger-icon">
                                <img
                                    src="./icons/calendar.svg"
                                    alt="Календарь"
                                >
                            </span>
                        </div>

                        <div
                            class="custom-calendar-popup"
                            id="custom-calendar-popup"
                        ></div>

                        <span class="error-message"></span>
                    </div>

                    <div class="form-group" id="booking-time-group">
                        <label for="booking-time">Время визита *</label>

                        <select
                            id="booking-time"
                            required
                            style="display: none;"
                        >
                            <option value="">— сначала выберите дату —</option>
                        </select>

                        <div
                            id="booking-time-slots"
                            class="booking-time-slots"
                        >
                            <div class="time-slots-placeholder">
                                — сначала выберите дату —
                            </div>
                        </div>

                        <span
                            class="slots-loading"
                            id="slots-loading"
                            style="display: none;"
                        >
                            ⏳ Загружаем доступные слоты...
                        </span>

                        <span class="error-message"></span>
                    </div>

                    <div class="form-group full-width">
                        <label for="booking-comment">Особые пожелания</label>

                        <textarea
                            id="booking-comment"
                            placeholder="Например: столик у окна, детский стул, аллергия на орехи..."
                        ></textarea>

                        <span class="error-message"></span>
                    </div>

                    <button
                        type="submit"
                        class="booking-submit-btn"
                    >
                        Подтвердить бронирование
                    </button>

                </form>
            </div>
        </div>
    </section>
    </main>

    <div
        class="booking-modal"
        id="booking-success-modal"
        aria-hidden="true"
    >
        <div class="booking-modal__overlay"></div>

        <div
            class="booking-modal__content"
            role="dialog"
            aria-modal="true"
            aria-labelledby="booking-success-title"
        >
            <div class="booking-modal__icon" aria-hidden="true">✓</div>

            <h3 id="booking-success-title">Стол забронирован!</h3>

            <p>
                Мы свяжемся с вами по телефону в ближайшее время для подтверждения.
            </p>

            <button
                type="button"
                class="booking-modal__btn"
                id="booking-modal-btn"
            >
                Отлично
            </button>
        </div>
    </div>

    <?php include __DIR__ . '/php/includes/footer.php'; ?>

</body>
</html>