<?php
define("APP_NAME", "AI-Powered Exam Preparation Planner");

/*
 * 5 LLM Providers via NVIDIA API — the app races all and uses the fastest reply.
 */

$AI_PROVIDERS = [
    [
        "name"  => "Nemotron 120B",
        "url"   => "https://integrate.api.nvidia.com/v1/chat/completions",
        "key"   => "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",
        "model" => "nvidia/nemotron-3-super-120b-a12b",
    ],
    [
        "name"  => "GLM 5.1",
        "url"   => "https://integrate.api.nvidia.com/v1/chat/completions",
        "key"   => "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",
        "model" => "z-ai/glm-5.1",
    ],
    [
        "name"  => "Gemma 3N",
        "url"   => "https://integrate.api.nvidia.com/v1/chat/completions",
        "key"   => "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",
        "model" => "google/gemma-3n-e2b-it",
    ],
    [
        "name"  => "GPT-OSS 120B",
        "url"   => "https://integrate.api.nvidia.com/v1/chat/completions",
        "key"   => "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",
        "model" => "openai/gpt-oss-120b",
    ],
    [
        "name"  => "Mistral Small 119B",
        "url"   => "https://integrate.api.nvidia.com/v1/chat/completions",
        "key"   => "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",
        "model" => "mistralai/mistral-small-4-119b-2603",
    ],
];
