<?php
// lib/helper.php

function rupiah($n): string {
  return number_format((float)$n, 0, ",", ".");
}

function indo_tanggal(string $dateYmd): string {
  // input: YYYY-MM-DD
  $bulan = [
    1=>"JANUARI","FEBRUARI","MARET","APRIL","MEI","JUNI",
    "JULI","AGUSTUS","SEPTEMBER","OKTOBER","NOVEMBER","DESEMBER"
  ];
  [$y,$m,$d] = explode("-", $dateYmd);
  $m = (int)$m;
  return (int)$d . " " . ($bulan[$m] ?? "") . " " . $y;
}

// Terbilang Indonesia sederhana
function terbilang(int $nilai): string {
  $nilai = abs($nilai);
  $huruf = ["", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan", "sepuluh", "sebelas"];

  if ($nilai < 12) return $huruf[$nilai];
  if ($nilai < 20) return terbilang($nilai - 10) . " belas";
  if ($nilai < 100) return terbilang(intdiv($nilai, 10)) . " puluh" . (($nilai % 10) ? " " . terbilang($nilai % 10) : "");
  if ($nilai < 200) return "seratus" . (($nilai - 100) ? " " . terbilang($nilai - 100) : "");
  if ($nilai < 1000) return terbilang(intdiv($nilai, 100)) . " ratus" . (($nilai % 100) ? " " . terbilang($nilai % 100) : "");
  if ($nilai < 2000) return "seribu" . (($nilai - 1000) ? " " . terbilang($nilai - 1000) : "");
  if ($nilai < 1000000) return terbilang(intdiv($nilai, 1000)) . " ribu" . (($nilai % 1000) ? " " . terbilang($nilai % 1000) : "");
  if ($nilai < 1000000000) return terbilang(intdiv($nilai, 1000000)) . " juta" . (($nilai % 1000000) ? " " . terbilang($nilai % 1000000) : "");
  return "angka terlalu besar";
}