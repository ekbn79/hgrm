<?php

namespace Database\Seeders;

use App\Enums\ActionType;
use App\Enums\AssignedLevel;
use App\Enums\CaseChannel;
use App\Models\CaseType;
use App\Models\District;
use App\Models\Programme;
use App\Models\Role;
use App\Models\User;
use App\Services\CaseWorkflow;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Training / demo data: one user per role and ~150 fictitious cases across SP-GEAR districts.
 * All demo users share the password in HGRM_DEMO_PASSWORD. Never runs in production.
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $password = env('HGRM_DEMO_PASSWORD');
        if (! $password) {
            $this->command?->error('Set HGRM_DEMO_PASSWORD to seed demo users.');

            return;
        }
        $zomba = District::query()->where('name', 'Zomba')->first();
        $sctp = Programme::query()->where('code', 'SCTP')->first();
        $users = [];
        foreach (['operator' => null, 'supervisor' => null, 'district_officer' => $zomba, 'programme_officer' => null, 'manager' => null, 'auditor' => null, 'policy_maker' => null] as $slug => $district) {
            $users[$slug] = User::query()->firstOrCreate(['email' => "{$slug}@hgrm.local"], [
                'name' => Role::query()->where('slug', $slug)->value('name'),
                'password' => $password,
                'role_id' => Role::query()->where('slug', $slug)->value('id'),
                'district_id' => $district?->id,
                'programme_id' => $slug === 'programme_officer' ? $sctp->id : null,
            ]);
            $users[$slug]->forceFill(['password_changed_at' => now()])->save();
        }

        $workflow = app(CaseWorkflow::class);
        $districts = District::query()->whereIn('name', ['Zomba', 'Balaka', 'Ntcheu', 'Mulanje', 'Mzimba', 'Neno', 'Mwanza', 'Chikwawa', 'Nsanje'])->get();
        $types = CaseType::query()->where('is_sensitive', false)->get();
        $programmes = Programme::query()->whereIn('code', ['SCTP', 'CSEPWP', 'UBR'])->get();
        $channels = [CaseChannel::CallCentre, CaseChannel::CallCentre, CaseChannel::CallCentre, CaseChannel::Sms, CaseChannel::Ussd, CaseChannel::WhatsApp, CaseChannel::Mobile, CaseChannel::WalkIn];
        $issues = [
            'Did not receive the last two payments although still on the beneficiary list.',
            'Household was left out during targeting even though it meets the criteria.',
            'Failed to open a bank account at the pay point; agent asked for documents we do not have.',
            'The amount received was lower than what was announced at the community meeting.',
            'Public works wages for October have not been paid to the group.',
            'Asking when the next payment will be made in our area.',
            'Suggest moving the pay point closer to the village because of long distances.',
            'Caregiver passed away and the household needs a new recipient registered.',
        ];
        $firstNames = ['Chikondi', 'Mphatso', 'Tadala', 'Kondwani', 'Thokozani', 'Madalitso', 'Chisomo', 'Limbani'];

        $base = CarbonImmutable::now();
        $at = fn (CarbonImmutable $d) => $d->greaterThan($base) ? $base : $d; // never in the future
        for ($i = 0; $i < 150; $i++) {
            $created = $base->subDays(random_int(0, 330))->setTime(random_int(7, 17), random_int(0, 59));
            Carbon::setTestNow($created);
            $district = $districts->random();
            $case = $workflow->register([
                'description' => $issues[array_rand($issues)],
                'case_type_id' => $types->random()->id,
                'programme_id' => $programmes->random()->id,
                'district_id' => $district->id,
                'traditional_authority_id' => $district->traditionalAuthorities()->inRandomOrder()->value('id'),
                'village' => 'Village '.random_int(1, 40),
                // Field-captured cases carry GPS near the district headquarters, for the map
                'latitude' => ($gps = $district->latitude && random_int(0, 2)) ? $district->latitude + random_int(-250, 250) / 1000 : null,
                'longitude' => $gps ? $district->longitude + random_int(-250, 250) / 1000 : null,
                'beneficiary_ref' => random_int(0, 1) ? 'ML'.random_int(100000, 999999) : null,
                'complainant' => random_int(0, 4) ? [
                    'first_name' => $firstNames[array_rand($firstNames)],
                    'phone' => '0999'.random_int(100000, 999999),
                    'gender' => random_int(0, 2) ? 'female' : 'male',
                ] : [],
            ], $users['operator'], $channels[array_rand($channels)]);

            $stage = random_int(0, 9);
            // Only the demo Zomba officer acts on Zomba cases; elsewhere actions are unattributed
            $officer = $district->id === $zomba->id ? $users['district_officer'] : null;
            if ($stage >= 2) {
                Carbon::setTestNow($at($created->addDays(1)));
                $workflow->refer($case, $users['supervisor'], AssignedLevel::District, null, 'Please verify with the community.');
            }
            if ($stage >= 3) {
                Carbon::setTestNow($at($created->addDays(3)));
                $workflow->startInvestigation($case, $officer);
                $workflow->addAction($case, $officer, ActionType::Visit, 'Visited the household and the village committee.', $at($created->addDays(4))->toDateString());
            }
            if ($stage >= 5) {
                Carbon::setTestNow($at($created->addDays(random_int(5, 25))));
                $workflow->resolve($case, $officer, 'Verified with the payment list; issue corrected for the next pay cycle.');
            }
            if ($stage >= 7) {
                $workflow->giveFeedback($case, $users['operator'], 'Your issue was resolved. You will be paid in the next cycle.', false);
            }
            if ($stage >= 9) {
                $workflow->close($case, $users['supervisor'], 'Resolved and feedback given');
            }
        }
        Carbon::setTestNow();
    }
}
