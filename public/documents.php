<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Load cooperatives for filter
$cooperatives = $pdo->query("SELECT id, cooperative_name FROM cooperatives ORDER BY cooperative_name")->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<div class="col-md-9 col-lg-10 px-3">

    <div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h2">
        <?= in_array(strtolower($_SESSION['role']), ['admin', 'FCA_Admin'])
            ? 'All Documents'
            : 'My Documents' ?>
    </h1>

    <div class="d-flex gap-2">
        <?php if (in_array(strtolower($_SESSION['role']), ['admin', 'FCA_Admin'])): ?>
            <a href="export_documents_excel.php" class="btn btn-success">
                <i class="bi bi-file-earmark-excel"></i> Export Excel
            </a>
        <?php endif; ?>

            <a href="submit_document.php" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Submit New
            </a>
        </div>
    </div>

    <!-- FILTER CARD -->
    <div class="card mb-3 shadow-sm">
        <div class="card-body">
            <form id="filterForm" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All Statuses</option>
                        <option value="pending">Pending</option>
                        <option value="approved">Approved</option>
                            <option value="pending">Rejected</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Cooperative</label>
                    <select name="cooperative" class="form-select">
                        <option value="">All Cooperatives</option>
                        <?php foreach ($cooperatives as $coop): ?>
                            <option value="<?= $coop['id'] ?>"><?= htmlspecialchars($coop['cooperative_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary w-100">
                        <i class="bi bi-funnel"></i> Filter
                    </button>

                    <button type="button" id="resetBtn" class="btn btn-outline-secondary w-100">
                        <i class="bi bi-arrow-counterclockwise"></i> Reset
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- DOCUMENTS TABLE -->
    <div id="documentsContainer" class="position-relative">
        <div id="spinner" class="d-flex justify-content-center align-items-center" style="height:250px;">
            <div class="spinner-border text-primary" role="status"></div>
        </div>
    </div>

</div>

<!-- REVIEW MODAL -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow-sm">
            <form id="reviewForm">
                <div class="modal-header">
                    <h5 class="modal-title">Review Document</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="document_id" id="documentId">

                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select class="form-select" name="status" required>
                            <option value="">Select status</option>
                            <option value="approved">Approve</option>
                            <option value="rejected">Dissprove</option>
                            <option value="rejected">Cancel</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <textarea class="form-control" name="review_notes" rows="3" placeholder="Optional notes..."></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary">Submit Review</button>
                </div>
            </form>
        </div>
    </div>
</div>


<!-- JS -->
<!-- SweetAlert2 CDN -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const documentsContainer = document.getElementById('documentsContainer');
    const filterForm = document.getElementById('filterForm');
    const resetBtn = document.getElementById('resetBtn');
    const spinner = document.getElementById('spinner');

    function loadDocuments(page = 1) {
        spinner.style.display = 'flex';
        documentsContainer.style.opacity = '0.6';

        const formData = new FormData(filterForm);
        formData.append('page', page);

        fetch('ajax/documents_ajax.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.text())
        .then(html => {
            documentsContainer.innerHTML = html;
        })
        .catch(err => {
            documentsContainer.innerHTML = '<div class="text-center py-4 text-danger">Error loading documents</div>';
            console.error(err);
        })
        .finally(() => {
            spinner.style.display = 'none';
            documentsContainer.style.opacity = '1';
        });
    }

    // Initial load
    loadDocuments();

    // Filter submit
    filterForm.addEventListener('submit', e => {
        e.preventDefault();
        loadDocuments();
    });

    // Reset filters
    resetBtn.addEventListener('click', () => {
        filterForm.reset();
        loadDocuments();
    });

    // Pagination
    documentsContainer.addEventListener('click', e => {
        if (e.target.matches('.pagination a')) {
            e.preventDefault();
            const page = e.target.dataset.page;
            loadDocuments(page);
        }
    });

    // Review modal
    document.getElementById('reviewModal').addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget;
        document.getElementById('documentId').value = button.getAttribute('data-doc-id');
    });

    // ⭐ REVIEW FORM SUBMIT WITH SWEETALERT2 ⭐
    const reviewForm = document.getElementById('reviewForm');

    reviewForm.addEventListener('submit', function(e) {
        e.preventDefault();

        Swal.fire({
            title: "Are you sure?",
            text: "You want to update this record.",
            icon: "question",
            showCancelButton: true,
            confirmButtonText: "Yes, update it!",
            cancelButtonText: "Cancel",
            confirmButtonColor: "#3085d6",
            cancelButtonColor: "#d33"
        }).then((result) => {

            if (result.isConfirmed) {

                const formData = new FormData(reviewForm);

                fetch('process_review.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {

                    if (data.success) {

                        // Hide modal
                        const modalEl = document.getElementById('reviewModal');
                        const modal = bootstrap.Modal.getInstance(modalEl);
                        modal.hide();

                        Swal.fire({
                            title: "Updated!",
                            text: data.message,
                            icon: "success",
                            confirmButtonColor: "#3085d6"
                        });

                        loadDocuments();

                    } else {
                        Swal.fire({
                            title: "Failed!",
                            text: data.message,
                            icon: "error",
                            confirmButtonColor: "#d33"
                        });
                    }

                })
                .catch(() => {
                    Swal.fire({
                        title: "Error!",
                        text: "Could not process request.",
                        icon: "error",
                        confirmButtonColor: "#d33"
                    });
                });

            }

        });

    });

});
</script>
