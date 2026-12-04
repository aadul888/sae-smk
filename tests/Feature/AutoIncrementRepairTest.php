<?php

namespace Tests\Feature;

use App\Support\AutoIncrementRepair;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Regresi: impor dump SQL yang berhenti di tengah (mis. karena `DEFAULT curdate()`
 * tanpa kurung) tidak menjalankan ALTER AUTO_INCREMENT terakhir, sehingga kolom
 * `id` kehilangan AUTO_INCREMENT dan INSERT gagal dengan error 1364.
 */
class AutoIncrementRepairTest extends TestCase
{
    private string $table = '_sae_probe_ai';

    protected function tearDown(): void
    {
        DB::statement("DROP TABLE IF EXISTS `{$this->table}`");
        parent::tearDown();
    }

    public function test_missing_auto_increment_is_restored(): void
    {
        DB::statement("DROP TABLE IF EXISTS `{$this->table}`");
        DB::statement(
            "CREATE TABLE `{$this->table}` "
            . '(id bigint unsigned NOT NULL, judul varchar(50), PRIMARY KEY (id)) ENGINE=InnoDB'
        );

        $before = DB::selectOne("SHOW COLUMNS FROM `{$this->table}` WHERE Field='id'");
        $this->assertStringNotContainsString('auto_increment', strtolower((string) $before->Extra));

        AutoIncrementRepair::ensureAll();

        $after = DB::selectOne("SHOW COLUMNS FROM `{$this->table}` WHERE Field='id'");
        $this->assertStringContainsString('auto_increment', strtolower((string) $after->Extra));

        // INSERT tanpa menyebut id harus sukses setelah diperbaiki.
        DB::table($this->table)->insert(['judul' => 'uji']);
        $this->assertSame(1, (int) DB::table($this->table)->max('id'));
    }
}
