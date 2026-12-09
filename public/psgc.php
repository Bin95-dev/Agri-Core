<?php
session_start();
include __DIR__ . '/../includes/header.php';
require __DIR__ . '/../config/database.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>📌 PSGC Records</h2>
        <button class="btn btn-primary" onclick="openAddModal()">
            <i class="bi bi-plus-circle"></i> Add New Record
        </button>
    </div>

    <div class="card shadow">
        <div class="card-body">
            <table id="psgcTable" class="table table-striped table-bordered nowrap" style="width:100%">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Province</th>
                        <th>Municipality / City</th>
                        <th>Barangay</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT * FROM psgc ORDER BY Province, MUNICIPALITY_city, BARANGAY");
                    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($records as $row) {
                        echo "<tr>
                            <td>{$row['id']}</td>
                            <td>{$row['Province']}</td>
                            <td>{$row['MUNICIPALITY_city']}</td>
                            <td>{$row['BARANGAY']}</td>
                            <td class='btn-group'>
                                <button class='btn btn-sm btn-info' onclick='viewRecord({$row['id']})'><i class='bi bi-eye'></i></button>
                                <button class='btn btn-sm btn-warning' onclick='editRecord({$row['id']})'><i class='bi bi-pencil'></i></button>
                            </td>
                        </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="psgcModal" class="modal fade" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 id="modalTitle" class="modal-title">Add New PSGC Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="psgcForm">
                <input type="hidden" name="id" id="recordId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="province" class="form-label">Province</label>
                        <input type="text" class="form-control" id="province" name="Province" required>
                    </div>
                    <div class="mb-3">
                        <label for="municipality" class="form-label">Municipality / City</label>
                        <input type="text" class="form-control" id="municipality" name="MUNICIPALITY_city" required>
                    </div>
                    <div class="mb-3">
                        <label for="barangay" class="form-label">Barangay</label>
                        <input type="text" class="form-control" id="barangay" name="BARANGAY" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Record</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="modal fade" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">PSGC Record Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="viewContent"></div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- jQuery first -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- DataTables JS & Responsive -->
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/2.5.0/js/responsive.bootstrap5.min.js"></script>

<!-- SweetAlert -->
<script src="//cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<!-- Your custom JS -->
<script>
    // Open Add Modal
function openAddModal() {
    $('#modalTitle').text('Add New PSGC Record');
    $('#psgcForm')[0].reset();
    $('#recordId').val('');
    new bootstrap.Modal(document.getElementById('psgcModal')).show();
}

// Open Edit Modal
function editRecord(id) {
    $.getJSON('get_psgc.php?id='+id, function(data){
        $('#modalTitle').text('Edit PSGC Record');
        $('#recordId').val(data.id);
        $('#province').val(data.Province);
        $('#municipality').val(data.MUNICIPALITY_city);
        $('#barangay').val(data.BARANGAY);
        new bootstrap.Modal(document.getElementById('psgcModal')).show();
    }).fail(function(){ 
        Swal.fire('Error','Failed to fetch record','error'); 
    });
}

// View Record
function viewRecord(id) {
    $.getJSON('get_psgc.php?id='+id, function(data){
        let html = `<p><strong>Province:</strong> ${data.Province}</p>
                    <p><strong>Municipality / City:</strong> ${data.MUNICIPALITY_city}</p>
                    <p><strong>Barangay:</strong> ${data.BARANGAY}</p>`;
        $('#viewContent').html(html);
        new bootstrap.Modal(document.getElementById('viewModal')).show();
    }).fail(function(){ Swal.fire('Error','Failed to fetch record','error'); });
}

$(document).ready(function() {
    // Initialize DataTable
    $('#psgcTable').DataTable({
        order: [[1, 'asc']],
        pageLength: 10,
        lengthMenu: [[10, 25, 50, -1],[10, 25, 50, 'All']],
        responsive: true,
        language: {
            search: "🔍 Search:",
            lengthMenu: "Show _MENU_ records per page",
            info: "Showing _START_ to _END_ of _TOTAL_ records",
            infoEmpty: "No records available",
            zeroRecords: "No matching records found",
            paginate: { first: "« First", last: "Last »", next: "›", previous: "‹" }
        }
    });

    // Save Record
    $('#psgcForm').submit(function(e){
        e.preventDefault();
        $.post('psgc_save.php', $(this).serialize(), function(resp){
            if(resp.success){
                Swal.fire('Success', resp.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Error', resp.message, 'error');
            }
        }, 'json').fail(function(){ Swal.fire('Error','Server error','error'); });
    });
});
</script>


