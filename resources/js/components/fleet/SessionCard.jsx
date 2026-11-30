import { useApp } from '../../context/AppContext';
import { api } from '../../lib/api';
import { AGENTS, agentKind } from '../../lib/agents';
import AgentBadge from '../common/AgentBadge';
import OpenRouterToggle from '../common/OpenRouterToggle';
import FailoverBadge from './FailoverBadge';

const STATE_LABELS = { fallback_active: 'FAILOVER ACTIVE', working: 'THINKING & EXECUTING…' };

export default function SessionCard({ session, onOpenConsole }) {
    const { run, toast } = useApp();
    const kind = agentKind(session);
    const url = `/api/sessions/${session.id}`;

    const toggleOpenRouter = (enabled) => {
        toast(`${enabled ? 'Enabling' : 'Disabling'} OpenRouter API for session…`);
        run(() => api.patch(url, { use_openrouter: enabled }), `OpenRouter API ${enabled ? 'ENABLED' : 'DISABLED'} for session`);
    };

    const switchAgent = (agent) => {
        if (agent === kind) return;
        if (window.confirm(`Switch "${session.title || session.name}" to ${AGENTS[agent].label}? ${agent === 'openrouter' ? 'Prompts go to the OpenRouter API.' : 'The agent is relaunched in its tmux session.'} Auto-failover is turned off.`)) {
            run(() => api.patch(url, { agent }), `Session switched to ${AGENTS[agent].label}`);
        }
    };

    const toggleFailover = () => {
        run(() => api.patch(url, { fallback_enabled: !session.fallback_enabled }), 'Failover configuration updated');
    };

    const restart = () => {
        if (window.confirm(`Restart "${session.title || session.name}"? The agent process is relaunched in the same tmux session${kind === 'claude' ? ' and resumes its last conversation' : ''}.`)) {
            run(() => api.post(`${url}/restart`), 'Session restarted.');
        }
    };

    const stop = () => {
        if (window.confirm(`Terminate "${session.title || session.name}" (${session.name})? The agent's tmux session is stopped.`)) {
            run(() => api.delete(url), 'Session terminated.');
        }
    };

    return (
        <li className={`session-card agent-${kind}`}>
            <div>
                <div className="session-top">
                    <span className="session-name">{session.title}</span>
                    <AgentBadge kind={kind} label={kind === 'openrouter' ? 'OPENROUTER API' : undefined} />
                    <select className="agent-switch" value={kind} onChange={(event) => switchAgent(event.target.value)} aria-label="Provider" title="Provider this session runs on">
                        {Object.entries(AGENTS).map(([value, agent]) => (
                            <option key={value} value={value}>
                                {agent.label}
                            </option>
                        ))}
                    </select>
                    <OpenRouterToggle on={kind === 'openrouter'} onToggle={toggleOpenRouter} title="Toggle whether this agent uses OpenRouter API" />
                    <FailoverBadge session={session} onToggle={toggleFailover} />
                </div>
                <div className="session-specs">
                    <span className={`state ${session.state === 'working' ? 'working' : 'idle'}`}>
                        <span className="dot" /> {STATE_LABELS[session.state] ?? 'READY'}
                    </span>
                    <span className="spec-chip">{session.model || 'default'}</span>
                    <span className="spec-chip">{session.name}</span>
                    {session.messages_count > 0 && (
                        <span className="spec-chip">
                            {session.messages_count} MSG{session.messages_count > 1 ? 'S' : ''}
                        </span>
                    )}
                    {session.last_prompt && (
                        <span className="spec-chip" title={session.last_prompt}>
                            * {session.last_prompt.slice(0, 42)}{session.last_prompt.length > 42 ? '…' : ''}
                        </span>
                    )}
                </div>
            </div>
            <div className="actions">
                <button type="button" className="prompt-trigger" onClick={() => onOpenConsole(session.id)}>
                    Open console
                </button>
                {session.remote_url && (
                    <a href={session.remote_url} target="_blank" rel="noreferrer" className="btn ghost">
                        REMOTE ↗
                    </a>
                )}
                <button type="button" className="quiet" onClick={restart} title="Restart session" aria-label={`Restart ${session.title || session.name}`}>
                    Restart
                </button>
                <button type="button" className="quiet" onClick={stop} title="Terminate session" aria-label={`Terminate ${session.title || session.name}`}>
                    Stop
                </button>
            </div>
        </li>
    );
}
