<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

// Get list of cooperatives for dropdown
try {
    $stmt = $pdo->query("SELECT id, cooperative_name FROM cooperatives WHERE status = 'active' ORDER BY cooperative_name");
    $cooperatives = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Error loading cooperatives: " . $e->getMessage());
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cooperativeId = (int)$_POST['cooperative_id'];
    $documentType = $_POST['document_type'];
    $submissionNotes = $_POST['submission_notes'] ?? '';
    
    $errors = [];
    
    if (empty($cooperativeId)) {
        $errors[] = "Cooperative is required";
    }
    if (empty($documentType)) {
        $errors[] = "Document type is required";
    }
    
    $fileData = [];
    if (empty($_FILES['document_file']['name'])) {
        $errors[] = "Document file is required";
    } else {
        $file = $_FILES['document_file'];
        $maxSize = 10 * 1024 * 1024; // 10MB
        $allowedTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ];
        
        if ($file['size'] > $maxSize) {
            $errors[] = "File size exceeds 10MB limit";
        }
        if (!in_array($file['type'], $allowedTypes)) {
            $errors[] = "Only PDF, Word, and Excel files are allowed";
        }
        
        if (empty($errors)) {
            $fileData = [
                'name' => basename($file['name']),
                'type' => $file['type'],
                'size' => $file['size'],
                'tmp_name' => $file['tmp_name']
            ];
        }
    }

    if (empty($errors)) {
        try {
            $fileContent = file_get_contents($fileData['tmp_name']);
            $encodedContent = base64_encode($fileContent);

            $stmt = $pdo->prepare("
                INSERT INTO documents (
                    cooperative_id, 
                    document_type, 
                    original_filename, 
                    encoded_content, 
                    file_type, 
                    file_size, 
                    submission_notes, 
                    submitted_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $cooperativeId,
                $documentType,
                $fileData['name'],
                $encodedContent,
                $fileData['type'],
                $fileData['size'],
                $submissionNotes,
                $_SESSION['user_id']
            ]);

            $documentId = $pdo->lastInsertId();

            $stmt = $pdo->prepare("
                INSERT INTO document_history (
                    document_id, 
                    action, 
                    action_by, 
                    notes
                ) VALUES (?, 'submitted', ?, ?)
            ");
            $stmt->execute([
                $documentId,
                $_SESSION['user_id'],
                "Document submitted for review"
            ]);

            $_SESSION['success_message'] = "Document submitted successfully!";
            header("Location: submit_document.php");
            exit;

        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
            error_log("Document submission error: " . $e->getMessage());
        }
    }
}

// $pageTitle = "Submit Document";
include __DIR__ . '/../includes/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <h5>Please fix the following errors:</h5>
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-header bg-success text-white">
                    <h4 class="mb-0"><i class="bi bi-upload"></i> Submit New Document</h4>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="cooperative_id" class="form-label">Cooperative</label>
                            <select class="form-select" id="cooperative_id" name="cooperative_id" required>
                                <option value="">Select Cooperative</option>
                                <?php foreach ($cooperatives as $coop): ?>
                                    <option value="<?= $coop['id'] ?>" 
                                        <?= isset($_POST['cooperative_id']) && $_POST['cooperative_id'] == $coop['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($coop['cooperative_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="document_type" class="form-label">Document Type</label>
                            <select class="form-select" id="document_type" name="document_type">
                                <option value="">Select Type</option>
                                <option value="registration" <?= isset($_POST['document_type']) && $_POST['document_type'] === 'registration' ? 'selected' : '' ?>>Registration Document</option>
                                <option value="financial" <?= isset($_POST['document_type']) && $_POST['document_type'] === 'financial' ? 'selected' : '' ?>>Financial Statement</option>
                                <option value="minutes" <?= isset($_POST['document_type']) && $_POST['document_type'] === 'minutes' ? 'selected' : '' ?>>Meeting Minutes</option>
                                <option value="other" <?= isset($_POST['document_type']) && $_POST['document_type'] === 'other' ? 'selected' : '' ?>>Other Document</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="document_file" class="form-label">Document File</label>
                            <input type="file" class="form-control" id="document_file" name="document_file" required>
                            <div class="form-text">Allowed file types: PDF, DOC, DOCX, XLS, XLSX (Max 10MB)</div>
                        </div>

                        <div class="mb-3">
                            <label for="submission_notes" class="form-label">Submission Notes</label>
                            <textarea class="form-control" id="submission_notes" name="submission_notes" rows="3"><?= 
                                htmlspecialchars($_POST['submission_notes'] ?? '') 
                            ?></textarea>
                        </div>

                        <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                            <a href="documents.php" class="btn btn-secondary me-md-2">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i> Submit Document
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Toast for success message -->
<?php if (!empty($_SESSION['success_message'])): ?>
<div class="position-fixed bottom-0 end-0 p-3" style="z-index: 11">
    <div id="successToast" class="toast align-items-center text-white bg-success border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body">
                <i class="bi bi-check-circle-fill me-2"></i>
                <?= htmlspecialchars($_SESSION['success_message']) ?>
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    </div>
</div>
<?php unset($_SESSION['success_message']); endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var toastEl = document.getElementById('successToast');
    if (toastEl) {
        var toast = new bootstrap.Toast(toastEl);
        toast.show();
    }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
