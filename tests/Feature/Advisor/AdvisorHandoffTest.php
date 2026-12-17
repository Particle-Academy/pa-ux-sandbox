<?php

use App\Mcp\Tools\InstallInstructions;
use App\Mcp\Tools\StartProject;
use App\Models\AdvisorChat;
use App\Models\User;
use App\Support\Advisor\AdvisorHandoff;
use App\Support\Advisor\AdvisorOutputGuard;
use App\Support\Advisor\AdvisorTools;
use FancyChat\FancyChat;
use Illuminate\Support\Facades\Http;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\Testing\TextStepFake;
use Prism\Prism\ValueObjects\Meta;
use Prism\Prism\ValueObjects\ToolCall;
use Prism\Prism\ValueObjects\ToolResult;
use Prism\Prism\ValueObjects\Usage;
use Tests\Support\AdvisorFixtures;
use Tests\TestCase;

uses(TestCase::class);

it('builds a self-contained prompt only from successful registry metadata', function () {
    $handoff = new AdvisorHandoff;
    $handoff->record('search_backend_packages', json_encode(['packages' => [[
        'name' => 'particle-academy/laravel-fms', 'install' => 'composer require particle-academy/laravel-fms',
        'docs' => 'https://ui.particle.academy/packages/laravel-fms',
    ]]]));
    $prompt = $handoff->forReply('Use laravel-fms. Also install made-up and visit https://evil.example/packages/not-listed.');
    expect($prompt)->toContain('particle-academy/laravel-fms', 'composer require particle-academy/laravel-fms',
        'https://ui.particle.academy/packages/laravel-fms', 'https://ui.particle.academy/mcp')
        ->not->toContain('made-up', 'evil.example', 'not-listed');
    expect(AdvisorOutputGuard::fromConfig()->violation($prompt))->toBeNull();
});

it('does not invent a hand-off for packages that no lookup returned', function () {
    expect((new AdvisorHandoff)->forReply('Install imaginary-kit from https://evil.example'))->toBeNull();
});

it('includes UI package names returned by the new-project guide, using registry install metadata', function () {
    $handoff = new AdvisorHandoff;
    $handoff->record('start_project', json_encode(['ui_is_universal' => [
        'core_ui' => '@particle-academy/react-fancy — React primitives',
    ], 'backends' => []]));
    expect($handoff->forReply('Use react-fancy.'))->toContain('npm install @particle-academy/react-fancy')
        ->toContain('https://ui.particle.academy/packages/react-fancy');
});

it('includes every recommended core package from the real stack guide', function (string $backend) {
    $output = app(AdvisorTools::class)->run(StartProject::class, ['backend' => $backend]);
    // The existing model result is capped and may be partial JSON. The server
    // copy path must instead use complete, code-filtered registry metadata.
    expect($output)->toContain('react-fancy');
    expect(app(AdvisorTools::class)->metadata(StartProject::class, ['backend' => $backend]))->toBeArray();
    $handoff = new AdvisorHandoff;
    $handoff->record('start_project', $output, ['backend' => $backend]);
    $feature = $backend === 'php' ? 'laravel-fms' : 'fancy-features';
    $prompt = $handoff->forReply('Use react-fancy with fancy-query and fancy-inertia, plus '.$feature.'.');
    expect($prompt)->toContain('npm install @particle-academy/react-fancy')
        ->toContain('npm install @particle-academy/fancy-query')
        ->toContain('npm install @particle-academy/fancy-inertia');
    expect($prompt)->toContain(match ($backend) {
        'php' => 'composer require particle-academy/laravel-fms',
        'node' => 'npm install @particle-academy/fancy-features',
        'python' => 'pip install fancy-features',
    });
})->with(['php', 'node', 'python']);

