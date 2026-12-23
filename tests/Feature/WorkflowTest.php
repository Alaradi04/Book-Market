<?php

declare(strict_types=1);

namespace BookLoop\Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;

require_once __DIR__ . '/DatabaseTestCase.php';

final class WorkflowTest extends DatabaseTestCase
{
    public static function scenarios(): array
    {
        return [
            'core' => ['core', 12],
            'accounts' => ['auth', 42],
            'inventory' => ['books', 40],
            'marketplace' => ['marketplace', 50],
            'favorites' => ['favorites', 20],
            'administration' => ['admin', 38],
            'multipart uploads' => ['images', 30],
        ];
    }

    #[DataProvider('scenarios')]
    public function testWorkflow(string $name, int $checks): void
    {
        // Each script owns its session, CLI workers and, for uploads, HTTP server.
        $process = proc_open([PHP_BINARY, "tests/$name.php"], [
            1 => ['pipe', 'w'], 2 => ['redirect', 1],
        ], $pipes, dirname(__DIR__, 2));
        self::assertIsResource($process);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        self::assertSame(0, proc_close($process), $output);
        self::assertSame($checks, preg_match_all('/^PASS /m', $output), $output);
        self::assertDoesNotMatchRegularExpression('/PHP (Warning|Notice|Deprecated|Fatal error):/', $output);
    }
}
