<?php
session_start();
include __DIR__ . '/../includes/header.php';
require __DIR__ . '/../config/database.php';

$stmt    = $pdo->query("SELECT * FROM psgc ORDER BY Province, MUNICIPALITY_city, BARANGAY");
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$provinces      = array_unique(array_column($records, 'Province'));
$municipalities = array_unique(array_map(fn($r) => $r['Province'] . '|' . $r['MUNICIPALITY_city'], $records));
sort($provinces);

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>

<!-- Styles -->
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
<link rel="stylesheet" href="https://cdn.datatables.net/responsive/2.5.0/css/responsive.bootstrap5.min.css">

<style>
    :root {
        --c-bg: #f4f6fb;
        --c-surface: #ffffff;
        --c-border: #e5e9f2;
        --c-text: #1e293b;
        --c-muted: #64748b;
        --c-primary: #4f46e5;
        --c-primary-soft: #eef2ff;
        --c-success-soft: #ecfdf5;
        --c-success: #059669;
        --c-warning-soft: #fffbeb;
        --c-warning: #d97706;
        --c-info-soft: #eff6ff;
        --c-info: #2563eb;
        --radius: 14px;
        --shadow: 0 1px 2px rgba(16,24,40,.04), 0 4px 16px rgba(16,24,40,.06);
    }
    body { background: var(--c-bg); font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif; color: var(--c-text); }

    .psgc-page { max-width: 1280px; margin: 0 auto; padding: 32px 20px 60px; }

    /* Page header */
    .page-head { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; justify-content: space-between; margin-bottom: 24px; }
    .page-head h1 { font-size: 1.6rem; font-weight: 700; margin: 0; letter-spacing: -.02em; }
    .page-head p { margin: 4px 0 0; color: var(--c-muted); font-size: .92rem; }
    .btn-brand {
        background: var(--c-primary); color: #fff; border: 0; border-radius: 10px;
        padding: 10px 18px; font-weight: 600; font-size: .92rem;
        box-shadow: 0 4px 12px rgba(79,70,229,.3); transition: all .15s ease;
    }
    .btn-brand:hover { background: #4338ca; color: #fff; transform: translateY(-1px); }

    /* Stat cards */
    .stat-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px; }
    .stat-card {
        background: var(--c-surface); border: 1px solid var(--c-border); border-radius: var(--radius);
        padding: 18px 20px; display: flex; align-items: center; gap: 16px; box-shadow: var(--shadow);
        transition: transform .15s ease;
    }
    .stat-card:hover { transform: translateY(-2px); }
    .stat-icon { width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center; font-size: 1.35rem; }
    .stat-icon.primary { background: var(--c-primary-soft); color: var(--c-primary); }
    .stat-icon.success { background: var(--c-success-soft); color: var(--c-success); }
    .stat-icon.warning { background: var(--c-warning-soft); color: var(--c-warning); }
    .stat-label { font-size: .78rem; text-transform: uppercase; letter-spacing: .06em; color: var(--c-muted); font-weight: 600; }
    .stat-value { font-size: 1.6rem; font-weight: 700; line-height: 1.2; }

    /* Main card */
    .panel { background: var(--c-surface); border: 1px solid var(--c-border); border-radius: var(--radius); box-shadow: var(--shadow); overflow: hidden; }
    .panel-toolbar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; padding: 18px 20px; border-bottom: 1px solid var(--c-border); }
    .search-box { position: relative; flex: 1 1 260px; max-width: 380px; }
    .search-box i { position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--c-muted); }
    .search-box input, .toolbar-select {
        border: 1px solid var(--c-border); border-radius: 10px; background: #f8fafc;
        padding: 9px 14px; font-size: .92rem; width: 100%; transition: all .15s ease;
    }
    .search-box input { padding-left: 38px; }
    .toolbar-select { width: auto; min-width: 200px; }
    .search-box input:focus, .toolbar-select:focus {
        outline: none; border-color: var(--c-primary); background: #fff; box-shadow: 0 0 0 4px rgba(79,70,229,.12);
    }
    .panel-body { padding: 8px 20px 20px; }

    /* DataTable overrides */
    #psgcTable { border-collapse: separate; border-spacing: 0; width: 100% !important; }
    #psgcTable thead th {
        background: #f8fafc; color: var(--c-muted); font-size: .75rem; text-transform: uppercase;
        letter-spacing: .06em; font-weight: 600; border-bottom: 1px solid var(--c-border) !important; padding: 14px 16px;
    }
    #psgcTable tbody td { padding: 14px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; font-size: .92rem; }
    #psgcTable tbody tr { transition: background .12s ease; }
    #psgcTable tbody tr:hover { background: #f8faff; }
    table.dataTable.table-striped > tbody > tr:nth-of-type(odd) > * { box-shadow: none; }
    .id-chip { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; color: var(--c-muted); background: #f1f5f9; padding: 3px 8px; border-radius: 6px; }
    .badge-soft { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 999px; font-size: .8rem; font-weight: 600; background: var(--c-primary-soft); color: var(--c-primary); }
    .cell-main { font-weight: 600; }

    .action-btn {
        width: 34px; height: 34px; border-radius: 9px; border: 0; display: inline-grid; place-items: center;
        font-size: .95rem; transition: all .15s ease; cursor: pointer;
    }
    .action-btn.view { background: var(--c-info-soft); color: var(--c-info); }
    .action-btn.edit { background: var(--c-warning-soft); color: var(--c-warning); }
    .action-btn.view:hover { background: var(--c-info); color: #fff; }
    .action-btn.edit:hover { background: var(--c-warning); color: #fff; }

    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input { border-radius: 8px; border: 1px solid var(--c-border); padding: 5px 10px; }
    .dataTables_filter { display: none; } /* we use the custom search box */
    .dataTables_wrapper .dataTables_info { color: var(--c-muted); font-size: .85rem; padding-top: 18px; }
    .page-item .page-link { border: 0; border-radius: 8px !important; margin: 0 2px; color: var(--c-text); font-size: .88rem; }
    .page-item.active .page-link { background: var(--c-primary); color: #fff; }
    .page-item .page-link:hover { background: var(--c-primary-soft); }
    .page-item.active .page-link:hover { background: var(--c-primary); }

    /* Modals */
    .modal-content { border: 0; border-radius: 18px; box-shadow: 0 24px 60px rgba(15,23,42,.25); overflow: hidden; }
    .modal-header { border-bottom: 1px solid var(--c-border); padding: 20px 24px; }
    .modal-title { font-weight: 700; font-size: 1.1rem; display: flex; align-items: center; gap: 10px; }
    .modal-title .mi { width: 36px; height: 36px; border-radius: 10px; background: var(--c-primary-soft); color: var(--c-primary); display: grid; place-items: center; }
    .modal-body { padding: 24px; }
    .modal-footer { border-top: 1px solid var(--c-border); padding: 16px 24px; background: #fafbfd; }
    .form-label { font-size: .82rem; font-weight: 600; color: #334155; margin-bottom: 6px; }
    .form-control { border-radius: 10px; border: 1px solid var(--c-border); padding: 10px 14px; }
    .form-control:focus { border-color: var(--c-primary); box-shadow: 0 0 0 4px rgba(79,70,229,.12); }
    .btn-ghost { background: #fff; border: 1px solid var(--c-border); border-radius: 10px; font-weight: 600; color: var(--c-text); padding: 9px 16px; }
    .btn-ghost:hover { background: #f1f5f9; }

    .detail-row { display: flex; align-items: center; gap: 14px; padding: 14px 0; border-bottom: 1px dashed var(--c-border); }
    .detail-row:last-child { border-bottom: 0; }
    .detail-icon { width: 40px; height: 40px; border-radius: 10px; display: grid; place-items: center; background: var(--c-primary-soft); color: var(--c-primary); font-size: 1.1rem; }
    .detail-label { font-size: .75rem; text-transform: uppercase; letter-spacing: .06em; color: var(--c-muted); font-weight: 600; }
    .detail-value { font-weight: 600; font-size: 1rem; }

    .skeleton { height: 54px; border-radius: 10px; margin-bottom: 10px; background: linear-gradient(90deg,#f1f5f9 25%,#e8edf4 37%,#f1f5f9 63%); background-size: 400% 100%; animation: shimmer 1.2s infinite; }
    @keyframes shimmer { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }
</style>

<div class="psgc-page">

    <!-- Header -->
    <div class="page-head">
        <div>
            <h1>PSGC Records</h1>
            <p>Manage provinces, municipalities / cities and barangays in one place.</p>
        </div>
        <button class="btn btn-brand" onclick="openAddModal()">
            <i class="bi bi-plus-lg me-1"></i> Add New Record
        </button>
    </div>

    <!-- Stats -->
    <div class="stat-grid">
        <div class="stat-card">
            <div class="stat-icon primary"><i class="bi bi-geo-alt-fill"></i></div>
            <div>
                <div class="stat-label">Total Records</div>
                <div class="stat-value"><?= number_format(count($records)) ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success"><i class="bi bi-map-fill"></i></div>
            <div>
                <div class="stat-label">Provinces</div>
                <div class="stat-value"><?= number_format(count($provinces)) ?></div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning"><i class="bi bi-buildings-fill"></i></div>
            <div>
                <div class="stat-label">Municipalities / Cities</div>
                <div class="stat-value"><?= number_format(count($municipalities)) ?></div>
            </div>
        </div>
    </div>

    <!-- Table panel -->
    <div class="panel">
        <div class="panel-toolbar">
            <div class="search-box">
                <i class="bi bi-search"></i>
                <input type="text" id="customSearch" placeholder="Search province, municipality or barangay…">
            </div>
            <select id="provinceFilter" class="toolbar-select">
                <option value="">All provinces</option>
                <?php foreach ($provinces as $p): ?>
                    <option value="<?= e($p) ?>"><?= e($p) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="panel-body">
            <table id="psgcTable" class="table nowrap">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Province</th>
                        <th>Municipality / City</th>
                        <th>Barangay</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $row): ?>
                        <tr>
                            <td><span class="id-chip">#<?= (int)$row['id'] ?></span></td>
                            <td><span class="badge-soft"><i class="bi bi-geo-alt"></i><?= e($row['Province']) ?></span></td>
                            <td class="cell-main"><?= e($row['MUNICIPALITY_city']) ?></td>
                            <td><?= e($row['BARANGAY']) ?></td>
                            <td class="text-end">
                                <button class="action-btn view" title="View" onclick="viewRecord(<?= (int)$row['id'] ?>)"><i class="bi bi-eye"></i></button>
                                <button class="action-btn edit" title="Edit" onclick="editRecord(<?= (int)$row['id'] ?>)"><i class="bi bi-pencil-square"></i></button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="psgcModal" class="modal fade" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><span class="mi"><i class="bi bi-geo-alt"></i></span><span id="modalTitle">Add New PSGC Record</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="psgcForm" novalidate>
                <input type="hidden" name="id" id="recordId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="province" class="form-label">Province</label>
                        <input type="text" class="form-control" id="province" name="Province" placeholder="e.g. Maguindanao del Sur" required>
                    </div>
                    <div class="mb-3">
                        <label for="municipality" class="form-label">Municipality / City</label>
                        <input type="text" class="form-control" id="municipality" name="MUNICIPALITY_city" placeholder="Enter municipality or city" required>
                    </div>
                    <div class="mb-1">
                        <label for="barangay" class="form-label">Barangay</label>
                        <input type="text" class="form-control" id="barangay" name="BARANGAY" placeholder="Enter barangay" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand" id="saveBtn">
                        <span class="spinner-border spinner-border-sm me-1 d-none" id="saveSpinner"></span>
                        Save Record
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="modal fade" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><span class="mi"><i class="bi bi-info-circle"></i></span>PSGC Record Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewContent"></div>
            <div class="modal-footer">
                <button class="btn btn-ghost" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- jQuery first -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- DataTables JS & Responsive -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>
<!-- SweetAlert -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    const Toast = Swal.mixin({
        toast: true, position: 'top-end', showConfirmButton: false, timer: 2200, timerProgressBar: true
    });

    const esc = s => $('<div>').text(s ?? '').html();
    const psgcModal = () => bootstrap.Modal.getOrCreateInstance(document.getElementById('psgcModal'));
    const viewModal = () => bootstrap.Modal.getOrCreateInstance(document.getElementById('viewModal'));

    function openAddModal() {
        $('#modalTitle').text('Add New PSGC Record');
        $('#psgcForm')[0].reset();
        $('#recordId').val('');
        psgcModal().show();
    }

    function editRecord(id) {
        $.getJSON('get_psgc.php?id=' + id, function (data) {
            $('#modalTitle').text('Edit PSGC Record');
            $('#recordId').val(data.id);
            $('#province').val(data.Province);
            $('#municipality').val(data.MUNICIPALITY_city);
            $('#barangay').val(data.BARANGAY);
            psgcModal().show();
        }).fail(() => Swal.fire('Error', 'Failed to fetch record', 'error'));
    }

    function viewRecord(id) {
        $('#viewContent').html('<div class="skeleton"></div><div class="skeleton"></div><div class="skeleton"></div>');
        viewModal().show();
        $.getJSON('get_psgc.php?id=' + id, function (data) {
            const row = (icon, label, val) => `
                <div class="detail-row">
                    <div class="detail-icon"><i class="bi ${icon}"></i></div>
                    <div>
                        <div class="detail-label">${label}</div>
                        <div class="detail-value">${esc(val)}</div>
                    </div>
                </div>`;
            $('#viewContent').html(
                row('bi-map', 'Province', data.Province) +
                row('bi-buildings', 'Municipality / City', data.MUNICIPALITY_city) +
                row('bi-pin-map', 'Barangay', data.BARANGAY)
            );
        }).fail(function () {
            viewModal().hide();
            Swal.fire('Error', 'Failed to fetch record', 'error');
        });
    }

    $(document).ready(function () {
        const table = $('#psgcTable').DataTable({
            order: [[1, 'asc']],
            pageLength: 10,
            lengthMenu: [[10, 25, 50, -1], [10, 25, 50, 'All']],
            responsive: true,
            columnDefs: [{ orderable: false, targets: 4 }],
            language: {
                lengthMenu: "Show _MENU_ records",
                info: "Showing _START_ to _END_ of _TOTAL_ records",
                infoEmpty: "No records available",
                zeroRecords: "No matching records found",
                paginate: { first: "«", last: "»", next: "›", previous: "‹" }
            }
        });

        // Custom search + province filter
        $('#customSearch').on('input', function () { table.search(this.value).draw(); });
        $('#provinceFilter').on('change', function () {
            const v = this.value ? '^' + $.fn.dataTable.util.escapeRegex(this.value) + '$' : '';
            table.column(1).search(v, true, false).draw();
        });

        // Save record
        $('#psgcForm').on('submit', function (e) {
            e.preventDefault();
            const form = this;
            if (!form.checkValidity()) { form.classList.add('was-validated'); return; }

            $('#saveBtn').prop('disabled', true);
            $('#saveSpinner').removeClass('d-none');

            $.post('psgc_save.php', $(form).serialize(), function (resp) {
                if (resp.success) {
                    psgcModal().hide();
                    Toast.fire({ icon: 'success', title: resp.message || 'Record saved' })
                         .then(() => location.reload());
                    setTimeout(() => location.reload(), 1200);
                } else {
                    Swal.fire('Error', resp.message, 'error');
                }
            }, 'json')
            .fail(() => Swal.fire('Error', 'Server error', 'error'))
            .always(() => {
                $('#saveBtn').prop('disabled', false);
                $('#saveSpinner').addClass('d-none');
            });
        });
    });
</script>