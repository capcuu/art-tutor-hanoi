<?php
/**
 * Student ↔ teacher chat for Kids LMS.
 *
 * Same SQLite file and student cookie as submission-thread.php.
 * Login and logout stay on submission-thread.php (action=login / logout).
 * Teacher calls need the kids_lms_thread cookie of an admin account (role=teacher is ignored).
 *
 * If telegram.json is missing or invalid, messages still save and Telegram
 * is skipped.
 *
 *   php chat.php self-test
 */
declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('html_errors', '0');

require_once __DIR__ . '/chat-lib.php';

function kchat_fail(string $message): int
{
    fwrite(STDERR, "self-test failed: {$message}\n");
    return 1;
}

function kchat_count(PDO $pdo, string $username): int
{
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM chat_messages WHERE student_username = ?');
    $stmt->execute([$username]);
    return (int) $stmt->fetchColumn();
}

/** @param array<string, mixed> $body */
function kchat_expect(int $status, array $payload, int $want, string $error, string $label): ?int
{
    if ($status !== $want) {
        return kchat_fail($label . " status {$status}");
    }
    if ($error !== '' && ($payload['error'] ?? '') !== $error) {
        return kchat_fail($label . ' error');
    }
    return null;
}

function kchat_self_test(): int
{
    $dir = sys_get_temp_dir() . '/kids-lms-chat-' . bin2hex(random_bytes(4));
    $db = $dir . '/db.sqlite';
    $telegram = $dir . '/telegram.json';
    $missing = $dir . '/missing-telegram.json';
    if (!@mkdir($dir, 0700, true) && !is_dir($dir)) {
        return kchat_fail('tmpdir');
    }
    putenv('KIDS_LMS_DB=' . $db);
    putenv('KIDS_LMS_TELEGRAM=' . $missing);
    putenv('KIDS_LMS_TELEGRAM_DRY=1');
    unset($_COOKIE[KCHAT_COOKIE]);
    $GLOBALS['kchat_dry_last_text'] = null;
    $pdo = null;
    try {
        [$status, $payload] = kchat_process_webhook([], '');
        $failed = kchat_expect($status, $payload, 503, 'not_configured', 'missing telegram');
        if ($failed !== null) {
            return $failed;
        }
        file_put_contents($telegram, '{');
        putenv('KIDS_LMS_TELEGRAM=' . $telegram);
        [$status, $payload] = kchat_process_webhook([], '');
        $failed = kchat_expect($status, $payload, 503, 'not_configured', 'bad telegram');
        if ($failed !== null) {
            return $failed;
        }

        $pdo = kchat_db();
        $hash = password_hash('secret', PASSWORD_DEFAULT);
        if (!is_string($hash)) {
            return kchat_fail('hash');
        }
        $now = time();
        $insert = $pdo->prepare(
            'INSERT INTO thread_accounts (id, username, password_hash, display_name, created_at)
             VALUES (?, ?, ?, ?, ?)'
        );
        $insert->execute(['acc-1', 'learner1', $hash, 'Bé Một', gmdate('c', $now)]);
        $insert->execute(['acc-2', 'learner2', $hash, 'Bé Hai', gmdate('c', $now)]);
        $token = bin2hex(random_bytes(32));
        $session = $pdo->prepare(
            'INSERT INTO thread_sessions (token_hash, account_id, created_at, expires_at)
             VALUES (?, ?, ?, ?)'
        );
        $session->execute([
            hash('sha256', $token),
            'acc-1',
            gmdate('c', $now),
            gmdate('c', $now + 3600),
        ]);
        $_COOKIE[KCHAT_COOKIE] = $token;

        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'send',
            'body' => 'Chưa có telegram',
            'sessionContext' => 'Trang chủ',
        ]);
        $failed = kchat_expect($status, $payload, 200, '', 'send offline');
        if ($failed !== null) {
            return $failed;
        }
        $first = $payload['message'] ?? null;
        if (!is_array($first) || $first['telegramMessageId'] !== null) {
            return kchat_fail('telegram skipped');
        }
        if (($GLOBALS['kchat_dry_last_text'] ?? null) !== null) {
            return kchat_fail('telegram called while unconfigured');
        }

        $config = json_encode([
            'bot_token' => '123456:AAAAAAAAAAAAAAAAAAAA',
            'teacher_chat_id' => '42',
            'webhook_secret' => 'test-secret-value',
        ]);
        if (!is_string($config) || file_put_contents($telegram, $config) === false) {
            return kchat_fail('write telegram');
        }
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'send',
            'body' => 'Xin chào',
            'sessionContext' => 'Buổi 2',
        ]);
        $failed = kchat_expect($status, $payload, 200, '', 'send telegram');
        if ($failed !== null) {
            return $failed;
        }
        $second = $payload['message'] ?? null;
        if (!is_array($second) || ($second['telegramMessageId'] ?? null) !== 1) {
            return kchat_fail('telegram id');
        }
        if (($GLOBALS['kchat_dry_last_text'] ?? '') !== "[Học viên: Bé Một · Buổi 2]\nXin chào") {
            return kchat_fail('telegram text');
        }
        if (($second['sessionContext'] ?? '') !== 'Buổi 2' || ($second['sender'] ?? '') !== 'student') {
            return kchat_fail('saved context');
        }

        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'messages'], null);
        $failed = kchat_expect($status, $payload, 200, '', 'list');
        if ($failed !== null) {
            return $failed;
        }
        if (!is_array($payload['messages'] ?? null) || count($payload['messages']) !== 2) {
            return kchat_fail('list count');
        }
        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'messages', 'since' => '1'], null);
        if ($status !== 200 || !is_array($payload['messages'] ?? null) || count($payload['messages']) !== 1) {
            return kchat_fail('since');
        }

        $_COOKIE[KCHAT_COOKIE] = bin2hex(random_bytes(32));
        $other = $pdo->prepare(
            'INSERT INTO thread_sessions (token_hash, account_id, created_at, expires_at)
             VALUES (?, ?, ?, ?)'
        );
        $otherToken = str_repeat('ab', 32);
        $other->execute([
            hash('sha256', $otherToken),
            'acc-2',
            gmdate('c', $now),
            gmdate('c', $now + 3600),
        ]);
        $_COOKIE[KCHAT_COOKIE] = $otherToken;
        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'messages'], null);
        if ($status !== 200 || ($payload['messages'] ?? null) !== []) {
            return kchat_fail('private');
        }
        $_COOKIE[KCHAT_COOKIE] = $token;
        $adminToken = str_repeat('cd', 32);
        $adminId = (string) $pdo->query(
            "SELECT id FROM thread_accounts WHERE username = 'teacher' AND role = 'admin'"
        )->fetchColumn();
        if ($adminId === '') {
            return kchat_fail('admin seeded');
        }
        $session->execute([
            hash('sha256', $adminToken),
            $adminId,
            gmdate('c', $now),
            gmdate('c', $now + 3600),
        ]);

        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'threads'], null);
        $failed = kchat_expect($status, $payload, 403, 'role', 'threads role');
        if ($failed !== null) {
            return $failed;
        }
        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'threads', 'role' => 'teacher'], null);
        $failed = kchat_expect($status, $payload, 403, 'role', 'student cannot list threads with role param');
        if ($failed !== null) {
            return $failed;
        }
        $_COOKIE[KCHAT_COOKIE] = $adminToken;
        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'threads', 'role' => 'teacher'], null);
        if ($status !== 200 || !is_array($payload['threads'] ?? null) || count($payload['threads']) !== 1) {
            return kchat_fail('threads');
        }
        $thread = $payload['threads'][0];
        if (!is_array($thread) || ($thread['username'] ?? '') !== 'learner1' || ($thread['unread'] ?? false) !== true) {
            return kchat_fail('unread');
        }
        if (($thread['displayName'] ?? '') !== 'Bé Một') {
            return kchat_fail('display');
        }

        [$status, $payload] = kchat_dispatch($pdo, 'GET', [
            'action' => 'thread',
            'role' => 'teacher',
            'username' => 'learner1',
        ], null);
        if ($status !== 200 || !is_array($payload['messages'] ?? null) || count($payload['messages']) !== 2) {
            return kchat_fail('thread');
        }
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'reply',
            'role' => 'teacher',
            'username' => 'learner1',
            'body' => 'Cô đã xem',
        ]);
        $failed = kchat_expect($status, $payload, 200, '', 'reply');
        if ($failed !== null) {
            return $failed;
        }
        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'threads', 'role' => 'teacher'], null);
        $latest = is_array($payload['threads'][0] ?? null) ? $payload['threads'][0] : [];
        if (($latest['unread'] ?? true) !== false || ($latest['latestSender'] ?? '') !== 'teacher') {
            return kchat_fail('read');
        }

        $before = kchat_count($pdo, 'learner1');
        $update = json_encode([
            'message' => [
                'message_id' => 50,
                'chat' => ['id' => 42],
                'text' => 'Trả lời từ Telegram',
                'reply_to_message' => ['message_id' => 1],
            ],
        ]);
        if (!is_string($update)) {
            return kchat_fail('update json');
        }
        $server = ['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN' => 'test-secret-value'];
        [$status, $payload] = kchat_process_webhook($server, $update);
        if ($status !== 200 || ($payload['ok'] ?? false) !== true || isset($payload['reminded'])) {
            return kchat_fail('webhook reply');
        }
        if (kchat_count($pdo, 'learner1') !== $before + 1) {
            return kchat_fail('webhook insert');
        }
        [$status, $payload] = kchat_process_webhook($server, $update);
        if ($status !== 200 || kchat_count($pdo, 'learner1') !== $before + 1) {
            return kchat_fail('webhook idempotent');
        }
        $_COOKIE[KCHAT_COOKIE] = $token;
        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'messages'], null);
        $copied = null;
        foreach ($payload['messages'] as $message) {
            if (is_array($message) && ($message['body'] ?? '') === 'Trả lời từ Telegram') {
                $copied = $message;
            }
        }
        if (!is_array($copied) || ($copied['sender'] ?? '') !== 'teacher' || ($copied['sessionContext'] ?? '') !== 'Buổi 2') {
            return kchat_fail('webhook context');
        }

        $nudge = json_encode([
            'message' => [
                'message_id' => 51,
                'chat' => ['id' => 42],
                'text' => 'không reply',
            ],
        ]);
        if (!is_string($nudge)) {
            return kchat_fail('nudge json');
        }
        [$status, $payload] = kchat_process_webhook($server, $nudge);
        if ($status !== 200 || ($payload['reminded'] ?? false) !== true) {
            return kchat_fail('remind');
        }
        if (($GLOBALS['kchat_dry_last_text'] ?? '') !== KCHAT_REPLY_HINT) {
            return kchat_fail('remind text');
        }
        if (kchat_count($pdo, 'learner1') !== $before + 1) {
            return kchat_fail('remind inserted');
        }

        $wrong = json_encode([
            'message' => [
                'message_id' => 52,
                'chat' => ['id' => 99],
                'text' => 'người khác',
            ],
        ]);
        if (!is_string($wrong)) {
            return kchat_fail('wrong json');
        }
        [$status, $payload] = kchat_process_webhook($server, $wrong);
        if ($status !== 200 || ($payload['ignored'] ?? false) !== true) {
            return kchat_fail('ignore chat');
        }
        [$status, $payload] = kchat_process_webhook(
            ['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN' => 'nope'],
            $wrong
        );
        $failed = kchat_expect($status, $payload, 403, 'forbidden', 'secret');
        if ($failed !== null) {
            return $failed;
        }
        $start = json_encode([
            'message' => [
                'message_id' => 53,
                'chat' => ['id' => 77],
                'text' => '/start',
            ],
        ]);
        if (!is_string($start)) {
            return kchat_fail('start json');
        }
        [$status, $payload] = kchat_process_webhook($server, $start);
        if ($status !== 200 || ($payload['chat_id'] ?? '') !== '77') {
            return kchat_fail('start');
        }
        if (($GLOBALS['kchat_dry_last_text'] ?? '') !== 'Chat ID của bạn: 77') {
            return kchat_fail('start text');
        }

        unset($_COOKIE[KCHAT_COOKIE]);
        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'messages'], null);
        $failed = kchat_expect($status, $payload, 401, 'login_required', 'logged out');
        if ($failed !== null) {
            return $failed;
        }
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'cleanup',
            'ids' => [1],
        ]);
        $failed = kchat_expect($status, $payload, 403, 'role', 'cleanup role');
        if ($failed !== null) {
            return $failed;
        }
        $_COOKIE[KCHAT_COOKIE] = $adminToken;
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'cleanup',
            'role' => 'teacher',
            'ids' => [],
        ]);
        $failed = kchat_expect($status, $payload, 400, 'ids', 'cleanup ids');
        if ($failed !== null) {
            return $failed;
        }

        $_COOKIE[KCHAT_COOKIE] = $otherToken;
        $sent = 0;
        for ($i = 0; $i < KCHAT_RATE_MAX; $i += 1) {
            [$status] = kchat_dispatch($pdo, 'POST', [], [
                'action' => 'send',
                'body' => 'n' . $i,
                'sessionContext' => 'Buổi 6',
            ]);
            if ($status !== 200) {
                return kchat_fail('rate allow');
            }
            $sent += 1;
        }
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'send',
            'body' => 'quá nhanh',
        ]);
        $failed = kchat_expect($status, $payload, 429, 'rate_limited', 'rate');
        if ($failed !== null) {
            return $failed;
        }
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'send',
            'body' => str_repeat('a', KCHAT_BODY_MAX + 1),
        ]);
        $failed = kchat_expect($status, $payload, 400, 'too_long', 'too long');
        if ($failed !== null) {
            return $failed;
        }
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'send',
            'body' => '   ',
        ]);
        $failed = kchat_expect($status, $payload, 400, 'body', 'empty');
        if ($failed !== null) {
            return $failed;
        }
        $_COOKIE[KCHAT_COOKIE] = $adminToken;
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'reply',
            'role' => 'teacher',
            'username' => 'missing',
            'body' => 'nope',
        ]);
        $failed = kchat_expect($status, $payload, 404, 'student', 'missing student');
        if ($failed !== null) {
            return $failed;
        }

        // --- image attachments ---
        $png = 'data:image/png;base64,' . base64_encode(
            (string) base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==',
                true
            )
        );
        $jpeg = 'data:image/jpeg;base64,' . base64_encode("\xFF\xD8\xFF\xE0" . str_repeat("\x00", 20) . "\xFF\xD9");
        $columns = $pdo->query('PRAGMA table_info(chat_messages)')->fetchAll(PDO::FETCH_COLUMN, 1);
        if (!is_array($columns) || !in_array('images_json', $columns, true)) {
            return kchat_fail('images column');
        }
        kchat_schema($pdo);
        kchat_ensure_images_column($pdo);

        $_COOKIE[KCHAT_COOKIE] = $token;
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'send',
            'body' => 'Ảnh bài của con',
            'images' => [$png],
            'sessionContext' => 'Buổi 3',
        ]);
        $failed = kchat_expect($status, $payload, 200, '', 'student text+image');
        if ($failed !== null) {
            return $failed;
        }
        $msg = $payload['message'] ?? null;
        if (!is_array($msg) || ($msg['images'] ?? null) !== [$png] || ($msg['body'] ?? '') !== 'Ảnh bài của con') {
            return kchat_fail('student text+image saved');
        }
        if (($GLOBALS['kchat_dry_last_text'] ?? '') !== "[Học viên: Bé Một · Buổi 3]\nẢnh bài của con\n[Ảnh]") {
            return kchat_fail('telegram text+image');
        }

        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'send',
            'body' => '',
            'images' => [$jpeg, $png],
        ]);
        $failed = kchat_expect($status, $payload, 200, '', 'student image-only');
        if ($failed !== null) {
            return $failed;
        }
        $msg = $payload['message'] ?? null;
        if (!is_array($msg) || ($msg['images'] ?? null) !== [$jpeg, $png] || ($msg['body'] ?? null) !== '') {
            return kchat_fail('student image-only saved');
        }
        if (($GLOBALS['kchat_dry_last_text'] ?? '') !== "[Học viên: Bé Một]\n[2 ảnh]") {
            return kchat_fail('telegram image-only');
        }
        if (str_contains((string) ($GLOBALS['kchat_dry_last_text'] ?? ''), 'base64')) {
            return kchat_fail('telegram base64 leak');
        }

        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'messages'], null);
        $listed = is_array($payload['messages'] ?? null) ? end($payload['messages']) : null;
        if ($status !== 200 || !is_array($listed) || ($listed['images'] ?? null) !== [$jpeg, $png]) {
            return kchat_fail('list images');
        }
        foreach ($payload['messages'] as $row) {
            if (!is_array($row) || !is_array($row['images'] ?? null)) {
                return kchat_fail('list images key');
            }
        }

        $_COOKIE[KCHAT_COOKIE] = $adminToken;
        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'threads', 'role' => 'teacher'], null);
        $latest = null;
        foreach (is_array($payload['threads'] ?? null) ? $payload['threads'] : [] as $row) {
            if (is_array($row) && ($row['username'] ?? '') === 'learner1') {
                $latest = $row;
            }
        }
        if ($status !== 200 || !is_array($latest) || ($latest['latestBody'] ?? '') !== '[2 ảnh]') {
            return kchat_fail('threads image preview');
        }
        [$status, $payload] = kchat_dispatch($pdo, 'GET', [
            'action' => 'thread',
            'role' => 'teacher',
            'username' => 'learner1',
        ], null);
        $listed = is_array($payload['messages'] ?? null) ? end($payload['messages']) : null;
        if ($status !== 200 || !is_array($listed) || ($listed['images'] ?? null) !== [$jpeg, $png]) {
            return kchat_fail('thread images');
        }

        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'reply',
            'role' => 'teacher',
            'username' => 'learner1',
            'body' => '',
            'images' => [$png, $jpeg, $png],
        ]);
        $failed = kchat_expect($status, $payload, 200, '', 'teacher image reply');
        if ($failed !== null) {
            return $failed;
        }
        $msg = $payload['message'] ?? null;
        if (
            !is_array($msg)
            || ($msg['sender'] ?? '') !== 'teacher'
            || ($msg['images'] ?? null) !== [$png, $jpeg, $png]
        ) {
            return kchat_fail('teacher image reply saved');
        }
        [$status, $payload] = kchat_dispatch($pdo, 'GET', ['action' => 'threads', 'role' => 'teacher'], null);
        foreach (is_array($payload['threads'] ?? null) ? $payload['threads'] : [] as $row) {
            if (is_array($row) && ($row['username'] ?? '') === 'learner1' && ($row['latestBody'] ?? '') !== '[3 ảnh]') {
                return kchat_fail('threads teacher image preview');
            }
        }

        // Student cookie must not be able to reply with images.
        $_COOKIE[KCHAT_COOKIE] = $token;
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'reply',
            'role' => 'teacher',
            'username' => 'learner1',
            'body' => '',
            'images' => [$png],
        ]);
        $failed = kchat_expect($status, $payload, 403, 'role', 'student reply images role');
        if ($failed !== null) {
            return $failed;
        }

        $before = kchat_count($pdo, 'learner1');
        $bad = [
            ['empty both', ['action' => 'send', 'body' => '  ', 'images' => []], 'body'],
            ['empty images no body', ['action' => 'send', 'images' => []], 'body'],
            ['svg', ['action' => 'send', 'body' => 'x', 'images' => ['data:image/svg+xml;base64,PHN2Zz48L3N2Zz4=']], 'image'],
            ['not data url', ['action' => 'send', 'body' => '', 'images' => ['https://example.com/a.jpg']], 'image'],
            ['fake png', ['action' => 'send', 'body' => '', 'images' => ['data:image/png;base64,' . base64_encode('not an image at all')]], 'image'],
            ['bad base64', ['action' => 'send', 'body' => '', 'images' => ['data:image/png;base64,!!!!']], 'image'],
            ['images not array', ['action' => 'send', 'body' => 'x', 'images' => $png], 'images'],
            ['too many', ['action' => 'send', 'body' => 'x', 'images' => [$png, $png, $png, $png, $png]], 'images_too_many'],
            [
                'oversized',
                ['action' => 'send', 'body' => '', 'images' => ['data:image/png;base64,' . str_repeat('A', KCHAT_IMAGE_MAX)]],
                'image_too_large',
            ],
        ];
        foreach ($bad as [$label, $request, $error]) {
            [$status, $payload] = kchat_dispatch($pdo, 'POST', [], $request);
            $failed = kchat_expect($status, $payload, 400, $error, 'reject ' . $label);
            if ($failed !== null) {
                return $failed;
            }
        }
        $_COOKIE[KCHAT_COOKIE] = $adminToken;
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'reply',
            'role' => 'teacher',
            'username' => 'learner1',
            'body' => '',
            'images' => [],
        ]);
        $failed = kchat_expect($status, $payload, 400, 'body', 'teacher reply empty both');
        if ($failed !== null) {
            return $failed;
        }
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'reply',
            'role' => 'teacher',
            'username' => 'learner1',
            'body' => '',
            'images' => [$png, $png, $png, $png, $png],
        ]);
        $failed = kchat_expect($status, $payload, 400, 'images_too_many', 'teacher reply too many');
        if ($failed !== null) {
            return $failed;
        }
        if (kchat_count($pdo, 'learner1') !== $before) {
            return kchat_fail('rejected image saved');
        }
        $_COOKIE[KCHAT_COOKIE] = $adminToken;

        $ids = $pdo->query('SELECT id FROM chat_messages')->fetchAll(PDO::FETCH_COLUMN);
        if (!is_array($ids) || $ids === []) {
            return kchat_fail('ids');
        }
        $deleteIds = array_map('intval', $ids);
        [$status, $payload] = kchat_dispatch($pdo, 'POST', [], [
            'action' => 'cleanup',
            'role' => 'teacher',
            'ids' => $deleteIds,
        ]);
        if ($status !== 200 || ($payload['deleted'] ?? 0) !== count($deleteIds)) {
            return kchat_fail('cleanup');
        }
        if ((int) $pdo->query('SELECT COUNT(*) FROM chat_messages')->fetchColumn() !== 0) {
            return kchat_fail('cleanup left rows');
        }
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='index'")->fetchAll(PDO::FETCH_COLUMN);
        if (
            !is_array($tables)
            || !in_array('chat_messages_by_student', $tables, true)
            || !in_array('chat_messages_by_telegram', $tables, true)
        ) {
            return kchat_fail('indexes');
        }
        fwrite(STDOUT, "self-test ok\n");
        return 0;
    } catch (Throwable $error) {
        fwrite(STDERR, 'self-test failed: ' . $error->getMessage() . "\n");
        return 1;
    } finally {
        $pdo = null;
        unset($_COOKIE[KCHAT_COOKIE]);
        @unlink($db);
        @unlink($db . '-wal');
        @unlink($db . '-shm');
        @unlink($telegram);
        @unlink($missing);
        @rmdir($dir);
    }
}

if (PHP_SAPI === 'cli') {
    exit(($argv[1] ?? '') === 'self-test' ? kchat_self_test() : 1);
}

kchat_handle();
