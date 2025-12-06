<?php
require_once 'auth.php';
require_owner_login();
require_once 'db.php';

$unit_id = (int)($_GET['unit_id'] ?? 0);
$preselectTenantId = (int)($_GET['tenant_id'] ?? 0);
$message = '';

if ($unit_id <= 0) {
    die('Invalid unit.');
}

// fetch unit + building
$stmt = $conn->prepare(
    'SELECT u.id, u.unit_name, u.status, u.building_id, b.name AS building_name
     FROM units u
     JOIN buildings b ON b.id = u.building_id
     WHERE u.id = ?'
);
$stmt->bind_param('i', $unit_id);
$stmt->execute();
$unitInfo = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$unitInfo) {
    die('Unit not found.');
}
$building_id = (int)$unitInfo['building_id'];

// fetch active tenants
$tenants = [];
$resT = $conn->query(
    "SELECT id, full_name, phone_number
     FROM tenants
     WHERE tenant_status = 'Active'
     ORDER BY full_name"
);
while ($row = $resT->fetch_assoc()) {
    $tenants[] = $row;
}

// handle assignment submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_tenant'])) {
    $tenant_id        = (int)($_POST['tenant_id'] ?? 0);
    $start_date       = $_POST['start_date'] ?? '';
    $monthly_rent     = (float)($_POST['monthly_rent'] ?? 0);
    $advance_deposit  = (float)($_POST['advance_deposit'] ?? 0);
    $initial_reading  = $_POST['initial_meter_reading'] === '' ? null : (int)$_POST['initial_meter_reading'];
    $remarks          = trim($_POST['remarks'] ?? '');

    if ($tenant_id > 0 && $start_date !== '' && $monthly_rent > 0) {

        // optional: ensure no active assignment for this unit
        $chk = $conn->prepare(
            'SELECT COUNT(*) AS c FROM unit_assignments
             WHERE unit_id = ? AND end_date IS NULL'
        );
        $chk->bind_param('i', $unit_id);
        $chk->execute();
        $cRow = $chk->get_result()->fetch_assoc();
        $chk->close();

        if ((int)$cRow['c'] > 0) {
            $message = 'This unit already has an active assignment. End it before assigning again.';
        } else {
            $stmt = $conn->prepare(
                'INSERT INTO unit_assignments
                 (building_id, unit_id, tenant_id, start_date,
                  monthly_rent, advance_deposit, initial_meter_reading, remarks)
                 VALUES (?,?,?,?,?,?,?,?)'
            );
            // i i i s d d i s
            $stmt->bind_param(
                'iiisddis',
                $building_id, $unit_id, $tenant_id, $start_date,
                $monthly_rent, $advance_deposit, $initial_reading, $remarks
            );
            if ($stmt->execute()) {
                $stmt->close();
                // mark unit occupied
                $up = $conn->prepare("UPDATE units SET status='Occupied' WHERE id=?");
                $up->bind_param('i', $unit_id);
                $up->execute();
                $up->close();

                header('Location: units.php?building_id='.$building_id.'&msg=assigned');
                exit;
            }
            $stmt->close();
            $message = 'Error assigning tenant.';
        }
    } else {
        $message = 'Tenant, start date and monthly rent are required.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Assign Tenant - MyProperty Manager</title>
    <link rel="stylesheet" href="assign_tenant.css">
</head>
<body>
<header class="header">
    <div class="container header-content">
        <div class="logo"><h2>MyPropertyManager</h2></div>
        <nav class="nav">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="buildings.php" class="nav-link">Buildings</a>
            <a href="units.php" class="nav-link">Units</a>
            <span class="nav-link active">Assign Tenant</span>
        </nav>
        <div class="header-actions">
            <span class="header-user">
                <?= htmlspecialchars($_SESSION['owner_name'] ?? $_SESSION['owner_username']) ?>
            </span>
            <a href="logout.php" class="btn btn-secondary">Logout</a>
        </div>
    </div>
</header>

<section class="page-wrapper">
    <div class="container">
        <div class="page-header-row">
            <div>
                <h1 class="page-title">Assign Tenant</h1>
                <p class="page-subtitle">
                    <?= htmlspecialchars($unitInfo['building_name']) ?> ·
                    Unit: <?= htmlspecialchars($unitInfo['unit_name']) ?> ·
                    Current status: <?= htmlspecialchars($unitInfo['status']) ?>
                </p>
            </div>
            <a href="units.php?building_id=<?= $building_id ?>" class="btn-outline-small">
                ← Back to Units
            </a>
        </div>

        <?php if ($message): ?>
            <div class="alert"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="assign-grid">
            <div class="section">
                <h2 class="section-title">Assign Existing Tenant</h2>
                <form method="post" class="form-vertical">
                    <input type="hidden" name="unit_id" value="<?= $unit_id ?>">

                    <div class="form-group">
                        <label>Tenant *</label>
                        <select name="tenant_id" required>
                            <option value="">Select tenant</option>
                            <?php foreach ($tenants as $t): ?>
                                <option value="<?= $t['id'] ?>"
                                    <?= $preselectTenantId === (int)$t['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($t['full_name']) ?>
                                    (<?= htmlspecialchars($t['phone_number']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Start Date *</label>
                        <input type="date" name="start_date" required>
                    </div>

                    <div class="form-group">
                        <label>Monthly Rent *</label>
                        <input type="number" name="monthly_rent" step="0.01" min="0" required>
                    </div>

                    <div class="form-group">
                        <label>Advance Deposit</label>
                        <input type="number" name="advance_deposit" step="0.01" min="0" value="0">
                    </div>

                    <div class="form-group">
                        <label>Initial Meter Reading</label>
                        <input type="number" name="initial_meter_reading" step="1" min="0">
                    </div>

                    <div class="form-group">
                        <label>Remarks</label>
                        <textarea name="remarks" rows="2" maxlength="255"
                                  placeholder="Any special terms or notes."></textarea>
                    </div>

                    <div class="form-actions">
                        <button type="submit" name="assign_tenant" class="btn btn-primary">
                            Assign Tenant
                        </button>
                        <a href="tenants.php?unit_id=<?= $unit_id ?>" class="btn btn-secondary">
                            Add New Tenant
                        </a>
                    </div>
                </form>
            </div>

            <div class="section">
                <h2 class="section-title">Unit Details</h2>
                <p class="detail-line">
                    <strong>Building:</strong> <?= htmlspecialchars($unitInfo['building_name']) ?>
                </p>
                <p class="detail-line">
                    <strong>Unit:</strong> <?= htmlspecialchars($unitInfo['unit_name']) ?>
                </p>
                <p class="detail-line">
                    <strong>Status:</strong> <?= htmlspecialchars($unitInfo['status']) ?>
                </p>
                <p class="detail-note">
                    After assigning, this unit will be marked as <strong>Occupied</strong> and
                    the assignment will appear in rent and electricity modules.
                </p>
            </div>
        </div>
    </div>
</section>
</body>
</html>
