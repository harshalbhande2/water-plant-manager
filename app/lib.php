<?php
if (!is_file(__DIR__ . '/config.php')) { http_response_code(500); exit('Copy config.sample.php to config.php and add your database details.'); }
require __DIR__ . '/config.php';
ini_set('session.cookie_httponly', '1');
ini_set('session.use_strict_mode', '1');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ini_set('session.cookie_secure', '1');
session_name('plantmgr');
session_start();

const COLLECTIONS = ['products','materials','purchases','production','damages','staff','salary','expenses','customers','invoices','config'];

function db(): PDO {
  static $pdo = null;
  if ($pdo) return $pdo;
  if (DB_DRIVER === 'sqlite') {
    $pdo = new PDO('sqlite:' . SQLITE_FILE);
  } else {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS);
  }
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
  $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
  return $pdo;
}

function create_tables(): void {
  if (DB_DRIVER === 'sqlite') {
    db()->exec("CREATE TABLE IF NOT EXISTS pm_users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE NOT NULL, pass_hash TEXT NOT NULL, created_at TEXT NOT NULL)");
    db()->exec("CREATE TABLE IF NOT EXISTS pm_login_fails (ip TEXT NOT NULL, at TEXT NOT NULL)");
    db()->exec("CREATE TABLE IF NOT EXISTS pm_docs (col TEXT NOT NULL, id TEXT NOT NULL, data TEXT NOT NULL, updated_at TEXT NOT NULL, updated_by TEXT, PRIMARY KEY (col, id))");
  } else {
    foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/schema.sql')))) as $q) db()->exec($q);
  }
}

function logged_in(): bool { return !empty($_SESSION['uid']); }
function csrf_token(): string {
  if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
  return $_SESSION['csrf'];
}
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function has_users(): bool {
  try { return (int)db()->query("SELECT COUNT(*) FROM pm_users")->fetchColumn() > 0; }
  catch (Throwable $e) { return false; }
}
