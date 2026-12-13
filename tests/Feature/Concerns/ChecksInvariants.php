<?php

namespace Tests\Feature\Concerns;

use Illuminate\Support\Facades\DB;
use Throwable;

trait ChecksInvariants
{
    /**
     * Run every labeled query in tools/invariants.sql.
     *
     * @return array<string, list<object>> Query label => violating rows (empty when clean).
     */
    protected function runInvariants(): array
    {
        $path = base_path('tools/invariants.sql');

        $this->assertFileExists($path, "File invarian tidak ditemukan: {$path}");

        $parts = preg_split('/--\s*name:\s*/', (string) file_get_contents($path));

        $this->assertGreaterThan(1, count($parts), 'tools/invariants.sql harus berisi query berlabel -- name:.');

        $violations = [];

        foreach (array_slice($parts, 1) as $part) {
            $lines = explode("\n", $part);
            $label = trim((string) array_shift($lines));
            $query = trim(implode("\n", $lines), " ;\n\r");

            try {
                $rows = DB::select($query);
            } catch (Throwable $e) {
                $this->fail("Query invarian '{$label}' gagal: ".$e->getMessage());
            }

            if ($rows !== []) {
                $violations[$label] = array_values($rows);
            }
        }

        return $violations;
    }

    protected function assertInvariantsClean(): void
    {
        $violations = $this->runInvariants();

        if ($violations === []) {
            $this->assertSame([], $violations, 'Invarian bersih (0 baris).');

            return;
        }

        $summary = collect($violations)
            ->map(fn (array $rows, string $label): string => "{$label} (".count($rows).' baris) '.json_encode($rows[0]))
            ->implode(', ');

        $this->assertSame([], $violations, 'Invarian tidak terpenuhi: '.$summary.'.');
    }
}
