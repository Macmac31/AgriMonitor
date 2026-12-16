# AgriMonitor
## Run (XAMPP)
1. Copy this folder to `htdocs/AgriMonitor`; start Apache and MySQL.
2. In phpMyAdmin create database `agrimonitor`, then import `database/schema.sql`.
3. Open http://localhost/AgriMonitor/ (no login).
4. API key for Postman: `php database/make_key.php`, then send header `X-API-Key`.

Optional sample records: import `database/sample_data.sql` once after `schema.sql`. Live weather uses WeatherAPI.com (`api/weather_key.php`), with Open-Meteo as backup.

## API (`api/index.php`)
| Method | Query | Action |
|---|---|---|
| GET | r=activities (&id=) | Read |
| POST | r=activities | Create: title, plot, type |
| PUT | r=activities&id= | Update |
| DELETE | r=activities&id= | Delete |
| GET | r=report&kind=type or plot | Analytics |
| GET | r=weather | Open-Meteo weather |
| GET | r=session | Session and cookie demo |

## Design patterns (`api/lib.php`)
Creational: Singleton (Database), Factory (ReportFactory). Structural: Adapter (OpenMeteoAdapter). Behavioral: Strategy (ByType, ByPlot).

## Security
Prepared statements, hashed API keys, CSRF token, HttpOnly SameSite cookies. With no login, anyone who can open the site can edit records.

## ERD
```mermaid
erDiagram
  plots ||--o{ activities : has
  activity_types ||--o{ activities : classifies
  plots { int id PK
    string name UK }
  activity_types { int id PK
    string name UK }
  activities { int id PK
    int plot_id FK
    int type_id FK
    string title
    date activity_date }
  api_keys { int id PK
    string label
    string key_hash UK }
```
