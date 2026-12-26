<?php
/**
 * Shared helpers for chat.php and telegram-webhook.php.
 *
 * Auth matches submission-thread.php: cookie kids_lms_thread (SHA-256 in
 * thread_sessions). Teacher actions require that cookie to belong to an
 * account whose thread_accounts.role is 'admin' (or 'teacher'); a
 * role=teacher parameter from the browser is ignored. This file is
 * not included by submission-thread.php, so that script stays unchanged.
 *
 * Database (outside the web root):
 *   /home1/zmuxibmy/.secrets/kids-lms.sqlite
 * Telegram (optional):
 *   /home1/zmuxibmy/.secrets/telegram.json
 *   {"bot_token","teacher_chat_id","webhook_secret"}
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    $kchatScript = $_SERVER['SCRIPT_FILENAME'] ?? '';
    if (is_string($kchatScript) && basename($kchatScript) === 'chat-lib.php') {
        http_response_code(404);
        header('Content-Type: application/json; charset=utf-8');
        echo '{"error":"not_found"}';
        exit;
    }
}

const KCHAT_COOKIE = 'kids_lms_thread';
const KCHAT_BODY_MAX = 2000;
const KCHAT_IMAGES_MAX = 4;
/** Max length of one image data URL (~1.5MB decoded), same unit as submission-thread.php. */
const KCHAT_IMAGE_MAX = 2097152;
/** Max combined length of all image data URLs in one message. */
const KCHAT_IMAGES_TOTAL_MAX = 8388608;
/** Max JSON POST body when images may be attached. */
const KCHAT_POST_MAX = 12582912;
const KCHAT_CONTEXT_MAX = 80;
const KCHAT_RATE_MAX = 10;
const KCHAT_ADMIN_USERNAME = 'teacher';
const KCHAT_ADMIN_DISPLAY_NAME = 'Giáo viên';
/** bcrypt hash of the admin password (never the plaintext). Same as submission-thread.php. */
const KCHAT_ADMIN_PASSWORD_HASH = '$2y$10$QSn3NJCTdScDij1Dc1IjJedCGyKhb8XnmYcSMKmm66PpW7/pAviL.';
const KCHAT_RATE_WINDOW = 60;
const KCHAT_LIST_MAX = 500;
const KCHAT_REPLY_HINT = 'Hãy bấm Trả lời (Reply) vào đúng tin nhắn của học viên.';

function kchat_fn_enabled(string $name): bool
{
    if (!function_exists($name)) {
        return false;
    }
    $disabled = ini_get('disable_functions');
    if (!is_string($disabled) || $disabled === '') {
        return true;
    }
    $list = array_map('trim', explode(',', strtolower($disabled)));
    return !in_array(strtolower($name), $list, true);
}

function kchat_db_path(): string
{
    if (PHP_SAPI === 'cli') {
        $override = getenv('KIDS_LMS_DB');
        if (is_string($override) && $override !== '') {
            return $override;
        }
    }
    return '/home1/zmuxibmy/.secrets/kids-lms.sqlite';
}

function kchat_telegram_path(): string
{
    if (PHP_SAPI === 'cli') {
        $override = getenv('KIDS_LMS_TELEGRAM');
        if (is_string($override) && $override !== '') {
            return $override;
        }
    }
    return '/home1/zmuxibmy/.secrets/telegram.json';
}

function kchat_origin_ok(): bool
{
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if (!is_string($origin) || $origin === '') {
        return true;
    }
    $host = parse_url($origin, PHP_URL_HOST);
    if (!is_string($host)) {
        return false;
    }
    return in_array(strtolower($host), ['kids.arttutorhanoi.com', 'localhost', '127.0.0.1'], true);
}

function kchat_json(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo $json === false ? '{"error":"unavailable"}' : $json;
}

/** @return array{0:int,1:array<string,mixed>} */
function kchat_result(int $status, array $body): array
{
    return [$status, $body];
}

function kchat_len(string $text): int
{
    if (function_exists('mb_strlen')) {
        $len = mb_strlen($text, 'UTF-8');
        if (is_int($len)) {
            return $len;
        }
    }
    $len = preg_match_all('/./u', $text, $unused);
    return $len === false ? strlen($text) : $len;
}

function kchat_cut(string $text, int $max): string
{
    if ($max < 1 || kchat_len($text) <= $max) {
        return $text;
    }
    if (function_exists('mb_substr')) {
        $cut = mb_substr($text, 0, $max, 'UTF-8');
        if (is_string($cut)) {
            return $cut;
        }
    }
    $parts = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    if (!is_array($parts)) {
        return substr($text, 0, $max);
    }
    return implode('', array_slice($parts, 0, $max));
}

