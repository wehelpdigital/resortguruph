<?php

namespace App\Console\Commands;

use App\Models\RgAdmin;
use App\Models\RgOwner;
use App\Models\RgTrip;
use App\Models\RgTripItem;
use App\Services\TripPlanner;
use App\Services\TripRecommender;
use App\Support\DemoLogins;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates (or refreshes) the sample logins listed on the sign-in page: two site admins, three
 * travelers with sample trips, and four business owners (three are the seeded sample owners).
 * Needs DEMO_LOGINS=true. --remove deletes what it added and scrambles the seeded owners' passwords.
 */
class DemoAccounts extends Command
{
    protected $signature = 'rg:demo-accounts {--remove : Delete the added sample accounts and their trips}';

    protected $description = 'Create the sample admin, traveler and business logins used for testing';

    public function handle(TripPlanner $planner): int
    {
        if (!DemoLogins::enabled()) {
            $this->error('Sample logins are off. Set DEMO_LOGINS=true in .env first (never on production).');
            return self::FAILURE;
        }
        return $this->option('remove') ? $this->remove() : $this->create($planner);
    }

    private function create(TripPlanner $planner): int
    {
        foreach (DemoLogins::ACCOUNTS['admin'] as $a) {
            RgAdmin::updateOrCreate(['email' => $a['email']], ['name' => $a['name'], 'password' => DemoLogins::PASSWORD, 'role' => $a['role'], 'is_active' => true]);
            $this->line("admin     {$a['email']} ({$a['role']})");
        }

        foreach (['traveler', 'business'] as $type) {
            foreach (DemoLogins::ACCOUNTS[$type] as $a) {
                $owner = RgOwner::where('email', $a['email'])->first();
                if (!$owner && !empty($a['seeded'])) {
                    $this->warn("skip      {$a['email']}: the seeded sample owner is missing (run the sample seeders)");
                    continue;
                }
                $owner ??= new RgOwner(['email' => $a['email'], 'name' => $a['name']]);
                $owner->fill(['password' => DemoLogins::PASSWORD, 'status' => 'active', 'account_type' => $type]);
                $owner->email_verified_at ??= now();
                $owner->save();
                $this->line(str_pad($type, 10) . "{$a['email']}");
            }
        }

        $this->trips($planner);
        $this->info('Password for every sample login: ' . DemoLogins::PASSWORD);
        return self::SUCCESS;
    }

    /** Sample trips built from real guide content, so the planner shows actual places and photos. */
    private function trips(TripPlanner $planner): void
    {
        $plans = [
            'ana.bautista@dummy.test' => [
                ['title' => 'Bohol long weekend', 'days' => 3, 'travelers' => 'Two adults', 'pace' => 'balanced', 'interests' => ['nature', 'heritage', 'food'], 'start' => 21, 'arrange' => true, 'public' => true,
                    'province' => 'Bohol', 'find' => ['Baclayon', 'Alona', 'Hinagdanan', 'Loboc', 'Chocolate Hills', 'Sagbayan', 'Danao'],
                    'note' => 'Rent a scooter in Tagbilaran on day one.'],
                ['title' => 'Ilocos Norte road trip', 'days' => 4, 'travelers' => 'Four friends', 'pace' => 'packed', 'interests' => ['heritage', 'beaches', 'food'], 'start' => 60, 'arrange' => true, 'public' => false,
                    'province' => 'Ilocos Norte', 'find' => ['Sinking Bell', 'Batac Riverside', 'Paoay Church', 'Paoay Sand Dunes', 'Kapurpurawan', 'Bangui Wind', 'Patapat', 'Saud']],
            ],
            'miguel.torres@dummy.test' => [
                ['title' => 'Cebu south loop', 'days' => 3, 'travelers' => 'Family of three', 'pace' => 'relaxed', 'interests' => ['nature', 'diving'], 'start' => null, 'arrange' => false, 'public' => false,
                    'province' => 'Cebu', 'find' => ['Kawasan', 'Moalboal', 'Oslob', 'Simala', 'Osmeña Peak']],
            ],
        ];

        foreach ($plans as $email => $trips) {
            $owner = RgOwner::where('email', $email)->first();
            if (!$owner || $owner->trips()->exists()) continue;
            foreach ($trips as $t) {
                $trip = RgTrip::create([
                    'owner_id' => $owner->id, 'title' => $t['title'], 'destination' => $t['province'], 'days' => $t['days'], 'travelers' => $t['travelers'],
                    'pace' => $t['pace'], 'interests' => $t['interests'], 'is_public' => $t['public'],
                    'start_date' => $t['start'] ? now()->addDays($t['start'])->toDateString() : null,
                ]);
                $added = 0;
                foreach ($t['find'] as $q) {
                    $hits = collect($planner->search($q, 12))->filter(fn ($r) => ($r['province'] ?? null) === $t['province']);
                    $hit = $hits->first(fn ($r) => $r['kind'] === 'place' && !empty($r['image']))
                        ?? $hits->first(fn ($r) => in_array($r['kind'], ['place', 'guide'], true));
                    if (!$hit || RgTripItem::where('trip_id', $trip->id)->where('source_type', $hit['source_type'])->where('source_id', $hit['source_id'])->exists()) continue;
                    RgTripItem::create([
                        'trip_id' => $trip->id, 'day' => 0, 'position' => TripPlanner::nextPosition($trip->id, 0),
                        'kind' => $hit['kind'], 'title' => Str::limit($hit['title'], 195, ''), 'place' => $hit['place'] ?? null, 'province' => $hit['province'] ?? null,
                        'url' => $hit['url'] ?? null, 'image' => $hit['image'] ?? null, 'source_type' => $hit['source_type'] ?? null, 'source_id' => $hit['source_id'] ?? null,
                    ]);
                    $added++;
                }
                if (!empty($t['note'])) {
                    RgTripItem::create(['trip_id' => $trip->id, 'day' => 1, 'position' => 0, 'kind' => 'note', 'title' => $t['note']]);
                }
                if ($t['arrange'] && !app(TripRecommender::class)->arrangeTrip($trip->fresh())) $planner->arrange($trip->fresh());
                $this->line("trip      {$email}: {$t['title']} ({$added} places)");
            }
        }
    }

    private function remove(): int
    {
        $admins = array_column(DemoLogins::ACCOUNTS['admin'], 'email');
        $n = RgAdmin::whereIn('email', $admins)->delete();
        $this->line("admins removed: {$n}");

        $added = DemoLogins::addedOwnerEmails();
        $ids = RgOwner::whereIn('email', $added)->pluck('id');
        DB::transaction(function () use ($ids) {
            $tripIds = RgTrip::whereIn('owner_id', $ids)->pluck('id');
            RgTripItem::whereIn('trip_id', $tripIds)->delete();
            RgTrip::whereIn('id', $tripIds)->delete();
            RgOwner::whereIn('id', $ids)->delete();
        });
        $this->line('accounts removed: ' . $ids->count());

        foreach (DemoLogins::ACCOUNTS['business'] as $a) {
            if (!empty($a['seeded'])) RgOwner::where('email', $a['email'])->update(['password' => bcrypt(Str::random(40))]);
        }
        $this->line('seeded sample owners: passwords scrambled');
        return self::SUCCESS;
    }
}
