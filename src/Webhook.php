<?php

namespace Hibira\FilamentSupport;

use Hibira\FilamentSupport\Pages\Inbox;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Receives Hibira Live Chat's webhooks and tells every panel's inbox, so a
 * visitor's message shows up the moment it arrives.
 *
 * Only the conversation's ID and a short preview go on: the inbox reads the
 * conversation itself from the Live Chat API.
 */
class Webhook
{
    public const EVENTS = [
        'conversation.created',
        'message.created',
        'conversation.assigned',
        'conversation.team_changed',
        'conversation.closed',
        'conversation.reopened',
    ];

    /** Seconds a signature stays valid, either side of now. */
    public const TOLERANCE = 300;

    public function __invoke(Request $request, Realtime $realtime): JsonResponse
    {
        $secret = (string) config('hibira-support.webhook_secret');

        if ($secret === '' || ! static::verify($request->getContent(), (string) $request->header('Hibira-Signature'), $secret)) {
            return response()->json(['error' => 'invalid signature'], 401);
        }

        $event = $request->json()->all();
        $type = (string) ($event['type'] ?? '');
        $conversation = $event['data']['conversation'] ?? null;

        // A retry carries the same ID; tell the inbox once.
        $id = (string) ($request->header('Hibira-Webhook-Id') ?: ($event['id'] ?? ''));
        if ($id !== '' && ! Cache::add('hibira-support:webhook:'.$id, true, 86400)) {
            return response()->json(['ok' => true, 'duplicate' => true]);
        }

        if (! in_array($type, self::EVENTS, true) || ! is_array($conversation) || empty($conversation['id'])) {
            return response()->json(['ok' => true]);
        }

        Inbox::forgetBadge();

        $message = $event['data']['message'] ?? [];
        $data = [
            'id' => (string) $conversation['id'],
            'type' => $type,
            'status' => (string) ($conversation['status'] ?? ''),
            'name' => Present::visitorName($conversation),
            'from' => (string) ($message['from'] ?? ''),
            'internal' => (bool) ($message['internal'] ?? false),
            'preview' => mb_substr((string) ($message['text'] ?? $conversation['last_preview'] ?? ''), 0, 120),
        ];

        foreach (HibiraSupportPlugin::panels() as $panel) {
            $realtime->trigger(HibiraSupportPlugin::inboxChannel($panel, prefixed: true), 'conversation', $data);
        }

        return response()->json(['ok' => true]);
    }

    /** Checks `Hibira-Signature: t=<unix>,v1=<hex HMAC-SHA256 of "t.body">`. */
    public static function verify(string $body, string $header, string $secret, ?int $now = null): bool
    {
        $parts = [];
        foreach (explode(',', $header) as $part) {
            [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            $parts[$name] ??= $value;
        }

        $t = $parts['t'] ?? '';
        $v1 = $parts['v1'] ?? '';

        if (! ctype_digit($t) || $v1 === '' || abs(($now ?? time()) - (int) $t) > self::TOLERANCE) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $t.'.'.$body, $secret), $v1);
    }

    /** Signs a body the way Hibira does, for tests and local tries. */
    public static function sign(string $body, string $secret, ?int $now = null): string
    {
        $t = (string) ($now ?? time());

        return 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$body, $secret);
    }
}
