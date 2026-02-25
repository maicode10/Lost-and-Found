<?php
require_once 'includes/auth.php';
require_once 'includes/header.php';
requireLogin();

$conn   = getConnection();
$user   = getCurrentUser();
$isAdmin = $user['role'] === 'admin';

$message = '';
$msgType = 'info';

// ──────────────────────────────────────
// HANDLE FORM ACTIONS (POST)
// ──────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // CREATE
    if ($action === 'create') {
        $name        = sanitize($_POST['item_name']    ?? '');
        $desc        = sanitize($_POST['description']  ?? '');
        $category    = sanitize($_POST['category']     ?? 'Others');
        $status      = sanitize($_POST['status']       ?? 'lost');
        $location    = sanitize($_POST['location']     ?? '');
        $date        = sanitize($_POST['date_reported'] ?? date('Y-m-d'));
        $contact     = sanitize($_POST['contact_info'] ?? '');
        $reported_by = $user['id'];

        if ($name && $location) {
            $stmt = $conn->prepare("INSERT INTO items (item_name, description, category, status, location, date_reported, reported_by, contact_info) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssss", $name, $desc, $category, $status, $location, $date, $reported_by, $contact);
            // Note: reported_by is INT, fix binding
            $stmt->close();

            $stmt2 = $conn->prepare("INSERT INTO items (item_name, description, category, status, location, date_reported, reported_by, contact_info) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt2->bind_param("ssssssis", $name, $desc, $category, $status, $location, $date, $reported_by, $contact);
            if ($stmt2->execute()) {
                $newId = $conn->insert_id;
                logAudit($conn, $user['id'], 'CREATE', 'items', $newId, "Created item: $name");
                $message = "✅ Item '$name' has been reported successfully.";
                $msgType = 'success';
            } else {
                $message = "❌ Failed to save item. Please try again.";
                $msgType = 'error';
            }
            $stmt2->close();
        } else {
            $message = "⚠️ Item name and location are required.";
            $msgType = 'warning';
        }
    }

    // UPDATE
    if ($action === 'update') {
        $id       = (int)($_POST['id'] ?? 0);
        $name     = sanitize($_POST['item_name']    ?? '');
        $desc     = sanitize($_POST['description']  ?? '');
        $category = sanitize($_POST['category']     ?? 'Others');
        $status   = sanitize($_POST['status']       ?? 'lost');
        $location = sanitize($_POST['location']     ?? '');
        $date     = sanitize($_POST['date_reported'] ?? date('Y-m-d'));
        $contact  = sanitize($_POST['contact_info'] ?? '');

        // Only owner or admin can edit
        $checkStmt = $conn->prepare("SELECT reported_by FROM items WHERE id=?");
        $checkStmt->bind_param("i", $id);
        $checkStmt->execute();
        $row = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($row && ($isAdmin || $row['reported_by'] == $user['id'])) {
            $stmt = $conn->prepare("UPDATE items SET item_name=?, description=?, category=?, status=?, location=?, date_reported=?, contact_info=? WHERE id=?");
            $stmt->bind_param("sssssssi", $name, $desc, $category, $status, $location, $date, $contact, $id);
            if ($stmt->execute()) {
                logAudit($conn, $user['id'], 'UPDATE', 'items', $id, "Updated item: $name");
                $message = "✅ Item updated successfully.";
                $msgType = 'success';
            }
            $stmt->close();
        } else {
            $message = "❌ You do not have permission to edit this item.";
            $msgType = 'error';
        }
    }

    // DELETE
    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $checkStmt = $conn->prepare("SELECT reported_by, item_name FROM items WHERE id=?");
        $checkStmt->bind_param("i", $id);
        $checkStmt->execute();
        $row = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if ($row && ($isAdmin || $row['reported_by'] == $user['id'])) {
            $stmt = $conn->prepare("DELETE FROM items WHERE id=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                logAudit($conn, $user['id'], 'DELETE', 'items', $id, "Deleted item: " . $row['item_name']);
                $message = "🗑️ Item deleted successfully.";
                $msgType = 'success';
            }
            $stmt->close();
        } else {
            $message = "❌ You do not have permission to delete this item.";
            $msgType = 'error';
        }
    }
}

