<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Provinsi;
use App\Models\Kabupaten;
use App\Models\Semester;
use App\Models\Dosen;
use App\Models\Mahasiswa;
use App\Models\IRS;
use App\Models\KHS;
use App\Models\PKL;
use App\Models\Skripsi;
use App\Models\MataKuliah;
use App\Models\IrsDetail;
use App\Enums\UserRole;
use App\Enums\SemesterStatusAktif;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseSeeder extends Seeder
{
    /**
     * Tables owned by this seeder, ordered so children are cleared before the
     * parents they reference. Keeping this list explicit means the seeder can be
     * re-run without tripping over duplicate keys.
     *
     * @var array<int, string>
     */
    private array $seededTables = [
        'irs_details',
        'k_h_s',
        'p_k_l_s',
        'skripsis',
        'i_r_s',
        'users',
        'mahasiswas',
        'mata_kuliahs',
        'dosens',
        'semesters',
        'kabupatens',
        'provinsis',
    ];

    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        $this->guardAgainstProductionRun();

        $this->resetSeededTables();

        // Every demo account shares the same password, so the hash is computed once.
        // bcrypt is deliberately slow and hashing it per account costs seconds.
        $demoPasswordHash = bcrypt('password');

        // 1. Seed Real Provinces and Kabupatens
        // Province codes follow BPS; kabupaten codes keep their BPS prefix so the
        // parent province always matches the first two digits of the child code.
        $regions = [
            'Jawa Tengah' => [
                'kode_provinsi' => 33,
                'kabupatens' => [
                    'Kota Semarang' => 3374,
                    'Kota Surakarta' => 3372,
                    'Kota Magelang' => 3371,
                    'Kota Salatiga' => 3373,
                    'Kabupaten Kudus' => 3319,
                    'Kabupaten Banyumas' => 3302,
                    'Kota Pekalongan' => 3375,
                ],
            ],
            'Jawa Barat' => [
                'kode_provinsi' => 32,
                'kabupatens' => [
                    'Kota Bandung' => 3273,
                    'Kota Bogor' => 3271,
                    'Kota Depok' => 3276,
                ],
            ],
            'Jawa Timur' => [
                'kode_provinsi' => 35,
                'kabupatens' => [
                    'Kota Surabaya' => 3578,
                    'Kota Malang' => 3573,
                ],
            ],
            'DKI Jakarta' => [
                'kode_provinsi' => 31,
                'kabupatens' => [
                    'Jakarta Selatan' => 3174,
                    'Jakarta Timur' => 3175,
                    'Jakarta Pusat' => 3171,
                ],
            ],
            'DI Yogyakarta' => [
                'kode_provinsi' => 34,
                'kabupatens' => [
                    'Kabupaten Sleman' => 3404,
                    'Kota Yogyakarta' => 3471,
                ],
            ],
        ];

        $kabupatenList = [];

        foreach ($regions as $provName => $region) {
            $provinsi = Provinsi::create([
                'kode_provinsi' => $region['kode_provinsi'],
                'nama' => $provName,
            ]);

            foreach ($region['kabupatens'] as $kabName => $kabCode) {
                $kabupatenList[] = Kabupaten::create([
                    'kode_kabupaten' => $kabCode,
                    'nama' => $kabName,
                    'provinsi_kode_provinsi' => $provinsi->kode_provinsi,
                ]);
            }
        }

        // 2. Seed Chronological Semesters (Active: 20241)
        // `id` is guarded on the Semester model, so ids are auto-assigned. The list
        // below is chronological and is later indexed by position, never by a
        // hardcoded id, so a database that already holds semesters cannot skew the
        // academic records that reference them.
        $semesterData = [
            ['nama_semester' => '2021/2022 Ganjil', 'kode_semester' => '20211', 'is_active' => SemesterStatusAktif::TIDAK_AKTIF, 'tanggal_mulai' => '2021-09-01', 'tanggal_selesai' => '2022-01-31'],
            ['nama_semester' => '2021/2022 Genap', 'kode_semester' => '20212', 'is_active' => SemesterStatusAktif::TIDAK_AKTIF, 'tanggal_mulai' => '2022-02-01', 'tanggal_selesai' => '2022-06-30'],
            ['nama_semester' => '2022/2023 Ganjil', 'kode_semester' => '20221', 'is_active' => SemesterStatusAktif::TIDAK_AKTIF, 'tanggal_mulai' => '2022-09-01', 'tanggal_selesai' => '2023-01-31'],
            ['nama_semester' => '2022/2023 Genap', 'kode_semester' => '20222', 'is_active' => SemesterStatusAktif::TIDAK_AKTIF, 'tanggal_mulai' => '2023-02-01', 'tanggal_selesai' => '2023-06-30'],
            ['nama_semester' => '2023/2024 Ganjil', 'kode_semester' => '20231', 'is_active' => SemesterStatusAktif::TIDAK_AKTIF, 'tanggal_mulai' => '2023-09-01', 'tanggal_selesai' => '2024-01-31'],
            ['nama_semester' => '2023/2024 Genap', 'kode_semester' => '20232', 'is_active' => SemesterStatusAktif::TIDAK_AKTIF, 'tanggal_mulai' => '2024-02-01', 'tanggal_selesai' => '2024-06-30'],
            ['nama_semester' => '2024/2025 Ganjil', 'kode_semester' => '20241', 'is_active' => SemesterStatusAktif::AKTIF, 'tanggal_mulai' => '2024-09-01', 'tanggal_selesai' => '2025-01-31'],
            ['nama_semester' => '2024/2025 Genap', 'kode_semester' => '20242', 'is_active' => SemesterStatusAktif::TIDAK_AKTIF, 'tanggal_mulai' => '2025-02-01', 'tanggal_selesai' => '2025-06-30'],
        ];

        $semesterIds = [];
        foreach ($semesterData as $sem) {
            $semesterIds[] = Semester::create($sem)->id;
        }

        // Resolve the database id of the nth semester (1-based) in the list above.
        $semesterIdAt = function (int $position) use ($semesterIds): int {
            if (!isset($semesterIds[$position - 1])) {
                throw new \RuntimeException("Semester position {$position} is out of range.");
            }

            return $semesterIds[$position - 1];
        };

        // 3. Seed Real Dosen Wali
        $dosenData = [
            ['nip' => 197108251997021001, 'kode_wali' => 'W001', 'nama' => 'Dr. Aris Sugiharto, S.Si., M.Kom.', 'email' => 'aris.sugiharto@live.undip.ac.id', 'no_hp' => '081234567890', 'alamat' => 'Perum Tembalang Pesona Asri Blok A-1, Semarang'],
            ['nip' => 198205162006042002, 'kode_wali' => 'W002', 'nama' => 'Dr. Retno Kusumaningrum, S.Si., M.Kom.', 'email' => 'retno.kusumaningrum@live.undip.ac.id', 'no_hp' => '081234567891', 'alamat' => 'Jl. Banjarsari No. 12, Tembalang, Semarang'],
            ['nip' => 197411202000122001, 'kode_wali' => 'W003', 'nama' => 'Beta Noranita, S.Kom., M.Kom.', 'email' => 'beta.noranita@live.undip.ac.id', 'no_hp' => '081234567892', 'alamat' => 'Jl. Bulusan No. 45, Tembalang, Semarang'],
            ['nip' => 198001012005011002, 'kode_wali' => 'W004', 'nama' => 'Dr. Eng. Adi Wibowo, S.Si., M.Kom.', 'email' => 'adi.wibowo@live.undip.ac.id', 'no_hp' => '081234567893', 'alamat' => 'Taman Setiabudi Blok C-5, Banyumanik, Semarang'],
            ['nip' => 197003051995121001, 'kode_wali' => 'W005', 'nama' => 'Eko Adi Sarwoko, S.Si., M.Kom.', 'email' => 'eko.adi@live.undip.ac.id', 'no_hp' => '081234567894', 'alamat' => 'Jl. Sirojudin No. 8, Tembalang, Semarang'],
            ['nip' => 198509012010122003, 'kode_wali' => 'W006', 'nama' => 'Helnia Primasari, S.Si., M.Kom.', 'email' => 'helnia.primasari@live.undip.ac.id', 'no_hp' => '081234567895', 'alamat' => 'Jl. Baskoro No. 10, Tembalang, Semarang'],
            ['nip' => 199008122018031001, 'kode_wali' => 'W007', 'nama' => 'Sandy Kurniawan, S.Kom., M.Kom.', 'email' => 'sandy.kurniawan@live.undip.ac.id', 'no_hp' => '081234567896', 'alamat' => 'Jl. Gondang Barat No. 22, Tembalang, Semarang'],
            ['nip' => 198804022015041002, 'kode_wali' => 'W008', 'nama' => 'Rahmat Gunawan, S.Kom., M.Cs.', 'email' => 'rahmat.gunawan@live.undip.ac.id', 'no_hp' => '081234567897', 'alamat' => 'Jl. Kramas No. 3, Tembalang, Semarang'],
        ];

        $dosens = [];
        foreach ($dosenData as $dosen) {
            $dosens[] = Dosen::create($dosen);
            
            // Create user account for Dosen
            // W001 has username "dosen" for Quick Login button mapping
            User::create([
                'nip_nim' => $dosen['nip'],
                'username' => $dosen['kode_wali'] === 'W001' ? 'dosen' : (string)$dosen['nip'],
                'password' => $demoPasswordHash,
                'role' => UserRole::Dosen->value,
            ]);
        }

        // 4. Seed Real Informatics Mata Kuliah
        $mataKuliahData = [
            // Semester 1
            ['semester' => '1', 'kode' => 'IF21101', 'nama' => 'Dasar Pemrograman', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '1', 'kode' => 'IF21102', 'nama' => 'Pengantar Teknologi Informasi', 'sks' => 2, 'sifat' => 'Wajib'],
            ['semester' => '1', 'kode' => 'IF21103', 'nama' => 'Matematika I', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '1', 'kode' => 'IF21104', 'nama' => 'Fisika Dasar', 'sks' => 2, 'sifat' => 'Wajib'],
            ['semester' => '1', 'kode' => 'IF21105', 'nama' => 'Pancasila dan Kewarganegaraan', 'sks' => 3, 'sifat' => 'Wajib'],
            // Semester 2
            ['semester' => '2', 'kode' => 'IF21201', 'nama' => 'Algoritma & Pemrograman', 'sks' => 4, 'sifat' => 'Wajib'],
            ['semester' => '2', 'kode' => 'IF21202', 'nama' => 'Struktur Data', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '2', 'kode' => 'IF21203', 'nama' => 'Matematika II', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '2', 'kode' => 'IF21204', 'nama' => 'Aljabar Linear', 'sks' => 2, 'sifat' => 'Wajib'],
            // Semester 3
            ['semester' => '3', 'kode' => 'IF21301', 'nama' => 'Pemrograman Berorientasi Objek', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '3', 'kode' => 'IF21302', 'nama' => 'Sistem Operasi', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '3', 'kode' => 'IF21303', 'nama' => 'Basis Data', 'sks' => 4, 'sifat' => 'Wajib'],
            ['semester' => '3', 'kode' => 'IF21304', 'nama' => 'Organisasi & Arsitektur Komputer', 'sks' => 3, 'sifat' => 'Wajib'],
            // Semester 4
            ['semester' => '4', 'kode' => 'IF21401', 'nama' => 'Jaringan Komputer', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '4', 'kode' => 'IF21402', 'nama' => 'Rekayasa Perangkat Lunak', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '4', 'kode' => 'IF21403', 'nama' => 'Grafika Komputer', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '4', 'kode' => 'IF21404', 'nama' => 'Analisis dan Desain Algoritma', 'sks' => 3, 'sifat' => 'Wajib'],
            // Semester 5
            ['semester' => '5', 'kode' => 'IF21501', 'nama' => 'Proyek Perangkat Lunak', 'sks' => 4, 'sifat' => 'Wajib'],
            ['semester' => '5', 'kode' => 'IF21502', 'nama' => 'Keamanan Informasi', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '5', 'kode' => 'IF21503', 'nama' => 'Kecerdasan Buatan', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '5', 'kode' => 'IF21504', 'nama' => 'Kriptografi', 'sks' => 3, 'sifat' => 'Pilihan'],
            // Semester 6
            ['semester' => '6', 'kode' => 'IF21601', 'nama' => 'Metode Penelitian', 'sks' => 2, 'sifat' => 'Wajib'],
            ['semester' => '6', 'kode' => 'IF21602', 'nama' => 'Praktik Kerja Lapangan', 'sks' => 3, 'sifat' => 'Wajib'],
            ['semester' => '6', 'kode' => 'IF21603', 'nama' => 'Pembelajaran Mesin', 'sks' => 3, 'sifat' => 'Pilihan'],
            ['semester' => '6', 'kode' => 'IF21604', 'nama' => 'Sistem Terdistribusi', 'sks' => 3, 'sifat' => 'Wajib'],
            // Semester 7
            ['semester' => '7', 'kode' => 'IF21701', 'nama' => 'Kewirausahaan', 'sks' => 2, 'sifat' => 'Wajib'],
            ['semester' => '7', 'kode' => 'IF21702', 'nama' => 'Skripsi', 'sks' => 6, 'sifat' => 'Wajib'],
            ['semester' => '7', 'kode' => 'IF21703', 'nama' => 'Visi Komputer', 'sks' => 3, 'sifat' => 'Pilihan'],
            // Semester 8
            ['semester' => '8', 'kode' => 'IF21801', 'nama' => 'Etika Profesi', 'sks' => 2, 'sifat' => 'Wajib'],
        ];

        $mataKuliahs = [];
        foreach ($mataKuliahData as $mk) {
            $mataKuliahs[] = MataKuliah::create($mk);
        }

        // 5. Seed Core Standard Accounts (Admin and Department)
        User::create([
            'nip_nim' => 30,
            'username' => 'admin',
            'role' => UserRole::Admin->value,
            'password' => $demoPasswordHash,
        ]);

        User::create([
            'nip_nim' => 65,
            'username' => 'departemen',
            'role' => UserRole::Departemen->value,
            'password' => $demoPasswordHash,
        ]);

        // 6. Seed Mahasiswas and logical academic records
        // Cohorts: 2021, 2022, 2023, 2024
        // Active Semester: position 7 (code 20241)
        // `start_position` is the 1-based position in $semesterData where the cohort
        // began studying, so academic records always point at the right semester row.
        $cohortInfo = [
            2021 => ['current_semester' => 7, 'start_position' => 1],
            2022 => ['current_semester' => 5, 'start_position' => 3],
            2023 => ['current_semester' => 3, 'start_position' => 5],
            2024 => ['current_semester' => 1, 'start_position' => 7],
        ];

        $faker = \Faker\Factory::create('id_ID');
        $usedEmails = [];

        $isFirstMhs = true;

        foreach ($cohortInfo as $angkatan => $info) {
            $currentSemester = $info['current_semester'];
            $startPosition = $info['start_position'];

            // Seed 12 students per Cohort
            for ($i = 1; $i <= 12; $i++) {
                // UNDIP NIM format: <kode prodi><2-digit angkatan><urutan 6 digit>,
                // e.g. 24060121140001 for the 2021 cohort.
                $nim = '240601' . substr((string) $angkatan, -2) . str_pad((string) (140000 + $i), 6, '0', STR_PAD_LEFT);

                $kab = $faker->randomElement($kabupatenList);
                $dosen = $faker->randomElement($dosens);

                $email = strtolower(str_replace(' ', '', $faker->firstName . $faker->lastName)) . '@students.undip.ac.id';
                if (isset($usedEmails[$email])) {
                    $email = str_replace('@students.undip.ac.id', '.' . $nim . '@students.undip.ac.id', $email);
                }
                $usedEmails[$email] = true;

                $mhs = Mahasiswa::create([
                    'nim' => $nim,
                    'nama' => $faker->name,
                    'foto_mahasiswa' => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=200&h=200&q=80',
                    'angkatan' => $angkatan,
                    'email' => $email,
                    'alamat' => $faker->streetAddress,
                    'no_hp' => '08' . $faker->numerify('##########'),
                    'jalur_masuk' => $faker->randomElement(['SNMPTN', 'SBMPTN', 'Mandiri']),
                    'provinsi_kode_provinsi' => $kab->provinsi_kode_provinsi,
                    'kabupaten_kode_kabupaten' => $kab->kode_kabupaten,
                    'dosen_kode_wali' => $dosen->kode_wali,
                ]);

                // User account for Mahasiswa. The first student gets the short
                // username "mahasiswa" so the quick-login button can reach it.
                $username = $isFirstMhs ? 'mahasiswa' : $mhs->nim;

                User::create([
                    'nip_nim' => $mhs->nim,
                    'username' => $username,
                    'password' => $demoPasswordHash,
                    'role' => UserRole::Mahasiswa->value,
                ]);
                $isFirstMhs = false;

                // Academic records (IRS, KHS, PKL, Skripsi)
                $cumulativeSks = 0;
                $cumulativeIpPoints = 0.0;

                for ($studySem = 1; $studySem <= $currentSemester; $studySem++) {
                    $semPosition = $startPosition + ($studySem - 1);
                    if ($semPosition > count($semesterIds)) break; // Bounds check

                    $semId = $semesterIdAt($semPosition);

                    $mksForSem = collect($mataKuliahs)->where('semester', (string)$studySem);
                    $sksCount = $mksForSem->sum('sks');
                    $isPastSemester = $studySem < $currentSemester;

                    // A past semester is already confirmed and graded. The current one
                    // is mostly confirmed, and the student may be on leave.
                    $statusKonfirmasi = $isPastSemester
                        ? 'Dikonfirmasi'
                        : ($faker->boolean(80) ? 'Dikonfirmasi' : 'Belum Dikonfirmasi');
                    $statusMahasiswa = $isPastSemester
                        ? 'Aktif'
                        : $faker->randomElement(['Aktif', 'Aktif', 'Aktif', 'Cuti']);

                    $irs = IRS::create([
                        'semester_aktif' => $studySem,
                        'status_konfirmasi' => $statusKonfirmasi,
                        'jumlah_sks' => $sksCount,
                        'file_sks' => 'https://example.com/files/irs_' . $nim . '_sem_' . $studySem . '.pdf',
                        'semester_id' => $semId,
                        'mahasiswa_nim' => $mhs->nim,
                        'status_mahasiswa' => $statusMahasiswa,
                    ]);

                    // One insert for every course in the IRS instead of one per course.
                    $timestamp = now();
                    IrsDetail::insert($mksForSem->map(fn ($mk) => [
                        'irs_id' => $irs->id,
                        'mata_kuliah_id' => $mk->id,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ])->all());

                    if (!$isPastSemester) {
                        continue;
                    }

                    // Only a finished semester has grades.
                    $ipSemester = $faker->randomFloat(2, 2.7, 4.0);
                    $cumulativeSks += $sksCount;
                    $cumulativeIpPoints += ($ipSemester * $sksCount);

                    KHS::create([
                        'semester' => $studySem,
                        'status_konfirmasi' => 'Dikonfirmasi',
                        'status_mahasiswa' => 'Aktif',
                        'ip_semester' => $ipSemester,
                        'ip_kumulatif' => round($cumulativeIpPoints / $cumulativeSks, 2),
                        'sks_kumulatif' => $cumulativeSks,
                        'file_khs' => 'https://example.com/files/khs_' . $nim . '_sem_' . $studySem . '.pdf',
                        'semester_id' => $semId,
                        'mahasiswa_nim' => $mhs->nim,
                    ]);
                }

                // Seed PKL (Typically starts/finishes around semester 6/7)
                if ($currentSemester >= 5) {
                    if ($currentSemester == 7) {
                        // Angkatan 2021: 80% lulus, 15% sedang jalan, 5% belum ambil
                        $chance = $faker->randomElement(['lulus', 'lulus', 'lulus', 'jalan', 'none']);
                        if ($chance === 'lulus') {
                            PKL::create([
                                'status_lulus' => 'Lulus',
                                'nama_perusahaan' => $faker->company,
                                'tanggal_mulai' => $faker->date('Y-m-d', '-1 year'),
                                'status_konfirmasi' => 'Dikonfirmasi',
                                'file_pkl' => 'https://example.com/files/pkl_' . $nim . '.pdf',
                                'progress_ke' => 10,
                                'semester_id' => $semesterIdAt($startPosition + 5), // Semester 6
                                'mahasiswa_nim' => $mhs->nim,
                            ]);
                        } elseif ($chance === 'jalan') {
                            PKL::create([
                                'status_lulus' => 'Belum Lulus',
                                'nama_perusahaan' => $faker->company,
                                'tanggal_mulai' => $faker->date('Y-m-d', '-3 months'),
                                'status_konfirmasi' => $faker->randomElement(['Belum Dikonfirmasi', 'Dikonfirmasi']),
                                'file_pkl' => 'https://example.com/files/pkl_' . $nim . '.pdf',
                                'progress_ke' => $faker->numberBetween(1, 5),
                                'semester_id' => $semesterIdAt($startPosition + 6), // Semester 7
                                'mahasiswa_nim' => $mhs->nim,
                            ]);
                        }
                    } elseif ($currentSemester == 5) {
                        // Angkatan 2022: 15% sedang jalan, 85% belum ambil
                        if ($faker->boolean(15)) {
                            PKL::create([
                                'status_lulus' => 'Belum Lulus',
                                'nama_perusahaan' => $faker->company,
                                'tanggal_mulai' => $faker->date('Y-m-d', '-1 month'),
                                'status_konfirmasi' => 'Belum Dikonfirmasi',
                                'file_pkl' => 'https://example.com/files/pkl_' . $nim . '.pdf',
                                'progress_ke' => 1,
                                'semester_id' => $semesterIdAt($startPosition + 4), // Semester 5
                                'mahasiswa_nim' => $mhs->nim,
                            ]);
                        }
                    }
                }

                // Seed Skripsi (Typically starts/finishes around semester 7/8)
                if ($currentSemester >= 7) {
                    // Angkatan 2021: 40% sedang jalan, 10% lulus, 50% belum ambil
                    $chance = $faker->randomElement(['lulus', 'jalan', 'jalan', 'none', 'none', 'none']);
                    if ($chance === 'lulus') {
                        Skripsi::create([
                            'judul' => 'Analisis dan Implementasi Sistem ' . $faker->words(3, true),
                            'status_konfirmasi' => 'Dikonfirmasi',
                            'status_skripsi' => 'Lulus',
                            'file_skripsi' => 'https://example.com/files/skripsi_' . $nim . '.pdf',
                            'mahasiswa_nim' => $mhs->nim,
                            'rincian_progress' => 'Sidang skripsi selesai dengan nilai A',
                            'progress_ke' => 8,
                            'tanggal_mulai' => $faker->date('Y-m-d', '-6 months'),
                            'semester_id' => $semesterIdAt($startPosition + 6), // Semester 7
                        ]);
                    } elseif ($chance === 'jalan') {
                        Skripsi::create([
                            'judul' => 'Rancang Bangun Aplikasi ' . $faker->words(3, true),
                            'status_konfirmasi' => $faker->randomElement(['Belum Dikonfirmasi', 'Dikonfirmasi']),
                            'status_skripsi' => 'Belum Lulus',
                            'file_skripsi' => 'https://example.com/files/skripsi_' . $nim . '.pdf',
                            'mahasiswa_nim' => $mhs->nim,
                            'rincian_progress' => 'Bimbingan Bab II dan III',
                            'progress_ke' => $faker->numberBetween(1, 4),
                            'tanggal_mulai' => $faker->date('Y-m-d', '-2 months'),
                            'semester_id' => $semesterIdAt($startPosition + 6), // Semester 7
                        ]);
                    }
                }
            }
        }
    }

    /**
     * Refuse to wipe a production database.
     *
     * This seeder clears every table it owns before inserting demo rows, which
     * deletes real accounts and academic records. Running it outside a local or
     * testing environment is almost always a mistake, so it stops instead.
     *
     * @return void
     */
    private function guardAgainstProductionRun(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException(
                'Refusing to run DatabaseSeeder in production: it truncates users and academic records.'
            );
        }
    }

    /**
     * Clear the tables this seeder populates so the run starts from a known state.
     *
     * Truncating instead of deleting keeps the id sequences low, which matters
     * because every re-run would otherwise keep inflating them. Foreign key checks
     * are disabled for the duration because a parent table cannot be truncated
     * while a child still references it.
     *
     * @return void
     */
    private function resetSeededTables(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            foreach ($this->seededTables as $table) {
                DB::table($table)->truncate();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
}
