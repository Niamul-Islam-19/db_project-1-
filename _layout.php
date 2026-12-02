<?php
require_once __DIR__ . '/../includes/auth.php';
$admin = require_admin_login();

$ADMIN_NAV = [
    ['dashboard.php', 'i-chart', 'Dashboard'],
    ['farmers.php', 'i-pin', 'Farmers'],
    ['crops.php', 'i-sprout', 'Crops'],
    ['requirements.php', 'i-clipboard', 'Crop Requirements'],
    ['economics.php', 'i-banknote', 'Crop Economics'],
    ['blogs.php', 'i-heart', 'Blog Moderation'],
    ['contacts.php', 'i-mail', 'Contact Messages'],
];

function admin_header(string $title, string $active): void {
    global $ADMIN_NAV, $admin;
    $sprite = file_get_contents(__DIR__ . '/../../sprite_cache.txt');
    echo "<!doctype html><html lang=\"en\"><head><meta charset=\"UTF-8\">";
    echo "<meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">";
    echo "<title>" . htmlspecialchars($title) . " | Admin | Smart Crop Tracking System</title>";
    echo "<link rel=\"stylesheet\" href=\"../../css/style.css\"></head><body class=\"dash\">";
    echo $sprite;
    echo '<div class="dashboard-layout"><aside class="sidebar">';
    echo '<div class="brand-dash"><span class="mark">🛠</span> Admin Panel</div><nav class="side-nav">';
    foreach ($ADMIN_NAV as [$href, $ico, $label]) {
        $cls = $href === $active ? 'side-link active' : 'side-link';
        echo "<a class=\"$cls\" href=\"$href\"><svg class=\"ico\"><use href=\"#$ico\"/></svg><span>$label</span></a>";
    }
    echo '</nav><div class="side-foot"><a class="side-link" href="../logout.php"><svg class="ico"><use href="#i-arrow"/></svg><span>Logout</span></a></div></aside>';
    echo '<main class="main"><div class="topbar"><div class="topbar-search"><svg class="ico" width="16" height="16"><use href="#i-send"/></svg><span>Search&hellip;</span></div>';
    echo '<div class="topbar-right"><div class="who"><div class="avatar">' . strtoupper(substr($admin['full_name'] ?: 'A', 0, 2)) . '</div>';
    echo '<div><div class="name">' . htmlspecialchars($admin['full_name']) . '</div><div class="role">Administrator</div></div></div></div></div>';
    echo '<div class="main-content">';
}

function admin_footer(): void {
    echo '</div></main></div></body></html>';
}

function flash(string $type = ''): string {
    if (!empty($_GET['error'])) return '<p class="form-error">' . htmlspecialchars($_GET['error']) . '</p>';
    if (!empty($_GET['ok']))    return '<p style="color:var(--field-dark);font-weight:700;margin-bottom:16px">' . htmlspecialchars($_GET['ok']) . '</p>';
    return '';
}
