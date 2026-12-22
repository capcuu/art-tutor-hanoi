<?php
/**
 * Session 2 sketch notes from Gemini.
 *
 * Called once, when the student submits Session 1. The browser stores the
 * VI+EN paragraphs on that submission. Session 2 only reads the saved text
 * and must not call this script again. The API key is never sent to the browser.
 *
 * Key lookup, in order (do not commit a key):
 * 1. Environment variable GEMINI_API_KEY
 * 2. One-line file /home1/zmuxibmy/.secrets/gemini-api-key (mode 600, outside the web root)
 *
 * If the key is missing or Gemini fails, this returns an error JSON and the
 * page keeps the built-in template hints.
 */
declare(strict_types=1);

const S2G_MODEL = 'gemini-3.5-flash-lite';
const S2G_KEY_FILE = '/home1/zmuxibmy/.secrets/gemini-api-key';
const S2G_RATE_LIMIT = 120;
const S2G_CACHE_TTL = 43200;
const S2G_PROMPT_VERSION = 'age-pronoun-v2';

function s2g_key(): string
{
    $fromEnv = getenv('GEMINI_API_KEY');
    if (is_string($fromEnv) && trim($fromEnv) !== '') {
        return trim($fromEnv);
    }
    if (is_readable(S2G_KEY_FILE)) {
        $fromFile = trim((string) file_get_contents(S2G_KEY_FILE));
        if ($fromFile !== '') {
            return $fromFile;
        }
    }
    return '';
}

function s2g_clip(mixed $value, int $max): string
{
    if (!is_string($value)) {
        return '';
    }
    $text = trim(preg_replace('/[\x00-\x1F\x7F]/u', ' ', $value) ?? '');
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $max);
    }
    return substr($text, 0, $max);
}

/** @return array<string, string>|null */
function s2g_fields(mixed $body): ?array
{
    if (!is_array($body)) {
        return null;
    }
    $subjectVi = s2g_clip($body['subjectVi'] ?? '', 80);
    $subjectEn = s2g_clip($body['subjectEn'] ?? '', 80);
    if ($subjectVi === '' || $subjectEn === '') {
        return null;
    }
    return [
        'subjectVi' => $subjectVi,
        'subjectEn' => $subjectEn,
        'action' => s2g_clip($body['action'] ?? '', 500),
        'place' => s2g_clip($body['place'] ?? '', 500),
        'mediumVi' => s2g_clip($body['mediumVi'] ?? '', 80),
        'mediumEn' => s2g_clip($body['mediumEn'] ?? '', 80),
        'sizeVi' => s2g_clip($body['sizeVi'] ?? '', 80),
        'sizeEn' => s2g_clip($body['sizeEn'] ?? '', 80),
        'ageGroup' => s2g_age_group($body['ageGroup'] ?? null),
    ];
}

/** Registered age group of the student. Anything missing or unknown uses 12-16 ("bạn"). */
function s2g_age_group(mixed $value): string
{
    if (!is_string($value)) {
        return '12-16';
    }
    $value = str_replace(['–', '—'], '-', trim($value));
    return in_array($value, ['4-7', '8-11', '12-16'], true) ? $value : '12-16';
}

/**
 * Vietnamese pronoun for the student by registered age group, and the pronouns that must not address them.
 *
 * @return array{lower: string, upper: string, other: list<string>, tone: string}
 */
function s2g_pronoun_rule(string $ageGroup): array
{
    if ($ageGroup === '4-7') {
        return [
            'lower' => 'bé',
            'upper' => 'Bé',
            'other' => ['em', 'bạn'],
            'tone' => 'The student is 4 to 7 years old. Use very warm, cheerful, simple short sentences a young child understands easily.',
        ];
    }
    if ($ageGroup === '8-11') {
        return [
            'lower' => 'em',
            'upper' => 'Em',
            'other' => ['bé', 'bạn'],
            'tone' => 'The student is 8 to 11 years old. Use a friendly, encouraging tone with clear, simple sentences.',
        ];
    }
    return [
        'lower' => 'bạn',
        'upper' => 'Bạn',
        'other' => ['bé', 'em'],
        'tone' => 'The student is 12 to 16 years old. Use a friendly but slightly more grown-up tone.',
    ];
}

