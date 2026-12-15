<?php

namespace Database\Seeders;

use App\Models\CaseType;
use App\Models\District;
use App\Models\Programme;
use App\Models\Region;
use App\Models\Setting;
use App\Models\TraditionalAuthority;
use Illuminate\Database\Seeder;

/** Production-safe reference data. Idempotent: run on every deploy. */
class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $districts = [
            'Northern' => ['CT' => 'Chitipa', 'KA' => 'Karonga', 'LK' => 'Likoma', 'MZ' => 'Mzimba', 'NB' => 'Nkhata Bay', 'RU' => 'Rumphi'],
            'Central' => ['DE' => 'Dedza', 'DO' => 'Dowa', 'KU' => 'Kasungu', 'LL' => 'Lilongwe', 'MC' => 'Mchinji', 'NK' => 'Nkhotakota', 'NU' => 'Ntcheu', 'NS' => 'Ntchisi', 'SA' => 'Salima'],
            'Southern' => ['BLK' => 'Balaka', 'BT' => 'Blantyre', 'CK' => 'Chikwawa', 'CZ' => 'Chiradzulu', 'MHG' => 'Machinga', 'MH' => 'Mangochi', 'MJ' => 'Mulanje', 'MN' => 'Mwanza', 'NE' => 'Neno', 'NSJ' => 'Nsanje', 'PE' => 'Phalombe', 'TO' => 'Thyolo', 'ZA' => 'Zomba'],
        ];
        // Approximate district headquarters (boma), used to place districts on the map.
        $coords = [
            'CT' => [-9.70, 33.27], 'KA' => [-9.93, 33.93], 'LK' => [-12.06, 34.73], 'MZ' => [-11.90, 33.60], 'NB' => [-11.61, 34.29], 'RU' => [-11.02, 33.86],
            'DE' => [-14.38, 34.33], 'DO' => [-13.65, 33.94], 'KU' => [-13.03, 33.48], 'LL' => [-13.97, 33.79], 'MC' => [-13.80, 32.88], 'NK' => [-12.93, 34.30],
            'NU' => [-14.82, 34.64], 'NS' => [-13.38, 33.91], 'SA' => [-13.78, 34.46], 'BLK' => [-14.99, 34.96], 'BT' => [-15.79, 35.01], 'CK' => [-16.03, 34.80],
            'CZ' => [-15.70, 35.18], 'MHG' => [-14.97, 35.52], 'MH' => [-14.48, 35.26], 'MJ' => [-16.03, 35.50], 'MN' => [-15.60, 34.52], 'NE' => [-15.40, 34.65],
            'NSJ' => [-16.92, 35.26], 'PE' => [-15.80, 35.65], 'TO' => [-16.07, 35.14], 'ZA' => [-15.39, 35.32],
        ];
        foreach ($districts as $regionName => $list) {
            $region = Region::query()->firstOrCreate(['name' => $regionName]);
            foreach ($list as $code => $name) {
                District::query()->updateOrCreate(['code' => $code], ['name' => $name, 'region_id' => $region->id, 'latitude' => $coords[$code][0] ?? null, 'longitude' => $coords[$code][1] ?? null]);
            }
        }

        // A starter set of TAs for SP-GEAR districts; the full list is imported by admins (CSV import).
        $tas = [
            'Zomba' => ['Chikowi', 'Kuntumanji', 'Mwambo', 'Mlumbe', 'Malemia'],
            'Balaka' => ['Kalembo', 'Nsamala', 'Amidu', 'Matola'],
            'Mulanje' => ['Mabuka', 'Chikumbu', 'Nkanda', 'Juma'],
            'Chikwawa' => ['Kasisi', 'Makhwira', 'Maseya', 'Ngabu'],
            'Nsanje' => ['Mlolo', 'Tengani', 'Malemia', 'Ndamera'],
            'Ntcheu' => ['Njolomole', 'Kwataine', 'Masasa', 'Phambala'],
            'Mzimba' => ['Mtwalo', 'Jaravikuba Munthali', 'Chindi', 'Mzikubola'],
            'Neno' => ['Chekucheku', 'Dambe', 'Symon', 'Mlauli'],
            'Mwanza' => ['Kanduku', 'Nthache'],
        ];
        foreach ($tas as $district => $names) {
            $d = District::query()->where('name', $district)->first();
            foreach ($names as $n) {
                TraditionalAuthority::query()->firstOrCreate(['district_id' => $d->id, 'name' => $n]);
            }
        }

        foreach ([
            ['SCTP', 'Social Cash Transfer Programme', false],
            ['CSEPWP', 'Climate Smart Enhanced Public Works Programme (Mthandizi)', true],
            ['UBR', 'Unified Beneficiary Registry', false],
            ['LEAN', 'Lean Season Response', false],
            ['CYCLONE', 'Cyclone / Emergency Cash Response', false],
            ['OTHER', 'Other social protection programme', false],
        ] as [$code, $name, $catchment]) {
            Programme::query()->updateOrCreate(['code' => $code], ['name' => $name, 'uses_catchment' => $catchment]);
        }

        // [code, name, kind, priority, sla_days, sensitive, parent]
        $types = [
            ['CLAIM_GENERAL', 'Claim (general)', 'claim', 'normal', 14, false],
            ['CLAIM_PAYMENT_NOT_RECEIVED', 'Payment not received', 'claim', 'high', 7, false],
            ['CLAIM_WRONG_AMOUNT', 'Wrong / reduced payment amount', 'claim', 'normal', 14, false],
            ['CLAIM_MISSED_VERIFICATION', 'Missed verification / registration', 'claim', 'normal', 21, false],
            ['CLAIM_CAREGIVER_CHANGE', 'Change of caregiver / recipient', 'claim', 'normal', 21, false],
            ['CLAIM_REENROLMENT', 'Re-enrolment after exit', 'claim', 'normal', 30, false],
            ['GRV_GENERAL', 'Grievance (general)', 'grievance', 'normal', 14, false],
            ['GRV_ACCOUNT_OPENING', 'Failure to open an account', 'grievance', 'high', 14, false],
            ['GRV_EXCLUSION', 'Unfair targeting / exclusion', 'grievance', 'normal', 21, false],
            ['GRV_STAFF_CONDUCT', 'Unfair treatment by programme staff', 'grievance', 'high', 14, false],
            ['GRV_CORRUPTION', 'Corruption, bribery or fraud', 'grievance', 'high', 14, false],
            ['GRV_SERVICE_DELIVERY', 'Poor service delivery', 'grievance', 'normal', 14, false],
            ['GRV_LACK_OF_INFO', 'Lack of information', 'grievance', 'low', 14, false],
            ['GRV_LAND_PROPERTY', 'Land use restriction / loss of property / access paths', 'grievance', 'normal', 30, false],
            ['GRV_PWP_WAGES', 'Public works wages or working conditions', 'grievance', 'normal', 14, false],
            ['GRV_GBV', 'Gender-based violence', 'grievance', 'critical', 2, true],
            ['GRV_SEA', 'Sexual exploitation and abuse / harassment', 'grievance', 'critical', 2, true],
            ['GRV_CHILD_LABOUR', 'Child labour', 'grievance', 'critical', 3, true],
            ['GRV_HUMAN_RIGHTS', 'Human rights violation', 'grievance', 'critical', 3, true],
            ['SUG_GENERAL', 'Suggestion (general)', 'suggestion', 'low', 30, false],
            ['SUG_PROGRAMME_DESIGN', 'Suggestion on programme design', 'suggestion', 'low', 30, false],
            ['SUG_PAYMENT_PROCESS', 'Suggestion on payment process', 'suggestion', 'low', 30, false],
            ['QRY_GENERAL', 'Query (general)', 'query', 'low', 7, false],
            ['QRY_ELIGIBILITY', 'Eligibility / selection criteria', 'query', 'low', 7, false],
            ['QRY_PAYMENT_SCHEDULE', 'Payment schedule / pay point', 'query', 'low', 7, false],
            ['CMP_GENERAL', 'Compliment', 'compliment', 'low', 30, false],
        ];
        foreach ($types as [$code, $name, $kind, $priority, $sla, $sensitive]) {
            CaseType::query()->updateOrCreate(['code' => $code], [
                'name' => $name, 'kind' => $kind, 'default_priority' => $priority, 'sla_days' => $sla, 'is_sensitive' => $sensitive,
            ]);
        }

        $settings = [
            'cases.default_sla_days' => [14, 'Default days to resolve a case with no type'],
            'cases.duplicate_window_days' => [60, 'Days to look back when flagging repeat cases from the same person'],
            'cases.auto_escalate' => [true, 'Escalate overdue cases one level automatically'],
            'cases.reminder_days_before_due' => [2, 'Days before the due date to remind the assigned officer'],
            'notifications.acknowledge_complainant' => [true, 'Send an SMS / WhatsApp acknowledgement with the case number'],
            'notifications.daily_summary' => [true, 'Email a daily summary to each district and programme'],
            'auth.max_attempts' => [4, 'Failed sign-ins before the account is locked'],
            'auth.lockout_minutes' => [15, 'Minutes an account stays locked'],
            'auth.idle_account_days' => [90, 'Disable accounts not used for this many days'],
            'auth.two_factor_required' => [false, 'Require every staff user to use two-factor sign-in (authenticator app)'],
            'auth.api_idle_minutes' => [720, 'Mobile token idle timeout (minutes)'],
            'password.min_length' => [10, 'Minimum password length'],
            'password.require_mixed_case' => [true, 'Require upper and lower case'],
            'password.require_numbers' => [true, 'Require a digit'],
            'password.require_symbols' => [true, 'Require a symbol'],
            'password.expiry_days' => [90, 'Days before a password must be changed (0 = never)'],
            'password.history' => [5, 'Number of previous passwords that cannot be reused'],
            'password.forbidden' => [['password', 'malawi', 'hgrm', 'welcome', '12345678'], 'Words a password may not contain'],
        ];
        foreach ($settings as $key => [$value, $description]) {
            if (! Setting::query()->whereKey($key)->exists()) {
                Setting::put($key, $value, $description);
            }
        }
    }
}
