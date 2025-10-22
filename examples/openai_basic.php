<?php

require 'vendor/autoload.php';

use AgentBill\AgentBill;

// Initialize AgentBill with your API key
$agentbill = AgentBill::init([
    'api_key' => getenv('AGENTBILL_API_KEY') ?: 'your-api-key',
    'base_url' => getenv('AGENTBILL_BASE_URL'),
    'customer_id' => 'customer-123',
    'debug' => true,
]);

// Wrap your OpenAI client
$openai = $agentbill->wrapOpenAI($openaiClient);

// Use OpenAI normally - tracking is automatic!
$response = $openai->chat([
    'model' => 'gpt-4o-mini',
    'messages' => [
        ['role' => 'system', 'content' => 'You are a helpful assistant.'],
        ['role' => 'user', 'content' => 'What is the capital of France?']
    ]
]);

echo $response['choices'][0]['message']['content'] . PHP_EOL;

// All usage (tokens, cost, latency) is automatically tracked to your AgentBill dashboard

// Flush telemetry before script ends
$agentbill->flush();
