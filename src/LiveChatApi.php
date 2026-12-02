<?php

namespace Hibira\FilamentSupport;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Hibira Live Chat's REST API, as the inbox uses it.
 *
 * Conversations live in Live Chat, so the inbox reads and writes them here
 * and stores nothing of its own.
 */
class LiveChatApi
{
    public function configured(): bool
    {
        return filled(config('hibira-support.key'));
    }

    /**
     * @param  array{status?: string, assignee_id?: string, team_id?: string, limit?: int, before?: string}  $query
     * @return array{data: list<array<string, mixed>>, next_before: string|null}
     */
    public function conversations(array $query = []): array
    {
        return $this->send('get', 'conversations', array_filter($query, fn ($v) => $v !== null && $v !== ''));
    }

    /** @return array{conversation: array<string, mixed>, messages: list<array<string, mixed>>} */
    public function conversation(string $id): array
    {
        return $this->send('get', 'conversations/'.rawurlencode($id));
    }

    /** @return array<string, mixed> the message */
    public function reply(string $id, string $text, bool $internal = false, ?string $agentId = null): array
    {
        return $this->send('post', 'conversations/'.rawurlencode($id).'/messages', array_filter([
            'text' => $text,
            'internal' => $internal ?: null,
            'agent_id' => $agentId,
        ]));
    }

    /**
     * @param  array{status?: string, assignee_id?: string, team_id?: string}  $changes
     * @return array<string, mixed> the conversation
     */
    public function update(string $id, array $changes, ?string $agentId = null): array
    {
        return $this->send('post', 'conversations/'.rawurlencode($id), $changes + array_filter(['agent_id' => $agentId]));
    }

    public function typing(string $id, bool $typing, ?string $agentId = null): void
    {
        $this->send('post', 'conversations/'.rawurlencode($id).'/typing', array_filter(['typing' => $typing, 'agent_id' => $agentId], fn ($v) => $v !== null));
    }

    public function read(string $id, int $seq, ?string $agentId = null): void
    {
        $this->send('post', 'conversations/'.rawurlencode($id).'/read', array_filter(['seq' => $seq, 'agent_id' => $agentId]));
    }

    /** @return array{id: string, name: string, plan: string, origins: list<string>} */
    public function workspace(): array
    {
        return Cache::remember($this->cacheKey('workspace'), 300, fn () => $this->send('get', 'workspace'));
    }

    /** @return list<array{id: string, name: string, email: string, role: string}> */
    public function agents(): array
    {
        return Cache::remember($this->cacheKey('agents'), 300, fn () => $this->send('get', 'agents')['data'] ?? []);
    }

    /**
     * The Live Chat agent a panel user answers as: the agent with the same
     * email. Null when there is none, and Live Chat then writes as the
     * agent who made the API key.
     */
    public function agentFor(?Authenticatable $user): ?array
    {
        $email = strtolower(trim((string) ($user?->email ?? '')));

        if ($email === '') {
            return null;
        }

        foreach ($this->agents() as $agent) {
            if (strtolower((string) ($agent['email'] ?? '')) === $email && empty($agent['invited'])) {
                return $agent;
            }
        }

        return null;
    }

    /**
     * Creates a webhook endpoint that sends conversation events to $url
     * (an admin key is needed).
     *
     * @return array<string, mixed> the endpoint, with its secret
     */
    public function createWebhook(string $url): array
    {
        return $this->send('post', 'webhooks', [
            'url' => $url,
            'events' => Webhook::EVENTS,
        ]);
    }

    /** @return list<array<string, mixed>> */
    public function webhooks(): array
    {
        $list = $this->send('get', 'webhooks');

        return $list['webhooks'] ?? $list['data'] ?? [];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function send(string $method, string $path, array $data = []): array
    {
        if (! $this->configured()) {
            throw new LiveChatException('HIBIRA_LIVECHAT_KEY is not set.', 0, 'not_configured');
        }

        try {
            /** @var Response $response */
            $response = $this->http()->{$method}($path, $data);
        } catch (ConnectionException $e) {
            throw new LiveChatException('Hibira Live Chat could not be reached.', 0, 'unreachable', $e);
        }

        if ($response->failed()) {
            throw new LiveChatException(
                (string) ($response->json('error') ?: 'Hibira Live Chat answered '.$response->status().'.'),
                $response->status(),
                (string) ($response->json('code') ?: 'http_'.$response->status()),
            );
        }

        return $response->json() ?? [];
    }

    protected function http(): PendingRequest
    {
        return Http::baseUrl(rtrim((string) config('hibira-support.api'), '/'))
            ->withToken((string) config('hibira-support.key'))
            ->acceptJson()
            ->asJson()
            ->timeout(10)
            ->withUserAgent('hibira-filament-support');
    }

    /** One cache entry per key, so a new key reads afresh. */
    protected function cacheKey(string $name): string
    {
        return 'hibira-support:'.$name.':'.substr(sha1((string) config('hibira-support.key')), 0, 12);
    }
}
