<?php
session_start();
require __DIR__ . '/../config/database.php'; // $pdo
require __DIR__ . '/../includes/auth.php';

date_default_timezone_set('Asia/Manila');

// Folder (relative to this page) where pictures are stored. Match this to ar_save.php.
const AR_UPLOAD_DIR = 'uploads/';

$id = (int) ($_GET['id_ac'] ?? 0);

// ---------- Load the record and the table's columns ----------
try {
    $stmt = $pdo->prepare("SELECT * FROM acknowledgement WHERE id_ac = ?");
    $stmt->execute([$id]);
    $data = $stmt->fetch(PDO::FETCH_ASSOC);

    $colMap = []; // lowercase name => real column name
    foreach ($pdo->query("SHOW COLUMNS FROM acknowledgement")->fetchAll(PDO::FETCH_COLUMN) as $c) {
        $colMap[strtolower($c)] = $c;
    }
} catch (Exception $e) {
    error_log("Acknowledgement load error: " . $e->getMessage());
    die("Error loading this record. Please try again later.");
}

if (!$data) {
    header("Location: ar_list.php");
    exit();
}

function rowval($data, $colMap, $name)
{
    $k = $colMap[strtolower($name)] ?? null;
    return ($k !== null && isset($data[$k])) ? (string) $data[$k] : '';
}

// ---------- Dropdown lists (same tables as the add form) ----------
function loadList($pdo, $sql, $fallback)
{
    try {
        $rows = $pdo->query($sql)->fetchAll(PDO::FETCH_COLUMN);
        return $rows ?: $fallback;
    } catch (Exception $e) {
        return $fallback;
    }
}

$programs = loadList($pdo, "SELECT program FROM program ORDER BY program ASC",
    ["Rice", "Corn", "HVCDP", "Organic", "Livestock", "Halal", "DRRM", "TDIF", "SDF", "NFP", "Supplemental Fund"]);
$units = loadList($pdo, "SELECT indicator FROM indicator ORDER BY indicator ASC",
    ["Bags", "Liters", "Box", "Bottles", "Unit", "Rolls", "Sachet", "Pcs", "Pack", "Container", "Gallon", "Head"]);
$fund_sources = loadList($pdo, "SELECT source_of_fund FROM source_fund ORDER BY source_of_fund ASC",
    ["GAAB 2023", "GAAB 2024", "GAAB 2025"]);
$provinces = loadList($pdo, "SELECT DISTINCT Province FROM psgc ORDER BY Province", []);

function renderOptions($list, $current, $placeholder = '')
{
    $current = (string) $current;
    if ($current !== '' && !in_array($current, $list, true)) {
        array_unshift($list, $current);
    }
    $html = '<option value="">' . htmlspecialchars($placeholder) . '</option>';
    foreach ($list as $opt) {
        $sel = ($opt === $current) ? ' selected' : '';
        $html .= '<option value="' . htmlspecialchars($opt) . '"' . $sel . '>' . htmlspecialchars($opt) . '</option>';
    }
    return $html;
}

// ---------- Saved address parts ----------
$savedProvince = rowval($data, $colMap, 'province');
$savedMunicipality = rowval($data, $colMap, 'municipality');
$savedBarangay = rowval($data, $colMap, 'barangay');

// No separate columns: try "Barangay, Municipality, Province" from Address
if (!isset($colMap['province']) && !empty($data['Address'])) {
    $parts = array_map('trim', explode(',', $data['Address']));
    if (count($parts) === 3 && in_array($parts[2], $provinces, true)) {
        list($savedBarangay, $savedMunicipality, $savedProvince) = $parts;
    }
}

// ---------- Picture helpers ----------
$hasPicture = isset($colMap['picture']);
$pictureCol = $colMap['picture'] ?? 'Picture';
$hasRemarks = isset($colMap['remarks']);

function pictureUrl($value)
{
    if ($value === '') {
        return '';
    }
    if (strpos($value, '/') !== false || preg_match('~^https?:~i', $value)) {
        return $value;
    }
    return AR_UPLOAD_DIR . $value;
}

