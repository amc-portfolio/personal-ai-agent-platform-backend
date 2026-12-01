# Windows Installation Notes (Phase 0)

**Status:** Environment inventory and intended setup only. The application has not been scaffolded and these are not yet complete installation instructions.

## Current machine inventory

- Windows 11; workspace on `D:`.
- Laragon exists at `C:\laragon`.
- PHP CLI: 8.4.12 x64 NTS; PDO MySQL and SQLite plus common Laravel extensions are loaded.
- Composer PHAR: 2.10.3 works through `php 'C:/ProgramData/ComposerSetup/bin/composer.phar'`; the bare `composer` command currently fails in the bash shell due to its path resolution.
- Node.js 26.13.0 and npm 11.20.0 are on PATH.
- Laragon MySQL distributions: 8.0.40 and 8.4.3. Redis 5.0.14.1 is present but will not be required initially.
- llama.cpp build 12144 (Vulkan) with `llama-server.exe` exists under the Hermes installation at `C:\Users\Aark\AppData\Local\hermes\tools\llamacpp-vulkan-12144-win32-x64\`, alongside the developer's model `C:\Users\Aark\AppData\Local\hermes\models\Qwen3.8-27B-UD-Q4_K_M.gguf` (16 GB). Those files belong to the Hermes installation, not this project; the project must not modify them, and no `llama-server` process was running at check time.
- Ollama is not on PATH and was not verified as installed. It is an optional alternative runtime only.

## Planned local services and ports

- Laravel API: `127.0.0.1:8000`.
- Vite development server: `127.0.0.1:5173`.
- Laravel Reverb WebSocket server (after the realtime phase): `127.0.0.1:8080`.
- llama.cpp `llama-server` (initial runtime, after Phase 2 setup): bound to loopback on a port chosen in documented local environment configuration; never hardcode the URL in the application. The llama-server default port 8080 conflicts with the planned Reverb port, so a different port (for example 8090) must be chosen at setup time.
- MySQL: a server responded on `127.0.0.1:3306` and identified itself as version 8.0.40; use this active service initially after verifying credentials. MySQL 8.4.3 is installed as an alternative but is not active on that port. Never assume default credentials or start a second version on the same port.
- Queue: Laravel database queue with one worker initially; Redis is not needed.
- Redis: optional only. The bundled 5.0.14.1 server did not answer on `127.0.0.1:6379`; it is not part of the initial setup.

## Fix the current shell tools

### Composer in Git Bash / Hermes terminal

Composer is already installed and the PHAR works; its POSIX launcher mishandles its Windows path in this shell. No Windows PATH change is needed. For the current terminal, define:

```bash
composer() {
  php 'C:/ProgramData/ComposerSetup/bin/composer.phar' "$@"
}
composer --version
```

To keep this function in future Git Bash sessions, add the function definition to `~/.bashrc`, then run `source ~/.bashrc`. In PowerShell, try the Windows launcher directly:

```powershell
& 'C:\ProgramData\ComposerSetup\bin\composer.bat' --version
```

Expected check: Composer reports 2.10.3 and PHP resolves to Laragon PHP 8.4.12. Use `where.exe php` / `where.exe composer` in PowerShell or `command -v php` in Git Bash to diagnose resolution. Do not remove or rename the Composer launchers.

### llama.cpp `llama-server` (initial runtime)

Phase 2 first decides, with user approval, between pointing the provider endpoint at a user-run `llama-server` or a project-owned llama.cpp install. Either way:

- The server is bound to loopback only, and the base URL, model path, port, timeouts, and context size come from documented local environment configuration — never hardcoded in the application.
- Tool calling requires the server's `--jinja` chat-template option and a model that follows tool schemas; verify empirically in Phase 2 before relying on it.[19]
- A sample start shape (to be verified on this machine during Phase 2):

```powershell
& 'C:\Users\Aark\AppData\Local\hermes\tools\llamacpp-vulkan-12144-win32-x64\llama-server.exe' `
  -m <model.gguf> `
  --host 127.0.0.1 --port <chosen port> `
  --jinja
```

The 16 GB Qwen 3.8 27B Q4 model is usable on this 31.9 GiB machine but heavy for CPU/Vulkan inference; benchmark memory and latency in Phase 2 before promising interactive speed, and for the product's 16 GB CPU-only target prefer a much smaller model. No server or model configuration has been performed yet.

### Ollama on Windows (optional alternative, only after explicit approval to install)

Download and run the official OllamaSetup installer from [ollama.com/download/windows](https://ollama.com/download/windows). The official Windows app runs in the background and makes the `ollama` CLI available in a newly opened terminal; the local API listens at `http://localhost:11434`.[16] Then open a fresh PowerShell window and verify:

```powershell
ollama --version
ollama pull qwen3:4b
ollama list
curl.exe http://127.0.0.1:11434/api/tags
```

`qwen3:4b` is the proposed small local model; the pull downloads about 2.5 GB of weights. Stop if you do not have that disk space or want a different model. The model must still pass real tool-call tests before Phase 2 is considered complete. Ollama has not been installed yet.

### MySQL and Redis

MySQL is already responding at `127.0.0.1:3306` as version 8.0.40, so do not start another MySQL version on that port. In Laragon, use its tray menu to start/stop and inspect registered services; Laragon documents `Start All` and service management in the tray context menu.[17][18] Database credentials were not tested. Verify your configured account with HeidiSQL or the MySQL client; do not guess a password. If switching to MySQL 8.4.3 later, stop the active 8.0.40 service first and confirm which port the new version uses.

Redis is **not needed** for the initial plan because Laravel's database queue is sufficient. The Redis 5.0.14.1 binary exists, but the local port check found no responding server. I recommend leaving it off. If a later phase specifically needs Redis, first review whether Laragon has registered it in its tray service menu and keep it bound to loopback; do not expose port 6379 to the LAN.

## Planned start commands after scaffolding

These commands are a proposal, not yet executable in the empty repositories:

```bash
# Backend, from the backend repository
php artisan serve --host=127.0.0.1 --port=8000
php artisan queue:work database --queue=default --tries=1

# Frontend, from the frontend repository
npm run dev -- --host 127.0.0.1 --port 5173
```

Use Laragon to manage the currently active MySQL service; exact database creation and account commands will be added after the project scaffold and credential choice. Frontend API address must come from `VITE_API_BASE_URL`; secrets must never use `VITE_*`. Database, queue, ports, and the model server base URL belong in documented local environment configuration. Exact scheduler and service steps will be verified during implementation.

## Before Phase 1

1. Confirm Phase 0 design and compatibility report.
2. Check current Laravel 13 installer and package compatibility, then scaffold directly in the backend directory without replacing `.git`.
3. Scaffold the React TypeScript Vite project directly in the frontend directory without replacing `.git`.
4. Configure a new database, `.env`, Laravel key, Sanctum stateful local hosts, CORS and Vite API base URL; do not guess credentials.
5. Run migrations, backend tests, frontend tests/build, and a real browser/API auth round-trip.
6. Expand this document with exact commands, service setup, queue/scheduler operations, backup and recovery, and troubleshooting verified on this machine.

Do not run destructive database reset commands against a database that may contain user data.

## Sources

[16] https://docs.ollama.com/windows — Ollama on Windows
[17] https://laragon.org/docs/context-menu — Laragon Context Menu
[18] https://laragon.org/docs/quick-start — Laragon Quick Start
[19] https://github.com/ggml-org/llama.cpp — llama.cpp (llama-server, OpenAI-compatible API, `--jinja`)
