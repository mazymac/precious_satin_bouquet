<?php
require_once 'config.php';
$page_title = SHOP_NAME;
$productResult = $conn->query("SELECT * FROM products WHERE active=1 ORDER BY id DESC LIMIT 6");
$products = [];
if ($productResult) {
    while ($row = $productResult->fetch_assoc()) $products[] = $row;
}
$heroProduct = $products[0] ?? null;

$reviewResult = $conn->query(
    "SELECT r.id, r.rating, r.review, r.created_at, u.full_name, p.name AS product_name
     FROM reviews r
     JOIN users u ON u.id = r.user_id
     JOIN products p ON p.id = r.product_id
     ORDER BY r.created_at DESC, r.id DESC"
);
$reviews = [];
if ($reviewResult) {
    while ($reviewRow = $reviewResult->fetch_assoc()) $reviews[] = $reviewRow;
}

$reviewImageMap = [];
if ($reviews) {
    $reviewIds = array_map(fn($r) => (int)$r['id'], $reviews);
    $idList = implode(',', $reviewIds);
    $imageResult = $conn->query("SELECT review_id, file_path FROM review_images WHERE review_id IN ($idList) ORDER BY id ASC");
    if ($imageResult) {
        while ($imageRow = $imageResult->fetch_assoc()) {
            $reviewImageMap[(int)$imageRow['review_id']][] = $imageRow['file_path'];
        }
    }
}

function home_image_url($image) {
    return product_image_url($image);
}
require 'header.php';
?>

<section class="luxury-hero">
    <div class="hero-watermark">SATIN</div>
    <div class="hero-copy">
        <div class="hero-index">01 / FLEUR DE SATIN COLLECTION</div>
        <div class="eyebrow">HANDCRAFTED · TIMELESS · YOURS</div>
        <h1>Flowers that <en><em>last.</em></en></h1>
        <div class="hero-subtitle">Feelings that stay.</div>
        <p>Not just a bouquet. A keepsake made to hold the feeling long after the moment has passed.</p>
        <div class="actions hero-actions">
            <a class="btn btn-hero" href="shop.php">Explore the collection <span>↗</span></a>
            <a class="btn secondary btn-hero-outline" href="customize.php">Create your bouquet</a>
        </div>
        <div class="hero-signature"><span>PSB</span><i></i><span>MADE FOR MOMENTS WORTH KEEPING</span></div>
    </div>

    <div class="hero-art luxury-hero-art">
        <div class="hero-art-ring ring-one"></div>
        <div class="hero-art-ring ring-two"></div>
        <div class="hero-art-glow"></div>
        <div class="hero-art-frame"></div>
        <?php if ($heroProduct): ?>
            <img src="<?= e(home_image_url($heroProduct['image'])) ?>" alt="<?= e($heroProduct['name']) ?>">
            <div class="hero-product-tag"><span>FEATURED</span><strong><?= e($heroProduct['name']) ?></strong><small><?= money($heroProduct['price']) ?></small></div>
        <?php else: ?>
            <img src="assets/img/PS.jpg" alt="Precious Satin Bouquet">
        <?php endif; ?>
        <div class="hero-vertical">PRECIOUS SATIN BOUQUET · EST. 2026</div>
    </div>
</section>

<section class="luxury-marquee" aria-label="Precious Satin Bouquet highlights">
    <div>KEEPSAKE FLOWERS</div><span>✦</span><div>HANDCRAFTED WITH CARE</div><span>✦</span><div>MADE TO BE KEPT</div><span>✦</span><div>FLEUR DE SATIN</div><span>✦</span>
</section>

<section class="luxury-intro">
    <div class="intro-number">02</div>
    <div class="intro-copy">
        <div class="eyebrow">THE ART OF GIVING</div>
        <h2>A bouquet can be<br><em>more than flowers.</em></h2>
        <p>Choose a keepsake that feels personal, expressive, and beautifully unexpected. Every detail is designed around the person receiving it.</p>
    </div>
    <div class="intro-stamp"><span>PRECIOUS</span><strong>SATIN</strong><small>BOUQUET</small><i>✿</i></div>
