/**
 * Demo mode: a self-contained, in-memory copy of the HGRM API so the app can be explored without a server
 * (training, presentations, app-store review). Nothing leaves the phone. Data resets when the app restarts.
 */
import type { CaseAction, Dashboard, GrmCase, Lookups, User } from './types';

let enabled = false;
export const isDemo = () => enabled;
export const setDemo = (on: boolean) => {
  enabled = on;
};

const DISTRICTS = [
  { id: 1, code: 'ZA', name: 'Zomba' }, { id: 2, code: 'MHG', name: 'Machinga' }, { id: 3, code: 'BT', name: 'Blantyre' },
  { id: 4, code: 'LL', name: 'Lilongwe' }, { id: 5, code: 'MZ', name: 'Mzimba' }, { id: 6, code: 'NSJ', name: 'Nsanje' },
];
const PROGRAMMES = [
  { id: 1, code: 'SCTP', name: 'Social Cash Transfer Programme', uses_catchment: false },
  { id: 2, code: 'CSEPWP', name: 'Climate Smart Enhanced Public Works', uses_catchment: true },
  { id: 3, code: 'UBR', name: 'Unified Beneficiary Registry', uses_catchment: false },
];
const TYPES = [
  { id: 1, code: 'GRV_PAYMENT', name: 'Payment not received', kind: 'grievance' },
  { id: 2, code: 'GRV_EXCLUSION', name: 'Exclusion from programme', kind: 'grievance' },
  { id: 3, code: 'GRV_PWP_WAGES', name: 'Public works wages', kind: 'grievance' },
  { id: 4, code: 'GRV_STAFF_CONDUCT', name: 'Staff conduct', kind: 'grievance' },
  { id: 5, code: 'QRY_PAYMENT_SCHEDULE', name: 'Payment schedule', kind: 'query' },
  { id: 6, code: 'SUG_PAYMENT_PROCESS', name: 'Payment process', kind: 'suggestion' },
];
const STORIES = [
  'Household missed the last two cash transfer payments.',
  'Name removed from the beneficiary list after retargeting, no explanation given.',
  'Worked 12 days on the road project but paid for 6.',
  'Pay point agent asked for money before releasing the transfer.',
  'When is the next payment in our village?',
  'Payments should be made closer to the village, the pay point is 18 km away.',
  'Elderly beneficiary cannot travel; asks for an alternate receiver.',
  'Mobile money transfer went to the wrong number.',
];
const STATUSES: [string, string][] = [
  ['registered', 'Registered'], ['classified', 'Classified'], ['referred', 'Referred'], ['under_investigation', 'Under investigation'],
  ['resolved', 'Resolved'], ['feedback_given', 'Feedback given'], ['closed', 'Closed'],
];
const label = (s: string) => STATUSES.find(([v]) => v === s)?.[1] ?? s;

export const DEMO_USER: User = {
  id: 999, name: 'Thoko Banda', email: 'demo@hgrm.local',
  role: { slug: 'district_officer', name: 'District GRM Officer' },
  district: { id: 1, name: 'Zomba' }, programme: null, password_expired: false,
  permissions: ['cases.create', 'cases.view_district', 'cases.investigate', 'cases.resolve', 'cases.escalate', 'dashboard.view', 'reports.view'],
};

const day = 86400000;
const iso = (t: number) => new Date(t).toISOString();
let seq = 230;
let cases: GrmCase[] = [];
let notes: { id: string; read: boolean; message: string; event: string; case_reference: string; created_at: string }[] = [];

