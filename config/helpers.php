<?php
function db(): PDO { return DB::conn(); }
function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path = ''): string {
    static $base = null;
    if ($base === null) $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
    return ($base ?: '') . '/' . ltrim($path, '/');
}
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) {
        http_response_code(419);
        exit('Invalid or missing CSRF token.');
    }
}
function table_exists(string $table): bool {
    static $cache = [];
    if (array_key_exists($table, $cache)) return $cache[$table];
    $st = db()->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
    $st->execute([$table]);
    return $cache[$table] = (bool)$st->fetchColumn();
}
function column_exists(string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) return $cache[$key];
    $st = db()->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $st->execute([$table, $column]);
    return $cache[$key] = (bool)$st->fetchColumn();
}
function add_column_if_missing(string $table, string $column, string $definition): void {
    if (!column_exists($table, $column)) db()->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
}
function ensure_verse_schema(): void {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        add_column_if_missing('users', 'password_reset_token', 'VARCHAR(64) NULL');
        add_column_if_missing('users', 'password_reset_expires_at', 'DATETIME NULL');
        add_column_if_missing('users', 'email_promotions_opt_out', 'TINYINT(1) NOT NULL DEFAULT 0');
        add_column_if_missing('users', 'unsubscribe_token', 'VARCHAR(64) NULL');
        add_column_if_missing('users', 'last_seen_at', 'DATETIME NULL');
        add_column_if_missing('users', 'accepted_terms_at', 'DATETIME NULL');
        add_column_if_missing('poems', 'text_alignment', "ENUM('left','center','right','justify') NOT NULL DEFAULT 'left'");
        add_column_if_missing('poems', 'originality_status', "ENUM('clear','needs_confirmation','pending_review','approved','rejected') NOT NULL DEFAULT 'clear'");
        add_column_if_missing('poems', 'originality_score', 'TINYINT UNSIGNED NOT NULL DEFAULT 0');
        add_column_if_missing('poems', 'originality_notes', 'TEXT NULL');
        if (table_exists('reports')) {
            try { db()->exec("ALTER TABLE reports MODIFY status VARCHAR(30) NOT NULL DEFAULT 'pending'"); } catch (Throwable $e) {}
            add_column_if_missing('reports', 'comment_id', 'INT UNSIGNED NULL');
            add_column_if_missing('reports', 'reported_user_id', 'INT UNSIGNED NULL');
            add_column_if_missing('reports', 'report_type', "VARCHAR(30) NOT NULL DEFAULT 'poem'");
            add_column_if_missing('reports', 'comment_snapshot', 'TEXT NULL');
            try { db()->exec("UPDATE reports SET status='pending' WHERE status='open'"); } catch (Throwable $e) {}
        }
        db()->exec("CREATE TABLE IF NOT EXISTS audit_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            actor_id INT UNSIGNED NULL,
            action VARCHAR(80) NOT NULL,
            entity_type VARCHAR(60) NOT NULL,
            entity_id INT UNSIGNED NULL,
            entity_snapshot LONGTEXT NULL,
            reason VARCHAR(255) NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_audit_date (created_at),
            INDEX idx_audit_entity (entity_type, entity_id),
            INDEX idx_audit_actor (actor_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS user_activity (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id INT UNSIGNED NOT NULL,
            activity_type VARCHAR(60) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_activity_date (created_at),
            INDEX idx_activity_user_date (user_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS ebooks (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(160) NOT NULL,
            description TEXT NULL,
            cover_image_url VARCHAR(500) DEFAULT '',
            preview_text TEXT NULL,
            price VARCHAR(40) NOT NULL DEFAULT '',
            payment_instructions TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS ebook_orders (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            ebook_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            transaction_id VARCHAR(120) NOT NULL,
            screenshot_path VARCHAR(255) DEFAULT '',
            status VARCHAR(30) NOT NULL DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_order_status (status, created_at),
            INDEX idx_order_user (user_id),
            INDEX idx_order_ebook (ebook_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS promotion_emails (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            creator_id INT UNSIGNED NOT NULL,
            subject VARCHAR(180) NOT NULL,
            body TEXT NOT NULL,
            ebook_id INT UNSIGNED NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_promo_creator (creator_id, created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS email_queue (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            promotion_id INT UNSIGNED NULL,
            user_id INT UNSIGNED NULL,
            recipient_email VARCHAR(160) NOT NULL,
            subject VARCHAR(180) NOT NULL,
            body_html MEDIUMTEXT NOT NULL,
            body_text MEDIUMTEXT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'queued',
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            last_error TEXT NULL,
            scheduled_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            sent_at DATETIME NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_queue_status (status, scheduled_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        db()->exec("CREATE TABLE IF NOT EXISTS email_logs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            queue_id INT UNSIGNED NULL,
            promotion_id INT UNSIGNED NULL,
            user_id INT UNSIGNED NULL,
            recipient_email VARCHAR(160) NOT NULL,
            subject VARCHAR(180) NOT NULL,
            status VARCHAR(30) NOT NULL,
            error TEXT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_email_logs_date (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    } catch (Throwable $e) {
        error_log('[Verse schema] ' . $e->getMessage());
    }
}
function refresh_current_user_session(): void {
    if (empty($_SESSION['user']['id'])) return;
    $st = db()->prepare('SELECT id,username,email,role,avatar_url,accepted_terms_at,email_verified_at,email_promotions_opt_out FROM users WHERE id=?');
    $st->execute([$_SESSION['user']['id']]);
    $u = $st->fetch();
    if (!$u) { unset($_SESSION['user']); return; }
    $_SESSION['user']['username'] = $u['username'];
    $_SESSION['user']['email'] = $u['email'];
    $_SESSION['user']['role'] = $u['role'];
    $_SESSION['user']['avatar_url'] = $u['avatar_url'] ?? '';
    $_SESSION['user']['accepted_terms'] = !empty($u['accepted_terms_at']);
    $_SESSION['user']['email_verified'] = !empty($u['email_verified_at']);
    $_SESSION['user']['email_promotions_opt_out'] = !empty($u['email_promotions_opt_out']);
}
function current_user(): ?array {
    if (empty($_SESSION['user'])) return null;
    if (!array_key_exists('email_verified', $_SESSION['user'])) refresh_current_user_session();
    return $_SESSION['user'] ?? null;
}
function require_login(): void {
    if (!current_user()) redirect('login');
    require_verified_account();
}
function require_verified_account(): void {
    $u = current_user();
    if (!$u || !empty($u['email_verified'])) return;
    $path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $base = trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    if ($base && str_starts_with($path, $base)) $path = trim(substr($path, strlen($base)), '/');
    if (in_array($path, ['verify-required', 'verify-email', 'logout'], true)) return;
    if (str_starts_with($path, 'api/verify/')) return;
    if (str_starts_with($path, 'api/')) json_out(['success'=>false,'message'=>'Please verify your email before using Verse.']);
    redirect('verify-required');
}
function is_creator(): bool { return (current_user()['role'] ?? '') === 'creator'; }

function excerpt(string $body, int $lines = 4): string {
    $parts = preg_split('/\R/', trim($body));
    return implode("\n", array_slice($parts, 0, $lines));
}
function ago(string $date): string {
    $d = time() - strtotime($date);
    if ($d < 60)    return 'just now';
    if ($d < 3600)  return max(1, floor($d/60)) . 'm ago';
    if ($d < 86400) return floor($d/3600) . 'h ago';
    if ($d < 604800) return floor($d/86400) . 'd ago';
    return date('M j, Y', strtotime($date));
}
function archive_countdown(string $unlocks_at): string {
    $diff = strtotime($unlocks_at) - time();
    if ($diff <= 0) return 'Unlocked';
    if ($diff < 3600)  return 'Unlocks in ' . max(1, ceil($diff/60)) . ' minute' . (ceil($diff/60) != 1 ? 's' : '');
    if ($diff < 86400) return 'Unlocks in ' . ceil($diff/3600)  . ' hour'   . (ceil($diff/3600) != 1  ? 's' : '');
    $d = ceil($diff/86400);
    return 'Unlocks in ' . $d . ' day' . ($d != 1 ? 's' : '');
}
function comment_cooldown_remaining(int $uid): string {
    $bucket = '_rl_comment_' . $uid;
    if (!isset($_SESSION[$bucket])) return '0 seconds';
    $now = time();
    $old = array_filter($_SESSION[$bucket], fn($t) => $now - $t < 3600);
    if (count($old) < 15) return '0 seconds';
    $secs = max(0, (min($old) + 3600) - $now);
    if ($secs < 60) return $secs . ' second' . ($secs != 1 ? 's' : '');
    $mins = ceil($secs / 60);
    return $mins . ' minute' . ($mins != 1 ? 's' : '');
}
function mood_color(string $mood): string {
    static $m = [
        'love'=>'#E07D9A','longing'=>'#9B59B6','grief'=>'#7B9E9E',
        'joy'=>'#E8A838','rage'=>'#C0392B','peace'=>'#74C69D',
        'wonder'=>'#2980B9','silence'=>'#AAAAAA','fear'=>'#555550',
    ];
    return $m[strtolower($mood)] ?? '#77756f';
}
function mood_image(string $mood, ?string $custom_color = null): string {
    if ($custom_color) return "linear-gradient(135deg,{$custom_color}44,{$custom_color}99)";
    static $m = [
        'love'   =>'linear-gradient(135deg,#f3d8df,#c9b0a4)',
        'longing'=>'linear-gradient(135deg,#d8d1df,#8f7a9a)',
        'grief'  =>'linear-gradient(135deg,#d8e0df,#6e8585)',
        'joy'    =>'linear-gradient(135deg,#f4dfb0,#c9963a)',
        'rage'   =>'linear-gradient(135deg,#5d2d2a,#211010)',
        'peace'  =>'linear-gradient(135deg,#d7efe2,#7fac92)',
        'wonder' =>'linear-gradient(135deg,#dbe8ef,#819eb2)',
        'silence'=>'linear-gradient(135deg,#e8e3da,#aaaaaa)',
        'fear'   =>'linear-gradient(135deg,#333333,#111111)',
    ];
    return $m[strtolower($mood)] ?? 'linear-gradient(135deg,#eeece8,#c4bfb7)';
}
function render(string $view, array $data = []): void {
    extract($data);
    $sidebar_moods = ['love','longing','grief','joy','rage','peace','wonder','silence','fear'];
    include __DIR__ . '/../views/layout.php';
}
function json_out(array $data): never {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}
function notif(int $to, int $from, string $type, ?int $poem_id, string $msg): void {
    if ($to === $from) return;
    db()->prepare('INSERT INTO notifications(user_id,actor_id,type,poem_id,message) VALUES(?,?,?,?,?)')
        ->execute([$to, $from, $type, $poem_id, $msg]);
}
function record_activity(string $type, ?int $user_id = null): void {
    $uid = $user_id ?: (current_user()['id'] ?? null);
    if (!$uid) return;
    try {
        db()->prepare('INSERT INTO user_activity(user_id,activity_type) VALUES(?,?)')->execute([$uid, $type]);
        db()->prepare('UPDATE users SET last_seen_at=NOW() WHERE id=?')->execute([$uid]);
    } catch (Throwable $e) {
        error_log('[Verse activity] ' . $e->getMessage());
    }
}
function audit_log(?int $actor_id, string $action, string $entity_type, ?int $entity_id, $snapshot = null, string $reason = ''): void {
    try {
        $json = $snapshot === null ? null : json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        db()->prepare('INSERT INTO audit_logs(actor_id,action,entity_type,entity_id,entity_snapshot,reason) VALUES(?,?,?,?,?,?)')
            ->execute([$actor_id, $action, $entity_type, $entity_id, $json, $reason ?: null]);
    } catch (Throwable $e) {
        error_log('[Verse audit] ' . $e->getMessage());
    }
}
function public_originality_clause(): string {
    return ' AND p.originality_status NOT IN ("pending_review","rejected")';
}
function get_poems(string $where = 'p.status="published" AND p.originality_status NOT IN ("pending_review","rejected")', array $params = [], string $sort = 'p.created_at DESC', int $limit = 60, int $offset = 0): array {
    $sql = "SELECT p.*,u.username,u.avatar_url FROM poems p JOIN users u ON u.id=p.user_id WHERE $where ORDER BY $sort LIMIT $limit OFFSET $offset";
    $st  = db()->prepare($sql); $st->execute($params);
    return $st->fetchAll();
}
function get_poems_count(string $where, array $params = []): int {
    $st = db()->prepare("SELECT COUNT(*) FROM poems p JOIN users u ON u.id=p.user_id WHERE $where");
    $st->execute($params); return (int)$st->fetchColumn();
}
function is_bookmarked(int $poem_id): bool {
    $u = current_user(); if (!$u) return false;
    $st = db()->prepare('SELECT 1 FROM bookmarks WHERE poem_id=? AND user_id=?');
    $st->execute([$poem_id, $u['id']]); return (bool)$st->fetchColumn();
}
function is_liked(int $poem_id): bool {
    $u = current_user(); if (!$u) return false;
    $st = db()->prepare('SELECT 1 FROM likes WHERE poem_id=? AND user_id=?');
    $st->execute([$poem_id, $u['id']]); return (bool)$st->fetchColumn();
}
function is_following(int $target_id): bool {
    $u = current_user(); if (!$u) return false;
    $st = db()->prepare('SELECT 1 FROM follows WHERE follower_id=? AND following_id=?');
    $st->execute([$u['id'], $target_id]); return (bool)$st->fetchColumn();
}
function follower_counts(int $target_id, int $viewer_id): array {
    $a = db()->prepare('SELECT followers FROM users WHERE id=?');
    $a->execute([$target_id]);
    $b = db()->prepare('SELECT following FROM users WHERE id=?');
    $b->execute([$viewer_id]);
    return ['follower_count'=>(int)$a->fetchColumn(), 'following_count'=>(int)$b->fetchColumn()];
}
function unread_notifications(): int {
    $u = current_user(); if (!$u) return 0;
    $st = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
    $st->execute([$u['id']]); return (int)$st->fetchColumn();
}
function unread_messages(): int {
    $u = current_user(); if (!$u) return 0;
    $st = db()->prepare('SELECT COUNT(*) FROM messages WHERE receiver_id=? AND is_read=0');
    $st->execute([$u['id']]); return (int)$st->fetchColumn();
}
function rate_limit(string $key, int $max, int $window_secs = 3600): bool {
    $bucket = '_rl_' . $key; $now = time();
    if (!isset($_SESSION[$bucket])) $_SESSION[$bucket] = [];
    $_SESSION[$bucket] = array_filter($_SESSION[$bucket], fn($t) => $now - $t < $window_secs);
    if (count($_SESSION[$bucket]) >= $max) return false;
    $_SESSION[$bucket][] = $now; return true;
}
function validate_image_url(string $url): string {
    $url = trim($url); if ($url === '') return '';
    if (!preg_match('#^https?://#i', $url)) return '';
    if (!filter_var($url, FILTER_VALIDATE_URL)) return '';
    if (preg_match('#google\.com/url|goo\.gl|google\.com/search|google\.com/imgres#i', $url)) return '__google_redirect__';
    return $url;
}
function validate_user_email(string $email, ?string &$error = null): bool {
    $email = strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email address.';
        return false;
    }
    $domain = substr($email, strrpos($email, '@') + 1);
    $isLocal = in_array(strtolower($_ENV['APP_ENV'] ?? 'production'), ['local', 'development'], true);
    if ($isLocal && preg_match('/\.(local|test|example)$/i', $domain)) return true;
    $requireGmail = trim($_ENV['REQUIRE_GMAIL_ONLY'] ?? '');
    if ($requireGmail === 'gmail' && !preg_match('/^g(oogle)?mail\.com$/i', $domain)) {
        $error = 'Only Gmail addresses are accepted. Please use a @gmail.com address.';
        return false;
    }
    if (function_exists('checkdnsrr') && !checkdnsrr($domain, 'MX') && !checkdnsrr($domain, 'A')) {
        $error = 'That email domain does not appear to accept mail.';
        return false;
    }
    return true;
}
function app_base_url(): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return rtrim(($https ? 'https' : 'http') . '://' . $host . url(''), '/');
}
function smtp_configured(): bool {
    return trim($_ENV['SMTP_HOST'] ?? '') !== '' && trim($_ENV['SMTP_FROM'] ?? '') !== '';
}
function smtp_send_email(string $to, string $subject, string $html, string $text = ''): bool {
    if (!smtp_configured()) {
        @mkdir(__DIR__ . '/../storage/logs', 0755, true);
        file_put_contents(__DIR__ . '/../storage/logs/mail.log', '[' . date('c') . "] SMTP not configured: $to | $subject\n", FILE_APPEND);
        return false;
    }
    $host = trim($_ENV['SMTP_HOST']);
    $port = (int)($_ENV['SMTP_PORT'] ?? 587);
    $user = trim($_ENV['SMTP_USER'] ?? '');
    $pass = (string)($_ENV['SMTP_PASS'] ?? '');
    $from = trim($_ENV['SMTP_FROM'] ?? 'noreply@localhost');
    $name = trim($_ENV['SMTP_FROM_NAME'] ?? 'Verse');
    $secure = strtolower(trim($_ENV['SMTP_SECURE'] ?? ($port === 465 ? 'ssl' : 'tls')));
    $fp = @stream_socket_client(($secure === 'ssl' ? 'ssl://' : '') . $host . ':' . $port, $errno, $errstr, 20, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        error_log('[Verse mail] SMTP connect failed: ' . $errstr);
        return false;
    }
    stream_set_timeout($fp, 20);
    $read = function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (preg_match('/^\d{3}\s/', $line)) break;
        }
        return $data;
    };
    $cmd = function (string $line, array $ok = [250]) use ($fp, $read): bool {
        fwrite($fp, $line . "\r\n");
        $resp = $read();
        return in_array((int)substr($resp, 0, 3), $ok, true);
    };
    $read();
    $server = $_SERVER['SERVER_NAME'] ?? 'localhost';
    if (!$cmd("EHLO $server")) { fclose($fp); return false; }
    if ($secure === 'tls') {
        if (!$cmd('STARTTLS', [220]) || !stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) { fclose($fp); return false; }
        if (!$cmd("EHLO $server")) { fclose($fp); return false; }
    }
    if ($user !== '') {
        if (!$cmd('AUTH LOGIN', [334]) || !$cmd(base64_encode($user), [334]) || !$cmd(base64_encode($pass), [235])) { fclose($fp); return false; }
    }
    if (!$cmd('MAIL FROM:<' . $from . '>') || !$cmd('RCPT TO:<' . $to . '>') || !$cmd('DATA', [354])) { fclose($fp); return false; }
    $boundary = 'verse_' . bin2hex(random_bytes(12));
    $headers = [
        'From: ' . sprintf('"%s" <%s>', addslashes($name), $from),
        'To: <' . $to . '>',
        'Subject: ' . $subject,
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
    ];
    $body = implode("\r\n", $headers) . "\r\n\r\n";
    $body .= "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n" . ($text ?: strip_tags($html)) . "\r\n\r\n";
    $body .= "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n" . $html . "\r\n\r\n--$boundary--\r\n";
    fwrite($fp, preg_replace('/^\./m', '..', $body) . "\r\n.\r\n");
    $sent = str_starts_with($read(), '250');
    $cmd('QUIT', [221, 250]);
    fclose($fp);
    return $sent;
}
function send_email(string $to, string $subject, string $html, string $text = ''): bool {
    return smtp_send_email($to, $subject, $html, $text);
}
function send_verification_email(array $user, string $token): bool {
    $link = app_base_url() . '/verify-email?token=' . urlencode($token);
    $html = '<p>Welcome to Verse.</p><p>Verify your email to finish activating your account:</p><p><a href="' . e($link) . '">' . e($link) . '</a></p>';
    $ok = send_email($user['email'], 'Verify your Verse email', $html, "Verify your Verse email:\n$link");
    if (!$ok && in_array($_ENV['APP_ENV'] ?? 'production', ['local', 'development'], true)) {
        @mkdir(__DIR__ . '/../storage/logs', 0755, true);
        file_put_contents(__DIR__ . '/../storage/logs/mail.log', '[' . date('c') . "] Verify link for {$user['email']}: $link\n", FILE_APPEND);
    }
    return $ok;
}
function send_password_reset_email(array $user, string $token): bool {
    $link = app_base_url() . '/reset-password?token=' . urlencode($token);
    $html = '<p>We received a password reset request for your Verse account.</p><p>This link expires in one hour:</p><p><a href="' . e($link) . '">' . e($link) . '</a></p><p>If you did not request this, ignore this email.</p>';
    $ok = send_email($user['email'], 'Reset your Verse password', $html, "Reset your Verse password. This link expires in one hour:\n$link");
    if (!$ok && in_array($_ENV['APP_ENV'] ?? 'production', ['local', 'development'], true)) {
        @mkdir(__DIR__ . '/../storage/logs', 0755, true);
        file_put_contents(__DIR__ . '/../storage/logs/mail.log', '[' . date('c') . "] Reset link for {$user['email']}: $link\n", FILE_APPEND);
    }
    return $ok;
}
function ensure_unsubscribe_token(int $user_id): string {
    $st = db()->prepare('SELECT unsubscribe_token FROM users WHERE id=?');
    $st->execute([$user_id]);
    $token = (string)$st->fetchColumn();
    if ($token === '') {
        $token = bin2hex(random_bytes(24));
        db()->prepare('UPDATE users SET unsubscribe_token=? WHERE id=?')->execute([$token, $user_id]);
    }
    return $token;
}
function queue_promotional_email(int $promotion_id, array $user, string $subject, string $body, ?array $ebook = null): void {
    $token = ensure_unsubscribe_token((int)$user['id']);
    $link = app_base_url() . '/unsubscribe?token=' . urlencode($token);
    $ebookLink = $ebook ? '<p><a href="' . e(app_base_url() . '/ebooks') . '">View ebook: ' . e($ebook['title']) . '</a></p>' : '';
    $html = '<div style="font-family:Georgia,serif;line-height:1.7;color:#1f211c">' . nl2br(e($body)) . $ebookLink . '<p style="font-size:12px;color:#77756f">You are receiving this because you joined Verse and accepted the Terms. <a href="' . e($link) . '">Unsubscribe</a>.</p></div>';
    $text = $body . ($ebook ? "\n\nEbook: " . app_base_url() . '/ebooks' : '') . "\n\nUnsubscribe: $link";
    db()->prepare('INSERT INTO email_queue(promotion_id,user_id,recipient_email,subject,body_html,body_text) VALUES(?,?,?,?,?,?)')
        ->execute([$promotion_id, $user['id'], $user['email'], $subject, $html, $text]);
}
function process_email_queue(int $limit = 20): array {
    $limit = max(1, min(50, $limit));
    $st = db()->query("SELECT * FROM email_queue WHERE status='queued' AND scheduled_at<=NOW() ORDER BY id ASC LIMIT $limit");
    $rows = $st->fetchAll();
    $sent = 0; $failed = 0;
    foreach ($rows as $row) {
        $ok = send_email($row['recipient_email'], $row['subject'], $row['body_html'], $row['body_text'] ?? '');
        if ($ok) {
            db()->prepare("UPDATE email_queue SET status='sent',sent_at=NOW(),attempts=attempts+1,last_error=NULL WHERE id=?")->execute([$row['id']]);
            $sent++;
        } else {
            db()->prepare("UPDATE email_queue SET status=IF(attempts>=2,'failed','queued'),attempts=attempts+1,last_error=? WHERE id=?")
                ->execute(['SMTP send failed or SMTP is not configured.', $row['id']]);
            $failed++;
        }
        db()->prepare('INSERT INTO email_logs(queue_id,promotion_id,user_id,recipient_email,subject,status,error) VALUES(?,?,?,?,?,?,?)')
            ->execute([$row['id'], $row['promotion_id'], $row['user_id'], $row['recipient_email'], $row['subject'], $ok ? 'sent' : 'failed', $ok ? null : 'SMTP send failed or SMTP is not configured.']);
    }
    return ['sent'=>$sent, 'failed'=>$failed, 'processed'=>count($rows)];
}
function detect_audio_type(string $url): string {
    if ($url === '') return 'none';
    if (preg_match('/\.(mp3|wav|ogg|m4a|aac|flac)(\?|$)/i', $url)) return 'file';
    if (str_contains($url, 'soundcloud.com')) return 'soundcloud';
    if (str_contains($url, 'youtube.com') || str_contains($url, 'youtu.be')) return 'youtube';
    return 'none';
}
function audio_type_label(string $type): string {
    return match($type) { 'file'=>'Audio file','soundcloud'=>'SoundCloud','youtube'=>'YouTube',default=>'None' };
}
function captcha_provider(): string {
    return trim($_ENV['CAPTCHA_PROVIDER'] ?? 'none');
}
function captcha_site_key(): string {
    return trim($_ENV['TURNSTILE_SITE_KEY'] ?? '');
}
function captcha_enabled(): bool {
    return captcha_provider() !== 'none' && captcha_site_key() !== '';
}
function captcha_html(): string {
    $p = captcha_provider();
    if ($p === 'turnstile') {
        $key = captcha_site_key();
        return '<div class="cf-turnstile" data-sitekey="' . e($key) . '" style="margin-bottom:18px"></div><script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>';
    }
    return '';
}
function verify_captcha(): bool {
    $p = captcha_provider();
    if ($p === 'none' || captcha_site_key() === '') return true;
    $token = $_POST['cf-turnstile-response'] ?? '';
    if ($token === '') return false;
    if ($p === 'turnstile') {
        $secret = trim($_ENV['TURNSTILE_SECRET_KEY'] ?? '');
        if (function_exists('curl_init')) {
            $ch = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
            curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token]), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10]);
            $resp = json_decode(curl_exec($ch), true);
            curl_close($ch);
            return !empty($resp['success']);
        }
        $ctx = stream_context_create(['http' => ['method' => 'POST', 'header' => 'Content-Type: application/x-www-form-urlencoded', 'content' => http_build_query(['secret' => $secret, 'response' => $token]), 'timeout' => 10]]);
        $resp = json_decode(file_get_contents('https://challenges.cloudflare.com/turnstile/v0/siteverify', false, $ctx), true);
        return !empty($resp['success']);
    }
    return true;
}
function flash_set(string $key, string $value): void {
    $_SESSION['_flash'][$key] = $value;
}
function flash_get(string $key): string {
    $v = $_SESSION['_flash'][$key] ?? '';
    unset($_SESSION['_flash'][$key]);
    return $v;
}
function flash_has(string $key): bool {
    return !empty($_SESSION['_flash'][$key]);
}
function notify_followers_new_poem(int $author_id, int $poem_id, string $title): void {
    $u = db()->prepare('SELECT username FROM users WHERE id=?');
    $u->execute([$author_id]);
    $author = $u->fetchColumn() ?: 'A writer';
    $st = db()->prepare('SELECT follower_id FROM follows WHERE following_id=?');
    $st->execute([$author_id]);
    foreach ($st->fetchAll() as $row) {
        notif((int)$row['follower_id'], $author_id, 'followed_writer_poem', $poem_id, $author . ' published a new poem: "' . $title . '"');
    }
}
function normalized_poem_text(string $body): string {
    $body = strtolower($body);
    $body = preg_replace('/[^a-z0-9\s]/', ' ', $body);
    return trim(preg_replace('/\s+/', ' ', $body));
}
function originality_review(string $body, int $user_id, ?int $started_at = null): array {
    $score = 0;
    $notes = [];
    $norm = normalized_poem_text($body);
    $words = preg_split('/\s+/', $norm, -1, PREG_SPLIT_NO_EMPTY);
    $wordCount = count($words);
    $lines = preg_split('/\R/', trim($body), -1, PREG_SPLIT_NO_EMPTY);
    $elapsed = $started_at ? max(1, time() - $started_at) : null;
    if ($elapsed && $wordCount > 120 && $elapsed < 60) {
        $score += 24;
        $notes[] = 'Very long poem submitted with unusually low drafting time.';
    }
    if ($wordCount > 220 && $elapsed && $elapsed < 120) {
        $score += 20;
        $notes[] = 'Large polished text appeared faster than normal drafting patterns.';
    }
    $generic = ['in the depths of my soul','whispers in the wind','tapestry of dreams','echoes of the heart','dance of shadows','amidst the chaos','silent symphony','canvas of life','in the realm of','embrace the unknown','journey of self','fragments of time','ethereal glow','velvet darkness','crimson tide','golden hour','silver lining','breath of the wild','glimpse of eternity','murmurs of the heart','shadows of the past','symphony of silence','ocean of emotions','fabric of reality','whispers of the soul'];
    foreach ($generic as $phrase) {
        if (str_contains($norm, $phrase)) {
            $score += 7;
            $notes[] = 'Contains a highly generic phrase: ' . $phrase;
        }
    }
    $aiSignature = ['delve into','it is important to note','in the ever-evolving landscape','in today\'s fast-paced','unlock the secrets','transformative power','thought-provoking','meaningful connections','embrace the journey','navigating the complexities','let us embark','foster a sense','sense of wonder and curiosity','rich tapestry','testament to the','serve as a reminder','at its core','it is what it is'];
    foreach ($aiSignature as $phrase) {
        if (str_contains($norm, $phrase)) {
            $score += 10;
            $notes[] = 'Contains phrasing commonly associated with AI-generated text: ' . $phrase;
        }
    }
    if (count($lines) >= 8) {
        $lengths = array_map(fn($l) => strlen(trim($l)), $lines);
        $avg = array_sum($lengths) / max(1, count($lengths));
        $variance = 0;
        foreach ($lengths as $l) $variance += abs($l - $avg);
        if (($variance / max(1, count($lengths))) < 4) {
            $score += 14;
            $notes[] = 'Line structure is unusually uniform.';
        }
        $startsWithCapital = 0;
        foreach ($lines as $l) {
            if (preg_match('/^[A-Z]/', trim($l))) $startsWithCapital++;
        }
        $capRatio = $startsWithCapital / max(1, count($lines));
        if ($capRatio > 0.95 && count($lines) >= 12) {
            $score += 8;
            $notes[] = 'Nearly every line starts with a capital letter, which is atypical for poetry.';
        }
    }
    $allLower = strtolower($norm);
    $uniqueRatio = count(array_unique($words)) / max(1, $wordCount);
    if ($wordCount > 50 && $uniqueRatio > 0.85) {
        $score += 6;
        $notes[] = 'Unusually high vocabulary diversity for this text length.';
    }
    if ($wordCount > 30 && $uniqueRatio < 0.35) {
        $score += 8;
        $notes[] = 'Repetitive vocabulary — limited word variety.';
    }
    if (preg_match_all('/https?:\/\//i', $body) > 1 || preg_match('/(.)\1{10,}/', $body)) {
        $score += 25;
        $notes[] = 'Spam-like links or repeated characters detected.';
    }
    if ($wordCount > 20) {
        $st = db()->prepare('SELECT id,user_id,body FROM poems ORDER BY created_at DESC LIMIT 120');
        $st->execute();
        foreach ($st->fetchAll() as $p) {
            $other = normalized_poem_text($p['body']);
            if ($other === '') continue;
            similar_text(substr($norm, 0, 2500), substr($other, 0, 2500), $percent);
            if ($percent >= 88) {
                $score += ((int)$p['user_id'] === $user_id) ? 35 : 50;
                $notes[] = ((int)$p['user_id'] === $user_id) ? 'Highly similar to one of this user\'s earlier poems.' : 'Highly similar to an existing poem in Verse.';
                break;
            }
        }
    }
    $score = min(100, $score);
    $status = $score >= 70 ? 'pending_review' : ($score >= 38 ? 'needs_confirmation' : 'clear');
    if (!$notes) $notes[] = 'No unusual originality signals detected.';
    return ['score'=>$score, 'status'=>$status, 'notes'=>$notes];
}
function delete_comment_with_audit(int $comment_id, int $actor_id, string $reason = ''): ?array {
    $st = db()->prepare('SELECT c.*,u.username,p.title AS poem_title,p.user_id AS poem_owner FROM comments c JOIN users u ON u.id=c.user_id JOIN poems p ON p.id=c.poem_id WHERE c.id=?');
    $st->execute([$comment_id]);
    $cm = $st->fetch();
    if (!$cm) return null;
    audit_log($actor_id, 'delete', 'comment', $comment_id, $cm, $reason);
    db()->prepare('DELETE FROM comments WHERE id=?')->execute([$comment_id]);
    return $cm;
}
function delete_poem_with_audit(int $poem_id, int $actor_id, string $reason = ''): ?array {
    $st = db()->prepare('SELECT p.*,u.username FROM poems p JOIN users u ON u.id=p.user_id WHERE p.id=?');
    $st->execute([$poem_id]);
    $poem = $st->fetch();
    if (!$poem) return null;
    $comments = db()->prepare('SELECT * FROM comments WHERE poem_id=?');
    $comments->execute([$poem_id]);
    $collabs = db()->prepare('SELECT * FROM collaborations WHERE poem_id=?');
    $collabs->execute([$poem_id]);
    $snapshot = ['poem'=>$poem, 'comments'=>$comments->fetchAll(), 'collaborations'=>$collabs->fetchAll()];
    audit_log($actor_id, 'delete', 'poem', $poem_id, $snapshot, $reason);
    db()->prepare('DELETE FROM poems WHERE id=?')->execute([$poem_id]);
    return $poem;
}
function poem_thumb(array $p): string {
    return 'background:' . mood_image($p['mood'], $p['custom_mood_color'] ?? null);
}
function poem_thumb_img(array $p): string {
    $img = $p['custom_mood_image_url'] ?? '';
    return ($img && $img !== '__google_redirect__') ? e($img) : '';
}
function thumb_div(array $p, string $class = 'card-thumb', string $extra = ''): string {
    $gradient  = poem_thumb($p);
    $imgUrl    = poem_thumb_img($p);
    $bgSrc     = $imgUrl ? ' data-bg-src="' . $imgUrl . '"' : '';
    $classAttr = $class ? ' class="' . e($class) . '"' : '';
    $styleVal  = $extra ? $gradient . ';' . $extra : $gradient;
    $styleAttr = ' style="' . htmlspecialchars($styleVal, ENT_QUOTES) . '"';
    return "<div{$classAttr}{$styleAttr}{$bgSrc}></div>";
}

require_once __DIR__ . '/media.php';
