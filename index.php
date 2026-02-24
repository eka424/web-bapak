<?php
require __DIR__ . "/config/db.php";
require __DIR__ . "/lib/helper.php";

$docs = $pdo->query("SELECT id, jenis, lokasi, tanggal, created_at FROM dokumen ORDER BY id DESC LIMIT 50")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <link rel="stylesheet" href="assets/style.css">
  <link rel="icon" type="image/png" href="assets/kop-logo.png">
  <title>Opname & Invoice</title>
</head>
<body>
  <div class="container">
    <div class="no-print" style="display:flex; justify-content:space-between; align-items:center; gap:12px;">
      <h2 style="margin:0;">PUSAT OPNAME AYAH GANTENG</h2>
      <a class="btn" href="buat.php">+ Buat Dokumen</a>
    </div>

    <hr class="no-print"/>

    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Jenis</th>
          <th>Lokasi</th>
          <th>Tanggal</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$docs): ?>
          <tr><td colspan="5" class="center">Belum ada dokumen.</td></tr>
        <?php else: foreach($docs as $d): ?>
          <tr>
            <td><?= (int)$d['id'] ?></td>
            <td><?= htmlspecialchars($d['jenis']) ?></td>
            <td><?= htmlspecialchars($d['lokasi'] ?? '-') ?></td>
            <td><?= htmlspecialchars($d['tanggal']) ?></td>
            <td>
              <a class="btn secondary" href="preview.php?id=<?= (int)$d['id'] ?>">Preview</a>
              <a class="btn secondary" href="pdf.php?id=<?= (int)$d['id'] ?>">PDF</a>
              <a class="btn danger" href="hapus.php?id=<?= (int)$d['id'] ?>" onclick="return confirm('Hapus dokumen ini?')">Hapus</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>

    <p class="small" style="margin-top:10px;">
      klik buat dokumen untuk buat baru pak
    </p>
  </div>
</body>
</html>