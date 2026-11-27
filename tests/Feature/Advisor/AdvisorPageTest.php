<?php

use App\Models\AdvisorChat;
use App\Models\User;
use Tests\TestCase;

uses(TestCase::class);

/*
 * /advisor: off by default, GitHub sign-in required, and a user sees only
 * their own chats.
 */

it('is off by default: the page, the chat API and the nav entry are all absent', function () {
    expect(config('advisor.enabled'))->toBeFalse();

    $user = User::factory()->create();
    $chat = AdvisorChat::factory()->for($user)->create();

    $this->get('/advisor')->assertNotFound();
    $this->actingAs($user)->get('/advisor/'.$chat->thread_id)->assertNotFound();
    $this->actingAs($user)->getJson('/fancy-chat/threads/'.$chat->thread_id.'/snapshot')->assertNotFound();
    $this->actingAs($user)->postJson('/fancy-chat/threads/'.$chat->thread_id.'/messages', ['parts' => []])->assertNotFound();

    $this->get('/')->assertInertia(fn ($page) => $page->where('advisor', null));
});

it('ships off in the committed config and in .env.example', function () {
    $config = file_get_contents(config_path('advisor.php'));
    expect($config)->toContain("env('ADVISOR_ENABLED', false)")
        ->and(file_get_contents(base_path('.env.example')))->toContain('ADVISOR_ENABLED=false');
});

describe('when enabled', function () {
    beforeEach(fn () => config()->set('advisor.enabled', true));

    it('shows a signed-out visitor a GitHub sign-in prompt and no chat', function () {
        $this->get('/advisor')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Advisor/Index')
                ->where('signedIn', false)
                ->where('signInUrl', '/advisor/sign-in')
                ->where('chats', [])
                ->where('activeChat', null));
    });

    it('signs in through the existing GitHub login and comes back to the advisor', function () {
        $this->get('/advisor/sign-in')
            ->assertRedirect(route('auth.github'))
            ->assertSessionHas('url.intended', '/advisor');
    });

    it('requires sign-in to start a chat or open one', function () {
        $chat = AdvisorChat::factory()->create();

        $this->post('/advisor/chats')->assertRedirect('/login');
        $this->get('/advisor/'.$chat->thread_id)->assertRedirect('/login');
        $this->getJson('/fancy-chat/threads/'.$chat->thread_id.'/snapshot')->assertUnauthorized();
    });

    it('lists only the signed-in user’s own chats', function () {
        $me = User::factory()->create();
        $mine = AdvisorChat::factory()->for($me)->create(['title' => 'My shop']);
        AdvisorChat::factory()->create(['title' => 'Someone else']);

        $this->actingAs($me)
            ->get('/advisor')
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('signedIn', true)
                ->has('chats', 1)
                ->where('chats.0.threadId', $mine->thread_id)
                ->where('chats.0.title', 'My shop')
                ->where('limits.messagesPerDay', 30)
                ->where('limits.remainingToday', 30)
                ->where('limits.turnsPerChat', 20));
    });

    it('starts a new chat for the user and opens it', function () {
        $me = User::factory()->create();

        $response = $this->actingAs($me)->post('/advisor/chats');

        $chat = AdvisorChat::query()->sole();
        expect($chat->user_id)->toBe($me->id)->and($chat->thread_id)->toStartWith('adv_');
        $response->assertRedirect('/advisor/'.$chat->thread_id);

        $this->actingAs($me)->get('/advisor/'.$chat->thread_id)
            ->assertOk()
            ->assertInertia(fn ($page) => $page->where('activeChat.threadId', $chat->thread_id));
    });

    it('never opens another user’s chat, on the page or through the chat API', function () {
        $me = User::factory()->create();
        $theirs = AdvisorChat::factory()->create();

        $this->actingAs($me)->get('/advisor/'.$theirs->thread_id)->assertNotFound();
        $this->actingAs($me)->getJson('/fancy-chat/threads/'.$theirs->thread_id.'/snapshot')->assertNotFound();
        $this->actingAs($me)->getJson('/fancy-chat/threads/'.$theirs->thread_id.'/events/poll?after=0&wait=0')->assertNotFound();
        $this->actingAs($me)->postJson('/fancy-chat/threads/'.$theirs->thread_id.'/messages', ['parts' => [['id' => 'p1', 'kind' => 'text', 'format' => 'plain', 'text' => 'hi']]])->assertNotFound();
    });

    it('puts the advisor in the nav', function () {
        $this->get('/')->assertInertia(fn ($page) => $page
            ->where('advisor.name', 'Package advisor')
            ->where('advisor.href', '/advisor'));
    });
});
