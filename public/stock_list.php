<?php
session_start();
include __DIR__ . '/../includes/header.php';
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
?>

<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background-color: #f8f9fa;
    color: #333;
    margin: 0;
    padding: 0;
}

.container {
    max-width: 1200px;
    margin: 40px auto;
    padding: 0 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
}

.header h1 {
    font-size: 2rem;
    color: #1c6905ff;
}

.btn {
    padding: 8px 18px;
    font-size: 14px;
    border-radius: 5px;
    border: none;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.3s ease;
}

.btn-primary {
    background-color: #3498db;
    color: white;
}
.btn-primary:hover {
    background-color: #2980b9;
}

.btn-view { background-color: #27ae60; color: #fff; }
.btn-edit { background-color: #f39c12; color: #fff; }
.btn-delete { background-color: #e74c3c; color: #fff; }

.card {
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.1);
    padding: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th, td {
    padding: 12px 15px;
    text-align: left;
    border-bottom: 1px solid #dee2e6;
}

th {
    background-color: #838685ff;
    color: white;
}

tr:hover {
    background-color: #f1f3f6;
}

.actions {
    display: flex;
    gap: 5px;
}

.stock-low { color: #e74c3c; font-weight: bold; }
.stock-adequate { color: #27ae60; }

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0; top: 0;
    width: 100%; height: 100%;
    background-color: rgba(0,0,0,0.5);
}

.modal-content {
    background-color: white;
    margin: 5% auto;
    padding: 25px;
    border-radius: 10px;
    width: 90%;
    max-width: 500px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
}

.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.modal-header h2 { margin: 0; color: #d4d4d4ff; }
.close { cursor: pointer; font-size: 28px; color: #aaa; }
.close:hover { color: #333; }

.form-group { margin-bottom: 15px; }
.form-group label { font-weight: 600; margin-bottom: 5px; display: block; }
.form-group input, .form-group select {
    width: 100%; padding: 10px; border-radius: 5px; border: 1px solid #ced4da;
}
.form-group input:focus, .form-group select:focus { border-color: #3498db; outline: none; }

.modal-footer {
    display: flex;
    justify-content: flex-end;
    gap: 10px;
    margin-top: 20px;
}

.btn-cancel { background-color: #95a5a6; color: white; }
.btn-cancel:hover { background-color: #7f8c8d; }

</style>

<div class="container">
    <div class="header">
        <h1>🌱 Seed Inventory Management</h1>
        <button class="btn btn-success" onclick="openAddModal()">Add New Seed</button>
    </div>

    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Commodity</th>
                    <th>Seed Type</th>
                    <th>Stock Quantity</th>
                    <th>Last Updated</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php
            try {
                $stmt = $pdo->query("SELECT * FROM seed_stocks ORDER BY created_at DESC");
                $seeds = $stmt->fetchAll(PDO::FETCH_ASSOC);
                if (empty($seeds)) {
                    echo '<tr><td colspan="6" style="text-align:center;">No seeds found in inventory.</td></tr>';
                } else {
                    foreach ($seeds as $seed) {
                        $stockClass = $seed['stock_quantity'] < 100 ? 'stock-low' : 'stock-adequate';
                        echo "<tr>
                            <td>{$seed['id']}</td>
                            <td>{$seed['commodity']}</td>
                            <td>{$seed['seed_type']}</td>
                            <td class='$stockClass'>{$seed['stock_quantity']} bags</td>
                            <td>".date('M j, Y g:i A', strtotime($seed['created_at']))."</td>
                            <td class='actions'>
                                <button class='btn btn-view' onclick='viewSeed({$seed['id']})'>View</button>
                                <button class='btn btn-edit' onclick='editSeed({$seed['id']})'>Edit</button>
                                <button class='btn btn-delete' onclick='deleteSeed({$seed['id']})'>Delete</button>
                            </td>
                        </tr>";
                    }
                }
            } catch(PDOException $e) {
                echo '<tr><td colspan="6" style="text-align:center; color:red;">Error loading data: '.$e->getMessage().'</td></tr>';
            }
            ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="seedModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Add New Seed</h2>
            <span class="close" onclick="closeModal()">&times;</span>
        </div>
        <form id="seedForm" action="stock_save.php" method="POST">
            <input type="hidden" id="seedId" name="id" value="">
            <div class="form-group">
                <label for="commodity">Commodity:</label>
                <input type="text" id="commodity" name="commodity" required>
            </div>
            <div class="form-group">
                <label for="seed_type">Seed Type:</label>
                <input type="text" id="seed_type" name="seed_type" required>
            </div>
            <div class="form-group">
                <label for="stock_quantity">Stock Quantity (bags):</label>
                <input type="number" id="stock_quantity" name="stock_quantity" min="0" required>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Seed</button>
            </div>
        </form>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2>Seed Details</h2>
            <span class="close" onclick="closeViewModal()">&times;</span>
        </div>
        <div id="viewContent"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-cancel" onclick="closeViewModal()">Close</button>
        </div>
    </div>
</div>

<script>
function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Seed';
    document.getElementById('seedForm').reset();
    document.getElementById('seedId').value = '';
    document.getElementById('seedModal').style.display = 'block';
}
function closeModal() { document.getElementById('seedModal').style.display = 'none'; }
function closeViewModal() { document.getElementById('viewModal').style.display = 'none'; }

window.onclick = function(event) {
    if (event.target === document.getElementById('seedModal')) closeModal();
    if (event.target === document.getElementById('viewModal')) closeViewModal();
}

function editSeed(id) { window.location.href = 'stock_update.php?id=' + id; }
function viewSeed(id) {
    fetch('stock_view.php?id=' + id)
        .then(res => res.text())
        .then(data => {
            document.getElementById('viewContent').innerHTML = data;
            document.getElementById('viewModal').style.display = 'block';
        });
}
function deleteSeed(id) {
    if (confirm('Are you sure you want to delete this seed record?')) {
        window.location.href = 'stock_delete.php?id=' + id;
    }
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
