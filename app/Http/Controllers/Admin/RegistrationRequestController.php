<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ApproveRegistrationRequest;
use App\Http\Requests\Admin\RejectRegistrationRequest;
use App\Models\ActivityLog;
use App\Models\RegistrationRequest;
use App\Services\FamilyProvisioner;
use App\Support\TempPassword;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegistrationRequestController extends Controller
{
    private const STATUSES = [
        RegistrationRequest::STATUS_PENDING,
        RegistrationRequest::STATUS_APPROVED,
        RegistrationRequest::STATUS_REJECTED,
    ];

    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), self::STATUSES, true)
            ? $request->query('status')
            : RegistrationRequest::STATUS_PENDING;

        $search = trim((string) $request->query('q', ''));

        $requests = RegistrationRequest::query()
            ->where('status', $status)
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.$search.'%';

                $query->where(function ($query) use ($like) {
                    $query->where('family_name', 'like', $like)
                        ->orWhere('contact_name', 'like', $like)
                        ->orWhere('email', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.requests.index', [
            'requests' => $requests,
            'status' => $status,
            'search' => $search,
            'counts' => RegistrationRequest::query()
                ->selectRaw('status, COUNT(*) as aggregate')
                ->groupBy('status')
                ->pluck('aggregate', 'status'),
        ]);
    }

    public function show(RegistrationRequest $registrationRequest): View
    {
        $registrationRequest->load(['reviewer', 'family']);

        return view('admin.requests.show', ['registrationRequest' => $registrationRequest]);
    }

    public function approveForm(RegistrationRequest $registrationRequest): View|RedirectResponse
    {
        if (! $registrationRequest->isPending()) {
            return redirect()
                ->route('admin.requests.show', $registrationRequest)
                ->with('error', 'This request was already handled.');
        }

        return view('admin.requests.approve', [
            'registrationRequest' => $registrationRequest,
            'suggestedPassword' => TempPassword::generate(),
        ]);
    }

    public function approve(
        ApproveRegistrationRequest $request,
        RegistrationRequest $registrationRequest,
        FamilyProvisioner $provisioner
    ): RedirectResponse {
        $result = DB::transaction(function () use ($request, $registrationRequest, $provisioner) {
            // Re-read with a lock so two admins cannot approve the same request twice.
            $locked = RegistrationRequest::query()->whereKey($registrationRequest->id)->lockForUpdate()->first();

            if ($locked === null || ! $locked->isPending()) {
                return null;
            }

            $created = $provisioner->create(
                [
                    'name' => $request->input('family_name'),
                    'phone' => $request->input('phone'),
                    'address' => $request->input('address'),
                    'notes' => $request->input('notes'),
                ],
                [
                    'name' => $request->input('owner_name'),
                    'email' => $request->input('owner_email'),
                ],
                $request->input('password')
            );

            $locked->update([
                'status' => RegistrationRequest::STATUS_APPROVED,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'family_id' => $created['family']->id,
                'reject_reason' => null,
            ]);

            ActivityLog::record('request.approved', [
                'request_id' => $locked->id,
                'family' => $created['family']->name,
            ], $created['family']->id);

            return $created;
        });

        if ($result === null) {
            return redirect()
                ->route('admin.requests.show', $registrationRequest)
                ->with('error', 'This request was already handled.');
        }

        return redirect()
            ->route('admin.families.show', $result['family'])
            ->with('success', 'Request approved and the family account is ready.')
            ->with('credentials', [
                'family' => $result['family']->name,
                'name' => $result['owner']->name,
                'email' => $result['owner']->email,
                'password' => $result['password'],
                'login_url' => route('login'),
            ]);
    }

    public function reject(RejectRegistrationRequest $request, RegistrationRequest $registrationRequest): RedirectResponse
    {
        if (! $registrationRequest->isPending()) {
            return redirect()
                ->route('admin.requests.show', $registrationRequest)
                ->with('error', 'This request was already handled.');
        }

        $registrationRequest->update([
            'status' => RegistrationRequest::STATUS_REJECTED,
            'reject_reason' => $request->input('reject_reason'),
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        ActivityLog::record('request.rejected', [
            'request_id' => $registrationRequest->id,
            'family' => $registrationRequest->family_name,
        ]);

        return redirect()
            ->route('admin.requests.show', $registrationRequest)
            ->with('success', 'Request rejected. You can copy the message below and send it to the customer.');
    }
}
