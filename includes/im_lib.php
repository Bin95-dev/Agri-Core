<?php
declare(strict_types=1);

/**
 * Intervention Monitoring - shared helpers (settings, auth, CSRF, file parsing).
 * Adjust the constants in the "Settings" block to match your AgriCore setup.
 */

/* ---------- Settings ---------- */
const IM_DB_FILE      = __DIR__ . '/../config/database.php';   // must create a PDO connection named $pdo
const IM_LOGIN_URL    = 'login.php';
const IM_UPLOAD_ROLES = ['admin', 'FCA_Admin', 'Agri'];      // roles allowed to upload files
const IM_MAX_BYTES    = 25 * 1024 * 1024;
const IM_MAX_ROWS     = 200000;
const IM_VALIDATE_URL = 'https://profiling-rsbsa.da.gov.ph/validate-profile/';
const IM_REGISTERED_HEADERS  = ['rsbsano', 'rsbsanumber', 'rsbsa'];
const IM_BENEFICIARY_HEADERS = ['rsbsacontrolno', 'rsbsacontrolnumber', 'rsbsacontrol'];
/* ---------- Session and response headers ---------- */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);
}
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

/* ---------- Database ---------- */
function im_db(): PDO
{
    static $conn = null;
    if ($conn instanceof PDO) {
        return $conn;
    }
    global $pdo;
    if (!($pdo instanceof PDO)) {
        // Load database.php in an isolated scope so its $pdo is captured here
        // even if the file was already required elsewhere in this request.
        $pdo = (static function (string $file): PDO {
            require $file;
            if (!isset($pdo) || !($pdo instanceof PDO)) {
                throw new RuntimeException('database.php must provide a PDO connection named $pdo.');
            }
            return $pdo;
        })(IM_DB_FILE);
    }
    $conn = $pdo;
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    return $conn;
}

/* ---------- Auth, CSRF, flash messages ---------- */
function im_require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . IM_LOGIN_URL);
        exit;
    }
}

function im_can_upload(): bool
{
    return in_array($_SESSION['role'] ?? '', IM_UPLOAD_ROLES, true);
}

function im_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function im_csrf_valid(string $token): bool
{
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function im_flash(string $type, string $message): void
{
    $_SESSION['im_flash'] = ['type' => $type, 'message' => $message];
}

function im_take_flash(): ?array
{
    $flash = $_SESSION['im_flash'] ?? null;
    unset($_SESSION['im_flash']);
    return $flash;
}

/* ---------- Text helpers ---------- */
function im_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function im_norm(mixed $value): string
{
    return strtolower((string) preg_replace('/[^a-z0-9]/i', '', (string) $value));
}

/** Matching key: "19-088-22-010-hbrnnz" and "19088 22010HBRNNZ" give the same key. */
function im_key(mixed $value): string
{
    return strtoupper(im_norm($value));
}

function im_utf8(string $value): string
{
    return mb_check_encoding($value, 'UTF-8') ? $value : mb_convert_encoding($value, 'UTF-8', 'Windows-1252');
}

/* ---------- File parsing ---------- */

/** Yields every row of a CSV or Excel file as an array of trimmed strings. */
function im_read_rows(string $path, string $ext): Generator
{
    if ($ext === 'csv') {
        $fh = fopen($path, 'rb');
        if ($fh === false) {
            throw new RuntimeException('Could not open the uploaded file.');
        }
        try {
            $first = (string) fgets($fh);
            rewind($fh);
            if (strncmp($first, "\xEF\xBB\xBF", 3) === 0) {   // skip UTF-8 BOM
                fread($fh, 3);
                $first = substr($first, 3);
            }
            $delimiter = ',';
            foreach ([';', "\t"] as $candidate) {
                if (substr_count($first, $candidate) > substr_count($first, $delimiter)) {
                    $delimiter = $candidate;
                }
            }
            while (($row = fgetcsv($fh, 0, $delimiter, '"', '')) !== false) {
                if ($row === [null]) {
                    continue;
                }
                yield array_map(fn($v) => trim(im_utf8((string) $v)), $row);
            }
        } finally {
            fclose($fh);
        }
        return;
    }

    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class) && is_file($autoload)) {
        require_once $autoload;
    }
    if (!class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class)) {
        throw new RuntimeException('Excel files need PhpSpreadsheet (composer require phpoffice/phpspreadsheet). Upload a CSV instead.');
    }
    $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReaderForFile($path);
    $reader->setReadDataOnly(true);
    $sheet = $reader->load($path)->getActiveSheet();
    foreach ($sheet->toArray(null, true, true, false) as $row) {
        yield array_map(fn($v) => trim((string) $v), $row);
    }
}

/** Finds the header row (within the first 20 rows). Returns [headers, keyColumn, generator at first data row]. */
function im_open_table(string $path, string $ext, array $aliases, string $expected): array
{
    $rows = im_read_rows($path, $ext);
    for ($n = 0; $rows->valid() && $n < 20; $n++, $rows->next()) {
        $row = $rows->current();
        foreach ($row as $col => $cell) {
            if (in_array(im_norm($cell), $aliases, true)) {
                $rows->next();
                return [im_headers($row), $col, $rows];
            }
        }
    }
    throw new RuntimeException('Could not find the "' . $expected . '" column in this file.');
}

function im_headers(array $row): array
{
    $out = [];
    $seen = [];
    foreach ($row as $i => $h) {
        $h = $h !== '' ? $h : 'Column ' . ($i + 1);
        $seen[$h] = ($seen[$h] ?? 0) + 1;
        $out[] = $seen[$h] > 1 ? $h . ' (' . $seen[$h] . ')' : $h;
    }
    return $out;
}

