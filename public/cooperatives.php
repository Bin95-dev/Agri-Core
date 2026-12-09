<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

$validStatuses = ['active', 'inactive', 'suspended'];
$rawStatus = $_GET['status'] ?? '';
$statusFilter = in_array($rawStatus, $validStatuses, true) ? $rawStatus : '';

$perPage = 10;

$params = [];
$where = '';
if ($statusFilter !== '') {
    $where = " WHERE status = :status";
    $params[':status'] = $statusFilter;
}

/* Count per status (for the filter tabs) */
$statusCounts = array_fill_keys($validStatuses, 0);
$allCount = 0;
foreach ($pdo->query("SELECT status, COUNT(*) AS c FROM cooperatives GROUP BY status") as $r) {
    $allCount += (int) $r['c'];
    if (isset($statusCounts[$r['status']])) {
        $statusCounts[$r['status']] = (int) $r['c'];
    }
}

/* Count total cooperatives for the current filter */
$stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM cooperatives" . $where);
$stmt->execute($params);
$totalCoops = (int) $stmt->fetchColumn();
$totalPages = max(1, (int) ceil($totalCoops / $perPage));

$currentPage = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$currentPage = min($currentPage, $totalPages);
$offset = ($currentPage - 1) * $perPage;

/* Fetch cooperatives with LIMIT/OFFSET */
$query = "SELECT * FROM cooperatives" . $where . " ORDER BY cooperative_name LIMIT :offset, :perPage";
$stmt = $pdo->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value, PDO::PARAM_STR);
}
$stmt->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
$stmt->bindValue(':perPage', (int) $perPage, PDO::PARAM_INT);
$stmt->execute();
$cooperatives = $stmt->fetchAll(PDO::FETCH_ASSOC);

$showFrom = $totalCoops ? $offset + 1 : 0;
$showTo = $offset + count($cooperatives);

// URL for a page, keeping the status filter
$pageUrl = function ($p) use ($statusFilter) {
    $q = ['page' => $p];
    if ($statusFilter !== '') {
        $q['status'] = $statusFilter;
    }
    return '?' . http_build_query($q);
};

// Page numbers to show: first, last, and two either side of the current page
$pagesToShow = [];
for ($i = 1; $i <= $totalPages; $i++) {
    if ($i === 1 || $i === $totalPages || abs($i - $currentPage) <= 2) {
        $pagesToShow[] = $i;
    }
}

$pageTitle = "Cooperatives";
include __DIR__ . '/../includes/header.php';
?>

