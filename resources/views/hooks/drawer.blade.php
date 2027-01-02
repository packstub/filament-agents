@php
    use Packstub\FilamentAgents\AgentsPlugin;
    use Packstub\Agents\Facades\Agents;
    use Packstub\FilamentAgents\Pages\Chat;
    use Packstub\Agents\Support\AgentModels;

    $plugin = AgentsPlugin::current();
    $show = auth()->check() && Agents::inPanel() && AgentModels::enabled() && $plugin && ($plugin->hasSlideOver() || $plugin->getShortcut() !== null) && ! request()->routeIs('*.pages.chat', '*.pages.chat.*');
@endphp
@if ($show)
    {{-- The chat as a slide-over on the right of any page: the chat page in a frame without the panel's chrome, opened
         by the "Ask …" button (with the record being viewed as context) or the keyboard shortcut, closed with Esc. --}}
    <div
        x-data="{
            open: false,
            src: '',
            opener: null,
            inerted: [],
            keys: @js($plugin->getShortcut()),
            show(url) {
                this.src = url + (url.includes('?') ? '&' : '?') + 'embedded=1'
                if (this.open) return
                this.open = true
                document.body.style.overflow = 'hidden'
                // A modal dialog: focus moves into it, and the page behind it is out of reach until it closes.
                this.opener = document.activeElement
                const drawer = this.$refs.drawer
                this.inerted = [...document.body.children].filter((el) => el !== drawer && ! el.inert && ! el.matches('script, style, template') && ! el.querySelector('.fi-no') && ! el.matches('.fi-no'))
                this.inerted.forEach((el) => el.inert = true)
                setTimeout(() => { if (this.open && ! drawer.contains(document.activeElement)) this.$refs.panel.focus() }, 50)
            },
            // The chat on screen, as a page: the frame says where (a chat started in it has an address by now).
            page() {
                let url = null
                try { url = document.querySelector('.fi-agent-drawer-frame')?.contentDocument?.querySelector('[data-agents-chat] [data-page]')?.dataset.page } catch {}
                return url || this.src.replace(/([?&])embedded=1&?/, '$1').replace(/[?&]$/, '')
            },
            hide() {
                if (! this.open) return
                this.open = false
                document.body.style.overflow = ''
                this.inerted.forEach((el) => el.inert = false)
                this.inerted = []
                this.opener?.focus?.()
                this.opener = null
            },
            // Keys pressed in the chat stay in its frame: the shortcut closes the drawer from there too, and so does Esc
            // when nothing in the chat has a use for it (text to clear, an open menu or dialog).
            listen(frame) {
                try {
                    frame.contentWindow.addEventListener('keydown', (event) => {
                        if (this.matches(event)) { event.preventDefault(); this.hide(); return }
                        if (event.key !== 'Escape') return
                        const busy = event.target.value || frame.contentDocument.querySelector('[aria-haspopup][aria-expanded=true], textarea[aria-expanded=true], .fi-modal-open')
                        if (! busy) this.hide()
                    }, true)
                } catch {}
            },
            matches(event) {
                if (! this.keys) return false
                const parts = this.keys.toLowerCase().split('+')
                const key = parts.pop()
                const mod = parts.includes('mod') ? (event.metaKey || event.ctrlKey) : true
                const shift = parts.includes('shift') ? event.shiftKey : ! event.shiftKey
                const alt = parts.includes('alt') ? event.altKey : ! event.altKey
                return mod && shift && alt && event.key.toLowerCase() === key
            },
        }"
        x-on:open-agent-drawer.window="show($event.detail.url)"
        x-on:keydown.window="if (matches($event)) { $event.preventDefault(); open ? hide() : show(@js(Chat::getUrl())) }"
        x-on:keydown.escape.window="if (open) hide()"
    >
        <template x-teleport="body">
            <div class="fi-agent-drawer" x-ref="drawer" x-show="open" x-cloak x-transition.opacity.duration.150ms role="dialog" aria-modal="true" aria-label="{{ Agents::name() }}">
                <div class="fi-agent-drawer-backdrop" x-on:click="hide()"></div>
                <div class="fi-agent-drawer-panel" x-ref="panel" tabindex="-1" x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-x-full rtl:-translate-x-full" x-transition:enter-end="translate-x-0">
                    <div class="fi-agent-drawer-head">
                        <span><x-filament::icon icon="heroicon-m-sparkles" /> {{ Agents::name() }}@if ($plugin->getShortcutLabel())<kbd class="fi-agent-drawer-kbd">{{ $plugin->getShortcutLabel() }}</kbd>@endif</span>
                        <span class="fi-agent-drawer-actions">
                            <x-filament::icon-button icon="heroicon-m-arrow-top-right-on-square" color="gray" size="sm" :label="__('Open full page')" :tooltip="__('Open full page')" x-on:click="window.location.href = page()" />
                            <x-filament::icon-button icon="heroicon-m-x-mark" color="gray" size="sm" :label="__('Close')" :tooltip="__('Close')" x-on:click="hide()" />
                        </span>
                    </div>
                    <template x-if="open">
                        <iframe class="fi-agent-drawer-frame" x-bind:src="src" x-on:load="listen($el)" title="{{ Agents::name() }}"></iframe>
                    </template>
                </div>
            </div>
        </template>
    </div>
@endif
