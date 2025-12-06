<?php
require_once 'auth.php';
require_owner_login();
// summary counts
$buildingsCount = (int)$conn->query('SELECT COUNT(*) AS c FROM buildings')->fetch_assoc()['c'];
$unitsCount     = (int)$conn->query('SELECT COUNT(*) AS c FROM units')->fetch_assoc()['c'];
$tenantsCount   = (int)$conn->query('SELECT COUNT(*) AS c FROM tenants')->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Dashboard - MyProperty Manager</title>
	<link rel="stylesheet" href="dashboard.css">
	<script src="dashboard.js" defer></script>
</head>
<body>
<header class="header">
    <div class="container">
        <div class="header-content">
            <div class="logo"><h2>MyPropertyManager</h2></div>
            <nav class="nav">
                <span class="nav-link">Dashboard</span>
                <!-- later: Buildings, Units, Tenants, etc. -->
            </nav>
            <div class="header-actions">
                <span style="margin-right:8px;font-size:0.9rem;">
                    <?= htmlspecialchars($_SESSION['owner_name'] ?? $_SESSION['owner_username']) ?>
                </span>
                <a href="logout.php" class="btn btn-secondary">Logout</a>
            </div>
        </div>
    </div>
</header>

<section class="dashboard-wrapper">
    <div class="container">
        <div class="dashboard-inner">
            <div class="dashboard-header-row">
                <div>
                    <h1 class="dashboard-title">Owner Dashboard</h1>
                    <p class="dashboard-subtitle">
                        Manage buildings, units, tenants, rent and electricity from one place.
                    </p>
                </div>
                <div>
                    <a href="index.html" class="btn btn-outline" style="margin-right:0.5rem;">View Website</a>
                    <a href="logout.php" class="btn btn-primary">Logout</a>
                </div>
            </div>

            <!-- summary numbers (can be 0 for now) -->
            <div class="dashboard-cards">
                <div class="dashboard-card">
                    <div class="dashboard-card-label">Buildings</div>
                    <div class="dashboard-card-value"><?= $buildingsCount ?></div>
                    <div class="dashboard-card-actions">
                        <a href="buildings.php">Manage buildings</a>
                    </div>
                </div>
                <div class="dashboard-card">
                    <div class="dashboard-card-label">Units (Flats/Rooms/Shops)</div>
                    <div class="dashboard-card-value"><?= $unitsCount ?></div>
                    <div class="dashboard-card-actions">
                        <a href="units.php">Manage units</a>
                    </div>
                </div>
                <div class="dashboard-card">
                    <div class="dashboard-card-label">Tenants</div>
                    <div class="dashboard-card-value"><?= $tenantsCount ?></div>
                    <div class="dashboard-card-actions">
                        <a href="tenants.php">Manage tenants</a>
                    </div>
                </div>
            </div>

            <!-- next modules -->
            <div class="dashboard-grid-2">
                <div class="dashboard-panel">
                    <h3>Rent & Electricity</h3>
                    <p><a href="rent.php">Rent due & history</a> – create monthly rent and see due per tenant.</p>
                    <p><a href="electricity.php">Electricity readings</a> – record meter readings & bills.</p>
                    <p><a href="payments.php">Payments</a> – record payments, split between rent & bill.</p>
                </div>

                <div class="dashboard-panel">
                    <h3>Implementation roadmap</h3>
                    <ol style="font-size:0.9rem;margin-left:1.1rem;">
                        <li>Buildings CRUD (buildings.php)</li>
                        <li>Units CRUD (units.php)</li>
                        <li>Tenants + assign to unit (tenants.php)</li>
                        <li>Rent due & ledger (rent.php)</li>
                        <li>Electricity readings & bills (electricity.php)</li>
                        <li>Payments split logic (payments.php)</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</section>



</body>
</html>
