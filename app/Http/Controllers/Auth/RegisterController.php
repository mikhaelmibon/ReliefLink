<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class RegisterController extends Controller
{
    public function create()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        // Emails are normalised to lowercase so PostgreSQL's case-sensitive
        // UNIQUE constraint cannot be bypassed with VICTIM@ vs victim@ variants.
        $request->merge(['email' => strtolower($request->input('email', ''))]);

        $validated = $request->validate([
            'organization_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
            'phone_number' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['requester', 'provider'])],
            'verification_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
        ]);

        // Providers must be verified by an administrator before they can
        // commit to requests (FR9). Requesters can use the system immediately.
        $validated['account_status'] = $validated['role'] === 'provider' ? 'PENDING' : 'VERIFIED';

        // Supporting evidence (SSM certificate, NGO letter, ...) is stored
        // privately; only administrators can download it when reviewing
        // the verification queue.
        if ($request->hasFile('verification_document')) {
            $validated['verification_document'] = $request->file('verification_document')
                ->store('verification-documents');
        }

        $user = User::create($validated);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }
}
