<?php
require_once 'auth.php';
require_owner_login();
require_once 'db.php';

// fetch buildings for dropdown/filter
$buildings = [];
$resB = $conn->query('SELECT id, name FROM buildings ORDER BY name');
while ($row = $resB->fetch_assoc()) {
    $buildings[] = $row;
}
// distinct floors
$floors = [];
$resF = $conn->query("SELECT DISTINCT floor FROM units WHERE floor IS NOT NULL AND floor <> '' ORDER BY floor");
while ($row = $resF->fetch_assoc()) {
    $floors[] = $row['floor'];
}

// distinct statuses
$statuses = [];
$resS = $conn->query("SELECT DISTINCT status FROM units ORDER BY status");
while ($row = $resS->fetch_assoc()) {
    $statuses[] = $row['status'];
}

// distinct unit types
$types = [];
$resT = $conn->query("SELECT DISTINCT unit_type FROM units ORDER BY unit_type");
while ($row = $resT->fetch_assoc()) {
    $types[] = $row['unit_type'];
}

// selected building from query or form
$selectedBuildingId = isset($_GET['building_id']) ? (int)$_GET['building_id'] : 0;
$floorFilter  = $_GET['floor'] ?? '';
$statusFilter = $_GET['status'] ?? '';
$typeFilter   = $_GET['unit_type'] ?? '';

$message = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added')   $message = 'Unit added successfully.';
    if ($_GET['msg'] === 'updated') $message = 'Unit updated successfully.';
    if ($_GET['msg'] === 'deleted') $message = 'Unit deleted.';
}

/* ADD UNIT */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_unit'])) {
    $building_id = (int)($_POST['building_id'] ?? 0);
    $unit_name   = trim($_POST['unit_name'] ?? '');
    $floor       = trim($_POST['floor'] ?? '');
    $unit_type   = $_POST['unit_type'] ?? 'Room';
    $amenities   = trim($_POST['amenities'] ?? '');
    $status      = $_POST['status'] ?? 'Vacant';

    if ($building_id > 0 && $unit_name !== '') {
        $stmt = $conn->prepare('INSERT INTO units (building_id, unit_name, floor, unit_type, amenities, status)
                                VALUES (?,?,?,?,?,?)');
        $stmt->bind_param('isssss', $building_id, $unit_name, $floor, $unit_type, $amenities, $status);
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: units.php?building_id='.$building_id.'&msg=added');
            exit;
        } else {
            $message = 'Error adding unit.';
            $stmt->close();
        }
    } else {
        $message = 'Building and unit name are required.';
    }
}

/* UPDATE UNIT */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_unit'])) {
    $id          = (int)($_POST['id'] ?? 0);
    $building_id = (int)($_POST['building_id'] ?? 0);
    $unit_name   = trim($_POST['unit_name'] ?? '');
    $floor       = trim($_POST['floor'] ?? '');
    $unit_type   = $_POST['unit_type'] ?? 'Room';
    $amenities   = trim($_POST['amenities'] ?? '');
    $status      = $_POST['status'] ?? 'Vacant';

    if ($id > 0 && $building_id > 0 && $unit_name !== '') {
        $stmt = $conn->prepare('UPDATE units
                                SET building_id=?, unit_name=?, floor=?, unit_type=?, amenities=?, status=?
                                WHERE id=?');
        $stmt->bind_param('isssssi', $building_id, $unit_name, $floor, $unit_type, $amenities, $status, $id);
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: units.php?building_id='.$building_id.'&msg=updated');
            exit;
        } else {
            $message = 'Error updating unit.';
            $stmt->close();
        }
    } else {
        $message = 'Invalid data for update.';
    }
}

/* DELETE UNIT */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_unit'])) {
    $id          = (int)($_POST['id'] ?? 0);
    $building_id = (int)($_POST['building_id'] ?? 0);

    if ($id > 0) {
        $stmt = $conn->prepare('DELETE FROM units WHERE id=?');
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: units.php?building_id='.$building_id.'&msg=deleted');
            exit;
        } else {
            $message = 'Error deleting unit.';
            $stmt->close();
        }
    }
}

/* FETCH UNITS (optionally filtered by building) */
/* FETCH UNITS with dynamic filters */
$units = [];

$sql = "SELECT u.*, b.name AS building_name
        FROM units u
        JOIN buildings b ON b.id = u.building_id
        WHERE 1=1";
$params = [];
$typesStr = "";

// building
if ($selectedBuildingId > 0) {
    $sql      .= " AND u.building_id = ?";
    $typesStr .= "i";
    $params[]  = $selectedBuildingId;
}

// floor
if ($floorFilter !== '') {
    $sql      .= " AND u.floor = ?";
    $typesStr .= "s";
    $params[]  = $floorFilter;
}

