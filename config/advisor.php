<?php

/*
|--------------------------------------------------------------------------
| The package advisor chat (/advisor)
|--------------------------------------------------------------------------
|
| A Fancy chat agent that suggests kit packages for a visitor's project. Spec
| and owner rulings: .ai/plans/showcase-package-advisor-chat.md in the envelope.
|
| OFF by default and must stay off in production until the lab test passes:
| a push to main is a production deploy, and this switch is the only thing
| between that push and a paid model answering the public.
|
| Every limit is a setting (owner rule). The defaults are the owner's.
|
*/

return [

    'enabled' => (bool) env('ADVISOR_ENABLED', false),

    /* The Prism Harness named agent the advisor runs as, and its one mode. */
    'agent' => 'advisor',
    'mode' => 'advise',

    'provider' => env('ADVISOR_PROVIDER', 'anthropic'),
    'model' => env('ADVISOR_MODEL', 'claude-sonnet-5-5'),

    'title' => [
        'enabled' => (bool) env('ADVISOR_TITLE_ENABLED', true),
        'model' => env('ADVISOR_TITLE_MODEL', 'claude-haiku-5-5'),
        'output_tokens' => (int) env('ADVISOR_TITLE_OUTPUT_TOKENS', 64),
        'budget_usd' => (float) env('ADVISOR_TITLE_BUDGET_USD', 0.001),
        'timeout_seconds' => (int) env('ADVISOR_TITLE_TIMEOUT_SECONDS', 10),
        'words' => (int) env('ADVISOR_TITLE_WORDS', 3),
        'max_chars' => (int) env('ADVISOR_TITLE_MAX_CHARS', 80),
    ],

    'handoff' => [
        // Below the chat contract's part limit, including UTF-8 bytes.
        'max_bytes' => (int) env('ADVISOR_HANDOFF_MAX_BYTES', 16384),
    ],

    /*
     * Passed to the provider unchanged (Prism's Anthropic map sends `effort`
     * as output_config.effort). A chat about packages needs little thinking,
     * and thinking tokens are billed as output.
     */
    'provider_options' => [
        'effort' => env('ADVISOR_EFFORT', 'low'),
    ],

    'limits' => [
        /* Across ALL users, per calendar month (UTC). Reached: the chat says it is paused. */
        'monthly_budget_usd' => (float) env('ADVISOR_MONTHLY_BUDGET_USD', 50),

        /* Messages one user may send per day (UTC), across all their chats. Retries count. */
        'messages_per_user_per_day' => (int) env('ADVISOR_MESSAGES_PER_DAY', 30),

        /* Messages (turns) per chat. A user starts a new chat after this. */
        'turns_per_chat' => (int) env('ADVISOR_TURNS_PER_CHAT', 20),

        /* Characters in one message. */
        'message_chars' => (int) env('ADVISOR_MESSAGE_CHARS', 2000),

        /*
         * The hard cap on ONE turn's spend, enforced by Harness before every model
         * call. The chat pauses when what is left of the month cannot cover one
         * more turn at this cap, so the monthly budget is never crossed.
         */
        'turn_budget_usd' => (float) env('ADVISOR_TURN_BUDGET_USD', 0.50),

        /* Output tokens per model call (thinking included). */
        'output_tokens_per_call' => (int) env('ADVISOR_OUTPUT_TOKENS', 2048),

        /* Model calls per turn (each tool round trip is one). */
        'steps_per_turn' => (int) env('ADVISOR_STEPS_PER_TURN', 8),

        /* Characters of one registry tool result handed to the model. */
        'tool_result_chars' => (int) env('ADVISOR_TOOL_RESULT_CHARS', 12000),
    ],

    /*
     * Trusted prices, USD per million tokens, keyed provider => model. Harness
     * guesses no price: a model missing here refuses every call
     * (`budget_unpriced`). Checked 2026-11-27 against Anthropic's published
     * first-party rates for claude-sonnet-5-5 ($2 input, $10 output, $0.10
     * cache read; cache write priced at the 5-minute rate, 1.25x input).
     * `toolOverheadTokens` bounds the system prompt the provider adds when tools
     * are offered; it is deliberately generous.
     */
    'pricing' => [
        'anthropic' => [
            // Official Haiku5.5 rates, checked2026-12-17. Titles are <=2000
            // characters; longer configured inputs retain the priced tier too.
            'claude-haiku-5-5' => [
                'inputPerMTok' => 0.10,
                'outputPerMTok' => 0.50,
                'cacheWritePerMTok' => 0.125,
                'cacheReadPerMTok' => 0.01,
                'toolOverheadTokens' => 0,
                'tiers' => [[
                    'aboveInputTokens' => 100000,
                    'inputPerMTok' => 0.50,
                    'outputPerMTok' => 2.50,
                    'cacheWritePerMTok' => 0.625,
                    'cacheReadPerMTok' => 0.05,
                ]],
            ],
            'claude-sonnet-5-5' => [
                'inputPerMTok' => 2.0,
                'outputPerMTok' => 10.0,
                'cacheWritePerMTok' => 2.5,
                'cacheReadPerMTok' => 0.10,
                'toolOverheadTokens' => 1000,
            ],
        ],
    ],

    /*
     * The ONLY code a reply may carry: one install command per line. Anything
     * else that reads as code is refused by App\Support\Advisor\AdvisorOutputGuard
     * and replaced with a refusal. Each entry is a regex matched against a whole
     * line (an optional leading `$ ` prompt is allowed).
     */
    'install_commands' => [
        '/^npm (install|i|add)( -[DE]| --save-dev)?( (@[a-z0-9][a-z0-9._-]*\/)?[a-z0-9][a-z0-9._-]*(@[\w.^~<>=*-]+)?)+$/',
        '/^npx fancy-cli(@latest)? add( node)?( [a-z0-9][a-z0-9._\/-]*)+$/',
        '/^(pnpm|yarn|bun) add( -D)?( (@[a-z0-9][a-z0-9._-]*\/)?[a-z0-9][a-z0-9._-]*(@[\w.^~<>=*-]+)?)+$/',
        '/^composer require( --dev)?( [a-z0-9][a-z0-9._-]*\/[a-z0-9][a-z0-9._-]*(:("[^"`$\\\\]+"|\'[^\'`$\\\\]+\'|[\w.^~<>=*|-]+))?)+$/',
        '/^(pip install|uv add)( [a-z0-9][a-z0-9._-]*(\[[a-z0-9,_-]+\])?([=<>~!]=?[\w.*]+)?)+$/',
    ],

];