function kchat_clip(mixed $value, int $max): string
{
    if (!is_string($value)) {
        return '';
    }
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
    if (!is_string($clean)) {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);
    }
    if (!is_string($clean)) {
        return '';
    }
    return kchat_cut(trim($clean), $max);
}

function kchat_one_line(string $value, int $max): string
{
    return kchat_clip(str_replace(["\r", "\n"], ' ', $value), $max);
}

/**
 * @return array{text: string}|array{error: string}
 */
function kchat_parse_body(mixed $value): array
{
    if (!is_string($value) || strlen($value) > 16000) {
        return strlen(is_string($value) ? $value : '') > 16000
            ? ['error' => 'too_long']
            : ['error' => 'body'];
    }
    $text = kchat_clip($value, 8000);
    if ($text === '') {
        return ['error' => 'body'];
    }
    if (kchat_len($text) > KCHAT_BODY_MAX) {
        return ['error' => 'too_long'];
    }
    return ['text' => $text];
}

function kchat_context(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $text = kchat_clip($value, KCHAT_CONTEXT_MAX);
    return $text === '' ? null : $text;
}

function kchat_since(mixed $value): ?int
{
    if ($value === null || $value === '') {
        return 0;
    }
    if (is_int($value) && $value >= 0) {
        return $value;
    }
    if (is_string($value) && preg_match('/^(0|[1-9][0-9]{0,17})$/', $value)) {
        return (int) $value;
    }
    return null;
}

function kchat_username(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $name = trim($value);
    if (!preg_match('/^[A-Za-z0-9._-]{2,40}$/', $name)) {
        return null;
    }
    return $name;
}

/** @param array<string, mixed> $source */


/** @return list<int>|null */
function kchat_id_list(mixed $value): ?array
{
    if (!is_array($value) || $value === [] || count($value) > 100) {
        return null;
    }
    $ids = [];
    foreach ($value as $item) {
        if (is_int($item) && $item > 0) {
            $ids[] = $item;
            continue;
        }
        if (is_string($item) && preg_match('/^[1-9][0-9]{0,17}$/', $item)) {
            $ids[] = (int) $item;
            continue;
        }
        return null;
    }
    return array_values(array_unique($ids));
}

function kchat_db(): PDO
{
    $path = kchat_db_path();
    $dir = dirname($path);
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new RuntimeException('db dir');
    }
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 3000');
    kchat_schema($pdo);
    kchat_ensure_admin_account($pdo);
    @chmod($path, 0600);
    return $pdo;
}

function kchat_schema(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS thread_accounts (
            id TEXT PRIMARY KEY,
            username TEXT NOT NULL COLLATE NOCASE,
            password_hash TEXT NOT NULL,
            display_name TEXT NOT NULL,
            created_at TEXT NOT NULL
        )'
    );
    $pdo->exec(
        'CREATE UNIQUE INDEX IF NOT EXISTS thread_accounts_username
         ON thread_accounts (username COLLATE NOCASE)'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS thread_sessions (
            token_hash TEXT PRIMARY KEY,
            account_id TEXT NOT NULL,
            created_at TEXT NOT NULL,
            expires_at TEXT NOT NULL
        )'
    );
    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS thread_sessions_account
         ON thread_sessions (account_id)'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS chat_messages (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            student_username TEXT NOT NULL,
            sender TEXT NOT NULL CHECK(sender IN (\'student\',\'teacher\')),
            session_context TEXT,
            body TEXT NOT NULL,
            telegram_message_id INTEGER,
            created_at TEXT NOT NULL
        )'
    );
    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS chat_messages_by_student
         ON chat_messages (student_username, id)'
    );
    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS chat_messages_by_telegram
         ON chat_messages (telegram_message_id)'
    );
    kchat_ensure_images_column($pdo);
    $info = $pdo->query('PRAGMA table_info(thread_accounts)');
    $rows = $info === false ? [] : $info->fetchAll();
    $hasRole = false;
    foreach ($rows as $row) {
        if (is_array($row) && ($row['name'] ?? '') === 'role') {
            $hasRole = true;
        }
    }
    if (!$hasRole) {
        $pdo->exec(
            "ALTER TABLE thread_accounts ADD COLUMN role TEXT NOT NULL DEFAULT 'student'"
        );
    }
}

/** Add images_json (JSON array of image data URLs) on older databases. Never drops rows. */
function kchat_ensure_images_column(PDO $pdo): void
{
    $info = $pdo->query('PRAGMA table_info(chat_messages)');
    $rows = $info === false ? [] : $info->fetchAll();
    foreach ($rows as $row) {
        if (is_array($row) && ($row['name'] ?? '') === 'images_json') {
            return;
        }
    }
    $pdo->exec('ALTER TABLE chat_messages ADD COLUMN images_json TEXT');
}

/**
 * Validate one attached image data URL (jpeg/jpg/png/webp/gif, base64, real magic bytes).
 *
 * @return array{image: string}|array{error: string}
 */
