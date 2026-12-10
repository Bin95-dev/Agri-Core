<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function initials(string $first, string $last): string {
    return mb_strtoupper(mb_substr(trim($first), 0, 1) . mb_substr(trim($last), 0, 1)) ?: '?';
}

// --- Input filters (raw values for SQL binding; escaped only when printed) ---
$selectedProvince     = trim($_GET['province'] ?? '');
$selectedMunicipality = trim($_GET['municipality'] ?? '');
$search               = trim($_GET['q'] ?? '');
$farmer_id            = filter_input(INPUT_GET, 'farmer_id', FILTER_VALIDATE_INT);

$results        = [];
$farmer         = null;
$provinces      = [];
$municipalities = [];
$error          = null;

try {
    if (!isset($pdo) || $pdo === null) {
        throw new Exception('Database connection not established');
    }

    // --- Provinces ---
    $provinces = $pdo->query("SELECT DISTINCT farmer_address_prv
        FROM rsbsa_list
        WHERE farmer_address_prv IN ('Maguindanao del Norte', 'Maguindanao del Sur', 'Basilan', 'Tawi-Tawi', 'Sulu', 'Lanao Del Sur')
        ORDER BY farmer_address_prv ASC")->fetchAll(PDO::FETCH_ASSOC);

    // --- Municipalities ---
    if ($selectedProvince !== '') {
        $stmt = $pdo->prepare("SELECT DISTINCT farmer_address_mun
                               FROM rsbsa_list
                               WHERE farmer_address_prv = ?
                               ORDER BY farmer_address_mun");
        $stmt->execute([$selectedProvince]);
        $municipalities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --- Search farmers (one row per farmer; GROUP BY satisfies ONLY_FULL_GROUP_BY) ---
    if ($search !== '') {
        $sql = "SELECT
                    MIN(id) AS id,
                    rsbsa_no, first_name, middle_name, last_name,
                    farmer_address_prv, farmer_address_mun,
                    GROUP_CONCAT(DISTINCT cropname SEPARATOR ', ') AS commodities,
                    GROUP_CONCAT(DISTINCT crop_area SEPARATOR ', ') AS area_size,
                    MAX(contact_num) AS contact_num
                FROM rsbsa_list
                WHERE agency = 'MAFAR'";
        $params = [];

        if ($selectedProvince !== '') {
            $sql .= " AND farmer_address_prv = ?";
            $params[] = $selectedProvince;
        }
        if ($selectedMunicipality !== '') {
            $sql .= " AND farmer_address_mun = ?";
            $params[] = $selectedMunicipality;
        }

        $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR rsbsa_no LIKE ?)";
        $term = "%$search%";
        array_push($params, $term, $term, $term);

        $sql .= " GROUP BY rsbsa_no, first_name, middle_name, last_name, farmer_address_prv, farmer_address_mun
                  ORDER BY last_name ASC, first_name ASC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($farmer_id) {
        $stmt = $pdo->prepare("SELECT * FROM rsbsa_list WHERE id = ? AND agency = 'MAFAR'");
        $stmt->execute([$farmer_id]);
        $farmer = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
} catch (Exception $ex) {
    error_log('farmer search error: ' . $ex->getMessage());
    $error = 'A database error occurred. Please try again later.';
}

/* ======================= AJAX: farmer ID card ======================= */
if (isset($_GET['ajax']) && $_GET['ajax'] == '1') {
    if (!$farmer) {
        http_response_code(404);
        echo '<div class="fs-alert danger"><i class="bi bi-exclamation-triangle-fill"></i> Farmer not found.</div>';
        exit;
    }

    $qrCodeUrl = null;
    if (!empty($farmer['rsbsa_no'])) {
        $qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($farmer['rsbsa_no']);
    }

    $cropQuery = $pdo->prepare("SELECT cropname, crop_area FROM rsbsa_list WHERE rsbsa_no = ? AND agency = 'MAFAR'");
    $cropQuery->execute([$farmer['rsbsa_no']]);
    $crops = $cropQuery->fetchAll(PDO::FETCH_ASSOC);

    $fullName = trim(preg_replace('/\s+/', ' ', ($farmer['first_name'] ?? '') . ' ' . ($farmer['middle_name'] ?? '') . ' ' . ($farmer['last_name'] ?? '')));
    $address  = implode(', ', array_filter([
        trim($farmer['farmer_address_bgy'] ?? ''),
        trim($farmer['farmer_address_mun'] ?? ''),
        trim($farmer['farmer_address_prv'] ?? ''),
    ]));
    ?>
    <div class="fs-idcard">
        <div class="fs-idcard-head">
            <div class="fs-idcard-avatar"><?= e(initials($farmer['first_name'] ?? '', $farmer['last_name'] ?? '')) ?></div>
            <div>
                <div class="fs-idcard-name"><?= e($fullName) ?></div>
                <span class="fs-idcard-badge"><i class="bi bi-patch-check-fill"></i> MAFAR Farmer</span>
            </div>
        </div>

        <div class="fs-idcard-body">
            <div class="fs-info-row"><i class="bi bi-credit-card-2-front"></i><div><div class="fs-info-label">RSBSA No</div><div class="fs-info-value"><?= e($farmer['rsbsa_no'] ?? '') ?></div></div></div>
            <div class="fs-info-row"><i class="bi bi-geo-alt"></i><div><div class="fs-info-label">Address</div><div class="fs-info-value"><?= e($address ?: '—') ?></div></div></div>
            <div class="fs-info-row"><i class="bi bi-telephone"></i><div><div class="fs-info-label">Contact</div><div class="fs-info-value"><?= e($farmer['contact_num'] ?? 'N/A') ?></div></div></div>

            <div class="fs-section-title">Commodities</div>
            <?php if ($crops): ?>
                <div class="fs-crops">
                    <?php foreach ($crops as $c): ?>
                        <div class="fs-crop"><span><i class="bi bi-flower1"></i> <?= e($c['cropname']) ?></span><b><?= e($c['crop_area']) ?> ha</b></div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="fs-muted mb-0"><i>No commodities available</i></p>
            <?php endif; ?>
        </div>

        <div class="fs-idcard-foot">
            <?php if ($qrCodeUrl): ?>
                <img src="<?= e($qrCodeUrl) ?>" alt="QR Code" width="140" height="140">
            <?php endif; ?>
            <small>MAFAR – Farmer ID</small>
        </div>
    </div>
    <?php
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
    :root {
        --fs-bg: #f4f6fb; --fs-surface: #fff; --fs-border: #e5e9f2; --fs-text: #1e293b; --fs-muted: #64748b;
        --fs-primary: #4f46e5; --fs-primary-soft: #eef2ff;
        --fs-ok: #059669; --fs-ok-soft: #ecfdf5;
        --fs-warn: #d97706; --fs-warn-soft: #fffbeb;
        --fs-danger: #dc2626; --fs-danger-soft: #fef2f2;
        --fs-radius: 14px; --fs-shadow: 0 1px 2px rgba(16,24,40,.04), 0 4px 16px rgba(16,24,40,.06);
    }
    body { background: var(--fs-bg); font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif; color: var(--fs-text); }

    .fs-page { max-width: 1240px; margin: 0 auto; padding: 32px 20px 60px; }
    .fs-page *, .fs-idcard * { box-sizing: border-box; }
    .fs-head { margin-bottom: 24px; }
    .fs-head h1 { font-size: 1.6rem; font-weight: 700; margin: 0; letter-spacing: -.02em; }
    .fs-head p { margin: 4px 0 0; color: var(--fs-muted); font-size: .92rem; }
    .fs-muted { color: var(--fs-muted); }

    .fs-card { background: var(--fs-surface); border: 1px solid var(--fs-border); border-radius: var(--fs-radius); box-shadow: var(--fs-shadow); overflow: hidden; margin-bottom: 24px; }
    .fs-card-head { padding: 16px 22px; border-bottom: 1px solid var(--fs-border); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .fs-card-title { margin: 0; font-size: 1.02rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
    .fs-card-title .mi { width: 34px; height: 34px; border-radius: 10px; background: var(--fs-primary-soft); color: var(--fs-primary); display: grid; place-items: center; }
    .fs-card-body { padding: 22px; }

    /* Filters */
    .fs-filters { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 18px; align-items: end; }
    .fs-label { display: block; font-size: .8rem; font-weight: 600; color: #334155; margin-bottom: 6px; }
    .fs-field { width: 100%; border: 1px solid var(--fs-border); border-radius: 10px; background: #f8fafc; padding: 11px 14px; font: 400 .92rem 'Inter', sans-serif; color: var(--fs-text); transition: all .15s ease; }
    .fs-field:focus { outline: none; border-color: var(--fs-primary); background: #fff; box-shadow: 0 0 0 4px rgba(79,70,229,.12); }
    .fs-searchrow { display: flex; gap: 8px; }
    .fs-searchbox { position: relative; flex: 1; }
    .fs-searchbox i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--fs-muted); }
    .fs-searchbox .fs-field { padding-left: 38px; }

    .fs-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border: 0; cursor: pointer; border-radius: 10px; padding: 11px 16px; font: 600 .9rem 'Inter', sans-serif; transition: all .15s ease; text-decoration: none; white-space: nowrap; }
    .fs-btn-primary { background: var(--fs-primary); color: #fff; box-shadow: 0 4px 12px rgba(79,70,229,.3); }
    .fs-btn-primary:hover { background: #4338ca; color: #fff; transform: translateY(-1px); }
    .fs-btn-ghost { background: #fff; color: var(--fs-text); border: 1px solid var(--fs-border); }
    .fs-btn-ghost:hover { background: var(--fs-primary-soft); color: var(--fs-primary); border-color: #c7d2fe; }
    .fs-btn-ok { background: var(--fs-ok); color: #fff; }
    .fs-btn-ok:hover { background: #047857; color: #fff; }
    .fs-btn-warn { background: var(--fs-warn-soft); color: var(--fs-warn); }
    .fs-btn-warn:hover { background: var(--fs-warn); color: #fff; }
    .fs-btn-sm { padding: 7px 14px; font-size: .84rem; border-radius: 9px; }

    /* Results */
    .fs-table-wrap { overflow-x: auto; }
    .fs-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
    .fs-table th { background: #f8fafc; color: var(--fs-muted); font-size: .75rem; text-transform: uppercase; letter-spacing: .06em; font-weight: 600; padding: 14px 18px; text-align: left; border-bottom: 1px solid var(--fs-border); white-space: nowrap; }
    .fs-table td { padding: 14px 18px; border-bottom: 1px solid #f1f5f9; font-size: .92rem; vertical-align: middle; }
    .fs-table tbody tr:hover { background: #f8faff; }
    .fs-table tbody tr:last-child td { border-bottom: 0; }
    .fs-person { display: flex; align-items: center; gap: 12px; font-weight: 600; white-space: nowrap; }
    .fs-avatar { width: 38px; height: 38px; border-radius: 50%; background: var(--fs-primary); color: #fff; display: grid; place-items: center; font-size: .82rem; font-weight: 700; flex-shrink: 0; }
    .fs-chip { font-family: ui-monospace, Menlo, monospace; font-size: .8rem; background: #f1f5f9; color: var(--fs-muted); padding: 3px 8px; border-radius: 6px; white-space: nowrap; }
    .fs-tag { display: inline-flex; padding: 3px 10px; margin: 2px 4px 2px 0; border-radius: 999px; font-size: .78rem; font-weight: 600; background: var(--fs-ok-soft); color: var(--fs-ok); }

    .fs-empty { text-align: center; padding: 56px 20px; color: var(--fs-muted); }
    .fs-empty i { display: block; font-size: 2.4rem; margin-bottom: 10px; color: #cbd5e1; }
    .fs-alert { margin-bottom: 20px; padding: 14px 18px; border-radius: 12px; font-weight: 500; display: flex; gap: 10px; align-items: center; }
    .fs-alert.danger { background: var(--fs-danger-soft); color: var(--fs-danger); }

    /* Modals */
    #farmerModal .modal-content, #qrScannerModal .modal-content { border: 0; border-radius: 18px; box-shadow: 0 24px 60px rgba(15,23,42,.25); overflow: hidden; }
    #farmerModal .modal-header, #qrScannerModal .modal-header { border-bottom: 1px solid var(--fs-border); padding: 18px 24px; }
    #farmerModal .modal-title, #qrScannerModal .modal-title { font-weight: 700; font-size: 1.05rem; display: flex; align-items: center; gap: 10px; }
    #farmerModal .modal-title .mi, #qrScannerModal .modal-title .mi { width: 34px; height: 34px; border-radius: 10px; background: var(--fs-primary-soft); color: var(--fs-primary); display: grid; place-items: center; }
    #farmerModal .modal-body { padding: 24px; background: #f8fafc; }

    /* ID card (loaded via ajax) */
    .fs-idcard { max-width: 440px; margin: 0 auto; background: #fff; border-radius: 16px; overflow: hidden; box-shadow: 0 8px 28px rgba(15,23,42,.12); border: 1px solid var(--fs-border); font-family: 'Inter', sans-serif; color: var(--fs-text); }
    .fs-idcard-head { display: flex; align-items: center; gap: 16px; padding: 20px; background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%); color: #fff; }
    .fs-idcard-avatar { width: 64px; height: 64px; border-radius: 16px; background: rgba(255,255,255,.2); display: grid; place-items: center; font-size: 1.3rem; font-weight: 700; flex-shrink: 0; }
    .fs-idcard-name { font-size: 1.1rem; font-weight: 700; line-height: 1.25; margin-bottom: 6px; }
    .fs-idcard-badge { display: inline-flex; align-items: center; gap: 6px; font-size: .75rem; font-weight: 600; background: rgba(255,255,255,.18); padding: 3px 10px; border-radius: 999px; }
    .fs-idcard-body { padding: 18px 20px 20px; }
    .fs-info-row { display: flex; gap: 12px; align-items: flex-start; padding: 10px 0; border-bottom: 1px dashed var(--fs-border); }
    .fs-info-row i { width: 32px; height: 32px; border-radius: 9px; background: var(--fs-primary-soft); color: var(--fs-primary); display: grid; place-items: center; flex-shrink: 0; font-size: .9rem; }
    .fs-info-label { font-size: .7rem; text-transform: uppercase; letter-spacing: .06em; color: var(--fs-muted); font-weight: 600; }
    .fs-info-value { font-weight: 600; font-size: .92rem; word-break: break-word; }
    .fs-section-title { margin: 18px 0 10px; font-size: .75rem; text-transform: uppercase; letter-spacing: .06em; color: var(--fs-muted); font-weight: 700; }
    .fs-crops { display: flex; flex-direction: column; gap: 8px; }
    .fs-crop { display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; border-radius: 10px; background: var(--fs-ok-soft); color: var(--fs-ok); font-size: .9rem; font-weight: 500; }
    .fs-crop b { font-weight: 700; }
    .fs-idcard-foot { text-align: center; padding: 16px; background: #f8fafc; border-top: 1px solid var(--fs-border); }
    .fs-idcard-foot img { display: block; margin: 0 auto 8px; border-radius: 10px; background: #fff; padding: 6px; border: 1px solid var(--fs-border); }
    .fs-idcard-foot small { color: var(--fs-muted); font-weight: 600; }
    .fs-loading { text-align: center; padding: 40px 0; color: var(--fs-muted); }

    /* Scanner */
    .fs-viewfinder { position: relative; border-radius: 14px; overflow: hidden; background: #0f172a; height: 300px; }
    .fs-viewfinder video { width: 100%; height: 100%; object-fit: cover; display: block; }
    .fs-frame { position: absolute; inset: 50% auto auto 50%; width: 190px; height: 190px; transform: translate(-50%, -50%); pointer-events: none; border-radius: 16px; box-shadow: 0 0 0 999px rgba(15,23,42,.45); }
    .fs-frame::before, .fs-frame::after { content: ''; position: absolute; inset: 0; border-radius: 16px; border: 3px solid transparent; }
    .fs-frame::before { border-top-color: #818cf8; border-left-color: #818cf8; clip-path: polygon(0 0, 35% 0, 35% 35%, 0 35%); }
    .fs-frame::after { border-bottom-color: #818cf8; border-right-color: #818cf8; clip-path: polygon(65% 65%, 100% 65%, 100% 100%, 65% 100%); }
    .fs-viewfinder.idle .fs-frame { display: none; }
    .fs-scan-placeholder { position: absolute; inset: 0; display: grid; place-items: center; color: #94a3b8; font-size: .9rem; text-align: center; }
    .fs-scan-placeholder i { display: block; font-size: 2.4rem; margin-bottom: 8px; }
    .fs-viewfinder:not(.idle) .fs-scan-placeholder { display: none; }
    .fs-status { margin-top: 14px; padding: 10px 14px; border-radius: 10px; font-size: .88rem; font-weight: 500; background: var(--fs-primary-soft); color: var(--fs-primary); text-align: center; }
    .fs-status.error { background: var(--fs-danger-soft); color: var(--fs-danger); }
    .fs-scan-actions { display: flex; gap: 8px; justify-content: center; margin-top: 16px; flex-wrap: wrap; }
</style>

<div class="fs-page">

    <div class="fs-head">
        <h1>Farmer &amp; Fisherfolk Search</h1>
        <p>Search registered farmers by name or RSBSA number, or scan a farmer ID QR code.</p>
    </div>

    <?php if ($error): ?>
        <div class="fs-alert danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?></div>
    <?php endif; ?>

    <!-- FILTERS -->
    <div class="fs-card">
        <div class="fs-card-body">
            <form method="get" id="searchForm" autocomplete="off">
                <div class="fs-filters">
                    <div>
                        <label class="fs-label" for="province">Province</label>
                        <select name="province" id="province" class="fs-field">
                            <option value="">All provinces</option>
                            <?php foreach ($provinces as $p): ?>
                                <option value="<?= e($p['farmer_address_prv']) ?>" <?= $selectedProvince === $p['farmer_address_prv'] ? 'selected' : '' ?>>
                                    <?= e($p['farmer_address_prv']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <?php if ($selectedProvince !== ''): ?>
                    <div>
                        <label class="fs-label" for="municipality">Municipality</label>
                        <select name="municipality" id="municipality" class="fs-field">
                            <option value="">All municipalities</option>
                            <?php foreach ($municipalities as $m): ?>
                                <option value="<?= e($m['farmer_address_mun']) ?>" <?= $selectedMunicipality === $m['farmer_address_mun'] ? 'selected' : '' ?>>
                                    <?= e($m['farmer_address_mun']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div>
                        <label class="fs-label" for="q">Search</label>
                        <div class="fs-searchrow">
                            <div class="fs-searchbox">
                                <i class="bi bi-search"></i>
                                <input type="search" name="q" id="q" value="<?= e($search) ?>" class="fs-field" placeholder="Name or RSBSA No">
                            </div>
                            <button type="button" class="fs-btn fs-btn-ghost" id="scanQRBtn" title="Scan QR code" aria-label="Scan QR code"><i class="bi bi-qr-code-scan"></i></button>
                            <button type="submit" class="fs-btn fs-btn-primary" aria-label="Search"><i class="bi bi-search"></i></button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- RESULTS -->
    <?php if (!empty($results)): ?>
    <div class="fs-card">
        <div class="fs-card-head">
            <h2 class="fs-card-title"><span class="mi"><i class="bi bi-people"></i></span>Results</h2>
            <span class="fs-muted" style="font-size:.85rem"><?= number_format(count($results)) ?> farmer<?= count($results) === 1 ? '' : 's' ?> found</span>
        </div>
        <div class="fs-table-wrap">
            <table class="fs-table">
                <thead>
                    <tr>
                        <th>Farmer</th>
                        <th>RSBSA No</th>
                        <th>Province</th>
                        <th>Municipality</th>
                        <th>Commodities</th>
                        <th>Farm Area Size</th>
                        <th style="text-align:right">Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($results as $r):
                    $name = trim(preg_replace('/\s+/', ' ', ($r['first_name'] ?? '') . ' ' . ($r['middle_name'] ?? '') . ' ' . ($r['last_name'] ?? '')));
                    $crops = array_filter(array_map('trim', explode(',', (string)($r['commodities'] ?? ''))));
                ?>
                    <tr>
                        <td><div class="fs-person"><span class="fs-avatar"><?= e(initials($r['first_name'] ?? '', $r['last_name'] ?? '')) ?></span><?= e($name) ?></div></td>
                        <td><span class="fs-chip"><?= e($r['rsbsa_no']) ?></span></td>
                        <td><?= e($r['farmer_address_prv']) ?></td>
                        <td><?= e($r['farmer_address_mun']) ?></td>
                        <td><?php foreach ($crops as $c): ?><span class="fs-tag"><?= e($c) ?></span><?php endforeach; ?></td>
                        <td><?= e($r['area_size']) ?></td>
                        <td style="text-align:right">
                            <button class="fs-btn fs-btn-ghost fs-btn-sm view-farmer" data-id="<?= (int)$r['id'] ?>" data-bs-toggle="modal" data-bs-target="#farmerModal">
                                <i class="bi bi-person-vcard"></i> View
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php elseif ($search !== '' && !$error): ?>
        <div class="fs-card"><div class="fs-empty"><i class="bi bi-person-x"></i>No farmers found for “<?= e($search) ?>”.</div></div>
    <?php elseif (!$error): ?>
        <div class="fs-card"><div class="fs-empty"><i class="bi bi-search"></i>Enter a name or RSBSA number — or scan a QR code — to find a farmer.</div></div>
    <?php endif; ?>
</div>

<!-- Farmer Modal -->
<div class="modal fade" id="farmerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><span class="mi"><i class="bi bi-person-vcard"></i></span>Farmer Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="farmerDetails">
                <div class="fs-loading"><div class="spinner-border"></div><p class="mt-2 mb-0">Loading…</p></div>
            </div>
        </div>
    </div>
</div>

<!-- QR Scanner Modal -->
<div class="modal fade" id="qrScannerModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><span class="mi"><i class="bi bi-qr-code-scan"></i></span>Scan QR Code</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="fs-viewfinder idle" id="viewfinder">
                    <video id="qrVideo" playsinline muted></video>
                    <canvas id="qrCanvas" style="display:none;"></canvas>
                    <div class="fs-frame"></div>
                    <div class="fs-scan-placeholder"><div><i class="bi bi-camera-video"></i>Camera is off</div></div>
                </div>
                <div id="scannerStatus" class="fs-status">Press “Start Scanner” to begin</div>
                <div class="fs-scan-actions">
                    <button id="startScannerBtn" class="fs-btn fs-btn-ok"><i class="bi bi-camera-video"></i> Start Scanner</button>
                    <button id="stopScannerBtn" class="fs-btn fs-btn-warn" style="display:none;"><i class="bi bi-camera-video-off"></i> Stop Scanner</button>
                    <button id="switchCameraBtn" class="fs-btn fs-btn-ghost" style="display:none;"><i class="bi bi-arrow-repeat"></i> Switch Camera</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Beep sound -->
<audio id="qrSound" preload="auto">
    <source src="/fca/assets/beep.mp3" type="audio/mpeg">
</audio>

<!-- JS dependencies -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>

<script>
const $ = id => document.getElementById(id);

/* ---------- Filters ---------- */
// Changing province reloads the form; clear municipality so a stale value isn't sent.
$('province').addEventListener('change', function () {
    const mun = $('municipality');
    if (mun) mun.value = '';
    this.form.submit();
});
const munSelect = $('municipality');
if (munSelect) munSelect.addEventListener('change', function () { this.form.submit(); });

/* ---------- Farmer detail ---------- */
document.querySelectorAll('.view-farmer').forEach(btn => {
    btn.addEventListener('click', () => {
        const body = $('farmerDetails');
        body.innerHTML = '<div class="fs-loading"><div class="spinner-border"></div><p class="mt-2 mb-0">Loading…</p></div>';
        fetch(`?farmer_id=${encodeURIComponent(btn.dataset.id)}&ajax=1`)
            .then(res => res.text())
            .then(html => { body.innerHTML = html; })
            .catch(() => { body.innerHTML = '<div class="fs-alert danger"><i class="bi bi-exclamation-triangle-fill"></i> Error loading farmer details</div>'; });
    });
});

/* ---------- QR scanner ---------- */
let qrStream = null;
let qrInterval = null;
let currentFacingMode = 'environment';   // rear camera first (phones); falls back automatically

const startBtn = $('startScannerBtn'), stopBtn = $('stopScannerBtn'), switchBtn = $('switchCameraBtn');
const video = $('qrVideo'), canvas = $('qrCanvas'), statusDiv = $('scannerStatus'), viewfinder = $('viewfinder');
const qrScannerModal = $('qrScannerModal');

function setStatus(text, isError) {
    statusDiv.textContent = text;
    statusDiv.classList.toggle('error', !!isError);
}

function playBeep() {
    const audio = $('qrSound');
    if (!audio) return;
    try {
        audio.currentTime = 0;
        const p = audio.play();
        if (p !== undefined) p.catch(err => console.warn('Beep blocked:', err));
    } catch (e) { console.warn('Beep error:', e); }
}

function resetScannerButtons() {
    startBtn.style.display = 'inline-flex';
    stopBtn.style.display = 'none';
    switchBtn.style.display = 'none';
    viewfinder.classList.add('idle');
}

async function startQRScanner() {
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        setStatus('Camera access requires a secure (HTTPS) connection.', true);
        return;
    }

    setStatus('Requesting camera access…');
    startBtn.style.display = 'none';
    stopBtn.style.display = 'inline-flex';
    switchBtn.style.display = 'inline-flex';

    try {
        if (qrStream) qrStream.getTracks().forEach(t => t.stop());
        qrStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: currentFacingMode } } });
        video.srcObject = qrStream;
        await video.play();
        viewfinder.classList.remove('idle');
        setStatus('Camera active — point at a QR code');
        startQRScanningLoop();
    } catch (err) {
        const msg = err.name === 'NotAllowedError' ? 'Camera permission was denied.'
                  : err.name === 'NotFoundError'   ? 'No camera was found on this device.'
                  : 'Camera error: ' + err.message;
        setStatus(msg, true);
        resetScannerButtons();
    }
}

function startQRScanningLoop() {
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    qrInterval = setInterval(() => {
        if (video.readyState !== video.HAVE_ENOUGH_DATA) return;
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
        const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
        const code = jsQR(img.data, img.width, img.height);
        if (code && code.data) {
            playBeep();
            handleQRCode(code.data);
        }
    }, 150);
}

function stopQRScanner() {
    if (qrInterval) clearInterval(qrInterval);
    qrInterval = null;
    if (qrStream) { qrStream.getTracks().forEach(t => t.stop()); qrStream = null; }
    video.srcObject = null;
    resetScannerButtons();
    setStatus('Scanner stopped');
}

function switchCamera() {
    currentFacingMode = currentFacingMode === 'user' ? 'environment' : 'user';
    stopQRScanner();
    setTimeout(startQRScanner, 400);
}

// A scanned code searches across all provinces so an active filter can't hide the farmer.
function handleQRCode(data) {
    stopQRScanner();
    const inst = bootstrap.Modal.getInstance(qrScannerModal);
    if (inst) inst.hide();
    $('q').value = data.trim();
    $('province').value = '';
    if ($('municipality')) $('municipality').value = '';
    $('searchForm').submit();
}

$('scanQRBtn').addEventListener('click', () => bootstrap.Modal.getOrCreateInstance(qrScannerModal).show());
startBtn.addEventListener('click', startQRScanner);
stopBtn.addEventListener('click', stopQRScanner);
switchBtn.addEventListener('click', switchCamera);
qrScannerModal.addEventListener('hidden.bs.modal', stopQRScanner);
window.addEventListener('beforeunload', () => {
    if (qrStream) qrStream.getTracks().forEach(t => t.stop());
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>