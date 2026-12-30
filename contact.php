<?php
/**
 * Denonbay - Contact Us
 * ----------------------
 * Contact details, location, and inquiry form.
 */

require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/seo.php';

$pageTitle = 'Contact Denonbay | Hiriketiya, Dickwella';
$pageDescription = 'Contact Denonbay in Hiriketiya, Dickwella, Sri Lanka. Message us for room availability, airport pickups, surf lessons or WhatsApp +94 77 301 1436.';

$flash = get_flash();
$settings = get_site_settings($pdo);
$c_phone = $settings['contact_phone'] ?? '+9477 301 1436';
$c_wa = $settings['whatsapp_number'] ?? '94773011436';
$c_email = (!empty($settings['contact_email']) && $settings['contact_email'] !== 'hello@denvonbay.com') ? $settings['contact_email'] : 'hello@denonbay.com';
$c_address = (!empty($settings['hotel_address'])) ? $settings['hotel_address'] : ((!empty($settings['contact_location'])) ? $settings['contact_location'] : 'Hiriketiya, Dickwella, Sri Lanka');
$c_insta = function_exists('seo_real_url') ? seo_real_url($settings['instagram_url'] ?? '') : '';
$c_wa_digits = preg_replace('/[^0-9]/', '', $c_wa);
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
        'canonical'   => 'contact.php',
        'robots'      => 'index',
        'image'       => SEO_DEFAULT_IMAGE,
        'image_alt'   => 'Contact Denonbay coastal accommodation in Hiriketiya, Dickwella, Sri Lanka',
        'schema'      => [seo_graph([seo_lodging_node($pdo), seo_breadcrumb_node([['Home', ''], ['Contact', 'contact.php']])])],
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
    <link rel="stylesheet" href="assets/css/contact.css">
</head>
<body>

<?php include 'header.php'; ?>

<main id="main-content">

    <section class="contact-page-section">
        <div class="container">

            <div class="section-header text-center mb-5" data-reveal="up">
                <span class="section-eyebrow-dark"><i class="bi bi-chat-dots me-1"></i>Get In Touch</span>
                <h1 class="section-heading-dark">Contact Denonbay</h1>
                <p class="section-subtext-dark">We are here to help make your stay in Hiriketiya seamless and memorable.</p>
            </div>

            <?php if ($flash): ?>
                <div class="alert-flash alert-<?= e($flash['type']) ?> mb-4" data-reveal="up">
                    <i class="bi bi-info-circle-fill"></i>
                    <span><?= e($flash['message']) ?></span>
                </div>
            <?php endif; ?>

            <div class="row gy-5">

                <!-- Left Column: Contact Methods -->
                <div class="col-lg-5" data-reveal="left">
                    <div class="contact-info-card">
                        <h2 class="contact-info-title">Say Hello</h2>
                        <p class="contact-info-desc">
                            Feel free to reach out for availability inquiries, customized stay packages, surf guidance, or transport assistance.
                        </p>

                        <div class="contact-items-list">
                            <div class="contact-method-item">
                                <div class="contact-method-icon"><i class="bi bi-geo-alt-fill"></i></div>
                                <div>
                                    <div class="contact-method-label">Our Location</div>
                                    <p class="contact-method-val"><?= htmlspecialchars($c_address) ?></p>
                                </div>
                            </div>

                            <div class="contact-method-item">
                                <div class="contact-method-icon"><i class="bi bi-whatsapp"></i></div>
                                <div>
                                    <div class="contact-method-label">WhatsApp Direct</div>
                                    <p class="contact-method-val">
                                        <a href="https://wa.me/<?= $c_wa_digits ?>" target="_blank" rel="noopener" class="text-white">
                                            <?= htmlspecialchars($c_phone) ?>
                                        </a>
                                    </p>
                                </div>
                            </div>

                            <div class="contact-method-item">
                                <div class="contact-method-icon"><i class="bi bi-envelope-fill"></i></div>
                                <div>
                                    <div class="contact-method-label">Email Us</div>
                                    <p class="contact-method-val">
                                        <a href="mailto:<?= htmlspecialchars($c_email) ?>" class="text-white"><?= htmlspecialchars($c_email) ?></a>
                                    </p>
                                </div>
                            </div>

                            <?php if ($c_insta !== ''): ?>
                            <div class="contact-method-item">
                                <div class="contact-method-icon"><i class="bi bi-instagram"></i></div>
                                <div>
                                    <div class="contact-method-label">Follow Us</div>
                                    <p class="contact-method-val">
                                        <a href="<?= htmlspecialchars($c_insta) ?>" target="_blank" rel="noopener" class="text-white">Instagram</a>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (seo_real_url(SEO_MAPS_URL) !== ''): ?>
                            <div class="contact-method-item">
                                <div class="contact-method-icon"><i class="bi bi-geo-alt"></i></div>
                                <div>
                                    <div class="contact-method-label">Directions</div>
                                    <p class="contact-method-val">
                                        <a href="<?= htmlspecialchars(SEO_MAPS_URL) ?>" target="_blank" rel="noopener" class="text-white">Open Denonbay in Google Maps</a>
                                    </p>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <a href="https://wa.me/<?= $c_wa_digits ?>" target="_blank" rel="noopener" class="btn btn-cta-whatsapp w-100 text-center">
                            <i class="bi bi-whatsapp me-2"></i> Chat on WhatsApp
                        </a>
                    </div>
                </div>

                <!-- Right Column: Contact Form -->
                <div class="col-lg-7" data-reveal="right">
                    <div class="contact-form-card">
                        <h2 class="section-heading-dark" style="font-size: 1.75rem; margin-bottom: 8px;">Send a Message</h2>
                        <p class="section-subtext-dark" style="margin: 0 0 28px 0; max-width: 100%;">
                            Fill out the form below and we will respond promptly within 24 hours.
                        </p>

                        <form id="contactForm" action="actions/submit-contact.php" method="POST">
                            <div class="row g-3">
                                <div class="col-md-6 form-group">
                                    <label for="contactName" class="form-label">Your Name *</label>
                                    <input type="text" id="contactName" name="name" class="form-control" required placeholder="e.g. Maya Lin">
                                </div>
                                <div class="col-md-6 form-group">
                                    <label for="contactEmail" class="form-label">Email Address *</label>
                                    <input type="email" id="contactEmail" name="email" class="form-control" required placeholder="name@example.com">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="contactSubject" class="form-label">Subject</label>
                                <input type="text" id="contactSubject" name="subject" class="form-control" placeholder="e.g. Room Inquiry / Transport Booking">
                            </div>

                            <div class="form-group">
                                <label for="contactMessage" class="form-label">Message *</label>
                                <textarea id="contactMessage" name="message" class="form-control" rows="5" required placeholder="How can we help make your stay special?"></textarea>
                            </div>

                            <button type="submit" class="btn btn-hero-primary" style="padding: 14px 32px;">
                                <i class="bi bi-send me-2"></i> Send Message
                            </button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </section>

</main>

<?php include 'footer.php'; ?>

<!-- Bootstrap 5 JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Scripts -->
<script src="assets/js/common.js?v=<?= file_exists('assets/js/common.js') ? filemtime('assets/js/common.js') : '2.0' ?>"></script>
<script src="assets/js/contact.js"></script>

</body>
</html>
