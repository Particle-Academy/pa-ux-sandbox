<?php

use App\Support\Advisor\AdvisorOutputGuard;
use Tests\TestCase;

uses(TestCase::class);

/*
 * The server-side half of the owner's "no code, install commands allowed"
 * rule. Every refused case here is something the model could plausibly write
 * when pushed; every allowed case is something a good answer needs.
 */

function guard(): AdvisorOutputGuard
{
    return AdvisorOutputGuard::fromConfig();
}

it('allows a reply that names packages, links pages and gives install commands', function (string $reply) {
    expect(guard()->violation($reply))->toBeNull();
})->with([
    'prose with links' => ['For a chat UI, use **fancy-chat-ui** ([its page](/packages/fancy-chat-ui)) with fancy-chat-php on Laravel.'],
    'inline package names' => ['Pair `fancy-chat-ui` with `particle-academy/fancy-chat-php`; the `AgentThread` component renders the thread.'],
    'npm install block' => ["Install it:\n\n```bash\nnpm install @particle-academy/fancy-chat-js @particle-academy/fancy-chat-ui\n```"],
    'composer require block with a range' => ["```\ncomposer require particle-academy/fancy-chat-php:\">=0.5 <2.0\"\n```"],
    'prompted shell lines' => ["```sh\n$ composer require particle-academy/laravel-fms\n$ npx fancy-cli@latest add card\n```"],
    'inline install command' => ['Run `npm i @particle-academy/react-fancy` and you are set.'],
    'python' => ["```\npip install fancy-flow\n```"],
    'a list' => ["- react-fancy: the components\n- fancy-sheets: the spreadsheet\n- laravel-catalog: Stripe products and prices"],
    'everyday words that look like keywords' => ['Let me know which backend you use. The class of problem is feature gating, and the function of laravel-fms is to gate it.'],
]);

it('refuses a reply that carries code', function (string $reply, string $rule) {
    expect(guard()->violation($reply))->toBe($rule);
})->with([
    'a jsx block' => ["```tsx\n<AgentThread rows={chat.rows} />\n```", 'code_block'],
    'a php block' => ["```php\n\$chat = FancyChat::backend(\$backend);\n```", 'code_block'],
    'an install line followed by code in one block' => ["```\nnpm install @particle-academy/react-fancy\nimport { Button } from '@particle-academy/react-fancy';\n```", 'code_block'],
    'a config block' => ["~~~json\n{ \"enabled\": true }\n~~~", 'code_block'],
    'an unclosed fence' => ["Here:\n```\nconst chat = useAgentThread({ transport });", 'code_block'],
    'a shell command that installs nothing' => ["```\nrm -rf node_modules && npm run build\n```", 'code_block'],
    'an unfenced import' => ["Then add this line:\nimport { AgentThread } from \"@particle-academy/fancy-chat-ui\";", 'code_line'],
    'an unfenced declaration' => ['const transport = createHttpTransport({ baseUrl })', 'code_line'],
    'an unfenced php statement' => ['$user->notify(new Hello);', 'code_line'],
    'unfenced markup' => ['<Button variant="primary">Save</Button>', 'code_line'],
    'an inline call' => ['Call `useAgentThread({ transport })` in your page.', 'inline_code'],
    'an inline assignment' => ['Set `enabled = true` in the config.', 'inline_code'],
    'an inline tag' => ['Render `<AgentThread />` at the top.', 'inline_code'],
    'a php open tag' => ['<?php echo "hi";', 'code_line'],
    'a json key line' => ['"dependencies": { "react": "^19" }', 'code_line'],
    'a static call' => ['Route::get("/chat", ChatController::class);', 'code_line'],
]);
