<?php

use Illuminate\Support\Facades\Blade;
use Laravel\Ai\Models\Conversation;
use Packstub\Agents\Support\AgentChat;
use Packstub\FilamentAgents\Livewire\AgentTable;
use Packstub\FilamentAgents\Pages\AgentAccess;
use Packstub\FilamentAgents\Pages\Chats;
use Packstub\FilamentAgents\Pages\TurnLog;
use Packstub\FilamentAgents\Tests\Fixtures\Filament\Resources\Widgets\WidgetResource;
use Packstub\FilamentAgents\Widgets\TurnsChart;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Livewire\livewire;

it('names the access tokens in the reader\'s language', function (string $locale, string $one, string $many) {
    $user = $this->user();
    actingAs($user);
    $token = $user->createToken('Claude Code', ['read'])->accessToken;
    app()->setLocale($locale);

    $page = livewire(AgentAccess::class)->assertCanSeeTableRecords([$token]);
    expect($page->html())->not->toContain('personal access token')->toContain('aria-label="'.$many.'"');

    // The Revoke dialog names one token.
    $page->mountTableAction('delete', $token)
        ->assertMountedActionModalSee($one)->assertMountedActionModalDontSee('personal access token');
})->with([
    'ro' => ['ro', 'token de acces pentru agenți', 'tokenuri de acces pentru agenți'],
    'ru' => ['ru', 'токен доступа для агента', 'токены доступа для агентов'],
]);

it('names the chats and the turns in the reader\'s language', function () {
    actingAs($this->user(['is_admin' => true]));
    app()->setLocale('ro');

    expect(livewire(Chats::class)->instance()->getTable())
        ->getModelLabel()->toBe('Conversație')->getPluralModelLabel()->toBe('Conversații');
    expect(livewire(TurnLog::class)->instance()->getTable())
        ->getModelLabel()->toBe('Tură')->getPluralModelLabel()->toBe('Ture');
});

it('gives a table in an answer the names of its resource', function () {
    actingAs($this->user());
    $this->widgets();

    expect(livewire(AgentTable::class, ['resource' => 'widgets', 'full' => true])->instance()->getTable())
        ->getModelLabel()->toBe(WidgetResource::getModelLabel())
        ->getPluralModelLabel()->toBe(WidgetResource::getPluralModelLabel());
});

it('says which chats are pinned, in the list and in the sidebar', function () {
    $user = $this->user();
    actingAs($user);
    $chat = Conversation::query()->create(['id' => (string) str()->uuid(), 'participant_type' => $user->getMorphClass(), 'participant_id' => $user->id, 'title' => 'Stock']);

    expect(substr_count(livewire(Chats::class)->html(), '<span class="fi-sr-only">Pinned</span>'))->toBe(1); // the column's header

    AgentChat::for($user, $chat->id)->pin();
    expect(substr_count(livewire(Chats::class)->html(), '<span class="fi-sr-only">Pinned</span>'))->toBe(2);
    expect(get(WidgetResource::getUrl())->content())
        ->toContain('aria-labelledby="fi-sidebar-chats-label"')->toContain('<span class="fi-sr-only">Pinned</span>');
});

it('writes the numbers of a chart out for screen readers', function () {
    actingAs($this->user(['is_admin' => true]));

    livewire(TurnsChart::class)->assertSeeHtml('<caption>Turns per day</caption>')->assertSeeHtml('<th scope="col">Answered</th>');

    $chart = ['type' => 'bar', 'title' => 'Stock & sales', 'data' => ['labels' => ['May'], 'datasets' => [['label' => 'Sold', 'data' => [42]]]]];
    expect(Blade::render("@include('packstub-agents::embeds.chart')", ['chart' => $chart]))
        ->toContain('<caption>Stock &amp; sales</caption>')->toContain('<th scope="row">May</th>')->toContain('<td>42</td>');
});

it('lets the keyboard scroll a new token and its snippets', function () {
    actingAs($this->user());

    $html = livewire(AgentAccess::class)
        ->callAction('create', ['label' => 'Claude Code', 'abilities' => ['read']])->html();
    expect(substr_count($html, '<pre tabindex="0" role="region" aria-label='))->toBe(3);
});

it('moves focus into the slide-over, keeps the page behind it out of reach and gives focus back', function () {
    actingAs($this->user());

    $html = get(WidgetResource::getUrl())->content();
    expect($html)->toContain('this.$refs.panel.focus()')->toContain('el.inert = true')->toContain('this.opener?.focus?.()')->toContain('x-on:load="listen($el)"');
});
