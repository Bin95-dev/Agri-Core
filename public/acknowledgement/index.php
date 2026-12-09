<?php
date_default_timezone_set('Asia/Manila');
session_start();
require __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
require __DIR__ . '/../../includes/header.php';
?>

    <style>
        .popup-message {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            background: #2E7D32;
            color: white;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: none;
            z-index: 9999;
            animation: slideIn 0.3s ease-out;
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        body {
            background-color: #f5f5f9;
        }

        .card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 8px 24px rgba(149, 157, 165, 0.2);
        }

        .card-body {
            padding: 2.5rem;
        }

        .form-control:focus {
            border-color: #696cff;
            box-shadow: 0 0 0 0.25rem rgba(105, 108, 255, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, #696cff 0%, #484bee 100%);
            border: none;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #484bee 0%, #696cff 100%);
            transform: translateY(-1px);
        }

        .item-entry {
            background-color: #ffffff;
            border: 1px solid #e9ecef;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
        }

        .btn-success {
            background: linear-gradient(135deg, #28a745 0%, #218838 100%);
            border: none;
        }

        @media (max-width: 768px) {
            .card-body {
                padding: 1.5rem;
            }

            .btn {
                width: 100%;
                margin-bottom: 0.5rem;
            }
        }
    </style>
</head>
<body class="bg-light">
    <div class="popup-message" id="successMessage">
        <i class="bi bi-check-circle-fill me-2"></i> Data saved successfully!
    </div>

    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-10">
                <div class="card shadow">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="home.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left"></i> Back to Dashboard
                            </a>
                        </div>
                        <div class="text-center mb-4">
                            <h3 class="mt-4">ACKNOWLEDGEMENT RECEIPT</h3>
                            <p class="text-muted">
                                <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['role']); ?>:
                                <strong><?php echo htmlspecialchars($_SESSION['username']); ?></strong>
                                <span class="mx-2">|</span>
                                <i class="bi bi-calendar3 me-1"></i>
                                <?php echo date('F d, Y'); ?>
                            </p>
                        </div>

                        <form id="ackForm" enctype="multipart/form-data">
                            <input type="hidden" name="created_by" value="<?php echo $_SESSION['username']; ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Banner Program</label>
                                    <select name="program" class="form-control" required>
                                        <option value="">Select Program</option>
                                        <option value="Rice">Rice</option>
                                        <option value="Corn">Corn</option>
                                        <option value="HVCDP">HVCDP</option>
                                        <option value="Organic">Organic</option>
                                        <option value="Livestock">Livestock</option>
                                        <option value="Halal">Halal</option>
                                        <option value="DRRM">DRRM</option>
                                        <option value="R&D">R&D</option>
                                        <option value="TDIF">TDIF</option>
                                        <option value="SDF">SDF</option>
                                        <option value="NP">NP</option>
                                      <option value="NP">Supplemental Fund</option>
                                    </select>
                                </div>

                                <div class="col-12">
                                    <div id="itemContainer">
                                        <div class="row item-entry mb-2">
                                            <div class="col-md-5">
                                                <label class="form-label">Item Description</label>
                                                <input type="text" name="Item[]" class="form-control" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Quantity</label>
                                                <input type="number" name="Quantity[]" class="form-control" required>
                                            </div>
                                            <div class="col-md-3">
                                                <label class="form-label">Indicator</label>
                                                <select name="Indicator[]" class="form-control" required>
                                                     <option value="">Select Unit</option>
                                                    <option value="Bags">Bags</option>
                                                    <option value="Liters">Liters</option>
                                                    <option value="Box">Box</option>
                                                    <option value="Bottles">Bottles</option>
                                                     <option value="Heads">Heads</option>
                                                    <option value="Unit">Unit</option>
                                                    <option value="Rolls">Rolls</option>
                                                    <option value="Sachet">Sachet</option>
                                                    <option value="Pcs">Pcs</option>
                                                    <option value="Pack">Pack</option>
                                                    <option value="Container">Container</option>
                                                    <option value="Kgs">Kgs</option>
                                                    <option value="Seedling">Seedling</option>
                                                    <option value="Bundles">Bundles</option>
                                                    <option value="Gallon">Gallon</option>
                                                </select>
                                            </div>
                                            <div class="col-md-1 d-flex align-items-end">
                                                <button type="button" class="btn btn-danger remove-item mb-2" style="display:none">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-success" id="addItemBtn">
                                        <i class="bi bi-plus-circle"></i> Add Item
                                    </button>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Purpose</label>
                                    <input type="text" name="Purpose" class="form-control">
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Source of fund</label>
                                    <select name="Fund_Source" class="form-control" required>
                                        <option value="">Select Fund Source</option>
                                         <option value="BAA 2019">BAA 2019</option>
                                          <option value="ALPAS Rice Program 2020">ALPAS Rice Program 2020</option>
                                        <option value="BAA 2020">BAA 2020</option>
                                        <option value="GAAB 2021">GAAB 2021</option>
                                        <option value="GAAB 2022">GAAB 2022</option>
                                        <option value="GAAB 2023">GAAB 2023</option>
                                        <option value="GAAB 2024">GAAB 2024</option>
                                        <option value="GAAB 2024 SUPPLEMENTAL FUND">GAAB 2024 Supplemental Fund</option>
                                        <option value="GAAB 2025">GAAB 2025</option>
                                        <option value="GAA 2023(NFP)">GAA 2023(NFP)</option>
                                        <option value="TDIF 2020">TDIF 2020</option>
                                        <option value="TDIF 2021">TDIF 2021</option>
                                        <option value="TDIF 2022">TDIF 2022</option>
                                        <option value="DRRM 2020">DRRM 2020</option>
                                        <option value="DRRM 2021">DRRM 2021</option>
                                        <option value="DRRM 2022">DRRM 2022</option>
                                        <option value="DRRM 2023">DRRM 2023</option>
                                    </select>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Location</label>
                                    <input type="text" name="Location" class="form-control">
                                </div>

                                <div class="col-12 mt-4">
                                    <h5>Received by:</h5>
                                </div>

                                <div class="col-md-12">
                                    <label class="form-label">Name</label>
                                    <input type="text" name="Name" class="form-control">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Contact</label>
                                    <input type="text" name="Contact" class="form-control">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Date</label>
                                    <input type="date" name="Date" class="form-control">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Designation</label>
                                    <input type="text" name="Designation" class="form-control">
                                </div>

                                <div class="col-md-12">
                                    <label class="form-label">Name of office/organization</label>
                                    <input type="text" name="name_of_office_Organization" class="form-control">
                                </div>
                                 <!-- <div class="col-md-4">
                                    <label class="form-label">Province</label>
                                    <input type="text" name="province" class="form-control">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Municipality</label>
                                    <input type="text" name="municipality" class="form-control">
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Barangay</label>
                                    <input type="text" name="barangay" class="form-control">
                                </div> -->

                                

                                <div class="col-12">
                                    <label class="form-label">Address</label>
                                    <textarea name="Address" class="form-control" rows="2"></textarea>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Remarks</label>
                                    <textarea name="Remarks" class="form-control" rows="2"></textarea>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Picture</label>
                                    <input type="file" name="Picture" class="form-control" accept="image/*">
                                </div>

                                <input type="hidden" name="user" value="<?php echo htmlspecialchars($_SESSION['username']); ?>">

                                <div class="col-12 text-center mt-4">
                                    <button type="submit" class="btn btn-primary btn-lg px-5" id="submitBtn">
                                        <span id="submitSpinner" class="spinner-border spinner-border-sm me-2 d-none" role="status" aria-hidden="true"></span>
                                        <span id="submitText"><i class="bi bi-save"></i> Save</span>
                                    </button>
                                    <button type="reset" class="btn btn-secondary btn-lg px-5 ms-2">
                                        <i class="bi bi-x-circle"></i> Clear
                                    </button>
                                </div>
                            </div>
                        </form>
                        <!-- END FORM -->
                    </div>
                </div>
            </div>
        </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const container = document.getElementById('itemContainer');
    const addBtn = document.getElementById('addItemBtn');

    addBtn.addEventListener('click', () => {
        const newRow = container.children[0].cloneNode(true);
        newRow.querySelectorAll('input, select').forEach(input => input.value = '');
        newRow.querySelector('.remove-item').style.display = 'block';
        container.appendChild(newRow);
        updateRemoveButtons();
    });

    container.addEventListener('click', e => {
        if (e.target.closest('.remove-item')) {
            e.target.closest('.item-entry').remove();
            updateRemoveButtons();
        }
    });

    function updateRemoveButtons() {
        const removeButtons = container.querySelectorAll('.remove-item');
        removeButtons.forEach(btn => {
            btn.style.display = container.children.length > 1 ? 'block' : 'none';
        });
    }

    const form = document.getElementById('ackForm');
    const submitBtn = document.getElementById('submitBtn');
    const submitSpinner = document.getElementById('submitSpinner');
    const submitText = document.getElementById('submitText');

    form.addEventListener('submit', e => {
        e.preventDefault();

        submitBtn.disabled = true;
        submitSpinner.classList.remove('d-none');
        submitText.innerHTML = 'Saving...';

        const formData = new FormData(form);

        fetch('save_acknowledgement.php', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                document.getElementById('successMessage').style.display = 'block';
                setTimeout(() => window.location.reload(), 1000);
            } else {
                alert(data.error || 'Saving failed');
            }
        })
        .catch(err => {
            console.error(err);
            alert('Failed to save. Please try again.');
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitSpinner.classList.add('d-none');
            submitText.innerHTML = '<i class="bi bi-save"></i> Save';
        });
    });
});
</script>
</body>
</html>
