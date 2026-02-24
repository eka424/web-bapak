<?php
require __DIR__ . "/config/db.php";
require __DIR__ . "/lib/helper.php";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) die("ID tidak valid.");

$docStmt = $pdo->prepare("SELECT * FROM dokumen WHERE id=?");
$docStmt->execute([$id]);
$doc = $docStmt->fetch();
if (!$doc) die("Dokumen tidak ditemukan.");

$itemsStmt = $pdo->prepare("SELECT * FROM dokumen_item WHERE dokumen_id=? ORDER BY no_urut ASC");
$itemsStmt->execute([$id]);
$items = $itemsStmt->fetchAll();

// Hitung GRAND TOTAL dari item
$grand = 0;
foreach($items as $it){
  $grand += ((float)$it["volume"] * (float)$it["harga_satuan"]);
}

// Ambil transaksi DP/Kasbon
$payStmt = $pdo->prepare("SELECT * FROM dokumen_transaksi WHERE dokumen_id=? ORDER BY tanggal ASC, id ASC");
$payStmt->execute([$id]);
$pays = $payStmt->fetchAll();

// Hitung TOTAL DP/KASBON dan SISA
$totalPay = 0;
foreach($pays as $p){
  $totalPay += (float)$p["nominal"];
}
$sisa = $grand - $totalPay;

$judul = ($doc["jenis"] === "INVOICE") ? "INVOICE" : "RENCANA ANGGARAN BIAYA";
$terbilangTxt = trim(terbilang((int)round($grand)));
$terbilangTxt = $terbilangTxt ? ($terbilangTxt . " rupiah") : "";

