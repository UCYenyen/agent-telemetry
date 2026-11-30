<?php

namespace App\Services;

use App\Models\AgentSession;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Carries a session's conversation across a provider switch. Claude, Antigravity and OpenRouter
 * keep their conversations apart, so each switch appends what the outgoing agent saw to one
 * Markdown file per session, and the incoming agent is told to read that file first.
 */
class SessionHandoff
{
    // Per stint; the oldest part of a long stint is dropped, the newest kept.
    private const MAX_CHARS = 60000;

    private const PANE_LINES = 5000;

    public const MARKER = '[HANDOFF]';

    public function __construct(private Tmux $tmux) {}

    /**
     * Appends the outgoing agent's conversation to the session's handoff file.
     * Returns that file's path, or null when there was nothing to carry over.
     */
    public function record(AgentSession $session): ?string
    {
        $transcript = $this->transcript($session);
        $path = $this->path($session);

        if ($transcript === '') {
            return is_file($path) ? $path : null;
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        if (! is_file($path)) {
            file_put_contents($path, "# Session \"{$session->title}\": conversation so far\n\nEach section below is one stretch of this session, oldest first, handled by the agent named in its heading.\n");
        }

        $heading = sprintf("\n## %s (%s), until %s UTC\n\n", $this->label($session->agent), $session->model ?: 'default', now()->utc()->format('Y-m-d H:i'));
        file_put_contents($path, $heading.$transcript."\n", FILE_APPEND);

        return $path;
    }

    /**
     * The handoff file's contents, for an API agent that cannot open files itself.
     */
    public function contents(AgentSession $session): string
    {
        $path = $this->path($session);

        return is_file($path) ? Str::substr((string) file_get_contents($path), -self::MAX_CHARS * 2) : '';
    }

    /**
     * The opening prompt for a CLI agent that takes over the session.
     */
    public function prompt(string $from, string $path): string
    {
        return "This session was just switched to you from {$this->label($from)}. The conversation so far is in {$path}. Read that file first so you have the full context, and carry on from where it left off without redoing work it describes. Then reply with a short summary of where things stand and wait for the next instruction.";
    }

    public function path(AgentSession $session): string
    {
        return rtrim(config('agenthost.upload_dir'), '/')."/handoffs/{$session->name}.md";
    }

    public function label(string $agent): string
    {
        return match ($agent) {
            'claude' => 'Claude Code',
            'antigravity' => 'Antigravity',
            'openrouter' => 'OpenRouter',
            default => $agent,
        };
    }

    private function transcript(AgentSession $session): string
    {
        $text = match ($session->agent) {
            'openrouter' => $this->storedTurns($session),
            'claude' => $this->claudeTurns($session) ?: $this->pane($session),
            default => $this->pane($session),
        };

        $text = trim($text);

        return Str::length($text) > self::MAX_CHARS ? "[…earlier part cut…]\n".Str::substr($text, -self::MAX_CHARS) : $text;
    }

    /**
     * The OpenRouter turns since the last handoff; anything before that is already in the file.
     */
    private function storedTurns(AgentSession $session): string
    {
        $since = (int) $session->messages()->where('role', 'system')->where('content', 'like', self::MARKER.'%')->max('id');

        return $session->messages()
            ->where('id', '>', $since)
            ->whereIn('role', ['user', 'assistant'])
            ->oldest('id')
            ->get()
            ->map(fn ($message) => ($message->role === 'user' ? 'User: ' : 'Assistant: ').$message->content)
            ->implode("\n\n");
    }

    /**
     * Claude Code's own transcript of this session's conversation, which lives on the host.
     */
    private function claudeTurns(AgentSession $session): string
    {
        if (! $session->claude_session_id || ! Str::isUuid($session->claude_session_id)) {
            return '';
        }

        $result = Process::run(['nsenter', '-t', '1', '-m', '--', 'sh', '-c', 'cat /home/ubuntu/.claude/projects/*/"$1".jsonl 2>/dev/null', 'sh', $session->claude_session_id]);

        $turns = [];

        foreach (explode("\n", $result->output()) as $line) {
            $entry = json_decode($line, true);

            if (! is_array($entry) || ! empty($entry['isSidechain']) || ! empty($entry['isMeta'])) {
                continue;
            }

            $content = $entry['message']['content'] ?? null;

            if (($entry['type'] ?? null) === 'user') {
                $text = is_string($content) ? $content : collect($content ?? [])->where('type', 'text')->pluck('text')->implode("\n");

                if (trim($text) !== '' && ! str_starts_with(ltrim($text), '<')) {
                    $turns[] = 'User: '.trim($text);
                }
            } elseif (($entry['type'] ?? null) === 'assistant' && is_array($content)) {
                foreach ($content as $part) {
                    $type = $part['type'] ?? null;

                    if ($type === 'text' && trim($part['text'] ?? '') !== '') {
                        $turns[] = 'Assistant: '.trim($part['text']);
                    } elseif ($type === 'tool_use') {
                        $turns[] = '  [used '.($part['name'] ?? 'tool').': '.$this->toolTarget($part['input'] ?? []).']';
                    }
                }
            }
        }

        return implode("\n\n", $turns);
    }

    private function toolTarget(array $input): string
    {
        $target = $input['file_path'] ?? $input['command'] ?? $input['pattern'] ?? $input['url'] ?? $input['description'] ?? '';

        return Str::limit(preg_replace('/\s+/', ' ', (string) $target), 200);
    }

    /**
     * What the CLI's screen and scrollback show, for an agent whose transcript this app cannot read.
     */
    private function pane(AgentSession $session): string
    {
        $pane = str_replace("\r", '', $this->tmux->capture($session->name, self::PANE_LINES));

        return trim(preg_replace("/\n{3,}/", "\n\n", implode("\n", array_map('rtrim', explode("\n", $pane)))));
    }
}
