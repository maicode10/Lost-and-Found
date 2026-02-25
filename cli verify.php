#!/usr/bin/env php
<?php
/**
 * ============================================================
 * Lost & Found System — CLI Database Verification Script
 * Activity 6: PHP Authentication & CRUD
 *
 * USAGE:
 *   php cli_verify.php
 *   php cli_verify.php --table=items
 *   php cli_verify.php --table=users
 *   php cli_verify.php --search=backpack
 *   php cli_verify.php --stats
 *   php cli_verify.php --audit
 * ============================================================
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'lost_and_found_db');

// ── Colors ──────────────────────────────────────────────────
function color(string $text, string $type = 'default'): string {
    $colors = [
        'red'     => "\033[31m",
        'green'   => "\033[32m",
        'yellow'  => "\033[33m",
        'blue'    => "\033[34m",
        'magenta' => "\033[35m",
        'cyan'    => "\033[36m",
        'white'   => "\033[97m",
        'bold'    => "\033[1m",
        'reset'   => "\033[0m",
    ];
    $c = $colors[$type] ?? '';
    return $c . $text . $colors['reset'];
}

function hr(string $char = '─', int $len = 70): void {
    echo str_repeat($char, $len) . "\n";
}

function printTable(array $rows, array $cols): void {
    if (empty($rows)) {
        echo color("  (no records found)\n", 'yellow');
        return;
    }
    // Calculate column widths
    $widths = [];
    foreach ($cols as $col) {
        $widths[$col] = strlen($col);
    }
    foreach ($rows as $row) {
        foreach ($cols as $col) {
            $val = isset($row[$col]) ? (string)$row[$col] : '';
            $widths[$col] = max($widths[$col], min(strlen($val), 35));
        }
    }
    // Header
    $header = '│';
    foreach ($cols as $col) {
        $header .= ' ' . color(str_pad(strtoupper($col), $widths[$col]), 'cyan') . ' │';
    }
    $divider = '├' . implode('┼', array_map(fn($w) => str_repeat('─', $w + 2), $widths)) . '┤';
    $top     = '┌' . implode('┬', array_map(fn($w) => str_repeat('─', $w + 2), $widths)) . '┐';
    $bottom  = '└' . implode('┴', array_map(fn($w) => str_repeat('─', $w + 2), $widths)) . '┘';

    echo $top . "\n";
    echo $header . "\n";
    echo $divider . "\n";
    foreach ($rows as $row) {
        $line = '│';
        foreach ($cols as $col) {
            $val = isset($row[$col]) ? (string)$row[$col] : '';
            $val = substr($val, 0, 35);
            $line .= ' ' . str_pad($val, $widths[$col]) . ' │';
        }
        echo $line . "\n";
    }
    echo $bottom . "\n";
    echo color("  " . count($rows) . " record(s) returned.\n", 'green');
}

// ── Connect ─────────────────────────────────────────────────
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    echo color("❌ Connection failed: " . $conn->connect_error . "\n", 'red');
    exit(1);
}

// ── Parse args ──────────────────────────────────────────────
$opts = getopt('', ['table:', 'search:', 'stats', 'audit', 'help']);

// ── Banner ──────────────────────────────────────────────────
echo "\n";
hr('═');
echo color("  🔍  LOST & FOUND SYSTEM — CLI Database Verifier\n", 'bold');
echo color("  Activity 6: PHP Authentication & CRUD | " . date('Y-m-d H:i:s') . "\n", 'white');
hr('═');
echo "\n";

// ── HELP ────────────────────────────────────────────────────
if (isset($opts['help'])) {
    echo color("USAGE:\n", 'bold');
    echo "  php cli_verify.php                  Show all tables overview\n";
    echo "  php cli_verify.php --stats          Show item statistics\n";
    echo "  php cli_verify.php --table=items    Show items table\n";
    echo "  php cli_verify.php --table=users    Show users table\n";
    echo "  php cli_verify.php --search=<term>  Search items by name/location\n";
    echo "  php cli_verify.php --audit          Show audit log\n\n";
    exit;
}

// ── Connection info ─────────────────────────────────────────
echo color("📡 Database Connection\n", 'bold');
echo "  Host     : " . color(DB_HOST, 'cyan') . "\n";
echo "  Database : " . color(DB_NAME, 'cyan') . "\n";
echo "  Status   : " . color("✅ Connected", 'green') . "\n\n";

// ── Show tables ─────────────────────────────────────────────
$tables = $conn->query("SHOW TABLES")->fetch_all(MYSQLI_NUM);
echo color("📂 Tables in database: ", 'bold');
echo color(implode(', ', array_column($tables, 0)) . "\n\n", 'cyan');

// ── STATS ───────────────────────────────────────────────────
if (isset($opts['stats'])) {
    echo color("📊 Item Statistics\n", 'bold');
    hr();
    $r = $conn->query("SELECT
        COUNT(*) AS total,
        SUM(status='lost')    AS lost,
        SUM(status='found')   AS found,
        SUM(status='claimed') AS claimed
    FROM items")->fetch_assoc();
    echo "  Total Items  : " . color($r['total'],   'white') . "\n";
    echo "  Lost         : " . color($r['lost'],    'red') . "\n";
    echo "  Found        : " . color($r['found'],   'green') . "\n";
    echo "  Claimed      : " . color($r['claimed'], 'blue') . "\n\n";

    $cats = $conn->query("SELECT category, COUNT(*) AS cnt FROM items GROUP BY category ORDER BY cnt DESC")->fetch_all(MYSQLI_ASSOC);
    echo color("  By Category:\n", 'bold');
    foreach ($cats as $c) {
        printf("    %-20s %s\n", $c['category'], color($c['cnt'], 'yellow'));
    }
    echo "\n";
    exit;
}

// ── AUDIT LOG ───────────────────────────────────────────────
if (isset($opts['audit'])) {
    echo color("📋 Audit Log (last 20)\n", 'bold');
    hr();
    $rows = $conn->query("
        SELECT al.id, al.created_at, u.username, al.action, al.table_name, al.record_id, al.details
        FROM audit_log al LEFT JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC LIMIT 20
    ")->fetch_all(MYSQLI_ASSOC);
    printTable($rows, ['id','created_at','username','action','table_name','record_id','details']);
    echo "\n";
    exit;
}

// ── SEARCH ──────────────────────────────────────────────────
if (isset($opts['search'])) {
    $term = $opts['search'];
    echo color("🔎 Search Results for: '$term'\n", 'bold');
    hr();
    $like = "%$term%";
    $stmt = $conn->prepare("
        SELECT i.id, i.item_name, i.category, i.status, i.location, i.date_reported, u.username AS reporter
        FROM items i JOIN users u ON i.reported_by = u.id
        WHERE i.item_name LIKE ? OR i.description LIKE ? OR i.location LIKE ?
        ORDER BY i.created_at DESC
    ");
    $stmt->bind_param("sss", $like, $like, $like);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    printTable($rows, ['id','item_name','category','status','location','date_reported','reporter']);
    echo "\n";
    exit;
}

// ── SPECIFIC TABLE ───────────────────────────────────────────
if (isset($opts['table'])) {
    $table = $opts['table'];
    $allowed = ['items', 'users', 'audit_log'];
    if (!in_array($table, $allowed)) {
        echo color("❌ Table '$table' not allowed. Choose: " . implode(', ', $allowed) . "\n", 'red');
        exit(1);
    }
    echo color("📋 Table: $table\n", 'bold');
    hr();

    if ($table === 'items') {
        $rows = $conn->query("
            SELECT i.id, i.item_name, i.category, i.status, i.location, i.date_reported, u.username AS reporter
            FROM items i JOIN users u ON i.reported_by = u.id
            ORDER BY i.id DESC LIMIT 50
        ")->fetch_all(MYSQLI_ASSOC);
        printTable($rows, ['id','item_name','category','status','location','date_reported','reporter']);
    } elseif ($table === 'users') {
        $rows = $conn->query("SELECT id, username, email, full_name, role, created_at FROM users ORDER BY id")->fetch_all(MYSQLI_ASSOC);
        printTable($rows, ['id','username','email','full_name','role','created_at']);
    } elseif ($table === 'audit_log') {
        $rows = $conn->query("
            SELECT al.id, al.created_at, u.username, al.action, al.table_name, al.details
            FROM audit_log al LEFT JOIN users u ON al.user_id = u.id
            ORDER BY al.id DESC LIMIT 30
        ")->fetch_all(MYSQLI_ASSOC);
        printTable($rows, ['id','created_at','username','action','table_name','details']);
    }
    echo "\n";
    exit;
}

// ── DEFAULT: Overview ────────────────────────────────────────
echo color("📊 Database Overview\n", 'bold');
hr();

foreach ($tables as [$tbl]) {
    $cnt = $conn->query("SELECT COUNT(*) AS c FROM `$tbl`")->fetch_assoc()['c'];
    printf("  %-20s %s record(s)\n", color($tbl, 'cyan'), color($cnt, 'yellow'));
}
echo "\n";

echo color("🔐 Authentication Test\n", 'bold');
hr();
$adminExists = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role='admin'")->fetch_assoc()['c'];
echo "  Admin accounts  : " . color($adminExists, 'cyan') . "\n";
$totalUsers = $conn->query("SELECT COUNT(*) AS c FROM users")->fetch_assoc()['c'];
echo "  Total users     : " . color($totalUsers, 'cyan') . "\n\n";

echo color("📦 Recent Items\n", 'bold');
hr();
$recent = $conn->query("
    SELECT i.id, i.item_name, i.status, i.location, i.date_reported, u.username AS reporter
    FROM items i JOIN users u ON i.reported_by = u.id
    ORDER BY i.created_at DESC LIMIT 5
")->fetch_all(MYSQLI_ASSOC);
printTable($recent, ['id','item_name','status','location','date_reported','reporter']);

echo "\n";
echo color("  Run 'php cli_verify.php --help' for more options.\n", 'magenta');
echo "\n";
hr('═');
echo "\n";

$conn->close();
?>