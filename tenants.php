<?php
require_once 'auth.php';
require_owner_login();
require_once 'db.php';

// ----- MESSAGES -----
$message = '';
if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'added')   $message = 'Tenant added successfully.';
    if ($_GET['msg'] === 'updated') $message = 'Tenant updated successfully.';
    if ($_GET['msg'] === 'deleted') $message = 'Tenant deleted.';
}

// ----- ADD TENANT -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_tenant'])) {
    $full_name       = trim($_POST['full_name'] ?? '');
    $father_name     = trim($_POST['father_name'] ?? '');
    $phone_number    = trim($_POST['phone_number'] ?? '');
    $current_address = trim($_POST['current_address'] ?? '');
    $id_proof_type   = trim($_POST['id_proof_type'] ?? '');
    $id_proof_number = trim($_POST['id_proof_number'] ?? '');
    $tenant_status   = $_POST['tenant_status'] ?? 'Active';
    $id_proof_file   = null;

    if ($full_name !== '' && $father_name !== '' && $phone_number !== '') {

        if (!empty($_FILES['id_proof_file']['name'])) {
            $uploadDir  = 'id_proofs/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }

            $ext = pathinfo($_FILES['id_proof_file']['name'], PATHINFO_EXTENSION);
            $safeName  = preg_replace('/[^a-z0-9]+/i', '_', strtolower($full_name));
            $safePhone = preg_replace('/\D+/', '', $phone_number);
            $newFileName = $safeName . '_' . $safePhone . '.' . $ext;
            $targetPath  = $uploadDir . $newFileName;

            if (move_uploaded_file($_FILES['id_proof_file']['tmp_name'], $targetPath)) {
                $id_proof_file = $targetPath;
            }
        }

        $stmt = $conn->prepare(
            'INSERT INTO tenants (full_name, father_name, phone_number, current_address,
                                  id_proof_type, id_proof_number, id_proof_file, tenant_status)
             VALUES (?,?,?,?,?,?,?,?)'
        );
        $stmt->bind_param(
            'ssssssss',
            $full_name, $father_name, $phone_number, $current_address,
            $id_proof_type, $id_proof_number, $id_proof_file, $tenant_status
        );
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: tenants.php?msg=added');
            exit;
        }
        $stmt->close();
        $message = 'Error adding tenant.';
    } else {
        $message = 'Full name, father name and phone are required.';
    }
}

// ----- UPDATE TENANT -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_tenant'])) {
    $id             = (int)($_POST['id'] ?? 0);
    $full_name       = trim($_POST['full_name'] ?? '');
    $father_name     = trim($_POST['father_name'] ?? '');
    $phone_number    = trim($_POST['phone_number'] ?? '');
    $current_address = trim($_POST['current_address'] ?? '');
    $id_proof_type   = trim($_POST['id_proof_type'] ?? '');
    $id_proof_number = trim($_POST['id_proof_number'] ?? '');
    $tenant_status   = $_POST['tenant_status'] ?? 'Active';
    $id_proof_file   = $_POST['existing_id_proof_file'] ?? null;

    if ($id > 0 && $full_name !== '' && $father_name !== '' && $phone_number !== '') {

        if (!empty($_FILES['id_proof_file']['name'])) {
            $uploadDir  = 'id_proofs/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }

            $ext = pathinfo($_FILES['id_proof_file']['name'], PATHINFO_EXTENSION);
            $safeName  = preg_replace('/[^a-z0-9]+/i', '_', strtolower($full_name));
            $safePhone = preg_replace('/\D+/', '', $phone_number);
            $newFileName = $safeName . '_' . $safePhone . '.' . $ext;
            $targetPath  = $uploadDir . $newFileName;

            if (move_uploaded_file($_FILES['id_proof_file']['tmp_name'], $targetPath)) {
                $id_proof_file = $targetPath;
            }
        }

        $stmt = $conn->prepare(
            'UPDATE tenants
             SET full_name=?, father_name=?, phone_number=?, current_address=?,
                 id_proof_type=?, id_proof_number=?, id_proof_file=?, tenant_status=?
             WHERE id=?'
        );
        $stmt->bind_param(
            'ssssssssi',
            $full_name, $father_name, $phone_number, $current_address,
            $id_proof_type, $id_proof_number, $id_proof_file, $tenant_status, $id
        );
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: tenants.php?msg=updated');
            exit;
        }
        $stmt->close();
        $message = 'Error updating tenant.';
    } else {
        $message = 'Invalid data for update.';
    }
}

