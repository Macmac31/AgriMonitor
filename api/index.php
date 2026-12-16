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

  // AI proxy: uses the key from settings, else the server's key
  if ($r === 'ai' && $m === 'POST') {
    $gkey = trim((string)($_SERVER['HTTP_X_GEMINI_KEY'] ?? ''));
    if ($gkey !== '' && !preg_match('/^[A-Za-z0-9._\-]{20,200}$/', $gkey)) out(['error' => ['message' => 'That Gemini key looks wrong']], 400);
    if ($gkey === '') $gkey = is_file(__DIR__ . '/key.php') ? require __DIR__ . '/key.php' : getenv('GEMINI_API_KEY');
    if (!$gkey) out(['error' => ['message' => 'AI key missing on server']], 500);
    session_write_close(); // don't block other requests while the AI is answering
    set_time_limit(60);
    $contents = array_map(fn($x) => ['role' => ($x['role'] ?? '') === 'assistant' ? 'model' : 'user', 'parts' => [['text' => (string)($x['content'] ?? '')]]], $in['messages'] ?? []);
    $body = ['contents' => $contents, 'systemInstruction' => ['parts' => [['text' => (string)($in['system'] ?? '')]]], 'generationConfig' => ['maxOutputTokens' => 4096]];
    $raw = @file_get_contents('https://generativelanguage.googleapis.com/v1beta/models/gemini-3.8-flash:generateContent', false, stream_context_create(['http' => [
      'method' => 'POST', 'header' => "Content-Type: application/json\r\nx-goog-api-key: $gkey", 'content' => json_encode($body), 'timeout' => 28, 'ignore_errors' => true]]));
    $d = json_decode($raw ?: '', true);
    $text = implode('', array_column($d['candidates'][0]['content']['parts'] ?? [], 'text'));
    if ($text === '') out(['error' => ['message' => $d['error']['message'] ?? 'No answer from AI service']], 502);
    out(['reply' => $text]);
  }
  // Live forecast from WeatherAPI.com: the key stays on the server
  if ($r === 'forecast') {
    $wkey = is_file(__DIR__ . '/weather_key.php') ? require __DIR__ . '/weather_key.php' : getenv('WEATHER_API_KEY');
    $q = (float)($_GET['lat'] ?? 8.95) . ',' . (float)($_GET['lon'] ?? 125.54);
    $raw = @file_get_contents('https://api.weatherapi.com/v1/forecast.json?days=4&key=' . urlencode((string)$wkey) . '&q=' . urlencode($q), false, stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]));
    $d = json_decode($raw ?: '', true);
    if (!isset($d['current'], $d['forecast'])) out(['error' => $d['error']['message'] ?? 'Weather service unavailable'], 502);
    out(['current' => $d['current'], 'days' => $d['forecast']['forecastday']]);
  }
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
  $date = (string)($in['date'] ?? '') ?: date('Y-m-d');
  $p = DateTime::createFromFormat('!Y-m-d', $date);
  if (!$p || $p->format('Y-m-d') !== $date) out(['error' => 'Invalid date'], 422);
  setcookie('last_plot', $in['plot'], ['expires' => time() + 2592000, 'httponly' => true, 'samesite' => 'Strict']);
  if ($m === 'POST') {
    run('INSERT INTO activities (plot_id,type_id,title,activity_date) VALUES (?,?,?,?)', [$plot, $type, $title, $date]);
    out(['id' => (int)Database::get()->lastInsertId()], 201);
  }
  run('UPDATE activities SET plot_id=?, type_id=?, title=? WHERE id=?', [$plot, $type, $title, $id]);
  out(['updated' => $id]);
} catch (InvalidArgumentException $e) { out(['error' => $e->getMessage()], 400);
} catch (Throwable $e) { error_log($e->getMessage()); out(['error' => 'Server error'], 500); }
