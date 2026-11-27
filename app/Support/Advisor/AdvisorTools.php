<?php

namespace App\Support\Advisor;

use App\Mcp\Tools\InstallInstructions;
use App\Mcp\Tools\SearchBackendPackages;
use App\Mcp\Tools\SearchComponents;
use App\Mcp\Tools\SearchNodes;
use App\Mcp\Tools\StartProject;
use Laravel\Mcp\Request as McpRequest;
use Laravel\Mcp\Response as McpResponse;
use Prism\Prism\Tool;
use Throwable;

/**
 * The advisor's ONLY tools: the read-only registry tools the fancy-ui MCP
 * serves, run in-process.
 *
 * Each one calls the same `App\Mcp\Tools\*` class the public MCP server runs,
 * with no HTTP hop: the advisor never calls this site, or anything else, over
 * the network. Nothing here writes, so no tool needs an approval.
 */
final class AdvisorTools
{
    /** The tool names, in the order the model is offered them. */
    public const NAMES = ['start_project', 'search_components', 'search_backend_packages', 'search_nodes', 'install_instructions'];

    /** @return list<Tool> */
    public function all(): array
    {
        return [
            (new Tool)->as('start_project')
                ->for('Start a NEW project. Returns the recommended stack and the server-side packages for a backend: "php", "node", "python" or "other". Omit backend for the full decision guide.')
                ->withStringParameter('backend', 'The backend: php, node, python or other. Optional.', required: false)
                ->using(fn (string $backend = ''): string => $this->run(StartProject::class, array_filter(['backend' => $backend]))),

            (new Tool)->as('search_components')
                ->for('Search UI components by a concept ("calendar", "data grid", "chat"). Returns names, packages and one-line descriptions.')
                ->withStringParameter('query', 'What to search for.')
                ->using(fn (string $query): string => $this->run(SearchComponents::class, ['query' => $query])),

            (new Tool)->as('search_backend_packages')
                ->for('Find a server-side package by capability ("feature gating", "stripe catalog", "xlsx"), optionally for a stack: php, node or python. Returns the package and its install command.')
                ->withStringParameter('query', 'The capability, in plain words. Optional.', required: false)
                ->withStringParameter('stack', 'php, node or python. Optional.', required: false)
                ->using(fn (string $query = '', string $stack = ''): string => $this->run(SearchBackendPackages::class, array_filter(['query' => $query, 'stack' => $stack]))),

            (new Tool)->as('search_nodes')
                ->for('Search fancy-flow marketplace workflow nodes by concept ("upload to s3", "wait for approval").')
                ->withStringParameter('query', 'The concept or name.')
                ->using(fn (string $query): string => $this->run(SearchNodes::class, ['query' => $query])),

            (new Tool)->as('install_instructions')
                ->for('The install commands for one component, by its slug from search_components.')
                ->withStringParameter('name', 'The component slug.')
                ->using(fn (string $name): string => $this->run(InstallInstructions::class, ['name' => $name])),
        ];
    }

    /**
     * Run one registry tool class exactly as the MCP server would, and hand
     * back its text, bounded so one result cannot fill the context window.
     *
     * @param  class-string  $class
     * @param  array<string, string>  $arguments
     */
    public function run(string $class, array $arguments): string
    {
        try {
            $response = app()->call([app($class), 'handle'], ['request' => new McpRequest($arguments)]);
        } catch (Throwable $e) {
            report($e);

            return 'The registry lookup failed. Tell the visitor you could not look that up right now.';
        }

        $text = $response instanceof McpResponse ? (string) $response->content() : '';
        $max = (int) config('advisor.limits.tool_result_chars');

        return mb_strlen($text) > $max ? mb_substr($text, 0, $max).' [truncated]' : $text;
    }
}
