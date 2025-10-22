<?php

namespace AgentBill;

use GuzzleHttp\Client as HttpClient;
use Ramsey\Uuid\Uuid;

class Span
{
    public string $name;
    public string $traceId;
    public string $spanId;
    public array $attributes;
    public int $startTime;
    public ?int $endTime = null;
    public array $status = ['code' => 0];

    public function __construct(string $name, string $traceId, string $spanId, array $attributes)
    {
        $this->name = $name;
        $this->traceId = $traceId;
        $this->spanId = $spanId;
        $this->attributes = $attributes;
        $this->startTime = (int)(microtime(true) * 1_000_000_000);
    }

    public function setAttributes(array $attributes): void
    {
        $this->attributes = array_merge($this->attributes, $attributes);
    }

    public function setStatus(int $code, string $message = ''): void
    {
        $this->status = ['code' => $code, 'message' => $message];
    }

    public function end(): void
    {
        $this->endTime = (int)(microtime(true) * 1_000_000_000);
    }
}

class Tracer
{
    private array $config;
    private array $spans = [];
    private HttpClient $httpClient;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->httpClient = new HttpClient(['timeout' => 10]);
    }

    public function startSpan(string $name, array $attributes): Span
    {
        $traceId = str_replace('-', '', Uuid::uuid4()->toString());
        $spanId = substr(str_replace('-', '', Uuid::uuid4()->toString()), 0, 16);

        $attributes['service.name'] = 'agentbill-php-sdk';
        if (!empty($this->config['customer_id'])) {
            $attributes['customer.id'] = $this->config['customer_id'];
        }

        $span = new Span($name, $traceId, $spanId, $attributes);
        $this->spans[] = $span;
        return $span;
    }

    public function flush(): void
    {
        if (empty($this->spans)) {
            return;
        }

        $payload = $this->buildOTLPPayload();

        try {
            $response = $this->httpClient->post(
                $this->config['base_url'] . '/functions/v1/otel-collector',
                [
                    'json' => $payload,
                    'headers' => [
                        'Authorization' => 'Bearer ' . $this->config['api_key'],
                        'Content-Type' => 'application/json',
                    ],
                ]
            );

            if ($this->config['debug']) {
                echo "AgentBill flush: " . $response->getStatusCode() . "\n";
            }

            if ($response->getStatusCode() === 200) {
                $this->spans = [];
            }
        } catch (\Exception $e) {
            if ($this->config['debug']) {
                echo "AgentBill flush error: " . $e->getMessage() . "\n";
            }
        }
    }

    private function buildOTLPPayload(): array
    {
        return [
            'resourceSpans' => [
                [
                    'resource' => [
                        'attributes' => [
                            ['key' => 'service.name', 'value' => ['stringValue' => 'agentbill-php-sdk']],
                            ['key' => 'service.version', 'value' => ['stringValue' => '1.0.0']],
                        ],
                    ],
                    'scopeSpans' => [
                        [
                            'scope' => ['name' => 'agentbill', 'version' => '1.0.0'],
                            'spans' => array_map([$this, 'spanToOTLP'], $this->spans),
                        ],
                    ],
                ],
            ],
        ];
    }

    private function spanToOTLP(Span $span): array
    {
        $attributes = [];
        foreach ($span->attributes as $key => $value) {
            $attributes[] = ['key' => $key, 'value' => $this->valueToOTLP($value)];
        }

        return [
            'traceId' => $span->traceId,
            'spanId' => $span->spanId,
            'name' => $span->name,
            'kind' => 1,
            'startTimeUnixNano' => (string)$span->startTime,
            'endTimeUnixNano' => (string)($span->endTime ?? (int)(microtime(true) * 1_000_000_000)),
            'attributes' => $attributes,
            'status' => $span->status,
        ];
    }

    private function valueToOTLP($value): array
    {
        if (is_string($value)) {
            return ['stringValue' => $value];
        } elseif (is_int($value) || is_float($value)) {
            return ['intValue' => (int)$value];
        } elseif (is_bool($value)) {
            return ['boolValue' => $value];
        } else {
            return ['stringValue' => (string)$value];
        }
    }
}
