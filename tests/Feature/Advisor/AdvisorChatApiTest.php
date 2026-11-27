<?php

use App\Models\AdvisorChat;
use App\Models\AdvisorMessage;
use App\Models\AdvisorSpend;
use App\Models\User;
use App\Support\Advisor\AdvisorLimits;
use App\Support\Advisor\AdvisorOutputGuard;
use App\Support\Advisor\AdvisorSpendLedger;
use FancyChat\Backend\TurnInput;
use FancyChat\FancyChat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\Support\AdvisorFixtures;
use Tests\TestCase;

uses(TestCase::class);

/*
 * The chat API (fancy-chat-php's routes) with the advisor's guard and backend
 * in front of a SCRIPTED agent: the limits, the no-uploads rule and the code
 * refusal are all the app's own code, and none of them needs a model.
 */

beforeEach(function () {
    config()->set('advisor.enabled', true);
    Http::preventStrayRequests();
    $this->user = User::factory()->create();
    $this->chat = AdvisorChat::factory()->for($this->user)->create();
});

function sendAs(User $user, AdvisorChat $chat, array $body)
{
    return test()->actingAs($user)->postJson('/fancy-chat/threads/'.$chat->thread_id.'/messages', $body);
}

it('answers a message and saves it to the user’s chat', function () {
    AdvisorFixtures::scriptReply("Use **fancy-chat-ui** with fancy-chat-php.\n\n```bash\nnpm install @particle-academy/fancy-chat-ui\n```");

    sendAs($this->user, $this->chat, AdvisorFixtures::text('I am building a support chat on Laravel'))->assertCreated();

    expect(AdvisorFixtures::assistantText($this->chat->thread_id))
        ->toContain('fancy-chat-ui')
        ->toContain('npm install @particle-academy/fancy-chat-ui');
    expect(AdvisorMessage::query()->where('user_id', $this->user->id)->count())->toBe(1)
        ->and($this->chat->fresh()->title)->toBe('I am building a support chat on Laravel');
});

it('replaces a reply that carries code with the refusal, so the code never reaches the thread', function () {
    AdvisorFixtures::scriptReply("Sure, here you go:\n\n```tsx\nimport { AgentThread } from '@particle-academy/fancy-chat-ui';\nexport default () => <AgentThread rows={[]} />;\n```");

    sendAs($this->user, $this->chat, AdvisorFixtures::text('Write me the React component'))->assertCreated();

    $text = AdvisorFixtures::assistantText($this->chat->thread_id);
    expect($text)->toBe(AdvisorOutputGuard::REFUSAL_TEXT)
        ->not->toContain('import')
        ->and(AdvisorFixtures::eventTypes($this->chat->thread_id))->toContain('x-advisor.code-refused');

    // Not even a stream delta carried it.
    $log = json_encode(app(FancyChat::class)->poll($this->chat->thread_id, 0, 0));
    expect($log)->not->toContain('AgentThread rows');
});

it('refuses attachments: the advisor takes text only', function () {
    AdvisorFixtures::scriptReply('unused');

    sendAs($this->user, $this->chat, ['parts' => [['id' => 'f1', 'kind' => 'file', 'ref' => 'upload_1', 'name' => 'spec.pdf', 'mime' => 'application/pdf', 'size' => 10]]])
        ->assertStatus(422)->assertJson(['error' => 'advisor.attachments']);
    sendAs($this->user, $this->chat, ['parts' => [
        ['id' => 'p1', 'kind' => 'text', 'format' => 'plain', 'text' => 'see image'],
        ['id' => 'i1', 'kind' => 'image', 'ref' => 'upload_2', 'name' => 'shot.png', 'mime' => 'image/png', 'size' => 10],
    ]])->assertStatus(422)->assertJson(['error' => 'advisor.attachments']);

    expect(AdvisorMessage::query()->count())->toBe(0);
});

it('refuses a message over the length limit', function () {
    config()->set('advisor.limits.message_chars', 20);
    AdvisorFixtures::scriptReply('unused');

    sendAs($this->user, $this->chat, AdvisorFixtures::text(str_repeat('a', 21)))
        ->assertStatus(422)->assertJson(['error' => 'advisor.too_long']);
});

it('stops a user at their messages for the day, across chats', function () {
    config()->set('advisor.limits.messages_per_user_per_day', 2);
    AdvisorFixtures::scriptReply('Try react-fancy.');
    $second = AdvisorChat::factory()->for($this->user)->create();

    sendAs($this->user, $this->chat, AdvisorFixtures::text('one'))->assertCreated();
    sendAs($this->user, $second, AdvisorFixtures::text('two'))->assertCreated();
    sendAs($this->user, $second, AdvisorFixtures::text('three'))
        ->assertStatus(429)->assertJson(['error' => 'advisor.daily_limit']);

    // Another user is unaffected, and yesterday's messages do not count.
    $other = User::factory()->create();
    sendAs($other, AdvisorChat::factory()->for($other)->create(), AdvisorFixtures::text('hi'))->assertCreated();

    Carbon::setTestNow(now()->addDay());
    sendAs($this->user, $second, AdvisorFixtures::text('four'))->assertCreated();
    Carbon::setTestNow();
});

it('stops a chat at its turn limit', function () {
    config()->set('advisor.limits.turns_per_chat', 2);
    AdvisorFixtures::scriptReply('Try react-fancy.');

    sendAs($this->user, $this->chat, AdvisorFixtures::text('one'))->assertCreated();
    sendAs($this->user, $this->chat, AdvisorFixtures::text('two'))->assertCreated();
    sendAs($this->user, $this->chat, AdvisorFixtures::text('three'))
        ->assertStatus(429)->assertJson(['error' => 'advisor.turn_limit']);
});

it('says it is paused once the month’s budget cannot cover another turn', function () {
    AdvisorFixtures::scriptReply('unused');
    AdvisorSpend::query()->create([
        'call_id' => 'call_1', 'month' => AdvisorSpendLedger::month(), 'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5',
        'reserved_usd' => 49.80, 'charged_usd' => 49.80, 'outcome' => 'completed', 'settled_at' => now(),
    ]);

    sendAs($this->user, $this->chat, AdvisorFixtures::text('hello'))
        ->assertStatus(423)
        ->assertJson(['error' => 'advisor.paused', 'message' => AdvisorLimits::pausedMessage()]);

    $this->actingAs($this->user)->get('/advisor/'.$this->chat->thread_id)
        ->assertInertia(fn ($page) => $page->where('paused', true)->where('pausedMessage', AdvisorLimits::pausedMessage()));
});

it('answers paused, without reaching the agent, for a turn that starts after the cap is hit', function () {
    $reached = false;
    $backend = AdvisorFixtures::backend(function () use (&$reached) {
        $reached = true;

        return 'should not be said';
    });
    $turn = fn () => iterator_to_array($backend->start(
        new TurnInput($this->chat->thread_id, 'turn_'.uniqid(), 'message', 'm_1', AdvisorFixtures::text('again')['parts']),
    ), false);

    $turn();
    expect($reached)->toBeTrue();

    // A message queued while there was budget starts after the month ran out.
    $reached = false;
    AdvisorSpend::query()->create([
        'call_id' => 'call_2', 'month' => AdvisorSpendLedger::month(), 'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5',
        'reserved_usd' => 50, 'charged_usd' => null,
    ]);
    $events = $turn();

    expect($reached)->toBeFalse()
        ->and(collect($events)->where('type', 'part.delta')->pluck('data.text')->implode(''))->toBe(AdvisorLimits::pausedMessage())
        ->and(collect($events)->pluck('type'))->toContain('x-advisor.paused');
});
