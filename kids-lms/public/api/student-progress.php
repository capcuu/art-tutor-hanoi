<?php
/**
 * Sample-student progress for the temporary Kids LMS.
 *
 * There is one student, "sample", and every request is that student
 * (auto-login). Session 1 submit stores the quiz plus the already-generated
 * guidance. Session 2 reads it back. This script never calls Gemini and
 * never reads the API key.
 *
 * Database file (outside the web root):
 *   /home1/zmuxibmy/.secrets/kids-lms.sqlite
 *
 * Reset the sample submission from SSH:
 *   sqlite3 /home1/zmuxibmy/.secrets/kids-lms.sqlite \
 *     "DELETE FROM submissions WHERE student_id='sample';"
 */
declare(strict_types=1);

const KDB_STUDENT_ID = 'sample';
const KDB_NAME_VI = 'Học sinh mẫu';
const KDB_NAME_EN = 'Sample student';

function kdb_path(): string
{
    if (PHP_SAPI === 'cli') {
        $override = getenv('KIDS_LMS_DB');
        if (is_string($override) && $override !== '') {
            return $override;
        }
    }
    return '/home1/zmuxibmy/.secrets/kids-lms.sqlite';
}

function kdb_origin_ok(): bool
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

function kdb_json(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
}

function kdb_login_cookie(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    setcookie('kids_lms_student', KDB_STUDENT_ID, [
        'expires' => time() + 86400 * 365,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function kdb(): PDO
{
    $path = kdb_path();
    $dir = dirname($path);
    if (!is_dir($dir)) {
        mkdir($dir, 0700, true);
    }
    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS students (
            id TEXT PRIMARY KEY,
            name_vi TEXT NOT NULL,
            name_en TEXT NOT NULL,
            created_at TEXT NOT NULL
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS submissions (
            student_id TEXT NOT NULL,
            session_id TEXT NOT NULL,
            description TEXT NOT NULL,
            quiz_answers TEXT NOT NULL,
            guidance_source TEXT NOT NULL,
            guidance_json TEXT NOT NULL,
            updated_at TEXT NOT NULL,
            PRIMARY KEY (student_id, session_id)
        )'
    );
    $insert = $pdo->prepare(
        'INSERT OR IGNORE INTO students (id, name_vi, name_en, created_at) VALUES (?, ?, ?, ?)'
    );
    $insert->execute([KDB_STUDENT_ID, KDB_NAME_VI, KDB_NAME_EN, gmdate('c')]);
    @chmod($path, 0600);
    return $pdo;
}

/** @return array{id: string, nameVi: string, nameEn: string} */
function kdb_student(): array
{
    return [
        'id' => KDB_STUDENT_ID,
        'nameVi' => KDB_NAME_VI,
        'nameEn' => KDB_NAME_EN,
    ];
}

function kdb_clip(mixed $value, int $max): string
{
    if (!is_string($value)) {
        return '';
    }
    $text = trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '');
    return function_exists('mb_substr') ? mb_substr($text, 0, $max) : substr($text, 0, $max);
}

/** @return array<string, string|int>|null */
function kdb_quiz(mixed $value): ?array
{
    if (!is_array($value)) {
        return null;
    }
    $out = [];
    foreach (['q1', 'q2', 'q3'] as $key) {
        if (!array_key_exists($key, $value)) {
            continue;
        }
        $num = $value[$key];
        if (!is_int($num) || $num < 0 || $num > 20) {
            return null;
        }
        $out[$key] = $num;
    }
    foreach (['q1Other' => 60, 'q2Other' => 60, 'q3Other' => 60, 'q4Text' => 500, 'q5Text' => 500] as $key => $max) {
        if (!array_key_exists($key, $value)) {
            continue;
        }
        if (!is_string($value[$key])) {
            return null;
        }
        $out[$key] = kdb_clip($value[$key], $max);
    }
    return $out;
}

/** @return array{source: string, paragraphs: list<array{vi: string, en: string}>}|null */
function kdb_guidance(mixed $value): ?array
{
    if (!is_array($value)) {
        return null;
    }
    $source = $value['source'] ?? '';
    if ($source !== 'gemini' && $source !== 'template') {
        return null;
    }
    $paragraphs = $value['paragraphs'] ?? null;
    if (!is_array($paragraphs) || count($paragraphs) < 1 || count($paragraphs) > 4) {
        return null;
    }
    $clean = [];
    foreach ($paragraphs as $paragraph) {
        if (!is_array($paragraph)) {
            return null;
        }
        $vi = kdb_clip($paragraph['vi'] ?? '', 2000);
        $en = kdb_clip($paragraph['en'] ?? '', 2000);
        if ($vi === '' || $en === '') {
            return null;
        }
        $clean[] = ['vi' => $vi, 'en' => $en];
    }
    return ['source' => $source, 'paragraphs' => $clean];
}

/** @return array<string, mixed>|null */
function kdb_load(PDO $pdo): ?array
{
    $stmt = $pdo->prepare(
        'SELECT description, quiz_answers, guidance_source, guidance_json, updated_at
         FROM submissions WHERE student_id = ? AND session_id = ?'
    );
    $stmt->execute([KDB_STUDENT_ID, 'session-1']);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!is_array($row)) {
        return null;
    }
    $quiz = json_decode((string) $row['quiz_answers'], true);
    $paragraphs = json_decode((string) $row['guidance_json'], true);
    $guidance = kdb_guidance([
        'source' => $row['guidance_source'],
        'paragraphs' => $paragraphs,
    ]);
    if ($guidance === null || !is_array($quiz)) {
        return null;
    }
    return [
        'sessionId' => 'session-1',
        'description' => (string) $row['description'],
        'quizAnswers' => $quiz,
        'guidance' => $guidance,
        'updatedAt' => (string) $row['updated_at'],
    ];
}

function kdb_save(PDO $pdo, string $description, array $quiz, array $guidance): void
{
    $stmt = $pdo->prepare(
        'INSERT INTO submissions (
            student_id, session_id, description, quiz_answers, guidance_source, guidance_json, updated_at
         ) VALUES (?, ?, ?, ?, ?, ?, ?)
         ON CONFLICT(student_id, session_id) DO UPDATE SET
            description = excluded.description,
            quiz_answers = excluded.quiz_answers,
            guidance_source = excluded.guidance_source,
            guidance_json = excluded.guidance_json,
            updated_at = excluded.updated_at'
    );
    $stmt->execute([
        KDB_STUDENT_ID,
        'session-1',
        $description,
        json_encode($quiz, JSON_UNESCAPED_UNICODE),
        $guidance['source'],
        json_encode($guidance['paragraphs'], JSON_UNESCAPED_UNICODE),
        gmdate('c'),
    ]);
}