function kchat_check_image(mixed $value): array
{
    if (is_array($value)) {
        $value = $value['dataUrl'] ?? $value['imageDataUrl'] ?? null;
    }
    if (!is_string($value) || $value === '') {
        return ['error' => 'image'];
    }
    if (strlen($value) > KCHAT_IMAGE_MAX) {
        return ['error' => 'image_too_large'];
    }
    if (
        preg_match(
            '#^data:image/(jpeg|jpg|png|webp|gif);base64,([A-Za-z0-9+/]+={0,2})$#i',
            $value,
            $m
        ) !== 1
    ) {
        return ['error' => 'image'];
    }
    $bin = base64_decode($m[2], true);
    if (!is_string($bin) || strlen($bin) < 12) {
        return ['error' => 'image'];
    }
    $mime = strtolower($m[1]);
    $ok = false;
    if ($mime === 'jpeg' || $mime === 'jpg') {
        $ok = str_starts_with($bin, "\xFF\xD8\xFF");
    } elseif ($mime === 'png') {
        $ok = str_starts_with($bin, "\x89PNG\r\n\x1a\n");
    } elseif ($mime === 'gif') {
        $ok = str_starts_with($bin, 'GIF87a') || str_starts_with($bin, 'GIF89a');
    } elseif ($mime === 'webp') {
        $ok = str_starts_with($bin, 'RIFF') && substr($bin, 8, 4) === 'WEBP';
    }
    return $ok ? ['image' => $value] : ['error' => 'image'];
}

/**
 * Optional images on send/reply: missing or null means none.
 *
 * @return array{images: list<string>}|array{error: string}
 */
function kchat_parse_images(mixed $value): array
{
    if ($value === null) {
        return ['images' => []];
    }
    if (!is_array($value)) {
        return ['error' => 'images'];
    }
    if ($value !== [] && array_keys($value) !== range(0, count($value) - 1)) {
        return ['error' => 'images'];
    }
    if (count($value) > KCHAT_IMAGES_MAX) {
        return ['error' => 'images_too_many'];
    }
    $images = [];
    $total = 0;
    foreach ($value as $item) {
        $checked = kchat_check_image($item);
        if (isset($checked['error'])) {
            return ['error' => $checked['error']];
        }
        $total += strlen($checked['image']);
        if ($total > KCHAT_IMAGES_TOTAL_MAX) {
            return ['error' => 'image_too_large'];
        }
        $images[] = $checked['image'];
    }
    return ['images' => $images];
}

/** @return list<string> */
function kchat_decode_images(mixed $json): array
{
    if (!is_string($json) || $json === '') {
        return [];
    }
    $parsed = json_decode($json, true);
    if (!is_array($parsed)) {
        return [];
    }
    $images = [];
    foreach ($parsed as $item) {
        if (is_string($item) && strncmp($item, 'data:image/', 11) === 0) {
            $images[] = $item;
        }
    }
    return $images;
}

/** "[Ảnh]" / "[2 ảnh]" label used in thread previews and Telegram notices. */
function kchat_image_label(int $count): string
{
    if ($count < 1) {
        return '';
    }
    return $count === 1 ? '[Ảnh]' : '[' . $count . ' ảnh]';
}

/**
 * Message text + images for send/reply. Text may be empty when images exist;
 * rejected only when both are empty.
 *
 * @param array<string, mixed> $body
 * @return array{text: string, images: list<string>}|array{error: string}
 */
function kchat_parse_content(array $body): array
{
    $imagesParsed = kchat_parse_images($body['images'] ?? null);
    if (isset($imagesParsed['error'])) {
        return ['error' => $imagesParsed['error']];
    }
    $images = $imagesParsed['images'];
    $raw = $body['body'] ?? ($body['text'] ?? null);
    if ($raw === null) {
        $text = '';
    } else {
        $parsed = kchat_parse_body($raw);
        if (isset($parsed['error'])) {
            if ($parsed['error'] === 'body' && is_string($raw)) {
                $text = '';
            } else {
                return ['error' => $parsed['error']];
            }
        } else {
            $text = $parsed['text'];
        }
    }
    if ($text === '' && $images === []) {
        return ['error' => 'body'];
    }
    return ['text' => $text, 'images' => $images];
}

