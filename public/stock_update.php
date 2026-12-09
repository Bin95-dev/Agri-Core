<?php
require __DIR__ . '/../config/database.php';

$seed = null;
if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $stmt = $pdo->prepare("SELECT * FROM seed_stocks  WHERE id = ?");
    $stmt->execute([$id]);
    $seed = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (!$seed) {
    header('Location: stock_list.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Seed - Inventory Management</title>
    <style>
        /* Reuse styles from index.php */
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f5f5f5; color: #333; }
        .container { max-width: 600px; margin: 50px auto; padding: 20px; }
        .header { text-align: center; margin-bottom: 30px; }
        .form-container { background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #2c3e50; }
        .form-group input { width: 100%; padding: 10px; border: 2px solid #ecf0f1; border-radius: 5px; font-size: 14px; }
        .form-group input:focus { outline: none; border-color: #3498db; }
        .form-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 30px; }
        .btn { padding: 10px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; display: inline-block; }
        .btn-primary { background-color: #3498db; color: white; }
        .btn-cancel { background-color: #95a5a6; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Edit Seed</h1>
        </div>
        
        <div class="form-container">
            <form action="stock_save.php" method="POST">
                <input type="hidden" name="id" value="<?php echo $seed['id']; ?>">
                
                <div class="form-group">
                    <label for="commodity">Commodity:</label>
                    <input type="text" id="commodity" name="commodity" value="<?php echo htmlspecialchars($seed['commodity']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="seed_type">Seed Type:</label>
                    <input type="text" id="seed_type" name="seed_type" value="<?php echo htmlspecialchars($seed['seed_type']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="stock_quantity">Stock Quantity (bags):</label>
                    <input type="number" id="stock_quantity" name="stock_quantity" value="<?php echo $seed['stock_quantity']; ?>" min="0" required>
                </div>
                
                <div class="form-actions">
                    <a href="index.php" class="btn btn-cancel">Cancel</a>
                    <button type="submit" class="btn btn-primary">Update Seed</button>
                </div>
            </form>
        </div>
    </div>
</body>
</html>