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

// Program distribution (doughnut), largest first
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

// Farmers per province
$provinceLabels = [];
$provinceCounts = [];
$stmt = $pdo->query("
    SELECT farmer_address_prv AS province, COUNT(DISTINCT rsbsa_no) AS total_rsbsa
    FROM rsbsa_list
    WHERE farmer_address_prv IS NOT NULL
    GROUP BY farmer_address_prv
    ORDER BY total_rsbsa DESC
");
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $provinceLabels[] = $row['province'];
    $provinceCounts[] = (int) $row['total_rsbsa'];
}

// Province chart grows with the number of provinces so labels never get squeezed
$provinceHeight = max(340, count($provinceLabels) * 38 + 60);

include __DIR__ . '/../includes/header.php';

$fmt = fn($n) => number_format((int) $n);
?>

<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.54.1/dist/apexcharts.min.js"></script>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

    :root {
        --ag-bg: #f4f6f8;
        --ag-surface: #ffffff;
        --ag-border: #e3e8ee;
        --ag-text: #1a2433;
        --ag-muted: #6b7788;
        --ag-primary: #1f6f54;
        --ag-primary-dark: #17573f;
        --ag-primary-soft: #e8f3ee;
        --ag-amber: #b7791f;
        --ag-amber-soft: #fdf3dc;
        --ag-blue: #2563a8;
        --ag-blue-soft: #e6effa;
        --ag-red: #c8372d;
        --ag-red-soft: #fdecea;
        --ag-violet: #6a4fb3;
        --ag-violet-soft: #efeafa;
        --ag-radius: 12px;
    }

    .ag-page {
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        background: var(--ag-bg);
        color: var(--ag-text);
        min-height: 100vh;
        padding: 28px 24px 48px;
        -webkit-font-smoothing: antialiased;
    }

    .ag-container {
        max-width: 1320px;
        margin: 0 auto;
    }

    /* Header */
    .ag-top {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 24px;
    }

    .ag-top h1 {
        font-size: 1.6rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        margin: 0 0 4px;
    }

    .ag-top p {
        margin: 0;
        color: var(--ag-muted);
        font-size: .95rem;
    }

    .ag-top-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    .ag-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 16px;
        border-radius: 8px;
        border: 1px solid #d3dbe4;
        background: #fff;
        color: var(--ag-text);
        font-weight: 600;
        font-size: .88rem;
        cursor: pointer;
        text-decoration: none;
        transition: background .15s, border-color .15s;
    }

    .ag-btn:hover {
        background: #f4f6f8;
        color: var(--ag-text);
    }

    .ag-btn.primary {
        background: var(--ag-primary);
        border-color: var(--ag-primary);
        color: #fff;
    }

    .ag-btn.primary:hover {
        background: var(--ag-primary-dark);
        border-color: var(--ag-primary-dark);
        color: #fff;
    }

    .ag-btn.icon {
        padding: 7px 10px;
    }

    .ag-btn:focus-visible {
        outline: 3px solid rgba(31, 111, 84, .35);
        outline-offset: 2px;
    }

    /* Banner */
    .ag-banner {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 14px 18px;
        margin-bottom: 20px;
        background: var(--ag-amber-soft);
        border: 1px solid #f1d9a0;
        border-radius: 10px;
        font-size: .92rem;
    }

    .ag-banner i {
        color: var(--ag-amber);
        font-size: 1.2rem;
    }

    .ag-banner .ag-btn {
        margin-left: auto;
    }

    /* Section titles */
    .ag-label {
        font-size: .95rem;
        font-weight: 600;
        margin: 28px 0 12px;
    }

    .ag-label:first-of-type {
        margin-top: 0;
    }

    /* Grids */
    .ag-grid {
        display: grid;
        gap: 16px;
    }

    .ag-kpis-4 {
        grid-template-columns: repeat(4, 1fr);
    }

    .ag-kpis-5 {
        grid-template-columns: repeat(5, 1fr);
    }

    .ag-row-2 {
        grid-template-columns: repeat(2, 1fr);
        margin-top: 20px;
    }

    .ag-row-3 {
        grid-template-columns: 1fr 1.4fr;
        margin-top: 20px;
    }

    @media (max-width: 1200px) {
        .ag-kpis-5 {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 992px) {

        .ag-kpis-4 {
            grid-template-columns: repeat(2, 1fr);
        }

        .ag-row-2,
        .ag-row-3 {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 640px) {

        .ag-kpis-4,
        .ag-kpis-5 {
            grid-template-columns: repeat(2, 1fr);
        }

        .ag-page {
            padding: 20px 14px 40px;
        }
    }

    /* KPI */
    .ag-kpi {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px;
        background: var(--ag-surface);
        border: 1px solid var(--ag-border);
        border-radius: var(--ag-radius);
        box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
        text-decoration: none;
        color: inherit;
    }

    a.ag-kpi:hover {
        border-color: #b9c6d3;
        color: inherit;
    }

    .ag-kpi-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }

    .ag-kpi-value {
        font-size: 1.65rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.1;
    }

    .ag-kpi-label {
        font-size: .82rem;
        color: var(--ag-muted);
        margin-top: 2px;
    }

    .tone-green {
        background: var(--ag-primary-soft);
        color: var(--ag-primary);
    }

    .tone-amber {
        background: var(--ag-amber-soft);
        color: var(--ag-amber);
    }

    .tone-blue {
        background: var(--ag-blue-soft);
        color: var(--ag-blue);
    }

    .tone-red {
        background: var(--ag-red-soft);
        color: var(--ag-red);
    }

    .tone-violet {
        background: var(--ag-violet-soft);
        color: var(--ag-violet);
    }

    /* Panels */
    .ag-panel {
        background: var(--ag-surface);
        border: 1px solid var(--ag-border);
        border-radius: var(--ag-radius);
        box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    .ag-panel-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding: 16px 20px;
        border-bottom: 1px solid var(--ag-border);
    }

    .ag-panel-head h2 {
        font-size: .98rem;
        font-weight: 600;
        margin: 0;
    }

    .ag-panel-head small {
        display: block;
        font-weight: 400;
        font-size: .78rem;
        color: var(--ag-muted);
    }

    .ag-tools {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .ag-tools input[type="month"] {
        border: 1px solid #d3dbe4;
        border-radius: 8px;
        padding: 6px 10px;
        font-size: .85rem;
        font-family: inherit;
        color: var(--ag-text);
    }

    .ag-panel-body {
        padding: 20px;
        flex: 1;
    }

    .ag-chart {
        position: relative;
        height: 300px;
    }

    .ag-chart.tall {
        height: 360px;
    }

    .ag-empty {
        display: grid;
        place-items: center;
        height: 100%;
        min-height: 160px;
        color: var(--ag-muted);
        font-size: .9rem;
        text-align: center;
    }

    /* Chart extras: stat chip, doughnut + legend, scrollable list */
    .ag-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 999px;
        background: var(--ag-primary-soft);
        color: var(--ag-primary);
        font-size: .78rem;
        font-weight: 600;
        white-space: nowrap;
    }

    .ag-donut {
        display: grid;
        grid-template-columns: minmax(170px, 240px) 1fr;
        gap: 24px;
        align-items: center;
    }

    .ag-donut.stack {
        grid-template-columns: 1fr;
    }

    .ag-donut-canvas {
        position: relative;
        height: 240px;
    }

    .ag-donut.stack .ag-donut-canvas {
        height: 250px;
    }

    @media (max-width: 640px) {
        .ag-donut {
            grid-template-columns: 1fr;
        }
    }

    .ag-legend {
        list-style: none;
        margin: 0;
        padding: 0;
        max-height: 260px;
        overflow-y: auto;
    }

    .ag-legend li {
        display: grid;
        grid-template-columns: 10px 1fr auto auto;
        align-items: center;
        gap: 10px;
        padding: 8px 6px;
        border-bottom: 1px solid var(--ag-border);
        font-size: .86rem;
        cursor: pointer;
        border-radius: 6px;
        transition: background .12s, opacity .12s;
    }

    .ag-legend li:last-child {
        border-bottom: 0;
    }

    .ag-legend li:hover {
        background: #f4f6f8;
    }

    .ag-legend li.off {
        opacity: .4;
    }

    .ag-legend li.off .ag-lg-name {
        text-decoration: line-through;
    }

    .ag-lg-dot {
        width: 10px;
        height: 10px;
        border-radius: 3px;
    }

    .ag-lg-name {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ag-lg-val {
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .ag-lg-pct {
        color: var(--ag-muted);
        font-variant-numeric: tabular-nums;
        min-width: 44px;
        text-align: right;
    }

    .ag-scroll-chart {
        max-height: 420px;
        overflow-y: auto;
        overflow-x: hidden;
        padding-right: 4px;
    }

    /* Status radial + list */
    .ag-status {
        display: grid;
        grid-template-columns: minmax(220px, 1fr) 1fr;
        gap: 12px;
        align-items: center;
    }

    @media (max-width: 640px) {
        .ag-status {
            grid-template-columns: 1fr;
        }
    }

    .ag-st-list {
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .ag-st-top {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: .88rem;
        margin-bottom: 6px;
    }

    .ag-st-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .ag-st-name {
        font-weight: 500;
    }

    .ag-st-count {
        margin-left: auto;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .ag-st-pct {
        color: var(--ag-muted);
        min-width: 46px;
        text-align: right;
        font-size: .8rem;
        font-variant-numeric: tabular-nums;
    }

    .ag-track {
        height: 6px;
        border-radius: 999px;
        background: #eef1f5;
        overflow: hidden;
    }

    .ag-track>span {
        display: block;
        height: 100%;
        border-radius: 999px;
        transition: width .7s cubic-bezier(.2, .8, .2, 1);
    }

    /* Ranked progress list (program distribution) */
    .ag-rank {
        list-style: none;
        margin: 0;
        padding: 0;
        max-height: 310px;
        overflow-y: auto;
        display: flex;
        flex-direction: column;
        gap: 16px;
    }

    .ag-rank-top {
        display: flex;
        align-items: baseline;
        gap: 10px;
        margin-bottom: 6px;
        font-size: .88rem;
    }

    .ag-rank-no {
        width: 22px;
        height: 22px;
        border-radius: 7px;
        display: grid;
        place-items: center;
        font-size: .72rem;
        font-weight: 700;
        color: #fff;
        flex-shrink: 0;
        align-self: center;
    }

    .ag-rank-name {
        font-weight: 500;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .ag-rank-val {
        margin-left: auto;
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }

    .ag-rank-pct {
        color: var(--ag-muted);
        font-size: .8rem;
        min-width: 46px;
        text-align: right;
        font-variant-numeric: tabular-nums;
    }

    .ag-rank .ag-track {
        height: 8px;
    }

    .apexcharts-tooltip {
        border-radius: 8px !important;
        box-shadow: 0 8px 24px rgba(16, 24, 40, .15) !important;
    }

    /* Table */
    .ag-table {
        width: 100%;
        border-collapse: collapse;
        font-size: .9rem;
    }

    .ag-table th {
        text-align: left;
        font-size: .78rem;
        font-weight: 600;
        color: var(--ag-muted);
        padding: 10px 20px;
        background: #f9fafb;
        border-bottom: 1px solid var(--ag-border);
    }

    .ag-table td {
        padding: 12px 20px;
        border-bottom: 1px solid var(--ag-border);
        vertical-align: middle;
    }

    .ag-table tr:last-child td {
        border-bottom: 0;
    }

    .ag-table tbody tr:hover {
        background: #f9fafb;
    }

    .ag-table small {
        color: var(--ag-muted);
    }

    .ag-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: .76rem;
        font-weight: 600;
    }

    .ag-pill::before {
        content: "";
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: currentColor;
    }

    .ag-pill.pending {
        background: var(--ag-amber-soft);
        color: var(--ag-amber);
    }

    .ag-pill.approved {
        background: var(--ag-primary-soft);
        color: var(--ag-primary);
    }

    .ag-pill.rejected {
        background: var(--ag-red-soft);
        color: var(--ag-red);
    }

    .ag-pill.in_review {
        background: var(--ag-blue-soft);
        color: var(--ag-blue);
    }

    /* Policy modal */
    .ag-overlay {
        position: fixed;
        inset: 0;
        background: rgba(16, 24, 40, .6);
        display: none;
        align-items: center;
        justify-content: center;
        padding: 20px;
        z-index: 9999;
        backdrop-filter: blur(3px);
    }

    .ag-overlay.active {
        display: flex;
    }

    .ag-modal {
        background: #fff;
        border-radius: 14px;
        box-shadow: 0 24px 60px rgba(16, 24, 40, .3);
        max-width: 880px;
        width: 100%;
        max-height: 90vh;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        font-family: 'Inter', system-ui, sans-serif;
    }

    .ag-modal-head {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 18px 24px;
        border-bottom: 1px solid var(--ag-border);
    }

    .ag-modal-logo {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: var(--ag-primary);
        color: #fff;
        display: grid;
        place-items: center;
        font-weight: 700;
        flex-shrink: 0;
    }

    .ag-modal-head h1 {
        font-size: 1.05rem;
        margin: 0;
        font-weight: 600;
    }

    .ag-modal-head p {
        margin: 0;
        font-size: .8rem;
        color: var(--ag-muted);
    }

    .ag-modal-close {
        margin-left: auto;
        border: 0;
        background: transparent;
        font-size: 1.5rem;
        line-height: 1;
        color: var(--ag-muted);
        border-radius: 8px;
        padding: 4px 10px;
        cursor: pointer;
    }

    .ag-modal-close:hover {
        background: #f4f6f8;
    }

    .ag-modal-body {
        overflow-y: auto;
        padding: 24px;
        line-height: 1.6;
        font-size: .92rem;
    }

    .ag-policy {
        padding: 16px 18px;
        border: 1px solid var(--ag-border);
        border-left: 4px solid var(--ag-primary);
        border-radius: 8px;
        margin-bottom: 14px;
    }

    .ag-policy h2 {
        font-size: .98rem;
        font-weight: 600;
        margin: 0 0 8px;
    }

    .ag-policy p:last-child,
    .ag-policy ul:last-child {
        margin-bottom: 0;
    }

    .ag-modal-foot {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 24px;
        border-top: 1px solid var(--ag-border);
        background: #f9fafb;
        font-size: .8rem;
        color: var(--ag-muted);
    }

    .ag-ack {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: center;
        margin-top: 14px;
    }

    .ag-ack label {
        display: flex;
        gap: 10px;
        align-items: center;
        flex: 1;
        min-width: 240px;
    }

    .ag-btn:disabled {
        opacity: .55;
        cursor: not-allowed;
    }

    @media (prefers-reduced-motion: reduce) {
        * {
            transition: none !important;
        }
    }

    @media print {
        .ag-page>*:not(.ag-overlay) {
            display: none !important;
        }
    }
</style>

<div class="ag-page">
    <div class="ag-container">

        <?php if (!$policies_accepted && $show_policy_modal): ?>
            <div class="ag-banner" role="alert">
                <i class="bi bi-exclamation-circle"></i>
                <div><strong>Action required:</strong> accept the system policies to keep using AgriCore.</div>
                <button class="ag-btn primary" onclick="openPolicyModal()">Review policies</button>
            </div>
        <?php endif; ?>

        <!-- Header -->
        <div class="ag-top">
            <div>
                <h1>Dashboard</h1>
                <p>Welcome back, <strong><?= htmlspecialchars($user['first_name'] ?? 'User') ?></strong>. Here is where things stand today.</p>
            </div>
            <div class="ag-top-actions">
                <button class="ag-btn" onclick="openPolicyModal()">
                    <i class="bi bi-file-earmark-text"></i> Policies
                </button>
                <button class="ag-btn primary">
                    <i class="bi bi-plus-lg"></i> New document
                </button>
            </div>
        </div>

        <!-- KPIs: documents -->
        <h2 class="ag-label">Documents</h2>
        <div class="ag-grid ag-kpis-4">
            <div class="ag-kpi">
                <div class="ag-kpi-icon tone-green"><i class="bi bi-folder2-open"></i></div>
                <div>
                    <div class="ag-kpi-value"><?= $fmt($docStats['total']) ?></div>
                    <div class="ag-kpi-label">Total documents</div>
                </div>
            </div>
            <div class="ag-kpi">
                <div class="ag-kpi-icon tone-amber"><i class="bi bi-clock"></i></div>
                <div>
                    <div class="ag-kpi-value"><?= $fmt($docStats['pending']) ?></div>
                    <div class="ag-kpi-label">Pending review</div>
                </div>
            </div>
            <div class="ag-kpi">
                <div class="ag-kpi-icon tone-green"><i class="bi bi-check-circle"></i></div>
                <div>
                    <div class="ag-kpi-value"><?= $fmt($docStats['approved']) ?></div>
                    <div class="ag-kpi-label">Approved</div>
                </div>
            </div>
            <div class="ag-kpi">
                <div class="ag-kpi-icon tone-red"><i class="bi bi-x-circle"></i></div>
                <div>
                    <div class="ag-kpi-value"><?= $fmt($docStats['rejected']) ?></div>
                    <div class="ag-kpi-label">Rejected</div>
                </div>
            </div>
        </div>

        <!-- KPIs: operations -->
        <h2 class="ag-label">Operations</h2>
        <div class="ag-grid ag-kpis-5">
            <a class="ag-kpi" href="user_management.php">
                <div class="ag-kpi-icon tone-blue"><i class="bi bi-people"></i></div>
                <div>
                    <div class="ag-kpi-value"><?= $fmt($userStats['total_users']) ?></div>
                    <div class="ag-kpi-label">Users</div>
                </div>
            </a>
            <div class="ag-kpi">
                <div class="ag-kpi-icon tone-amber"><i class="bi bi-box-seam"></i></div>
                <div>
                    <div class="ag-kpi-value"><?= $fmt($comStats['total_commdoties']) ?></div>
                    <div class="ag-kpi-label">Commodities</div>
                </div>
            </div>
            <div class="ag-kpi">
                <div class="ag-kpi-icon tone-green"><i class="bi bi-tree"></i></div>
                <div>
                    <div class="ag-kpi-value"><?= $fmt($farmersStats['total_farmers']) ?></div>
                    <div class="ag-kpi-label">Farmers</div>
                </div>
            </div>
            <div class="ag-kpi">
                <div class="ag-kpi-icon tone-violet"><i class="bi bi-truck"></i></div>
                <div>
                    <div class="ag-kpi-value"><?= $fmt($disStats['total_distributed']) ?></div>
                    <div class="ag-kpi-label">Distributed</div>
                </div>
            </div>
            <div class="ag-kpi">
                <div class="ag-kpi-icon tone-blue"><i class="bi bi-clipboard-data"></i></div>
                <div>
                    <div class="ag-kpi-value"><?= $fmt($arStats['total_AR']) ?></div>
                    <div class="ag-kpi-label">Acknowledgement receipts</div>
                </div>
            </div>
        </div>

        <!-- Row: status radial + program ranking -->
        <div class="ag-grid ag-row-2">
            <section class="ag-panel">
                <div class="ag-panel-head">
                    <h2>Document status<small>Share of documents by status</small></h2>
                    <div class="ag-tools">
                        <input type="month" id="monthFilterBar" aria-label="Filter by month">
                        <button class="ag-btn icon" id="downloadBarChart" title="Download chart" aria-label="Download chart">
                            <i class="bi bi-download"></i>
                        </button>
                        <button class="ag-btn icon" id="printBarChart" title="Print chart" aria-label="Print chart">
                            <i class="bi bi-printer"></i>
                        </button>
                    </div>
                </div>
                <div class="ag-panel-body">
                    <div class="ag-status">
                        <div id="documentRadial"></div>
                        <div class="ag-st-list" id="statusList"></div>
                    </div>
                </div>
            </section>

            <section class="ag-panel">
                <div class="ag-panel-head">
                    <h2>Program distribution<small>Acknowledgement receipts by banner program</small></h2>
                    <?php if ($programCounts): ?>
                        <span class="ag-chip"><?= $fmt(array_sum($programCounts)) ?> receipts</span>
                    <?php endif; ?>
                </div>
                <div class="ag-panel-body">
                    <?php if ($programCounts):
                        $rankColors = ['#1f6f54', '#2563a8', '#d4932a', '#6a4fb3', '#c8372d', '#2a9d8f', '#d17a22', '#4f6d8f', '#8a9a3b', '#a64d79'];
                        $rankTotal = max(1, array_sum($programCounts));
                        $rankMax = max($programCounts);
                        ?>
                        <ol class="ag-rank">
                            <?php foreach ($programLabels as $i => $label):
                                $color = $rankColors[$i % count($rankColors)];
                                $count = $programCounts[$i];
                                ?>
                                <li>
                                    <div class="ag-rank-top">
                                        <span class="ag-rank-no" style="background:<?= $color ?>"><?= $i + 1 ?></span>
                                        <span class="ag-rank-name"><?= htmlspecialchars($label) ?></span>
                                        <span class="ag-rank-val"><?= $fmt($count) ?></span>
                                        <span class="ag-rank-pct"><?= number_format($count / $rankTotal * 100, 1) ?>%</span>
                                    </div>
                                    <div class="ag-track"><span style="width:<?= round($count / $rankMax * 100, 1) ?>%; background:<?= $color ?>"></span></div>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php else: ?>
                        <div class="ag-chart">
                            <div class="ag-empty">No acknowledgement receipts recorded yet.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- Row: stock treemap + farmers columns -->
        <div class="ag-grid ag-row-3">
            <section class="ag-panel">
                <div class="ag-panel-head">
                    <h2>Stock per commodity<small>Tile size shows share of total stock</small></h2>
                    <?php if ($commodityStocks): ?>
                        <span class="ag-chip"><?= $fmt(array_sum($commodityStocks)) ?> total</span>
                    <?php endif; ?>
                </div>
                <div class="ag-panel-body">
                    <?php if ($commodityStocks): ?>
                        <div id="stockTreemap"></div>
                    <?php else: ?>
                        <div class="ag-chart tall">
                            <div class="ag-empty">No seed stock recorded yet.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="ag-panel">
                <div class="ag-panel-head">
                    <h2>Farmers per province<small>Unique RSBSA numbers</small></h2>
                    <?php if ($provinceCounts): ?>
                        <span class="ag-chip"><?= $fmt(array_sum($provinceCounts)) ?> farmers</span>
                    <?php endif; ?>
                </div>
                <div class="ag-panel-body">
                    <?php if ($provinceCounts): ?>
                        <div id="farmersColumns"></div>
                    <?php else: ?>
                        <div class="ag-chart tall">
                            <div class="ag-empty">No farmer records yet.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>

        <!-- Recent documents -->
        <section class="ag-panel" style="margin-top:20px;">
            <div class="ag-panel-head">
                <h2>Recent documents<small>Latest five submissions</small></h2>
                <a class="ag-btn" href="documents.php">View all</a>
            </div>
            <div style="overflow-x:auto;">
                <table class="ag-table">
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
                                        <span class="ag-pill <?= $statusKey ?>">
                                            <?= htmlspecialchars(ucfirst(str_replace('_', ' ', $status))) ?>
                                        </span>
                                    </td>
                                    <td><small><?= date('M j, Y', strtotime($doc['created_at'])) ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3">
                                    <div class="ag-empty">No documents yet. Use New document to add the first one.</div>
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
    <div class="ag-overlay active" id="policyModal">
        <div class="ag-modal" role="dialog" aria-modal="true" aria-labelledby="policyTitle">
            <div class="ag-modal-head">
                <div class="ag-modal-logo" aria-hidden="true">AG</div>
                <div>
                    <h1 id="policyTitle">AgriCore system policies</h1>
                    <p>Guidelines for using the Agriculture Database Management System. Version 1.0, effective October 31, 2025.</p>
                </div>
                <button class="ag-modal-close" id="closeModal" aria-label="Close policies">&times;</button>
            </div>

            <div class="ag-modal-body">
                <section class="ag-policy">
                    <h2>System usage policy</h2>
                    <p>AgriCore is used to register, profile, and manage farmer data for program planning and distribution of agricultural inputs.</p>
                    <ul>
                        <li>Authorized users only. Accounts are assigned to staff and partners; sharing credentials is prohibited.</li>
                        <li>Keep information accurate. Users entering data are responsible for the correctness of the records they submit.</li>
                        <li>Do not attempt to bypass access controls, alter system logs, or insert fraudulent data.</li>
                        <li>Report system issues to the administrator immediately.</li>
                    </ul>
                </section>

                <section class="ag-policy">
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

                <section class="ag-policy">
                    <h2>Terms and conditions (key points)</h2>
                    <ul>
                        <li>By using AgriCore, you agree to follow these policies and to use the system for official purposes only.</li>
                        <li>Users are responsible for actions performed with their accounts. Notify the admin immediately if your account is compromised.</li>
                        <li>The system owner may modify, suspend, or terminate access for policy violations.</li>
                        <li>Users must complete periodic training and data quality checks when requested by the administrator.</li>
                    </ul>
                </section>

                <section class="ag-policy">
                    <h2>Disclaimer</h2>
                    <p>The system and its reports are provided "as is". Users must verify critical data, such as beneficiary lists, before using it in formal decisions. The system operator is not liable for decisions made solely on unverified output.</p>
                </section>

                <section class="ag-policy">
                    <h2>Help, reporting, and contacts</h2>
                    <p>If you find data errors, security incidents, or technical issues:</p>
                    <ul>
                        <li>Report to your system administrator or helpdesk.</li>
                        <li>Include affected record IDs, screenshots, timestamps, and your user account.</li>
                        <li>For privacy questions, contact the Data Protection Officer at <em>dpo@example.org</em> (replace with the real contact).</li>
                    </ul>
                </section>

                <section class="ag-policy">
                    <h2>Acknowledgment</h2>
                    <p>Check the box and select <strong>I agree</strong> to record your acceptance of these policies.</p>
                    <div class="ag-ack">
                        <label>
                            <input id="ackCheckbox" type="checkbox">
                            <span>I have read, understood, and agree to follow these policies.</span>
                        </label>
                        <div style="display:flex; gap:8px;">
                            <button id="agreeBtn" class="ag-btn primary" disabled>I agree</button>
                            <button id="downloadBtn" class="ag-btn"><i class="bi bi-printer"></i> Print / PDF</button>
                        </div>
                    </div>
                </section>
            </div>

            <div class="ag-modal-foot">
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
    const INK = '#1a2433';
    const MUTED = '#6b7788';
    const GRID = 'rgba(16, 24, 40, 0.07)';
    const FONT = "Inter, system-ui, sans-serif";
    const PALETTE = ['#1f6f54', '#2563a8', '#d4932a', '#6a4fb3', '#c8372d', '#2a9d8f', '#d17a22', '#4f6d8f', '#8a9a3b', '#a64d79'];
    const nf = new Intl.NumberFormat();
    const fmtNum = n => nf.format(Math.round(n));

    document.addEventListener('DOMContentLoaded', function () {

        /* ---------- Document status: radial rings + progress list ---------- */
        const STATUS = [
            { key: 'pending', label: 'Pending', color: '#d4932a' },
            { key: 'in_review', label: 'In review', color: '#2563a8' },
            { key: 'approved', label: 'Approved', color: '#1f6f54' },
            { key: 'rejected', label: 'Rejected', color: '#c8372d' }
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
                '<div class="ag-st-top"><span class="ag-st-dot" style="background:' + s.color + '"></span>' +
                '<span class="ag-st-name">' + s.label + '</span>' +
                '<span class="ag-st-count">' + fmtNum(counts[i]) + '</span>' +
                '<span class="ag-st-pct">' + pct[i].toFixed(1) + '%</span></div>' +
                '<div class="ag-track"><span style="width:' + pct[i] + '%; background:' + s.color + '"></span></div>' +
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
                        track: { background: '#eef1f5', margin: 6, strokeWidth: '100%' },
                        dataLabels: {
                            name: { fontSize: '12px', color: MUTED, offsetY: -8 },
                            value: {
                                fontSize: '26px',
                                fontWeight: 700,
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
                plotOptions: { treemap: { distributed: true, enableShades: false } },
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

        /* ---------- Farmers per province: gradient columns ---------- */
        const farmersEl = document.getElementById('farmersColumns');
        if (farmersEl) {
            const labels = <?= json_encode($provinceLabels, JSON_UNESCAPED_UNICODE) ?>;
            const values = <?= json_encode($provinceCounts, JSON_NUMERIC_CHECK) ?>;
            const grand = values.reduce((a, b) => a + b, 0);

            new ApexCharts(farmersEl, {
                chart: { type: 'bar', height: 360, fontFamily: FONT, toolbar: { show: false }, animations: { speed: 700 } },
                series: [{ name: 'Farmers', data: values }],
                xaxis: {
                    categories: labels,
                    axisBorder: { show: false },
                    axisTicks: { show: false },
                    labels: { rotate: -30, rotateAlways: false, trim: true, style: { colors: INK, fontSize: '12px', fontWeight: 500 } }
                },
                yaxis: { labels: { formatter: v => fmtNum(v), style: { colors: MUTED } } },
                colors: ['#1f6f54'],
                fill: {
                    type: 'gradient',
                    gradient: { shade: 'light', type: 'vertical', opacityFrom: 1, opacityTo: 0.7, stops: [0, 100] }
                },
                plotOptions: { bar: { borderRadius: 8, columnWidth: '48%', dataLabels: { position: 'top' } } },
                dataLabels: {
                    enabled: true,
                    offsetY: -24,
                    formatter: v => fmtNum(v),
                    style: { fontSize: '12px', fontWeight: 700, colors: [INK] }
                },
                grid: { borderColor: GRID, strokeDashArray: 4, padding: { top: 12 } },
                tooltip: {
                    y: { formatter: v => fmtNum(v) + ' farmers (' + (grand ? (v / grand * 100).toFixed(1) : 0) + '%)' }
                }
            }).render();
        }
    });
</script>