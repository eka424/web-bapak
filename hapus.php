<?php
require __DIR__ . "/config/db.php";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) { header("Location: index.php"); exit; }

$stmt = $pdo->prepare("DELETE FROM dokumen WHERE id=?");
$stmt->execute([$id]);

header("Location: index.php");
exit;