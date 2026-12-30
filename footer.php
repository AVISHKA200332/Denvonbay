<?php
// Dynamic footer settings if functions & pdo are loaded
$f_phone = isset($pdo) ? get_setting($pdo, 'contact_phone', '+9477 301 1436') : '+9477 301 1436';
$f_wa = isset($pdo) ? get_setting($pdo, 'whatsapp_number', '94773011436') : '94773011436';
$f_email = isset($pdo) ? get_setting($pdo, 'contact_email', 'hello@denonbay.com') : 'hello@denonbay.com';
if (empty($f_email) || $f_email === 'hello@denvonbay.com') {
    $f_email = 'hello@denonbay.com';
}
$f_address = isset($pdo) ? (get_setting($pdo, 'hotel_address') ?: get_setting($pdo, 'contact_location', 'Hiriketiya, Dickwella, Sri Lanka')) : 'Hiriketiya, Dickwella, Sri Lanka';
if (empty($f_address)) {
    $f_address = 'Hiriketiya, Dickwella, Sri Lanka';
}
// Only real profile URLs are shown (generic placeholders like https://instagram.com are ignored)
$f_insta = (isset($pdo) && function_exists('seo_real_url')) ? seo_real_url(get_setting($pdo, 'instagram_url', '')) : '';
$f_fb = (isset($pdo) && function_exists('seo_real_url')) ? seo_real_url(get_setting($pdo, 'facebook_url', '')) : '';
$f_wa_digits = preg_replace('/[^0-9]/', '', $f_wa);
?>
<?php if (empty($hideFooterCta)): ?>
<!-- ===== FINAL CTA SECTION (HOME PAGE CTA BANNER) ===== -->
<section class="final-cta-section" id="final-cta" aria-label="Book your stay at Denonbay">
    <div class="container">
        <div class="final-cta-inner" data-reveal="up">
            <p class="final-cta-eyebrow"><i class="bi bi-water me-2"></i>Hiriketiya Awaits</p>
            <h2 class="final-cta-heading">Your Hiriketiya Stay<br><span class="final-cta-accent">Starts Here.</span></h2>
            <p class="final-cta-text">Choose your room, find the package that suits your trip, and make Denonbay part of your Sri Lankan adventure.</p>
            <div class="final-cta-buttons">
                <a href="booking.php" class="btn btn-cta-primary" id="finalCtaCheckBtn"><i class="bi bi-calendar2-check me-2"></i>Check Availability</a>
                <a href="https://wa.me/<?= $f_wa_digits ?>" target="_blank" rel="noopener" class="btn btn-cta-whatsapp" id="finalCtaWhatsappBtn" aria-label="Book via WhatsApp"><i class="bi bi-whatsapp me-2"></i>Book via WhatsApp</a>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ===== SITE FOOTER ===== -->
