<?php

namespace Hibira\FilamentSupport;

/**
 * Turns Live Chat's conversations and messages into what the inbox shows.
 */
class Present
{
    /** @param  array<string, mixed>  $conversation */
    public static function visitorName(array $conversation): string
    {
        $visitor = $conversation['visitor'] ?? [];
        $name = trim((string) ($visitor['name'] ?? '')) ?: trim((string) ($visitor['email'] ?? ''));

        if ($name !== '') {
            return $name;
        }

        $id = (string) ($conversation['visitor_id'] ?? $conversation['id'] ?? '');

        return __('hibira-support::support.visitor', ['id' => strtoupper(substr(md5($id), 0, 4))]);
    }

    /**
     * @param  array<string, mixed>  $c
     * @return array<string, mixed>
     */
    public static function conversation(array $c, ?string $myAgentId = null): array
    {
        $visitor = $c['visitor'] ?? [];
        $open = ($c['status'] ?? 'open') === 'open';
        $assignee = (string) ($c['assignee_id'] ?? '');

        return [
            'id' => (string) $c['id'],
            'name' => static::visitorName($c),
            'email' => $visitor['email'] ?? null,
            'page_url' => $visitor['page'] ?? null,
            'locale' => $visitor['locale'] ?? null,
            'verified' => (bool) ($visitor['verified'] ?? false),
            'channel' => (string) ($c['channel'] ?? ''),
            'status' => $open ? 'open' : 'closed',
            'assignee_id' => $assignee !== '' ? $assignee : null,
            'mine' => $myAgentId !== null && $assignee === $myAgentId,
            // The visitor wrote last and nobody has answered yet.
            'waiting' => $open && ($c['last_from'] ?? '') === 'visitor',
            // Live Chat's AI is answering and has not handed it to the team.
            'ai' => $open && ($c['last_from'] ?? '') === 'ai' && empty($c['ai_handoff']) && $assignee === '',
            'preview' => (string) ($c['last_preview'] ?? ''),
            'at' => $c['last_message_at'] ?? $c['updated_at'] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $m
     * @return array<string, mixed>
     */
    public static function message(array $m): array
    {
        $attachment = $m['attachment'] ?? null;

        return [
            'id' => (string) ($m['id'] ?? $m['seq'] ?? ''),
            'seq' => (int) ($m['seq'] ?? 0),
            'from' => (string) ($m['from'] ?? 'visitor'),
            'name' => (string) ($m['name'] ?? ''),
            'text' => (string) ($m['text'] ?? ''),
            'internal' => (bool) ($m['internal'] ?? false),
            'attachment' => is_array($attachment) ? (string) ($attachment['name'] ?? '') : null,
            'at' => $m['created_at'] ?? null,
        ];
    }
}
