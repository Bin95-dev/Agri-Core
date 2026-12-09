<?php
require __DIR__ . '/../../config/database.php';
// Get selected farmer IDs
$farmer_ids = isset($_GET['farmers']) ? explode(',', $_GET['farmers']) : [];
$selected_seed = '';
$distribution_date = date('Y-m-d');
$quantity = 1;
$remarks = '';

// Get available seed stocks
$seed_stocks = [];
try {
    $seed_stocks = $conn->query("SELECT id, commodity, seed_type, stock_quantity 
                               FROM seed_stocks 
                               WHERE stock_quantity > 0 
                               ORDER BY commodity, seed_type")->fetch_all(MYSQLI_ASSOC);
} catch (Exception $e) {
    $error = "Error loading seed stocks: " . $e->getMessage();
}

// Get farmer details for the selected farmers
$selected_farmers = [];
if (!empty($farmer_ids)) {
    $placeholders = implode(',', array_fill(0, count($farmer_ids), '?'));
    $stmt = $conn->prepare("SELECT id, rsbsa_no, CONCAT(first_name, ' ', last_name) AS name 
                          FROM rsbsa_list 
                          WHERE id IN ($placeholders)");
    $stmt->bind_param(str_repeat('i', count($farmer_ids)), ...$farmer_ids);
    $stmt->execute();
    $result = $stmt->get_result();
    $selected_farmers = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['distribute'])) {
    $selected_seed = filter_input(INPUT_POST, 'seed_id', FILTER_VALIDATE_INT);
    $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $distribution_date = filter_input(INPUT_POST, 'distribution_date', FILTER_SANITIZE_STRING);
    $remarks = filter_input(INPUT_POST, 'remarks', FILTER_SANITIZE_STRING);
    
    if ($selected_seed && $quantity && $distribution_date && !empty($selected_farmers)) {
        $conn->begin_transaction();
        
        try {
            // 1. Check available stock
            $stmt = $conn->prepare("SELECT stock_quantity FROM seed_stocks WHERE id = ? FOR UPDATE");
            $stmt->bind_param("i", $selected_seed);
            $stmt->execute();
            $stock = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            
            $total_needed = $quantity * count($selected_farmers);
            
            if ($stock['stock_quantity'] < $total_needed) {
                throw new Exception("Insufficient stock. Available: {$stock['stock_quantity']}, Needed: $total_needed");
            }
            
            // 2. Record distributions
            $dist_stmt = $conn->prepare("INSERT INTO seed_distribution 
                                       (farmer_id, rsbsa_no, quantity, seed_type, Commodity, distribution_date, remarks) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            $seed_info = null;
            foreach ($seed_stocks as $seed) {
                if ($seed['id'] == $selected_seed) {
                    $seed_info = $seed;
                    break;
                }
            }
            
            foreach ($selected_farmers as $farmer) {
                $dist_stmt->bind_param(
                    "isissis",
                    $farmer['id'],
                    $farmer['rsbsa_no'],
                    $quantity,
                    $seed_info['seed_type'],
                    $seed_info['commodity'],
                    $distribution_date,
                    $remarks
                );
                $dist_stmt->execute();
            }
            $dist_stmt->close();
            
            // 3. Update stock
            $new_stock = $stock['stock_quantity'] - $total_needed;
            $update_stmt = $conn->prepare("UPDATE seed_stocks SET stock_quantity = ? WHERE id = ?");
            $update_stmt->bind_param("ii", $new_stock, $selected_seed);
            $update_stmt->execute();
            $update_stmt->close();
            
            $conn->commit();
            
            // Redirect to success page
            header("Location: distribution_success.php?distributed=$total_needed&seed={$seed_info['seed_type']}&farmers=" . count($selected_farmers));
            exit();
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Distribution failed: " . $e->getMessage();
        }
    } else {
        $error = "Please fill all required fields correctly";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Distribute Seeds</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 0; padding: 20px; background-color: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 1px solid #eee; padding-bottom: 10px; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        select, input[type="text"], input[type="number"], input[type="date"], textarea { 
            width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; 
        }
        button, .btn { 
            background-color: #4CAF50; color: white; padding: 10px 15px; border: none; 
            border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; 
        }
        button:hover, .btn:hover { background-color: #45a049; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .error { color: red; margin-bottom: 15px; }
        .back-link { display: inline-block; margin-bottom: 20px; color: #333; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .summary { background: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <a href="farmer_search.php" class="back-link">← Back to Farmer Search</a>
        <h1>Distribute Seeds</h1>
        
        <?php if (isset($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        
        <?php if (empty($selected_farmers)): ?>
            <p>No farmers selected for distribution.</p>
            <a href="farmer_search.php" class="btn">Select Farmers</a>
        <?php else: ?>
            <div class="summary">
                <h3>Distribution Summary</h3>
                <p><strong>Number of Farmers:</strong> <?= count($selected_farmers) ?></p>
                <p><strong>Total Seeds Needed:</strong> <span id="total-seeds"><?= count($selected_farmers) ?></span> (<?= count($selected_farmers) ?> farmers × <span id="quantity-display">1</span> bag each)</p>
                
                <table>
                    <thead>
                        <tr>
                            <th>RSBSA No</th>
                            <th>Farmer Name</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($selected_farmers as $farmer): ?>
                        <tr>
                            <td><?= htmlspecialchars($farmer['rsbsa_no']) ?></td>
                            <td><?= htmlspecialchars($farmer['name']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <form method="post" action="">
                <div class="form-group">
                    <label for="seed_id">Seed Type:</label>
                    <select name="seed_id" id="seed_id" required>
                        <option value="">Select Seed Type</option>
                        <?php foreach ($seed_stocks as $seed): ?>
                            <option value="<?= $seed['id'] ?>" 
                                <?= ($selected_seed == $seed['id']) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($seed['commodity']) ?> - <?= htmlspecialchars($seed['seed_type']) ?> 
                                (Available: <?= $seed['stock_quantity'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="quantity">Quantity per Farmer (bags):</label>
                    <input type="number" name="quantity" id="quantity" min="1" required>
                </div>
                
                <div class="form-group">
                    <label for="distribution_date">Distribution Date:</label>
                    <input type="date" name="distribution_date" id="distribution_date" 
                            required>
                </div>
                
                <div class="form-group">
                    <label for="remarks">Remarks:</label>
                    <textarea name="remarks" id="remarks" rows="3"><?= htmlspecialchars($remarks) ?></textarea>
                </div>
                
                <button type="submit" name="distribute">Confirm Distribution</button>
            </form>
            
            <script>
                // Update total seeds needed when quantity changes
                document.getElementById('quantity').addEventListener('input', function() {
                    const quantity = this.value;
                    const farmerCount = <?= count($selected_farmers) ?>;
                    document.getElementById('quantity-display').textContent = quantity;
                    document.getElementById('total-seeds').textContent = quantity * farmerCount;
                });
            </script>
        <?php endif; ?>
    </div>
</body>
</html>