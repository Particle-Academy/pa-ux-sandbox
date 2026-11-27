<?php

use Tests\TestCase;

uses(TestCase::class);

/*
 * No test may reach a paid model provider. phpunit.xml forces every provider
 * key empty (in $_ENV and $_SERVER); this fails if one stops being blanked,
 * and if the advisor's switch leaks on into the suite.
 */

it('runs the suite with every model provider key empty', function () {
    foreach (['anthropic', 'openai', 'gemini', 'mistral', 'groq', 'xai', 'deepseek', 'openrouter', 'perplexity'] as $provider) {
        expect((string) config("prism.providers.{$provider}.api_key"))->toBe('', "prism {$provider} key is set in tests");
    }
    foreach (['anthropic', 'azure', 'cohere', 'deepseek', 'gemini', 'groq', 'mistral', 'openai', 'xai'] as $provider) {
        if (config()->has("ai.providers.{$provider}.key")) {
            expect((string) config("ai.providers.{$provider}.key"))->toBe('', "laravel/ai {$provider} key is set in tests");
        }
    }
});

it('blanks the keys in phpunit.xml for both $_ENV and $_SERVER', function () {
    $xml = file_get_contents(base_path('phpunit.xml'));

    foreach (['ANTHROPIC_API_KEY', 'OPENAI_API_KEY', 'GEMINI_API_KEY'] as $key) {
        expect($xml)->toContain('<env name="'.$key.'" value="" force="true"/>')
            ->toContain('<server name="'.$key.'" value="" force="true"/>');
    }
});

it('runs the suite with the advisor off unless a test turns it on', function () {
    expect(config('advisor.enabled'))->toBeFalse();
});
