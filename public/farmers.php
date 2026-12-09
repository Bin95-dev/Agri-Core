<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

// Enhanced security checks
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// --- Input Filters ---
$selectedProvince = filter_input(INPUT_GET, 'province', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$selectedMunicipality = filter_input(INPUT_GET, 'municipality', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$search = filter_input(INPUT_GET, 'q', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
$farmer_id = filter_input(INPUT_GET, 'farmer_id', FILTER_VALIDATE_INT);

$results = [];
$farmer = null;

try {
    if (!isset($pdo) || $pdo === null) {
        throw new Exception("Database connection not established");
    }

    // --- Load Provinces ---
    $provinces = $pdo->query("SELECT DISTINCT farmer_address_prv 
        FROM rsbsa_list 
        WHERE farmer_address_prv IN ('Maguindanao del Norte', 'Maguindanao del Sur', 'Basilan','Tawi-Tawi', 'Sulu', 'Lanao Del Sur') 
        ORDER BY farmer_address_prv ASC")->fetchAll(PDO::FETCH_ASSOC);

    // --- Load Municipalities ---
    $municipalities = [];
    if ($selectedProvince) {
        $stmt = $pdo->prepare("SELECT DISTINCT farmer_address_mun 
                               FROM rsbsa_list 
                               WHERE farmer_address_prv = ? 
                               ORDER BY farmer_address_mun");
        $stmt->execute([$selectedProvince]);
        $municipalities = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // --- Search Farmers ---
    if ($search !== null && $search !== '') {
        // Use MIN(id) so we can represent the grouped row with a single id (for View button)
        // Group by non-aggregated columns to satisfy ONLY_FULL_GROUP_BY
        $sql = "SELECT 
                    MIN(id) AS id,
                    rsbsa_no,
                    first_name,
                    middle_name,
                    last_name,
                    farmer_address_prv,
                    farmer_address_mun,
                
                    GROUP_CONCAT(DISTINCT cropname SEPARATOR ', ') AS commodities,
                    GROUP_CONCAT(DISTINCT crop_area SEPARATOR ', ') AS area_size,
                     MAX(contact_num) AS contact_num
                FROM rsbsa_list
                WHERE agency = 'MAFAR'";

        $params = [];

        if ($selectedProvince) {
            $sql .= " AND farmer_address_prv = ?";
            $params[] = $selectedProvince;
        }
        if ($selectedMunicipality) {
            $sql .= " AND farmer_address_mun = ?";
            $params[] = $selectedMunicipality;
        }

        // Search across first_name, last_name, and rsbsa_no
        $sql .= " AND (first_name LIKE ? OR last_name LIKE ? OR rsbsa_no LIKE ?)";
        $searchTerm = "%$search%";
        $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm]);

        // GROUP BY the non-aggregated columns
        $sql .= " GROUP BY rsbsa_no, first_name, middle_name, last_name, farmer_address_prv, farmer_address_mun";

        // Optional: order results (e.g., by last_name then first_name)
        $sql .= " ORDER BY last_name ASC, first_name ASC";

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

// --- AJAX Farmer Detail Handler ---
if (isset($_GET['ajax']) && $_GET['ajax'] == '1' && $farmer) {

    // Generate QR Code
    $qrCodeUrl = null;
    if (!empty($farmer['rsbsa_no'])) {
        $qrData = urlencode($farmer['rsbsa_no']);
        $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=" . $qrData;
    }

    // Fetch ALL crops for this RSBSA
    $cropQuery = $pdo->prepare("
        SELECT cropname, crop_area 
        FROM rsbsa_list 
        WHERE rsbsa_no = ?
        AND agency = 'MAFAR'
    ");
    $cropQuery->execute([$farmer['rsbsa_no']]);
    $crops = $cropQuery->fetchAll(PDO::FETCH_ASSOC);

    ?>
    
    <div class="card mx-auto shadow" style="max-width: 450px; border-radius: 10px; overflow: hidden; font-family: Arial, sans-serif;">
    <!-- HEADER -->
    <div class="p-3" style="background: linear-gradient(90deg, #1e3c72, #2a5298); color: white;">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h5 class="mb-1"><?= htmlspecialchars(trim(($farmer['first_name'] ?? '') . ' ' . ($farmer['middle_name'] ?? '') . ' ' . ($farmer['last_name'] ?? ''))) ?></h5>
                <small class="d-block">MAFAR Farmer</small>
            </div>
            <div>
                <!-- Placeholder for Photo -->
                <div style="width: 70px; height: 70px; background: #ccc; border-radius: 5px; text-align:center; line-height:70px; font-size:12px;">
                    Photo
                </div>
            </div>
        </div>
    </div>

    <!-- BODY -->
    <div class="card-body p-3">
        <p class="mb-1"><b>RSBSA No:</b> <?= htmlspecialchars($farmer['rsbsa_no'] ?? '') ?></p>
        <p class="mb-1"><b>Address:</b> <?= htmlspecialchars($farmer['farmer_address_bgy'] ?? '') ?>, <?= htmlspecialchars($farmer['farmer_address_mun'] ?? '') ?>, <?= htmlspecialchars($farmer['farmer_address_prv'] ?? '') ?></p>
        <p class="mb-1"><b>Contact:</b> <?= htmlspecialchars($farmer['contact_num'] ?? 'N/A') ?></p>
        <hr>
        <h6 class="mb-2">Commodities</h6>
        <?php if ($crops): ?>
            <ul class="list-unstyled mb-0" style="font-size: 0.9rem;">
                <?php foreach ($crops as $c): ?>
                    <li><?= htmlspecialchars($c['cropname']) ?> - <?= htmlspecialchars($c['crop_area']) ?> ha</li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="mb-0"><i>No commodities available</i></p>
        <?php endif; ?>
    </div>

    <!-- FOOTER / BARCODE -->
    <div class="text-center p-2" style="background: #f4f4f4;">
        <?php if ($qrCodeUrl): ?>
            <img src="<?= $qrCodeUrl ?>" alt="QR Code" style="max-width: 150px;">
        <?php else: ?>
            <div style="height: 40px; background: #ccc;"></div>
        <?php endif; ?>
        <small class="d-block mt-1">MAFAR - Farmer ID</small>
    </div>
</div>
    <?php
    exit;
}

include __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <h1 class="h4 mb-4">Farmer & Fisherfolk Search</h1>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="get" id="searchForm" autocomplete="off">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Province</label>
                <select name="province" class="form-select" onchange="this.form.submit()">
                    <option value="">Select Province</option>
                    <?php foreach ($provinces as $p): ?>
                        <option value="<?= htmlspecialchars($p['farmer_address_prv']) ?>" <?= ($selectedProvince === $p['farmer_address_prv']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['farmer_address_prv']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <?php if ($selectedProvince): ?>
            <div class="col-md-4">
                <label class="form-label">Municipality</label>
                <select name="municipality" class="form-select" onchange="this.form.submit()">
                    <option value="">Select Municipality</option>
                    <?php foreach ($municipalities as $m): ?>
                        <option value="<?= htmlspecialchars($m['farmer_address_mun']) ?>" <?= ($selectedMunicipality === $m['farmer_address_mun']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($m['farmer_address_mun']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="col-md-4">
                <label class="form-label">Search</label>
                <div class="input-group">
                    <input type="search" name="q" id="q" value="<?= htmlspecialchars($search ?? '') ?>" class="form-control" placeholder="Name or RSBSA No">
                    <button type="button" class="btn btn-outline-secondary" id="scanQRBtn"><i class="bi bi-qr-code-scan"></i></button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i></button>
                </div>
            </div>
        </div>
    </form>

    <?php if (!empty($results)): ?>
    <div class="table-responsive mt-4">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>RSBSA No</th>
                    <th>Name</th>
                    <th>Province</th>
                    <th>Municipality</th>
                    <th>Commodities</th>
                    <th>Farm area size</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($results as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['rsbsa_no']) ?></td>
                    <td><?= htmlspecialchars(trim($r['first_name'] . ' ' . ($r['middle_name'] ?? '') . ' ' . ($r['last_name'] ?? ''))) ?></td>
                    <td><?= htmlspecialchars($r['farmer_address_prv']) ?></td>
                    <td><?= htmlspecialchars($r['farmer_address_mun']) ?></td>
                    <td><?= htmlspecialchars($r['commodities']) ?></td>
                    <td><?= htmlspecialchars($r['area_size']) ?></td>
                    <td>
                        <button class="btn btn-sm btn-outline-primary view-farmer" data-id="<?= (int)$r['id'] ?>" data-bs-toggle="modal" data-bs-target="#farmerModal">View</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php elseif ($search): ?>
        <div class="alert alert-warning mt-3">No farmers found.</div>
    <?php endif; ?>
</div>

<!-- Farmer Modal -->
<div class="modal fade" id="farmerModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Farmer Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="farmerDetails">
                <div class="text-center py-4"><div class="spinner-border"></div><p>Loading...</p></div>
            </div>
        </div>
    </div>
</div>

<!-- QR Scanner Modal -->
<div class="modal fade" id="qrScannerModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Scan QR Code</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <div id="cameraContainer">
                    <video id="qrVideo" width="100%" height="300" class="border rounded bg-dark" playsinline></video>
                    <canvas id="qrCanvas" style="display:none;"></canvas>
                </div>
                <div id="scannerStatus" class="alert alert-info mt-2">Click "Start Scanner" to begin</div>
                <div class="mt-3">
                    <button id="startScannerBtn" class="btn btn-success"><i class="bi bi-camera-video"></i> Start Scanner</button>
                    <button id="stopScannerBtn" class="btn btn-warning" style="display:none;"><i class="bi bi-camera-video-off"></i> Stop Scanner</button>
                    <button id="switchCameraBtn" class="btn btn-outline-info" style="display:none;"><i class="bi bi-arrow-repeat"></i> Switch Camera</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ✅ Beep Sound (adjusted path + fallback + preload) -->
<audio id="qrSound" preload="auto">
   <source src="/fca/assets/beep.mp3" type="audio/mpeg">
    Your browser does not support the audio element.
</audio>

<!-- ✅ JS Dependencies -->
<!-- ✅ JS Dependencies -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>

<script>
let qrStream = null;
let qrInterval = null;
let currentFacingMode = 'user';
let lastScannedData = null;
let lastBeepTime = 0; // cooldown for continuous beep (ms)

// ✅ Beep function
function playBeep() {
    const audio = document.getElementById('qrSound');
    if (!audio) return;
    try {
        audio.currentTime = 0;
        const playPromise = audio.play();
        if (playPromise !== undefined) {
            playPromise.catch(err => console.warn("Beep blocked:", err));
        }
    } catch (e) {
        console.warn("Beep error:", e);
    }
}

// ------------------------
// Farmer detail view logic
// ------------------------
document.querySelectorAll('.view-farmer').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.id;
        const body = document.getElementById('farmerDetails');
        body.innerHTML = '<div class="text-center py-4"><div class="spinner-border"></div><p>Loading...</p></div>';
        fetch(`?farmer_id=${id}&ajax=1`)
            .then(res => res.text())
            .then(html => body.innerHTML = html)
            .catch(() => body.innerHTML = '<div class="alert alert-danger">Error loading farmer details</div>');
    });
});

// ------------------------
// QR Scanner Logic
// ------------------------
const scanBtn = document.getElementById('scanQRBtn');
const startBtn = document.getElementById('startScannerBtn');
const stopBtn = document.getElementById('stopScannerBtn');
const switchBtn = document.getElementById('switchCameraBtn');
const video = document.getElementById('qrVideo');
const canvas = document.getElementById('qrCanvas');
const statusDiv = document.getElementById('scannerStatus');
const qrScannerModal = document.getElementById('qrScannerModal');

scanBtn.addEventListener('click', showQRScannerModal);
startBtn.addEventListener('click', startQRScanner);
stopBtn.addEventListener('click', stopQRScanner);
switchBtn.addEventListener('click', switchCamera);

if (qrScannerModal) {
    qrScannerModal.addEventListener('hidden.bs.modal', stopQRScanner);
}

// ------------------------
// Show modal
// ------------------------
function showQRScannerModal() {
    const modal = new bootstrap.Modal(qrScannerModal);
    modal.show();
}

// ------------------------
// Start scanning
// ------------------------
async function startQRScanner() {
    statusDiv.textContent = 'Requesting camera access...';
    startBtn.style.display = 'none';
    stopBtn.style.display = 'inline-block';
    switchBtn.style.display = 'inline-block';

    try {
        if (qrStream) qrStream.getTracks().forEach(t => t.stop());
        qrStream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: currentFacingMode } });
        video.srcObject = qrStream;
        video.play();
        statusDiv.textContent = 'Camera active - point at QR code';
        startQRScanningLoop();
    } catch (err) {
        statusDiv.textContent = 'Camera error: ' + err.message;
        resetScannerButtons();
    }
}

// ------------------------
// QR scanning loop
// ------------------------
function startQRScanningLoop() {
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    qrInterval = setInterval(() => {
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(imageData.data, imageData.width, imageData.height);

            if (code) {
                // 🔊 Always beep continuously (max once per 300ms)
                const now = Date.now();
                if (now - lastBeepTime > 100) {
                    playBeep();
                    lastBeepTime = now;
                }

                // Handle QR only once per unique data
                if (code.data !== lastScannedData) {
                    lastScannedData = code.data;
                    handleQRCode(code.data);
                }
            }
        }
    }, 100);
}

// ------------------------
// Stop scanning
// ------------------------
function stopQRScanner() {
    if (qrInterval) clearInterval(qrInterval);
    qrInterval = null;

    if (qrStream) {
        qrStream.getTracks().forEach(track => track.stop());
        qrStream = null;
    }

    video.srcObject = null;
    resetScannerButtons();
    statusDiv.textContent = 'Scanner stopped';
    lastScannedData = null;
}

// ------------------------
// Reset buttons
// ------------------------
function resetScannerButtons() {
    startBtn.style.display = 'inline-block';
    stopBtn.style.display = 'none';
    switchBtn.style.display = 'none';
}

// ------------------------
// Switch camera
// ------------------------
function switchCamera() {
    currentFacingMode = currentFacingMode === 'user' ? 'environment' : 'user';
    stopQRScanner();
    setTimeout(startQRScanner, 500);
}

// ------------------------
// Handle QR result
// ------------------------
function handleQRCode(data) {
    stopQRScanner();
    const modalInstance = bootstrap.Modal.getInstance(qrScannerModal);
    if (modalInstance) modalInstance.hide();
    document.getElementById('q').value = data.trim();
    document.getElementById('searchForm').submit();
}

// ------------------------
// Stop scanner when leaving page
// ------------------------
window.addEventListener('beforeunload', stopQRScanner);
</script>
