<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Your own name and a link to change your password. Works for families and for the company login.
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'layout' => $request->user()->isSuperAdmin() ? 'layouts.admin' : 'layouts.app',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ], [
            'name.required' => 'Please type your name.',
        ]);

        $request->user()->update(['name' => trim($data['name'])]);

        return redirect()->route('profile.edit')->with('success', 'Your name was saved.');
    }
}
