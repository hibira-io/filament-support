<?php

namespace Hibira\FilamentSupport\Tests;

use Hibira\FilamentSupport\Webhook;
use Illuminate\Support\Facades\Http;

class WebhookTest extends TestCase
{
    protected function event(string $type = 'message.created', string $id = 'evt_1'): array
    {
        return [
            'id' => $id,
            'type' => $type,
            'created_at' => '2026-12-02T01:00:00Z',
            'workspace_id' => 'ws_test',
            'data' => [
                'conversation' => $this->conversation(),
                'message' => ['id' => 'm1', 'seq' => 1, 'from' => 'visitor', 'text' => 'Do you ship to Osaka?'],
            ],
        ];
    }

    protected function deliver(array $event, ?string $secret = 'lcwh_test', ?int $at = null)
    {
        $body = json_encode($event);

        return $this->call('POST', '/hibira-support/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_HIBIRA_WEBHOOK_ID' => $event['id'],
            'HTTP_HIBIRA_WEBHOOK_EVENT' => $event['type'],
            'HTTP_HIBIRA_SIGNATURE' => Webhook::sign($body, (string) $secret, $at),
        ], $body);
    }

    public function test_a_signed_message_tells_every_panel_inbox(): void
    {
        $this->deliver($this->event())->assertOk();

        $sent = $this->realtime->on('private-hibira-support.admin.inbox', 'conversation');
        $this->assertCount(1, $sent);
        $this->assertSame([
            'id' => 'c_1',
            'type' => 'message.created',
            'status' => 'open',
            'name' => 'Mia',
            'from' => 'visitor',
            'internal' => false,
            'preview' => 'Do you ship to Osaka?',
        ], $sent[0]['data']);
    }

    public function test_refuses_a_wrong_or_old_signature(): void
    {
        $this->deliver($this->event(), 'lcwh_other')->assertUnauthorized();
        $this->deliver($this->event(id: 'evt_2'), 'lcwh_test', time() - 600)->assertUnauthorized();

        config(['hibira-support.webhook_secret' => null]);
        $this->deliver($this->event(id: 'evt_3'), '')->assertUnauthorized();

        $this->assertSame([], $this->realtime->sent);
    }

    public function test_a_retry_is_passed_on_once(): void
    {
        $this->deliver($this->event())->assertOk();
        $this->deliver($this->event())->assertOk()->assertJson(['duplicate' => true]);

        $this->assertCount(1, $this->realtime->sent);
    }

    public function test_ignores_events_the_inbox_does_not_show(): void
    {
        $this->deliver($this->event('conversation.rated'))->assertOk();
        $this->deliver(['id' => 'evt_t', 'type' => 'webhook.test', 'data' => []])->assertOk();

        $this->assertSame([], $this->realtime->sent);
    }

    public function test_verify_reads_the_header_parts(): void
    {
        $header = Webhook::sign('{"a":1}', 's', 1000);

        $this->assertTrue(Webhook::verify('{"a":1}', $header, 's', 1100));
        $this->assertFalse(Webhook::verify('{"a":2}', $header, 's', 1100));
        $this->assertFalse(Webhook::verify('{"a":1}', $header, 's', 1400));
        $this->assertFalse(Webhook::verify('{"a":1}', 'garbage', 's', 1000));
    }

    public function test_the_command_creates_the_webhook_and_prints_its_secret(): void
    {
        config(['app.url' => 'https://shop.example']);
        Http::fake([
            'api.hibira.io/live-chat/v1/webhooks' => Http::sequence()
                ->push(['webhooks' => []])
                ->push(['id' => 'wh_1', 'url' => 'https://shop.example/hibira-support/webhook', 'secret' => 'lcwh_new'], 201),
        ]);

        $this->artisan('hibira-support:webhook')
            ->expectsOutputToContain('HIBIRA_LIVECHAT_WEBHOOK_SECRET=lcwh_new')
            ->assertSuccessful();

        Http::assertSent(fn ($r) => $r->method() === 'POST'
            && $r['url'] === 'https://shop.example/hibira-support/webhook'
            && in_array('message.created', $r['events'], true));
    }

    public function test_the_command_needs_a_public_https_url(): void
    {
        Http::fake();

        $this->artisan('hibira-support:webhook', ['--url' => 'http://localhost/hibira-support/webhook'])->assertFailed();

        Http::assertNothingSent();
    }
}
