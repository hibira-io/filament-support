# Changelog

## 1.0.0

The Hibira Live Chat inbox for Filament. Breaking: conversations now live in
Hibira Live Chat instead of your database.

- Inbox page backed by the Live Chat REST API: open, mine, unassigned and
  closed conversations, replies under your own agent name, team notes, assign
  to me, close and reopen, and a link to the conversation in Live Chat.
- Live updates from Live Chat webhooks (signature checked, retries passed on
  once) over Hibira Realtime, polling without a webhook.
- `php artisan hibira-support:webhook` creates the webhook and prints its
  secret.
- Navigation badge with the number of visitors waiting, and a notification
  anywhere in the panel when a visitor writes.
- Clear messages when the API key is missing or the Live Chat plan doesn't
  include answering from other apps (Starter and above).
- Removed: the self-hosted widget and visitor API, the AI with your own key,
  the settings page and the database tables (0.x tables are left in place).
  `<x-hibira-support::widget />` now renders the Live Chat widget from
  hibira-io/laravel-live-chat.
- Works with hibira-io/filament up to 0.9 and hibira-io/laravel up to 0.7.

Upgrading from 0.x: set `HIBIRA_LIVECHAT_KEY`, run
`php artisan hibira-support:webhook` and add its secret to `.env`, and drop
the `hibira_support_*` tables once you no longer need the old conversations.

## 0.1.2

- Works with hibira-io/filament 0.3 as well as 0.2, so `composer require`
  no longer fails on an app that already has the latest hibira-io/filament.

## 0.1.1

- README: cover image and screenshots.

## 0.1.0

- A chat widget for your website: one script tag, or
  `<x-hibira-support::widget />` in a Blade layout. Messages arrive live over
  Hibira, with polling as a fallback.
- A Support inbox page in the Filament panel: open, mine and closed
  conversations, unread badge, take over, hand back to the AI, close, and a
  notification anywhere in the panel when a visitor needs the team.
- AI answers with your own API key: OpenAI, Anthropic, Google Gemini,
  OpenRouter, DeepSeek, or any OpenAI-compatible service such as Ollama. Off,
  suggested replies, or automatic answers that hand over to the team.
- Limits on AI answers per conversation, per visitor and per day.
- English, 繁體中文, 简体中文, 日本語, 한국어, ไทย and Tiếng Việt.
