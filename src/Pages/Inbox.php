<?php

namespace Hibira\FilamentSupport\Pages;

use Filament\Facades\Filament;
use Filament\Pages\Page;
use Hibira\FilamentSupport\HibiraSupportPlugin;
use Hibira\FilamentSupport\LiveChatApi;
use Hibira\FilamentSupport\LiveChatException;
use Hibira\FilamentSupport\Present;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * Your Hibira Live Chat conversations, live, in the panel. The page renders
 * once; after that the browser fetches with renderless calls whenever a
 * webhook says something changed, or every few seconds without one.
 */
class Inbox extends Page
{
    public const FILTERS = ['open', 'mine', 'unassigned', 'closed'];

    protected static ?string $slug = 'support';

    public static function getNavigationIcon(): ?string
    {
        return 'heroicon-o-chat-bubble-left-right';
    }

    public static function getNavigationLabel(): string
    {
        return __('hibira-support::support.inbox');
    }

    public static function getNavigationGroup(): ?string
    {
        return HibiraSupportPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return HibiraSupportPlugin::get()->getNavigationSort();
    }

    /** Open conversations where the visitor is waiting for an answer. */
    public static function getNavigationBadge(): ?string
    {
        $api = app(LiveChatApi::class);

        if (! $api->configured()) {
            return null;
        }

        $count = Cache::remember(static::badgeKey(), 30, function () use ($api): int {
            try {
                $open = $api->conversations(['status' => 'open', 'limit' => 100])['data'] ?? [];
            } catch (Throwable) {
                return 0;
            }

            return count(array_filter($open, fn (array $c): bool => ($c['last_from'] ?? '') === 'visitor'));
        });

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function forgetBadge(): void
    {
        Cache::forget(static::badgeKey());
    }

    protected static function badgeKey(): string
    {
        return 'hibira-support:badge:'.substr(sha1((string) config('hibira-support.key')), 0, 12);
    }

    public static function canAccess(): bool
    {
        return HibiraSupportPlugin::get()->canAnswer(Filament::auth()->user());
    }

    public function getTitle(): string
    {
        return __('hibira-support::support.inbox');
    }

    public function getView(): string
    {
        return 'hibira-support::inbox';
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $api = app(LiveChatApi::class);
        $portal = rtrim((string) config('hibira-support.portal'), '/');
        $user = Filament::auth()->user();

        $data = [
            'channel' => HibiraSupportPlugin::inboxChannel(Filament::getCurrentPanel()->getId()),
            'live' => filled(config('hibira-support.webhook_secret')),
            'pollSeconds' => max(3, (int) config('hibira-support.poll_seconds', 10)),
            'portal' => $portal,
            'state' => 'ready',
            'error' => null,
            'list' => ['conversations' => [], 'next' => null, 'error' => null],
            'agent' => null,
            'email' => $user?->email,
        ];

        if (! $api->configured()) {
            return ['state' => 'setup'] + $data;
        }

        try {
            $agent = $api->agentFor($user);
            $page = $api->conversations(['status' => 'open', 'limit' => 50]);
        } catch (LiveChatException $e) {
            return ['state' => $e->needsUpgrade() ? 'upgrade' : 'error', 'error' => $e->getMessage()] + $data;
        }

        return [
            'agent' => $agent ? ['id' => $agent['id'], 'name' => $agent['name']] : null,
            'list' => [
                'conversations' => array_map(fn (array $c) => Present::conversation($c, $agent['id'] ?? null), $page['data'] ?? []),
                'next' => $page['next_before'] ?? null,
                'error' => null,
            ],
        ] + $data;
    }

    /** @return array{conversations: list<array<string, mixed>>, next: string|null, error: string|null} */
    #[Renderless]
    public function loadConversations(string $filter = 'open', ?string $before = null): array
    {
        $filter = in_array($filter, self::FILTERS, true) ? $filter : 'open';
        $me = $this->agentId();

        if ($filter === 'mine' && $me === null) {
            return ['conversations' => [], 'next' => null, 'error' => null];
        }

        return $this->attempt(function () use ($filter, $before, $me) {
            $page = app(LiveChatApi::class)->conversations([
                'status' => $filter === 'closed' ? 'closed' : 'open',
                'assignee_id' => match ($filter) {
                    'mine' => $me,
                    'unassigned' => 'none',
                    default => null,
                },
                'limit' => 50,
                'before' => $before,
            ]);

            return [
                'conversations' => array_map(fn (array $c) => Present::conversation($c, $me), $page['data'] ?? []),
                'next' => $page['next_before'] ?? null,
                'error' => null,
            ];
        }, ['conversations' => [], 'next' => null]);
    }

    /** @return array<string, mixed> */
    #[Renderless]
    public function openConversation(string $id): array
    {
        return $this->attempt(function () use ($id) {
            $api = app(LiveChatApi::class);
            $data = $api->conversation($id);
            $messages = array_map(fn (array $m) => Present::message($m), $data['messages'] ?? []);

            // Shows the visitor their messages as read, as opening it in Live Chat does.
            $last = max([0, ...array_column(array_filter($messages, fn ($m) => $m['from'] === 'visitor'), 'seq')]);
            if ($last > (int) ($data['conversation']['agent_read_seq'] ?? 0)) {
                rescue(fn () => $api->read($id, $last, $this->agentId()), report: false);
            }

            return [
                'conversation' => Present::conversation($data['conversation'], $this->agentId()),
                'messages' => $messages,
                'error' => null,
            ];
        });
    }

    /** @return array<string, mixed> */
    #[Renderless]
    public function reply(string $id, string $text, bool $internal = false): array
    {
        $text = trim($text);

        if ($text === '') {
            return ['error' => null];
        }

        return $this->attempt(function () use ($id, $text, $internal) {
            app(LiveChatApi::class)->reply($id, mb_substr($text, 0, 4000), $internal, $this->agentId());
            static::forgetBadge();

            return $this->openConversation($id);
        });
    }

    #[Renderless]
    public function typing(string $id, bool $typing = true): void
    {
        rescue(fn () => app(LiveChatApi::class)->typing($id, $typing, $this->agentId()), report: false);
    }

    /** @return array<string, mixed> */
    #[Renderless]
    public function assignToMe(string $id): array
    {
        return $this->change($id, ['assignee_id' => $this->agentId() ?? '']);
    }

    /** @return array<string, mixed> */
    #[Renderless]
    public function close(string $id): array
    {
        return $this->change($id, ['status' => 'closed']);
    }

    /** @return array<string, mixed> */
    #[Renderless]
    public function reopen(string $id): array
    {
        return $this->change($id, ['status' => 'open']);
    }

    /**
     * @param  array<string, string>  $changes
     * @return array<string, mixed>
     */
    protected function change(string $id, array $changes): array
    {
        return $this->attempt(function () use ($id, $changes) {
            app(LiveChatApi::class)->update($id, $changes, $this->agentId());
            static::forgetBadge();

            return $this->openConversation($id);
        });
    }

    protected function agentId(): ?string
    {
        try {
            return app(LiveChatApi::class)->agentFor(Filament::auth()->user())['id'] ?? null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Runs a Live Chat call; a failure comes back as an error the inbox shows.
     *
     * @param  array<string, mixed>  $fallback
     * @return array<string, mixed>
     */
    protected function attempt(\Closure $call, array $fallback = []): array
    {
        try {
            return $call();
        } catch (LiveChatException $e) {
            return $fallback + ['error' => $e->needsUpgrade() ? __('hibira-support::support.upgrade') : $e->getMessage()];
        }
    }
}
