<?php
/**
 * Denonbay - Rooms Page
 * ----------------------
 * Browse all 5 coastal rooms in Hiriketiya.
 */

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/seo.php';

$pageTitle = 'Double Rooms in Hiriketiya | Denonbay Dickwella';
$pageDescription = 'Explore 5 boutique Double Rooms at Denonbay in Hiriketiya, Dickwella. Coastal stay in Sri Lanka steps from Hiriketiya Beach with Wi-Fi and air conditioning.';

// Fetch rooms from database
$rooms = get_rooms($pdo);

// Fallback if database empty
if (empty($rooms)) {
    $rooms = [
        [
            'id' => 1,
            'name' => 'The Ocean Breeze Room',
            'slug' => 'ocean-breeze',
            'tag' => 'Double Room',
            'price_per_night' => 65.00,
            'capacity' => 2,
            'bed_type' => 'Double Bed',
            'image_url' => 'assets/images/rooms/couples-retreat.png',
            'description' => 'A bright, airy Double Room welcoming gentle coastal breezes from Hiriketiya Bay—designed for restful mornings and relaxed island stays.',
            'amenities' => 'Air Conditioning, High-Speed Wi-Fi, Private En-suite, Daily Housekeeping'
        ],
        [
            'id' => 2,
            'name' => 'The Coastal Haven Room',
            'slug' => 'coastal-haven',
            'tag' => 'Double Room',
            'price_per_night' => 65.00,
            'capacity' => 2,
            'bed_type' => 'Double Bed',
            'image_url' => 'assets/images/rooms/cozy-room.jpg',
            'description' => 'A calm, thoughtfully appointed Double Room steps from the shoreline—ideal for couples or solo travelers seeking coastal comfort and simplicity.',
            'amenities' => 'Air Conditioning, High-Speed Wi-Fi, Private Bathroom, Daily Housekeeping'
        ],
        [
            'id' => 3,
            'name' => 'The Sunset Retreat Room',
            'slug' => 'sunset-retreat',
            'tag' => 'Double Room',
            'price_per_night' => 65.00,
            'capacity' => 2,
            'bed_type' => 'Double Bed',
            'image_url' => 'assets/images/rooms/friends-stay.png',
            'description' => 'A warm, inviting Double Room crafted for unhurried evenings after a day in the surf—offering quiet privacy and effortless south-coast charm.',
            'amenities' => 'Air Conditioning, High-Speed Wi-Fi, Private En-suite, Daily Housekeeping'
        ],
        [
            'id' => 4,
            'name' => 'The Tropical Escape Room',
            'slug' => 'tropical-escape',
            'tag' => 'Double Room',
            'price_per_night' => 65.00,
            'capacity' => 2,
            'bed_type' => 'Double Bed',
            'image_url' => 'assets/images/rooms/family-room.png',
            'description' => "Surrounded by Dickwella's lush coastal greenery, this serene Double Room pairs natural light with clean, comfortable boutique living.",
            'amenities' => 'Air Conditioning, High-Speed Wi-Fi, Private Bathroom, Daily Housekeeping'
        ],
        [
            'id' => 5,
            'name' => 'The Serenity Double Room',
            'slug' => 'serenity-double',
            'tag' => 'Double Room',
            'price_per_night' => 65.00,
            'capacity' => 2,
            'bed_type' => 'Double Bed',
            'image_url' => 'assets/images/rooms/garden-suite.png',
            'description' => 'A peaceful Double Room tailored for slow tropical mornings and restorative sleep—your quiet coastal sanctuary near Hiriketiya Beach.',
            'amenities' => 'Air Conditioning, High-Speed Wi-Fi, Private En-suite, Daily Housekeeping'
        ]
    ];
}