// ----- DELETE TENANT -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_tenant'])) {
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare('DELETE FROM tenants WHERE id=?');
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            $stmt->close();
            header('Location: tenants.php?msg=deleted');
            exit;
        }
        $stmt->close();
        $message = 'Error deleting tenant.';
    }
}

// ----- FETCH TENANTS -----
$tenants = [];
$result = $conn->query('SELECT * FROM tenants ORDER BY id DESC');
while ($row = $result->fetch_assoc()) {
    $tenants[] = $row;
}

// ----- MODE / EDIT DATA -----
$editTenant = null;
$mode = 'add';
if (isset($_GET['edit_id'])) {
    $editId = (int)$_GET['edit_id'];
    foreach ($tenants as $t) {
        if ((int)$t['id'] === $editId) {
            $editTenant = $t;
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
    <title>Tenants - MyProperty Manager</title>
    <link rel="stylesheet" href="tenants.css">
</head>
<body>
<header class="header">
    <div class="container header-content">
        <div class="logo"><h2>MyPropertyManager</h2></div>
        <nav class="nav">
            <a href="dashboard.php" class="nav-link">Dashboard</a>
            <a href="buildings.php" class="nav-link">Buildings</a>
            <a href="units.php" class="nav-link">Units</a>
            <span class="nav-link active">Tenants</span>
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
                <h1 class="page-title">Tenants</h1>
                <p class="page-subtitle">Manage all your tenants and their ID proofs.</p>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="dashboard-grid">
            <!-- LEFT: Tenants list -->
            <div class="section">
                <h2 class="section-title">Tenants List</h2>
                <?php if (empty($tenants)): ?>
                    <p class="empty-text">No tenants yet. Add your first tenant.</p>
                <?php else: ?>
                    <?php foreach ($tenants as $t): ?>
                        <div class="tenant-item">
                            <div class="tenant-main">
                                <h3 class="tenant-name">
                                    <?= htmlspecialchars($t['full_name']) ?>
                                    <span class="badge <?= $t['tenant_status']==='Active'?'badge-active':'badge-inactive' ?>">
                                        <?= htmlspecialchars($t['tenant_status']) ?>
                                    </span>
                                </h3>
                                <p class="tenant-meta">
                                    Father: <?= htmlspecialchars($t['father_name']) ?> ·
                                    Phone: <?= htmlspecialchars($t['phone_number']) ?>
                                </p>
                                <?php if (!empty($t['current_address'])): ?>
                                    <p class="tenant-meta">
                                        <?= htmlspecialchars($t['current_address']) ?>
                                    </p>
                                <?php endif; ?>
                                <?php if (!empty($t['id_proof_type']) && !empty($t['id_proof_number'])): ?>
                                    <p class="tenant-meta">
                                        Proof: <?= htmlspecialchars($t['id_proof_type']) ?> -
                                        <?= htmlspecialchars($t['id_proof_number']) ?>
                                        <?php if (!empty($t['id_proof_file'])): ?>
                                            · <a href="<?= htmlspecialchars($t['id_proof_file']) ?>" target="_blank">View file</a>
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>
                            </div>
							<div class="tenant-actions-row">
							    <a href="assign_tenant.php?tenant_id=<?= $t['id'] ?>" class="btn btn-secondary">
							        Assign
							    </a>

							    <a href="tenants.php?edit_id=<?= $t['id'] ?>" class="btn btn-primary">
							        Edit
							    </a>

							    <form method="post" class="inline-form"
							          onsubmit="return confirm('Delete this tenant?');">
							        <input type="hidden" name="id" value="<?= $t['id'] ?>">
							        <button type="submit" name="delete_tenant" class="btn btn-danger">
							            Delete
							        </button>
							    </form>
							</div>

                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- RIGHT: Add / Edit tenant -->
            <div class="section">
                <h2 class="section-title">
                    <?= $mode === 'edit' ? 'Edit Tenant' : 'Add New Tenant' ?>
                </h2>
                <form method="post" class="form-vertical" enctype="multipart/form-data">
                    <?php if ($mode === 'edit' && $editTenant): ?>
                        <input type="hidden" name="id" value="<?= $editTenant['id'] ?>">
                        <input type="hidden" name="existing_id_proof_file"
                               value="<?= htmlspecialchars($editTenant['id_proof_file'] ?? '') ?>">
                    <?php endif; ?>

                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" required maxlength="150"
                               value="<?= $mode==='edit' && $editTenant ? htmlspecialchars($editTenant['full_name']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label>Father's Name *</label>
                        <input type="text" name="father_name" required maxlength="150"
                               value="<?= $mode==='edit' && $editTenant ? htmlspecialchars($editTenant['father_name']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label>Phone Number *</label>
                        <input type="text" name="phone_number" id="phone_number" required maxlength="20"
                               value="<?= $mode==='edit' && $editTenant ? htmlspecialchars($editTenant['phone_number']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label>Current Address</label>
                        <textarea name="current_address" rows="2" maxlength="255"><?=
                            $mode==='edit' && $editTenant ? htmlspecialchars($editTenant['current_address']) : '' ?></textarea>
                    </div>

					<div class="form-group">
					    <label>ID Proof Type</label>
					    <?php
					    $proofVal = $mode==='edit' && $editTenant
					        ? ($editTenant['id_proof_type'] ?? '')
					        : '';
					    ?>
					    <select name="id_proof_type">
					        <option value="">Select proof type</option>
					        <option value="Aadhar"      <?= $proofVal==='Aadhar'      ? 'selected' : '' ?>>Aadhar Card</option>
					        <option value="PAN"         <?= $proofVal==='PAN'         ? 'selected' : '' ?>>PAN Card</option>
					        <option value="Voter ID"    <?= $proofVal==='Voter ID'    ? 'selected' : '' ?>>Voter ID Card</option>
					        <option value="Driving Lic" <?= $proofVal==='Driving Lic' ? 'selected' : '' ?>>Driving Licence</option>
					        <option value="Passport"    <?= $proofVal==='Passport'    ? 'selected' : '' ?>>Passport</option>
					        <option value="Other"       <?= $proofVal==='Other'       ? 'selected' : '' ?>>Other</option>
					    </select>
					</div>

                    <div class="form-group">
                        <label>ID Proof Number</label>
                        <input type="text" name="id_proof_number" maxlength="100"
                               value="<?= $mode==='edit' && $editTenant ? htmlspecialchars($editTenant['id_proof_number']) : '' ?>">
                    </div>

                    <div class="form-group">
                        <label>Tenant Status</label>
                        <?php
                        $statusVal = $mode==='edit' && $editTenant
                            ? ($editTenant['tenant_status'] ?? 'Active')
                            : 'Active';
                        ?>
                        <select name="tenant_status">
                            <option value="Active"   <?= $statusVal==='Active'   ? 'selected' : '' ?>>Active</option>
                            <option value="Inactive" <?= $statusVal==='Inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>ID Proof File (PDF / Image)</label>
                        <input type="file" name="id_proof_file" id="id_proof_file" accept=".pdf,image/*">
                        <small id="file_hint"></small>
                        <?php if ($mode==='edit' && !empty($editTenant['id_proof_file'])): ?>
                            <br>
                            <small>Current:
                                <a href="<?= htmlspecialchars($editTenant['id_proof_file']) ?>" target="_blank">View file</a>
                            </small>
                        <?php endif; ?>
                    </div>

                    <div class="form-actions">
                        <?php if ($mode === 'edit' && $editTenant): ?>
                            <button type="submit" name="update_tenant" class="btn btn-primary">
                                Save Changes
                            </button>
                            <a href="tenants.php" class="btn btn-secondary">Cancel</a>
                        <?php else: ?>
                            <button type="submit" name="add_tenant" class="btn btn-primary">
                                Add Tenant
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

<script>
// simple JS: keep only digits in phone and show selected proof filename
document.getElementById('phone_number').addEventListener('input', function () {
    this.value = this.value.replace(/[^0-9+]/g, '');
});
document.getElementById('id_proof_file').addEventListener('change', function () {
    const hint = document.getElementById('file_hint');
    if (this.files && this.files[0]) {
        hint.textContent = 'Selected: ' + this.files[0].name;
    } else {
        hint.textContent = '';
    }
});
</script>
</body>
</html>
