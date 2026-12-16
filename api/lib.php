<?php
/* CREATIONAL: Singleton - one database connection per request */
final class Database {
  private static ?PDO $pdo = null;
  public static function get(): PDO {
    return self::$pdo ??= new PDO(
      getenv('DB_DSN') ?: 'mysql:host=127.0.0.1;dbname=agrimonitor;charset=utf8mb4',
      getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '',
      [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
  }
}
function run(string $sql, array $p = []): PDOStatement { $s = Database::get()->prepare($sql); $s->execute($p); return $s; }

/* STRUCTURAL: Adapter - turns the Open-Meteo response into the shape the app needs */
interface WeatherSource { public function today(): array; }
final class OpenMeteoAdapter implements WeatherSource {
  public function __construct(private float $lat = 8.95, private float $lon = 125.54) {}
  public function today(): array {
    $url = "https://api.open-meteo.com/v1/forecast?latitude={$this->lat}&longitude={$this->lon}&daily=temperature_2m_max,precipitation_probability_max&timezone=Asia%2FManila&forecast_days=1";
    $raw = @file_get_contents($url, false, stream_context_create(['http' => ['timeout' => 5]]));
    $d = json_decode($raw ?: '', true)['daily'] ?? null;
    if (!$d) throw new RuntimeException('Weather service unavailable');
    return ['max_temp' => $d['temperature_2m_max'][0], 'rain_chance' => $d['precipitation_probability_max'][0]];
  }
}

/* BEHAVIORAL: Strategy - interchangeable analytics reports */
interface Report { public function data(): array; }
final class ByType implements Report { public function data(): array {
  return run('SELECT t.name label, COUNT(a.id) total FROM activity_types t LEFT JOIN activities a ON a.type_id=t.id GROUP BY t.id, t.name')->fetchAll(); } }
final class ByPlot implements Report { public function data(): array {
  return run('SELECT p.name label, COUNT(a.id) total FROM plots p LEFT JOIN activities a ON a.plot_id=p.id GROUP BY p.id, p.name')->fetchAll(); } }
/* CREATIONAL: Factory */
final class ReportFactory {
  public static function make(string $k): Report {
    return match ($k) { 'type' => new ByType, 'plot' => new ByPlot, default => throw new InvalidArgumentException('Unknown report') };
  }
}
