<?php
require_once 'includes/auth.php';
require_once 'includes/header.php';
requireAdmin();

$conn = getConnection();
$user = getCurrentUser();
$message = '';
$msgType = 'info';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int)$_POST['id'];
        if ($id == $user['id']) {
            $message = "❌ You cannot delete your own account.";
            $msgType = 'error';
        } else {
            $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                logAudit($conn, $user['id'], 'DELETE_USER', 'users', $id, "Deleted user #$id");
                $message = "🗑️ User deleted.";
                $msgType = 'success';
            }
            $stmt->close();
        }
    }

    if ($action === 'change_role') {
        $id   = (int)$_POST['id'];
        $role = in_array($_POST['role'], ['admin','user']) ? $_POST['role'] : 'user';
        if ($id == $user['id']) {
            $message = "❌ You cannot change your own role.";
            $msgType = 'error';
        } else {
            $stmt = $conn->prepare("UPDATE users SET role=? WHERE id=?");
            $stmt->bind_param("si", $role, $id);
            if ($stmt->execute()) {
                logAudit($conn, $user['id'], 'UPDATE_ROLE', 'users', $id, "Changed role to $role");
                $message = "✅ User role updated.";
                $msgType = 'success';
            }
            $stmt->close();
        }
    }
}

// Search users
$search = sanitize($_GET['search'] ?? '');
$where = "1=1";
$params = [];
$types = "";
if ($search) {
    $where .= " AND (username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like];
    $types = "sss";
}

$sql = "SELECT u.*, COUNT(i.id) AS item_count FROM users u LEFT JOIN items i ON u.id = i.reported_by WHERE $where GROUP BY u.id ORDER BY u.created_at DESC";
$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$users = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

renderHeader('Users — Lost & Found', 'users');
?>
<div class="container">
    <div class="page-header" style="display:flex;justify-content:space-between;align-items:center;">
        <div>
            <h1>👥 User Management</h1>
            <p>Admin panel — manage registered users</p>
        </div>
        <a href="register.php" class="btn btn-success">➕ Add User</a>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?= $msgType === 'success' ? 'success' : 'error' ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <div class="card">
        <form method="GET" action="users.php" style="display:flex;gap:.75rem;margin-bottom:1rem;">
            <input type="text" name="search" class="form-control" placeholder="Search by name, username, or email..." value="<?= htmlspecialchars($search) ?>" style="flex:1;">
            <button type="submit" class="btn btn-primary">Search</button>
            <a href="users.php" class="btn btn-secondary">Reset</a>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Items</th>
                        <th>Registered</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td style="color:#94a3b8;font-size:.8rem;"><?= $u['id'] ?></td>
                        <td><strong><?= htmlspecialchars($u['full_name']) ?></strong></td>
                        <td><code><?= htmlspecialchars($u['username']) ?></code></td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><span class="badge badge-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                        <td><?= $u['item_count'] ?></td>
                        <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <?php if ($u['id'] != $user['id']): ?>
                            <!-- Change Role -->
                            <form method="POST" action="users.php" style="display:inline;">
                                <input type="hidden" name="action" value="change_role">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <input type="hidden" name="role" value="<?= $u['role'] === 'admin' ? 'user' : 'admin' ?>">
                                <button type="submit" class="btn btn-warning btn-sm"
                                    onclick="return confirm('Change role to <?= $u['role'] === 'admin' ? 'user' : 'admin' ?>?')">
                                    🔄 <?= $u['role'] === 'admin' ? 'Make User' : 'Make Admin' ?>
                                </button>
                            </form>
                            <!-- Delete -->
                            <form method="POST" action="users.php" style="display:inline;">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm"
                                    onclick="return confirm('Delete this user? All their items will also be deleted.')">
                                    🗑️ Delete
                                </button>
                            </form>
                            <?php else: ?>
                            <span style="font-size:.75rem;color:#94a3b8;">Current user</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div style="margin-top:.75rem;font-size:.82rem;color:#64748b;">Total: <strong><?= count($users) ?></strong> user(s)</div>
    </div>
</div>
<?php renderFooter(); ?>