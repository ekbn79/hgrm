export type User = {
  id: number;
  name: string;
  email: string;
  role: { slug: string; name: string } | null;
  district: { id: number; name: string } | null;
  programme: { id: number; code: string; name: string } | null;
  permissions: string[];
  password_expired: boolean;
};

export type CaseAction = { id: number; type: string; description: string; action_date: string; user: string; created_at: string };

export type GrmCase = {
  id: number;
  uuid: string;
  reference: string;
  status: string;
  status_label: string;
  priority: string;
  channel: string;
  assigned_level: string;
  subject: string | null;
  description: string;
  kind: string | null;
  case_type?: { id: number; name: string; kind: string; is_sensitive: boolean } | null;
  programme?: { id: number; code: string; name: string } | null;
  district?: { id: number; code: string; name: string } | null;
  village: string | null;
  beneficiary_ref: string | null;
  complainant?: { name: string; phone: string | null; gender: string | null } | null;
  presented_by?: { id: number; name: string } | null;
  is_possible_duplicate: boolean;
  is_overdue: boolean;
  due_at: string | null;
  resolution_summary: string | null;
  actions?: CaseAction[];
  created_at: string;
  updated_at: string;
  /** Local-only: case captured offline and not yet accepted by the server */
  pending?: boolean;
};

export type Lookups = {
  districts: { id: number; code: string; name: string; traditional_authorities: { id: number; name: string }[] }[];
  programmes: { id: number; code: string; name: string; uses_catchment: boolean }[];
  case_types: { id: number; code: string; name: string; kind: string; parent_id: number | null; is_sensitive: boolean }[];
  action_types: { value: string; label: string }[];
};

export type OutboxItem = {
  client_uuid: string;
  op: 'create_case' | 'add_action';
  data: Record<string, unknown>;
  status: 'pending' | 'rejected' | 'error';
  error: string | null;
  created_at: string;
};

export type Dashboard = {
  kpis: Record<string, number>;
  by_status: { label: string; value: number }[];
  by_channel: { label: string; value: number }[];
  monthly: { month: string; received: number; resolved: number }[];
};
