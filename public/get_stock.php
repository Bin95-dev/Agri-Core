<?php
session_start();
require __DIR__ . '/../config/database.php';

header('Content-Type: application/json');

try {
    $id = $_GET['id'] ?? null;
    $edit_mode = isset($_GET['edit']);
    
    if (!$id || !is_numeric($id)) {
        throw new Exception('Invalid stock ID');
    }

    // Fetch stock data
    $stmt = $pdo->prepare("
        SELECT id, commodity, seed_type, stock_quantity, 
               DATE_FORMAT(created_at, '%M %d, %Y at %H:%i') as created_at,
               DATE_FORMAT(updated_at, '%M %d, %Y at %H:%i') as updated_at
        FROM seed_stocks 
        WHERE id = ?
    ");
    $stmt->execute([$id]);
    $stock = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$stock) {
        throw new Exception('Stock record not found');
    }

    if ($edit_mode) {
        // Return JSON for edit form
        echo json_encode([
            'success' => true,
            'id' => $stock['id'],
            'commodity' => $stock['commodity'],
            'seed_type' => $stock['seed_type'],
            'stock_quantity' => $stock['stock_quantity']
        ]);
    } else {
        // Return HTML for view modal
        $html = '
        <div class="row">
            <div class="col-md-6">
                <strong>Commodity:</strong>
            </div>
            <div class="col-md-6">
                ' . htmlspecialchars($stock['commodity']) . '
            </div>
        </div>
        <div class="row mt-2">
            <div class="col-md-6">
                <strong>Seed Type:</strong>
            </div>
            <div class="col-md-6">
                ' . htmlspecialchars($stock['seed_type']) . '
            </div>
        </div>
        <div class="row mt-2">
            <div class="col-md-6">
                <strong>Stock Quantity:</strong>
            </div>
            <div class="col-md-6">
                <span class="badge bg-' . ($stock['stock_quantity'] > 0 ? 'success' : 'danger') . '">
                    ' . $stock['stock_quantity'] . '
                </span>
            </div>
        </div>
        <div class="row mt-2">
            <div class="col-md-6">
                <strong>Created:</strong>
            </div>
            <div class="col-md-6">
                ' . $stock['created_at'] . '
            </div>
        </div>';
        
        if ($stock['updated_at'] && $stock['updated_at'] != $stock['created_at']) {
            $html .= '
            <div class="row mt-2">
                <div class="col-md-6">
                    <strong>Last Updated:</strong>
                </div>
                <div class="col-md-6">
                    ' . $stock['updated_at'] . '
                </div>
            </div>';
        }
        
        echo $html;
    }

} catch (Exception $e) {
    if ($edit_mode) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    } else {
        echo '<div class="alert alert-danger">' . $e->getMessage() . '</div>';
    }
}
?>