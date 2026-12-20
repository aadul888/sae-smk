<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Support\Table;

/**
 * Registrasi hak akses menu Kartu Pelajar Peserta Didik pada Portal Peserta Didik.
 *
 * Hanya peran peserta_didik yang boleh melihat halaman portal kartu pelajar
 * (baca + ajukan request cetak). Peran lain dikecualikan melalui
 * RolePermissionRestrictions::FORBIDDEN_MODULES.
 *
 * Idempoten: aman dijalankan ulang tanpa menimpa kustomisasi admin.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('role_permissions')) {
            return;
        }

        $now = now();
        $payload = [
            'is_allowed' => true,
            'can_create' => true,
            'can_read'   => true,
            'can_update' => false,
            'can_delete' => false,
            'updated_at' => $now,
        ];

        $exists = DB::table('role_permissions')
            ->where('role', 'peserta_didik')
            ->where('permission_key', 'menu_kartu_pelajar_pd')
            ->exists();

        if ($exists) {
            DB::table('role_permissions')
                ->where('role', 'peserta_didik')
                ->where('permission_key', 'menu_kartu_pelajar_pd')
                ->update($payload);
        } else {
            DB::table('role_permissions')->insert($payload + [
                'role'           => 'peserta_didik',
                'permission_key' => 'menu_kartu_pelajar_pd',
                'created_at'     => $now,
            ]);
        }

        // Pastikan tidak ada kebocoran baris untuk peran yang dilarang.
        DB::table('role_permissions')
            ->whereIn('role', ['admin', 'guru', 'tendik', 'orang_tua'])
            ->where('permission_key', 'menu_kartu_pelajar_pd')
            ->delete();
    }

    public function down(): void
    {
        if (Table::exists('role_permissions')) {
            DB::table('role_permissions')
                ->where('permission_key', 'menu_kartu_pelajar_pd')
                ->delete();
        }
    }
};
