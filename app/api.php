<?php
require __DIR__ . '/lib.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out($a, int $code = 200) { http_response_code($code); echo json_encode($a, JSON_UNESCAPED_UNICODE); exit; }
if (!logged_in()) out(['error' => 'Not logged in', 'code' => 'revoked'], 401);

$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];
if ($method === 'POST') {
  if (!hash_equals(csrf_token(), $_SERVER['HTTP_X_CSRF'] ?? '')) out(['error' => 'Session expired, reload the page', 'code' => 'revoked'], 403);
  $raw = file_get_contents('php://input');
  if (strlen($raw) > 20 * 1024 * 1024) out(['error' => 'Too large', 'code' => 'invalid_argument'], 413);
  $in = json_decode($raw, true);
  if (!is_array($in)) out(['error' => 'Bad request', 'code' => 'invalid_argument'], 400);
}
function check_col($c) { if (!in_array($c, COLLECTIONS, true)) out(['error' => 'Unknown list', 'code' => 'invalid_argument'], 400); return $c; }
function check_id($id) { if (!is_string($id) || !preg_match('/^[A-Za-z0-9_.~:@+-]{1,64}$/', $id)) out(['error' => 'Bad id', 'code' => 'invalid_argument'], 400); return $id; }
function new_id() { return bin2hex(random_bytes(10)); }
function put($col, $id, $data) {
  $json = json_encode($data, JSON_UNESCAPED_UNICODE);
  if (strlen($json) > 256 * 1024) out(['error' => 'Entry too large', 'code' => 'invalid_argument'], 400);
  $now = date('Y-m-d H:i:s'); $by = $_SESSION['user'] ?? null;
  if (DB_DRIVER === 'sqlite') {
    $st = db()->prepare("INSERT INTO pm_docs (col,id,data,updated_at,updated_by) VALUES (?,?,?,?,?) ON CONFLICT(col,id) DO UPDATE SET data=excluded.data, updated_at=excluded.updated_at, updated_by=excluded.updated_by");
  } else {
    $st = db()->prepare("INSERT INTO pm_docs (col,id,data,updated_at,updated_by) VALUES (?,?,?,?,?) ON DUPLICATE KEY UPDATE data=VALUES(data), updated_at=VALUES(updated_at), updated_by=VALUES(updated_by)");
  }
  $st->execute([$col, $id, $json, $now, $by]);
}
function get_doc($col, $id) {
  $st = db()->prepare("SELECT data FROM pm_docs WHERE col=? AND id=?"); $st->execute([$col, $id]);
  $r = $st->fetchColumn(); return $r === false ? null : json_decode($r, true);
}

try {
  switch ($action) {
    case 'all': {
      $cols = []; foreach (COLLECTIONS as $c) if ($c !== 'config') $cols[$c] = [];
      $config = (object)[];
      foreach (db()->query("SELECT col,id,data FROM pm_docs") as $r) {
        $d = json_decode($r['data'], true); if (!is_array($d)) continue;
        if ($r['col'] === 'config') { if ($r['id'] === 'plant') $config = $d; continue; }
        if (!isset($cols[$r['col']])) continue;
        $d['id'] = $r['id']; $cols[$r['col']][] = $d;
      }
      $v = db()->query("SELECT MAX(updated_at) FROM pm_docs")->fetchColumn();
      out(['cols' => $cols, 'config' => $config, 'version' => $v, 'user' => $_SESSION['user'] ?? '']);
    }
    case 'version':
      out(['version' => db()->query("SELECT MAX(updated_at) FROM pm_docs")->fetchColumn() . '|' . db()->query("SELECT COUNT(*) FROM pm_docs")->fetchColumn()]);
    case 'set': {
      $col = check_col($in['col'] ?? ''); $id = isset($in['id']) && $in['id'] !== '' ? check_id($in['id']) : new_id();
      $data = $in['data'] ?? null; if (!is_array($data)) out(['error' => 'Bad data', 'code' => 'invalid_argument'], 400);
      unset($data['id']); put($col, $id, $data); out(['ok' => true, 'id' => $id]);
    }
    case 'update': {
      $col = check_col($in['col'] ?? ''); $id = check_id($in['id'] ?? '');
      $old = get_doc($col, $id); if ($old === null) out(['error' => 'Entry not found', 'code' => 'invalid_argument'], 404);
      $data = $in['data'] ?? null; if (!is_array($data)) out(['error' => 'Bad data', 'code' => 'invalid_argument'], 400);
      unset($data['id']); put($col, $id, array_replace_recursive($old, $data)); out(['ok' => true, 'id' => $id]);
    }
    case 'delete': {
      $col = check_col($in['col'] ?? ''); $id = check_id($in['id'] ?? '');
      db()->prepare("DELETE FROM pm_docs WHERE col=? AND id=?")->execute([$col, $id]); out(['ok' => true]);
    }
    case 'import': {
      // Restore a backup made with "Download backup" (from the Claude version or this one)
      $b = $in['backup'] ?? null; if (!is_array($b)) out(['error' => 'Not a backup file', 'code' => 'invalid_argument'], 400);
      $n = 0; db()->beginTransaction();
      if ($in['replace'] ?? false) db()->exec("DELETE FROM pm_docs");
      if (isset($b['config']) && is_array($b['config']) && $b['config']) { put('config', 'plant', $b['config']); $n++; }
      foreach (COLLECTIONS as $c) {
        if ($c === 'config' || !isset($b[$c]) || !is_array($b[$c])) continue;
        foreach ($b[$c] as $row) {
          if (!is_array($row)) continue;
          $id = isset($row['id']) && preg_match('/^[A-Za-z0-9_.~:@+-]{1,64}$/', (string)$row['id']) ? (string)$row['id'] : new_id();
          unset($row['id']); put($c, $id, $row); $n++;
        }
      }
      db()->commit(); out(['ok' => true, 'count' => $n]);
    }
    default: out(['error' => 'Unknown action', 'code' => 'invalid_argument'], 400);
  }
} catch (Throwable $e) {
  if (db()->inTransaction()) db()->rollBack();
  error_log('plant api: ' . $e->getMessage());
  out(['error' => 'Server error — try again', 'code' => 'unavailable'], 500);
}
