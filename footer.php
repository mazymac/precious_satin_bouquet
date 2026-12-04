</main>

<footer class="site-footer">
    <div>
        <strong>PRECIOUS SATIN BOUQUET</strong>
        <p>Handcrafted satin flowers for keepsake moments.</p>
    </div>

    <div>
        <h4>Shop</h4>
        <a href="shop.php">Flowers</a>
        <a href="customize.php">Personalize</a>
        <a href="cart.php">Cart</a>
    </div>

    <div>
        <h4>Help</h4>
        <a href="about.php">About</a>
        <a href="contact.php">Contact</a>
        <a href="privacy.php">Privacy</a>
    </div>

    <div>
        <h4>Connect</h4>
        <a href="<?= e(SHOP_FB) ?>" target="_blank" rel="noopener">
            Facebook Page
        </a>
    </div>

    <div class="copyright">
        © 2026 Precious Satin Bouquet · Fleur de Satin Collection · All rights reserved
    </div>
</footer>

<dialog class="customer-confirm-modal" id="customerConfirmModal" aria-labelledby="customerConfirmTitle" aria-describedby="customerConfirmMessage">
    <h2 id="customerConfirmTitle">Please confirm</h2>
    <p id="customerConfirmMessage"></p>
    <div class="customer-confirm-actions">
        <button type="button" class="btn secondary" id="customerConfirmCancel">Go back</button>
        <button type="button" class="btn" id="customerConfirmSubmit">Continue</button>
    </div>
</dialog>

<script src="assets/app.js"></script>

<script>
if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
        navigator.serviceWorker.register('./sw.js')
            .then(function (registration) {
                console.log(
                    'Precious Satin service worker registered:',
                    registration.scope
                );
            })
            .catch(function (error) {
                console.error(
                    'Service worker registration failed:',
                    error
                );
            });
    });
}
</script>

</body>
</html>