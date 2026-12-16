<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProviderVerificationController extends Controller
{
    /**
     * FR9: admin approves or rejects provider accounts.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'account_status' => ['required', Rule::in(['VERIFIED', 'SUSPENDED'])],
        ]);

        if (! $user->isProvider()) {
            return back()->with('error', 'Only provider accounts can be verified or suspended here.');
        }

        $user->update(['account_status' => $validated['account_status']]);

        return back()->with('status', "Account for {$user->organization_name} set to {$validated['account_status']}.");
    }
}
