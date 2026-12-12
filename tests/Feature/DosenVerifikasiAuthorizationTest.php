<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Dosen;
use App\Models\IRS;
use App\Models\KHS;
use App\Models\Mahasiswa;
use App\Models\PKL;
use App\Models\Semester;
use App\Models\Skripsi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DosenVerifikasiAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private const DOSWAL_NIP = '198001012005011001';
    private const OTHER_DOSEN_NIP = '198502022008012002';
    private const ADVISE_NIM = '24060120120001';
    private const OTHER_STUDENT_NIM = '24060120120002';

    private User $doswalUser;
    private User $otherDosenUser;
    private Semester $semester;

    protected function setUp(): void
    {
        parent::setUp();

        $this->semester = Semester::create([
            'nama_semester' => '2025/2026 Ganjil',
            'kode_semester' => '20251',
            'is_active' => true,
            'tanggal_mulai' => '2025-08-01',
            'tanggal_selesai' => '2025-12-31',
        ]);

        $this->doswalUser = $this->buatDosenUser(self::DOSWAL_NIP, 'dosen1', 'DW01', 'Dr. Budi Santoso');
        $this->otherDosenUser = $this->buatDosenUser(self::OTHER_DOSEN_NIP, 'dosen2', 'DW02', 'Dr. Siti Aminah');

        $this->buatMahasiswa(self::ADVISE_NIM, 'Ahmad Faiz', 'DW01');
        $this->buatMahasiswa(self::OTHER_STUDENT_NIM, 'Dewi Lestari', 'DW02');
    }

    private function buatDosenUser(string $nip, string $username, string $kodeWali, string $nama): User
    {
        $user = User::create([
            'username' => $username,
            'nip_nim' => $nip,
            'password' => bcrypt('password'),
            'role' => UserRole::Dosen,
        ]);

        Dosen::create([
            'nip' => $nip,
            'nama' => $nama,
            'kode_wali' => $kodeWali,
            'email' => $username . '@undip.ac.id',
            'no_hp' => '081234567890',
            'alamat' => 'Semarang',
        ]);

        return $user;
    }

    private function buatMahasiswa(string $nim, string $nama, string $kodeWali): void
    {
        User::create([
            'username' => $nama,
            'nip_nim' => $nim,
            'password' => bcrypt('password'),
            'role' => UserRole::Mahasiswa,
        ]);

        Mahasiswa::create([
            'nim' => $nim,
            'nama' => $nama,
            'dosen_kode_wali' => $kodeWali,
            'angkatan' => 2020,
            'email' => $nim . '@students.undip.ac.id',
            'jalur_masuk' => 'SNMPTN',
        ]);
    }

    private function buatIrs(string $nim): IRS
    {
        return IRS::create([
            'semester_aktif' => 5,
            'status_konfirmasi' => 'Belum Dikonfirmasi',
            'jumlah_sks' => 20,
            'file_sks' => 'file-sks/test-irs.pdf',
            'mahasiswa_nim' => $nim,
            'semester_id' => $this->semester->id,
        ]);
    }

    private function buatKhs(string $nim): KHS
    {
        return KHS::create([
            'semester' => 4,
            'status_konfirmasi' => 'Belum Dikonfirmasi',
            'sks_semester' => 20,
            'sks_kumulatif' => 80,
            'ip_semester' => 3.80,
            'ip_kumulatif' => 3.75,
            'status_mahasiswa' => 'Aktif',
            'file_khs' => 'file-khs/test-khs.pdf',
            'mahasiswa_nim' => $nim,
            'semester_id' => $this->semester->id,
        ]);
    }

    private function buatPkl(string $nim): PKL
    {
        return PKL::create([
            'status_konfirmasi' => 'Belum Dikonfirmasi',
            'status_lulus' => 'Belum Lulus',
            'tanggal_mulai' => '2025-09-01',
            'nama_perusahaan' => 'Tech Corp',
            'rincian_progress' => 'Laporan Akhir',
            'progress_ke' => 1,
            'file_pkl' => 'file-pkl/test-pkl.pdf',
            'mahasiswa_nim' => $nim,
            'semester_id' => $this->semester->id,
        ]);
    }

    private function buatSkripsi(string $nim): Skripsi
    {
        return Skripsi::create([
            'judul' => 'Sistem Informasi Akademik',
            'status_konfirmasi' => 'Belum Dikonfirmasi',
            'status_skripsi' => 'Belum Lulus',
            'tanggal_mulai' => '2025-09-01',
            'rincian_progress' => 'Bab 1',
            'progress_ke' => 1,
            'file_skripsi' => 'file_skripsi/test-skripsi.pdf',
            'mahasiswa_nim' => $nim,
            'semester_id' => $this->semester->id,
        ]);
    }

    public function test_doswal_can_approve_advisee_irs()
    {
        $irs = $this->buatIrs(self::ADVISE_NIM);

        $this->actingAs($this->doswalUser)
            ->post("/dashboard-dosen/irs/{$irs->id}/approve")
            ->assertOk();

        $this->assertSame('Dikonfirmasi', $irs->fresh()->status_konfirmasi->value);
    }

    public function test_non_advising_dosen_cannot_approve_other_advisee_irs()
    {
        $irs = $this->buatIrs(self::ADVISE_NIM);

        $this->actingAs($this->otherDosenUser)
            ->post("/dashboard-dosen/irs/{$irs->id}/approve")
            ->assertNotFound();

        $this->assertSame('Belum Dikonfirmasi', $irs->fresh()->status_konfirmasi->value);
    }

    public function test_non_advising_dosen_cannot_reject_other_advisee_irs()
    {
        $irs = $this->buatIrs(self::ADVISE_NIM);

        $this->actingAs($this->otherDosenUser)
            ->post("/dashboard-dosen/irs/{$irs->id}/reject")
            ->assertNotFound();

        $this->assertSame('Belum Dikonfirmasi', $irs->fresh()->status_konfirmasi->value);
    }

    public function test_doswal_can_approve_advisee_khs()
    {
        $khs = $this->buatKhs(self::ADVISE_NIM);

        $this->actingAs($this->doswalUser)
            ->post("/dashboard-dosen/khs/{$khs->id}/approve")
            ->assertOk();

        $this->assertSame('Dikonfirmasi', $khs->fresh()->status_konfirmasi->value);
    }

    public function test_non_advising_dosen_cannot_approve_other_advisee_khs()
    {
        $khs = $this->buatKhs(self::ADVISE_NIM);

        $this->actingAs($this->otherDosenUser)
            ->post("/dashboard-dosen/khs/{$khs->id}/approve")
            ->assertNotFound();

        $this->assertSame('Belum Dikonfirmasi', $khs->fresh()->status_konfirmasi->value);
    }

    public function test_get_request_to_pkl_approval_route_is_rejected()
    {
        $pkl = $this->buatPkl(self::ADVISE_NIM);

        $this->actingAs($this->doswalUser)
            ->get("/dashboard-dosen/verifikasi-pkl/terima/{$pkl->id}")
            ->assertStatus(405);

        $this->assertSame('Belum Dikonfirmasi', $pkl->fresh()->status_konfirmasi->value);
    }

    public function test_get_request_to_skripsi_approval_route_is_rejected()
    {
        $skripsi = $this->buatSkripsi(self::ADVISE_NIM);

        $this->actingAs($this->doswalUser)
            ->get("/dashboard-dosen/verifikasi-skripsi/terima/{$skripsi->id}")
            ->assertStatus(405);

        $this->assertSame('Belum Dikonfirmasi', $skripsi->fresh()->status_konfirmasi->value);
    }

    public function test_doswal_can_approve_advisee_pkl_and_skripsi()
    {
        $pkl = $this->buatPkl(self::ADVISE_NIM);
        $skripsi = $this->buatSkripsi(self::ADVISE_NIM);

        $this->actingAs($this->doswalUser)
            ->from('/dashboard-dosen/verifikasi-pkl')
            ->post("/dashboard-dosen/verifikasi-pkl/terima/{$pkl->id}")
            ->assertRedirect('/dashboard-dosen/verifikasi-pkl');

        $this->actingAs($this->doswalUser)
            ->from('/dashboard-dosen/verifikasi-skripsi')
            ->post("/dashboard-dosen/verifikasi-skripsi/tolak/{$skripsi->id}")
            ->assertRedirect('/dashboard-dosen/verifikasi-skripsi');

        $this->assertSame('Dikonfirmasi', $pkl->fresh()->status_konfirmasi->value);
        $this->assertSame('Ditolak', $skripsi->fresh()->status_konfirmasi->value);
    }

    public function test_non_advising_dosen_gets_forbidden_on_pkl_and_skripsi_approval()
    {
        $pkl = $this->buatPkl(self::ADVISE_NIM);
        $skripsi = $this->buatSkripsi(self::ADVISE_NIM);

        $this->actingAs($this->otherDosenUser)
            ->post("/dashboard-dosen/verifikasi-pkl/terima/{$pkl->id}")
            ->assertForbidden();

        $this->actingAs($this->otherDosenUser)
            ->post("/dashboard-dosen/verifikasi-skripsi/terima/{$skripsi->id}")
            ->assertForbidden();

        $this->assertSame('Belum Dikonfirmasi', $pkl->fresh()->status_konfirmasi->value);
        $this->assertSame('Belum Dikonfirmasi', $skripsi->fresh()->status_konfirmasi->value);
    }

    public function test_dashboard_validation_endpoint_rejects_non_advisee()
    {
        $pkl = $this->buatPkl(self::ADVISE_NIM);

        $this->actingAs($this->otherDosenUser)
            ->post("/dashboard-dosen/validasi/{$pkl->id}/approve/pkl")
            ->assertForbidden();

        $this->assertSame('Belum Dikonfirmasi', $pkl->fresh()->status_konfirmasi->value);

        $this->actingAs($this->doswalUser)
            ->post("/dashboard-dosen/validasi/{$pkl->id}/approve/pkl")
            ->assertOk();

        $this->assertSame('Dikonfirmasi', $pkl->fresh()->status_konfirmasi->value);
    }

    public function test_verification_page_forms_are_post_with_csrf_token()
    {
        $this->buatPkl(self::ADVISE_NIM);
        $this->buatSkripsi(self::ADVISE_NIM);

        $this->actingAs($this->doswalUser)
            ->get('/dashboard-dosen/verifikasi-pkl')
            ->assertOk()
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false);

        $this->actingAs($this->doswalUser)
            ->get('/dashboard-dosen/verifikasi-skripsi')
            ->assertOk()
            ->assertSee('method="POST"', false)
            ->assertSee('name="_token"', false);
    }

    /**
     * Laravel melewati pemeriksaan CSRF saat test, jadi middleware-nya diaktifkan
     * dengan menyetel environment ke production agar proteksi token benar-benar diuji.
     */
    public function test_pkl_approval_without_valid_csrf_token_is_rejected()
    {
        $this->app['env'] = 'production';

        $pkl = $this->buatPkl(self::ADVISE_NIM);

        $this->actingAs($this->doswalUser)
            ->post("/dashboard-dosen/verifikasi-pkl/terima/{$pkl->id}")
            ->assertStatus(419);

        $this->assertSame('Belum Dikonfirmasi', $pkl->fresh()->status_konfirmasi->value);
    }

    public function test_dosen_role_without_dosen_profile_cannot_verify()
    {
        $userTanpaProfil = User::create([
            'username' => 'dosen3',
            'nip_nim' => '199001012020011003',
            'password' => bcrypt('password'),
            'role' => UserRole::Dosen,
        ]);

        $irs = $this->buatIrs(self::ADVISE_NIM);

        $this->actingAs($userTanpaProfil)
            ->post("/dashboard-dosen/irs/{$irs->id}/approve")
            ->assertForbidden();

        $this->assertSame('Belum Dikonfirmasi', $irs->fresh()->status_konfirmasi->value);
    }
}
