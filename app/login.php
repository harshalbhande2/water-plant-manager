<?php
require __DIR__ . '/lib.php';
if (!has_users()) { header('Location: install.php'); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';
  try { create_tables(); } catch (Throwable $e) {}
  $since = date('Y-m-d H:i:s', time() - 15 * 60);
  $c = db()->prepare("SELECT COUNT(*) FROM pm_login_fails WHERE ip = ? AND at > ?"); $c->execute([$ip, $since]);
  if ((int)$c->fetchColumn() >= 5) { $err = 'Too many wrong tries. Wait 15 minutes.'; goto show; }
  $st = db()->prepare("SELECT id, username, pass_hash FROM pm_users WHERE username = ?");
  $st->execute([trim($_POST['username'] ?? '')]);
  $u = $st->fetch();
  if ($u && password_verify($_POST['password'] ?? '', $u['pass_hash'])) {
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$u['id']; $_SESSION['user'] = $u['username']; $_SESSION['tries'] = 0;
    header('Location: index.php'); exit;
  }
  db()->prepare("INSERT INTO pm_login_fails (ip, at) VALUES (?, ?)")->execute([$ip, date('Y-m-d H:i:s')]);
  $err = 'Wrong username or password.';
}
show:
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex, nofollow"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Log in · Plant manager</title>
<style>body{font:16px system-ui,sans-serif;background:#0B3A5B;color:#0B2233;display:grid;place-items:center;min-height:100vh;margin:0;padding:16px}form{background:#fff;border-radius:16px;padding:24px;width:min(380px,100%)}h1{margin:0 0 4px;color:#0B3A5B}label{display:block;margin-top:12px;font-weight:600}input{width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px;border:1px solid #ccd;border-radius:10px;margin-top:4px}button{margin-top:18px;min-height:44px;width:100%;background:#FFC93C;color:#0B3A5B;border:0;border-radius:10px;font-size:16px;font-weight:800}.e{color:#B42318}</style></head><body>
<form method="post"><h1>Plant manager</h1><p>Log in to continue</p><?php if ($err): ?><p class="e"><?= h($err) ?></p><?php endif; ?>
<label>Username<input name="username" required autocomplete="username" autofocus></label>
<label>Password<input name="password" type="password" required autocomplete="current-password"></label>
<button>Log in</button></form></body></html>
