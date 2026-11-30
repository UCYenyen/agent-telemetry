# Graph Report - agent-telemetry  (2026-11-30)

## Corpus Check
- 199 files · ~59,622 words
- Verdict: corpus is large enough that graph structure adds value.
- Unclassified: 19 file(s) not represented in the graph (top: (none) 8, .css 8, .example 1)

## Summary
- 1041 nodes · 2259 edges · 111 communities (34 shown, 77 thin omitted)
- Extraction: 95% EXTRACTED · 5% INFERRED · 0% AMBIGUOUS · INFERRED: 117 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `da5e4193`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- AgentSession
- ConcordRoom
- Illuminate\Http\JsonResponse
- ConcordSharedController.php
- PromptImageTest.php
- Illuminate\Http\Request
- Frontend Design Skill
- AGENTS.md
- CLAUDE.md
- GEMINI.md
- AgentSessionTest.php
- Illuminate\Database\Schema\Blueprint
- Agent Host
- useApp
- Illuminate\Http\Response
- Fallback
- CouncilRoom
- composer.json
- Illuminate\Database\Migrations\Migration
- CouncilTest.php
- CouncilStream.jsx
- LoginController.php
- Illuminate\Database\Eloquent\Model
- package.json
- with
- TestCase
- AppServiceProvider
- app
- 4c4c2d8e5dc07c9240ce992614041412.php
- monitor
- queue
- queue-council
- ConcordHubTest
- LoginTest
- concord-channel.mjs
- Illuminate\Support\Facades\Schema
- RequireAdmin.php
- bootstrap/app.php
- x-app
- deploy.yml
- AgentSessionTest
- 2026_10_31_000011_link_concord_rooms_to_agent_sessions.php
- services
- deploy
- env
- MonitorAgentsTest
- build-and-push
- steps
- 0001_01_01_000002_create_jobs_table.php
- 2026_10_28_000003_create_agent_sessions_table.php
- 2026_10_28_000005_create_council_rooms_table.php
- 2026_10_30_000008_add_roles_to_users_and_concord_tables.php
- 2026_10_31_000009_add_prompt_and_activity_to_concord_participants.php
- 2026_10_31_000010_add_delivery_to_concord_local_tasks.php
- 2026_10_31_000012_add_accepts_team_tasks_to_concord_participants.php
- 2026_11_11_000001_add_workdir_to_agent_sessions.php
- 2026_11_11_000002_add_attachments_to_session_messages.php
- ConcordRoomController
- agent-claude.sh
- deploy.sh
- on
- StateController.php

## God Nodes (most connected - your core abstractions)
1. `ConcordRoom` - 55 edges
2. `useApp()` - 47 edges
3. `AgentSessionManager` - 36 edges
4. `react` - 27 edges
5. `ConcordHubService` - 24 edges
6. `ConcordMcpServer` - 23 edges
7. `AgentSession` - 22 edges
8. `ConcordParticipant` - 21 edges
9. `ConcordSharedController` - 21 edges
10. `ConcordRoomController` - 19 edges

## Surprising Connections (you probably didn't know these)
- `AgentSessionController` --references--> `AgentSessionManager`  [EXTRACTED]
  app/Http/Controllers/AgentSessionController.php → app/Services/AgentSessionManager.php
- `AgentSessionManager` --references--> `OpenRouter`  [EXTRACTED]
  app/Services/AgentSessionManager.php → app/Services/OpenRouter.php