/** @param array<string, string> $fields */
function s2g_prompt(array $fields): string
{
    $blank = 'not written yet';
    $action = $fields['action'] !== '' ? $fields['action'] : $blank;
    $place = $fields['place'] !== '' ? $fields['place'] : $blank;
    $medium = $fields['mediumVi'] !== '' ? $fields['mediumVi'] . ' / ' . $fields['mediumEn'] : $blank;
    $size = $fields['sizeVi'] !== '' ? $fields['sizeVi'] . ' / ' . $fields['sizeEn'] : $blank;
    $rule = s2g_pronoun_rule($fields['ageGroup'] ?? '12-16');
    $pronoun = $rule['lower'];
    $pronounCap = $rule['upper'];
    $others = '"' . $rule['other'][0] . '" or "' . $rule['other'][1] . '"';
    $tone = $rule['tone'];
    $ageGroup = $fields['ageGroup'] ?? '12-16';

    return <<<PROMPT
You are an art teacher helping a child plan sketches for one Global Canvas picture about an ecosystem engineer.

The child already chose these, and you must not switch to a different animal:
- Animal, Vietnamese name: {$fields['subjectVi']}
- Animal, English name: {$fields['subjectEn']}
- What the child said the animal is doing: {$action}
- Where the child imagined it: {$place}
- Colour material: {$medium}
- Picture size: {$size}

Write sketch guidance as JSON with two arrays, "vi" and "en". Each array has exactly 3 short paragraphs a child can follow.

Paragraph 1, in both languages: restate that they chose this animal, then say how that real animal interacts with its habitat. Name 2 or 3 true behaviours and the things around it (trees, water, wood, soil, reef, dam, or whatever is actually true for THIS animal). For an elephant, include work with trees and the surroundings. For any other animal, use that animal's real habitat, not a generic elephant scene.

Paragraph 2: tell them to search the web for reference photos. Name searches for this animal at work and this animal interacting with those habitat things.

Paragraph 3: tell them to draw many poses, many actions, and the environment around the animal. If they wrote an action or a place, tie the poses to that idea.

The student is in age group {$ageGroup}. In Vietnamese, always address the student as "{$pronoun}", capitalized as "{$pronounCap}" at the start of a sentence. Use "{$pronoun}" at least once, and never address the student as {$others}. {$tone} Do not open with a greeting or a cute way of calling the student: never write "Bé yêu ơi", "Bé yêu", "Bé ơi", "Em yêu ơi", "Em ơi", "Bạn ơi", "Chào bé", "Chào em", "Chào bạn" or similar. Start paragraph 1 directly and naturally, for example "{$pronounCap} đã chọn ...". English is simple. No links, no prices, no hashtags, no other species as the main subject. The Vietnamese paragraphs must include "{$fields['subjectVi']}". The English paragraphs must include "{$fields['subjectEn']}".
PROMPT;
}

/**
 * @param array<string, string> $fields
 * @return array{vi: list<string>, en: list<string>}|null
 */
