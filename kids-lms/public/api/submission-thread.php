<?php
/**
 * Submission thread for Kids LMS (session-2 and any later thread session).
 *
 * Same SQLite file as student-progress.php. This script does not read or
 * write the Session 1 submissions table. The sample student row in `students`
 * stays so Session 1 can keep using it.
 *
 * Students sign in with thread_accounts. The cookie stores a random token;
 * the database stores only its SHA-256 hash. Passwords are stored with
 * password_hash() and checked with password_verify().
 *
 * Teacher actions (list, comment, grade, add student, set age group) require a
 * signed-in account whose thread_accounts.role is 'admin' (or 'teacher').
 * A role=teacher parameter from the browser is ignored. The admin account
 * 'teacher' is seeded below with a bcrypt hash only.
 *
 * thread_accounts.age_group is one of 4-7, 8-11, 12-16 (ASCII hyphen).
 *
 * Database file (outside the web root):
 *   /home1/zmuxibmy/.secrets/kids-lms.sqlite
 */
declare(strict_types=1);

const KTH_SAMPLE_STUDENT_ID = 'sample';
const KTH_NAME_VI = 'Học sinh mẫu';
const KTH_NAME_EN = 'Sample student';
const KTH_THREAD_COOKIE = 'kids_lms_thread';
const KTH_SESSION_TTL = 86400 * 30;
const KTH_IMAGE_MAX = 9437184; // ~9MB data URL (a 6MB file after base64)
const KTH_IMAGES_MAX = 8;
const KTH_BODY_MAX = 67108864; // ~64MB: several images, or a browser cache import
const KTH_TEST_POST_A = '5d9072e0-cc4f-446c-939c-4794b3e9895a';
const KTH_TEST_POST_B = 'c32876d0-6afe-4fae-a73a-f2cd2308c000';
const KTH_TEST_GRADE_AT = '2026-12-16T05:43:57+00:00';
const KTH_CLEANUP_MIGRATION = 'thread_cleanup_test_posts_20261216';
const KTH_CLAIM_MIGRATION = 'claim_sample_thread_for_test';
const KTH_VERIFY_POST = 'b2f69de2-60d6-4460-9aba-92fef1e73d8a';
const KTH_VERIFY_GRADE_AT = '2026-12-16T06:20:15+00:00';
const KTH_CLEANUP2_MIGRATION = 'thread_cleanup_verify_post_20261216';
const KTH_ADMIN_USERNAME = 'teacher';
const KTH_ADMIN_DISPLAY_NAME = 'Giáo viên';
/** bcrypt hash of the admin password (never the plaintext). */
const KTH_ADMIN_PASSWORD_HASH = '$2y$10$QSn3NJCTdScDij1Dc1IjJedCGyKhb8XnmYcSMKmm66PpW7/pAviL.';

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

function kth_https(): bool
{
    return !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
}

function kth_json(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    echo $json === false ? '{"error":"unavailable"}' : $json;
}

/** @return array{0:int,1:array<string,mixed>} */
function kth_result(int $status, array $body): array
{
    return [$status, $body];
}

