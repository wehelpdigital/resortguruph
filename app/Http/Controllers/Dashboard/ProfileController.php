<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\RgAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function edit()
    {
        return view('dashboard.profile', ['owner' => Auth::user()]);
    }

    public function update(Request $request)
    {
        $owner = Auth::user();
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:191|unique:rg_owners,email,' . $owner->id,
            'phone' => 'nullable|string|max:32',
            'password' => 'nullable|min:8|confirmed',
        ]);
        if (!empty($data['password'])) {
            $owner->password = Hash::make($data['password']);
        }
        unset($data['password']);
        $owner->fill($data)->save();
        RgAuditLog::record('owner_profile_updated');
        return back()->with('flash', 'Profile updated.');
    }

    /** A traveler account switches on the business tools (free business profiles; resorts and listings while those are open). */
    public function enableBusiness()
    {
        $businesses = \App\Support\Phase::businessesOpen();
        // neither free profiles nor self-serve listings are open: business owners use the inquiry form
        if (!$businesses && !\App\Support\Phase::listingsOpen()) return redirect()->route('business.inquiry');
        $owner = Auth::user();
        $wasTraveler = $owner->isTraveler();
        $owner->forceFill(['account_type' => 'business', 'business_enabled_at' => $owner->business_enabled_at ?? now()])->save();
        RgAuditLog::record('owner_business_enabled');
        if ($wasTraveler) \App\Services\AxisEvents::forAccount('account.business_enabled', $owner);
        if ($businesses) {
            return redirect()->route('dashboard.businesses.create')->with('flash', 'Business tools are on. Add your business: it goes live once the details are complete.');
        }
        return redirect()->route('dashboard.resorts.create')->with('flash', 'Business tools are on. Add your first resort to get listed.');
    }
}