</section>

<section class="luxury-feature-strip">
    <article><span>01</span><h3>Browse freely</h3><p>Discover the collection before you even create an account.</p><b>EXPLORE</b></article>
    <article class="featured-feature"><span>02</span><h3>Make it yours</h3><p>Choose wrapping, ribbon, add-ons, and a personal message.</p><b>PERSONALIZE</b></article>
    <article><span>03</span><h3>Keep the moment</h3><p>Follow your order from approval to delivery and completion.</p><b>TRACK</b></article>
</section>

<section class="collection-stage">
    <div class="collection-heading">
        <div><div class="eyebrow">03 / THE COLLECTION</div><h2>Flowers with<br><em>presence.</em></h2></div>
        <a class="text-link" href="shop.php">View the entire collection <span>→</span></a>
    </div>

    <div class="editorial-products">
        <?php foreach ($products as $i => $p): ?>
            <?php $img = home_image_url($p['image']); ?>
            <article class="editorial-card <?= $i === 0 ? 'is-featured' : '' ?>">
                <a href="product.php?id=<?= (int)$p['id'] ?>" class="editorial-image-wrap">
                    <span class="editorial-index"><?= str_pad((string)($i+1), 2, '0', STR_PAD_LEFT) ?></span>
                    <img src="<?= e($img) ?>" alt="<?= e($p['name']) ?>">
                    <span class="view-circle">↗</span>
                </a>
                <div class="editorial-info">
                    <div><small>SATIN FLOWER</small><h3><?= e($p['name']) ?></h3></div>
                    <strong><?= money($p['price']) ?></strong>
                </div>
                <div class="editorial-actions"><a href="product.php?id=<?= (int)$p['id'] ?>">View bouquet</a><a href="customize.php?id=<?= (int)$p['id'] ?>">Personalize</a></div>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($reviews): ?>
<section class="customer-reviews-home">
    <div class="reviews-home-head">
        <div>
            <div class="eyebrow">FROM OUR CUSTOMERS</div>
            <h2><?php if (count($reviews) > 2): ?><button type="button" class="reviews-home-toggle" id="reviewsHomeToggle" aria-expanded="false" aria-controls="reviews-home-grid">Words to Say <span class="reviews-home-toggle-label" aria-hidden="true">View all</span></button><?php else: ?>Words to Say<?php endif; ?></h2>
        </div>
        <span class="reviews-home-count"><?= count($reviews) ?> customer review<?= count($reviews) === 1 ? '' : 's' ?></span>
    </div>

    <div class="reviews-home-grid" id="reviews-home-grid">
        <?php foreach ($reviews as $review): ?>
            <?php $stars = max(1, min(5, (int)$review['rating'])); ?>
            <article class="home-review-card">
                <div class="home-review-top">
                    <div class="home-review-stars" aria-label="<?= $stars ?> out of 5 stars"><?= str_repeat('★', $stars) . str_repeat('☆', 5 - $stars) ?></div>
                    <time datetime="<?= e(date('c', strtotime($review['created_at']))) ?>"><?= e(date('M d, Y', strtotime($review['created_at']))) ?></time>
                </div>
                <?php if (trim((string)$review['review']) !== ''): ?>
                    <blockquote>“<?= e($review['review']) ?>”</blockquote>
                <?php else: ?>
                    <blockquote>Rated this bouquet without a written comment.</blockquote>
                <?php endif; ?>
                <div class="home-review-author">
                    <strong><?= e($review['full_name']) ?></strong>
                    <span><?= e($review['product_name']) ?></span>
                </div>
                <?php if (!empty($reviewImageMap[(int)$review['id']])): ?>
                    <div class="home-review-photos">
                        <?php foreach (array_slice($reviewImageMap[(int)$review['id']], 0, 3) as $photo): ?>
                            <img src="<?= e($photo) ?>" alt="Customer photo from review">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<style>
