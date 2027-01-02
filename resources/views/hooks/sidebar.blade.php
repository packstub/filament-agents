@php
    use Packstub\Agents\Facades\Agents;
    use Packstub\FilamentAgents\Pages\Chat;
    use Packstub\FilamentAgents\Pages\Chats;
    use Packstub\Agents\Support\AgentChat;
    use Packstub\Agents\Support\AgentConversationStore;
    use Packstub\Agents\Support\AgentModels;
    use Laravel\Ai\Models\Conversation;

    $show = auth()->check() && Agents::inPanel() && AgentModels::enabled();
    $pinnedIds = $show ? AgentChat::pinnedIds(auth()->user()) : [];
    $own = fn () => AgentConversationStore::conversationsOf(auth()->user());
    $pinned = $show && $pinnedIds !== [] ? $own()->whereIn('id', $pinnedIds)->get()->sortBy(fn (Conversation $c) => array_search($c->id, $pinnedIds))->values() : collect();
    $chats = $show ? $own()->whereNotIn('id', $pinnedIds)->latest('updated_at')->limit(max(3, 8 - $pinned->count()))->get() : collect();
    $current = request()->route('conversation');
@endphp
@if ($show)
    <div class="fi-sidebar-chats mt-4 border-t border-gray-200 pt-4 dark:border-white/10">
        <div class="flex items-center justify-between px-2">
            <span id="fi-sidebar-chats-label" class="text-xs font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ __('Chats') }}</span>
            <a href="{{ Chat::getUrl() }}" class="rounded p-1 text-gray-400 hover:text-primary-600" title="{{ __('New chat') }}" aria-label="{{ __('New chat') }}">
                <x-filament::icon icon="heroicon-m-plus" class="h-4 w-4" />
            </a>
        </div>
        <ul class="mt-2 space-y-0.5" aria-labelledby="fi-sidebar-chats-label">
            @foreach ($pinned->concat($chats) as $chat)
                <li>
                    <a href="{{ Chat::getUrl(['conversation' => $chat->id]) }}" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm {{ $current === $chat->id ? 'bg-gray-100 text-primary-600 dark:bg-white/5' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-200 dark:hover:bg-white/5' }}" @if ($current === $chat->id) aria-current="page" @endif>
                        @if (in_array($chat->id, $pinnedIds, true))
                            <x-filament::icon icon="heroicon-s-bookmark" class="fi-sidebar-chats-pin" />
                            <span class="fi-sr-only">{{ __('Pinned') }}</span>
                        @else
                            <x-filament::icon icon="heroicon-o-chat-bubble-left" class="h-4 w-4 shrink-0 text-gray-400" />
                        @endif
                        <span class="truncate">{{ $chat->title }}</span>
                    </a>
                </li>
            @endforeach
            @if ($pinned->isEmpty() && $chats->isEmpty())
                <li class="px-2 py-1.5 text-xs text-gray-500 dark:text-gray-400">{{ __('Nothing asked yet.') }}</li>
            @else
                <li>
                    <a href="{{ Chats::getUrl() }}" class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-white/5">
                        <x-filament::icon icon="heroicon-m-ellipsis-horizontal" class="h-4 w-4 shrink-0 text-gray-400" />
                        <span>{{ __('All chats') }}</span>
                    </a>
                </li>
            @endif
        </ul>
    </div>
@endif
