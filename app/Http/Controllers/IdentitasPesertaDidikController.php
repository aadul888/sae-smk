<?php

namespace App\Http\Controllers;

use App\Models\AdminAktivitas;
use App\Models\NotifikasiTransaksi;
use App\Models\PesertaDidik;
use App\Models\PesertaDidikBerkas;
use App\Models\PesertaDidikIdentitas;
use App\Models\PesertaDidikMeta;
use App\Models\RolePermission;
use App\Models\SiswaUsulanPerubahan;
use App\Support\RefDapodikHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Concerns\ChecksAuthenticatedSession;
use App\Support\Table;

class IdentitasPesertaDidikController extends Controller
{
    use ChecksAuthenticatedSession;

    /**
     * Kirim notifikasi in-app ke seluruh pengguna yang berhak mengelola
     * (menu Kesiswaan → Peserta Didik) ketika ada pengajuan usulan baru.
     */
    private function notifyKesiswaanAdmins(string $judul, string $pesan, string $tipe, string $icon, ?string $excludePenggunaId = null, ?string $pdId = null): void
    {
        if (!Table::exists('notifikasi_transaksi') || !Table::exists('pengguna')) {
            return;
        }

        try {
            $kandidat = \App\Models\User::query()
                ->where(function ($q) {
                    $q->whereNotNull('ptk_id')
                        ->orWhere('peran_id_str', 'like', '%admin%')
                        ->orWhere('peran_id_str', 'like', '%tendik%');
                })
                ->get();

            // Penanda `pd` dipakai untuk auto-hilang notifikasi usulan saat
            // usulan siswa tsb tidak lagi berstatus menunggu.
            $url = route('dashboard.verval-pd.perubahan') . ($pdId ? '?pd=' . urlencode($pdId) : '');

            foreach ($kandidat as $admin) {
                if ($excludePenggunaId && (string) $admin->pengguna_id === (string) $excludePenggunaId) {
                    continue;
                }

                try {
                    if (!RolePermission::canAccess($admin, 'menu_verval_pd', 'read')) {
                        continue;
                    }
                } catch (\Throwable $e) {
                    continue;
                }

                NotifikasiTransaksi::create([
                    'pengguna_id'      => $admin->pengguna_id,
                    'peserta_didik_id' => null,
                    'kategori'         => 'usulan_identitas',
                    'judul'            => $judul,
                    'pesan'            => $pesan,
                    'tipe'             => $tipe,
                    'icon'             => $icon,
                    'url'              => $url,
                    'is_read'          => false,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi admin usulan: ' . $e->getMessage());
        }
    }

    /**
     * Kirim notifikasi in-app ke peserta didik (dan wali/orang tua terkait).
     */
    private function notifyStudent(string $pdId, string $judul, string $pesan, string $tipe, string $icon): void
    {
        if (!Table::exists('notifikasi_transaksi') || !Table::exists('pengguna')) {
            return;
        }

        try {
            $url = route('dashboard.identitas.index', ['peserta_didik_id' => $pdId]);

            $siswaUser = \App\Models\User::where('peserta_didik_id', $pdId)->first();
            if ($siswaUser) {
                NotifikasiTransaksi::create([
                    'pengguna_id'      => $siswaUser->pengguna_id,
                    'peserta_didik_id' => $pdId,
                    'kategori'         => 'usulan_identitas',
                    'judul'            => $judul,
                    'pesan'            => $pesan,
                    'tipe'             => $tipe,
                    'icon'             => $icon,
                    'url'              => $url,
                    'is_read'          => false,
                ]);
            }

            // Wali / orang tua yang menautkan anak (peserta_didik_id sama)
            $waliUsers = \App\Models\User::where('peserta_didik_id', $pdId)
                ->where(function ($q) {
                    $q->where('peran_id_str', 'like', '%orang%')
                        ->orWhere('peran_id_str', 'like', '%wali%');
                })
                ->get();

            foreach ($waliUsers as $wali) {
                if ($siswaUser && (string) $wali->pengguna_id === (string) $siswaUser->pengguna_id) {
                    continue;
                }
                NotifikasiTransaksi::create([
                    'pengguna_id'      => $wali->pengguna_id,
                    'peserta_didik_id' => $pdId,
                    'kategori'         => 'usulan_identitas',
                    'judul'            => $judul,
                    'pesan'            => str_replace(['Anda', 'anda'], ['putra/putri Anda', 'putra/putri Anda'], $pesan),
                    'tipe'             => $tipe,
                    'icon'             => $icon,
                    'url'              => $url,
                    'is_read'          => false,
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Gagal kirim notifikasi siswa usulan: ' . $e->getMessage());
        }
    }

    private function normalizeComparableValue($value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            $value = (string) $value;
        }

        $normalized = trim((string) $value);
        $normalized = preg_replace('/\s+/u', ' ', $normalized);
        $normalized = preg_replace('/[\x{00A0}\x{200B}\x{FEFF}]/u', '', $normalized);
        $normalized = mb_strtolower($normalized, 'UTF-8');

        return $normalized === '' ? null : $normalized;
    }

    /**
     * Nilai asli untuk disimpan & ditampilkan (bukan bentuk huruf kecil).
     * Hanya dinormalisasi spasi/placeholder; huruf besar-kecil dipertahankan.
     */
    private function displayValue($value): string
    {
        if ($value === null) {
            return '(Kosong)';
        }
        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        if (is_bool($value)) {
            $value = $value ? '1' : '0';
        }

        $normalized = trim((string) $value);
        $normalized = preg_replace('/[\x{00A0}\x{200B}\x{FEFF}]/u', '', $normalized);

        return $normalized === '' ? '(Kosong)' : $normalized;
    }

    private function hasMeaningfulDifference($oldValue, $newValue): bool
    {
        $oldNormalized = $this->normalizeComparableValue($oldValue);
        $newNormalized = $this->normalizeComparableValue($newValue);

        if ($oldNormalized === null && $newNormalized === null) {
            return false;
        }

        return $oldNormalized !== $newNormalized;
    }

    

    private function resolveStudentContext(Request $request): array
    {
        $user = session('user');
        $userRole = is_array($user) ? ($user['role'] ?? '') : ($user->role ?? '');
        $userId = is_array($user) ? ($user['pengguna_id'] ?? ($user['id'] ?? null)) : ($user->pengguna_id ?? ($user->id ?? null));
        $userName = is_array($user) ? ($user['nama'] ?? ($user['name'] ?? 'Pengguna')) : ($user->nama ?? ($user->name ?? 'Pengguna'));

        $pdId = null;
        $allPdList = collect();

        if ($userRole === 'peserta_didik') {
            $pdId = is_array($user) ? ($user['peserta_didik_id'] ?? null) : ($user->peserta_didik_id ?? null);
            if (!$pdId && !empty($user['username'])) {
                $pdId = DB::table('peserta_didik')->where('nisn', $user['username'])->orWhere('nik', $user['username'])->value('peserta_didik_id');
            }
        } elseif ($userRole === 'orang_tua') {
            $pdId = session('parent_active_student_id') ?? (is_array($user) ? ($user['peserta_didik_id'] ?? null) : ($user->peserta_didik_id ?? null));
            if (!$pdId && !empty($user['username'])) {
                $pdId = DB::table('peserta_didik')->where('nisn', $user['username'])->orWhere('nik', $user['username'])->value('peserta_didik_id');
            }
        } else {
            // Admin, Guru, Tendik dapat melihat daftar dan memilih siswa
            if (Table::exists('peserta_didik')) {
                $allPdList = DB::table('peserta_didik')
                    ->select('peserta_didik_id', 'nama', 'nisn', 'nipd', 'nama_rombel')
                    ->orderBy('nama')
                    ->limit(200)
                    ->get();
            }

            $reqPdId = $request->get('peserta_didik_id');
            if ($reqPdId) {
                $pdId = $reqPdId;
            } elseif ($allPdList->isNotEmpty()) {
                $pdId = $allPdList->first()->peserta_didik_id;
            }
        }

        $pd = null;
        if ($pdId && Table::exists('peserta_didik')) {
            $pd = PesertaDidik::where('peserta_didik_id', $pdId)->first();
        }

        return [
            'userRole' => $userRole,
            'userName' => $userName,
            'user' => $user,
            'pd' => $pd,
            'pdId' => $pdId,
            'allPdList' => $allPdList,
        ];
    }

    /**
     * Tampilan Formulir Identitas Lengkap Peserta Didik
     */
    public function show(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;

        $ctx = $this->resolveStudentContext($request);
        $userRole = $ctx['userRole'];
        $userName = $ctx['userName'];
        $pd = $ctx['pd'];
        $allPdList = $ctx['allPdList'];

        if (!$pd) {
            return view('dashboard.identitas-peserta-didik', [
                'pd' => null,
                'identitas' => null,
                'userRole' => $userRole,
                'allPdList' => $allPdList,
                'waliKelas' => null,
                'ref' => [],
                'usulanList' => collect(),
                'isFormLocked' => true,
                'isFormEditable' => false,
                'isReadOnlyView' => !in_array($userRole, ['peserta_didik', 'orang_tua', 'admin'], true),
            ])->with('error', 'Data profil peserta didik tidak ditemukan.');
        }

        // Ambil atau inisialisasi data identitas terisolasi (aman dari overwrite Dapodik)
        $identitas = PesertaDidikIdentitas::getOrCreateFromPd($pd);

        // Ambil foto siswa dari peserta_didik_meta jika ada
        $meta = PesertaDidikMeta::where('peserta_didik_id', $pd->peserta_didik_id)->first();
        $studentPhoto = $meta?->foto_url ?? null;

        // Ambil data wali kelas
        $waliKelas = null;
        if (!empty($pd->rombongan_belajar_id)) {
            $rombel = DB::table('rombongan_belajar')->where('rombongan_belajar_id', $pd->rombongan_belajar_id)->first();
            if ($rombel && !empty($rombel->ptk_id)) {
                $wali = DB::table('gtk')->where('ptk_id', $rombel->ptk_id)->first();
                if ($wali) {
                    $waliKelas = [
                        'nama' => $wali->nama,
                        'nip' => $wali->nip ?? '-',
                        'hp' => $wali->no_hp ?? '-',
                    ];
                }
            }
        }

        // Referensi Master Lookups Sesuai Formulir Dapodik 2026/2027
        $ref = [
            'agama' => RefDapodikHelper::getAgama(),
            'kebutuhan_khusus' => RefDapodikHelper::getKebutuhanKhusus(),
            'jenjang_pendidikan' => RefDapodikHelper::getJenjangPendidikan(),
            'pekerjaan' => RefDapodikHelper::getPekerjaan(),
            'penghasilan' => RefDapodikHelper::getPenghasilan(),
            'tempat_tinggal' => RefDapodikHelper::getTempatTinggal(),
            'transportasi' => RefDapodikHelper::getTransportasi(),
            'hobi' => RefDapodikHelper::getHobi(),
            'cita_cita' => RefDapodikHelper::getCitaCita(),
            'jenis_pendaftaran' => RefDapodikHelper::getJenisPendaftaran(),
            'jenis_prestasi' => RefDapodikHelper::getJenisPrestasi(),
            'tingkat_prestasi' => RefDapodikHelper::getTingkatPrestasi(),
            'kesejahteraan' => RefDapodikHelper::getKesejahteraan(),
        ];

        // Riwayat usulan perubahan data siswa ini (dikelompokkan per transaksi/pengajuan)
        $usulanList = SiswaUsulanPerubahan::where('peserta_didik_id', $pd->peserta_didik_id)
            ->orderByDesc('created_at')
            ->limit(200)
            ->get();

        $riwayatBatches = $usulanList
            ->groupBy(fn ($u) => $u->batch_id ?: 'legacy-' . ($u->created_at?->format('YmdHi') ?? '') . '-' . $u->created_by)
            ->map(function ($rows) {
                return [
                    'batch_id' => $rows->first()->batch_id ?: ('b' . $rows->first()->id),
                    'waktu' => $rows->max('created_at'),
                    'jumlah' => $rows->count(),
                    'status' => \App\Models\SiswaUsulanPerubahan::agregatStatus($rows->pluck('status')),
                    'ditolak_count' => $rows->where('status', 'ditolak')->count(),
                    'items' => $rows->sortBy(fn ($r) => [
                        \App\Models\SiswaUsulanPerubahan::rankFormulir($r->kolom_perubahan),
                        $r->id,
                    ])->values(),
                    'catatan' => $rows->first(fn ($r) => !empty($r->catatan_verifikasi))?->catatan_verifikasi,
                    'verified_at' => $rows->max('verified_at'),
                    'verified_by' => $rows->first(fn ($r) => !empty($r->verified_by))?->verified_by,
                    'kolom_ditolak' => $rows->where('status', 'ditolak')->pluck('kolom_perubahan')->values()->all(),
                ];
            })
            ->sortByDesc(fn ($b) => $b['waktu']?->timestamp ?? 0)
            ->take(20)
            ->values();

        $statusKonfirmasi = $identitas->status_konfirmasi ?? 'belum_konfirmasi';
        $berkasPrereq = PesertaDidikBerkas::checkPrerequisites($pd->peserta_didik_id);

        $pendingUsulanCount = SiswaUsulanPerubahan::where('peserta_didik_id', $pd->peserta_didik_id)
            ->where('status', 'menunggu')
            ->count();
        $hasPendingUsulan = $pendingUsulanCount > 0;

        // Usulan yang BELUM TUNTAS: masih menunggu review ATAU sudah disetujui
        // tetapi belum masuk Dapodik. Selama salah satu ada, alur belum selesai.
        $unfinishedUsulanCount = SiswaUsulanPerubahan::where('peserta_didik_id', $pd->peserta_didik_id)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->count();
        $hasUnfinishedUsulan = $unfinishedUsulanCount > 0;

        // Formulir secara default terkunci. Terbuka HANYA jika siswa memilih 'perlu_perbaikan',
        // berkas KK & Ijazah sudah valid, DAN tidak ada usulan yang belum tuntas
        // (menunggu review / disetujui tapi belum masuk Dapodik).
        $isFormEditable = ($statusKonfirmasi === 'perlu_perbaikan')
            && $berkasPrereq['is_valid']
            && !$hasUnfinishedUsulan;

        // Staf (guru/walas/tendik) yang membuka form ini hanya dalam mode LIHAT.
        // Hanya peserta didik & orang tua yang boleh mengisi/mengajukan usulan;
        // admin tetap seperti semula.
        $isReadOnlyView = !in_array($userRole, ['peserta_didik', 'orang_tua', 'admin'], true);
        if ($isReadOnlyView) {
            $isFormEditable = false;
        }

        $isFormLocked = !$isFormEditable;
        $ekskulList = \App\Models\EkskulAnggota::untukSiswa((string) $pd->peserta_didik_id);

        return view('dashboard.identitas-peserta-didik', compact(
            'pd',
            'ekskulList',
            'identitas',
            'studentPhoto',
            'waliKelas',
            'userRole',
            'userName',
            'allPdList',
            'ref',
            'usulanList',
            'riwayatBatches',
            'statusKonfirmasi',
            'berkasPrereq',
            'isFormLocked',
            'isFormEditable',
            'isReadOnlyView',
            'hasPendingUsulan',
            'unfinishedUsulanCount',
            'hasUnfinishedUsulan',
            'pendingUsulanCount'
        ));
    }

    /**
     * Siswa/Orang Tua mengonfirmasi bahwa data identitas saat ini sudah sesuai atau perlu perbaikan
     */
    public function konfirmasiSesuai(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;

        $ctx = $this->resolveStudentContext($request);
        $pd = $ctx['pd'];
        $userName = $ctx['userName'];
        $userRole = $ctx['userRole'];

        if (!$pd) {
            return back()->with('error', 'Peserta didik tidak ditemukan.');
        }

        // Hanya peserta didik / orang tua (/admin) yang boleh mengonfirmasi.
        if (!in_array($userRole, ['peserta_didik', 'orang_tua', 'admin'], true)) {
            return back()->with('error', 'Mode lihat saja: akun Anda tidak berwenang mengonfirmasi data identitas peserta didik.');
        }

        $pilihan = $request->input('status', 'sesuai'); // 'sesuai' atau 'perlu_perbaikan'
        $catatan = trim((string)$request->input('catatan_siswa', ''));

        // Selama masih ada usulan yang belum tuntas (menunggu review / disetujui tapi
        // belum masuk Dapodik), pilihan konfirmasi dikunci agar tidak mengubah alur
        // yang sedang berjalan.
        $unfinished = SiswaUsulanPerubahan::where('peserta_didik_id', $pd->peserta_didik_id)
            ->whereIn('status', ['menunggu', 'disetujui'])
            ->count();
        if ($unfinished > 0) {
            return back()->with('warning', "Pilihan konfirmasi dikunci sementara: masih ada {$unfinished} usulan perubahan data yang belum selesai (menunggu review / belum masuk Dapodik). Tunggu hingga proses selesai sebelum mengubah pilihan.");
        }

        // Konfirmasi "Data Sesuai" hanya boleh bila berkas KK & Ijazah SMP sudah Valid.
        $prereq = PesertaDidikBerkas::checkPrerequisites($pd->peserta_didik_id);
        if ($pilihan === 'sesuai' && !$prereq['is_valid']) {
            $missing = [];
            if (!$prereq['kk_valid']) $missing[] = 'Kartu Keluarga (KK)';
            if (!$prereq['ijazah_valid']) $missing[] = 'Ijazah SMP';

            return back()->with('warning', 'Konfirmasi "Data Sesuai" belum dapat dilakukan. Dokumen berikut wajib berstatus Valid terlebih dahulu: ' . implode(' & ', $missing) . '.');
        }

        $identitas = PesertaDidikIdentitas::getOrCreateFromPd($pd);
        $identitas->status_konfirmasi = $pilihan;
        $identitas->dikonfirmasi_pada = now();
        $identitas->dikonfirmasi_oleh = $userName . ' (' . ucfirst($userRole) . ')';
        $identitas->terakhir_diubah_oleh = $userRole;

        if ($pilihan === 'sesuai') {
            $identitas->catatan_siswa = $catatan ?: 'Data identitas telah diperiksa dan dikonfirmasi telah sesuai dan valid.';
            $identitas->save();

            if (class_exists(AdminAktivitas::class) && in_array($userRole, ['admin', 'tendik'], true)) {
                AdminAktivitas::record(
                    "Konfirmasi Validitas Identitas Siswa: {$pd->nama} (NISN: {$pd->nisn})",
                    'Kesiswaan',
                    'Data identitas dikonfirmasi telah sesuai dan valid.',
                    'success'
                );
            }

            return back()->with('success', 'Terima kasih! Konfirmasi data identitas "Sudah Sesuai" berhasil disimpan. Formulir tetap terkunci rapi & aman.');
        } else {
            $identitas->catatan_siswa = $catatan ?: 'Siswa/Orang Tua menyatakan terdapat ketidaksesuaian data identitas.';
            $identitas->save();

            if ($prereq['is_valid']) {
                return back()->with('success', 'Konfirmasi tercatat: Data belum sesuai. Berkas KK dan Ijazah Anda telah terverifikasi Valid, sehingga formulir sekarang terbuka untuk perbaikan data.');
            } else {
                $missing = [];
                if (!$prereq['kk_valid']) $missing[] = 'Kartu Keluarga (KK)';
                if (!$prereq['ijazah_valid']) $missing[] = 'Ijazah SMP';

                return back()->with('warning', 'Konfirmasi tercatat: Data belum sesuai. Perhatian: Untuk membuka pengisian usulan perubahan, Anda wajib melengkapi dokumen (' . implode(' & ', $missing) . ') dengan status Valid dari Kesiswaan.');
            }
        }
    }

    /**
     * Aturan validasi tipe data identitas peserta didik (satu sumber, dipakai update()).
     * Mengikuti .agents/docs/Form_Dapodik_2027_Validasi_Lengkap_rev2.md — semua rule bersifat
     * `nullable` (tipe & format diperiksa bila field terisi; kewajiban isi ditangani atribut HTML required).
     */
    private function identityValidationRules(): array
    {
        $name = ['nullable', 'string', 'max:100', 'regex:/^[\p{L}\s.\'\-]+$/u'];        // huruf & spasi saja
        $nameText = ['nullable', 'string', 'max:150', 'regex:/\p{L}/u'];                 // tak boleh angka murni
        $digits = static fn (int $max) => ['nullable', 'string', "max:{$max}", 'regex:/^[0-9]+$/'];
        $year = ['nullable', 'integer', 'between:1900,' . (date('Y') + 1)];
        $phone = ['nullable', 'string', 'max:20', 'regex:/^[0-9+()\-\s]+$/'];

        return [
            // 1. Data Pribadi
            'nama' => $name,
            'jenis_kelamin' => ['nullable', 'in:L,P'],
            'nik' => $digits(16),
            'no_kk' => $digits(16),
            'tempat_lahir' => $nameText,
            'tanggal_lahir' => ['nullable', 'date'],
            'no_registrasi_akta_lahir' => ['nullable', 'string', 'max:80'],
            'anak_keberapa' => ['nullable', 'integer', 'min:0'],

            // 2. Alamat & Domisili
            'alamat_jalan' => ['nullable', 'string', 'max:200'],
            'rt' => $digits(3),
            'rw' => $digits(3),
            'nama_dusun' => $nameText,
            'kode_pos' => $digits(5),
            'lintang' => ['nullable', 'numeric', 'between:-90,90'],
            'bujur' => ['nullable', 'numeric', 'between:-180,180'],

            // 3. Ayah Kandung
            'status_hidup_ayah' => ['nullable', 'in:0,1'],
            'nama_ayah' => $name,
            'nik_ayah' => $digits(16),
            'tahun_lahir_ayah' => $year,

            // 4. Ibu Kandung
            'status_hidup_ibu' => ['nullable', 'in:0,1'],
            'nama_ibu' => $name,
            'nik_ibu' => $digits(16),
            'tahun_lahir_ibu' => $year,

            // 5. Wali
            'nama_wali' => $name,
            'nik_wali' => $digits(16),
            'tahun_lahir_wali' => $year,

            // 6. Kontak
            'nomor_telepon_rumah' => $phone,
            'nomor_telepon_seluler' => $phone,
            'email' => ['nullable', 'email:rfc', 'max:120'],

            // 7. Prestasi
            'riwayat_prestasi' => ['nullable', 'array'],
            'riwayat_prestasi.*.nama' => $nameText,
            'riwayat_prestasi.*.tahun' => $year,
            'riwayat_prestasi.*.penyelenggara' => $nameText,

            // 8. Kesejahteraan
            'perlindungan_sosial' => ['nullable', 'array'],
            'perlindungan_sosial.*.no_kartu' => $digits(30),
            'perlindungan_sosial.*.nama_di_kartu' => $name,
            'perlindungan_sosial.*.tahun_mulai' => $year,
            'perlindungan_sosial.*.tahun_selesai' => $year,

            // 9. Pendaftaran Masuk
            'tanggal_masuk_sekolah' => ['nullable', 'date'],
            'sekolah_asal' => $nameText,
            'pernah_paud_formal' => ['nullable', 'in:0,1'],
            'pernah_paud_non_formal' => ['nullable', 'in:0,1'],

            // 10. Data Periodik
            'tinggi_badan' => ['nullable', 'integer', 'min:0'],
            'berat_badan' => ['nullable', 'integer', 'min:0'],
            'lingkar_kepala' => ['nullable', 'integer', 'min:0'],
            'jarak_rumah_sekolah' => ['nullable', 'in:kurang_dari_1_km,lebih_dari_1_km'],
            'jarak_rumah_sekolah_km' => ['nullable', 'numeric', 'min:0'],
            'waktu_tempuh_jam' => ['nullable', 'integer', 'min:0'],
            'waktu_tempuh_menit' => ['nullable', 'integer', 'between:0,59'],
            'jumlah_saudara_kandung' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /** Pesan validasi Bahasa Indonesia, dibangun dari daftar field agar tidak duplikatif. */
    private function identityValidationMessages(): array
    {
        $messages = [];
        $apply = function (array $fields, string $rule, string $text) use (&$messages) {
            foreach ($fields as $field) {
                $messages[$field . '.' . $rule] = $text;
            }
        };

        $apply([
            'nama', 'nama_ayah', 'nama_ibu', 'nama_wali', 'perlindungan_sosial.*.nama_di_kartu',
        ], 'regex', 'Hanya boleh berisi huruf dan spasi.');

        $apply([
            'nik', 'no_kk', 'nik_ayah', 'nik_ibu', 'nik_wali', 'rt', 'rw', 'kode_pos',
            'perlindungan_sosial.*.no_kartu',
        ], 'regex', 'Hanya boleh berisi angka 0-9.');

        $apply([
            'tempat_lahir', 'nama_dusun', 'sekolah_asal',
            'riwayat_prestasi.*.nama', 'riwayat_prestasi.*.penyelenggara',
        ], 'regex', 'Tidak boleh hanya berisi angka.');

        $apply([
            'nomor_telepon_rumah', 'nomor_telepon_seluler',
        ], 'regex', 'Hanya boleh berisi angka dan tanda + ( ) - .');

        $apply(['tanggal_lahir', 'tanggal_masuk_sekolah'], 'date', 'Format tanggal tidak valid.');
        $apply(['email'], 'email', 'Format email tidak valid.');
        $apply([
            'lintang', 'bujur', 'jarak_rumah_sekolah_km',
        ], 'numeric', 'Harus berupa angka (boleh desimal).');
        $apply([
            'anak_keberapa', 'tinggi_badan', 'berat_badan', 'lingkar_kepala',
            'waktu_tempuh_jam', 'waktu_tempuh_menit', 'jumlah_saudara_kandung',
        ], 'integer', 'Harus berupa angka bulat.');
        $apply(['waktu_tempuh_menit'], 'between', 'Menit harus antara 0 sampai 59.');
        $apply([
            'tahun_lahir_ayah', 'tahun_lahir_ibu', 'tahun_lahir_wali',
            'riwayat_prestasi.*.tahun', 'perlindungan_sosial.*.tahun_mulai', 'perlindungan_sosial.*.tahun_selesai',
        ], 'between', 'Tahun tidak valid.');

        return $messages;
    }

    /**
     * Siswa/Orang Tua/Admin memperbarui data identitas & mengajukan usulan revisi ke kesiswaan
     * NISN dan NIPD dikunci permanen dan tidak dapat diubah oleh siswa/orang tua.
     */
    public function update(Request $request)
    {
        if ($res = $this->checkAuth()) return $res;

        $ctx = $this->resolveStudentContext($request);
        $pd = $ctx['pd'];
        $userName = $ctx['userName'];
        $userRole = $ctx['userRole'];
        $actorUser = $ctx['user'] ?? null;

        if (!$pd) {
            return back()->with('error', 'Peserta didik tidak ditemukan.');
        }

        // Mode lihat saja untuk staf (guru/walas/tendik). Hanya peserta didik /
        // orang tua (/admin) yang boleh mengajukan usulan perubahan identitas.
        if (!in_array($userRole, ['peserta_didik', 'orang_tua', 'admin'], true)) {
            return back()->with('error', 'Mode lihat saja: akun Anda tidak berwenang mengubah data identitas peserta didik.');
        }

        // Cek persyaratan berkas KK dan Ijazah SMP harus VALID untuk peserta didik / orang tua
        if ($userRole === 'peserta_didik' || $userRole === 'orang_tua') {
            $prereq = PesertaDidikBerkas::checkPrerequisites($pd->peserta_didik_id);
            if (!$prereq['is_valid']) {
                $missing = [];
                if (!$prereq['kk_valid']) $missing[] = 'Kartu Keluarga (KK)';
                if (!$prereq['ijazah_valid']) $missing[] = 'Ijazah SMP/MTs';

                return back()->with('error', 'Gagal mengajukan usulan perubahan data: Dokumen ' . implode(' dan ', $missing) . ' wajib berstatus Valid / Sesuai dari Tim Kesiswaan terlebih dahulu.');
            }

            // Usulan yang masih belum tuntas (menunggu review ATAU sudah disetujui
            // tetapi belum masuk Dapodik) tidak boleh ditumpuk; tunggu proses selesai.
            $pendingCount = SiswaUsulanPerubahan::where('peserta_didik_id', $pd->peserta_didik_id)
                ->whereIn('status', ['menunggu', 'disetujui'])
                ->count();
            if ($pendingCount > 0) {
                return back()->with('warning', "Usulan perubahan Anda ({$pendingCount} butir) belum selesai (menunggu review / belum masuk Dapodik). Tunggu proses selesai sebelum mengajukan perubahan baru.");
            }
        }

        $identitas = PesertaDidikIdentitas::getOrCreateFromPd($pd);

        // Validasi tipe data sesuai makna field (lihat .agents/docs/Form_Dapodik_2027_Validasi_Lengkap_rev2.md).
        // Mencegah input salah tipe lolos (mis. NIK berisi huruf, nama berisi angka, lintang berisi teks)
        // sekaligus menghindari SQLSTATE 1366 pada kolom numerik/decimal.
        $request->validate($this->identityValidationRules(), $this->identityValidationMessages());

        // Nilai lama untuk perbandingan audit log usulan
        $oldSnapshot = $identitas->toArray();

        // 1. Data Pribadi (NISN dan NIPD permanen, tidak diambil dari form)
        $identitas->nama = $request->input('nama', $identitas->nama);
        $identitas->jenis_kelamin = $request->input('jenis_kelamin', $identitas->jenis_kelamin);
        $identitas->nik = $request->input('nik', $identitas->nik);
        $identitas->no_kk = $request->input('no_kk', $identitas->no_kk);
        $identitas->no_registrasi_akta_lahir = $request->input('no_registrasi_akta_lahir', $identitas->no_registrasi_akta_lahir);
        $identitas->kewarganegaraan = $request->input('kewarganegaraan', $identitas->kewarganegaraan ?? 'WNI');
        $identitas->tempat_lahir = $request->input('tempat_lahir', $identitas->tempat_lahir);
        if ($request->filled('tanggal_lahir')) {
            $identitas->tanggal_lahir = $request->input('tanggal_lahir');
        }

        $agamaList = RefDapodikHelper::getAgama();
        $identitas->agama_id = $request->input('agama_id', $identitas->agama_id);
        $identitas->agama_id_str = $agamaList[$identitas->agama_id] ?? $identitas->agama_id_str;

        $kebutuhanList = RefDapodikHelper::getKebutuhanKhusus();
        $identitas->kebutuhan_khusus_id = $request->input('kebutuhan_khusus_id', $identitas->kebutuhan_khusus_id ?? '0');
        $identitas->kebutuhan_khusus_str = $kebutuhanList[$identitas->kebutuhan_khusus_id] ?? 'Tidak ada';

        $identitas->anak_keberapa = $request->input('anak_keberapa', $identitas->anak_keberapa);
        $identitas->tinggi_badan = $request->input('tinggi_badan', $identitas->tinggi_badan);
        $identitas->berat_badan = $request->input('berat_badan', $identitas->berat_badan);

        // 2. Alamat & Domisili
        $identitas->alamat_jalan = $request->input('alamat_jalan', $identitas->alamat_jalan);
        $identitas->rt = $request->input('rt', $identitas->rt);
        $identitas->rw = $request->input('rw', $identitas->rw);
        $identitas->nama_dusun = $request->input('nama_dusun', $identitas->nama_dusun);
        $identitas->desa_kelurahan = $request->input('desa_kelurahan', $identitas->desa_kelurahan);
        $identitas->kecamatan = $request->input('kecamatan', $identitas->kecamatan);
        $identitas->kabupaten_kota = $request->input('kabupaten_kota', $identitas->kabupaten_kota);
        $identitas->provinsi = $request->input('provinsi', $identitas->provinsi);
        $identitas->kode_pos = $request->input('kode_pos', $identitas->kode_pos);
        $identitas->lintang = $request->input('lintang', $identitas->lintang);
        $identitas->bujur = $request->input('bujur', $identitas->bujur);

        $tempatTinggalList = RefDapodikHelper::getTempatTinggal();
        $identitas->tempat_tinggal_id = $request->input('tempat_tinggal_id', $identitas->tempat_tinggal_id);
        $identitas->tempat_tinggal_str = $tempatTinggalList[$identitas->tempat_tinggal_id] ?? $identitas->tempat_tinggal_str;

        $transportList = RefDapodikHelper::getTransportasi();
        $identitas->transportasi_id = $request->input('transportasi_id', $identitas->transportasi_id);
        $identitas->transportasi_str = $transportList[$identitas->transportasi_id] ?? $identitas->transportasi_str;

        // 3. Data Ayah Kandung
        $pendidikanList = RefDapodikHelper::getJenjangPendidikan();
        $pekerjaanList = RefDapodikHelper::getPekerjaan();
        $penghasilanList = RefDapodikHelper::getPenghasilan();

        $identitas->status_hidup_ayah = $request->input('status_hidup_ayah', $identitas->status_hidup_ayah ?? '1');
        $identitas->nama_ayah = $request->input('nama_ayah', $identitas->nama_ayah);
        $identitas->nik_ayah = $request->input('nik_ayah', $identitas->nik_ayah);
        $identitas->tahun_lahir_ayah = $request->input('tahun_lahir_ayah', $identitas->tahun_lahir_ayah);
        $identitas->pendidikan_ayah_id = $request->input('pendidikan_ayah_id', $identitas->pendidikan_ayah_id);
        $identitas->pendidikan_ayah_str = $pendidikanList[$identitas->pendidikan_ayah_id] ?? $identitas->pendidikan_ayah_str;
        $identitas->pekerjaan_ayah_id = $request->input('pekerjaan_ayah_id', $identitas->pekerjaan_ayah_id);
        $identitas->pekerjaan_ayah_str = $pekerjaanList[$identitas->pekerjaan_ayah_id] ?? $identitas->pekerjaan_ayah_str;
        $identitas->penghasilan_ayah_id = $request->input('penghasilan_ayah_id', $identitas->penghasilan_ayah_id);
        $identitas->penghasilan_ayah_str = $penghasilanList[$identitas->penghasilan_ayah_id] ?? $identitas->penghasilan_ayah_str;
        $identitas->kebutuhan_khusus_ayah_id = $request->input('kebutuhan_khusus_ayah_id', $identitas->kebutuhan_khusus_ayah_id ?? '0');
        $identitas->kebutuhan_khusus_ayah_str = $kebutuhanList[$identitas->kebutuhan_khusus_ayah_id] ?? 'Tidak ada';

        // 4. Data Ibu Kandung
        $identitas->status_hidup_ibu = $request->input('status_hidup_ibu', $identitas->status_hidup_ibu ?? '1');
        $identitas->nama_ibu = $request->input('nama_ibu', $identitas->nama_ibu);
        $identitas->nik_ibu = $request->input('nik_ibu', $identitas->nik_ibu);
        $identitas->tahun_lahir_ibu = $request->input('tahun_lahir_ibu', $identitas->tahun_lahir_ibu);
        $identitas->pendidikan_ibu_id = $request->input('pendidikan_ibu_id', $identitas->pendidikan_ibu_id);
        $identitas->pendidikan_ibu_str = $pendidikanList[$identitas->pendidikan_ibu_id] ?? $identitas->pendidikan_ibu_str;
        $identitas->pekerjaan_ibu_id = $request->input('pekerjaan_ibu_id', $identitas->pekerjaan_ibu_id);
        $identitas->pekerjaan_ibu_str = $pekerjaanList[$identitas->pekerjaan_ibu_id] ?? $identitas->pekerjaan_ibu_str;
        $identitas->penghasilan_ibu_id = $request->input('penghasilan_ibu_id', $identitas->penghasilan_ibu_id);
        $identitas->penghasilan_ibu_str = $penghasilanList[$identitas->penghasilan_ibu_id] ?? $identitas->penghasilan_ibu_str;
        $identitas->kebutuhan_khusus_ibu_id = $request->input('kebutuhan_khusus_ibu_id', $identitas->kebutuhan_khusus_ibu_id ?? '0');
        $identitas->kebutuhan_khusus_ibu_str = $kebutuhanList[$identitas->kebutuhan_khusus_ibu_id] ?? 'Tidak ada';

        // 5. Data Wali
        $identitas->mempunyai_wali = $request->boolean('mempunyai_wali');
        if ($identitas->mempunyai_wali) {
            $identitas->nama_wali = $request->input('nama_wali', $identitas->nama_wali);
            $identitas->nik_wali = $request->input('nik_wali', $identitas->nik_wali);
            $identitas->tahun_lahir_wali = $request->input('tahun_lahir_wali', $identitas->tahun_lahir_wali);
            $identitas->pendidikan_wali_id = $request->input('pendidikan_wali_id', $identitas->pendidikan_wali_id);
            $identitas->pendidikan_wali_str = $pendidikanList[$identitas->pendidikan_wali_id] ?? $identitas->pendidikan_wali_str;
            $identitas->pekerjaan_wali_id = $request->input('pekerjaan_wali_id', $identitas->pekerjaan_wali_id);
            $identitas->pekerjaan_wali_str = $pekerjaanList[$identitas->pekerjaan_wali_id] ?? $identitas->pekerjaan_wali_str;
            $identitas->penghasilan_wali_id = $request->input('penghasilan_wali_id', $identitas->penghasilan_wali_id);
            $identitas->penghasilan_wali_str = $penghasilanList[$identitas->penghasilan_wali_id] ?? $identitas->penghasilan_wali_str;
            $identitas->kebutuhan_khusus_wali_id = $request->input('kebutuhan_khusus_wali_id', $identitas->kebutuhan_khusus_wali_id ?? '0');
            $identitas->kebutuhan_khusus_wali_str = $kebutuhanList[$identitas->kebutuhan_khusus_wali_id] ?? 'Tidak ada';
        } else {
            $identitas->nama_wali = null;
            $identitas->nik_wali = null;
            $identitas->tahun_lahir_wali = null;
            $identitas->pendidikan_wali_id = null;
            $identitas->pendidikan_wali_str = null;
            $identitas->pekerjaan_wali_id = null;
            $identitas->pekerjaan_wali_str = null;
            $identitas->penghasilan_wali_id = null;
            $identitas->penghasilan_wali_str = null;
            $identitas->kebutuhan_khusus_wali_id = null;
            $identitas->kebutuhan_khusus_wali_str = null;
        }

        // 6. Kontak & Komunikasi
        $identitas->nomor_telepon_rumah = $request->input('nomor_telepon_rumah', $identitas->nomor_telepon_rumah);
        $identitas->nomor_telepon_seluler = $request->input('nomor_telepon_seluler', $identitas->nomor_telepon_seluler);
        $identitas->email = $request->input('email', $identitas->email);

        // 7. Riwayat Prestasi (Array)
        if ($request->has('riwayat_prestasi')) {
            $prestasiInput = $request->input('riwayat_prestasi');
            $cleanPrestasi = [];
            if (is_array($prestasiInput)) {
                foreach ($prestasiInput as $p) {
                    if (!empty($p['nama'])) {
                        $cleanPrestasi[] = [
                            'jenis' => $p['jenis'] ?? 'Lain-lain',
                            'tingkat' => $p['tingkat'] ?? 'Sekolah',
                            'nama' => trim($p['nama']),
                            'tahun' => $p['tahun'] ?? date('Y'),
                            'penyelenggara' => trim($p['penyelenggara'] ?? '-'),
                            'peringkat' => trim($p['peringkat'] ?? '-'),
                        ];
                    }
                }
            }
            $identitas->riwayat_prestasi = $cleanPrestasi;
        }

        // 8. Perlindungan Sosial (Array)
        if ($request->has('perlindungan_sosial')) {
            $sosialInput = $request->input('perlindungan_sosial');
            $cleanSosial = [];
            if (is_array($sosialInput)) {
                foreach ($sosialInput as $s) {
                    if (!empty($s['no_kartu'])) {
                        $cleanSosial[] = [
                            'jenis' => $s['jenis'] ?? 'Program Indonesia Pintar (PIP)',
                            'no_kartu' => trim($s['no_kartu']),
                            'nama_di_kartu' => trim($s['nama_di_kartu'] ?? $identitas->nama),
                            'tahun_mulai' => $s['tahun_mulai'] ?? date('Y'),
                            'tahun_selesai' => $s['tahun_selesai'] ?? null,
                        ];
                    }
                }
            }
            $identitas->perlindungan_sosial = $cleanSosial;
        }

        // 9. Registrasi Masuk
        $pendaftaranList = RefDapodikHelper::getJenisPendaftaran();
        $identitas->jenis_pendaftaran_id = $request->input('jenis_pendaftaran_id', $identitas->jenis_pendaftaran_id);
        $identitas->jenis_pendaftaran_str = $pendaftaranList[$identitas->jenis_pendaftaran_id] ?? $identitas->jenis_pendaftaran_str;
        $identitas->tanggal_masuk_sekolah = $request->input('tanggal_masuk_sekolah', $identitas->tanggal_masuk_sekolah);
        $identitas->program_keahlian = $request->input('program_keahlian', $identitas->program_keahlian);
        $identitas->sekolah_asal = $request->input('sekolah_asal', $identitas->sekolah_asal);
        $identitas->pernah_paud_formal = $request->boolean('pernah_paud_formal');
        $identitas->pernah_paud_non_formal = $request->boolean('pernah_paud_non_formal');

        // 10. Minat & Bakat
        $hobiList = RefDapodikHelper::getHobi();
        $identitas->hobi_id = $request->input('hobi_id', $identitas->hobi_id);
        $identitas->hobi_str = $hobiList[$identitas->hobi_id] ?? $identitas->hobi_str;

        $citaList = RefDapodikHelper::getCitaCita();
        $identitas->cita_cita_id = $request->input('cita_cita_id', $identitas->cita_cita_id);
        $identitas->cita_cita_str = $citaList[$identitas->cita_cita_id] ?? $identitas->cita_cita_str;

        // 11. Data Periodik Peserta Didik
        $identitas->tinggi_badan = $request->input('tinggi_badan', $identitas->tinggi_badan);
        $identitas->berat_badan = $request->input('berat_badan', $identitas->berat_badan);
        $identitas->lingkar_kepala = $request->input('lingkar_kepala', $identitas->lingkar_kepala);
        $identitas->jarak_rumah_sekolah = $request->input('jarak_rumah_sekolah', $identitas->jarak_rumah_sekolah);
        $identitas->jarak_rumah_sekolah_km = $request->input('jarak_rumah_sekolah_km', $identitas->jarak_rumah_sekolah_km);
        $identitas->waktu_tempuh_jam = $request->input('waktu_tempuh_jam', $identitas->waktu_tempuh_jam);
        $identitas->waktu_tempuh_menit = $request->input('waktu_tempuh_menit', $identitas->waktu_tempuh_menit);
        $identitas->jumlah_saudara_kandung = $request->input('jumlah_saudara_kandung', $identitas->jumlah_saudara_kandung);

        // Status konfirmasi menjadi 'perlu_perbaikan' (menunggu verifikasi kesiswaan jika siswa yang ubah)
        $identitas->status_konfirmasi = 'perlu_perbaikan';
        $identitas->dikonfirmasi_pada = now();
        $identitas->dikonfirmasi_oleh = $userName . ' (' . ucfirst($userRole) . ')';
        $identitas->catatan_siswa = $request->input('catatan_siswa', 'Siswa/Orang Tua mengajukan perubahan formulir identitas.');
        $identitas->terakhir_diubah_oleh = $userRole;

        $trackedColumns = [
            'nama' => 'Nama Lengkap',
            'jenis_kelamin' => 'Jenis Kelamin',
            'nik' => 'NIK Siswa',
            'no_kk' => 'Nomor Kartu Keluarga',
            'no_registrasi_akta_lahir' => 'No. Akta Kelahiran',
            'tempat_lahir' => 'Tempat Lahir',
            'tanggal_lahir' => 'Tanggal Lahir',
            'agama_id' => 'Agama',
            'alamat_jalan' => 'Alamat Jalan',
            'rt' => 'RT',
            'rw' => 'RW',
            'desa_kelurahan' => 'Desa / Kelurahan',
            'kecamatan' => 'Kecamatan',
            'kabupaten_kota' => 'Kabupaten / Kota',
            'provinsi' => 'Provinsi',
            'kode_pos' => 'Kode Pos',
            'tempat_tinggal_id' => 'Tempat Tinggal',
            'transportasi_id' => 'Transportasi',
            'nomor_telepon_rumah' => 'Nomor Telepon Rumah',
            'nomor_telepon_seluler' => 'No. HP / WhatsApp',
            'email' => 'Email Siswa',
            'nama_ayah' => 'Nama Ayah Kandung',
            'nik_ayah' => 'NIK Ayah',
            'pendidikan_ayah_id' => 'Pendidikan Ayah',
            'pekerjaan_ayah_id' => 'Pekerjaan Ayah',
            'penghasilan_ayah_id' => 'Penghasilan Ayah',
            'nama_ibu' => 'Nama Ibu Kandung',
            'nik_ibu' => 'NIK Ibu',
            'pendidikan_ibu_id' => 'Pendidikan Ibu',
            'pekerjaan_ibu_id' => 'Pekerjaan Ibu',
            'penghasilan_ibu_id' => 'Penghasilan Ibu',
            'nama_wali' => 'Nama Wali',
            'nik_wali' => 'NIK Wali',
            'nama_bank' => 'Nama Bank SimPel',
            'no_rekening' => 'Nomor Rekening Bank',
            'sekolah_asal' => 'Sekolah Asal',
            'jenis_pendaftaran_id' => 'Jenis Pendaftaran',
            'tanggal_masuk_sekolah' => 'Tanggal Masuk Sekolah',
            'program_keahlian' => 'Program/Kompetensi Keahlian',
            'sekolah_asal' => 'Sekolah Asal',
            'hobi_id' => 'Hobi',
            'cita_cita_id' => 'Cita-cita',
            'tinggi_badan' => 'Tinggi Badan',
            'berat_badan' => 'Berat Badan',
            'lingkar_kepala' => 'Lingkar Kepala',
            'jarak_rumah_sekolah' => 'Jarak Rumah ke Sekolah',
            'jarak_rumah_sekolah_km' => 'Jarak Rumah dalam Kilometer',
            'waktu_tempuh_jam' => 'Waktu Tempuh (Jam)',
            'waktu_tempuh_menit' => 'Waktu Tempuh (Menit)',
            'jumlah_saudara_kandung' => 'Jumlah Saudara Kandung',
        ];

        $hasMeaningfulChanges = false;
        foreach ($trackedColumns as $col => $colLabel) {
            $oldVal = $oldSnapshot[$col] ?? null;
            $newVal = $identitas->{$col} ?? null;

            if ($this->hasMeaningfulDifference($oldVal, $newVal)) {
                $hasMeaningfulChanges = true;
                break;
            }
        }

        if (!$hasMeaningfulChanges) {
            return back()->with('error', 'Tidak ada perubahan yang bermakna. Perubahan yang hanya berbeda huruf besar/kecil, spasi, atau format serupa tidak akan diterima.');
        }

        $identitas->save();

        // -----------------------------------------------------------------
        // OTOMATIS CATAT PERUBAHAN KE TABEL `siswa_usulan_perubahan`
        // agar muncul di dashboard kesiswaan (kesiswaan/peserta-didik?tab=usulan)
        // -----------------------------------------------------------------
        $totalUsulanCreated = 0;
        $batchId = (string) \Illuminate\Support\Str::uuid();
        foreach ($trackedColumns as $col => $colLabel) {
            $oldVal = $oldSnapshot[$col] ?? null;
            $newVal = $identitas->{$col} ?? null;

            if ($this->hasMeaningfulDifference($oldVal, $newVal)) {
                $oldValForRecord = $this->displayValue($oldVal);
                $newValForRecord = $this->displayValue($newVal);

                // Update atau buat usulan baru
                SiswaUsulanPerubahan::create([
                    'peserta_didik_id' => $pd->peserta_didik_id,
                    'batch_id' => $batchId,
                    'kolom_perubahan' => $col,
                    'nilai_lama' => $oldValForRecord,
                    'nilai_baru' => $newValForRecord,
                    'alasan' => $request->input('catatan_siswa', "Pembaruan isian formulir {$colLabel} oleh {$userName}"),
                    'status' => 'menunggu',
                    'created_by' => $userName,
                ]);
                $totalUsulanCreated++;
            }
        }

        if ($totalUsulanCreated > 0) {
            // Notifikasi ke peserta didik & wali: pengajuan terkirim
            $this->notifyStudent(
                $pd->peserta_didik_id,
                'Pengajuan Usulan Data Terkirim',
                "Pengajuan perubahan data Anda ({$totalUsulanCreated} butir) telah terkirim dan menunggu verifikasi Tim Kesiswaan.",
                'info',
                'fas fa-paper-plane'
            );

            // Notifikasi ke Tim Kesiswaan/Admin yang berhak: ada pengajuan baru
            $actorId = null;
            if (is_array($actorUser)) {
                $actorId = $actorUser['pengguna_id'] ?? null;
            } elseif (!empty($actorUser)) {
                $actorId = $actorUser->pengguna_id ?? null;
            }

            $this->notifyKesiswaanAdmins(
                'Usulan Baru: ' . $pd->nama,
                "{$pd->nama} (NISN: {$pd->nisn}) mengajukan {$totalUsulanCreated} butir perubahan data identitas. Menunggu verifikasi.",
                'warning',
                'fas fa-file-pen',
                $actorId,
                (string) $pd->peserta_didik_id
            );
        }

        if (class_exists(AdminAktivitas::class)) {
            AdminAktivitas::record(
                "Pengajuan Usulan Revisi Identitas Siswa: {$pd->nama} (NISN: {$pd->nisn})",
                'Kesiswaan',
                "Tercatat {$totalUsulanCreated} butir perubahan data menunggu verifikasi kesiswaan.",
                'info'
            );
        }

        return back()->with('success', 'Formulir identitas berhasil disimpan! ' .
            ($totalUsulanCreated > 0
                ? "Terdapat {$totalUsulanCreated} butir perubahan data yang telah diteruskan ke Tim Kesiswaan untuk diverifikasi & di-input ke Dapodik."
                : 'Data identitas Anda tersimpan rapi & aman.'));
    }
}
