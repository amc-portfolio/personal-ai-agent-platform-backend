# Architecture

**Status:** Phase 0 design artifact; Phase 1 (Project Foundation) is implemented and user-approved. Laravel 13 backend + React 19 + TypeScript + Vite frontend are scaffolded with passing test suites (backend 33/33, frontend 13/13). Phase 2 (Local AI Integration with llama-server) requires separate approval.

## Deployment boundary

The platform runs on one Windows machine. The React SPA and Laravel API run as independent local development processes, with a separate local Reverb WebSocket process for live updates. Laravel binds to loopback and is the authority for identity, permissions, data persistence, task execution, tool selection, approvals, and audit history. The browser never talks directly to the local model server, Gmail tokens, the filesystem service, MCP server secrets, or the future browser worker.

```text
Browser UI (React + TypeScript + Vite, localhost:5173)
        ├── credentialed HTTP (/api/v1) ─────────► Laravel API (localhost:8000)
        └── private WebSocket subscription ─────► Laravel Reverb (localhost:8080)
                                                   ▲
                                  persisted event broadcast
                                                   │
Laravel API ───────────────────────────────────────┘
    ├── MySQL (persistent application data)
    ├── database queue (initial default)
    ├── llama.cpp llama-server (OpenAI-compatible; loopback port from environment)
    ├── registered internal tools (filesystem roots, reports)
    ├── Gmail API (OAuth; least privilege; send requires approval)
    ├── MCP client (configured servers; explicit tool allowlist)
    └── future authenticated browser worker (location requires approval)
```

## Responsibilities

- **Frontend:** conversations, Markdown rendering, task progress, approvals, settings, integration status, reports and downloads. It is a view/client, not a policy enforcement layer.
- **Laravel HTTP/API:** authentication, validation, ownership checks, rate limits, stable response resources, task/approval commands.
- **Application services:** conversation orchestration, registered-tool execution, permissions, approvals, filesystem root policy, integration adapters and audit events.
- **Persistence:** MySQL stores users, conversations/messages, tasks/events, executions, approvals, audit records and encrypted integration configuration.
- **Queue:** persistent database queue is the initial low-concurrency choice; Redis is optional later. Long-running agent work is queued and can outlive a browser connection.
- **Real-time delivery:** Laravel Reverb broadcasts private task events to authorized browser clients. Persist each event before broadcasting; the database remains the source of truth for reconnect and history. Avoid holding an API request open for the duration of model inference.
- **AI provider:** llama.cpp `llama-server` is the initial runtime behind an OpenAI-compatible provider abstraction with no hardcoded server URL; model path, port, timeouts, and context size come from environment configuration. Ollama remains an optional alternative runtime only if explicitly approved. A first-party AI SDK is a candidate integration; validate actual tool-calling, streaming, and `--jinja` chat-template behavior against the selected model in Phase 2 before relying on it.
- **Browser automation:** separate Node + Playwright service in Phase 5, only after a location is approved and independent service tests pass.

## Request/task lifecycle

1. Authenticate the user and authorize the requested conversation.
2. Validate the user message; persist it and a pending task atomically.
3. Dispatch a bounded queue job and return `202 Accepted` with the task identifier.
4. The orchestrator builds context from persisted messages, the explicit policy, and only registered tools permitted for this user/task.
5. Validate each model-proposed tool name and arguments against a server-owned schema and policy. Record the attempt before execution.
6. For an action requiring approval, persist a specific approval request, transition the task to `waiting_for_approval`, and resume only after an authorized approval.
7. Execute with time, size, retry, path/domain, and concurrency bounds. Persist the result and a task event.
8. Continue the model/tool loop only within configured step and token/time limits. Persist the assistant final response.
9. Mark the task completed/failed/cancelled and append an audit event. UI reconnection reads durable task/events rather than relying on browser memory.

## Task states

`pending → running → completed | failed | cancelled`; `running → waiting_for_approval → running` after approval, or `waiting_for_approval → cancelled` after rejection/expiry. State changes are explicit, validated transitions; cancellation is cooperative and checked between steps.

## Development structure

- Backend: Laravel app rooted directly in this repository; `app/Ai`, `app/Services`, `app/Jobs`, `app/Models`, `app/Http`, `routes`, `database`, `tests`, `docs`.
- Frontend: Vite app rooted directly in its separate repository; `src/components`, feature-oriented `src/features`, `src/services`, `src/hooks`, `src/types`, `src/pages`, `src/styles`, tests, and `docs`.
- Shared contract: canonical at backend `docs/API_CONTRACTS.md`, mirrored byte-for-byte in the frontend repository. Keep the two repositories independently usable and do not add a third workspace repository.

## Design constraints

One primary runtime agent; no multi-agent orchestration in the initial build. No unrestricted shell or SQL tool. No browser-worker directory until the separate project location is approved. Do not bind local-only services to `0.0.0.0`. This system is not a public multi-tenant service in the initial scope.

## References

- Laravel documents a first-party AI SDK with agent tools, streaming, human approvals, and queues; it is a candidate integration for an OpenAI-compatible llama.cpp endpoint (tool-calling depends on the model's chat template and the server's `--jinja` option). This is a candidate, not proof of local model behavior.[2][19]
- Laravel Sanctum supports cookie/session authentication for separate SPAs and API token authentication; this design selects the SPA session mode for localhost.[3]
- Laravel queues support database backends and asynchronous jobs.[4]
- Laravel broadcasting sends server-side events over WebSockets; Reverb is the proposed local broadcaster, with private channel authorization and persisted event history for recovery.[14]
- MCP standardizes tool/resource/prompt interchange over JSON-RPC; internal Laravel tools remain native unless MCP interoperability benefits justify an adapter.[10]

## Sources

[2] https://laravel.com/framework/docs/13.x/ai-sdk — Laravel 13 AI SDK
[3] https://laravel.com/framework/docs/13.x/sanctum — Laravel 13 Sanctum
[4] https://laravel.com/framework/docs/13.x/queues — Laravel 13 Queues
[10] https://modelcontextprotocol.io/specification/2025-11-25 — MCP Specification 2025-11-25
[14] https://laravel.com/framework/docs/13.x/broadcasting — Laravel 13 Broadcasting and Reverb
[19] https://github.com/ggml-org/llama.cpp — llama.cpp (llama-server, OpenAI-compatible API, `--jinja`)
