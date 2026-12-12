<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** docs/agent/erd.dbml phải khớp tên bảng, cột với CSDL sau migration (không so kiểu, ràng buộc). */
class ErdSyncTest extends TestCase
{
    use RefreshDatabase;

    /** Bảng của framework và gói, không vẽ trong ERD. */
    private const EXCLUDED = [
        'migrations', 'sessions', 'jobs', 'failed_jobs', 'job_batches',
        'cache', 'cache_locks', 'password_reset_tokens',
    ];

    public function test_erd_khop_csdl(): void
    {
        $erd = $this->parseErd();
        $db = [];
        foreach (Schema::getTableListing(Schema::getConnection()->getDatabaseName(), false) as $table) {
            if (! in_array($table, self::EXCLUDED, true) && ! str_starts_with($table, 'oauth_')) {
                $db[$table] = Schema::getColumnListing($table);
            }
        }

        $errors = [];
        foreach ($erd as $table => $cols) {
            if (! isset($db[$table])) {
                $errors[] = "bảng $table có trong erd.dbml nhưng không có trong CSDL";

                continue;
            }
            foreach (array_diff($cols, $db[$table]) as $c) {
                $errors[] = "$table.$c có trong erd.dbml nhưng không có trong CSDL";
            }
            foreach (array_diff($db[$table], $cols) as $c) {
                $errors[] = "$table.$c có trong CSDL nhưng thiếu trong erd.dbml";
            }
        }
        foreach (array_diff(array_keys($db), array_keys($erd)) as $t) {
            $errors[] = "bảng $t có trong CSDL nhưng thiếu trong erd.dbml (hoặc thêm vào EXCLUDED nếu là bảng framework)";
        }

        $this->assertSame([], $errors, "erd.dbml lệch CSDL:\n".implode("\n", $errors));
    }

    /** @return array<string, list<string>> bảng => cột */
    private function parseErd(): array
    {
        $tables = [];
        $current = null;
        $depth = 0;
        foreach (file(base_path('docs/agent/erd.dbml')) as $line) {
            $line = preg_replace('#//.*$#', '', rtrim($line));
            if ($current === null) {
                if (preg_match('/^Table\s+(\w+)/', $line, $m)) {
                    $current = $m[1];
                    $tables[$current] = [];
                    $depth = 1;
                }

                continue;
            }
            if ($depth === 1 && preg_match('/^\s*(\w+)\s+\S/', $line, $m) && ! in_array($m[1], ['Indexes'], true)) {
                $tables[$current][] = $m[1];
            }
            $depth += substr_count($line, '{') - substr_count($line, '}');
            if ($depth <= 0) {
                $current = null;
            }
        }

        return $tables;
    }
}
