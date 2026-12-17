<?php
require __DIR__ . '/lib.php';
$msg = ''; $done = false;
try { db(); $dbok = true; } catch (Throwable $e) { $dbok = false; $msg = 'Cannot connect to the database. Check the 4 lines in config.php. (' . $e->getMessage() . ')'; }
if ($dbok && has_users()) { $done = true; $msg = 'Already installed. Delete install.php from File Manager now.'; }
if ($dbok && !$done && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim($_POST['username'] ?? ''); $p = $_POST['password'] ?? '';
  if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $u)) $msg = 'Username: 3–40 letters or numbers.';
  elseif (strlen($p) < 8) $msg = 'Password must be at least 8 characters.';
  elseif ($p !== ($_POST['password2'] ?? '')) $msg = 'The two passwords do not match.';
  else {
    try {
      create_tables();
      $st = db()->prepare("INSERT INTO pm_users (username, pass_hash, created_at) VALUES (?, ?, ?)");
      $st->execute([$u, password_hash($p, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
      $done = true; $msg = 'Installed! Now DELETE install.php from File Manager, then open the site and log in.';
    } catch (Throwable $e) { $msg = 'Error: ' . $e->getMessage(); }
  }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex, nofollow"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Install Plant manager</title>
<style>body{font:16px system-ui,sans-serif;background:#F3F7FA;color:#0B2233;display:grid;place-items:center;min-height:100vh;margin:0;padding:16px}form,div.c{background:#fff;border-radius:16px;padding:24px;width:min(420px,100%);box-shadow:0 2px 12px #0001}h1{margin:0 0 12px;color:#0B3A5B}label{display:block;margin-top:12px;font-weight:600}input{width:100%;box-sizing:border-box;min-height:44px;font-size:16px;padding:8px;border:1px solid #ccd;border-radius:10px;margin-top:4px}button{margin-top:18px;min-height:44px;width:100%;background:#0B3A5B;color:#fff;border:0;border-radius:10px;font-size:16px;font-weight:700}.m{padding:10px;border-radius:10px;background:#FFF4D6;margin-bottom:10px}</style></head><body>
<?php if ($done): ?><div class="c"><h1>Plant manager</h1><p class="m"><?= h($msg) ?></p><p><a href="login.php">Go to login</a></p></div>
<?php else: ?><form method="post"><h1>Set up Plant manager</h1><?php if ($msg): ?><p class="m"><?= h($msg) ?></p><?php endif; ?>
<p>This creates the database tables and your admin login.</p>
<label>Admin username<input name="username" required autocomplete="username"></label>
<label>Password (8+ characters)<input name="password" type="password" required autocomplete="new-password"></label>
<label>Repeat password<input name="password2" type="password" required autocomplete="new-password"></label>
<button <?= $dbok ? '' : 'disabled' ?>>Install</button></form><?php endif; ?>
</body></html>