function kdb_handle(): void
{
    if (!kdb_origin_ok()) {
        kdb_json(403, ['error' => 'origin']);
        return;
    }
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    try {
        $pdo = kdb();
    } catch (Throwable $error) {
        kdb_json(503, ['error' => 'unavailable']);
        return;
    }
    kdb_login_cookie();
    if ($method === 'GET') {
        kdb_json(200, [
            'student' => kdb_student(),
            'submission' => kdb_load($pdo),
        ]);
        return;
    }
    if ($method !== 'POST') {
        kdb_json(405, ['error' => 'method']);
        return;
    }
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || strlen($raw) > 20000) {
        kdb_json(400, ['error' => 'body']);
        return;
    }
    $body = json_decode($raw, true);
    if (!is_array($body)) {
        kdb_json(400, ['error' => 'body']);
        return;
    }
    $quiz = kdb_quiz($body['quizAnswers'] ?? null);
    $guidance = kdb_guidance($body['guidance'] ?? null);
    if ($quiz === null || $guidance === null) {
        kdb_json(400, ['error' => 'submission']);
        return;
    }
    $description = kdb_clip($body['description'] ?? '', 2000);
    try {
        kdb_save($pdo, $description, $quiz, $guidance);
        kdb_json(200, [
            'student' => kdb_student(),
            'submission' => kdb_load($pdo),
        ]);
    } catch (Throwable $error) {
        kdb_json(503, ['error' => 'unavailable']);
    }
}

function kdb_self_test(): int
{
    $path = sys_get_temp_dir() . '/kids-lms-selftest-' . getmypid() . '.sqlite';
    putenv('KIDS_LMS_DB=' . $path);
    try {
        $pdo = kdb();
        $quiz = ['q1' => 0, 'q3' => 0, 'q4Text' => 'kéo gỗ', 'q5Text' => 'rừng'];
        $guidance = [
            'source' => 'template',
            'paragraphs' => [
                ['vi' => 'Gợi ý cho Voi trong rừng.', 'en' => 'Notes for an Elephant in the forest.'],
            ],
        ];
        kdb_save($pdo, 'kéo gỗ', $quiz, $guidance);
        $loaded = kdb_load($pdo);
        if ($loaded === null || $loaded['guidance']['source'] !== 'template') {
            fwrite(STDERR, "save/load failed\n");
            return 1;
        }
        if (($loaded['quizAnswers']['q3'] ?? null) !== 0) {
            fwrite(STDERR, "quiz not stored\n");
            return 1;
        }
        if (kdb_guidance(['source' => 'other', 'paragraphs' => $guidance['paragraphs']]) !== null) {
            fwrite(STDERR, "bad source accepted\n");
            return 1;
        }
        fwrite(STDOUT, "self-test ok\n");
        return 0;
    } finally {
        @unlink($path);
    }
}

if (PHP_SAPI === 'cli') {
    exit(($argv[1] ?? '') === 'self-test' ? kdb_self_test() : 1);
}

kdb_handle();
