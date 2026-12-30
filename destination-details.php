<?php
/**
 * Denonbay - Destination Details
 * -------------------------------
 * In-depth destination guide for Sri Lanka's southern coast & beyond.
 * Authentic information from the "Discover the Beauty of Sri Lanka" experience guide.
 */

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/seo.php';

// All destinations with comprehensive, authentic data (shared with sitemap.php)
$destinations = require __DIR__ . '/includes/destinations_data.php';

// Determine selected destination by slug or id
$requestedSlug = isset($_GET['slug']) ? sanitize($_GET['slug']) : (isset($_GET['id']) ? sanitize($_GET['id']) : '');
$currentDest = $destinations[$requestedSlug] ?? null;

// No slug: 301 to the guide index. Unknown slug: real 404 (no duplicate content).
if (!$currentDest) {
    if ($requestedSlug === '') {
        header('Location: explore.php', true, 301);
        exit;
    }
    require __DIR__ . '/404.php';
    exit;
}

// Select 3 related destinations (excluding the current one)
$relatedDestinations = [];
foreach ($destinations as $k => $d) {
    if ($k !== $currentDest['id']) {
        $relatedDestinations[] = $d;
        if (count($relatedDestinations) === 3) break;
    }
}

$destCanonical = seo_abs_url('destination-details.php?slug=' . urlencode($currentDest['id']));
$pageTitle = seo_title($currentDest['title'], [' | Hiriketiya Guide | Denonbay', ' | Denonbay Guide', ' | Denonbay'], 60);
$pageDescription = seo_description($currentDest['summary'] ?? '', 'Explore Sri Lanka\'s south coast from Denonbay in Hiriketiya, Dickwella.', 110, 160);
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
        'canonical'   => $destCanonical,
        'robots'      => 'index',
        'image'       => $currentDest['image'] ?? '',
        'image_alt'   => $currentDest['image_alt'] ?? ($currentDest['title'] . ' near Denonbay Hiriketiya, Sri Lanka'),
        'schema'      => [seo_destination_schema($currentDest, $destCanonical)],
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
    <link rel="stylesheet" href="assets/css/explore.css">
    <link rel="stylesheet" href="assets/css/destination-details.css?v=<?= file_exists('assets/css/destination-details.css') ? filemtime('assets/css/destination-details.css') : '1.0' ?>">

    <style>
    /* Inline Critical Typography & Layout Protection */
    .dest-detail-page { background-color: #F8FAFC !important; }
    .dest-detail-card {
        background: #FFFFFF !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 20px !important;
        padding: 38px 40px !important;
        box-shadow: 0 4px 24px rgba(11, 42, 91, 0.04) !important;
        margin-bottom: 28px !important;
    }
    .dest-detail-card-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: #1266F1;
        margin-bottom: 10px;
    }
    .dest-detail-section-title {
        font-size: 1.65rem !important;
        font-weight: 800 !important;
        color: #0B2A5B !important;
        letter-spacing: -0.02em !important;
        line-height: 1.25 !important;
        margin-bottom: 22px !important;
        padding-bottom: 14px !important;
        border-bottom: 1px solid #F1F5F9 !important;
    }
    .dest-lead {
        font-size: 1.125rem !important;
        line-height: 1.85 !important;
        color: #1E293B !important;
        font-weight: 500 !important;
        margin-bottom: 20px !important;
    }
    .dest-para {
        font-size: 1.025rem !important;
        line-height: 1.85 !important;
        color: #475569 !important;
        font-weight: 400 !important;
        margin-bottom: 20px !important;
    }
    .dest-highlights-grid {
        display: grid !important;
        grid-template-columns: repeat(2, 1fr) !important;
        gap: 16px !important;
    }
    @media (max-width: 767.98px) {
        .dest-highlights-grid { grid-template-columns: 1fr !important; }
        .dest-detail-card { padding: 24px 20px !important; }
    }
    .dest-highlight-box {
        display: flex !important;
        flex-direction: row !important;
        align-items: flex-start !important;
        gap: 14px !important;
        background: #F8FAFC !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 14px !important;
        padding: 16px 18px !important;
    }
    .dest-hl-icon {
        width: 30px !important;
        height: 30px !important;
        border-radius: 50% !important;
        background: rgba(18, 102, 241, 0.12) !important;
        color: #1266F1 !important;
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 0.95rem !important;
        font-weight: 700 !important;
        flex-shrink: 0 !important;
        margin-top: 2px !important;
    }
    .dest-hl-text {
        font-size: 0.95rem !important;
        font-weight: 600 !important;
        color: #0B2A5B !important;
        line-height: 1.5 !important;
        flex: 1 !important;
    }
    .dest-facts-card {
        background: #FFFFFF !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 20px !important;
        padding: 30px !important;
        box-shadow: 0 4px 24px rgba(11, 42, 91, 0.05) !important;
        margin-bottom: 24px !important;
    }
    .dest-facts-title {
        font-size: 1.25rem !important;
        font-weight: 800 !important;
        color: #0B2A5B !important;
        margin-bottom: 20px !important;
        padding-bottom: 14px !important;
        border-bottom: 1px solid #F1F5F9 !important;
        display: flex !important;
        align-items: center !important;
    }
    .dest-fact-item {
        display: flex !important;
        align-items: flex-start !important;
        gap: 14px !important;
        padding: 14px 0 !important;
        border-bottom: 1px solid #F1F5F9 !important;
    }
    .dest-fact-item:last-child {
        border-bottom: none !important;
        padding-bottom: 0 !important;
    }
    .dest-fact-icon {
        width: 38px !important;
        height: 38px !important;
        border-radius: 10px !important;
        background: #EFF6FF !important;
        color: #1266F1 !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 1rem !important;
        flex-shrink: 0 !important;
        margin-top: 2px !important;
    }
    .dest-fact-content { flex: 1 !important; }
    .dest-fact-label {
        display: block !important;
        font-size: 0.72rem !important;
        font-weight: 700 !important;
        letter-spacing: 0.08em !important;
        text-transform: uppercase !important;
        color: #64748B !important;
        margin-bottom: 4px !important;
    }
    .dest-fact-val {
        display: block !important;
        font-size: 0.95rem !important;
        font-weight: 700 !important;
        color: #0B2A5B !important;
        line-height: 1.4 !important;
    }
    .dest-tip-card {
        background: #FFFDF5 !important;
        border: 1px solid #FDE68A !important;
        border-left: 5px solid #F59E0B !important;
        border-radius: 16px !important;
        padding: 26px 30px !important;
        margin-bottom: 28px !important;
    }
    .dest-host-card {
        background: #F0F9FF !important;
        border: 1px solid #BAE6FD !important;
        border-left: 5px solid #0284C7 !important;
        border-radius: 16px !important;
        padding: 26px 30px !important;
        margin-bottom: 28px !important;
    }
    </style>
