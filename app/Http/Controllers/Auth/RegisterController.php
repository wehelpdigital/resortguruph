<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use App\Models\RgOwner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:rg_owners,email|max:191',
            'phone' => 'nullable|string|max:32',
            'password' => 'required|min:8|confirmed',
            'account_type' => 'nullable|in:business,traveler',
        ]);
        $data['status'] = 'active';
        // business accounts only while self-serve listings are open
        $data['account_type'] = \App\Support\Phase::listingsOpen() ? ($data['account_type'] ?? 'business') : 'traveler';
        $owner = RgOwner::create($data);
        Auth::login($owner);
        RgAuditLog::record('owner_registered', ['target_type' => 'owner', 'target_id' => $owner->id]);
        if ($owner->isTraveler()) {
            return redirect()->intended(route('dashboard.trips.index'))->with('flash', 'Welcome. Start a trip, or save places from any town guide with Save to trip.');
        }
        return redirect()->route('dashboard.resorts.create')
            ->with('flash', 'Welcome to Tourist Guide Ph. Add your first resort to get listed.');
    }
}
