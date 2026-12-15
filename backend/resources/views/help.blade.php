<x-layouts.app title="Help" subtitle="Quick reference for common tasks">
    <div class="grid gap-4 md:grid-cols-2">
        @foreach([
            'Present a case (operators)' => 'Click “Present a case”. Only the description is required: record whatever the caller shares, including the ML or form number for field tracking. For public works cases, the catchment field appears when you pick CSE-PWP. The system warns you if the same caller already has a case.',
            'Classify and refer (supervisors)' => 'Open a registered case, choose its type, programme and priority, then “Send for investigation” to a district GRM officer, the programme (when the issue is directly related to it) or national level. The district receives an email and an in-app alert.',
            'Investigate (district / programme officers)' => 'Open cases sent to you from Alerts or the Cases list. Record every action on the date it happened (visits, calls, verification). When done, “Record outcome”. The operator who presented the case is notified to call back the complainant.',
            'Give feedback (operators)' => 'Cases with status “Resolved” are waiting for you to tell the caller. Record what you told them; tick SMS to also send it by text. The case leaves the open-case count and caller details are hidden.',
            'Escalation and reminders' => 'Each case type has a service standard (days). Officers are reminded before the due date and overdue cases are escalated one level automatically each morning.',
            'Citizen channels' => 'Complainants can also report by USSD, SMS (free for deaf callers) or the WhatsApp chatbot, in English or Chichewa. They receive a case number and can check status by sending “STATUS <case number>”.',
            'Reports' => 'Reports show aggregate figures by district, programme and month. Export to CSV (opens in Excel) or print to PDF.',
            'Security' => 'Sessions end after '.config('session.lifetime').' minutes of inactivity. Accounts lock after repeated failed sign-ins. Never share your password; all actions are recorded in the audit trail.',
        ] as $h => $t)
            <div class="card p-6"><h3 class="mb-2 font-bold">{{ $h }}</h3><p class="text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $t }}</p></div>
        @endforeach
    </div>
</x-layouts.app>
