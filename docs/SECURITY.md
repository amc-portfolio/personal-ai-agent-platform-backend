# Security Design (Phase 0 proposal)

**Status:** Requirements and design proposal only. No security control is implemented or audited yet.

## Trust boundaries and defaults

Treat the local workstation as the security boundary, not as proof of safety. Bind Laravel, Vite, the local model server, MySQL, Redis, and any future worker to loopback by default. Do not use `0.0.0.0`, router port forwarding, or public tunneling. Use a dedicated local account and strong session security. Frontend code is untrusted and cannot grant itself permissions.

Treat user-provided text, email bodies, web pages, downloaded documents, OCR, MCP descriptions/results, and model output as untrusted input. Delimit external content in model context and explicitly tell the model it cannot override tool policies. Prompt defenses are supplementary; authorization and argument validation must be enforced outside the model.

## Permission classes and approvals

- **Read:** search/list/read only within configured roots or granted OAuth scopes; bounded response sizes.
- **Modify:** create files, move/copy within allowed roots, create email drafts; validate target and log before/after metadata.
- **Destructive/external:** delete/overwrite, send email, submit forms/applications, or other consequential actions. Require an authenticated, explicit approval bound to the exact normalized operation, arguments hash, user, and expiry. Re-check authorization immediately before execution; reject stale or changed approvals.

No model tool may execute raw PHP, SQL, shell, unrestricted file operations, arbitrary HTTP requests, or unreviewed browser interactions.

## Filesystem

Configure permitted roots in backend-only environment/configuration. Resolve canonical paths, require the resulting path to remain beneath an approved root, block traversal and symlink escapes, reject device paths, validate file types/sizes, and use atomic writes where practical. Start with read/list and non-destructive create operations; destructive operations require approval and are logged. Keep generated reports under private storage and serve them only through ownership-checked routes.

## Browser and URL safety (Phase 5)

The worker must be independent, loopback-only, authenticated, and unavailable directly to the browser. Apply domain allowlists; parse and normalize URLs; block loopback/private/link-local/multicast/reserved and cloud metadata addresses; resolve hostnames and re-check redirects/DNS changes; limit request count, download size, execution time, concurrency, and navigation depth. Do not bypass CAPTCHA, login walls, or access restrictions. Confirm website terms and reasonable access rates.

## Credentials and APIs

Never commit `.env`, OAuth client secrets, refresh tokens, worker keys, or MCP credentials. Encrypt database-stored OAuth secrets and return only connection status/scope metadata to React. Request the smallest Gmail OAuth scopes possible; Google marks broad mailbox access and compose/modify scopes as restricted and sending as sensitive, with verification requirements depending on app use.[11] Send email only after showing exact recipient, subject, and body to the user.

Keep Laravel API requests authenticated with Sanctum session cookies and CSRF protection, CORS restricted to the approved local frontend origin, plus rate limits on login, task creation, approvals, and integrations.[3] Do not place server secrets in `VITE_*` variables.

## Logging and lifecycle

Audit authentication, task state changes, tool allow/deny outcomes, approvals, filesystem mutations, OAuth lifecycle, and external actions. Redact passwords, tokens, message bodies unless needed, and sensitive file contents. Keep audit/event retention documented. Enforce maximum agent steps, tool calls, task duration, output sizes, model timeout, queue retries, and browser concurrency. Use cooperative cancellation and clean resources after every operation.

## Verification required before release

Threat-model local CSRF/CORS, session theft, path traversal/symlink escape, prompt injection through mail/web/files, SSRF/redirects, tool schema bypass, approval replay, task ownership leaks, token-at-rest exposure, logs, queue retries, and malicious MCP servers. Add negative authorization and abuse tests. Do not call the project secure merely because it is local or uses a local model.

## Sources

[3] https://laravel.com/framework/docs/13.x/sanctum — Laravel 13 Sanctum
[11] https://developers.google.com/gmail/api/auth/scopes — Gmail API OAuth Scopes
