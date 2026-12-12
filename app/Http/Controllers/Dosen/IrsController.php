<?php

namespace App\Http\Controllers\Dosen;

use App\Models\IRS;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class IrsController extends Controller
{
    public function index()
    {
        $dosen = Dosen::where('nip', auth()->user()->nip_nim)->first();

        $mahasiswas = Mahasiswa::milikDosen($dosen)->get();

        // Mendapatkan daftar nim mahasiswa perwalian dosen
        $mahasiswa_perwalian = $dosen->getMahasiswaBimbinganAttribute();

        // Mengambil data IRS mahasiswa perwalian yang belum dikonfirmasi
        $irss = IRS::whereIn('mahasiswa_nim', $mahasiswa_perwalian)
            ->where('status_konfirmasi', 'Belum Dikonfirmasi')
            ->get();

        return view('dashboard-dosen.verifikasi-irs-mahasiswa', [
            'title' => 'Verifikasi IRS',
            'mahasiswas' => $mahasiswas,
            'dosen' => $dosen,
            'irss' => $irss,
        ]);
    }

    public function getIrsVerificationTable()
    {
        $dosen = auth()->user()->dosen;
        $irss = IRS::belumDikonfirmasi()->milikDosen($dosen->kode_wali)
            ->with(['mahasiswa', 'semester'])
            ->get();

        return view('dashboard-dosen.partials.verifikasi-irs-table', compact('irss'));
    }

    public function verifikasiIrs($id, $action)
    {
        $dosen = auth()->user()->dosen;

        if (!$dosen) {
            return response()->json(['message' => 'Akun dosen tidak ditemukan.'], 403);
        }

        if (!in_array($action, ['approve', 'reject'])) {
            return response()->json(['message' => 'Aksi tidak valid.'], 400);
        }

        // IRS hanya boleh diverifikasi bila mahasiswanya perwalian dosen ini
        $irs = IRS::milikDosen($dosen->kode_wali)->find($id);

        if (!$irs) {
            return response()->json(['message' => 'Data IRS tidak ditemukan.'], 404);
        }

        $irs->status_konfirmasi = $action === 'approve' ? 'Dikonfirmasi' : 'Ditolak';
        $irs->save();

        return response()->json([
            'message' => 'Verifikasi IRS berhasil.',
            'data' => $irs
        ], 200);
    }
}
