<?php
/**
 * Denonbay - Room Details
 * ------------------------
 * Detailed view of a single room.
 */

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/seo.php';

$roomId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$slug   = isset($_GET['slug']) ? sanitize($_GET['slug']) : '';

$room = null;
if ($pdo instanceof PDO) {
    try {
        if ($roomId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM rooms WHERE id = ? LIMIT 1");
            $stmt->execute([$roomId]);
            $room = $stmt->fetch();
        } elseif (!empty($slug)) {
            $stmt = $pdo->prepare("SELECT * FROM rooms WHERE slug = ? LIMIT 1");
            $stmt->execute([$slug]);
            $room = $stmt->fetch();
        }

        // No identifier at all: send visitors/crawlers to the rooms listing (301)
        if ($roomId <= 0 && empty($slug)) {
            header('Location: rooms.php', true, 301);
            exit;
        }
        // Unknown id/slug: return a real 404 instead of duplicating another room's content
        if (!$room) {
            require __DIR__ . '/404.php';
            exit;
        }
    } catch (\Throwable $e) {
        $room = null;
    }
}

if (!$room) {
    $room = [
        'id' => 1,
        'name' => 'The Ocean Breeze Room',
        'slug' => 'ocean-breeze',
        'tag' => 'Double Room',
        'price_per_night' => 65.00,
        'capacity' => 2,
        'bed_type' => 'Double Bed',
        'image_url' => 'assets/images/rooms/room1.webp',
        'description' => 'A bright, airy Double Room welcoming gentle coastal breezes from Hiriketiya Bayâ€”designed for restful mornings and relaxed island stays.',
        'amenities' => 'Air Conditioning, High-Speed Wi-Fi, Private En-suite, Daily Housekeeping'
    ];
}

$roomImageMap = [
    'ocean-breeze'    => 'assets/images/rooms/room1.webp',
    'coastal-haven'   => 'assets/images/rooms/room2.webp',
    'sunset-retreat'  => 'assets/images/rooms/room1.webp',
    'tropical-escape' => 'assets/images/rooms/room2.webp',
    'serenity-double' => 'assets/images/rooms/room1.webp'
];
if ($room && isset($room['slug'], $roomImageMap[$room['slug']]) && (empty($room['image_url']) || strpos($room['image_url'], 'assets/images/explore') !== false)) {
    $room['image_url'] = $roomImageMap[$room['slug']];
}

$amenitiesList = array_map('trim', explode(',', $room['amenities'] ?? ''));

$roomCanonical = seo_abs_url('room-details.php?id=' . (int)$room['id']);
$pageTitle = seo_title($room['name'], [' | Denonbay Hiriketiya', ' | Denonbay'], 60);
$pageDescription = seo_description($room['description'] ?? '', 'Stay near Hiriketiya Beach in Dickwella, Sri Lanka.', 110, 160);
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
        'canonical'   => $roomCanonical,
        'robots'      => 'index',
        'image'       => $room['image_url'] ?? '',
        'image_alt'   => $room['name'] . ' â€” Double Room at Denonbay, Hiriketiya, Dickwella, Sri Lanka',
        'schema'      => [seo_room_schema($room, $roomCanonical, $pdo)],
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
    <link rel="stylesheet" href="assets/css/rooms.css">
</head>
<body>

<?php include 'header.php'; ?>