/** Same idempotent admin seed as submission-thread.php. */
function kchat_ensure_admin_account(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'SELECT id, password_hash, display_name, role FROM thread_accounts WHERE username = ?'
    );
    $stmt->execute([KCHAT_ADMIN_USERNAME]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        $insert = $pdo->prepare(
            "INSERT INTO thread_accounts (id, username, password_hash, display_name, created_at, role)
             VALUES (?, ?, ?, ?, ?, 'admin')"
        );
        try {
            $insert->execute([
                bin2hex(random_bytes(16)),
                KCHAT_ADMIN_USERNAME,
                KCHAT_ADMIN_PASSWORD_HASH,
                KCHAT_ADMIN_DISPLAY_NAME,
                gmdate('c'),
            ]);
        } catch (PDOException $error) {
            if (!str_contains($error->getMessage(), 'UNIQUE')) {
                throw $error;
            }
        }
        return;
    }
    if (($row['role'] ?? '') !== 'admin' || ($row['password_hash'] ?? '') !== KCHAT_ADMIN_PASSWORD_HASH) {
        $update = $pdo->prepare(
            "UPDATE thread_accounts SET role = 'admin', password_hash = ? WHERE id = ?"
        );
        $update->execute([KCHAT_ADMIN_PASSWORD_HASH, (string) $row['id']]);
    }
}

/** True when the signed-in kids_lms_thread cookie belongs to an admin/teacher account. */
function kchat_current_is_admin(PDO $pdo): bool
{
    $token = kchat_cookie_token();
    if ($token === null) {
        return false;
    }
    $stmt = $pdo->prepare(
        'SELECT a.role
         FROM thread_sessions s
         JOIN thread_accounts a ON a.id = s.account_id
         WHERE s.token_hash = ? AND s.expires_at > ?'
    );
    $stmt->execute([hash('sha256', $token), gmdate('c')]);
    $role = $stmt->fetchColumn();
    return $role === 'admin' || $role === 'teacher';
}

function kchat_cookie_token(): ?string
{
    $token = $_COOKIE[KCHAT_COOKIE] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    return $token;
}

/**
 * @param array<string, mixed> $row
 * @return array{id: string, username: string, displayName: string}
 */
function kchat_public_account(array $row): array
{
    $username = (string) ($row['username'] ?? '');
    $display = '';
    if (isset($row['display_name']) && is_string($row['display_name'])) {
        $display = trim($row['display_name']);
    }
    if ($display === '') {
        $display = $username;
    }
    return [
        'id' => (string) ($row['id'] ?? ''),
        'username' => $username,
        'displayName' => $display,
    ];
}

/** @return array{id: string, username: string, displayName: string}|null */
function kchat_current_account(PDO $pdo): ?array
{
    $token = kchat_cookie_token();
    if ($token === null) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT a.id, a.username, a.display_name
         FROM thread_sessions s
         JOIN thread_accounts a ON a.id = s.account_id
         WHERE s.token_hash = ? AND s.expires_at > ?'
    );
    $stmt->execute([hash('sha256', $token), gmdate('c')]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }
    return kchat_public_account($row);
}

/** @return array{id: string, username: string, displayName: string}|null */
function kchat_account_by_username(PDO $pdo, string $username): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, username, display_name FROM thread_accounts WHERE username = ?'
    );
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    return is_array($row) ? kchat_public_account($row) : null;
}

/**
 * @param array<string, mixed> $row
 * @return array<string, mixed>
 */
function kchat_public_message(array $row): array
{
    $context = $row['session_context'] ?? null;
    $telegram = $row['telegram_message_id'] ?? null;
    $telegramId = null;
    if (is_int($telegram)) {
        $telegramId = $telegram;
    } elseif (is_string($telegram) && preg_match('/^[1-9][0-9]{0,17}$/', $telegram)) {
        $telegramId = (int) $telegram;
    }
    return [
        'id' => (int) $row['id'],
        'sender' => (string) $row['sender'],
        'sessionContext' => is_string($context) && $context !== '' ? $context : null,
        'body' => (string) $row['body'],
        'images' => kchat_decode_images($row['images_json'] ?? null),
        'createdAt' => (string) $row['created_at'],
        'telegramMessageId' => $telegramId,
    ];
}

/** @return list<array<string, mixed>> */
function kchat_list_messages(PDO $pdo, string $username, int $since): array
{
    $stmt = $pdo->prepare(
        'SELECT id, sender, session_context, body, images_json, telegram_message_id, created_at
         FROM chat_messages
         WHERE student_username = ? AND id > ?
         ORDER BY id ASC
         LIMIT ' . KCHAT_LIST_MAX
    );
    $stmt->execute([$username, $since]);
    $messages = [];
    while ($row = $stmt->fetch()) {
        if (is_array($row)) {
            $messages[] = kchat_public_message($row);
        }
    }
    return $messages;
}

/** @return array<string, mixed> */
function kchat_insert_message(
    PDO $pdo,
    string $username,
    string $sender,
    ?string $context,
    string $body,
    ?int $telegramId,
    array $images = []
): array {
    $json = null;
    if ($images !== []) {
        $encoded = json_encode(array_values($images), JSON_UNESCAPED_SLASHES);
        $json = is_string($encoded) ? $encoded : null;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO chat_messages
            (student_username, sender, session_context, body, telegram_message_id, created_at, images_json)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$username, $sender, $context, $body, $telegramId, gmdate('c'), $json]);
    $id = (int) $pdo->lastInsertId();
    $loaded = kchat_message_by_id($pdo, $id);
    if ($loaded === null) {
        throw new RuntimeException('insert');
    }
    return $loaded;
}

