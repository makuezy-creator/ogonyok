<?php
require_once __DIR__ . '/php/handlers/session.php';
require_once __DIR__ . '/php/config/db.php';

$currentUser = getCurrentUser();
$categories = [];
$productsByCategory = [];

try {
    $categoriesStmt = $pdo->query(
        'SELECT * FROM categories
         WHERE deleted_at IS NULL
         ORDER BY sort_order ASC, id ASC'
    );

    $categories = $categoriesStmt->fetchAll(PDO::FETCH_ASSOC);

    $productsStmt = $pdo->query(
        'SELECT * FROM products
         WHERE deleted_at IS NULL
         ORDER BY id ASC'
    );

    $products = $productsStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($products as $product) {
        $productsByCategory[$product['category_id']][] = $product;
    }
} catch (PDOException $e) {
    error_log('Ошибка загрузки меню: ' . $e->getMessage());
    $categories = [];
    $productsByCategory = [];
}

function menuEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="google" content="notranslate">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Меню | Ресторан «Огонёк»</title>
    <meta name="description" content="Меню ресторана «Огонёк»: отборные продукты, фирменные блюда и любимые вкусы.">

    <link rel="stylesheet" href="css/fonts.css?v=1.0">
    <link rel="stylesheet" href="css/style.css?v=2.2">
    <link rel="stylesheet" href="css/cart.css?v=1.2">
    <link rel="stylesheet" href="css/menu.css?v=1.3">
    <link rel="stylesheet" href="css/responsive.css?v=1.2">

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
        <section class="menu-hero">
            <div class="menu-hero__overlay"></div>

            <div class="container">
                <div class="menu-hero__content">
                    <h1>
                        НАШЕ
                        <span>МЕНЮ</span>
                    </h1>

                    <p>
                        Отборное мясо,
                        свежие продукты
                        и фирменные рецепты
                        ресторана «Огонёк»
                    </p>
                </div>
            </div>

            <img src="images/steak-bg.webp" alt="" class="menu-hero__image" fetchpriority="high" decoding="async">
        </section>

        <section class="catalog">
            <div class="container">
                <?php if (!empty($categories)): ?>
                    <div class="catalog-top">
                        <div class="categories">
                            <?php foreach ($categories as $index => $category): ?>
                                <button
                                    type="button"
                                    class="category-btn<?= $index === 0 ? ' active' : '' ?>"
                                    data-category="<?= menuEscape($category['slug']) ?>"
                                >
                                    <?= menuEscape($category['name']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>

                        <div class="search">
                            <img src="icons/search-icon.svg" alt="">
                            <input
                                type="search"
                                placeholder="Поиск блюда..."
                                aria-label="Поиск блюда"
                            >
                        </div>
                    </div>

                    <?php foreach ($categories as $index => $category): ?>
                        <?php
                        $categoryId = $category['id'];
                        $categorySlug = $category['slug'];
                        $categoryProducts = $productsByCategory[$categoryId] ?? [];
                        ?>

                        <div
                            id="<?= menuEscape($categorySlug) ?>"
                            class="category-content<?= $index === 0 ? ' active' : '' ?>"
                        >
                            <?php if (empty($categoryProducts)): ?>
                                <p class="profile-orders-empty" style="grid-column: 1 / -1; text-align: center; width: 100%;">
                                    В этой категории пока нет блюд
                                </p>
                            <?php else: ?>
                                <?php foreach ($categoryProducts as $product): ?>
                                    <article
                                        class="product-card"
                                        data-product-id="<?= (int) $product['id'] ?>"
                                    >
                                        <div class="product-image">
                                            <img
                                                src="<?= menuEscape($product['image_path']) ?>"
                                                alt="<?= menuEscape($product['name']) ?>"
                                                loading="lazy"
                                                decoding="async"
                                            >
                                        </div>

                                        <div class="product-content">
                                            <h3><?= menuEscape($product['name']) ?></h3>

                                            <p><?= menuEscape($product['description']) ?></p>

                                            <div class="price">
                                                <?= number_format((float) $product['price'], 0, ',', ' ') ?> ₽
                                            </div>

                                            <button type="button" class="add-cart">
                                                <img src="icons/cart.svg" alt="">
                                                В корзину
                                            </button>
                                        </div>
                                    </article>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="profile-orders-empty" style="text-align: center; width: 100%;">
                        Сейчас меню недоступно. Пожалуйста, попробуйте позже.
                    </p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/php/includes/footer.php'; ?>
</body>
</html>