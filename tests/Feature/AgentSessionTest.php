<?php

namespace Tests\Feature;

use App\Models\AgentSession;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class AgentSessionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_openrouter_session_replies_through_the_queue(): void
    {
        Setting::merge('openrouter', ['api_key' => 'sk-or-v1-abcdefghijklmnop']);
        Http::fake(['openrouter.ai/*' => Http::response(['model' => 'openai/gpt-4.1', 'choices' => [['message' => ['content' => 'Hello operator']]]])]);

        $session = $this->postJson('/api/sessions', ['title' => 'Chat', 'agent' => 'openrouter', 'model' => 'openai/gpt-4.1', 'workdir' => '/tmp'])
            ->assertCreated()
            ->json();

        $this->postJson("/api/sessions/{$session['id']}/messages", ['text' => 'Hi'])->assertCreated();

        $history = $this->getJson("/api/sessions/{$session['id']}")->assertOk();
        $history->assertJsonPath('messages.0.content', 'Hi')
            ->assertJsonPath('messages.1.content', 'Hello operator')
            ->assertJsonPath('messages.1.model', 'openrouter // openai/gpt-4.1')
            ->assertJsonPath('session.state', 'idle');

        Http::assertSent(fn ($request) => $request['messages'] === [['role' => 'user', 'content' => 'Hi']]);
    }

    public function test_cli_session_launches_tmux_with_escaped_title(): void
    {
        Process::fake(fn (PendingProcess $process) => Process::result(exitCode: $process->command[1] === 'has-session' ? 1 : 0));

        $this->postJson('/api/sessions', ['title' => 'x"; rm -rf ~; "', 'agent' => 'claude', 'workdir' => '/tmp'])->assertCreated();

        Process::assertRan(fn ($process) => in_array('-l', $process->command, true) && str_contains(end($process->command), "-n 'x\"; rm -rf ~; \"'"));
    }

    public function test_chosen_provider_deploys_with_failover_off_and_auto_with_it_on(): void
    {
        Process::fake(fn (PendingProcess $process) => Process::result(exitCode: $process->command[1] === 'has-session' ? 1 : 0));

        $this->postJson('/api/sessions', ['title' => 'Picked', 'agent' => 'claude', 'workdir' => '/tmp'])
            ->assertCreated()
            ->assertJsonPath('fallback_enabled', false);

        $this->postJson('/api/sessions', ['title' => 'Cascade', 'agent' => 'auto', 'workdir' => '/tmp'])
            ->assertCreated()
            ->assertJsonPath('fallback_enabled', true);
    }

    public function test_switching_provider_relaunches_the_new_cli_and_disarms_failover(): void
    {
        $alive = true;
        Process::fake(function (PendingProcess $process) use (&$alive) {
            if (($process->command[1] ?? null) === 'kill-session') {
                $alive = false;
            }

            return Process::result(exitCode: ($process->command[1] ?? null) === 'has-session' && ! $alive ? 1 : 0);
        });
        $session = AgentSession::create(['name' => 'Agent_sw', 'title' => 'S', 'agent' => 'antigravity', 'model' => 'gemini-3.8-flash-medium', 'fallback_enabled' => true, 'fallback_stage' => 1, 'fallback_triggered' => true]);

        $this->patchJson("/api/sessions/{$session->id}", ['agent' => 'claude'])
            ->assertOk()
            ->assertJsonPath('agent', 'claude')
            ->assertJsonPath('fallback_enabled', false)
            ->assertJsonPath('fallback_stage', 0);

        Process::assertRan(fn ($process) => $process->command === ['tmux', 'kill-session', '-t', 'Agent_sw']);
        Process::assertRan(fn ($process) => in_array('-l', $process->command, true) && str_contains(end($process->command), 'agent-claude.sh'));
    }

    public function test_restart_relaunches_tmux_session_and_resumes_conversation(): void
    {
        $alive = true;
        Process::fake(function (PendingProcess $process) use (&$alive) {
            if (($process->command[1] ?? null) === 'kill-session') {
                $alive = false;
            }

            return Process::result(exitCode: ($process->command[1] ?? null) === 'has-session' && ! $alive ? 1 : 0);
        });
        $session = AgentSession::create(['name' => 'Agent_restart', 'title' => 'R', 'agent' => 'claude', 'model' => 'claude-sonnet-5-5-medium', 'workdir' => '/srv/app', 'claude_session_id' => '11111111-2222-4333-8444-555555555555', 'state' => 'working', 'fallback_stage' => 1, 'fallback_triggered' => true]);
        $session->messages()->create(['role' => 'user', 'content' => 'keep me']);

        $this->postJson("/api/sessions/{$session->id}/restart")
            ->assertOk()
            ->assertJsonPath('name', 'Agent_restart')
            ->assertJsonPath('state', 'idle')
            ->assertJsonPath('fallback_stage', 0);

        Process::assertRan(fn ($process) => $process->command === ['tmux', 'kill-session', '-t', 'Agent_restart']);
        Process::assertRan(fn ($process) => in_array('new-session', $process->command, true) && in_array('/root', $process->command, true));
        Process::assertRan(fn ($process) => in_array('-l', $process->command, true) && str_contains(end($process->command), "AGENT_WORKDIR='/srv/app' AGENT_SESSION_ID='11111111-2222-4333-8444-555555555555' AGENT_RESUME=1 /home/ubuntu/applications/agent-claude.sh "));

        // A fresh restart starts a new conversation instead of reopening this one
        $this->postJson("/api/sessions/{$session->id}/restart", ['resume' => false])->assertOk();
        $this->assertNotSame('11111111-2222-4333-8444-555555555555', $session->fresh()->claude_session_id);
        $this->assertSame(1, $session->messages()->count());
    }

    public function test_switching_to_an_openrouter_model_moves_session_to_openrouter(): void
    {
        Process::fake();
        $session = AgentSession::create(['name' => 'Agent_test', 'title' => 'T', 'agent' => 'claude', 'model' => 'claude-sonnet-5-5-medium']);

        $this->patchJson("/api/sessions/{$session->id}", ['model' => 'deepseek/deepseek-r1'])
            ->assertOk()
            ->assertJsonPath('agent', 'openrouter')
            ->assertJsonPath('use_openrouter', true);

        $this->patchJson("/api/sessions/{$session->id}", ['use_openrouter' => false])
            ->assertJsonPath('agent', 'claude')
            ->assertJsonPath('model', 'claude-sonnet-5-5-medium');

        $this->deleteJson("/api/sessions/{$session->id}")->assertNoContent();
        $this->assertSoftDeleted($session);
    }

    public function test_session_history_extracts_live_thinking_and_tool_telemetry(): void
    {
        $pane = implode("\n", [
            '────────────────────────────────────────',
            '❯ Refactor the authentication controller',
            '✻ Thinking about middleware and token validation…',
            '⏺ Read(app/Http/Controllers/LoginController.php)',
            '⎿  Read 42 lines',
            '⏺ Edit(app/Http/Controllers/LoginController.php)',
            'I have updated the authentication controller with token support.',
            '────────────────────────────────────────',
            '  ⏵⏵ auto mode on (shift+tab to cycle)',
        ]);

        Process::fake(fn () => Process::result(output: $pane));

        $session = AgentSession::create([
            'name' => 'Agent_telemetry',
            'title' => 'Auth Refactor',
            'agent' => 'claude',
            'model' => 'claude-opus-5-5-high',
        ]);

        $res = $this->getJson("/api/sessions/{$session->id}")->assertOk();
        $res->assertJsonPath('live_telemetry.is_thinking', true)
            ->assertJsonPath('live_telemetry.current_thought', 'Thinking about middleware and token validation…')
            ->assertJsonPath('live_telemetry.tool_calls.0.tool', 'Read')
            ->assertJsonPath('live_telemetry.tool_calls.0.output', 'Read 42 lines')
            ->assertJsonPath('live_telemetry.tool_calls.1.tool', 'Edit')
            ->assertJsonPath('live_telemetry.clean_response', 'I have updated the authentication controller with token support.');
    }

    public function test_switching_provider_hands_the_conversation_to_the_new_cli(): void
    {
        $uploads = sys_get_temp_dir().'/handoff-'.uniqid();
        config(['agenthost.upload_dir' => $uploads]);
        $alive = true;
        Process::fake(function (PendingProcess $process) use (&$alive) {
            $command = $process->command[1] ?? null;

            if ($command === 'kill-session') {
                $alive = false;
            }

            return Process::result(
                output: $command === 'capture-pane' && $alive ? "> fix the login bug\nFixed it in AuthController.php\n" : '',
                exitCode: $command === 'has-session' && ! $alive ? 1 : 0,
            );
        });
        $session = AgentSession::create(['name' => 'Agent_hand', 'title' => 'H', 'agent' => 'antigravity', 'model' => 'gemini-3.8-flash-medium']);

        $this->patchJson("/api/sessions/{$session->id}", ['agent' => 'claude'])->assertOk()->assertJsonPath('agent', 'claude');

        $file = "{$uploads}/handoffs/Agent_hand.md";
        $this->assertStringContainsString('## Antigravity (gemini-3.8-flash-medium)', file_get_contents($file));
        $this->assertStringContainsString('Fixed it in AuthController.php', file_get_contents($file));
        $this->assertStringStartsWith('[HANDOFF] Switched from Antigravity', $session->messages()->where('role', 'system')->value('content'));
        Process::assertRan(fn ($process) => in_array('-l', $process->command, true)
            && str_contains(end($process->command), 'agent-claude.sh')
            && str_contains(end($process->command), "The conversation so far is in {$file}."));
    }

    public function test_switching_to_openrouter_carries_the_claude_transcript(): void
    {
        config(['agenthost.upload_dir' => sys_get_temp_dir().'/handoff-'.uniqid()]);
        Setting::merge('openrouter', ['api_key' => 'sk-or-v1-abcdefghijklmnop']);
        Http::fake(['openrouter.ai/*' => Http::response(['model' => 'openai/gpt-4.1', 'choices' => [['message' => ['content' => 'Carrying on']]]])]);
        $transcript = implode("\n", [
            json_encode(['type' => 'user', 'message' => ['role' => 'user', 'content' => 'add a dark mode']]),
            json_encode(['type' => 'assistant', 'message' => ['role' => 'assistant', 'content' => [['type' => 'tool_use', 'name' => 'Edit', 'input' => ['file_path' => 'app.css']], ['type' => 'text', 'text' => 'Dark mode is in app.css']]]]),
        ]);
        Process::fake(fn (PendingProcess $process) => Process::result(output: $process->command[0] === 'nsenter' ? $transcript : ''));
        $session = AgentSession::create(['name' => 'Agent_or', 'title' => 'O', 'agent' => 'claude', 'model' => 'claude-sonnet-5-5-medium', 'claude_session_id' => '11111111-2222-4333-8444-555555555555']);
        $session->messages()->create(['role' => 'user', 'content' => 'add a dark mode']);

        $this->patchJson("/api/sessions/{$session->id}", ['model' => 'openai/gpt-4.1'])->assertOk()->assertJsonPath('agent', 'openrouter');
        $this->postJson("/api/sessions/{$session->id}/messages", ['text' => 'now make it the default'])->assertCreated();

        Http::assertSent(function ($request) {
            $messages = $request['messages'];

            return $messages[0]['role'] === 'system'
                && str_contains($messages[0]['content'], 'User: add a dark mode')
                && str_contains($messages[0]['content'], '[used Edit: app.css]')
                && str_contains($messages[0]['content'], 'Assistant: Dark mode is in app.css')
                && array_slice($messages, 1) === [['role' => 'user', 'content' => 'now make it the default']];
        });
    }
}
