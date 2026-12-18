<?php
/**
 * Denvonbay - Lightweight Pure-PHP IMAP Client
 * ---------------------------------------------
 * Connects to the company mailbox (hello@denonbay.com) over SSL IMAP (port 993)
 * without requiring the php_imap extension.
 */

function denvonbay_imap_configured() {
    $mailConfigPath = __DIR__ . '/../config/mail_config.php';
    if (file_exists($mailConfigPath)) {
        require_once $mailConfigPath;
    }
    return defined('SMTP_USER') && defined('SMTP_PASS')
        && !empty(SMTP_USER) && !empty(SMTP_PASS)
        && SMTP_PASS !== 'YourEmailPassword';
}

class DenvonbayImapClient {
    private $fp = null;
    private $tagCounter = 1;

    public function connect($host, $port, $user, $pass) {
        $this->fp = @stream_socket_client("ssl://{$host}:{$port}", $errno, $errstr, 12, STREAM_CLIENT_CONNECT);
        if (!$this->fp) {
            throw new \RuntimeException("IMAP connection failed ({$errno}): {$errstr}");
        }
        stream_set_timeout($this->fp, 12);
        // Read server greeting
        fgets($this->fp, 4096);

        $escUser = str_replace(['\\', '"'], ['\\\\', '\\"'], $user);
        $escPass = str_replace(['\\', '"'], ['\\\\', '\\"'], $pass);
        $this->command("LOGIN \"{$escUser}\" \"{$escPass}\"");
    }

    public function command($cmd) {
        $tag = 'A' . ($this->tagCounter++);
        fwrite($this->fp, "{$tag} {$cmd}\r\n");

        $lines = [];
        while (($line = fgets($this->fp, 8192)) !== false) {
            if (preg_match('/^' . preg_quote($tag, '/') . '\s+(OK|NO|BAD)\b(.*)$/i', $line, $m)) {
                if (strtoupper($m[1]) !== 'OK') {
                    throw new \RuntimeException("IMAP {$m[1]}: " . trim($m[2]));
                }
                return $lines;
            }
            $lines[] = $line;
        }
        throw new \RuntimeException("IMAP connection closed unexpectedly.");
    }

    public function fetchLiteralCommand($cmd) {
        $tag = 'A' . ($this->tagCounter++);
        fwrite($this->fp, "{$tag} {$cmd}\r\n");

        $raw = '';
        while (($line = fgets($this->fp, 8192)) !== false) {
            if (preg_match('/^' . preg_quote($tag, '/') . '\s+(OK|NO|BAD)\b(.*)$/i', $line, $m)) {
                if (strtoupper($m[1]) !== 'OK') {
                    throw new \RuntimeException("IMAP {$m[1]}: " . trim($m[2]));
                }
                return $raw;
            }
            $raw .= $line;
        }
        return $raw;
    }

    public function listInbox($limit = 30) {
        $selectLines = $this->command("SELECT INBOX");
        $total = 0;
        foreach ($selectLines as $l) {
            if (preg_match('/^\*\s+(\d+)\s+EXISTS/i', $l, $m)) {
                $total = (int)$m[1];
            }
        }
        if ($total === 0) {
            return [];
        }

        $start = max(1, $total - $limit + 1);
        $raw = $this->fetchLiteralCommand("FETCH {$start}:{$total} (UID FLAGS BODY.PEEK[HEADER.FIELDS (FROM SUBJECT DATE)])");

        return $this->parseFetchHeaders($raw);
    }

