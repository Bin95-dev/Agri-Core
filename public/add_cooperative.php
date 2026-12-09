<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

$pageTitle = "Add New Cooperative";
include __DIR__ . '/../includes/header.php';

/* ===========================
   LOAD PROVINCES (ALWAYS)
=========================== */
$provinces = $pdo->query("
    SELECT DISTINCT Province
    FROM psgc
    ORDER BY Province
")->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

/* ===========================
   HANDLE FORM SUBMISSION
=========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Basic info
    $name   = trim($_POST['name']);
    $code   = trim($_POST['code']);
    $regNo  = trim($_POST['registration_number']);
    $date   = $_POST['establishment_date'] ?: null;
    $status = $_POST['status'];

    // Address
    $prov = $_POST['prov'];
    $mun  = $_POST['mun'];
    $brgy = $_POST['brgy'];

    // Other fields
    $type     = trim($_POST['type']);
    $first    = trim($_POST['first_endorsment']);
    $second   = trim($_POST['second_endorsment']);
    $members  = (int) $_POST['no_member'];

    /* ===========================
       VALIDATION
    =========================== */
    if ($name === '') {
        $errors[] = "Cooperative name is required.";
    }

    if (!preg_match('/^[A-Z0-9]{3,20}$/', $code)) {
        $errors[] = "Cooperative code must be 3–20 uppercase letters or numbers.";
    }

    if (!$prov || !$mun || !$brgy) {
        $errors[] = "Please complete the address (Province, Municipality, Barangay).";
    }

    if ($type === '') {
        $errors[] = "Cooperative type is required.";
    }

    if ($members <= 0) {
        $errors[] = "Number of members must be greater than zero.";
    }

    /* ===========================
       SAVE TO DATABASE
    =========================== */
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO cooperatives (
                    cooperative_name,
                    cooperative_code,
                    registration_number,
                    establishment_date,
                    status,
                    prov,
                    mun,
                    brgy,
                    type,
                    first_endorsment,
                    second_endorsment,
                    no_member
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $name,
                $code,
                $regNo,
                $date,
                $status,
                $prov,
                $mun,
                $brgy,
                $type,
                $first,
                $second,
                $members
            ]);

            $_SESSION['success_message'] = "Cooperative added successfully!";
            header("Location: add_cooperative.php");
            exit;

        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $errors[] = "Cooperative code already exists.";
            } else {
                $errors[] = "Database error occurred.";
                error_log($e->getMessage());
            }
        }
    }
}
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0">Add New Cooperative</h4>
                </div>

                <div class="card-body">
                    <form method="POST">

                        <!-- Cooperative Name -->
                        <div class="mb-3">
                            <label class="form-label">Cooperative Name *</label>
                            <input type="text" name="name" class="form-control"
                                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
                        </div>

                        <!-- Province -->
                        <div class="mb-3">
                            <label class="form-label">Province *</label>
                            <select name="prov" id="prov" class="form-select" required>
                                <option value="">Select Province</option>
                                <?php foreach ($provinces as $p): ?>
                                    <option value="<?= htmlspecialchars($p['Province']) ?>">
                                        <?= htmlspecialchars($p['Province']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Municipality -->
                        <div class="mb-3">
                            <label class="form-label">Municipality / City *</label>
                            <select name="mun" id="mun" class="form-select" disabled required>
                                <option value="">Select Municipality</option>
                            </select>
                        </div>

                        <!-- Barangay -->
                        <div class="mb-3">
                            <label class="form-label">Barangay *</label>
                            <select name="brgy" id="brgy" class="form-select" disabled required>
                                <option value="">Select Barangay</option>
                            </select>
                        </div>

                        <!-- Code -->
                        <div class="mb-3">
                            <label class="form-label">Cooperative Code *</label>
                            <input type="text" name="code" class="form-control"
                                   pattern="[A-Z0-9]{3,20}"
                                   title="3–20 uppercase letters or numbers"
                                   value="<?= htmlspecialchars($_POST['code'] ?? '') ?>" required>
                        </div>

                        <!-- Registration -->
                        <div class="mb-3">
                            <label class="form-label">Registration Number</label>
                            <input type="text" name="registration_number" class="form-control">
                        </div>

                        <!-- Establishment Date -->
                        <div class="mb-3">
                            <label class="form-label">Establishment Date</label>
                            <input type="date" name="establishment_date" class="form-control">
                        </div>

                        <!-- Type -->
                        <div class="mb-3">
                            <label class="form-label">Cooperative Type *</label>
                            <input type="text" name="type" class="form-control" required>
                        </div>

                        <!-- Endorsements -->
                        <div class="mb-3">
                            <label class="form-label">First Endorsement *</label>
                            <input type="text" name="first_endorsment" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Second Endorsement *</label>
                            <input type="text" name="second_endorsment" class="form-control" required>
                        </div>

                        <!-- Members -->
                        <div class="mb-3">
                            <label class="form-label">Number of Members *</label>
                            <input type="number" name="no_member" class="form-control" min="1" required>
                        </div>

                        <!-- Status -->
                        <div class="mb-3">
                            <label class="form-label">Status *</label>
                            <select name="status" class="form-select" required>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="suspended">Suspended</option>
                            </select>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="cooperatives.php" class="btn btn-secondary">Cancel</a>
                            <button class="btn btn-success">
                                <i class="bi bi-save"></i> Save
                            </button>
                        </div>

                    </form>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- SUCCESS TOAST -->
<?php if (!empty($_SESSION['success_message'])): ?>
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
    <div class="toast show bg-success text-white">
        <div class="toast-body">
            <?= htmlspecialchars($_SESSION['success_message']) ?>
        </div>
    </div>
</div>
<?php unset($_SESSION['success_message']); endif; ?>

<script>
document.getElementById('prov').addEventListener('change', function () {
    fetch('ajax/get_municipalities.php?prov=' + encodeURIComponent(this.value))
        .then(res => res.json())
        .then(data => {
            const mun = document.getElementById('mun');
            const brgy = document.getElementById('brgy');
            mun.innerHTML = '<option value="">Select Municipality</option>';
            brgy.innerHTML = '<option value="">Select Barangay</option>';
            mun.disabled = false;
            brgy.disabled = true;

            data.forEach(row => {
                mun.innerHTML += `<option value="${row.MUNICIPALITY_city}">${row.MUNICIPALITY_city}</option>`;
            });
        });
});

document.getElementById('mun').addEventListener('change', function () {
    fetch(`ajax/get_barangays.php?prov=${encodeURIComponent(prov.value)}&mun=${encodeURIComponent(this.value)}`)
        .then(res => res.json())
        .then(data => {
            const brgy = document.getElementById('brgy');
            brgy.innerHTML = '<option value="">Select Barangay</option>';
            brgy.disabled = false;

            data.forEach(row => {
                brgy.innerHTML += `<option value="${row.BARANGAY}">${row.BARANGAY}</option>`;
            });
        });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
