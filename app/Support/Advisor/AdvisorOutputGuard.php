<?php

namespace App\Support\Advisor;

/**
 * The server-side half of the advisor's "no code" rule (the instructions are
 * the other half). A reply may name packages, link pages and carry install
 * commands; anything else that reads as code refuses the whole reply.
 *
 * It errs toward refusing. A wrongly refused reply costs the visitor a
 * rephrase; a wrongly passed one is the advisor writing their app for them,
 * which the owner ruled out.
 *
 * - A fenced block (``` or ~~~) may hold ONLY install commands, one per line.
 * - An inline code span may hold a name (a package, slug or component), or an
 *   install command. Code syntax in a span refuses.
 * - Outside code, a line that reads as source (an import, a declaration, a
 *   statement, markup, a JSON key) refuses.
 */
final class AdvisorOutputGuard
{
    public const REFUSAL_TEXT = "I can't write code here. I can suggest packages, link their pages and docs, and give you the install commands. Tell me what you are building and I will point you at the packages that fit.";

    /** Code syntax inside an inline span: braces, semicolons, assignment, calls, arrows, tags, variables. */
    private const SPAN_SYNTAX = '/[{};()]|(?<![<>!=])=(?!=)|=>|->|::|<\/?[A-Za-z]|^\$\w|\b(import|export|function|const|let|var|return|class|new)\b/';

    /** A whole line that reads as source code. */
    private const CODE_LINES = [
        '/^\s*(import|export)\s+[\w{*"\']/',
        '/^\s*(const|let|var)\s+[\w{\[]+\s*[=:]/',
        '/^\s*(export\s+)?(async\s+)?(function|def|fn|func)\s+\w+\s*\(/',
        '/^\s*(abstract\s+|final\s+)?(class|interface|trait|enum)\s+[A-Z]\w*\s*(\{|extends\s|implements\s|:|$)/',
        '/<\?php/',
        '/^\s*(use|namespace)\s+[A-Z][\w\\\\]*(\\\\[\w\\\\]+)?;/',
        '/^\s*\$\w+\s*(->|=|\[)/',
        '/^\s*<\/?[A-Za-z][\w.-]*(\s[^>]*)?\/?>\s*$/',
        '/<(div|span|script|style|template|html|body|button|input|form|section|main)\b/i',
        '/^\s*return\b.*[;({\[]\s*$/',
        '/=>\s*[{(\[]/',
        '/^\s*[}\])]+[;,)]*\s*$/',
        '/\w\([^()]*\)\s*;\s*$/',
        '/^\s*[A-Z]\w*::\w+\(/',
        '/^\s*"[^"]+"\s*:\s*[{\["\d]/',
        '/^\s*@(media|import|tailwind|theme|apply)\b/',
        '/^\s*#include\b|^\s*package\s+\w+;/',
    ];

    /** @param  list<string>  $installCommands  regexes, each matched against one whole line */
    public function __construct(private array $installCommands) {}

    public static function fromConfig(): self
    {
        return new self(array_values((array) config('advisor.install_commands', [])));
    }

    /** Why the reply is refused, or null when it may be shown. */
    public function violation(string $text): ?string
    {
        $fence = null;
        foreach (preg_split('/\R/', $text) ?: [] as $line) {
            if (preg_match('/^\s*(`{3,}|~{3,})/', $line, $m) === 1) {
                $marker = $m[1][0];
                if ($fence === null) {
                    $fence = $marker;

                    continue;
                }
                if ($fence === $marker) {
                    $fence = null;

                    continue;
                }
            }

            if ($fence !== null) {
                $body = trim($line);
                if ($body !== '' && ! $this->isInstallCommand($body)) {
                    return 'code_block';
                }

                continue;
            }

            $violation = $this->proseViolation($line);
            if ($violation !== null) {
                return $violation;
            }
        }

        return null;
    }

    public function isInstallCommand(string $line): bool
    {
        $line = trim((string) preg_replace('/^\$\s+/', '', trim($line)));
        foreach ($this->installCommands as $pattern) {
            if (preg_match($pattern, $line) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * One line outside a fenced block. A markdown link's target is a URL, not
     * code, so targets are dropped before the line patterns run.
     */
    private function proseViolation(string $line): ?string
    {
        if ($this->isInstallCommand($line)) {
            return null;
        }

        preg_match_all('/`+([^`]+)`+/', $line, $spans);
        foreach ($spans[1] as $span) {
            $span = trim($span);
            if (! $this->isInstallCommand($span) && preg_match(self::SPAN_SYNTAX, $span) === 1) {
                return 'inline_code';
            }
        }

        $prose = (string) preg_replace('/`+[^`]+`+/', 'x', $line);
        $prose = (string) preg_replace('/\]\([^)\s]+\)/', ']', $prose);
        foreach (self::CODE_LINES as $pattern) {
            if (preg_match($pattern, $prose) === 1) {
                return 'code_line';
            }
        }

        return null;
    }
}
