<x-filament-panels::page>
    <style>
        .hs-inbox { --hs-line: #e5e7eb; --hs-muted: #6b7280; --hs-soft: #f3f4f6; --hs-panel: #fff; --hs-ai: #ede9fe; --hs-ai-ink: #5b21b6; display: grid; grid-template-columns: 20rem 1fr; height: max(30rem, calc(100vh - 13rem)); border: 1px solid var(--hs-line); border-radius: 0.75rem; overflow: hidden; background: var(--hs-panel) }
        .dark .hs-inbox { --hs-line: #3f3f46; --hs-muted: #a1a1aa; --hs-soft: #27272a; --hs-panel: #18181b; --hs-ai: #2e1065; --hs-ai-ink: #ddd6fe }
        .hs-side { display: flex; flex-direction: column; min-height: 0; border-inline-end: 1px solid var(--hs-line) }
        .hs-tabs { display: flex; gap: 0.25rem; padding: 0.5rem; border-bottom: 1px solid var(--hs-line) }
        .hs-tab { flex: 1; padding: 0.375rem 0.5rem; border-radius: 0.5rem; font-size: 0.8125rem; font-weight: 500; color: var(--hs-muted) }
        .hs-tab[aria-selected=true] { background: var(--hs-soft); color: inherit }
        .hs-list { flex: 1; overflow-y: auto }
        .hs-item { display: grid; grid-template-columns: 1fr auto; gap: 0.125rem 0.5rem; width: 100%; padding: 0.625rem 0.75rem; text-align: start; border-bottom: 1px solid var(--hs-line) }
        .hs-item:hover, .hs-item[aria-current=true] { background: var(--hs-soft) }
        .hs-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.875rem; font-weight: 600 }
        .hs-time { font-size: 0.75rem; color: var(--hs-muted) }
        .hs-preview { grid-column: 1 / -1; display: flex; align-items: center; gap: 0.375rem; min-width: 0; font-size: 0.8125rem; color: var(--hs-muted) }
        .hs-preview span:first-of-type { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; flex: 1 }
        .hs-badge { min-width: 1.25rem; height: 1.25rem; padding: 0 0.375rem; border-radius: 9999px; background: #ef4444; color: #fff; font-size: 0.75rem; font-weight: 600; line-height: 1.25rem; text-align: center }
        .hs-pill { display: inline-flex; align-items: center; gap: 0.25rem; padding: 0.0625rem 0.5rem; border-radius: 9999px; font-size: 0.6875rem; font-weight: 600; background: var(--hs-soft); color: var(--hs-muted); white-space: nowrap }
        .hs-pill.is-ai { background: var(--hs-ai); color: var(--hs-ai-ink) }
        .hs-main { display: flex; flex-direction: column; min-width: 0; min-height: 0 }
        .hs-head { display: flex; flex-wrap: wrap; align-items: center; gap: 0.5rem 0.75rem; padding: 0.75rem 1rem; border-bottom: 1px solid var(--hs-line) }
        .hs-head-who { flex: 1; min-width: 10rem }
        .hs-sub { font-size: 0.75rem; color: var(--hs-muted); overflow: hidden; text-overflow: ellipsis; white-space: nowrap }
        .hs-actions { display: flex; gap: 0.375rem }
        .hs-messages { flex: 1; overflow-y: auto; padding: 1rem; display: flex; flex-direction: column; gap: 0.5rem }
        .hs-msg { max-width: min(36rem, 80%); align-self: flex-start }
        .hs-msg.is-team { align-self: flex-end; text-align: end }
        .hs-bubble { display: inline-block; padding: 0.5rem 0.75rem; border-radius: 1rem; background: var(--hs-soft); white-space: pre-wrap; overflow-wrap: anywhere; text-align: start; font-size: 0.875rem }
        .is-team .hs-bubble { background: var(--hs-primary, #d97706); color: #fff }
        .is-ai .hs-bubble { background: var(--hs-ai); color: var(--hs-ai-ink) }
        .hs-meta { margin-top: 0.125rem; font-size: 0.6875rem; color: var(--hs-muted) }
        .hs-note { align-self: center; font-size: 0.75rem; color: var(--hs-muted) }
        .hs-draft { margin: 0 0.75rem; padding: 0.625rem 0.75rem; border-radius: 0.75rem; background: var(--hs-ai); color: var(--hs-ai-ink); font-size: 0.8125rem; display: grid; gap: 0.5rem }
        .hs-draft p { white-space: pre-wrap }
        .hs-compose { display: flex; gap: 0.5rem; align-items: flex-end; padding: 0.75rem; border-top: 1px solid var(--hs-line) }
        .hs-input { flex: 1; resize: none; max-height: 10rem; padding: 0.5rem 0.75rem; border: 1px solid var(--hs-line); border-radius: 0.5rem; background: transparent; color: inherit; font-size: 0.875rem }
        .hs-empty { margin: auto; padding: 2rem; text-align: center; color: var(--hs-muted); font-size: 0.875rem; display: grid; gap: 0.75rem; justify-items: center }
        .hs-msg.is-note .hs-bubble { background: #fef3c7; color: #78350f }
        .dark .hs-msg.is-note .hs-bubble { background: #451a03; color: #fde68a }
        .hs-dot { width: 0.5rem; height: 0.5rem; border-radius: 9999px; background: #ef4444; flex: none }
        .hs-modes { display: flex; gap: 0.25rem; padding: 0.5rem 0.75rem 0; font-size: 0.75rem }
        .hs-mode { padding: 0.125rem 0.5rem; border-radius: 9999px; color: var(--hs-muted) }
        .hs-mode[aria-pressed=true] { background: var(--hs-soft); color: inherit; font-weight: 600 }
        .hs-compose.is-note .hs-input { background: #fffbeb }
        .dark .hs-compose.is-note .hs-input { background: #1c1917 }
        .hs-hint { margin-top: 0.5rem; font-size: 0.75rem; color: var(--hs-muted) }
        .hs-error { padding: 0.5rem 0.75rem; font-size: 0.8125rem; color: #b91c1c }
        .hs-more { padding: 0.5rem; text-align: center }
        .hs-banner { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 1rem; padding: 0.75rem 1rem; border: 1px solid var(--hs-line, #e5e7eb); border-radius: 0.75rem; font-size: 0.875rem }
        .hs-back { display: none }
        @media (max-width: 767px) {
            .hs-inbox { grid-template-columns: 1fr; height: calc(100dvh - 14rem) }
            .hs-inbox.has-active .hs-side, .hs-inbox:not(.has-active) .hs-main { display: none }
            .hs-back { display: inline-flex }
        }
    </style>

    @if ($state !== 'ready')
        <x-filament::section>
            <div style="display: grid; gap: 0.75rem; justify-items: start">
                <strong>{{ __('hibira-support::support.'.$state.'_title') }}</strong>
                <p style="font-size: 0.875rem">
                    @if ($state === 'setup') {{ __('hibira-support::support.setup_body') }}
                    @elseif ($state === 'upgrade') {{ __('hibira-support::support.upgrade') }}
                    @else {{ $error }}
                    @endif
                </p>
                @if ($state === 'setup')
                    <x-filament::button tag="a" :href="$portal.'/developers'" target="_blank" icon="heroicon-o-key">{{ __('hibira-support::support.setup_action') }}</x-filament::button>
                @elseif ($state === 'upgrade')
                    <x-filament::button tag="a" :href="$portal.'/billing'" target="_blank" icon="heroicon-o-arrow-up-circle">{{ __('hibira-support::support.upgrade_action') }}</x-filament::button>
                @else
                    <x-filament::button tag="a" :href="request()->fullUrl()" color="gray" icon="heroicon-o-arrow-path">{{ __('hibira-support::support.retry') }}</x-filament::button>
                @endif
            </div>
        </x-filament::section>
    @else
    @if (! $agent && $email)
        <div class="hs-banner">
            <span>{{ __('hibira-support::support.not_agent', ['email' => $email]) }}</span>
        </div>
    @endif

    <div
        x-data="{
            channel: @js($channel),
            live: @js($live),
            pollSeconds: @js($pollSeconds),
            portal: @js($portal),
            hasAgent: @js((bool) $agent),
            conversations: @js($list['conversations']),
            next: @js($list['next']),
            error: null,
            filter: 'open',
            active: null,
            current: null,
            messages: [],
            draft: '',
            note: false,
            sending: false,
            typingAt: 0,
            timer: null,
            listener: null,
            strings: @js(trans('hibira-support::support')),
            init() {
                const primary = getComputedStyle(document.documentElement).getPropertyValue('--primary-600').trim()
                if (primary) this.$el.style.setProperty('--hs-primary', primary.includes('(') || primary.startsWith('#') ? primary : `rgb(${primary})`)

                this.listener = (event) => this.changed(event)
                const listen = () => {
                    if (! window.Echo) return false
                    window.Echo.private(this.channel).listen('.conversation', this.listener)
                    return true
                }
                if (! listen()) window.addEventListener('EchoLoaded', listen, { once: true })

                // Without a webhook, or while the connection is down, look for changes now and then.
                this.timer = setInterval(() => {
                    if (document.hidden) return
                    if (! this.live || window.Echo?.connector?.pusher?.connection?.state !== 'connected') this.refresh()
                }, this.pollSeconds * 1000)

                const wanted = new URLSearchParams(location.search).get('c')
                if (wanted) this.open(wanted)
            },
            destroy() {
                clearInterval(this.timer)
                window.hibiraSupportActive = null
                window.Echo?.private(this.channel).stopListening('.conversation', this.listener)
            },
            async refresh() {
                await this.load()
                if (this.active) this.show(await $wire.openConversation(this.active))
            },
            async load() {
                const page = await $wire.loadConversations(this.filter)
                this.error = page.error
                if (page.error) return
                this.conversations = page.conversations
                this.next = page.next
            },
            async more() {
                const page = await $wire.loadConversations(this.filter, this.next)
                this.error = page.error
                if (page.error) return
                this.conversations.push(...page.conversations.filter((c) => ! this.conversations.some((o) => o.id === c.id)))
                this.next = page.next
            },
            async setFilter(filter) {
                this.filter = filter
                this.conversations = []
                await this.load()
            },
            async changed(event) {
                await this.load()
                if (event.id === this.active) this.show(await $wire.openConversation(this.active))
            },
            async open(id) {
                this.active = id
                window.hibiraSupportActive = id
                this.show(await $wire.openConversation(id))
                this.$nextTick(() => this.$refs.input?.focus())
            },
            show(data) {
                if (! data || data.error) {
                    this.error = data?.error ?? null
                    return
                }
                this.error = null
                if (data.conversation.id !== this.active) return
                this.current = data.conversation
                const index = this.conversations.findIndex((c) => c.id === data.conversation.id)
                if (index >= 0) this.conversations[index] = data.conversation
                const atBottom = ! this.$refs.messages || this.$refs.messages.scrollHeight - this.$refs.messages.scrollTop - this.$refs.messages.clientHeight < 80
                const grew = data.messages.length !== this.messages.length
                this.messages = data.messages
                if (atBottom || grew) this.$nextTick(() => this.$refs.messages && (this.$refs.messages.scrollTop = this.$refs.messages.scrollHeight))
            },
            close() {
                this.active = null
                this.current = null
                window.hibiraSupportActive = null
            },
            async send() {
                const text = this.draft.trim()
                if (! text || this.sending || ! this.active) return
                this.sending = true
                const data = await $wire.reply(this.active, text, this.note)
                this.sending = false
                if (data.error) {
                    this.error = data.error
                    return
                }
                this.draft = ''
                this.show(data)
                this.load()
            },
            typed() {
                if (this.note || ! this.active || Date.now() - this.typingAt < 3000) return
                this.typingAt = Date.now()
                $wire.typing(this.active)
            },
            async act(method) {
                this.show(await $wire[method](this.active))
                await this.load()
            },
            status(c) {
                if (c.status === 'closed') return this.strings.closed
                if (c.ai) return this.strings.ai_answering
                if (c.mine) return this.strings.assigned_you
                return c.assignee_id ? this.strings.assigned_other : this.strings.unassigned
            },
            channelName(channel) {
                return { line: 'LINE', whatsapp: 'WhatsApp', messenger: 'Messenger', instagram: 'Instagram', telegram: 'Telegram' }[channel] ?? channel
            },
            label(message) {
                if (message.from === 'visitor') return this.current?.name
                if (message.from === 'ai') return message.name || this.strings.ai
                return message.name
            },
            time(at) {
                if (! at) return ''
                const date = new Date(at)
                return date.toDateString() === new Date().toDateString()
                    ? date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
                    : date.toLocaleDateString([], { month: 'short', day: 'numeric' })
            },
        }"
        class="hs-inbox"
        :class="{ 'has-active': active }"
        data-hibira-support-inbox
    >
        <aside class="hs-side">
            <div class="hs-tabs" role="tablist">
                @foreach (\Hibira\FilamentSupport\Pages\Inbox::FILTERS as $tab)
                    @if ($tab !== 'mine' || $agent)
                        <button type="button" class="hs-tab" role="tab" :aria-selected="filter === @js($tab)" x-on:click="setFilter(@js($tab))">
                            {{ __('hibira-support::support.filter_'.$tab) }}
                        </button>
                    @endif
                @endforeach
            </div>

            <p class="hs-error" x-show="error" x-text="error" role="alert"></p>

            <div class="hs-list">
                <template x-for="c in conversations" :key="c.id">
                    <button type="button" class="hs-item" :aria-current="active === c.id" x-on:click="open(c.id)">
                        <span class="hs-name" x-text="c.name"></span>
                        <span class="hs-time" x-text="time(c.at)"></span>
                        <span class="hs-preview">
                            <span x-text="c.preview"></span>
                            <span class="hs-pill" x-show="c.channel" x-text="channelName(c.channel)"></span>
                            <span class="hs-pill is-ai" x-show="c.ai" x-text="strings.ai"></span>
                            <span class="hs-dot" x-show="c.waiting" :title="strings.waiting"></span>
                        </span>
                    </button>
                </template>

                <div class="hs-more" x-show="next">
                    <x-filament::button size="xs" color="gray" x-on:click="more()">{{ __('hibira-support::support.load_more') }}</x-filament::button>
                </div>

                <p class="hs-empty" x-show="conversations.length === 0 && ! error">
                    {{ __('hibira-support::support.empty') }}
                </p>
            </div>
        </aside>

        <section class="hs-main">
            <template x-if="current">
                <div class="hs-head">
                    <x-filament::icon-button class="hs-back" icon="heroicon-o-arrow-left" color="gray" x-on:click="close()" :label="__('hibira-support::support.back')" />
                    <div class="hs-head-who">
                        <div class="hs-name">
                            <span x-text="current.name"></span>
                            <span x-show="current.verified" :title="strings.verified">✓</span>
                        </div>
                        <div class="hs-sub">
                            <span x-text="current.email"></span>
                            <span x-show="current.email && current.page_url"> · </span>
                            <a x-show="current.page_url" :href="current.page_url" target="_blank" rel="noopener" class="underline" x-text="current.page_url"></a>
                        </div>
                    </div>
                    <span class="hs-pill" :class="{ 'is-ai': current.ai }" x-text="status(current)"></span>
                    <div class="hs-actions">
                        <x-filament::icon-button icon="heroicon-o-user-plus" color="gray" x-show="hasAgent && current.status === 'open' && ! current.mine" x-on:click="act('assignToMe')" :tooltip="__('hibira-support::support.assign_me')" :label="__('hibira-support::support.assign_me')" />
                        <x-filament::icon-button icon="heroicon-o-check-circle" color="gray" x-show="current.status === 'open'" x-on:click="act('close')" :tooltip="__('hibira-support::support.close')" :label="__('hibira-support::support.close')" />
                        <x-filament::icon-button icon="heroicon-o-arrow-uturn-left" color="gray" x-show="current.status === 'closed'" x-on:click="act('reopen')" :tooltip="__('hibira-support::support.reopen')" :label="__('hibira-support::support.reopen')" />
                        <x-filament::icon-button icon="heroicon-o-arrow-top-right-on-square" color="gray" tag="a" x-bind:href="portal + '/inbox/' + encodeURIComponent(current.id)" target="_blank" :tooltip="__('hibira-support::support.open_in_live_chat')" :label="__('hibira-support::support.open_in_live_chat')" />
                    </div>
                </div>
            </template>

            <div class="hs-messages" x-ref="messages" x-show="current">
                <template x-for="m in messages" :key="m.id">
                    <div style="display: contents">
                        <template x-if="m.from === 'system'">
                            <p class="hs-note" x-text="m.text"></p>
                        </template>
                        <template x-if="m.from !== 'system'">
                            <div class="hs-msg" :class="{ 'is-team': m.from !== 'visitor', 'is-ai': m.from === 'ai', 'is-note': m.internal }">
                                <div class="hs-bubble"><span x-text="m.text"></span><span x-show="m.attachment" x-text="strings.file.replace(':name', m.attachment)" style="display: block; font-style: italic"></span></div>
                                <div class="hs-meta">
                                    <span x-show="m.internal" x-text="strings.note + ' · '"></span><span x-text="label(m)"></span> · <span x-text="time(m.at)"></span>
                                </div>
                            </div>
                        </template>
                    </div>
                </template>
            </div>

            <div x-show="current">
                <div class="hs-modes">
                    <button type="button" class="hs-mode" :aria-pressed="! note" x-on:click="note = false">{{ __('hibira-support::support.reply_tab') }}</button>
                    <button type="button" class="hs-mode" :aria-pressed="note" x-on:click="note = true">{{ __('hibira-support::support.note_tab') }}</button>
                </div>
                <form class="hs-compose" :class="{ 'is-note': note }" x-on:submit.prevent="send()">
                    <textarea
                        x-ref="input"
                        x-model="draft"
                        rows="2"
                        class="hs-input"
                        :placeholder="note ? strings.note_placeholder : strings.placeholder"
                        x-on:input="typed()"
                        x-on:keydown.enter="if (! $event.shiftKey && ! $event.isComposing) { $event.preventDefault(); send() }"
                    ></textarea>
                    <x-filament::button type="submit" icon="heroicon-o-paper-airplane" x-bind:disabled="sending || ! draft.trim()">
                        <span x-text="note ? strings.add_note : strings.send"></span>
                    </x-filament::button>
                </form>
            </div>

            <div class="hs-empty" x-show="! current">
                <x-filament::icon icon="heroicon-o-chat-bubble-left-right" class="h-10 w-10" />
                <span>{{ __('hibira-support::support.pick') }}</span>
            </div>
        </section>
    </div>

    @if (! $live)
        <p class="hs-hint">{{ __('hibira-support::support.not_live') }}</p>
    @endif
    @endif
</x-filament-panels::page>
