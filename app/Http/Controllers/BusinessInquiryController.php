<?php

namespace App\Http\Controllers;

use App\Models\RgBusinessInquiry;
use App\Services\InquiryForwarder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * "List your business" (launch phase 1): business owners leave their details instead of signing up.
 * Each inquiry is stored here and forwarded to the btc-check admin, which follows up.
 */
class BusinessInquiryController extends Controller
{
    public function create(Request $request)
    {
        $provinces = [];
        $geo = base_path('database/data/trip_geo.json');
        if (is_file($geo)) {
            $provinces = array_keys((array) (json_decode((string) file_get_contents($geo), true)['provinces'] ?? []));
            sort($provinces);
        }
        // where the visitor came from (a guide's "List your property" button), kept with the inquiry
        $from = (string) $request->query('from', '');
        $from = str_starts_with($from, '/') && !str_starts_with($from, '//') ? Str::limit($from, 200, '') : '';

        return view('business.inquiry', [
            'types' => RgBusinessInquiry::TYPES,
            'provinces' => $provinces,
            'from' => $from,
            'stamp' => Crypt::encryptString((string) time()),
        ]);
    }

    public function store(Request $request)
    {
        // spam traps: a field people never see, and a form sent back faster than anyone can fill it
        $tooFast = true;
        try {
            $tooFast = (time() - (int) Crypt::decryptString((string) $request->input('stamp'))) < 4;
        } catch (\Throwable $e) {
        }
        if (filled($request->input('company_site')) || $tooFast) {
            return redirect()->route('business.inquiry')->with('inquiry_sent', (string) $request->input('business_name'));
        }

        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:160'],
            'business_type' => ['required', 'in:' . implode(',', array_keys(RgBusinessInquiry::TYPES))],
            'town' => ['required', 'string', 'max:120'],
            'province' => ['required', 'string', 'max:80'],
            'contact_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+()\-\s.]{7,40}$/'],
            'website' => ['nullable', 'string', 'max:255'],
            'message' => ['nullable', 'string', 'max:2000'],
            'consent' => ['accepted'],
            'from' => ['nullable', 'string', 'max:200'],
        ], [
            'consent.accepted' => 'Please agree to be contacted about your listing.',
            'phone.regex' => 'Please enter a phone number with digits only (spaces, + and dashes are fine).',
        ]);

        $from = (string) ($data['from'] ?? '');
        $inquiry = RgBusinessInquiry::create([
            'uuid' => (string) Str::uuid(),
            'business_name' => trim($data['business_name']),
            'business_type' => $data['business_type'],
            'town' => trim($data['town']),
            'province' => trim($data['province']),
            'contact_name' => trim($data['contact_name']),
            'email' => Str::lower(trim($data['email'])),
            'phone' => isset($data['phone']) ? trim($data['phone']) : null,
            'website' => isset($data['website']) ? trim($data['website']) : null,
            'message' => isset($data['message']) ? trim($data['message']) : null,
            'source_url' => str_starts_with($from, '/') && !str_starts_with($from, '//') ? url($from) : null,
            'consent' => true,
            'origin' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: null,
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('app.key')),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
            'status' => 'new',
        ]);
        InquiryForwarder::forward($inquiry);

        return redirect()->route('business.inquiry')->with('inquiry_sent', $inquiry->business_name)
            ->with('inquiry_stored', true); // a real inquiry, not a spam trap: the thank-you page tells GA4
    }
}
