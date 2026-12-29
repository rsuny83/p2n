<?php

namespace Tests;

use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

/**
 * Answers like Stripe without leaving the computer, and remembers what it was asked.
 */
class FakeStripe implements ClientInterface
{
    /**
     * @var list<array{method: string, path: string, params: array<string, mixed>}>
     */
    public array $requests = [];

    /**
     * Path => answer, for the answers a test decides itself.
     *
     * @var array<string, array<string, mixed>>
     */
    public array $answers = [];

    public bool $isDown = false;

    public static function start(): self
    {
        ApiRequestor::setHttpClient($fake = new self);

        return $fake;
    }

    public function request($method, $absUrl, $headers, $params, $hasFile, $apiMode = 'v1', $maxNetworkRetries = null): array
    {
        $path = str_replace('https://api.stripe.com/v1/', '', strtok($absUrl, '?'));
        $this->requests[] = ['method' => $method, 'path' => $path, 'params' => $params];

        if ($this->isDown) {
            return [json_encode(['error' => ['type' => 'api_error', 'message' => 'Down']]), 500, []];
        }

        $answer = $this->answers["{$method} {$path}"] ?? match (true) {
            $method === 'get' && in_array($path, ['prices', 'checkout/sessions'], true) => ['object' => 'list', 'data' => []],
            $path === 'customers' => ['id' => 'cus_test', 'object' => 'customer'],
            $path === 'prices' => ['id' => 'price_test', 'object' => 'price'],
            $path === 'checkout/sessions' => ['id' => 'cs_test', 'object' => 'checkout.session', 'url' => 'https://checkout.stripe.com/pay'],
            default => ['id' => basename($path), 'object' => 'thing'],
        };

        return [json_encode($answer), isset($answer['error']) ? 400 : 200, []];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function sentTo(string $method, string $path): ?array
    {
        return collect($this->requests)->last(fn (array $request): bool => $request['method'] === $method && $request['path'] === $path)['params'] ?? null;
    }

    /**
     * A subscription as Stripe describes it.
     *
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    public static function subscription(array $changes = []): array
    {
        return [
            'id' => 'sub_test',
            'object' => 'subscription',
            'customer' => 'cus_test',
            'status' => 'active',
            'cancel_at_period_end' => false,
            'cancel_at' => null,
            'canceled_at' => null,
            'trial_end' => null,
            'metadata' => ['type' => 'default', 'plan' => 'monthly'],
            'items' => ['object' => 'list', 'data' => [[
                'id' => 'si_test',
                'object' => 'subscription_item',
                'quantity' => 1,
                'current_period_start' => now()->getTimestamp(),
                'current_period_end' => now()->addMonth()->getTimestamp(),
                'price' => ['id' => 'price_test', 'object' => 'price', 'product' => 'prod_test', 'unit_amount' => 799],
            ]]],
            ...$changes,
        ];
    }
}