// ---------- Handle form submission ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $post = function ($k) {
        return trim($_POST[$k] ?? '');
    };

    $itemsIn = $_POST['Item'] ?? [];
    $qtysIn = $_POST['Quantity'] ?? [];
    $indsIn = $_POST['Indicator'] ?? [];
    $items = [];
    foreach ($itemsIn as $i => $item) {
        $item = trim($item);
        $qty = trim($qtysIn[$i] ?? '');
        $ind = trim($indsIn[$i] ?? '');
        if ($i > 0 && $item === '' && $qty === '' && $ind === '') {
            continue; // ignore empty extra rows
        }
        $items[] = ['Item' => $item, 'Quantity' => $qty, 'Indicator' => $ind];
    }
    if (!$items || $items[0]['Item'] === '') {
        $save_error = "Add at least one item.";
    }

    // Picture upload
    $newPicture = null;
    if (empty($save_error) && !empty($_FILES['Picture']['name'])) {
        $file = $_FILES['Picture'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $save_error = "The picture could not be uploaded. Try a smaller file.";
        } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) || @getimagesize($file['tmp_name']) === false) {
            $save_error = "Choose a JPG, PNG, GIF, or WebP image.";
        } elseif ($file['size'] > 5 * 1024 * 1024) {
            $save_error = "The picture is larger than 5 MB.";
        } else {
            $dir = __DIR__ . '/' . AR_UPLOAD_DIR;
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $name = 'ar_' . $id . '_' . time() . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $dir . $name)) {
                $oldPic = rowval($data, $colMap, 'picture');
                $filenameOnly = ($oldPic !== '' && strpos($oldPic, '/') === false);
                $newPicture = $filenameOnly ? $name : AR_UPLOAD_DIR . $name;
            } else {
                $save_error = "The picture could not be saved on the server.";
            }
        }
    }

    if (empty($save_error)) {
        $province = $post('province');
        $municipality = $post('municipality');
        $barangay = $post('barangay');

        $shared = [
            'Program' => $post('Program'),
            'Purpose' => $post('Purpose'),
            'Fund_Source' => $post('Fund_Source'),
            'Location' => $post('Location'),
            'Name' => $post('Name'),
            'Contact' => $post('Contact'),
            'Date' => $post('Date') !== '' ? $post('Date') : null,
            'Designation' => $post('Designation'),
            'name_of_office_Organization' => $post('name_of_office_Organization'),
        ];

        // Only overwrite the address when a province was chosen
        if ($province !== '') {
            $shared['Address'] = implode(', ', array_filter([$barangay, $municipality, $province]));
            if (isset($colMap['province'])) {
                $shared[$colMap['province']] = $province;
            }
            if (isset($colMap['municipality'])) {
                $shared[$colMap['municipality']] = $municipality;
            }
            if (isset($colMap['barangay'])) {
                $shared[$colMap['barangay']] = $barangay;
            }
        }
        if ($hasRemarks) {
            $shared[$colMap['remarks']] = $post('Remarks');
        }
        if ($newPicture !== null && $hasPicture) {
            $shared[$pictureCol] = $newPicture;
        }

        try {
            $pdo->beginTransaction();

            // 1) This record: shared details + its own item
            $set = array_merge($shared, $items[0]);
            $assign = [];
            foreach (array_keys($set) as $col) {
                $assign[] = '`' . $col . '` = ?';
            }
            $stmt = $pdo->prepare("UPDATE acknowledgement SET " . implode(', ', $assign) . ", encoded = NOW() WHERE id_ac = ?");
            $stmt->execute(array_merge(array_values($set), [$id]));

            // 2) Extra items: new records with the same details
            if (count($items) > 1) {
                $template = $data;
                unset($template['id_ac'], $template['encoded']);
                for ($i = 1; $i < count($items); $i++) {
                    $row = array_merge($template, $shared, $items[$i]);
                    $cols = array_keys($row);
                    $quoted = array_map(function ($c) {
                        return '`' . $c . '`';
                    }, $cols);
                    $place = rtrim(str_repeat('?,', count($cols)), ',');
                    $ins = $pdo->prepare("INSERT INTO acknowledgement (" . implode(', ', $quoted) . ", encoded) VALUES ($place, NOW())");
                    $ins->execute(array_values($row));
                }
            }

            $pdo->commit();
            $_SESSION['update_message'] = "Acknowledgement data has been successfully updated!";
            header("Location: ar_list.php");
            exit();
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Acknowledgement update error: " . $e->getMessage());
            $save_error = "The record could not be saved. Please try again.";
        }
    }
}

