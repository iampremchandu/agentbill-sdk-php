# AgentBill PHP SDK

OpenTelemetry-based SDK for automatically tracking and billing AI agent usage.

## Installation

### From GitHub (Recommended)
```json
{
    "repositories": [
        {
            "type": "vcs",
            "url": "https://github.com/YOUR-ORG/agentbill-php"
        }
    ],
    "require": {
        "agentbill/sdk": "dev-main"
    }
}
```

Then run:
```bash
composer install
```

### From Packagist
```bash
composer require agentbill/sdk
```

### From Source
```bash
git clone https://github.com/YOUR-ORG/agentbill-php.git
cd agentbill-php
composer install
```

## File Structure

```
agentbill-php/
├── README.md
├── composer.json
├── src/
│   ├── AgentBill.php
│   └── Tracer.php
└── examples/
    └── basic_usage.php
```

## Quick Start

```php
<?php

require 'vendor/autoload.php';

use AgentBill\AgentBill;

// Initialize AgentBill
$agentbill = AgentBill::init([
    'api_key' => 'your-api-key',
    'customer_id' => 'customer-123',
    'debug' => true,
]);

// Wrap your OpenAI client
$openai = $agentbill->wrapOpenAI($openaiClient);

// Use normally - all calls are automatically tracked!
$response = $openai->chat([
    'model' => 'gpt-4',
    'messages' => [
        ['role' => 'user', 'content' => 'Hello!']
    ]
]);

// Flush telemetry
$agentbill->flush();
```

## Features

- ✅ Zero-config instrumentation
- ✅ Accurate token & cost tracking
- ✅ Multi-provider support (OpenAI, Anthropic)
- ✅ Rich metadata capture
- ✅ OpenTelemetry-based

## Configuration

```php
$config = [
    'api_key' => 'your-api-key',        // Required
    'base_url' => 'https://...',         // Optional
    'customer_id' => 'customer-123',     // Optional
    'debug' => true,                     // Optional
];

$agentbill = AgentBill::init($config);
```

## Publishing to Packagist

### Prerequisites
1. Create a Packagist account at https://packagist.org/register/
2. Create a GitHub repository for the SDK

### Publishing Steps
1. Push code to GitHub: `agentbill-php`
2. Submit package to Packagist: https://packagist.org/packages/submit
3. Link GitHub repository
4. Packagist will auto-update on new releases

```bash
# Tag a release
git tag v1.0.0
git push origin v1.0.0
```

## GitHub Repository Setup

1. Create repository: `agentbill-php`
2. Push all files from `src/` directory
3. Ensure `composer.json` has correct autoload paths

## License

MIT