/** @return array<string, mixed>|null */
function kchat_message_by_id(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, sender, session_context, body, images_json, telegram_message_id, created_at
         FROM chat_messages WHERE id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return is_array($row) ? kchat_public_message($row) : null;
}

function kchat_rate_limited(PDO $pdo, string $username): bool
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM chat_messages
         WHERE student_username = ? AND sender = ? AND created_at >= ?'
    );
    $stmt->execute([$username, 'student', gmdate('c', time() - KCHAT_RATE_WINDOW)]);
    return (int) $stmt->fetchColumn() >= KCHAT_RATE_MAX;
}

/** @return array<string, mixed>|null */
function kchat_read_telegram(): ?array
{
    $path = kchat_telegram_path();
    if (!is_file($path) || !is_readable($path)) {
        return null;
    }
    $raw = file_get_contents($path);
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : null;
}

function kchat_pick_token(array $data): ?string
{
    $token = $data['bot_token'] ?? null;
    if (!is_string($token) || !preg_match('/^[0-9]{6,}:[A-Za-z0-9_-]{20,}$/', $token)) {
        return null;
    }
    return $token;
}

function kchat_pick_secret(array $data): ?string
{
    $secret = $data['webhook_secret'] ?? null;
    if (!is_string($secret) || $secret === '' || strlen($secret) > 256) {
        return null;
    }
    if (preg_match('/[\x00-\x1F\x7F]/', $secret)) {
        return null;
    }
    return $secret;
}

function kchat_pick_teacher_id(array $data): ?string
{
    $value = $data['teacher_chat_id'] ?? null;
    if (is_int($value)) {
        return (string) $value;
    }
    if (is_string($value) && preg_match('/^-?[0-9]{1,20}$/', $value)) {
        return $value;
    }
    return null;
}

function kchat_curl_cli(string $url, string $payload): ?string
{
    if (!kchat_fn_enabled('proc_open')) {
        return null;
    }
    $proc = @proc_open(
        [
            'curl',
            '-sS',
            '--max-time', '5',
            '--connect-timeout', '5',
            '--proto', '=https',
            '--max-redirs', '0',
            '-X', 'POST',
            '-H', 'Content-Type: application/json',
            '--data-binary', '@-',
            $url,
        ],
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes
    );
    if (!is_resource($proc)) {
        return null;
    }
    @fwrite($pipes[0], $payload);
    @fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    @fclose($pipes[1]);
    @fclose($pipes[2]);
    $code = proc_close($proc);
    if ($code !== 0 || !is_string($stdout) || $stdout === '') {
        return null;
    }
    return $stdout;
}

function kchat_curl_ext(string $url, string $payload): ?string
{
    if (!kchat_fn_enabled('curl_init') || !kchat_fn_enabled('curl_exec')) {
        return null;
    }
    try {
        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        if (defined('CURLPROTO_HTTPS')) {
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTPS);
        }
        $raw = curl_exec($ch);
        curl_close($ch);
    } catch (Throwable $error) {
        return null;
    }
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    return $raw;
}

