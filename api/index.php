<?php
require __DIR__ . '/lib.php';
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
header('Content-Type: application/json'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: no-store');
function out($d, int $c = 200): never { http_response_code($c); echo json_encode($d); exit; }

$m = $_SERVER['REQUEST_METHOD']; $r = $_GET['r'] ?? ''; $id = (int)($_GET['id'] ?? 0);
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$key = $_SERVER['HTTP_X_API_KEY'] ?? '';

try {
  // Session + cookie demo: set, store, retrieve (no login needed)
  if ($r === 'session') {
    if ($m === 'GET') $_SESSION['visits'] = ($_SESSION['visits'] ?? 0) + 1;
    $last = $_COOKIE['last_plot'] ?? 'North plot';
    out(['csrf' => $_SESSION['csrf'], 'visits' => $_SESSION['visits'] ?? 1, 'last_plot' => $last]);
  }
  // Access: a valid API key (other programs) or this site's session token (the web app)
  $byKey = $key !== '' && run('SELECT 1 FROM api_keys WHERE key_hash=?', [hash('sha256', $key)])->fetch();
  $bySession = hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
  if (!$byKey && !$bySession) out(['error' => 'Unauthorized'], 401);

  if ($r === 'weather') out((new OpenMeteoAdapter)->today());
  if ($r === 'report') out(ReportFactory::make($_GET['kind'] ?? 'type')->data());
  if ($r !== 'activities') out(['error' => 'Not found'], 404);

  $select = 'SELECT a.id, a.title, p.name plot, t.name type, a.activity_date FROM activities a
             JOIN plots p ON p.id=a.plot_id JOIN activity_types t ON t.id=a.type_id';
  if ($m === 'GET') {
    if (!$id) out(run("$select ORDER BY a.activity_date DESC, a.id DESC")->fetchAll());
    $row = run("$select WHERE a.id=?", [$id])->fetch();
    out($row ?: ['error' => 'Not found'], $row ? 200 : 404);
  }
  if ($id && !run('SELECT 1 FROM activities WHERE id=?', [$id])->fetch()) out(['error' => 'Not found'], 404);
  if ($m === 'DELETE' && $id) { run('DELETE FROM activities WHERE id=?', [$id]); out(['deleted' => $id]); }
  if (!(($m === 'POST' && !$id) || ($m === 'PUT' && $id))) out(['error' => 'Method not allowed'], 405);

  $title = trim((string)($in['title'] ?? ''));
  $plot = run('SELECT id FROM plots WHERE name=?', [$in['plot'] ?? ''])->fetchColumn();
  $type = run('SELECT id FROM activity_types WHERE name=?', [$in['type'] ?? 'Other'])->fetchColumn();
  if ($title === '' || strlen($title) > 150 || !$plot || !$type) out(['error' => 'Invalid input'], 422);
  setcookie('last_plot', $in['plot'], ['expires' => time() + 2592000, 'httponly' => true, 'samesite' => 'Strict']);
  if ($m === 'POST') {
    run('INSERT INTO activities (plot_id,type_id,title,activity_date) VALUES (?,?,?,?)', [$plot, $type, $title, date('Y-m-d')]);
    out(['id' => (int)Database::get()->lastInsertId()], 201);
  }
  run('UPDATE activities SET plot_id=?, type_id=?, title=? WHERE id=?', [$plot, $type, $title, $id]);
  out(['updated' => $id]);
} catch (InvalidArgumentException $e) { out(['error' => $e->getMessage()], 400);
} catch (Throwable $e) { error_log($e->getMessage()); out(['error' => 'Server error'], 500); }