// status
if ($statusFilter !== '') {
    $sql      .= " AND u.status = ?";
    $typesStr .= "s";
    $params[]  = $statusFilter;
}

// unit type
if ($typeFilter !== '') {
    $sql      .= " AND u.unit_type = ?";
    $typesStr .= "s";
    $params[]  = $typeFilter;
}

$sql .= " ORDER BY b.name, u.unit_name";

$stmt = $conn->prepare($sql);
if ($typesStr !== "") {
    $stmt->bind_param($typesStr, ...$params);
}
$stmt->execute();
$resU = $stmt->get_result();
while ($row = $resU->fetch_assoc()) {
    $units[] = $row;
}
$stmt->close();

/* Determine form mode for edit */
$editUnit = null;
$mode = 'add';
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    foreach ($units as $u) {
        if ((int)$u['id'] === $editId) {
            $editUnit = $u;
            $mode = 'edit';
            $selectedBuildingId = (int)$u['building_id'];
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Units - MyProperty Manager</title>
    <link rel="stylesheet" href="units.css">
</head>
<body>
<header class="header">
    <div class="container header-content">
        <div class="logo"><h2>MyPropertyManager</h2></div>
        <nav class="nav">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="buildings.php" class="nav-link">Buildings</a>
            <span class="nav-link active">Units</span>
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
                <h1 class="page-title">Units</h1>
                <p class="page-subtitle">Rooms and shops under your buildings.</p>
            </div>
            <a href="buildings.php" class="btn-outline-small">← Back to Buildings</a>
        </div>

        <?php if ($message): ?>
            <div class="alert"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <!-- filter Building + Floor + status + type filters -->
		<form method="get" class="filter-row">
		    <label for="building_id">Building:</label>
		    <select name="building_id" id="building_id" onchange="this.form.submit()">
		        <option value="0">All buildings</option>
		        <?php foreach ($buildings as $b): ?>
		            <option value="<?= $b['id'] ?>"
		                <?= $selectedBuildingId === (int)$b['id'] ? 'selected' : '' ?>>
		                <?= htmlspecialchars($b['name']) ?>
		            </option>
		        <?php endforeach; ?>
		    </select>

		    <label for="floor">Floor:</label>
		    <select name="floor" id="floor" onchange="this.form.submit()">
		        <option value="">All floors</option>
		        <?php foreach ($floors as $f): ?>
		            <option value="<?= htmlspecialchars($f) ?>"
		                <?= $floorFilter === $f ? 'selected' : '' ?>>
		                <?= htmlspecialchars($f) ?>
		            </option>
		        <?php endforeach; ?>
		    </select>

		    <label for="status">Status:</label>
		    <select name="status" id="status" onchange="this.form.submit()">
		        <option value="">All Status</option>
		        <?php foreach ($statuses as $st): ?>
		            <option value="<?= htmlspecialchars($st) ?>"
		                <?= $statusFilter === $st ? 'selected' : '' ?>>
		                <?= htmlspecialchars($st) ?>
		            </option>
		        <?php endforeach; ?>
		    </select>

		    <label for="unit_type">Type:</label>
		    <select name="unit_type" id="unit_type" onchange="this.form.submit()">
		        <option value="">All Types</option>
		        <?php foreach ($types as $t): ?>
		            <option value="<?= htmlspecialchars($t) ?>"
		                <?= $typeFilter === $t ? 'selected' : '' ?>>
		                <?= htmlspecialchars($t) ?>
		            </option>
		        <?php endforeach; ?>
		    </select>

		    <?php if (isset($_GET['edit_id'])): ?>
		        <input type="hidden" name="edit_id" value="<?= (int)$_GET['edit_id'] ?>">
		    <?php endif; ?>
		</form>



        <div class="dashboard-grid">
            <!-- LEFT: Units list -->
            <div class="section">
                <h2 class="section-title">Units List</h2>
                <?php if (empty($units)): ?>
                    <p class="empty-text">No units yet. Add a unit using the form.</p>
                <?php else: ?>
                    <?php foreach ($units as $u): ?>
                        <div class="unit-item">
                            <div class="unit-main">
                                <h3 class="unit-name">
                                    <?= htmlspecialchars($u['unit_name']) ?>
                                    <span class="badge"><?= htmlspecialchars($u['unit_type']) ?></span>
                                </h3>
								<p class="unit-building">
								    <?= htmlspecialchars($u['building_name']) ?>
								    <?php if ($u['floor'] !== null && $u['floor'] !== ''): ?>
								        · Floor: <?= htmlspecialchars($u['floor']) ?>
								    <?php endif; ?>
								</p>
                                <p class="unit-meta">
                                    Status: <span class="status <?= strtolower($u['status']) ?>">
                                        <?= htmlspecialchars($u['status']) ?>
                                    </span>
                                </p>
                            </div>
							<div class="unit-actions-row">
							    <a href="tenants.php?unit_id=<?= $u['id'] ?>" class="btn btn-secondary">
							        Assign
							    </a>

							    <a href="units.php?edit_id=<?= $u['id'] ?>&building_id=<?= $u['building_id'] ?>"
							       class="btn btn-primary">
							        Edit
							    </a>

							    <form method="post" class="inline-form"
							          onsubmit="return confirm('Delete this unit?');">
							        <input type="hidden" name="id" value="<?= $u['id'] ?>">
							        <input type="hidden" name="building_id" value="<?= $u['building_id'] ?>">
							        <button type="submit" name="delete_unit" class="btn btn-danger">
							            Delete
							        </button>
							    </form>
							</div>

                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

			            <!-- RIGHT: Add / Edit unit -->
			            <div class="section">
			                <h2 class="section-title">
			                    <?= $mode === 'edit' ? 'Edit Unit' : 'Add New Unit' ?>
			                </h2>
			                <form method="post" class="form-vertical">
			                    <?php if ($mode === 'edit' && $editUnit): ?>
			                        <input type="hidden" name="id" value="<?= $editUnit['id'] ?>">
			                    <?php endif; ?>

			                    <!-- Building selector -->
			                    <div class="form-group">
			                        <label>Building *</label>
			                        <select name="building_id" required>
			                            <option value="">Select building</option>
			                            <?php foreach ($buildings as $b): ?>
			                                <option value="<?= $b['id'] ?>"
			                                    <?php
			                                    $currentBid = $mode === 'edit' && $editUnit
			                                        ? (int)$editUnit['building_id']
			                                        : $selectedBuildingId;
			                                    if ($currentBid === (int)$b['id']) echo 'selected';
			                                    ?>
			                                >
			                                    <?= htmlspecialchars($b['name']) ?>
			                                </option>
			                            <?php endforeach; ?>
			                        </select>
			                    </div>

			                    <div class="form-group">
			                        <label>Unit Name *</label>
			                        <input
			                            type="text"
			                            name="unit_name"
			                            required
			                            maxlength="100"
			                            placeholder="e.g. Room 101, Shop 2"
			                            value="<?= $mode === 'edit' && $editUnit ? htmlspecialchars($editUnit['unit_name']) : '' ?>"
			                        >
			                    </div>

			                    <div class="form-group">
			                        <label>Floor</label>
			                        <input
			                            type="text"
			                            name="floor"
			                            maxlength="50"
			                            placeholder="e.g. Ground, 1st"
			                            value="<?= $mode === 'edit' && $editUnit ? htmlspecialchars($editUnit['floor']) : '' ?>"
			                        >
			                    </div>

			                    <div class="form-group">
			                        <label>Unit Type</label>
			                        <?php
			                        $typeVal = $mode === 'edit' && $editUnit ? $editUnit['unit_type'] : 'Room';
			                        ?>
			                        <select name="unit_type">
			                            <option value="Room"   <?= $typeVal === 'Room'  ? 'selected' : '' ?>>Room</option>
			                            <option value="Shop"   <?= $typeVal === 'Shop'  ? 'selected' : '' ?>>Shop</option>
			                            <option value="Flat"   <?= $typeVal === 'Flat'  ? 'selected' : '' ?>>Flat</option>
			                        </select>
			                    </div>

			                    <div class="form-group">
			                        <label>Amenities</label>
			                        <textarea
			                            name="amenities"
			                            rows="2"
			                            maxlength="255"
			                            placeholder="Fan, attached bathroom, balcony, shutter etc."
			                        ><?= $mode === 'edit' && $editUnit ? htmlspecialchars($editUnit['amenities']) : '' ?></textarea>
			                    </div>

			                    <div class="form-group">
			                        <label>Status</label>
			                        <?php
			                        $statusVal = $mode === 'edit' && $editUnit ? $editUnit['status'] : 'Vacant';
			                        ?>
			                        <select name="status">
			                            <option value="Vacant"   <?= $statusVal === 'Vacant'   ? 'selected' : '' ?>>Vacant</option>
			                            <option value="Occupied" <?= $statusVal === 'Occupied' ? 'selected' : '' ?>>Occupied</option>
			                        </select>
			                    </div>

			                    <div class="form-actions">
			                        <?php if ($mode === 'edit' && $editUnit): ?>
			                            <button type="submit" name="update_unit" class="btn btn-primary">
			                                Save Changes
			                            </button>
			                            <a href="units.php?building_id=<?= $selectedBuildingId ?>" class="btn btn-secondary">
			                                Cancel
			                            </a>
			                        <?php else: ?>
			                            <button type="submit" name="add_unit" class="btn btn-primary">
			                                Add Unit
			                            </button>
			                        <?php endif; ?>
			                    </div>
			                </form>
			            </div>
			        </div>
			    </div>
			</section>
			</body>
			</html>

