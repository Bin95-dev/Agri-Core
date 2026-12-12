<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

// Get list of cooperatives for dropdown
try {
    $stmt = $pdo->query("SELECT id, cooperative_name FROM cooperatives WHERE status = 'active' ORDER BY cooperative_name");
    $cooperatives = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log("Error loading cooperatives: " . $e->getMessage());
    die("Unable to load cooperatives. Please try again later.");
}

/* Document types (value => [label, description, icon]) */
$documentTypes = [
    'registration' => ['Registration document', 'Certificates and registration papers', 'bi-patch-check'],
    'financial'    => ['Financial statement',    'Audited reports, balance sheets',     'bi-cash-stack'],
    'minutes'      => ['Meeting minutes',        'General assembly or board meetings',  'bi-journal-text'],
    'other'        => ['Other document',         'Anything not listed here',            'bi-file-earmark'],
];

/* Allowed uploads: extension => canonical MIME type */
$allowedExt = [
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'xls'  => 'application/vnd.ms-excel',
    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
];

$errors = [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cooperativeId   = (int)($_POST['cooperative_id'] ?? 0);
    $documentType    = $_POST['document_type'] ?? '';
    $submissionNotes = trim($_POST['submission_notes'] ?? '');

    if (empty($cooperativeId)) {
        $errors[] = "Cooperative is required";
    }
    if (empty($documentType) || !isset($documentTypes[$documentType])) {
        $errors[] = "Document type is required";
    }

    $fileData = [];
    $file = $_FILES['document_file'] ?? null;

    if (!$file || empty($file['name'])) {
        $errors[] = "Document file is required";
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE)
            ? "File size exceeds the server upload limit"
            : "The file could not be uploaded. Please try again";
    } else {
        $maxSize = 10 * 1024 * 1024; // 10MB
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($file['size'] > $maxSize) {
            $errors[] = "File size exceeds 10MB limit";
        }
        if (!isset($allowedExt[$ext])) {
            $errors[] = "Only PDF, Word, and Excel files are allowed";
        } else {
            // Verify actual content, not just the browser-supplied type
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detected = $finfo->file($file['tmp_name']);
            $okDetected = ($ext === 'pdf')
                ? ($detected === 'application/pdf')
                : in_array($detected, [
                    $allowedExt[$ext],
                    'application/zip',
                    'application/octet-stream',
                    'application/x-ole-storage',
                    'application/CDFV2',
                    'application/vnd.ms-office',
                ], true);
            if (!$okDetected) {
                $errors[] = "The file content does not match its extension";
            }
        }

        if (empty($errors)) {
            $fileData = [
                'name'     => basename($file['name']),
                'type'     => $allowedExt[$ext],
                'size'     => $file['size'],
                'tmp_name' => $file['tmp_name'],
            ];
        }
    }

    if (empty($errors)) {
        try {
            $fileContent    = file_get_contents($fileData['tmp_name']);
            $encodedContent = base64_encode($fileContent);

            $pdo->beginTransaction();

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

            $pdo->commit();

            $_SESSION['success_message'] = "Document submitted successfully!";
            header("Location: submit_document.php");
            exit;

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = "Database error occurred. Please try again.";
            error_log("Document submission error: " . $e->getMessage());
        }
    }
}

$oldCoop = (int)($_POST['cooperative_id'] ?? 0);
$oldType = $_POST['document_type'] ?? '';

$pageTitle = "Submit Document";
include __DIR__ . '/../includes/header.php';
?>

