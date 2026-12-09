<?php
$distributed = filter_input(INPUT_GET, 'distributed', FILTER_VALIDATE_INT);
$seed = filter_input(INPUT_GET, 'seed', FILTER_SANITIZE_STRING);
$farmers = filter_input(INPUT_GET, 'farmers', FILTER_VALIDATE_INT);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Distribution Successful</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
        .success-box { 
            background: #dff0d8; color: #3c763d; padding: 20px; 
            border-radius: 5px; display: inline-block; margin: 20px;
        }
        .btn { 
            display: inline-block; padding: 10px 20px; background: #5cb85c; 
            color: white; text-decoration: none; border-radius: 4px; margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="success-box">
        <h1>Distribution Successful!</h1>
        <p>Distributed <?= htmlspecialchars($distributed) ?> bags of <?= htmlspecialchars($seed) ?></p>
        <p>to <?= htmlspecialchars($farmers) ?> farmers.</p>
    </div>
    <br>
    <a href="distribution.php" class="btn">Back to Farmer Search</a>
    <a href="view_distributions.php" class="btn">View Distribution Records</a>
</body>
</html>