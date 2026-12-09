<?php
session_start();
require __DIR__ . '/../config/database.php'; // PDO connection

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) die("Invalid ID");

$stmt = $pdo->prepare("SELECT * FROM distributions WHERE id = ?");
$stmt->execute([$id]);
$dist = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$dist) die("Record not found");

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h2 class="mb-4">Edit Distribution</h2>

    <form id="updateForm">
        <input type="hidden" name="id" value="<?= $id ?>">

        <div class="mb-3">
            <label>Farmer ID</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($dist['farmer_id']) ?>" readonly>
        </div>

        <div class="mb-3">
            <label>RSBSA No</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($dist['rsbsa_no']) ?>" readonly>
        </div>

        <div class="mb-3">
            <label>Quantity</label>
            <input type="number" name="quantity" class="form-control" value="<?= htmlspecialchars($dist['quantity']) ?>" required>
        </div>

        <div class="mb-3">
            <label>Seed Type</label>
            <input type="text" name="seed_type" class="form-control" value="<?= htmlspecialchars($dist['seed_type']) ?>" required>
        </div>

        <div class="mb-3">
            <label>Distribution Date</label>
            <input type="date" name="distribution_date" class="form-control" value="<?= htmlspecialchars($dist['distribution_date']) ?>" required>
        </div>

        <div class="mb-3">
            <label>Remarks</label>
            <textarea name="remarks" class="form-control"><?= htmlspecialchars($dist['remarks']) ?></textarea>
        </div>

        <button type="button" id="updateBtn" class="btn btn-success">Update Distribution</button>
        <a href="distributions_list.php" class="btn btn-secondary">Back</a>
    </form>
</div>

<!-- SWEETALERT2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.getElementById('updateBtn').addEventListener('click', function() {

    Swal.fire({
        icon: 'question',
        title: 'Are you sure?',
        text: 'You want to update this record.',
        showCancelButton: true,
        confirmButtonText: 'Yes, update it!',
        cancelButtonText: 'Cancel',
        confirmButtonColor: '#0d6efd',
        cancelButtonColor: '#dc3545'
    }).then((result) => {

        if (result.isConfirmed) {

            const formData = new FormData(document.getElementById('updateForm'));

            fetch('update_distribution_action.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {

                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Updated!',
                        text: data.message,
                        timer: 2000,
                        showConfirmButton: false
                    }).then(() => {
                        window.location.href = "distributions_list.php";
                    });

                } else {
                    Swal.fire('Error', data.message, 'error');
                }
            })
            .catch(() => {
                Swal.fire('Error', 'Could not update record.', 'error');
            });
        }

    });

});
</script>
