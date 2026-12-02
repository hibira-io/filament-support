<?php

namespace Hibira\FilamentSupport\Console;

use Hibira\FilamentSupport\LiveChatApi;
use Hibira\FilamentSupport\LiveChatException;
use Illuminate\Console\Command;

/**
 * Points a Live Chat webhook at this app, so the inbox updates the moment a
 * visitor writes.
 */
class WebhookCommand extends Command
{
    protected $signature = 'hibira-support:webhook {--url= : The public https URL Hibira should call (default: this app\'s webhook route)}';

    protected $description = 'Create the Hibira Live Chat webhook that keeps the Filament inbox live';

    public function handle(LiveChatApi $api): int
    {
        if (! $api->configured()) {
            $this->error('Set HIBIRA_LIVECHAT_KEY in .env first: an admin key from Settings › Developers in Hibira Live Chat.');

            return self::FAILURE;
        }

        $url = (string) ($this->option('url') ?: rtrim((string) config('app.url'), '/').'/'.trim((string) config('hibira-support.webhook_path'), '/'));

        if (! str_starts_with($url, 'https://')) {
            $this->error("Hibira only calls public https:// URLs, and this one is {$url}. Pass --url, or set APP_URL.");
            $this->line('Until then the inbox checks for new messages every few seconds.');

            return self::FAILURE;
        }

        try {
            foreach ($api->webhooks() as $hook) {
                if (($hook['url'] ?? null) === $url) {
                    $this->warn("A webhook for {$url} already exists. Its secret is shown only once: replace it in Live Chat (Settings › Developers) if you lost it.");

                    return self::SUCCESS;
                }
            }

            $hook = $api->createWebhook($url);
        } catch (LiveChatException $e) {
            $this->error($e->status === 403 ? 'Creating a webhook needs an admin key: '.$e->getMessage() : $e->getMessage());

            return self::FAILURE;
        }

        $this->info("Webhook created for {$url}.");
        $this->line('Add this line to .env (the secret is shown only once):');
        $this->newLine();
        $this->line('HIBIRA_LIVECHAT_WEBHOOK_SECRET='.($hook['secret'] ?? ''));

        return self::SUCCESS;
    }
}
