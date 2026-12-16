<?php
/**
 * Submission thread for the sample student (sessions such as session-2).
 *
 * Same SQLite file and same single student as student-progress.php.
 * This script does not read or write the Session 1 submissions table.
 *
 * Database file (outside the web root):
 *   /home1/zmuxibmy/.secrets/kids-lms.sqlite
 */
declare(strict_types=1);

const KTH_STUDENT_ID = 'sample';
const KTH_NAME_VI = 'Học sinh mẫu';
const KTH_NAME_EN = 'Sample student';
const KTH_IMAGE_MAX = 9437184; // ~9MB data URL
const KTH_BODY_MAX = 12582912; // one image, or a browser cache import

function kth_path(): string
{
    if (PHP_SAPI === 'cli') {
        $override = getenv('KIDS_LMS_DB');
        if (is_string($override) && $override !== '') {
            return $override;
        }
    }
    return '/home1/zmuxibmy/.secrets/kids-lms.sqlite';
}

function kth_origin_ok(): bool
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

function kth_json(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo $json === false ? '{"error":"unavailable"}' : $json;
}

function kth_login_cookie(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    setcookie('kids_lms_student', KTH_STUDENT_ID, [
        'expires' => time() + 86400 * 365,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function kth_db(): PDO
{
    $path = kth_path();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 3000');
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS students (
            id TEXT PRIMARY KEY,
            name_vi TEXT NOT NULL,
            name_en TEXT NOT NULL,
            created_at TEXT NOT NULL
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS thread_posts (
            id TEXT PRIMARY KEY,
            student_id TEXT NOT NULL,
            session_id TEXT NOT NULL,
            image_data TEXT NOT NULL,
            file_name TEXT NOT NULL,
            text TEXT NOT NULL,
            created_at TEXT NOT NULL,
            teacher_comment TEXT,
            teacher_comment_at TEXT
        )'
    );
    $pdo->exec(
        'CREATE INDEX IF NOT EXISTS thread_posts_by_session
         ON thread_posts (student_id, session_id, created_at)'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS thread_grades (
            student_id TEXT NOT NULL,
            session_id TEXT NOT NULL,
            status TEXT NOT NULL,
            graded_at TEXT NOT NULL,
            PRIMARY KEY (student_id, session_id)
        )'
    );
    $insert = $pdo->prepare(
        'INSERT OR IGNORE INTO students (id, name_vi, name_en, created_at) VALUES (?, ?, ?, ?)'
    );
    $insert->execute([KTH_STUDENT_ID, KTH_NAME_VI, KTH_NAME_EN, gmdate('c')]);
    @chmod($path, 0600);
    return $pdo;
}

/** @return array{id: string, nameVi: string, nameEn: string} */
function kth_student(): array
{
    return [
        'id' => KTH_STUDENT_ID,
        'nameVi' => KTH_NAME_VI,
        'nameEn' => KTH_NAME_EN,
    ];
}

function kth_clip(mixed $value, int $max): string
{
    if (!is_string($value)) {
        return '';
    }
    $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
    if (!is_string($clean)) {
        return '';
    }
    $text = trim($clean);
    return function_exists('mb_substr') ? mb_substr($text, 0, $max) : substr($text, 0, $max);
}

function kth_session_id(mixed $value): ?string
{
    if (!is_string($value) || strlen($value) > 40) {
        return null;
    }
    if (!preg_match('/^session-[a-z0-9]+(?:-[a-z0-9]+)*$/', $value)) {
        return null;
    }
    return $value;
}

function kth_id(mixed $value): ?string
{
    if (!is_string($value) || !preg_match('/^[A-Za-z0-9_-]{1,80}$/', $value)) {
        return null;
    }
    return $value;
}

function kth_time(mixed $value): string
{
    if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $value)) {
        return substr($value, 0, 40);
    }
    return gmdate('c');
}

function kth_image(mixed $value): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $length = strlen($value);
    if ($length < 22 || $length > KTH_IMAGE_MAX) {
        return null;
    }
    if (strncmp($value, 'data:image/', 11) !== 0) {
        return null;
    }
    $comma = strpos($value, ',');
    if ($comma === false || $comma < 16 || $comma > 100 || $comma >= $length - 1) {
        return null;
    }
    $meta = substr($value, 0, $comma);
    if (!str_contains($meta, ';base64')) {
        return null;
    }
    return $value;
}