- `SessionMessageController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/SessionMessageController.php → app/Http/Controllers/Controller.php
- `ConcordRoomController` --inherits--> `Controller`  [EXTRACTED]
  app/Http/Controllers/ConcordRoomController.php → app/Http/Controllers/Controller.php
- `ConcordMcpTest` --inherits--> `TestCase`  [EXTRACTED]
  tests/Feature/ConcordMcpTest.php → tests/TestCase.php

## Import Cycles
- None detected.

## Communities (111 total, 77 thin omitted)

### Community 0 - "AgentSession"
Cohesion: 0.06
Nodes (10): HashPassword, MonitorAgents, {closure#1}(), SessionMessageController, AgentSession, AgentSessionManager, {closure#1}(), {closure#3}() (+2 more)

### Community 1 - "ConcordRoom"
Cohesion: 0.08
Nodes (7): ConcordParticipant, ConcordRoom, ConcordHubService, {closure#1}(), {closure#6}(), ConcordMcpServer, ConcordMcpTest

### Community 2 - "Illuminate\Http\JsonResponse"
Cohesion: 0.13
Nodes (6): AdvisorController, AgentSessionController, Controller, CouncilRoomController, CouncilSettingsController, OpenRouterModelController

### Community 3 - "ConcordSharedController.php"
Cohesion: 0.12
Nodes (3): {closure#1}(), ConcordRoomInvite, User

### Community 6 - "Frontend Design Skill"
Cohesion: 0.50
Nodes (3): Design Thinking, Frontend Aesthetics Guidelines, Frontend Design Skill

### Community 10 - "AgentSessionTest.php"
Cohesion: 0.13
Nodes (7): {closure#13}(), {closure#15}(), {closure#2}(), {closure#4}(), {closure#5}(), {closure#8}(), {closure#2}()

### Community 11 - "Illuminate\Database\Schema\Blueprint"
Cohesion: 0.20
Nodes (9): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}(), {closure#5}(), {closure#1}(), {closure#2}(), {closure#3}() (+1 more)

### Community 12 - "Agent Host"
Cohesion: 0.29
Nodes (6): Agent Host, Layout, Run (development), Run (production), Setup, Tests

### Community 13 - "useApp"
Cohesion: 0.06
Nodes (78): react, App(), AgentBadge(), ChatComposer(), Modal(), ModelSelect(), OpenRouterToggle(), PanelHeader() (+70 more)

### Community 14 - "Illuminate\Http\Response"
Cohesion: 0.13
Nodes (3): FallbackController, SettingsController, Setting

### Community 15 - "Fallback"
Cohesion: 0.08
Nodes (9): {closure#1}(), Advisor, Fallback, {closure#9}(), LlmCascade, {closure#1}(), {closure#2}(), OpenRouter (+1 more)

### Community 16 - "CouncilRoom"
Cohesion: 0.09
Nodes (5): {closure#1}(), ReplyViaOpenRouter, RunCouncilDeliberation, CouncilRoom, CouncilService

### Community 17 - "composer.json"
Cohesion: 0.04
Nodes (45): pestphp/pest-plugin, php-http/discovery, autoload, autoload-dev, psr-4, psr-4, config, allow-plugins (+37 more)

### Community 19 - "CouncilTest.php"
Cohesion: 0.17
Nodes (3): CouncilTest, FallbackChainTest, TestCase

### Community 20 - "CouncilStream.jsx"
Cohesion: 0.11
Nodes (21): EmptyState(), WorkingIndicator(), ChatMessage(), ChatPane(), CouncilEmptyState(), PROMPTS, CouncilStream(), DIVIDERS (+13 more)

### Community 22 - "Illuminate\Database\Eloquent\Model"
Cohesion: 0.06
Nodes (8): ConcordLocalTask, ConcordMessage, {closure#1}(), {closure#2}(), {closure#1}(), CouncilMessage, SessionMessage, {closure#9}()

### Community 23 - "package.json"
Cohesion: 0.11
Nodes (22): dependencies, react@^19.3.1, react-dom@^19.3.1, devDependencies, concurrently@^10.0.3, laravel-vite-plugin@^3.1, vite@^8.0.0, @vitejs/plugin-react@^6.1.2 (+14 more)

### Community 24 - "with"
Cohesion: 0.17
Nodes (12): with, cache-from, cache-to, context, coverage, extensions, password, php-version (+4 more)

### Community 28 - "app"
Cohesion: 0.18
Nodes (11): command, container_name, env_file, image, networks, pid, ports, privileged (+3 more)

### Community 36 - "monitor"
Cohesion: 0.18
Nodes (11): command, container_name, depends_on, env_file, image, networks, pid, privileged (+3 more)

### Community 37 - "queue"
Cohesion: 0.18
Nodes (11): command, container_name, depends_on, env_file, image, networks, pid, privileged (+3 more)

### Community 39 - "queue-council"
Cohesion: 0.18
Nodes (11): command, container_name, depends_on, env_file, image, networks, pid, privileged (+3 more)

### Community 81 - "concord-channel.mjs"
Cohesion: 0.33
Nodes (6): channelEnabled(), log(), parentCommandLine(), poll(), send(), startPolling()

### Community 84 - "bootstrap/app.php"
Cohesion: 0.32
Nodes (3): {closure#1}(), {closure#2}(), {closure#3}()

### Community 85 - "x-app"
Cohesion: 0.25
Nodes (8): x-app, env_file, image, networks, pid, privileged, restart, volumes

### Community 86 - "deploy.yml"
Cohesion: 0.25
Nodes (7): concurrency, cancel-in-progress, group, env, IMAGE_NAME, REGISTRY, name

### Community 88 - "2026_10_31_000011_link_concord_rooms_to_agent_sessions.php"
Cohesion: 0.29
Nodes (4): {closure#1}(), {closure#2}(), {closure#3}(), {closure#4}()

### Community 89 - "services"
Cohesion: 0.29
Nodes (6): external, networks, global_proxy, services, volumes, storage

### Community 90 - "deploy"
Cohesion: 0.29
Nodes (7): permissions, needs, permissions, runs-on, deploy, contents, packages

### Community 91 - "env"
Cohesion: 0.29
Nodes (7): BRANCH, TOKEN, VPS_HOST, VPS_PORT, VPS_SSH_KEY, VPS_USER, env

### Community 93 - "build-and-push"
Cohesion: 0.33
Nodes (6): needs, runs-on, jobs, build-and-push, test, runs-on

### Community 94 - "steps"
Cohesion: 0.47
Nodes (6): steps, steps, name, run, uses, steps

### Community 105 - "agent-claude.sh"
Cohesion: 0.50
Nodes (3): HOME, PATH, agent-claude.sh script

### Community 107 - "on"
Cohesion: 0.50
Nodes (4): on, push, workflow_dispatch, branches

## Knowledge Gaps
- **2 isolated node(s):** `HOME`, `PATH`
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 368 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **77 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `ConcordRoom` connect `ConcordRoom` to `ConcordSharedController.php`, `PromptImageTest.php`, `Illuminate\Http\Request`, `ConcordRoomController`, `StateController.php`, `Illuminate\Http\Response`, `ConcordHubTest`, `Illuminate\Database\Eloquent\Model`?**
  _High betweenness centrality (0.070) - this node is a cross-community bridge._
- **What connects `HOME`, `PATH` to the rest of the system?**
  _2 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `AgentSession` be split into smaller, more focused modules?**
  _Cohesion score 0.06393606393606394 - nodes in this community are weakly interconnected._
- **Why does `AgentSession` connect `AgentSession` to `Illuminate\Http\JsonResponse`, `PromptImageTest.php`, `AgentSessionTest.php`, `StateController.php`, `Illuminate\Http\Response`, `Illuminate\Database\Eloquent\Model`?**
  _High betweenness centrality (0.027) - this node is a cross-community bridge._
- **Should `ConcordRoom` be split into smaller, more focused modules?**
  _Cohesion score 0.08056265984654731 - nodes in this community are weakly interconnected._
- **Why does `Setting` connect `Illuminate\Http\Response` to `AgentSession`, `Illuminate\Http\JsonResponse`, `PromptImageTest.php`, `StateController.php`, `Fallback`, `CouncilRoom`, `CouncilTest.php`, `Illuminate\Database\Eloquent\Model`?**
  _High betweenness centrality (0.024) - this node is a cross-community bridge._
- **Should `Illuminate\Http\JsonResponse` be split into smaller, more focused modules?**
  _Cohesion score 0.12681159420289856 - nodes in this community are weakly interconnected._