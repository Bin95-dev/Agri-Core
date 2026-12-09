<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

// Helper function for numeric/decimal values
function parseDecimal($value, $default = 0) {
    $v = trim($value);
    if ($v === '' || strtolower($v) === 'null') return $default;
    return floatval($v);
}

// Initialize progress if not exists
if (!isset($_SESSION['import_progress'])) {
    $_SESSION['import_progress'] = ['status' => 'idle', 'progress' => 0, 'message' => 'Idle'];
}

// Cancel import endpoint
if (isset($_POST['cancel_import'])) {
    $_SESSION['cancel_import'] = true;
    exit(json_encode(['status' => 'cancelling']));
}

// Progress check endpoint
if (isset($_GET['check_progress'])) {
    echo json_encode($_SESSION['import_progress']);
    exit;
}

// Process file upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['data_file'])) {

    $_SESSION['import_progress'] = ['status' => 'processing', 'progress' => 0, 'message' => 'Starting import...'];

    try {
        $file = $_FILES['data_file'];

        // Validate upload
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Please upload a valid file.');
        }

        // Validate file extension
        $allowed_ext = ['csv','txt'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_ext)) {
            throw new Exception('Only CSV or TXT files are allowed.');
        }

        $tmp_path = $file['tmp_name'];

        // Count total rows (skip header)
        $total_rows = max(0, count(file($tmp_path)) - 1);
        if ($total_rows === 0) {
            throw new Exception('File is empty or missing header.');
        }

        // Open file
        if (($handle = fopen($tmp_path, 'r')) === FALSE) {
            throw new Exception('Could not open the uploaded file.');
        }

        // Detect delimiter
        $firstLine = fgets($handle);
        $delimiter = (strpos($firstLine, "\t") !== false) ? "\t" : ",";
        rewind($handle);

        // Skip header
        fgetcsv($handle, 0, $delimiter);

        // Prepare insert statement
        $stmt = $pdo->prepare("INSERT INTO rsbsa_list 
            (rsbsa_no, control_no, first_name, middle_name, last_name, ext_name, 
             farmer_address_bgy, farmer_address_mun, farmer_address_prv, birthday, gender, contact_num, 
             cropname, crop_area, farmer, farmworker, fisherfolk, agency, farm_type, date_created, 
             marked_status, date_updated) 
            VALUES 
            (:rsbsa_no, :control_no, :first_name, :middle_name, :last_name, :ext_name, 
             :farmer_address_bgy, :farmer_address_mun, :farmer_address_prv, :birthday, :gender, :contact_num, 
             :cropname, :crop_area, :farmer, :farmworker, :fisherfolk, :agency, :farm_type, :date_created, 
             :marked_status, :date_updated)");

        $current_row = 0;
        $imported_rows = 0;
        $skipped_rows = 0;

        // Optional: Use transaction for faster import
        $pdo->beginTransaction();

        while (($data = fgetcsv($handle, 0, $delimiter)) !== FALSE) {
            $current_row++;
            $progress = round(($current_row / $total_rows) * 90);

            // Check cancel
            if (!empty($_SESSION['cancel_import'])) {
                fclose($handle);
                $_SESSION['import_progress'] = [
                    'status' => 'cancelled',
                    'progress' => $progress,
                    'message' => "Import cancelled at row $current_row"
                ];
                $pdo->rollBack();
                exit(json_encode(['status' => 'cancelled', 'message' => 'Import cancelled by user']));
            }

            $_SESSION['import_progress'] = [
                'status' => 'processing',
                'progress' => $progress,
                'message' => "Processing row $current_row/$total_rows"
            ];

            // Skip invalid rows
            if (count($data) < 22 || empty($data[0])) {
                $skipped_rows++;
                continue;
            }

            // Map CSV data safely
            try {
                $stmt->execute([
                    ':rsbsa_no' => trim($data[0]),
                    ':control_no' => trim($data[1]),
                    ':first_name' => trim($data[2]),
                    ':middle_name' => trim($data[3]),
                    ':last_name' => trim($data[4]),
                    ':ext_name' => trim($data[5]),
                    ':farmer_address_bgy' => trim($data[6]),
                    ':farmer_address_mun' => trim($data[7]),
                    ':farmer_address_prv' => trim($data[8]),
                    ':birthday' => trim($data[9]),
                    ':gender' => trim($data[10]),
                    ':contact_num' => trim($data[11]),
                    ':cropname' => trim($data[12]),
                    ':crop_area' => parseDecimal($data[13]), // FIXED: safely parse decimal
                    ':farmer' => trim($data[14]),
                    ':farmworker' => trim($data[15]),
                    ':fisherfolk' => trim($data[16]),
                    ':agency' => trim($data[17]),
                    ':farm_type' => trim($data[18]),
                    ':date_created' => trim($data[19]) ?: date('Y-m-d H:i:s'),
                    ':marked_status' => trim($data[20]) ?: 'pending',
                    ':date_updated' => trim($data[21]) ?: date('Y-m-d H:i:s')
                ]);
                $imported_rows++;
            } catch (PDOException $e) {
                $skipped_rows++;
            }
        }

        $pdo->commit();
        fclose($handle);

        $_SESSION['import_progress'] = [
            'status' => 'complete',
            'progress' => 100,
            'message' => "Imported $imported_rows rows"
        ];

        echo json_encode([
            'status' => 'success',
            'message' => "Successfully imported $imported_rows records!" . ($skipped_rows > 0 ? " $skipped_rows skipped." : "")
        ]);
        exit;

    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $_SESSION['import_progress'] = ['status'=>'error','progress'=>0,'message'=>$e->getMessage()];
        echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
        exit;
    }
}
include __DIR__ . '/../includes/header.php';
?>


   <style>
    body {
        font-family: "Segoe UI", Arial, sans-serif;
        background: #eef2f6;
        margin: 0;
        padding: 30px 0;
      
        display: flex;
        justify-content: left;
    }

    .container {
        width: 90%;
        max-width: 650px;
        background: #ffffff;
        padding: 30px 35px;
        border-radius: 12px;
        box-shadow: 0px 5px 20px rgba(0, 0, 0, 0.12);
        animation: fadeIn 0.4s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    h1 {
        text-align: center;
        margin-bottom: 25px;
        color: #2c3e50;
        font-size: 26px;
    }

    .file-requirements {
        background: #e9f5ff;
        padding: 18px;
        border-left: 5px solid #3498db;
        border-radius: 8px;
        margin-bottom: 25px;
    }

    .file-requirements h3 {
        margin: 0 0 10px 0;
        color: #2471a3;
        font-size: 18px;
    }

    .file-requirements ul {
        margin: 0;
        padding-left: 20px;
        font-size: 14px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    label {
        font-weight: 600;
        margin-bottom: 6px;
        display: block;
        color: #34495e;
    }

    input[type="file"] {
        width: 100%;
        padding: 10px;
        border: 2px dashed #b0bec5;
        background: #f8f9fa;
        border-radius: 8px;
        cursor: pointer;
        transition: 0.2s;
    }

    input[type="file"]:hover {
        border-color: #3498db;
    }

    button {
        padding: 12px 20px;
        border: none;
        border-radius: 8px;
        font-size: 16px;
        cursor: pointer;
        width: 100%;
        transition: 0.2s ease;
    }

    #submitBtn {
        background: #27ae60;
        color: white;
        font-weight: bold;
    }

    #submitBtn:hover {
        background: #229954;
    }

    #cancelBtn {
        background: #e74c3c;
        margin-top: 10px;
        color: white;
        font-weight: bold;
        display: none;
    }

    #cancelBtn:hover {
        background: #c0392b;
    }

    /* Progress Box */
    #loading {
        display: none;
        margin-top: 25px;
        text-align: center;
    }

    .progress-container {
        width: 100%;
        background: #e0e0e0;
        border-radius: 50px;
        overflow: hidden;
        height: 28px;
        margin-bottom: 10px;
    }

    .progress-bar {
        width: 0%;
        height: 100%;
        background: linear-gradient(90deg, #2ecc71, #27ae60);
        text-align: center;
        line-height: 28px;
        color: white;
        font-weight: bold;
        transition: width 0.4s ease;
    }

    .progress-text {
        margin-top: 5px;
        font-size: 15px;
        color: #2c3e50;
        font-weight: bold;
    }

    /* Modal */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.45);
        z-index: 1000;
        justify-content: center;
        align-items: center;
        padding: 20px;
    }

    .modal-content {
        background: white;
        padding: 30px 25px;
        border-radius: 12px;
        max-width: 480px;
        width: 100%;
        text-align: center;
        box-shadow: 0 4px 25px rgba(0,0,0,0.15);
        animation: popIn 0.3s ease;
    }

    @keyframes popIn {
        from { transform: scale(0.85); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }

    #messageText {
        font-size: 18px;
        margin-bottom: 20px;
    }

    #closeModal {
        background: #3498db;
        color: white;
        font-weight: bold;
    }

    #closeModal:hover {
        background: #2e86c1;
    }

    .success { color: #27ae60 !important; }
    .error { color: #e74c3c !important; }
    .info { color: #3498db !important; }
</style>
</head>
<body>
  <div class="container">
    <h1>RSBSA Data Import System</h1>

    <div class="file-requirements">
        <h3>File Requirements:</h3>
        <ul>
            <li>Tab-delimited or CSV format</li>
            <li>Columns must be in this order: <strong>RSBSA No | Control No | First Name | Middle Name | Last Name | Ext Name | BGY | Municipality | Province | Birthday | Gender | Contact | Crop Name | Crop Area | Farmer | Farmworker | Fisherfolk | Agency | Farm Type | Date Created | Marked Status | Date Updated</strong></li>
            <li>First row will be skipped (header row)</li>
        </ul>
    </div>

    <form id="importForm" enctype="multipart/form-data">
        <div class="form-group">
            <label for="data_file">Select RSBSA Data File:</label>
            <input type="file" name="data_file" id="data_file" accept=".csv,.txt" required>
        </div>
        <button type="submit" id="submitBtn">Import Data</button>
    </form>

    <div id="loading">
        <div class="progress-container">
            <div id="progressBar" class="progress-bar">0%</div>
        </div>
        <div id="progressText" class="progress-text">Ready to import</div>
        <button id="cancelBtn">Cancel Import</button>
    </div>
</div>

<div id="messageModal" class="modal">
    <div class="modal-content">
        <p id="messageText"></p>
        <button id="closeModal">OK</button>
    </div>
</div>

<script>
const importForm = document.getElementById('importForm');
const loadingElement = document.getElementById('loading');
const progressBar = document.getElementById('progressBar');
const progressText = document.getElementById('progressText');
const cancelBtn = document.getElementById('cancelBtn');
const submitBtn = document.getElementById('submitBtn');

let importInProgress = false;
let progressInterval;

// Submit handler
importForm.addEventListener('submit', function(e){
    e.preventDefault();
    if(importInProgress) return;

    submitBtn.disabled = true;
    loadingElement.style.display = 'block';
    cancelBtn.style.display = 'inline-block';
    progressBar.style.width = '0%';
    progressBar.textContent = '0%';
    progressText.textContent = 'Starting import...';
    importInProgress = true;

    progressInterval = setInterval(checkProgress, 500);

    const formData = new FormData(this);

    fetch('', { method:'POST', body:formData })
    .then(r=>r.json())
    .then(data=>{
        clearInterval(progressInterval);
        handleCompletion(data);
    })
    .catch(err=>{
        clearInterval(progressInterval);
        handleError(err);
    });
});

// Cancel handler
cancelBtn.addEventListener('click', function(){
    if(!importInProgress) return;

    progressText.textContent = 'Cancelling...';
    cancelBtn.disabled = true;

    fetch('', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'cancel_import=true'})
    .then(r=>r.json())
    .then(data=>{
        if(data.status==='cancelling'){
            let checkCancelInterval = setInterval(()=>{
                fetch('?check_progress=true')
                .then(r=>r.json())
                .then(d=>{
                    progressBar.style.width = d.progress+'%';
                    progressBar.textContent = d.progress+'%';
                    progressText.textContent = d.message;
                    if(d.status==='cancelled'){
                        clearInterval(checkCancelInterval);
                        setTimeout(()=>{
                            loadingElement.style.display='none';
                            cancelBtn.style.display='none';
                            submitBtn.disabled=false;
                            importInProgress=false;
                        },1000);
                    }
                });
            },500);
        }
    });
});

// Progress checker
function checkProgress(){
    fetch('?check_progress=true')
    .then(r=>r.json())
    .then(data=>{
        if(data.status==='processing' || data.status==='complete'){
            progressBar.style.width = data.progress+'%';
            progressBar.textContent = data.progress+'%';
            progressText.textContent = data.message;
            if(data.status==='complete'){
                clearInterval(progressInterval);
            }
        }
    });
}

// Completion
function handleCompletion(data){
    progressBar.style.width='100%';
    progressBar.textContent='100%';
    progressText.textContent='Import complete!';

    setTimeout(()=>{
        loadingElement.style.display='none';
        cancelBtn.style.display='none';
        submitBtn.disabled=false;
        importInProgress=false;

        const modal = document.getElementById('messageModal');
        const messageText = document.getElementById('messageText');
        messageText.textContent = data.message;
        messageText.className = data.status;
        modal.style.display='flex';

        if(data.status==='success') importForm.reset();
    },500);
}

// Error
function handleError(error){
    loadingElement.style.display='none';
    cancelBtn.style.display='none';
    submitBtn.disabled=false;
    importInProgress=false;

    const modal = document.getElementById('messageModal');
    const messageText = document.getElementById('messageText');
    messageText.textContent = 'Error: '+(error.message||'Failed to process file');
    messageText.className='error';
    modal.style.display='flex';
}

// Modal close
document.getElementById('closeModal').addEventListener('click', function(){
    document.getElementById('messageModal').style.display='none';
});
    </script>
