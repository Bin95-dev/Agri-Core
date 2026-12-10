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

include __DIR__ . '/../includes/header.php';
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
    .ds-page, .ds-page * { box-sizing: border-box; }
    body { background: #f4f6fb; }
    .ds-page {
        --bg: #f4f6fb; --surface: #fff; --border: #e5e9f2; --text: #1e293b; --muted: #64748b;
        --primary: #4f46e5; --primary-soft: #eef2ff;
        --ok: #059669; --ok-soft: #ecfdf5;
        --warn: #d97706; --warn-soft: #fffbeb;
        --danger: #dc2626; --danger-soft: #fef2f2;
        --radius: 14px; --shadow: 0 1px 2px rgba(16,24,40,.04), 0 4px 16px rgba(16,24,40,.06);
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        color: var(--text); max-width: 1180px; margin: 0 auto; padding: 32px 20px 60px;
    }

    .ds-head { margin-bottom: 20px; }
    .ds-head h1 { font-size: 1.6rem; font-weight: 700; margin: 0; letter-spacing: -.02em; }
    .ds-head p { margin: 4px 0 0; color: var(--muted); font-size: .92rem; }

    /* Stepper */
    .ds-steps { display: flex; gap: 12px; margin-bottom: 24px; flex-wrap: wrap; }
    .ds-step { display: flex; align-items: center; gap: 10px; padding: 10px 16px; border-radius: 999px; background: #fff; border: 1px solid var(--border); font-size: .88rem; font-weight: 600; color: var(--muted); }
    .ds-step .n { width: 24px; height: 24px; border-radius: 50%; display: grid; place-items: center; background: #f1f5f9; font-size: .78rem; }
    .ds-step.active { color: var(--primary); border-color: #c7d2fe; background: var(--primary-soft); }
    .ds-step.active .n { background: var(--primary); color: #fff; }
    .ds-step.done .n { background: var(--ok); color: #fff; }
    .ds-step.done { color: var(--ok); }

    .ds-card { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; margin-bottom: 24px; }
    .ds-card-head { padding: 18px 22px; border-bottom: 1px solid var(--border); display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .ds-card-title { margin: 0; font-size: 1.05rem; font-weight: 700; display: flex; align-items: center; gap: 10px; }
    .ds-card-title .mi { width: 34px; height: 34px; border-radius: 10px; background: var(--primary-soft); color: var(--primary); display: grid; place-items: center; }
    .ds-card-body { padding: 22px; }
    .ds-meta { color: var(--muted); font-size: .85rem; }

    .ds-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border: 0; cursor: pointer; text-decoration: none; border-radius: 10px; padding: 10px 18px; font: 600 .92rem 'Inter', sans-serif; transition: all .15s ease; }
    .ds-btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(79,70,229,.3); }
    .ds-btn-primary:hover:not(:disabled) { background: #4338ca; color: #fff; transform: translateY(-1px); }
    .ds-btn-ok { background: var(--ok); color: #fff; box-shadow: 0 4px 12px rgba(5,150,105,.3); }
    .ds-btn-ok:hover:not(:disabled) { background: #047857; color: #fff; transform: translateY(-1px); }
    .ds-btn-ghost { background: #fff; color: var(--text); border: 1px solid var(--border); }
    .ds-btn-ghost:hover { background: #f1f5f9; color: var(--text); }
    .ds-btn-sm { padding: 7px 14px; font-size: .85rem; border-radius: 9px; }
    .ds-btn:disabled { opacity: .7; cursor: not-allowed; }

    .ds-search { display: flex; gap: 12px; flex-wrap: wrap; }
    .ds-search-box { position: relative; flex: 1 1 320px; }
    .ds-search-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); }
    .ds-field { width: 100%; border: 1px solid var(--border); border-radius: 10px; background: #f8fafc; padding: 11px 14px; font: 400 .92rem 'Inter', sans-serif; color: var(--text); transition: all .15s ease; }
    .ds-search-box .ds-field { padding-left: 38px; }
    .ds-field:focus { outline: none; border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(79,70,229,.12); }
    .ds-field[readonly] { background: #f1f5f9; color: var(--muted); cursor: not-allowed; }
    select.ds-field { appearance: auto; }
    textarea.ds-field { resize: vertical; }

    /* Results table */
    .ds-table-wrap { overflow-x: auto; }
    .ds-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
    .ds-table th { background: #f8fafc; color: var(--muted); font-size: .75rem; text-transform: uppercase; letter-spacing: .06em; font-weight: 600; padding: 14px 18px; text-align: left; border-bottom: 1px solid var(--border); white-space: nowrap; }
    .ds-table td { padding: 14px 18px; border-bottom: 1px solid #f1f5f9; font-size: .92rem; vertical-align: middle; }
    .ds-table tbody tr:hover { background: #f8faff; }
    .ds-table tbody tr:last-child td { border-bottom: 0; }
    .ds-person { display: flex; align-items: center; gap: 12px; font-weight: 600; white-space: nowrap; }
    .ds-avatar { width: 38px; height: 38px; border-radius: 50%; background: var(--primary); color: #fff; display: grid; place-items: center; font-size: .82rem; font-weight: 700; flex-shrink: 0; }
    .ds-chip { font-family: ui-monospace, Menlo, monospace; font-size: .8rem; background: #f1f5f9; color: var(--muted); padding: 3px 8px; border-radius: 6px; white-space: nowrap; }
    .ds-tag { display: inline-flex; padding: 4px 10px; border-radius: 999px; font-size: .8rem; font-weight: 600; background: var(--ok-soft); color: var(--ok); }

    /* Pagination */
    .ds-pager { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 16px 22px; border-top: 1px solid var(--border); background: #fafbfd; }
    .ds-pages { display: flex; gap: 4px; flex-wrap: wrap; }
    .ds-pages a, .ds-pages span { min-width: 34px; height: 34px; padding: 0 10px; display: grid; place-items: center; border-radius: 8px; font-size: .88rem; font-weight: 500; text-decoration: none; color: var(--text); }
    .ds-pages a:hover { background: var(--primary-soft); }
    .ds-pages .current { background: var(--primary); color: #fff; }
    .ds-pages .gap { color: var(--muted); }
    .ds-pages .disabled { color: #cbd5e1; pointer-events: none; }

    /* Distribution layout */
    .ds-layout { display: grid; grid-template-columns: 330px 1fr; gap: 24px; align-items: start; }
    @media (max-width: 860px) { .ds-layout { grid-template-columns: 1fr; } }
    .ds-profile { text-align: center; padding: 28px 22px 8px; }
    .ds-profile .ds-avatar { width: 76px; height: 76px; font-size: 1.5rem; margin: 0 auto 14px; }
    .ds-profile h2 { font-size: 1.15rem; font-weight: 700; margin: 0 0 6px; }
    .ds-info { padding: 12px 22px 22px; }
    .ds-info-row { display: flex; align-items: flex-start; gap: 12px; padding: 12px 0; border-bottom: 1px dashed var(--border); }
    .ds-info-row:last-child { border-bottom: 0; }
    .ds-info-row i { width: 32px; height: 32px; border-radius: 9px; background: var(--primary-soft); color: var(--primary); display: grid; place-items: center; flex-shrink: 0; font-size: .9rem; }
    .ds-info-label { font-size: .72rem; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); font-weight: 600; }
    .ds-info-value { font-weight: 600; font-size: .92rem; word-break: break-word; }

    .ds-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
    @media (max-width: 640px) { .ds-form-grid { grid-template-columns: 1fr; } }
    .ds-full { grid-column: 1 / -1; }
    .ds-label { display: block; font-size: .82rem; font-weight: 600; color: #334155; margin-bottom: 6px; }
    .ds-hint { margin-top: 6px; font-size: .8rem; color: var(--muted); min-height: 1.1em; }
    .ds-hint.warn { color: var(--warn); }

    .ds-alert { margin-bottom: 20px; padding: 14px 18px; border-radius: 12px; font-weight: 500; display: flex; gap: 10px; align-items: center; }
    .ds-alert.danger { background: var(--danger-soft); color: var(--danger); }
    .ds-alert.warn { background: var(--warn-soft); color: var(--warn); }
    .ds-empty { text-align: center; padding: 48px 20px; color: var(--muted); }
    .ds-empty i { display: block; font-size: 2.2rem; margin-bottom: 10px; color: #cbd5e1; }
</style>

<div class="ds-page">

    <div class="ds-head">
        <h1>Seed Distribution</h1>
        <p>Find a registered farmer, then record the seeds distributed to them.</p>
    </div>

    <div class="ds-steps">
        <div class="ds-step <?= $farmer ? 'done' : 'active' ?>"><span class="n"><?= $farmer ? '<i class="bi bi-check-lg"></i>' : '1' ?></span> Find farmer</div>
        <div class="ds-step <?= $farmer ? 'active' : '' ?>"><span class="n">2</span> Distribute seeds</div>
    </div>

    <?php if ($errorMsg): ?>
        <div class="ds-alert danger"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($errorMsg) ?></div>
    <?php endif; ?>

    <?php if (!$farmer): ?>
        <!-- SEARCH -->
        <div class="ds-card">
            <div class="ds-card-head">
                <h2 class="ds-card-title"><span class="mi"><i class="bi bi-search"></i></span>Search Rice Farmers</h2>
            </div>
            <div class="ds-card-body">
                <form method="get" class="ds-search">
                    <div class="ds-search-box">
                        <i class="bi bi-search"></i>
                        <input type="text" name="q" class="ds-field" placeholder="Search by name or RSBSA number…" value="<?= e($q) ?>" autofocus>
                    </div>
                    <button class="ds-btn ds-btn-primary" type="submit"><i class="bi bi-search"></i> Search</button>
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
                <h2 class="ds-card-title"><span class="mi"><i class="bi bi-people"></i></span>Results</h2>
                <span class="ds-meta"><?= number_format($total) ?> farmer<?= $total === 1 ? '' : 's' ?> found</span>
            </div>
            <div class="ds-table-wrap">
                <table class="ds-table">
                    <thead>
                        <tr>
                            <th>Farmer</th>
                            <th>RSBSA No</th>
                            <th>Province</th>
                            <th>Municipality</th>
                            <th>Commodity</th>
                            <th>Area Size</th>
                            <th style="text-align:right">Action</th>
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
                                    Select <i class="bi bi-arrow-right"></i>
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
                <div class="ds-pages">
                    <a class="<?= $page <= 1 ? 'disabled' : '' ?>" href="<?= e(pageUrl(max(1, $page - 1), $q)) ?>"><i class="bi bi-chevron-left"></i></a>
                    <?php if ($start > 1): ?>
                        <a href="<?= e(pageUrl(1, $q)) ?>">1</a>
                        <?php if ($start > 2): ?><span class="gap">…</span><?php endif; ?>
                    <?php endif; ?>
                    <?php for ($i = $start; $i <= $end; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= e(pageUrl($i, $q)) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>
                    <?php if ($end < $totalPages): ?>
                        <?php if ($end < $totalPages - 1): ?><span class="gap">…</span><?php endif; ?>
                        <a href="<?= e(pageUrl($totalPages, $q)) ?>"><?= $totalPages ?></a>
                    <?php endif; ?>
                    <a class="<?= $page >= $totalPages ? 'disabled' : '' ?>" href="<?= e(pageUrl(min($totalPages, $page + 1), $q)) ?>"><i class="bi bi-chevron-right"></i></a>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php elseif ($q !== '' && !$errorMsg): ?>
            <div class="ds-card"><div class="ds-empty"><i class="bi bi-person-x"></i>No farmers found for “<?= e($q) ?>”.</div></div>
        <?php endif; ?>

    <?php else: ?>
        <!-- DISTRIBUTION -->
        <div style="margin-bottom:16px">
            <a href="<?= e('distribution.php?' . http_build_query(['q' => $q, 'page' => $page])) ?>" class="ds-btn ds-btn-ghost ds-btn-sm"><i class="bi bi-arrow-left"></i> Back to results</a>
        </div>

        <div class="ds-layout">
            <!-- Farmer profile -->
            <div class="ds-card" style="margin-bottom:0">
                <div class="ds-profile">
                    <div class="ds-avatar"><?= e(initials($farmer)) ?></div>
                    <h2><?= e(fullName($farmer)) ?></h2>
                    <span class="ds-chip">RSBSA <?= e($farmer['rsbsa_no']) ?></span>
                </div>
                <div class="ds-info">
                    <div class="ds-info-row"><i class="bi bi-flower1"></i><div><div class="ds-info-label">Commodity</div><div class="ds-info-value"><?= e($farmer['cropname'] ?? '—') ?></div></div></div>
                    <div class="ds-info-row"><i class="bi bi-rulers"></i><div><div class="ds-info-label">Area Size</div><div class="ds-info-value"><?= e($farmer['crop_area'] ?? '—') ?></div></div></div>
                    <div class="ds-info-row"><i class="bi bi-geo-alt"></i><div><div class="ds-info-label">Location</div><div class="ds-info-value"><?= e(trim(($farmer['farmer_address_mun'] ?? '') . ', ' . ($farmer['farmer_address_prv'] ?? ''), ', ') ?: '—') ?></div></div></div>
                    <div class="ds-info-row"><i class="bi bi-telephone"></i><div><div class="ds-info-label">Contact No</div><div class="ds-info-value"><?= e($farmer['contact_num'] ?? '—') ?></div></div></div>
                </div>
            </div>

            <!-- Form -->
            <div class="ds-card" style="margin-bottom:0">
                <div class="ds-card-head">
                    <h2 class="ds-card-title"><span class="mi"><i class="bi bi-box-seam"></i></span>Distribution Details</h2>
                </div>
                <div class="ds-card-body">
                    <form id="distributionForm" method="post" action="process_distribution.php">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="farmer_id" value="<?= (int)$farmer['id'] ?>">
                        <input type="hidden" name="rsbsa_no" value="<?= e($farmer['rsbsa_no']) ?>">

                        <div class="ds-form-grid">
                            <div>
                                <label class="ds-label" for="seedSelect">Seed Type</label>
                                <select name="seed_type" class="ds-field" id="seedSelect" required>
                                    <option value="">Loading seed stock…</option>
                                </select>
                                <div class="ds-hint" id="stockHint"></div>
                            </div>

                            <div>
                                <label class="ds-label" for="quantity">Quantity (bags)</label>
                                <input type="number" name="quantity" id="quantity" class="ds-field" min="1" placeholder="0" required>
                            </div>

                            <div>
                                <label class="ds-label" for="distribution_date">Date</label>
                                <input type="date" name="distribution_date" id="distribution_date" class="ds-field" required>
                            </div>

                            <div>
                                <label class="ds-label" for="commodityInput">Commodity</label>
                                <input type="text" id="commodityInput" name="commodity" class="ds-field" placeholder="Auto-filled from seed type" readonly>
                            </div>

                            <div class="ds-full">
                                <label class="ds-label" for="remarks">Remarks</label>
                                <textarea name="remarks" id="remarks" class="ds-field" rows="3" placeholder="Optional notes"></textarea>
                            </div>

                            <div class="ds-full">
                                <button class="ds-btn ds-btn-ok" type="submit" style="width:100%; padding:13px">
                                    <i class="bi bi-check-circle"></i> Save Distribution
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 3500, timerProgressBar: true });

<?php if ($successMessage): ?>
Swal.fire({ icon: 'success', title: 'Success!', text: <?= json_encode($successMessage) ?>, confirmButtonColor: '#4f46e5' });
<?php endif; ?>

document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('distributionForm');
    if (!form) return;

    const seedSelect     = document.getElementById('seedSelect');
    const commodityInput = document.getElementById('commodityInput');
    const quantityInput  = document.getElementById('quantity');
    const dateInput      = document.getElementById('distribution_date');
    const stockHint      = document.getElementById('stockHint');
    const submitBtn      = form.querySelector('button[type="submit"]');
    const submitHtml     = submitBtn.innerHTML;

    const today = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    dateInput.value = today();

    function setHint(text, warn) {
        stockHint.textContent = text || '';
        stockHint.classList.toggle('warn', !!warn);
    }

    function loadSeedStock(stockData = null) {
        if (!stockData) {
            fetch('distributionFetch_stock.php?_=' + Date.now())
                .then(res => res.json())
                .then(data => loadSeedStock(data))
                .catch(err => {
                    console.error(err);
                    seedSelect.innerHTML = '';
                    seedSelect.appendChild(new Option('Error loading stock', ''));
                });
            return;
        }

        seedSelect.innerHTML = '';
        seedSelect.appendChild(new Option('— Select seed type —', ''));

        stockData.forEach(item => {
            const qty = Number(item.stock_quantity) || 0;
            const label = qty <= 0
                ? `${item.commodity} – ${item.seed_type} (Out of stock)`
                : `${item.commodity} – ${item.seed_type} (${qty.toLocaleString()} bags)`;
            const opt = new Option(label, item.seed_type);   // value stays seed_type, as before
            opt.dataset.commodity = item.commodity;
            opt.dataset.qty = qty;
            opt.disabled = qty <= 0;
            seedSelect.appendChild(opt);
        });

        commodityInput.value = '';
        quantityInput.removeAttribute('max');
        setHint('');
    }

    // Auto-fill commodity + cap quantity at available stock
    seedSelect.addEventListener('change', function () {
        const opt = this.selectedOptions[0];
        if (opt && opt.dataset.commodity) {
            commodityInput.value = opt.dataset.commodity;
            const qty = Number(opt.dataset.qty);
            quantityInput.max = qty;
            setHint(`${qty.toLocaleString()} bags available`, qty < 100);
        } else {
            commodityInput.value = '';
            quantityInput.removeAttribute('max');
            setHint('');
        }
    });

    loadSeedStock();

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!form.reportValidity()) return;

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing…';

        fetch('process_distribution.php', { method: 'POST', body: new FormData(form) })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    Toast.fire({ icon: 'success', title: data.message || 'Distribution saved' });
                    form.reset();
                    dateInput.value = today();
                    loadSeedStock(data.stock || null);
                } else {
                    Swal.fire({ icon: 'error', title: 'Could not save', text: data.error || data.message || 'Unknown error', confirmButtonColor: '#4f46e5' });
                }
            })
            .catch(err => {
                console.error(err);
                Swal.fire({ icon: 'error', title: 'Error', text: 'An error occurred. Please try again.', confirmButtonColor: '#4f46e5' });
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = submitHtml;
            });
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>