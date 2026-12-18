<?php
session_start();
require __DIR__ . '/../config/database.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Get user data
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user) {
        session_destroy();
        header('Location: login.php');
        exit;
    }
} catch (PDOException $e) {
    error_log("User data fetch error: " . $e->getMessage());
    die("Error loading user data. Please try again later.");
}

// Policy acceptance (only prompt on first login)
$policies_accepted = false;
$show_policy_modal = false;

if ($user['policy_accepted'] ?? false) {
    $policies_accepted = true;
} elseif (isset($_SESSION['policies_accepted']) && $_SESSION['policies_accepted']) {
    $policies_accepted = true;
} else {
    if (!isset($_SESSION['policy_modal_shown'])) {
        $show_policy_modal = true;
        $_SESSION['policy_modal_shown'] = true;
    }
}

// Document stats
$docStats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0, 'in_review' => 0];
$recentDocuments = [];

try {
    if ($user['role'] === 'admin') {
        $query = "SELECT status, COUNT(*) as count FROM documents GROUP BY status";
        $recentQuery = "SELECT * FROM documents ORDER BY created_at DESC LIMIT 5";
        $params = [];
    } else {
        $query = "SELECT status, COUNT(*) as count FROM documents WHERE submitted_by = ? GROUP BY status";
        $recentQuery = "SELECT * FROM documents WHERE submitted_by = ? ORDER BY created_at DESC LIMIT 5";
        $params = [$user['id']];
    }

    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    while ($row = $stmt->fetch()) {
        $docStats['total'] += $row['count'];
        if (array_key_exists($row['status'], $docStats)) {
            $docStats[$row['status']] = $row['count'];
        }
    }

    $recentStmt = $pdo->prepare($recentQuery);
    $recentStmt->execute($params);
    $recentDocuments = $recentStmt->fetchAll();
} catch (PDOException $e) {
    error_log("Dashboard data error: " . $e->getMessage());
}

// Totals
$userStats = $pdo->query("SELECT COUNT(*) AS total_users FROM users")->fetch(PDO::FETCH_ASSOC);
$comStats = $pdo->query("SELECT COUNT(DISTINCT commodity) AS total_commdoties FROM seed_stocks")->fetch(PDO::FETCH_ASSOC);
$farmersStats = $pdo->query("SELECT COUNT(*) AS total_farmers FROM (SELECT rsbsa_no FROM rsbsa_list GROUP BY rsbsa_no) t")->fetch(PDO::FETCH_ASSOC);
$disStats = $pdo->query("SELECT COUNT(DISTINCT id) AS total_distributed FROM distributions")->fetch(PDO::FETCH_ASSOC);
$arStats = $pdo->query("SELECT COUNT(DISTINCT id) AS total_AR FROM acknowledgement")->fetch(PDO::FETCH_ASSOC);

// Intervention registry coverage
$interventionStats = $pdo->query("
    SELECT COUNT(DISTINCT r.rsbsa_key) AS registered,
           COUNT(DISTINCT CASE WHEN i.rsbsa_key IS NOT NULL THEN r.rsbsa_key END) AS received
    FROM im_registered r
    LEFT JOIN im_interventions i ON i.rsbsa_key = r.rsbsa_key
")->fetch(PDO::FETCH_ASSOC);

// Program distribution, largest first
$programLabels = [];
$programCounts = [];
try {
    $stmt = $pdo->query("SELECT Program, COUNT(*) as count FROM acknowledgement WHERE Program IS NOT NULL GROUP BY Program ORDER BY count DESC");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $programLabels[] = $row['Program'] ?: 'Unspecified';
        $programCounts[] = (int) $row['count'];
    }
} catch (PDOException $e) {
    error_log("Program data error: " . $e->getMessage());
}

// Stock per commodity, largest first
$commodityLabels = [];
$commodityStocks = [];
$stmt = $pdo->query("SELECT commodity, SUM(stock_quantity) AS total_stock FROM seed_stocks GROUP BY commodity ORDER BY total_stock DESC");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $commodityLabels[] = $row['commodity'];
    $commodityStocks[] = (float) $row['total_stock'];
}

// Registered and received farmers per province from the uploaded registry
$provinceLabels = [];
$provinceRegisteredCounts = [];
$provinceReceivedCounts = [];
$stmt = $pdo->query("
    SELECT COALESCE(NULLIF(TRIM(JSON_UNQUOTE(JSON_EXTRACT(r.row_json, '$.farmer_address_prv'))), ''), 'Unknown province') AS province,
           COUNT(DISTINCT r.rsbsa_key) AS registered,
           COUNT(DISTINCT CASE WHEN i.rsbsa_key IS NOT NULL THEN r.rsbsa_key END) AS received
    FROM im_registered r
    LEFT JOIN im_interventions i ON i.rsbsa_key = r.rsbsa_key
    GROUP BY province
    ORDER BY registered DESC
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $provinceLabels[] = $row['province'];
    $provinceRegisteredCounts[] = (int) $row['registered'];
    $provinceReceivedCounts[] = (int) $row['received'];
}
$provinceHeight = max(340, count($provinceLabels) * 38 + 60);

// Total bags distributed to farmers in each province
$bagsProvinceLabels = [];
$bagsProvinceCounts = [];
$stmt = $pdo->query("
    SELECT COALESCE(NULLIF(TRIM(f.farmer_address_prv), ''), 'Unknown province') AS province,
           COALESCE(SUM(d.quantity), 0) AS total_bags
    FROM distributions d
    LEFT JOIN rsbsa_list f ON f.id = d.farmer_id
    GROUP BY COALESCE(NULLIF(TRIM(f.farmer_address_prv), ''), 'Unknown province')
    ORDER BY total_bags DESC
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $bagsProvinceLabels[] = $row['province'];
    $bagsProvinceCounts[] = (float) $row['total_bags'];
}
$bagsProvinceHeight = max(340, count($bagsProvinceLabels) * 38 + 60);

include __DIR__ . '/../includes/header.php';

$fmt = fn($n) => number_format((int) $n);
?>

