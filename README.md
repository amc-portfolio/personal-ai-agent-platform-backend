# Personal AI Agent Platform — Backend

Laravel API and agent runtime for a local personal AI assistant. The frontend is a separate React + TypeScript repository at `../personal-ai-agent-platform-frontend`.

**Current status:** Phase 0 planning only. This directory does not yet contain a Laravel application. No feature, integration, or test suite is implemented.

## Project decisions

- Separate backend/frontend Git repositories; this repository owns the backend and canonical cross-project docs.
- Proposed Laravel 13 + PHP 8.4, MySQL, Sanctum local SPA authentication, database queue, and llama.cpp (`llama-server`) serving the local Qwen model behind an OpenAI-compatible provider adapter (Ollama is an optional alternative only).
- Services should bind to loopback; tools are allowlisted, validated, audited and permission-gated.
- Follow the workspace approval gates; do not scaffold until Phase 0 is accepted.

## Documentation

- `../AGENTS.md` — shared workspace instructions.
- `AGENTS.md` — backend-specific instructions.
- `docs/ARCHITECTURE.md` — proposed architecture.
- `docs/API_CONTRACTS.md` — canonical proposed API contract (mirrored in the frontend repository).
- `docs/DATABASE_PROPOSAL.md` — proposed data model.
- `docs/COMPATIBILITY.md` — checked environment/framework compatibility.
- `docs/SECURITY.md` — proposed security controls.
- `docs/DEVELOPMENT_ROADMAP.md` — phase sequence and gates.
- `docs/INSTALLATION.md` — current machine inventory and intended local setup; not yet complete instructions.

See the master project specification in the workspace's preserved `prompt.txt`.