</head>
<body>

<?php include 'header.php'; ?>

<main id="main-content" class="dest-detail-page">

    <!-- ===== BREADCRUMB & TOP HEADER ===== -->
    <div class="dest-detail-header-wrap">
        <div class="container">

            <!-- Breadcrumb Navigation -->
            <nav class="dest-breadcrumb" aria-label="Breadcrumb">
                <a href="./"><i class="bi bi-house-door me-1"></i>Home</a>
                <span class="dest-breadcrumb-sep">/</span>
                <a href="explore.php">Explore Sri Lanka</a>
                <span class="dest-breadcrumb-sep">/</span>
                <span class="dest-breadcrumb-current"><?= e($currentDest['title']) ?></span>
            </nav>

            <!-- Page Title Block (Hero-free, clean boutique style) -->
            <div class="dest-detail-title-block" data-reveal="up">
                <div class="dest-detail-meta-pill">
                    <span class="dest-badge-cat"><i class="bi bi-compass me-1"></i><?= e($currentDest['category']) ?></span>
                    <span class="dest-meta-location"><i class="bi bi-geo-alt-fill me-1"></i><?= e($currentDest['location']) ?>, <?= e($currentDest['region']) ?></span>
                </div>
                <h1 class="dest-detail-h1"><?= e($currentDest['title']) ?></h1>
                <p class="dest-detail-sub"><?= e($currentDest['subtitle']) ?></p>
            </div>

        </div>
    </div>

    <!-- ===== MAIN CONTENT CONTAINER ===== -->
    <section class="dest-detail-body-section">
        <div class="container">

            <!-- Full-width Featured Image -->
            <div class="dest-detail-photo-wrap" data-reveal="up">
                <img
                    src="<?= e($currentDest['image']) ?>"<?= seo_img_size($currentDest['image']) ?>
                    alt="<?= e($currentDest['image_alt']) ?>"
                    class="dest-detail-photo"
                    loading="eager"
                    fetchpriority="high"
                >
                <div class="dest-detail-photo-badge">
                    <i class="bi bi-camera-fill me-1"></i><?= e($currentDest['location']) ?>, Sri Lanka
                </div>
                <?php if (!empty($currentDest['gallery'])): ?>
                <a href="#photo-gallery" class="dest-detail-gallery-pill">
                    <i class="bi bi-images me-1"></i>View All <?= count($currentDest['gallery']) ?> Photos
                </a>
                <?php endif; ?>
            </div>

            <div class="row gy-5 mt-2">

                <!-- Left Column: Rich Editorial Story & Details -->
                <div class="col-lg-8" data-reveal="left">

                    <!-- Narrative Overview -->
                    <div class="dest-detail-card mb-4">
                        <span class="dest-detail-card-eyebrow"><i class="bi bi-water me-1"></i>Destination Story</span>
                        <h2 class="dest-detail-section-title">About <?= e($currentDest['title']) ?></h2>
                        <div class="dest-detail-prose">
                            <?php 
                            $paragraphs = array_filter(array_map('trim', explode("\n\n", $currentDest['description'])));
                            foreach ($paragraphs as $idx => $paragraph): 
                            ?>
                                <p class="<?= ($idx === 0) ? 'dest-lead' : 'dest-para' ?>"><?= nl2br(e($paragraph)) ?></p>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Key Highlights Grid -->
                    <div class="dest-detail-card mb-4">
                        <span class="dest-detail-card-eyebrow"><i class="bi bi-stars me-1"></i>Experience Highlights</span>
                        <h2 class="dest-detail-section-title">What Makes It Unforgettable</h2>
                        <div class="dest-highlights-grid">
                            <?php foreach ($currentDest['highlights'] as $hl): ?>
                                <div class="dest-highlight-box">
                                    <span class="dest-hl-icon" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                    <span class="dest-hl-text"><?= e($hl) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Destination Photo Gallery Section -->
                    <?php if (!empty($currentDest['gallery'])): ?>
                    <div class="dest-detail-card mb-4" id="photo-gallery">
                        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                            <div>
                                <span class="dest-detail-card-eyebrow"><i class="bi bi-images me-1"></i>Authentic Photography</span>
                                <h2 class="dest-detail-section-title mb-0 border-0 pb-0">Photo Gallery: <?= e($currentDest['title']) ?></h2>
                            </div>
                            <span class="dest-gallery-count-pill"><i class="bi bi-camera me-1"></i><?= count($currentDest['gallery']) ?> Photos</span>
                        </div>
                        <p class="text-muted small mb-4">Real images from <?= e($currentDest['title']) ?>. Click any image to view in high resolution.</p>
                        
                        <div class="dest-photo-gallery-grid">
                            <?php foreach ($currentDest['gallery'] as $gIndex => $gItem): ?>
                                <div class="dest-gallery-item" onclick="openLightbox(<?= $gIndex ?>)" role="button" tabindex="0" aria-label="View photo: <?= e($gItem['title']) ?>">
                                    <img src="<?= e($gItem['url']) ?>"<?= seo_img_size($gItem['url']) ?> alt="<?= e($gItem['caption']) ?>" loading="lazy">
                                    <div class="dest-gallery-overlay">
                                        <div class="dest-gallery-info">
                                            <span class="dest-gallery-title"><?= e($gItem['title']) ?></span>
                                            <span class="dest-gallery-zoom" aria-hidden="true"><i class="bi bi-arrows-fullscreen"></i></span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Visitor Guidance & Responsible Tourism -->
                    <?php if (!empty($currentDest['tip'])): ?>
                        <div class="dest-tip-card mb-4">
                            <div class="dest-tip-header">
                                <div class="dest-tip-icon" aria-hidden="true"><i class="bi bi-lightbulb-fill"></i></div>
                                <div>
                                    <h3 class="dest-tip-title">Visitor Guidance &amp; Responsible Travel</h3>
                                    <span class="dest-tip-sub">Essential tips from local experts for a safe &amp; respectful experience</span>
                                </div>
                            </div>
                            <p class="dest-tip-body"><?= e($currentDest['tip']) ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- How to Explore from Denonbay -->
                    <div class="dest-host-card">
                        <div class="dest-host-header">
                            <i class="bi bi-house-heart-fill dest-host-icon" aria-hidden="true"></i>
                            <div>
                                <h3 class="dest-host-title">Exploring from Denonbay</h3>
                                <p class="dest-host-sub">Tips from your coastal hosts in Hiriketiya</p>
                            </div>
                        </div>
                        <p class="dest-host-text"><?= e($currentDest['host_note']) ?></p>
                    </div>

                </div>

                <!-- Right Column: Quick Travel Facts & Booking Sidebar -->
                <div class="col-lg-4" data-reveal="right">
                    <div class="dest-sidebar-sticky">

                        <!-- Quick Trip Facts Widget -->
                        <div class="dest-facts-card mb-4">
                            <h3 class="dest-facts-title"><i class="bi bi-info-circle-fill text-primary me-2" aria-hidden="true"></i>Trip Essentials</h3>

                            <div class="dest-fact-item">
                                <div class="dest-fact-icon" aria-hidden="true"><i class="bi bi-geo-alt-fill"></i></div>
                                <div class="dest-fact-content">
                                    <span class="dest-fact-label">Location</span>
                                    <span class="dest-fact-val"><?= e($currentDest['location']) ?></span>
                                </div>
                            </div>

                            <div class="dest-fact-item">
                                <div class="dest-fact-icon" aria-hidden="true"><i class="bi bi-clock-fill"></i></div>
                                <div class="dest-fact-content">
                                    <span class="dest-fact-label">Distance from Denonbay</span>
                                    <span class="dest-fact-val"><?= e($currentDest['distance']) ?></span>
                                </div>
                            </div>

                            <div class="dest-fact-item">
                                <div class="dest-fact-icon" aria-hidden="true"><i class="bi bi-sun-fill"></i></div>
                                <div class="dest-fact-content">
                                    <span class="dest-fact-label">Best Time to Visit</span>
                                    <span class="dest-fact-val"><?= e($currentDest['best_time']) ?></span>
                                </div>
                            </div>

                            <div class="dest-fact-item">
                                <div class="dest-fact-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></div>
                                <div class="dest-fact-content">
                                    <span class="dest-fact-label">Suggested Duration</span>
                                    <span class="dest-fact-val"><?= e($currentDest['duration']) ?></span>
                                </div>
                            </div>

                            <div class="dest-fact-item">
                                <div class="dest-fact-icon" aria-hidden="true"><i class="bi bi-activity"></i></div>
                                <div class="dest-fact-content">
                                    <span class="dest-fact-label">Ideal For</span>
                                    <span class="dest-fact-val"><?= e($currentDest['ideal_for']) ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Stay at Denonbay CTA Card -->
                        <div class="dest-stay-widget">
                            <span class="dest-stay-eyebrow"><i class="bi bi-water me-1"></i>Your Coastal Base</span>
                            <h3 class="dest-stay-title">Explore Sri Lanka.<br>Stay at Denonbay.</h3>
                            <p class="dest-stay-desc">Only five boutique rooms just minutes from Hiriketiya Beach. Make Denonbay your tranquil base for south coast exploration.</p>

                            <div class="dest-stay-actions">
                                <a href="booking.php" class="btn btn-hero-primary w-100 mb-2">
                                    <i class="bi bi-calendar2-check me-2"></i>Book Your Stay
                                </a>
                                <a href="https://wa.me/94773011436?text=<?= urlencode('Hi Denonbay, I would love some information about visiting ' . $currentDest['title'] . ' during my stay!') ?>"
                                   target="_blank" rel="noopener" class="btn btn-cta-whatsapp w-100 text-center">
                                    <i class="bi bi-whatsapp me-2"></i>Ask Us on WhatsApp
                                </a>
                            </div>
                        </div>

                    </div>
                </div>

            </div>

        </div>
    </section>

    <!-- ===== RELATED DESTINATIONS ===== -->
    <section class="dest-related-section">
        <div class="container">
            <div class="section-header text-center mb-5" data-reveal="up">
                <span class="section-eyebrow-dark"><i class="bi bi-compass me-1"></i>Discover More</span>
                <h2 class="section-heading-dark">More Places to Explore</h2>
                <p class="section-subtext-dark">Carefully selected Sri Lankan destinations easily reachable from your coastal home at Denonbay.</p>
            </div>

            <div class="destinations-grid">
                <?php foreach ($relatedDestinations as $rDest): ?>
                    <div class="dest-grid-item" data-reveal="up">
                        <a href="destination-details.php?slug=<?= e($rDest['id']) ?>" class="dest-card" aria-label="Explore <?= e($rDest['title']) ?>">
                            <div class="dest-card-image-wrap">
                                <img src="<?= e($rDest['image']) ?>"<?= seo_img_size($rDest['image']) ?> alt="<?= e($rDest['image_alt']) ?>" loading="lazy">
                                <span class="dest-card-category-badge"><?= e($rDest['category']) ?></span>
                            </div>
                            <div class="dest-card-body">
                                <div class="dest-card-location"><i class="bi bi-geo-alt-fill" aria-hidden="true"></i> <?= e($rDest['location']) ?></div>
                                <h3 class="dest-card-title"><?= e($rDest['title']) ?></h3>
                                <p class="dest-card-desc"><?= e($rDest['summary']) ?></p>
                                <div class="dest-card-cta">
                                    <span class="dest-card-link">Explore Destination</span>
                                    <span class="dest-card-arrow" aria-hidden="true"><i class="bi bi-arrow-right"></i></span>
                                </div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="text-center mt-5" data-reveal="up">
                <a href="explore.php" class="btn btn-view-all">
                    <i class="bi bi-grid-3x3-gap me-2"></i>View All 8 Destinations
                </a>
            </div>
        </div>
    </section>

