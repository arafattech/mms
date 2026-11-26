<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Device;
use App\Models\Family;
use App\Models\Member;
use App\Models\RegistrationRequest;
use App\Services\DoseSummary;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(DoseSummary $summary): View
    {
        $devices = Device::query()->with('family')->get();
        $assigned = $devices->whereNotNull('family_id');

        return view('admin.dashboard', [
            'familyCount' => Family::query()->count(),
            'activeFamilyCount' => Family::query()->where('active', true)->count(),
            'memberCount' => Member::query()->count(),
            'boxCount' => $devices->count(),
            'stockCount' => $devices->whereNull('family_id')->count(),
            'onlineCount' => $assigned->filter(fn (Device $device) => $device->isOnline())->count(),
            'assignedCount' => $assigned->count(),
            'pendingRequests' => RegistrationRequest::query()->where('status', RegistrationRequest::STATUS_PENDING)->count(),
            'offlineBoxes' => $assigned
                ->reject(fn (Device $device) => $device->isOnline())
                ->sortBy(fn (Device $device) => $device->last_seen_at?->timestamp ?? 0)
                ->take(10)
                ->values(),
            'doses' => $summary->overall(now()->subDay(), now()),
            'activity' => ActivityLog::query()->with(['user', 'family'])->latest('id')->limit(10)->get(),
        ]);
    }
}