function kchat_telegram_send(string $token, string $chatId, string $text): ?int
{
    try {
        if (PHP_SAPI === 'cli' && getenv('KIDS_LMS_TELEGRAM_DRY') === '1') {
            static $dry = 0;
            $dry += 1;
            $GLOBALS['kchat_dry_last_text'] = $text;
            return $dry;
        }
        $payload = json_encode(
            ['chat_id' => $chatId, 'text' => $text],
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        if (!is_string($payload)) {
            return null;
        }
        $url = 'https://api.telegram.org/bot' . $token . '/sendMessage';
        $raw = kchat_curl_cli($url, $payload);
        if ($raw === null) {
            $raw = kchat_curl_ext($url, $payload);
        }
        if ($raw === null) {
            return null;
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || ($data['ok'] ?? false) !== true || !is_array($data['result'] ?? null)) {
            return null;
        }
        $id = $data['result']['message_id'] ?? null;
        if (is_int($id) && $id > 0) {
            return $id;
        }
        if (is_string($id) && preg_match('/^[1-9][0-9]{0,17}$/', $id)) {
            return (int) $id;
        }
        return null;
    } catch (Throwable $error) {
        return null;
    }
}

function kchat_notify_teacher(
    PDO $pdo,
    int $id,
    string $displayName,
    string $username,
    ?string $context,
    string $body,
    int $imageCount = 0
): void {
    try {
        $file = kchat_read_telegram();
        if ($file === null) {
            return;
        }
        $token = kchat_pick_token($file);
        $chatId = kchat_pick_teacher_id($file);
        if ($token === null || $chatId === null) {
            return;
        }
        $who = kchat_one_line($displayName !== '' ? $displayName : $username, 80);
        if ($who === '') {
            $who = $username;
        }
        $where = $context === null ? '' : kchat_one_line($context, KCHAT_CONTEXT_MAX);
        $head = $where !== '' ? "[Học viên: {$who} · {$where}]" : "[Học viên: {$who}]";
        $label = kchat_image_label($imageCount);
        $content = $body;
        if ($label !== '') {
            $content = $body === '' ? $label : $body . "\n" . $label;
        }
        $text = kchat_cut($head . "\n" . $content, 4000);
        $telegramId = kchat_telegram_send($token, $chatId, $text);
        if ($telegramId === null) {
            return;
        }
        $stmt = $pdo->prepare('UPDATE chat_messages SET telegram_message_id = ? WHERE id = ?');
        $stmt->execute([$telegramId, $id]);
    } catch (Throwable $error) {
        return;
    }
}

/** @return array{username: string, context: ?string}|null */
function kchat_student_by_telegram(PDO $pdo, int $telegramId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT student_username, session_context FROM chat_messages
         WHERE telegram_message_id = ? AND sender = ?
         ORDER BY id DESC LIMIT 1'
    );
    $stmt->execute([$telegramId, 'student']);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }
    $context = $row['session_context'] ?? null;
    return [
        'username' => (string) $row['student_username'],
        'context' => is_string($context) && $context !== '' ? $context : null,
    ];
}

function kchat_teacher_reply_exists(PDO $pdo, int $telegramId): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM chat_messages WHERE telegram_message_id = ? AND sender = ? LIMIT 1'
    );
    $stmt->execute([$telegramId, 'teacher']);
    return $stmt->fetchColumn() !== false;
}

function kchat_message_chat_id(array $message): ?string
{
    $chat = $message['chat'] ?? null;
    if (!is_array($chat)) {
        return null;
    }
    return kchat_pick_teacher_id(['teacher_chat_id' => $chat['id'] ?? null]);
}

function kchat_positive_id(mixed $value): ?int
{
    if (is_int($value) && $value > 0) {
        return $value;
    }
    if (is_string($value) && preg_match('/^[1-9][0-9]{0,17}$/', $value)) {
        return (int) $value;
    }
    return null;
}

function kchat_is_start(string $text): bool
{
    return preg_match('/^\/start(?:@\w+)?(?:\s|$)/i', trim($text)) === 1;
}

/**
 * @param array<string, mixed> $server
 * @return array{0:int,1:array<string,mixed>}
 */
