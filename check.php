<?php
// ================================================
// IMAGE DIAGNOSTIC - place in your project ROOT
// Visit: http://localhost/event_discovery/check.php
// ================================================
require_once 'config/database.php';
$db = new Database();
$conn = $db->connect();

$events = $conn->query("SELECT id, title, image FROM events ORDER BY id")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Image Diagnostic</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; background: #111; color: #eee; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #444; padding: 10px; text-align: left; vertical-align: middle; }
        th { background: #222; color: gold; }
        .ok   { color: #4ade80; font-weight: bold; }
        .fail { color: #f87171; font-weight: bold; }
        img   { width: 80px; height: 60px; object-fit: cover; border-radius: 6px; }
        .path { font-size: 12px; color: #aaa; font-family: monospace; }
        h2    { color: gold; }
    </style>
</head>
<body>
<h2>🔍 Image Diagnostic</h2>
<p>Server root: <code><?php echo $_SERVER['DOCUMENT_ROOT']; ?></code></p>
<p>This file location: <code><?php echo __FILE__; ?></code></p>

<table>
    <tr>
        <th>ID</th>
        <th>Event Title</th>
        <th>DB Image Path</th>
        <th>Full Server Path</th>
        <th>File Exists?</th>
        <th>Preview</th>
    </tr>
    <?php foreach($events as $e):
        $db_path    = $e['image'];
        $full_path  = $_SERVER['DOCUMENT_ROOT'] . '/event_discovery/' . $db_path;
        $exists     = file_exists($full_path);
        $web_path   = '/event_discovery/' . $db_path;
    ?>
    <tr>
        <td><?php echo $e['id']; ?></td>
        <td><?php echo htmlspecialchars($e['title']); ?></td>
        <td class="path"><?php echo htmlspecialchars($db_path); ?></td>
        <td class="path"><?php echo htmlspecialchars($full_path); ?></td>
        <td class="<?php echo $exists ? 'ok' : 'fail'; ?>">
            <?php echo $exists ? '✓ EXISTS' : '✗ NOT FOUND'; ?>
        </td>
        <td>
            <?php if($exists): ?>
                <img src="<?php echo $web_path; ?>" alt="">
            <?php else: ?>
                <span class="fail">No file</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>

<h2 style="margin-top:40px;">📁 Files actually in assets/images/</h2>
<ul>
<?php
$dir = __DIR__ . '/assets/images/';
$files = scandir($dir);
foreach($files as $f) {
    if($f === '.' || $f === '..') continue;
    $size = round(filesize($dir.$f) / 1024) . ' KB';
    echo "<li><code>$f</code> — $size</li>";
}
?>
</ul>
</body>
</html>