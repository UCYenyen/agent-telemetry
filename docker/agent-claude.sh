#!/bin/sh
# Runs Claude Code on the host as ubuntu. Agent Host launches it through nsenter + runuser
# (AgentSessionManager::command) and installs it at /home/ubuntu/applications/agent-claude.sh.
#   AGENT_WORKDIR     folder to start in; the ubuntu home folder when unset or not reachable
#   AGENT_SESSION_ID  the conversation this VPS session owns
#   AGENT_RESUME=1    reopen that conversation when it has a transcript
export HOME=/home/ubuntu
export PATH=/home/ubuntu/.local/bin:/usr/local/bin:/usr/bin:/bin
cd "${AGENT_WORKDIR:-$HOME}" 2>/dev/null || cd "$HOME" || exit 1

if [ -n "$AGENT_SESSION_ID" ]; then
    if [ "$AGENT_RESUME" = 1 ] && ls "$HOME"/.claude/projects/*/"$AGENT_SESSION_ID".jsonl >/dev/null 2>&1; then
        set -- --resume "$AGENT_SESSION_ID" "$@"
    else
        set -- --session-id "$AGENT_SESSION_ID" "$@"
    fi
fi

exec claude "$@"
