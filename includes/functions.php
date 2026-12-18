<?php
/**
 * Denvonbay - Helper Functions
 * ----------------------------
 * Simple, beginner-friendly procedural helpers.
 */

// Start session if not already started (safe for serverless / read-only filesystem environments)
if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    $tmpDir = sys_get_temp_dir();
    if ($tmpDir && is_dir($tmpDir) && is_writable($tmpDir)) {
        @session_save_path($tmpDir);
    }
    @session_start();
}
require_once __DIR__ . '/auth.php';

/**
 * Sanitize string input
 */
function sanitize($data) {
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Safe HTML escape shortcut
 */
function e($string) {
    return htmlspecialchars((string)$string, ENT_QUOTES, 'UTF-8');
}

/**
 * Format a price with currency symbol
 */
function format_price($amount) {
    return '$' . number_format((float)$amount, 0);
}

/**
 * Format a date nicely (e.g., Oct 15, 2026)
 */
function format_date($date) {
    if (!$date) return '';
    return date('M j, Y', strtotime($date));
}

/**
 * Set a flash notification message
 */
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type, // 'success', 'danger', 'info', 'warning'
        'message' => $message
    ];
}

/**
 * Retrieve and clear the flash message
 */
function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Redirect to a given URL and terminate execution
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * Fetch all available rooms from database
 */
function get_rooms($pdo) {
    if (!$pdo || !($pdo instanceof PDO)) {
        return [];
    }
    try {
        $stmt = $pdo->query("SELECT * FROM rooms WHERE is_available = 1 ORDER BY id ASC");
        return $stmt ? $stmt->fetchAll() : [];
    } catch (\Throwable $e) {
        return [];
    }
}

/**
 * Fetch all active packages from database
 */
function get_packages($pdo) {
    if (!$pdo || !($pdo instanceof PDO)) {
        return [];
    }
    try {
        $stmt = $pdo->query("SELECT * FROM packages WHERE is_active = 1 ORDER BY id ASC");
        return $stmt ? $stmt->fetchAll() : [];
    } catch (\Throwable $e) {
        return [];
    }
}


/**
 * Fetch approved guest reviews from database
 */
function get_approved_reviews($pdo, $limit = 6) {
    if (!$pdo || !($pdo instanceof PDO)) {
        return [];
    }
    try {
        $stmt = $pdo->prepare("SELECT * FROM reviews WHERE is_approved = 1 ORDER BY id DESC LIMIT ?");
        $stmt->bindValue(1, (int)$limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    } catch (\Throwable $e) {
        return [];
    }
}

/**
 * Retrieve all site settings as an associative key => value array
 */
function get_site_settings($pdo) {
    static $cachedSettings = null;
    if ($cachedSettings !== null) {
        return $cachedSettings;
    }

    $cachedSettings = [];
    if (!$pdo || !($pdo instanceof PDO)) {
        return $cachedSettings;
    }

    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM site_settings");
        if ($stmt) {
            while ($row = $stmt->fetch()) {
                $cachedSettings[$row['setting_key']] = $row['setting_value'];
            }
        }
    } catch (\Throwable $e) {
        // Fallback gracefully
    }
    return $cachedSettings;
}

/**
 * Retrieve a specific setting with a fallback
 */
function get_setting($pdo, $key, $default = '') {
    $settings = get_site_settings($pdo);
    return (!empty($settings[$key])) ? $settings[$key] : $default;
}

/**
 * Generate or get CSRF token
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output CSRF hidden input field
 */
function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify CSRF token from POST
 */
function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Check if a room has a confirmed booking that overlaps with the requested date range
 * Overlap condition: existing.check_in < requested.check_out AND existing.check_out > requested.check_in
 */
