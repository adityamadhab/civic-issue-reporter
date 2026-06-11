# Civic Issue Reporter

A smart civic complaint management system built with PHP & MySQL.

## Features

- **Photo + GPS submission** — Citizens upload photos and GPS coordinates to report issues
- **Haversine geo-clustering** — Nearby complaints (same type, within 300m) are auto-grouped into clusters
- **Severity tracking** — Clusters escalate: low (1-2) → medium (3-5) → high (6-9) → critical (10+)
- **Auto-notifications** — Ward officer is emailed when ≥3 complaints cluster in one area (6-hour cooldown)
- **Complaint tracking** — Citizens track status via a unique `CMP-XXXXXXXX` ID
- **Live map** — Leaflet.js map showing all clusters color-coded by severity
- **Officer portal** — Login-protected dashboard to manage complaints, update statuses, view clusters
- **Admin panel** — Manage wards, officers, view all notifications

## Tech Stack

| Layer     | Technology                     |
|-----------|-------------------------------|
| Backend   | PHP 8.1+ (PDO, OOP)           |
| Database  | MySQL 5.7+ / MariaDB          |
| Frontend  | Vanilla JS, HTML5, CSS3       |
| Maps      | Leaflet.js + OpenStreetMap    |
| Geocoding | Nominatim (reverse geocode)   |
| Fonts/Icons | Inter, Font Awesome 6       |
| Server    | Apache (XAMPP)                |

## Setup Instructions

### 1. Requirements
- XAMPP (Apache + MySQL + PHP 8.1+)
- PHP extensions: `pdo_mysql`, `fileinfo`, `gd`

### 2. Database Setup
```sql
-- In phpMyAdmin or MySQL CLI:
SOURCE /Applications/XAMPP/xamppfiles/htdocs/civic-reporter/sql/schema.sql
```
Or paste the contents of `sql/schema.sql` into phpMyAdmin's SQL tab.

### 3. Configure
Edit `config/config.php`:
- `BASE_URL` — update if not on localhost
- `CLUSTER_RADIUS_METERS` — default 300m radius for grouping
- `CLUSTER_THRESHOLD` — default 3 complaints to trigger notification
- `NOTIFICATION_COOLDOWN_HOURS` — default 6 hours between repeat alerts

Edit `config/database.php`:
- Set `DB_USER` and `DB_PASS` if different from defaults

### 4. Permissions
```bash
chmod 755 uploads/complaints/
```

### 5. Access
| URL | Description |
|-----|-------------|
| `http://localhost/civic-reporter/` | Citizen homepage |
| `http://localhost/civic-reporter/report.php` | Submit a complaint |
| `http://localhost/civic-reporter/track.php` | Track by ID |
| `http://localhost/civic-reporter/map.php` | Live map |
| `http://localhost/civic-reporter/officer/login.php` | Officer login |

### Default Admin Login
- **Username:** `admin`
- **Password:** `password`
- **⚠️ Change this immediately in production!**

## Project Structure

```
civic-reporter/
├── api/
│   ├── submit_complaint.php   # POST: submit new complaint
│   ├── get_complaints.php     # GET: list/track/cluster data
│   └── update_status.php      # POST: officer status update
├── assets/
│   ├── css/style.css
│   └── js/main.js
├── classes/
│   ├── Complaint.php          # CRUD + photo upload
│   ├── GeoCluster.php         # Haversine clustering engine
│   └── Notifier.php           # Email notification system
├── config/
│   ├── config.php             # App constants
│   └── database.php           # PDO singleton
├── includes/
│   ├── auth.php               # Session auth helpers
│   ├── header.php
│   └── footer.php
├── officer/
│   ├── login.php
│   ├── dashboard.php
│   ├── complaints.php
│   ├── complaint_detail.php
│   ├── clusters.php
│   ├── notifications.php
│   ├── wards.php
│   ├── officers.php
│   └── logout.php
├── uploads/complaints/        # Uploaded photos (gitignored)
├── sql/schema.sql             # Full DB schema + seed data
├── index.php                  # Citizen homepage
├── report.php                 # Report form
├── track.php                  # Complaint tracker
└── map.php                    # Live Leaflet map
```

## Clustering Algorithm

Uses the **Haversine formula** to calculate great-circle distance between GPS points.
When a new complaint is submitted:
1. All open clusters of the same category are checked
2. If one is within `CLUSTER_RADIUS_METERS` (300m), the complaint joins it
3. The cluster centroid is recalculated as a weighted average
4. If complaint count reaches `CLUSTER_THRESHOLD` (3), the ward officer is notified by email
5. Severity updates: low → medium (3+) → high (6+) → critical (10+)

## Email Notifications

Uses PHP's built-in `mail()` by default (works on local SMTP or sendmail).
For production, integrate **PHPMailer** via Composer by swapping `Notifier::sendEmail()`.
