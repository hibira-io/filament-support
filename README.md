# hibira-io/filament-support

<img src="art/cover.png" alt="Hibira Live Chat inbox in a Filament panel" class="filament-hidden">

[![ci](https://github.com/hibira-io/filament-support/actions/workflows/ci.yml/badge.svg)](https://github.com/hibira-io/filament-support/actions/workflows/ci.yml)

Answer your website's live chat from your [Filament](https://filamentphp.com)
panel, with [Hibira Live Chat](https://chat.hibira.io/?utm_source=github&utm_medium=readme&utm_campaign=filament-support).

Your team already works in the Filament admin all day. This plugin puts the
Live Chat inbox there too, next to the orders and customers the questions are
about, so nobody has to keep another tab open.

Supports Filament 3, 4 and 5. Answering from the panel is on Live Chat's
Starter plan and above.

## Features

### A live inbox in your panel

Open, mine, unassigned and closed conversations, with the visitor's name,
email and the page they were on. New messages show up the moment a visitor
sends them, and replies go out under your own name.

![Live chat inbox in a Filament panel: the AI passed Emma's address change to the team, a teammate's note, and a reply](art/inbox.png)

### Notes only your team sees

Switch the composer to **Note** to leave context for a teammate next to the
visitor's question. Assign a conversation to yourself, close it, reopen it,
or open it in Hibira Live Chat.

![Dark mode: a note only the team sees, next to the visitor's question](art/note.png)

### Never miss a visitor

A notification shows up anywhere in the panel when a visitor writes, with a
button that opens the conversation. The menu badge counts the visitors
waiting for an answer.

![A notification on the dashboard when a visitor writes, with an Open button](art/toast.png)

### Everything Live Chat does keeps working

The AI that answers first from your help articles, translation both ways,
LINE, WhatsApp, Messenger, Instagram and Telegram chats, the mobile apps and
the web inbox. The panel is one more place to answer from.

### Nothing to migrate

Conversations live in Hibira Live Chat. There are no tables and no queue
jobs, and the API key stays on your server.

### Seven languages

English, 繁體中文, 简体中文, 日本語, 한국어, ไทย and Tiếng Việt.

## Install

```sh
composer require hibira-io/filament-support
```

1. **Live Chat API key.** In Hibira Live Chat, open
   [Settings › Developers](https://hibira.io/portal/live-chat/developers) and
   create a key. Use an **admin** key if you want the next step to set up the
   webhook for you; a read and write key is enough for the inbox itself. Add
   it to `.env`:

   ```dotenv
   HIBIRA_LIVECHAT_KEY=lck_...
   ```

2. **Live updates.** The inbox shows new messages instantly through
   [Hibira Realtime](https://hibira.io). Set up hibira-io/laravel
   (`php artisan hibira:install` adds the `HIBIRA_*` keys; the free plan needs
   no card), then point a Live Chat webhook at your app:

   ```sh
   php artisan hibira-support:webhook
   ```

   It creates the webhook for `APP_URL/hibira-support/webhook` and prints the
   signing secret for `.env`:

   ```dotenv
   HIBIRA_LIVECHAT_WEBHOOK_SECRET=lcwh_...
   ```

   Hibira only calls public `https://` addresses. In local development, skip
   this step: the inbox then checks for new messages every few seconds.

3. **Add the plugins** to your panel. `HibiraPlugin` from
   [hibira-io/filament](https://github.com/hibira-io/filament) connects the
   panel to Hibira Realtime; `HibiraSupportPlugin` adds the inbox.

   ```php
   use Hibira\Filament\HibiraPlugin;
   use Hibira\FilamentSupport\HibiraSupportPlugin;

   public function panel(Panel $panel): Panel
   {
       return $panel
           // ...
           ->plugins([
               HibiraPlugin::make(),
               HibiraSupportPlugin::make(),
           ]);
   }
   ```

Each person answers as the Live Chat agent with the same email address.
Invite your team under Settings › Team in Live Chat; someone who isn't an
agent yet still can answer, under the name of whoever made the API key.

## Put the chat on your website

The chat itself comes from [hibira-io/laravel-live-chat](https://github.com/hibira-io/laravel-live-chat),
installed with this plugin. In a Blade layout:

```blade
<x-hibira-live-chat />
```

Set `HIBIRA_LIVECHAT_WORKSPACE=ws_...` (Settings › Widget in Live Chat). Signed-in users
show up in the inbox under their own name; see that package's README for
verified visitors, the middleware and Inertia. On a site that isn't Laravel,
paste the snippet from Settings › Widget.

## Options

```php
HibiraSupportPlugin::make()
    // Who may answer chats (default: everyone who can use the panel).
    ->authorize(fn (User $user) => $user->is_support)
    ->navigationGroup('Support')
    ->navigationSort(2)
    // Turn off the in-panel notification when a visitor writes.
    ->toasts(false);
```

Publish the config to change the webhook path or how often the inbox checks
without a webhook:

```sh
php artisan vendor:publish --tag=hibira-support-config
```

| Setting | Default |
| --- | --- |
| `key` (`HIBIRA_LIVECHAT_KEY`) | none |
| `webhook_secret` (`HIBIRA_LIVECHAT_WEBHOOK_SECRET`) | none |
| `webhook_path` (`HIBIRA_SUPPORT_WEBHOOK_PATH`) | `hibira-support/webhook` |
| `poll_seconds` | `10` |

## How it works

- The inbox reads and writes conversations with Live Chat's
  [REST API](https://chat.hibira.io/docs#api), from your server. The key
  never reaches the browser.
- Live Chat's webhook tells your app when a conversation changes. The plugin
  checks its signature and passes the conversation's ID on to a private
  Hibira Realtime channel that only people allowed to answer can join; the
  inbox then reads the conversation again.
- Without a webhook, or while the connection is down, the inbox checks every
  few seconds.

## Upgrading from 0.x

1.0 answers chats from Hibira Live Chat instead of storing them itself.
The chat widget, the AI with your own API key and the settings page are
gone: Live Chat has its own widget and AI. `<x-hibira-support::widget />`
still works and now shows the Live Chat widget. The tables from 0.x are left
as they were; drop `hibira_support_*` when you no longer need the old
conversations.

## Testing

```sh
composer test
```

## 中文摘要

在 Filament 後台直接回覆 Hibira Live Chat 的對話。收件匣有進行中、我的、未指派、已結案四個分頁，訪客一傳訊息就即時出現；可以回覆、寫只有團隊看得到的備註、指派給自己、結案。後台任何頁面都會跳出新訊息通知，選單上顯示等待回覆的人數。Live Chat 的 AI、雙向翻譯、LINE／WhatsApp 等管道照常運作，後台只是多一個回覆的地方。對話存在 Hibira Live Chat，不用建資料表。支援 Filament 3、4、5；在後台回覆需要 Live Chat Starter 以上方案。

安裝：`composer require hibira-io/filament-support`，在 `.env` 設定 `HIBIRA_LIVECHAT_KEY`，執行 `php artisan hibira-support:webhook` 設定即時更新，再把 `HibiraPlugin` 和 `HibiraSupportPlugin` 加到 panel。

## License

MIT
