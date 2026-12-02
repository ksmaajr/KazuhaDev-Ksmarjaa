<x-layout title="Support Tickets" section="Discord Operations">
    <x-discord-ops-heading title="Support Tickets" description="Monitor customer requests and open the private Discord channel to take action." icon="ticket">
        <a class="btn secondary" href="https://discord.com/channels/{{ config('discord.guild_id') }}/{{ config('discord.tickets.operations_channel_id') }}"><x-icon name="arrow" size="16"/> Open staff queue</a>
    </x-discord-ops-heading>
    <div class="discord-ops-metrics">
        @foreach(['Open' => $metrics->open_count, 'Unassigned' => $metrics->unassigned_count, 'High Priority' => $metrics->high_count] as $label => $total)
            <section class="panel discord-ops-metric"><span>{{ $label }}</span><strong>{{ number_format($total) }}</strong></section>
        @endforeach
    </div>
    <section class="panel">
        <div class="panel-heading"><div><h2>Ticket queue</h2><p>Claim tickets, update priorities, and change status from the private staff queue in Discord.</p></div></div>
        <form class="discord-ops-filters" method="get" action="{{ route('discord.support.index') }}">
            <div class="discord-ops-field"><label for="ticket-query">Search</label><input id="ticket-query" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Ticket number or subject" maxlength="100"></div>
            <div class="discord-ops-field"><label for="ticket-status">Status</label><select id="ticket-status" name="status"><option value="">Any status</option>@foreach($states as $state)<option value="{{ $state }}" @selected(($filters['status'] ?? '') === $state)>{{ ucfirst($state) }}</option>@endforeach</select></div>
            <div class="discord-ops-field"><label for="ticket-priority">Priority</label><select id="ticket-priority" name="priority"><option value="">Any priority</option>@foreach(['normal', 'high'] as $priority)<option value="{{ $priority }}" @selected(($filters['priority'] ?? '') === $priority)>{{ ucfirst($priority) }}</option>@endforeach</select></div>
            <button class="btn primary" type="submit">Apply Filters</button>
        </form>
        <div class="discord-ops-list">
            @forelse($tickets as $ticket)
                <article class="discord-ops-row">
                    <div><strong>#{{ $ticket->id }} · {{ $ticket->subject ?: 'Support request' }}</strong><small>{{ ucfirst($ticket->category) }} · {{ ucfirst($ticket->priority) }} priority · {{ $ticket->assignee_id ? 'Assigned · '.$ticket->assignee_id : 'Unassigned' }}</small></div>
                    <span class="discord-ops-status" data-status="{{ $ticket->status }}">{{ ucwords(str_replace('_', ' ', $ticket->status === 'open' ? $ticket->workflow_state : $ticket->status)) }}</span>
                    @if($ticket->channel_id)
                        <a class="btn secondary compact" href="https://discord.com/channels/{{ config('discord.guild_id') }}/{{ $ticket->channel_id }}">Open Ticket</a>
                    @endif
                </article>
            @empty
                <p class="discord-ops-empty">No support tickets match these filters.</p>
            @endforelse
        </div>
        {{ $tickets->links() }}
    </section>
</x-layout>
