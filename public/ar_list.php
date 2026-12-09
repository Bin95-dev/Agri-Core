<?php
session_start();
require __DIR__ . '/../config/database.php'; // $pdo
require __DIR__ . '/../includes/auth.php';

// Set timezone
date_default_timezone_set('Asia/Manila');

// Handle Delete Operation (AJAX)
if (isset($_POST['delete_id'])) {
    header('Content-Type: application/json');
    $delete_id = $_POST['delete_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM acknowledgement WHERE id_ac = :id");
        $stmt->execute([':id' => $delete_id]);
        echo json_encode(['success' => true]);
    } catch (Exception $e) {
        error_log("Acknowledgement delete error: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Could not delete this record.']);
    }
    exit();
}

// Fetch all acknowledgements
$sql = "SELECT 
    user, Program, Purpose, Fund_Source, Location, Indicator, Item, Quantity,
    Name, Contact, Date, Designation, 
    name_of_office_Organization, Address, Picture,
    id_ac as group_id,
    encoded
FROM acknowledgement 
ORDER BY encoded DESC";

$stmt = $pdo->query($sql);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Summary figures
$totalRecords = count($results);
$thisMonth = 0;
$programs = [];
$currentMonth = date('Y-m');
foreach ($results as $r) {
    if (!empty($r['encoded']) && date('Y-m', strtotime($r['encoded'])) === $currentMonth) {
        $thisMonth++;
    }
    if (!empty($r['Program'])) {
        $programs[$r['Program']] = true;
    }
}
$totalPrograms = count($programs);

require __DIR__ . '/../includes/header.php';
?>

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
        --ag-radius: 12px;
    }

    body {
        background: var(--ag-bg);
    }

    .ag-page {
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
        color: var(--ag-text);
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

    .ag-btn:focus-visible,
    .ag-act:focus-visible {
        outline: 3px solid rgba(31, 111, 84, .35);
        outline-offset: 2px;
    }

    /* KPIs */
    .ag-kpis {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 16px;
        margin-bottom: 20px;
    }

    @media (max-width: 720px) {
        .ag-kpis {
            grid-template-columns: 1fr;
        }

        .ag-page {
            padding: 20px 14px 40px;
        }
    }

    .ag-kpi {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 16px 18px;
        background: var(--ag-surface);
        border: 1px solid var(--ag-border);
        border-radius: var(--ag-radius);
        box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
    }

    .ag-kpi-icon {
        width: 42px;
        height: 42px;
        border-radius: 12px;
        display: grid;
        place-items: center;
        font-size: 1.2rem;
        flex-shrink: 0;
    }

    .ag-kpi-value {
        font-size: 1.5rem;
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

    .tone-blue {
        background: var(--ag-blue-soft);
        color: var(--ag-blue);
    }

    .tone-amber {
        background: var(--ag-amber-soft);
        color: var(--ag-amber);
    }

    /* Panel */
    .ag-panel {
        background: var(--ag-surface);
        border: 1px solid var(--ag-border);
        border-radius: var(--ag-radius);
        box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
        overflow: hidden;
    }

    .ag-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 14px 20px;
        border-bottom: 1px solid var(--ag-border);
    }

    .ag-toolbar-right {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
    }

    .ag-tablewrap {
        overflow-x: auto;
    }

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

    /* DataTables overrides */
    #acknowledgementTable {
        width: 100% !important;
        margin: 0 !important;
        border-collapse: collapse;
        font-size: .9rem;
    }

    #acknowledgementTable thead th {
        font-size: .78rem;
        font-weight: 600;
        color: var(--ag-muted);
        background: #f9fafb;
        padding: 11px 16px;
        border-bottom: 1px solid var(--ag-border);
        white-space: nowrap;
    }

    #acknowledgementTable tbody td {
        padding: 12px 16px;
        border-bottom: 1px solid var(--ag-border);
        vertical-align: middle;
        background: transparent;
        box-shadow: none;
    }

    #acknowledgementTable.table-striped>tbody>tr:nth-of-type(odd)>* {
        --bs-table-accent-bg: transparent;
        box-shadow: none;
    }

    #acknowledgementTable tbody tr:hover td {
        background: #f9fafb;
    }

    #acknowledgementTable tbody tr:last-child td {
        border-bottom: 0;
    }

    .dataTables_wrapper .dataTables_length label,
    .dataTables_wrapper .dataTables_filter label {
        display: flex;
        align-items: center;
        gap: 8px;
        margin: 0;
        font-size: .85rem;
        color: var(--ag-muted);
    }

    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
        border: 1px solid #d3dbe4;
        border-radius: 8px;
        padding: 6px 10px;
        font-size: .88rem;
        font-family: inherit;
        color: var(--ag-text);
        background-color: #fff;
        margin: 0;
    }

    .dataTables_wrapper .dataTables_filter input {
        min-width: 220px;
    }

    .dataTables_wrapper .dataTables_filter input:focus,
    .dataTables_wrapper .dataTables_length select:focus {
        border-color: var(--ag-primary);
        box-shadow: 0 0 0 3px rgba(31, 111, 84, .15);
        outline: 0;
    }

    .dataTables_wrapper .dataTables_info {
        padding: 0;
        font-size: .85rem;
        color: var(--ag-muted);
    }

    .dataTables_wrapper .dataTables_paginate {
        padding: 0;
    }

    .dataTables_wrapper .pagination {
        margin: 0;
        gap: 4px;
    }

    .dataTables_wrapper .page-link {
        border: 1px solid #d3dbe4;
        border-radius: 8px !important;
        color: var(--ag-text);
        font-size: .85rem;
        padding: 5px 11px;
    }

    .dataTables_wrapper .page-item.active .page-link {
        background: var(--ag-primary);
        border-color: var(--ag-primary);
        color: #fff;
    }

    .dataTables_wrapper .page-item.disabled .page-link {
        color: #a3adba;
        background: #f9fafb;
    }

    div.dt-buttons {
        display: flex;
        gap: 8px;
        margin: 0;
    }

    div.dt-buttons .btn {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fff;
        color: var(--ag-text);
        border: 1px solid #d3dbe4;
        border-radius: 8px;
        font-size: .85rem;
        font-weight: 600;
        padding: 7px 12px;
    }

    div.dt-buttons .btn:hover {
        background: #f4f6f8;
        color: var(--ag-text);
    }

    /* Cells */
    .ag-item {
        font-weight: 500;
    }

    .ag-num {
        text-align: right;
        font-variant-numeric: tabular-nums;
        font-weight: 600;
    }

    .ag-tag {
        display: inline-block;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: .76rem;
        font-weight: 600;
        background: var(--ag-primary-soft);
        color: var(--ag-primary);
        white-space: nowrap;
    }

    .ag-muted {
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
        text-decoration: none;
        cursor: pointer;
        transition: background .15s, color .15s;
    }

    .ag-act:hover {
        background: #f0f3f6;
        color: var(--ag-text);
    }

    .ag-act.view:hover {
        background: var(--ag-blue-soft);
        color: var(--ag-blue);
    }

    .ag-act.print:hover {
        background: var(--ag-primary-soft);
        color: var(--ag-primary);
    }

    .ag-act.edit:hover {
        background: var(--ag-amber-soft);
        color: var(--ag-amber);
    }

    .ag-act.delete:hover {
        background: var(--ag-red-soft);
        color: var(--ag-red);
    }

    @media (prefers-reduced-motion: reduce) {
        * {
            transition: none !important;
        }
    }
