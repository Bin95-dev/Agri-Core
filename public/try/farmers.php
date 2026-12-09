<?php
require __DIR__ . '/../../config/database.php';

// Get and sanitize query parameters using updated filters
$selectedProvince = filter_input(INPUT_GET, 'province', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$selectedMunicipality = filter_input(INPUT_GET, 'municipality', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$search = filter_input(INPUT_GET, 'q', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$farmer_id = filter_input(INPUT_GET, 'farmer_id', FILTER_VALIDATE_INT);

$results = [];
$farmer = null;

try {
    // Check if database connection exists
    if (!isset($pdo) || $pdo === null) {
        throw new Exception("Database connection not established");
    }

    // Load provinces - Using PDO
    $provinces = $pdo->query("SELECT DISTINCT farmer_address_prv FROM rsbsa_list 
                             WHERE farmer_address_prv IN ('Maguindanao del Norte', 'Maguindanao del Sur', 'Basilan','Tawi-Tawi', 'Sulu', 'Lanao Del Sur') 
                             ORDER BY farmer_address_prv ASC")->fetchAll(PDO::FETCH_ASSOC);

    // Load municipalities if province selected
    $municipalities = [];
    if ($selectedProvince) {
        $stmt = $pdo->prepare("SELECT DISTINCT farmer_address_mun FROM rsbsa_list 
                               WHERE farmer_address_prv = ? ORDER BY farmer_address_mun");
        $stmt->execute([$selectedProvince]);
        $municipalities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Search farmers if search term exists
    if ($search !== null && $search !== '') {
        $sql = "SELECT id, rsbsa_no, first_name, middle_name, last_name, farmer_address_prv, farmer_address_mun 
                FROM rsbsa_list WHERE agency = 'MAFAR'";
        $params = [];
        
        if ($selectedProvince) {
            $sql .= " AND farmer_address_prv = ?";
            $params[] = $selectedProvince;
        }
        
        if ($selectedMunicipality) {
            $sql .= " AND farmer_address_mun = ?";
            $params[] = $selectedMunicipality;
        }
        
        $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR rsbsa_no LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    if ($farmer_id) {
        $stmt = $pdo->prepare("SELECT * FROM rsbsa_list WHERE id = ?");
        $stmt->execute([$farmer_id]);
        $farmer = $stmt->fetch(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle AJAX request for farmer details
if (isset($_GET['ajax']) && $_GET['ajax'] == '1' && $farmer) {
    // Return only the farmer details for AJAX requests
   
    ?>
    
    <div class="row">
        <div class="col-md-6">
            <div class="detail-item mb-3">
                <span class="detail-label fw-bold">RSBSA No:</span>
                <span><?= htmlspecialchars($farmer['rsbsa_no'] ?? '') ?></span>
            </div>
            <div class="detail-item mb-3">
                <span class="detail-label fw-bold">Name:</span>
                <span><?= htmlspecialchars(($farmer['first_name'] ?? '') . '  ' . ($farmer['middle_name'] ?? '') . '  ' . ($farmer['last_name'] ?? '')) ?></span>
            </div>
            <div class="detail-item mb-3">
                <span class="detail-label fw-bold">Address:</span>
                <span>
                    <?= htmlspecialchars($farmer['farmer_address_bgy'] ?? '') ?>, 
                    <?= htmlspecialchars($farmer['farmer_address_mun'] ?? '') ?>, 
                    <?= htmlspecialchars($farmer['farmer_address_prv'] ?? '') ?>
                </span>
            </div>
        </div>
        <div class="col-md-6">
            <div class="detail-item mb-3">
                <span class="detail-label fw-bold">Crop:</span>
                <span><?= htmlspecialchars($farmer['cropname'] ?? '') ?></span>
            </div>
            <div class="detail-item mb-3">
                <span class="detail-label fw-bold">Crop Area:</span>
                <span><?= htmlspecialchars($farmer['crop_area'] ?? '') ?> hectares</span>
            </div>
            <div class="detail-item mb-3">
                <span class="detail-label fw-bold">Contact:</span>
                <span><?= htmlspecialchars($farmer['contact_no'] ?? 'N/A') ?></span>
            </div>
        </div>
    </div>
    <?php
    exit; // Stop further execution for AJAX requests
}
 include __DIR__ . '/../../includes/header.php';
?>


    <div class="container py-4">
        <!-- Dummy hidden inputs to prevent autocomplete -->
        <input type="text" name="fakeUsername" style="display:none;">
        <input type="password" name="fakePassword" style="display:none;">
        
        <div class="d-flex align-items-center mb-4">
            <a href="/agri-db" class="btn btn-outline-secondary me-2">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h1 class="h3 mb-0">Farmer Search</h1>
        </div>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <div class="search-container">
            <h2 class="h4 search-header">Search Filters</h2>
            <form method="get" action="" id="searchForm" autocomplete="off">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="province" class="form-label">Province</label>
                        <select name="province" id="province" class="form-select" onchange="this.form.submit()" autocomplete="off">
                            <option value="">Select Province</option>
                            <?php foreach ($provinces as $province): ?>
                                <option value="<?= htmlspecialchars($province['farmer_address_prv']) ?>" 
                                    <?= ($selectedProvince === $province['farmer_address_prv']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($province['farmer_address_prv']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <?php if ($selectedProvince): ?>
                    <div class="col-md-4">
                        <label for="municipality" class="form-label">Municipality</label>
                        <select name="municipality" id="municipality" class="form-select" onchange="this.form.submit()" autocomplete="off">
                            <option value="">Select Municipality</option>
                            <?php foreach ($municipalities as $municipality): ?>
                                <option value="<?= htmlspecialchars($municipality['farmer_address_mun']) ?>" 
                                    <?= ($selectedMunicipality === $municipality['farmer_address_mun']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($municipality['farmer_address_mun']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    
                    <div class="col-md-4">
                        <label for="q" class="form-label">Search</label>
                        <div class="input-group">
                            <input type="search" name="q" id="q" class="form-control" 
                                   value="<?= htmlspecialchars($search ?? '') ?>" 
                                   placeholder="Name or RSBSA No" autocomplete="off">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search"></i>
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Hidden field to clear previous farmer_id when searching -->
                <input type="hidden" name="farmer_id" value="">
            </form>
        </div>
        
        <div class="loading-spinner" id="loadingSpinner">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Searching farmers...</p>
        </div>
        
        <?php if (!empty($results)): ?>
        <div class="results-table">
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>RSBSA No</th>
                            <th>Name</th>
                            <th>Province</th>
                            <th>Municipality</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $row): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['rsbsa_no']) ?></td>
                            <td><?= htmlspecialchars($row['first_name'] . ' ' . ($row['middle_name'] ?? '') . ' ' . $row['last_name']) ?></td>
                            <td><?= htmlspecialchars($row['farmer_address_prv']) ?></td>
                            <td><?= htmlspecialchars($row['farmer_address_mun']) ?></td>
                            <td>
                                <button class="btn btn-sm btn-outline-primary view-farmer" 
                                        data-farmer-id="<?= $row['id'] ?>"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#farmerModal">
                                    <i class="bi bi-eye-fill"></i> View
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php elseif ($search !== null && $search !== ''): ?>
        <div class="empty-state">
            <i class="bi bi-people"></i>
            <h3 class="h5">No farmers found</h3>
            <p>Try adjusting your search criteria</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Farmer Details Modal -->
    <div class="modal fade" id="farmerModal" tabindex="-1" aria-labelledby="farmerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="farmerModalLabel">Farmer Details</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="farmerDetails">
                    <?php if ($farmer && !isset($_GET['ajax'])): ?>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="detail-item mb-3">
                                <span class="detail-label fw-bold">RSBSA No:</span>
                                <span><?= htmlspecialchars($farmer['rsbsa_no'] ?? '') ?></span>
                            </div>
                            <div class="detail-item mb-3">
                                <span class="detail-label fw-bold">Name:</span>
                                <span><?= htmlspecialchars(($farmer['first_name'] ?? '') . '  ' . ($farmer['middle_name'] ?? '') . '  ' . ($farmer['last_name'] ?? '')) ?></span>
                            </div>
                            <div class="detail-item mb-3">
                                <span class="detail-label fw-bold">Address:</span>
                                <span>
                                    <?= htmlspecialchars($farmer['farmer_address_bgy'] ?? '') ?>, 
                                    <?= htmlspecialchars($farmer['farmer_address_mun'] ?? '') ?>, 
                                    <?= htmlspecialchars($farmer['farmer_address_prv'] ?? '') ?>
                                </span>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="detail-item mb-3">
                                <span class="detail-label fw-bold">Crop:</span>
                                <span><?= htmlspecialchars($farmer['cropname'] ?? '') ?></span>
                            </div>
                            <div class="detail-item mb-3">
                                <span class="detail-label fw-bold">Crop Area:</span>
                                <span><?= htmlspecialchars($farmer['crop_area'] ?? '') ?> hectares</span>
                            </div>
                            <div class="detail-item mb-3">
                                <span class="detail-label fw-bold">Contact:</span>
                                <span><?= htmlspecialchars($farmer['contact_no'] ?? 'N/A') ?></span>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-4">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="mt-2">Loading farmer details...</p>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary" onclick="window.print()">
                        <i class="bi bi-printer"></i> Print
                    </button>
                    <button type="button" class="btn btn-outline-primary" onclick="exportFarmerData()">
                        <i class="bi bi-download"></i> Export
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Prevent all autocomplete
        document.querySelectorAll('input, select').forEach(element => {
            element.setAttribute('autocomplete', 'off');
        });

        // Show loading spinner during form submission
        document.getElementById('searchForm')?.addEventListener('submit', function() {
            document.getElementById('loadingSpinner').style.display = 'block';
        });
        
        // Auto-submit municipality filter when changed
        document.getElementById('municipality')?.addEventListener('change', function() {
            this.form.submit();
        });
        
        // Reset municipality when province changes
        document.getElementById('province')?.addEventListener('change', function() {
            const municipalitySelect = document.getElementById('municipality');
            if (municipalitySelect) {
                municipalitySelect.selectedIndex = 0;
            }
        });
        
        // Clear any stored dropdown values on page load
        window.addEventListener('load', function() {
            if (!document.getElementById('province').value) {
                const municipalitySelect = document.getElementById('municipality');
                if (municipalitySelect) {
                    municipalitySelect.setAttribute('disabled', 'disabled');
                }
            }
            
            // Hide loading spinner if it's still visible
            document.getElementById('loadingSpinner').style.display = 'none';
        });
        
        // Handle modal view for farmers
        document.querySelectorAll('.view-farmer').forEach(button => {
            button.addEventListener('click', function() {
                const farmerId = this.getAttribute('data-farmer-id');
                loadFarmerDetails(farmerId);
            });
        });
        
        // Function to load farmer details via AJAX
        function loadFarmerDetails(farmerId) {
            const modalBody = document.getElementById('farmerDetails');
            modalBody.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="mt-2">Loading farmer details...</p>
                </div>
            `;
            
            fetch(`?farmer_id=${farmerId}&ajax=1`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.text();
                })
                .then(html => {
                    modalBody.innerHTML = html;
                })
                .catch(error => {
                    modalBody.innerHTML = `
                        <div class="alert alert-danger">
                            Error loading farmer details: ${error.message}
                        </div>
                    `;
                    console.error('Error:', error);
                });
        }
        
        // Initialize modal events
        const farmerModal = document.getElementById('farmerModal');
        if (farmerModal) {
            farmerModal.addEventListener('show.bs.modal', function (event) {
                // If modal was triggered by a button, load the farmer details
                const button = event.relatedTarget;
                if (button && button.classList.contains('view-farmer')) {
                    const farmerId = button.getAttribute('data-farmer-id');
                    loadFarmerDetails(farmerId);
                }
            });
            
            farmerModal.addEventListener('hidden.bs.modal', function () {
                // Clear the farmer_id from URL when modal is closed
                const url = new URL(window.location);
                url.searchParams.delete('farmer_id');
                window.history.replaceState({}, '', url);
            });
        }
        
        // Export farmer data function
        function exportFarmerData() {
            // Simple implementation - you can enhance this with proper CSV/Excel export
            const farmerDetails = document.getElementById('farmerDetails').innerText;
            const blob = new Blob([farmerDetails], { type: 'text/plain' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'farmer-details.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
        }
        
        // Handle browser back/forward buttons
        window.addEventListener('popstate', function() {
            location.reload();
        });
    </script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
