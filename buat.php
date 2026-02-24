<?php
require __DIR__ . "/lib/helper.php";
$today = date("Y-m-d");

// Default teks mengikuti pola PDF contoh
$defaultPengantar = "Sehubungan dengan adanya permohonan pengadaan/pekerjaan,\nDi lokasi ;";
$defaultPenutup   = "Dengan ini kami mengajukan rincian anggaran biaya tersebut di atas.\nMohon kerjasamanya, terima kasih.";
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <link rel="stylesheet" href="assets/style.css">
  <link rel="icon" type="image/png" href="assets/kop-logo.png">
  <title>Buat Dokumen</title>
</head>
<body>
  <div class="container">

    <!-- HEADER ACTION (mobile friendly) -->
    <div class="no-print action-top" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
      <h2 style="margin:0;">Buat RAB Opname / Invoice</h2>
      <a class="btn secondary" href="index.php">← Kembali</a>
    </div>

    <form action="simpan.php" method="POST" id="formDok">
      <hr/>

      <div class="row">
        <div class="col">
          <label>Jenis Dokumen</label>
          <select name="jenis" required>
            <option value="RAB_OPNAME">RAB Opname</option>
            <option value="INVOICE">Invoice</option>
          </select>
        </div>
        <div class="col">
          <label>Tanggal</label>
          <input type="date" name="tanggal" value="<?= htmlspecialchars($today) ?>" required>
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>Kepada Yth</label>
          <input type="text" name="kepada" placeholder="Bapak/Ibu" value="Bapak/Ibu">
        </div>
        <div class="col">
          <label>Lokasi</label>
          <input type="text" name="lokasi" placeholder="SANUR ELEKTRONIK / SE">
        </div>
      </div>

      <label>Pengantar (isi surat)</label>
      <textarea name="pengantar" rows="3"><?= htmlspecialchars($defaultPengantar) ?></textarea>

      <label>Penutup</label>
      <textarea name="penutup" rows="3"><?= htmlspecialchars($defaultPenutup) ?></textarea>

      <hr/>

      <h3 style="margin:0 0 10px;">Item Pekerjaan / Barang</h3>

      <div class="no-print" style="margin-bottom:10px;">
        <button type="button" class="btn" onclick="addRow()">+ Tambah Baris</button>
      </div>

      <div class="table-wrap">
        <table id="tblItems">
          <thead>
            <tr>
              <th style="width:60px;">No</th>
              <th>Catatan / Uraian</th>
              <th style="width:120px;">Volume</th>
              <th style="width:110px;">Satuan</th>
              <th style="width:160px;">Harga Satuan</th>
              <th style="width:170px;">Jumlah</th>
              <th class="no-print" style="width:90px;">Aksi</th>
            </tr>
          </thead>
          <tbody></tbody>
          <tfoot>
            <tr>
              <td colspan="5" class="right"><b>JUMLAH TOTAL</b></td>
              <td><b>Rp <span id="grandTotal">0</span></b></td>
              <td class="no-print"></td>
            </tr>
          </tfoot>
        </table>
      </div>

      <hr/>

      <h3 style="margin:0 0 10px;">DP / Kasbon / Pembayaran Lainnya</h3>

      <div class="no-print" style="margin-bottom:10px;">
        <button type="button" class="btn" onclick="addPayRow()">+ Tambah Baris DP/Kasbon</button>
      </div>

      <div class="table-wrap">
        <table id="tblPay">
          <thead>
            <tr>
              <th style="width:140px;">Tanggal</th>
              <th style="width:120px;">Jenis</th>
              <th>Keterangan</th>
              <th style="width:180px;">Nominal</th>
              <th class="no-print" style="width:90px;">Aksi</th>
            </tr>
          </thead>
          <tbody></tbody>
          <tfoot>
            <tr>
              <td colspan="3" class="right"><b>TOTAL DP/KASBON (PENGURANGAN)</b></td>
              <td><b>Rp <span id="totalPay">0</span></b></td>
              <td class="no-print"></td>
            </tr>
            <tr>
              <td colspan="3" class="right"><b>SISA (JUMLAH TOTAL - DP/KASBON)</b></td>
              <td><b>Rp <span id="sisaTotal">0</span></b></td>
              <td class="no-print"></td>
            </tr>
          </tfoot>
        </table>
      </div>

      <hr/>

      <div class="row">
        <div class="col">
          <label>Rekening Bank</label>
          <input type="text" name="rekening_bank" placeholder="BRI">
        </div>
        <div class="col">
          <label>No Rekening</label>
          <input type="text" name="rekening_nomor" placeholder="800801000051500">
        </div>
        <div class="col">
          <label>Atas Nama</label>
          <input type="text" name="rekening_nama" placeholder="mahat">
        </div>
      </div>

      <div class="row">
        <div class="col">
          <label>Nama Usaha (opsional)</label>
          <input type="text" name="nama_usaha" placeholder="KRISNA JAYA TEKHNIK">
        </div>
        <div class="col">
          <label>Tempat TTD (mis. SANUR)</label>
          <input type="text" name="tempat_ttd" placeholder="SANUR">
        </div>
        <div class="col">
          <label>Penanda Tangan</label>
          <input type="text" name="penanda_tangan" placeholder="MAHAT">
        </div>
      </div>

      <div class="no-print" style="margin-top:14px;">
        <button class="btn" type="submit" style="width:100%; padding:14px; font-size:16px;">Simpan & Preview</button>
      </div>
    </form>
  </div>

