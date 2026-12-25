<?php

namespace App\Http\Controllers\School;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ModuleLandingController extends Controller
{
    private const MODULES = [
        'ppdb' => [
            'title' => 'PPDB / Penerimaan Siswa Baru Mandiri',
            'phase' => 'Tahap 2',
            'feature_key' => 'ppdb_basic',
            'description' => 'Modul pendaftaran calon siswa baru online dan konversi pendaftar diterima menjadi siswa aktif.',
        ],
        'letters' => [
            'title' => 'Surat-Menyurat Sekolah',
            'phase' => 'Tahap 2',
            'feature_key' => 'letters_standard',
            'description' => 'Cetak surat dinas standar otomatis dengan kop sekolah serta arsip surat sesuai paket.',
        ],
        'attendance' => [
            'title' => 'Absensi Harian & Rekap Kehadiran',
            'phase' => 'Tahap 3',
            'feature_key' => 'attendance_basic',
            'description' => 'Pencatatan kehadiran harian siswa/guru dan rekapitulasi kehadiran sesuai paket aktif.',
        ],
        'finance' => [
            'title' => 'Keuangan & Tagihan SPP',
            'phase' => 'Tahap 3',
            'feature_key' => 'finance_spp',
            'description' => 'Pengelolaan tagihan rutin SPP/iuran siswa, pencatatan pembayaran, cetak kwitansi, dan laporan tunggakan.',
        ],
        'inventory' => [
            'title' => 'Inventaris & Aset Sekolah',
            'phase' => 'Tahap 3',
            'feature_key' => 'inventory_assets',
            'description' => 'Pendataan barang inventaris sekolah, kode aset, lokasi ruangan, kondisi, dan penanggung jawab.',
        ],
        'units' => [
            'title' => 'Manajemen Multi-Unit / Jenjang Yayasan',
            'phase' => 'Tahap 4',
            'feature_key' => 'multi_unit',
            'description' => 'Pengelolaan multi-unit atau jenjang pendidikan (mis. TK & SD) dalam satu naungan yayasan.',
        ],
    ];

    public function show(Request $request, string $module): View
    {
        abort_unless(isset(self::MODULES[$module]), 404);

        $school = $request->user()->school->load('plan');
        $meta = self::MODULES[$module];

        return view('school.module-placeholder', compact('school', 'module', 'meta'));
    }
}
