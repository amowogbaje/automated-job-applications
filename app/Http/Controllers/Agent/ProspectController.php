<?php

namespace App\Http\Controllers\Agent;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Opportunity;
use Illuminate\Http\Request;

class ProspectController extends Controller
{
    /** stage => [label, days until follow-up] */
    public const STAGES = [
        'new' => ['To contact', null], 'requested' => ['Request sent', 5], 'contacted' => ['Messaged', 4],
        'replied' => ['Replied', 2], 'meeting' => ['Meeting', 2], 'won' => ['Won', null], 'lost' => ['Not now', null],
    ];

    public function index(Request $request)
    {
        $view = $request->input('view', 'new');
        $base = fn () => Opportunity::where('source', 'uploaded');
        $batch = $request->input('batch');
        $due = fn ($q) => $q->whereDate('follow_up_on', '<=', today());
        $q = trim((string) $request->input('q'));

        $prospects = $base()->with(['company.contacts', 'sequence'])
            ->when($q !== '', fn ($x) => $x->whereHas('company', fn ($c) => $c->where('name', 'like', "%{$q}%")
                ->orWhereHas('contacts', fn ($p) => $p->where('person_name', 'like', "%{$q}%"))))
            ->when($batch, fn ($x) => $x->where('lead_batch', $batch))
            ->when($q === '' && ! $batch, fn ($x) => $view === 'due' ? $due($x) : $x->where('stage', $view))
            ->orderBy('follow_up_on')->orderBy('id')->paginate(30)->withQueryString();

        return view('agent.prospects', [
            'prospects' => $prospects, 'view' => $view, 'q' => $q, 'stages' => self::STAGES,
            'counts' => $base()->selectRaw('stage, count(*) c')->groupBy('stage')->pluck('c', 'stage'),
            'batches' => $base()->whereNotNull('lead_batch')->distinct()->orderByDesc('lead_batch')->pluck('lead_batch'),
            'dueCount' => $due($base())->count(),
        ]);
    }

    public function update(Request $request, Opportunity $opportunity)
    {
        abort_unless($opportunity->source === 'uploaded', 404);
        $data = $request->validate(['stage' => ['required', 'in:'.implode(',', array_keys(self::STAGES))], 'follow_up_on' => ['nullable', 'date']]);
        $days = self::STAGES[$data['stage']][1];
        $moved = $data['stage'] !== $opportunity->stage;

        $opportunity->forceFill([
            'stage' => $data['stage'],
            'status' => ['new' => 'qualified', 'requested' => 'qualified', 'meeting' => 'replied'][$data['stage']] ?? $data['stage'],
            'follow_up_on' => $moved ? ($days ? today()->addDays($days) : null) : ($data['follow_up_on'] ?? null),
        ])->save();

        if ($moved) {
            // Once you move someone on by hand, automatic emails must not keep going
            $opportunity->sequence?->update(['state' => 'stopped', 'stop_reason' => 'Moved on the prospect board']);
            if ($data['stage'] === 'won') {
                $opportunity->company->update(['is_customer' => true, 'customer_since' => $opportunity->company->customer_since ?? now()]);
            }
            ActivityLog::record($opportunity, 'stage_changed', 'Moved to '.self::STAGES[$data['stage']][0].'.');
        }

        return back()->with('status', $opportunity->company->name.': saved.');
    }
}
