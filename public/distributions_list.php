<?php
session_start();
require __DIR__ . '/../config/database.php'; // PDO connection
require __DIR__ . '/../includes/auth.php';
include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h2 class="mb-2">Distribution Records</h2>
    <table id="distributionTable" class="table table-striped table-bordered" style="width:100%">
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
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php
            // Fetch distributions with farmer names
            $stmt = $pdo->query("
                SELECT d.*, f.first_name, f.last_name
                FROM distributions d
                LEFT JOIN rsbsa_list f ON d.farmer_id = f.id
                ORDER BY d.id DESC
            ");
            $i = 1;
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)):
                ?>
                <tr>
                    <td><?= $i++ ?></td>
                    <td><?= htmlspecialchars($row['farmer_id']) ?></td>
                    <td><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                    <td><?= htmlspecialchars($row['rsbsa_no']) ?></td>
                    <td><?= htmlspecialchars($row['quantity']) ?></td>
                    <td><?= htmlspecialchars($row['seed_type']) ?></td>
                    <td><?= htmlspecialchars($row['Commodity']) ?></td>
                    <td><?= htmlspecialchars($row['distribution_date']) ?></td>
                    <td><?= htmlspecialchars($row['remarks']) ?></td>
                    <td><?= htmlspecialchars($row['created_at']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-info mb-1 viewBtn"
                            data-farmer_id="<?= htmlspecialchars($row['farmer_id']) ?>"
                            data-farmer_name="<?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?>"
                            data-rsbsa_no="<?= htmlspecialchars($row['rsbsa_no']) ?>"
                            data-quantity="<?= htmlspecialchars($row['quantity']) ?>"
                            data-seed_type="<?= htmlspecialchars($row['seed_type']) ?>"
                            data-commodity="<?= htmlspecialchars($row['Commodity']) ?>"
                            data-distribution_date="<?= htmlspecialchars($row['distribution_date']) ?>"
                            data-remarks="<?= htmlspecialchars($row['remarks']) ?>"
                            data-created_at="<?= htmlspecialchars($row['created_at']) ?>">
                            <i class="bi bi-eye"></i> View
                        </button>

                        <a href="edit_distribution.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning mb-1">
                            <i class="bi bi-pencil"></i> Edit
                        </a>

                        <?php if ($_SESSION['role'] === 'admin'): ?>
                            <a href="delete_distribution.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger mb-1"
                                onclick="return confirm('Are you sure you want to delete this record?');">
                                <i class="bi bi-trash"></i> Delete
                            </a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
</div>

<!-- View Modal -->
<div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">Distribution Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <table class="table table-borderless">
                    <tr>
                        <th>Farmer ID:</th>
                        <td id="modal_farmer_id"></td>
                    </tr>
                    <tr>
                        <th>Farmer Name:</th>
                        <td id="modal_farmer_name"></td>
                    </tr>
                    <tr>
                        <th>RSBSA No:</th>
                        <td id="modal_rsbsa_no"></td>
                    </tr>
                    <tr>
                        <th>Quantity:</th>
                        <td id="modal_quantity"></td>
                    </tr>
                    <tr>
                        <th>Seed Type:</th>
                        <td id="modal_seed_type"></td>
                    </tr>
                    <tr>
                        <th>Commodity:</th>
                        <td id="modal_commodity"></td>
                    </tr>
                    <tr>
                        <th>Date:</th>
                        <td id="modal_distribution_date"></td>
                    </tr>
                    <tr>
                        <th>Remarks:</th>
                        <td id="modal_remarks"></td>
                    </tr>
                    <tr>
                        <th>Created At:</th>
                        <td id="modal_created_at"></td>
                    </tr>
                </table>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- JS -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.bootstrap5.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
<script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>

<script>
    $(document).ready(function () {

        $('#distributionTable').DataTable({
            dom: 'Bfrtip',
            buttons: [
                { extend: 'excelHtml5', text: 'Export Excel', className: 'btn btn-success' }
            ],
            pageLength: 10,
            order: [[0, 'desc']]
        });

        $('.viewBtn').click(function () {
            $('#modal_farmer_id').text($(this).data('farmer_id'));
            $('#modal_farmer_name').text($(this).data('farmer_name'));
            $('#modal_rsbsa_no').text($(this).data('rsbsa_no'));
            $('#modal_quantity').text($(this).data('quantity'));
            $('#modal_seed_type').text($(this).data('seed_type'));
            $('#modal_commodity').text($(this).data('commodity'));
            $('#modal_distribution_date').text($(this).data('distribution_date'));
            $('#modal_remarks').text($(this).data('remarks'));
            $('#modal_created_at').text($(this).data('created_at'));

            new bootstrap.Modal(document.getElementById('viewModal')).show();
        });

    });
</script>