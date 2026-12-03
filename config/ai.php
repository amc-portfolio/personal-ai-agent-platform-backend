<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Provider Configuration
    |--------------------------------------------------------------------------
    |
    | The platform uses an OpenAI-compatible provider abstraction backed by
    | llama.cpp `llama-server` by default. No model server URL is hardcoded;
    | all connection details come from environment configuration so the model
    | and endpoint can be changed without modifying business logic.
    |
    */

    'provider' => env('AI_PROVIDER', 'llama-cpp'),

    'llama_cpp' => [
        'base_url' => env('LLAMA_SERVER_URL', 'http://127.0.0.1:8080'),
        'model' => env('LLAMA_MODEL', 'Qwen3.8-27B-UD-Q4_K_M'),
        'api_key' => env('LLAMA_API_KEY', ''),
        'timeout' => (int) env('LLAMA_TIMEOUT_SECONDS', 120),
        'connect_timeout' => (int) env('LLAMA_CONNECT_TIMEOUT_SECONDS', 10),
        'max_tokens' => (int) env('LLAMA_MAX_TOKENS', 1024),
        'temperature' => (float) env('LLAMA_TEMPERATURE', 0.7),
        'top_p' => (float) env('LLAMA_TOP_P', 0.95),
        'stream' => env('LLAMA_STREAM', 'true') === 'true',
        'jinja' => env('LLAMA_JINJA', 'true') === 'true',
    ],

    /*
    |--------------------------------------------------------------------------
    | Agent Execution Limits
    |--------------------------------------------------------------------------
    |
    | Bounds for the agent execution loop to prevent runaway model/tool
    | interaction on a modest local machine.
    |
    */

    'agent' => [
        'max_steps' => (int) env('AI_MAX_STEPS', 10),
        'max_tool_calls_per_step' => (int) env('AI_MAX_TOOL_CALLS_PER_STEP', 5),
        'max_total_tool_calls' => (int) env('AI_MAX_TOTAL_TOOL_CALLS', 20),
    ],

];
