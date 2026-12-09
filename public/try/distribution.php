<?php
session_start();
require __DIR__ . '/../../config/database.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Check for success message from process_distribution.php
$showSuccessModal = false;
if (isset($_SESSION['distribution_success'])) {
    $showSuccessModal = true;
    $successMessage = $_SESSION['distribution_success'];
    unset($_SESSION['distribution_success']);
}

// Initialize variables
$selectedProvince = $selectedMunicipality = $search = '';
$farmer_id = 0;
$results = [];
$farmer = null;
$stockData = [];

// Get and sanitize input
$selectedProvince = filter_input(INPUT_GET, 'province', FILTER_SANITIZE_STRING);
$selectedMunicipality = filter_input(INPUT_GET, 'municipality', FILTER_SANITIZE_STRING);
$search = filter_input(INPUT_GET, 'q', FILTER_SANITIZE_STRING);
$farmer_id = filter_input(INPUT_GET, 'farmer_id', FILTER_VALIDATE_INT);

try {
    // Load provinces
    $provinces = $conn->query("SELECT DISTINCT farmer_address_prv FROM rsbsa_list 
                             WHERE farmer_address_prv IN ('Maguindanao del Norte', 'Maguindanao del Sur') 
                             ORDER BY farmer_address_prv")->fetch_all(MYSQLI_ASSOC);

    // Load municipalities if province selected
    if ($selectedProvince) {
        $stmt = $conn->prepare("SELECT DISTINCT farmer_address_mun FROM rsbsa_list 
                              WHERE farmer_address_prv = ? ORDER BY farmer_address_mun");
        $stmt->bind_param("s", $selectedProvince);
        $stmt->execute();
        $municipalities = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    // Search farmers (only if no farmer is selected)
    if ($search && !$farmer_id) {
        $sql = "SELECT id, rsbsa_no, first_name, last_name, farmer_address_prv, farmer_address_mun 
                FROM rsbsa_list WHERE cropname = 'Rice/Palay'";
        $params = [];
        $types = '';
        
        if ($selectedProvince) {
            $sql .= " AND farmer_address_prv = ?";
            $params[] = $selectedProvince;
            $types .= 's';
        }
        
        if ($selectedMunicipality) {
            $sql .= " AND farmer_address_mun = ?";
            $params[] = $selectedMunicipality;
            $types .= 's';
        }
        
        $sql .= " AND (CONCAT(first_name, ' ', last_name) LIKE ? OR rsbsa_no LIKE ?) 
                ORDER BY last_name, first_name LIMIT 20";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm]);
        $types .= 'ss';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }

    // Load seed stock
    $stockResult = $conn->query("SELECT seed_type, stock_quantity FROM seed_stocks");
    while ($row = $stockResult->fetch_assoc()) {
        $stockData[$row['seed_type']] = $row['stock_quantity'];
    }

    // Load selected farmer
    if ($farmer_id) {
        $stmt = $conn->prepare("SELECT * FROM rsbsa_list WHERE id = ?");
        $stmt->bind_param("i", $farmer_id);
        $stmt->execute();
        $farmer = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
} catch (Exception $e) {
    error_log("Database error: " . $e->getMessage());
    $_SESSION['error'] = "A database error occurred. Please try again.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rice Seed Distribution</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .search-result:hover { background-color: #f8f9fa; cursor: pointer; }
        .distribution-form { transition: all 0.3s ease; }
        .required:after { content: " *"; color: red; }
        .back-btn { margin-right: 10px; }
    </style>
</head>
<body class="bg-light">
<div class="container py-4">
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-danger"><?= $_SESSION['error'] ?></div>
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>

    <!-- Success Modal -->
    <div class="modal fade" id="successModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">Success!</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="text-center">
                        <i class="bi bi-check-circle-fill text-success" style="font-size: 3rem;"></i>
                        <h4 class="mt-3">Distribution Recorded</h4>
                        <p id="successMessage" class="lead"><?= $successMessage ?? '' ?></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-success" data-bs-dismiss="modal">Continue</button>
                </div>
            </div>
        </div>
    </div>

    <?php if (!$farmer_id): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-success text-white">
            <h3 class="mb-0">Rice Farmer Search</h3>
        </div>
        <div class="card-body">
            <form method="get" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="col-md-4">
                    <label for="province" class="form-label required">Province</label>
                    <select id="province" name="province" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Select Province --</option>
                        <?php foreach ($provinces as $p): ?>
                            <option value="<?= htmlspecialchars($p['farmer_address_prv']) ?>" 
                                <?= $selectedProvince === $p['farmer_address_prv'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($p['farmer_address_prv']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label for="municipality" class="form-label">Municipality</label>
                    <select id="municipality" name="municipality" class="form-select" 
                        <?= !$selectedProvince ? 'disabled' : '' ?> onchange="this.form.submit()">
                        <option value="">-- Select Municipality --</option>
                        <?php if ($selectedProvince): ?>
                            <?php foreach ($municipalities as $m): ?>
                                <option value="<?= htmlspecialchars($m['farmer_address_mun']) ?>" 
                                    <?= $selectedMunicipality === $m['farmer_address_mun'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($m['farmer_address_mun']) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="col-md-4">
                    <label for="search" class="form-label">Search</label>
                    <div class="input-group">
                        <input type="text" id="search" name="q" class="form-control" 
                            value="<?= htmlspecialchars($search) ?>" placeholder="Name or RSBSA No">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> Search
                        </button>
                    </div>
                </div>
            </form>
            
        </div>
        
    </div>
     <div class="col-md-12 d-flex gap-2">
            <a href="/agri-db" class="btn btn-outline-secondary">Back to Dashboard</a>
        </div>

    <?php if ($search && !empty($results)): ?>
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-secondary text-white">
            <h4 class="mb-0">Search Results</h4>
        </div>
        <div class="card-body p-0">
            <div class="list-group list-group-flush">
                <?php foreach ($results as $f): ?>
                    <a href="?farmer_id=<?= $f['id'] ?>&province=<?= urlencode($selectedProvince) ?>&municipality=<?= urlencode($selectedMunicipality) ?>&q=<?= urlencode($search) ?>" 
                       class="list-group-item list-group-item-action search-result">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h5 class="mb-1"><?= htmlspecialchars($f['first_name'] . ' ' . $f['last_name']) ?></h5>
                                <small class="text-muted">
                                    <?= htmlspecialchars($f['rsbsa_no']) ?> | 
                                    <?= htmlspecialchars($f['farmer_address_mun']) ?>, 
                                    <?= htmlspecialchars($f['farmer_address_prv']) ?>
                                </small>
                            </div>
                            <i class="bi bi-chevron-right align-self-center"></i>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php elseif ($search): ?>
        <div class="alert alert-info">No farmers found matching your criteria.</div>
    <?php endif; ?>
    <?php endif; ?>

    <?php if ($farmer_id && $farmer): ?>
    <div class="card shadow-sm distribution-form">
        <div class="card-header bg-success text-white">
            <div class="d-flex justify-content-between align-items-center">
                <h4 class="mb-0">Seed Distribution</h4>
                <a href="?" class="btn btn-light btn-sm back-btn">
                    <i class="bi bi-arrow-left"></i> Back to Search
                </a>
            </div>
        </div>
        <div class="card-body">
            <div class="mb-4">
                <h5><?= htmlspecialchars($farmer['first_name'] . ' '.$farmer['middle_name'].' ' . $farmer['last_name']) ?></h5>
                <p class="text-muted mb-1">
                    RSBSA No: <?= htmlspecialchars($farmer['rsbsa_no']) ?>
                </p>
                 <p class="text-muted">
                   Crop Name: <?= htmlspecialchars($farmer['cropname']) ?>
                </p>
                 <p class="text-muted">
                   Crop Area: <?= htmlspecialchars($farmer['crop_area']) ?> 
                </p>
                <p class="text-muted">
                   Birth Day: <?= htmlspecialchars($farmer['birthday']) ?>
                </p>
                <p class="text-muted">
                    <?= htmlspecialchars($farmer['farmer_address_bgy']) ?>, 
                    <?= htmlspecialchars($farmer['farmer_address_mun']) ?>, 
                    <?= htmlspecialchars($farmer['farmer_address_prv']) ?>
                </p>
                
            </div>

            <form id="distributionForm" method="post" action="process_distribution.php">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                <input type="hidden" name="farmer_id" value="<?= $farmer['id'] ?>">
                <input type="hidden" name="rsbsa_no" value="<?= htmlspecialchars($farmer['rsbsa_no']) ?>">
                
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="seed_type" class="form-label required">Seed Type</label>
                        <select id="seed_type" name="seed_type" class="form-select" required>
                            <option value="">-- Select --</option>
                            <?php foreach ($stockData as $type => $qty): ?>
                                <option value="<?= htmlspecialchars($type) ?>">
                                    <?= htmlspecialchars($type) ?> (<?= (int)$qty ?> bags available)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="quantity" class="form-label required">Quantity (bags)</label>
                        <input type="number" id="quantity" name="quantity" class="form-control" 
                            min="1" required>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="distribution_date" class="form-label required">Date</label>
                        <input type="date" id="distribution_date" name="distribution_date" 
                            class="form-control"  required>
                    </div>
                    
                    <div class="col-md-6">
                        <label for="commodity" class="form-label">Commodity</label>
                        <input type="text" id="commodity" name="commodity" class="form-control" 
                            value="Rice" readonly>
                    </div>
                    
                    <div class="col-12">
                        <label for="remarks" class="form-label">Remarks</label>
                        <textarea id="remarks" name="remarks" class="form-control" rows="2"></textarea>
                    </div>
                    
                    <div class="col-12 mt-3">
                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="bi bi-check-circle"></i> Save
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
    // Show success modal if needed
    <?php if ($showSuccessModal): ?>
        var successModal = new bootstrap.Modal(document.getElementById('successModal'));
        successModal.show();
    <?php endif; ?>

    // Update quantity max based on selected seed type
    const seedTypeSelect = document.getElementById('seed_type');
    const quantityInput = document.getElementById('quantity');
    
    if (seedTypeSelect && quantityInput) {
        const stockData = <?= json_encode($stockData) ?>;
        
        seedTypeSelect.addEventListener('change', function() {
            const selectedType = this.value;
            quantityInput.max = stockData[selectedType] || '';
            quantityInput.value = '';
        });
    }

    // Form submission handling
    const form = document.getElementById('distributionForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            const submitBtn = form.querySelector('[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';
        });
    }
});
</script>
</body>
</html>