</main>

<?php include 'footer.php'; ?>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Common JS -->
<script src="assets/js/common.js?v=<?= file_exists('assets/js/common.js') ? filemtime('assets/js/common.js') : '2.0' ?>"></script>

<!-- Lightbox Modal -->
<div class="dest-lightbox" id="destLightbox" role="dialog" aria-modal="true" aria-label="Photo Lightbox">
    <button type="button" class="dest-lightbox-close" id="lightboxClose" aria-label="Close Lightbox">
        <i class="bi bi-x-lg"></i>
    </button>
    <button type="button" class="dest-lightbox-nav dest-lightbox-prev" id="lightboxPrev" aria-label="Previous photo">
        <i class="bi bi-chevron-left"></i>
    </button>
    <button type="button" class="dest-lightbox-nav dest-lightbox-next" id="lightboxNext" aria-label="Next photo">
        <i class="bi bi-chevron-right"></i>
    </button>

    <div class="dest-lightbox-content">
        <div class="dest-lightbox-img-wrap">
            <img src="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==" alt="" id="lightboxImg" class="dest-lightbox-img">
        </div>
        <div class="dest-lightbox-caption-wrap">
            <h4 id="lightboxTitle" class="dest-lightbox-title"></h4>
            <p id="lightboxCaption" class="dest-lightbox-caption"></p>
            <span id="lightboxCounter" class="dest-lightbox-counter"></span>
        </div>
    </div>
