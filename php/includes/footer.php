<footer class="footer">
    <div class="container">
        <div class="footer__wrapper">
            <div class="footer__logo">
                <img src="./icons/logo.svg" alt="Огонёк">
            </div>

            <div class="footer__links">
                <a href="#">Политика конфиденциальности</a>
                <a href="#">Пользовательское соглашение</a>
                <a href="#">Техническая поддержка</a>
                <a href="mailto:msq.support@gmail.com">msq.support@gmail.com</a>
            </div>

            <div class="footer__work">
                <p>Время работы</p>
                <span>10:00 – 23:00</span>
                <span>Без выходных</span>
            </div>

            <div class="footer__social">
                <p>Мы в соцсетях</p>
                <div class="socials">
                    <a href="#" aria-label="ВКонтакте">
                        <img src="./icons/vk-icon.svg" alt="">
                    </a>
                    <a href="#" aria-label="Telegram">
                        <img src="./icons/telegram-icon.svg" alt="">
                    </a>
                    <a href="#" aria-label="Instagram">
                        <img src="./icons/instagramm-icon.svg" alt="">
                    </a>
                </div>
            </div>
        </div>

        <div class="footer__bottom">
            © 2026 Ресторан «Огонёк». Все права защищены.
        </div>
    </div>
</footer>

<?php include __DIR__ . '/cart-modal.php'; ?>

<script src="js/page-animations.js?v=1.1"></script>
<script src="js/cart.js?v=1.2"></script>
<script src="js/main.js?v=1.3"></script>
<script src="js/auth.js?v=2.2"></script>

<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);

if ($currentPage === 'menu.php') {
    echo '<script src="js/menu.js"></script>';
} elseif ($currentPage === 'booking.php') {
    echo '<script src="js/booking.js?v=1.3"></script>';
}
?>

</body>
</html>