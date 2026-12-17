# SIGMA — Inventory & Stock Management

SIGMA is a small, focused inventory system for keeping stock quantities accurate across stores.
It replaces ad-hoc spreadsheets with one calm dashboard: add items, adjust quantities, and spot
low or out-of-stock products before they become a problem.

Built with plain **PHP 8 + MySQL** and hand-written CSS — no frameworks, no build step.

![SIGMA dashboard](screenshots/dashboard.png)

## Features

- **Dashboard** — totals for items, units on hand, low stock and out-of-stock, latest activity,
  a "Needs attention" list (under 10 units) and the most recently updated items.
- **Inventory** — responsive item cards with live search, category filter and sorting
  (name, quantity, recently updated); each card links straight to its stock adjustment.
- **Add Item** — validated form with reusable category/unit suggestions.
- **Update Stock** — add or subtract units with a stepper, live search/category filter,
  and a confirmation step; every change is timestamped. Card layout on small screens.
- **Profile** — update username/email, change password (strength rules enforced) and upload
  a profile photo (type + 2 MB size checks).
- **Authentication** — sign up, sign in, logout. Passwords are hashed with `password_hash()`,
  all queries use prepared statements, and output is escaped.
- **Responsive & accessible** — mobile drawer navigation, skip link, focus styles,
  labelled controls, reduced-motion support.

## Tech stack

| Layer | Choice |
| --- | --- |
| Backend | PHP 8 (mysqli, prepared statements) |
| Database | MySQL / MariaDB — tables `user`, `stock` |
| Frontend | Vanilla PHP templates, hand-written CSS design system, small vanilla JS modules |
| Fonts | Plus Jakarta Sans (Google Fonts) |

## Project structure

```
├── index.php / index.css / index.js          Dashboard
├── inventory.php / inventory.css / inventory.js   Inventory list + filtering
├── additem.php / additem.css                 Add item
├── update.php / update.css / update.js       Update stock
├── profile.php / profile.css / profile.js     Profile settings
├── login.php / register.php / login.css      Auth screens
├── logout.php
├── koneksi.php                               Database connection
├── inc/
│   ├── icons.php                             Inline SVG icon set
│   └── layout.php                            Shared shell (topbar, sidebar, page head)
├── assets/
│   ├── app.css                               Design tokens + shared components
│   ├── app.js                                Mobile drawer behaviour
│   └── logo.png                              Trimmed SIGMA logo
└── screenshots/                              Portfolio-ready screenshots
```

## Database

```sql
CREATE DATABASE inventory_db CHARACTER SET utf8mb4;

CREATE TABLE user (
  ID_User  INT AUTO_INCREMENT PRIMARY KEY,
  Username VARCHAR(80)  NOT NULL,
  Email    VARCHAR(120) NOT NULL UNIQUE,
  Password VARCHAR(255) NOT NULL,
  Picture  VARCHAR(255) DEFAULT NULL
);

CREATE TABLE stock (
  ID_Stock          INT AUTO_INCREMENT PRIMARY KEY,
  Nama_Barang       VARCHAR(120) NOT NULL,
  Kategori          VARCHAR(80)  NOT NULL,
  Jumlah_Barang     INT          NOT NULL DEFAULT 0,
  Satuan            VARCHAR(40)  NOT NULL,
  ID_User           INT          NOT NULL,
  Tanggal_Pembaruan DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (ID_User)
);
```

## Run locally

1. Start MySQL (XAMPP/Laragon). The connection lives in `koneksi.php` — by default
   `127.0.0.1:3307`, user `root`, empty password, database `inventory_db`. Adjust if needed.
2. Import the schema above (or create it manually with phpMyAdmin).
3. Serve the folder with any PHP 8 server, e.g. `php -S 127.0.0.1:8000` from this directory,
   or drop it into `htdocs` of XAMPP/Laragon.
4. Open `register.php`, create an account, then sign in.

## Credits

Designed and built by Alicia as a system-design project for managing stock quantities across
multiple stores.
