<?php
session_start();
require __DIR__ . '/../config/database.php'; // PDO connection
require __DIR__ . '/../includes/auth.php';
include __DIR__ . '/../includes/header.php';

function e($v) { return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8'); }
function initials(string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    $out = '';
    foreach (array_slice(array_filter($parts), 0, 2) as $p) $out .= mb_substr($p, 0, 1);
    return mb_strtoupper($out) ?: '?';
}

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

$rows  = [];
$error = null;
try {
    $stmt = $pdo->query("
        SELECT d.*, f.first_name, f.last_name
        FROM distributions d
        LEFT JOIN rsbsa_list f ON d.farmer_id = f.id
        ORDER BY d.id DESC
    ");
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $ex) {
    error_log('distribution records error: ' . $ex->getMessage());
    $error = 'Unable to load distribution records. Please try again later.';
}

// --- Summary stats ---
$totalRecords = count($rows);
$totalBags    = array_sum(array_map(fn($r) => (float)$r['quantity'], $rows));
$uniqueFarmers = count(array_unique(array_column($rows, 'farmer_id')));
$thisMonth    = date('Y-m');
$monthCount   = count(array_filter($rows, fn($r) => substr((string)$r['distribution_date'], 0, 7) === $thisMonth));
$commodities  = array_values(array_unique(array_filter(array_map(fn($r) => trim((string)$r['Commodity']), $rows))));
sort($commodities);

function fmtDate($d, $withTime = false) {
    $t = strtotime((string)$d);
    return $t ? date($withTime ? 'M j, Y g:i A' : 'M j, Y', $t) : '—';
}
?>

<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.bootstrap5.min.css">

<style>
    :root {
        --dr-bg: #f4f6fb; --dr-surface: #fff; --dr-border: #e5e9f2; --dr-text: #1e293b; --dr-muted: #64748b;
        --dr-primary: #4f46e5; --dr-primary-soft: #eef2ff;
        --dr-ok: #059669; --dr-ok-soft: #ecfdf5;
        --dr-warn: #d97706; --dr-warn-soft: #fffbeb;
        --dr-danger: #dc2626; --dr-danger-soft: #fef2f2;
        --dr-info: #2563eb; --dr-info-soft: #eff6ff;
        --dr-radius: 14px; --dr-shadow: 0 1px 2px rgba(16,24,40,.04), 0 4px 16px rgba(16,24,40,.06);
    }
    body { background: var(--dr-bg); font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif; color: var(--dr-text); }

    .dr-page { max-width: 1400px; margin: 0 auto; padding: 32px 20px 60px; }
    .dr-page *, .dr-modal-scope * { box-sizing: border-box; }
    .dr-head { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between; margin-bottom: 24px; }
    .dr-head h1 { font-size: 1.6rem; font-weight: 700; margin: 0; letter-spacing: -.02em; }
    .dr-head p { margin: 4px 0 0; color: var(--dr-muted); font-size: .92rem; }

    .dr-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; border: 0; cursor: pointer; border-radius: 10px; padding: 10px 18px; font: 600 .9rem 'Inter', sans-serif; transition: all .15s ease; text-decoration: none; }
    .dr-btn-ok { background: var(--dr-ok); color: #fff; box-shadow: 0 4px 12px rgba(5,150,105,.28); }
    .dr-btn-ok:hover { background: #047857; color: #fff; transform: translateY(-1px); }
    .dr-btn-ghost { background: #fff; color: var(--dr-text); border: 1px solid var(--dr-border); }
    .dr-btn-ghost:hover { background: #f1f5f9; color: var(--dr-text); }
    .dr-btn-primary { background: var(--dr-primary); color: #fff; }
    .dr-btn-primary:hover { background: #4338ca; color: #fff; }
    #exportSlot .dt-buttons { display: flex; gap: 8px; }

    /* Stats */
    .dr-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .dr-stat { background: var(--dr-surface); border: 1px solid var(--dr-border); border-radius: var(--dr-radius); padding: 18px 20px; display: flex; gap: 16px; align-items: center; box-shadow: var(--dr-shadow); transition: transform .15s ease; }
    .dr-stat:hover { transform: translateY(-2px); }
    .dr-stat-icon { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 1.3rem; }
    .dr-stat-icon.primary { background: var(--dr-primary-soft); color: var(--dr-primary); }
    .dr-stat-icon.ok { background: var(--dr-ok-soft); color: var(--dr-ok); }
    .dr-stat-icon.warn { background: var(--dr-warn-soft); color: var(--dr-warn); }
    .dr-stat-icon.info { background: var(--dr-info-soft); color: var(--dr-info); }
    .dr-stat-label { font-size: .78rem; text-transform: uppercase; letter-spacing: .06em; color: var(--dr-muted); font-weight: 600; }
    .dr-stat-value { font-size: 1.6rem; font-weight: 700; line-height: 1.2; }

    /* Panel */
    .dr-panel { background: var(--dr-surface); border: 1px solid var(--dr-border); border-radius: var(--dr-radius); box-shadow: var(--dr-shadow); overflow: hidden; }
    .dr-toolbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; padding: 18px 20px; border-bottom: 1px solid var(--dr-border); }
    .dr-search { position: relative; flex: 1 1 240px; max-width: 340px; }
    .dr-search i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--dr-muted); font-size: .85rem; }
    .dr-field { width: 100%; border: 1px solid var(--dr-border); border-radius: 10px; background: #f8fafc; padding: 10px 14px; font: 400 .9rem 'Inter', sans-serif; color: var(--dr-text); transition: all .15s ease; }
    .dr-search .dr-field { padding-left: 38px; }
    .dr-field:focus { outline: none; border-color: var(--dr-primary); background: #fff; box-shadow: 0 0 0 4px rgba(79,70,229,.12); }
    .dr-group { display: flex; flex-direction: column; gap: 4px; }
    .dr-group label { font-size: .72rem; font-weight: 600; color: var(--dr-muted); text-transform: uppercase; letter-spacing: .05em; }
    .dr-group .dr-field { min-width: 150px; width: auto; }
    .dr-panel-body { padding: 4px 20px 20px; }

    /* Table */
    #distributionTable { width: 100% !important; border-collapse: separate; border-spacing: 0; }
    #distributionTable thead th { background: #f8fafc; color: var(--dr-muted); font-size: .74rem; text-transform: uppercase; letter-spacing: .06em; font-weight: 600; padding: 14px 16px; border-bottom: 1px solid var(--dr-border) !important; white-space: nowrap; }
    #distributionTable tbody td { padding: 13px 16px; border-bottom: 1px solid #f1f5f9; font-size: .9rem; vertical-align: middle; }
    #distributionTable tbody tr:hover { background: #f8faff; }
    table.dataTable.table-striped > tbody > tr:nth-of-type(odd) > * { box-shadow: none; }
    .dr-person { display: flex; align-items: center; gap: 10px; font-weight: 600; white-space: nowrap; }
    .dr-avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--dr-primary); color: #fff; display: grid; place-items: center; font-size: .75rem; font-weight: 700; flex-shrink: 0; }
    .dr-avatar::before { content: attr(data-i); }
    .dr-chip { font-family: ui-monospace, Menlo, monospace; font-size: .78rem; background: #f1f5f9; color: var(--dr-muted); padding: 3px 8px; border-radius: 6px; white-space: nowrap; }
    .dr-qty { font-weight: 700; }
    .dr-qty::after { content: ' bags'; font-weight: 500; color: var(--dr-muted); }
    .dr-tag { display: inline-flex; padding: 3px 10px; border-radius: 999px; font-size: .78rem; font-weight: 600; white-space: nowrap; }
    .dr-tag.seed { background: var(--dr-primary-soft); color: var(--dr-primary); }
    .dr-tag.crop { background: var(--dr-ok-soft); color: var(--dr-ok); }
    .dr-muted { color: var(--dr-muted); font-size: .85rem; white-space: nowrap; }
    .dr-remarks { max-width: 220px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; color: var(--dr-muted); }

    .dr-actions { display: flex; gap: 6px; justify-content: flex-end; white-space: nowrap; }
    .dr-icon { width: 34px; height: 34px; border: 0; border-radius: 9px; display: inline-grid; place-items: center; cursor: pointer; font-size: .95rem; transition: all .15s ease; text-decoration: none; }
    .dr-icon.view { background: var(--dr-info-soft); color: var(--dr-info); }
    .dr-icon.edit { background: var(--dr-warn-soft); color: var(--dr-warn); }
    .dr-icon.del  { background: var(--dr-danger-soft); color: var(--dr-danger); }
    .dr-icon.view:hover { background: var(--dr-info); color: #fff; }
    .dr-icon.edit:hover { background: var(--dr-warn); color: #fff; }
    .dr-icon.del:hover  { background: var(--dr-danger); color: #fff; }

    /* DataTables chrome */
    .dataTables_wrapper .dataTables_length select { border-radius: 8px; border: 1px solid var(--dr-border); padding: 4px 28px 4px 10px; }
    .dr-foot, .dataTables_wrapper > .row:last-child { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .dataTables_wrapper .dataTables_info { color: var(--dr-muted); font-size: .85rem; padding-top: 18px; }
    .dataTables_wrapper .dataTables_length { padding-top: 14px; color: var(--dr-muted); font-size: .85rem; }
    .page-item .page-link { border: 0; border-radius: 8px !important; margin: 0 2px; color: var(--dr-text); font-size: .88rem; }
    .page-item.active .page-link { background: var(--dr-primary); color: #fff; }
    .page-item .page-link:hover { background: var(--dr-primary-soft); }
    .page-item.active .page-link:hover { background: var(--dr-primary); }
    table.dataTable > tbody > tr.child ul.dtr-details { width: 100%; }
    table.dataTable.dtr-inline.collapsed > tbody > tr > td.dtr-control::before { background-color: var(--dr-primary); border: 0; box-shadow: none; }

    .dr-alert { margin-bottom: 20px; padding: 14px 18px; border-radius: 12px; font-weight: 500; background: var(--dr-danger-soft); color: var(--dr-danger); display: flex; gap: 10px; align-items: center; }

    /* View modal */
    #viewModal .modal-content { border: 0; border-radius: 18px; box-shadow: 0 24px 60px rgba(15,23,42,.25); overflow: hidden; }
    .dr-modal-hero { display: flex; align-items: center; gap: 16px; padding: 22px 24px; background: linear-gradient(135deg, #4338ca 0%, #6366f1 100%); color: #fff; position: relative; }
    .dr-modal-hero .dr-avatar { width: 56px; height: 56px; font-size: 1.1rem; background: rgba(255,255,255,.2); border-radius: 14px; }
    .dr-modal-hero h5 { margin: 0 0 4px; font-weight: 700; font-size: 1.1rem; }
    .dr-modal-hero small { opacity: .85; }
    .dr-modal-hero .btn-close { position: absolute; top: 16px; right: 16px; filter: invert(1) grayscale(1) brightness(2); }
    .dr-modal-stats { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding: 20px 24px 4px; }
    .dr-mini { border-radius: 12px; padding: 12px 14px; background: #f8fafc; border: 1px solid var(--dr-border); }
    .dr-mini .l { font-size: .7rem; text-transform: uppercase; letter-spacing: .06em; color: var(--dr-muted); font-weight: 600; }
    .dr-mini .v { font-weight: 700; font-size: 1.05rem; }
    .dr-detail-list { padding: 8px 24px 20px; }
    .dr-detail { display: flex; justify-content: space-between; gap: 16px; padding: 11px 0; border-bottom: 1px dashed var(--dr-border); font-size: .9rem; }
    .dr-detail:last-child { border-bottom: 0; }
    .dr-detail .l { color: var(--dr-muted); font-weight: 500; }
    .dr-detail .v { font-weight: 600; text-align: right; word-break: break-word; }
    #viewModal .modal-footer { border-top: 1px solid var(--dr-border); background: #fafbfd; padding: 14px 24px; }
</style>

<div class="dr-page">

    <div class="dr-head">
        <div>
            <h1>Distribution Records</h1>
            <p>Review every seed distribution, filter by date or commodity, and export to Excel.</p>
        </div>
        <div id="exportSlot"></div>
    </div>

    <?php if ($error): ?>
        <div class="dr-alert"><i class="bi bi-exclamation-triangle-fill"></i> <?= e($error) ?></div>
    <?php endif; ?>

    <div class="dr-stats">
        <div class="dr-stat">
            <div class="dr-stat-icon primary"><i class="bi bi-clipboard2-data-fill"></i></div>
            <div><div class="dr-stat-label">Total Records</div><div class="dr-stat-value"><?= number_format($totalRecords) ?></div></div>
        </div>
        <div class="dr-stat">
            <div class="dr-stat-icon ok"><i class="bi bi-box-seam-fill"></i></div>
            <div><div class="dr-stat-label">Bags Distributed</div><div class="dr-stat-value"><?= number_format($totalBags) ?></div></div>
        </div>
        <div class="dr-stat">
            <div class="dr-stat-icon info"><i class="bi bi-people-fill"></i></div>
            <div><div class="dr-stat-label">Farmers Served</div><div class="dr-stat-value"><?= number_format($uniqueFarmers) ?></div></div>
        </div>
        <div class="dr-stat">
            <div class="dr-stat-icon warn"><i class="bi bi-calendar-check-fill"></i></div>
            <div><div class="dr-stat-label">This Month</div><div class="dr-stat-value"><?= number_format($monthCount) ?></div></div>
        </div>
    </div>

    <div class="dr-panel">
        <div class="dr-toolbar">
            <div class="dr-search">
                <i class="bi bi-search"></i>
                <input type="text" id="drSearch" class="dr-field" placeholder="Search farmer, RSBSA no, seed…">
            </div>
            <div class="dr-group">
                <label for="drCommodity">Commodity</label>
                <select id="drCommodity" class="dr-field">
                    <option value="">All commodities</option>
                    <?php foreach ($commodities as $c): ?>
                        <option value="<?= e($c) ?>"><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="dr-group">
                <label for="drFrom">From</label>
                <input type="date" id="drFrom" class="dr-field">
            </div>
            <div class="dr-group">
                <label for="drTo">To</label>
                <input type="date" id="drTo" class="dr-field">
            </div>
            <button type="button" class="dr-btn dr-btn-ghost" id="drReset"><i class="bi bi-x-circle"></i> Reset</button>
        </div>

        <div class="dr-panel-body">
            <table id="distributionTable" class="table nowrap">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Farmer ID</th>
                        <th>Farmer Name</th>
                        <th>RSBSA No</th>
                        <th>Quantity</th>
                        <th>Seed Type</th>
                        <th>Commodity</th>
                        <th>Distribution Date</th>
                        <th>Remarks</th>
                        <th>Created At</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php $i = 1; foreach ($rows as $row):
                    $name = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
                    $displayName = $name !== '' ? $name : 'Unknown farmer';
                ?>
                    <tr>
                        <td><?= $i++ ?></td>
                        <td><span class="dr-chip"><?= e($row['farmer_id']) ?></span></td>
                        <td><div class="dr-person"><span class="dr-avatar" data-i="<?= e(initials($name)) ?>"></span><?= e($displayName) ?></div></td>
                        <td><span class="dr-chip"><?= e($row['rsbsa_no']) ?></span></td>
                        <td data-order="<?= e($row['quantity']) ?>"><span class="dr-qty"><?= e($row['quantity']) ?></span></td>
                        <td><span class="dr-tag seed"><?= e($row['seed_type']) ?></span></td>
                        <td><span class="dr-tag crop"><?= e($row['Commodity']) ?></span></td>
                        <td data-order="<?= e($row['distribution_date']) ?>" data-iso="<?= e(substr((string)$row['distribution_date'], 0, 10)) ?>"><?= e(fmtDate($row['distribution_date'])) ?></td>
                        <td><div class="dr-remarks" title="<?= e($row['remarks']) ?>"><?= e($row['remarks']) ?: '—' ?></div></td>
                        <td data-order="<?= e($row['created_at']) ?>"><span class="dr-muted"><?= e(fmtDate($row['created_at'], true)) ?></span></td>
                        <td>
                            <div class="dr-actions">
                                <button type="button" class="dr-icon view viewBtn" title="View"
                                    data-farmer_id="<?= e($row['farmer_id']) ?>"
                                    data-farmer_name="<?= e($displayName) ?>"
                                    data-initials="<?= e(initials($name)) ?>"
                                    data-rsbsa_no="<?= e($row['rsbsa_no']) ?>"
                                    data-quantity="<?= e($row['quantity']) ?>"
                                    data-seed_type="<?= e($row['seed_type']) ?>"
                                    data-commodity="<?= e($row['Commodity']) ?>"
                                    data-distribution_date="<?= e(fmtDate($row['distribution_date'])) ?>"
                                    data-remarks="<?= e($row['remarks']) ?>"
                                    data-created_at="<?= e(fmtDate($row['created_at'], true)) ?>">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <a href="edit_distribution.php?id=<?= (int)$row['id'] ?>" class="dr-icon edit" title="Edit"><i class="bi bi-pencil-square"></i></a>
                                <?php if ($isAdmin): ?>
                                    <button type="button" class="dr-icon del delBtn" title="Delete"
                                        data-href="delete_distribution.php?id=<?= (int)$row['id'] ?>"
                                        data-name="<?= e($displayName) ?>"><i class="bi bi-trash3"></i></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- View Modal -->
<div class="modal fade dr-modal-scope" id="viewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="dr-modal-hero">
                <span class="dr-avatar" id="modal_avatar"></span>
                <div>
                    <h5 id="modal_farmer_name"></h5>
                    <small>Farmer ID <span id="modal_farmer_id"></span> · RSBSA <span id="modal_rsbsa_no"></span></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="dr-modal-stats">
                <div class="dr-mini"><div class="l">Quantity</div><div class="v"><span id="modal_quantity"></span> bags</div></div>
                <div class="dr-mini"><div class="l">Date</div><div class="v" id="modal_distribution_date"></div></div>
            </div>
            <div class="dr-detail-list">
                <div class="dr-detail"><span class="l">Seed Type</span><span class="v" id="modal_seed_type"></span></div>
                <div class="dr-detail"><span class="l">Commodity</span><span class="v" id="modal_commodity"></span></div>
                <div class="dr-detail"><span class="l">Remarks</span><span class="v" id="modal_remarks"></span></div>
                <div class="dr-detail"><span class="l">Created At</span><span class="v" id="modal_created_at"></span></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="dr-btn dr-btn-ghost" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function () {

    const table = $('#distributionTable').DataTable({
        dom: 'rt<"dr-foot"lip>',
        responsive: true,
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
        order: [[0, 'asc']],                       // row # 1 = newest record
        columnDefs: [
            { orderable: false, targets: 10 },
            { responsivePriority: 1, targets: 2 },
            { responsivePriority: 2, targets: 10 },
            { responsivePriority: 3, targets: 4 },
            { responsivePriority: 4, targets: 7 }
        ],
        language: {
            lengthMenu: 'Show _MENU_ records',
            info: 'Showing _START_ to _END_ of _TOTAL_ records',
            infoEmpty: 'No records available',
            infoFiltered: '(filtered from _MAX_)',
            zeroRecords: 'No matching records found',
            paginate: { first: '«', last: '»', next: '›', previous: '‹' }
        },
        buttons: {
            dom: { button: { className: 'dr-btn' } },
            buttons: [{
                extend: 'excelHtml5',
                text: '<i class="bi bi-file-earmark-excel"></i> Export Excel',
                className: 'dr-btn-ok',
                title: 'Distribution Records',
                filename: 'Distribution_Records_' + new Date().toISOString().slice(0, 10),
                exportOptions: { columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9] }   // everything except Actions
            }]
        }
    });

    table.buttons().container().appendTo('#exportSlot');

    /* ---------- Filters ---------- */
    $('#drSearch').on('input', function () { table.search(this.value).draw(); });

    $('#drCommodity').on('change', function () {
        const v = this.value ? '^' + $.fn.dataTable.util.escapeRegex(this.value) + '$' : '';
        table.column(6).search(v, true, false).draw();
    });

    // Date range (uses the ISO date stored on each Distribution Date cell)
    $.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
        if (settings.nTable.id !== 'distributionTable') return true;
        const from = $('#drFrom').val(), to = $('#drTo').val();
        if (!from && !to) return true;
        const cell = table.cell(dataIndex, 7).node();
        const iso = cell ? cell.getAttribute('data-iso') : '';
        if (!iso) return false;
        if (from && iso < from) return false;
        if (to && iso > to) return false;
        return true;
    });
    $('#drFrom, #drTo').on('change', () => table.draw());

    $('#drReset').on('click', function () {
        $('#drSearch').val('');
        $('#drCommodity').val('');
        $('#drFrom, #drTo').val('');
        table.search('').column(6).search('').draw();
    });

    /* ---------- View (delegated, so rows on other pages / responsive rows work) ---------- */
    $('#distributionTable').on('click', '.viewBtn', function () {
        const d = $(this).data();
        $('#modal_avatar').attr('data-i', d.initials);
        $('#modal_farmer_id').text(d.farmer_id);
        $('#modal_farmer_name').text(d.farmer_name);
        $('#modal_rsbsa_no').text(d.rsbsa_no);
        $('#modal_quantity').text(d.quantity);
        $('#modal_seed_type').text(d.seed_type);
        $('#modal_commodity').text(d.commodity);
        $('#modal_distribution_date').text(d.distribution_date);
        $('#modal_remarks').text(d.remarks || '—');
        $('#modal_created_at').text(d.created_at);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('viewModal')).show();
    });

    /* ---------- Delete ---------- */
    $('#distributionTable').on('click', '.delBtn', function () {
        const href = $(this).data('href'), name = $(this).data('name');
        Swal.fire({
            title: 'Delete this record?',
            text: `The distribution for ${name} will be permanently removed.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Yes, delete it'
        }).then(r => { if (r.isConfirmed) window.location.href = href; });
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>