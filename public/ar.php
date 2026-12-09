<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';
$pageTitle = "Acknowledgement Receipt";
include __DIR__ . '/../includes/header.php';
?>

<body>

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
            padding: 32px 16px 120px;
        }

        /* Page header */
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
            color: var(--ar-text);
        }

        .ar-chip i {
            color: var(--ar-primary);
        }

        /* Sections */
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

        /* Fields */
        .form-label {
            font-size: .82rem;
            font-weight: 600;
            color: var(--ar-text);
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

        .form-control::placeholder {
            color: #a3adba;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--ar-primary);
            box-shadow: 0 0 0 3px rgba(31, 111, 84, .15);
            outline: 0;
        }

        /* Item rows */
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
            transition: background .15s, color .15s;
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
            transition: background .15s, border-color .15s;
        }

        .btn-add:hover {
            background: var(--ar-primary-soft);
            border-color: var(--ar-primary);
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

        /* Sticky action bar */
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
            border: 1px solid transparent;
            transition: background .15s, border-color .15s;
        }

        .btn-ar-primary {
            background: var(--ar-primary);
            color: #fff;
        }

        .btn-ar-primary:hover:not(:disabled) {
            background: var(--ar-primary-dark);
            color: #fff;
        }

        .btn-ar-primary:disabled {
            opacity: .7;
            cursor: not-allowed;
        }

        .btn-ar-ghost {
            background: #fff;
            color: var(--ar-text);
            border-color: #d3dbe4;
        }

        .btn-ar-ghost:hover {
            background: #f4f6f8;
        }

        .btn-ar:focus-visible,
        .btn-add:focus-visible,
        .btn-remove:focus-visible {
            outline: 3px solid rgba(31, 111, 84, .35);
            outline-offset: 2px;
        }

        /* Toasts */
        .ar-toast {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
            display: none;
            align-items: flex-start;
            gap: 12px;
            max-width: 360px;
            padding: 14px 16px;
            background: #fff;
            border: 1px solid var(--ar-border);
            border-left: 4px solid var(--ar-primary);
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(16, 24, 40, .14);
            font-size: .92rem;
        }

        .ar-toast.error {
            border-left-color: var(--ar-danger);
        }

        .ar-toast i {
            font-size: 1.2rem;
            color: var(--ar-primary);
        }

        .ar-toast.error i {
            color: var(--ar-danger);
        }

        .ar-toast strong {
            display: block;
            font-weight: 600;
        }

        .ar-toast span {
            color: var(--ar-muted);
        }

        @media (max-width: 576px) {
            .ar-section-body {
                padding: 16px;
            }

            .ar-actions-inner {
                justify-content: stretch;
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

    <!-- TOAST -->
    <div class="ar-toast" id="toast" role="status" aria-live="polite">
        <i class="bi bi-check-circle-fill" id="toastIcon"></i>
        <div>
            <strong id="toastTitle">Saved</strong>
            <span id="toastText"></span>
        </div>
    </div>

    <div class="ar-wrap">

        <!-- Page header -->
        <div class="ar-header">
            <div>
                <h1>Acknowledgement receipt</h1>
                <p>Record items released to a recipient and attach proof of delivery.</p>
            </div>
            <div class="ar-chips">
                <span class="ar-chip">
                    <i class="bi bi-person-circle"></i>
                    <?= htmlspecialchars($_SESSION['role']); ?>: <strong><?= htmlspecialchars($_SESSION['username']); ?></strong>
                </span>
                <span class="ar-chip"><i class="bi bi-calendar3"></i><?= date('F d, Y'); ?></span>
            </div>
        </div>

        <form id="ackForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="created_by" value="<?= htmlspecialchars($_SESSION['username']); ?>">
            <input type="hidden" name="user" value="<?= htmlspecialchars($_SESSION['username']); ?>">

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
                            <select name="Program[]" class="form-select" required>
                                <option value="">Select program</option>
                                <?php
                                $programs = $pdo->query("SELECT program FROM program ORDER BY program ASC");
                                foreach ($programs as $p) {
                                    echo '<option value="' . htmlspecialchars($p['program']) . '">' . htmlspecialchars($p['program']) . '</option>';
                                }
                                ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <div id="itemContainer">
                                <div class="item-entry">
                                    <span class="item-no">Item 1</span>
                                    <button type="button" class="btn-remove remove-item" aria-label="Remove item">
                                        <i class="bi bi-trash3"></i>
                                    </button>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label req">Item description</label>
                                            <input type="text" name="Item[]" class="form-control" placeholder="e.g. Rice seeds, 20 kg sack" required>
                                        </div>
                                        <div class="col-md-3 col-6">
                                            <label class="form-label req">Quantity</label>
                                            <input type="number" name="Quantity[]" class="form-control" min="0" placeholder="0" required>
                                        </div>
                                        <div class="col-md-3 col-6">
                                            <label class="form-label req">Indicator</label>
                                            <select name="Indicator[]" class="form-select" required>
                                                <option value="">Select</option>
                                                <?php
                                                $indicators = $pdo->query("SELECT indicator FROM indicator ORDER BY indicator ASC");
                                                foreach ($indicators as $i) {
                                                    echo '<option value="' . htmlspecialchars($i['indicator']) . '">' . htmlspecialchars($i['indicator']) . '</option>';
                                                }
                                                ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="button" class="btn-add" id="addItemBtn">
                                <i class="bi bi-plus-lg"></i> Add another item
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Details -->
            <section class="ar-section">
                <div class="ar-section-head">
                    <div class="ar-section-icon"><i class="bi bi-card-text"></i></div>
                    <h2>Release details<small>Purpose, funding, and where it was released</small></h2>
                </div>
                <div class="ar-section-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label req">Purpose</label>
                            <input type="text" name="Purpose" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label req">Fund source</label>
                            <select name="Fund_Source" class="form-select" required>
                                <option value="">Select fund source</option>
                                <?php
                                $funds = $pdo->query("SELECT source_of_fund FROM source_fund ORDER BY source_of_fund ASC");
                                foreach ($funds as $f) {
                                    echo '<option value="' . htmlspecialchars($f['source_of_fund']) . '">' . htmlspecialchars($f['source_of_fund']) . '</option>';
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label req">Location</label>
                            <input type="text" name="Location" class="form-control" required>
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
                            <input type="text" name="Name" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Contact</label>
                            <input type="text" name="Contact" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Date received</label>
                            <input type="date" name="Date" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Designation</label>
                            <input type="text" name="Designation" class="form-control" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label req">Office / organization</label>
                            <input type="text" name="name_of_office_Organization" class="form-control" required>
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
                            <label class="form-label req">Province</label>
                            <select name="province" id="province" class="form-select" required>
                                <option value="">Select province</option>
                                <?php
                                $stmt = $pdo->query("SELECT DISTINCT Province FROM psgc ORDER BY Province");
                                while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                    $prov = htmlspecialchars($row['Province'], ENT_QUOTES);
                                    echo "<option value='{$prov}'>{$prov}</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Municipality / city</label>
                            <select name="municipality" id="municipality" class="form-select" required>
                                <option value="">Select municipality</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label req">Barangay</label>
                            <select name="barangay" id="barangay" class="form-select" required>
                                <option value="">Select barangay</option>
                            </select>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Remarks & picture -->
            <section class="ar-section">
                <div class="ar-section-head">
                    <div class="ar-section-icon"><i class="bi bi-paperclip"></i></div>
                    <h2>Remarks and photo<small>Optional</small></h2>
                </div>
                <div class="ar-section-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Remarks</label>
                            <textarea name="Remarks" class="form-control" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Picture</label>
                            <div class="upload-box">
                                <div class="upload-preview" id="picPreview"><i class="bi bi-image"></i></div>
                                <div class="flex-grow-1">
                                    <input type="file" name="Picture" id="Picture" class="form-control" accept="image/*">
                                    <div class="form-text">JPG or PNG. Shows a preview before saving.</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Sticky actions -->
            <div class="ar-actions">
                <div class="ar-actions-inner">
                    <button type="reset" class="btn-ar btn-ar-ghost" id="resetBtn">
                        <i class="bi bi-arrow-counterclockwise"></i> Clear form
                    </button>
                    <button type="submit" class="btn-ar btn-ar-primary" id="saveBtn">
                        <i class="bi bi-check2-circle"></i> <span>Save receipt</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- JS -->
    <script>
        document.addEventListener("DOMContentLoaded", () => {

            const container = document.getElementById("itemContainer");
            const addBtn = document.getElementById("addItemBtn");
            const form = document.getElementById("ackForm");
            const saveBtn = document.getElementById("saveBtn");

            /* ---------- Toast ---------- */
            const toast = document.getElementById("toast");
            let toastTimer;
            function showToast(type, title, text) {
                toast.classList.toggle("error", type === "error");
                document.getElementById("toastIcon").className =
                    type === "error" ? "bi bi-exclamation-circle-fill" : "bi bi-check-circle-fill";
                document.getElementById("toastTitle").textContent = title;
                document.getElementById("toastText").textContent = text || "";
                toast.style.display = "flex";
                clearTimeout(toastTimer);
                if (type === "error") toastTimer = setTimeout(() => toast.style.display = "none", 6000);
            }

            /* ---------- Item rows ---------- */
            function refreshItems() {
                const rows = container.querySelectorAll(".item-entry");
                rows.forEach((row, i) => {
                    row.querySelector(".item-no").textContent = "Item " + (i + 1);
                    row.querySelector(".remove-item").style.display = rows.length > 1 ? "grid" : "none";
                });
            }

            addBtn.addEventListener("click", () => {
                const clone = container.children[0].cloneNode(true);
                clone.querySelectorAll("input, select").forEach(f => f.value = "");
                container.appendChild(clone);
                refreshItems();
                clone.querySelector("input").focus();
            });

            container.addEventListener("click", e => {
                const btn = e.target.closest(".remove-item");
                if (btn) {
                    btn.closest(".item-entry").remove();
                    refreshItems();
                }
            });

            /* ---------- Picture preview ---------- */
            const pic = document.getElementById("Picture");
            const preview = document.getElementById("picPreview");
            function resetPreview() {
                preview.style.backgroundImage = "";
                preview.innerHTML = '<i class="bi bi-image"></i>';
            }
            pic.addEventListener("change", () => {
                const file = pic.files[0];
                if (!file) return resetPreview();
                preview.innerHTML = "";
                preview.style.backgroundImage = "url(" + URL.createObjectURL(file) + ")";
            });

            /* ---------- Reset ---------- */
            form.addEventListener("reset", () => {
                resetPreview();
                while (container.children.length > 1) container.lastElementChild.remove();
                document.getElementById("municipality").innerHTML = '<option value="">Select municipality</option>';
                document.getElementById("barangay").innerHTML = '<option value="">Select barangay</option>';
                setTimeout(refreshItems, 0);
            });

            /* ---------- AJAX submit ---------- */
            form.addEventListener("submit", function (e) {
                e.preventDefault();

                const formData = new FormData(this);

                // ar_save.php expects a single Program value
                const programSelect = this.querySelector('select[name="Program[]"]');
                if (programSelect) {
                    formData.set('Program', programSelect.value);
                    formData.delete('Program[]');
                }

                saveBtn.disabled = true;
                saveBtn.querySelector("span").textContent = "Saving...";

                fetch("ar_save.php", { method: "POST", body: formData })
                    .then(r => r.json())
                    .then(res => {
                        if (res.success) {
                            showToast("success", "Receipt saved", "Taking you back to the list.");
                            setTimeout(() => window.location.href = "ar.php", 1800);
                        } else {
                            showToast("error", "Could not save", res.error || "Check the form and try again.");
                            saveBtn.disabled = false;
                            saveBtn.querySelector("span").textContent = "Save receipt";
                        }
                    })
                    .catch(err => {
                        console.error("Fetch/JSON error:", err);
                        showToast("error", "Something went wrong", "The server did not respond correctly. Check the console for details.");
                        saveBtn.disabled = false;
                        saveBtn.querySelector("span").textContent = "Save receipt";
                    });
            });

            /* ---------- PSGC cascading selects ---------- */
            document.getElementById('province').addEventListener('change', function () {
                fetch('ajax/ar_municipalities.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'province=' + encodeURIComponent(this.value)
                })
                    .then(res => res.text())
                    .then(data => {
                        document.getElementById('municipality').innerHTML = data;
                        document.getElementById('barangay').innerHTML = '<option value="">Select barangay</option>';
                    });
            });

            document.getElementById('municipality').addEventListener('change', function () {
                const province = document.getElementById('province').value;
                fetch('ajax/ar_barangays.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: 'province=' + encodeURIComponent(province) +
                        '&municipality=' + encodeURIComponent(this.value)
                })
                    .then(res => res.text())
                    .then(data => {
                        document.getElementById('barangay').innerHTML = data;
                    });
            });

            refreshItems();
        });
    </script>
</body>