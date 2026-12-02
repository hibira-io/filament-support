<?php

namespace Hibira\FilamentSupport\Tests;

use Filament\Facades\Filament;
use Hibira\FilamentSupport\Pages\Inbox;
use Hibira\FilamentSupport\Tests\Fixtures\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

class PanelTest extends TestCase
{
    protected User $agent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->agent = User::query()->create(['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'x']);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    protected function fakeLiveChat(array $extra = []): void
    {
        Http::fake($extra + [
            'api.hibira.io/live-chat/v1/agents' => Http::response(['data' => $this->agents()]),
            'api.hibira.io/live-chat/v1/conversations?*' => Http::response(['data' => [$this->conversation()], 'next_before' => null]),
            'api.hibira.io/live-chat/v1/conversations/c_1' => Http::response([
                'conversation' => $this->conversation(['agent_read_seq' => 0]),
                'messages' => [
                    ['id' => 'm1', 'seq' => 1, 'from' => 'visitor', 'text' => 'Do you ship to Osaka?', 'created_at' => '2026-12-02T01:00:00Z'],
                    ['id' => 'm2', 'seq' => 2, 'from' => 'agent', 'sender_id' => 'ag_owner', 'name' => 'Owner', 'text' => 'Check the plan', 'internal' => true, 'created_at' => '2026-12-02T01:01:00Z'],
                ],
            ]),
            'api.hibira.io/live-chat/v1/*' => Http::response([], 204),
        ]);
    }

    public function test_inbox_lists_live_chat_conversations_with_its_live_channel(): void
    {
        $this->fakeLiveChat();

        $this->actingAs($this->agent)
            ->get('/admin/support')
            ->assertOk()
            ->assertSee('hibira-support.admin.inbox', false)
            ->assertSee('Do you ship to Osaka?')
            ->assertSee('Mia')
            ->assertDontSee('Invite ada@example.com');

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer lck_ws_test.secret')
            && str_contains($r->url(), '/conversations?status=open'));
    }

    public function test_asks_for_a_key_when_none_is_set(): void
    {
        config(['hibira-support.key' => null]);
        Http::fake();

        $this->actingAs($this->agent)
            ->get('/admin/support')
            ->assertOk()
            ->assertSee('HIBIRA_LIVECHAT_KEY')
            ->assertSee('https://hibira.io/portal/live-chat/developers', false);

        Http::assertNothingSent();
        $this->assertNull(Inbox::getNavigationBadge());
    }

    public function test_explains_the_upgrade_when_the_plan_lacks_the_api(): void
    {
        Http::fake(['*' => Http::response(['error' => 'this workspace\'s plan doesn\'t include the REST API', 'code' => 'plan_required'], 402)]);

        $this->actingAs($this->agent)
            ->get('/admin/support')
            ->assertOk()
            ->assertSee('Starter')
            ->assertSee('https://hibira.io/portal/live-chat/billing', false);
    }

    public function test_opening_a_conversation_shows_messages_and_marks_them_read(): void
    {
        $this->fakeLiveChat();
        $this->actingAs($this->agent);

        $opened = Livewire::test(Inbox::class)->call('openConversation', 'c_1')->effects['returns'][0];

        $this->assertNull($opened['error']);
        $this->assertSame('Mia', $opened['conversation']['name']);
        $this->assertTrue($opened['conversation']['waiting']);
        $this->assertSame(['visitor', 'agent'], array_column($opened['messages'], 'from'));
        $this->assertTrue($opened['messages'][1]['internal']);

        Http::assertSent(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/conversations/c_1/read')
            && $r['seq'] === 1 && $r['agent_id'] === 'ag_ada');
    }

    public function test_replies_and_notes_are_sent_as_the_matching_agent(): void
    {
        $this->fakeLiveChat();
        $this->actingAs($this->agent);
        $page = Livewire::test(Inbox::class);

        $page->call('reply', 'c_1', "  Yes, in 2 days  \n");
        $page->call('reply', 'c_1', 'VIP customer', true);
        $page->call('reply', 'c_1', '   ');

        $sent = Http::recorded(fn (Request $r) => str_ends_with($r->url(), '/conversations/c_1/messages'))->values()->all();
        $this->assertCount(2, $sent);
        $this->assertSame(['text' => 'Yes, in 2 days', 'agent_id' => 'ag_ada'], $sent[0][0]->data());
        $this->assertSame(['text' => 'VIP customer', 'internal' => true, 'agent_id' => 'ag_ada'], $sent[1][0]->data());
    }

    public function test_assign_close_and_reopen(): void
    {
        $this->fakeLiveChat();
        $this->actingAs($this->agent);
        $page = Livewire::test(Inbox::class);

        $page->call('assignToMe', 'c_1');
        $page->call('close', 'c_1');
        $page->call('reopen', 'c_1');

        $changes = array_map(
            fn ($pair) => $pair[0]->data(),
            Http::recorded(fn (Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/conversations/c_1'))->all(),
        );

        $this->assertSame([
            ['assignee_id' => 'ag_ada', 'agent_id' => 'ag_ada'],
            ['status' => 'closed', 'agent_id' => 'ag_ada'],
            ['status' => 'open', 'agent_id' => 'ag_ada'],
        ], array_values($changes));
    }

    public function test_filters_map_to_live_chat_queries(): void
    {
        $this->fakeLiveChat();
        $this->actingAs($this->agent);
        $page = Livewire::test(Inbox::class);

        foreach (['mine', 'unassigned', 'closed'] as $filter) {
            $result = $page->call('loadConversations', $filter)->effects['returns'][0];
            $this->assertNull($result['error']);
        }

        $urls = array_map(fn ($pair) => urldecode($pair[0]->url()), Http::recorded(fn (Request $r) => str_contains($r->url(), '/conversations?'))->all());

        $this->assertContains('https://api.hibira.io/live-chat/v1/conversations?status=open&assignee_id=ag_ada&limit=50', $urls);
        $this->assertContains('https://api.hibira.io/live-chat/v1/conversations?status=open&assignee_id=none&limit=50', $urls);
        $this->assertContains('https://api.hibira.io/live-chat/v1/conversations?status=closed&limit=50', $urls);
    }

    public function test_a_user_who_is_not_an_agent_is_told_how_to_answer_under_their_name(): void
    {
        $this->fakeLiveChat();
        $stranger = User::query()->create(['name' => 'Kai', 'email' => 'kai@example.com', 'password' => 'x']);

        $this->actingAs($stranger)
            ->get('/admin/support')
            ->assertOk()
            ->assertSee('Invite kai@example.com');

        $this->actingAs($stranger);
        $mine = Livewire::test(Inbox::class)->call('loadConversations', 'mine')->effects['returns'][0];
        $this->assertSame([], $mine['conversations']);
    }

    public function test_api_errors_come_back_to_the_inbox(): void
    {
        $this->fakeLiveChat(['api.hibira.io/live-chat/v1/conversations/c_9' => Http::response(['error' => 'conversation not found', 'code' => 'not_found'], 404)]);
        $this->actingAs($this->agent);

        $result = Livewire::test(Inbox::class)->call('openConversation', 'c_9')->effects['returns'][0];

        $this->assertSame('conversation not found', $result['error']);
    }

    public function test_navigation_badge_counts_visitors_waiting(): void
    {
        Http::fake(['api.hibira.io/live-chat/v1/conversations?*' => Http::response(['data' => [
            $this->conversation(),
            $this->conversation(['id' => 'c_2', 'last_from' => 'agent']),
            $this->conversation(['id' => 'c_3']),
        ], 'next_before' => null])]);

        $this->assertSame('2', Inbox::getNavigationBadge());
        $this->assertSame('2', Inbox::getNavigationBadge());
        Http::assertSentCount(1);
    }

    public function test_only_people_who_may_answer_see_the_inbox(): void
    {
        $this->fakeLiveChat();
        $guest = User::query()->create(['name' => 'Guest', 'email' => 'guest@example.com', 'password' => 'x']);

        $this->actingAs($guest)->get('/admin/support')->assertForbidden();

        $authorize = Broadcast::driver()->getChannels()->get('hibira-support.admin.inbox');
        $this->assertTrue($authorize($this->agent));
        $this->assertFalse($authorize($guest));
    }

    public function test_panel_pages_show_toasts_when_the_webhook_is_set_up(): void
    {
        $this->fakeLiveChat();

        $this->actingAs($this->agent)
            ->get('/admin')
            ->assertOk()
            ->assertSee('FilamentNotification', false)
            ->assertSee('hibira-support.admin.inbox', false);
    }
}
