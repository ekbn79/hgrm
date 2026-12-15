<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Roles from SRS F.1 (system actors) mapped to granular permissions (NFFRQ013). Idempotent. */
class RolesAndPermissionsSeeder extends Seeder
{
    public const PERMISSIONS = [
        'cases' => [
            'cases.create' => 'Register (present) new cases',
            'cases.view_all' => 'See cases from all districts and programmes',
            'cases.view_district' => 'See cases in own district',
            'cases.view_programme' => 'See cases of own programme',
            'cases.view_sensitive' => 'See GBV / SEA / child-protection cases',
            'complainants.view_pii' => 'See complainant names and phone numbers',
            'cases.classify' => 'Classify cases (type, programme, priority)',
            'cases.assign' => 'Refer / assign cases for investigation',
            'cases.investigate' => 'Investigate cases and record actions',
            'cases.resolve' => 'Record the outcome of an investigation',
            'cases.feedback' => 'Give feedback to the complainant',
            'cases.close' => 'Close and re-open cases',
            'cases.escalate' => 'Escalate cases to the next level',
            'cases.export' => 'Export case lists and case cards',
        ],
        'reports' => [
            'dashboard.view' => 'View dashboards',
            'reports.view' => 'View and export reports',
            'reports.national' => 'See national aggregate figures in dashboards, reports and the map (no case details)',
        ],
        'admin' => [
            'users.manage' => 'Create, update and deactivate user accounts',
            'roles.manage' => 'Manage roles and permissions',
            'reference.manage' => 'Manage case types, programmes, districts and TAs',
            'settings.manage' => 'Change system settings (SLA, password policy)',
            'api_clients.manage' => 'Manage interoperability API keys',
            'audit.view' => 'View audit logs',
            'system.monitor' => 'View system health and integration status',
        ],
    ];

    public const ROLES = [
        'admin' => ['System Administrator', 'Manages users, roles, settings and integrations', '*'],
        'operator' => ['Call Centre Operator', 'Presents cases and gives feedback to callers', ['cases.create', 'cases.view_all', 'complainants.view_pii', 'cases.feedback', 'dashboard.view']],
        'supervisor' => ['Call Centre Supervisor (Grievance Officer)', 'Classifies, assigns and monitors cases', ['cases.create', 'cases.view_all', 'cases.view_sensitive', 'complainants.view_pii', 'cases.classify', 'cases.assign', 'cases.feedback', 'cases.close', 'cases.escalate', 'cases.export', 'dashboard.view', 'reports.view']],
        'district_officer' => ['District GRM Officer', 'Investigates and resolves cases in their district', ['cases.create', 'cases.view_district', 'complainants.view_pii', 'cases.investigate', 'cases.resolve', 'cases.escalate', 'dashboard.view', 'reports.view']],
        'programme_officer' => ['Programme Focal Person', 'Investigates cases directly related to their programme', ['cases.view_programme', 'complainants.view_pii', 'cases.investigate', 'cases.resolve', 'dashboard.view', 'reports.view']],
        'manager' => ['Manager', 'Oversees grievance redress and approves critical decisions', ['cases.view_all', 'cases.view_sensitive', 'complainants.view_pii', 'cases.assign', 'cases.close', 'cases.escalate', 'cases.export', 'dashboard.view', 'reports.view']],
        'auditor' => ['System Auditor', 'Reviews audit logs and compliance', ['cases.view_all', 'audit.view', 'reports.view', 'dashboard.view']],
        'it_support' => ['IT Support', 'Monitors system health and integrations', ['system.monitor', 'dashboard.view']],
        'policy_maker' => ['Policy Maker', 'Uses aggregate dashboards and reports', ['dashboard.view', 'reports.view', 'reports.national']],
    ];

    public function run(): void
    {
        foreach (self::PERMISSIONS as $module => $perms) {
            foreach ($perms as $slug => $description) {
                Permission::query()->updateOrCreate(['slug' => $slug], ['module' => $module, 'description' => $description]);
            }
        }
        foreach (self::ROLES as $slug => [$name, $description, $perms]) {
            $role = Role::query()->firstOrCreate(['slug' => $slug], ['name' => $name, 'description' => $description]);
            // Built-in roles get their defaults once; later changes made by administrators are kept on re-seeding.
            if ($perms === '*') {
                $role->permissions()->sync(Permission::query()->pluck('id'));
            } elseif ($role->wasRecentlyCreated) {
                $role->permissions()->sync(Permission::query()->whereIn('slug', $perms)->pluck('id'));
            }
        }
    }
}