function kth_test_prefix(mixed $value): ?string
{
    if (!is_string($value) || !preg_match('/^test-[A-Za-z0-9_-]{0,60}$/', $value)) {
        return null;
    }
    return $value;
}

/**
 * @return array{
 *   id: string,
 *   image: string,
 *   fileName: string,
 *   text: string,
 *   createdAt: string,
 *   comment: ?string,
 *   commentAt: ?string
 * }|null
 */
function kth_parse_post(mixed $post, bool $withComment): ?array
{
    if (!is_array($post)) {
        return null;
    }
    $id = kth_id($post['id'] ?? null);
    $image = kth_image($post['imageDataUrl'] ?? null);
    if ($id === null || $image === null) {
        return null;
    }
    if (array_key_exists('text', $post) && $post['text'] !== null && !is_string($post['text'])) {
        return null;
    }
    if (array_key_exists('fileName', $post) && $post['fileName'] !== null && !is_string($post['fileName'])) {
        return null;
    }
    $comment = null;
    $commentAt = null;
    if ($withComment && isset($post['teacherComment']) && is_string($post['teacherComment'])) {
        $clipped = kth_clip($post['teacherComment'], 2000);
        if ($clipped !== '') {
            $comment = $clipped;
            $commentAt = kth_time($post['teacherCommentAt'] ?? null);
        }
    }
    return [
        'id' => $id,
        'image' => $image,
        'fileName' => kth_clip($post['fileName'] ?? '', 180),
        'text' => kth_clip($post['text'] ?? '', 500),
        'createdAt' => kth_time($post['createdAt'] ?? null),
        'comment' => $comment,
        'commentAt' => $commentAt,
    ];
}

/** @param array{id: string, image: string, fileName: string, text: string, createdAt: string, comment: ?string, commentAt: ?string} $fields */
function kth_insert_post(PDO $pdo, string $sessionId, array $fields): void
{
    $stmt = $pdo->prepare(
        'INSERT OR IGNORE INTO thread_posts (
            id, student_id, session_id, image_data, file_name, text, created_at, teacher_comment, teacher_comment_at
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $fields['id'],
        KTH_STUDENT_ID,
        $sessionId,
        $fields['image'],
        $fields['fileName'],
        $fields['text'],
        $fields['createdAt'],
        $fields['comment'],
        $fields['commentAt'],
    ]);
}

function kth_post_exists(PDO $pdo, string $sessionId, string $id): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM thread_posts WHERE id = ? AND student_id = ? AND session_id = ?'
    );
    $stmt->execute([$id, KTH_STUDENT_ID, $sessionId]);
    return $stmt->fetchColumn() !== false;
}

function kth_latest_id(PDO $pdo, string $sessionId): ?string
{
    $stmt = $pdo->prepare(
        'SELECT id FROM thread_posts
         WHERE student_id = ? AND session_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT 1'
    );
    $stmt->execute([KTH_STUDENT_ID, $sessionId]);
    $id = $stmt->fetchColumn();
    return is_string($id) ? $id : null;
}

function kth_save_comment(PDO $pdo, string $sessionId, string $postId, string $comment): bool
{
    if (!kth_post_exists($pdo, $sessionId, $postId)) {
        return false;
    }
    $stmt = $pdo->prepare(
        'UPDATE thread_posts
         SET teacher_comment = ?, teacher_comment_at = ?
         WHERE id = ? AND student_id = ? AND session_id = ?'
    );
    $stmt->execute([$comment, gmdate('c'), $postId, KTH_STUDENT_ID, $sessionId]);
    return true;
}

function kth_apply_grade(PDO $pdo, string $sessionId, string $status, string $comment, ?string $postId): void
{
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO thread_grades (student_id, session_id, status, graded_at)
             VALUES (?, ?, ?, ?)
             ON CONFLICT(student_id, session_id) DO UPDATE SET
                status = excluded.status,
                graded_at = excluded.graded_at'
        );
        $stmt->execute([KTH_STUDENT_ID, $sessionId, $status, gmdate('c')]);
        if ($comment !== '') {
            $target = $postId;
            if ($target === null || !kth_post_exists($pdo, $sessionId, $target)) {
                $target = kth_latest_id($pdo, $sessionId);
            }
            if ($target !== null) {
                kth_save_comment($pdo, $sessionId, $target, $comment);
            }
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function kth_delete_test(PDO $pdo, string $sessionId, string $prefix): void
{
    $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $prefix);
    $stmt = $pdo->prepare(
        "DELETE FROM thread_posts
         WHERE student_id = ? AND session_id = ? AND id LIKE ? ESCAPE '\\'"
    );
    $stmt->execute([KTH_STUDENT_ID, $sessionId, $escaped . '%']);
}

