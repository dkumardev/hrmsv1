<?php
require_once 'auth.php';
require_owner_login();
require_once 'db.php';

// flash message via query param
$message = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added')   $message = 'Building added successfully.';
    if ($_GET['msg'] === 'updated') $message = 'Building updated successfully.';
    if ($_GET['msg'] === 'deleted') $message = 'Building deleted.';
}

// ADD building
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_building'])) {
    $name    = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($name !== '') {
        $stmt = $conn->prepare('INSERT INTO buildings (name, address) VALUES (?, ?)');
        $stmt->bind_param('ss', $name, $address);
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: buildings.php?msg=added');
            exit;
        } else {
            $message = 'Error adding building.';
            $stmt->close();
        }
    } else {
        $message = 'Building name is required.';
    }
}

// UPDATE building
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_building'])) {
    $id      = (int)($_POST['id'] ?? 0);
    $name    = trim($_POST['name'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if ($id > 0 && $name !== '') {
        $stmt = $conn->prepare('UPDATE buildings SET name = ?, address = ? WHERE id = ?');
        $stmt->bind_param('ssi', $name, $address, $id);
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: buildings.php?msg=updated');
            exit;
        } else {
            $message = 'Error updating building.';
            $stmt->close();
        }
    } else {
        $message = 'Invalid data for update.';
    }
}

// DELETE building
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_building'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare('DELETE FROM buildings WHERE id = ?');
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: buildings.php?msg=deleted');
            exit;
        } else {
            $message = 'Error deleting building.';
            $stmt->close();
        }
    }
}

// FETCH all buildings
$result = $conn->query('SELECT id, name, address, created_at FROM buildings ORDER BY id DESC');
$buildings = [];
while ($row = $result->fetch_assoc()) {
    $buildings[] = $row;
}

// determine mode and data for form
$editBuilding = null;
$mode = 'add';
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    foreach ($buildings as $b) {
        if ((int)$b['id'] === $editId) {
            $editBuilding = $b;
            $mode = 'edit';
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Buildings - MyProperty Manager</title>
    <link rel="stylesheet" href="buildings.css">
</head>
<body>
<header class="header">
    <div class="container header-content">
        <div class="logo"><h2>MyPropertyManager</h2></div>
        <nav class="nav">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <span class="nav-link active">Buildings</span>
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
                <h1 class="page-title">Buildings</h1>
                <p class="page-subtitle">Add and manage all your buildings here.</p>
            </div>
            <a href="dashboard.php" class="btn-outline-small">← Back to Dashboard</a>
        </div>

        <?php if ($message): ?>
            <div class="alert"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="dashboard-grid">
            <!-- LEFT: Buildings list -->
            <div class="section">
                <h2 class="section-title">Buildings List</h2>
                <?php if (empty($buildings)): ?>
                    <p class="empty-text">No buildings yet. Add your first building!</p>
                <?php else: ?>
                    <?php foreach ($buildings as $b): ?>
						<div class="building-item">
						    <div class="building-main">
						        <h3 class="building-name"><?= htmlspecialchars($b['name']) ?></h3>
						        <p class="building-address">
						            <?= htmlspecialchars($b['address'] ?: 'No address') ?>
						        </p>
						        <small class="building-meta">
						            ID: <?= $b['id'] ?> · Created: <?= htmlspecialchars($b['created_at']) ?>
						        </small>
						    </div>

						    <div class="building-actions-row">
						        <a href="units.php?building_id=<?= $b['id'] ?>" class="btn btn-secondary">
						            Add Unit
						        </a>

						        <a href="buildings.php?edit_id=<?= $b['id'] ?>" class="btn btn-primary">
						            Edit
						        </a>

						        <form method="post" class="inline-form"
						              onsubmit="return confirm('Delete this building?');">
						            <input type="hidden" name="id" value="<?= $b['id'] ?>">
						            <button type="submit" name="delete_building" class="btn btn-danger">
						                Delete
						            </button>
						        </form>
						    </div>
						</div>

                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- RIGHT: Add / Edit building -->
            <div class="section">
                <h2 class="section-title">
                    <?= $mode === 'edit' ? 'Edit Building' : 'Add New Building' ?>
                </h2>
                <form method="post" class="form-vertical">
                    <?php if ($mode === 'edit' && $editBuilding): ?>
                        <input type="hidden" name="id" value="<?= $editBuilding['id'] ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Building Name *</label>
                        <input
                            type="text"
                            name="name"
                            required
                            maxlength="100"
                            placeholder="Building name"
                            value="<?= $mode === 'edit' && $editBuilding ? htmlspecialchars($editBuilding['name']) : '' ?>"
                        >
                    </div>
                    <div class="form-group">
                        <label>Address</label>
                        <textarea
                            name="address"
                            rows="3"
                            maxlength="500"
                            placeholder="Building address"
                        ><?= $mode === 'edit' && $editBuilding ? htmlspecialchars($editBuilding['address']) : '' ?></textarea>
                    </div>
                    <div class="form-actions">
                        <?php if ($mode === 'edit' && $editBuilding): ?>
                            <button type="submit" name="update_building" class="btn btn-primary">
                                Save Changes
                            </button>
                            <a href="buildings.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <button type="submit" name="add_building" class="btn btn-primary">
                                Add Building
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
