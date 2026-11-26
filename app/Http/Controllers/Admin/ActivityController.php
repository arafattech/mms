<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function index(Request $request): View
    {
        $group = (string) $request->query('group', 'all');
        $search = trim((string) $request->query('q', ''));

        $logs = ActivityLog::query()
            ->with(['user', 'family'])
            ->when(array_key_exists($group, ActivityLog::GROUPS), fn ($query) => $query->where('action', 'like', $group.'.%'))
            ->when($search !== '', fn ($query) => $query->whereHas('family', fn ($family) => $family->where('name', 'like', '%'.$search.'%')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.activity.index', [
            'logs' => $logs,
            'group' => $group,
            'search' => $search,
        ]);
    }
}
