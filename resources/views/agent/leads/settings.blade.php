@extends('agent.layout')
@section('agent_title', 'Follow-up settings')
@section('agent')
<div class="mb-4"><a href="{{ route('agent.prospects.index') }}" class="text-sm text-slate-500">← Prospects</a><h1 class="text-2xl font-semibold">Follow-up settings</h1></div>
<form method="POST" action="{{ route('agent.leads.settings') }}" class="card space-y-4 p-5" x-data="{ auto: {{ $autoOn ? 'true' : 'false' }} }">
    @csrf @method('PUT')
    <h2 class="font-medium">Follow-up settings</h2>
    <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="auto_send" value="1" x-model="auto" class="mt-1">
        <span><strong>Send follow-up emails automatically.</strong> Up to {{ count(config('leads.email_delays')) }} emails per lead ({{ implode(', ', array_map(fn ($d, $i) => $i === 0 ? 'now' : "+{$d}d", config('leads.email_delays'), array_keys(config('leads.email_delays')))) }}), only to emails you uploaded, only {{ config('leads.send_hours')[0] }}:00–{{ config('leads.send_hours')[1] }}:00. Stops on a reply or opt-out. When this is off, you are notified instead and nothing is sent.</span></label>
    <div class="grid gap-3 sm:grid-cols-3">
        <div><label class="label">Max automatic emails per day</label><input name="daily_cap" type="number" min="1" max="100" value="{{ $dailyCap }}" class="input"></div>
        <div><label class="label">Replies go to</label><input name="reply_to" type="email" value="{{ $replyTo }}" placeholder="your own email (default)" class="input"></div>
        <label class="flex items-center gap-2 self-end pb-2 text-sm"><input type="checkbox" name="email_owner" value="1" @checked($emailOwner)> Also email me when I have something to do</label>
    </div>
    <details class="text-sm"><summary class="cursor-pointer font-medium">Email wording</summary>
        <p class="my-2 text-xs text-slate-500">Placeholders: {name} {company} {service} {sender} {documents}. A signature and an opt-out link are added automatically.</p>
        @foreach ($templates as $n => $t)
            <div class="mb-3 space-y-1 rounded-md border border-slate-200 p-3">
                <div class="text-xs font-medium text-slate-500">Email {{ $n }}</div>
                <input name="templates[{{ $n }}][subject]" value="{{ $t['subject'] }}" class="input">
                <textarea name="templates[{{ $n }}][body]" rows="5" class="input">{{ $t['body'] }}</textarea>
            </div>
        @endforeach
    </details>
    <div class="space-y-3 border-t border-slate-100 pt-4">
        <h3 class="text-sm font-medium">Send now button</h3>
        <label class="flex items-start gap-2 text-sm"><input type="checkbox" name="send_now_enabled" value="1" @checked($sendNowEnabled) class="mt-1"><span>Enable the <strong>Send now</strong> button on leads and drafts. When off, the button shows but does not send.</span></label>
        <div><label class="label">Mailbox owner (sends through the app's MAIL_* account)</label>
            <input name="smtp_user_email" type="email" value="{{ $smtpUserEmail }}" class="input">
            <p class="mt-1 text-xs text-slate-500">Only this signed-in account can Send now through the app's mail account. Anyone else must connect their own Google account.</p></div>
    </div>
    <button class="btn-primary">Save settings</button>
</form>

<div class="card mt-4 space-y-2 p-5 text-sm">
    <h2 class="font-medium">Your Google account</h2>
    @error('google')<div class="rounded-lg bg-red-100 p-2 text-red-700">{{ $message }}</div>@enderror
    @if ($google)
        <p>Connected as <strong>{{ $google->email }}</strong>. Send now uses this mailbox for you.</p>
        <form method="POST" action="{{ route('agent.google.disconnect') }}">@csrf<button class="btn-secondary">Disconnect</button></form>
    @elseif ($googleConfigured)
        <p class="text-slate-600">Connect Google so the app can send email from your own Gmail when you press Send now. It can only send; it cannot read your mail.</p>
        <a href="{{ route('agent.google.connect') }}" class="btn-primary">Connect Google</a>
    @else
        <p class="text-slate-600">Google sign-in is not set up yet. Add <code>GOOGLE_CLIENT_ID</code> and <code>GOOGLE_CLIENT_SECRET</code> to .env (steps in INTEGRATION.md).</p>
    @endif
</div>
@endsection
