<?php
session_start();
include 'config.php';

$id = $_GET['id_ac'] ?? 0;
$update_success = false;

// Fetch acknowledgement data
$stmt = $conn->prepare("SELECT * FROM acknowledgement WHERE id_ac = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    header("Location: acknowledgement_list.php");
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Update the SQL prepare statement
    $stmt = $conn->prepare("UPDATE acknowledgement SET 
        Program = ?, Purpose = ?, Fund_Source = ?, Location = ?,
        Name = ?, Contact = ?, Date = ?, Designation = ?,
        name_of_office_Organization = ?, Address = ?, Indicator = ?, encoded = NOW()
        WHERE id_ac = ?");
    
    $stmt->bind_param("sssssssssssi", 
        $_POST['Program'],
        $_POST['Purpose'],
        $_POST['Fund_Source'],
        $_POST['Location'],
        $_POST['Name'],
        $_POST['Contact'],
        $_POST['Date'],
        $_POST['Designation'],
        $_POST['name_of_office_Organization'],
        $_POST['Address'],
        $_POST['Indicator'],
        $id
    );

    if ($stmt->execute()) {
        $update_success = true;
        // Store success message in session to display after redirect
        $_SESSION['update_message'] = "Acknowledgement data has been successfully updated!";
        header("Location: acknowledgement_list.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Acknowledgement</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card shadow">
            <div class="card-header">
                <h3>Edit Acknowledgement</h3>
            </div>
            <div class="card-body">
                <form method="POST" id="editForm">
                    <div class="row g-3">
                      <div class="col-md-6">
                            <label class="form-label">Program</label>
                            <select name="Program" class="form-control">
                                <option value=""></option>
                                <?php
                                $indicators = ["Rice", "Corn", "HVCDP", "Organic", "Livestock", "Halal", 
                                               "DRRM", "TDIF", "SDF", "NFP", "Supplemental Fund"];
                                               
                                foreach ($indicators as $indicator) {
                                    $selected = ($data['Program'] == $indicator) ? 'selected' : '';
                                    echo "<option value=\"$indicator\" $selected>$indicator</option>";
                                }
                                ?>
                            </select>
                        </div>
                       

                         <div class="col-md-6">
                            <label class="form-label">Item</label>
                            <input type="text" name="Item" class="form-control" value="<?php echo htmlspecialchars($data['Item']); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Indicator</label>
                            <select name="Indicator" class="form-control">
                                <option value=""></option>
                                <?php
                                $indicators = ["Bags", "Liters", "Box", "Bottles", "Unit", "Rolls", 
                                               "Sachet", "Pcs", "Pack", "Container", "Gallon", "Head", 
                                               "DRRM 2022", "DRRM 2023"];
                                foreach ($indicators as $indicator) {
                                    $selected = ($data['Indicator'] == $indicator) ? 'selected' : '';
                                    echo "<option value=\"$indicator\" $selected>$indicator</option>";
                                }
                                ?>
                            </select>
                        </div>
                       
                        <!-- <div class="col-md-6">
                            <label class="form-label">Program</label>
                            <input type="text" name="Program" class="form-control" value="<?php echo htmlspecialchars($data['Program']); ?>">
                        </div> -->

                        <div class="col-md-6">
                            <label class="form-label">Purpose</label>
                            <input type="text" name="Purpose" class="form-control" value="<?php echo htmlspecialchars($data['Purpose']); ?>">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Source of fund</label>
                            <select name="Fund_Source" class="form-control" required>
                                <option value="">Select Fund Source</option>
                                <?php
                                $fund_sources = ["ALPAS Rice Program 2020","BAA 2019","BAA 2020", "GAAB 2021", "GAAB 2022", "GAAB 2023", "GAAB 2024", "GAAB 2024 Supplemental Fund", "GAAB 2025", 
                                               "GAA 2023(NFP)", "TDIF 2020", "TDIF 2021", "TDIF 2022", "DRRM 2020", "DRRM 2021", 
                                               "DRRM 2022", "DRRM 2023"];
                                foreach ($fund_sources as $source) {
                                    $selected = ($data['Fund_Source'] == $source) ? 'selected' : '';
                                    echo "<option value=\"$source\" $selected>$source</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Location</label>
                            <input type="text" name="Location" class="form-control" value="<?php echo htmlspecialchars($data['Location']); ?>">
                        </div>

                        <div class="col-12 mt-4">
                            <h5>Received by:</h5>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Signature over printed name</label>
                            <input type="text" name="Name" class="form-control" value="<?php echo htmlspecialchars($data['Name']); ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Contact</label>
                            <input type="text" name="Contact" class="form-control" value="<?php echo htmlspecialchars($data['Contact']); ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Date</label>
                            <input type="date" name="Date" class="form-control" value="<?php echo htmlspecialchars($data['Date']); ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label">Designation</label>
                            <input type="text" name="Designation" class="form-control" value="<?php echo htmlspecialchars($data['Designation']); ?>">
                        </div>

                        <div class="col-md-12">
                            <label class="form-label">Name of office/organization</label>
                            <input type="text" name="name_of_office_Organization" class="form-control" value="<?php echo htmlspecialchars($data['name_of_office_Organization']); ?>">
                        </div>

                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="Address" class="form-control" rows="2"><?php echo htmlspecialchars($data['Address']); ?></textarea>
                        </div>

                        <div class="col-12 text-center mt-4">
                            <a href="acknowledgement_list.php" class="btn btn-secondary btn-lg px-5">
                                <i class="bi bi-x-circle"></i> Cancel
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg px-5 ms-2">
                                <i class="bi bi-save"></i> Save Changes
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Check if there's a success message in the URL
        const urlParams = new URLSearchParams(window.location.search);
        const updateSuccess = urlParams.get('update_success');
        
        if (updateSuccess === 'true') {
            Swal.fire({
                icon: 'success',
                title: 'Success!',
                text: 'Acknowledgement data has been successfully updated!',
                confirmButtonColor: '#3085d6',
                confirmButtonText: 'OK'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Remove the parameter from URL
                    window.history.replaceState({}, document.title, window.location.pathname);
                }
            });
        }

        // Form submission handler
        document.getElementById('editForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            Swal.fire({
                title: 'Are you sure?',
                text: "You want to update this record.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, update it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Submit the form if user confirms
                    this.submit();
                }
            });
        });
    </script>
</body>
</html>