    public function readMessage($uid) {
        $this->command("SELECT INBOX");
        $uid = (int)$uid;
        $raw = $this->fetchLiteralCommand("UID FETCH {$uid} (FLAGS BODY[HEADER.FIELDS (FROM REPLY-TO TO SUBJECT DATE CONTENT-TYPE CONTENT-TRANSFER-ENCODING)] BODY[TEXT])");

        // Mark as seen on mail server
        try {
            $this->command("UID STORE {$uid} +FLAGS (\\Seen)");
        } catch (\Throwable $e) {
            // Non-fatal
        }

        $headers = '';
        $body = '';

        if (preg_match('/BODY\[HEADER\.FIELDS[^\]]*\]\s*\{(\d+)\}\r?\n/i', $raw, $hm, PREG_OFFSET_CAPTURE)) {
            $len = (int)$hm[1][0];
            $offset = $hm[0][1] + strlen($hm[0][0]);
            $headers = substr($raw, $offset, $len);
        }

        if (preg_match('/BODY\[TEXT\]\s*\{(\d+)\}\r?\n/i', $raw, $bm, PREG_OFFSET_CAPTURE)) {
            $len = (int)$bm[1][0];
            $offset = $bm[0][1] + strlen($bm[0][0]);
            $body = substr($raw, $offset, $len);
        } elseif (preg_match('/BODY\[TEXT\]\s*(.*)$/is', $raw, $bm)) {
            $body = $bm[1];
        }

        $parsed = $this->parseHeaderBlock($headers);
        $parsed['uid'] = $uid;
        $extracted = $this->extractEmailContent($body, $headers);
        $parsed['body'] = $extracted['body'];
        $parsed['is_html'] = $extracted['is_html'];
        return $parsed;
    }

    public function deleteMessage($uid) {
        $this->command("SELECT INBOX");
        $uid = (int)$uid;
        $this->command("UID STORE {$uid} +FLAGS (\\Deleted)");
        $this->command("EXPUNGE");
        return true;
    }

    public function close() {
        if ($this->fp) {
            @fwrite($this->fp, "A999 LOGOUT\r\n");
            @fclose($this->fp);
            $this->fp = null;
        }
    }

    private function parseFetchHeaders($raw) {
        $messages = [];
        $chunks = preg_split('/(?=\*\s+\d+\s+FETCH\s+\()/i', $raw, -1, PREG_SPLIT_NO_EMPTY);

        foreach ($chunks as $chunk) {
            if (!preg_match('/UID\s+(\d+)/i', $chunk, $um)) {
                continue;
            }
            $uid = (int)$um[1];
            $isSeen = false;
            if (preg_match('/FLAGS\s+\(([^)]*)\)/i', $chunk, $fm)) {
                $isSeen = stripos($fm[1], '\\Seen') !== false;
            }

            $headerText = '';
            if (preg_match('/BODY\[HEADER\.FIELDS[^\]]*\]\s*\{(\d+)\}\r?\n/i', $chunk, $hm, PREG_OFFSET_CAPTURE)) {
                $len = (int)$hm[1][0];
                $offset = $hm[0][1] + strlen($hm[0][0]);
                $headerText = substr($chunk, $offset, $len);
            }

            $h = $this->parseHeaderBlock($headerText);
            $messages[] = [
                'uid'     => $uid,
                'is_seen' => $isSeen,
                'from'    => $h['from'],
                'subject' => $h['subject'],
                'date'    => $h['date'],
            ];
        }

        // Newest first
        return array_reverse($messages);
    }

