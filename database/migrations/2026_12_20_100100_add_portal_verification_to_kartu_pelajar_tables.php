<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom verifikasi portal peserta didik untuk modul Kartu Pelajar:
 * - kartu_pelajar_pembayaran: bukti pembayaran (QRIS/e-wallet) & hasil verifikasi admin.
 * - kartu_pelajar_request: sumber request, foto usulan portal & hasil verifikasi admin.
 *
 * Kontrak lama status_pembayaran (belum_bayar|lunas) dan status_cetak tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('kartu_pelajar_pembayaran')) {
            Schema::table('kartu_pelajar_pembayaran', function (Blueprint $table) {
                if (!Schema::hasColumn('kartu_pelajar_pembayaran', 'metode_detail')) {
                    $table->string('metode_detail', 100)->nullable()->after('metode_pembayaran');
                }
                if (!Schema::hasColumn('kartu_pelajar_pembayaran', 'bukti_pembayaran_path')) {
                    $table->string('bukti_pembayaran_path', 255)->nullable()->after('metode_detail');
                }
                if (!Schema::hasColumn('kartu_pelajar_pembayaran', 'status_verifikasi_pembayaran')) {
                    $table->string('status_verifikasi_pembayaran', 30)
                        ->default('belum_upload')
                        ->after('bukti_pembayaran_path');
                }
                if (!Schema::hasColumn('kartu_pelajar_pembayaran', 'catatan_verifikasi')) {
                    $table->text('catatan_verifikasi')->nullable()->after('status_verifikasi_pembayaran');
                }
                if (!Schema::hasColumn('kartu_pelajar_pembayaran', 'diverifikasi_oleh')) {
                    $table->string('diverifikasi_oleh', 100)->nullable()->after('catatan_verifikasi');
                }
                if (!Schema::hasColumn('kartu_pelajar_pembayaran', 'diverifikasi_at')) {
                    $table->dateTime('diverifikasi_at')->nullable()->after('diverifikasi_oleh');
                }
            });
        }

        if (Schema::hasTable('kartu_pelajar_request')) {
            Schema::table('kartu_pelajar_request', function (Blueprint $table) {
                if (!Schema::hasColumn('kartu_pelajar_request', 'sumber_request')) {
                    $table->string('sumber_request', 30)->default('admin')->after('diminta_oleh');
                }
                if (!Schema::hasColumn('kartu_pelajar_request', 'foto_usulan_path')) {
                    $table->string('foto_usulan_path', 255)->nullable()->after('sumber_request');
                }
                if (!Schema::hasColumn('kartu_pelajar_request', 'foto_usulan_status')) {
                    $table->string('foto_usulan_status', 30)->default('tidak_ada')->after('foto_usulan_path');
                }
                if (!Schema::hasColumn('kartu_pelajar_request', 'foto_usulan_catatan')) {
                    $table->text('foto_usulan_catatan')->nullable()->after('foto_usulan_status');
                }
                if (!Schema::hasColumn('kartu_pelajar_request', 'foto_usulan_diverifikasi_oleh')) {
                    $table->string('foto_usulan_diverifikasi_oleh', 100)->nullable()->after('foto_usulan_catatan');
                }
                if (!Schema::hasColumn('kartu_pelajar_request', 'foto_usulan_diverifikasi_at')) {
                    $table->dateTime('foto_usulan_diverifikasi_at')->nullable()->after('foto_usulan_diverifikasi_oleh');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kartu_pelajar_pembayaran')) {
            Schema::table('kartu_pelajar_pembayaran', function (Blueprint $table) {
                foreach ([
                    'diverifikasi_at',
                    'diverifikasi_oleh',
                    'catatan_verifikasi',
                    'status_verifikasi_pembayaran',
                    'bukti_pembayaran_path',
                    'metode_detail',
                ] as $col) {
                    if (Schema::hasColumn('kartu_pelajar_pembayaran', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('kartu_pelajar_request')) {
            Schema::table('kartu_pelajar_request', function (Blueprint $table) {
                foreach ([
                    'foto_usulan_diverifikasi_at',
                    'foto_usulan_diverifikasi_oleh',
                    'foto_usulan_catatan',
                    'foto_usulan_status',
                    'foto_usulan_path',
                    'sumber_request',
                ] as $col) {
                    if (Schema::hasColumn('kartu_pelajar_request', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
