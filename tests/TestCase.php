<?php

namespace Hibira\FilamentSupport\Tests;

use Hibira\Filament\HibiraFilamentServiceProvider;
use Hibira\FilamentSupport\Realtime;
use Hibira\FilamentSupport\SupportServiceProvider;
use Hibira\FilamentSupport\Tests\Fixtures\AdminPanelProvider;
use Hibira\FilamentSupport\Tests\Fixtures\FakeRealtime;
use Hibira\Laravel\HibiraServiceProvider;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected FakeRealtime $realtime;

    protected function setUp(): void
    {
        parent::setUp();

        $this->realtime = new FakeRealtime;
        $this->app->instance(Realtime::class, $this->realtime);
    }

    protected function getPackageProviders($app)
    {
        // Filament 3, 4 and 5 ship different packages; register the ones installed.
        $providers = array_filter([
            'BladeUI\\Heroicons\\BladeHeroiconsServiceProvider',
            'BladeUI\\Icons\\BladeIconsServiceProvider',
            'RyanChandler\\BladeCaptureDirective\\BladeCaptureDirectiveServiceProvider',
            'Livewire\\LivewireServiceProvider',
            'Filament\\Support\\SupportServiceProvider',
            'Filament\\Actions\\ActionsServiceProvider',
            'Filament\\Forms\\FormsServiceProvider',
            'Filament\\Infolists\\InfolistsServiceProvider',
            'Filament\\Notifications\\NotificationsServiceProvider',
            'Filament\\QueryBuilder\\QueryBuilderServiceProvider',
            'Filament\\Schemas\\SchemasServiceProvider',
            'Filament\\Tables\\TablesServiceProvider',
            'Filament\\Widgets\\WidgetsServiceProvider',
            'Filament\\FilamentServiceProvider',
            HibiraServiceProvider::class,
        ], 'class_exists');

        return array_merge(array_values($providers), [
            HibiraFilamentServiceProvider::class,
            SupportServiceProvider::class,
            AdminPanelProvider::class,
        ]);
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
        $app['config']->set('app.name', 'Acme Shop');
        $app['config']->set('app.url', 'https://shop.example');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('queue.default', 'sync');
        $app['config']->set('broadcasting.default', 'hibira');
        $app['config']->set('auth.providers.users.model', Fixtures\User::class);
        $app['config']->set('hibira.app_id', '1001');
        $app['config']->set('hibira.key', 'pk_test');
        $app['config']->set('hibira.secret', 'sk_test');
        $app['config']->set('hibira-support.key', 'lck_ws_test.secret');
        $app['config']->set('hibira-support.webhook_secret', 'lcwh_test');
    }

    protected function defineDatabaseMigrations()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    /** @return array<string, mixed> a conversation as the Live Chat API returns it */
    protected function conversation(array $attributes = []): array
    {
        return array_replace_recursive([
            'id' => 'c_1',
            'visitor_id' => 'v_1',
            'visitor' => ['name' => 'Mia', 'email' => 'mia@example.com', 'page' => 'https://shop.example/pricing'],
            'status' => 'open',
            'last_message_at' => '2026-12-02T01:00:00Z',
            'last_preview' => 'Do you ship to Osaka?',
            'last_from' => 'visitor',
        ], $attributes);
    }

    /** @return list<array<string, mixed>> */
    protected function agents(): array
    {
        return [
            ['id' => 'ag_owner', 'name' => 'Owner', 'email' => 'owner@example.com', 'role' => 'owner'],
            ['id' => 'ag_ada', 'name' => 'Ada', 'email' => 'ADA@example.com', 'role' => 'agent'],
        ];
    }
}
