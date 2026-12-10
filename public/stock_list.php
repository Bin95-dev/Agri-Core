<?php
session_start();
include __DIR__ . '/../includes/header.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

const LOW_STOCK_THRESHOLD = 100;

$seeds = [];
$loadError = false;
try {
    $stmt  = $pdo->query("SELECT * FROM seed_stocks ORDER BY created_at DESC");
    $seeds = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $loadError = true;
    error_log('seed_stocks load error: ' . $e->getMessage());
}

$totalSeeds = count($seeds);
$totalBags  = array_sum(array_map(fn($s) => (int)$s['stock_quantity'], $seeds));
$lowCount   = count(array_filter($seeds, fn($s) => (int)$s['stock_quantity'] < LOW_STOCK_THRESHOLD));
$maxQty     = max(1, ...array_map(fn($s) => (int)$s['stock_quantity'], $seeds ?: [['stock_quantity' => 1]]) );
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<style>
    .sd-page, .sd-page * { box-sizing: border-box; }
    .sd-page {
        --bg: #f4f6fb; --surface: #fff; --border: #e5e9f2; --text: #1e293b; --muted: #64748b;
        --primary: #4f46e5; --primary-soft: #eef2ff;
        --ok: #059669; --ok-soft: #ecfdf5;
        --warn: #d97706; --warn-soft: #fffbeb;
        --danger: #dc2626; --danger-soft: #fef2f2;
        --info: #2563eb; --info-soft: #eff6ff;
        --radius: 14px;
        --shadow: 0 1px 2px rgba(16,24,40,.04), 0 4px 16px rgba(16,24,40,.06);
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        color: var(--text); max-width: 1280px; margin: 0 auto; padding: 32px 20px 60px;
    }
    body { background: #f4f6fb; }

    .sd-head { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between; margin-bottom: 24px; }
    .sd-head h1 { font-size: 1.6rem; font-weight: 700; margin: 0; letter-spacing: -.02em; }
    .sd-head p { margin: 4px 0 0; color: var(--muted); font-size: .92rem; }

    .sd-btn {
        display: inline-flex; align-items: center; gap: 6px; border: 0; cursor: pointer;
        border-radius: 10px; padding: 10px 18px; font: 600 .92rem 'Inter', sans-serif; transition: all .15s ease;
    }
    .sd-btn-primary { background: var(--primary); color: #fff; box-shadow: 0 4px 12px rgba(79,70,229,.3); }
    .sd-btn-primary:hover { background: #4338ca; transform: translateY(-1px); }
    .sd-btn-ghost { background: #fff; color: var(--text); border: 1px solid var(--border); }
    .sd-btn-ghost:hover { background: #f1f5f9; }

    .sd-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .sd-stat { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 18px 20px; display: flex; gap: 16px; align-items: center; box-shadow: var(--shadow); transition: transform .15s ease; }
    .sd-stat:hover { transform: translateY(-2px); }
    .sd-stat-icon { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 1.35rem; }
    .sd-stat-icon.primary { background: var(--primary-soft); color: var(--primary); }
    .sd-stat-icon.ok { background: var(--ok-soft); color: var(--ok); }
    .sd-stat-icon.danger { background: var(--danger-soft); color: var(--danger); }
    .sd-stat-label { font-size: .78rem; text-transform: uppercase; letter-spacing: .06em; color: var(--muted); font-weight: 600; }
    .sd-stat-value { font-size: 1.6rem; font-weight: 700; line-height: 1.2; }

    .sd-panel { background: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
    .sd-toolbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; padding: 18px 20px; border-bottom: 1px solid var(--border); }
    .sd-search { position: relative; flex: 1 1 260px; max-width: 380px; }
    .sd-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--muted); }
    .sd-input, .sd-select {
        width: 100%; border: 1px solid var(--border); border-radius: 10px; background: #f8fafc;
        padding: 10px 14px; font: 400 .92rem 'Inter', sans-serif; color: var(--text); transition: all .15s ease;
    }
    .sd-search .sd-input { padding-left: 38px; }
    .sd-select { width: auto; min-width: 180px; }
    .sd-input:focus, .sd-select:focus { outline: none; border-color: var(--primary); background: #fff; box-shadow: 0 0 0 4px rgba(79,70,229,.12); }
    .sd-count { margin-left: auto; color: var(--muted); font-size: .85rem; }

    .sd-table-wrap { overflow-x: auto; }
    .sd-table { width: 100%; border-collapse: separate; border-spacing: 0; margin: 0; }
    .sd-table th {
        background: #f8fafc; color: var(--muted); font-size: .75rem; text-transform: uppercase; letter-spacing: .06em;
        font-weight: 600; padding: 14px 18px; text-align: left; border-bottom: 1px solid var(--border); white-space: nowrap;
    }
    .sd-table td { padding: 14px 18px; border-bottom: 1px solid #f1f5f9; font-size: .92rem; vertical-align: middle; }
    .sd-table tbody tr { transition: background .12s ease; }
    .sd-table tbody tr:hover { background: #f8faff; }
    .sd-table tbody tr:last-child td { border-bottom: 0; }
    .sd-id { font-family: ui-monospace, Menlo, monospace; font-size: .8rem; color: var(--muted); background: #f1f5f9; padding: 3px 8px; border-radius: 6px; }
    .sd-main { font-weight: 600; }
    .sd-tag { display: inline-flex; padding: 4px 10px; border-radius: 999px; font-size: .8rem; font-weight: 600; background: var(--primary-soft); color: var(--primary); }
    .sd-date { color: var(--muted); font-size: .85rem; white-space: nowrap; }

    .sd-stock { min-width: 160px; }
    .sd-stock-top { display: flex; align-items: center; gap: 8px; margin-bottom: 6px; }
    .sd-stock-qty { font-weight: 700; }
    .sd-badge { font-size: .7rem; font-weight: 700; padding: 2px 8px; border-radius: 999px; text-transform: uppercase; letter-spacing: .04em; }
    .sd-badge.low { background: var(--danger-soft); color: var(--danger); }
    .sd-badge.ok { background: var(--ok-soft); color: var(--ok); }
    .sd-bar { height: 6px; border-radius: 999px; background: #eef2f7; overflow: hidden; }
    .sd-bar > span { display: block; height: 100%; border-radius: 999px; }
    .sd-bar .low { background: var(--danger); }
    .sd-bar .ok { background: var(--ok); }

    .sd-actions { display: flex; gap: 6px; justify-content: flex-end; }
    .sd-icon-btn { width: 34px; height: 34px; border: 0; border-radius: 9px; display: grid; place-items: center; cursor: pointer; font-size: .95rem; transition: all .15s ease; }
    .sd-icon-btn.view { background: var(--info-soft); color: var(--info); }
    .sd-icon-btn.edit { background: var(--warn-soft); color: var(--warn); }
    .sd-icon-btn.del  { background: var(--danger-soft); color: var(--danger); }
    .sd-icon-btn.view:hover { background: var(--info); color: #fff; }
    .sd-icon-btn.edit:hover { background: var(--warn); color: #fff; }
    .sd-icon-btn.del:hover  { background: var(--danger); color: #fff; }

    .sd-empty { text-align: center; padding: 56px 20px; color: var(--muted); }
    .sd-empty i { font-size: 2.4rem; display: block; margin-bottom: 10px; color: #cbd5e1; }
    .sd-error { margin-bottom: 16px; padding: 14px 18px; border-radius: 12px; background: var(--danger-soft); color: var(--danger); font-weight: 500; }

    /* Modals */
    .sd-modal { display: none; position: fixed; inset: 0; z-index: 1050; background: rgba(15,23,42,.5); backdrop-filter: blur(3px); align-items: center; justify-content: center; padding: 16px; }
    .sd-modal.open { display: flex; animation: sdFade .15s ease; }
    .sd-modal-card { background: #fff; width: 100%; max-width: 480px; border-radius: 18px; box-shadow: 0 24px 60px rgba(15,23,42,.25); overflow: hidden; animation: sdPop .18s ease; }
    @keyframes sdFade { from { opacity: 0; } to { opacity: 1; } }
    @keyframes sdPop { from { opacity: 0; transform: translateY(10px) scale(.98); } to { opacity: 1; transform: none; } }
    .sd-modal-head { display: flex; align-items: center; justify-content: space-between; padding: 20px 24px; border-bottom: 1px solid var(--border); }
    .sd-modal-title { display: flex; align-items: center; gap: 10px; margin: 0; font-size: 1.1rem; font-weight: 700; }
    .sd-modal-title .mi { width: 36px; height: 36px; border-radius: 10px; background: var(--primary-soft); color: var(--primary); display: grid; place-items: center; }
    .sd-close { border: 0; background: transparent; font-size: 1.3rem; color: var(--muted); cursor: pointer; border-radius: 8px; width: 34px; height: 34px; }
    .sd-close:hover { background: #f1f5f9; color: var(--text); }
    .sd-modal-body { padding: 24px; }
    .sd-modal-foot { display: flex; justify-content: flex-end; gap: 10px; padding: 16px 24px; border-top: 1px solid var(--border); background: #fafbfd; }
    .sd-field { margin-bottom: 16px; }
    .sd-field label { display: block; font-size: .82rem; font-weight: 600; color: #334155; margin-bottom: 6px; }
    .sd-view-content { font-size: .95rem; line-height: 1.6; }
    .sd-view-content table { width: 100%; border-collapse: collapse; }
    .sd-view-content td, .sd-view-content th { padding: 10px 0; border-bottom: 1px dashed var(--border); text-align: left; }
    .sd-skeleton { height: 48px; border-radius: 10px; margin-bottom: 10px; background: linear-gradient(90deg,#f1f5f9 25%,#e8edf4 37%,#f1f5f9 63%); background-size: 400% 100%; animation: sdShimmer 1.2s infinite; }
    @keyframes sdShimmer { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }
</style>

<div class="sd-page">

    <div class="sd-head">
        <div>
            <h1>Seed Inventory</h1>
            <p>Track seed stock levels, spot low inventory, and manage records.</p>
        </div>
        <button class="sd-btn sd-btn-primary" onclick="openAddModal()">
            <i class="bi bi-plus-lg"></i> Add New Seed
        </button>
    </div>

    <?php if ($loadError): ?>
        <div class="sd-error"><i class="bi bi-exclamation-triangle me-1"></i> Unable to load inventory data. Please try again later.</div>
    <?php endif; ?>

    <div class="sd-stats">
        <div class="sd-stat">
            <div class="sd-stat-icon primary"><i class="bi bi-flower1"></i></div>
            <div><div class="sd-stat-label">Seed Records</div><div class="sd-stat-value"><?= number_format($totalSeeds) ?></div></div>
        </div>
        <div class="sd-stat">
            <div class="sd-stat-icon ok"><i class="bi bi-box-seam-fill"></i></div>
            <div><div class="sd-stat-label">Total Bags</div><div class="sd-stat-value"><?= number_format($totalBags) ?></div></div>
        </div>
        <div class="sd-stat">
            <div class="sd-stat-icon danger"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div><div class="sd-stat-label">Low Stock (&lt; <?= LOW_STOCK_THRESHOLD ?>)</div><div class="sd-stat-value"><?= number_format($lowCount) ?></div></div>
        </div>
    </div>

    <div class="sd-panel">
        <div class="sd-toolbar">
            <div class="sd-search">
                <i class="bi bi-search"></i>
                <input type="text" id="sdSearch" class="sd-input" placeholder="Search commodity or seed type…">
            </div>
            <select id="sdFilter" class="sd-select">
                <option value="">All stock levels</option>
                <option value="low">Low stock only</option>
                <option value="ok">Adequate only</option>
            </select>
            <span class="sd-count" id="sdCount"></span>
        </div>

        <div class="sd-table-wrap">
            <table class="sd-table" id="sdTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Commodity</th>
                        <th>Seed Type</th>
                        <th>Stock Quantity</th>
                        <th>Last Updated</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($seeds as $seed):
                    $qty   = (int)$seed['stock_quantity'];
                    $isLow = $qty < LOW_STOCK_THRESHOLD;
                    $pct   = min(100, round($qty / $maxQty * 100));
                ?>
                    <tr data-status="<?= $isLow ? 'low' : 'ok' ?>">
                        <td><span class="sd-id">#<?= (int)$seed['id'] ?></span></td>
                        <td class="sd-main"><?= e($seed['commodity']) ?></td>
                        <td><span class="sd-tag"><?= e($seed['seed_type']) ?></span></td>
                        <td class="sd-stock">
                            <div class="sd-stock-top">
                                <span class="sd-stock-qty"><?= number_format($qty) ?> bags</span>
                                <span class="sd-badge <?= $isLow ? 'low' : 'ok' ?>"><?= $isLow ? 'Low' : 'In stock' ?></span>
                            </div>
                            <div class="sd-bar"><span class="<?= $isLow ? 'low' : 'ok' ?>" style="width: <?= $pct ?>%"></span></div>
                        </td>
                        <td class="sd-date"><?= e(date('M j, Y g:i A', strtotime($seed['created_at']))) ?></td>
                        <td>
                            <div class="sd-actions">
                                <button class="sd-icon-btn view" title="View" onclick="viewSeed(<?= (int)$seed['id'] ?>)"><i class="bi bi-eye"></i></button>
                                <button class="sd-icon-btn edit" title="Edit" onclick="editSeed(<?= (int)$seed['id'] ?>)"><i class="bi bi-pencil-square"></i></button>
                                <button class="sd-icon-btn del" title="Delete" onclick="deleteSeed(<?= (int)$seed['id'] ?>)"><i class="bi bi-trash3"></i></button>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div class="sd-empty" id="sdEmpty" style="<?= $totalSeeds ? 'display:none' : '' ?>">
                <i class="bi bi-inbox"></i>
                <?= $totalSeeds ? 'No matching seeds found.' : 'No seeds found in inventory.' ?>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="seedModal" class="sd-modal">
    <div class="sd-modal-card">
        <div class="sd-modal-head">
            <h2 class="sd-modal-title"><span class="mi"><i class="bi bi-flower2"></i></span><span id="modalTitle">Add New Seed</span></h2>
            <button type="button" class="sd-close" onclick="closeModal()" aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
        <form id="seedForm" action="stock_save.php" method="POST">
            <div class="sd-modal-body">
                <input type="hidden" id="seedId" name="id" value="">
                <div class="sd-field">
                    <label for="commodity">Commodity</label>
                    <input type="text" class="sd-input" id="commodity" name="commodity" placeholder="e.g. Rice" required>
                </div>
                <div class="sd-field">
                    <label for="seed_type">Seed Type</label>
                    <input type="text" class="sd-input" id="seed_type" name="seed_type" placeholder="e.g. Inbred certified" required>
                </div>
                <div class="sd-field" style="margin-bottom:0">
                    <label for="stock_quantity">Stock Quantity (bags)</label>
                    <input type="number" class="sd-input" id="stock_quantity" name="stock_quantity" min="0" placeholder="0" required>
                </div>
            </div>
            <div class="sd-modal-foot">
                <button type="button" class="sd-btn sd-btn-ghost" onclick="closeModal()">Cancel</button>
                <button type="submit" class="sd-btn sd-btn-primary">Save Seed</button>
            </div>
        </form>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="sd-modal">
    <div class="sd-modal-card">
        <div class="sd-modal-head">
            <h2 class="sd-modal-title"><span class="mi"><i class="bi bi-info-circle"></i></span>Seed Details</h2>
            <button type="button" class="sd-close" onclick="closeViewModal()" aria-label="Close"><i class="bi bi-x-lg"></i></button>
        </div>
        <div class="sd-modal-body"><div id="viewContent" class="sd-view-content"></div></div>
        <div class="sd-modal-foot">
            <button type="button" class="sd-btn sd-btn-ghost" onclick="closeViewModal()">Close</button>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const $id = x => document.getElementById(x);

function openAddModal() {
    $id('modalTitle').textContent = 'Add New Seed';
    $id('seedForm').reset();
    $id('seedId').value = '';
    $id('seedModal').classList.add('open');
    setTimeout(() => $id('commodity').focus(), 50);
}
function closeModal()     { $id('seedModal').classList.remove('open'); }
function closeViewModal() { $id('viewModal').classList.remove('open'); }

// Close on backdrop click or Esc
document.addEventListener('click', e => {
    if (e.target === $id('seedModal')) closeModal();
    if (e.target === $id('viewModal')) closeViewModal();
});
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { closeModal(); closeViewModal(); }
});

function editSeed(id) { window.location.href = 'stock_update.php?id=' + id; }

function viewSeed(id) {
    $id('viewContent').innerHTML = '<div class="sd-skeleton"></div><div class="sd-skeleton"></div><div class="sd-skeleton"></div>';
    $id('viewModal').classList.add('open');
    fetch('stock_view.php?id=' + encodeURIComponent(id))
        .then(res => { if (!res.ok) throw new Error(); return res.text(); })
        .then(html => { $id('viewContent').innerHTML = html; })
        .catch(() => {
            closeViewModal();
            Swal.fire('Error', 'Failed to load seed details', 'error');
        });
}

function deleteSeed(id) {
    Swal.fire({
        title: 'Delete this seed record?',
        text: 'This action cannot be undone.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, delete it'
    }).then(r => { if (r.isConfirmed) window.location.href = 'stock_delete.php?id=' + id; });
}

// Search + stock-level filter
(function () {
    const rows = Array.from(document.querySelectorAll('#sdTable tbody tr'));
    const search = $id('sdSearch'), filter = $id('sdFilter'), count = $id('sdCount'), empty = $id('sdEmpty');

    function apply() {
        const q = search.value.trim().toLowerCase(), f = filter.value;
        let shown = 0;
        rows.forEach(tr => {
            const match = tr.textContent.toLowerCase().includes(q) && (!f || tr.dataset.status === f);
            tr.style.display = match ? '' : 'none';
            if (match) shown++;
        });
        count.textContent = rows.length ? `Showing ${shown} of ${rows.length}` : '';
        if (rows.length) {
            empty.style.display = shown ? 'none' : '';
            empty.lastChild.textContent = ' No matching seeds found.';
        }
    }
    search.addEventListener('input', apply);
    filter.addEventListener('change', apply);
    apply();
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>