function s2g_validate_copy(mixed $parsed, array $fields): ?array
{
    if (!is_array($parsed)) {
        return null;
    }
    $vi = s2g_paragraphs($parsed['vi'] ?? null);
    $en = s2g_paragraphs($parsed['en'] ?? null);
    if ($vi === null || $en === null || count($vi) !== count($en)) {
        return null;
    }
    $viBlob = mb_strtolower(implode(' ', $vi));
    $enBlob = mb_strtolower(implode(' ', $en));
    if (!str_contains($viBlob, mb_strtolower($fields['subjectVi']))) {
        return null;
    }
    if (!str_contains($enBlob, mb_strtolower($fields['subjectEn']))) {
        return null;
    }
    $rule = s2g_pronoun_rule($fields['ageGroup'] ?? '12-16');
    $hasPronoun = false;
    foreach ($vi as $paragraph) {
        if (s2g_vi_has_pronoun($paragraph, $rule['other'])) {
            return null;
        }
        if (s2g_vi_has_cutesy_vocative($paragraph)) {
            return null;
        }
        if (s2g_vi_has_pronoun($paragraph, [$rule['lower']])) {
            $hasPronoun = true;
        }
    }
    if (!$hasPronoun) {
        return null;
    }
    return ['vi' => $vi, 'en' => $en];
}

/**
 * True when the Vietnamese text uses one of the pronouns as a standalone word.
 * Unicode-aware boundaries, so "tìm kiếm" never counts as "em". "bạn bè" (friends) is not an address.
 *
 * @param list<string> $pronouns lowercase pronouns
 */
function s2g_vi_has_pronoun(string $text, array $pronouns): bool
{
    $alts = [];
    foreach ($pronouns as $pronoun) {
        $first = mb_substr($pronoun, 0, 1);
        $rest = mb_substr($pronoun, 1);
        $alts[] = '(?:' . $first . '|' . mb_strtoupper($first) . ')' . preg_quote($rest, '/');
    }
    $tail = '';
    if (in_array('bạn', $pronouns, true)) {
        $tail = '(?!\s+[Bb]è(?![\p{L}\p{N}]))';
    }
    $pattern = '/(?<![\p{L}\p{N}])(?:' . implode('|', $alts) . ')(?![\p{L}\p{N}])' . $tail . '/u';
    return preg_match($pattern, $text) === 1;
}

/** True when Vietnamese text calls the student in a cutesy way, e.g. "Bé yêu ơi", "Em ơi", "Chào bạn". */
function s2g_vi_has_cutesy_vocative(string $text): bool
{
    return preg_match(
        '/(?<![\p{L}\p{N}])(?:bé\s+yêu(?:\s+ơi)?|bé\s+ơi|em\s+yêu(?:\s+ơi)?|em\s+ơi|bạn\s+yêu(?:\s+ơi)?|bạn\s+ơi|chào\s+(?:bé|em|bạn))(?![\p{L}\p{N}])/iu',
        $text,
    ) === 1;
}

/** @return list<string>|null */
function s2g_paragraphs(mixed $value): ?array
{
    if (!is_array($value) || count($value) < 1 || count($value) > 4) {
        return null;
    }
    $out = [];
    foreach ($value as $item) {
        if (!is_string($item)) {
            return null;
        }
        $text = trim($item);
        $len = function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
        if ($len < 40 || $len > 800) {
            return null;
        }
        if (preg_match('/https?:\/\//i', $text) || stripos($text, '<script') !== false) {
            return null;
        }
        $out[] = $text;
    }
    return $out;
}

function s2g_endpoint(): string
{
    $override = getenv('GEMINI_API_URL');
    if (is_string($override) && str_starts_with($override, 'https://')) {
        return $override;
    }
    return 'https://generativelanguage.googleapis.com/v1beta/models/' . S2G_MODEL . ':generateContent';
}

