<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Http\Requests\Site\RequestAccountRequest;
use App\Models\RegistrationRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class AccountRequestController extends Controller
{
    public function create(): View
    {
        return view('site.request-account');
    }

    public function store(RequestAccountRequest $request): RedirectResponse
    {
        // A bot that filled the hidden field is told "thank you" and nothing is saved.
        if (! $request->isSpam()) {
            RegistrationRequest::query()->create([
                'family_name' => $request->input('family_name'),
                'contact_name' => $request->input('contact_name'),
                'email' => $request->input('email'),
                'phone' => $request->input('phone'),
                'address' => $request->input('address'),
                'member_count' => $request->input('member_count'),
                'message' => $request->input('message'),
                'status' => RegistrationRequest::STATUS_PENDING,
                'ip' => $request->ip(),
            ]);
        }

        return redirect()->route('site.request.thanks')->with('requested', true);
    }

    public function thanks(): View|RedirectResponse
    {
        // Only right after sending the form. Opening the page by hand goes back to the form.
        if (! session('requested')) {
            return redirect()->route('site.request');
        }

        return view('site.thanks');
    }
}