function kchat_process_webhook(array $server, string $raw): array
{
    $file = kchat_read_telegram();
    $token = is_array($file) ? kchat_pick_token($file) : null;
    $secret = is_array($file) ? kchat_pick_secret($file) : null;
    if (!is_array($file) || $token === null || $secret === null) {
        return kchat_result(503, ['ok' => false, 'error' => 'not_configured']);
    }
    $header = $server['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';
    if (!is_string($header) || !hash_equals($secret, $header)) {
        return kchat_result(403, ['ok' => false, 'error' => 'forbidden']);
    }
    if (strlen($raw) > 65536) {
        return kchat_result(200, ['ok' => true, 'ignored' => true]);
    }
    $update = json_decode($raw, true);
    if (!is_array($update)) {
        return kchat_result(200, ['ok' => true, 'ignored' => true]);
    }
    $message = $update['message'] ?? null;
    if (!is_array($message)) {
        return kchat_result(200, ['ok' => true, 'ignored' => true]);
    }
    $chatId = kchat_message_chat_id($message);
    if ($chatId === null) {
        return kchat_result(200, ['ok' => true, 'ignored' => true]);
    }
    $text = isset($message['text']) && is_string($message['text']) ? $message['text'] : '';
    if (kchat_is_start($text)) {
        kchat_telegram_send($token, $chatId, 'Chat ID của bạn: ' . $chatId);
        return kchat_result(200, ['ok' => true, 'chat_id' => $chatId]);
    }
    $teacherId = kchat_pick_teacher_id($file);
    if ($teacherId === null || $teacherId !== $chatId) {
        return kchat_result(200, ['ok' => true, 'ignored' => true]);
    }
    $replyTo = null;
    if (isset($message['reply_to_message']) && is_array($message['reply_to_message'])) {
        $replyTo = kchat_positive_id($message['reply_to_message']['message_id'] ?? null);
    }
    $incomingId = kchat_positive_id($message['message_id'] ?? null);
    $replyBody = kchat_clip($text, KCHAT_BODY_MAX);
    if ($replyTo !== null && $replyBody !== '') {
        $pdo = kchat_db();
        if ($incomingId !== null && kchat_teacher_reply_exists($pdo, $incomingId)) {
            return kchat_result(200, ['ok' => true]);
        }
        $match = kchat_student_by_telegram($pdo, $replyTo);
        if ($match !== null) {
            kchat_insert_message(
                $pdo,
                $match['username'],
                'teacher',
                $match['context'],
                $replyBody,
                $incomingId
            );
            return kchat_result(200, ['ok' => true]);
        }
    }
    kchat_telegram_send($token, $chatId, KCHAT_REPLY_HINT);
    return kchat_result(200, ['ok' => true, 'reminded' => true]);
}

function kchat_webhook_entry(): void
{
    try {
        $raw = file_get_contents('php://input');
        [$status, $payload] = kchat_process_webhook($_SERVER, is_string($raw) ? $raw : '');
        kchat_json($status, $payload);
    } catch (Throwable $error) {
        kchat_json(503, ['ok' => false, 'error' => 'unavailable']);
    }
}

/** @param array<string, mixed> $query @return array{0:int,1:array<string,mixed>} */
function kchat_dispatch_get(PDO $pdo, array $query): array
{
    $action = $query['action'] ?? '';
    if (!is_string($action) || $action === '') {
        return kchat_result(400, ['error' => 'action']);
    }
    if ($action === 'threads') {
        if (!kchat_current_is_admin($pdo)) {
            return kchat_result(403, ['error' => 'role']);
        }
        return kchat_result(200, ['threads' => kchat_threads($pdo)]);
    }
    if ($action === 'thread') {
        if (!kchat_current_is_admin($pdo)) {
            return kchat_result(403, ['error' => 'role']);
        }
        $username = kchat_username($query['username'] ?? null);
        if ($username === null) {
            return kchat_result(400, ['error' => 'username']);
        }
        $since = kchat_since($query['since'] ?? null);
        if ($since === null) {
            return kchat_result(400, ['error' => 'since']);
        }
        $owner = kchat_thread_owner($pdo, $username);
        if ($owner === null) {
            return kchat_result(404, ['error' => 'student']);
        }
        return kchat_result(200, [
            'student' => [
                'username' => $owner['username'],
                'displayName' => $owner['displayName'],
            ],
            'messages' => kchat_list_messages($pdo, $owner['username'], $since),
        ]);
    }
    if ($action === 'messages') {
        $account = kchat_current_account($pdo);
        if ($account === null) {
            return kchat_result(401, ['error' => 'login_required']);
        }
        $since = kchat_since($query['since'] ?? null);
        if ($since === null) {
            return kchat_result(400, ['error' => 'since']);
        }
        return kchat_result(200, [
            'messages' => kchat_list_messages($pdo, $account['username'], $since),
        ]);
    }
    return kchat_result(400, ['error' => 'action']);
}

/** @param array<string, mixed> $body @return array{0:int,1:array<string,mixed>} */
function kchat_dispatch_post(PDO $pdo, array $body): array
{
    $action = $body['action'] ?? '';
    if (!is_string($action) || $action === '') {
        return kchat_result(400, ['error' => 'action']);
    }
    if ($action === 'send') {
        $account = kchat_current_account($pdo);
        if ($account === null) {
            return kchat_result(401, ['error' => 'login_required']);
        }
        $parsed = kchat_parse_content($body);
        if (isset($parsed['error'])) {
            return kchat_result(400, ['error' => $parsed['error']]);
        }
        if (kchat_rate_limited($pdo, $account['username'])) {
            return kchat_result(429, ['error' => 'rate_limited']);
        }
        $context = kchat_context($body['sessionContext'] ?? null);
        $saved = kchat_insert_message(
            $pdo,
            $account['username'],
            'student',
            $context,
            $parsed['text'],
            null,
            $parsed['images']
        );
        kchat_notify_teacher(
            $pdo,
            (int) $saved['id'],
            $account['displayName'],
            $account['username'],
            $context,
            $parsed['text'],
            count($parsed['images'])
        );
        $fresh = kchat_message_by_id($pdo, (int) $saved['id']) ?? $saved;
        return kchat_result(200, ['ok' => true, 'message' => $fresh]);
    }
    if ($action === 'reply') {
        if (!kchat_current_is_admin($pdo)) {
            return kchat_result(403, ['error' => 'role']);
        }
        $username = kchat_username($body['username'] ?? null);
        if ($username === null) {
            return kchat_result(400, ['error' => 'username']);
        }
        $owner = kchat_thread_owner($pdo, $username);
        if ($owner === null) {
            return kchat_result(404, ['error' => 'student']);
        }
        $parsed = kchat_parse_content($body);
        if (isset($parsed['error'])) {
            return kchat_result(400, ['error' => $parsed['error']]);
        }
        $context = kchat_context($body['sessionContext'] ?? null);
        $saved = kchat_insert_message(
            $pdo,
            $owner['username'],
            'teacher',
            $context,
            $parsed['text'],
            null,
            $parsed['images']
        );
        return kchat_result(200, ['ok' => true, 'message' => $saved]);
    }
    if ($action === 'cleanup') {
        if (!kchat_current_is_admin($pdo)) {
            return kchat_result(403, ['error' => 'role']);
        }
        $ids = kchat_id_list($body['ids'] ?? null);
        if ($ids === null) {
            return kchat_result(400, ['error' => 'ids']);
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("DELETE FROM chat_messages WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $deleted = (int) $pdo->query('SELECT changes()')->fetchColumn();
        return kchat_result(200, ['ok' => true, 'deleted' => $deleted]);
    }
    return kchat_result(400, ['error' => 'action']);
}

/**
 * @param array<string, mixed> $query
 * @param array<string, mixed>|null $body
 * @return array{0:int,1:array<string,mixed>}
 */
function kchat_dispatch(PDO $pdo, string $method, array $query, ?array $body): array
{
    if ($method === 'GET') {
        return kchat_dispatch_get($pdo, $query);
    }
    if ($method !== 'POST') {
        return kchat_result(405, ['error' => 'method']);
    }
    if ($body === null) {
        return kchat_result(400, ['error' => 'body']);
    }
    return kchat_dispatch_post($pdo, $body);
}

/** @return list<array<string, mixed>> */
function kchat_threads(PDO $pdo): array
{
    $sql = 'SELECT m.student_username, m.sender, m.body, m.images_json, m.created_at, m.id, a.display_name
            FROM chat_messages m
            INNER JOIN (
                SELECT student_username, MAX(id) AS max_id
                FROM chat_messages
                GROUP BY student_username
            ) latest ON latest.max_id = m.id
            LEFT JOIN thread_accounts a ON a.username = m.student_username
            WHERE m.student_username <> \'teacher\' COLLATE NOCASE
              AND COALESCE(a.role, \'student\') NOT IN (\'admin\', \'teacher\')
            ORDER BY m.id DESC
            LIMIT 200';
    $rows = $pdo->query($sql);
    if ($rows === false) {
        return [];
    }
    $threads = [];
    while ($row = $rows->fetch()) {
        if (!is_array($row)) {
            continue;
        }
        $username = (string) $row['student_username'];
        $display = '';
        if (isset($row['display_name']) && is_string($row['display_name'])) {
            $display = trim($row['display_name']);
        }
        $sender = (string) $row['sender'];
        $latestBody = (string) $row['body'];
        $latestImages = kchat_decode_images($row['images_json'] ?? null);
        if (trim($latestBody) === '' && $latestImages !== []) {
            $latestBody = kchat_image_label(count($latestImages));
        }
        $threads[] = [
            'username' => $username,
            'displayName' => $display !== '' ? $display : $username,
            'latestId' => (int) $row['id'],
            'latestBody' => $latestBody,
            'latestAt' => (string) $row['created_at'],
            'latestSender' => $sender,
            'unread' => $sender === 'student',
        ];
    }
    return $threads;
}

/**
 * Account if it exists, otherwise a username that already has messages.
 *
 * @return array{username: string, displayName: string}|null
 */
function kchat_thread_owner(PDO $pdo, string $username): ?array
{
    $account = kchat_account_by_username($pdo, $username);
    if ($account !== null) {
        return [
            'username' => $account['username'],
            'displayName' => $account['displayName'],
        ];
    }
    $stmt = $pdo->prepare(
        'SELECT student_username FROM chat_messages
         WHERE student_username = ? COLLATE NOCASE
         LIMIT 1'
    );
    $stmt->execute([$username]);
    $found = $stmt->fetchColumn();
    if (!is_string($found) || $found === '') {
        return null;
    }
    return ['username' => $found, 'displayName' => $found];
}

/** @return array<string, mixed>|null */
function kchat_read_json(int $max): ?array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || $raw === '' || strlen($raw) > $max) {
        return null;
    }
    $body = json_decode($raw, true);
    return is_array($body) ? $body : null;
}

function kchat_handle(): void
{
    if (!kchat_origin_ok()) {
        kchat_json(403, ['error' => 'origin']);
        return;
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!is_string($method)) {
        $method = 'GET';
    }
    try {
        $pdo = kchat_db();
        $body = null;
        if ($method === 'POST') {
            $body = kchat_read_json(KCHAT_POST_MAX);
            if ($body === null) {
                kchat_json(400, ['error' => 'body']);
                return;
            }
        }
        [$status, $payload] = kchat_dispatch($pdo, $method, $_GET, $body);
        kchat_json($status, $payload);
    } catch (Throwable $error) {
        kchat_json(503, ['error' => 'unavailable']);
    }
}