function check_booking_overlap($pdo, $roomId, $checkIn, $checkOut, $excludeBookingId = 0) {
    if (!$roomId) return null;
    try {
        $sql = "
            SELECT * FROM bookings
            WHERE room_id = ?
              AND status = 'confirmed'
              AND id != ?
              AND check_in < ?
              AND check_out > ?
            LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([(int)$roomId, (int)$excludeBookingId, $checkOut, $checkIn]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}

/**
 * Secure file upload helper
 */
function upload_image_file($file, $targetDir, $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'], $allowedExts = ['jpg', 'jpeg', 'png', 'webp'], $maxBytes = 5242880) {
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('Invalid file upload parameters.');
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return null; // No file uploaded
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            throw new RuntimeException('File size exceeded the maximum upload limit (5MB).');
        default:
            throw new RuntimeException('Unknown upload error occurred.');
    }

    if ($file['size'] > $maxBytes) {
        throw new RuntimeException('File size exceeds the 5MB limit.');
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        throw new RuntimeException('Invalid file extension. Only JPG, PNG, and WEBP are permitted.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if (!in_array($mimeType, $allowedTypes, true)) {
        throw new RuntimeException('Invalid image content MIME type.');
    }

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0755, true);
    }

    $safeName = sprintf('%s_%s.%s', date('Ymd_His'), bin2hex(random_bytes(4)), $ext);
    $destPath = rtrim($targetDir, '/\\') . DIRECTORY_SEPARATOR . $safeName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        throw new RuntimeException('Failed to save the uploaded image file.');
    }

    return $safeName;
}

/**
 * Lightweight authenticated SMTP mailer (zero dependencies, works on XAMPP localhost & cPanel).
 */
function smtp_send_raw($host, $port, $secure, $user, $pass, $fromEmail, $fromName, $to, $subject, $htmlBody, $replyTo = null, $replyToName = null) {
    $readResponse = function ($fp) {
        $data = '';
        while ($str = fgets($fp, 515)) {
            $data .= $str;
            if (substr($str, 3, 1) === ' ') break;
        }
        return $data;
    };
    $sendCmd = function ($fp, $cmd, $expectedCode) use ($readResponse) {
        fwrite($fp, $cmd . "\r\n");
        $resp = $readResponse($fp);
        if (substr($resp, 0, 3) !== (string)$expectedCode) {
            throw new \RuntimeException("SMTP error after [{$cmd}]: {$resp}");
        }
        return $resp;
    };

    $target = ($secure === 'ssl' ? 'ssl://' : '') . $host;
    $fp = @stream_socket_client("{$target}:{$port}", $errno, $errstr, 12, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        throw new \RuntimeException("SMTP connect failed ({$errno}): {$errstr}");
    }
    stream_set_timeout($fp, 12);

    try {
        $readResponse($fp);
        $ehloHost = $_SERVER['SERVER_NAME'] ?? 'localhost';
        $sendCmd($fp, "EHLO {$ehloHost}", 250);

        if ($secure === 'tls') {
            $sendCmd($fp, "STARTTLS", 220);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new \RuntimeException("SMTP STARTTLS negotiation failed.");
            }
            $sendCmd($fp, "EHLO {$ehloHost}", 250);
        }

        $sendCmd($fp, "AUTH LOGIN", 334);
        $sendCmd($fp, base64_encode($user), 334);
        $sendCmd($fp, base64_encode($pass), 235);

        $sendCmd($fp, "MAIL FROM:<{$fromEmail}>", 250);
        $sendCmd($fp, "RCPT TO:<{$to}>", 250);
        $sendCmd($fp, "DATA", 354);

        $headers = [
            "Date: " . date('r'),
            "From: \"{$fromName}\" <{$fromEmail}>",
            "To: <{$to}>",
            "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
            "MIME-Version: 1.0",
            "Content-Type: text/html; charset=UTF-8",
            "Content-Transfer-Encoding: base64",
        ];
        if (!empty($replyTo)) {
            $label = !empty($replyToName) ? addcslashes($replyToName, '"') : '';
            $headers[] = $label ? "Reply-To: \"{$label}\" <{$replyTo}>" : "Reply-To: <{$replyTo}>";
        }

        $message = implode("\r\n", $headers) . "\r\n\r\n" . chunk_split(base64_encode($htmlBody)) . "\r\n.";
        $sendCmd($fp, $message, 250);
        fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return true;
    } catch (\Throwable $e) {
        @fclose($fp);
        throw $e;
    }
}

