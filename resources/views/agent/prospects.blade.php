@extends('agent.layout')
@section('agent_title', 'Prospects')
@section('agent')
<div class="mb-3 flex items-center justify-between gap-2">
    <h1 class="text-xl font-semibold">Prospects</h1>
    <a href="{{ route('agent.leads.import') }}" class="rounded-lg bg-slate-900 px-3 py-2 text-sm text-white">Add prospects</a>
</div>
@if (session('import_messages'))
    <ul class="mb-3 list-inside list-disc rounded-xl border p-3 text-sm">@foreach (session('import_messages') as $m)<li>{{ $m }}</li>@endforeach</ul>
@endif
<form class="mb-3 space-y-2"><input name="q" value="{{ $q }}" placeholder="Search name or company" class="input w-full">
    <select name="batch" class="input w-full" onchange="this.form.submit()"><option value="">Any upload</option>@foreach ($batches as $b)<option @selected(request('batch') === $b)>{{ $b }}</option>@endforeach</select>
</form>
<nav class="mb-4 flex gap-2 overflow-x-auto pb-1 text-sm">
    @foreach (['due' => ['Due', null]] + $stages as $key => $s)
        <a href="{{ route('agent.prospects.index', ['view' => $key]) }}" class="whitespace-nowrap rounded-full border px-3 py-1.5 {{ $view === $key && $q === '' ? 'bg-slate-900 text-white' : '' }}">{{ $s[0] }} {{ $key === 'due' ? $dueCount : ($counts[$key] ?? 0) }}</a>
    @endforeach
</nav>
<div class="space-y-3">
@forelse ($prospects as $p)
    @php
        $c = $p->company->contacts->where('status', 'active');
        $li = $c->firstWhere('type', 'professional_profile')?->value;
        $email = $c->firstWhere('type', 'email')?->value;
        $phone = $c->whereIn('type', ['phone', 'whatsapp'])->first()?->value;
        $person = $c->whereNotNull('person_name')->first()?->person_name;
        $next = ['new' => $li ? 'requested' : 'contacted', 'requested' => 'contacted', 'contacted' => 'replied', 'replied' => 'meeting', 'meeting' => 'won'][$p->stage] ?? null;
        $btn = 'rounded-lg border px-3 py-2';
    @endphp
    <article class="rounded-xl border p-3" x-data>
        <h2 class="font-semibold">{{ $person ?? $p->company->name }}</h2>
        <p class="text-sm text-slate-500">{{ $person ? $p->company->name : $p->company->city }} @if ($p->follow_up_on) (follow up {{ \Illuminate\Support\Carbon::parse($p->follow_up_on)->format('j M') }}) @endif</p>
        @php $msgs = $p->message ? preg_split('/\n*^=== (.+) ===$\n/m', "=== Message ===\n".str_replace("\r", '', $p->message), -1, PREG_SPLIT_DELIM_CAPTURE) : []; @endphp
        @for ($i = 1; $i < count($msgs); $i += 2)
            <details class="mt-1 text-sm"><summary>{{ $msgs[$i] }}</summary>
                <p class="whitespace-pre-line py-1">{{ $msgs[$i + 1] }}</p>
                <button type="button" class="{{ $btn }}" onclick="navigator.clipboard.writeText(this.previousElementSibling.textContent).then(() => this.textContent = 'Copied')">Copy</button>
            </details>
        @endfor
        <details class="mt-1 text-sm"><summary>Details and all contacts</summary>
            <p class="whitespace-pre-line py-1">{{ str_replace('; ', "\n", (string) $p->summary) }}</p>
            @foreach ($c as $x)<p class="break-all">{{ $x->person_name }} {{ $x->value }}</p>@endforeach
        </details>
        <div class="mt-2 flex flex-wrap gap-2 text-sm">
            @if ($li)<a class="{{ $btn }}" href="{{ $li }}" target="_blank" rel="noopener">LinkedIn</a>@endif
            @if ($phone)<a class="{{ $btn }}" href="https://wa.me/{{ preg_replace('/\D/', '', $phone) }}?text={{ rawurlencode(trim($msgs[2] ?? '')) }}" target="_blank" rel="noopener">WhatsApp</a>@endif
            @if ($email)<a class="{{ $btn }}" href="mailto:{{ $email }}?body={{ rawurlencode(trim($msgs[2] ?? '')) }}">Email</a>@endif
        </div>
        <form method="post" action="{{ route('agent.prospects.update', $p) }}" class="mt-2 flex flex-wrap items-center gap-2 text-sm">
            @csrf
            @if ($next)<button name="stage" value="{{ $next }}" class="rounded-lg bg-slate-900 px-3 py-2 text-white">Mark {{ strtolower($stages[$next][0]) }}</button>@endif
            <select class="input w-auto" aria-label="Move to stage" onchange="const h = this.form.querySelector('.st'); h.disabled = false; h.value = this.value; this.form.submit()">
                @foreach ($stages as $k => $s)<option value="{{ $k }}" @selected($p->stage === $k)>{{ $s[0] }}</option>@endforeach
            </select>
            <input type="date" name="follow_up_on" aria-label="Follow-up date" class="input w-auto" value="{{ $p->follow_up_on ? substr($p->follow_up_on, 0, 10) : '' }}" onchange="this.form.querySelector('.st').disabled = false; this.form.submit()">
            <input type="hidden" class="st" name="stage" value="{{ $p->stage }}" disabled>
        </form>
        @php $seq = $p->sequence; @endphp
        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
            @if ($seq)
                <span class="text-slate-500">Auto follow-up: {{ $seq->state }}, step {{ $seq->step }}/{{ $seq->total_steps }}</span>
                @foreach (['active' => ['sent' => 'Log sent', 'pause' => 'Pause', 'stop' => 'Stop'], 'paused' => ['resume' => 'Resume', 'stop' => 'Stop']][$seq->state] ?? [] as $action => $label)
                    <form method="post" action="{{ route('agent.leads.'.$action, $p) }}">@csrf<button class="{{ $btn }}">{{ $label }}</button></form>
                @endforeach
            @elseif ($email || $phone)
                <form method="post" action="{{ route('agent.leads.sequence.start', $p) }}">@csrf<button class="{{ $btn }}">Start follow-up</button></form>
            @endif
            <a class="underline" href="{{ route('agent.opportunities.show', $p) }}">Full record</a>
        </div>
    </article>
@empty
    <p class="text-sm text-slate-500">Nobody here. Pick another stage or add prospects.</p>
@endforelse
</div>
<div class="mt-4">{{ $prospects->links() }}</div>
<p class="mt-4 text-sm"><a class="underline" href="{{ route('agent.leads.settings.show') }}">Email follow-up settings</a></p>
@endsection
