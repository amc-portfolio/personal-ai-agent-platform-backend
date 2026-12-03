# Development Roadmap and Phase Gates

This repository is still in Phase 0. Every major phase requires a user-facing result report and explicit approval before starting the next phase. No implementation phase is approved by the Phase 0 planning approval.

## Phase 0 — Architecture and planning

- [x] Inspect exact workspace/repository boundaries and preserve existing data.
- [x] Inspect installed runtimes/services and verify key framework compatibility against official docs.
- [x] Propose architecture, data model, API contracts, security rules, directory layout, and staged roadmap.
- [x] Create root/nested agent instructions and initial documentation.
- [x] Present Phase 0 deliverables and obtain approval before Phase 1. (Approved Dec 03 2026 — retroactive ratification of existing Phase 1 work.)

## Phase 1 — Project foundation

Create Laravel 13 backend and React + TypeScript + Vite frontend directly inside their exact separate repository directories. Implement local-only login/session auth, safe API connection, a basic responsive chat shell, minimal persistence and migrations. Establish test/build commands and complete Windows installation docs. Acceptance: clean installs/builds/tests, login/logout, authenticated API request from frontend with CSRF/CORS verified. Stop for approval.

Status: COMPLETE and user-approved (Dec 03 2026). Backend tests 33/33, frontend tests 13/13. Ready for Phase 2 upon separate approval.

## Phase 2 — Local AI

Set up the initial runtime only after approval: llama.cpp `llama-server` (user-run endpoint or a project-owned install, decided in this phase), with Ollama as an optional alternative only if the user explicitly approves it; choose the model (the developer's Qwen 3.8 27B Q4 or a lighter quantization suited to the 16 GB CPU-only target); define provider abstraction; implement persisted chat and one safe real tool; test model tool calls empirically (valid, invalid, refused, timeout, unavailable); measure memory/latency. Acceptance: a real local model response and verified tool execution, with graceful failure and capability diagnostics. Stop for approval.

## Phase 3 — Agent core

Implement explicit tool registry, bounded execution loop, persistent task/event history, database queue handling, cooperative cancellation, private Reverb event broadcasting, approval workflow, audit events and frontend progress/approval UI. Test state transitions, authorization, event replay/deduplication, cancellation and denial. Stop for approval.

## Phase 4 — Local file management

Implement configured roots, path/symlink protections, read/list/create/move/copy/rename and approval-gated destructive operations. Use a designated sample directory and security tests. Stop for approval.

## Phase 5 — Browser automation

Before creating any worker directory, discuss and approve its location. Then build a standalone Node/Playwright worker, authenticate Laravel-to-worker calls, test it independently, apply URL/SSRF/time/concurrency restrictions, document the contract, and only then integrate. No CAPTCHA/access-control bypass. Stop for approval.

## Phase 6 — Job research

Add permitted job sources, extraction and normalization, deduplication, ranking, source links, honest missing values, CSV/XLSX exports, and source-level tests against permitted sites. Never auto-submit applications. Stop for approval.

## Phase 7 — Gmail

Set up official Google OAuth/API with least privilege; implement search/read/thread and draft flows; encrypt refresh tokens. Sending requires explicit approval of exact message content. Test with the user's own account only after consent. Stop for approval.

## Phase 8 — MCP

Implement MCP client configuration, server/tool discovery, explicit allowlisting, permission mapping, timeout/error handling, connection lifecycle, and test servers. Treat servers as untrusted plugins. Stop for approval.

## Phase 9 — Integration and optimization

Run end-to-end workflows, clean-install test, security/performance review, recovery/cancellation tests, documentation cross-check, low-resource tuning, and final report. Report all known gaps; no feature is marked complete without real verification.

## Global change gates

No paid APIs/cloud are required for the initial implementation. No unnecessary dependencies. No changes to Git remotes/history. No multiple runtime agents in the initial build. No feature may be described as functional until exercised with the real dependency or explicitly labeled as mocked/incomplete.