<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600;700&display=swap');

    /* TypeScript-inspired tokens: TS blue, slate neutrals, monospace for data */
    :root {
        --ts-blue: #3178c6;
        --ts-blue-dark: #235a97;
        --ts-blue-soft: #eaf2fb;
        --ts-navy: #0b1b33;
        --ts-bg: #f6f8fb;
        --ts-surface: #ffffff;
        --ts-border: #e1e7ef;
        --ts-border-strong: #cbd5e1;
        --ts-text: #0f172a;
        --ts-muted: #64748b;
        --ts-green: #1a9d6a;
        --ts-green-soft: #e4f6ee;
        --ts-amber: #b7791f;
        --ts-amber-soft: #fdf3dc;
        --ts-red: #d6336c;
        --ts-red-soft: #fde8ef;
        --ts-violet: #6d5ad6;
        --ts-violet-soft: #eeeafc;
        --ts-radius: 8px;
        --ts-mono: 'JetBrains Mono', ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
    }

    .ts-page {
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        background: var(--ts-bg);
        color: var(--ts-text);
        min-height: 100vh;
        padding: 28px 24px 48px;
        -webkit-font-smoothing: antialiased;
    }

    .ts-container {
        max-width: 1320px;
        margin: 0 auto;
    }

    /* Header */
    .ts-top {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        padding-bottom: 20px;
        margin-bottom: 24px;
        border-bottom: 1px solid var(--ts-border);
    }

    .ts-title {
        display: flex;
        align-items: center;
        gap: 14px;
    }

    .ts-logo {
        width: 44px;
        height: 44px;
        border-radius: 6px;
        background: var(--ts-blue);
        color: #fff;
        display: grid;
        place-items: end end;
        padding: 0 5px 3px 0;
        font-family: var(--ts-mono);
        font-weight: 700;
        font-size: 1.05rem;
        flex-shrink: 0;
    }

    .ts-top h1 {
        font-size: 1.5rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        margin: 0 0 2px;
    }

    .ts-top p {
        margin: 0;
        color: var(--ts-muted);
        font-size: .92rem;
    }

    .ts-top p strong {
        color: var(--ts-text);
        font-weight: 600;
    }

    .ts-top-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .ts-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        border-radius: 6px;
        border: 1px solid var(--ts-border-strong);
        background: #fff;
        color: var(--ts-text);
        font-weight: 600;
        font-size: .86rem;
        cursor: pointer;
        text-decoration: none;
        transition: background .15s, border-color .15s;
    }

    .ts-btn:hover {
        background: var(--ts-bg);
        border-color: #94a3b8;
        color: var(--ts-text);
    }

    .ts-btn.primary {
        background: var(--ts-blue);
        border-color: var(--ts-blue);
        color: #fff;
    }

    .ts-btn.primary:hover {
        background: var(--ts-blue-dark);
        border-color: var(--ts-blue-dark);
        color: #fff;
    }

    .ts-btn.icon {
        padding: 6px 9px;
    }

    .ts-btn:focus-visible,
    .ts-tools input:focus-visible {
        outline: 3px solid rgba(49, 120, 198, .35);
        outline-offset: 2px;
    }

    .ts-btn:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    /* Banner */
    .ts-banner {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 12px 16px;
        margin-bottom: 20px;
        background: var(--ts-blue-soft);
        border: 1px solid #bcd5ef;
        border-left: 4px solid var(--ts-blue);
        border-radius: 6px;
        font-size: .9rem;
    }

    .ts-banner i {
        color: var(--ts-blue);
        font-size: 1.15rem;
    }

    .ts-banner .ts-btn {
        margin-left: auto;
    }

    /* Section titles */
    .ts-label {
        font-size: .92rem;
        font-weight: 600;
        margin: 0 0 12px;
    }

    .ts-label.spaced {
        margin-top: 28px;
    }

    /* Grids */
    .ts-grid {
        display: grid;
        gap: 16px;
    }

    .ts-kpis-4 {
        grid-template-columns: repeat(4, 1fr);
    }

    .ts-kpis-5 {
        grid-template-columns: repeat(5, 1fr);
    }

    .ts-row-2 {
        grid-template-columns: repeat(2, 1fr);
        margin-top: 20px;
    }

    .ts-row-3 {
        grid-template-columns: 1fr 1.4fr;
        margin-top: 20px;
    }

    @media (max-width: 1200px) {
        .ts-kpis-5 {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 992px) {
        .ts-kpis-4 {
            grid-template-columns: repeat(2, 1fr);
        }

        .ts-row-2,
        .ts-row-3 {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 640px) {

        .ts-kpis-4,
        .ts-kpis-5 {
            grid-template-columns: repeat(2, 1fr);
        }

        .ts-page {
            padding: 20px 14px 40px;
        }
    }

    /* KPI */
    .ts-kpi {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px;
        background: var(--ts-surface);
        border: 1px solid var(--ts-border);
        border-radius: var(--ts-radius);
        text-decoration: none;
        color: inherit;
    }

    a.ts-kpi:hover {
        border-color: var(--ts-blue);
        color: inherit;
    }

    .ts-kpi-icon {
        width: 40px;
        height: 40px;
        border-radius: 6px;
        display: grid;
        place-items: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .ts-kpi-value {
        font-family: var(--ts-mono);
        font-size: 1.5rem;
        font-weight: 600;
        letter-spacing: -0.03em;
        line-height: 1.1;
    }

    .ts-kpi-label {
        font-size: .8rem;
        color: var(--ts-muted);
        margin-top: 3px;
    }

    .tone-blue {
        background: var(--ts-blue-soft);
        color: var(--ts-blue);
    }

    .tone-green {
        background: var(--ts-green-soft);
        color: var(--ts-green);
    }

    .tone-amber {
        background: var(--ts-amber-soft);
        color: var(--ts-amber);
    }

    .tone-red {
        background: var(--ts-red-soft);
        color: var(--ts-red);
    }

    .tone-violet {
        background: var(--ts-violet-soft);
        color: var(--ts-violet);
    }

    /* Panels */
    .ts-panel {
        background: var(--ts-surface);
        border: 1px solid var(--ts-border);
        border-radius: var(--ts-radius);
        display: flex;
        flex-direction: column;
        min-width: 0;
        overflow: hidden;
    }

    .ts-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 14px 20px;
        border-bottom: 1px solid var(--ts-border);
        background: #fbfcfe;
    }

    .ts-panel-head h2 {
        font-size: .95rem;
        font-weight: 600;
        margin: 0;
    }

    .ts-panel-head small {
        display: block;
        font-weight: 400;
        font-size: .78rem;
        color: var(--ts-muted);
        margin-top: 2px;
    }

    .ts-tools {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .ts-tools input[type="month"] {
        border: 1px solid var(--ts-border-strong);
        border-radius: 6px;
        padding: 5px 10px;
        font-size: .82rem;
        font-family: var(--ts-mono);
        color: var(--ts-text);
        background: #fff;
    }

    .ts-panel-body {
        padding: 20px;
        flex: 1;
    }

    .ts-chart {
        position: relative;
        height: 300px;
    }

    .ts-chart.tall {
        height: 360px;
    }

    .ts-empty {
        display: grid;
        place-items: center;
        height: 100%;
        min-height: 160px;
        color: var(--ts-muted);
        font-size: .9rem;
        text-align: center;
    }

    /* Type chip: reads like a type annotation */
    .ts-chip {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 4px;
        background: var(--ts-blue-soft);
        color: var(--ts-blue-dark);
        font-family: var(--ts-mono);
        font-size: .76rem;
        font-weight: 600;
        white-space: nowrap;
    }

    /* Status radial + list */
    .ts-status {
        display: grid;
        grid-template-columns: minmax(220px, 1fr) 1fr;
        gap: 12px;
        align-items: center;
    }

    @media (max-width: 640px) {
        .ts-status {
            grid-template-columns: 1fr;
        }
    }

    .ts-st-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .ts-st-top {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: .88rem;
        margin-bottom: 6px;
    }

    .ts-st-dot {
        width: 10px;
        height: 10px;
        border-radius: 3px;
        flex-shrink: 0;
    }

    .ts-st-name {
        font-weight: 500;
    }

    .ts-st-count {
        margin-left: auto;
        font-family: var(--ts-mono);
        font-weight: 600;
    }

    .ts-st-pct {
        color: var(--ts-muted);
        min-width: 50px;
        text-align: right;
        font-family: var(--ts-mono);
        font-size: .78rem;
    }

    .ts-track {
        height: 6px;
        border-radius: 3px;
        background: #edf1f6;
        overflow: hidden;
    }

    .ts-track>span {
        display: block;
        height: 100%;
        border-radius: 3px;
        transition: width .7s cubic-bezier(.2, .8, .2, 1);
    }

    /* Ranked list */
    .ts-rank {
        list-style: none;
        margin: 0;
        padding: 0;
        max-height: 310px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .ts-rank-top {
        display: flex;
        align-items: baseline;
        gap: 10px;
        margin-bottom: 6px;
        font-size: .88rem;
    }

    .ts-rank-no {
        width: 22px;
        height: 22px;
        border-radius: 4px;
        display: grid;
        place-items: center;
        font-family: var(--ts-mono);
        font-size: .72rem;
        font-weight: 600;
        color: #fff;
        flex-shrink: 0;
        align-self: center;
    }

    .ts-rank-name {
        font-weight: 500;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .ts-rank-val {
        margin-left: auto;
        font-family: var(--ts-mono);
        font-weight: 600;
    }

    .ts-rank-pct {
        color: var(--ts-muted);
        font-family: var(--ts-mono);
        font-size: .78rem;
        min-width: 50px;
        text-align: right;
    }

    .ts-rank .ts-track {
        height: 8px;
    }

    .apexcharts-tooltip {
        border-radius: 6px !important;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .15) !important;
    }

    /* Table */
    .ts-table {
        width: 100%;
        border-collapse: collapse;
        font-size: .9rem;
    }

    .ts-table th {
        text-align: left;
        font-size: .78rem;
        font-weight: 600;
        color: var(--ts-muted);
        padding: 10px 20px;
        background: #f8fafc;
        border-bottom: 1px solid var(--ts-border);
    }

    .ts-table td {
        padding: 12px 20px;
        border-bottom: 1px solid var(--ts-border);
        vertical-align: middle;
    }

    .ts-table tr:last-child td {
        border-bottom: 0;
    }

    .ts-table tbody tr:hover {
        background: #f8fafc;
    }

    .ts-table small {
        color: var(--ts-muted);
    }

    .ts-date {
        font-family: var(--ts-mono);
        font-size: .8rem;
        color: var(--ts-muted);
    }

    .ts-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 2px 9px;
        border-radius: 4px;
        font-family: var(--ts-mono);
        font-size: .74rem;
        font-weight: 600;
    }

    .ts-pill::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .ts-pill.pending {
        background: var(--ts-amber-soft);
        color: var(--ts-amber);
    }

    .ts-pill.approved {
        background: var(--ts-green-soft);
        color: var(--ts-green);
    }

    .ts-pill.rejected {
        background: var(--ts-red-soft);
        color: var(--ts-red);
    }

    .ts-pill.in_review {
        background: var(--ts-blue-soft);
        color: var(--ts-blue);
    }

    /* Policy modal */
    .ts-overlay {
        position: fixed;
        inset: 0;
        background: rgba(11, 27, 51, .65);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        z-index: 9999;
        backdrop-filter: blur(3px);
    }

    .ts-overlay.active {
        display: flex;
    }

    .ts-modal {
        background: #fff;
        border-radius: 10px;
        box-shadow: 0 24px 60px rgba(11, 27, 51, .35);
        max-width: 880px;
        width: 100%;
        max-height: 90vh;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        font-family: 'Inter', system-ui, sans-serif;
        color: var(--ts-text);
    }

    .ts-modal-head {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 24px;
        border-bottom: 1px solid var(--ts-border);
    }

    .ts-modal-head h1 {
        font-size: 1.05rem;
        margin: 0;
        font-weight: 600;
    }

    .ts-modal-head p {
        margin: 0;
        font-size: .8rem;
        color: var(--ts-muted);
    }

    .ts-modal-close {
        margin-left: auto;
        border: 0;
        background: transparent;
        font-size: 1.5rem;
        line-height: 1;
        color: var(--ts-muted);
        border-radius: 6px;
        padding: 4px 10px;
        cursor: pointer;
    }

    .ts-modal-close:hover {
        background: var(--ts-bg);
    }

    .ts-modal-body {
        overflow-y: auto;
        padding: 24px;
        line-height: 1.6;
        font-size: .92rem;
    }

    .ts-policy {
        padding: 16px 18px;
        border: 1px solid var(--ts-border);
        border-left: 4px solid var(--ts-blue);
        border-radius: 6px;
        margin-bottom: 14px;
    }

    .ts-policy h2 {
        font-size: .98rem;
        font-weight: 600;
        margin: 0 0 8px;
    }

    .ts-policy p:last-child,
    .ts-policy ul:last-child {
        margin-bottom: 0;
    }

    .ts-modal-foot {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 24px;
        border-top: 1px solid var(--ts-border);
        background: #f8fafc;
        font-size: .8rem;
        color: var(--ts-muted);
    }

    .ts-modal-foot strong {
        font-family: var(--ts-mono);
        color: var(--ts-text);
    }

    .ts-ack {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: center;
        margin-top: 14px;
    }

    .ts-ack label {
        display: flex;
        gap: 10px;
        align-items: center;
        flex: 1;
        min-width: 240px;
    }

    @media (prefers-reduced-motion: reduce) {
        * {
            transition: none !important;
        }
    }

    @media print {
        .ts-page>*:not(.ts-overlay) {
            display: none !important;
        }
    }
</style>

<div class="ts-page">
    <div class="ts-container">

        <?php if (!$policies_accepted && $show_policy_modal): ?>
            <div class="ts-banner" role="alert">
                <i class="bi bi-info-circle"></i>
                <div><strong>Action required:</strong> accept the system policies to keep using AgriCore.</div>
                <button class="ts-btn primary" onclick="openPolicyModal()">Review policies</button>
            </div>
        <?php endif; ?>

        <!-- Header -->
        <div class="ts-top">
            <div class="ts-title">
                <div class="ts-logo" aria-hidden="true">AG</div>
                <div>
                    <h1>Dashboard</h1>
                    <p>Welcome back, <strong><?= htmlspecialchars($user['first_name'] ?? 'User') ?></strong>. Here is where things stand today.</p>
                </div>
            </div>
            <div class="ts-top-actions">
                <button class="ts-btn" onclick="openPolicyModal()">
                    <i class="bi bi-file-earmark-text"></i> Policies
                </button>
                <button class="ts-btn primary">
                    <i class="bi bi-plus-lg"></i> New document
                </button>
            </div>
        </div>

        <!-- KPIs: documents -->
        <h2 class="ts-label">Documents</h2>
        <div class="ts-grid ts-kpis-4">
            <div class="ts-kpi">
                <div class="ts-kpi-icon tone-blue"><i class="bi bi-folder2-open"></i></div>
                <div>
                    <div class="ts-kpi-value"><?= $fmt($docStats['total']) ?></div>
                    <div class="ts-kpi-label">Total documents</div>
                </div>
            </div>
            <div class="ts-kpi">
                <div class="ts-kpi-icon tone-amber"><i class="bi bi-clock"></i></div>
                <div>
                    <div class="ts-kpi-value"><?= $fmt($docStats['pending']) ?></div>
                    <div class="ts-kpi-label">Pending review</div>
                </div>
            </div>
            <div class="ts-kpi">
                <div class="ts-kpi-icon tone-green"><i class="bi bi-check-circle"></i></div>
                <div>
                    <div class="ts-kpi-value"><?= $fmt($docStats['approved']) ?></div>
                    <div class="ts-kpi-label">Approved</div>
                </div>
            </div>
            <div class="ts-kpi">
                <div class="ts-kpi-icon tone-red"><i class="bi bi-x-circle"></i></div>
                <div>
                    <div class="ts-kpi-value"><?= $fmt($docStats['rejected']) ?></div>
                    <div class="ts-kpi-label">Rejected</div>
                </div>
            </div>
        </div>

        <!-- KPIs: operations -->
        <h2 class="ts-label spaced">Operations</h2>
        <div class="ts-grid ts-kpis-5">
            <a class="ts-kpi" href="user_management.php">
                <div class="ts-kpi-icon tone-blue"><i class="bi bi-people"></i></div>
                <div>
                    <div class="ts-kpi-value"><?= $fmt($userStats['total_users']) ?></div>
                    <div class="ts-kpi-label">Users</div>
                </div>
            </a>
            <div class="ts-kpi">
                <div class="ts-kpi-icon tone-amber"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="ts-kpi-value"><?= $fmt($comStats['total_commdoties']) ?></div>
                    <div class="ts-kpi-label">Commodities</div>
                </div>
            </div>
            <div class="ts-kpi">
                <div class="ts-kpi-icon tone-green"><i class="bi bi-tree"></i></div>
                <div>
                    <div class="ts-kpi-value"><?= $fmt($farmersStats['total_farmers']) ?></div>
                    <div class="ts-kpi-label">Farmers</div>
                </div>
            </div>
            <div class="ts-kpi">
                <div class="ts-kpi-icon tone-violet"><i class="bi bi-truck"></i></div>
                <div>
                    <div class="ts-kpi-value"><?= $fmt($disStats['total_distributed']) ?></div>
                    <div class="ts-kpi-label">Distributed</div>
                </div>
            </div>
            <div class="ts-kpi">
                <div class="ts-kpi-icon tone-blue"><i class="bi bi-clipboard-data"></i></div>
                <div>
                    <div class="ts-kpi-value"><?= $fmt($arStats['total_AR']) ?></div>
                    <div class="ts-kpi-label">Acknowledgement receipts</div>
                </div>
            </div>
        </div>

        <!-- Intervention monitoring -->
        <h2 class="ts-label spaced">Intervention monitoring</h2>

        <section class="ts-panel">
            <div class="ts-panel-head">
                <h2>Intervention coverage<small>Share of registered farmers who received at least one intervention</small></h2>
            </div>
            <div class="ts-panel-body">
                <?php if ($interventionStats['registered'] > 0): ?>
                    <div id="interventionCoverage" style="min-height:340px;"></div>
                    <div class="ts-st-list" id="interventionBreakdown" style="margin-top:12px;"></div>
                <?php else: ?>
                    <div class="ts-chart">
                        <div class="ts-empty">No registered farmers in the intervention registry yet.</div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Row: status radial + program ranking -->
        <div class="ts-grid ts-row-2">
            <section class="ts-panel">
                <div class="ts-panel-head">
                    <h2>Document status<small>Share of documents by status</small></h2>
                    <div class="ts-tools">
                        <input type="month" id="monthFilterBar" aria-label="Filter by month">
                        <button class="ts-btn icon" id="downloadBarChart" title="Download chart" aria-label="Download chart">
                            <i class="bi bi-download"></i>
                        </button>
                        <button class="ts-btn icon" id="printBarChart" title="Print chart" aria-label="Print chart">
                            <i class="bi bi-printer"></i>
                        </button>
                    </div>
                </div>
                <div class="ts-panel-body">
                    <div class="ts-status">
                        <div id="documentRadial"></div>
                        <div class="ts-st-list" id="statusList"></div>
                    </div>
                </div>
            </section>

            <section class="ts-panel">
                <div class="ts-panel-head">
                    <h2>Program distribution<small>Acknowledgement receipts by banner program</small></h2>
                    <?php if ($programCounts): ?>
                        <span class="ts-chip"><?= $fmt(array_sum($programCounts)) ?> receipts</span>
                    <?php endif; ?>
                </div>
                <div class="ts-panel-body">
                    <?php if ($programCounts):
                        $rankColors = ['#3178c6', '#1a9d6a', '#f5a524', '#6d5ad6', '#d6336c', '#0ea5b7', '#235a97', '#8b9a46', '#ef7b45', '#64748b'];
                        $rankTotal = max(1, array_sum($programCounts));
                        $rankMax = max($programCounts);
                        ?>
                        <ol class="ts-rank">
                            <?php foreach ($programLabels as $i => $label):
                                $color = $rankColors[$i % count($rankColors)];
                                $count = $programCounts[$i];
                                ?>
                                <li>
                                    <div class="ts-rank-top">
                                        <span class="ts-rank-no" style="background:<?= $color ?>"><?= $i + 1 ?></span>
                                        <span class="ts-rank-name"><?= htmlspecialchars($label) ?></span>
                                        <span class="ts-rank-val"><?= $fmt($count) ?></span>
                                        <span class="ts-rank-pct"><?= number_format($count / $rankTotal * 100, 1) ?>%</span>
                                    </div>
                                    <div class="ts-track"><span style="width:<?= round($count / $rankMax * 100, 1) ?>%; background:<?= $color ?>"></span></div>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php else: ?>
                        <div class="ts-chart">
                            <div class="ts-empty">No acknowledgement receipts recorded yet.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- Row: stock treemap + farmers columns -->
        <div class="ts-grid ts-row-3">
            <section class="ts-panel">
                <div class="ts-panel-head">
                    <h2>Stock per commodity<small>Tile size shows share of total stock</small></h2>
                    <?php if ($commodityStocks): ?>
                        <span class="ts-chip"><?= $fmt(array_sum($commodityStocks)) ?> total</span>
                    <?php endif; ?>
                </div>
                <div class="ts-panel-body">
                    <?php if ($commodityStocks): ?>
                        <div id="stockTreemap"></div>
                    <?php else: ?>
                        <div class="ts-chart tall">
                            <div class="ts-empty">No seed stock recorded yet.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="ts-panel">
                <div class="ts-panel-head">
                    <h2>Registered and received farmers per province<small>Based on the uploaded registered farmers Excel file</small></h2>
                    <?php if ($provinceRegisteredCounts): ?>
                        <span class="ts-chip"><?= $fmt(array_sum($provinceRegisteredCounts)) ?> registered</span>
                    <?php endif; ?>
                </div>
                <div class="ts-panel-body">
                    <?php if ($provinceRegisteredCounts): ?>
                        <div id="farmersColumns"></div>
                    <?php else: ?>
                        <div class="ts-chart tall">
                            <div class="ts-empty">Upload the registered farmers file to show province statistics.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <section class="ts-panel" style="margin-top:20px;">
            <div class="ts-panel-head">
                <h2>Bags distributed per province<small>Total distribution quantity by farmer province</small></h2>
                <?php if ($bagsProvinceCounts): ?>
                    <span class="ts-chip"><?= $fmt(array_sum($bagsProvinceCounts)) ?> bags</span>
                <?php endif; ?>
            </div>
            <div class="ts-panel-body">
                <?php if ($bagsProvinceCounts): ?>
                    <div id="bagsByProvince"></div>
                <?php else: ?>
                    <div class="ts-chart tall">
                        <div class="ts-empty">No distribution records yet.</div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Recent documents -->
        <section class="ts-panel" style="margin-top:20px;">
            <div class="ts-panel-head">
                <h2>Recent documents<small>Latest five submissions</small></h2>
                <a class="ts-btn" href="documents.php">View all</a>
            </div>
            <div style="overflow-x:auto;">
                <table class="ts-table">
                    <thead>
                        <tr>
                            <th>Document</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($recentDocuments)): ?>
                            <?php foreach ($recentDocuments as $doc):
                                $status = $doc['status'] ?? 'pending';
                                $statusKey = in_array($status, ['pending', 'approved', 'rejected', 'in_review'], true) ? $status : 'pending';
                                ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:500;"><?= htmlspecialchars($doc['document_name'] ?? 'Untitled') ?></div>
                                        <small><?= htmlspecialchars($doc['document_type'] ?? 'Document') ?></small>
                                    </td>
                                    <td>
                                        <span class="ts-pill <?= $statusKey ?>">
                                            <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $status))) ?>
                                        </span>
                                    </td>
                                    <td><span class="ts-date"><?= date('M j, Y', strtotime($doc['created_at'])) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">
                                    <div class="ts-empty">No documents yet. Use New document to add the first one.</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    </div>
