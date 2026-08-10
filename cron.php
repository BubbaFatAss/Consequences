<?php
// Run daily to auto-close actions with end_date
require_once __DIR__ . '/db.php';
$pdo = db();

$today = (new DateTime())->format('Y-m-d');
// Select id and auto_result so we know what to do
$sth = $pdo->prepare("SELECT id, auto_result FROM actions WHERE status = 'active' AND ongoing = 0 AND end_date IS NOT NULL AND end_date < ?");
$sth->execute([$today]);
$rows = $sth->fetchAll();
foreach($rows as $r){
  $result = $r['auto_result'] ?? 'none';
  if ($result === 'none') continue; // leave as active so carers can handle manually
  $status = $result === 'pass' ? 'passed' : 'failed';
  $u = $pdo->prepare("UPDATE actions SET status = ?, updated_at = NOW() WHERE id = ?");
  $u->execute([$status, $r['id']]);
}
echo "Processed " . count($rows) . " actions.\n";