/**
 * Send an email notification (e.g. for contact form inquiries or new bookings).
 * Dispatches to hello@denonbay.com via SMTP (if configured) or mail(), and records in logs/mail.log.
 */
function send_system_email($to, $subject, $htmlBody, $replyTo = null, $replyToName = null) {
    if (empty($to) || $to === 'hello@denvonbay.com') {
        $to = 'hello@denonbay.com';
    }

    $mailConfigPath = __DIR__ . '/../config/mail_config.php';
    if (file_exists($mailConfigPath)) {
        require_once $mailConfigPath;
    }

    $fromEmail = (defined('SMTP_USER') && filter_var(SMTP_USER, FILTER_VALIDATE_EMAIL)) ? SMTP_USER : 'hello@denonbay.com';
    $fromName  = defined('SMTP_FROM_NAME') ? SMTP_FROM_NAME : 'Denvonbay';

    $cleanReplyTo = !empty($replyTo) ? filter_var($replyTo, FILTER_SANITIZE_EMAIL) : null;

    $sent = false;
    $method = 'mail()';

    // 1. Prefer authenticated SMTP if config/mail_config.php is configured
    if (defined('SMTP_HOST') && defined('SMTP_USER') && defined('SMTP_PASS') && SMTP_HOST && SMTP_PASS && SMTP_PASS !== 'YourEmailPassword') {
        $method = 'SMTP';
        try {
            $sent = smtp_send_raw(
                SMTP_HOST,
                defined('SMTP_PORT') ? (int)SMTP_PORT : 465,
                defined('SMTP_SECURE') ? SMTP_SECURE : 'ssl',
                SMTP_USER,
                SMTP_PASS,
                $fromEmail,
                $fromName,
                $to,
                $subject,
                $htmlBody,
                $cleanReplyTo,
                $replyToName
            );
        } catch (\Throwable $e) {
            error_log('SMTP send_system_email error: ' . $e->getMessage());
        }
    }

    // 2. Fallback to PHP mail() if SMTP is not configured or failed
    if (!$sent) {
        $headers = [
            'MIME-Version: 1.0',
            'Content-type: text/html; charset=UTF-8',
            "From: {$fromName} <{$fromEmail}>",
        ];
        if ($cleanReplyTo) {
            $senderLabel = !empty($replyToName) ? addcslashes($replyToName, '"') : '';
            $headers[] = $senderLabel ? "Reply-To: \"{$senderLabel}\" <{$cleanReplyTo}>" : "Reply-To: <{$cleanReplyTo}>";
        }
        $headers[] = 'X-Mailer: PHP/' . phpversion();
        $headerStr = implode("\r\n", $headers);

        try {
            $sent = @mail($to, $subject, $htmlBody, $headerStr, "-f{$fromEmail}");
        } catch (\Throwable $e) {
            error_log('send_system_email error: ' . $e->getMessage());
        }
    }

    // Always log to logs/mail.log for local development audit and confirmation
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    $logFile = $logDir . '/mail.log';
    $logEntry = sprintf(
        "[%s] TO: %s | SUBJECT: %s | REPLY-TO: %s | METHOD: %s | STATUS: %s\n%s\n\n",
        date('Y-m-d H:i:s'),
        $to,
        $subject,
        $replyTo ?? 'none',
        $method,
        $sent ? 'SENT' : 'LOGGED_ONLY',
        strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>'], "\n", $htmlBody))
    );
    @file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);

    return $sent;
}