</div>

<!-- Policy modal -->
<?php if (!$policies_accepted && $show_policy_modal): ?>
    <div class="ts-overlay active" id="policyModal">
        <div class="ts-modal" role="dialog" aria-modal="true" aria-labelledby="policyTitle">
            <div class="ts-modal-head">
                <div class="ts-logo" aria-hidden="true">AG</div>
                <div>
                    <h1 id="policyTitle">AgriCore system policies</h1>
                    <p>Guidelines for using the Agriculture Database Management System. Version 1.0, effective October 31, 2025.</p>
                </div>
                <button class="ts-modal-close" id="closeModal" aria-label="Close policies">&times;</button>
            </div>

            <div class="ts-modal-body">
                <section class="ts-policy">
                    <h2>System usage policy</h2>
                    <p>AgriCore is used to register, profile, and manage farmer data for program planning and distribution of agricultural inputs.</p>
                    <ul>
                        <li>Authorized users only. Accounts are assigned to staff and partners; sharing credentials is prohibited.</li>
                        <li>Keep information accurate. Users entering data are responsible for the correctness of the records they submit.</li>
                        <li>Do not attempt to bypass access controls, alter system logs, or insert fraudulent data.</li>
                        <li>Report system issues to the administrator immediately.</li>
                    </ul>
                </section>

                <section class="ts-policy">
                    <h2>Privacy policy (summary)</h2>
                    <p>We collect farmer and project data necessary to deliver services. Consult the full privacy policy for legal details.</p>
                    <ul>
                        <li><strong>Data collected:</strong> names, contact info, RSBSA numbers, location (province/municipality/barangay), farm profile, and distribution records.</li>
                        <li><strong>Use of data:</strong> program planning, beneficiary verification, reporting to authorized agencies.</li>
                        <li><strong>Access:</strong> only authorized staff and assigned partners can access identifiable data.</li>
                        <li><strong>Retention:</strong> data is retained per agency rules; ask the administrator for the schedule.</li>
                        <li><strong>Security:</strong> role-based access, encrypted connections (HTTPS), and periodic backups. Users must protect their credentials.</li>
                    </ul>
                </section>

                <section class="ts-policy">
                    <h2>Terms and conditions (key points)</h2>
                    <ul>
                        <li>By using AgriCore, you agree to follow these policies and to use the system for official purposes only.</li>
                        <li>Users are responsible for actions performed with their accounts. Notify the admin immediately if your account is compromised.</li>
                        <li>The system owner may modify, suspend, or terminate access for policy violations.</li>
                        <li>Users must complete periodic training and data quality checks when requested by the administrator.</li>
                    </ul>
                </section>

                <section class="ts-policy">
                    <h2>Disclaimer</h2>
                    <p>The system and its reports are provided "as is". Users must verify critical data, such as beneficiary lists, before using it in formal decisions. The system operator is not liable for decisions made solely on unverified output.</p>
                </section>

                <section class="ts-policy">
                    <h2>Help, reporting, and contacts</h2>
                    <p>If you find data errors, security incidents, or technical issues:</p>
                    <ul>
                        <li>Report to your system administrator or helpdesk.</li>
                        <li>Include affected record IDs, screenshots, timestamps, and your user account.</li>
                        <li>For privacy questions, contact the Data Protection Officer at <em>dpo@example.org</em> (replace with the real contact).</li>
                    </ul>
                </section>

                <section class="ts-policy">
                    <h2>Acknowledgment</h2>
                    <p>Check the box and select <strong>I agree</strong> to record your acceptance of these policies.</p>
                    <div class="ts-ack">
                        <label>
                            <input id="ackCheckbox" type="checkbox">
                            <span>I have read, understood, and agree to follow these policies.</span>
                        </label>
                        <div style="display:flex; gap:8px;">
                            <button id="agreeBtn" class="ts-btn primary" disabled>I agree</button>
                            <button id="downloadBtn" class="ts-btn"><i class="bi bi-printer"></i> Print / PDF</button>
                        </div>
                    </div>
                </section>
            </div>

            <div class="ts-modal-foot">
                <span>Last updated: October 31, 2025</span>
                <span>Policy ID: <strong>AG-PLCY-001</strong></span>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
    /* ---------- Policy modal ---------- */
    function openPolicyModal() {
        const modal = document.getElementById('policyModal');
        if (modal) {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('policyModal');
        if (!modal) return;

        const closeBtn = document.getElementById('closeModal');
        const checkbox = document.getElementById('ackCheckbox');
        const agreeBtn = document.getElementById('agreeBtn');
        const downloadBtn = document.getElementById('downloadBtn');

        const closeModal = () => {
            modal.classList.remove('active');
            document.body.style.overflow = 'auto';
        };

        closeBtn.addEventListener('click', closeModal);
        modal.addEventListener('click', e => { if (e.target === modal) closeModal(); });
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && modal.classList.contains('active')) closeModal();
        });

        checkbox.addEventListener('change', () => { agreeBtn.disabled = !checkbox.checked; });

        agreeBtn.addEventListener('click', function () {
            const acceptance = {
                acceptedAt: new Date().toISOString(),
                userAgent: navigator.userAgent || null,
                version: '1.0'
            };

            try {
                localStorage.setItem('agricore_policy_acceptance', JSON.stringify(acceptance));
            } catch (err) { /* storage may be unavailable; database copy still saves */ }

            agreeBtn.disabled = true;
            fetch('accept_policies.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    user_id: <?= (int) $_SESSION['user_id'] ?>,
                    acceptance: acceptance
                })
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        agreeBtn.textContent = 'Accepted';
                        checkbox.disabled = true;
                        setTimeout(() => { closeModal(); window.location.reload(); }, 900);
                    } else {
                        agreeBtn.disabled = false;
                        alert('Error saving acceptance: ' + data.error);
                    }
                })
                .catch(err => {
                    console.error('Error:', err);
                    agreeBtn.disabled = false;
                    alert('Network error. Please try again.');
                });
        });

        downloadBtn.addEventListener('click', () => window.print());
    });

    /* ---------- Charts (ApexCharts) ---------- */
    const INK = '#0f172a';
    const MUTED = '#64748b';
    const GRID = 'rgba(15, 23, 42, 0.07)';
    const FONT = "Inter, system-ui, sans-serif";
    const PALETTE = ['#3178c6', '#1a9d6a', '#f5a524', '#6d5ad6', '#d6336c', '#0ea5b7', '#235a97', '#8b9a46', '#ef7b45', '#64748b'];
    const nf = new Intl.NumberFormat();
    const fmtNum = n => nf.format(Math.round(n));

    document.addEventListener('DOMContentLoaded', function () {

        /* ---------- Intervention monitoring: single coverage graph ---------- */
        const coverageEl = document.getElementById('interventionCoverage');
        if (coverageEl) {
            const registered  = <?= (int) $interventionStats['registered'] ?>;
            const received    = <?= (int) $interventionStats['received'] ?>;
            const notReceived = Math.max(0, registered - received);
            const pct         = registered ? Math.round(received / registered * 1000) / 10 : 0;

            new ApexCharts(coverageEl, {
                chart: {
                    type: 'radialBar',
                    height: 340,
                    fontFamily: FONT,
                    toolbar: { show: false },
                    animations: { enabled: true, easing: 'easeinout', speed: 800 }
                },
                series: [pct],
                labels: ['Coverage'],
                colors: ['#1a9d6a'],
                plotOptions: {
                    radialBar: {
                        startAngle: -135,
                        endAngle: 135,
                        hollow: { size: '62%' },
                        track: { background: '#edf1f6', strokeWidth: '100%', margin: 0 },
                        dataLabels: {
                            name: {
                                fontSize: '12px',
                                fontWeight: 500,
                                color: MUTED,
                                offsetY: 24
                            },
                            value: {
                                fontSize: '34px',
                                fontWeight: 600,
                                fontFamily: "'JetBrains Mono', monospace",
                                color: INK,
                                offsetY: -8,
                                formatter: v => v + '%'
                            },
                            total: {
                                show: true,
                                label: 'Received / Registered',
                                color: MUTED,
                                fontSize: '11px',
                                formatter: () => fmtNum(received) + ' / ' + fmtNum(registered)
                            }
                        }
                    }
                },
                stroke: { lineCap: 'round' },
                legend: { show: false },
                tooltip: {
                    y: {
                        formatter: () => fmtNum(received) + ' of ' + fmtNum(registered) + ' registered farmers'
                    }
                }
            }).render();

            const breakdown = document.getElementById('interventionBreakdown');
            if (breakdown) {
                breakdown.innerHTML =
                    '<div>' +
                        '<div class="ts-st-top"><span class="ts-st-dot" style="background:#1a9d6a"></span>' +
                        '<span class="ts-st-name">Received an intervention</span>' +
                        '<span class="ts-st-count">' + fmtNum(received) + '</span>' +
                        '<span class="ts-st-pct">' + pct.toFixed(1) + '%</span></div>' +
                        '<div class="ts-track"><span style="width:' + pct + '%; background:#1a9d6a"></span></div>' +
                    '</div>' +
                    '<div>' +
                        '<div class="ts-st-top"><span class="ts-st-dot" style="background:#cbd5e1"></span>' +
                        '<span class="ts-st-name">Not yet received</span>' +
                        '<span class="ts-st-count">' + fmtNum(notReceived) + '</span>' +
                        '<span class="ts-st-pct">' + (100 - pct).toFixed(1) + '%</span></div>' +
                        '<div class="ts-track"><span style="width:' + (100 - pct) + '%; background:#cbd5e1"></span></div>' +
                    '</div>';
            }
        }

        /* ---------- Document status: radial rings + progress list ---------- */
        const STATUS = [
            { key: 'pending', label: 'Pending', color: '#f5a524' },
            { key: 'in_review', label: 'In review', color: '#3178c6' },
            { key: 'approved', label: 'Approved', color: '#1a9d6a' },
            { key: 'rejected', label: 'Rejected', color: '#d6336c' }
        ];
        const radialEl = document.getElementById('documentRadial');
        const listEl = document.getElementById('statusList');
        let radial;

        function renderStatus(data) {
            const counts = STATUS.map(s => Number(data[s.key]) || 0);
            const total = counts.reduce((a, b) => a + b, 0);
            const pct = counts.map(c => total ? Math.round(c / total * 1000) / 10 : 0);

            listEl.innerHTML = STATUS.map((s, i) =>
                '<div>' +
                '<div class="ts-st-top"><span class="ts-st-dot" style="background:' + s.color + '"></span>' +
                '<span class="ts-st-name">' + s.label + '</span>' +
                '<span class="ts-st-count">' + fmtNum(counts[i]) + '</span>' +
                '<span class="ts-st-pct">' + pct[i].toFixed(1) + '%</span></div>' +
                '<div class="ts-track"><span style="width:' + pct[i] + '%; background:' + s.color + '"></span></div>' +
                '</div>'
            ).join('');

            if (radial) radial.destroy();
            radial = new ApexCharts(radialEl, {
                chart: {
                    type: 'radialBar',
                    height: 310,
                    fontFamily: FONT,
                    toolbar: { show: false },
                    animations: { enabled: true, easing: 'easeinout', speed: 800 }
                },
                series: pct,
                labels: STATUS.map(s => s.label),
                colors: STATUS.map(s => s.color),
                plotOptions: {
                    radialBar: {
                        startAngle: -135,
                        endAngle: 135,
                        hollow: { size: '36%' },
                        track: { background: '#edf1f6', margin: 6, strokeWidth: '100%' },
                        dataLabels: {
                            name: { fontSize: '12px', color: MUTED, offsetY: -8 },
                            value: {
                                fontSize: '24px',
                                fontWeight: 600,
                                fontFamily: "'JetBrains Mono', monospace",
                                color: INK,
                                offsetY: 2,
                                formatter: v => v + '%'
                            },
                            total: {
                                show: true,
                                label: 'Documents',
                                color: MUTED,
                                fontSize: '12px',
                                formatter: () => fmtNum(total)
                            }
                        }
                    }
                },
                stroke: { lineCap: 'round' },
                legend: { show: false }
            });
            radial.render();
        }

        function loadStatus(month = '') {
            fetch('fetch_document_stats.php?month=' + encodeURIComponent(month))
                .then(r => r.json())
                .then(renderStatus)
                .catch(err => {
                    console.error('Status chart error:', err);
                    renderStatus({
                        pending: <?= (int) $docStats['pending'] ?>,
                        in_review: <?= (int) $docStats['in_review'] ?>,
                        approved: <?= (int) $docStats['approved'] ?>,
                        rejected: <?= (int) $docStats['rejected'] ?>
                    });
                });
        }

        loadStatus();

        document.getElementById('monthFilterBar').addEventListener('change', function () {
            loadStatus(this.value);
        });

        document.getElementById('downloadBarChart').addEventListener('click', function () {
            if (!radial) return;
            radial.dataURI().then(({ imgURI }) => {
                const link = document.createElement('a');
                link.href = imgURI;
                link.download = 'document-status-chart.png';
                link.click();
            });
        });

        document.getElementById('printBarChart').addEventListener('click', function () {
            if (!radial) return;
            radial.dataURI().then(({ imgURI }) => {
                const win = window.open('');
                win.document.write(
                    '<html><head><title>Document status report</title></head>' +
                    '<body style="text-align:center;font-family:sans-serif;">' +
                    '<h3>Document status report</h3>' +
                    '<img src="' + imgURI + '" style="width:60%;"></body></html>'
                );
                win.document.close();
                win.print();
            });
        });

        /* ---------- Stock per commodity: treemap ---------- */
        const stockEl = document.getElementById('stockTreemap');
        if (stockEl) {
            const labels = <?= json_encode($commodityLabels, JSON_UNESCAPED_UNICODE) ?>;
            const values = <?= json_encode($commodityStocks) ?>;
            const total = values.reduce((a, b) => a + b, 0);
            const data = labels
                .map((l, i) => ({ x: l, y: Math.round(values[i] * 100) / 100 }))
                .filter(d => d.y > 0)
                .sort((a, b) => b.y - a.y);

            new ApexCharts(stockEl, {
                chart: { type: 'treemap', height: 360, fontFamily: FONT, toolbar: { show: false }, animations: { speed: 700 } },
                series: [{ data: data }],
                colors: PALETTE,
                plotOptions: { treemap: { distributed: true, enableShades: false, borderRadius: 4 } },
                stroke: { width: 3, colors: ['#ffffff'] },
                dataLabels: {
                    enabled: true,
                    style: { fontSize: '13px', fontWeight: 600, fontFamily: FONT },
                    formatter: (text, op) => [text, fmtNum(op.value)],
                    offsetY: -2
                },
                legend: { show: false },
                tooltip: {
                    y: { formatter: v => fmtNum(v) + ' (' + (total ? (v / total * 100).toFixed(1) : 0) + '%)' }
                }
            }).render();
        }

        /* ---------- Farmers per province: columns ---------- */
        const farmersEl = document.getElementById('farmersColumns');
        if (farmersEl) {
            const labels = <?= json_encode($provinceLabels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            const registered = <?= json_encode($provinceRegisteredCounts, JSON_NUMERIC_CHECK) ?>;
            const received = <?= json_encode($provinceReceivedCounts, JSON_NUMERIC_CHECK) ?>;

            new ApexCharts(farmersEl, {
                chart: { type: 'bar', height: <?= (int) $provinceHeight ?>, fontFamily: FONT, toolbar: { show: false }, animations: { speed: 700 } },
                series: [
                    { name: 'Registered farmers', data: registered },
                    { name: 'Received intervention', data: received }
                ],
                xaxis: { categories: labels, axisBorder: { show: false }, axisTicks: { show: false } },
                yaxis: { labels: { style: { colors: INK, fontSize: '12px', fontWeight: 500 } } },
                colors: ['#3178c6', '#1a9d6a'],
                plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '60%' } },
                dataLabels: {
                    enabled: true,
                    formatter: v => fmtNum(v),
                    style: { fontSize: '12px', fontWeight: 600, fontFamily: "'JetBrains Mono', monospace", colors: [INK] }
                },
                grid: { borderColor: GRID, strokeDashArray: 4 },
                legend: { position: 'top', horizontalAlign: 'left' },
                tooltip: { y: { formatter: v => fmtNum(v) + ' farmers' } }
            }).render();
        }

        /* ---------- Bags distributed per province ---------- */
        const bagsEl = document.getElementById('bagsByProvince');
        if (bagsEl) {
            const labels = <?= json_encode($bagsProvinceLabels, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
            const values = <?= json_encode($bagsProvinceCounts, JSON_NUMERIC_CHECK) ?>;
            const grand = values.reduce((a, b) => a + b, 0);

            new ApexCharts(bagsEl, {
                chart: { type: 'bar', height: <?= (int) $bagsProvinceHeight ?>, fontFamily: FONT, toolbar: { show: false }, animations: { speed: 700 } },
                series: [{ name: 'Bags', data: values }],
                colors: ['#1a9d6a'],
                plotOptions: { bar: { horizontal: true, borderRadius: 4, barHeight: '62%' } },
                dataLabels: {
                    enabled: true,
                    formatter: v => fmtNum(v),
                    style: { fontSize: '12px', fontWeight: 600, fontFamily: "'JetBrains Mono', monospace", colors: [INK] }
                },
                xaxis: {
                    categories: labels,
                    labels: { style: { colors: MUTED } },
                    axisBorder: { show: false },
                    axisTicks: { show: false }
                },
                yaxis: { labels: { style: { colors: INK, fontSize: '12px', fontWeight: 500 } } },
                grid: { borderColor: GRID, strokeDashArray: 4 },
                tooltip: {
                    y: { formatter: v => fmtNum(v) + ' bags (' + (grand ? (v / grand * 100).toFixed(1) : 0) + '%)' }
                }
            }).render();
        }
    });
</script>