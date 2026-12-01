<?php

namespace App\Http\Controllers;

use App\Models\RgTrip;
use Illuminate\Support\Facades\Auth;

/** Read-only view of a trip: public when its owner switched the share link on; the owner can always preview it. */
class TripShareController extends Controller
{
    public function show(string $token)
    {
        $trip = RgTrip::where('share_token', $token)->with('items', 'owner')->firstOrFail();
        abort_unless($trip->is_public || $trip->owner_id === Auth::id(), 404);
        return response()->view('trips.share', ['trip' => $trip, 'byDay' => $trip->itemsByDay()])
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
