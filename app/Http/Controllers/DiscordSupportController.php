<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiscordSupportController extends Controller
{
    public function index(Request $request): View
    {
        $states = ['open', 'closed', 'creating', 'changing', 'failed'];
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in($states)],
            'priority' => ['nullable', Rule::in(['normal', 'high'])],
        ]);
        $tickets = DB::table('discord_support_tickets');
        $metrics = (clone $tickets)->selectRaw("count(case when status = 'open' then 1 end) as open_count,
            count(case when status = 'open' and assignee_id is null then 1 end) as unassigned_count,
            count(case when status = 'open' and priority = 'high' then 1 end) as high_count")->first();
        if (! empty($filters['q'])) {
            $search = $filters['q'];
            $tickets->where(function ($query) use ($search): void {
                $query->whereLike('subject', '%'.$search.'%');
                if (ctype_digit($search) && strlen($search) <= 18) {
                    $query->orWhere('id', $search);
                }
            });
        }
        foreach (['status', 'priority'] as $field) {
            if (! empty($filters[$field])) {
                $tickets->where($field, $filters[$field]);
            }
        }

        return view('discord-support', [
            'tickets' => $tickets->latest('id')->paginate(15)->withQueryString(),
            'metrics' => $metrics,
            'states' => $states,
            'filters' => $filters,
        ]);
    }
}