/** @param array<string, string> $fields */
function s2g_call_gemini(string $key, array $fields): ?array
{
    $payload = [
        'contents' => [[
            'role' => 'user',
            'parts' => [['text' => s2g_prompt($fields)]],
        ]],
        'generationConfig' => [
            'maxOutputTokens' => 1400,
            'responseMimeType' => 'application/json',
            'responseJsonSchema' => [
                'type' => 'object',
                'properties' => [
                    'vi' => ['type' => 'array', 'items' => ['type' => 'string']],
                    'en' => ['type' => 'array', 'items' => ['type' => 'string']],
                ],
                'required' => ['vi', 'en'],
            ],
        ],
    ];

    $ch = curl_init(s2g_endpoint());
    if ($ch === false) {
        return null;
    }
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $key,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 12,
    ]);
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if (!is_string($raw) || $status < 200 || $status >= 300) {
        return null;
    }
    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return null;
    }
    $parts = $decoded['candidates'][0]['content']['parts'] ?? null;
    if (!is_array($parts)) {
        return null;
    }
    $text = '';
    foreach ($parts as $part) {
        if (!is_array($part) || !empty($part['thought'])) {
            continue;
        }
        if (isset($part['text']) && is_string($part['text'])) {
            $text .= $part['text'];
        }
    }
    $text = trim($text);
    $text = preg_replace('/^```(?:json)?\s*/', '', $text) ?? $text;
    $text = preg_replace('/\s*```$/', '', $text) ?? $text;
    $parsed = json_decode(trim($text), true);
    return s2g_validate_copy($parsed, $fields);
}

function s2g_cache_path(string $hash): string
{
    return sys_get_temp_dir() . '/s2g-cache-' . $hash . '.json';
}

function s2g_rate_ok(string $ip): bool
{
    $file = sys_get_temp_dir() . '/s2g-rate-' . hash('sha256', $ip);
    $now = time();
    $hits = [];
    if (is_file($file)) {
        $decoded = json_decode((string) file_get_contents($file), true);
        if (is_array($decoded)) {
            foreach ($decoded as $stamp) {
                if (is_int($stamp) && $stamp > $now - 3600) {
                    $hits[] = $stamp;
                }
            }
        }
    }
    if (count($hits) >= S2G_RATE_LIMIT) {
        return false;
    }
    $hits[] = $now;
    file_put_contents($file, json_encode($hits), LOCK_EX);
    return true;
}

function s2g_origin_ok(): bool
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

function s2g_json(int $status, array $body): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
}

function s2g_handle(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        s2g_json(405, ['error' => 'method']);
        return;
    }
    if (!s2g_origin_ok()) {
        s2g_json(403, ['error' => 'origin']);
        return;
    }
    $raw = file_get_contents('php://input');
    if (!is_string($raw) || strlen($raw) > 4000) {
        s2g_json(400, ['error' => 'body']);
        return;
    }
    $fields = s2g_fields(json_decode($raw, true));
    if ($fields === null) {
        s2g_json(400, ['error' => 'choices']);
        return;
    }

    $hash = hash('sha256', S2G_PROMPT_VERSION . '|' . S2G_MODEL . '|' . json_encode($fields, JSON_UNESCAPED_UNICODE));
    $cacheFile = s2g_cache_path($hash);
    if (is_file($cacheFile) && (time() - (int) filemtime($cacheFile)) < S2G_CACHE_TTL) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        $valid = s2g_validate_copy($cached, $fields);
        if ($valid !== null) {
            s2g_json(200, $valid + ['source' => 'gemini']);
            return;
        }
    }

    $key = s2g_key();
    if ($key === '') {
        s2g_json(503, ['error' => 'unconfigured']);
        return;
    }
    $ip = is_string($_SERVER['REMOTE_ADDR'] ?? null) ? $_SERVER['REMOTE_ADDR'] : '0';
    if (!s2g_rate_ok($ip)) {
        s2g_json(429, ['error' => 'busy']);
        return;
    }
    $copy = s2g_call_gemini($key, $fields);
    if ($copy === null) {
        s2g_json(502, ['error' => 'unavailable']);
        return;
    }
    file_put_contents($cacheFile, json_encode($copy, JSON_UNESCAPED_UNICODE), LOCK_EX);
    s2g_json(200, $copy + ['source' => 'gemini']);
}

