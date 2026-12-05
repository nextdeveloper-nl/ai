<?php

namespace NextDeveloper\AI\Tests\Services\Llm;

use NextDeveloper\AI\Services\Llm\LlmProxyService;
use PHPUnit\Framework\TestCase;

class ContextOverflowFallbackTest extends TestCase
{
    public function test_it_recognises_context_length_errors(): void
    {
        $this->assertTrue(LlmProxyService::isContextOverflow(
            'model "qwen3-30b-a3b" rejected the request: This model\'s maximum context length is 8192 tokens. However, you requested 0 output tokens and your prompt contains at least 8193 input tokens'
        ));
        $this->assertTrue(LlmProxyService::isContextOverflow('prompt is too long: 210000 tokens > 200000 maximum'));
        $this->assertTrue(LlmProxyService::isContextOverflow('Please reduce the length of the messages.'));
    }

    public function test_other_caller_mistakes_are_not_context_errors(): void
    {
        $this->assertFalse(LlmProxyService::isContextOverflow('Invalid value for temperature'));
        $this->assertFalse(LlmProxyService::isContextOverflow(null));
    }
}
