# AI Agent Documentation (Phase 2)

## Overview

The platform integrates a locally hosted AI model through llama.cpp `llama-server`, exposing an OpenAI-compatible API. The backend uses a provider abstraction so the model server URL, model, and parameters are configured entirely through environment variables — nothing is hardcoded.

## Architecture

### Provider abstraction

`App\Ai\Providers\AiProviderInterface` defines the contract:
- `name()` — human-readable provider name
- `isAvailable()` — health check against the model server
- `chat()` — send messages, receive content or tool calls

`App\Ai\Providers\LlamaCppProvider` implements the contract against llama.cpp `llama-server`'s OpenAI-compatible `/v1/chat/completions` endpoint.

### Tool registry

`App\Ai\ToolRegistry` holds server-owned tool instances. Tools are registered explicitly by the application; the model can only call registered tools.

### Agent

`App\Ai\Agents\BasicAgent` runs a bounded model/tool loop:
1. Build conversation context from persisted history plus a system prompt
2. Ask the model for a response (with registered tools available)
3. For each tool call the model proposes, validate against the registry and execute
4. Feed results back to the model; repeat until a final text response or step limit
5. Return the assistant's content, tool call count, and step count

Hidden chain-of-thought is never exposed. Only concise tool activity and the final response are returned.

## Phase 2 tools

### Calculator (read-only)

A safe, side-effect-free arithmetic tool supporting `add`, `subtract`, `multiply`, `divide`. No filesystem, network, or shell access.

## Configuration

All AI settings live in `config/ai.php` and are sourced from `.env`:

| Variable | Default | Purpose |
|----------|---------|---------|
| `AI_PROVIDER` | `llama-cpp` | Provider selection |
| `LLAMA_SERVER_URL` | `http://127.0.0.1:8080` | llama-server endpoint |
| `LLAMA_MODEL` | `Qwen3.8-27B-UD-Q4_K_M` | Model identifier |
| `LLAMA_API_KEY` | `` | API key (unused by llama-server) |
| `LLAMA_TIMEOUT_SECONDS` | `120` | Request timeout |
| `LLAMA_CONNECT_TIMEOUT_SECONDS` | `10` | Connection timeout |
| `LLAMA_MAX_TOKENS` | `1024` | Max response tokens |
| `LLAMA_TEMPERATURE` | `0.7` | Sampling temperature |
| `LLAMA_TOP_P` | `0.95` | Top-p sampling |
| `LLAMA_STREAM` | `true` | Streaming (not yet used by agent) |
| `LLAMA_JINJA` | `true` | Enable `--jinja` chat template |
| `AI_MAX_STEPS` | `10` | Max agent loop steps |
| `AI_MAX_TOOL_CALLS_PER_STEP` | `5` | Max tool calls per step |
| `AI_MAX_TOTAL_TOOL_CALLS` | `20` | Max total tool calls |

## Starting llama-server

The model server is **not** started by the application. It must be run separately by the user or a process manager:

```bash
llama-server.exe --model <path-to-model> --port 8080 --jinja --host 127.0.0.1 --ctx-size 4096
```

The `--jinja` option is required for tool-calling support. The server binds to loopback only.

## Model

The developer's existing local model is used:

- `Qwen3.8-27B-UD-Q4_K_M.gguf` (27B parameters, Q4_K quantization, ~16.6 GB on disk)

This model runs on the developer's 32 GB machine. For the product's stated 16 GB RAM / CPU-only target, a smaller model (e.g. ~4B Q4 GGUF, roughly 2.5 GB weights) is the realistic default. Model choice is configurable via `LLAMA_MODEL` without code changes.

## Error handling

| Situation | Behavior |
|-----------|----------|
| Model server not running | Agent throws `RuntimeException`; controller returns `503` with `agent_unavailable` error code; user message remains durable; task marked `failed` |
| Model returns non-successful HTTP | `RuntimeException` with status code; task marked `failed` |
| Malformed model response | `RuntimeException`; task marked `failed` |
| Tool execution failure | Error returned to model as tool result; model decides how to respond |
| Max steps reached | Agent returns a fallback message indicating the limit was hit |

## Testing

- `tests/Unit/Ai/CalculatorToolTest.php` — unit tests for the calculator tool
- `tests/Unit/Ai/BasicAgentTest.php` — unit tests for the agent loop (mocked provider)
- `tests/Unit/Ai/ToolRegistryTest.php` — unit tests for the tool registry
- `tests/Unit/Ai/LlamaCppProviderTest.php` — unit tests for the provider (mocked HTTP)
- `tests/Feature/Api/MessageTest.php` — feature tests for message flow (mocked agent)

Tests that require a real model server are **not** run in ordinary CI. They are labeled and must be run manually against a running `llama-server` instance.

## Limitations

- The agent runs synchronously within the HTTP request (Phase 2). Background queue execution arrives in Phase 3.
- Streaming responses are not yet used by the agent (configured via `LLAMA_STREAM` but the provider request sets `stream: false`).
- A 27B Q4 model on CPU-only inference is slow (~6–7 tokens/sec). For interactive use on 16 GB RAM, a smaller model is recommended.
- Only one model can be loaded at a time; do not run multiple heavy models simultaneously.
- `reasoning_content` from Qwen models is stripped and never exposed to the user.
