# LankaBus Finder

A PHP & MySQL web application for finding bus routes and timetables in Sri Lanka. Commuters search by origin and destination, and the data stays accurate through community suggestions that an administrator reviews and approves.

> Web Programming (BSIT21054) · Assignment 1 · BCI Campus

## Features

**Visitors**
- Search direct buses between two stops, with stop-name autocomplete
- Results show operator (CTB or private), route number, estimated travel time and the next departures
- Route pages with ordered stops, stop pages with the routes passing through, timetables by day type (weekday, Saturday, Sunday)

**Registered users**
- Register and log in, change password
- Suggest corrections: timetable change, missing or wrong stop, new route
- "My suggestions" page with pending / approved / rejected status

**Administrator**
- Moderation queue: current vs proposed values, approve (applies the change) or reject with a note
- Add, edit and delete routes, stops, stop order and timetables
- Audit log of every change

Nothing a user submits changes the live data until an administrator approves it.

## Tech stack

| Layer | Technology |
|---|---|
| Front end | HTML5, CSS3, Bootstrap 5, vanilla JavaScript (fetch / AJAX) |
| Back end | PHP 8, PDO with prepared statements |
| Database | MySQL / MariaDB (InnoDB, utf8mb4) |
| Tools | XAMPP, VS Code, Git / GitHub |

## Database

```mermaid
erDiagram
    OPERATORS ||--o{ ROUTES : runs
    ROUTES ||--o{ ROUTE_STOPS : contains
    STOPS ||--o{ ROUTE_STOPS : "appears in"
    ROUTES ||--o{ TIMETABLES : has
    USERS ||--o{ SUGGESTIONS : submits
    ROUTES ||--o{ SUGGESTIONS : "is about"
    USERS ||--o{ AUDIT_LOG : performs

    USERS { int user_id PK
            string name
            string email UK
            string password_hash
            enum role }
    OPERATORS { int operator_id PK
                string name
                enum type }
    STOPS { int stop_id PK
            string name
            string town }
    ROUTES { int route_id PK
             string route_no
             string name
             int operator_id FK
             enum status
             date last_verified }
    ROUTE_STOPS { int route_id PK,FK
                  int stop_order PK
                  int stop_id FK
                  int minutes_from_start }
    TIMETABLES { int timetable_id PK
                 int route_id FK
                 enum day_type
                 time first_departure
                 time last_departure
                 int frequency_min }
    SUGGESTIONS { int suggestion_id PK
                  int user_id FK
                  int route_id FK
                  enum type
                  text proposed_value
                  enum status
                  int reviewed_by FK }
    AUDIT_LOG { int audit_id PK
                int user_id FK
                string table_name
                string action
                timestamp changed_at }
```

`route_stops` resolves the many-to-many relationship between routes and stops. Its `stop_order` gives the direction of travel, so each direction is stored as its own route. The direct-route search is one self-join on this table.

## Getting started (XAMPP)

1. Copy the project folder to `C:\xampp\htdocs\` (the folder name must match `base_url` in `backend/config/config.php`; rename it or set `base_url` in `backend/config/config.local.php`).
2. Start **Apache** and **MySQL** in the XAMPP control panel.
3. In phpMyAdmin, import `backend/sql/schema.sql`, then `backend/sql/seed.sql`.
4. Open `http://localhost/lankabus-finder/`.

To use a different database user or password, create `backend/config/config.local.php` (git-ignored):

```php
<?php return ['db' => ['user' => 'root', 'pass' => ''], 'base_url' => '/lankabus-finder'];
```

### Demo accounts (local only)

| Role | Email | Password |
|---|---|---|
| Admin | admin@lankabus.local | Admin@12345 |
| User | demo@lankabus.local | Demo@12345 |

The bundled data (3 corridors: Colombo–Kandy, Colombo–Galle, Colombo–Horana; 40 stops; 14 routes) is sample data. Stop order and times are approximate.

## JSON API

| Endpoint | Returns |
|---|---|
| `GET backend/api/stops.php?q=kan` | Stops starting with `kan` (autocomplete) |
| `GET backend/api/search.php?origin=1&dest=14` | Direct routes with estimated minutes and next departures |
| `GET backend/api/route.php?id=1` | Route details, ordered stops and timetables |

## Project structure

```
lankabus-finder/
├── backend/
│   ├── admin/        Dashboard, moderation, route / stop CRUD, audit log
│   ├── api/          JSON endpoints
│   ├── config/       Settings and PDO connection
│   ├── includes/     Auth, helpers, search, suggestions, route operations
│   ├── sql/          schema.sql, seed.sql, hosting/ (no CREATE DATABASE, no demo users)
│   └── tools/        Backup scripts and create_admin.php
├── frontend/
│   ├── pages/        Visitor and user pages
│   ├── partials/     Shared header and footer
│   └── assets/       CSS and JavaScript
├── docs/             Proposal and presentation
└── index.php         Redirects to the home page
```

## Security

- PDO prepared statements for every query
- `password_hash()` / `password_verify()`, session regeneration on login, login lockout after repeated failures
- CSRF token on every POST form
- Output escaped with `htmlspecialchars()` (XSS)
- Admin role re-checked in the database on every admin request
- Suggestion rate limit per user, safe redirects, `.htaccess` blocks direct access to `backend/config`, `includes`, `sql` and `tools`

## Deployment and backups

See [DEPLOY.md](DEPLOY.md) for cPanel hosting steps and the pre-launch checklist. Backup scripts are in `backend/tools/`.

## Team

| Member | Role |
|---|---|
| Nilara Fernando | Front end, UX and search page |
| Nilmika Shaneth | Back end, database and admin |

## Roadmap

- Multi-route journeys with transfers
- Fare information
- Map view (Leaflet / OpenStreetMap)