<script>
let rowCount = 0;
let grandTotalNumber = 0;

function rupiah(n){
  n = Number(n || 0);
  return n.toLocaleString('id-ID');
}

function recalcItems(){
  let total = 0;

  document.querySelectorAll("#tblItems tbody tr").forEach(tr=>{
    const vol = Number(tr.querySelector('[name="volume[]"]').value || 0);
    const harga = Number(tr.querySelector('[name="harga_satuan[]"]').value || 0);
    const jumlah = vol * harga;

    const cell = tr.querySelector(".jumlahCell");
    if (cell) cell.innerText = "Rp " + rupiah(jumlah);

    total += jumlah;
  });

  grandTotalNumber = total;

  const gt = document.getElementById("grandTotal");
  if (gt) gt.innerText = rupiah(total);

  recalcPay();
}

function addRow(prefill = {}){
  const tbody = document.querySelector("#tblItems tbody");
  if (!tbody) { alert("Tabel item tidak ditemukan. Pastikan id='tblItems' dan ada <tbody>."); return; }

  rowCount++;
  const tr = document.createElement("tr");
  tr.innerHTML = `
    <td class="center">
      ${rowCount}
      <input type="hidden" name="no_urut[]" value="${rowCount}">
    </td>
    <td><input type="text" name="uraian[]" required placeholder="Catatan / Uraian" value="${prefill.uraian||''}"></td>
    <td><input type="number" step="0.01" name="volume[]" required value="${prefill.volume||''}" oninput="recalcItems()"></td>
    <td><input type="text" name="satuan[]" placeholder="pcs" value="${prefill.satuan||''}"></td>
    <td><input type="number" step="0.01" name="harga_satuan[]" required value="${prefill.harga_satuan||''}" oninput="recalcItems()"></td>
    <td class="jumlahCell">Rp 0</td>
    <td class="no-print center">
      <button type="button" class="btn danger" onclick="removeRow(this)">Hapus</button>
    </td>
  `;
  tbody.appendChild(tr);
  recalcItems();
}

function removeRow(btn){
  btn.closest("tr").remove();

  rowCount = 0;
  document.querySelectorAll("#tblItems tbody tr").forEach(tr=>{
    rowCount++;
    const tdNo = tr.querySelector("td");
    tdNo.innerHTML = `
      ${rowCount}
      <input type="hidden" name="no_urut[]" value="${rowCount}">
    `;
  });

  recalcItems();
}

/* ====== DP / KASBON ====== */
function recalcPay(){
  let pay = 0;
  document.querySelectorAll("#tblPay tbody tr").forEach(tr=>{
    const nominal = Number(tr.querySelector('[name="pay_nominal[]"]').value || 0);
    pay += nominal;
  });

  const tp = document.getElementById("totalPay");
  if (tp) tp.innerText = rupiah(pay);

  const sisa = grandTotalNumber - pay;
  const st = document.getElementById("sisaTotal");
  if (st) st.innerText = rupiah(sisa);
}

function addPayRow(prefill = {}){
  const tbody = document.querySelector("#tblPay tbody");
  if (!tbody) { alert("Tabel DP/Kasbon tidak ditemukan. Pastikan id='tblPay' dan ada <tbody>."); return; }

  const tr = document.createElement("tr");
  tr.innerHTML = `
    <td><input type="date" name="pay_tanggal[]" value="${prefill.tanggal||''}"></td>
    <td>
      <select name="pay_jenis[]">
        <option value="DP" ${prefill.jenis==='DP'?'selected':''}>DP</option>
        <option value="KASBON" ${prefill.jenis==='KASBON'?'selected':''}>KASBON</option>
        <option value="LAINNYA" ${prefill.jenis==='LAINNYA'?'selected':''}>LAINNYA</option>
      </select>
    </td>
    <td><input type="text" name="pay_keterangan[]" placeholder="DP ke 1 / kasbon ..." value="${prefill.ket||''}"></td>
    <td><input type="number" step="0.01" name="pay_nominal[]" value="${prefill.nominal||''}" oninput="recalcPay()"></td>
    <td class="no-print center">
      <button type="button" class="btn danger" onclick="removePayRow(this)">Hapus</button>
    </td>
  `;
  tbody.appendChild(tr);
  recalcPay();
}

function removePayRow(btn){
  btn.closest("tr").remove();
  recalcPay();
}

/* init */
document.addEventListener("DOMContentLoaded", () => {
  addRow({ uraian: "Pengadaan ...", volume: 1, satuan: "pcs", harga_satuan: 0 });
  addPayRow();
});
</script>
</body>
</html>