/** @return array<string, mixed> */
function kth_load(PDO $pdo, string $sessionId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, image_data, file_name, text, created_at, teacher_comment, teacher_comment_at
         FROM thread_posts
         WHERE student_id = ? AND session_id = ?
         ORDER BY created_at ASC, id ASC'
    );
    $stmt->execute([KTH_STUDENT_ID, $sessionId]);
    $posts = [];
    foreach ($stmt->fetchAll() as $row) {
        if (!is_array($row)) {
            continue;
        }
        $post = [
            'id' => (string) $row['id'],
            'imageDataUrl' => (string) $row['image_data'],
            'fileName' => (string) $row['file_name'],
            'text' => (string) $row['text'],
            'createdAt' => (string) $row['created_at'],
        ];
        $comment = $row['teacher_comment'];
        if (is_string($comment) && $comment !== '') {
            $post['teacherComment'] = $comment;
            $post['teacherCommentAt'] = is_string($row['teacher_comment_at']) ? $row['teacher_comment_at'] : '';
        }
        $posts[] = $post;
    }
    $gradeStmt = $pdo->prepare(
        'SELECT status, graded_at FROM thread_grades WHERE student_id = ? AND session_id = ?'
    );
    $gradeStmt->execute([KTH_STUDENT_ID, $sessionId]);
    $gradeRow = $gradeStmt->fetch();
    $grade = null;
    if (is_array($gradeRow)) {
        $status = (string) $gradeRow['status'];
        if ($status === 'pass' || $status === 'fail') {
            $grade = [
                'status' => $status,
                'gradedAt' => (string) $gradeRow['graded_at'],
            ];
        }
    }
    return [
        'student' => kth_student(),
        'sessionId' => $sessionId,
        'posts' => $posts,
        'grade' => $grade,
    ];
}

function kth_read_body(): ?array
{
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || $raw === '' || strlen($raw) > KTH_BODY_MAX) {
        return null;
    }
    $body = json_decode($raw, true);
    return is_array($body) ? $body : null;
}

