# Water Plant Manager

A complete, self-hosted management system for a **packaged drinking water (ISI) bottling plant**. It covers GST billing, production, raw material stock, damage tracking, staff salary, expenses and **real production cost per bottle**, in one fast web app that runs on ordinary cPanel shared hosting.

Built for a real 2000 LPH plant (RO + PET blow moulding + automatic rinsing, filling and capping line) to replace notebooks and scattered Excel sheets.

![Dashboard](docs/screenshots/dashboard.png)

> Screenshots use made-up demo data (`demo/demo-data.json`).

---

## Features

| Module | What it does |
|---|---|
| **Dashboard** | Today's and this month's bottles, sales, money to collect, total spend, estimated profit, 14-day production chart, live "needs attention" list |
| **GST billing** | Auto-numbered tax invoices, CGST + SGST or IGST, HSN codes, amount in words (Indian lakh/crore system), part payments and balances, printable invoice, customer ledger |
| **Production** | Daily good and rejected bottles per product and shift; each entry **automatically consumes raw material** through a per-bottle bill of materials; ready stock in the godown |
| **Raw material stock** | Opening + purchases − consumption − damage; average use per day and **days of stock left**; "Order soon" and "Out" flags |
| **Damage tracking** | Machine parts by machine (blow moulder, filler, compressor, chiller…), material and finished-bottle losses, with repair costs |
| **Staff & salary** | Monthly salary, advances, bonus or overtime, balance due per person, payment mode |
| **Expenses** | Categorised (electricity, diesel, transport, lab, licences…) with a monthly breakdown |
| **Cost per bottle** | Material cost (weighted average of purchase bills) + wastage from rejected bottles + running costs spread **per litre** → cost, sale price and margin per bottle and per box |
| **Alerts & email** | Low stock, oversold products, overdue payments and salary due, with a ready-to-send daily report email |
| **Backup & restore** | One-click JSON backup; restore merges entries back in |

<table>
<tr>
<td><img src="docs/screenshots/costing.png" alt="Cost per bottle"></td>
<td><img src="docs/screenshots/invoice.png" alt="GST invoice"></td>
</tr>
<tr>
<td><img src="docs/screenshots/stock.png" alt="Stock with days left"></td>
<td><img src="docs/screenshots/staff.png" alt="Staff and salary"></td>
</tr>
<tr>
<td><img src="docs/screenshots/damage.png" alt="Damage tracking"></td>
<td><img src="docs/screenshots/alerts.png" alt="Alerts and email"></td>
</tr>
</table>

<p align="center"><img src="docs/screenshots/mobile.png" alt="Mobile view" width="300"></p>

## How it works

```
Browser (app.html — vanilla JS, no framework, no build step)
   │  fetch() JSON + CSRF header, polls every 15 s for changes
   ▼
api.php ── session auth ── PDO prepared statements
   ▼
MySQL / MariaDB
   ├── pm_users        login (bcrypt / password_hash)
   ├── pm_login_fails  brute-force lockout
   └── pm_docs         one row per entry: (col, id, JSON data, updated_at, updated_by)
```

- **Derived, not stored:** stock levels, days left, ready boxes, costs and alerts are calculated from the entries every time. Editing an old entry corrects every number, and nothing drifts out of sync.
- **Document-style storage:** each entry is a JSON document keyed by list and id. New fields need no database migration.
- **Cost model:** `cost/bottle = Σ(BOM qty × avg purchase rate) × (good+rejected)/good + (expenses + salaries + parts) ÷ litres bottled × bottle litres`

## Security

- Login required for every page and API call; passwords hashed with `password_hash`
- CSRF token on every write; session cookies HttpOnly and Secure, with session id regeneration on login
- 5 failed logins per IP → 15-minute lockout
- `.htaccess` blocks config, schema and source files, disables directory listing and forces HTTPS
- `noindex` headers and `robots.txt` keep the private subdomain out of search engines
- All user data is HTML-escaped before rendering

## Tech stack

PHP 8 · MySQL / MariaDB (PDO) · vanilla JavaScript · HTML/CSS (responsive, light and dark mode) · Apache `.htaccess`. No frameworks, no Composer, no Node: it deploys by uploading files.

## Quick start

**Local (SQLite, no MySQL needed):**
```bash
cd app
cp config.sample.php config.php
PM_DRIVER=sqlite php -S localhost:8000
# open http://localhost:8000 → create a login → Settings → Restore from backup → demo/demo-data.json
```

**cPanel (production):** see [docs/SETUP-CPANEL.txt](docs/SETUP-CPANEL.txt). In short: create a MySQL database and user, create a subdomain, upload `app/`, fill in `config.php`, run `install.php`, then delete it.

## Project structure

```
app/
  index.php        auth gate, serves the app with a CSRF token
  app.html         the whole UI and business logic
  api.php          JSON API: all / version / set / update / delete / import
  lib.php          DB connection, sessions, helpers
  login.php, logout.php, install.php
  schema.sql       MySQL tables
  .htaccess, robots.txt
demo/              demo data and its generator
docs/              setup guide and screenshots
```

## Roadmap

- [ ] Staff logins with roles (operator enters production only)
- [ ] Server-side email/SMS alerts via cron
- [ ] Monthly P&L and GST (GSTR-1) export to Excel
- [ ] Dealer-wise rate lists and route-wise delivery tracking
- [ ] Batch and lab test records for ISI compliance

## License

MIT, see [LICENSE](LICENSE).