function makeCase(i: number, now: number): GrmCase {
  const st = STATUSES[[0, 1, 2, 2, 3, 3, 3, 4, 5, 6][i % 10]][0];
  const t = TYPES[i % TYPES.length];
  const created = now - ((i * 37) % 120) * day - (i % 7) * 3600000;
  const due = created + 14 * day;
  const open = ['registered', 'classified', 'referred', 'under_investigation', 'resolved'].includes(st);
  const actions: CaseAction[] = [{ id: i * 10, type: 'system', description: 'Case registered via ' + ['USSD', 'SMS', 'WhatsApp', 'call centre', 'mobile'][i % 5], action_date: iso(created).slice(0, 10), user: 'System', created_at: iso(created) }];
  if (['referred', 'under_investigation', 'resolved', 'feedback_given', 'closed'].includes(st)) actions.unshift({ id: i * 10 + 1, type: 'referral', description: 'Referred to District for investigation.', action_date: iso(created + day).slice(0, 10), user: 'Call Centre Supervisor', created_at: iso(created + day) });
  if (['under_investigation', 'resolved', 'feedback_given', 'closed'].includes(st)) actions.unshift({ id: i * 10 + 2, type: 'visit', description: 'Visited the household with the community social support committee.', action_date: iso(created + 3 * day).slice(0, 10), user: DEMO_USER.name, created_at: iso(created + 3 * day) });
  return {
    id: i + 1, uuid: `demo-${i}`, reference: `HGRM-2026-${String(100 + i).padStart(6, '0')}`,
    status: st, status_label: label(st), priority: i % 9 === 0 ? 'high' : 'normal', channel: ['ussd', 'sms', 'whatsapp', 'call_centre', 'mobile'][i % 5],
    assigned_level: st === 'registered' || st === 'classified' ? 'call_centre' : 'district', subject: t.name, description: STORIES[i % STORIES.length],
    kind: t.kind, case_type: { id: t.id, name: t.name, kind: t.kind, is_sensitive: false }, programme: t.code === 'GRV_PWP_WAGES' ? PROGRAMMES[1] : PROGRAMMES[i % 3 === 1 ? 0 : i % 3], district: DISTRICTS[0],
    village: `Village ${(i % 30) + 1}`, beneficiary_ref: i % 2 ? `ML${100000 + i * 17}` : null,
    complainant: { name: ['Chikondi', 'Mphatso', 'Tadala', 'Kondwani', 'Madalitso'][i % 5] + ' P.', phone: `0999${String(123000 + i).slice(-6)}`, gender: i % 3 ? 'female' : 'male' },
    presented_by: { id: 2, name: 'Call Centre Operator' }, is_possible_duplicate: i % 11 === 0,
    is_overdue: open && due < now, due_at: iso(due), resolution_summary: ['resolved', 'feedback_given', 'closed'].includes(st) ? 'Payment re-issued and arrears paid at the next cycle.' : null,
    actions, created_at: iso(created), updated_at: iso(created + 3 * day),
  };
}

function seed() {
  if (cases.length) return;
  const now = Date.now();
  cases = Array.from({ length: 28 }, (_, i) => makeCase(i, now));
  const alert = (n: number, event: string, ref: string, message: string, mins: number, read: boolean) =>
    notes.push({ id: `n${n}`, event, case_reference: ref, message, created_at: iso(now - mins * 60000), read });
  alert(1, 'referred', cases[2].reference, `Case ${cases[2].reference} was referred to you for investigation`, 12, false);
  alert(2, 'high_priority', cases[9].reference, `High-priority case ${cases[9].reference}: ${cases[9].case_type?.name}`, 55, false);
  alert(3, 'reminder', cases[3].reference, `Case ${cases[3].reference} is due in 2 days`, 180, false);
  alert(4, 'escalated', cases[13].reference, `Case ${cases[13].reference} was escalated to national level`, 60 * 26, true);
  alert(5, 'duplicate', cases[11].reference, `Case ${cases[11].reference} may repeat an earlier case from the same caller`, 60 * 30, true);
  alert(6, 'resolved', cases[7].reference, `Case ${cases[7].reference} was resolved`, 60 * 50, true);
  alert(7, 'new_case', cases[0].reference, `New case ${cases[0].reference} registered via USSD`, 60 * 74, true);
}

/** Adds a fresh alert shortly after demo sign-in, so the alert banner and badges can be seen working. */
export function demoIncomingAlert() {
  seed();
  const c = cases[1];
  c.status = 'referred';
  c.status_label = label('referred');
  c.assigned_level = 'district';
  c.updated_at = new Date().toISOString();
  notes.unshift({ id: `n${Date.now()}`, event: 'referred', case_reference: c.reference, message: `Case ${c.reference} was referred to you: ${c.case_type?.name}`, created_at: c.updated_at, read: false });
}

function dashboard(): Dashboard {
  const open = cases.filter((c) => ['registered', 'classified', 'referred', 'under_investigation', 'resolved'].includes(c.status));
  const done = cases.filter((c) => ['resolved', 'feedback_given', 'closed'].includes(c.status)).length;
  const months = Array.from({ length: 12 }, (_, i) => {
    const d = new Date();
    d.setMonth(d.getMonth() - (11 - i));
    return { month: d.toISOString().slice(0, 7), received: 18 + ((i * 7) % 13) + i, resolved: 12 + ((i * 5) % 11) + i };
  });
  return {
    kpis: {
      total: cases.length, open: open.length, overdue: open.filter((c) => c.is_overdue).length,
      under_investigation: cases.filter((c) => ['referred', 'under_investigation'].includes(c.status)).length,
      awaiting_feedback: cases.filter((c) => c.status === 'resolved').length, resolution_rate: Math.round((done / cases.length) * 1000) / 10, avg_resolution_days: 9.4,
    },
    by_status: STATUSES.map(([v, l]) => ({ label: l, value: cases.filter((c) => c.status === v).length })),
    by_channel: [],
    monthly: months,
  };
}

