<?php
declare(strict_types=1);

require_once __DIR__ . '/php/handlers/session.php';

$currentUser = getCurrentUser();

// Безопасно передаём данные пользователя в JavaScript.
$userJson = json_encode(
    $currentUser,
    JSON_HEX_TAG
    | JSON_HEX_APOS
    | JSON_HEX_QUOT
    | JSON_HEX_AMP
    | JSON_INVALID_UTF8_SUBSTITUTE
);

if ($userJson === false) {
    $userJson = 'null';
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Главная | Ресторан «Огонёк»</title>
    <meta name="description" content="Ресторан гриль «Огонёк» — блюда на живом огне, свежие ингредиенты и доставка горячих блюд. Заказывайте любимую еду или бронируйте столик.">
    <meta name="theme-color" content="#181818">

    <!-- Стили сайта -->
    <link rel="stylesheet" href="css/fonts.css?v=1.0">
    <link rel="stylesheet" href="css/style.css?v=2.2">
    <link rel="stylesheet" href="css/cart.css?v=1.2">
    <link rel="stylesheet" href="css/responsive.css?v=1.4">
    <link rel="icon" type="image/png" href="images/favicon.png">

    <!-- Данные авторизованного пользователя для клиентских скриптов -->
    <script>
        window.currentUser = <?= $userJson ?>;
    </script>
</head>
<body>
    <!-- Шапка сайта -->
    <?php require __DIR__ . '/php/includes/header.php'; ?>

    <main id="main-content">
        <!-- Главный слайдер акций и предложений -->
        <section class="promotions" id="promotions" aria-label="Акции и предложения ресторана">
            <div class="promo-slider">
                <!-- Слайд 1 -->
                <article class="promo-slide active">
                    <img src="images/promo-1.webp" alt="Специальные предложения ресторана «Огонёк»" class="promo-image" fetchpriority="high" decoding="async">
                    <div class="promo-overlay" aria-hidden="true"></div>

                    <div class="promo-content">
                        <span class="promo-label">СПЕЦИАЛЬНОЕ ПРЕДЛОЖЕНИЕ</span>
                        <h1>АКЦИИ<br><span>ОТ «ОГОНЁК»</span></h1>
                        <p>Любимые блюда и особые предложения<br>для настоящих ценителей вкуса.</p>

                        <div class="promo-actions">
                            <a href="menu.php" class="promo-btn promo-btn-primary">ЗАКАЗАТЬ</a>
                            <a href="booking.php" class="promo-btn promo-btn-outline">ЗАБРОНИРОВАТЬ</a>
                        </div>
                    </div>
                </article>

                <!-- Слайд 2 -->
                <article class="promo-slide">
                    <img src="images/promo-2.webp" alt="Блюдо от шеф-повара ресторана «Огонёк»" class="promo-image" loading="lazy" decoding="async">
                    <div class="promo-overlay" aria-hidden="true"></div>

                    <div class="promo-content">
                        <span class="promo-label">ВЫБОР ШЕФА</span>
                        <h2>ВКУС<br><span>НАСТОЯЩЕГО ОГНЯ</span></h2>
                        <p>Ароматный гриль, сочное мясо<br>и вкус, к которому хочется вернуться.</p>

                        <div class="promo-actions">
                            <a href="menu.php" class="promo-btn promo-btn-primary">ЗАКАЗАТЬ</a>
                            <a href="booking.php" class="promo-btn promo-btn-outline">ЗАБРОНИРОВАТЬ</a>
                        </div>
                    </div>
                </article>

                <!-- Слайд 3 -->
                <article class="promo-slide">
                    <img src="images/promo-3.webp" alt="Куриные крылышки на гриле" class="promo-image" loading="lazy" decoding="async">
                    <div class="promo-overlay" aria-hidden="true"></div>

                    <div class="promo-content">
                        <span class="promo-label">ПОВОД ПРОВЕСТИ</span>
                        <h2>ВЕЧЕР<br><span>В «ОГОНЬКЕ»</span></h2>
                        <p>Встречайтесь с близкими, наслаждайтесь<br>едой и создавайте яркие впечатления.</p>

                        <div class="promo-actions">
                            <a href="menu.php" class="promo-btn promo-btn-primary">ЗАКАЗАТЬ</a>
                            <a href="booking.php" class="promo-btn promo-btn-outline">ЗАБРОНИРОВАТЬ</a>
                        </div>
                    </div>
                </article>

                <!-- Слайд 4 -->
                <article class="promo-slide">
                    <img src="images/promo-4.webp" alt="Блюда ресторана «Огонёк»" class="promo-image" loading="lazy" decoding="async">
                    <div class="promo-overlay" aria-hidden="true"></div>

                    <div class="promo-content">
                        <span class="promo-label">ТВОЙ ЛЮБИМЫЙ ВКУС</span>
                        <h2>БОЛЬШЕ<br><span>ПОВОДОВ ВКУСНО ПОЕСТЬ</span></h2>
                        <p>Откройте меню «Огонёк»<br>и найдите блюдо по настроению.</p>

                        <div class="promo-actions">
                            <a href="menu.php" class="promo-btn promo-btn-primary">ЗАКАЗАТЬ</a>
                            <a href="booking.php" class="promo-btn promo-btn-outline">ЗАБРОНИРОВАТЬ</a>
                        </div>
                    </div>
                </article>

                <!-- Переключение слайдов -->
                <button class="promo-arrow promo-prev" type="button" aria-label="Предыдущий слайд">&#10094;</button>
                <button class="promo-arrow promo-next" type="button" aria-label="Следующий слайд">&#10095;</button>

                <!-- Индикаторы слайдов -->
                <div class="promo-pagination" aria-label="Выбор слайда">
                    <button class="promo-dot active" type="button" aria-label="Слайд 1" aria-current="true"></button>
                    <button class="promo-dot" type="button" aria-label="Слайд 2"></button>
                    <button class="promo-dot" type="button" aria-label="Слайд 3"></button>
                    <button class="promo-dot" type="button" aria-label="Слайд 4"></button>
                </div>

                <!-- Счётчик текущего слайда
                <div class="promo-counter" aria-live="polite" aria-atomic="true">
                    <span class="promo-current">01</span>
                    <span class="promo-counter-line" aria-hidden="true"></span>
                    <span>04</span>
                </div> -->
            </div>
        </section>

        <!-- Преимущества ресторана -->
        <section class="features" aria-label="Наши преимущества">
            <div class="container">
                <div class="features__wrapper">
                    <article class="feature">
                        <img src="icons/delivery-icon.svg" alt="" width="40" height="40" loading="lazy" decoding="async">
                        <div>
                            <h2>Быстрая доставка</h2>
                            <p>От 30 минут</p>
                        </div>
                    </article>

                    <article class="feature">
                        <img src="icons/fire-icon.svg" alt="" width="40" height="40" loading="lazy" decoding="async">
                        <div>
                            <h2>Готовим после заказа</h2>
                            <p>Блюда приезжают горячими</p>
                        </div>
                    </article>

                    <article class="feature">
                        <img src="icons/star-icon.svg" alt="" width="40" height="40" loading="lazy" decoding="async">
                        <div>
                            <h2>Свежие продукты</h2>
                            <p>Качественные ингредиенты</p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- Информация о ресторане -->
        <section class="about" aria-labelledby="about-title">
            <div class="container">
                <div class="about__wrapper">
                    <div class="about__image">
                        <img src="images/restouran-bg.webp" alt="Интерьер ресторана «Огонёк»" width="600" height="450" loading="lazy" decoding="async">
                    </div>

                    <div class="about__content">
                        <h2 id="about-title">О ресторане</h2>
                        <p>«Огонёк» — ресторан гриль, где каждое блюдо готовится на живом огне. Мы используем свежие ингредиенты, натуральное мясо и авторские рецепты, чтобы каждый ваш заказ приносил удовольствие.</p>
                        <a href="about.php" class="btn-outline">
                            Подробнее о нас
                            <img src="icons/right-arrow-icon.svg" alt="" width="20" height="20" loading="lazy" decoding="async">
                        </a>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <?php require __DIR__ . '/php/includes/footer.php'; ?>

    <script src="js/promo-slider.js" defer></script>
    <script src="js/scroll-animations.js" defer></script>
</body>
</html>