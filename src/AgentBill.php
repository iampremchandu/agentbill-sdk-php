<?php

namespace AgentBill;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\Exception\GuzzleException;

class AgentBill
{
    private array $config;
    private Tracer $tracer;

    public function __construct(array $config)
    {
        $this->config = array_merge([
            'base_url' => 'https://uenhjwdtnxtchlmqarjo.supabase.co',
            'debug' => false,
        ], $config);

        $this->tracer = new Tracer($this->config);
    }

    public static function init(array $config): self
    {
        return new self($config);
    }

    public function wrapOpenAI(object $client): object
    {
        $originalMethod = [$client, 'chat'];
        $tracer = $this->tracer;

        $client->chat = function (array $params) use ($originalMethod, $tracer) {
            $startTime = microtime(true);

            $span = $tracer->startSpan('openai.chat.completion', [
                'model' => $params['model'] ?? 'unknown',
                'provider' => 'openai',
            ]);

            try {
                $response = call_user_func($originalMethod, $params);

                $latency = (microtime(true) - $startTime) * 1000;
                $span->setAttributes([
                    'response.prompt_tokens' => $response['usage']['prompt_tokens'] ?? 0,
                    'response.completion_tokens' => $response['usage']['completion_tokens'] ?? 0,
                    'response.total_tokens' => $response['usage']['total_tokens'] ?? 0,
                    'latency_ms' => $latency,
                ]);
                $span->setStatus(0);

                return $response;
            } catch (\Exception $e) {
                $span->setStatus(1, $e->getMessage());
                throw $e;
            } finally {
                $span->end();
            }
        };

        return $client;
    }

    public function wrapAnthropic(object $client): object
    {
        $originalMethod = [$client, 'messages'];
        $tracer = $this->tracer;

        $client->messages = function (array $params) use ($originalMethod, $tracer) {
            $startTime = microtime(true);

            $span = $tracer->startSpan('anthropic.message', [
                'model' => $params['model'] ?? 'unknown',
                'provider' => 'anthropic',
            ]);

            try {
                $response = call_user_func($originalMethod, $params);

                $latency = (microtime(true) - $startTime) * 1000;
                $span->setAttributes([
                    'response.input_tokens' => $response['usage']['input_tokens'] ?? 0,
                    'response.output_tokens' => $response['usage']['output_tokens'] ?? 0,
                    'latency_ms' => $latency,
                ]);
                $span->setStatus(0);

                return $response;
            } catch (\Exception $e) {
                $span->setStatus(1, $e->getMessage());
                throw $e;
            } finally {
                $span->end();
            }
        };

        return $client;
    }

    public function trackSignal(array $params): void
    {
        $url = ($this->config['base_url'] ?? 'https://uenhjwdtnxtchlmqarjo.supabase.co') . '/functions/v1/record-signals';
        
        $payload = [
            'event_name' => $params['event_name'] ?? '',
            'revenue' => $params['revenue'] ?? 0,
            'customer_id' => $this->config['customer_id'] ?? null,
            'timestamp' => time(),
            'data' => $params['data'] ?? []
        ];
        
        try {
            $httpClient = new HttpClient();
            $httpClient->post($url, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->config['api_key'],
                    'Content-Type' => 'application/json'
                ],
                'json' => $payload,
                'timeout' => 10
            ]);
            
            if ($this->config['debug']) {
                echo "[AgentBill] Signal tracked: {$params['event_name']}, revenue: \${$params['revenue']}\n";
            }
        } catch (GuzzleException $e) {
            if ($this->config['debug']) {
                echo "[AgentBill] Failed to track signal: {$e->getMessage()}\n";
            }
        }
    }

    public function flush(): void
    {
        $this->tracer->flush();
    }
}
