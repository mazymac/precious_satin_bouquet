<?php
require_once 'config.php';
$page_title = 'About · ' . SHOP_NAME;
require 'header.php';
?>

<style>
/* =========================================================
   ABOUT PAGE — PHOTO GALLERY
   ========================================================= */

.about-photo-gallery {
    width: 100%;
    margin-top: 160px;
    padding-bottom: 100px;

    display: grid;

    /* 4 photos per column */
    grid-template-rows: repeat(4, 350px);

    /* Each column is 300px wide */
    grid-auto-columns: 300px;

    /* Fill 4 rows first, then create a new column */
    grid-auto-flow: column;

    /* Space between columns */
    column-gap: 60px;

    /* Space between rows */
    row-gap: 60px;

    justify-content: center;
}

/* =========================================================
   EACH PHOTO
   ========================================================= */

.about-photo {
    width: 300px;
    height: 350px;

    overflow: hidden;
}

/* =========================================================
   IMAGE
   ========================================================= */

.about-photo img {
    width: 100%;
    height: 100%;

    object-fit: cover;
    object-position: center;

    display: block;

    border: none;
    border-radius: 0;
    box-shadow: none;
}
</style>


<div class="about-editorial">

    <div class="about-copy">

        <div class="eyebrow">OUR STORY</div>

        <h1>
            Made softly.<br>
            Made to <em>stay.</em>
        </h1>

        <p>
            Precious Satin Bouquet creates handcrafted satin flowers
            that keep the beauty of a fresh bouquet without the rush
            of a short vase life.
        </p>

        <a class="btn" href="shop.php">
            Explore the collection
        </a>


        <!-- ABOUT PHOTOS -->
        <div class="about-photo-gallery">

            <!-- PHOTO 1 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 2 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 3 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 4 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 5 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 6 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 7 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 8 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 9 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 10 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 11 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

            <!-- PHOTO 12 -->
            <div class="about-photo">
                <img src="assets/img/PSL.png" alt="Precious Satin Bouquet">
            </div>

        </div>

    </div>

</div>

<?php require 'footer.php'; ?>