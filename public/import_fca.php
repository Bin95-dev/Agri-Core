<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
$db_host = 'localhost';
$db_name = 'agri';
$db_user = 'root';
$db_pass = '';

// Create database connection
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create table if not exists
    // $pdo->exec("CREATE TABLE IF NOT EXISTS rsbsa_records (
    //     id INT AUTO_INCREMENT PRIMARY KEY,
    //     rsbsa_no VARCHAR(20) NOT NULL,
    //     last_name VARCHAR(100) NOT NULL,
    //     first_name VARCHAR(100) NOT NULL,
    //     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    //     UNIQUE KEY (rsbsa_no)
    // )");
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    session_start();
    $_SESSION['import_progress'] = ['status' => 'processing', 'progress' => 0, 'message' => 'Starting import...'];
    session_write_close();

    try {
        // Validate file upload
        if (!isset($_FILES['data_file']) || $_FILES['data_file']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Please upload a valid file.');
        }
        
        $file = $_FILES['data_file'];
        $tmp_path = $file['tmp_name'];
        
        // Validate file type
        $allowed_types = ['text/csv', 'text/plain', 'application/vnd.ms-excel'];
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Only CSV or tab-delimited text files are allowed.');
        }
        
        // Process the file
        if (($handle = fopen($tmp_path, 'r')) !== FALSE) {
            $imported_rows = 0;
            $skipped_rows = 0;
            $total_rows = count(file($tmp_path)) - 1; // Exclude header
            
            // Detect delimiter
            $firstLine = fgets($handle);
            $delimiter = (strpos($firstLine, "\t") !== false) ? "\t" : ",";
            rewind($handle);
            
            // Prepare SQL
            $stmt = $pdo->prepare("INSERT INTO fca_tbl
                                 (PROVINCE, PROGRAM, ITEM_DESCRIPTION,QTY,NAME_OF_COOP,BARANGAY,MUNICIPALITY,ADDRESS,SOURCE_OF_FUND) 
                                 VALUES (:province, :program, :item, :qty, :fca, :brgy, :mun, :add, :fund)");
            
            // Skip header
            fgetcsv($handle, 0, $delimiter);
            
            $current_row = 0;
            while (($data = fgetcsv($handle, 0, $delimiter)) !== FALSE) {
                $current_row++;
                $progress = round(($current_row / $total_rows) * 90); // 90% for processing
                
                session_start();
                if (isset($_SESSION['cancel_import']) && $_SESSION['cancel_import']) {
                    fclose($handle);
                    session_destroy();
                    exit(json_encode(['status' => 'cancelled', 'message' => 'Import cancelled by user']));
                }
                
                $_SESSION['import_progress'] = [
                    'status' => 'processing',
                    'progress' => $progress,
                    'message' => "Processing row $current_row/$total_rows"
                ];
                session_write_close();
                
                // Skip empty rows
                if (count($data) < 3 || empty($data[0])) {
                    $skipped_rows++;
                    continue;
                }
                
                // Clean data
                $province = trim($data[0]);
                $program = trim($data[1]);
                $item = trim($data[2]);
                $qty = trim($data[3]);
                $fca = trim($data[4]);
                $brgy = trim($data[5]);
                $mun = trim($data[6]);
                $add = trim($data[7]);
                $fund = trim($data[8]);
                  

                
                // Insert into database
                try {
                    $stmt->execute([
                        ':province' => $province,
                        ':program' => $program,
                        ':item' => $item,
                        ':qty' => $qty,
                        ':fca' => $fca,
                        ':brgy' => $brgy,
                        ':mun' => $mun,
                        ':add' => $add,
                        ':fund' => $fund,
                        
                    ]);
                    $imported_rows++;
                } catch (PDOException $e) {
                    $skipped_rows++;
                }
            }
            
            fclose($handle);
            
            if ($imported_rows === 0) {
                throw new Exception('No valid records found. Check file format.');
            }
            
            // Final progress update
            session_start();
            $_SESSION['import_progress'] = [
                'status' => 'complete',
                'progress' => 100,
                'message' => "Imported $imported_rows records"
            ];
            session_write_close();
            
            echo json_encode([
                'status' => 'success',
                'message' => "Successfully imported $imported_rows records!" . 
                            ($skipped_rows > 0 ? " $skipped_rows skipped." : "")
            ]);
            exit;
        } else {
            throw new Exception('Could not open the uploaded file.');
        }
    } catch (Exception $e) {
        echo json_encode([
            'status' => 'error',
            'message' => $e->getMessage()
        ]);
        exit;
    }
}

// Progress check endpoint
if (isset($_GET['check_progress'])) {
    session_start();
    echo json_encode($_SESSION['import_progress'] ?? ['status' => 'idle']);
    session_write_close();
    exit;
}

