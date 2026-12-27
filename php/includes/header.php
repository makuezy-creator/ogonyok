<?php
if (!isset($currentUser)) {
    require_once __DIR__ . '/../handlers/session.php';
    $currentUser = getCurrentUser();
}

$currentPage = basename($_SERVER['SCRIPT_NAME']);
?>

<header class="header">
    <div class="container">
        <div class="header__wrapper">
            <a href="index.php" class="logo">
                <img src="./icons/logo.svg" alt="Огонёк">
            </a>

            <nav class="nav">
                <ul class="nav__list">
                    <li>
                        <a href="index.php" class="nav__link <?= $currentPage === 'index.php' ? 'active' : '' ?>">Главная</a>
                    </li>
                    <li>
                        <a href="menu.php" class="nav__link <?= $currentPage === 'menu.php' ? 'active' : '' ?>">Меню</a>
                    </li>
                    <li>
                        <a href="about.php" class="nav__link <?= $currentPage === 'about.php' ? 'active' : '' ?>">О нас</a>
                    </li>
                    <li>
                        <a href="contacts.php" class="nav__link <?= $currentPage === 'contacts.php' ? 'active' : '' ?>">Контакты</a>
                    </li>
                </ul>
            </nav>

            <div class="header__actions">
                <button type="button" class="cart-btn" id="cart-toggle" aria-label="Открыть корзину">
                    <img src="./icons/cart.svg" alt="">
                    <span class="cart-count">0</span>
                </button>

                <?php if ($currentUser): ?>
                    <a href="<?= $currentUser['role'] === 'admin' ? 'admin.php' : 'login.php' ?>" class="profile-link-btn">
                        <span><?= htmlspecialchars($currentUser['name'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                    <button type="button" class="logout-btn-header" id="header-logout-btn">
                        <img src="./icons/login.svg" alt="">
                        <span>Выйти</span>
                    </button>
                <?php else: ?>
                    <a href="login.php" class="login-btn">
                        <img src="./icons/login.svg" alt="">
                        <span>Войти</span>
                    </a>
                <?php endif; ?>
            </div>

            <button type="button" class="burger" aria-label="Открыть меню" aria-expanded="false">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </div>
    </div>
</header>

<div class="mobile-menu">
    <nav class="mobile-nav">
        <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Главная</a>
        <a href="menu.php" class="<?= $currentPage === 'menu.php' ? 'active' : '' ?>">Меню</a>
        <a href="about.php" class="<?= $currentPage === 'about.php' ? 'active' : '' ?>">О нас</a>
        <a href="contacts.php" class="<?= $currentPage === 'contacts.php' ? 'active' : '' ?>">Контакты</a>

        <a href="#cart" class="mobile-cart" id="mobile-cart-btn">
            <img src="./icons/cart.svg" alt="" class="mobile-cart__icon">
            <span class="mobile-cart__text">Корзина</span>
        </a>

        <?php if ($currentUser): ?>
            <a href="<?= $currentUser['role'] === 'admin' ? 'admin.php' : 'login.php' ?>" class="mobile-profile"><?= htmlspecialchars($currentUser['name'], ENT_QUOTES, 'UTF-8') ?></a>
            <a href="#" class="mobile-logout" id="mobile-logout-btn">Выйти</a>
        <?php else: ?>
            <a href="login.php" class="mobile-login">Войти</a>
        <?php endif; ?>
    </nav>
</div>