</div>

<script>
var galleryData = <?= json_encode($currentDest['gallery'] ?? []) ?>;
var currentLightboxIndex = 0;
var lightbox = document.getElementById('destLightbox');
var lightboxImg = document.getElementById('lightboxImg');
var lightboxTitle = document.getElementById('lightboxTitle');
var lightboxCaption = document.getElementById('lightboxCaption');
var lightboxCounter = document.getElementById('lightboxCounter');

function openLightbox(index) {
    if (!galleryData || !galleryData.length) return;
    currentLightboxIndex = (index >= 0 && index < galleryData.length) ? index : 0;
    renderLightboxItem();
    lightbox.classList.add('is-active');
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    if (!lightbox) return;
    lightbox.classList.remove('is-active');
    document.body.style.overflow = '';
}

function renderLightboxItem() {
    var item = galleryData[currentLightboxIndex];
    if (!item) return;
    lightboxImg.src = item.url;
    lightboxImg.alt = item.caption || item.title;
    lightboxTitle.textContent = item.title || '';
    lightboxCaption.textContent = item.caption || '';
    lightboxCounter.textContent = (currentLightboxIndex + 1) + ' / ' + galleryData.length;
}

function nextLightbox() {
    if (!galleryData.length) return;
    currentLightboxIndex = (currentLightboxIndex + 1) % galleryData.length;
    renderLightboxItem();
}

function prevLightbox() {
    if (!galleryData.length) return;
    currentLightboxIndex = (currentLightboxIndex - 1 + galleryData.length) % galleryData.length;
    renderLightboxItem();
}

document.getElementById('lightboxClose')?.addEventListener('click', closeLightbox);
document.getElementById('lightboxNext')?.addEventListener('click', nextLightbox);
document.getElementById('lightboxPrev')?.addEventListener('click', prevLightbox);

lightbox?.addEventListener('click', function(e) {
    if (e.target === lightbox || e.target.classList.contains('dest-lightbox-content')) {
        closeLightbox();
    }
});

document.addEventListener('keydown', function(e) {
    if (!lightbox || !lightbox.classList.contains('is-active')) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowRight') nextLightbox();
    if (e.key === 'ArrowLeft') prevLightbox();
});
</script>

</body>
</html>
