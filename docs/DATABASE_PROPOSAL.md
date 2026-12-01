# Database Proposal (Phase 0)

**Status:** Proposed schema only. No database, migration, or table has been created.

## Engine and local operation

Use MySQL 8.4 from the existing Laragon installation as the primary application database, after confirming it starts and the connection works during Phase 1. Laravel 13 documents MySQL 5.7+ support, so the installed 8.4.3 is above the documented floor.[15] Production tables should use InnoDB, `utf8mb4`, foreign keys, and explicit indexes. Use SQLite only for fast isolated tests where schema behavior is compatible; keep at least one MySQL-backed feature/integration verification before releasing database-dependent phases.

This project uses Laravel's database queue at first to avoid adding Redis as a required service. Redis remains an optional future queue/cache backend; the installed Redis 5 package is old and is not selected as a dependency. Configure one queue worker by default.

## Proposed entities

- `users`: single local account initially; ordinary Laravel authentication columns. No public registration by default.
- `conversations`: owner, title, timestamps, optional archived/deleted timestamp.
- `messages`: conversation, server-assigned role, content, safe metadata JSON, created timestamp; paginate and define retention/deletion behavior.
- `agent_tasks`: owner, optional conversation, status enum/string, request summary, safe result summary, progress counters, cancellation flag, started/finished timestamps, bounded retry/error code.
- `task_events`: task, monotonic ID, event type, sanitized JSON payload, occurred timestamp; indexed for replay from `Last-Event-ID` and retention cleanup.
- `tool_executions`: task, registered tool identifier/version, permission class, sanitized argument summary/hash, status, timing, safe result summary/error code.
- `approval_requests`: task/user, immutable action summary, normalized-arguments hash, status, expiry, approved/rejected timestamps and actor; unique/locking semantics prevent double execution.
- `audit_events`: actor, action, target type/id, task, result, safe metadata, timestamp; append-oriented and access-controlled.
- `integration_connections`: user, provider, scopes, encrypted credential payload, expiry/status; no plaintext tokens in logs or API output.
- Optional later: `mcp_servers` and `mcp_tool_allowlist`; secrets encrypted, server configuration disabled until explicitly enabled.

## Relationships and indexes

`users 1—N conversations`, `conversations 1—N messages`, `users 1—N tasks`, `tasks 1—N task_events`, `tasks 1—N tool_executions`, `tasks 1—N approval_requests`, and user/task-linked audit and integrations. Index all ownership and foreign-key columns. Add compound indexes for `(user_id, updated_at)` conversation listing, `(user_id, status, created_at)` task listing, and `(task_id, id)` event replay. Add unique constraints for one-time approval/action semantics where appropriate. Use cascade/soft-delete policy only after the user-facing retention behavior is defined.

## Data rules

- Use UUIDs in external IDs; choose Laravel UUID support after scaffolding/version verification.
- Store timestamps in UTC and format as ISO-8601 in APIs.
- Store structured payloads in JSON only when queryable columns are not appropriate. Do not store hidden chain-of-thought.
- Keep full message/email content only as long as product behavior requires; provide conversation deletion and document integration token revocation.
- Encrypt OAuth refresh credentials using Laravel's application encryption key; backup and recovery of `APP_KEY` must be documented because losing it makes encrypted records unreadable.
- Do not store filesystem content in MySQL; generated files live under a configured private storage root, with metadata and authorized download routes.

## Open decisions before migrations

1. Define initial local account bootstrap and password reset/recovery.
2. Select task/message retention durations and whether conversation deletion hard-deletes related audit or message data.
3. Decide if events are retained in MySQL indefinitely or pruned after a documented period.
4. Confirm MySQL 8.4 service starts under Laragon and test collation/JSON/index behavior.
5. Decide file-report storage lifecycle and cleanup.

These choices must be resolved before the first production schema migration; do not use `migrate:fresh` on user data.

## Sources

[15] https://laravel.com/framework/docs/13.x/database — Laravel 13 Database Support
