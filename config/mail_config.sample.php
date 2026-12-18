<?php
/**
 * Denvonbay - SMTP Mail Configuration Template
 * ---------------------------------------------
 * Required if you want localhost (XAMPP) or live server to send emails
 * reliably via authenticated SMTP instead of PHP's basic mail().
 *
 * Setup:
 * 1. Copy this file to 'config/mail_config.php'.
 * 2. Enter your Hostware / cPanel email account SMTP details.
 * 3. 'config/mail_config.php' is ignored by Git so passwords stay private.
 */

define('SMTP_HOST', 'mail.denonbay.com');    // Outgoing mail server from cPanel
define('SMTP_PORT', 465);                    // 465 (SSL) or 587 (TLS)
define('SMTP_SECURE', 'ssl');                // 'ssl' for 465, 'tls' for 587
define('SMTP_USER', 'hello@denonbay.com');   // Your email address
define('SMTP_PASS', 'YourEmailPassword');    // Your email account password
define('SMTP_FROM_NAME', 'Denvonbay');

// Incoming Mail (IMAP) - Used to display & delete emails inside Admin Portal
define('IMAP_HOST', 'mail.denonbay.com');    // Incoming mail server from cPanel
define('IMAP_PORT', 993);                    // 993 (SSL)

// Incoming Mail (IMAP) - Used to display & delete emails inside Admin Portal
define('IMAP_HOST', 'mail.denonbay.com');    // Incoming mail server from cPanel
define('IMAP_PORT', 993);                    // 993 (SSL)