$kop = require __DIR__ . "/config/kop.php";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <link rel="stylesheet" href="assets/style.css">
  <link rel="icon" type="image/png" href="assets/kop-logo.png">
  <title>Preview #<?= (int)$doc["id"] ?></title>

  <!-- FIX KOP: paksa logo kecil & layout rapi (override kalau CSS tabrakan) -->
  <style>
    .table-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; }
    .table-wrap table { min-width: 760px; }

    .kop{
      display:grid !important;
      grid-template-columns: 80px 1fr 80px !important;
      align-items:center !important;
      gap:10px !important;
    }
    .kop-logo{ display:flex !important; justify-content:flex-start !important; }
    .kop-logo img{
      width:64px !important;
      height:64px !important;
      object-fit:contain !important;
      display:block !important;
    }
    .kop-info{ text-align:center !important; line-height:1.25 !important; }
    .kop-info .nama{ font-size:22px !important; font-weight:900 !important; }
    .kop-info .line{ font-size:12px !important; margin-top:4px !important; }
    .kop-spacer{ width:80px !important; }

    .kop-divider{ border:0; border-top:2px solid #1a4cff; margin:10px 0 14px; }

    @media (max-width:640px){
      .kop{ grid-template-columns: 64px 1fr 64px !important; }
      .kop-logo img{ width:54px !important; height:54px !important; }
      .kop-info .nama{ font-size:18px !important; }
      .kop-info .line{ font-size:11px !important; }
    }
  </style>
</head>
<body>
  <div class="container">

    <!-- ACTION BAR -->
    <div class="no-print action-top" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <a class="btn secondary" href="index.php">← Dashboard</a>
        <a class="btn secondary" href="buat.php">+ Buat Baru</a>
      </div>

      <div style="display:flex; gap:8px; flex-wrap:wrap;">
        <button class="btn" type="button" onclick="window.print()">Print / Simpan PDF</button>
        <button class="btn" type="button" onclick="kirimWAPilih()">Kirim WhatsApp</button>
      </div>
    </div>

    <hr class="no-print"/>

    <div class="paper">

      <!-- KOP (logo kiri, teks center) -->
      <div class="kop">
        <div class="kop-logo">
          <!-- Inline size fallback (kalau CSS gagal, tetap kecil) -->
          <img src="<?= htmlspecialchars($kop["logo_web"]) ?>" alt="Logo" style="width:64px;height:64px;object-fit:contain;">
        </div>

        <div class="kop-info">
          <div class="nama"><?= htmlspecialchars($kop["nama"]) ?></div>
          <div class="line"><b>ALAMAT :</b> <?= htmlspecialchars($kop["alamat"]) ?>, <b>TELEPON / HP :</b> <?= htmlspecialchars($kop["telp"]) ?></div>
          <div class="line"><b>EMAIL :</b> <span style="text-decoration:underline; color:#1a4cff;"><?= htmlspecialchars($kop["email"]) ?></span></div>
        </div>

        <div class="kop-spacer"></div>
      </div>

      <hr class="kop-divider">

      <div class="doc-title"><?= htmlspecialchars($judul) ?></div>

      <?php if (!empty($doc["nama_usaha"])): ?>
        <div class="doc-sub">◊ <?= htmlspecialchars($doc["nama_usaha"]) ?> ◊</div>
      <?php endif; ?>

      <div class="doc-meta">
        <div>Kepada yth,</div>
        <div><?= htmlspecialchars($doc["kepada"] ?: "Bapak/Ibu") ?></div>
        <div>Di tempat,</div>

        <div style="margin-top:10px; white-space:pre-line;"><?= htmlspecialchars($doc["pengantar"] ?: "") ?></div>
        <?php if (!empty($doc["lokasi"])): ?>
          <div><b><?= htmlspecialchars($doc["lokasi"]) ?></b></div>
        <?php endif; ?>
      </div>

      <div style="margin-top:14px;" class="table-wrap">
        <table>
          <thead>
            <tr>
              <th style="width:60px;">NO</th>
              <th>CATATAN</th>
              <th style="width:120px;">VOLUME</th>
              <th style="width:170px;">HARGA SATUAN (Rp)</th>
              <th style="width:180px;">JUMLAH HARGA (Rp)</th>
            </tr>
          </thead>

          <tbody>
            <?php foreach($items as $it):
              $jumlah = (float)$it["volume"] * (float)$it["harga_satuan"];
            ?>
              <tr>
                <td class="center"><?= (int)$it["no_urut"] ?></td>
                <td><?= htmlspecialchars($it["uraian"]) ?></td>
                <td class="center">
                  <?= rtrim(rtrim((string)$it["volume"], '0'), '.') ?>
                  <?= htmlspecialchars($it["satuan"] ?: "") ?>
                </td>
                <td class="right"><?= rupiah($it["harga_satuan"]) ?></td>
                <td class="right"><?= rupiah($jumlah) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>

          <tfoot>
            <tr>
              <td colspan="4" class="right"><b>JUMLAH TOTAL</b></td>
              <td class="right"><b><?= rupiah($grand) ?></b></td>
            </tr>

            <?php if (!empty($pays)): ?>
              <?php foreach($pays as $p): ?>
                <tr>
                  <td colspan="4" class="right">
                    <b>
                      <?= htmlspecialchars($p["jenis"] ?: "TRANSAKSI") ?>
                      <?= $p["keterangan"] ? " - " . htmlspecialchars($p["keterangan"]) : "" ?>
                      <?= $p["tanggal"] ? ", tgl " . htmlspecialchars(indo_tanggal($p["tanggal"])) : "" ?>
                    </b>
                  </td>
                  <td class="right"><b>- <?= rupiah($p["nominal"]) ?></b></td>
                </tr>
              <?php endforeach; ?>

              <tr>
                <td colspan="4" class="right"><b>TOTAL DP/KASBON (PENGURANGAN)</b></td>
                <td class="right"><b><?= rupiah($totalPay) ?></b></td>
              </tr>
              <tr>
                <td colspan="4" class="right"><b>SISA (JUMLAH TOTAL - DP/KASBON)</b></td>
                <td class="right"><b><?= rupiah($sisa) ?></b></td>
              </tr>
            <?php endif; ?>
          </tfoot>
        </table>
      </div>

      <div style="margin-top:12px; line-height:1.6;">
        <?php if ($doc["rekening_bank"] || $doc["rekening_nomor"] || $doc["rekening_nama"]): ?>
          <div><b>REKENING <?= htmlspecialchars($doc["rekening_bank"] ?: "") ?>;</b>
            <?= htmlspecialchars($doc["rekening_nomor"] ?: "") ?>,
            an <?= htmlspecialchars($doc["rekening_nama"] ?: "") ?>
          </div>
        <?php endif; ?>

        <div><b>Terbilang ;</b> <?= htmlspecialchars($terbilangTxt) ?>,</div>

        <div style="margin-top:8px; white-space:pre-line;"><?= htmlspecialchars($doc["penutup"] ?: "") ?></div>
      </div>

      <div class="signature">
        <div class="box">
          <div><b>MENGETAHUI <?= htmlspecialchars($doc["tempat_ttd"] ?: "") ?>; <?= htmlspecialchars(indo_tanggal($doc["tanggal"])) ?></b></div>
          <div class="spacer"></div>
          <div><b>( <?= htmlspecialchars($doc["penanda_tangan"] ?: "") ?> )</b></div>
        </div>
      </div>

    </div>
  </div>
  <script>
function kirimWAPilih(){
  // base URL project (contoh: http://192.168.18.105/opname-invoice)
  const base = location.origin + location.pathname.replace(/\/preview\.php.*/,'');
  
  // kirim link PREVIEW (rapi) — bisa juga ganti ke pdf.php kalau mau PDF
  const linkPreview = base + "/preview.php?id=<?= (int)$doc["id"] ?>";

  const pesan =
    "<?= addslashes($judul) ?> (ID: <?= (int)$doc["id"] ?>)\n" +
    "Lokasi: <?= addslashes($doc["lokasi"] ?? '-') ?>\n" +
    "Total: Rp <?= rupiah($grand) ?>\n" +
    "DP/Kasbon: Rp <?= rupiah($totalPay) ?>\n" +
    "Sisa: Rp <?= rupiah($sisa) ?>\n\n" +
    "Link Preview: " + linkPreview;

  const encoded = encodeURIComponent(pesan);
  window.open("https://wa.me/?text=" + encoded, "_blank");
}
</script>
</body>
</html>