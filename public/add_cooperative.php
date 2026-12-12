<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

$pageTitle = "Add New Cooperative";
include __DIR__ . '/../includes/header.php';

/* ===========================
   LOAD PROVINCES (ALWAYS)
=========================== */
$provinces = $pdo->query("
    SELECT DISTINCT Province
    FROM psgc
    ORDER BY Province
")->fetchAll(PDO::FETCH_ASSOC);

$errors = [];

/* ===========================
   HANDLE FORM SUBMISSION
=========================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Basic info
    $name   = trim($_POST['name'] ?? '');
    $code   = strtoupper(trim($_POST['code'] ?? ''));
    $regNo  = trim($_POST['registration_number'] ?? '');
    $date   = ($_POST['establishment_date'] ?? '') ?: null;
    $status = $_POST['status'] ?? 'active';

    // Address
    $prov = $_POST['prov'] ?? '';
    $mun  = $_POST['mun'] ?? '';
    $brgy = $_POST['brgy'] ?? '';

    // Other fields
    $type     = trim($_POST['type'] ?? '');
    $first    = trim($_POST['first_endorsment'] ?? '');
    $second   = trim($_POST['second_endorsment'] ?? '');
    $members  = (int) ($_POST['no_member'] ?? 0);

    /* ===========================
       VALIDATION
    =========================== */
    if ($name === '') {
        $errors[] = "Cooperative name is required.";
    }

    if (!preg_match('/^[A-Z0-9]{3,20}$/', $code)) {
        $errors[] = "Cooperative code must be 3–20 uppercase letters or numbers.";
    }

    if (!$prov || !$mun || !$brgy) {
        $errors[] = "Please complete the address (Province, Municipality, Barangay).";
    }

    if ($type === '') {
        $errors[] = "Cooperative type is required.";
    }

    if ($members <= 0) {
        $errors[] = "Number of members must be greater than zero.";
    }

    /* ===========================
       SAVE TO DATABASE
    =========================== */
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO cooperatives (
                    cooperative_name,
                    cooperative_code,
                    registration_number,
                    establishment_date,
                    status,
                    prov,
                    mun,
                    brgy,
                    type,
                    first_endorsment,
                    second_endorsment,
                    no_member
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $name,
                $code,
                $regNo,
                $date,
                $status,
                $prov,
                $mun,
                $brgy,
                $type,
                $first,
                $second,
                $members
            ]);

            $_SESSION['success_message'] = "Cooperative added successfully!";
            header("Location: add_cooperative.php");
            exit;

        } catch (PDOException $e) {
            if ($e->errorInfo[1] == 1062) {
                $errors[] = "Cooperative code already exists.";
            } else {
                $errors[] = "Database error occurred.";
                error_log($e->getMessage());
            }
        }
    }
}

/* Helper: keep submitted values after a failed save */
function old($key, $default = '') {
    return htmlspecialchars($_POST[$key] ?? $default);
}
$oldStatus = $_POST['status'] ?? 'active';
?>

