<?php
require_once 'includes/auth.php';
require_once 'includes/header.php';
requireAdmin();

$conn = getConnection();

$logs = $conn->query("
    SELECT al.*, u.username, u.full_name
    FROM audit_log al
    LEFT JOIN users u ON al.user_id = u.id
    ORDER BY al.created_at DESC
    LIMIT 100
")->fetch_all(MYSQLI_ASSOC);

$conn->close();

$actionColors = [
    'LOGIN'       => 'success',
    'LOGOUT'      => 'info',
    'REGISTER'    => 'primary',
    'CREATE'      => 'success',
    'UPDATE'      => 'warning',
    'DELETE'      => 'danger',
    'DELETE_USER' => 'danger',
    'UPDATE_ROLE' => 'warning',
];

renderHeader('Audit Log — Lost & Found', 'audit');
?>
<div class="container">
    <div class="page-header">
        <h1>📋 Audit Log</h1>
        <p>Track all system activity (last 100 records)</p>
    </div>

    <div class="card" style="padding:0;overflow:hidden;">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>Table</th>
                        <th>Record ID</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                    <?php $color = $actionColors[$log['action']] ?? 'info'; ?>
                    <tr>
                        <td style="color:#94a3b8;font-size:.78rem;"><?= $log['id'] ?></td>
                        <td style="font-size:.82rem;"><?= date('M d, Y H:i:s', strtotime($log['created_at'])) ?></td>
                        <td><?= htmlspecialchars($log['username'] ?? 'System') ?></td>
                        <td><span class="badge badge-<?= $color === 'primary' ? 'found' : ($color === 'success' ? 'found' : ($color === 'danger' ? 'lost' : 'claimed')) ?>"><?= htmlspecialchars($log['action']) ?></span></td>
                        <td style="font-size:.82rem;"><code><?= htmlspecialchars($log['table_name'] ?? '') ?></code></td>
                        <td style="text-align:center;font-size:.82rem;"><?= $log['record_id'] ?></td>
                        <td style="font-size:.82rem;color:#64748b;"><?= htmlspecialchars($log['details']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php renderFooter(); ?>