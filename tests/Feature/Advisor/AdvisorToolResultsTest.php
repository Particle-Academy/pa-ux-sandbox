<?php

use App\Mcp\Tools\InstallInstructions;
use App\Mcp\Tools\SearchBackendPackages;
use App\Mcp\Tools\SearchComponents;
use App\Mcp\Tools\SearchNodes;
use App\Mcp\Tools\StartProject;
use App\Models\AdvisorChat;
use App\Models\User;
use App\Support\Advisor\AdvisorOutputGuard;
use App\Support\Advisor\AdvisorTools;
use Illuminate\Support\Facades\Http;
use Laravel\Mcp\Request as McpRequest;
use Laravel\Mcp\Response as McpResponse;
use Prism\Harness\PrismHarness;
use Prism\Prism\Enums\FinishReason;
use Prism\Prism\Facades\Prism;
use Prism\Prism\Testing\TextResponseFake;
use Prism\Prism\Testing\TextStepFake;
use Prism\Prism\ValueObjects\Messages\ToolResultMessage;
use Prism\Prism\ValueObjects\Meta;
use Prism\Prism\ValueObjects\ToolCall;
use Prism\Prism\ValueObjects\ToolResult;
use Prism\Prism\ValueObjects\Usage;
use Tests\Support\AdvisorFixtures;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    config()->set('advisor.enabled', true);
    config()->set('advisor.title.enabled', false);
    config()->set('advisor.limits.tool_result_chars', 100000);
    Http::preventStrayRequests();
});

it('removes nested imports from advisor installs while keeping the public MCP response complete', function () {
    $args = ['name' => 'chat-thread'];
    $public = app()->call([app(InstallInstructions::class), 'handle'], ['request' => new McpRequest($args)]);
    $publicData = json_decode((string) $public->content(), true, flags: JSON_THROW_ON_ERROR);
    expect($publicData['npm_path']['import'])->toContain('import { ChatThread }')
        ->and($publicData['vendor_path']['import'])->toContain('import { ChatThread }');

    $advisor = json_decode(app(AdvisorTools::class)->run(InstallInstructions::class, $args), true, flags: JSON_THROW_ON_ERROR);
    expect($advisor['npm_path'])->not->toHaveKey('import')
        ->and($advisor['vendor_path'])->not->toHaveKey('import')
        ->and($advisor['npm_path']['install'])->toBe($publicData['npm_path']['install'])
        ->and($advisor['vendor_path']['install'])->toBe($publicData['vendor_path']['install'])
        ->and($advisor['docs'])->toBe($publicData['docs'])
        ->and($advisor['component'])->toBe('chat-thread')
        ->and($advisor['package'])->toBe('react-fancy');
    Http::assertNothingSent();
});

it('removes nested code fields and code-bearing descriptions without losing safe metadata or list order', function () {
    $tool = Mockery::mock(InstallInstructions::class);
    $tool->shouldReceive('handle')->once()->andReturn(McpResponse::json([
        'component' => 'chat-thread',
        'items' => [
            ['name' => 'unsafe', 'code' => 'class UnsafeAdvisorExample {}', 'description' => 'import { UnsafeAdvisorExample } from "unsafe";'],
            ['name' => 'safe', 'description' => 'Chat messages for a support inbox.', 'docs' => '/packages/react-fancy/chat-thread'],
        ],
        'metadata' => ['Import' => 'do not expose', 'source_code' => '<?php echo "unsafe";', 'example' => ['code' => 'const unsafe = 1;']],
        'install' => ['npm install @particle-academy/react-fancy', 'composer require particle-academy/fancy-chat-php'],
        'count' => 2,
        'optional' => null,
    ]));
    app()->instance(InstallInstructions::class, $tool);

    $value = json_decode(app(AdvisorTools::class)->run(InstallInstructions::class, ['name' => 'chat-thread']), true, flags: JSON_THROW_ON_ERROR);
    expect($value['items'])->toBe([
        ['name' => 'unsafe'],
        ['name' => 'safe', 'description' => 'Chat messages for a support inbox.', 'docs' => '/packages/react-fancy/chat-thread'],
    ])->and($value['metadata'])->toBe([])
        ->and($value['count'])->toBe(2)
        ->and($value)->toHaveKey('optional', null)
        ->and($value['install'])->toBe(['npm install @particle-academy/react-fancy', 'composer require particle-academy/fancy-chat-php']);
});

it('keeps every advisor registry tool usable with code-free scalar content', function (string $class, array $args, string $expected) {
    $result = app(AdvisorTools::class)->run($class, $args);
    expect($result)->toContain($expected);
    $values = json_decode($result, true, flags: JSON_THROW_ON_ERROR);
    $guard = AdvisorOutputGuard::fromConfig();
    $walk = function (mixed $value) use (&$walk, $guard): void {
        if (is_array($value)) {
            foreach ($value as $child) {
                $walk($child);
            }
        } elseif (is_string($value)) {
            expect($guard->violation($value))->toBeNull();
        }
    };
    $walk($values);
    Http::assertNothingSent();
})->with([
    'start' => [StartProject::class, ['backend' => 'php'], 'laravel-fms'],
    'components' => [SearchComponents::class, ['query' => 'chat'], 'chat-thread'],
    'backend' => [SearchBackendPackages::class, ['query' => 'feature', 'stack' => 'php'], 'laravel-fms'],
    'nodes' => [SearchNodes::class, ['query' => 'approval'], 'approval'],
    'installs' => [InstallInstructions::class, ['name' => 'chat-thread'], 'npm install @particle-academy/react-fancy'],
]);