function kth_handle(): void
{
    if (!kth_origin_ok()) {
        kth_json(403, ['error' => 'origin']);
        return;
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    try {
        $pdo = kth_db();
    } catch (Throwable $error) {
        kth_json(503, ['error' => 'unavailable']);
        return;
    }
    kth_login_cookie();
    try {
        if ($method === 'GET') {
            $sessionId = kth_session_id($_GET['sessionId'] ?? null);
            if ($sessionId === null) {
                kth_json(400, ['error' => 'session']);
                return;
            }
            kth_json(200, kth_load($pdo, $sessionId));
            return;
        }
        if ($method !== 'POST') {
            kth_json(405, ['error' => 'method']);
            return;
        }
        $body = kth_read_body();
        if ($body === null) {
            kth_json(400, ['error' => 'body']);
            return;
        }
        $sessionId = kth_session_id($body['sessionId'] ?? null);
        if ($sessionId === null) {
            kth_json(400, ['error' => 'session']);
            return;
        }
        $action = $body['action'] ?? '';
        if ($action === 'add') {
            $fields = kth_parse_post($body['post'] ?? null, false);
            if ($fields === null) {
                kth_json(400, ['error' => 'image']);
                return;
            }
            kth_insert_post($pdo, $sessionId, $fields);
            kth_json(200, kth_load($pdo, $sessionId));
            return;
        }
        if ($action === 'import') {
            $posts = $body['posts'] ?? null;
            if (!is_array($posts) || count($posts) > 40) {
                kth_json(400, ['error' => 'post']);
                return;
            }
            $parsed = [];
            foreach ($posts as $post) {
                $fields = kth_parse_post($post, true);
                if ($fields === null) {
                    kth_json(400, ['error' => 'image']);
                    return;
                }
                $parsed[] = $fields;
            }
            $pdo->beginTransaction();
            try {
                foreach ($parsed as $fields) {
                    kth_insert_post($pdo, $sessionId, $fields);
                }
                $pdo->commit();
            } catch (Throwable $error) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $error;
            }
            kth_json(200, kth_load($pdo, $sessionId));
            return;
        }
        if ($action === 'comment') {
            $postId = kth_id($body['postId'] ?? null);
            if ($postId === null) {
                kth_json(400, ['error' => 'post']);
                return;
            }
            if (!isset($body['comment']) || !is_string($body['comment'])) {
                kth_json(400, ['error' => 'comment']);
                return;
            }
            $comment = kth_clip($body['comment'], 2000);
            if ($comment === '') {
                kth_json(400, ['error' => 'comment']);
                return;
            }
            if (!kth_save_comment($pdo, $sessionId, $postId, $comment)) {
                kth_json(404, ['error' => 'post']);
                return;
            }
            kth_json(200, kth_load($pdo, $sessionId));
            return;
        }
        if ($action === 'grade') {
            $status = $body['status'] ?? '';
            if ($status !== 'pass' && $status !== 'fail') {
                kth_json(400, ['error' => 'grade']);
                return;
            }
            $comment = '';
            if (array_key_exists('comment', $body) && $body['comment'] !== null) {
                if (!is_string($body['comment'])) {
                    kth_json(400, ['error' => 'comment']);
                    return;
                }
                $comment = kth_clip($body['comment'], 2000);
            }
            $postId = null;
            if (array_key_exists('postId', $body) && $body['postId'] !== null && $body['postId'] !== '') {
                $postId = kth_id($body['postId']);
                if ($postId === null) {
                    kth_json(400, ['error' => 'post']);
                    return;
                }
            }
            kth_apply_grade($pdo, $sessionId, $status, $comment, $postId);
            kth_json(200, kth_load($pdo, $sessionId));
            return;
        }
        if ($action === 'deleteTest') {
            $prefix = kth_test_prefix($body['prefix'] ?? null);
            if ($prefix === null) {
                kth_json(400, ['error' => 'prefix']);
                return;
            }
            kth_delete_test($pdo, $sessionId, $prefix);
            kth_json(200, kth_load($pdo, $sessionId));
            return;
        }
        kth_json(400, ['error' => 'action']);
    } catch (Throwable $error) {
        kth_json(503, ['error' => 'unavailable']);
    }
}

function kth_fail(string $message): int
{
    fwrite(STDERR, "self-test failed: {$message}\n");
    return 1;
}

