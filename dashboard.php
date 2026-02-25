<?php
require_once 'includes/auth.php';
require_once 'includes/header.php';
requireLogin();

$conn = getConnection();
$user = getCurrentUser();

// Get stats
$stats = [];
$statsQuery = "
    SELECT
        COUNT(*) AS total,
        SUM(status = 'lost')    AS lost_count,
        SUM(status = 'found')   AS found_count,
        SUM(status = 'claimed') AS claimed_count
    FROM items
";
$r = $conn->query($statsQuery)->fetch_assoc();
$stats = $r;

// User count (admin only)
$userCount = 0;
if ($user['role'] === 'admin') {
    $userCount = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
}

// Recent items (last 5)
$recentQuery = "
    SELECT i.*, u.full_name AS reporter
    FROM items i
    JOIN users u ON i.reported_by = u.id
    ORDER BY i.created_at DESC
    LIMIT 5
";
$recentItems = $conn->query($recentQuery)->fetch_all(MYSQLI_ASSOC);

// Category breakdown
$catQuery = "SELECT category, COUNT(*) AS cnt FROM items GROUP BY category ORDER BY cnt DESC";
$categories = $conn->query($catQuery)->fetch_all(MYSQLI_ASSOC);

$conn->close();

renderHeader('Dashboard — Lost & Found', 'dashboard');
?>

<div class="container">
    <div class="page-header">
        <h1>👋 Welcome, <?= htmlspecialchars($user['full_name']) ?>!</h1>
        <p>Here's an overview of the Lost &amp; Found System — <?= date('F j, Y') ?></p>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">📦</div>
            <div>
                <div class="stat-val"><?= $stats['total'] ?></div>
                <div class="stat-label">Total Items</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon red">🔴</div>
            <div>
                <div class="stat-val"><?= $stats['lost_count'] ?></div>
                <div class="stat-label">Lost Items</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">🟢</div>
            <div>
                <div class="stat-val"><?= $stats['found_count'] ?></div>
                <div class="stat-label">Found Items</div>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon blue">✅</div>
            <div>
                <div class="stat-val"><?= $stats['claimed_count'] ?></div>
                <div class="stat-label">Claimed Items</div>
            </div>
        </div>
        <?php if ($user['role'] === 'admin'): ?>
        <div class="stat-card">
            <div class="stat-icon yellow">👥</div>
            <div>
                <div class="stat-val"><?= $userCount ?></div>
                <div class="stat-label">Registered Users</div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <div style="display:grid;grid-template-columns:2fr 1fr;gap:1.25rem;align-items:start;">
        <!-- Recent Items -->
        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                <h3 style="font-size:1rem;font-weight:700;">🕐 Recent Items</h3>
                <a href="items.php" class="btn btn-primary btn-sm">View All →</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Location</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentItems)): ?>
                        <tr><td colspan="5" style="text-align:center;color:#94a3b8;padding:2rem;">No items reported yet.</td></tr>
                        <?php else: ?>
                        <?php foreach ($recentItems as $item): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars($item['item_name']) ?></strong></td>
                            <td><?= htmlspecialchars($item['category']) ?></td>
                            <td><span class="badge badge-<?= $item['status'] ?>"><?= ucfirst($item['status']) ?></span></td>
                            <td><?= htmlspecialchars($item['location']) ?></td>
                            <td><?= date('M d', strtotime($item['date_reported'])) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Category Breakdown -->
        <div class="card">
            <h3 style="font-size:1rem;font-weight:700;margin-bottom:1rem;">📊 By Category</h3>
            <?php if (empty($categories)): ?>
                <p style="color:#94a3b8;font-size:.9rem;">No data yet.</p>
            <?php else: ?>
            <?php
            $total = array_sum(array_column($categories, 'cnt'));
            $catIcons = [
                'Electronics'=>'💻','Clothing'=>'👕','Accessories'=>'⌚',
                'Documents'=>'📄','Keys'=>'🔑','Bags'=>'🎒','Others'=>'📦'
            ];
            ?>
            <?php foreach ($categories as $cat): ?>
            <?php
                $pct = $total > 0 ? round($cat['cnt'] / $total * 100) : 0;
                $icon = $catIcons[$cat['category']] ?? '📦';
            ?>
            <div style="margin-bottom:.85rem;">
                <div style="display:flex;justify-content:space-between;font-size:.82rem;margin-bottom:.3rem;">
                    <span><?= $icon ?> <?= htmlspecialchars($cat['category']) ?></span>
                    <span style="font-weight:700;"><?= $cat['cnt'] ?> (<?= $pct ?>%)</span>
                </div>
                <div style="background:#e2e8f0;border-radius:50px;height:8px;">
                    <div style="background:linear-gradient(90deg,#1a56db,#0ea5e9);width:<?= $pct ?>%;height:100%;border-radius:50px;transition:width .3s;"></div>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="card" style="margin-top:1.25rem;">
        <h3 style="font-size:1rem;font-weight:700;margin-bottom:1rem;">⚡ Quick Actions</h3>
        <div style="display:flex;gap:.75rem;flex-wrap:wrap;">
            <a href="items.php?action=new" class="btn btn-success">➕ Report New Item</a>
            <a href="items.php?search=&status=lost" class="btn btn-danger">🔴 View Lost Items</a>
            <a href="items.php?search=&status=found" class="btn btn-primary">🟢 View Found Items</a>
            <?php if ($user['role'] === 'admin'): ?>
            <a href="users.php" class="btn btn-warning">👥 Manage Users</a>
            <a href="audit.php" class="btn btn-secondary">📋 Audit Log</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php renderFooter(); ?>