</style>

<body>

    <div class="ag-page">
        <div class="ag-container">

            <!-- Header -->
            <div class="ag-top">
                <div>
                    <h1>Acknowledgement records</h1>
                    <p>Search, review, print, and manage every item released to recipients.</p>
                </div>
                <div class="ag-top-actions">
                    <a href="home.php" class="ag-btn">
                        <i class="bi bi-arrow-left"></i> Dashboard
                    </a>
                    <a href="add_acknowledgement.php" class="ag-btn primary">
                        <i class="bi bi-plus-lg"></i> New acknowledgement
                    </a>
                </div>
            </div>

            <!-- Summary -->
            <div class="ag-kpis">
                <div class="ag-kpi">
                    <div class="ag-kpi-icon tone-green"><i class="bi bi-clipboard-data"></i></div>
                    <div>
                        <div class="ag-kpi-value"><?= number_format($totalRecords) ?></div>
                        <div class="ag-kpi-label">Total records</div>
                    </div>
                </div>
                <div class="ag-kpi">
                    <div class="ag-kpi-icon tone-blue"><i class="bi bi-calendar-check"></i></div>
                    <div>
                        <div class="ag-kpi-value"><?= number_format($thisMonth) ?></div>
                        <div class="ag-kpi-label">Encoded this month</div>
                    </div>
                </div>
                <div class="ag-kpi">
                    <div class="ag-kpi-icon tone-amber"><i class="bi bi-diagram-3"></i></div>
                    <div>
                        <div class="ag-kpi-value"><?= number_format($totalPrograms) ?></div>
                        <div class="ag-kpi-label">Programs covered</div>
                    </div>
                </div>
            </div>

            <!-- Table -->
            <section class="ag-panel">
                <div id="agToolbar" class="ag-toolbar"></div>
                <div class="ag-tablewrap">
                    <table id="acknowledgementTable" class="table">
                        <thead>
                            <tr>
                                <th>Date encoded</th>
                                <th>Item</th>
                                <th class="text-end">Quantity</th>
                                <th>Indicator</th>
                                <th>Program</th>
                                <th>Receiver</th>
                                <th>Location</th>
                                <th>Created by</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $row):
                                $gid = rawurlencode((string) $row['group_id']);
                                ?>
                                <tr>
                                    <td data-sort="<?= (int) strtotime($row['encoded']); ?>">
                                        <?= date('M j, Y', strtotime($row['encoded'])); ?>
                                    </td>
                                    <td class="ag-item"><?= htmlspecialchars($row['Item']); ?></td>
                                    <td class="ag-num"><?= htmlspecialchars($row['Quantity']); ?></td>
                                    <td><?= htmlspecialchars($row['Indicator']); ?></td>
                                    <td>
                                        <?php if (!empty($row['Program'])): ?>
                                            <span class="ag-tag"><?= htmlspecialchars($row['Program']); ?></span>
                                        <?php else: ?>
                                            <span class="ag-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['Name']); ?></td>
                                    <td class="ag-muted"><?= htmlspecialchars($row['Location']); ?></td>
                                    <td class="ag-muted"><?= htmlspecialchars($row['user']); ?></td>
                                    <td>
                                        <div class="ag-actions">
                                            <a href="view_acknowledgement.php?id_ac=<?= $gid; ?>" class="ag-act view"
                                                title="View" aria-label="View record">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="print_acknowledgement.php?id_ac=<?= $gid; ?>" class="ag-act print"
                                                title="Print" aria-label="Print record">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                            <a href="edit_ar.php?id_ac=<?= $gid; ?>" class="ag-act edit"
                                                title="Edit" aria-label="Edit record">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <button type="button" class="ag-act delete delete-btn"
                                                data-id="<?= htmlspecialchars((string) $row['group_id'], ENT_QUOTES); ?>"
                                                title="Delete" aria-label="Delete record">
                                                <i class="bi bi-trash3"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div id="agFooter" class="ag-footer"></div>
            </section>

        </div>
    </div>

    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/dataTables.buttons.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.bootstrap5.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.html5.min.js"></script>
    <script src="https://cdn.datatables.net/buttons/2.2.3/js/buttons.print.min.js"></script>
    <script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        $(document).ready(function () {
            // Export columns: everything except the Actions column
            const exportCols = { columns: [0, 1, 2, 3, 4, 5, 6, 7] };

            const table = $('#acknowledgementTable').DataTable({
                order: [[0, 'desc']],
                pageLength: 10,
                lengthMenu: [[10, 25, 50, -1], [10, 25, 50, "All"]],
                responsive: true,
                autoWidth: false,
                // length + search + export buttons in the toolbar; info + paging in the footer
                dom: "<'d-none'B>rt<'d-none'lfip>",
                columnDefs: [{ orderable: false, targets: -1 }],
                language: {
                    search: '',
                    searchPlaceholder: 'Search records',
                    lengthMenu: 'Show _MENU_',
                    info: 'Showing _START_ to _END_ of _TOTAL_ records',
                    infoEmpty: 'No records',
                    infoFiltered: '(filtered from _MAX_)',
                    emptyTable: 'No acknowledgement records yet. Use New acknowledgement to add one.',
                    zeroRecords: 'No records match your search.'
                },
                buttons: [
                    { extend: 'excelHtml5', text: '<i class="bi bi-file-earmark-excel"></i> Excel', className: 'btn', exportOptions: exportCols },
                    { extend: 'pdfHtml5', text: '<i class="bi bi-file-earmark-pdf"></i> PDF', className: 'btn', orientation: 'landscape', pageSize: 'A4', exportOptions: exportCols },
                    { extend: 'print', text: '<i class="bi bi-printer"></i> Print', className: 'btn', exportOptions: exportCols }
                ],
                initComplete: function () {
                    const wrap = $(this.api().table().container());
                    // Move generated controls into the styled toolbar and footer
                    const right = $('<div class="ag-toolbar-right"></div>')
                        .append(wrap.find('.dataTables_filter'))
                        .append(wrap.find('.dt-buttons'));
                    $('#agToolbar').append(wrap.find('.dataTables_length')).append(right);
                    $('#agFooter').append(wrap.find('.dataTables_info')).append(wrap.find('.dataTables_paginate'));
                    wrap.find('.d-none:empty').remove();
                }
            });

            // Delete button click
            $(document).on('click', '.delete-btn', function () {
                const id = $(this).data('id');
                Swal.fire({
                    title: 'Delete this record?',
                    text: 'This permanently removes the acknowledgement and cannot be undone.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#c8372d',
                    cancelButtonColor: '#6b7788',
                    confirmButtonText: 'Delete record',
                    cancelButtonText: 'Keep it'
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: 'ar_list.php',
                            type: 'POST',
                            data: { delete_id: id },
                            dataType: 'json',
                            success: function (response) {
                                if (response.success) {
                                    table.row($(`.delete-btn[data-id="${id}"]`).closest('tr')).remove().draw();
                                    Swal.fire({ title: 'Deleted', text: 'The acknowledgement has been removed.', icon: 'success', confirmButtonColor: '#1f6f54' });
                                } else {
                                    Swal.fire({ title: 'Could not delete', text: response.error || 'Delete failed.', icon: 'error', confirmButtonColor: '#1f6f54' });
                                }
                            },
                            error: function () {
                                Swal.fire({ title: 'Could not delete', text: 'The server did not respond correctly. Try again.', icon: 'error', confirmButtonColor: '#1f6f54' });
                            }
                        });
                    }
                });
            });
        });
    </script>
</body>