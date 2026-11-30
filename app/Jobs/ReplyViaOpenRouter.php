<?php

namespace App\Jobs;

use App\Models\AgentSession;
use App\Models\SessionMessage;
use App\Services\ConcordHubService;
use App\Services\OpenRouter;
use App\Services\SessionHandoff;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ReplyViaOpenRouter implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public AgentSession $session, public string $prompt) {}

    public function handle(OpenRouter $openRouter, SessionHandoff $handoff): void
    {
        // Turns from before the last switch are in the handoff file, so they are not sent twice
        $since = (int) $this->session->messages()->where('role', 'system')->where('content', 'like', SessionHandoff::MARKER.'%')->max('id');

        $history = $this->session->messages()
            ->where('id', '>', $since)
            ->whereIn('role', ['user', 'assistant'])
            ->latest('id')
            ->limit(16)
            ->get()
            ->reverse()
            ->map(fn ($message) => ['role' => $message->role, 'content' => $this->content($message)])
            ->values()
            ->all();

        // A message with images is already the prompt, as content parts
        if (! $history || (is_string(end($history)['content']) && end($history)['content'] !== $this->prompt)) {
            $history[] = ['role' => 'user', 'content' => $this->prompt];
        }

        if ($since && ($carried = $handoff->contents($this->session)) !== '') {
            array_unshift($history, ['role' => 'system', 'content' => "This session was switched to you from another AI agent. The conversation before the switch follows; carry on from it.\n\n{$carried}"]);
        }

        $model = $this->session->model;
        [, $reply, $usedModel] = $openRouter->chat($openRouter->keyFor($model), $model, $history, $openRouter->chain());

        $this->session->update(['model' => $usedModel, 'state' => 'idle']);
        $this->session->messages()->create(['role' => 'assistant', 'content' => $reply, 'model' => "openrouter // {$usedModel}"]);
        $this->finishGroupTasks($reply);
    }

    /**
     * A prompt from the session's group chat stays "running" until a reply arrives; a Claude
     * session reports it from its Stop hook, an OpenRouter one from here.
     */
    private function finishGroupTasks(string $reply): void
    {
        $room = $this->session->room;
        $agent = $room?->participants()->where('agent_session_id', $this->session->id)->first();

        if ($agent) {
            app(ConcordHubService::class)->finishRunningPrompts($room, $agent, $reply);
        }
    }

    /**
     * Plain text, or OpenAI-style content parts when the message carries images.
     */
    private function content(SessionMessage $message): string|array
    {
        $images = array_filter($message->attachments ?? [], 'is_file');

        if (! $images) {
            return $message->content;
        }

        return [
            ['type' => 'text', 'text' => $message->content],
            ...array_map(fn ($path) => [
                'type' => 'image_url',
                'image_url' => ['url' => 'data:'.mime_content_type($path).';base64,'.base64_encode(file_get_contents($path))],
            ], array_values($images)),
        ];
    }

    public function failed(): void
    {
        $this->session->update(['state' => 'idle']);
        $this->finishGroupTasks('The OpenRouter request failed.');
    }
}
