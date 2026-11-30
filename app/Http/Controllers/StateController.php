<?php

namespace App\Http\Controllers;

use App\Models\Advisor;
use App\Models\AgentSession;
use App\Models\ConcordRoom;
use App\Models\CouncilRoom;
use App\Models\Fallback;
use App\Models\Setting;
use App\Models\User;
use App\Services\ConcordHubService;
use App\Services\OpenRouter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Vite;

class StateController extends Controller
{
    public function __invoke(Request $request, OpenRouter $openRouter): JsonResponse
    {
        $sessionUser = $request->session()->get('agent_host.user', [
            'name' => 'UCYenyen',
            'username' => 'ucyenyen',
            'email' => 'bryankunhahaha@gmail.com',
            'role' => 'admin',
        ]);

        $userId = $request->session()->get('agent_host.user_id') ?? ($sessionUser['id'] ?? null);
        if ($userId && Schema::hasTable('users')) {
            $dbUser = User::find($userId);
            if ($dbUser) {
                $sessionUser['role'] = $dbUser->role ?: 'no_role';
                $request->session()->put('agent_host.user', $sessionUser);
            }
        }

        $userRole = $sessionUser['role'] ?? 'no_role';
        $isAdmin = $userRole === 'admin';

        $globalKey = trim(Setting::read('openrouter')['api_key'] ?? '');
        $effectiveKey = $openRouter->keyFor();

        $fallbacks = $isAdmin
            ? Fallback::chain()->map(function (Fallback $fallback) use ($globalKey) {
                $key = trim($fallback->api_key ?? '') ?: $globalKey;

                return [
                    'id' => $fallback->id,
                    'provider' => $fallback->provider,
                    'model' => $fallback->model,
                    'has_key' => $key !== '',
                    'masked_key' => OpenRouter::mask($key),
                ];
            })
            : collect([]);

        return response()->json([
            // Lets an open dashboard notice a new deploy and load its code.
            'build' => Vite::manifestHash(),
            'user' => [
                ...$sessionUser,
                'role' => $userRole,
                'is_admin' => $isAdmin,
            ],
            'roles_catalog' => ConcordHubService::rolesCatalog(),
            'sessions' => $isAdmin ? AgentSession::withCount('messages')->oldest()->get() : [],
            'defaults' => Setting::read('defaults'),
            'models' => Setting::read('models'),
            'fallbacks' => $fallbacks,
            'openrouter' => [
                'has_key' => $isAdmin && $effectiveKey !== '',
                'masked_key' => $isAdmin ? OpenRouter::mask($effectiveKey, '••••••••') : '',
            ],
            'council' => [
                ...Setting::read('council'),
                'advisors' => $isAdmin ? Advisor::orderBy('id')->get() : [],
                'rooms' => $isAdmin ? CouncilRoom::select(['id', 'title', 'status', 'updated_at'])->withCount('messages')->latest('updated_at')->get() : [],
            ],
            'concord' => [
                // Group chats are the ones that belong to a deployed session.
                'rooms' => ConcordRoom::visibleTo($sessionUser)
                    ->whereNotNull('agent_session_id')
                    ->withCount(['participants', 'messages', 'invites', 'localTasks'])
                    ->latest('updated_at')
                    ->get(),
            ],
        ]);
    }
}