const lookups = (): Lookups => ({
  districts: DISTRICTS.map((d) => ({ ...d, traditional_authorities: [{ id: d.id * 10, name: 'TA ' + d.name }] })),
  programmes: PROGRAMMES,
  case_types: TYPES.map((t) => ({ ...t, parent_id: null, is_sensitive: false })),
  action_types: [{ value: 'note', label: 'Note' }, { value: 'visit', label: 'Field visit' }, { value: 'call', label: 'Phone call' }, { value: 'meeting', label: 'Meeting' }],
});

const TRANSITIONS: Record<string, string> = { investigate: 'under_investigation', resolve: 'resolved', feedback: 'feedback_given', close: 'closed', reopen: 'referred', escalate: '' };

export async function demoApi(path: string, init: { method?: string; body?: any }): Promise<any> {
  seed();
  await new Promise((r) => setTimeout(r, 250)); // feel like a network call
  const [p] = path.split('?');
  const body = init.body ?? {};
  const now = new Date().toISOString();

  if (p === '/auth/login' || p === '/auth/me') return { token: 'demo', user: DEMO_USER };
  if (p === '/auth/logout' || p === '/devices' || p === '/auth/password') return { status: 'ok' };
  if (p === '/lookups') return lookups();
  if (p === '/dashboard') return dashboard();
  if (p === '/notifications') return { data: notes, unread: notes.filter((n) => !n.read).length };
  if (p === '/notifications/read') {
    notes = notes.map((n) => (!body.ids || body.ids.includes(n.id) ? { ...n, read: true } : n));
    return { status: 'ok' };
  }
  if (p === '/sync/pull') return { cases, server_time: now, has_more: false };
  if (p === '/sync/push') {
    const results = (body.operations ?? []).map((op: any) => {
      if (op.op === 'create_case') {
        const c = makeCase(seq, Date.now());
        Object.assign(c, {
          reference: `HGRM-2026-${String(++seq).padStart(6, '0')}`, status: 'registered', status_label: 'Registered', assigned_level: 'call_centre',
          subject: op.data.subject ?? null, description: op.data.description ?? '', village: op.data.village ?? null, channel: 'mobile',
          is_overdue: false, created_at: now, updated_at: now, resolution_summary: null,
          actions: [{ id: seq * 10, type: 'system', description: 'Case registered via mobile app', action_date: now.slice(0, 10), user: DEMO_USER.name, created_at: now }],
        });
        cases.unshift(c);
        return { client_uuid: op.client_uuid, status: 'ok', reference: c.reference };
      }
      const c = cases.find((x) => x.reference === op.data.reference);
      c?.actions?.unshift({ id: Date.now(), type: op.data.type ?? 'note', description: op.data.description ?? '', action_date: now.slice(0, 10), user: DEMO_USER.name, created_at: now });
      return { client_uuid: op.client_uuid, status: 'ok', reference: c?.reference };
    });
    return { results };
  }
  const m = p.match(/^\/cases\/([^/]+)(?:\/([a-z]+))?$/);
  if (m) {
    const c = cases.find((x) => x.reference === m[1]);
    if (!c) throw Object.assign(new Error('Case not found'), { status: 404 });
    const action = m[2];
    if (action === 'actions') c.actions?.unshift({ id: Date.now(), type: body.type ?? 'note', description: body.description ?? '', action_date: now.slice(0, 10), user: DEMO_USER.name, created_at: now });
    else if (action && action in TRANSITIONS) {
      if (action === 'escalate') c.assigned_level = 'national';
      else {
        c.status = TRANSITIONS[action];
        c.status_label = label(c.status);
      }
      if (action === 'resolve') c.resolution_summary = body.summary ?? '';
      c.is_overdue = false;
      c.actions?.unshift({ id: Date.now(), type: action === 'resolve' ? 'resolution' : 'status_change', description: body.summary ?? body.reason ?? body.note ?? `Status: ${c.status_label}`, action_date: now.slice(0, 10), user: DEMO_USER.name, created_at: now });
    }
    c.updated_at = now;
    return { data: c };
  }
  if (p === '/cases') return { data: cases, meta: { total: cases.length } };
  return { status: 'ok' };
}