function s2g_self_test(): int
{
    $fields = [
        'subjectVi' => 'Voi',
        'subjectEn' => 'Elephant',
        'action' => 'Con voi đang kéo gỗ.',
        'place' => 'Trong rừng già.',
        'mediumVi' => 'Màu chì',
        'mediumEn' => 'Coloured pencils',
        'sizeVi' => 'A4',
        'sizeEn' => 'A4',
    ];
    $good = [
        'vi' => [
            'Bạn đã chọn Voi. Voi thật thường đẩy cây, kéo gỗ và đào hố nước giữa rừng.',
            'Lên mạng tìm ảnh Voi đang làm việc và Voi đứng cạnh cây cối, bùn, nước.',
            'Hãy vẽ nhiều dáng Voi kéo gỗ trong rừng già, kèm môi trường xung quanh.',
        ],
        'en' => [
            'You chose an Elephant. A real elephant pushes trees, pulls logs, and digs water holes.',
            'Search for photos of an Elephant at work beside trees, mud, and water.',
            'Draw many Elephant poses pulling logs in an old forest, plus the surroundings.',
        ],
    ];
    if (s2g_validate_copy($good, $fields) === null) {
        fwrite(STDERR, "expected good copy to pass\n");
        return 1;
    }
    $wrong = $good;
    $wrong['en'] = [
        'You chose a beaver. A beaver chews trees and builds a dam by the river.',
        'Search for beaver photos at work with branches and water.',
        'Draw many beaver poses around the dam and the riverbank.',
    ];
    if (s2g_validate_copy($wrong, $fields) !== null) {
        fwrite(STDERR, "expected a different animal to fail\n");
        return 1;
    }
    $linked = $good;
    $linked['vi'][1] = 'Tìm ảnh tại https://example.com/voi rồi vẽ Voi bên cây.';
    if (s2g_validate_copy($linked, $fields) !== null) {
        fwrite(STDERR, "expected a link to fail\n");
        return 1;
    }
    if (s2g_fields(['subjectVi' => '  Voi  ', 'subjectEn' => 'Elephant']) === null) {
        fwrite(STDERR, "expected trimmed subject to pass\n");
        return 1;
    }
    if (s2g_fields(['subjectVi' => 'Voi']) !== null) {
        fwrite(STDERR, "expected a missing English name to fail\n");
        return 1;
    }
    $childPronoun = $good;
    $childPronoun['vi'][0] = 'Em đã chọn Voi. Voi thật thường đẩy cây, kéo gỗ và đào hố nước giữa rừng.';
    if (s2g_validate_copy($childPronoun, $fields) !== null) {
        fwrite(STDERR, "expected a Vietnamese em pronoun to fail\n");
        return 1;
    }
    $babyPronoun = $good;
    $babyPronoun['vi'][1] = 'Bé lên mạng tìm ảnh Voi đang làm việc và Voi đứng cạnh cây cối.';
    if (s2g_validate_copy($babyPronoun, $fields) !== null) {
        fwrite(STDERR, "expected a Vietnamese bé pronoun to fail\n");
        return 1;
    }
    $prompt = s2g_prompt($fields);
    if (!str_contains($prompt, 'Voi') || !str_contains($prompt, 'Elephant') || !str_contains($prompt, 'kéo gỗ')) {
        fwrite(STDERR, "prompt missing the student's choices\n");
        return 1;
    }
    if (!str_contains($prompt, '"bạn"') || str_contains($prompt, 'Vietnamese uses "em"')) {
        fwrite(STDERR, "prompt must address a student without age group as bạn\n");
        return 1;
    }
    // Age-group pronouns: 4-7 bé, 8-11 em, 12-16 / unknown bạn.
    $cases = [
        '4-7' => ['bé', 'Bé đã chọn Voi. Voi thật thường đẩy cây, kéo gỗ và đào hố nước giữa rừng.', 'Em đã chọn Voi.', 'Bạn đã chọn Voi.'],
        '8-11' => ['em', 'Em đã chọn Voi. Voi thật thường đẩy cây, kéo gỗ và đào hố nước giữa rừng.', 'Bé đã chọn Voi.', 'Bạn đã chọn Voi.'],
        '12-16' => ['bạn', 'Bạn đã chọn Voi. Voi thật thường đẩy cây, kéo gỗ và đào hố nước giữa rừng.', 'Bé đã chọn Voi.', 'Em đã chọn Voi.'],
    ];
    foreach ($cases as $age => [$pronoun, $okText, $badA, $badB]) {
        $ageFields = $fields;
        $ageFields['ageGroup'] = s2g_age_group($age);
        $copy = $good;
        $copy['vi'][0] = $okText;
        $copy['vi'][1] = 'Hãy lên mạng tìm kiếm ảnh Voi đang làm việc và Voi đứng cạnh cây cối, cùng bạn bè xem.';
        $copy['vi'][1] = str_replace('bạn bè', $pronoun === 'bạn' ? 'cả nhà' : 'bạn bè', $copy['vi'][1]);
        if (s2g_validate_copy($copy, $ageFields) === null) {
            fwrite(STDERR, "expected $pronoun copy to pass for $age\n");
            return 1;
        }
        foreach ([$badA, $badB] as $bad) {
            $badCopy = $copy;
            $badCopy['vi'][0] = $bad . ' Voi thật thường đẩy cây, kéo gỗ và đào hố nước giữa rừng.';
            if (s2g_validate_copy($badCopy, $ageFields) !== null) {
                fwrite(STDERR, "expected wrong pronoun to fail for $age: $bad\n");
                return 1;
            }
        }
        if (!str_contains(s2g_prompt($ageFields), 'address the student as "' . $pronoun . '"')) {
            fwrite(STDERR, "prompt must use $pronoun for $age\n");
            return 1;
        }
    }
    $young = $fields;
    $young['ageGroup'] = '4-7';
    foreach (['Bé yêu ơi, Bé đã chọn Voi.', 'Bé ơi, Bé đã chọn Voi.', 'Chào bé! Bé đã chọn Voi.', 'Bé đã chọn Voi. Em ơi hãy xem.'] as $cute) {
        $cuteCopy = $good;
        $cuteCopy['vi'][0] = $cute . ' Voi thật thường đẩy cây, kéo gỗ và đào hố nước giữa rừng.';
        if (s2g_validate_copy($cuteCopy, $young) !== null) {
            fwrite(STDERR, "expected a cutesy vocative to fail: $cute\n");
            return 1;
        }
    }
    $plainYoung = $good;
    $plainYoung['vi'][0] = 'Bé đã chọn Voi. Voi thật thường đẩy cây, kéo gỗ và đào hố nước giữa rừng.';
    if (s2g_validate_copy($plainYoung, $young) === null) {
        fwrite(STDERR, "expected a plain Bé opening to pass for 4-7\n");
        return 1;
    }
    if (!str_contains(s2g_prompt($young), 'Bé yêu ơi')) {
        fwrite(STDERR, "prompt must forbid cutesy vocatives\n");
        return 1;
    }
    foreach ([null, '', 'all', 5, '9-10'] as $unknown) {
        if (s2g_age_group($unknown) !== '12-16') {
            fwrite(STDERR, "unknown age group must default to 12-16\n");
            return 1;
        }
    }
    if (s2g_age_group('4–7') !== '4-7' || s2g_age_group(' 8-11 ') !== '8-11') {
        fwrite(STDERR, "age group normalization failed\n");
        return 1;
    }
    if (s2g_vi_has_pronoun('Hãy tìm kiếm ảnh.', ['em']) || s2g_vi_has_pronoun('Voi và bạn bè.', ['bạn'])) {
        fwrite(STDERR, "word boundary check failed\n");
        return 1;
    }
    fwrite(STDOUT, "self-test ok\n");
    return 0;
}

if (PHP_SAPI === 'cli') {
    $cmd = $argv[1] ?? '';
    exit($cmd === 'self-test' ? s2g_self_test() : 1);
}

s2g_handle();
