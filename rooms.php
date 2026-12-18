<?php
/**
 * Denonbay - Rooms Page
 * ----------------------
 * Browse all 5 coastal rooms in Hiriketiya.
 */

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/seo.php';

$pageTitle = 'Coastal Rooms in Hiriketiya | Denonbay Dickwella';
$pageDescription = 'Browse 5 peaceful rooms at Denonbay Hiriketiya. Cozy solo stays, couple retreats, family rooms and group surf accommodation steps from Hiriketiya Beach.';

// Fetch rooms from database
$rooms = get_rooms($pdo);

// Fallback if database empty
if (empty($rooms)) {
    $rooms = [
        [
            'id' => 1,
            'name' => 'The Cozy Room',
            'slug' => 'cozy',
            'tag' => 'Perfect for Solo',
            'price_per_night' => 40.00,
            'capacity' => 1,
            'bed_type' => 'Single Bed',
            'image_url' => 'assets/images/rooms/cozy-room.jpg',
            'description' => 'A thoughtfully designed quiet retreat for the solo traveler who values simplicity and calm.',
            'amenities' => 'High-Speed Wi-Fi, Ceiling Fan, Work Desk, Private Bathroom, Daily Housekeeping'
        ],
        [
            'id' => 2,
            'name' => "The Couple's Retreat",
            'slug' => 'couples',
            'tag' => 'Most Popular',
            'price_per_night' => 65.00,
            'capacity' => 2,
            'bed_type' => 'Queen Bed',
            'image_url' => 'assets/images/rooms/couples-retreat.png',
            'description' => 'A romantic coastal escape designed for two - comfortable, private and just steps from the beach.',
            'amenities' => 'Air Conditioning, High-Speed Wi-Fi, Balcony, Private En-suite, Mini Fridge, Breakfast Included'
        ],
        [
            'id' => 3,
            'name' => "The Friends' Stay",
            'slug' => 'friends',
            'tag' => 'Great for Groups',
            'price_per_night' => 90.00,
            'capacity' => 4,
            'bed_type' => '2 Double Beds',
            'image_url' => 'assets/images/rooms/friends-stay.png',
            'description' => 'Spacious, social and fun. The ideal base for a group trip to the south coast surf scene.',
            'amenities' => 'Air Conditioning, High-Speed Wi-Fi, Board Rack, Spacious Lounge, Garden View'
        ],
        [
            'id' => 4,
            'name' => 'Family Room',
            'slug' => 'family',
            'tag' => 'Spacious & Bright',
            'price_per_night' => 110.00,
            'capacity' => 5,
            'bed_type' => '1 King + 2 Singles',
            'image_url' => 'assets/images/rooms/family-room.png',
            'description' => 'Generously sized accommodation perfect for families traveling together, offering safety and comfort.',
            'amenities' => 'Air Conditioning, Fast Wi-Fi, Full En-suite, Kid-Friendly, Tea & Coffee Station'
        ],
        [
            'id' => 5,
            'name' => 'Garden Suite',
            'slug' => 'suite',
            'tag' => 'Peaceful Outlook',
            'price_per_night' => 80.00,
            'capacity' => 2,
            'bed_type' => 'King Bed',
            'image_url' => 'assets/images/rooms/garden-suite.png',
            'description' => 'Overlooking our lush tropical coastal greenery with a private terrace and refreshing breeze.',
            'amenities' => 'Tropical Garden Terrace, Air Conditioning, Rain Shower, Wi-Fi, Outdoor Seating'
        ]
    ];
}

$roomImageMap = [
    'cozy'    => 'assets/images/rooms/cozy-room.jpg',
    'couples' => 'assets/images/rooms/couples-retreat.png',
    'friends' => 'assets/images/rooms/friends-stay.png',
    'family'  => 'assets/images/rooms/family-room.png',
    'suite'   => 'assets/images/rooms/garden-suite.png'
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
        'keywords'    => 'Hiriketiya accommodation, rooms in Hiriketiya, accommodation in Dickwella, Denonbay rooms, Hiriketiya surf accommodation',
        'canonical'   => 'rooms.php',
        'robots'      => 'index',
        'image'       => 'assets/images/rooms/couples-retreat.png',
        'image_alt'   => 'Coastal rooms at Denonbay near Hiriketiya Beach, Sri Lanka',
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
                <h1 class="section-heading-dark">Our Coastal Rooms</h1>
                <p class="section-subtext-dark">Five unique spaces tailored for rest, coastal breezes, and slow mornings in Hiriketiya.</p>
            </div>

            <?php foreach ($rooms as $index => $room): ?>
                <article class="room-full-card" id="<?= e($room['slug']) ?>" data-reveal="up">
                    <div class="row g-0 align-items-center">
                        <div class="col-lg-5">
                            <img src="<?= e($room['image_url']) ?>"<?= seo_img_size($room['image_url']) ?>
                                 alt="<?= e($room['name']) ?> at Denonbay, Hiriketiya, Sri Lanka"
                                 class="room-card-img-side"<?= $index === 0 ? ' loading="eager" fetchpriority="high"' : ' loading="lazy"' ?>>
                        </div>
                        <div class="col-lg-7">
                            <div class="room-card-info">
                                <div>
                                    <?php if (!empty($room['tag'])): ?>
                                        <span class="room-tag"><?= e($room['tag']) ?></span>
                                    <?php endif; ?>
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
                                            Details <i class="bi bi-arrow-right ms-1"></i>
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
