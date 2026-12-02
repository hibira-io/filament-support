<div
    x-data="{
        channel: @js($channel),
        url: @js($url),
        strings: @js(['title' => __('hibira-support::support.toast_title'), 'open' => __('hibira-support::support.open')]),
        init() {
            const listen = () => {
                if (! window.Echo) return false
                window.Echo.private(this.channel).listen('.conversation', (event) => this.notify(event))
                return true
            }
            if (! listen()) window.addEventListener('EchoLoaded', listen, { once: true })
        },
        notify(event) {
            // A visitor's message; the inbox already shows the open conversation.
            if (event.type !== 'message.created' || event.from !== 'visitor' || window.hibiraSupportActive === event.id || typeof FilamentNotification === 'undefined') return
            const notification = new FilamentNotification()
                .title(this.strings.title.replace(':name', event.name))
                .body(event.preview)
                .icon('heroicon-o-chat-bubble-left-right')
            if (typeof FilamentNotificationAction !== 'undefined') {
                notification.actions([new FilamentNotificationAction('open').label(this.strings.open).button().url(this.url + '?c=' + encodeURIComponent(event.id))])
            }
            notification.send()
        },
    }"
    hidden
></div>