<footer class="site-footer" role="contentinfo">
    <div class="footer-main">
        <div class="container">
            <div class="row gy-5">

                <!-- Brand + Tagline + Social Links -->
                <div class="col-lg-4 col-md-6">
                    <a href="./" class="footer-brand" aria-label="Denonbay Home">
                        <img src="assets/images/logo/horizontal.webp"<?= function_exists('seo_img_size') ? seo_img_size('assets/images/logo/horizontal.webp') : '' ?> alt="Denonbay Hiriketiya Logo" class="footer-brand-img" loading="lazy">
                    </a>
                    <p class="footer-tagline">
                        Affordable stays. Tropical mornings.<br>Hiriketiya at your doorstep.
                    </p>
                    <div class="footer-socials">
                        <?php if ($f_insta !== ''): ?><a href="<?= htmlspecialchars($f_insta) ?>" target="_blank" rel="noopener" class="footer-social-link" aria-label="Denonbay on Instagram"><i class="bi bi-instagram"></i></a><?php endif; ?>
                        <?php if ($f_fb !== ''): ?><a href="<?= htmlspecialchars($f_fb) ?>" target="_blank" rel="noopener" class="footer-social-link" aria-label="Denonbay on Facebook"><i class="bi bi-facebook"></i></a><?php endif; ?>
                        <a href="https://wa.me/<?= $f_wa_digits ?>" target="_blank" rel="noopener" class="footer-social-link" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
                    </div>
                </div>

                <!-- Navigation Links -->
                <div class="col-lg-2 col-md-6 col-6">
                    <h3 class="footer-heading">Navigate</h3>
                    <ul class="footer-nav-list">
                        <li><a href="./" class="footer-nav-link">Home</a></li>
                        <li><a href="about.php" class="footer-nav-link">About</a></li>
                        <li><a href="rooms.php" class="footer-nav-link">Rooms</a></li>
                        <li><a href="packages.php" class="footer-nav-link">Packages</a></li>
                        <li><a href="explore.php" class="footer-nav-link">Explore</a></li>
                        <li><a href="amenities.php" class="footer-nav-link">Amenities</a></li>
                        <li><a href="gallery.php" class="footer-nav-link">Gallery</a></li>
                        <li><a href="faq.php" class="footer-nav-link">FAQ</a></li>
                        <li><a href="contact.php" class="footer-nav-link">Contact</a></li>
                    </ul>
                </div>

                <!-- Room Links -->
                <div class="col-lg-2 col-md-6 col-6">
                    <h3 class="footer-heading">Double Rooms</h3>
                    <ul class="footer-nav-list">
                        <li><a href="room-details.php?id=1" class="footer-nav-link">The Ocean Breeze Room</a></li>
                        <li><a href="room-details.php?id=2" class="footer-nav-link">The Coastal Haven Room</a></li>
                        <li><a href="room-details.php?id=3" class="footer-nav-link">The Sunset Retreat Room</a></li>
                        <li><a href="room-details.php?id=4" class="footer-nav-link">The Tropical Escape Room</a></li>
                        <li><a href="room-details.php?id=5" class="footer-nav-link">The Serenity Double Room</a></li>
                    </ul>
                </div>

                <!-- Contact Info -->
                <div class="col-lg-4 col-md-6">
                    <h3 class="footer-heading">Get in Touch</h3>
                    <ul class="footer-contact-list">
                        <li class="footer-contact-item">
                            <i class="bi bi-geo-alt-fill footer-contact-icon"></i>
                            <span><?= htmlspecialchars($f_address) ?></span>
                        </li>
                        <li class="footer-contact-item">
                            <i class="bi bi-whatsapp footer-contact-icon"></i>
                            <a href="https://wa.me/<?= $f_wa_digits ?>" class="footer-contact-link"><?= htmlspecialchars($f_phone) ?></a>
                        </li>
                        <li class="footer-contact-item">
                            <i class="bi bi-envelope-fill footer-contact-icon"></i>
                            <a href="mailto:<?= htmlspecialchars($f_email) ?>" class="footer-contact-link"><?= htmlspecialchars($f_email) ?></a>
                        </li>
                        <?php if ($f_insta !== ''): ?>
                        <li class="footer-contact-item">
                            <i class="bi bi-instagram footer-contact-icon"></i>
                            <a href="<?= htmlspecialchars($f_insta) ?>" target="_blank" rel="noopener" class="footer-contact-link">Instagram</a>
                        </li>
                        <?php endif; ?>
                    </ul>
                    <a href="booking.php" class="btn btn-book-footer mt-3">
                        <i class="bi bi-calendar2-check me-2"></i>Book Your Stay
                    </a>
                </div>

            </div>
        </div>
    </div>

    <!-- Footer Bottom Bar -->
    <div class="footer-bottom">
        <div class="container">
            <div class="footer-bottom-inner">
                <p class="footer-copyright">&copy; All content on this website is fully owned by Orbis Global - 2026</p>
            </div>
        </div>
    </div>
</footer>