<main id="main-content">

    <section class="room-details-section">
        <div class="container">

            <div class="section-header text-center mb-5" data-reveal="up">
                <span class="section-eyebrow-dark"><i class="bi bi-tag me-1"></i><?= e(!empty($room['tag']) ? $room['tag'] : 'Double Room') ?></span>
                <h1 class="section-heading-dark"><?= e($room['name']) ?></h1>
                <p class="section-subtext-dark">Experience thoughtful coastal hospitality at Denonbay.</p>
            </div>
            <div class="row gy-5">

                <!-- Left Column: Media & Overview -->
                <div class="col-lg-8" data-reveal="left">
                    <img src="<?= e($room['image_url']) ?>"<?= seo_img_size($room['image_url']) ?>
                         alt="<?= e($room['name']) ?> â€” Double Room at Denonbay Hiriketiya, Dickwella, Sri Lanka"
                         class="room-detail-hero-img" loading="eager" fetchpriority="high">

                    <h2 class="section-heading-dark" style="font-size: 1.75rem; margin-top: 12px;">Room Overview</h2>
                    <p class="about-text" style="font-size: 1.05rem; line-height: 1.8;">
                        <?= e($room['description']) ?>
                    </p>

                    <h3 class="mt-4 mb-3" style="font-size: 1.35rem; font-weight: 700;">Features & Amenities</h3>
                    <div class="room-amenities-list">
                        <?php foreach ($amenitiesList as $amenity): ?>
                            <?php if (!empty($amenity)): ?>
                                <div class="room-amenity-item">
                                    <i class="bi bi-check-circle-fill"></i>
                                    <span><?= e($amenity) ?></span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <h3 class="mt-5 mb-3" style="font-size: 1.35rem; font-weight: 700;">Good to Know</h3>
                    <ul class="list-unstyled d-flex flex-column gap-2" style="font-size: 0.95rem; color: var(--text-grey);">
                        <li><i class="bi bi-clock me-2 text-primary"></i><strong>Check-in:</strong> 2:00 PM â€” 10:00 PM</li>
                        <li><i class="bi bi-clock-history me-2 text-primary"></i><strong>Check-out:</strong> 11:00 AM</li>
                        <li><i class="bi bi-droplet-half me-2 text-primary"></i><strong>Beach Access:</strong> 5-minute easy stroll to Hiriketiya bay</li>
                        <li><i class="bi bi-cup-hot me-2 text-primary"></i><strong>Breakfast:</strong> Available daily upon request</li>
                    </ul>
                </div>

                <!-- Right Column: Booking Widget Card -->
                <div class="col-lg-4" data-reveal="right">
                    <div class="booking-widget-card">
                        <div class="d-flex justify-content-between align-items-baseline mb-4">
                            <div>
                                <span style="font-size: 2rem; font-weight: 800; color: var(--navy);">
                                    <?= format_price($room['price_per_night']) ?>
                                </span>
                                <span style="font-size: 0.875rem; color: var(--text-grey);">/ night</span>
                            </div>
                            <span class="badge bg-light text-primary border px-3 py-2" style="border-radius: 50px;">
                                <i class="bi bi-shield-check me-1"></i> Best Rate
                            </span>
                        </div>

                        <div class="d-flex flex-column gap-2 mb-4 p-3 bg-light rounded-3" style="font-size: 0.875rem;">
                            <div class="d-flex justify-content-between">
                                <span><i class="bi bi-people me-1"></i> Capacity:</span>
                                <strong>Up to <?= (int)$room['capacity'] ?> Guests</strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><i class="bi bi-door-closed me-1"></i> Bed Type:</span>
                                <strong><?= e($room['bed_type']) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span><i class="bi bi-wifi me-1"></i> Wi-Fi:</span>
                                <strong class="text-success">Complimentary</strong>
                            </div>
                        </div>

                        <a href="booking.php?room=<?= (int)$room['id'] ?>" class="btn btn-hero-primary w-100 mb-3" style="border-radius: var(--radius-sm); padding: 14px;">
                            <i class="bi bi-calendar-check me-2"></i> Book This Room
                        </a>

                        <a href="https://wa.me/94773011436?text=<?= urlencode('Hi Denonbay, I have an inquiry about ' . $room['name']) ?>"
                           target="_blank" rel="noopener"
                           class="btn btn-hero-secondary w-100" style="border-radius: var(--radius-sm); padding: 12px; font-size: 0.9rem;">
                            <i class="bi bi-whatsapp me-2 text-success"></i> Inquire via WhatsApp
                        </a>
                    </div>
                </div>

            </div>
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
