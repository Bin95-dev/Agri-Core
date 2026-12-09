<?php
session_start();
require __DIR__ . '/../config/database.php'; // must define $
require __DIR__ . '/../includes/auth.php';

// CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Show success modal if distribution saved
$showSuccessModal = false;
if (isset($_SESSION['distribution_success'])) {
    $showSuccessModal = true;
    $successMessage = $_SESSION['distribution_success'];
    unset($_SESSION['distribution_success']);
}

// Inputs
$q = htmlspecialchars(trim($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8');
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT) ?: 1;
$farmer_id = filter_input(INPUT_GET, 'farmer_id', FILTER_VALIDATE_INT) ?: 0;
$limit = 10;
$offset = ($page - 1) * $limit;

$results = [];
$farmer = null;

try {
    // --- Farmer Search ---
$params = [];
$sql = "SELECT id, rsbsa_no, first_name, middle_name, last_name, farmer_address_prv, farmer_address_mun, cropname, crop_area
        FROM rsbsa_list 
        WHERE agency = 'MAFAR'";


    if ($q) {
        $sql .= " AND (rsbsa_no LIKE :q OR first_name LIKE :q OR last_name LIKE :q)";
        $params[':q'] = "%$q%";
    }

    $sql .= " ORDER BY last_name, first_name LIMIT :offset, :limit";
    $stmt = $pdo->prepare($sql);

    if ($q) $stmt->bindValue(':q', $params[':q'], PDO::PARAM_STR);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Total for pagination
    $countSql = "SELECT COUNT(*) FROM rsbsa_list WHERE agency = 'MAFAR'";
    if ($q) $countSql .= " AND (rsbsa_no LIKE :q OR first_name LIKE :q OR last_name LIKE :q)";
    $countStmt = $pdo->prepare($countSql);
    if ($q) $countStmt->bindValue(':q', $params[':q'], PDO::PARAM_STR);
    $countStmt->execute();
    $total = $countStmt->fetchColumn();
    $totalPages = ceil($total / $limit);

    // --- Load selected farmer for distribution ---
    if ($farmer_id) {
        $stmt = $pdo->prepare("SELECT * FROM rsbsa_list WHERE id = ?");
        $stmt->execute([$farmer_id]);
        $farmer = $stmt->fetch(PDO::FETCH_ASSOC);
    }

} catch (Exception $e) {
    $_SESSION['error'] = "Database error: " . $e->getMessage();
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">

<?php if (isset($_SESSION['error'])): ?>
    <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
    <?php unset($_SESSION['error']); ?>
<?php endif; ?>

<!-- Success Modal -->
<?php if ($showSuccessModal): ?>
<div class="modal fade show" id="successModal" style="display:block;" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">Success!</h5>
            </div>
            <div class="modal-body text-center">
                <i class="bi bi-check-circle-fill text-success" style="font-size:3rem;"></i>
                <p class="lead"><?= $successMessage ?></p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- SEARCH FORM -->
<div class="card shadow-sm mb-4">
    <div class="card-header bg-success text-white"><h4>Search Rice Farmers</h4></div>
    <div class="card-body">
        <form method="get" class="row g-3">
            <div class="col-md-6">
                <input type="text" name="q" class="form-control" placeholder="Name or RSBSA No" value="<?= $q ?>">
            </div>
            <div class="col-md-6">
                <button class="btn btn-primary">Search</button>
            </div>
        </form>
    </div>
</div>

<!-- SEARCH RESULTS -->
<?php if (!$farmer && $results): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header bg-secondary text-white"><h5>Results</h5></div>
    <div class="card-body table-responsive">
        <table class="table table-bordered table-hover">
            <thead class="table-success">
                <tr>
                    <th>RSBSA No</th>
                    <th>Name</th>
                    <th>Province</th>
                    <th>Municipality</th>
                     <th>Commodity</th>
                      <th>Area Size</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $f): ?>
                <tr>
                    <td><?= htmlspecialchars($f['rsbsa_no']) ?></td>
                    <td><?= htmlspecialchars("{$f['first_name']} {$f['middle_name']} {$f['last_name']}") ?></td>
                    <td><?= htmlspecialchars($f['farmer_address_prv']) ?></td>
                    <td><?= htmlspecialchars($f['farmer_address_mun']) ?></td>
                    <td><?= htmlspecialchars($f['cropname']) ?></td>
                       <td><?= htmlspecialchars($f['crop_area']) ?></td>
                   
                    <td>
                        <a href="?farmer_id=<?= $f['id'] ?>&q=<?= urlencode($q) ?>" class="btn btn-sm btn-primary">Select</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php elseif(!$results && $q): ?>
    <div class="alert alert-warning">No farmers found.</div>
<?php endif; ?>

<!-- DISTRIBUTION FORM -->
<?php if ($farmer): ?>
<div class="card shadow-sm mb-4">
    <div class="card-header bg-success text-white d-flex justify-content-between">
        <h4>Seed Distribution</h4>
        <a href="distribution.php?q=<?= urlencode($q) ?>" class="btn btn-light btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
    </div>
    <div class="card-body">
        <h5><?= htmlspecialchars("{$farmer['first_name']} {$farmer['middle_name']} {$farmer['last_name']}") ?></h5>
        <p>RSBSA No: <?= htmlspecialchars($farmer['rsbsa_no']) ?></p>
        <p>Commodity: <?= htmlspecialchars($farmer['cropname']) ?></p>
         <p>Contact No: <?= htmlspecialchars($farmer['contact_num']) ?></p>
        <form id="distributionForm" method="post" action="process_distribution.php">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="farmer_id" value="<?= $farmer['id'] ?>">
            <input type="hidden" name="rsbsa_no" value="<?= htmlspecialchars($farmer['rsbsa_no']) ?>">

           <div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="seedSelect">Seed Type</label>
        <select name="seed_type" class="form-select" id="seedSelect" required>
            <option value="">-- Loading seed stock --</option>
        </select>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="quantity">Quantity</label>
        <input type="number" name="quantity" id="quantity" class="form-control" min="1" required>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="distribution_date">Date</label>
        <input type="date" name="distribution_date" id="distribution_date" class="form-control" required>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="commodityInput">Commodity</label>
        <input type="text" id="commodityInput" name="commodity" class="form-control" placeholder="Commodity" readonly>
    </div>

    <div class="col-12">
        <label class="form-label" for="remarks">Remarks</label>
        <textarea name="remarks" id="remarks" class="form-control" rows="2"></textarea>
    </div>

    <div class="col-12">
        <button class="btn btn-success w-100 py-2" type="submit">
            <i class="bi bi-check-circle"></i> Save Distribution
        </button>
    </div>
</div>
        </form>
    </div>
</div>
<?php endif; ?>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {

    const form = document.getElementById('distributionForm');
    const seedSelect = document.getElementById('seedSelect');
    let commodityInput = document.querySelector('#commodityInput'); // auto-fill
let stockDataGlobal = []; // store fetched data globally

function loadSeedStock(stockData = null) {
    seedSelect.innerHTML = '<option value="">-- Select --</option>';

    if (stockData) {
        stockDataGlobal = stockData; // store for lookup

        stockData.forEach(item => {
            const type = item.seed_type;
            const qty = item.stock_quantity;
            const commodity = item.commodity;
            const disabled = qty <= 0 ? 'disabled' : '';
            const displayText = qty <= 0 
                ? `${commodity} - ${type} (Out of Stock)` 
                : `${commodity} - ${type} (${qty} bags)`;

            seedSelect.innerHTML += `<option value="${type}" data-commodity="${commodity}" ${disabled}>${displayText}</option>`;
        });

        // clear commodity field initially
        commodityInput.value = '';
    } else {
        fetch('distributionFetch_stock.php?_=' + new Date().getTime())
        .then(res => res.json())
        .then(data => loadSeedStock(data))
        .catch(err => {
            seedSelect.innerHTML = '<option value="">Error loading stock</option>';
            console.error(err);
        });
    }
}

// Auto-fill commodity on selection
seedSelect.addEventListener('change', function() {
    const selectedOption = this.selectedOptions[0];
    if (selectedOption && selectedOption.dataset.commodity) {
        commodityInput.value = selectedOption.dataset.commodity;
    } else {
        commodityInput.value = '';
    }
});

// Initial load
loadSeedStock();

    // --- Handle distribution form submit ---
    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        const btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';

        fetch('process_distribution.php', {
            method: 'POST',
            body: new FormData(form)
        })
        .then(res => res.json())
        .then(data => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle"></i> Save Distribution';

            if (data.success) {
                alert(data.message);
                form.reset();
                loadSeedStock(data.stock); // update stock dropdown dynamically
            } else if (data.error) {
                alert(data.error);
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-check-circle"></i> Save Distribution';
            console.error(err);
            alert('An error occurred. Check console for details.');
        });
    });

});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
