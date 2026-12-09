<?php include '../config.php'; ?>
<!DOCTYPE html>
<html>
<head>
    <title>Seed Distribution Records</title>
    <style>
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
    </style>
</head>
<body>
    <h2>Seed Distribution History</h2>
    <table>
        <tr>
            <th>Date</th>
            <th>RSBSA No</th>
            <th>Farmer Name</th>
            <th>Commodity</th>
            <th>Seed Type</th>
            <th>Quantity</th>
            <th>Remarks</th>
        </tr>
        <?php
        $sql = "SELECT d.*, CONCAT(r.first_name, ' ', r.last_name) AS farmer_name
                FROM seed_distribution d
                JOIN rsbsa_list r ON d.farmer_id = r.id
                ORDER BY d.distribution_date DESC";
        $result = $conn->query($sql);
        
        while($row = $result->fetch_assoc()) {
            echo "<tr>
                    <td>{$row['distribution_date']}</td>
                    <td>{$row['rsbsa_no']}</td>
                    <td>{$row['farmer_name']}</td>
                    <td>{$row['Commodity']}</td>
                    <td>{$row['seed_type']}</td>
                    <td>{$row['quantity']}</td>
                    <td>{$row['remarks']}</td>
                  </tr>";
        }
        ?>
    </table>
    <br>
    <a href="distribute_form.php">New Distribution</a>
</body>
</html>