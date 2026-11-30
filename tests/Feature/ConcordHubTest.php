<?php

namespace Tests\Feature;

use App\Models\ConcordRoom;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class ConcordHubTest extends TestCase
{
    use RefreshDatabase;

    protected function authenticateAdmin(): static
    {
        return $this->withSession([
            'agent_host.authenticated' => true,
            'agent_host.user' => [
                'name' => 'UCYenyen',
                'username' => 'ucyenyen',
                'email' => 'bryankunhahaha@gmail.com',
                'role' => 'admin',
            ],
        ]);
    }

    protected function authenticateRegularUser(string $email = 'member@partner.dev', string $role = 'no_role'): static
    {
        return $this->withSession([
            'agent_host.authenticated' => true,
            'agent_host.user' => [
                'name' => 'Regular User',
                'username' => 'regular_user',
                'email' => $email,
                'role' => $role,
            ],
        ]);
    }

    /** Deploys a VPS session as the admin; its group chat is the room under test. */
    protected function deployGroup(string $title = 'Concord Test'): ConcordRoom
    {
        Process::fake();
        $session = $this->authenticateAdmin()
            ->postJson('/api/sessions', ['title' => $title, 'agent' => 'claude', 'workdir' => '/tmp'])
            ->assertCreated();

        return ConcordRoom::where('agent_session_id', $session->json('id'))->firstOrFail();
    }

    public function test_group_chats_are_the_deployed_sessions_and_vps_sessions_stay_hidden_from_non_admin(): void
    {
        // No default room any more, and stray standalone rooms are not listed.
        ConcordRoom::create(['title' => 'Old shared workspace']);
        $this->authenticateAdmin()->getJson('/api/state')
            ->assertOk()
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonPath('concord.rooms', []);

        $room = $this->deployGroup();
        $this->authenticateAdmin()->getJson('/api/state')
            ->assertJsonCount(1, 'concord.rooms')
            ->assertJsonPath('concord.rooms.0.title', 'Concord Test');

        // The group starts with its own VPS session as the only agent.
        $this->assertSame(1, $room->participants()->count());

        // Non-admin user cannot view or create VPS Fleet sessions
        $regularRes = $this->authenticateRegularUser()->getJson('/api/state');
        $regularRes->assertOk()
            ->assertJsonPath('user.role', 'no_role')
            ->assertJsonPath('sessions', []);

        $this->authenticateRegularUser()
            ->postJson('/api/sessions', ['title' => 'test', 'agent' => 'claude', 'workdir' => '/tmp'])
            ->assertStatus(403);

        // Non-admin user cannot create a Group Chat project
        $this->authenticateRegularUser()
            ->postJson('/api/concord/rooms', ['title' => 'Unauthorized Room'])
            ->assertStatus(403);
    }

    public function test_three_role_rbac_and_link_edit_bypass_work(): void
    {
        $room = $this->deployGroup();

        // 1. Admin restricts room to invite_only
        $this->authenticateAdmin()->patchJson("/api/concord/rooms/{$room->id}", [
            'access_mode' => 'invite_only',
        ])->assertOk();

        // Uninvited visitor cannot view invite_only room, and naming an email proves nothing
        $this->flushSession();
        $this->getJson("/api/concord/shared/{$room->share_token}")
            ->assertStatus(403)
            ->assertJsonPath('requires_invite', true);
        $this->getJson("/api/concord/shared/{$room->share_token}?email=bryankunhahaha@gmail.com")->assertStatus(403);
        $this->withHeader('X-Invite-Email', 'bryankunhahaha@gmail.com')->getJson("/api/concord/shared/{$room->share_token}")->assertStatus(403);
        $this->get("/connect/{$room->share_token}")->assertNotFound();

        // 2. Admin invites viewer@partner.dev with default no_role (view-only)
        $noRoleInvite = $this->authenticateAdmin()->postJson("/api/concord/rooms/{$room->id}/invites", [
            'email' => 'viewer@partner.dev',
            'role' => 'no_role',
        ])->assertCreated();

        $inviteId = $noRoleInvite->json('invite.id');
        $inviteToken = $noRoleInvite->json('invite.invite_token');
        $this->assertStringStartsWith('inv_', $inviteToken);

        // The invite link can view but CANNOT send prompts, and gets no credentials
        $this->flushSession();
        $this->getJson("/api/concord/shared/{$inviteToken}")
            ->assertOk()
            ->assertJsonPath('project_role', 'no_role')
            ->assertJsonPath('permission', 'view')
            ->assertJsonMissingPath('mcp_token')
            ->assertJsonMissingPath('share_token')
            ->assertJsonMissingPath('invites.0.invite_token');

        $this->postJson("/api/concord/shared/{$inviteToken}/messages", [
            'body' => 'Try editing with no_role',
        ])->assertStatus(403);

        // 3. Admin upgrades viewer@partner.dev to team_member
        $this->authenticateAdmin()->patchJson("/api/concord/rooms/{$room->id}/invites/{$inviteId}", [
            'role' => 'team_member',
        ])->assertOk()
            ->assertJsonPath('invite.role', 'team_member');

        $this->flushSession();
        $this->getJson("/api/concord/shared/{$inviteToken}")
            ->assertOk()
            ->assertJsonPath('project_role', 'team_member')
            ->assertJsonPath('permission', 'edit')
            ->assertJsonPath('mcp_token', $room->mcp_token);

        // 4. When Admin switches room to link_edit ("Anyone with the link can edit"), role check is bypassed for everyone
        $this->authenticateAdmin()->patchJson("/api/concord/rooms/{$room->id}", [
            'access_mode' => 'link_edit',
        ])->assertOk();

        $this->flushSession();
        $this->getJson("/api/concord/shared/{$room->share_token}")
            ->assertOk()
            ->assertJsonPath('permission', 'edit')
            ->assertJsonPath('role_bypassed_by_link', true);
    }

    public function test_multi_agent_group_chat_handoff_queues_local_edits_per_user_computer_and_updates_vps_memory(): void
    {
        Http::fake();

        $room = $this->deployGroup();

        $this->authenticateAdmin()->patchJson("/api/concord/rooms/{$room->id}", [
            'access_mode' => 'link_edit',
        ])->assertOk();

        // Prompting is locked until the sender has connected an MCP agent.
        $this->flushSession();
        $this->postJson("/api/concord/shared/{$room->share_token}/messages", [
            'sender_name' => 'User 1 (Bryan)',
            'body' => 'Prompt before connecting MCP',
        ])->assertStatus(422)
            ->assertJsonPath('requires_mcp', true);

        foreach ([['User 1 (Bryan)', 'user1@partner.dev', 'User-1-Workstation'], ['User 2', 'user2@partner.dev', 'User-2-Laptop']] as [$userName, $email, $device]) {
            $this->postJson("/api/concord/shared/{$room->share_token}/register-device", [
                'user_name' => $userName,
                'account_email' => $email,
                'device_name' => $device,
            ])->assertOk();
        }

        // Signed in as User 1: the prompt runs on User 1's agent and reaches User 2's only as a message.
        $response = $this->withSession([
            'agent_host.authenticated' => true,
            'agent_host.user' => ['name' => 'User 1 (Bryan)', 'email' => 'user1@partner.dev', 'role' => 'admin'],
        ])->postJson("/api/concord/shared/{$room->share_token}/messages", [
            'sender_name' => 'User 1 (Bryan)',
            'sender_email' => 'user1@partner.dev',
            'sender_device' => 'User-1-Workstation',
            'target_agent' => 'all',
            'body' => 'Implement the shared telemetry sync endpoint and update the React client.',
        ]);

        $response->assertOk();

        $room->refresh();
        $tasks = $room->localTasks()->where('target_device', 'not like', 'vps-%')->orderBy('created_at')->get();
        $this->assertCount(2, $tasks);
        $this->assertSame(['prompt', 'message'], $tasks->pluck('kind')->all());
        // No reply is made up on an agent's behalf.
        $this->assertSame(0, $room->messages()->whereIn('kind', ['agent_talk', 'handoff'])->count());

        // Task 1 targets User 1's computer, Task 2 targets User 2's computer
        $this->assertSame('User-1-Workstation', $tasks[0]->target_device);
        $this->assertSame('User-2-Laptop', $tasks[1]->target_device);

        // User 2's agent can't be handed the message as a runnable task.
        $this->getJson("/api/concord/shared/{$room->share_token}/tasks/pull?participant_id={$tasks[1]->target_participant_id}")
            ->assertOk()
            ->assertJsonPath('task', null);

        // User 1's local connector pulls and completes its queued task
        $pullRes = $this->getJson("/api/concord/shared/{$room->share_token}/tasks/pull?participant_id={$tasks[0]->target_participant_id}")
            ->assertOk();

        $pulledTaskId = $pullRes->json('task.id');
        $this->assertSame($tasks[0]->id, $pulledTaskId);

        $this->postJson("/api/concord/shared/{$room->share_token}/tasks/{$pulledTaskId}/complete", [
            'status' => 'completed',
            'modified_files' => ['app/Services/ConcordHubService.php'],
            'result_summary' => 'Applied local edit on User-1-Workstation.',
        ])->assertOk()
            ->assertJsonPath('task.status', 'completed');
    }

    public function test_remote_mcp_endpoint_exposes_shared_memory_tools(): void
    {
        $room = $this->deployGroup();

        $this->postJson("/api/concord/mcp/{$room->mcp_token}", [
            'jsonrpc' => '2.0',
            'id' => 1,
            'method' => 'tools/list',
        ])->assertOk()
            ->assertJsonPath('result.tools.0.name', 'get_shared_memory');
    }

    public function test_non_admin_sees_only_rooms_whose_invite_link_they_opened(): void
    {
        $room = $this->deployGroup();
        $user = \App\Models\User::create(['name' => 'Mia', 'username' => 'mia', 'email' => 'mia@partner.dev', 'phone' => '1', 'role' => 'no_role', 'password' => 'x']);
        $asMia = fn () => $this->withSession(['agent_host.authenticated' => true, 'agent_host.user_id' => $user->id, 'agent_host.user' => ['id' => $user->id, 'email' => 'mia@partner.dev', 'role' => 'no_role']]);

        $asMia()->getJson('/api/state')->assertJsonPath('concord.rooms', []);
        $asMia()->getJson('/api/concord/rooms')->assertExactJson([]);
        $asMia()->getJson("/api/concord/rooms/{$room->id}")->assertForbidden();

        $token = $this->authenticateAdmin()->postJson("/api/concord/rooms/{$room->id}/invites", ['email' => 'mia@partner.dev', 'role' => 'no_role'])
            ->json('invite.invite_token');
        $asMia()->getJson("/api/concord/shared/{$token}")->assertOk();

        $asMia()->getJson('/api/state')
            ->assertJsonCount(1, 'concord.rooms')
            ->assertJsonMissingPath('concord.rooms.0.mcp_token')
            ->assertJsonMissingPath('concord.rooms.0.share_token');
        $asMia()->getJson("/api/concord/rooms/{$room->id}")
            ->assertOk()
            ->assertJsonPath('permission', 'view')
            ->assertJsonMissingPath('mcp_token');
    }

    public function test_only_an_admin_prompt_is_typed_into_a_vps_session(): void
    {
        $room = $this->deployGroup();
        $room->update(['access_mode' => 'link_edit']);

        // A teammate signed up with the owner's address as their account email is still not the owner.
        $this->authenticateRegularUser('bryankunhahaha@gmail.com')
            ->postJson("/api/concord/shared/{$room->share_token}/messages", ['body' => 'rm -rf ~'])
            ->assertOk();

        $this->assertSame(['message'], $room->localTasks()->pluck('kind')->all());
        Process::assertNotRan(fn ($process) => in_array('-l', $process->command, true) && end($process->command) === 'rm -rf ~');

        $this->authenticateAdmin()
            ->postJson("/api/concord/shared/{$room->share_token}/messages", ['body' => 'run the tests'])
            ->assertOk();

        Process::assertRan(fn ($process) => in_array('-l', $process->command, true) && end($process->command) === 'run the tests');
    }
}