function kth_self_test(): int
{
    $path = sys_get_temp_dir() . '/kids-lms-thread-' . getmypid() . '.sqlite';
    putenv('KIDS_LMS_DB=' . $path);
    $image = 'data:image/png;base64,iVBORw0KGgo=';
    try {
        if (kth_session_id('session-2') !== 'session-2') {
            return kth_fail('session');
        }
        if (kth_session_id('session-intro') !== 'session-intro') {
            return kth_fail('session intro');
        }
        if (kth_session_id('nope') !== null || kth_session_id('session-2;drop') !== null) {
            return kth_fail('session rejected');
        }
        if (kth_image('https://example.test/a.png') !== null) {
            return kth_fail('image url');
        }
        if (kth_image($image) !== $image) {
            return kth_fail('image ok');
        }
        $tooBig = 'data:image/png;base64,' . str_repeat('A', KTH_IMAGE_MAX);
        if (kth_image($tooBig) !== null) {
            return kth_fail('image size');
        }
        $pdo = kth_db();
        $first = kth_parse_post([
            'id' => 'post-a',
            'imageDataUrl' => $image,
            'fileName' => 'a.png',
            'text' => str_repeat('a', 600),
            'createdAt' => '2026-01-01T00:00:00.000Z',
        ], false);
        if ($first === null || strlen($first['text']) !== 500) {
            return kth_fail('clip');
        }
        kth_insert_post($pdo, 'session-2', $first);
        kth_insert_post($pdo, 'session-2', $first);
        $second = kth_parse_post([
            'id' => 'post-b',
            'imageDataUrl' => $image,
            'fileName' => 'b.png',
            'text' => 'second',
            'createdAt' => '2026-01-02T00:00:00.000Z',
        ], false);
        if ($second === null) {
            return kth_fail('parse b');
        }
        kth_insert_post($pdo, 'session-2', $second);
        $loaded = kth_load($pdo, 'session-2');
        if (count($loaded['posts']) !== 2 || $loaded['posts'][0]['id'] !== 'post-a') {
            return kth_fail('order');
        }
        if ($loaded['grade'] !== null) {
            return kth_fail('grade empty');
        }
        if (!kth_save_comment($pdo, 'session-2', 'post-a', 'Nhận xét')) {
            return kth_fail('comment');
        }
        if (kth_save_comment($pdo, 'session-2', 'missing', 'x')) {
            return kth_fail('comment missing');
        }
        kth_apply_grade($pdo, 'session-2', 'pass', 'Đạt rồi', null);
        $loaded = kth_load($pdo, 'session-2');
        if (($loaded['grade']['status'] ?? '') !== 'pass') {
            return kth_fail('grade');
        }
        if (($loaded['posts'][1]['teacherComment'] ?? '') !== 'Đạt rồi') {
            return kth_fail('grade latest');
        }
        if (($loaded['posts'][0]['teacherComment'] ?? '') !== 'Nhận xét') {
            return kth_fail('kept comment');
        }
        kth_apply_grade($pdo, 'session-2', 'fail', '   ', 'post-a');
        $loaded = kth_load($pdo, 'session-2');
        if (($loaded['grade']['status'] ?? '') !== 'fail') {
            return kth_fail('fail');
        }
        if (($loaded['posts'][0]['teacherComment'] ?? '') !== 'Nhận xét') {
            return kth_fail('empty grade');
        }
        $overwrite = kth_parse_post([
            'id' => 'post-a',
            'imageDataUrl' => $image,
            'fileName' => 'changed.png',
            'text' => 'changed',
            'createdAt' => '2026-01-01T00:00:00.000Z',
            'teacherComment' => 'nope',
        ], true);
        if ($overwrite === null) {
            return kth_fail('parse overwrite');
        }
        kth_insert_post($pdo, 'session-2', $overwrite);
        $imported = kth_parse_post([
            'id' => 'test-new',
            'imageDataUrl' => $image,
            'fileName' => 'n.png',
            'text' => 'imported',
            'createdAt' => '2026-01-03T00:00:00.000Z',
            'teacherComment' => 'from browser',
        ], true);
        if ($imported === null) {
            return kth_fail('parse import');
        }
        kth_insert_post($pdo, 'session-2', $imported);
        $loaded = kth_load($pdo, 'session-2');
        if (($loaded['posts'][0]['text'] ?? '') === 'changed' || ($loaded['posts'][0]['fileName'] ?? '') === 'changed.png') {
            return kth_fail('overwrite');
        }
        $found = false;
        foreach ($loaded['posts'] as $post) {
            if ($post['id'] === 'test-new' && ($post['teacherComment'] ?? '') === 'from browser') {
                $found = true;
            }
        }
        if (!$found) {
            return kth_fail('import');
        }
        if (kth_test_prefix('nope-') !== null || kth_test_prefix('test') !== null || kth_test_prefix('test-%') !== null) {
            return kth_fail('prefix');
        }
        if (kth_test_prefix('test-') !== 'test-') {
            return kth_fail('prefix ok');
        }
        kth_delete_test($pdo, 'session-2', 'test-');
        $loaded = kth_load($pdo, 'session-2');
        if (count($loaded['posts']) !== 2) {
            return kth_fail('delete kept');
        }
        foreach ($loaded['posts'] as $post) {
            if (strncmp((string) $post['id'], 'test-', 5) === 0) {
                return kth_fail('delete');
            }
        }
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('submissions', $tables, true)) {
            return kth_fail('submissions');
        }
        fwrite(STDOUT, "self-test ok\n");
        return 0;
    } catch (Throwable $error) {
        fwrite(STDERR, "self-test failed\n");
        return 1;
    } finally {
        @unlink($path);
    }
}

if (PHP_SAPI === 'cli') {
    exit(($argv[1] ?? '') === 'self-test' ? kth_self_test() : 1);
}

kth_handle();