$roomImageMap = [
    'ocean-breeze'    => 'assets/images/rooms/couples-retreat.png',
    'coastal-haven'   => 'assets/images/rooms/cozy-room.jpg',
    'sunset-retreat'  => 'assets/images/rooms/friends-stay.png',
    'tropical-escape' => 'assets/images/rooms/family-room.png',
    'serenity-double' => 'assets/images/rooms/garden-suite.png'
];
foreach ($rooms as &$r) {
    if (isset($r['slug'], $roomImageMap[$r['slug']]) && (empty($r['image_url']) || strpos($r['image_url'], 'assets/images/explore') !== false)) {
        $r['image_url'] = $roomImageMap[$r['slug']];
    }
}
unset($r);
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
        'keywords'    => 'Double Rooms in Hiriketiya, Boutique Accommodation in Dickwella, Coastal Stay in Sri Lanka, Denonbay rooms, Hiriketiya surf accommodation',
        'canonical'   => 'rooms.php',
        'robots'      => 'index',
        'image'       => 'assets/images/rooms/couples-retreat.png',
        'image_alt'   => 'Boutique Double Rooms at Denonbay near Hiriketiya Beach, Dickwella, Sri Lanka',
        'schema'      => [seo_graph([seo_lodging_node($pdo), seo_breadcrumb_node([['Home', ''], ['Rooms', 'rooms.php']])])],
    ]);
    ?>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="assets/images/logo/favicon.png">
    <link rel="apple-touch-icon" href="assets/images/logo/appicon.png">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- Stylesheets -->
    <link rel="stylesheet" href="assets/css/common.css?v=<?= file_exists('assets/css/common.css') ? filemtime('assets/css/common.css') : '2.0' ?>">
    <link rel="stylesheet" href="assets/css/rooms.css?v=<?= file_exists('assets/css/rooms.css') ? filemtime('assets/css/rooms.css') : '2.0' ?>">
</head>
<body>

<?php include 'header.php'; ?>

<main id="main-content">

    <section class="rooms-list-section">
        <div class="container">

            <div class="section-header text-center mb-5" data-reveal="up">
                <span class="section-eyebrow-dark"><i class="bi bi-house-door me-1"></i>Accommodations</span>
                <h1 class="section-heading-dark">Our Five Double Rooms</h1>
                <p class="section-subtext-dark">Five boutique Double Rooms tailored for rest, coastal breezes, and slow mornings in Hiriketiya.</p>
            </div>

            <?php foreach ($rooms as $index => $room): ?>
                <article class="room-full-card" id="<?= e($room['slug']) ?>" data-reveal="up">
                    <div class="row g-0 align-items-center">
                        <div class="col-lg-5">
                            <img src="<?= e($room['image_url']) ?>"<?= seo_img_size($room['image_url']) ?>
                                 alt="<?= e($room['name']) ?> — Double Room at Denonbay, Hiriketiya, Dickwella, Sri Lanka"
                                 class="room-card-img-side"<?= $index === 0 ? ' loading="eager" fetchpriority="high"' : ' loading="lazy"' ?>>
                        </div>
                        <div class="col-lg-7">
                            <div class="room-card-info">
                                <div>
                                    <span class="room-tag"><?= e(!empty($room['tag']) ? $room['tag'] : 'Double Room') ?></span>
                                    <h2 class="room-title"><?= e($room['name']) ?></h2>
                                    <p class="room-desc"><?= e($room['description']) ?></p>

                                    <div class="room-specs">
                                        <span class="room-spec-item">
                                            <i class="bi bi-people-fill"></i> Up to <?= (int)$room['capacity'] ?> Guests
                                        </span>
                                        <span class="room-spec-item">
                                            <i class="bi bi-door-closed-fill"></i> <?= e($room['bed_type']) ?>
                                        </span>
                                        <span class="room-spec-item">
                                            <i class="bi bi-wifi"></i> Free Fast Wi-Fi
                                        </span>
                                        <span class="room-spec-item">
                                            <i class="bi bi-geo-alt"></i> Near Beach
                                        </span>
                                    </div>

                                    <?php if (!empty($room['amenities'])): ?>
                                        <p style="font-size: 0.8rem; color: var(--text-grey); margin-bottom: 20px;">
                                            <strong>Includes:</strong> <?= e($room['amenities']) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>

                                <div class="room-footer">
                                    <div class="room-price">
                                        <span class="room-price-val"><?= format_price($room['price_per_night']) ?></span>
                                        <span class="room-price-unit">/ night</span>
                                    </div>
                                    <div class="room-actions">
                                        <a href="room-details.php?id=<?= (int)$room['id'] ?>" class="btn btn-hero-secondary" style="padding: 10px 20px; font-size: 0.875rem;">
                                            View Details <i class="bi bi-arrow-right ms-1"></i>
                                        </a>
                                        <a href="booking.php?room=<?= (int)$room['id'] ?>" class="btn btn-book" style="padding: 10px 22px;">
                                            Book Now
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>

        </div>
    </section>

</main>

<?php include 'footer.php'; ?>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Common JS -->
<script src="assets/js/common.js?v=<?= file_exists('assets/js/common.js') ? filemtime('assets/js/common.js') : '2.0' ?>"></script>

</body>
</html>
