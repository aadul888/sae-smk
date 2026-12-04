<?php

namespace Tests\Unit;

use App\Support\SqlDumpNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Regresi: dump SQL yang diimpor manual sering memuat DEFAULT berupa fungsi
 * TANPA tanda kurung (mis. `DEFAULT curdate()`) yang ditolak MySQL 8.x dengan
 * galat 1064. Ketika impor berhenti di situ, `ALTER TABLE ... AUTO_INCREMENT`
 * di akhir dump tak jalan sehingga kolom id kehilangan AUTO_INCREMENT dan
 * aplikasi gagal insert dengan error 1364 ("Field 'id' doesn't have a default").
 */
class SqlDumpNormalizerTest extends TestCase
{
    /**
     * @param non-empty-string $in
     */
    #[DataProvider('defaultExpressions')]
    public function test_default_functions_are_wrapped(string $in, string $want): void
    {
        $this->assertSame($want, SqlDumpNormalizer::normalize($in));
    }

    public static function defaultExpressions(): array
    {
        return [
            'curdate tanpa kurung' => [
                '`request_date` date NOT NULL DEFAULT curdate()',
                '`request_date` date NOT NULL DEFAULT (curdate())',
            ],
            'CURRENT_DATE bare' => [
                '`c` date NOT NULL DEFAULT CURRENT_DATE',
                '`c` date NOT NULL DEFAULT (CURRENT_DATE)',
            ],
            'CURRENT_TIMESTAMP + ON UPDATE tetap utuh' => [
                '`c` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP',
                '`c` timestamp DEFAULT (CURRENT_TIMESTAMP) ON UPDATE CURRENT_TIMESTAMP',
            ],
            'presisi CURRENT_TIMESTAMP(6) dipertahankan' => [
                '`c` timestamp NULL DEFAULT CURRENT_TIMESTAMP(6)',
                '`c` timestamp NULL DEFAULT (CURRENT_TIMESTAMP(6))',
            ],
            'sudah ber-kurung tidak diubah' => [
                '`c` date NOT NULL DEFAULT (curdate())',
                '`c` date NOT NULL DEFAULT (curdate())',
            ],
            'literal dan NULL tidak disentuh' => [
                "`c` int DEFAULT 0, `d` date DEFAULT NULL, `e` varchar(30) DEFAULT 'x'",
                "`c` int DEFAULT 0, `d` date DEFAULT NULL, `e` varchar(30) DEFAULT 'x'",
            ],
        ];
    }
}
