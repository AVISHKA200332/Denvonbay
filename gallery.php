<?php
/**
 * Denonbay - Photo Gallery
 * -------------------------
 * Coastal stay, rooms, and Hiriketiya moments at Denonbay.
 */

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/seo.php';

$pageTitle = 'Photo Gallery | Denonbay Hiriketiya, Dickwella';
$pageDescription = 'Browse photos of Denonbay in Hiriketiya, Dickwella, Sri Lanka. Explore our boutique Double Rooms, coastal spaces, and relaxed surf-stay atmosphere.';

$galleryItems = [
    ['file' => 'assets/images/gallery/gallery1.webp',  'title' => 'Denonbay Coastal Retreat',        'alt' => 'Denonbay coastal stay exterior and tropical surroundings in Hiriketiya, Sri Lanka'],
    ['file' => 'assets/images/gallery/gallery2.webp',  'title' => 'Relaxed Island Living',           'alt' => 'Relaxed island living spaces at Denonbay, Dickwella'],
    ['file' => 'assets/images/gallery/gallery3.webp',  'title' => 'Tropical Garden Atmosphere',      'alt' => 'Tropical greenery and outdoor atmosphere at Denonbay Hiriketiya'],
    ['file' => 'assets/images/gallery/gallery4.webp',  'title' => 'Boutique Stay Details',           'alt' => 'Boutique coastal accommodation details at Denonbay'],
    ['file' => 'assets/images/gallery/gallery6.webp',  'title' => 'Morning Light by the Coast',      'alt' => 'Morning coastal light at Denonbay near Hiriketiya Beach'],
    ['file' => 'assets/images/gallery/gallery7.webp',  'title' => 'Calm Coastal Corners',            'alt' => 'Calm coastal seating and retreat corners at Denonbay'],
    ['file' => 'assets/images/gallery/gallery8.webp',  'title' => 'Hiriketiya Surf Stay Vibes',      'alt' => 'Hiriketiya surf stay vibes at Denonbay, Sri Lanka'],
    ['file' => 'assets/images/gallery/gallery9.webp',  'title' => 'Peaceful Retreat Spaces',         'alt' => 'Peaceful retreat spaces for guests at Denonbay Dickwella'],
    ['file' => 'assets/images/gallery/gallery10.webp', 'title' => 'South Coast Hospitality',         'alt' => 'Warm south coast hospitality at Denonbay Hiriketiya'],
    ['file' => 'assets/images/gallery/gallery11.webp', 'title' => 'Sunlit Tropical Mornings',        'alt' => 'Sunlit tropical mornings at Denonbay coastal stay'],
    ['file' => 'assets/images/gallery/gallery12.webp', 'title' => 'Steps from Hiriketiya Bay',       'alt' => 'Coastal atmosphere steps from Hiriketiya Bay, Dickwella'],
    ['file' => 'assets/images/gallery/gallery13.webp', 'title' => 'Unwind at Denonbay',              'alt' => 'Unwind in calm boutique comfort at Denonbay Sri Lanka'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <?php
    seo_render([
        'title'       => $pageTitle,
        'description' => $pageDescription,
        'keywords'    => 'Denonbay gallery, Hiriketiya accommodation photos, Boutique Accommodation in Dickwella, Coastal Stay in Sri Lanka, Hiriketiya surf stay',
        'canonical'   => 'gallery.php',
        'robots'      => 'index',
        'image'       => 'assets/images/gallery/gallery1.webp',
        'image_alt'   => 'Photo gallery of Denonbay coastal stay in Hiriketiya, Sri Lanka',
        'schema'      => [seo_graph([seo_lodging_node($pdo), seo_breadcrumb_node([['Home', ''], ['Gallery', 'gallery.php']])])],
    ]);
    ?>

    <!-- Favicon -->
    <link rel="icon" type="image/webp" href="assets/images/logo/favicon.webp">
    <link rel="apple-touch-icon" href="assets/images/logo/appicon.webp">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/common.css?v=<?= file_exists('assets/css/common.css') ? filemtime('assets/css/common.css') : '2.0' ?>">
    <link rel="stylesheet" href="assets/css/gallery.css?v=<?= file_exists('assets/css/gallery.css') ? filemtime('assets/css/gallery.css') : '1.0' ?>">
</head>
<body>

<?php include 'header.php'; ?>

<main id="main-content">

    <section class="gallery-page-section">
        <div class="container">

            <div class="section-header text-center mb-5" data-reveal="up">
                <span class="section-eyebrow-dark"><i class="bi bi-images me-1"></i>Gallery</span>
                <h1 class="section-heading-dark">Life at Denonbay</h1>
                <p class="section-subtext-dark">A closer look at our coastal retreat, calm spaces, and slow mornings in Hiriketiya, Dickwella.</p>
            </div>

            <div class="row g-4">
                <?php foreach ($galleryItems as $idx => $item): ?>
                    <div class="col-lg-4 col-md-6" data-reveal="up" data-reveal-delay="<?= ($idx % 3) * 100 ?>">
                        <article class="gallery-card"
                                 role="button"
                                 tabindex="0"
                                 aria-label="View <?= e($item['title']) ?>"
                                 data-gallery-index="<?= $idx ?>"
                                 data-gallery-src="<?= e($item['file']) ?>"
                                 data-gallery-title="<?= e($item['title']) ?>">
                            <div class="gallery-card-media">
                                <img src="<?= e($item['file']) ?>"<?= seo_img_size($item['file']) ?>
                                     alt="<?= e($item['alt']) ?>"
                                     class="gallery-card-img"<?= $idx < 3 ? ' loading="eager"' : ' loading="lazy"' ?>>
                                <div class="gallery-card-overlay">
                                    <span class="gallery-card-caption"><?= e($item['title']) ?></span>
                                    <span class="gallery-zoom-icon"><i class="bi bi-arrows-fullscreen"></i></span>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5 pt-3" data-reveal="up">
                <div class="d-flex flex-wrap justify-content-center gap-3">
                    <a href="rooms.php" class="btn btn-hero-secondary">
                        <i class="bi bi-door-open me-2"></i>View Our Double Rooms
                    </a>
                    <a href="booking.php" class="btn btn-hero-primary">
                        <i class="bi bi-calendar2-check me-2"></i>Book Your Stay
                    </a>
                </div>
            </div>

        </div>
    </section>

</main>

<!-- Lightbox Modal -->
<div class="modal fade gallery-lightbox-modal" id="galleryLightbox" tabindex="-1" aria-labelledby="galleryLightboxTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content">
            <div class="modal-body p-0 position-relative">
                <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3 z-3" data-bs-dismiss="modal" aria-label="Close"></button>
                <img id="galleryLightboxImg" src="" alt="" class="gallery-lightbox-img">
            </div>
            <div class="gallery-lightbox-bar">
                <div>
                    <strong id="galleryLightboxTitle"></strong>
                    <span id="galleryLightboxCounter" class="ms-2 small opacity-75"></span>
                </div>
                <div class="gallery-lightbox-nav">
                    <button type="button" class="btn btn-sm btn-outline-light" id="galleryPrevBtn" aria-label="Previous photo">
                        <i class="bi bi-chevron-left"></i> Prev
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-light" id="galleryNextBtn" aria-label="Next photo">
                        Next <i class="bi bi-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Common JS -->
<script src="assets/js/common.js?v=<?= file_exists('assets/js/common.js') ? filemtime('assets/js/common.js') : '2.0' ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var cards = Array.prototype.slice.call(document.querySelectorAll('.gallery-card'));
    var modalEl = document.getElementById('galleryLightbox');
    if (!cards.length || !modalEl || typeof bootstrap === 'undefined') return;

    var modal = new bootstrap.Modal(modalEl);
    var imgEl = document.getElementById('galleryLightboxImg');
    var titleEl = document.getElementById('galleryLightboxTitle');
    var counterEl = document.getElementById('galleryLightboxCounter');
    var prevBtn = document.getElementById('galleryPrevBtn');
    var nextBtn = document.getElementById('galleryNextBtn');
    var currentIndex = 0;

    function showSlide(index) {
        currentIndex = (index + cards.length) % cards.length;
        var card = cards[currentIndex];
        imgEl.src = card.getAttribute('data-gallery-src');
        imgEl.alt = card.getAttribute('data-gallery-title');
        titleEl.textContent = card.getAttribute('data-gallery-title');
        counterEl.textContent = (currentIndex + 1) + ' / ' + cards.length;
    }

    cards.forEach(function (card, idx) {
        card.addEventListener('click', function () {
            showSlide(idx);
            modal.show();
        });
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                showSlide(idx);
                modal.show();
            }
        });
    });

    prevBtn.addEventListener('click', function () { showSlide(currentIndex - 1); });
    nextBtn.addEventListener('click', function () { showSlide(currentIndex + 1); });

    document.addEventListener('keydown', function (e) {
        if (!modalEl.classList.contains('show')) return;
        if (e.key === 'ArrowLeft') showSlide(currentIndex - 1);
        if (e.key === 'ArrowRight') showSlide(currentIndex + 1);
    });
});
</script>

</body>
</html>