    private function parseHeaderBlock($headerText) {
        $unfolded = preg_replace("/\r?\n[ \t]+/", ' ', $headerText);
        $from = 'Unknown Sender';
        $subject = '(No Subject)';
        $date = '';

        if (preg_match('/^From:\s*(.+)$/im', $unfolded, $m)) {
            $from = $this->decodeMimeHeader(trim($m[1]));
        }
        if (preg_match('/^Subject:\s*(.+)$/im', $unfolded, $m)) {
            $subject = $this->decodeMimeHeader(trim($m[1]));
        }
        if (preg_match('/^Date:\s*(.+)$/im', $unfolded, $m)) {
            $ts = strtotime(trim($m[1]));
            $date = $ts ? date('M d, Y h:i A', $ts) : trim($m[1]);
        }

        $fromEmail = '';
        if (preg_match('/^Reply-To:\s*(.+)$/im', $unfolded, $rm) && preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $rm[1], $em)) {
            $fromEmail = $em[0];
        } elseif (preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $from, $em)) {
            $fromEmail = $em[0];
        }

        return [
            'from'       => $from,
            'from_email' => $fromEmail,
            'subject'    => $subject,
            'date'       => $date,
        ];
    }

    private function decodeMimeHeader($text) {
        if (function_exists('iconv_mime_decode')) {
            $decoded = @iconv_mime_decode($text, ICONV_MIME_DECODE_CONTINUE_ON_ERROR, 'UTF-8');
            if ($decoded !== false) {
                return $decoded;
            }
        }
        return $text;
    }

    private function decodeTransferEncoding($content, $encoding) {
        if (stripos($encoding, 'base64') !== false) {
            $decoded = base64_decode(preg_replace('/\s+/', '', $content), true);
            if ($decoded !== false) {
                return $decoded;
            }
        }
        if (stripos($encoding, 'quoted-printable') !== false) {
            return quoted_printable_decode($content);
        }
        return $content;
    }

    private function extractEmailContent($rawBody, $topHeaders = '') {
        $unfolded = preg_replace("/\r?\n[ \t]+/", ' ', $topHeaders);
        $topTransferEnc = '';
        $topContentType = '';

        if (preg_match('/^Content-Transfer-Encoding:\s*(.+)$/im', $unfolded, $m)) {
            $topTransferEnc = trim($m[1]);
        }
        if (preg_match('/^Content-Type:\s*(.+)$/im', $unfolded, $m)) {
            $topContentType = trim($m[1]);
        }

        // Check for multipart MIME boundary
        if (preg_match('/boundary="?([^";\r\n]+)"?/i', $topContentType, $bm)) {
            $boundary = $bm[1];
            $parts = explode('--' . $boundary, $rawBody);
            $htmlPart = '';
            $textPart = '';

            foreach ($parts as $part) {
                if (trim($part) === '' || trim($part) === '--') continue;
                $split = preg_split("/\r?\n\r?\n/", ltrim($part), 2);
                if (count($split) < 2) continue;
                list($pHeaders, $pBody) = $split;
                $pBody = rtrim($pBody, "\r\n");

                $pEnc = '';
                if (preg_match('/^Content-Transfer-Encoding:\s*(.+)$/im', $pHeaders, $em)) {
                    $pEnc = trim($em[1]);
                }

                if (preg_match('/Content-Type:\s*text\/html/i', $pHeaders)) {
                    $htmlPart = $this->decodeTransferEncoding($pBody, $pEnc);
                } elseif (preg_match('/Content-Type:\s*text\/plain/i', $pHeaders)) {
                    $textPart = $this->decodeTransferEncoding($pBody, $pEnc);
                }
            }

            if ($htmlPart !== '') {
                return ['is_html' => true, 'body' => trim($htmlPart)];
            }
            if ($textPart !== '') {
                return ['is_html' => false, 'body' => trim($textPart)];
            }
        }

        // Single-part message
        $decoded = $this->decodeTransferEncoding($rawBody, $topTransferEnc);

        // Fallback: if no Content-Transfer-Encoding header was matched, detect pure base64 payload
        $trimmed = trim($decoded);
        if ($topTransferEnc === '' && strlen($trimmed) > 40 && preg_match('/^[A-Za-z0-9+\/\r\n=]+$/', $trimmed)) {
            $maybeDecoded = base64_decode(preg_replace('/\s+/', '', $trimmed), true);
            if ($maybeDecoded !== false && preg_match('/^[\x09\x0A\x0D\x20-\x7E\x80-\xFF]+$/', substr($maybeDecoded, 0, 200))) {
                $decoded = $maybeDecoded;
            }
        }

        $isHtml = stripos($topContentType, 'text/html') !== false
            || stripos($decoded, '<!DOCTYPE html') !== false
            || stripos($decoded, '<html') !== false
            || stripos($decoded, '<div') !== false;

        return [
            'is_html' => $isHtml,
            'body'    => trim($decoded),
        ];
    }
}

function denvonbay_imap_connect() {
    if (!denvonbay_imap_configured()) {
        return null;
    }
    $host = defined('IMAP_HOST') ? IMAP_HOST : (defined('SMTP_HOST') ? SMTP_HOST : 'mail.denonbay.com');
    $port = defined('IMAP_PORT') ? (int)IMAP_PORT : 993;

    $client = new DenvonbayImapClient();
    $client->connect($host, $port, SMTP_USER, SMTP_PASS);
    return $client;
}