$encodedLabel = !empty($data['encoded']) ? date('M j, Y g:i A', strtotime($data['encoded'])) : '-';
$currentPicture = pictureUrl(rowval($data, $colMap, 'picture'));
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Acknowledgement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            --ar-bg: #f4f6f8;
            --ar-surface: #ffffff;
            --ar-border: #e3e8ee;
            --ar-text: #1a2433;
            --ar-muted: #6b7788;
            --ar-primary: #1f6f54;
            --ar-primary-dark: #17573f;
            --ar-primary-soft: #e8f3ee;
            --ar-danger: #c8372d;
            --ar-radius: 12px;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;
            background: var(--ar-bg);
            color: var(--ar-text);
            -webkit-font-smoothing: antialiased;
        }

        .ar-wrap {
            max-width: 960px;
            margin: 0 auto;
            padding: 28px 16px 120px;
        }

        .ar-back {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--ar-muted);
            font-size: .88rem;
            font-weight: 500;
            text-decoration: none;
            margin-bottom: 12px;
        }

        .ar-back:hover {
            color: var(--ar-primary);
        }

        .ar-header {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
        }

        .ar-header h1 {
            font-size: 1.65rem;
            font-weight: 700;
            letter-spacing: -0.02em;
            margin: 0 0 4px;
        }

        .ar-header p {
            margin: 0;
            color: var(--ar-muted);
            font-size: .95rem;
        }

        .ar-chips {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .ar-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            background: var(--ar-surface);
            border: 1px solid var(--ar-border);
            border-radius: 999px;
            font-size: .82rem;
        }

        .ar-chip i {
            color: var(--ar-primary);
        }

        .ar-alert {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            margin-bottom: 16px;
            background: #fdecea;
            border: 1px solid #f3c4bf;
            border-radius: 10px;
            color: var(--ar-danger);
            font-size: .9rem;
        }

        .ar-section {
            background: var(--ar-surface);
            border: 1px solid var(--ar-border);
            border-radius: var(--ar-radius);
            box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
            margin-bottom: 20px;
        }

        .ar-section-head {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 16px 24px;
            border-bottom: 1px solid var(--ar-border);
        }

        .ar-section-icon {
            width: 36px;
            height: 36px;
            display: grid;
            place-items: center;
            border-radius: 10px;
            background: var(--ar-primary-soft);
            color: var(--ar-primary);
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .ar-section-head h2 {
            font-size: 1rem;
            font-weight: 600;
            margin: 0;
        }

        .ar-section-head small {
            display: block;
            color: var(--ar-muted);
            font-size: .8rem;
            font-weight: 400;
        }

        .ar-section-body {
            padding: 24px;
        }

        .form-label {
            font-size: .82rem;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .form-label.req::after {
            content: " *";
            color: var(--ar-danger);
        }

        .form-control,
        .form-select {
            border: 1px solid #d3dbe4;
            border-radius: 8px;
            padding: 9px 12px;
            font-size: .93rem;
            color: var(--ar-text);
            background-color: #fff;
            transition: border-color .15s, box-shadow .15s;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--ar-primary);
            box-shadow: 0 0 0 3px rgba(31, 111, 84, .15);
            outline: 0;
        }

        /* Items */
        .item-entry {
            position: relative;
            background: #f9fafb;
            border: 1px solid var(--ar-border);
            border-radius: 10px;
            padding: 16px;
            margin: 0 0 12px;
        }

        .item-entry .item-no {
            display: inline-block;
            font-size: .75rem;
            font-weight: 600;
            color: var(--ar-primary);
            background: var(--ar-primary-soft);
            padding: 2px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }

        .btn-remove {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 32px;
            height: 32px;
            padding: 0;
            border: 0;
            border-radius: 8px;
            background: transparent;
            color: var(--ar-muted);
            display: none;
            place-items: center;
        }

        .btn-remove:hover {
            background: #fdecea;
            color: var(--ar-danger);
        }

        .btn-add {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 9px 16px;
            border: 1.5px dashed #9cc4b3;
            border-radius: 8px;
            background: transparent;
            color: var(--ar-primary);
            font-weight: 600;
            font-size: .9rem;
        }

        .btn-add:hover {
            background: var(--ar-primary-soft);
            border-color: var(--ar-primary);
        }

        .ar-hint {
            font-size: .8rem;
            color: var(--ar-muted);
            margin-top: 8px;
        }

        /* Upload */
        .upload-box {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px;
            border: 1.5px dashed #c5cfda;
            border-radius: 10px;
            background: #f9fafb;
        }

        .upload-preview {
            width: 72px;
            height: 72px;
            border-radius: 10px;
            background: #e9edf2 center/cover no-repeat;
            display: grid;
            place-items: center;
            color: #9aa6b5;
            font-size: 1.6rem;
            flex-shrink: 0;
        }

        /* Sticky actions */
        .ar-actions {
            position: fixed;
            left: 0;
            right: 0;
            bottom: 0;
            z-index: 100;
            background: rgba(255, 255, 255, .92);
            backdrop-filter: blur(8px);
            border-top: 1px solid var(--ar-border);
            padding: 12px 16px;
        }

        .ar-actions-inner {
            max-width: 960px;
            margin: 0 auto;
            display: flex;
            justify-content: flex-end;
            gap: 10px;
        }

        .btn-ar {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 22px;
            border-radius: 8px;
            font-weight: 600;
            font-size: .93rem;
            border: 1px solid #d3dbe4;
            background: #fff;
            color: var(--ar-text);
            text-decoration: none;
            cursor: pointer;
        }

        .btn-ar:hover {
            background: #f4f6f8;
            color: var(--ar-text);
        }

        .btn-ar-primary {
            background: var(--ar-primary);
            border-color: var(--ar-primary);
            color: #fff;
        }

        .btn-ar-primary:hover:not(:disabled) {
            background: var(--ar-primary-dark);
            border-color: var(--ar-primary-dark);
            color: #fff;
        }

        .btn-ar:disabled {
            opacity: .7;
            cursor: not-allowed;
        }

        .btn-ar:focus-visible,
        .btn-add:focus-visible,
        .btn-remove:focus-visible {
            outline: 3px solid rgba(31, 111, 84, .35);
            outline-offset: 2px;
        }

        @media (max-width: 576px) {
            .ar-section-body {
                padding: 16px;
            }

            .ar-actions .btn-ar {
                flex: 1;
                justify-content: center;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            * {
                transition: none !important;
            }
        }
    </style>
</head>

<body>
    <div class="ar-wrap">

        <a href="ar_list.php" class="ar-back"><i class="bi bi-arrow-left"></i> Back to records</a>

        <div class="ar-header">
            <div>
                <h1>Edit acknowledgement</h1>
                <p>Update any detail of this receipt. Changes apply as soon as you save.</p>
            </div>
            <div class="ar-chips">
                <span class="ar-chip"><i class="bi bi-hash"></i> Record <strong><?= (int) $id ?></strong></span>
                <span class="ar-chip"><i class="bi bi-clock-history"></i> Last encoded <?= htmlspecialchars($encodedLabel) ?></span>
                <?php if (!empty($data['user'])): ?>
                    <span class="ar-chip"><i class="bi bi-person-circle"></i> <?= htmlspecialchars($data['user']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (!empty($save_error)): ?>
            <div class="ar-alert" role="alert"><i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($save_error) ?></div>
        <?php endif; ?>

        <form id="editForm" method="POST" enctype="multipart/form-data">

            <!-- Program & items -->
            <section class="ar-section">
                <div class="ar-section-head">
                    <div class="ar-section-icon"><i class="bi bi-box-seam"></i></div>
                    <h2>Program and items<small>What was released and under which program</small></h2>
                </div>
                <div class="ar-section-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label req">Banner program</label>
                            <select name="Program" class="form-select" required>
                                <?= renderOptions($programs, $data['Program'] ?? '', 'Select program') ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <div id="itemContainer">
                                <div class="item-entry">
                                    <span class="item-no">Item 1</span>
                                    <button type="button" class="btn-remove remove-item" aria-label="Remove item"><i class="bi bi-trash3"></i></button>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label req">Item description</label>
                                            <input type="text" name="Item[]" class="form-control" value="<?= htmlspecialchars($data['Item'] ?? ''); ?>" required>
                                        </div>
                                        <div class="col-md-3 col-6">
                                            <label class="form-label req">Quantity</label>
                                            <input type="number" name="Quantity[]" class="form-control" min="0" step="any" value="<?= htmlspecialchars($data['Quantity'] ?? ''); ?>" required>
                                        </div>
                                        <div class="col-md-3 col-6">
                                            <label class="form-label req">Indicator</label>
                                            <select name="Indicator[]" class="form-select" required>
                                                <?= renderOptions($units, $data['Indicator'] ?? '', 'Select') ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn-add" id="addItemBtn"><i class="bi bi-plus-lg"></i> Add another item</button>
                            <div class="ar-hint">Item 1 is this record. Extra items are saved as new records with the same details.</div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Release details -->
            <section class="ar-section">
                <div class="ar-section-head">
                    <div class="ar-section-icon"><i class="bi bi-card-text"></i></div>
                    <h2>Release details<small>Purpose, funding, and where it was released</small></h2>
                </div>
                <div class="ar-section-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label req">Purpose</label>
                            <input type="text" name="Purpose" class="form-control" value="<?= htmlspecialchars($data['Purpose'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label req">Fund source</label>
                            <select name="Fund_Source" class="form-select" required>
                                <?= renderOptions($fund_sources, $data['Fund_Source'] ?? '', 'Select fund source') ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label req">Location</label>
                            <input type="text" name="Location" class="form-control" value="<?= htmlspecialchars($data['Location'] ?? ''); ?>" required>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Received by -->
            <section class="ar-section">
                <div class="ar-section-head">
                    <div class="ar-section-icon"><i class="bi bi-person-check"></i></div>
                    <h2>Received by<small>Recipient information</small></h2>
                </div>
                <div class="ar-section-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label req">Full name</label>
                            <input type="text" name="Name" class="form-control" value="<?= htmlspecialchars($data['Name'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Contact</label>
                            <input type="text" name="Contact" class="form-control" value="<?= htmlspecialchars($data['Contact'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Date received</label>
                            <input type="date" name="Date" class="form-control" value="<?= htmlspecialchars($data['Date'] ?? ''); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Designation</label>
                            <input type="text" name="Designation" class="form-control" value="<?= htmlspecialchars($data['Designation'] ?? ''); ?>" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label req">Office / organization</label>
                            <input type="text" name="name_of_office_Organization" class="form-control" value="<?= htmlspecialchars($data['name_of_office_Organization'] ?? ''); ?>" required>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Address -->
            <section class="ar-section">
                <div class="ar-section-head">
                    <div class="ar-section-icon"><i class="bi bi-geo-alt"></i></div>
                    <h2>Address<small>Province, municipality, and barangay</small></h2>
                </div>
                <div class="ar-section-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Province</label>
                            <select name="province" id="province" class="form-select">
                                <?= renderOptions($provinces, $savedProvince, 'Select province') ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Municipality / city</label>
                            <select name="municipality" id="municipality" class="form-select">
                                <option value="">Select municipality</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Barangay</label>
                            <select name="barangay" id="barangay" class="form-select">
                                <option value="">Select barangay</option>
                            </select>
                        </div>
                        <?php if ($savedProvince === '' && !empty($data['Address'])): ?>
                            <div class="col-12">
                                <div class="ar-hint">Address on file: <strong><?= htmlspecialchars($data['Address']) ?></strong>. Pick a province, municipality, and barangay to replace it, or leave these blank to keep it.</div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <!-- Remarks & photo -->
            <section class="ar-section">
                <div class="ar-section-head">
                    <div class="ar-section-icon"><i class="bi bi-paperclip"></i></div>
                    <h2>Remarks and photo<small>Optional</small></h2>
                </div>
                <div class="ar-section-body">
                    <div class="row g-3">
                        <?php if ($hasRemarks): ?>
                            <div class="col-12">
                                <label class="form-label">Remarks</label>
                                <textarea name="Remarks" class="form-control" rows="3"><?= htmlspecialchars(rowval($data, $colMap, 'remarks')); ?></textarea>
                            </div>
                        <?php endif; ?>
                        <?php if ($hasPicture): ?>
                            <div class="col-12">
                                <label class="form-label">Picture</label>
                                <div class="upload-box">
                                    <div class="upload-preview" id="picPreview"
                                        <?php if ($currentPicture !== ''): ?>style="background-image:url('<?= htmlspecialchars($currentPicture, ENT_QUOTES) ?>')"<?php endif; ?>>
                                        <?php if ($currentPicture === ''): ?><i class="bi bi-image"></i><?php endif; ?>
                                    </div>
                                    <div class="flex-grow-1">
                                        <input type="file" name="Picture" id="Picture" class="form-control" accept="image/*">
                                        <div class="ar-hint">
                                            <?= $currentPicture !== '' ? 'Current photo shown. Choose a file to replace it.' : 'No photo yet. JPG or PNG, up to 5 MB.' ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>

            <div class="ar-actions">
                <div class="ar-actions-inner">
                    <a href="ar_list.php" class="btn-ar"><i class="bi bi-x-circle"></i> Cancel</a>
                    <button type="submit" class="btn-ar btn-ar-primary" id="saveBtn">
                        <i class="bi bi-check2-circle"></i> <span>Save changes</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('editForm');
            const container = document.getElementById('itemContainer');

            /* ---------- Items ---------- */
            function refreshItems() {
                const rows = container.querySelectorAll('.item-entry');
                rows.forEach((row, i) => {
                    row.querySelector('.item-no').textContent = i === 0 ? 'Item 1' : 'New item ' + (i + 1);
                    row.querySelector('.remove-item').style.display = i === 0 ? 'none' : 'grid';
                });
            }

            document.getElementById('addItemBtn').addEventListener('click', () => {
                const clone = container.children[0].cloneNode(true);
                clone.querySelectorAll('input, select').forEach(f => f.value = '');
                container.appendChild(clone);
                refreshItems();
                clone.querySelector('input').focus();
            });

            container.addEventListener('click', e => {
                const btn = e.target.closest('.remove-item');
                if (btn) {
                    btn.closest('.item-entry').remove();
                    refreshItems();
                }
            });
            refreshItems();

            /* ---------- Picture preview ---------- */
            const pic = document.getElementById('Picture');
            const preview = document.getElementById('picPreview');
            if (pic) {
                pic.addEventListener('change', () => {
                    const file = pic.files[0];
                    if (!file) return;
                    preview.innerHTML = '';
                    preview.style.backgroundImage = 'url(' + URL.createObjectURL(file) + ')';
                });
            }

            /* ---------- Province / municipality / barangay ---------- */
            const province = document.getElementById('province');
            const municipality = document.getElementById('municipality');
            const barangay = document.getElementById('barangay');
            const saved = {
                province: <?= json_encode($savedProvince) ?>,
                municipality: <?= json_encode($savedMunicipality) ?>,
                barangay: <?= json_encode($savedBarangay) ?>
            };

            const postForm = (url, body) => fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: body
            }).then(r => r.text());

            function choose(select, value) {
                if (!value) return;
                let found = Array.from(select.options).some(o => o.value === value);
                if (!found) select.add(new Option(value, value));
                select.value = value;
            }

            function loadMunicipalities(prov) {
                return postForm('ajax/ar_municipalities.php', 'province=' + encodeURIComponent(prov)).then(html => {
                    municipality.innerHTML = html;
                    barangay.innerHTML = '<option value="">Select barangay</option>';
                });
            }

            function loadBarangays(prov, muni) {
                return postForm('ajax/ar_barangays.php',
                    'province=' + encodeURIComponent(prov) + '&municipality=' + encodeURIComponent(muni)
                ).then(html => { barangay.innerHTML = html; });
            }

            province.addEventListener('change', () => {
                if (province.value) loadMunicipalities(province.value);
                else {
                    municipality.innerHTML = '<option value="">Select municipality</option>';
                    barangay.innerHTML = '<option value="">Select barangay</option>';
                }
            });
            municipality.addEventListener('change', () => {
                if (municipality.value) loadBarangays(province.value, municipality.value);
            });

            // Fill the saved address
            if (saved.province) {
                loadMunicipalities(saved.province)
                    .then(() => {
                        choose(municipality, saved.municipality);
                        return saved.municipality ? loadBarangays(saved.province, saved.municipality) : null;
                    })
                    .then(() => choose(barangay, saved.barangay))
                    .catch(err => console.error('Address prefill error:', err));
            }

            /* ---------- Confirm and save ---------- */
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                Swal.fire({
                    title: 'Save these changes?',
                    text: 'This will update the record and refresh its encoded date.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#1f6f54',
                    cancelButtonColor: '#6b7788',
                    confirmButtonText: 'Save changes',
                    cancelButtonText: 'Keep editing'
                }).then(result => {
                    if (result.isConfirmed) {
                        const btn = document.getElementById('saveBtn');
                        btn.disabled = true;
                        btn.querySelector('span').textContent = 'Saving...';
                        form.submit();
                    }
                });
            });
        });
    </script>
</body>

</html>