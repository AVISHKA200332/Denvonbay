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
        $raw = $this->fetchLiteralCommand("UID FETCH {$uid} (FLAGS BODY[HEADER.FIELDS (FROM TO SUBJECT DATE)] BODY[TEXT])");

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
        $parsed['body'] = $this->cleanEmailBody($body);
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

        return [
            'from'    => $from,
            'subject' => $subject,
            'date'    => $date,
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

    private function cleanEmailBody($rawBody) {
        // Handle multipart MIME if present: extract HTML or plain text part
        if (preg_match('/Content-Type:\s*text\/html.*?\r?\n\r?\n(.*?)(?:\r?\n--|\z)/is', $rawBody, $m)) {
            $html = quoted_printable_decode($m[1]);
            return strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>', '</tr>'], "\n", $html));
        }
        if (preg_match('/Content-Type:\s*text\/plain.*?\r?\n\r?\n(.*?)(?:\r?\n--|\z)/is', $rawBody, $m)) {
            return trim(quoted_printable_decode($m[1]));
        }
        $decoded = quoted_printable_decode($rawBody);
        if (stripos($decoded, '<html') !== false || stripos($decoded, '<div') !== false || stripos($decoded, '<p') !== false) {
            return trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>', '</div>', '</tr>'], "\n", $decoded)));
        }
        return trim($decoded);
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
