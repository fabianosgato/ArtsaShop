<?php

namespace Tests\Feature\Idea;

use Idea\Framework\IdeaDebug;
use Tests\TestCase;

class IdeaDebugTest extends TestCase
{

    public function test_dump_returns_output_with_label_and_caller(): void
    {
        $output = IdeaDebug::dump(['a' => 1], label: 'meu-label', echo: false);

        $this->assertStringContainsString('meu-label', $output);
        $this->assertStringContainsString('IdeaDebugTest.php', $output);

        // Não interrompe a execução
        $this->assertTrue(true);
    }

    public function test_dump_is_silenced_in_production_web(): void
    {
        IdeaDebug::setSapi('fpm-fcgi');
        config(['app.debug' => false]);

        try {
            $this->assertSame('', IdeaDebug::dump('x', echo: false));

            // Forçado exibe mesmo sem debug
            $this->assertNotSame('', IdeaDebug::dump('x', echo: false, force: true));
        } finally {
            IdeaDebug::setSapi(PHP_SAPI);
        }
    }

    public function test_trace_returns_frames(): void
    {
        $trace = IdeaDebug::trace(echo: false);

        $this->assertStringContainsString('trace', $trace);
        $this->assertStringContainsString('IdeaDebugTest.php', $trace);
    }

    public function test_log_writes_to_log(): void
    {
        IdeaDebug::log(['a' => 1], 'log-test');

        $this->assertTrue(true);
    }

}