// ──────────────────────────────────────
// SEARCH + FILTER (GET)
// ──────────────────────────────────────
$search   = sanitize($_GET['search']   ?? '');
$statusF  = sanitize($_GET['status']   ?? '');
$catF     = sanitize($_GET['category'] ?? '');
$sortBy   = in_array($_GET['sort'] ?? '', ['date_reported','created_at','item_name']) ? $_GET['sort'] : 'created_at';
$sortDir  = ($_GET['dir'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC';

$where = ["1=1"];
$params = [];
$types  = "";

if ($search !== '') {
    $where[] = "(i.item_name LIKE ? OR i.description LIKE ? OR i.location LIKE ?)";
    $like = "%$search%";
    $params = array_merge($params, [$like, $like, $like]);
    $types .= "sss";
}
if ($statusF !== '') {
    $where[] = "i.status = ?";
    $params[] = $statusF;
    $types .= "s";
}
if ($catF !== '') {
    $where[] = "i.category = ?";
    $params[] = $catF;
    $types .= "s";
}

$whereClause = implode(" AND ", $where);
$sql = "SELECT i.*, u.full_name AS reporter FROM items i
        JOIN users u ON i.reported_by = u.id
        WHERE $whereClause
        ORDER BY i.$sortBy $sortDir";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Fetch item for editing
$editItem = null;
if (isset($_GET['edit'])) {
    $editId = (int)$_GET['edit'];
    $es = $conn->prepare("SELECT * FROM items WHERE id=?");
    $es->bind_param("i", $editId);
    $es->execute();
    $editItem = $es->get_result()->fetch_assoc();
    $es->close();
    if ($editItem && !$isAdmin && $editItem['reported_by'] != $user['id']) {
        $editItem = null;
    }
}

$conn->close();

$categories = ['Electronics','Clothing','Accessories','Documents','Keys','Bags','Others'];
$statuses   = ['lost','found','claimed'];
$showForm   = isset($_GET['action']) && $_GET['action'] === 'new';

renderHeader('Items — Lost & Found', 'items');
?>

<div class="container">
    <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.75rem;">
        <div>
            <h1>📋 Lost &amp; Found Items</h1>
            <p>Browse, search, and manage all reported items</p>
        </div>
        <a href="items.php?action=new" class="btn btn-success">➕ Report Item</a>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $msgType === 'success' ? 'success' : ($msgType === 'error' ? 'error' : ($msgType === 'warning' ? 'warning' : 'info')) ?>">
        <?= htmlspecialchars($message) ?>
    </div>
    <?php endif; ?>

    <!-- SEARCH & FILTER -->
    <div class="card">
        <form method="GET" action="items.php">
            <div class="search-bar">
                <div class="form-group" style="flex:2;min-width:200px;">
                    <label>🔎 Search</label>
                    <input type="text" name="search" class="form-control" placeholder="Item name, description, location..." value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="form-group" style="min-width:140px;">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="">All Statuses</option>
                        <?php foreach ($statuses as $s): ?>
                        <option value="<?= $s ?>" <?= $statusF === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="min-width:150px;">
                    <label>Category</label>
                    <select name="category" class="form-control">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= $c ?>" <?= $catF === $c ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="min-width:140px;">
                    <label>Sort By</label>
                    <select name="sort" class="form-control">
                        <option value="created_at"    <?= $sortBy==='created_at'?'selected':'' ?>>Date Added</option>
                        <option value="date_reported" <?= $sortBy==='date_reported'?'selected':'' ?>>Date Reported</option>
                        <option value="item_name"     <?= $sortBy==='item_name'?'selected':'' ?>>Item Name</option>
                    </select>
                </div>
                <div style="display:flex;gap:.5rem;align-items:flex-end;">
                    <button type="submit" class="btn btn-primary">Search</button>
                    <a href="items.php" class="btn btn-secondary">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <!-- ITEMS TABLE -->
    <div class="card" style="padding:0;overflow:hidden;">
        <div style="padding:1rem 1.25rem;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;">
            <span style="font-size:.875rem;color:#64748b;">Showing <strong><?= count($items) ?></strong> item(s)</span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item Name</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Location</th>
                        <th>Date Reported</th>
                        <th>Reported By</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($items)): ?>
                    <tr><td colspan="8" style="text-align:center;padding:2.5rem;color:#94a3b8;">
                        No items found. <a href="items.php?action=new" style="color:#1a56db;">Report one?</a>
                    </td></tr>
                    <?php else: ?>
                    <?php foreach ($items as $i => $item): ?>
                    <tr>
                        <td style="color:#94a3b8;font-size:.8rem;"><?= $item['id'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($item['item_name']) ?></strong>
                            <?php if ($item['description']): ?>
                            <div style="font-size:.75rem;color:#64748b;margin-top:.15rem;"><?= htmlspecialchars(substr($item['description'],0,60)) ?><?= strlen($item['description'])>60?'...':'' ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($item['category']) ?></td>
                        <td><span class="badge badge-<?= $item['status'] ?>"><?= ucfirst($item['status']) ?></span></td>
                        <td><?= htmlspecialchars($item['location']) ?></td>
                        <td><?= date('M d, Y', strtotime($item['date_reported'])) ?></td>
                        <td><?= htmlspecialchars($item['reporter']) ?></td>
                        <td>
                            <?php if ($isAdmin || $item['reported_by'] == $user['id']): ?>
                            <a href="items.php?edit=<?= $item['id'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                            <form method="POST" action="items.php" style="display:inline;" onsubmit="return confirm('Delete this item?')">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $item['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">🗑️ Delete</button>
                            </form>
                            <?php else: ?>
                            <span style="font-size:.75rem;color:#94a3b8;">View only</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: Add/Edit Item -->
<div class="modal-overlay <?= ($showForm || $editItem) ? 'show' : '' ?>" id="itemModal">
    <div class="modal">
        <div class="modal-header">
            <div class="modal-title"><?= $editItem ? '✏️ Edit Item' : '➕ Report New Item' ?></div>
            <button class="modal-close" onclick="document.getElementById('itemModal').classList.remove('show')">&times;</button>
        </div>

        <form method="POST" action="items.php">
            <input type="hidden" name="action" value="<?= $editItem ? 'update' : 'create' ?>">
            <?php if ($editItem): ?>
            <input type="hidden" name="id" value="<?= $editItem['id'] ?>">
            <?php endif; ?>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:.75rem;">
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Item Name *</label>
                    <input type="text" name="item_name" class="form-control" required
                        value="<?= htmlspecialchars($editItem['item_name'] ?? '') ?>"
                        placeholder="e.g. Blue Backpack">
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="2"
                        placeholder="Describe the item in detail..."><?= htmlspecialchars($editItem['description'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" class="form-control" required>
                        <?php foreach ($categories as $c): ?>
                        <option value="<?= $c ?>" <?= ($editItem['category'] ?? '') === $c ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" class="form-control" required>
                        <?php foreach ($statuses as $s): ?>
                        <option value="<?= $s ?>" <?= ($editItem['status'] ?? 'lost') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="grid-column:1/-1;">
                    <label>Location *</label>
                    <input type="text" name="location" class="form-control" required
                        value="<?= htmlspecialchars($editItem['location'] ?? '') ?>"
                        placeholder="e.g. Library 2nd Floor, Cafeteria">
                </div>
                <div class="form-group">
                    <label>Date Reported *</label>
                    <input type="date" name="date_reported" class="form-control" required
                        value="<?= htmlspecialchars($editItem['date_reported'] ?? date('Y-m-d')) ?>">
                </div>
                <div class="form-group">
                    <label>Contact Info</label>
                    <input type="text" name="contact_info" class="form-control"
                        value="<?= htmlspecialchars($editItem['contact_info'] ?? '') ?>"
                        placeholder="Phone or email">
                </div>
            </div>

            <div style="display:flex;gap:.75rem;justify-content:flex-end;margin-top:.5rem;">
                <button type="button" class="btn btn-secondary" onclick="document.getElementById('itemModal').classList.remove('show')">Cancel</button>
                <button type="submit" class="btn btn-<?= $editItem ? 'warning' : 'success' ?>"><?= $editItem ? '💾 Update Item' : '➕ Save Item' ?></button>
            </div>
        </form>
    </div>
</div>

<?php renderFooter(); ?>