it('removes source before applying the existing result character limit', function () {
    config()->set('advisor.limits.tool_result_chars', 60);
    $tool = Mockery::mock(InstallInstructions::class);
    $tool->shouldReceive('handle')->once()->andReturn(McpResponse::json([
        'code' => str_repeat('const UnsafeAdvisorExample = 1;', 20),
        'install' => 'npm install safe-package',
    ]));
    app()->instance(InstallInstructions::class, $tool);

    $text = app(AdvisorTools::class)->run(InstallInstructions::class, ['name' => 'chat-thread']);
    expect(json_decode($text, true, flags: JSON_THROW_ON_ERROR))->toBe(['install' => 'npm install safe-package'])
        ->and(mb_strlen($text))->toBeLessThanOrEqual(60);
});

it('fails closed rather than emitting a non-JSON registry source payload', function () {
    $tool = Mockery::mock(InstallInstructions::class);
    $tool->shouldReceive('handle')->once()->andReturn(McpResponse::text('import { UnsafeAdvisorExample } from "unsafe";'));
    app()->instance(InstallInstructions::class, $tool);

    expect(app(AdvisorTools::class)->run(InstallInstructions::class, ['name' => 'chat-thread']))
        ->toBe('The registry lookup failed. Tell the visitor you could not look that up right now.');
    Http::assertNothingSent();
});

it('persists and replays only the filtered registry tool result through the real chat and Harness', function () {
    $output = app(AdvisorTools::class)->run(InstallInstructions::class, ['name' => 'chat-thread']);
    $call = new ToolCall('advisor-install', 'install_instructions', ['name' => 'chat-thread']);
    $result = new ToolResult('advisor-install', 'install_instructions', ['name' => 'chat-thread'], $output);
    $reply = 'Use ChatThread. npm install @particle-academy/react-fancy';
    $step = fn (string $text) => TextStepFake::make()->withText($text)->withFinishReason(FinishReason::Stop)
        ->withUsage(new Usage(900, 40))->withMeta(new Meta('fake', 'claude-sonnet-5-5'));
    $fake = Prism::fake([
        TextResponseFake::make()->withSteps(collect([
            TextStepFake::make()->withToolCalls([$call])->withToolResults([$result])->withFinishReason(FinishReason::ToolCalls)
                ->withUsage(new Usage(1000, 80))->withMeta(new Meta('fake', 'claude-sonnet-5-5')),
        ]))->withToolCalls([$call])->withToolResults([$result])->withFinishReason(FinishReason::ToolCalls)
            ->withUsage(new Usage(1000, 80))->withMeta(new Meta('fake', 'claude-sonnet-5-5')),
        TextResponseFake::make()->withSteps(collect([$step($reply)]))->withText($reply)->withFinishReason(FinishReason::Stop)
            ->withUsage(new Usage(900, 40))->withMeta(new Meta('fake', 'claude-sonnet-5-5')),
        TextResponseFake::make()->withSteps(collect([$step('See /packages/react-fancy/chat-thread.')]))
            ->withText('See /packages/react-fancy/chat-thread.')->withFinishReason(FinishReason::Stop)
            ->withUsage(new Usage(900, 40))->withMeta(new Meta('fake', 'claude-sonnet-5-5')),
    ]);
    $user = User::factory()->create();
    $chat = AdvisorChat::factory()->for($user)->create();
    $send = fn (string $text) => $this->actingAs($user)
        ->postJson('/fancy-chat/threads/'.$chat->thread_id.'/messages', AdvisorFixtures::text($text))->assertCreated();
    $send('Which chat component fits?');
    $events = app(FancyChat\FancyChat::class)->poll($chat->thread_id, 0, 0)['events'];
    $outputs = array_values(array_filter($events, fn ($event) => $event['type'] === 'tool.result'));
    expect($outputs)->toHaveCount(1)
        ->and($outputs[0]['data']['output'])->toContain('npm install @particle-academy/react-fancy')->not->toContain('import ');
    $session = app(PrismHarness::class)->forAgent('advisor')->session($user, 'advisor-'.$chat->thread_id);
    $stored = collect(iterator_to_array($session->thread()->messages(), false));
    expect($stored->filter(fn ($message) => $message instanceof ToolResultMessage))->toHaveCount(1);
    $history = json_encode($stored->map(fn ($message) => $message->toArray())->all(), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    expect($history)->toContain('npm install @particle-academy/react-fancy')->not->toContain('import { ChatThread }');
    $send('Where are its docs?');
    $fake->assertRequest(function (array $requests) {
        expect($requests)->toHaveCount(3);
        $replay = json_encode(array_map(fn ($message) => $message->toArray(), $requests[2]->messages()), JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        expect($replay)->toContain('npm install @particle-academy/react-fancy')->not->toContain('import { ChatThread }');
    });
    Http::assertNothingSent();
});