// Cancel import endpoint
if (isset($_POST['cancel_import'])) {
    session_start();
    $_SESSION['cancel_import'] = true;
    session_write_close();
    exit(json_encode(['status' => 'cancelling']));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RSBSA Data Import</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            line-height: 1.6;
        }
        .container {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        .file-requirements {
            background: #e8f4fc;
            padding: 15px;
            border-left: 4px solid #3498db;
            margin-bottom: 20px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input[type="file"] {
            width: 100%;
            padding: 8px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        button {
            background: #27ae60;
            color: white;
            border: none;
            padding: 10px 15px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background: #2ecc71;
        }
        #loading {
            display: none;
            margin: 20px 0;
            width: 100%;
        }
        .progress-container {
            width: 100%;
            background-color: #f1f1f1;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .progress-bar {
            width: 0%;
            height: 30px;
            background-color: #4CAF50;
            border-radius: 5px;
            text-align: center;
            line-height: 30px;
            color: white;
            transition: width 0.3s;
        }
        .progress-text {
            text-align: center;
            font-weight: bold;
            margin-top: 5px;
        }
        #cancelBtn {
            background: #e74c3c;
            margin-top: 10px;
            display: none;
        }
        #cancelBtn:hover {
            background: #c0392b;
        }
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            background-color: white;
            padding: 25px;
            border-radius: 8px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 0 20px rgba(0,0,0,0.2);
        }
        .success {
            color: #27ae60;
            font-weight: bold;
        }
        .error {
            color: #e74c3c;
            font-weight: bold;
        }
        .info {
            color: #3498db;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Import Cooperative listing</h1>
        
        <div class="file-requirements">
            <h3>File Requirements:</h3>
            <ul>
                <li>Tab-delimited or CSV format</li>
                <li>Columns must be in this order: <strong>Province | Program | item | quantity | fca | barangay | municipality | address | source |</strong></li>
                <li>First row will be skipped (header row)</li>
            </ul>
        </div>
        
        <form id="importForm" enctype="multipart/form-data">
            <div class="form-group">
                <label for="data_file">Select FCA Data File:</label>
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
        
        // Track import state
        let importInProgress = false;
        let progressInterval;
        
        // Form submission handler
        importForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            if (importInProgress) return;
            
            // UI Setup
            submitBtn.disabled = true;
            loadingElement.style.display = 'block';
            cancelBtn.style.display = 'inline-block';
            progressBar.style.width = '0%';
            progressBar.textContent = '0%';
            progressText.textContent = 'Starting import...';
            importInProgress = true;
            
            // Start progress checker
            progressInterval = setInterval(checkProgress, 500);
            
            // Submit form data
            const formData = new FormData(this);
            
            fetch('', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                if (!response.ok) throw new Error('Network error');
                return response.json();
            })
            .then(data => {
                clearInterval(progressInterval);
                handleCompletion(data);
            })
            .catch(error => {
                clearInterval(progressInterval);
                handleError(error);
            });
        });
        
        // Cancel button handler
        cancelBtn.addEventListener('click', function() {
            if (!importInProgress) return;
            
            progressText.textContent = 'Cancelling...';
            cancelBtn.disabled = true;
            
            fetch('', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'cancel_import=true'
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'cancelled') {
                    progressText.textContent = 'Import cancelled';
                    setTimeout(() => {
                        loadingElement.style.display = 'none';
                        cancelBtn.style.display = 'none';
                        submitBtn.disabled = false;
                        importInProgress = false;
                    }, 1500);
                }
            });
        });
        
        // Progress checker
        function checkProgress() {
            fetch('?check_progress=true')
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'processing' || data.status === 'complete') {
                        progressBar.style.width = data.progress + '%';
                        progressBar.textContent = data.progress + '%';
                        progressText.textContent = data.message;
                        
                        if (data.status === 'complete') {
                            clearInterval(progressInterval);
                        }
                    }
                });
        }
        
        // Handle successful completion
        function handleCompletion(data) {
            progressBar.style.width = '100%';
            progressBar.textContent = '100%';
            progressText.textContent = 'Import complete!';
            
            setTimeout(() => {
                loadingElement.style.display = 'none';
                cancelBtn.style.display = 'none';
                submitBtn.disabled = false;
                importInProgress = false;
                
                // Show result message
                const modal = document.getElementById('messageModal');
                const messageText = document.getElementById('messageText');
                
                messageText.textContent = data.message;
                messageText.className = data.status;
                
                modal.style.display = 'flex';
                
                // Reset form if successful
                if (data.status === 'success') {
                    importForm.reset();
                }
            }, 500);
        }
        
        // Handle errors
        function handleError(error) {
            loadingElement.style.display = 'none';
            cancelBtn.style.display = 'none';
            submitBtn.disabled = false;
            importInProgress = false;
            
            const modal = document.getElementById('messageModal');
            const messageText = document.getElementById('messageText');
            
            messageText.textContent = 'Error: ' + (error.message || 'Failed to process file');
            messageText.className = 'error';
            
            modal.style.display = 'flex';
        }
        
        // Modal close handler
        document.getElementById('closeModal').addEventListener('click', function() {
            document.getElementById('messageModal').style.display = 'none';
        });
    </script>
</body>
</html>