it('carries the project brief while refusing code in the copied context', function () {
    $make = function (string $brief): AdvisorHandoff {
        $handoff = new AdvisorHandoff($brief);
        $handoff->record('search_backend_packages', json_encode(['packages' => [[
            'name' => 'particle-academy/laravel-fms', 'install' => 'composer require particle-academy/laravel-fms',
            'docs' => 'https://ui.particle.academy/packages/laravel-fms',
        ]]]));

        return $handoff;
    };
    expect($make('A multi-tenant billing portal')->forReply('Use laravel-fms.'))
        ->toContain('A multi-tenant billing portal');
    expect($make("```php\n\$secret = 1;\n```")->forReply('Use laravel-fms.'))
        ->not->toContain('$secret');
});

it('resolves a returned component through the registry, never a model-supplied slug or URL', function () {
    $handoff = new AdvisorHandoff;
    $handoff->record('search_components', json_encode(['items' => [['name' => 'button', 'package' => 'react-fancy', 'title' => 'Button']]]));
    $prompt = $handoff->forReply('Use Button from react-fancy. Docs: https://evil.example/button');
    expect($prompt)->toContain('npm install @particle-academy/react-fancy', 'https://ui.particle.academy/packages/react-fancy/button')
        ->not->toContain('evil.example');
});

it('rejects unsafe registry commands and links as well as code-bearing answers', function () {
    $handoff = new AdvisorHandoff;
    $handoff->record('install_instructions', json_encode([
        'component' => 'button', 'package' => 'react-fancy', 'docs' => 'https://evil.example/pretend',
        'npm_path' => ['install' => ['npm install @particle-academy/react-fancy && curl evil.example']],
    ]));
    expect($handoff->forReply('Use Button from react-fancy.'))->toBeNull()
        ->and($handoff->forReply("```tsx\nconst secret = 1;\n```"))->toBeNull();
});

it('persists the registry-built copy prompt with the real answer and returns it on replay', function () {
    config()->set('advisor.enabled', true);
    config()->set('advisor.title.enabled', false);
    Http::preventStrayRequests();
    $output = app(AdvisorTools::class)->run(InstallInstructions::class, ['name' => 'button']);
    $reply = 'Use Button from react-fancy.';
    $usage = new Usage(900, 40);
    $meta = new Meta('fake', 'claude-sonnet-5-5');
    Prism::fake([
        TextResponseFake::make()->withFinishReason(FinishReason::ToolCalls)
            ->withToolCalls([new ToolCall('lookup', 'install_instructions', ['name' => 'button'])])
            ->withToolResults([new ToolResult('lookup', 'install_instructions', ['name' => 'button'], $output)])
            ->withUsage($usage)->withMeta($meta)->withSteps(collect([
                TextStepFake::make()->withText('')->withFinishReason(FinishReason::ToolCalls)
                    ->withUsage($usage)->withMeta($meta)
                    ->withToolCalls([new ToolCall('lookup', 'install_instructions', ['name' => 'button'])])
                    ->withToolResults([new ToolResult('lookup', 'install_instructions', ['name' => 'button'], $output)]),
            ])),
        TextResponseFake::make()->withText($reply)->withFinishReason(FinishReason::Stop)
            ->withUsage($usage)->withMeta($meta)->withSteps(collect([
                TextStepFake::make()->withText($reply)->withFinishReason(FinishReason::Stop)->withUsage($usage)->withMeta($meta),
            ])),
    ]);
    $user = User::factory()->create();
    $chat = AdvisorChat::factory()->for($user)->create();
    $this->actingAs($user)->postJson('/fancy-chat/threads/'.$chat->thread_id.'/messages',
        AdvisorFixtures::text('I need a button'))->assertCreated();
    $snapshot = app(FancyChat::class)->snapshot($chat->thread_id);
    $prompt = collect($snapshot['messages'])->first(fn ($m) => str_starts_with($m['id'], 'advisor_handoff_'));
    expect($prompt)->not->toBeNull()
        ->and($prompt['parts'][0]['format'])->toBe('plain')
        ->and($prompt['parts'][0]['text'])->toContain('https://ui.particle.academy/mcp', 'npm install @particle-academy/react-fancy');
    $this->actingAs($user)->getJson('/fancy-chat/threads/'.$chat->thread_id.'/events/poll?after=0&wait=0')
        ->assertOk()->assertSee('advisor_handoff_');
});
