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
        // business accounts while free business profiles (or self-serve listings) are open; travelers otherwise
        $businessOpen = \App\Support\Phase::businessesOpen() || \App\Support\Phase::listingsOpen();
        $default = \App\Support\Phase::listingsOpen() && !\App\Support\Phase::businessesOpen() ? 'business' : 'traveler';
        $data['account_type'] = $businessOpen ? ($data['account_type'] ?? $default) : 'traveler';
        $data['signup_method'] = 'password';
        $data['signup_kind'] = $data['account_type'];
        $data['business_enabled_at'] = $data['account_type'] === 'business' ? now() : null;
        $owner = RgOwner::create($data);
        Auth::login($owner);
        RgAuditLog::record('owner_registered', ['target_type' => 'owner', 'target_id' => $owner->id]);
        \App\Services\AxisEvents::forAccount('account.created', $owner);
        // the next page (layouts/partials/sign-up-event) sends sign_up to GA4, once
        $request->session()->flash('signed_up', 'email');
        if ($owner->isTraveler()) {
            return redirect()->intended(route('dashboard.trips.index'))->with('flash', 'Welcome. Start a trip, or save places from any town guide with Save to trip.');
        }
        if (\App\Support\Phase::businessesOpen()) {
            return redirect()->route('dashboard.businesses.create')
                ->with('flash', 'Welcome. Add your business: it goes live once the details are complete.');
        }
        return redirect()->route('dashboard.resorts.create')
            ->with('flash', 'Welcome to Tourist Guide Ph. Add your first resort to get listed.');
    }
}
