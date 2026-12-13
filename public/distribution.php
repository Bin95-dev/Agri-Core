<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Flash message after a non-AJAX save
$successMessage = null;
if (isset($_SESSION['distribution_success'])) {
    $successMessage = $_SESSION['distribution_success'];
    unset($_SESSION['distribution_success']);
}

// Inputs (raw value for SQL binding, escaped only when printed)
$q         = trim($_GET['q'] ?? '');
$page      = max(1, filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1);
$farmer_id = filter_input(INPUT_GET, 'farmer_id', FILTER_VALIDATE_INT) ?: 0;
$limit     = 10;

$results    = [];
$farmer     = null;
$total      = 0;
$totalPages = 1;
$errorMsg   = null;

try {
    // Total for pagination
    $where  = "WHERE agency = 'MAFAR'";
    if ($q !== '') {
        $where .= " AND (rsbsa_no LIKE :q OR first_name LIKE :q OR last_name LIKE :q)";
    }

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM rsbsa_list $where");
    if ($q !== '') $countStmt->bindValue(':q', "%$q%", PDO::PARAM_STR);
    $countStmt->execute();
    $total      = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($total / $limit));
    $page       = min($page, $totalPages);
    $offset     = ($page - 1) * $limit;

    // Farmer search
    $sql = "SELECT id, rsbsa_no, first_name, middle_name, last_name, farmer_address_prv, farmer_address_mun, cropname, crop_area
            FROM rsbsa_list $where
            ORDER BY last_name, first_name
            LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);
    if ($q !== '') $stmt->bindValue(':q', "%$q%", PDO::PARAM_STR);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Selected farmer
    if ($farmer_id) {
        $stmt = $pdo->prepare("SELECT * FROM rsbsa_list WHERE id = ? AND agency = 'MAFAR'");
        $stmt->execute([$farmer_id]);
        $farmer = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (Exception $ex) {
    error_log('distribution.php error: ' . $ex->getMessage());
    $errorMsg = 'A database error occurred. Please try again later.';
}

function fullName(array $f): string {
    return trim(preg_replace('/\s+/', ' ', ($f['first_name'] ?? '') . ' ' . ($f['middle_name'] ?? '') . ' ' . ($f['last_name'] ?? '')));
}
function initials(array $f): string {
    $a = mb_substr(trim($f['first_name'] ?? ''), 0, 1);
    $b = mb_substr(trim($f['last_name'] ?? ''), 0, 1);
    return mb_strtoupper($a . $b) ?: '?';
}
function pageUrl(int $p, string $q): string {
    return '?' . http_build_query(['q' => $q, 'page' => $p]);
}

$pageTitle = "Seed Distribution";
include __DIR__ . '/../includes/header.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

<style>
    /* TypeScript-inspired tokens: TS blue, slate neutrals, monospace for data */
    :root {
        --ds-bg: #f6f8fb;
        --ds-surface: #ffffff;
        --ds-border: #e1e7ef;
        --ds-border-strong: #cbd5e1;
        --ds-text: #0f172a;
        --ds-muted: #64748b;
        --ds-primary: #3178c6;
        --ds-primary-hover: #235a97;
        --ds-primary-soft: #eaf2fb;
        --ds-warn: #b7791f;
        --ds-warn-soft: #fdf3dc;
        --ds-danger: #d6336c;
        --ds-danger-soft: #fde8ef;
        --ds-radius: 8px;
        --ds-radius-sm: 6px;
        --ds-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    }

    body { background: var(--ds-bg); }

    .ds-page {
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        color: var(--ds-text);
        max-width: 1120px;
        margin: 0 auto;
        padding: 28px 16px 64px;
        -webkit-font-smoothing: antialiased;
    }
    .ds-page *, .ds-page *::before, .ds-page *::after { box-sizing: border-box; }

    /* ---------- Header ---------- */
    .ds-head { padding-bottom: 18px; margin-bottom: 22px; border-bottom: 1px solid var(--ds-border); }
    .ds-title { font-size: 1.5rem; font-weight: 700; letter-spacing: -.02em; margin: 0; }
    .ds-subtitle { color: var(--ds-muted); margin: 4px 0 0; font-size: .92rem; }

    /* ---------- Stepper ---------- */
    .ds-steps { display: flex; align-items: center; gap: 10px; margin-bottom: 24px; flex-wrap: wrap; }
    .ds-step { display: flex; align-items: center; gap: 10px; font-size: .86rem; font-weight: 550; color: var(--ds-muted); }
    .ds-step .n {
        width: 24px; height: 24px; border-radius: 6px; display: grid; place-items: center;
        background: #e9eef5; color: var(--ds-muted); font-family: var(--ds-mono); font-size: .76rem; font-weight: 600;
    }
    .ds-step.active { color: var(--ds-text); }
    .ds-step.active .n { background: var(--ds-primary); color: #fff; }
    .ds-step.done { color: var(--ds-primary); }
    .ds-step.done .n { background: var(--ds-primary-soft); color: var(--ds-primary); }
    .ds-step-line { width: 40px; height: 2px; background: var(--ds-border-strong); border-radius: 2px; }
    .ds-step-line.done { background: var(--ds-primary); }

    /* ---------- Cards ---------- */
    .ds-card {
        background: var(--ds-surface); border: 1px solid var(--ds-border);
        border-radius: var(--ds-radius);
        margin-bottom: 20px; overflow: hidden;
    }
    .ds-card-head {
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        padding: 14px 24px; border-bottom: 1px solid var(--ds-border); background: #fbfcfe;
    }
    .ds-card-title { display: flex; align-items: center; gap: 12px; margin: 0; font-size: .95rem; font-weight: 600; }
    .ds-card-icon {
        width: 32px; height: 32px; border-radius: 6px; display: grid; place-items: center;
        background: var(--ds-primary-soft); color: var(--ds-primary); font-size: 1rem; flex-shrink: 0;
    }
    .ds-card-body { padding: 24px; }
    .ds-meta { color: var(--ds-muted); font-size: .82rem; font-family: var(--ds-mono); }

    /* ---------- Buttons ---------- */
    .ds-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        height: 40px; padding: 0 18px; font-size: .88rem; font-weight: 600; font-family: inherit;
        border-radius: var(--ds-radius-sm); border: 1px solid transparent; text-decoration: none; cursor: pointer;
        transition: background .15s, border-color .15s, box-shadow .15s;
    }
    .ds-btn-primary { background: var(--ds-primary); color: #fff; }
    .ds-btn-primary:hover:not(:disabled) { background: var(--ds-primary-hover); color: #fff; }
    .ds-btn-primary:focus-visible { outline: none; box-shadow: 0 0 0 4px rgba(49,120,198,.28); }
    .ds-btn-ghost { background: #fff; color: var(--ds-text); border-color: var(--ds-border-strong); }
    .ds-btn-ghost:hover { background: var(--ds-bg); border-color: #94a3b8; color: var(--ds-text); }
    .ds-btn-ghost:focus-visible { outline: none; box-shadow: 0 0 0 4px rgba(49,120,198,.2); }
    .ds-btn-sm { height: 32px; padding: 0 12px; font-size: .82rem; }
    .ds-btn:disabled { opacity: .7; cursor: progress; }

    /* ---------- Fields ---------- */
    .ds-search { display: flex; gap: 12px; flex-wrap: wrap; }
    .ds-search-box { position: relative; flex: 1 1 320px; }
    .ds-search-box > i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: #94a3b8; pointer-events: none; }
    .ds-control {
        width: 100%; height: 40px; padding: 0 12px; font: inherit; font-size: .9rem; color: var(--ds-text);
        background: #fff; border: 1px solid var(--ds-border-strong); border-radius: var(--ds-radius-sm);
        transition: border-color .15s, box-shadow .15s; appearance: none; -webkit-appearance: none;
    }
    .ds-search-box .ds-control { padding-left: 38px; }
    select.ds-control {
        padding-right: 36px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2364748b' viewBox='0 0 16 16'%3E%3Cpath d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 12px center;
    }
    textarea.ds-control { height: auto; min-height: 96px; padding: 10px 12px; resize: vertical; line-height: 1.5; }
    .ds-control::placeholder { color: #9aa5b4; }
    .ds-control:hover:not(:disabled):not([readonly]) { border-color: #94a3b8; }
    .ds-control:focus { outline: none; border-color: var(--ds-primary); box-shadow: 0 0 0 3px rgba(49,120,198,.18); }
    .ds-control[readonly] { background: #f1f5f9; color: var(--ds-muted); cursor: not-allowed; font-family: var(--ds-mono); font-size: .86rem; }
    .ds-control.is-invalid { border-color: var(--ds-danger); }

    .ds-label { display: block; font-size: .82rem; font-weight: 600; margin-bottom: 6px; }
    .ds-label .req { color: var(--ds-danger); margin-left: 2px; }
    .ds-label .opt { color: var(--ds-muted); font-weight: 400; margin-left: 4px; }
    .ds-hint { margin-top: 6px; font-size: .78rem; color: var(--ds-muted); min-height: 1.2em; font-family: var(--ds-mono); }
    .ds-hint.warn { color: var(--ds-warn); }
    .ds-hint.bad  { color: var(--ds-danger); }

    .ds-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .ds-full { grid-column: 1 / -1; }
    @media (max-width: 640px) { .ds-form-grid { grid-template-columns: 1fr; } }

    /* ---------- Table ---------- */
    .ds-table-wrap { overflow-x: auto; }
    .ds-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
    .ds-table th {
        background: #f8fafc; color: var(--ds-muted); font-size: .78rem; font-weight: 600;
        padding: 11px 18px; text-align: left; border-bottom: 1px solid var(--ds-border); white-space: nowrap;
    }
    .ds-table td { padding: 13px 18px; border-bottom: 1px solid #eef2f7; font-size: .9rem; vertical-align: middle; }
    .ds-table tbody tr:hover { background: #f8fafc; }
    .ds-table tbody tr:last-child td { border-bottom: 0; }
    .ds-person { display: flex; align-items: center; gap: 12px; font-weight: 600; white-space: nowrap; }
    .ds-avatar {
        width: 36px; height: 36px; border-radius: 6px; background: var(--ds-primary-soft); color: var(--ds-primary);
        display: grid; place-items: center; font-family: var(--ds-mono); font-size: .78rem; font-weight: 600; flex-shrink: 0;
    }
    .ds-chip {
        font-family: var(--ds-mono); font-size: .76rem; background: var(--ds-primary-soft); color: var(--ds-primary-hover);
        padding: 3px 8px; border-radius: 4px; white-space: nowrap; font-weight: 500;
    }
    .ds-tag {
        display: inline-flex; padding: 3px 9px; border-radius: 4px; font-family: var(--ds-mono);
        font-size: .76rem; font-weight: 600; background: #e4f6ee; color: #1a9d6a;
    }

    /* ---------- Pagination ---------- */
    .ds-pager {
        display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        padding: 12px 24px; border-top: 1px solid var(--ds-border); background: #f8fafc;
    }
    .ds-pages { display: flex; gap: 4px; flex-wrap: wrap; }
    .ds-pages a, .ds-pages span {
        min-width: 32px; height: 32px; padding: 0 10px; display: grid; place-items: center;
        border-radius: 6px; font-family: var(--ds-mono); font-size: .8rem; font-weight: 500; text-decoration: none; color: var(--ds-text);
    }
    .ds-pages a:hover { background: var(--ds-primary-soft); }
    .ds-pages .current { background: var(--ds-primary); color: #fff; }
    .ds-pages .gap { color: var(--ds-muted); }
    .ds-pages .disabled { color: #cbd5e1; pointer-events: none; }

    /* ---------- Distribution layout ---------- */
    .ds-layout { display: grid; grid-template-columns: 320px 1fr; gap: 20px; align-items: start; }
    @media (max-width: 860px) { .ds-layout { grid-template-columns: 1fr; } }
    .ds-layout .ds-card { margin-bottom: 0; }

    .ds-profile { display: flex; align-items: center; gap: 14px; padding: 20px 24px; border-bottom: 1px solid var(--ds-border); background: #fbfcfe; }
    .ds-profile .ds-avatar { width: 50px; height: 50px; font-size: 1rem; border-radius: 8px; background: var(--ds-primary); color: #fff; }
    .ds-profile h2 { font-size: 1.02rem; font-weight: 650; margin: 0 0 4px; }
    .ds-info { padding: 8px 24px 16px; margin: 0; }
    .ds-info-row { display: flex; align-items: flex-start; gap: 12px; padding: 12px 0; border-bottom: 1px solid #eef2f7; }
    .ds-info-row:last-child { border-bottom: 0; }
    .ds-info-row > i { color: var(--ds-primary); font-size: 1rem; margin-top: 2px; width: 18px; text-align: center; }
    .ds-info-label { font-size: .76rem; color: var(--ds-muted); }
    .ds-info-value { font-weight: 550; font-size: .92rem; word-break: break-word; }

    /* Stock summary under the form */
    .ds-summary {
        display: none; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;
        padding: 11px 16px; border-radius: 6px; border-left: 4px solid var(--ds-primary);
        background: var(--ds-primary-soft); color: #1d4f85; font-size: .86rem;
    }
    .ds-summary.show { display: flex; }
    .ds-summary.warn { background: var(--ds-warn-soft); color: var(--ds-warn); border-left-color: var(--ds-warn); }
    .ds-summary.bad { background: var(--ds-danger-soft); color: var(--ds-danger); border-left-color: var(--ds-danger); }

    /* ---------- Alerts / empty ---------- */
    .ds-alert {
        display: flex; gap: 12px; align-items: center; margin-bottom: 20px; padding: 12px 16px;
        border-radius: 6px; font-size: .9rem; border-left: 4px solid var(--ds-danger);
        background: var(--ds-danger-soft); color: #9d1f4d;
    }
    .ds-empty { text-align: center; padding: 48px 20px; color: var(--ds-muted); }
    .ds-empty i { display: block; font-size: 2rem; margin-bottom: 10px; color: #cbd5e1; }
    .ds-empty strong { display: block; color: var(--ds-text); font-weight: 600; margin-bottom: 2px; }

    @media (prefers-reduced-motion: reduce) {
        .ds-btn, .ds-control { transition: none; }
    }
</style>

<div class="ds-page">

    <div class="ds-head">
        <h1 class="ds-title">Seed distribution</h1>
        <p class="ds-subtitle">Find a registered farmer, then record the seeds given to them.</p>
    </div>

    <div class="ds-steps" aria-label="Progress">
        <div class="ds-step <?= $farmer ? 'done' : 'active' ?>">
            <span class="n"><?= $farmer ? '<i class="bi bi-check-lg"></i>' : '1' ?></span> Find farmer
        </div>
        <span class="ds-step-line <?= $farmer ? 'done' : '' ?>"></span>
        <div class="ds-step <?= $farmer ? 'active' : '' ?>"><span class="n">2</span> Record distribution</div>
    </div>

    <?php if ($errorMsg): ?>
        <div class="ds-alert" role="alert"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($errorMsg) ?></div>
    <?php endif; ?>

    <?php if (!$farmer): ?>
        <!-- SEARCH -->
        <div class="ds-card">
            <div class="ds-card-head">
                <h2 class="ds-card-title"><span class="ds-card-icon"><i class="bi bi-search"></i></span>Search rice farmers</h2>
            </div>
            <div class="ds-card-body">
                <form method="get" class="ds-search">
                    <div class="ds-search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" name="q" class="ds-control" placeholder="Search by name or RSBSA number" value="<?= e($q) ?>" autofocus aria-label="Search farmers">
                    </div>
                    <button class="ds-btn ds-btn-primary" type="submit">Search</button>
                    <?php if ($q !== ''): ?>
                        <a href="distribution.php" class="ds-btn ds-btn-ghost">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
        </div>

        <!-- RESULTS -->
        <?php if ($results): ?>
        <div class="ds-card">
            <div class="ds-card-head">
                <h2 class="ds-card-title"><span class="ds-card-icon"><i class="bi bi-people"></i></span>Results</h2>
                <span class="ds-meta"><?= number_format($total) ?> farmer<?= $total === 1 ? '' : 's' ?> found</span>
            </div>
            <div class="ds-table-wrap">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th>Farmer</th>
                            <th>RSBSA no.</th>
                            <th>Province</th>
                            <th>Municipality</th>
                            <th>Commodity</th>
                            <th>Area size</th>
                            <th style="text-align:right"><span class="visually-hidden">Action</span></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($results as $f): ?>
                        <tr>
                            <td><div class="ds-person"><span class="ds-avatar"><?= e(initials($f)) ?></span><?= e(fullName($f)) ?></div></td>
                            <td><span class="ds-chip"><?= e($f['rsbsa_no']) ?></span></td>
                            <td><?= e($f['farmer_address_prv']) ?></td>
                            <td><?= e($f['farmer_address_mun']) ?></td>
                            <td><span class="ds-tag"><?= e($f['cropname']) ?></span></td>
                            <td><?= e($f['crop_area']) ?></td>
                            <td style="text-align:right">
                                <a href="?<?= e(http_build_query(['farmer_id' => (int)$f['id'], 'q' => $q, 'page' => $page])) ?>" class="ds-btn ds-btn-primary ds-btn-sm">
                                    Select
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1):
                $start = max(1, $page - 2);
                $end   = min($totalPages, $page + 2);
                $from  = ($page - 1) * $limit + 1;
                $to    = min($total, $page * $limit);
            ?>
            <div class="ds-pager">
                <span class="ds-meta">Showing <?= $from ?>–<?= $to ?> of <?= number_format($total) ?></span>
                <nav class="ds-pages" aria-label="Pagination">
                    <a class="<?= $page <= 1 ? 'disabled' : '' ?>" href="<?= e(pageUrl(max(1, $page - 1), $q)) ?>" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>
                    <?php if ($start > 1): ?>
                        <a href="<?= e(pageUrl(1, $q)) ?>">1</a>
                        <?php if ($start > 2): ?><span class="gap">…</span><?php endif; ?>
                    <?php endif; ?>
                    <?php for ($i = $start; $i <= $end; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="current" aria-current="page"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= e(pageUrl($i, $q)) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($end < $totalPages): ?>
                        <?php if ($end < $totalPages - 1): ?><span class="gap">…</span><?php endif; ?>
                        <a href="<?= e(pageUrl($totalPages, $q)) ?>"><?= $totalPages ?></a>
                    <?php endif; ?>
                    <a class="<?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= e(pageUrl(min($totalPages, $page + 1), $q)) ?>" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>
                </nav>
            </div>
            <?php endif; ?>
        </div>
        <?php elseif ($q !== '' && !$errorMsg): ?>
            <div class="ds-card">
                <div class="ds-empty">
                    <i class="bi bi-person-x"></i>
                    <strong>No farmers found for “<?= e($q) ?>”</strong>
                    Check the spelling or try the RSBSA number.
                </div>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- DISTRIBUTION -->
        <div style="margin-bottom:16px">
            <a href="<?= e('distribution.php?' . http_build_query(['q' => $q, 'page' => $page])) ?>" class="ds-btn ds-btn-ghost ds-btn-sm"><i class="bi bi-arrow-left"></i> Back to results</a>
        </div>

        <div class="ds-layout">
            <!-- Farmer profile -->
            <div class="ds-card">
                <div class="ds-profile">
                    <div class="ds-avatar"><?= e(initials($farmer)) ?></div>
                    <div>
                        <h2><?= e(fullName($farmer)) ?></h2>
                        <span class="ds-chip">RSBSA <?= e($farmer['rsbsa_no']) ?></span>
                    </div>
                </div>
                <div class="ds-info">
                    <div class="ds-info-row"><i class="bi bi-flower1"></i><div><div class="ds-info-label">Commodity</div><div class="ds-info-value"><?= e($farmer['cropname'] ?? '—') ?></div></div></div>
                    <div class="ds-info-row"><i class="bi bi-rulers"></i><div><div class="ds-info-label">Area size</div><div class="ds-info-value"><?= e($farmer['crop_area'] ?? '—') ?></div></div></div>
                    <div class="ds-info-row"><i class="bi bi-geo-alt"></i><div><div class="ds-info-label">Location</div><div class="ds-info-value"><?= e(trim(($farmer['farmer_address_mun'] ?? '') . ', ' . ($farmer['farmer_address_prv'] ?? ''), ', ') ?: '—') ?></div></div></div>
                    <div class="ds-info-row"><i class="bi bi-telephone"></i><div><div class="ds-info-label">Contact no.</div><div class="ds-info-value"><?= e($farmer['contact_num'] ?? '—') ?></div></div></div>
                </div>
            </div>

            <!-- Form -->
            <div class="ds-card">
                <div class="ds-card-head">
                    <h2 class="ds-card-title"><span class="ds-card-icon"><i class="bi bi-box-seam"></i></span>Distribution details</h2>
                </div>
                <div class="ds-card-body">
                    <form id="distributionForm" method="post" action="process_distribution.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="farmer_id" value="<?= (int)$farmer['id'] ?>">
                        <input type="hidden" name="rsbsa_no" value="<?= e($farmer['rsbsa_no']) ?>">

                        <div class="ds-form-grid">
                            <div>
                                <label class="ds-label" for="seedSelect">Seed type <span class="req">*</span></label>
                                <select name="seed_type" class="ds-control" id="seedSelect" required>
                                    <option value="">Loading seed stock…</option>
                                </select>
                                <div class="ds-hint" id="stockHint"></div>
                            </div>

                            <div>
                                <label class="ds-label" for="quantity">Quantity (bags) <span class="req">*</span></label>
                                <input type="number" name="quantity" id="quantity" class="ds-control" min="1" placeholder="0" required>
                                <div class="ds-hint" id="qtyHint"></div>
                            </div>

                            <div>
                                <label class="ds-label" for="distribution_date">Date <span class="req">*</span></label>
                                <input type="date" name="distribution_date" id="distribution_date" class="ds-control" required>
                            </div>

                            <div>
                                <label class="ds-label" for="commodityInput">Commodity</label>
                                <input type="text" id="commodityInput" name="commodity" class="ds-control" placeholder="Filled in from the seed type" readonly>
                            </div>

                            <div class="ds-full">
                                <label class="ds-label" for="remarks">Remarks <span class="opt">(optional)</span></label>
                                <textarea name="remarks" id="remarks" class="ds-control" rows="3" placeholder="Add any notes about this distribution"></textarea>
                            </div>

                            <div class="ds-full">
                                <div class="ds-summary" id="summary" aria-live="polite">
                                    <span id="summaryText"></span>
                                </div>
                            </div>

                            <div class="ds-full" style="display:flex; justify-content:flex-end; gap:12px; flex-wrap:wrap">
                                <a href="<?= e('distribution.php?' . http_build_query(['q' => $q, 'page' => $page])) ?>" class="ds-btn ds-btn-ghost">Cancel</a>
                                <button class="ds-btn ds-btn-primary" type="submit" id="saveBtn">
                                    <i class="bi bi-check2-circle"></i> <span>Save distribution</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true });
const BRAND = '#3178c6';

<?php if ($successMessage): ?>
Swal.fire({ icon: 'success', title: 'Saved', text: <?= json_encode($successMessage) ?>, confirmButtonColor: BRAND });
<?php endif; ?>

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('distributionForm');
    if (!form) return;

    const seedSelect     = document.getElementById('seedSelect');
    const commodityInput = document.getElementById('commodityInput');
    const quantityInput  = document.getElementById('quantity');
    const dateInput      = document.getElementById('distribution_date');
    const stockHint      = document.getElementById('stockHint');
    const qtyHint        = document.getElementById('qtyHint');
    const summary        = document.getElementById('summary');
    const summaryText    = document.getElementById('summaryText');
    const submitBtn      = document.getElementById('saveBtn');
    const submitHtml     = submitBtn.innerHTML;

    const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    dateInput.value = today();

    function setHint(el, text, level) {
        el.textContent = text || '';
        el.classList.toggle('warn', level === 'warn');
        el.classList.toggle('bad', level === 'bad');
    }

    // Live "remaining stock" summary
    function updateSummary() {
        const opt = seedSelect.selectedOptions[0];
        const qty = Number(quantityInput.value);
        if (!opt || !opt.dataset.qty) { summary.classList.remove('show', 'warn', 'bad'); return; }

        const available = Number(opt.dataset.qty);
        summary.classList.add('show');
        summary.classList.remove('warn', 'bad');

        if (!qty) {
            summaryText.textContent = `${available.toLocaleString()} bags available in stock.`;
            setHint(qtyHint, '');
        } else if (qty > available) {
            summary.classList.add('bad');
            summaryText.textContent = `Not enough stock: only ${available.toLocaleString()} bags available.`;
            setHint(qtyHint, `Maximum is ${available.toLocaleString()} bags`, 'bad');
        } else {
            const remaining = available - qty;
            if (remaining < 100) summary.classList.add('warn');
            summaryText.textContent = `${remaining.toLocaleString()} bags will remain after this distribution.`;
            setHint(qtyHint, '');
        }
    }

    function loadSeedStock(stockData = null) {
        if (!stockData) {
            fetch('distributionFetch_stock.php?_=' + Date.now())
                .then(res => res.json())
                .then(data => loadSeedStock(data))
                .catch(err => {
                    console.error(err);
                    seedSelect.innerHTML = '';
                    seedSelect.appendChild(new Option('Could not load stock. Refresh the page.', ''));
                });
            return;
        }

        seedSelect.innerHTML = '';
        seedSelect.appendChild(new Option('Select seed type', ''));

        stockData.forEach(item => {
            const qty = Number(item.stock_quantity) || 0;
            const label = qty <= 0
                ? `${item.commodity} – ${item.seed_type} (out of stock)`
                : `${item.commodity} – ${item.seed_type} (${qty.toLocaleString()} bags)`;
            const opt = new Option(label, item.seed_type);   // value stays seed_type, as before
            opt.dataset.commodity = item.commodity;
            opt.dataset.qty = qty;
            opt.disabled = qty <= 0;
            seedSelect.appendChild(opt);
        });

        commodityInput.value = '';
        quantityInput.removeAttribute('max');
        setHint(stockHint, '');
        setHint(qtyHint, '');
        updateSummary();
    }

    // Auto-fill commodity + cap quantity at available stock
    seedSelect.addEventListener('change', function () {
        seedSelect.classList.remove('is-invalid');
        const opt = this.selectedOptions[0];
        if (opt && opt.dataset.commodity) {
            commodityInput.value = opt.dataset.commodity;
            const qty = Number(opt.dataset.qty);
            quantityInput.max = qty;
            setHint(stockHint, `${qty.toLocaleString()} bags available`, qty < 100 ? 'warn' : '');
        } else {
            commodityInput.value = '';
            quantityInput.removeAttribute('max');
            setHint(stockHint, '');
        }
        updateSummary();
    });

    quantityInput.addEventListener('input', () => { quantityInput.classList.remove('is-invalid'); updateSummary(); });

    loadSeedStock();

    form.addEventListener('submit', function (e) {
        e.preventDefault();

        // Inline validation
        const opt = seedSelect.selectedOptions[0];
        const qty = Number(quantityInput.value);
        const available = opt && opt.dataset.qty ? Number(opt.dataset.qty) : 0;

        const seedBad = !seedSelect.value;
        const qtyBad  = !qty || qty < 1 || (opt && opt.dataset.qty && qty > available);
        const dateBad = !dateInput.value;

        seedSelect.classList.toggle('is-invalid', seedBad);
        quantityInput.classList.toggle('is-invalid', qtyBad);
        dateInput.classList.toggle('is-invalid', dateBad);

        if (seedBad || qtyBad || dateBad) {
            (seedBad ? seedSelect : qtyBad ? quantityInput : dateInput).focus();
            return;
        }

        // Confirm before saving
        Swal.fire({
            title: 'Save this distribution?',
            html: `<b>${qty.toLocaleString()}</b> bag${qty === 1 ? '' : 's'} of <b>${opt.textContent.split(' (')[0]}</b>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Save distribution',
            cancelButtonText: 'Review',
            confirmButtonColor: BRAND
        }).then(result => {
            if (!result.isConfirmed) return;

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> <span>Saving…</span>';

            fetch('process_distribution.php', { method: 'POST', body: new FormData(form) })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Toast.fire({ icon: 'success', title: data.message || 'Distribution saved' });
                        form.reset();
                        dateInput.value = today();
                        loadSeedStock(data.stock || null);
                    } else {
                        Swal.fire({ icon: 'error', title: 'Could not save', text: data.error || data.message || 'Unknown error', confirmButtonColor: BRAND });
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire({ icon: 'error', title: 'Something went wrong', text: 'The distribution may not have been saved. Please try again.', confirmButtonColor: BRAND });
                })
                .finally(() => {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = submitHtml;
                });
        });
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>