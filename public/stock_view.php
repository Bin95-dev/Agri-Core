<?php
require __DIR__ . '/../config/database.php';

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM seed_stocks  WHERE id = ?");
        $stmt->execute([$id]);
        $seed = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($seed) {
            $stockClass = $seed['stock_quantity'] < 100 ? 'stock-low' : 'stock-adequate';
            echo "
            <div class='seed-details'>
                <div class='detail-item'>
                    <strong>ID:</strong> {$seed['id']}
                </div>
                <div class='detail-item'>
                    <strong>Commodity:</strong> {$seed['commodity']}
                </div>
                <div class='detail-item'>
                    <strong>Seed Type:</strong> {$seed['seed_type']}
                </div>
                <div class='detail-item'>
                    <strong>Stock Quantity:</strong> 
                    <span class='$stockClass'>{$seed['stock_quantity']} bags</span>
                </div>
                <div class='detail-item'>
                    <strong>Last Updated:</strong> " . date('M j, Y g:i A', strtotime($seed['created_at'])) . "
                </div>
                <div class='detail-item'>
                    <strong>Status:</strong> 
                    <span class='$stockClass'>" . ($seed['stock_quantity'] < 100 ? 'Low Stock' : 'Adequate Stock') . "</span>
                </div>
            </div>
            <style>
                .seed-details { margin: 20px 0; }
                .detail-item { 
                    padding: 10px 0; 
                    border-bottom: 1px solid #ecf0f1; 
                    font-size: 16px;
                }
                .detail-item:last-child { border-bottom: none; }
            </style>";
        } else {
            echo "<p>Seed not found.</p>";
        }
    } catch(PDOException $e) {
        echo "<p>Error loading seed details: " . $e->getMessage() . "</p>";
    }
} else {
    echo "<p>No seed ID provided.</p>";
}
?>