<?php
// Database configuration and connection (same as before)
$db_host = 'localhost';
$db_name = 'agri';
$db_user = 'root';
$db_pass = '';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}

// Handle file upload and import (same as before)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['data_file'])) {
    // ... [keep your existing import code] ...
}

// Get list of imported files
$imported_files = [];
$stmt = $pdo->query("SELECT DISTINCT SOURCE_OF_FUND, COUNT(*) as count, MAX(created_at) as last_import 
                     FROM fca_tbl GROUP BY SOURCE_OF_FUND ORDER BY last_import DESC");
$imported_files = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get data for selected file
$file_data = [];
$selected_file = $_GET['file'] ?? '';
if ($selected_file) {
    $stmt = $pdo->prepare("SELECT * FROM fca_tbl WHERE SOURCE_OF_FUND = ? ORDER BY created_at DESC");
    $stmt->execute([$selected_file]);
    $file_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agricultural Beneficiaries Viewer</title>
    <style>
        /* [Keep all your existing styles] */
        
        /* New styles for file browser */
        .file-browser {
            display: flex;
            margin-top: 30px;
            border: 1px solid #ddd;
            border-radius: 5px;
            overflow: hidden;
        }
        .file-list {
            width: 250px;
            background: #f8f9fa;
            border-right: 1px solid #ddd;
            overflow-y: auto;
            max-height: 500px;
        }
        .file-item {
            padding: 12px 15px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background 0.2s;
        }
        .file-item:hover {
            background: #e9f7ef;
        }
        .file-item.active {
            background: #d4edda;
            font-weight: bold;
        }
        .file-item .file-name {
            font-weight: bold;
            margin-bottom: 3px;
        }
        .file-item .file-meta {
            font-size: 12px;
            color: #6c757d;
        }
        .data-preview {
            flex: 1;
            padding: 15px;
            overflow-x: auto;
        }
        .no-file-selected {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 200px;
            color: #6c757d;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Agricultural Beneficiaries System</h1>
        
        <!-- Import Form -->
        <div class="file-requirements">
            <h3>Import New Data:</h3>
            <form id="importForm" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="data_file">Select Data File:</label>
                    <input type="file" name="data_file" id="data_file" accept=".csv,.txt,.tsv" required>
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
        
        <!-- File Browser -->
        <div class="file-browser">
            <div class="file-list">
                <h3 style="padding: 15px; margin: 0; border-bottom: 1px solid #ddd;">Imported Files</h3>
                <?php if (empty($imported_files)): ?>
                    <div class="file-item">No imports yet</div>
                <?php else: ?>
                    <?php foreach ($imported_files as $file): ?>
                        <div class="file-item <?= $selected_file === $file['SOURCE_OF_FUND'] ? 'active' : '' ?>"
                             onclick="window.location.href='?file=<?= urlencode($file['SOURCE_OF_FUND']) ?>'">
                            <div class="file-name"><?= htmlspecialchars($file['SOURCE_OF_FUND']) ?></div>
                            <div class="file-meta">
                                <?= $file['count'] ?> records • 
                                <?= date('M d, Y', strtotime($file['last_import'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <div class="data-preview">
                <?php if ($selected_file): ?>
                    <h3>Viewing: <?= htmlspecialchars($selected_file) ?></h3>
                    <p><?= count($file_data) ?> records found</p>
                    
                    <table>
                        <thead>
                            <tr>
                                <th>Province</th>
                                <th>Program</th>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Beneficiary</th>
                                <th>Barangay</th>
                                <th>Municipality</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($file_data as $row): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['PROVINCE']) ?></td>
                                    <td><?= htmlspecialchars($row['PROGRAM']) ?></td>
                                    <td><?= htmlspecialchars($row['ITEM_DESCRIPTION']) ?></td>
                                    <td><?= htmlspecialchars($row['QTY']) ?></td>
                                    <td><?= htmlspecialchars($row['NAME_OF_COOP']) ?></td>
                                    <td><?= htmlspecialchars($row['BARANGAY']) ?></td>
                                    <td><?= htmlspecialchars($row['MUNICIPALITY']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-file-selected">
                        <?= empty($imported_files) ? 'Import a file to begin' : 'Select a file from the list' ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- [Keep your existing modal] -->
    
    <script>
        // [Keep all your existing JavaScript]
        
        // Auto-refresh file list after import
        function handleCompletion(data) {
            // ... existing completion code ...
            
            // Refresh the page to show new import
            if (data.status === 'success') {
                setTimeout(() => {
                    window.location.reload();
                }, 1500);
            }
        }
    </script>
</body>
</html>