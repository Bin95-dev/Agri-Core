<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/admin_auth.php';

// Pagination
$currentPage = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 10;
$offset = ($currentPage - 1) * $perPage;

// Status filter
$statusFilter = $_GET['status'] ?? '';

// Base query
$query = "SELECT * FROM cooperatives";
$countQuery = "SELECT COUNT(*) as total FROM cooperatives";
$params = [];

// Apply filters
if ($statusFilter && in_array($statusFilter, ['active', 'inactive', 'suspended'])) {
    $query .= " WHERE status = ?";
    $countQuery .= " WHERE status = ?";
    $params[] = $statusFilter;
}

// Get total count
$stmt = $pdo->prepare($countQuery);
$stmt->execute($params);
$totalCoops = $stmt->fetch()['total'];
$totalPages = ceil($totalCoops / $perPage);

// Get cooperatives with pagination
$query .= " ORDER BY cooperative_name LIMIT ".(int)$offset.", ".(int)$perPage;

$stmt = $pdo->prepare($query);
$stmt->execute($params); // Now $params only contains the status filter if used
$cooperatives = $stmt->fetchAll();
$pageTitle = "Manage Cooperatives";
include __DIR__ . '/../includes/header.php';
?>

<div class="container-fluid mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Manage Cooperatives</h1>
        <a href="add_cooperative.php" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Add Cooperative
        </a>
    </div>

    <!-- Filter Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="suspended" <?= $statusFilter === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                    <a href="cooperatives.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Cooperatives Table -->
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Name</th>
                            <th>Registration #</th>
                            <th>Established</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($cooperatives)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4">No cooperatives found</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($cooperatives as $coop): ?>
                                <tr>
                                    <td><?= htmlspecialchars($coop['cooperative_code']) ?></td>
                                    <td><?= htmlspecialchars($coop['cooperative_name']) ?></td>
                                    <td><?= htmlspecialchars($coop['registration_number'] ?? '-') ?></td>
                                    <td><?= $coop['establishment_date'] ? date('M j, Y', strtotime($coop['establishment_date'])) : '-' ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $coop['status'] === 'active' ? 'success' : 
                                            ($coop['status'] === 'suspended' ? 'warning' : 'secondary') ?>">
                                            <?= ucfirst($coop['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <button class="btn btn-sm btn-outline-primary edit-coop" 
                                                    data-id="<?= $coop['id'] ?>" 
                                                    title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <button class="btn btn-sm btn-outline-info view-coop" 
                                                    data-id="<?= $coop['id'] ?>" 
                                                    title="View">
                                                <i class="bi bi-eye"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav aria-label="Page navigation">
                    <ul class="pagination justify-content-center mt-4">
                        <li class="page-item <?= $currentPage === 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $currentPage - 1 ?>&status=<?= $statusFilter ?>">
                                Previous
                            </a>
                        </li>
                        
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <li class="page-item <?= $i === $currentPage ? 'active' : '' ?>">
                                <a class="page-link" href="?page=<?= $i ?>&status=<?= $statusFilter ?>">
                                    <?= $i ?>
                                </a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?= $currentPage === $totalPages ? 'disabled' : '' ?>">
                            <a class="page-link" href="?page=<?= $currentPage + 1 ?>&status=<?= $statusFilter ?>">
                                Next
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- View Cooperative Modal -->
<div class="modal fade" id="viewCoopModal" tabindex="-1" aria-labelledby="viewCoopModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewCoopModalLabel">Cooperative Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="viewCoopContent">
                <!-- Content will be loaded via AJAX -->
                <div class="text-center my-5">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Cooperative Modal -->
<div class="modal fade" id="editCoopModal" tabindex="-1" aria-labelledby="editCoopModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="editCoopModalLabel">Edit Cooperative</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="editCoopContent">
                <!-- Content will be loaded via AJAX -->
                <div class="text-center my-5">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveCoopChanges">Save Changes</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // View Cooperative Modal
    $('.view-coop').click(function() {
        var coopId = $(this).data('id');
        $('#viewCoopContent').html('<div class="text-center my-5"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>');
        
        $.get('ajax/view_cooperative.php?id=' + coopId, function(data) {
            $('#viewCoopContent').html(data);
            $('#viewCoopModal').modal('show');
        }).fail(function() {
            $('#viewCoopContent').html('<div class="alert alert-danger">Failed to load cooperative details.</div>');
        });
    });

    // Edit Cooperative Modal
    $('.edit-coop').click(function() {
        var coopId = $(this).data('id');
        $('#editCoopContent').html('<div class="text-center my-5"><div class="spinner-border" role="status"><span class="visually-hidden">Loading...</span></div></div>');
        
        $.get('ajax/edit_cooperative.php?id=' + coopId, function(data) {
            $('#editCoopContent').html(data);
            $('#editCoopModal').modal('show');
        }).fail(function() {
            $('#editCoopContent').html('<div class="alert alert-danger">Failed to load edit form.</div>');
        });
    });

    // Save changes in Edit Modal
    $('#saveCoopChanges').click(function() {
        var formData = $('#editCoopForm').serialize();
        
        $.post('ajax/update_cooperative.php', formData, function(response) {
            if(response.success) {
                $('#editCoopModal').modal('hide');
                // Show success message
                alert('Cooperative updated successfully');
                location.reload(); // Refresh to see changes
            } else {
                alert('Error: ' + response.message);
            }
        }, 'json').fail(function() {
            alert('Failed to save changes. Please try again.');
        });
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>