<style>
    :root {
        --ac-bg: #f4f6f8;
        --ac-surface: #ffffff;
        --ac-border: #e3e8ee;
        --ac-border-strong: #cfd7e0;
        --ac-text: #1b2430;
        --ac-muted: #64748b;
        --ac-primary: #15803d;
        --ac-primary-hover: #166534;
        --ac-primary-soft: #e8f5ec;
        --ac-danger: #b42318;
        --ac-danger-soft: #fef3f2;
        --ac-radius: 12px;
        --ac-radius-sm: 8px;
    }

    body { background: var(--ac-bg); }

    .ac-page {
        font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        color: var(--ac-text);
        max-width: 960px;
        margin: 0 auto;
        padding: 28px 16px 96px;
    }

    /* ---------- Page header ---------- */
    .ac-breadcrumb {
        display: flex; align-items: center; gap: 8px;
        font-size: .85rem; color: var(--ac-muted); margin-bottom: 10px;
    }
    .ac-breadcrumb a { color: var(--ac-muted); text-decoration: none; }
    .ac-breadcrumb a:hover { color: var(--ac-primary); }
    .ac-breadcrumb i { font-size: .7rem; }

    .ac-title { font-size: 1.6rem; font-weight: 650; letter-spacing: -.02em; margin: 0; }
    .ac-subtitle { color: var(--ac-muted); margin: 4px 0 24px; font-size: .95rem; }

    /* ---------- Cards ---------- */
    .ac-card {
        background: var(--ac-surface);
        border: 1px solid var(--ac-border);
        border-radius: var(--ac-radius);
        box-shadow: 0 1px 2px rgba(16, 24, 40, .04);
        margin-bottom: 20px;
    }
    .ac-card-head {
        display: flex; align-items: center; gap: 12px;
        padding: 18px 24px; border-bottom: 1px solid var(--ac-border);
    }
    .ac-card-icon {
        width: 36px; height: 36px; border-radius: 10px;
        display: grid; place-items: center;
        background: var(--ac-primary-soft); color: var(--ac-primary); font-size: 1.05rem;
        flex-shrink: 0;
    }
    .ac-card-head h2 { font-size: 1rem; font-weight: 600; margin: 0; }
    .ac-card-head p { font-size: .83rem; color: var(--ac-muted); margin: 2px 0 0; }
    .ac-card-body { padding: 24px; }

    /* ---------- Form fields ---------- */
    .ac-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 20px; }
    .ac-grid .ac-full { grid-column: 1 / -1; }
    .ac-grid .ac-third { grid-column: span 1; }
    @media (min-width: 768px) {
        .ac-grid.ac-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .ac-grid.ac-cols-3 .ac-full { grid-column: 1 / -1; }
    }
    @media (max-width: 767.98px) {
        .ac-grid, .ac-grid.ac-cols-3 { grid-template-columns: 1fr; }
    }

    .ac-label { display: block; font-size: .85rem; font-weight: 550; margin-bottom: 6px; color: var(--ac-text); }
    .ac-label .req { color: var(--ac-danger); margin-left: 2px; }
    .ac-hint { font-size: .78rem; color: var(--ac-muted); margin-top: 6px; }

    .ac-input-wrap { position: relative; }
    .ac-input-wrap > i {
        position: absolute; left: 12px; top: 50%; transform: translateY(-50%);
        color: #94a3b8; font-size: .95rem; pointer-events: none;
    }
    .ac-input-wrap .ac-control { padding-left: 38px; }

    .ac-control {
        width: 100%; height: 42px;
        padding: 0 12px;
        font-size: .92rem; color: var(--ac-text);
        background: #fff;
        border: 1px solid var(--ac-border-strong);
        border-radius: var(--ac-radius-sm);
        transition: border-color .15s, box-shadow .15s, background .15s;
        appearance: none; -webkit-appearance: none;
    }
    select.ac-control {
        padding-right: 36px;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='%2364748b' viewBox='0 0 16 16'%3E%3Cpath d='M1.646 4.646a.5.5 0 0 1 .708 0L8 10.293l5.646-5.647a.5.5 0 0 1 .708.708l-6 6a.5.5 0 0 1-.708 0l-6-6a.5.5 0 0 1 0-.708z'/%3E%3C/svg%3E");
        background-repeat: no-repeat; background-position: right 12px center;
    }
    .ac-control::placeholder { color: #9aa5b4; }
    .ac-control:hover:not(:disabled) { border-color: #aab5c3; }
    .ac-control:focus {
        outline: none; border-color: var(--ac-primary);
        box-shadow: 0 0 0 4px rgba(21, 128, 61, .14);
    }
    .ac-control:disabled { background-color: #f1f4f7; color: #9aa5b4; cursor: not-allowed; }
    .ac-control.is-invalid { border-color: var(--ac-danger); }
    .ac-control.is-invalid:focus { box-shadow: 0 0 0 4px rgba(180, 35, 24, .14); }
    .ac-code { text-transform: uppercase; letter-spacing: .04em; }

    /* ---------- Status segmented control ---------- */
    .ac-segment { display: inline-flex; padding: 4px; gap: 4px; background: #eef1f5; border-radius: 10px; flex-wrap: wrap; }
    .ac-segment input { position: absolute; opacity: 0; pointer-events: none; }
    .ac-segment label {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 8px 16px; border-radius: 8px; cursor: pointer;
        font-size: .88rem; font-weight: 500; color: var(--ac-muted);
        transition: background .15s, color .15s, box-shadow .15s;
        margin: 0;
    }
    .ac-segment label .dot { width: 8px; height: 8px; border-radius: 50%; background: #94a3b8; }
    .ac-segment input:checked + label { background: #fff; color: var(--ac-text); box-shadow: 0 1px 3px rgba(16,24,40,.12); }
    .ac-segment input[value="active"]:checked + label .dot { background: #16a34a; }
    .ac-segment input[value="inactive"]:checked + label .dot { background: #94a3b8; }
    .ac-segment input[value="suspended"]:checked + label .dot { background: #dc2626; }
    .ac-segment input:focus-visible + label { outline: 2px solid var(--ac-primary); outline-offset: 2px; }

    /* ---------- Alert ---------- */
    .ac-alert {
        display: flex; gap: 12px;
        background: var(--ac-danger-soft); border: 1px solid #fecdca;
        border-radius: var(--ac-radius); padding: 14px 18px; margin-bottom: 20px; color: #912018;
    }
    .ac-alert > i { font-size: 1.15rem; margin-top: 1px; }
    .ac-alert strong { display: block; font-weight: 600; margin-bottom: 4px; }
    .ac-alert ul { margin: 0; padding-left: 18px; font-size: .88rem; }

    /* ---------- Sticky action bar ---------- */
    .ac-actions {
        position: sticky; bottom: 0; z-index: 5;
        display: flex; justify-content: space-between; align-items: center; gap: 12px;
        background: rgba(255,255,255,.92); backdrop-filter: blur(6px);
        border: 1px solid var(--ac-border); border-radius: var(--ac-radius);
        padding: 14px 20px; box-shadow: 0 -4px 16px rgba(16,24,40,.06);
    }
    .ac-actions .note { font-size: .82rem; color: var(--ac-muted); }
    .ac-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 8px;
        height: 42px; padding: 0 20px; font-size: .92rem; font-weight: 550;
        border-radius: var(--ac-radius-sm); border: 1px solid transparent;
        text-decoration: none; cursor: pointer; transition: background .15s, border-color .15s, box-shadow .15s;
    }
    .ac-btn-primary { background: var(--ac-primary); color: #fff; }
    .ac-btn-primary:hover { background: var(--ac-primary-hover); color: #fff; }
    .ac-btn-primary:focus-visible { outline: none; box-shadow: 0 0 0 4px rgba(21,128,61,.25); }
    .ac-btn-primary:disabled { opacity: .7; cursor: progress; }
    .ac-btn-ghost { background: #fff; color: var(--ac-text); border-color: var(--ac-border-strong); }
    .ac-btn-ghost:hover { background: #f6f8fa; color: var(--ac-text); }
    @media (max-width: 575.98px) {
        .ac-actions .note { display: none; }
        .ac-actions { justify-content: flex-end; }
    }

    /* ---------- Toast ---------- */
    .ac-toast {
        position: fixed; right: 20px; bottom: 20px; z-index: 1080;
        display: flex; align-items: center; gap: 12px;
        background: #fff; border: 1px solid var(--ac-border); border-left: 4px solid #16a34a;
        border-radius: 10px; padding: 14px 18px; box-shadow: 0 10px 30px rgba(16,24,40,.14);
        animation: acToastIn .25s ease-out;
    }
    .ac-toast i { color: #16a34a; font-size: 1.2rem; }
    .ac-toast.hide { opacity: 0; transform: translateY(8px); transition: opacity .25s, transform .25s; }
    @keyframes acToastIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }

    @media (prefers-reduced-motion: reduce) {
        .ac-toast, .ac-control, .ac-btn { animation: none; transition: none; }
    }
</style>

<div class="ac-page">

    <!-- Page header -->
    <nav class="ac-breadcrumb" aria-label="Breadcrumb">
        <a href="cooperatives.php">Cooperatives</a>
        <i class="bi bi-chevron-right"></i>
        <span>Add new</span>
    </nav>
    <h1 class="ac-title">Add new cooperative</h1>
    <p class="ac-subtitle">Enter the cooperative's details. Fields marked with * are required.</p>

    <?php if (!empty($errors)): ?>
        <div class="ac-alert" role="alert">
            <i class="bi bi-exclamation-circle-fill"></i>
            <div>
                <strong>Please fix the following before saving</strong>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form method="POST" id="coopForm" novalidate>

        <!-- Basic information -->
        <section class="ac-card">
            <header class="ac-card-head">
                <div class="ac-card-icon"><i class="bi bi-people"></i></div>
                <div>
                    <h2>Basic information</h2>
                    <p>Name, code, type and membership size.</p>
                </div>
            </header>
            <div class="ac-card-body">
                <div class="ac-grid">

                    <div class="ac-full">
                        <label class="ac-label" for="name">Cooperative name <span class="req">*</span></label>
                        <input type="text" id="name" name="name" class="ac-control"
                               placeholder="e.g. Sunrise Farmers Multi-Purpose Cooperative"
                               value="<?= old('name') ?>" required>
                    </div>

                    <div>
                        <label class="ac-label" for="code">Cooperative code <span class="req">*</span></label>
                        <div class="ac-input-wrap">
                            <i class="bi bi-hash"></i>
                            <input type="text" id="code" name="code" class="ac-control ac-code"
                                   pattern="[A-Z0-9]{3,20}" maxlength="20"
                                   title="3–20 uppercase letters or numbers"
                                   placeholder="SFMPC01"
                                   value="<?= old('code') ?>" required>
                        </div>
                        <div class="ac-hint">3–20 uppercase letters or numbers.</div>
                    </div>

                    <div>
                        <label class="ac-label" for="type">Cooperative type <span class="req">*</span></label>
                        <input type="text" id="type" name="type" class="ac-control"
                               placeholder="e.g. Agricultural, Credit, Multi-purpose"
                               value="<?= old('type') ?>" required>
                    </div>

                    <div>
                        <label class="ac-label" for="no_member">Number of members <span class="req">*</span></label>
                        <div class="ac-input-wrap">
                            <i class="bi bi-person-lines-fill"></i>
                            <input type="number" id="no_member" name="no_member" class="ac-control"
                                   min="1" placeholder="0" value="<?= old('no_member') ?>" required>
                        </div>
                    </div>

                    <div>
                        <label class="ac-label">Status <span class="req">*</span></label>
                        <div class="ac-segment" role="radiogroup" aria-label="Status">
                            <input type="radio" name="status" id="st_active" value="active" <?= $oldStatus === 'active' ? 'checked' : '' ?>>
                            <label for="st_active"><span class="dot"></span>Active</label>

                            <input type="radio" name="status" id="st_inactive" value="inactive" <?= $oldStatus === 'inactive' ? 'checked' : '' ?>>
                            <label for="st_inactive"><span class="dot"></span>Inactive</label>

                            <input type="radio" name="status" id="st_suspended" value="suspended" <?= $oldStatus === 'suspended' ? 'checked' : '' ?>>
                            <label for="st_suspended"><span class="dot"></span>Suspended</label>
                        </div>
                    </div>

                </div>
            </div>
        </section>

        <!-- Location -->
        <section class="ac-card">
            <header class="ac-card-head">
                <div class="ac-card-icon"><i class="bi bi-geo-alt"></i></div>
                <div>
                    <h2>Location</h2>
                    <p>Choose the province first; the other lists update automatically.</p>
                </div>
            </header>
            <div class="ac-card-body">
                <div class="ac-grid ac-cols-3">

                    <div>
                        <label class="ac-label" for="prov">Province <span class="req">*</span></label>
                        <select name="prov" id="prov" class="ac-control" required>
                            <option value="">Select province</option>
                            <?php foreach ($provinces as $p): ?>
                                <option value="<?= htmlspecialchars($p['Province']) ?>"
                                    <?= (($_POST['prov'] ?? '') === $p['Province']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($p['Province']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="ac-label" for="mun">Municipality / City <span class="req">*</span></label>
                        <select name="mun" id="mun" class="ac-control" disabled required>
                            <option value="">Select municipality</option>
                        </select>
                    </div>

                    <div>
                        <label class="ac-label" for="brgy">Barangay <span class="req">*</span></label>
                        <select name="brgy" id="brgy" class="ac-control" disabled required>
                            <option value="">Select barangay</option>
                        </select>
                    </div>

                </div>
            </div>
        </section>

        <!-- Registration & endorsements -->
        <section class="ac-card">
            <header class="ac-card-head">
                <div class="ac-card-icon"><i class="bi bi-patch-check"></i></div>
                <div>
                    <h2>Registration and endorsements</h2>
                    <p>Official registration details and endorsing parties.</p>
                </div>
            </header>
            <div class="ac-card-body">
                <div class="ac-grid">

                    <div>
                        <label class="ac-label" for="registration_number">Registration number</label>
                        <div class="ac-input-wrap">
                            <i class="bi bi-file-earmark-text"></i>
                            <input type="text" id="registration_number" name="registration_number" class="ac-control"
                                   placeholder="Optional" value="<?= old('registration_number') ?>">
                        </div>
                    </div>

                    <div>
                        <label class="ac-label" for="establishment_date">Establishment date</label>
                        <input type="date" id="establishment_date" name="establishment_date" class="ac-control"
                               value="<?= old('establishment_date') ?>">
                    </div>

                    <div>
                        <label class="ac-label" for="first_endorsment">First endorsement <span class="req">*</span></label>
                        <input type="text" id="first_endorsment" name="first_endorsment" class="ac-control"
                               value="<?= old('first_endorsment') ?>" required>
                    </div>

                    <div>
                        <label class="ac-label" for="second_endorsment">Second endorsement <span class="req">*</span></label>
                        <input type="text" id="second_endorsment" name="second_endorsment" class="ac-control"
                               value="<?= old('second_endorsment') ?>" required>
                    </div>

                </div>
            </div>
        </section>

        <!-- Actions -->
        <div class="ac-actions">
            <span class="note"><i class="bi bi-info-circle"></i> Review the details before saving.</span>
            <div class="d-flex gap-2">
                <a href="cooperatives.php" class="ac-btn ac-btn-ghost">Cancel</a>
                <button type="submit" class="ac-btn ac-btn-primary" id="saveBtn">
                    <i class="bi bi-check2-circle"></i> <span>Save cooperative</span>
                </button>
            </div>
        </div>

    </form>
</div>

<!-- SUCCESS TOAST -->
<?php if (!empty($_SESSION['success_message'])): ?>
<div class="ac-toast" id="acToast" role="status">
    <i class="bi bi-check-circle-fill"></i>
    <div><?= htmlspecialchars($_SESSION['success_message']) ?></div>
</div>
<?php unset($_SESSION['success_message']); endif; ?>

<script>
(function () {
    const form  = document.getElementById('coopForm');
    const prov  = document.getElementById('prov');
    const mun   = document.getElementById('mun');
    const brgy  = document.getElementById('brgy');
    const code  = document.getElementById('code');
    const saveBtn = document.getElementById('saveBtn');

    // Values to restore after a failed save
    const saved = {
        mun:  <?= json_encode($_POST['mun']  ?? '') ?>,
        brgy: <?= json_encode($_POST['brgy'] ?? '') ?>
    };

    const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

    function fill(select, placeholder, rows, key, selected) {
        select.innerHTML = `<option value="">${placeholder}</option>` +
            rows.map(r => `<option value="${esc(r[key])}"${r[key] === selected ? ' selected' : ''}>${esc(r[key])}</option>`).join('');
        select.disabled = false;
    }

    function reset(select, placeholder) {
        select.innerHTML = `<option value="">${placeholder}</option>`;
        select.disabled = true;
    }

    function loadMunicipalities(selected) {
        if (!prov.value) { reset(mun, 'Select municipality'); reset(brgy, 'Select barangay'); return Promise.resolve(); }
        mun.innerHTML = '<option value="">Loading…</option>';
        mun.disabled = true;
        reset(brgy, 'Select barangay');
        return fetch('ajax/get_municipalities.php?prov=' + encodeURIComponent(prov.value))
            .then(res => res.json())
            .then(data => fill(mun, 'Select municipality', data, 'MUNICIPALITY_city', selected))
            .catch(() => reset(mun, 'Could not load. Try again.'));
    }

    function loadBarangays(selected) {
        if (!mun.value) { reset(brgy, 'Select barangay'); return Promise.resolve(); }
        brgy.innerHTML = '<option value="">Loading…</option>';
        brgy.disabled = true;
        return fetch(`ajax/get_barangays.php?prov=${encodeURIComponent(prov.value)}&mun=${encodeURIComponent(mun.value)}`)
            .then(res => res.json())
            .then(data => fill(brgy, 'Select barangay', data, 'BARANGAY', selected))
            .catch(() => reset(brgy, 'Could not load. Try again.'));
    }

    prov.addEventListener('change', () => loadMunicipalities(''));
    mun.addEventListener('change', () => loadBarangays(''));

    // Restore cascade after validation error
    if (prov.value && saved.mun) {
        loadMunicipalities(saved.mun).then(() => loadBarangays(saved.brgy));
    }

    // Code: always uppercase, letters and numbers only
    code.addEventListener('input', () => {
        code.value = code.value.toUpperCase().replace(/[^A-Z0-9]/g, '');
    });

    // Light client-side validation with inline highlighting
    form.addEventListener('submit', function (e) {
        let firstInvalid = null;
        form.querySelectorAll('[required]').forEach(el => {
            const bad = el.disabled || !el.value.trim() || (el.pattern && !new RegExp('^' + el.pattern + '$').test(el.value));
            el.classList.toggle('is-invalid', bad);
            if (bad && !firstInvalid) firstInvalid = el;
        });
        if (firstInvalid) {
            e.preventDefault();
            firstInvalid.focus();
            return;
        }
        saveBtn.disabled = true;
        saveBtn.querySelector('span').textContent = 'Saving…';
    });

    form.addEventListener('input', e => e.target.classList.remove('is-invalid'));
    form.addEventListener('change', e => e.target.classList.remove('is-invalid'));

    // Auto-dismiss success toast
    const toast = document.getElementById('acToast');
    if (toast) {
        setTimeout(() => {
            toast.classList.add('hide');
            setTimeout(() => toast.remove(), 300);
        }, 3500);
    }
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>