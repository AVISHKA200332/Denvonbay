<?php
/**
 * Denvonbay - Admin Messages & Company Mailbox
 * ---------------------------------------------
 * Manage customer inquiries from the website contact form AND
 * view/delete real emails in the company mailbox (hello@denonbay.com) via IMAP.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/imap_client.php';
require_admin_login();

$activeTab = ($_GET['tab'] ?? 'inquiries') === 'mailbox' ? 'mailbox' : 'inquiries';
$viewUid   = isset($_GET['uid']) ? (int)$_GET['uid'] : 0;

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token     = $_POST['csrf_token'] ?? '';
    $action    = $_POST['action'] ?? '';
    $messageId = (int)($_POST['id'] ?? 0);
    $mailUid   = (int)($_POST['uid'] ?? 0);

    if (!verify_csrf_token($token)) {
        set_flash('danger', 'Security validation failed (invalid CSRF token).');
        header('Location: messages.php?tab=' . urlencode($activeTab));
        exit;
    }

    // Mailbox IMAP Delete
    if ($action === 'delete_imap' && $mailUid > 0) {
        try {
            $imap = denvonbay_imap_connect();
            if ($imap) {
                $imap->deleteMessage($mailUid);
                $imap->close();
                set_flash('success', 'Email permanently deleted from hello@denonbay.com mailbox.');
            } else {
                set_flash('danger', 'Mailbox is not configured in config/mail_config.php.');
            }
        } catch (\Throwable $e) {
            set_flash('danger', 'Could not delete email from server: ' . $e->getMessage());
        }
        header('Location: messages.php?tab=mailbox');
        exit;
    }

    // Database Inquiries Actions
    if ($pdo instanceof PDO) {
        if ($action === 'toggle_read' && $messageId > 0) {
            $stmt = $pdo->prepare("UPDATE contact_messages SET is_read = NOT is_read WHERE id = ?");
            $stmt->execute([$messageId]);
            set_flash('success', 'Message status updated.');
        } elseif ($action === 'delete' && $messageId > 0) {
            $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
            $stmt->execute([$messageId]);
            set_flash('danger', 'Website inquiry deleted.');
        }
    }

    header('Location: messages.php?tab=inquiries');
    exit;
}

// Fetch Website Inquiries (safe if $pdo is null)
$filter      = $_GET['filter'] ?? 'all';
$messages    = [];
$countUnread = 0;
$countAll    = 0;

if ($pdo instanceof PDO) {
    try {
        $sql = "SELECT * FROM contact_messages";
        if ($filter === 'unread') {
            $sql .= " WHERE is_read = 0";
        } elseif ($filter === 'read') {
            $sql .= " WHERE is_read = 1";
        }
        $sql .= " ORDER BY created_at DESC";
        $messages = $pdo->query($sql)->fetchAll();

        $countUnread = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0")->fetchColumn();
        $countAll    = (int)$pdo->query("SELECT COUNT(*) FROM contact_messages")->fetchColumn();
    } catch (\Throwable $e) {
        // Graceful fallback
    }
}

// Fetch Company Mailbox (IMAP) when on mailbox tab
$imapEmails     = [];
$imapViewMsg    = null;
$imapError      = '';
$imapConfigured = denvonbay_imap_configured();

if ($activeTab === 'mailbox' && $imapConfigured) {
    try {
        $imap = denvonbay_imap_connect();
        if ($imap) {
            if ($viewUid > 0) {
                $imapViewMsg = $imap->readMessage($viewUid);
            } else {
                $imapEmails = $imap->listInbox(40);
            }
            $imap->close();
        }
    } catch (\Throwable $e) {
        $imapError = $e->getMessage();
    }
}

$adminTitle = 'Messages';
require_once __DIR__ . '/admin-header.php';
?>

<div class="admin-page-header flex-wrap gap-3">
    <div>
        <h2 class="admin-page-title">Messages &amp; Company Mailbox</h2>
        <p class="admin-page-desc">Manage website inquiries and live emails from <strong>hello@denonbay.com</strong>.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="messages.php?tab=inquiries" class="admin-btn <?= $activeTab === 'inquiries' ? 'admin-btn-primary' : 'admin-btn-secondary' ?>">
            <i class="bi bi-chat-square-text"></i>
            <span>Website Inquiries (<?= $countAll ?>)</span>
        </a>
        <a href="messages.php?tab=mailbox" class="admin-btn <?= $activeTab === 'mailbox' ? 'admin-btn-primary' : 'admin-btn-secondary' ?>">
            <i class="bi bi-envelope-at"></i>
            <span>Company Mailbox</span>
        </a>
    </div>
</div>

<?php if ($activeTab === 'mailbox'): ?>

    <?php if (!$imapConfigured): ?>
        <div class="admin-card">
            <div class="admin-empty-state">
                <div class="admin-empty-icon"><i class="bi bi-envelope-gear"></i></div>
                <div class="admin-empty-title">Connect Company Mailbox (hello@denonbay.com)</div>
                <div class="admin-empty-desc" style="max-width: 560px; margin: 8px auto 0;">
                    To view all incoming emails and delete emails directly from <strong>hello@denonbay.com</strong> inside the Admin Portal,
                    copy <code>config/mail_config.sample.php</code> to <code>config/mail_config.php</code> and enter your cPanel email password.
                </div>
            </div>
        </div>
    <?php elseif (!empty($imapError)): ?>
        <div class="admin-alert admin-alert-danger">
            <div><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>Mailbox Connection Error:</strong> <?= e($imapError) ?></div>
        </div>
    <?php elseif ($imapViewMsg): ?>
        <div class="mb-3 d-flex justify-content-between align-items-center">
            <a href="messages.php?tab=mailbox" class="admin-btn admin-btn-secondary admin-btn-sm">
                <i class="bi bi-arrow-left"></i> Back to Mailbox
            </a>
            <form method="POST" action="messages.php?tab=mailbox" class="d-inline form-confirm-delete" data-confirm-msg="Permanently delete this email from hello@denonbay.com?">
                <?= csrf_field() ?>
                <input type="hidden" name="uid" value="<?= (int)$imapViewMsg['uid'] ?>">
                <input type="hidden" name="action" value="delete_imap">
                <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm">
                    <i class="bi bi-trash"></i> Delete from Email Server
                </button>
            </form>
        </div>

        <div class="admin-card">
            <h3 class="h5 fw-bold text-dark mb-1"><?= e($imapViewMsg['subject']) ?></h3>
            <div class="text-muted small mb-3 pb-3 border-bottom">
                <strong>From:</strong> <?= e($imapViewMsg['from']) ?>
                <?php if (!empty($imapViewMsg['date'])): ?>
                    &bull; <strong>Date:</strong> <?= e($imapViewMsg['date']) ?>
                <?php endif; ?>
            </div>
            <?php if (!empty($imapViewMsg['is_html'])): ?>
                <iframe sandbox="" srcdoc="<?= e($imapViewMsg['body']) ?>" style="width: 100%; min-height: 540px; border: 1px solid var(--admin-border); border-radius: 12px; background: #ffffff;" title="Email Content"></iframe>
            <?php else: ?>
                <div class="p-3 bg-light rounded-3" style="white-space: pre-wrap; line-height: 1.7; font-size: 0.95rem;">
                    <?= e($imapViewMsg['body']) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="admin-card">
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Status</th>
                            <th>Date</th>
                            <th>From</th>
                            <th>Subject</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($imapEmails)): ?>
                            <tr>
                                <td colspan="5">
                                    <div class="admin-empty-state">
                                        <div class="admin-empty-icon"><i class="bi bi-inbox"></i></div>
                                        <div class="admin-empty-title">Mailbox is empty</div>
                                        <div class="admin-empty-desc">No emails found in hello@denonbay.com INBOX.</div>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($imapEmails as $mail): ?>
                                <tr style="<?= !$mail['is_seen'] ? 'font-weight: 600;' : '' ?>">
                                    <td>
                                        <span class="badge-status <?= $mail['is_seen'] ? 'badge-inactive' : 'badge-pending' ?>">
                                            <?= $mail['is_seen'] ? 'Read' : 'New' ?>
                                        </span>
                                    </td>
                                    <td style="white-space: nowrap;"><?= e($mail['date']) ?></td>
                                    <td><?= e($mail['from']) ?></td>
                                    <td><?= e($mail['subject']) ?></td>
                                    <td>
                                        <div class="admin-actions-cell">
                                            <a href="messages.php?tab=mailbox&uid=<?= (int)$mail['uid'] ?>" class="admin-btn admin-btn-secondary admin-btn-sm">
                                                <i class="bi bi-eye"></i> View
                                            </a>
                                            <form method="POST" action="messages.php?tab=mailbox" class="d-inline form-confirm-delete" data-confirm-msg="Permanently delete this email from hello@denonbay.com?">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="uid" value="<?= (int)$mail['uid'] ?>">
                                                <input type="hidden" name="action" value="delete_imap">
                                                <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm" title="Delete from email server">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

<?php else: ?>

    <!-- Filter Pills -->
    <div class="admin-filter-bar">
        <div class="admin-filter-pills">
            <a href="messages.php?tab=inquiries" class="admin-filter-pill <?= ($filter === 'all') ? 'active' : '' ?>">
                All Messages (<?= $countAll ?>)
            </a>
            <a href="messages.php?tab=inquiries&filter=unread" class="admin-filter-pill <?= ($filter === 'unread') ? 'active' : '' ?>">
                Unread (<?= $countUnread ?>)
            </a>
            <a href="messages.php?tab=inquiries&filter=read" class="admin-filter-pill <?= ($filter === 'read') ? 'active' : '' ?>">
                Read (<?= $countAll - $countUnread ?>)
            </a>
        </div>
    </div>

    <div class="admin-card">
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Sender Name</th>
                        <th>Email Address</th>
                        <th>Subject</th>
                        <th>Preview</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($messages)): ?>
                        <tr>
                            <td colspan="7">
                                <div class="admin-empty-state">
                                    <div class="admin-empty-icon"><i class="bi bi-inbox"></i></div>
                                    <div class="admin-empty-title">No messages in this folder</div>
                                    <div class="admin-empty-desc">New guest inquiries from the contact page will show up here.</div>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($messages as $m): ?>
                            <tr style="<?= !$m['is_read'] ? 'font-weight: 500;' : '' ?>">
                                <td>
                                    <form method="POST" action="messages.php?tab=inquiries" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                        <input type="hidden" name="action" value="toggle_read">
                                        <button type="submit" class="badge-status border-0 <?= $m['is_read'] ? 'badge-inactive' : 'badge-pending' ?>" style="cursor: pointer;" title="Toggle read/unread">
                                            <?= $m['is_read'] ? 'Read' : 'New' ?>
                                        </button>
                                    </form>
                                </td>
                                <td style="white-space: nowrap;"><?= format_date($m['created_at']) ?></td>
                                <td class="fw-bold text-dark"><?= e($m['name']) ?></td>
                                <td>
                                    <a href="mailto:<?= e($m['email']) ?>" class="text-decoration-none text-primary">
                                        <?= e($m['email']) ?>
                                    </a>
                                </td>
                                <td><?= e($m['subject'] ?: '(No Subject)') ?></td>
                                <td style="max-width: 260px;" class="text-truncate">
                                    <?= e($m['message']) ?>
                                </td>
                                <td>
                                    <div class="admin-actions-cell">
                                        <a href="message-view.php?id=<?= (int)$m['id'] ?>" class="admin-btn admin-btn-secondary admin-btn-sm" title="Read full message">
                                            <i class="bi bi-eye"></i> View
                                        </a>

                                        <a href="mailto:<?= e($m['email']) ?>?subject=Re:%20<?= urlencode($m['subject'] ?: 'Your inquiry to Denvonbay') ?>" class="admin-btn admin-btn-primary admin-btn-sm" title="Reply via email">
                                            <i class="bi bi-reply"></i>
                                        </a>

                                        <form method="POST" action="messages.php?tab=inquiries" class="d-inline form-confirm-delete" data-confirm-msg="Permanently delete this message?">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm" title="Delete message">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/admin-footer.php'; ?>
