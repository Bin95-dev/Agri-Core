<?php
session_start();
require __DIR__ . '/../../config/database.php';
if (!isset($_SESSION['user_id'])) exit;

// Pagination
$currentPage = max(1, (int)($_POST['page'] ?? 1));
$perPage = 10;
$offset = ($currentPage - 1) * $perPage;

// Filters
$statusFilter = $_POST['status'] ?? '';
$coopFilter = $_POST['cooperative'] ?? '';

// Base query
$baseFrom = "FROM documents d JOIN cooperatives c ON d.cooperative_id = c.id";
if (in_array(strtolower($_SESSION['role']), ['admin','FCA_Admin'])) {
    $baseFrom .= " JOIN users u ON d.submitted_by = u.id";
}

// WHERE clause
$where = []; $params = [];

if (!in_array(strtolower($_SESSION['role']), ['admin','FCA_Admin']))  { $where[] = "d.submitted_by = :user_id"; $params[':user_id'] = $_SESSION['user_id']; }
if (in_array($statusFilter, ['pending','approved','rejected'])) { $where[] = "d.status = :status"; $params[':status'] = $statusFilter; }
if (is_numeric($coopFilter)) { $where[] = "d.cooperative_id = :coop_id"; $params[':coop_id'] = $coopFilter; }

$whereSQL = $where ? " WHERE " . implode(" AND ", $where) : "";

// Count
$countQuery = "SELECT COUNT(*) AS total $baseFrom $whereSQL";
$stmt = $pdo->prepare($countQuery); $stmt->execute($params);
$totalDocs = (int)$stmt->fetchColumn();
$totalPages = max(1, ceil($totalDocs / $perPage));

// Fetch
$selectFields = "d.*, c.cooperative_name";
if ($_SESSION['role']==='admin') $selectFields .= ", u.username AS submitter";

$query = "SELECT $selectFields $baseFrom $whereSQL ORDER BY d.submitted_at DESC LIMIT :offset,:per_page";
$stmt = $pdo->prepare($query);
foreach ($params as $k=>$v) $stmt->bindValue($k,$v);
$stmt->bindValue(':offset',$offset,PDO::PARAM_INT);
$stmt->bindValue(':per_page',$perPage,PDO::PARAM_INT);
$stmt->execute();
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Render table
if (!$documents) {
    echo '<div class="text-center py-4">No documents found</div>';
} else {
    ?>
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th>Document</th>
                <th>Cooperative</th>
                <?php if ($_SESSION['role']==='admin'): ?><th>Submitted By</th><?php endif; ?>
                <th>Type</th>
                <th>Submitted</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($documents as $doc): ?>
            <tr>
                <td><a href="view_document.php?id=<?= $doc['id'] ?>"><?= htmlspecialchars($doc['original_filename']) ?></a></td>
                <td><?= htmlspecialchars($doc['cooperative_name']) ?></td>
                <?php if ($_SESSION['role']==='admin'): ?><td><?= htmlspecialchars($doc['submitter']) ?></td><?php endif; ?>
                <td><?= ucfirst($doc['document_type']) ?></td>
                <td><?= date("M j, Y", strtotime($doc['submitted_at'])) ?></td>
                <td>
                    <span class="badge bg-<?= match($doc['status']) { 'approved'=>'success', 'rejected'=>'danger', default=>'warning' } ?>">
                        <?= ucfirst($doc['status']) ?>
                    </span>
                </td>
                <td>
                    <a href="download_document.php?id=<?= $doc['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-download"></i></a>
                    <?php if ($_SESSION['role']==='admin' && $doc['status']==='pending'): ?>
                        <button class="btn btn-sm btn-outline-success review-btn" data-bs-toggle="modal" data-bs-target="#reviewModal" data-doc-id="<?= $doc['id'] ?>"><i class="bi bi-clipboard-check"></i></button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <?php if ($totalPages>1): ?>
        <nav>
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $currentPage<=1?'disabled':'' ?>">
                    <a href="#" class="page-link" data-page="<?= $currentPage-1 ?>">Previous</a>
                </li>
                <?php for($i=1;$i<=$totalPages;$i++): ?>
                    <li class="page-item <?= $i==$currentPage?'active':'' ?>">
                        <a href="#" class="page-link" data-page="<?= $i ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $currentPage>=$totalPages?'disabled':'' ?>">
                    <a href="#" class="page-link" data-page="<?= $currentPage+1 ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif;
}
