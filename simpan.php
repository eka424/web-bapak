<?php
require __DIR__ . "/config/db.php";

function pick($k, $default=null) { return $_POST[$k] ?? $default; }

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
  header("Location: index.php");
  exit;
}

$jenis = pick("jenis");
$tanggal = pick("tanggal");

$kepada = trim((string)pick("kepada",""));
$lokasi = trim((string)pick("lokasi",""));
$pengantar = trim((string)pick("pengantar",""));
$penutup = trim((string)pick("penutup",""));

$tempat_ttd = trim((string)pick("tempat_ttd",""));
$rekening_bank = trim((string)pick("rekening_bank",""));
$rekening_nomor = trim((string)pick("rekening_nomor",""));
$rekening_nama = trim((string)pick("rekening_nama",""));

$nama_usaha = trim((string)pick("nama_usaha",""));
$penanda_tangan = trim((string)pick("penanda_tangan",""));

$no_urut = $_POST["no_urut"] ?? [];
$uraian = $_POST["uraian"] ?? [];
$volume = $_POST["volume"] ?? [];
$satuan = $_POST["satuan"] ?? [];
$harga_satuan = $_POST["harga_satuan"] ?? [];

if (!$jenis || !$tanggal) die("Jenis & tanggal wajib.");
if (!is_array($uraian) || count($uraian) < 1) die("Minimal 1 item.");

$items = [];
for ($i=0; $i<count($uraian); $i++){
  $u = trim((string)$uraian[$i]);
  if ($u === "") continue;
  $v = (float)($volume[$i] ?? 0);
  $h = (float)($harga_satuan[$i] ?? 0);
  $s = trim((string)($satuan[$i] ?? ""));
  $n = (int)($no_urut[$i] ?? ($i+1));
  if ($v <= 0) continue;

  $items[] = [
    "no_urut" => $n,
    "uraian" => $u,
    "volume" => $v,
    "satuan" => $s,
    "harga_satuan" => $h,
  ];
}

if (count($items) < 1) die("Item tidak valid. Pastikan ada uraian & volume > 0.");

try {
  $pdo->beginTransaction();

  $stmt = $pdo->prepare("
    INSERT INTO dokumen
    (jenis,kepada,lokasi,pengantar,penutup,tempat_ttd,tanggal,rekening_bank,rekening_nomor,rekening_nama,nama_usaha,penanda_tangan)
    VALUES
    (?,?,?,?,?,?,?,?,?,?,?,?)
  ");
  $stmt->execute([
    $jenis, $kepada, $lokasi, $pengantar, $penutup, $tempat_ttd, $tanggal,
    $rekening_bank, $rekening_nomor, $rekening_nama,
    $nama_usaha, $penanda_tangan
  ]);

  $dokId = (int)$pdo->lastInsertId();

  $stmtItem = $pdo->prepare("
    INSERT INTO dokumen_item (dokumen_id,no_urut,uraian,volume,satuan,harga_satuan)
    VALUES (?,?,?,?,?,?)
  ");
  foreach($items as $it){
    $stmtItem->execute([$dokId, $it["no_urut"], $it["uraian"], $it["volume"], $it["satuan"], $it["harga_satuan"]]);
  }
// --- simpan transaksi DP/Kasbon ---
$pay_tanggal = $_POST["pay_tanggal"] ?? [];
$pay_jenis = $_POST["pay_jenis"] ?? [];
$pay_keterangan = $_POST["pay_keterangan"] ?? [];
$pay_nominal = $_POST["pay_nominal"] ?? [];

if (is_array($pay_nominal) && count($pay_nominal) > 0) {
  $stmtPay = $pdo->prepare("
    INSERT INTO dokumen_transaksi (dokumen_id, tanggal, jenis, keterangan, nominal)
    VALUES (?,?,?,?,?)
  ");

  for ($i=0; $i<count($pay_nominal); $i++){
    $nom = (float)($pay_nominal[$i] ?? 0);
    $tgl = trim((string)($pay_tanggal[$i] ?? ""));
    $jns = trim((string)($pay_jenis[$i] ?? ""));
    $ket = trim((string)($pay_keterangan[$i] ?? ""));

    // skip baris kosong
    if ($nom <= 0 && $tgl === "" && $ket === "") continue;

    $stmtPay->execute([
      $dokId,
      ($tgl !== "" ? $tgl : null),
      ($jns !== "" ? $jns : null),
      ($ket !== "" ? $ket : null),
      $nom
    ]);
  }
}
  $pdo->commit();
  header("Location: preview.php?id=" . $dokId);
  exit;

} catch(Exception $e){
  $pdo->rollBack();
  die("Gagal simpan: " . $e->getMessage());
}