# Compatibility and Environment Report (Phase 0)

**Checked:** 2026-11-28. This is an inspection report; no dependency installation or service configuration was performed.

## Proposed framework/runtime baseline

| Component | Proposed choice | Machine check / compatibility |
|---|---|---|
| Laravel | 13.x | Laravel 13 requires PHP 8.3+ and its published supported range includes PHP 8.3–8.5. PHP 8.4.12 is within that range.[1] |
| PHP | Laragon PHP 8.4.12 x64 NTS | Present on PATH. `pdo_mysql`, `pdo_sqlite`, `curl`, `mbstring`, `intl`, `openssl`, `fileinfo`, `zip`, and other standard extensions were loaded. |
| Composer | Composer 2.10.3 | Composer PHAR works when invoked using Laragon PHP: `php 'C:/ProgramData/ComposerSetup/bin/composer.phar' --version`. The `composer` PATH launcher currently fails because it tries to open a `/c/ProgramData/...` path in this shell. Use the explicit PHAR invocation unless that launcher is repaired and rechecked. |
| Node.js | 26.13.0 | Present. Official Node release information lists Node 26 as LTS at this check.[12] |
| npm | 11.20.0 | Present. |
| React/Vite | React + TypeScript SPA built with Vite | React docs document the Vite `react-ts` template; current Vite requires Node 20.19+ or 22.12+, so the detected Node version satisfies the stated floor.[6][7] |
| MySQL | MySQL 8.0.40 via Laragon | A server handshake succeeded on `127.0.0.1:3306` and identified itself as 8.0.40. Laravel 13 documents MySQL 5.7+ support, so this version exceeds the documented floor; credentials were not tested.[15] MySQL 8.4.3 is also installed but is not currently the responding version. |
| Redis | Redis 5.0.14.1 via Laragon | Binary directory present but not on PATH; a TCP check to `127.0.0.1:6379` timed out. Do not depend on this older installation for Phase 1; use Laravel's database queue. |
| llama.cpp | Initial AI runtime | `llama-server.exe` (llama.cpp build 12144, Vulkan) exists at `C:\Users\Aark\AppData\Local\hermes\tools\llamacpp-vulkan-12144-win32-x64\` alongside the developer's model `C:\Users\Aark\AppData\Local\hermes\models\Qwen3.8-27B-UD-Q4_K_M.gguf` (16 GB). Those files belong to the Hermes installation, not this project; no `llama-server` process was running at check time. Phase 2 decides between pointing the provider endpoint at a user-run server or a project-owned llama.cpp install. Tool-calling requires the `--jinja` option and must be verified empirically.[19] |
| Ollama | Optional alternative runtime only | `ollama` was not found on PATH and common Windows install locations checked were absent. Not required by the initial plan; installation needs explicit approval. |
| Browser worker | Node + Playwright in Phase 5 | Not created and no location approved. |

## AI package decision

Laravel 13's first-party `laravel/ai` package is a viable candidate: the package documents tools, streaming, testing, and human tool approval and can target an OpenAI-compatible endpoint such as llama.cpp `llama-server`.[2][19] Use it only after checking the package version against the exact selected Laravel release. Tool-calling requires a suitable chat template and the server's `--jinja` option; confirm tool-calling empirically against the selected local model — provider-level support does not guarantee every model follows tool schemas reliably.

The developer's existing model is `Qwen3.8-27B-UD-Q4_K_M.gguf` (16 GB on disk; 27B parameters at Q4_K_M) — usable on this 31.9 GiB machine but heavy for CPU-only inference, so treat latency conservatively and benchmark before promising interactive speed. For the product's 16 GB RAM / CPU-only target, a much smaller model (for example a ~4B Q4 GGUF, roughly 2.5 GB of weights[9], or `qwen3:4b` if Ollama is later approved[8]) is the realistic default. Disk size is not total RAM: runtime, context length, other apps, and Windows overhead all add memory. Start with one model, a conservative context, one agent job at a time, and measured latency/memory.

## Planned dependency decisions

- Backend candidate: first-party `laravel/ai` for the OpenAI-compatible llama.cpp endpoint after a Phase 2 smoke test; Sanctum for session-based SPA auth; Laravel's database queue for asynchronous work. Laravel AI docs list tool/stream/approval features, but real model tool reliability remains to be tested.[2][19]
- Realtime candidate: Laravel Reverb with Laravel Echo and `pusher-js` in Phase 3; WebSockets are local, authenticated, and not a hosted dependency.[14]
- Frontend: React + TypeScript + Vite using the documented `react-ts` setup; Tailwind is required by the project spec. Add React Router only if routing/page navigation warrants it. Avoid a global state library until demonstrated necessary.[6][7]
- Later integrations: select and verify Gmail, Playwright, and MCP client libraries only in their respective approved phases. The MCP protocol is documented, but no implementation package is selected now.[10]
- Pin exact package versions and check licenses/transitive dependencies when implementation begins; no packages have been installed.

## Findings and blockers

- Both exact project directories exist and are empty except for independent `.git` metadata. They each have a configured GitHub `origin`, no commits, and no remote `main` branch currently available. Preserve the separate repository boundaries.
- Laragon is installed at `C:\laragon`; the MySQL server answering on `127.0.0.1:3306` identifies as 8.0.40. Database credentials have not been tested. Do not start MySQL 8.4.3 on the same port unless the currently active server is first stopped and the version switch is intentional.
- Redis 5.0.14.1 binaries are installed but no server answered on `127.0.0.1:6379`; Redis is not required for the initial database-queue plan.
- `composer` launcher resolution is broken in this bash environment, but direct Composer PHAR invocation succeeds. The composer folder is already on PATH; the issue is the POSIX launcher path under this shell. Use a shell function or the Windows `.bat` launcher rather than adding another PATH entry.
- Ollama was not found on PATH or in the common install locations checked. It is an optional alternative only; if the user approves it, the official Windows installation uses the OllamaSetup installer and runs the app in the background. No install was performed.[16]
- llama.cpp build 12144 (Vulkan) and the 16 GB `Qwen3.8-27B-UD-Q4_K_M.gguf` model exist under the Hermes installation (`C:\Users\Aark\AppData\Local\hermes\tools\llamacpp-vulkan-12144-win32-x64\`, `...\hermes\models\`). No `llama-server` process was running. Those files are not project-owned and must not be modified by the project; Phase 2 chooses between a user-run server endpoint or a project-owned llama.cpp install.
- No packages, models, services, or browser binaries were installed or changed.

## Sources

[1] https://laravel.com/framework/docs/13.x/releases — Laravel 13 Release Notes
[2] https://laravel.com/framework/docs/13.x/ai-sdk — Laravel 13 AI SDK
[6] https://vite.dev/guide — Vite Guide
[7] https://react.dev/learn/build-a-react-app-from-scratch — React: Build an App from Scratch
[8] https://docs.ollama.com/capabilities/tool-calling — Ollama Tool Calling
[9] https://ollama.com/library/qwen3:4b — Ollama Qwen3 4B Model
[10] https://modelcontextprotocol.io/specification/2025-11-25 — MCP Specification 2025-11-25
[12] https://nodejs.org/en/about/previous-releases — Node.js Release Schedule
[14] https://laravel.com/framework/docs/13.x/broadcasting — Laravel 13 Broadcasting and Reverb
[15] https://laravel.com/framework/docs/13.x/database — Laravel 13 Database Support
[16] https://docs.ollama.com/windows — Ollama on Windows
[19] https://github.com/ggml-org/llama.cpp — llama.cpp (llama-server, OpenAI-compatible API, `--jinja`)
