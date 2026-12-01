# API Contracts (Phase 0 proposal)

**Status:** Proposed contract for Phase 1–3; no endpoints are implemented yet. Canonical maintained version: `personal-ai-agent-platform-backend/docs/API_CONTRACTS.md`. Synchronized copy: `personal-ai-agent-platform-frontend/docs/API_CONTRACTS.md`. Keep both copies byte-for-byte identical and update them together.

## Conventions

- API base: `/api/v1`; JSON request/response; `Accept: application/json`.
- Auth: Laravel Sanctum stateful SPA cookie/session auth, same-site localhost origins, CSRF bootstrap at `/sanctum/csrf-cookie`, credentialed requests, no browser-stored bearer token. Verify CORS/stateful-domain settings with the actual ports during Phase 1.[3]
- IDs: UUIDs in external representations; UTC ISO-8601 timestamps.
- Success envelope: `{ "data": ..., "meta": ... }` (omit `meta` when unused).
- Error envelope: `{ "error": { "code": "validation_failed", "message": "...", "details": {}, "request_id": "..." } }`. `details` may be omitted. Never expose stack traces, secrets, internal file paths, prompt internals, or raw provider exceptions.
- Pagination: `{ "data": [], "meta": { "current_page": 1, "per_page": 25, "total": 0 } }`.
- Every resource lookup is scoped to the authenticated user; unauthorized and nonexistent records must not reveal other users' data.

## Authentication

| Method | Path | Purpose |
|---|---|---|
| GET | `/sanctum/csrf-cookie` | Initialize the CSRF cookie (Sanctum route). |
| POST | `/api/v1/login` | Validate local account credentials and establish session. |
| GET | `/api/v1/me` | Return the current user's safe profile. |
| POST | `/api/v1/logout` | Invalidate the local session. |

Login request: `{ "email": "...", "password": "..." }`. Do not include password in responses/logs. Authenticated routes return `401` when unauthenticated and `403` when disallowed. Setup/creation of the initial local account is a Phase 1 decision and must not ship a public registration route by default.

## Conversations and messages

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/v1/conversations` | Paginated current-user conversation list. |
| POST | `/api/v1/conversations` | Create a conversation; optional `{ "title": "..." }`. |
| GET | `/api/v1/conversations/{conversation}` | Conversation metadata and paginated messages. |
| PATCH | `/api/v1/conversations/{conversation}` | Change safe metadata such as title. |
| DELETE | `/api/v1/conversations/{conversation}` | Delete/soft-delete only the caller's conversation and associated data under documented retention rules. |
| POST | `/api/v1/conversations/{conversation}/messages` | Persist a user message, create a task, enqueue agent work; return `202 Accepted`. |

Message request: `{ "content": "..." }` (bounded text, proposed max 20,000 chars; configurable server-side). `202` response: `{ "data": { "message": { "id": "uuid", "role": "user", "content": "...", "created_at": "..." }, "task": { "id": "uuid", "status": "pending", "status_url": "/api/v1/tasks/{id}", "events_url": "/api/v1/tasks/{id}/events" } } }`.

Message roles are server-controlled (`user`, `assistant`, `tool`); the client cannot post tool results or system instructions. Message content rendered as Markdown is untrusted.

## Task status, events, and cancellation

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/v1/tasks/{task}` | Read task status, summary, timestamps, safe progress and pending-approval reference. |
| GET | `/api/v1/tasks/{task}/events?after_id={eventId}` | Read persisted events after a cursor for history/recovery. |
| POST | `/api/v1/tasks/{task}/cancel` | Request cooperative cancellation. |

Statuses: `pending`, `running`, `waiting_for_approval`, `completed`, `failed`, `cancelled`. Event types: `task.status`, `task.progress`, `tool.started`, `tool.completed`, `approval.required`, `message.delta`, `message.completed`, `task.error`. Each persisted event has an increasing `id` and JSON data `{ "task_id": "uuid", "occurred_at": "...", "payload": {} }`. The API history endpoint returns `{ "data": [events], "meta": { "next_after_id": "...", "has_more": false } }`. For live updates, Laravel broadcasts events on an owner-authorized private channel named `task.{task_id}` through Reverb; the database remains the durable source of truth.[14] The client should subscribe to the private channel, fetch event history after the last processed ID, and de-duplicate by ID to cover missed or repeated events. If WebSockets are unavailable, poll the task and event history endpoints with bounded backoff. Do not expose hidden reasoning or raw tool secrets in events. Laravel queues provide the asynchronous job mechanism.[4]

Cancellation returns `202` if accepted; final state is read from the task resource. Terminal tasks cannot be cancelled. Retry and worker concurrency are server policy, not client request fields.

## Approvals

| Method | Path | Purpose |
|---|---|---|
| GET | `/api/v1/approvals?status=pending` | List approval requests owned by the caller. |
| GET | `/api/v1/approvals/{approval}` | Read exact proposed action and consequence summary. |
| POST | `/api/v1/approvals/{approval}/approve` | Approve the displayed, unchanged operation. |
| POST | `/api/v1/approvals/{approval}/reject` | Reject the operation. |

Approval is bound to an immutable action summary, normalized arguments hash, user, and expiry. If parameters change, approval is invalid. Approval does not bypass server authorization or tool validation. Sending email must display recipient, subject, and body. Deletion/moves must display exact paths and items. Repeated approvals are idempotently rejected/answered.

## Tool and task history

`GET /api/v1/tasks/{task}/executions` returns safe tool name, permission category, sanitized arguments summary, status, timestamps, and result summary. Raw secrets, hidden reasoning, full sensitive content, arbitrary PHP/SQL, and stack traces are never returned. Audit data is append-only from application behavior; expose only records appropriate to the current user.

## Initial error/status mapping

- `400` malformed request; `401` unauthenticated; `403` unauthorized; `404` absent/out-of-scope resource; `409` invalid task/approval state; `422` validation error; `429` rate-limited; `500` sanitized unexpected error; `503` unavailable dependency (e.g., the local model server).
- All errors use the error envelope. Provider failures do not echo credentials or raw provider payloads.

## Frontend configuration

Read `VITE_API_BASE_URL` from the frontend environment (planned local default `http://127.0.0.1:8000`). The Vite origin is planned as `http://127.0.0.1:5173`. Credentialed CORS and Sanctum configuration must be verified in Phase 1; ports/hostnames must be consistent for cookies/CSRF.

## Future browser-worker contract (not yet implemented)

Before Phase 5, approve the worker project location and finalize a versioned local HTTP contract. Proposed constraints: bind only to loopback; Laravel-to-worker authentication via a high-entropy secret or request signature; timestamp/nonce/request ID; strict request/response schemas; explicit allowed URL/domain policy; resolve and reject private, loopback, link-local, and metadata IP destinations; bounded navigation/action timeouts, page size, browser concurrency, and retries; structured error codes; deterministic browser/context cleanup. Do not expose arbitrary browser-control methods or accept unauthenticated remote clients. This paragraph is a design boundary, not an authorization to create the worker.

## References

Sanctum documents cookie/session SPA authentication and CSRF-protected stateful requests.[3] Laravel queues support asynchronous processing and persistent queue backends.[4] Laravel broadcasting uses WebSockets with authorized channels; Reverb is the proposed local broadcast driver.[14]

## Sources

[3] https://laravel.com/framework/docs/13.x/sanctum — Laravel 13 Sanctum
[4] https://laravel.com/framework/docs/13.x/queues — Laravel 13 Queues
[14] https://laravel.com/framework/docs/13.x/broadcasting — Laravel 13 Broadcasting and Reverb
