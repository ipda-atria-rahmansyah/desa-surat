<?php

namespace App\Http\Requests\Rekap;

/**
 * Memvalidasi filter yang digunakan untuk mengunduh rekapitulasi dalam CSV.
 *
 * Aturan disamakan dengan filter halaman agar endpoint ekspor tidak menerima
 * angka agregat atau parameter kategori yang tidak dipercaya dari browser.
 */
class ExportRekapRequest extends FilterRekapRequest {}