<style>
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
        --ag-radius: 12px;
    }

    .ag-page {
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        color: var(--ag-text);
        padding: 24px 20px 48px;
        -webkit-font-smoothing: antialiased;
    }

    .ag-container {
        max-width: 1320px;
        margin: 0 auto;
    }

    .ag-top {
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 20px;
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

    .ag-btn.primary:hover:not(:disabled) {
        background: var(--ag-primary-dark);
        border-color: var(--ag-primary-dark);
        color: #fff;
    }

    .ag-btn:disabled {
        opacity: .7;
        cursor: not-allowed;
    }

    .ag-btn:focus-visible,
    .ag-act:focus-visible,
    .ag-tab:focus-visible,
    .ag-page-link:focus-visible {
        outline: 3px solid rgba(31, 111, 84, .35);
        outline-offset: 2px;
    }

    /* Panel */
    .ag-panel {
        background: var(--ag-surface);
        border: 1px solid var(--ag-border);
        border-radius: var(--ag-radius);
        box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
        overflow: hidden;
    }

    /* Filter tabs */
    .ag-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        padding: 12px 16px;
        border-bottom: 1px solid var(--ag-border);
    }

    .ag-tab {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 7px 14px;
        border-radius: 8px;
        color: var(--ag-muted);
        font-size: .88rem;
        font-weight: 600;
        text-decoration: none;
    }

    .ag-tab:hover {
        background: #f4f6f8;
        color: var(--ag-text);
    }

    .ag-tab.active {
        background: var(--ag-primary-soft);
        color: var(--ag-primary);
    }

    .ag-tab .count {
        min-width: 24px;
        padding: 1px 7px;
        border-radius: 999px;
        background: #eef1f5;
        color: var(--ag-muted);
        font-size: .75rem;
        text-align: center;
    }

    .ag-tab.active .count {
        background: #fff;
        color: var(--ag-primary);
    }

    /* Table */
    .ag-tablewrap {
        overflow-x: auto;
    }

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
        padding: 11px 20px;
        background: #f9fafb;
        border-bottom: 1px solid var(--ag-border);
        white-space: nowrap;
    }

    .ag-table td {
        padding: 13px 20px;
        border-bottom: 1px solid var(--ag-border);
        vertical-align: middle;
    }

    .ag-table tbody tr:last-child td {
        border-bottom: 0;
    }

    .ag-table tbody tr:hover {
        background: #f9fafb;
    }

    .ag-code {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 6px;
        background: #f0f3f6;
        color: var(--ag-text);
        font-size: .8rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }

    .ag-name {
        font-weight: 600;
    }

    .ag-muted {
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

    .ag-pill.active {
        background: var(--ag-primary-soft);
        color: var(--ag-primary);
    }

    .ag-pill.suspended {
        background: var(--ag-amber-soft);
        color: var(--ag-amber);
    }

    .ag-pill.inactive {
        background: #eef1f5;
        color: var(--ag-muted);
    }

    .ag-actions {
        display: flex;
        gap: 6px;
        justify-content: flex-end;
    }

    .ag-act {
        width: 32px;
        height: 32px;
        display: inline-grid;
        place-items: center;
        border: 1px solid transparent;
        border-radius: 8px;
        background: transparent;
        color: var(--ag-muted);
        font-size: .95rem;
        cursor: pointer;
        transition: background .15s, color .15s;
    }

    .ag-act.view:hover {
        background: var(--ag-blue-soft);
        color: var(--ag-blue);
    }

    .ag-act.edit:hover {
        background: var(--ag-amber-soft);
        color: var(--ag-amber);
    }

    .ag-empty {
        padding: 48px 20px;
        text-align: center;
        color: var(--ag-muted);
    }

    .ag-empty i {
        display: block;
        font-size: 1.8rem;
        margin-bottom: 8px;
        color: #a3adba;
    }

    /* Footer / pagination */
    .ag-footer {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 12px 20px;
        border-top: 1px solid var(--ag-border);
        background: #f9fafb;
        font-size: .85rem;
        color: var(--ag-muted);
    }

    .ag-pages {
        display: flex;
        gap: 4px;
        align-items: center;
    }

    .ag-page-link {
        min-width: 34px;
        height: 34px;
        padding: 0 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #d3dbe4;
        border-radius: 8px;
        background: #fff;
        color: var(--ag-text);
        font-size: .85rem;
        font-weight: 500;
        text-decoration: none;
    }

    .ag-page-link:hover {
        background: #f4f6f8;
        color: var(--ag-text);
    }

    .ag-page-link.active {
        background: var(--ag-primary);
        border-color: var(--ag-primary);
        color: #fff;
    }

    .ag-page-link.disabled {
        color: #a3adba;
        background: #f9fafb;
        pointer-events: none;
    }

    .ag-gap {
        padding: 0 4px;
        color: var(--ag-muted);
    }

    /* Modals */
    .modal-content {
        border: 0;
        border-radius: 14px;
        box-shadow: 0 24px 60px rgba(16, 24, 40, .25);
        font-family: 'Inter', system-ui, sans-serif;
    }

    .modal-header {
        padding: 16px 24px;
        border-bottom: 1px solid var(--ag-border);
    }

    .modal-title {
        font-size: 1.05rem;
        font-weight: 600;
    }

    .modal-body {
        padding: 24px;
    }

    .modal-footer {
        padding: 14px 24px;
        border-top: 1px solid var(--ag-border);
        background: #f9fafb;
        border-radius: 0 0 14px 14px;
    }

    .modal .form-label {
        font-size: .82rem;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .modal .form-control,
    .modal .form-select {
        border: 1px solid #d3dbe4;
        border-radius: 8px;
        padding: 9px 12px;
        font-size: .93rem;
    }

    .modal .form-control:focus,
    .modal .form-select:focus {
        border-color: var(--ag-primary);
        box-shadow: 0 0 0 3px rgba(31, 111, 84, .15);
    }

    .modal .spinner-border {
        color: var(--ag-primary);
    }

    /* Toast */
    .ag-toast {
        position: fixed;
        top: 76px;
        right: 20px;
        z-index: 9999;
        display: none;
        align-items: flex-start;
        gap: 12px;
        max-width: 360px;
        padding: 14px 16px;
        background: #fff;
        border: 1px solid var(--ag-border);
        border-left: 4px solid var(--ag-primary);
        border-radius: 10px;
        box-shadow: 0 10px 30px rgba(16, 24, 40, .14);
        font-size: .92rem;
    }

    .ag-toast.error {
        border-left-color: var(--ag-red);
    }

    .ag-toast i {
        font-size: 1.2rem;
        color: var(--ag-primary);
    }

    .ag-toast.error i {
        color: var(--ag-red);
    }

    .ag-toast strong {
        display: block;
        font-weight: 600;
    }

    .ag-toast span {
        color: var(--ag-muted);
    }

    @media (max-width: 576px) {
        .ag-page {
            padding: 16px 12px 40px;
        }

        .modal-body {
            padding: 16px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        * {
            transition: none !important;
        }
    }
</style>

<div class="ag-toast" id="toast" role="status" aria-live="polite">
    <i class="bi bi-check-circle-fill" id="toastIcon"></i>
    <div><strong id="toastTitle"></strong><span id="toastText"></span></div>
</div>

<div class="ag-page">
    <div class="ag-container">

        <div class="ag-top">
            <div>
                <h1>Cooperatives</h1>
                <p>Browse registered cooperatives, check their status, and update their details.</p>
            </div>
            <a href="add_cooperative" class="ag-btn primary"><i class="bi bi-plus-lg"></i> Add FCA</a>
        </div>

        <section class="ag-panel">

            <!-- Filter tabs -->
            <div class="ag-tabs" role="tablist" aria-label="Filter by status">
                <a class="ag-tab <?= $statusFilter === '' ? 'active' : '' ?>" href="cooperatives.php">
                    All <span class="count"><?= number_format($allCount) ?></span>
                </a>
                <?php foreach ($validStatuses as $st): ?>
                    <a class="ag-tab <?= $statusFilter === $st ? 'active' : '' ?>" href="cooperatives.php?status=<?= $st ?>">
                        <?= ucfirst($st) ?> <span class="count"><?= number_format($statusCounts[$st]) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Table -->
            <div class="ag-tablewrap">
                <table class="ag-table">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Registration #</th>
                            <th>Established</th>
                            <th>Status</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($cooperatives)): ?>
                            <tr>
                                <td colspan="6">
                                    <div class="ag-empty">
                                        <i class="bi bi-diagram-3"></i>
                                        No cooperatives found<?= $statusFilter !== '' ? ' with this status' : '' ?>.
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($cooperatives as $coop):
                                $st = in_array($coop['status'], $validStatuses, true) ? $coop['status'] : 'inactive';
                                $cid = (int) $coop['id'];
                                ?>
                                <tr id="coopRow<?= $cid ?>">
                                    <td><span class="ag-code"><?= htmlspecialchars($coop['cooperative_code']) ?></span></td>
                                    <td class="ag-name"><?= htmlspecialchars($coop['cooperative_name']) ?></td>
                                    <td class="ag-muted"><?= htmlspecialchars($coop['registration_number'] ?? '-') ?></td>
                                    <td class="ag-muted"><?= $coop['establishment_date'] ? date('M j, Y', strtotime($coop['establishment_date'])) : '-' ?></td>
                                    <td><span class="ag-pill <?= $st ?>"><?= htmlspecialchars(ucfirst($coop['status'])) ?></span></td>
                                    <td>
                                        <div class="ag-actions">
                                            <button class="ag-act view view-coop" data-id="<?= $cid ?>" title="View" aria-label="View cooperative">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                            <button class="ag-act edit edit-coop" data-id="<?= $cid ?>" title="Edit" aria-label="Edit cooperative">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Footer: count + pagination -->
            <div class="ag-footer">
                <span>Showing <?= number_format($showFrom) ?> to <?= number_format($showTo) ?> of <?= number_format($totalCoops) ?> cooperatives</span>

                <?php if ($totalPages > 1): ?>
                    <nav class="ag-pages" aria-label="Page navigation">
                        <a class="ag-page-link <?= $currentPage <= 1 ? 'disabled' : '' ?>" href="<?= $pageUrl($currentPage - 1) ?>" aria-label="Previous page">
                            <i class="bi bi-chevron-left"></i>
                        </a>
                        <?php $prev = 0; foreach ($pagesToShow as $p): ?>
                            <?php if ($p - $prev > 1): ?><span class="ag-gap">&hellip;</span><?php endif; ?>
                            <a class="ag-page-link <?= $p === $currentPage ? 'active' : '' ?>" href="<?= $pageUrl($p) ?>"
                                <?= $p === $currentPage ? 'aria-current="page"' : '' ?>><?= $p ?></a>
                            <?php $prev = $p; ?>
                        <?php endforeach; ?>
                        <a class="ag-page-link <?= $currentPage >= $totalPages ? 'disabled' : '' ?>" href="<?= $pageUrl($currentPage + 1) ?>" aria-label="Next page">
                            <i class="bi bi-chevron-right"></i>
                        </a>
                    </nav>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<!-- VIEW MODAL -->
<div class="modal fade" id="viewCoopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cooperative details</h5>
                <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="viewCoopContent">
                <div class="text-center my-5"><div class="spinner-border"></div></div>
            </div>
        </div>
    </div>
</div>

<!-- EDIT MODAL -->
<div class="modal fade" id="editCoopModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit cooperative</h5>
                <button class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="editCoopContent">
                <div class="text-center my-5"><div class="spinner-border"></div></div>
            </div>
            <div class="modal-footer">
                <button class="ag-btn" data-bs-dismiss="modal">Cancel</button>
                <button class="ag-btn primary" id="saveCoopChanges">Save changes</button>
            </div>
        </div>
    </div>
</div>

<!-- Scripts (Bootstrap is already loaded by header.php) -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script>
const editModal = new bootstrap.Modal(document.getElementById('editCoopModal'));
const viewModal = new bootstrap.Modal(document.getElementById('viewCoopModal'));
const spinner = '<div class="text-center my-5"><div class="spinner-border"></div></div>';

// Toast
let toastTimer;
function showToast(type, title, text) {
    const t = document.getElementById('toast');
    t.classList.toggle('error', type === 'error');
    document.getElementById('toastIcon').className =
        type === 'error' ? 'bi bi-exclamation-circle-fill' : 'bi bi-check-circle-fill';
    document.getElementById('toastTitle').textContent = title;
    document.getElementById('toastText').textContent = text || '';
    t.style.display = 'flex';
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => t.style.display = 'none', type === 'error' ? 6000 : 3000);
}

// VIEW COOPERATIVE
$(document).on('click', '.view-coop', function () {
    const id = $(this).data('id');
    $('#viewCoopContent').html(spinner);
    viewModal.show();

    $.get('ajax/view_cooperative.php', { id }, function (data) {
        $('#viewCoopContent').html(data);
    }).fail(() => {
        $('#viewCoopContent').html('<div class="alert alert-danger">Could not load this cooperative. Try again.</div>');
    });
});

// EDIT COOPERATIVE
$(document).on('click', '.edit-coop', function () {
    const id = $(this).data('id');
    $('#editCoopContent').html(spinner);
    editModal.show();

    $.get('ajax/edit_cooperative.php', { id }, function (data) {
        $('#editCoopContent').html(data);
    }).fail(() => {
        $('#editCoopContent').html('<div class="alert alert-danger">Could not load the form. Try again.</div>');
    });
});

// SAVE EDIT
$('#saveCoopChanges').click(function () {
    const $btn = $(this);
    const $form = $('#editCoopContent').find('form#editCoopForm');
    if ($form.length === 0) {
        showToast('error', 'Form not loaded yet', 'Wait for the form to appear, then try again.');
        return;
    }

    $btn.prop('disabled', true).text('Saving...');

    $.post('ajax/update_cooperative.php', $form.serialize(), function (response) {
        if (response.success) {
            editModal.hide();
            showToast('success', 'Cooperative updated', 'Your changes were saved.');

            // Update the table row in place
            const row = $('#coopRow' + response.id);
            const status = String(response.status || '');
            row.find('td:nth-child(2)').text(response.cooperative_name);
            row.find('td:nth-child(3)').text(response.registration_number || '-');
            row.find('td:nth-child(5) span')
                .text(status.charAt(0).toUpperCase() + status.slice(1))
                .removeClass('active inactive suspended')
                .addClass(['active', 'suspended'].includes(status) ? status : 'inactive');
        } else {
            showToast('error', 'Could not save', response.message || 'Check the form and try again.');
        }
    }, 'json').fail(function (xhr) {
        showToast('error', 'Could not save', 'The server returned status ' + xhr.status + '.');
    }).always(function () {
        $btn.prop('disabled', false).text('Save changes');
    });
});
</script>