.customer-reviews-home{max-width:1180px;margin:0 auto;padding:95px 24px 110px}.reviews-home-head{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;border-bottom:1px solid rgba(58,37,49,.14);padding-bottom:22px;margin-bottom:25px}.reviews-home-head h2{margin:7px 0 0;font:500 clamp(38px,5vw,64px)/.95 'Cormorant Garamond',Georgia,serif;color:#3a2531}.reviews-home-toggle{padding:0;border:0;background:transparent;color:inherit;font:inherit;text-align:left;cursor:pointer}.reviews-home-toggle:focus-visible{outline:2px solid #a66d83;outline-offset:5px}.reviews-home-toggle-label{display:inline-block;margin-left:8px;color:#8d7e86;font:600 10px/1.2 Arial,sans-serif;letter-spacing:.12em;text-transform:uppercase;vertical-align:middle}.reviews-home-count{font-size:10px;letter-spacing:.12em;text-transform:uppercase;color:#8d7e86}.reviews-home-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px}.home-review-card{background:#fff;border:1px solid #eadfe5;padding:24px;min-height:245px;display:flex;flex-direction:column}.home-review-card[hidden]{display:none}.home-review-top{display:flex;justify-content:space-between;gap:12px}.home-review-stars{color:#a66d83;letter-spacing:2px;font-size:14px}.home-review-top time{font-size:10px;color:#9a8992;white-space:nowrap}.home-review-card blockquote{margin:24px 0 20px;color:#493b43;font:500 22px/1.35 'Cormorant Garamond',Georgia,serif}.home-review-author{margin-top:auto;padding-top:14px;border-top:1px solid #f0e8ec;display:flex;flex-direction:column;gap:3px}.home-review-author strong{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:#3a2531}.home-review-author span{font-size:11px;color:#8d7e86}.home-review-photos{display:flex;gap:6px;margin-top:13px}.home-review-photos img{width:58px;height:58px;object-fit:cover}.home-review-card:nth-child(2){transform:translateY(22px)}@media(max-width:850px){.reviews-home-grid{grid-template-columns:1fr 1fr}.home-review-card:nth-child(2){transform:none}}@media(max-width:600px){.customer-reviews-home{padding:65px 18px 75px}.reviews-home-head{align-items:flex-start;flex-direction:column}.reviews-home-grid{grid-template-columns:1fr}.home-review-card:nth-child(2){transform:none}}
</style>
<?php if (count($reviews) > 2): ?>
<script>
    (function () {
        var toggle = document.getElementById('reviewsHomeToggle');
        var cards = document.querySelectorAll('#reviews-home-grid .home-review-card');
        if (!toggle || cards.length <= 2) return;

        cards.forEach(function (card, index) {
            if (index >= 2) card.hidden = true;
        });

        toggle.addEventListener('click', function () {
            var expanded = toggle.getAttribute('aria-expanded') === 'true';
            toggle.querySelector('.reviews-home-toggle-label').textContent = expanded ? 'View all' : 'Show less';
            cards.forEach(function (card, index) {
                if (index >= 2) card.hidden = expanded;
            });
            toggle.setAttribute('aria-expanded', expanded ? 'false' : 'true');
        });
    }());
</script>
<?php endif; ?>
<?php endif; ?>

<section class="dark-dream">
    <div class="dream-orbit"></div>
    <div class="dream-copy">
        <div class="eyebrow">04 / MAKE IT YOURS</div>
        <h2>Your bouquet.<br><em>Your story.</em></h2>
        <p>Start with a flower you love, then make every detail feel like it was chosen for one person.</p>
        <a class="btn dream-btn" href="customize.php">Personalize a bouquet <span>↗</span></a>
    </div>
    <div class="dream-flower">✿</div>
</section>

<section class="closing-statement">
    <div class="closing-line"></div>
    <p>FOR BIRTHDAYS · ANNIVERSARIES · GRADUATIONS · SURPRISES · EVERY MOMENT WORTH KEEPING</p>
    <h2>Give something<br><em>that stays.</em></h2>
    <a href="shop.php" class="btn">Shop Precious Satin <span>↗</span></a>
</section>

<?php require 'footer.php'; ?>