function im_assoc(array $headers, array $row): array
{
    $out = [];
    foreach ($headers as $i => $h) {
        $out[$h] = $row[$i] ?? '';
    }
    return $out;
}

/* ---------- Roles and remark reasons ---------- */
const IM_REMARK_ROLES = ['admin', 'FCA_Admin', 'Agri', 'validator'];   // may write remarks
const IM_ADMIN_ROLES  = ['admin'];                                      // may delete data
const IM_REMARK_REASONS = [
    'not_registered' => 'Not yet registered in RSBSA',
    'typo'           => 'Wrong or mistyped RSBSA number',
    'other_area'     => 'Registered in another province or list',
    'duplicate'      => 'Duplicate record',
    'for_validation' => 'For validation',
    'other'          => 'Other',
];

function im_can_remark(): bool
{
    return in_array($_SESSION['role'] ?? '', IM_REMARK_ROLES, true);
}

function im_is_admin(): bool
{
    return in_array($_SESSION['role'] ?? '', IM_ADMIN_ROLES, true);
}

/** SQL pieces shared by the page and the CSV export. Every row has rsbsa_no, rsbsa_key, row_json, cnt. */
function im_list_parts(string $status, string $q): array
{
    $where  = [];
    $params = [];
    if ($status === 'orphan') {
        $from   = 'FROM im_interventions t';
        $where[] = 'NOT EXISTS (SELECT 1 FROM im_registered r WHERE r.rsbsa_key = t.rsbsa_key)';
        $select = 'SELECT MIN(t.rsbsa_no) AS rsbsa_no, t.rsbsa_key, MIN(t.row_json) AS row_json, COUNT(*) AS cnt';
        $group  = ' GROUP BY t.rsbsa_key';
        $count  = 'SELECT COUNT(DISTINCT t.rsbsa_key) ';
    } else {
        $from   = 'FROM im_registered t';
        $select = 'SELECT t.rsbsa_no, t.rsbsa_key, t.row_json,
                   (SELECT COUNT(*) FROM im_interventions i WHERE i.rsbsa_key = t.rsbsa_key) AS cnt';
        $group  = '';
        $count  = 'SELECT COUNT(*) ';
        if ($status === 'received') {
            $where[] = 'EXISTS (SELECT 1 FROM im_interventions i WHERE i.rsbsa_key = t.rsbsa_key)';
        } elseif ($status === 'pending') {
            $where[] = 'NOT EXISTS (SELECT 1 FROM im_interventions i WHERE i.rsbsa_key = t.rsbsa_key)';
        }
    }
    if ($q !== '') {
        $where[]  = 't.search_text LIKE ?';
        $params[] = '%' . addcslashes(mb_strtolower($q), '%_\\') . '%';
    }
    return [
        'select' => $select,
        'from'   => $from,
        'where'  => $where ? ' WHERE ' . implode(' AND ', $where) : '',
        'group'  => $group,
        'count'  => $count,
        'params' => $params,
    ];
}

/** Saved remarks for the given RSBSA keys: key => [reason, note]. */
function im_remarks_for(PDO $pdo, array $keys): array
{
    if (!$keys) {
        return [];
    }
    $in   = implode(',', array_fill(0, count($keys), '?'));
    $stmt = $pdo->prepare("SELECT rsbsa_key, reason, note FROM im_remarks WHERE rsbsa_key IN ($in)");
    $stmt->execute(array_values($keys));
    $out = [];
    foreach ($stmt->fetchAll() as $r) {
        $out[$r['rsbsa_key']] = $r;
    }
    return $out;
}

/** Automatic explanation of why a beneficiary is not in the registry: key => text. */
function im_diagnose(PDO $pdo, array $keys): array
{
    if (!$keys) {
        return [];
    }
    $typical  = (int) $pdo->query(
        'SELECT CHAR_LENGTH(rsbsa_key) FROM im_registered GROUP BY 1 ORDER BY COUNT(*) DESC LIMIT 1'
    )->fetchColumn();
    $suffixes = array_values(array_unique(array_map(fn($k) => substr($k, -6), $keys)));
    $in       = implode(',', array_fill(0, count($suffixes), '?'));
    $stmt     = $pdo->prepare("SELECT rsbsa_key, rsbsa_no FROM im_registered WHERE RIGHT(rsbsa_key, 6) IN ($in)");
    $stmt->execute($suffixes);
    $bySuffix = [];
    foreach ($stmt->fetchAll() as $r) {
        $bySuffix[substr($r['rsbsa_key'], -6)][] = $r['rsbsa_no'];
    }

    $out = [];
    foreach ($keys as $k) {
        $notes   = ['Not found in the registered farmers list'];
        $similar = $bySuffix[substr($k, -6)] ?? [];
        if ($similar) {
            $notes[] = 'same ending as registered ' . implode(', ', array_slice($similar, 0, 2)) . ' (check for a typo)';
        }
        if ($typical > 0 && strlen($k) !== $typical) {
            $notes[] = 'has ' . strlen($k) . " characters, registered numbers usually have $typical";
        }
        $out[$k] = implode('; ', $notes);
    }
    return $out;
}

/** Stops spreadsheet formula injection: cells starting with = + - @ are prefixed with an apostrophe. */
function im_csv_safe(array $cells): array
{
    return array_map(
        fn($c) => is_string($c) && $c !== '' && strpbrk($c[0], "=+-@\t\r") !== false ? "'" . $c : $c,
        $cells
    );
}