<?php

namespace Tests\Feature;

use App\Models\PesertaDidikMeta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class PesertaDidikDownloadFotoTest extends TestCase
{
    public function test_guest_cannot_download_foto(): void
    {
        $response = $this->get('/dashboard/manajemen-data/peserta-didik-aktif/test-id/download-foto');
        $this->assertTrue(in_array($response->getStatusCode(), [302, 401, 403]));
    }

    public function test_admin_gets_404_if_foto_not_found(): void
    {
        $sessionUser = [
            'id'          => 'admin-test',
            'pengguna_id' => 'admin-test',
            'username'    => 'admin',
            'nama'        => 'Administrator Test',
            'role'        => 'admin',
        ];

        // Buat atau pastikan peserta didik dummy ada
        $pdId = 'test-pd-no-foto-' . uniqid();
        DB::table('peserta_didik')->insert([
            'peserta_didik_id' => $pdId,
            'nama'             => 'Siswa Uji Coba',
            'nisn'             => '1234567890',
            'jenis_kelamin'    => 'L',
        ]);

        try {
            $response = $this->withSession(['user' => $sessionUser])
                ->get('/dashboard/manajemen-data/peserta-didik-aktif/' . $pdId . '/download-foto');

            $response->assertStatus(404);
        } finally {
            DB::table('peserta_didik')->where('peserta_didik_id', $pdId)->delete();
        }
    }

    public function test_admin_can_download_existing_foto(): void
    {
        $sessionUser = [
            'id'          => 'admin-test',
            'pengguna_id' => 'admin-test',
            'username'    => 'admin',
            'nama'        => 'Administrator Test',
            'role'        => 'admin',
        ];

        $pdId = 'test-pd-with-foto-' . uniqid();
        $nisn = '9988776655';
        $nama = 'Budi Santoso';

        DB::table('peserta_didik')->insert([
            'peserta_didik_id' => $pdId,
            'nama'             => $nama,
            'nisn'             => $nisn,
            'jenis_kelamin'    => 'L',
        ]);

        // Siapkan dummy file gambar di storage
        $relPath = 'assets/peserta-didik/foto/test_' . $nisn . '.png';
        $fullPath = storage_path('app/public/' . $relPath);
        File::ensureDirectoryExists(dirname($fullPath));
        File::put($fullPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        PesertaDidikMeta::create([
            'peserta_didik_id' => $pdId,
            'nisn'             => $nisn,
            'foto_path'        => $relPath,
            'foto_size'        => 68,
            'foto_width'       => 1,
            'foto_height'      => 1,
        ]);

        try {
            $response = $this->withSession(['user' => $sessionUser])
                ->get('/dashboard/manajemen-data/peserta-didik-aktif/' . $pdId . '/download-foto');

            $response->assertStatus(200);
            $response->assertHeader('content-type', 'image/png');
            $this->assertStringContainsString('Pasfoto_' . $nisn . '_Budi_Santoso.png', $response->headers->get('content-disposition'));
        } finally {
            DB::table('peserta_didik')->where('peserta_didik_id', $pdId)->delete();
            PesertaDidikMeta::where('peserta_didik_id', $pdId)->delete();
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }
    }

    public function test_bulk_download_404_when_no_foto_available(): void
    {
        $sessionUser = [
            'id'          => 'admin-test',
            'pengguna_id' => 'admin-test',
            'username'    => 'admin',
            'nama'        => 'Administrator Test',
            'role'        => 'admin',
        ];

        $response = $this->withSession(['user' => $sessionUser])
            ->get('/dashboard/manajemen-data/peserta-didik-aktif/download-foto-masal?rombel=__rombel_kosong_' . uniqid());

        $response->assertStatus(404);
    }

    public function test_bulk_download_jpg_red_background_ratio_3x4(): void
    {
        $sessionUser = [
            'id'          => 'admin-test',
            'pengguna_id' => 'admin-test',
            'username'    => 'admin',
            'nama'        => 'Administrator Test',
            'role'        => 'admin',
        ];

        $pdId = 'test-pd-jpg-' . uniqid();
        $nisn = '5566778899';
        $rombel = 'Kelas JPG ' . uniqid();

        DB::table('peserta_didik')->insert([
            'peserta_didik_id' => $pdId,
            'nama'             => 'Andi Wijaya',
            'nisn'             => $nisn,
            'nama_rombel'      => $rombel,
            'jenis_kelamin'    => 'L',
        ]);

        // Sumber PNG transparan 40x40 (kotak) untuk menguji pad ke rasio 3:4.
        $relPath = 'assets/peserta-didik/foto/test_jpg_' . $nisn . '.png';
        $fullPath = storage_path('app/public/' . $relPath);
        File::ensureDirectoryExists(dirname($fullPath));
        $src = imagecreatetruecolor(40, 40);
        imagealphablending($src, false);
        imagesavealpha($src, true);
        imagefilledrectangle($src, 0, 0, 39, 39, imagecolorallocatealpha($src, 0, 0, 0, 127));
        imagepng($src, $fullPath);
        imagedestroy($src);

        PesertaDidikMeta::create([
            'peserta_didik_id' => $pdId,
            'nisn'             => $nisn,
            'foto_path'        => $relPath,
            'foto_size'        => filesize($fullPath),
            'foto_width'       => 40,
            'foto_height'      => 40,
        ]);

        try {
            $response = $this->withSession(['user' => $sessionUser])
                ->get('/dashboard/manajemen-data/peserta-didik-aktif/download-foto-masal?format=jpg&rombel=' . urlencode($rombel));

            $response->assertStatus(200);
            $response->assertHeader('content-type', 'application/zip');

            $downloaded = $response->getFile()->getPathname();
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($downloaded) === true);
            $this->assertSame(1, $zip->numFiles);
            $this->assertSame($nisn . '.jpg', $zip->getNameIndex(0));

            $binary = $zip->getFromIndex(0);
            $zip->close();

            $this->assertSame("\xFF\xD8", substr($binary, 0, 2));

            $size = getimagesizefromstring($binary);
            $this->assertNotFalse($size);
            $this->assertEqualsWithDelta(0.75, $size[0] / $size[1], 0.01);
        } finally {
            DB::table('peserta_didik')->where('peserta_didik_id', $pdId)->delete();
            PesertaDidikMeta::where('peserta_didik_id', $pdId)->delete();
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }
    }

    public function test_bulk_download_returns_zip_with_available_fotos(): void
    {
        $sessionUser = [
            'id'          => 'admin-test',
            'pengguna_id' => 'admin-test',
            'username'    => 'admin',
            'nama'        => 'Administrator Test',
            'role'        => 'admin',
        ];

        $pdId = 'test-pd-bulk-' . uniqid();
        $nisn = '1122334455';
        $rombel = 'Kelas Uji ' . uniqid();

        DB::table('peserta_didik')->insert([
            'peserta_didik_id' => $pdId,
            'nama'             => 'Siti Aminah',
            'nisn'             => $nisn,
            'nama_rombel'      => $rombel,
            'jenis_kelamin'    => 'P',
        ]);

        $relPath = 'assets/peserta-didik/foto/test_bulk_' . $nisn . '.png';
        $fullPath = storage_path('app/public/' . $relPath);
        File::ensureDirectoryExists(dirname($fullPath));
        File::put($fullPath, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='));

        PesertaDidikMeta::create([
            'peserta_didik_id' => $pdId,
            'nisn'             => $nisn,
            'foto_path'        => $relPath,
            'foto_size'        => 68,
            'foto_width'       => 1,
            'foto_height'      => 1,
        ]);

        $downloaded = null;
        try {
            $response = $this->withSession(['user' => $sessionUser])
                ->get('/dashboard/manajemen-data/peserta-didik-aktif/download-foto-masal?rombel=' . urlencode($rombel));

            $response->assertStatus(200);
            $response->assertHeader('content-type', 'application/zip');

            $downloaded = $response->getFile()->getPathname();
            $zip = new \ZipArchive();
            $this->assertTrue($zip->open($downloaded) === true);
            $this->assertSame(1, $zip->numFiles);
            $this->assertSame($nisn . '.png', $zip->getNameIndex(0));
            $zip->close();
        } finally {
            DB::table('peserta_didik')->where('peserta_didik_id', $pdId)->delete();
            PesertaDidikMeta::where('peserta_didik_id', $pdId)->delete();
            if (File::exists($fullPath)) {
                File::delete($fullPath);
            }
        }
    }
}