function kth_issue_cookie(string $token, int $expires): void
{
    $_COOKIE[KTH_THREAD_COOKIE] = $token;
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    setcookie(KTH_THREAD_COOKIE, $token, [
        'expires' => $expires,
        'path' => '/',
        'secure' => kth_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function kth_clear_cookie(): void
{
    unset($_COOKIE[KTH_THREAD_COOKIE]);
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    setcookie(KTH_THREAD_COOKIE, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'secure' => kth_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function kth_cookie_token(): ?string
{
    $token = $_COOKIE[KTH_THREAD_COOKIE] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    return $token;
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
    kth_schema($pdo);
    $insert = $pdo->prepare(
        'INSERT OR IGNORE INTO students (id, name_vi, name_en, created_at) VALUES (?, ?, ?, ?)'
    );
    $insert->execute([KTH_SAMPLE_STUDENT_ID, KTH_NAME_VI, KTH_NAME_EN, gmdate('c')]);
    kth_cleanup_test_posts($pdo);
    kth_cleanup_verify_post($pdo);
    kth_ensure_test_account($pdo);
    kth_ensure_admin_account($pdo);
    kth_ensure_session1_answers_table($pdo);
    kth_ensure_session1_guidance_column($pdo);
    @chmod($path, 0600);
    return $pdo;
}

function kth_schema(PDO $pdo): void
{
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
            teacher_comment_at TEXT,
            images_json TEXT,
            teacher_images_json TEXT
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
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS kids_migrations (
            name TEXT PRIMARY KEY,
            applied_at TEXT NOT NULL
        )'
    );
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS thread_accounts (
            id TEXT PRIMARY KEY,
            username TEXT NOT NULL COLLATE NOCASE,
            password_hash TEXT NOT NULL,
            display_name TEXT NOT NULL,
            created_at TEXT NOT NULL,
            age_group TEXT NOT NULL DEFAULT \'4-7\',
            media_consent TEXT,
            media_consent_at TEXT
        )'
    );
    $pdo->exec(
        'CREATE UNIQUE INDEX IF NOT EXISTS thread_accounts_username
         ON thread_accounts (username COLLATE NOCASE)'
    );
    kth_ensure_age_group_column($pdo);
    kth_ensure_media_consent_columns($pdo);
    kth_ensure_thread_image_columns($pdo);
    kth_ensure_role_column($pdo);
    kth_ensure_thread_grades_comment_columns($pdo);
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
}

/** Per-student Session 1 quiz answers (saved per student; visible to the student and teacher). */
function kth_ensure_session1_answers_table(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS session1_answers (
            student_id TEXT PRIMARY KEY,
            answers_json TEXT NOT NULL,
            updated_at TEXT NOT NULL
        )'
    );
}

/** Add guidance_json (Session 2 Gemini guidance) to session1_answers. Never drops rows. */
function kth_ensure_session1_guidance_column(PDO $pdo): void
{
    $info = $pdo->query('PRAGMA table_info(session1_answers)');
    $rows = $info === false ? [] : $info->fetchAll();
    foreach ($rows as $row) {
        if (is_array($row) && ($row['name'] ?? '') === 'guidance_json') {
            return;
        }
    }
    $pdo->exec('ALTER TABLE session1_answers ADD COLUMN guidance_json TEXT');
}

/**
 * Validate Session 2 guidance: { source: gemini|template, paragraphs: [{vi, en}, ...], generatedAt? }.
 * Returns the normalized guidance or null when invalid.
 *
 * @return array<string, mixed>|null
 */
function kth_session1_guidance(mixed $value): ?array
{
    if (!is_array($value) || ($value !== [] && array_is_list($value))) {
        return null;
    }
    $source = $value['source'] ?? null;
    if ($source !== 'gemini' && $source !== 'template') {
        return null;
    }
    $paragraphs = $value['paragraphs'] ?? null;
    if (!is_array($paragraphs) || !array_is_list($paragraphs) || count($paragraphs) < 1 || count($paragraphs) > 12) {
        return null;
    }
    $out = [];
    foreach ($paragraphs as $paragraph) {
        if (!is_array($paragraph)) {
            return null;
        }
        $vi = $paragraph['vi'] ?? null;
        $en = $paragraph['en'] ?? null;
        if (!is_string($vi) || !is_string($en)) {
            return null;
        }
        $vi = trim($vi);
        $en = trim($en);
        if ($vi === '' || $en === '' || strlen($vi) > 6000 || strlen($en) > 6000) {
            return null;
        }
        $out[] = ['vi' => $vi, 'en' => $en];
    }
    $result = ['source' => $source, 'paragraphs' => $out];
    $generatedAt = $value['generatedAt'] ?? null;
    if (is_string($generatedAt) && $generatedAt !== '' && strlen($generatedAt) <= 40) {
        $result['generatedAt'] = $generatedAt;
    }
    return $result;
}

/** @return array<string, mixed>|null */
function kth_decode_session1_guidance(mixed $json): ?array
{
    if (!is_string($json) || $json === '') {
        return null;
    }
    return kth_session1_guidance(json_decode($json, true));
}

/** Save guidance for an existing Session 1 row only. Returns false when the student has no saved answers. */
function kth_save_session1_guidance(PDO $pdo, string $studentId, array $guidance): bool
{
    $stmt = $pdo->prepare('UPDATE session1_answers SET guidance_json = ? WHERE student_id = ?');
    $stmt->execute([json_encode($guidance, JSON_UNESCAPED_UNICODE), $studentId]);
    $check = $pdo->prepare('SELECT 1 FROM session1_answers WHERE student_id = ?');
    $check->execute([$studentId]);
    return $check->fetchColumn() !== false;
}

/** Add age_group on databases created before that column. Never drops rows. */
function kth_ensure_age_group_column(PDO $pdo): void
{
    $info = $pdo->query('PRAGMA table_info(thread_accounts)');
    $rows = $info === false ? [] : $info->fetchAll();
    foreach ($rows as $row) {
        if (is_array($row) && ($row['name'] ?? '') === 'age_group') {
            return;
        }
    }
    $pdo->exec(
        "ALTER TABLE thread_accounts ADD COLUMN age_group TEXT NOT NULL DEFAULT '4-7'"
    );
}

/** Add media consent columns on databases created before them. Never drops rows. */
function kth_ensure_media_consent_columns(PDO $pdo): void
{
    $info = $pdo->query('PRAGMA table_info(thread_accounts)');
    $rows = $info === false ? [] : $info->fetchAll();
    $names = [];
    foreach ($rows as $row) {
        if (is_array($row) && isset($row['name']) && is_string($row['name'])) {
            $names[$row['name']] = true;
        }
    }
    if (!isset($names['media_consent'])) {
        $pdo->exec('ALTER TABLE thread_accounts ADD COLUMN media_consent TEXT');
    }
    if (!isset($names['media_consent_at'])) {
        $pdo->exec('ALTER TABLE thread_accounts ADD COLUMN media_consent_at TEXT');
    }
}

/** Add JSON image columns on databases created before them. Never drops rows. */
function kth_ensure_thread_image_columns(PDO $pdo): void
{
    $info = $pdo->query('PRAGMA table_info(thread_posts)');
    $rows = $info === false ? [] : $info->fetchAll();
    $names = [];
    foreach ($rows as $row) {
        if (is_array($row) && isset($row['name']) && is_string($row['name'])) {
            $names[$row['name']] = true;
        }
    }
    if (!isset($names['images_json'])) {
        $pdo->exec('ALTER TABLE thread_posts ADD COLUMN images_json TEXT');
    }
    if (!isset($names['teacher_images_json'])) {
        $pdo->exec('ALTER TABLE thread_posts ADD COLUMN teacher_images_json TEXT');
    }
}

/** Add role on databases created before it. Never drops rows. */
function kth_ensure_role_column(PDO $pdo): void
{
    $info = $pdo->query('PRAGMA table_info(thread_accounts)');
    $rows = $info === false ? [] : $info->fetchAll();
    foreach ($rows as $row) {
        if (is_array($row) && ($row['name'] ?? '') === 'role') {
            return;
        }
    }
    $pdo->exec(
        "ALTER TABLE thread_accounts ADD COLUMN role TEXT NOT NULL DEFAULT 'student'"
    );
}

/** Add grade comment columns on thread_grades for databases created before them. Never drops rows. */
function kth_ensure_thread_grades_comment_columns(PDO $pdo): void
{
    $info = $pdo->query('PRAGMA table_info(thread_grades)');
    $rows = $info === false ? [] : $info->fetchAll();
    $names = [];
    foreach ($rows as $row) {
        if (is_array($row) && isset($row['name']) && is_string($row['name'])) {
            $names[$row['name']] = true;
        }
    }
    if (!isset($names['comment'])) {
        $pdo->exec("ALTER TABLE thread_grades ADD COLUMN comment TEXT NOT NULL DEFAULT ''");
    }
    if (!isset($names['comment_updated_at'])) {
        $pdo->exec('ALTER TABLE thread_grades ADD COLUMN comment_updated_at TEXT');
    }
}

/**
 * Make sure the admin account 'teacher' exists with role 'admin' and the
 * configured bcrypt hash. Idempotent: only writes when something differs.
 */
function kth_ensure_admin_account(PDO $pdo): void
{
    $stmt = $pdo->prepare(
        'SELECT id, password_hash, display_name, role FROM thread_accounts WHERE username = ?'
    );
    $stmt->execute([KTH_ADMIN_USERNAME]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        $insert = $pdo->prepare(
            "INSERT INTO thread_accounts (id, username, password_hash, display_name, created_at, age_group, role)
             VALUES (?, ?, ?, ?, ?, '4-7', 'admin')"
        );
        try {
            $insert->execute([
                bin2hex(random_bytes(16)),
                KTH_ADMIN_USERNAME,
                KTH_ADMIN_PASSWORD_HASH,
                KTH_ADMIN_DISPLAY_NAME,
                gmdate('c'),
            ]);
        } catch (PDOException $error) {
            if (!str_contains($error->getMessage(), 'UNIQUE')) {
                throw $error;
            }
        }
        return;
    }
    if (($row['role'] ?? '') !== 'admin' || ($row['password_hash'] ?? '') !== KTH_ADMIN_PASSWORD_HASH) {
        $update = $pdo->prepare(
            "UPDATE thread_accounts SET role = 'admin', password_hash = ? WHERE id = ?"
        );
        $update->execute([KTH_ADMIN_PASSWORD_HASH, (string) $row['id']]);
    }
    if (trim((string) ($row['display_name'] ?? '')) === '') {
        $update = $pdo->prepare('UPDATE thread_accounts SET display_name = ? WHERE id = ?');
        $update->execute([KTH_ADMIN_DISPLAY_NAME, (string) $row['id']]);
    }
}

/** Public role: 'admin' for admin/teacher accounts, otherwise 'student'. */
function kth_public_role(mixed $value): string
{
    return ($value === 'admin' || $value === 'teacher') ? 'admin' : 'student';
}

/** True when the signed-in cookie belongs to an admin/teacher account. */
function kth_current_is_admin(PDO $pdo): bool
{
    $account = kth_current_account($pdo);
    return $account !== null && ($account['role'] ?? 'student') === 'admin';
}

/** SQL fragment: thread_accounts rows that are students (not admin/teacher). */
function kth_student_only_sql(string $alias = ''): string
{
    $p = $alias === '' ? '' : $alias . '.';
    return "COALESCE({$p}role, 'student') NOT IN ('admin', 'teacher') AND {$p}username <> 'teacher' COLLATE NOCASE";
}

function kth_media_consent(mixed $value): ?string
{
    if ($value === 'agree' || $value === 'disagree') {
        return $value;
    }
    return null;
}

function kth_migration_applied(PDO $pdo, string $name): bool
{
    $stmt = $pdo->prepare('SELECT 1 FROM kids_migrations WHERE name = ?');
    $stmt->execute([$name]);
    return $stmt->fetchColumn() !== false;
}

function kth_mark_migration(PDO $pdo, string $name): void
{
    $stmt = $pdo->prepare(
        'INSERT OR IGNORE INTO kids_migrations (name, applied_at) VALUES (?, ?)'
    );
    $stmt->execute([$name, gmdate('c')]);
}

function kth_blocked_post(string $id): bool
{
    return $id === KTH_TEST_POST_A || $id === KTH_TEST_POST_B;
}

/** One-time removal of the two agreed trial posts and the trial fail mark. */
function kth_cleanup_test_posts(PDO $pdo): void
{
    if (kth_migration_applied($pdo, KTH_CLEANUP_MIGRATION)) {
        return;
    }
    $pdo->beginTransaction();
    try {
        if (!kth_migration_applied($pdo, KTH_CLEANUP_MIGRATION)) {
            $deletePosts = $pdo->prepare(
                'DELETE FROM thread_posts WHERE session_id = ? AND id IN (?, ?)'
            );
            $deletePosts->execute(['session-2', KTH_TEST_POST_A, KTH_TEST_POST_B]);
            $deleteGrade = $pdo->prepare(
                'DELETE FROM thread_grades
                 WHERE student_id = ? AND session_id = ? AND graded_at = ?'
            );
            $deleteGrade->execute([KTH_SAMPLE_STUDENT_ID, 'session-2', KTH_TEST_GRADE_AT]);
            kth_mark_migration($pdo, KTH_CLEANUP_MIGRATION);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

/** One-time removal of the verification entry "TEST grok verify login" and its trial pass mark. */
function kth_cleanup_verify_post(PDO $pdo): void
{
    if (kth_migration_applied($pdo, KTH_CLEANUP2_MIGRATION)) {
        return;
    }
    $pdo->beginTransaction();
    try {
        if (!kth_migration_applied($pdo, KTH_CLEANUP2_MIGRATION)) {
            $deletePost = $pdo->prepare(
                "DELETE FROM thread_posts WHERE session_id = ? AND id = ? AND text LIKE 'TEST grok verify login%'"
            );
            $deletePost->execute(['session-2', KTH_VERIFY_POST]);
            $deleteGrade = $pdo->prepare(
                "DELETE FROM thread_grades
                 WHERE session_id = ? AND graded_at = ? AND status = 'pass'
                   AND student_id IN (SELECT id FROM thread_accounts WHERE username = 'test' COLLATE NOCASE)"
            );
            $deleteGrade->execute(['session-2', KTH_VERIFY_GRADE_AT]);
            kth_mark_migration($pdo, KTH_CLEANUP2_MIGRATION);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function kth_ensure_test_account(PDO $pdo): void
{
    $existing = kth_account_row($pdo, 'test');
    if ($existing !== null) {
        return;
    }
    $hash = password_hash('test', PASSWORD_DEFAULT);
    if (!is_string($hash) || $hash === '') {
        throw new RuntimeException('password hash failed');
    }
    $stmt = $pdo->prepare(
        'INSERT INTO thread_accounts (id, username, password_hash, display_name, created_at, age_group)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    try {
        $stmt->execute([bin2hex(random_bytes(16)), 'test', $hash, 'test', gmdate('c'), '4-7']);
    } catch (PDOException $error) {
        if (!str_contains($error->getMessage(), 'UNIQUE')) {
            throw $error;
        }
    }
}

/**
 * Move leftover sample-student thread rows onto the test account once.
 * Skips the two trial post ids and does not keep the trial fail mark.
 *
 * @param array{id: string, username: string, displayName: string} $account
 */
function kth_claim_sample_for_test(PDO $pdo, array $account): void
{
    if (strcasecmp($account['username'], 'test') !== 0) {
        return;
    }
    if (kth_migration_applied($pdo, KTH_CLAIM_MIGRATION)) {
        return;
    }
    $pdo->beginTransaction();
    try {
        if (!kth_migration_applied($pdo, KTH_CLAIM_MIGRATION)) {
            $movePosts = $pdo->prepare(
                'UPDATE thread_posts
                 SET student_id = ?
                 WHERE student_id = ? AND id NOT IN (?, ?)'
            );
            $movePosts->execute([
                $account['id'],
                KTH_SAMPLE_STUDENT_ID,
                KTH_TEST_POST_A,
                KTH_TEST_POST_B,
            ]);
            $grades = $pdo->prepare(
                'SELECT session_id, status, graded_at FROM thread_grades WHERE student_id = ?'
            );
            $grades->execute([KTH_SAMPLE_STUDENT_ID]);
            $gradeRows = $grades->fetchAll();
            $hasGrade = $pdo->prepare(
                'SELECT 1 FROM thread_grades WHERE student_id = ? AND session_id = ?'
            );
            $insertGrade = $pdo->prepare(
                'INSERT OR IGNORE INTO thread_grades (student_id, session_id, status, graded_at)
                 VALUES (?, ?, ?, ?)'
            );
            $deleteGrade = $pdo->prepare(
                'DELETE FROM thread_grades WHERE student_id = ? AND session_id = ?'
            );
            foreach ($gradeRows as $gradeRow) {
                if (!is_array($gradeRow)) {
                    continue;
                }
                $sessionId = (string) $gradeRow['session_id'];
                $gradedAt = (string) $gradeRow['graded_at'];
                $status = (string) $gradeRow['status'];
                $isTrial = $sessionId === 'session-2' && $gradedAt === KTH_TEST_GRADE_AT;
                if (!$isTrial && ($status === 'pass' || $status === 'fail')) {
                    $hasGrade->execute([$account['id'], $sessionId]);
                    if ($hasGrade->fetchColumn() === false) {
                        $insertGrade->execute([$account['id'], $sessionId, $status, $gradedAt]);
                    }
                }
                $deleteGrade->execute([KTH_SAMPLE_STUDENT_ID, $sessionId]);
            }
            kth_mark_migration($pdo, KTH_CLAIM_MIGRATION);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

/** @return array<string, mixed>|null */
function kth_account_row(PDO $pdo, string $username): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, username, password_hash, display_name, age_group, media_consent, media_consent_at, role
         FROM thread_accounts WHERE username = ?'
    );
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    return is_array($row) ? $row : null;
}

function kth_age_group(mixed $value): ?string
{
    if ($value === '4-7' || $value === '8-11' || $value === '12-16') {
        return $value;
    }
    return null;
}

/**
 * @param array<string, mixed> $row
 * @return array{id: string, username: string, displayName: string, age_group: string, mediaConsent: ?string, mediaConsentAt: ?string, role: string}
 */
function kth_public_account(array $row): array
{
    $username = (string) ($row['username'] ?? '');
    $display = '';
    if (isset($row['displayName']) && is_string($row['displayName'])) {
        $display = trim($row['displayName']);
    } elseif (isset($row['display_name']) && is_string($row['display_name'])) {
        $display = trim($row['display_name']);
    }
    if ($display === '') {
        $display = $username;
    }
    $age = kth_age_group($row['age_group'] ?? null);
    $consent = kth_media_consent($row['mediaConsent'] ?? $row['media_consent'] ?? null);
    $consentAt = null;
    if ($consent !== null) {
        if (isset($row['mediaConsentAt']) && is_string($row['mediaConsentAt']) && $row['mediaConsentAt'] !== '') {
            $consentAt = $row['mediaConsentAt'];
        } elseif (isset($row['media_consent_at']) && is_string($row['media_consent_at']) && $row['media_consent_at'] !== '') {
            $consentAt = $row['media_consent_at'];
        }
    }
    return [
        'id' => (string) $row['id'],
        'username' => $username,
        'displayName' => $display,
        'age_group' => $age ?? '4-7',
        'mediaConsent' => $consent,
        'mediaConsentAt' => $consentAt,
        'role' => kth_public_role($row['role'] ?? null),
    ];
}

/** @return array{id: string, username: string, displayName: string, age_group: string, mediaConsent: ?string, mediaConsentAt: ?string, role: string}|null */
function kth_account_by_id(PDO $pdo, string $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT id, username, display_name, age_group, media_consent, media_consent_at, role FROM thread_accounts WHERE id = ?'
    );
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }
    return kth_public_account($row);
}

/** @return array{id: string, username: string, displayName: string}|null */
function kth_login_account(PDO $pdo, string $username, string $password): ?array
{
    $row = kth_account_row($pdo, $username);
    $dummy = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    $hash = is_array($row) ? (string) $row['password_hash'] : $dummy;
    $matches = password_verify($password, $hash);
    if (!is_array($row) || !$matches) {
        return null;
    }
    return kth_public_account($row);
}

function kth_start_session(PDO $pdo, string $accountId): void
{
    $token = bin2hex(random_bytes(32));
    $now = time();
    $expires = $now + KTH_SESSION_TTL;
    $stmt = $pdo->prepare(
        'INSERT INTO thread_sessions (token_hash, account_id, created_at, expires_at)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        hash('sha256', $token),
        $accountId,
        gmdate('c', $now),
        gmdate('c', $expires),
    ]);
    kth_issue_cookie($token, $expires);
}

function kth_logout(PDO $pdo): void
{
    $token = kth_cookie_token();
    if ($token !== null) {
        $stmt = $pdo->prepare('DELETE FROM thread_sessions WHERE token_hash = ?');
        $stmt->execute([hash('sha256', $token)]);
    }
    kth_clear_cookie();
}

/** @return array{id: string, username: string, displayName: string, age_group: string, mediaConsent: ?string, mediaConsentAt: ?string, role: string}|null */
function kth_current_account(PDO $pdo): ?array
{
    $token = kth_cookie_token();
    if ($token === null) {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT a.id, a.username, a.display_name, a.age_group, a.media_consent, a.media_consent_at, a.role
         FROM thread_sessions s
         JOIN thread_accounts a ON a.id = s.account_id
         WHERE s.token_hash = ? AND s.expires_at > ?'
    );
    $stmt->execute([hash('sha256', $token), gmdate('c')]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return null;
    }
    return kth_public_account($row);
}

/** @return array{id: string, username: string, displayName: string}|null */
function kth_require_student(PDO $pdo): ?array
{
    $account = kth_current_account($pdo);
    if ($account === null) {
        return null;
    }
    kth_claim_sample_for_test($pdo, $account);
    return $account;
}

/** @return array{id: string, username: string, displayName: string, age_group: string, mediaConsent: ?string, mediaConsentAt: ?string}|null */
function kth_add_account(PDO $pdo, string $username, string $password, string $displayName, string $ageGroup): ?array
{
    $hash = password_hash($password, PASSWORD_DEFAULT);
    if (!is_string($hash) || $hash === '') {
        throw new RuntimeException('password hash failed');
    }
    $id = bin2hex(random_bytes(16));
    $stmt = $pdo->prepare(
        'INSERT INTO thread_accounts (id, username, password_hash, display_name, created_at, age_group)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    try {
        $stmt->execute([$id, $username, $hash, $displayName, gmdate('c'), $ageGroup]);
    } catch (PDOException $error) {
        if (str_contains($error->getMessage(), 'UNIQUE')) {
            return null;
        }
        throw $error;
    }
    return kth_account_by_id($pdo, $id);
}

/** Reserved account names that can never be created as students. */
function kth_username_reserved(string $username): bool
{
    return strcasecmp($username, KTH_ADMIN_USERNAME) === 0;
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

function kth_username(mixed $value): ?string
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

function kth_password(mixed $value): ?string
{
    if (!is_string($value) || $value === '' || strlen($value) > 200 || str_contains($value, "\0")) {
        return null;
    }
    return $value;
}

function kth_display_name(mixed $value, string $username): string
{
    if (!is_string($value)) {
        return $username;
    }
    $name = kth_clip($value, 80);
    return $name === '' ? $username : $name;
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

/**
 * Parse one image item: a data URL string, or {dataUrl, fileName}.
 *
 * @return array{dataUrl: string, fileName: string}|null
 */
function kth_parse_image_item(mixed $item): ?array
{
    if (is_string($item)) {
        $dataUrl = kth_image($item);
        if ($dataUrl === null) {
            return null;
        }
        return ['dataUrl' => $dataUrl, 'fileName' => ''];
    }
    if (!is_array($item)) {
        return null;
    }
    $dataUrl = kth_image($item['dataUrl'] ?? $item['imageDataUrl'] ?? null);
    if ($dataUrl === null) {
        return null;
    }
    if (array_key_exists('fileName', $item) && $item['fileName'] !== null && !is_string($item['fileName'])) {
        return null;
    }
    return [
        'dataUrl' => $dataUrl,
        'fileName' => kth_clip($item['fileName'] ?? '', 180),
    ];
}

/**
 * @return list<array{dataUrl: string, fileName: string}>|null
 */
function kth_parse_image_list(mixed $value, bool $allowEmpty): ?array
{
    if (!is_array($value)) {
        return null;
    }
    $count = count($value);
    if ($count > KTH_IMAGES_MAX || ($count < 1 && !$allowEmpty)) {
        return null;
    }
    $out = [];
    foreach ($value as $item) {
        $parsed = kth_parse_image_item($item);
        if ($parsed === null) {
            return null;
        }
        $out[] = $parsed;
    }
    return $out;
}

function kth_encode_images(array $images): string
{
    $json = json_encode(array_values($images), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return is_string($json) ? $json : '[]';
}

/**
 * @return list<array{dataUrl: string, fileName: string}>
 */
function kth_decode_images(mixed $json, string $fallbackData, string $fallbackName): array
{
    if (is_string($json) && $json !== '') {
        $parsed = json_decode($json, true);
        $images = kth_parse_image_list($parsed, false);
        if ($images !== null) {
            return $images;
        }
    }
    return [['dataUrl' => $fallbackData, 'fileName' => $fallbackName]];
}

/**
 * @return list<array{dataUrl: string, fileName: string}>
 */
function kth_decode_teacher_images(mixed $json): array
{
    if (!is_string($json) || $json === '') {
        return [];
    }
    $parsed = json_decode($json, true);
    $images = kth_parse_image_list($parsed, true);
    return $images ?? [];
}

/**
 * @return array{
 *   id: string,
 *   image: string,
 *   fileName: string,
 *   text: string,
 *   createdAt: string,
 *   comment: ?string,
 *   commentAt: ?string,
 *   images: list<array{dataUrl: string, fileName: string}>
 * }|null
 */
function kth_parse_post(mixed $post, bool $withComment): ?array
{
    if (!is_array($post)) {
        return null;
    }
    $id = kth_id($post['id'] ?? null);
    if ($id === null) {
        return null;
    }
    if (array_key_exists('text', $post) && $post['text'] !== null && !is_string($post['text'])) {
        return null;
    }
    if (array_key_exists('fileName', $post) && $post['fileName'] !== null && !is_string($post['fileName'])) {
        return null;
    }
    $images = null;
    if (array_key_exists('images', $post) && $post['images'] !== null) {
        $images = kth_parse_image_list($post['images'], false);
        if ($images === null) {
            return null;
        }
    }
    $image = kth_image($post['imageDataUrl'] ?? null);
    if ($image === null && is_array($images) && isset($images[0])) {
        $image = $images[0]['dataUrl'];
    }
    if ($image === null) {
        return null;
    }
    $fileName = kth_clip($post['fileName'] ?? '', 180);
    if ($fileName === '' && is_array($images) && isset($images[0]) && $images[0]['fileName'] !== '') {
        $fileName = $images[0]['fileName'];
    }
    if ($images === null) {
        $images = [['dataUrl' => $image, 'fileName' => $fileName]];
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
        'fileName' => $fileName,
        'text' => kth_clip($post['text'] ?? '', 500),
        'createdAt' => kth_time($post['createdAt'] ?? null),
        'comment' => $comment,
        'commentAt' => $commentAt,
        'images' => $images,
    ];
}

/** @param array{id: string, image: string, fileName: string, text: string, createdAt: string, comment: ?string, commentAt: ?string, images?: list<array{dataUrl: string, fileName: string}>} $fields */
function kth_insert_post(PDO $pdo, string $sessionId, string $studentId, array $fields): void
{
    if (kth_blocked_post($fields['id'])) {
        return;
    }
    $images = $fields['images'] ?? [['dataUrl' => $fields['image'], 'fileName' => $fields['fileName']]];
    $stmt = $pdo->prepare(
        'INSERT OR IGNORE INTO thread_posts (
            id, student_id, session_id, image_data, file_name, text, created_at, teacher_comment, teacher_comment_at, images_json
         ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $fields['id'],
        $studentId,
        $sessionId,
        $fields['image'],
        $fields['fileName'],
        $fields['text'],
        $fields['createdAt'],
        $fields['comment'],
        $fields['commentAt'],
        kth_encode_images($images),
    ]);
}

function kth_post_exists(PDO $pdo, string $sessionId, string $studentId, string $id): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM thread_posts WHERE id = ? AND student_id = ? AND session_id = ?'
    );
    $stmt->execute([$id, $studentId, $sessionId]);
    return $stmt->fetchColumn() !== false;
}

function kth_latest_id(PDO $pdo, string $sessionId, string $studentId): ?string
{
    $stmt = $pdo->prepare(
        'SELECT id FROM thread_posts
         WHERE student_id = ? AND session_id = ?
         ORDER BY created_at DESC, id DESC
         LIMIT 1'
    );
    $stmt->execute([$studentId, $sessionId]);
    $id = $stmt->fetchColumn();
    return is_string($id) ? $id : null;
}

/**
 * @param list<array{dataUrl: string, fileName: string}>|null $teacherImages
 *        null keeps existing teacher images. A list replaces them.
 */
function kth_save_comment(
    PDO $pdo,
    string $sessionId,
    string $studentId,
    string $postId,
    string $comment,
    ?array $teacherImages = null
): bool {
    if (!kth_post_exists($pdo, $sessionId, $studentId, $postId)) {
        return false;
    }
    $now = gmdate('c');
    if ($comment !== '') {
        if ($teacherImages === null) {
            $stmt = $pdo->prepare(
                'UPDATE thread_posts
                 SET teacher_comment = ?, teacher_comment_at = ?
                 WHERE id = ? AND student_id = ? AND session_id = ?'
            );
            $stmt->execute([$comment, $now, $postId, $studentId, $sessionId]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE thread_posts
                 SET teacher_comment = ?, teacher_comment_at = ?, teacher_images_json = ?
                 WHERE id = ? AND student_id = ? AND session_id = ?'
            );
            $stmt->execute([$comment, $now, kth_encode_images($teacherImages), $postId, $studentId, $sessionId]);
        }
        return true;
    }
    if ($teacherImages === null) {
        return true;
    }
    $stmt = $pdo->prepare(
        'UPDATE thread_posts
         SET teacher_comment_at = ?, teacher_images_json = ?
         WHERE id = ? AND student_id = ? AND session_id = ?'
    );
    $stmt->execute([$now, kth_encode_images($teacherImages), $postId, $studentId, $sessionId]);
    return true;
}

/**
 * Optional teacherImages on comment/grade.
 *
 * @param array<string, mixed> $body
 * @return array{0: bool, 1: list<array{dataUrl: string, fileName: string}>|null}
 */
function kth_request_teacher_images(array $body): array
{
    if (!array_key_exists('teacherImages', $body) || $body['teacherImages'] === null) {
        return [true, null];
    }
    $images = kth_parse_image_list($body['teacherImages'], true);
    if ($images === null) {
        return [false, null];
    }
    return [true, $images];
}

/**
 * @param list<array{dataUrl: string, fileName: string}>|null $teacherImages
 */
function kth_apply_grade(
    PDO $pdo,
    string $sessionId,
    string $studentId,
    string $status,
    string $comment,
    ?string $postId,
    ?array $teacherImages = null
): void {
    $pdo->beginTransaction();
    try {
        $now = gmdate('c');
        $comment = trim($comment);
        $commentAt = $comment !== '' ? $now : null;
        if ($sessionId === 'session-1') {
            $stmt = $pdo->prepare(
                'INSERT INTO thread_grades (student_id, session_id, status, graded_at, comment, comment_updated_at)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON CONFLICT(student_id, session_id) DO UPDATE SET
                    status = excluded.status,
                    graded_at = excluded.graded_at,
                    comment = excluded.comment,
                    comment_updated_at = excluded.comment_updated_at'
            );
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO thread_grades (student_id, session_id, status, graded_at, comment, comment_updated_at)
                 VALUES (?, ?, ?, ?, ?, ?)
                 ON CONFLICT(student_id, session_id) DO UPDATE SET
                    status = excluded.status,
                    graded_at = excluded.graded_at,
                    comment = CASE WHEN excluded.comment <> \'\' THEN excluded.comment ELSE thread_grades.comment END,
                    comment_updated_at = CASE WHEN excluded.comment <> \'\' THEN excluded.comment_updated_at ELSE thread_grades.comment_updated_at END'
            );
        }
        $stmt->execute([$studentId, $sessionId, $status, $now, $comment, $commentAt]);
        $hasImages = is_array($teacherImages) && count($teacherImages) > 0;
        if ($comment !== '' || $hasImages) {
            $target = $postId;
            if ($target === null || !kth_post_exists($pdo, $sessionId, $studentId, $target)) {
                $target = kth_latest_id($pdo, $sessionId, $studentId);
            }
            if ($target !== null) {
                kth_save_comment(
                    $pdo,
                    $sessionId,
                    $studentId,
                    $target,
                    $comment,
                    $hasImages ? $teacherImages : null
                );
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

/** Pass Intro for this student. Leaves every other grade unchanged. */
function kth_mark_intro_pass(PDO $pdo, string $studentId): void
{
    $existing = $pdo->prepare(
        'SELECT status FROM thread_grades WHERE student_id = ? AND session_id = ?'
    );
    $existing->execute([$studentId, 'session-intro']);
    if ($existing->fetchColumn() === 'pass') {
        return;
    }
    $stmt = $pdo->prepare(
        'INSERT INTO thread_grades (student_id, session_id, status, graded_at)
         VALUES (?, ?, ?, ?)
         ON CONFLICT(student_id, session_id) DO UPDATE SET
            status = excluded.status,
            graded_at = excluded.graded_at'
    );
    $stmt->execute([$studentId, 'session-intro', 'pass', gmdate('c')]);
}

/**
 * Per-session teacher grades for one account, read from thread_grades.
 * Drives session unlocking on the student pages (session N+1 needs session N = pass).
 *
 * @return array{sessionStatuses: array<string, string>, passedSessions: list<string>}
 */
function kth_session_grades(PDO $pdo, string $studentId): array
{
    $stmt = $pdo->prepare(
        'SELECT session_id, status FROM thread_grades WHERE student_id = ? ORDER BY session_id'
    );
    $stmt->execute([$studentId]);
    $statuses = [];
    $passed = [];
    foreach ($stmt->fetchAll() as $row) {
        if (!is_array($row)) {
            continue;
        }
        $sessionId = (string) $row['session_id'];
        $status = (string) $row['status'];
        if ($sessionId === '' || ($status !== 'pass' && $status !== 'fail')) {
            continue;
        }
        $statuses[$sessionId] = $status;
        if ($status === 'pass') {
            $passed[] = $sessionId;
        }
    }
    return [
        'sessionStatuses' => $statuses,
        'passedSessions' => $passed,
    ];
}

/** @return array{posts: array<int, array<string, mixed>>, grade: ?array{status: string, gradedAt: string}} */
function kth_thread_for_student(PDO $pdo, string $sessionId, string $studentId): array
{
    $stmt = $pdo->prepare(
        'SELECT id, image_data, file_name, text, created_at, teacher_comment, teacher_comment_at, images_json, teacher_images_json
         FROM thread_posts
         WHERE student_id = ? AND session_id = ?
         ORDER BY created_at ASC, id ASC'
    );
    $stmt->execute([$studentId, $sessionId]);
    $posts = [];
    foreach ($stmt->fetchAll() as $row) {
        if (!is_array($row)) {
            continue;
        }
        $imageDataUrl = (string) $row['image_data'];
        $fileName = (string) $row['file_name'];
        $images = kth_decode_images($row['images_json'] ?? null, $imageDataUrl, $fileName);
        $teacherImages = kth_decode_teacher_images($row['teacher_images_json'] ?? null);
        $post = [
            'id' => (string) $row['id'],
            'imageDataUrl' => $imageDataUrl,
            'fileName' => $fileName,
            'text' => (string) $row['text'],
            'createdAt' => (string) $row['created_at'],
            'images' => $images,
        ];
        $comment = $row['teacher_comment'];
        $commentAt = is_string($row['teacher_comment_at']) ? $row['teacher_comment_at'] : '';
        if (is_string($comment) && $comment !== '') {
            $post['teacherComment'] = $comment;
            $post['teacherCommentAt'] = $commentAt;
        } elseif ($teacherImages !== [] && $commentAt !== '') {
            $post['teacherCommentAt'] = $commentAt;
        }
        if ($teacherImages !== []) {
            $post['teacherImages'] = $teacherImages;
        }
        $posts[] = $post;
    }
    $gradeStmt = $pdo->prepare(
        'SELECT status, graded_at, comment, comment_updated_at FROM thread_grades WHERE student_id = ? AND session_id = ?'
    );
    $gradeStmt->execute([$studentId, $sessionId]);
    $gradeRow = $gradeStmt->fetch();
    $grade = null;
    if (is_array($gradeRow)) {
        $status = (string) $gradeRow['status'];
        if ($status === 'pass' || $status === 'fail') {
            $gradeComment = is_string($gradeRow['comment'] ?? null) ? $gradeRow['comment'] : '';
            $gradeCommentAt = is_string($gradeRow['comment_updated_at'] ?? null) && $gradeRow['comment_updated_at'] !== ''
                ? $gradeRow['comment_updated_at']
                : null;
            $grade = [
                'status' => $status,
                'gradedAt' => (string) $gradeRow['graded_at'],
                'comment' => $gradeComment,
                'commentUpdatedAt' => $gradeCommentAt,
            ];
        }
    }
    return [
        'posts' => $posts,
        'grade' => $grade,
    ];
}

/**
 * @param array{id: string, username: string, displayName: string} $account
 * @return array<string, mixed>
 */
function kth_load(PDO $pdo, string $sessionId, array $account): array
{
    $body = kth_thread_for_student($pdo, $sessionId, $account['id']);
    return [
        'student' => kth_public_account($account),
        'sessionId' => $sessionId,
        'posts' => $body['posts'],
        'grade' => $body['grade'],
    ];
}

/** @return array<string, mixed> */
function kth_load_all(PDO $pdo, string $sessionId): array
{
    $stmt = $pdo->query(
        'SELECT id, username, display_name, age_group, media_consent, media_consent_at, role
         FROM thread_accounts
         WHERE ' . kth_student_only_sql() . '
         ORDER BY username COLLATE NOCASE, id'
    );
    $students = [];
    $rows = $stmt === false ? [] : $stmt->fetchAll();
    foreach ($rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $account = kth_public_account($row);
        $body = kth_thread_for_student($pdo, $sessionId, $account['id']);
        $entry = [
            'student' => $account,
            'posts' => $body['posts'],
            'grade' => $body['grade'],
        ];
        if ($sessionId === 'session-1') {
            $s1 = kth_load_session1_answers($pdo, $account['id']);
            if (is_array($s1['answers'])) {
                $s1['answers'] = (object) $s1['answers'];
            }
            $entry['session1'] = $s1;
        }
        $students[] = $entry;
    }
    return [
        'sessionId' => $sessionId,
        'students' => $students,
    ];
}

const KTH_SESSION1_ANSWERS_MAX = 8000;

/**
 * Validate a Session 1 quiz snapshot: q1..q3 option indexes, q1Other/q2Other/q3Other and q4Text/q5Text strings.
 * Unknown keys are dropped. Returns null when a known key has the wrong type.
 *
 * @return array<string, string|int>|null
 */
function kth_session1_answers(mixed $value): ?array
{
    if (!is_array($value) || ($value !== [] && array_is_list($value))) {
        return null;
    }
    $out = [];
    foreach (['q1', 'q2', 'q3'] as $key) {
        if (!array_key_exists($key, $value) || $value[$key] === null) {
            continue;
        }
        $num = $value[$key];
        if (!is_int($num) || $num < 0 || $num > 20) {
            return null;
        }
        $out[$key] = $num;
    }
    foreach (['q1Other' => 60, 'q2Other' => 60, 'q3Other' => 60, 'q4Text' => 500, 'q5Text' => 500] as $key => $max) {
        if (!array_key_exists($key, $value) || $value[$key] === null) {
            continue;
        }
        if (!is_string($value[$key])) {
            return null;
        }
        $text = kth_clip($value[$key], $max);
        if ($text !== '') {
            $out[$key] = $text;
        }
    }
    return $out;
}

/** @return array{answers: array<string, string|int>|null, updatedAt: string|null} */
function kth_load_session1_answers(PDO $pdo, string $studentId): array
{
    $stmt = $pdo->prepare('SELECT answers_json, updated_at, guidance_json FROM session1_answers WHERE student_id = ?');
    $stmt->execute([$studentId]);
    $row = $stmt->fetch();
    if (!is_array($row)) {
        return ['answers' => null, 'updatedAt' => null, 'guidance' => null];
    }
    $guidance = kth_decode_session1_guidance($row['guidance_json'] ?? null);
    $decoded = json_decode((string) $row['answers_json'], true);
    $answers = kth_session1_answers($decoded);
    return [
        'answers' => $answers ?? [],
        'updatedAt' => (string) $row['updated_at'],
        'guidance' => $guidance,
    ];
}

/**
 * Save Session 1 answers. Guidance handling:
 * - $guidance given: store it with the answers.
 * - $guidance null: keep the stored guidance only when the answers are unchanged
 *   (e.g. the quiz autosave flushing the same answers); otherwise clear it so
 *   guidance written for older answers is not reused.
 */
function kth_save_session1_answers(PDO $pdo, string $studentId, array $answers, ?array $guidance = null, bool $clearGuidance = false): string
{
    $now = gmdate('c');
    $encodedAnswers = json_encode((object) $answers, JSON_UNESCAPED_UNICODE);
    if ($guidance !== null) {
        $guidanceJson = json_encode($guidance, JSON_UNESCAPED_UNICODE);
    } elseif ($clearGuidance) {
        $guidanceJson = null;
    } else {
        $prev = $pdo->prepare('SELECT answers_json, guidance_json FROM session1_answers WHERE student_id = ?');
        $prev->execute([$studentId]);
        $prevRow = $prev->fetch();
        $guidanceJson = null;
        if (is_array($prevRow)) {
            $prevAnswers = kth_session1_answers(json_decode((string) $prevRow['answers_json'], true));
            if ($prevAnswers !== null && $prevAnswers == $answers) {
                $guidanceJson = is_string($prevRow['guidance_json'] ?? null) ? $prevRow['guidance_json'] : null;
            }
        }
    }
    $stmt = $pdo->prepare(
        'INSERT INTO session1_answers (student_id, answers_json, updated_at, guidance_json) VALUES (?, ?, ?, ?)
         ON CONFLICT(student_id) DO UPDATE SET
            answers_json = excluded.answers_json,
            updated_at = excluded.updated_at,
            guidance_json = excluded.guidance_json'
    );
    $stmt->execute([$studentId, $encodedAnswers, $now, $guidanceJson]);
    return $now;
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

/** @param array<string, mixed> $query @param array<string, mixed>|null $body @return array{0:int,1:array<string,mixed>} */
function kth_dispatch(PDO $pdo, string $method, array $query, ?array $body): array
{
    if ($method === 'GET') {
        return kth_dispatch_get($pdo, $query);
    }
    if ($method !== 'POST') {
        return kth_result(405, ['error' => 'method']);
    }
    if ($body === null) {
        return kth_result(400, ['error' => 'body']);
    }
    return kth_dispatch_post($pdo, $body);
}

/** @param array<string, mixed> $query @return array{0:int,1:array<string,mixed>} */
function kth_dispatch_get(PDO $pdo, array $query): array
{
    $action = $query['action'] ?? '';
    $me = $query['me'] ?? '';
    if ($action === 'me' || $me === '1') {
        $account = kth_current_account($pdo);
        if ($account !== null) {
            kth_claim_sample_for_test($pdo, $account);
        }
        if ($account === null) {
            return kth_result(200, ['student' => null]);
        }
        return kth_result(200, ['student' => $account] + kth_session_grades($pdo, (string) $account['id']));
    }
    if ($action === 'session1') {
        // Only the signed-in account's own Session 1 answers (student id from the session cookie).
        $account = kth_current_account($pdo);
        if ($account === null) {
            return kth_result(401, ['error' => 'login_required']);
        }
        $loaded = kth_load_session1_answers($pdo, (string) $account['id']);
        if (is_array($loaded['answers'])) {
            $loaded['answers'] = (object) $loaded['answers'];
        }
        $thread = kth_thread_for_student($pdo, 'session-1', (string) $account['id']);
        return kth_result(200, ['studentId' => (string) $account['id'], 'grade' => $thread['grade']] + $loaded);
    }
    if ($action === 'all') {
        if (!kth_current_is_admin($pdo)) {
            return kth_result(403, ['error' => 'role']);
        }
        $sessionId = kth_session_id($query['sessionId'] ?? null);
        if ($sessionId === null) {
            return kth_result(400, ['error' => 'session']);
        }
        return kth_result(200, kth_load_all($pdo, $sessionId));
    }
    $sessionId = kth_session_id($query['sessionId'] ?? null);
    if ($sessionId === null) {
        return kth_result(400, ['error' => 'session']);
    }
    $account = kth_require_student($pdo);
    if ($account === null) {
        return kth_result(401, ['error' => 'login_required']);
    }
    return kth_result(200, kth_load($pdo, $sessionId, $account));
}

/** @param array<string, mixed> $body @return array{0:int,1:array<string,mixed>} */
function kth_dispatch_post(PDO $pdo, array $body): array
{
    $action = $body['action'] ?? '';
    if ($action === 'login') {
        $username = kth_username($body['username'] ?? null);
        $password = kth_password($body['password'] ?? null);
        if ($username === null || $password === null) {
            return kth_result(401, ['error' => 'invalid']);
        }
        $account = kth_login_account($pdo, $username, $password);
        if ($account === null) {
            return kth_result(401, ['error' => 'invalid']);
        }
        kth_start_session($pdo, $account['id']);
        kth_claim_sample_for_test($pdo, $account);
        return kth_result(200, ['student' => $account] + kth_session_grades($pdo, (string) $account['id']));
    }
    if ($action === 'session1Save') {
        $account = kth_current_account($pdo);
        if ($account === null) {
            return kth_result(401, ['error' => 'login_required']);
        }
        $rawAnswers = $body['answers'] ?? null;
        $encoded = json_encode($rawAnswers, JSON_UNESCAPED_UNICODE);
        if (!is_string($encoded) || strlen($encoded) > KTH_SESSION1_ANSWERS_MAX) {
            return kth_result(400, ['error' => 'answers']);
        }
        $answers = kth_session1_answers($rawAnswers);
        if ($answers === null) {
            return kth_result(400, ['error' => 'answers']);
        }
        // Any student_id sent by the client is ignored: the row is keyed by the session account.
        $studentId = (string) $account['id'];
        $guidance = null;
        $clearGuidance = array_key_exists('guidance', $body) && $body['guidance'] === null;
        if (array_key_exists('guidance', $body) && $body['guidance'] !== null) {
            $guidance = kth_session1_guidance($body['guidance']);
            if ($guidance === null) {
                return kth_result(400, ['error' => 'guidance']);
            }
        }
        $updatedAt = kth_save_session1_answers($pdo, $studentId, $answers, $guidance, $clearGuidance);
        return kth_result(200, ['studentId' => $studentId, 'answers' => (object) $answers, 'updatedAt' => $updatedAt]);
    }
    if ($action === 'session1Guidance') {
        // Backfill guidance for the signed-in student's already-saved Session 1 answers.
        $account = kth_current_account($pdo);
        if ($account === null) {
            return kth_result(401, ['error' => 'login_required']);
        }
        $guidance = kth_session1_guidance($body['guidance'] ?? null);
        if ($guidance === null) {
            return kth_result(400, ['error' => 'guidance']);
        }
        $studentId = (string) $account['id'];
        if (!kth_save_session1_guidance($pdo, $studentId, $guidance)) {
            return kth_result(409, ['error' => 'no_answers']);
        }
        return kth_result(200, ['studentId' => $studentId, 'guidance' => $guidance]);
    }
    if ($action === 'logout') {
        kth_logout($pdo);
        return kth_result(200, ['ok' => true]);
    }
    if ($action === 'addStudent') {
        if (!kth_current_is_admin($pdo)) {
            return kth_result(403, ['error' => 'role']);
        }
        $username = kth_username($body['username'] ?? null);
        if ($username === null) {
            return kth_result(400, ['error' => 'username']);
        }
        if (kth_username_reserved($username)) {
            return kth_result(409, ['error' => 'username_taken']);
        }
        $password = kth_password($body['password'] ?? null);
        if ($password === null) {
            return kth_result(400, ['error' => 'password']);
        }
        $ageGroup = '4-7';
        if (array_key_exists('age_group', $body)) {
            $parsedAge = kth_age_group($body['age_group']);
            if ($parsedAge === null) {
                return kth_result(400, ['error' => 'age_group']);
            }
            $ageGroup = $parsedAge;
        }
        $created = kth_add_account(
            $pdo,
            $username,
            $password,
            kth_display_name($body['displayName'] ?? null, $username),
            $ageGroup
        );
        if ($created === null) {
            return kth_result(409, ['error' => 'username_taken']);
        }
        return kth_result(200, ['student' => $created]);
    }
    if ($action === 'setAgeGroup') {
        if (!kth_current_is_admin($pdo)) {
            return kth_result(403, ['error' => 'role']);
        }
        $studentId = kth_id($body['studentId'] ?? null);
        if ($studentId === null) {
            return kth_result(400, ['error' => 'student']);
        }
        $ageGroup = kth_age_group($body['age_group'] ?? null);
        if ($ageGroup === null) {
            return kth_result(400, ['error' => 'age_group']);
        }
        $target = kth_account_by_id($pdo, $studentId);
        if ($target === null || ($target['role'] ?? 'student') !== 'student') {
            return kth_result(404, ['error' => 'student']);
        }
        $update = $pdo->prepare('UPDATE thread_accounts SET age_group = ? WHERE id = ?');
        $update->execute([$ageGroup, $studentId]);
        $updated = kth_account_by_id($pdo, $studentId);
        if ($updated === null) {
            return kth_result(404, ['error' => 'student']);
        }
        return kth_result(200, ['student' => $updated]);
    }
    if ($action === 'setMediaConsent') {
        $account = kth_require_student($pdo);
        if ($account === null) {
            return kth_result(401, ['error' => 'login_required']);
        }
        $consent = kth_media_consent($body['consent'] ?? null);
        if ($consent === null) {
            return kth_result(400, ['error' => 'consent']);
        }
        $now = gmdate('c');
        $update = $pdo->prepare(
            'UPDATE thread_accounts SET media_consent = ?, media_consent_at = ? WHERE id = ?'
        );
        $pdo->beginTransaction();
        try {
            $update->execute([$consent, $now, $account['id']]);
            kth_mark_intro_pass($pdo, $account['id']);
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
        $updated = kth_account_by_id($pdo, $account['id']);
        if ($updated === null) {
            return kth_result(404, ['error' => 'student']);
        }
        return kth_result(200, ['student' => $updated]);
    }
    $sessionId = kth_session_id($body['sessionId'] ?? null);
    if ($sessionId === null) {
        return kth_result(400, ['error' => 'session']);
    }
    if ($action === 'add' || $action === 'import') {
        $account = kth_require_student($pdo);
        if ($account === null) {
            return kth_result(401, ['error' => 'login_required']);
        }
        if ($action === 'add') {
            $fields = kth_parse_post($body['post'] ?? null, false);
            if ($fields === null) {
                return kth_result(400, ['error' => 'image']);
            }
            kth_insert_post($pdo, $sessionId, $account['id'], $fields);
            return kth_result(200, kth_load($pdo, $sessionId, $account));
        }
        $posts = $body['posts'] ?? null;
        if (!is_array($posts) || count($posts) > 40) {
            return kth_result(400, ['error' => 'post']);
        }
        $parsed = [];
        foreach ($posts as $post) {
            $fields = kth_parse_post($post, true);
            if ($fields === null) {
                return kth_result(400, ['error' => 'image']);
            }
            $parsed[] = $fields;
        }
        $pdo->beginTransaction();
        try {
            foreach ($parsed as $fields) {
                kth_insert_post($pdo, $sessionId, $account['id'], $fields);
            }
            $pdo->commit();
        } catch (Throwable $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        }
        return kth_result(200, kth_load($pdo, $sessionId, $account));
    }
    if ($action === 'comment' || $action === 'grade') {
        if (!kth_current_is_admin($pdo)) {
            return kth_result(403, ['error' => 'role']);
        }
        $studentId = kth_id($body['studentId'] ?? null);
        if ($studentId === null) {
            return kth_result(400, ['error' => 'student']);
        }
        $account = kth_account_by_id($pdo, $studentId);
        if ($account === null || ($account['role'] ?? 'student') !== 'student') {
            return kth_result(404, ['error' => 'student']);
        }
        if ($action === 'comment') {
            $postId = kth_id($body['postId'] ?? null);
            if ($postId === null) {
                return kth_result(400, ['error' => 'post']);
            }
            [$imagesOk, $teacherImages] = kth_request_teacher_images($body);
            if (!$imagesOk) {
                return kth_result(400, ['error' => 'image']);
            }
            $hasImages = is_array($teacherImages) && count($teacherImages) > 0;
            $comment = '';
            if (array_key_exists('comment', $body) && $body['comment'] !== null) {
                if (!is_string($body['comment'])) {
                    return kth_result(400, ['error' => 'comment']);
                }
                $comment = kth_clip($body['comment'], 2000);
            } elseif (!$hasImages) {
                return kth_result(400, ['error' => 'comment']);
            }
            if ($comment === '' && !$hasImages) {
                return kth_result(400, ['error' => 'comment']);
            }
            if (!kth_save_comment($pdo, $sessionId, $account['id'], $postId, $comment, $hasImages ? $teacherImages : null)) {
                return kth_result(404, ['error' => 'post']);
            }
            return kth_result(200, kth_load($pdo, $sessionId, $account));
        }
        $status = $body['status'] ?? '';
        if ($status !== 'pass' && $status !== 'fail') {
            return kth_result(400, ['error' => 'grade']);
        }
        $comment = '';
        if (array_key_exists('comment', $body) && $body['comment'] !== null) {
            if (!is_string($body['comment'])) {
                return kth_result(400, ['error' => 'comment']);
            }
            $comment = kth_clip($body['comment'], 2000);
        }
        $postId = null;
        if (array_key_exists('postId', $body) && $body['postId'] !== null && $body['postId'] !== '') {
            $postId = kth_id($body['postId']);
            if ($postId === null) {
                return kth_result(400, ['error' => 'post']);
            }
        }
        [$imagesOk, $teacherImages] = kth_request_teacher_images($body);
        if (!$imagesOk) {
            return kth_result(400, ['error' => 'image']);
        }
        kth_apply_grade($pdo, $sessionId, $account['id'], $status, $comment, $postId, $teacherImages);
        return kth_result(200, kth_load($pdo, $sessionId, $account));
    }
    return kth_result(400, ['error' => 'action']);
}

function kth_handle(): void
{
    if (!kth_origin_ok()) {
        kth_json(403, ['error' => 'origin']);
        return;
    }
    @ini_set('memory_limit', '256M');
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    try {
        $pdo = kth_db();
    } catch (Throwable $error) {
        kth_json(503, ['error' => 'unavailable']);
        return;
    }
    try {
        $body = null;
        if ($method === 'POST') {
            $body = kth_read_body();
            if ($body === null) {
                kth_json(400, ['error' => 'body']);
                return;
            }
        }
        [$status, $payload] = kth_dispatch($pdo, is_string($method) ? $method : 'GET', $_GET, $body);
        kth_json($status, $payload);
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
    unset($_COOKIE[KTH_THREAD_COOKIE]);
    try {
        $previousOrigin = $_SERVER['HTTP_ORIGIN'] ?? null;
        $_SERVER['HTTP_ORIGIN'] = 'https://kids.arttutorhanoi.com';
        if (!kth_origin_ok()) {
            return kth_fail('origin site');
        }
        $_SERVER['HTTP_ORIGIN'] = 'https://evil.example';
        if (kth_origin_ok()) {
            return kth_fail('origin evil');
        }
        $_SERVER['HTTP_ORIGIN'] = 'http://localhost:3000';
        if (!kth_origin_ok()) {
            return kth_fail('origin local');
        }
        if ($previousOrigin === null) {
            unset($_SERVER['HTTP_ORIGIN']);
        } else {
            $_SERVER['HTTP_ORIGIN'] = $previousOrigin;
        }
        if (kth_session_id('session-2') !== 'session-2' || kth_session_id('session-intro') !== 'session-intro') {
            return kth_fail('session');
        }
        if (kth_session_id('nope') !== null || kth_session_id('session-2;drop') !== null) {
            return kth_fail('session rejected');
        }
        if (kth_username('test') !== 'test' || kth_username('ab') !== 'ab' || kth_username('hoa.1_b') !== 'hoa.1_b') {
            return kth_fail('username ok');
        }
        if (kth_username('a') !== null || kth_username('bad name') !== null || kth_username('x@y') !== null) {
            return kth_fail('username rejected');
        }
        if (kth_password('x') !== 'x' || kth_password('') !== null) {
            return kth_fail('password');
        }
        if (kth_image('https://example.test/a.png') !== null || kth_image($image) !== $image) {
            return kth_fail('image');
        }
        $tooBig = 'data:image/png;base64,' . str_repeat('A', KTH_IMAGE_MAX);
        if (kth_image($tooBig) !== null) {
            return kth_fail('image size');
        }

        $seed = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $seed->exec(
            'CREATE TABLE thread_accounts (
                id TEXT PRIMARY KEY,
                username TEXT NOT NULL COLLATE NOCASE,
                password_hash TEXT NOT NULL,
                display_name TEXT NOT NULL,
                created_at TEXT NOT NULL
            )'
        );
        $seed->exec(
            "INSERT INTO thread_accounts (id, username, password_hash, display_name, created_at)
             VALUES ('old-account', 'olduser', 'x', 'Old User', '2020-01-01T00:00:00+00:00')"
        );
        $seed = null;

        $pdo = kth_db();
        $migratedAge = $pdo->query(
            "SELECT age_group FROM thread_accounts WHERE id = 'old-account'"
        )->fetchColumn();
        if ($migratedAge !== '4-7') {
            return kth_fail('migrated age');
        }
        $oldRow = $pdo->query(
            "SELECT id, username, media_consent, media_consent_at FROM thread_accounts WHERE id = 'old-account'"
        )->fetch();
        if (!is_array($oldRow) || ($oldRow['username'] ?? '') !== 'olduser') {
            return kth_fail('migrated row kept');
        }
        if (($oldRow['media_consent'] ?? null) !== null || ($oldRow['media_consent_at'] ?? null) !== null) {
            return kth_fail('migrated consent null');
        }
        kth_schema($pdo);
        if (!kth_migration_applied($pdo, KTH_CLEANUP_MIGRATION)) {
            return kth_fail('cleanup marked');
        }
        $raw = $pdo->prepare(
            'INSERT INTO thread_posts (
                id, student_id, session_id, image_data, file_name, text, created_at, teacher_comment, teacher_comment_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, NULL, NULL)'
        );
        $raw->execute([
            'keep-real',
            KTH_SAMPLE_STUDENT_ID,
            'session-2',
            $image,
            'real.png',
            'real work',
            '2026-12-01T00:00:00+00:00',
        ]);
        $raw->execute([
            KTH_TEST_POST_A,
            KTH_SAMPLE_STUDENT_ID,
            'session-2',
            $image,
            'a.png',
            'TEST học sinh: bài 1 con hải ly',
            '2026-12-16T05:00:00+00:00',
        ]);
        $raw->execute([
            KTH_TEST_POST_B,
            KTH_SAMPLE_STUDENT_ID,
            'session-2',
            $image,
            'b.png',
            'TEST học sinh: bài 2 sửa lại',
            '2026-12-16T05:10:00+00:00',
        ]);
        $raw->execute([
            'other-keep',
            'pupil-1',
            'session-2',
            $image,
            'p.png',
            'pupil',
            '2026-12-01T00:00:00+00:00',
        ]);
        $grade = $pdo->prepare(
            'INSERT INTO thread_grades (student_id, session_id, status, graded_at) VALUES (?, ?, ?, ?)'
        );
        $grade->execute([KTH_SAMPLE_STUDENT_ID, 'session-2', 'fail', KTH_TEST_GRADE_AT]);
        $grade->execute([KTH_SAMPLE_STUDENT_ID, 'session-3', 'pass', '2026-12-01T00:00:00+00:00']);
        $grade->execute(['pupil-1', 'session-2', 'fail', KTH_TEST_GRADE_AT]);
        $pdo->prepare('DELETE FROM kids_migrations WHERE name = ?')->execute([KTH_CLEANUP_MIGRATION]);
        kth_cleanup_test_posts($pdo);
        $left = $pdo->query('SELECT id FROM thread_posts')->fetchAll(PDO::FETCH_COLUMN);
        if (!is_array($left) || in_array(KTH_TEST_POST_A, $left, true) || in_array(KTH_TEST_POST_B, $left, true)) {
            return kth_fail('cleanup posts');
        }
        if (!in_array('keep-real', $left, true) || !in_array('other-keep', $left, true)) {
            return kth_fail('cleanup kept');
        }
        $sampleGrade = $pdo->prepare(
            'SELECT 1 FROM thread_grades WHERE student_id = ? AND session_id = ? AND graded_at = ?'
        );
        $sampleGrade->execute([KTH_SAMPLE_STUDENT_ID, 'session-2', KTH_TEST_GRADE_AT]);
        if ($sampleGrade->fetchColumn() !== false) {
            return kth_fail('cleanup grade');
        }
        $keptGrade = $pdo->prepare(
            'SELECT status FROM thread_grades WHERE student_id = ? AND session_id = ?'
        );
        $keptGrade->execute([KTH_SAMPLE_STUDENT_ID, 'session-3']);
        if ($keptGrade->fetchColumn() !== 'pass') {
            return kth_fail('cleanup other grade');
        }
        $pupilGrade = $pdo->prepare(
            'SELECT 1 FROM thread_grades WHERE student_id = ? AND session_id = ? AND graded_at = ?'
        );
        $pupilGrade->execute(['pupil-1', 'session-2', KTH_TEST_GRADE_AT]);
        if ($pupilGrade->fetchColumn() === false) {
            return kth_fail('cleanup other student');
        }
        $raw->execute([
            KTH_TEST_POST_A,
            KTH_SAMPLE_STUDENT_ID,
            'session-3',
            $image,
            'a.png',
            'stay',
            '2026-12-02T00:00:00+00:00',
        ]);
        $pdo->prepare('DELETE FROM kids_migrations WHERE name = ?')->execute([KTH_CLEANUP_MIGRATION]);
        kth_cleanup_test_posts($pdo);
        $stay = $pdo->prepare('SELECT session_id FROM thread_posts WHERE id = ?');
        $stay->execute([KTH_TEST_POST_A]);
        if ($stay->fetchColumn() !== 'session-3') {
            return kth_fail('cleanup session filter');
        }
        $pdo->prepare('DELETE FROM thread_posts WHERE id = ?')->execute([KTH_TEST_POST_A]);
        $blocked = kth_parse_post([
            'id' => KTH_TEST_POST_B,
            'imageDataUrl' => $image,
            'fileName' => 'b.png',
            'text' => 'nope',
            'createdAt' => '2026-12-16T05:10:00+00:00',
        ], false);
        if ($blocked === null) {
            return kth_fail('parse blocked');
        }
        kth_insert_post($pdo, 'session-2', KTH_SAMPLE_STUDENT_ID, $blocked);
        $blockedCount = $pdo->prepare('SELECT COUNT(*) FROM thread_posts WHERE id = ?');
        $blockedCount->execute([KTH_TEST_POST_B]);
        if ((int) $blockedCount->fetchColumn() !== 0) {
            return kth_fail('insert blocked');
        }

        $pupil = ['id' => 'pupil-1', 'username' => 'pupil', 'displayName' => 'Pupil'];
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
        kth_insert_post($pdo, 'session-4', $pupil['id'], $first);
        kth_insert_post($pdo, 'session-4', $pupil['id'], $first);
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
        kth_insert_post($pdo, 'session-4', $pupil['id'], $second);
        $loaded = kth_load($pdo, 'session-4', $pupil);
        if (count($loaded['posts']) !== 2 || $loaded['posts'][0]['id'] !== 'post-a') {
            return kth_fail('order');
        }
        if ($loaded['grade'] !== null) {
            return kth_fail('grade empty');
        }
        if (!kth_save_comment($pdo, 'session-4', $pupil['id'], 'post-a', 'Nhận xét')) {
            return kth_fail('comment');
        }
        if (kth_save_comment($pdo, 'session-4', $pupil['id'], 'missing', 'x')) {
            return kth_fail('comment missing');
        }
        kth_apply_grade($pdo, 'session-4', $pupil['id'], 'pass', 'Đạt rồi', null);
        $loaded = kth_load($pdo, 'session-4', $pupil);
        if (($loaded['grade']['status'] ?? '') !== 'pass') {
            return kth_fail('grade');
        }
        if (($loaded['posts'][1]['teacherComment'] ?? '') !== 'Đạt rồi') {
            return kth_fail('grade latest');
        }
        if (($loaded['posts'][0]['teacherComment'] ?? '') !== 'Nhận xét') {
            return kth_fail('kept comment');
        }
        kth_apply_grade($pdo, 'session-4', $pupil['id'], 'fail', '   ', 'post-a');
        $loaded = kth_load($pdo, 'session-4', $pupil);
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
        kth_insert_post($pdo, 'session-4', $pupil['id'], $overwrite);
        $imported = kth_parse_post([
            'id' => 'post-c',
            'imageDataUrl' => $image,
            'fileName' => 'n.png',
            'text' => 'imported',
            'createdAt' => '2026-01-03T00:00:00.000Z',
            'teacherComment' => 'from browser',
        ], true);
        if ($imported === null) {
            return kth_fail('parse import');
        }
        kth_insert_post($pdo, 'session-4', $pupil['id'], $imported);
        $loaded = kth_load($pdo, 'session-4', $pupil);
        if (($loaded['posts'][0]['text'] ?? '') === 'changed' || ($loaded['posts'][0]['fileName'] ?? '') === 'changed.png') {
            return kth_fail('overwrite');
        }
        $found = false;
        foreach ($loaded['posts'] as $post) {
            if (is_array($post) && $post['id'] === 'post-c' && ($post['teacherComment'] ?? '') === 'from browser') {
                $found = true;
            }
        }
        if (!$found) {
            return kth_fail('import');
        }

        [$status, $payload] = kth_dispatch($pdo, 'GET', ['sessionId' => 'session-2'], null);
        if ($status !== 401 || ($payload['error'] ?? '') !== 'login_required') {
            return kth_fail('login required');
        }
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'me'], null);
        if ($status !== 200 || !array_key_exists('student', $payload) || $payload['student'] !== null) {
            return kth_fail('me out');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'login',
            'username' => 'test',
            'password' => 'nope',
        ]);
        if ($status !== 401 || ($payload['error'] ?? '') !== 'invalid' || isset($_COOKIE[KTH_THREAD_COOKIE])) {
            return kth_fail('bad login');
        }
        if (isset($payload['password']) || isset($payload['password_hash'])) {
            return kth_fail('password leaked');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'login',
            'username' => 'Test',
            'password' => 'test',
        ]);
        if ($status !== 200 || !is_array($payload['student'] ?? null)) {
            return kth_fail('login');
        }
        $student = $payload['student'];
        if (($student['username'] ?? '') !== 'test' || isset($student['password']) || isset($student['password_hash'])) {
            return kth_fail('login shape');
        }
        if (($student['age_group'] ?? '') !== '4-7') {
            return kth_fail('login age');
        }
        if (!array_key_exists('mediaConsent', $student) || $student['mediaConsent'] !== null
            || !array_key_exists('mediaConsentAt', $student) || $student['mediaConsentAt'] !== null
        ) {
            return kth_fail('login consent unset');
        }
        $testId = (string) $student['id'];
        $owner = $pdo->prepare('SELECT student_id FROM thread_posts WHERE id = ?');
        $owner->execute(['keep-real']);
        if ($owner->fetchColumn() !== $testId) {
            return kth_fail('claim post');
        }
        $movedGrade = $pdo->prepare(
            'SELECT student_id, status FROM thread_grades WHERE session_id = ?'
        );
        $movedGrade->execute(['session-3']);
        $moved = $movedGrade->fetch();
        if (!is_array($moved) || $moved['student_id'] !== $testId || $moved['status'] !== 'pass') {
            return kth_fail('claim grade');
        }
        $trial = $pdo->prepare(
            'SELECT 1 FROM thread_grades WHERE student_id = ? AND session_id = ?'
        );
        $trial->execute([$testId, 'session-2']);
        if ($trial->fetchColumn() !== false) {
            return kth_fail('trial grade moved');
        }
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['sessionId' => 'session-2'], null);
        if ($status !== 200 || !is_array($payload['posts'] ?? null)) {
            return kth_fail('get thread');
        }
        $seenKeep = false;
        foreach ($payload['posts'] as $post) {
            if (!is_array($post)) {
                continue;
            }
            if ($post['id'] === 'other-keep' || $post['id'] === KTH_TEST_POST_A || $post['id'] === KTH_TEST_POST_B) {
                return kth_fail('get isolated');
            }
            if ($post['id'] === 'keep-real') {
                $seenKeep = true;
            }
        }
        if (!$seenKeep) {
            return kth_fail('get keep');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'deleteTest',
            'sessionId' => 'session-2',
            'prefix' => 'test-',
        ]);
        if ($status !== 400 || ($payload['error'] ?? '') !== 'action') {
            return kth_fail('deleteTest locked');
        }
        $owner->execute(['keep-real']);
        if ($owner->fetchColumn() !== $testId) {
            return kth_fail('deleteTest removed');
        }
        [$status] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'add',
            'sessionId' => 'session-2',
            'post' => [
                'id' => KTH_TEST_POST_A,
                'imageDataUrl' => $image,
                'fileName' => 'a.png',
                'text' => 'back',
                'createdAt' => '2026-12-16T05:00:00+00:00',
            ],
        ]);
        if ($status !== 200) {
            return kth_fail('add blocked status');
        }
        $blockedCount->execute([KTH_TEST_POST_A]);
        if ((int) $blockedCount->fetchColumn() !== 0) {
            return kth_fail('add blocked');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'addStudent',
            'username' => 'hoa',
            'password' => 'x',
        ]);
        if ($status !== 403) {
            return kth_fail('add student role');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'addStudent',
            'role' => 'teacher',
            'username' => 'hoa',
            'password' => 'x',
        ]);
        if ($status !== 403) {
            return kth_fail('student cannot add student with role param');
        }
        [$status, $payload] = kth_dispatch($pdo, 'GET', [
            'action' => 'all',
            'sessionId' => 'session-2',
            'role' => 'teacher',
        ], null);
        if ($status !== 403) {
            return kth_fail('student cannot list all with role param');
        }
        $studentCookie = $_COOKIE[KTH_THREAD_COOKIE] ?? null;
        $adminToken = bin2hex(random_bytes(32));
        $adminId = (string) $pdo->query(
            "SELECT id FROM thread_accounts WHERE username = 'teacher' AND role = 'admin'"
        )->fetchColumn();
        if ($adminId === '') {
            return kth_fail('admin seeded');
        }
        $pdo->prepare(
            'INSERT INTO thread_sessions (token_hash, account_id, created_at, expires_at) VALUES (?, ?, ?, ?)'
        )->execute([hash('sha256', $adminToken), $adminId, gmdate('c'), gmdate('c', time() + 3600)]);
        $_COOKIE[KTH_THREAD_COOKIE] = $adminToken;
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'me'], null);
        if ($status !== 200 || ($payload['student']['role'] ?? '') !== 'admin') {
            return kth_fail('admin me role');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'addStudent',
            'role' => 'teacher',
            'username' => 'Test',
            'password' => 'x',
        ]);
        if ($status !== 409 || ($payload['error'] ?? '') !== 'username_taken') {
            return kth_fail('username taken');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'addStudent',
            'role' => 'teacher',
            'username' => 'h',
            'password' => 'x',
        ]);
        if ($status !== 400 || ($payload['error'] ?? '') !== 'username') {
            return kth_fail('username invalid');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'addStudent',
            'role' => 'teacher',
            'username' => 'hoa',
            'password' => 'x',
        ]);
        if ($status !== 200 || ($payload['student']['username'] ?? '') !== 'hoa' || isset($payload['student']['password_hash'])) {
            return kth_fail('add student');
        }
        if (($payload['student']['age_group'] ?? '') !== '4-7') {
            return kth_fail('add student age default');
        }
        $hoaId = (string) $payload['student']['id'];
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'addStudent',
            'role' => 'teacher',
            'username' => 'lan',
            'password' => 'x',
            'age_group' => '8-11',
        ]);
        if ($status !== 200 || ($payload['student']['age_group'] ?? '') !== '8-11') {
            return kth_fail('add student age');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'addStudent',
            'role' => 'teacher',
            'username' => 'minh',
            'password' => 'x',
            'age_group' => '4–7',
        ]);
        if ($status !== 400 || ($payload['error'] ?? '') !== 'age_group') {
            return kth_fail('add student age invalid');
        }
        $_COOKIE[KTH_THREAD_COOKIE] = $studentCookie;
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'setAgeGroup',
            'studentId' => $hoaId,
            'age_group' => '12-16',
        ]);
        if ($status !== 403) {
            return kth_fail('set age role');
        }
        $_COOKIE[KTH_THREAD_COOKIE] = $adminToken;
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'setAgeGroup',
            'role' => 'teacher',
            'studentId' => $hoaId,
            'age_group' => '12–16',
        ]);
        if ($status !== 400 || ($payload['error'] ?? '') !== 'age_group') {
            return kth_fail('set age invalid');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'setAgeGroup',
            'role' => 'teacher',
            'studentId' => $hoaId,
            'age_group' => '12-16',
        ]);
        if ($status !== 200 || ($payload['student']['username'] ?? '') !== 'hoa' || ($payload['student']['age_group'] ?? '') !== '12-16') {
            return kth_fail('set age');
        }
        $_COOKIE[KTH_THREAD_COOKIE] = $studentCookie;
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'setMediaConsent',
            'consent' => 'maybe',
        ]);
        if ($status !== 400 || ($payload['error'] ?? '') !== 'consent') {
            return kth_fail('consent invalid');
        }
        $session3Before = $pdo->prepare(
            'SELECT status, graded_at FROM thread_grades WHERE student_id = ? AND session_id = ?'
        );
        $session3Before->execute([$testId, 'session-3']);
        $session3Row = $session3Before->fetch();
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'setMediaConsent',
            'consent' => 'agree',
        ]);
        if ($status !== 200 || ($payload['student']['mediaConsent'] ?? '') !== 'agree') {
            return kth_fail('consent agree');
        }
        if (!is_string($payload['student']['mediaConsentAt'] ?? null) || $payload['student']['mediaConsentAt'] === '') {
            return kth_fail('consent time');
        }
        $introGrade = $pdo->prepare(
            'SELECT status FROM thread_grades WHERE student_id = ? AND session_id = ?'
        );
        $introGrade->execute([$testId, 'session-intro']);
        if ($introGrade->fetchColumn() !== 'pass') {
            return kth_fail('intro pass');
        }
        $session3Before->execute([$testId, 'session-3']);
        $session3After = $session3Before->fetch();
        if (!is_array($session3Row) || !is_array($session3After)
            || $session3After['status'] !== $session3Row['status']
            || $session3After['graded_at'] !== $session3Row['graded_at']
        ) {
            return kth_fail('other grade kept');
        }
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'me'], null);
        if ($status !== 200 || ($payload['student']['mediaConsent'] ?? '') !== 'agree') {
            return kth_fail('me consent');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'setMediaConsent',
            'consent' => 'disagree',
        ]);
        if ($status !== 200 || ($payload['student']['mediaConsent'] ?? '') !== 'disagree') {
            return kth_fail('consent disagree');
        }
        $_COOKIE[KTH_THREAD_COOKIE] = $adminToken;
        [$status, $payload] = kth_dispatch($pdo, 'GET', [
            'action' => 'all',
            'sessionId' => 'session-2',
            'role' => 'teacher',
        ], null);
        if ($status !== 200 || !is_array($payload['students'] ?? null)) {
            return kth_fail('all');
        }
        foreach ($payload['students'] as $item) {
            if (is_array($item) && (($item['student']['username'] ?? '') === 'teacher')) {
                return kth_fail('admin listed as student');
            }
        }
        $names = [];
        foreach ($payload['students'] as $item) {
            if (is_array($item) && is_array($item['student'] ?? null)) {
                $names[] = $item['student']['username'];
                if ($item['student']['username'] === 'hoa' && $item['posts'] !== []) {
                    return kth_fail('hoa empty');
                }
                if ($item['student']['username'] === 'hoa' && ($item['student']['age_group'] ?? '') !== '12-16') {
                    return kth_fail('hoa age');
                }
                if ($item['student']['username'] === 'hoa'
                    && (!array_key_exists('mediaConsent', $item['student']) || $item['student']['mediaConsent'] !== null)
                ) {
                    return kth_fail('hoa consent unset');
                }
                if ($item['student']['username'] === 'test' && ($item['student']['mediaConsent'] ?? '') !== 'disagree') {
                    return kth_fail('test consent');
                }
            }
        }
        if (!in_array('test', $names, true) || !in_array('hoa', $names, true)) {
            return kth_fail('all names');
        }
        $encoded = json_encode($payload);
        if (!is_string($encoded) || str_contains($encoded, 'password_hash')) {
            return kth_fail('all leaked');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'grade',
            'role' => 'teacher',
            'sessionId' => 'session-2',
            'studentId' => $testId,
            'status' => 'pass',
            'comment' => 'Tốt',
            'postId' => 'keep-real',
        ]);
        if ($status !== 200 || ($payload['grade']['status'] ?? '') !== 'pass') {
            return kth_fail('teacher grade');
        }
        if (($payload['posts'][0]['teacherComment'] ?? '') !== 'Tốt') {
            return kth_fail('teacher comment');
        }
        $keepReal = null;
        foreach ($payload['posts'] as $post) {
            if (is_array($post) && ($post['id'] ?? '') === 'keep-real') {
                $keepReal = $post;
            }
        }
        if (!is_array($keepReal) || ($keepReal['imageDataUrl'] ?? '') !== $image) {
            return kth_fail('legacy imageDataUrl');
        }
        if (!is_array($keepReal['images'] ?? null) || count($keepReal['images']) !== 1
            || ($keepReal['images'][0]['dataUrl'] ?? '') !== $image
            || ($keepReal['images'][0]['fileName'] ?? '') !== 'real.png'
        ) {
            return kth_fail('legacy images');
        }
        $_COOKIE[KTH_THREAD_COOKIE] = $studentCookie;
        $imageB = 'data:image/jpeg;base64,/9j/4AAQ';
        $imageC = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAAB';
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'add',
            'sessionId' => 'session-5',
            'post' => [
                'id' => 'multi-1',
                'images' => [
                    ['dataUrl' => $image, 'fileName' => 'one.png'],
                    ['dataUrl' => $imageB, 'fileName' => 'two.jpg'],
                    $imageC,
                ],
                'text' => 'multi',
                'createdAt' => '2026-12-20T00:00:00+00:00',
            ],
        ]);
        if ($status !== 200 || !is_array($payload['posts'] ?? null)) {
            return kth_fail('multi add');
        }
        $multi = null;
        foreach ($payload['posts'] as $post) {
            if (is_array($post) && ($post['id'] ?? '') === 'multi-1') {
                $multi = $post;
            }
        }
        if (!is_array($multi) || ($multi['imageDataUrl'] ?? '') !== $image || ($multi['fileName'] ?? '') !== 'one.png') {
            return kth_fail('multi first image');
        }
        if (!is_array($multi['images'] ?? null) || count($multi['images']) !== 3
            || ($multi['images'][1]['dataUrl'] ?? '') !== $imageB
            || ($multi['images'][1]['fileName'] ?? '') !== 'two.jpg'
            || ($multi['images'][2]['dataUrl'] ?? '') !== $imageC
        ) {
            return kth_fail('multi images');
        }
        $tooMany = [];
        for ($i = 0; $i < 9; $i++) {
            $tooMany[] = ['dataUrl' => $image, 'fileName' => 'x.png'];
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'add',
            'sessionId' => 'session-5',
            'post' => [
                'id' => 'multi-too-many',
                'images' => $tooMany,
                'text' => 'nope',
                'createdAt' => '2026-12-20T00:01:00+00:00',
            ],
        ]);
        if ($status !== 400 || ($payload['error'] ?? '') !== 'image') {
            return kth_fail('multi max');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'import',
            'sessionId' => 'session-5',
            'posts' => [[
                'id' => 'multi-import',
                'imageDataUrl' => $imageB,
                'fileName' => 'imp.jpg',
                'images' => [
                    ['dataUrl' => $imageB, 'fileName' => 'imp.jpg'],
                    ['dataUrl' => $image, 'fileName' => 'imp2.png'],
                ],
                'text' => 'imported multi',
                'createdAt' => '2026-12-20T00:02:00+00:00',
            ]],
        ]);
        if ($status !== 200) {
            return kth_fail('multi import');
        }
        $importedMulti = null;
        foreach ($payload['posts'] as $post) {
            if (is_array($post) && ($post['id'] ?? '') === 'multi-import') {
                $importedMulti = $post;
            }
        }
        if (!is_array($importedMulti) || ($importedMulti['imageDataUrl'] ?? '') !== $imageB
            || count($importedMulti['images'] ?? []) !== 2
        ) {
            return kth_fail('multi import images');
        }
        $legacy = $pdo->prepare(
            'INSERT INTO thread_posts (
                id, student_id, session_id, image_data, file_name, text, created_at, teacher_comment, teacher_comment_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?, NULL, NULL)'
        );
        $legacy->execute([
            'legacy-row',
            $testId,
            'session-5',
            $image,
            'legacy.png',
            'legacy work',
            '2026-12-19T00:00:00+00:00',
        ]);
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['sessionId' => 'session-5'], null);
        $legacyPost = null;
        if ($status === 200 && is_array($payload['posts'] ?? null)) {
            foreach ($payload['posts'] as $post) {
                if (is_array($post) && ($post['id'] ?? '') === 'legacy-row') {
                    $legacyPost = $post;
                }
            }
        }
        if (!is_array($legacyPost) || ($legacyPost['imageDataUrl'] ?? '') !== $image
            || ($legacyPost['fileName'] ?? '') !== 'legacy.png'
            || !is_array($legacyPost['images'] ?? null) || count($legacyPost['images']) !== 1
            || ($legacyPost['images'][0]['dataUrl'] ?? '') !== $image
            || ($legacyPost['images'][0]['fileName'] ?? '') !== 'legacy.png'
        ) {
            return kth_fail('legacy row');
        }
        $_COOKIE[KTH_THREAD_COOKIE] = $adminToken;
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'comment',
            'role' => 'teacher',
            'sessionId' => 'session-5',
            'studentId' => $testId,
            'postId' => 'multi-1',
            'comment' => 'Sửa nét',
            'teacherImages' => [
                ['dataUrl' => $imageB, 'fileName' => 'fix.jpg'],
                ['dataUrl' => $imageC, 'fileName' => 'note.png'],
            ],
        ]);
        if ($status !== 200) {
            return kth_fail('comment images');
        }
        $commented = null;
        foreach ($payload['posts'] as $post) {
            if (is_array($post) && ($post['id'] ?? '') === 'multi-1') {
                $commented = $post;
            }
        }
        if (!is_array($commented) || ($commented['teacherComment'] ?? '') !== 'Sửa nét'
            || !is_array($commented['teacherImages'] ?? null) || count($commented['teacherImages']) !== 2
            || ($commented['teacherImages'][0]['fileName'] ?? '') !== 'fix.jpg'
        ) {
            return kth_fail('comment images saved');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'comment',
            'role' => 'teacher',
            'sessionId' => 'session-5',
            'studentId' => $testId,
            'postId' => 'multi-1',
            'comment' => 'Giữ ảnh',
        ]);
        $keptImages = null;
        if ($status === 200 && is_array($payload['posts'] ?? null)) {
            foreach ($payload['posts'] as $post) {
                if (is_array($post) && ($post['id'] ?? '') === 'multi-1') {
                    $keptImages = $post;
                }
            }
        }
        if (!is_array($keptImages) || ($keptImages['teacherComment'] ?? '') !== 'Giữ ảnh'
            || count($keptImages['teacherImages'] ?? []) !== 2
        ) {
            return kth_fail('comment keeps images');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'comment',
            'role' => 'teacher',
            'sessionId' => 'session-5',
            'studentId' => $testId,
            'postId' => 'legacy-row',
            'comment' => '',
            'teacherImages' => [
                ['dataUrl' => $image, 'fileName' => 'only.png'],
            ],
        ]);
        $imagesOnly = null;
        if ($status === 200 && is_array($payload['posts'] ?? null)) {
            foreach ($payload['posts'] as $post) {
                if (is_array($post) && ($post['id'] ?? '') === 'legacy-row') {
                    $imagesOnly = $post;
                }
            }
        }
        if (!is_array($imagesOnly) || isset($imagesOnly['teacherComment'])
            || count($imagesOnly['teacherImages'] ?? []) !== 1
            || ($imagesOnly['teacherImages'][0]['fileName'] ?? '') !== 'only.png'
        ) {
            return kth_fail('comment images only');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'grade',
            'role' => 'teacher',
            'sessionId' => 'session-5',
            'studentId' => $testId,
            'status' => 'fail',
            'comment' => '',
            'postId' => 'multi-import',
            'teacherImages' => [
                ['dataUrl' => $imageB, 'fileName' => 'grade.jpg'],
            ],
        ]);
        $gradedImages = null;
        if ($status === 200 && ($payload['grade']['status'] ?? '') === 'fail' && is_array($payload['posts'] ?? null)) {
            foreach ($payload['posts'] as $post) {
                if (is_array($post) && ($post['id'] ?? '') === 'multi-import') {
                    $gradedImages = $post;
                }
            }
        }
        if (!is_array($gradedImages) || count($gradedImages['teacherImages'] ?? []) !== 1
            || ($gradedImages['teacherImages'][0]['fileName'] ?? '') !== 'grade.jpg'
        ) {
            return kth_fail('grade images only');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'grade',
            'role' => 'teacher',
            'sessionId' => 'session-5',
            'studentId' => $testId,
            'status' => 'pass',
            'comment' => 'Đạt',
            'postId' => 'multi-1',
            'teacherImages' => [
                ['dataUrl' => $image, 'fileName' => 'pass.png'],
            ],
        ]);
        $gradedPass = null;
        if ($status === 200 && ($payload['grade']['status'] ?? '') === 'pass' && is_array($payload['posts'] ?? null)) {
            foreach ($payload['posts'] as $post) {
                if (is_array($post) && ($post['id'] ?? '') === 'multi-1') {
                    $gradedPass = $post;
                }
            }
        }
        if (!is_array($gradedPass) || ($gradedPass['teacherComment'] ?? '') !== 'Đạt'
            || count($gradedPass['teacherImages'] ?? []) !== 1
            || ($gradedPass['teacherImages'][0]['fileName'] ?? '') !== 'pass.png'
        ) {
            return kth_fail('grade with images');
        }
        [$status] = kth_dispatch($pdo, 'POST', [], ['action' => 'logout']);
        if ($status !== 200 || isset($_COOKIE[KTH_THREAD_COOKIE])) {
            return kth_fail('logout');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'setMediaConsent',
            'consent' => 'agree',
        ]);
        if ($status !== 401) {
            return kth_fail('consent login');
        }
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['sessionId' => 'session-2'], null);
        if ($status !== 401) {
            return kth_fail('logged out');
        }
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table'")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('submissions', $tables, true)) {
            return kth_fail('submissions');
        }
        // Session locking: me / login expose per-session grades from thread_grades.
        unset($_COOKIE[KTH_THREAD_COOKIE]);
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'me'], null);
        if ($status !== 200 || ($payload['student'] ?? null) !== null || array_key_exists('passedSessions', $payload)) {
            return kth_fail('anon me grades');
        }
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], ['action' => 'login', 'username' => 'test', 'password' => 'test']);
        if ($status !== 200 || ($payload['student']['username'] ?? '') !== 'test' || !isset($payload['sessionStatuses'], $payload['passedSessions']) || !is_array($payload['passedSessions'])) {
            return kth_fail('test login grades');
        }
        $hoaRow = kth_account_row($pdo, 'hoa');
        if (!is_array($hoaRow)) {
            return kth_fail('hoa account');
        }
        $hoaId = (string) $hoaRow['id'];
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], ['action' => 'login', 'username' => 'hoa', 'password' => 'x']);
        if ($status !== 200 || !is_array($payload['passedSessions'] ?? null) || in_array('session-1', $payload['passedSessions'], true)) {
            return kth_fail('hoa login before grade');
        }
        // Fresh admin session (earlier tests may have logged the old one out).
        $lockAdminToken = bin2hex(random_bytes(32));
        $lockAdminId = (string) $pdo->query(
            "SELECT id FROM thread_accounts WHERE username = 'teacher' AND role = 'admin'"
        )->fetchColumn();
        $pdo->prepare(
            'INSERT INTO thread_sessions (token_hash, account_id, created_at, expires_at) VALUES (?, ?, ?, ?)'
        )->execute([hash('sha256', $lockAdminToken), $lockAdminId, gmdate('c'), gmdate('c', time() + 3600)]);
        // A student cannot grade.
        [$status] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'grade',
            'sessionId' => 'session-1',
            'studentId' => $hoaId,
            'status' => 'pass',
        ]);
        if ($status !== 403) {
            return kth_fail('student grade session-1 blocked');
        }
        $_COOKIE[KTH_THREAD_COOKIE] = $lockAdminToken;
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'grade',
            'sessionId' => 'session-1',
            'studentId' => $hoaId,
            'status' => 'pass',
            'comment' => '',
        ]);
        if ($status !== 200 || ($payload['grade']['status'] ?? '') !== 'pass') {
            return kth_fail('admin grade session-1');
        }
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'all', 'sessionId' => 'session-1'], null);
        $seen = false;
        foreach (($payload['students'] ?? []) as $item) {
            if (($item['student']['username'] ?? '') === 'hoa' && ($item['grade']['status'] ?? '') === 'pass') {
                $seen = true;
            }
        }
        if ($status !== 200 || !$seen) {
            return kth_fail('admin list session-1 grades');
        }
        kth_dispatch($pdo, 'POST', [], ['action' => 'login', 'username' => 'hoa', 'password' => 'x']);
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'me'], null);
        if ($status !== 200 || ($payload['sessionStatuses']['session-1'] ?? '') !== 'pass' || !in_array('session-1', $payload['passedSessions'] ?? [], true)) {
            return kth_fail('hoa me after session-1 pass');
        }
        $_COOKIE[KTH_THREAD_COOKIE] = $lockAdminToken;
        [$status] = kth_dispatch($pdo, 'POST', [], [
            'action' => 'grade',
            'sessionId' => 'session-1',
            'studentId' => $hoaId,
            'status' => 'fail',
        ]);
        kth_dispatch($pdo, 'POST', [], ['action' => 'login', 'username' => 'hoa', 'password' => 'x']);
        [$status2, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'me'], null);
        if ($status !== 200 || $status2 !== 200 || ($payload['sessionStatuses']['session-1'] ?? '') !== 'fail' || in_array('session-1', $payload['passedSessions'] ?? [], true)) {
            return kth_fail('hoa me after session-1 fail');
        }
        // Session 1 answers: per-student private storage.
        unset($_COOKIE[KTH_THREAD_COOKIE]);
        $tables = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='session1_answers'")->fetchAll(PDO::FETCH_COLUMN);
        if (count($tables) !== 1) {
            return kth_fail('session1_answers table');
        }
        kth_ensure_session1_answers_table($pdo);
        [$status] = kth_dispatch($pdo, 'GET', ['action' => 'session1'], null);
        if ($status !== 401) {
            return kth_fail('session1 unauth get');
        }
        [$status] = kth_dispatch($pdo, 'POST', [], ['action' => 'session1Save', 'answers' => ['q1' => 1]]);
        if ($status !== 401) {
            return kth_fail('session1 unauth post');
        }
        kth_dispatch($pdo, 'POST', [], ['action' => 'login', 'username' => 'hoa', 'password' => 'x']);
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'session1'], null);
        if ($status !== 200 || !array_key_exists('answers', $payload) || $payload['answers'] !== null) {
            return kth_fail('session1 hoa empty');
        }
        $hoaAnswers = ['q1' => 1, 'q2' => 2, 'q2Other' => '250 × 350 mm', 'q3' => 0, 'q4Text' => 'Con voi kéo gỗ', 'q5Text' => 'Trong rừng'];
        [$status, $payload] = kth_dispatch($pdo, 'POST', [], ['action' => 'session1Save', 'answers' => $hoaAnswers, 'studentId' => 'someone-else']);
        if ($status !== 200 || json_decode(json_encode($payload['answers'] ?? null), true) != $hoaAnswers) {
            return kth_fail('session1 hoa save');
        }
        [$status] = kth_dispatch($pdo, 'POST', [], ['action' => 'session1Save', 'answers' => ['q1' => 'x']]);
        if ($status !== 400) {
            return kth_fail('session1 bad answers');
        }
        [$status] = kth_dispatch($pdo, 'POST', [], ['action' => 'session1Save', 'answers' => [1, 2]]);
        if ($status !== 400) {
            return kth_fail('session1 list answers');
        }
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'session1'], null);
        if ($status !== 200 || json_decode(json_encode($payload['answers'] ?? null), true) != $hoaAnswers) {
            return kth_fail('session1 hoa load after bad save');
        }
        kth_dispatch($pdo, 'POST', [], ['action' => 'logout']);
        kth_dispatch($pdo, 'POST', [], ['action' => 'login', 'username' => 'test', 'password' => 'test']);
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'session1'], null);
        if ($status !== 200 || !array_key_exists('answers', $payload) || $payload['answers'] !== null) {
            return kth_fail('session1 test sees hoa');
        }
        $testAnswers = ['q1' => 3, 'q3' => 2, 'q4Text' => 'Beaver', 'q5Text' => 'Pond'];
        [$status] = kth_dispatch($pdo, 'POST', [], ['action' => 'session1Save', 'answers' => $testAnswers]);
        if ($status !== 200) {
            return kth_fail('session1 test save');
        }
        kth_dispatch($pdo, 'POST', [], ['action' => 'logout']);
        kth_dispatch($pdo, 'POST', [], ['action' => 'login', 'username' => 'hoa', 'password' => 'x']);
        [$status, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'session1'], null);
        if ($status !== 200 || json_decode(json_encode($payload['answers'] ?? null), true) != $hoaAnswers) {
            return kth_fail('session1 hoa isolated');
        }
        $hoaUpdated = ['q1' => 0, 'q2' => 1, 'q3' => 5, 'q3Other' => 'Rái cá', 'q4Text' => 'Rái cá bơi', 'q5Text' => 'Sông'];
        [$status] = kth_dispatch($pdo, 'POST', [], ['action' => 'session1Save', 'answers' => $hoaUpdated]);
        [$status2, $payload] = kth_dispatch($pdo, 'GET', ['action' => 'session1'], null);
        if ($status !== 200 || $status2 !== 200 || json_decode(json_encode($payload['answers'] ?? null), true) != $hoaUpdated) {
            return kth_fail('session1 hoa update');
        }
        $count = (int) $pdo->query('SELECT COUNT(*) FROM session1_answers')->fetchColumn();
        if ($count !== 2) {
            return kth_fail('session1 row count');
        }
        kth_dispatch($pdo, 'POST', [], ['action' => 'logout']);

        unset($_COOKIE[KTH_THREAD_COOKIE]);

        fwrite(STDOUT, "self-test ok\n");
        return 0;
    } catch (Throwable $error) {
        fwrite(STDERR, 'self-test failed: ' . $error->getMessage() . "\n");
        return 1;
    } finally {
        unset($_COOKIE[KTH_THREAD_COOKIE]);
        @unlink($path);
        @unlink($path . '-wal');
        @unlink($path . '-shm');
    }
}

if (PHP_SAPI === 'cli') {
    exit(($argv[1] ?? '') === 'self-test' ? kth_self_test() : 1);
}

kth_handle();