<style>
    :root {
        --sd-bg: #f4f6f8;
        --sd-surface: #ffffff;
        --sd-border: #e3e8ee;
        --sd-border-strong: #cfd7e0;
        --sd-text: #1b2430;
        --sd-muted: #64748b;
        --sd-primary: #15803d;
        --sd-primary-hover: #166534;
        --sd-primary-soft: #e8f5ec;
        --sd-danger: #b42318;
        --sd-danger-soft: #fef3f2;
        --sd-radius: 12px;
        --sd-radius-sm: 8px;
    }

    body { background: var(--sd-bg); }

    .sd-page {
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        color: var(--sd-text);
        max-width: 860px;
        margin: 0 auto;
        padding: 28px 16px 96px;
    }

    /* ---------- Header ---------- */
    .sd-breadcrumb { display: flex; align-items: center; gap: 8px; font-size: .85rem; color: var(--sd-muted); margin-bottom: 10px; }
    .sd-breadcrumb a { color: var(--sd-muted); text-decoration: none; }
    .sd-breadcrumb a:hover { color: var(--sd-primary); }
    .sd-breadcrumb i { font-size: .7rem; }
    .sd-title { font-size: 1.6rem; font-weight: 650; letter-spacing: -.02em; margin: 0; }
    .sd-subtitle { color: var(--sd-muted); margin: 4px 0 24px; font-size: .95rem; }

    /* ---------- Cards ---------- */
    .sd-card {
        background: var(--sd-surface); border: 1px solid var(--sd-border);
        border-radius: var(--sd-radius); box-shadow: 0 1px 2px rgba(16,24,40,.04);
        margin-bottom: 20px;
    }
    .sd-card-head { display: flex; align-items: center; gap: 12px; padding: 18px 24px; border-bottom: 1px solid var(--sd-border); }
    .sd-card-icon {
        width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center;
        background: var(--sd-primary-soft); color: var(--sd-primary); font-size: 1.05rem; flex-shrink: 0;
    }
    .sd-card-head h2 { font-size: 1rem; font-weight: 600; margin: 0; }
    .sd-card-head p { font-size: .83rem; color: var(--sd-muted); margin: 2px 0 0; }
    .sd-card-body { padding: 24px; }

    /* ---------- Fields ---------- */
    .sd-field + .sd-field { margin-top: 22px; }
    .sd-label { display: block; font-size: .85rem; font-weight: 550; margin-bottom: 6px; }
    .sd-label .req { color: var(--sd-danger); margin-left: 2px; }
    .sd-label .opt { color: var(--sd-muted); font-weight: 400; margin-left: 4px; }
    .sd-hint { font-size: .78rem; color: var(--sd-muted); margin-top: 6px; }
    .sd-error-text { font-size: .8rem; color: var(--sd-danger); margin-top: 6px; display: none; }
    .sd-field.is-invalid .sd-error-text { display: block; }

    .sd-control {
        width: 100%; height: 42px; padding: 0 12px; font-size: .92rem; color: var(--sd-text);
        background: #fff; border: 1px solid var(--sd-border-strong); border-radius: var(--sd-radius-sm);
        transition: border-color .15s, box-shadow .15s; appearance: none; -webkit-appearance: none;
    }
    select.sd-control {
        padding-right: 36px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2364748b' viewBox='0 0 16 16'%3E%3Cpath d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 12px center;
    }
    textarea.sd-control { height: auto; min-height: 110px; padding: 10px 12px; resize: vertical; line-height: 1.5; }
    .sd-control::placeholder { color: #9aa5b4; }
    .sd-control:hover { border-color: #aab5c3; }
    .sd-control:focus { outline: none; border-color: var(--sd-primary); box-shadow: 0 0 0 4px rgba(21,128,61,.14); }
    .sd-field.is-invalid .sd-control { border-color: var(--sd-danger); }
    .sd-counter { text-align: right; font-size: .76rem; color: var(--sd-muted); margin-top: 4px; }

    /* ---------- Document type tiles ---------- */
    .sd-types { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    @media (max-width: 575.98px) { .sd-types { grid-template-columns: 1fr; } }
    .sd-type input { position: absolute; opacity: 0; pointer-events: none; }
    .sd-type label {
        display: flex; gap: 12px; align-items: flex-start; height: 100%;
        padding: 14px; margin: 0; cursor: pointer;
        border: 1px solid var(--sd-border-strong); border-radius: 10px; background: #fff;
        transition: border-color .15s, background .15s, box-shadow .15s;
    }
    .sd-type label:hover { border-color: #aab5c3; }
    .sd-type .ico {
        width: 34px; height: 34px; border-radius: 8px; display: grid; place-items: center; flex-shrink: 0;
        background: #eef1f5; color: var(--sd-muted); font-size: 1rem; transition: background .15s, color .15s;
    }
    .sd-type .t { font-size: .9rem; font-weight: 600; display: block; }
    .sd-type .d { font-size: .78rem; color: var(--sd-muted); display: block; margin-top: 2px; }
    .sd-type input:checked + label { border-color: var(--sd-primary); background: var(--sd-primary-soft); box-shadow: 0 0 0 1px var(--sd-primary); }
    .sd-type input:checked + label .ico { background: var(--sd-primary); color: #fff; }
    .sd-type input:focus-visible + label { outline: 2px solid var(--sd-primary); outline-offset: 2px; }
    .sd-field.is-invalid .sd-type label { border-color: var(--sd-danger); }

    /* ---------- Dropzone ---------- */
    .sd-drop {
        display: flex; flex-direction: column; align-items: center; text-align: center; gap: 6px;
        padding: 32px 20px; cursor: pointer;
        border: 2px dashed var(--sd-border-strong); border-radius: var(--sd-radius); background: #fafbfc;
        transition: border-color .15s, background .15s;
    }
    .sd-drop:hover, .sd-drop.dragover { border-color: var(--sd-primary); background: var(--sd-primary-soft); }
    .sd-drop:focus-visible { outline: 2px solid var(--sd-primary); outline-offset: 2px; }
    .sd-drop .up {
        width: 48px; height: 48px; border-radius: 50%; display: grid; place-items: center;
        background: #fff; border: 1px solid var(--sd-border); color: var(--sd-primary); font-size: 1.4rem; margin-bottom: 4px;
    }
    .sd-drop strong { font-size: .95rem; font-weight: 600; }
    .sd-drop strong u { color: var(--sd-primary); text-decoration: none; }
    .sd-drop span { font-size: .8rem; color: var(--sd-muted); }
    .sd-field.is-invalid .sd-drop { border-color: var(--sd-danger); background: var(--sd-danger-soft); }
    #document_file { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }

    .sd-file {
        display: none; align-items: center; gap: 14px;
        padding: 14px 16px; border: 1px solid var(--sd-border); border-radius: 10px; background: #fff;
    }
    .sd-file.show { display: flex; }
    .sd-file .badge-ext {
        width: 42px; height: 42px; border-radius: 10px; display: grid; place-items: center; flex-shrink: 0;
        font-size: .72rem; font-weight: 700; color: #fff; background: #64748b; text-transform: uppercase;
    }
    .sd-file .badge-ext.pdf { background: #dc2626; }
    .sd-file .badge-ext.doc, .sd-file .badge-ext.docx { background: #2563eb; }
    .sd-file .badge-ext.xls, .sd-file .badge-ext.xlsx { background: #16a34a; }
    .sd-file .meta { min-width: 0; flex: 1; }
    .sd-file .fname { font-size: .9rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .sd-file .fsize { font-size: .78rem; color: var(--sd-muted); }
    .sd-file button {
        border: 0; background: transparent; color: var(--sd-muted); width: 34px; height: 34px; border-radius: 8px; font-size: 1.1rem;
    }
    .sd-file button:hover { background: #f1f4f7; color: var(--sd-danger); }

    /* ---------- Alert ---------- */
    .sd-alert {
        display: flex; gap: 12px; background: var(--sd-danger-soft); border: 1px solid #fecdca;
        border-radius: var(--sd-radius); padding: 14px 18px; margin-bottom: 20px; color: #912018;
    }
    .sd-alert > i { font-size: 1.15rem; margin-top: 1px; }
    .sd-alert strong { display: block; font-weight: 600; margin-bottom: 4px; }
    .sd-alert ul { margin: 0; padding-left: 18px; font-size: .88rem; }

    /* ---------- Actions ---------- */
    .sd-actions {
        position: sticky; bottom: 0; z-index: 5; display: flex; justify-content: space-between; align-items: center; gap: 12px;
        background: rgba(255,255,255,.92); backdrop-filter: blur(6px);
        border: 1px solid var(--sd-border); border-radius: var(--sd-radius);
        padding: 14px 20px; box-shadow: 0 -4px 16px rgba(16,24,40,.06);
    }
    .sd-actions .note { font-size: .82rem; color: var(--sd-muted); }
    .sd-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        height: 42px; padding: 0 20px; font-size: .92rem; font-weight: 550;
        border-radius: var(--sd-radius-sm); border: 1px solid transparent; text-decoration: none; cursor: pointer;
        transition: background .15s, border-color .15s, box-shadow .15s;
    }
    .sd-btn-primary { background: var(--sd-primary); color: #fff; }
    .sd-btn-primary:hover { background: var(--sd-primary-hover); color: #fff; }
    .sd-btn-primary:focus-visible { outline: none; box-shadow: 0 0 0 4px rgba(21,128,61,.25); }
    .sd-btn-primary:disabled { opacity: .7; cursor: progress; }
    .sd-btn-ghost { background: #fff; color: var(--sd-text); border-color: var(--sd-border-strong); }
    .sd-btn-ghost:hover { background: #f6f8fa; color: var(--sd-text); }
    @media (max-width: 575.98px) { .sd-actions .note { display: none; } .sd-actions { justify-content: flex-end; } }

    /* ---------- Toast ---------- */
    .sd-toast {
        position: fixed; right: 20px; bottom: 20px; z-index: 1080; display: flex; align-items: center; gap: 12px;
        background: #fff; border: 1px solid var(--sd-border); border-left: 4px solid #16a34a;
        border-radius: 10px; padding: 14px 18px; box-shadow: 0 10px 30px rgba(16,24,40,.14);
        animation: sdToastIn .25s ease-out;
    }
    .sd-toast i { color: #16a34a; font-size: 1.2rem; }
    .sd-toast.hide { opacity: 0; transform: translateY(8px); transition: opacity .25s, transform .25s; }
    @keyframes sdToastIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }

    @media (prefers-reduced-motion: reduce) {
        .sd-toast, .sd-control, .sd-btn, .sd-drop, .sd-type label { animation: none; transition: none; }
    }
</style>

<div class="sd-page">

    <nav class="sd-breadcrumb" aria-label="Breadcrumb">
        <a href="documents.php">Documents</a>
        <i class="bi bi-chevron-right"></i>
        <span>Submit new</span>
    </nav>
    <h1 class="sd-title">Submit new document</h1>
    <p class="sd-subtitle">Upload a cooperative's document for review. Fields marked with * are required.</p>

    <?php if (!empty($errors)): ?>
        <div class="sd-alert" role="alert">
            <i class="bi bi-exclamation-circle-fill"></i>
            <div>
                <strong>Please fix the following before submitting</strong>
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" id="docForm" novalidate>

        <!-- Details -->
        <section class="sd-card">
            <header class="sd-card-head">
                <div class="sd-card-icon"><i class="bi bi-card-checklist"></i></div>
                <div>
                    <h2>Document details</h2>
                    <p>Pick the cooperative and what kind of document this is.</p>
                </div>
            </header>
            <div class="sd-card-body">

                <div class="sd-field" data-field="cooperative_id">
                    <label class="sd-label" for="cooperative_id">Cooperative <span class="req">*</span></label>
                    <select class="sd-control" id="cooperative_id" name="cooperative_id" required>
                        <option value="">Select cooperative</option>
                        <?php foreach ($cooperatives as $coop): ?>
                            <option value="<?= (int)$coop['id'] ?>" <?= $oldCoop === (int)$coop['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($coop['cooperative_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="sd-error-text">Select a cooperative.</div>
                </div>

                <div class="sd-field" data-field="document_type">
                    <span class="sd-label">Document type <span class="req">*</span></span>
                    <div class="sd-types" role="radiogroup" aria-label="Document type">
                        <?php foreach ($documentTypes as $value => [$label, $desc, $icon]): ?>
                            <div class="sd-type">
                                <input type="radio" name="document_type" id="type_<?= $value ?>" value="<?= $value ?>"
                                       <?= $oldType === $value ? 'checked' : '' ?>>
                                <label for="type_<?= $value ?>">
                                    <span class="ico"><i class="bi <?= $icon ?>"></i></span>
                                    <span>
                                        <span class="t"><?= htmlspecialchars($label) ?></span>
                                        <span class="d"><?= htmlspecialchars($desc) ?></span>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="sd-error-text">Choose a document type.</div>
                </div>

            </div>
        </section>

        <!-- File -->
        <section class="sd-card">
            <header class="sd-card-head">
                <div class="sd-card-icon"><i class="bi bi-cloud-arrow-up"></i></div>
                <div>
                    <h2>File and notes</h2>
                    <p>PDF, Word or Excel, up to 10 MB.</p>
                </div>
            </header>
            <div class="sd-card-body">

                <div class="sd-field" data-field="document_file">
                    <span class="sd-label">Document file <span class="req">*</span></span>

                    <div class="sd-drop" id="dropzone" tabindex="0" role="button" aria-label="Choose a file to upload">
                        <div class="up"><i class="bi bi-upload"></i></div>
                        <strong>Drag a file here or <u>browse</u></strong>
                        <span>PDF, DOC, DOCX, XLS, XLSX · max 10 MB</span>
                    </div>
                    <input type="file" id="document_file" name="document_file"
                           accept=".pdf,.doc,.docx,.xls,.xlsx" required tabindex="-1">

                    <div class="sd-file" id="filePreview">
                        <div class="badge-ext" id="fileExt">file</div>
                        <div class="meta">
                            <div class="fname" id="fileName"></div>
                            <div class="fsize" id="fileSize"></div>
                        </div>
                        <button type="button" id="fileRemove" aria-label="Remove file"><i class="bi bi-x-lg"></i></button>
                    </div>

                    <div class="sd-error-text" id="fileError">Attach a file to submit.</div>
                </div>

                <div class="sd-field">
                    <label class="sd-label" for="submission_notes">Submission notes <span class="opt">(optional)</span></label>
                    <textarea class="sd-control" id="submission_notes" name="submission_notes" maxlength="1000"
                              placeholder="Add context for the reviewer, such as the period covered or what changed."><?= htmlspecialchars($_POST['submission_notes'] ?? '') ?></textarea>
                    <div class="sd-counter"><span id="notesCount">0</span> / 1000</div>
                </div>

            </div>
        </section>

        <!-- Actions -->
        <div class="sd-actions">
            <span class="note"><i class="bi bi-info-circle"></i> Your document goes to review once submitted.</span>
            <div class="d-flex gap-2">
                <a href="documents.php" class="sd-btn sd-btn-ghost">Cancel</a>
                <button type="submit" class="sd-btn sd-btn-primary" id="submitBtn">
                    <i class="bi bi-send"></i> <span>Submit document</span>
                </button>
            </div>
        </div>

    </form>
</div>

<!-- Toast for success message -->
<?php if (!empty($_SESSION['success_message'])): ?>
<div class="sd-toast" id="sdToast" role="status">
    <i class="bi bi-check-circle-fill"></i>
    <div><?= htmlspecialchars($_SESSION['success_message']) ?></div>
</div>
<?php unset($_SESSION['success_message']); endif; ?>

<script>
(function () {
    const MAX_SIZE = 10 * 1024 * 1024;
    const ALLOWED  = ['pdf', 'doc', 'docx', 'xls', 'xlsx'];

    const form      = document.getElementById('docForm');
    const input     = document.getElementById('document_file');
    const dropzone  = document.getElementById('dropzone');
    const preview   = document.getElementById('filePreview');
    const fileName  = document.getElementById('fileName');
    const fileSize  = document.getElementById('fileSize');
    const fileExt   = document.getElementById('fileExt');
    const fileError = document.getElementById('fileError');
    const notes     = document.getElementById('submission_notes');
    const notesCount= document.getElementById('notesCount');
    const submitBtn = document.getElementById('submitBtn');

    const fieldOf = name => form.querySelector(`[data-field="${name}"]`);
    const setInvalid = (name, bad) => fieldOf(name).classList.toggle('is-invalid', bad);

    function formatSize(bytes) {
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / 1024 / 1024).toFixed(2) + ' MB';
    }

    function clearFile() {
        input.value = '';
        preview.classList.remove('show');
        dropzone.style.display = '';
    }

    function showFile(file) {
        const ext = (file.name.split('.').pop() || '').toLowerCase();
        let problem = '';
        if (!ALLOWED.includes(ext)) problem = 'Only PDF, Word, and Excel files are allowed.';
        else if (file.size > MAX_SIZE) problem = 'File size exceeds the 10 MB limit.';

        if (problem) {
            clearFile();
            fileError.textContent = problem;
            setInvalid('document_file', true);
            return;
        }

        setInvalid('document_file', false);
        fileName.textContent = file.name;
        fileSize.textContent = formatSize(file.size);
        fileExt.textContent = ext;
        fileExt.className = 'badge-ext ' + ext;
        preview.classList.add('show');
        dropzone.style.display = 'none';
    }

    // Dropzone interactions
    dropzone.addEventListener('click', () => input.click());
    dropzone.addEventListener('keydown', e => {
        if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); }
    });
    ['dragenter', 'dragover'].forEach(ev => dropzone.addEventListener(ev, e => {
        e.preventDefault(); dropzone.classList.add('dragover');
    }));
    ['dragleave', 'drop'].forEach(ev => dropzone.addEventListener(ev, e => {
        e.preventDefault(); dropzone.classList.remove('dragover');
    }));
    dropzone.addEventListener('drop', e => {
        const f = e.dataTransfer.files[0];
        if (!f) return;
        const dt = new DataTransfer();
        dt.items.add(f);
        input.files = dt.files;
        showFile(f);
    });
    input.addEventListener('change', () => { if (input.files[0]) showFile(input.files[0]); });
    document.getElementById('fileRemove').addEventListener('click', clearFile);

    // Notes counter
    const updateCount = () => { notesCount.textContent = notes.value.length; };
    notes.addEventListener('input', updateCount);
    updateCount();

    // Clear errors as the user fixes fields
    form.addEventListener('change', e => {
        if (e.target.name === 'cooperative_id') setInvalid('cooperative_id', false);
        if (e.target.name === 'document_type') setInvalid('document_type', false);
    });

    // Validate on submit
    form.addEventListener('submit', function (e) {
        const coopBad = !form.cooperative_id.value;
        const typeBad = !form.querySelector('input[name="document_type"]:checked');
        const fileBad = !input.files.length;

        setInvalid('cooperative_id', coopBad);
        setInvalid('document_type', typeBad);
        if (fileBad) { fileError.textContent = 'Attach a file to submit.'; }
        setInvalid('document_file', fileBad || fieldOf('document_file').classList.contains('is-invalid'));

        const firstBad = form.querySelector('.is-invalid');
        if (firstBad) {
            e.preventDefault();
            firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        submitBtn.disabled = true;
        submitBtn.querySelector('span').textContent = 'Uploading…';
    });

    // Auto-dismiss success toast
    const toast = document.getElementById('sdToast');
    if (toast) {
        setTimeout(() => {
            toast.classList.add('hide');
            setTimeout(() => toast.remove(), 300);
        }, 3500);
    }
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>