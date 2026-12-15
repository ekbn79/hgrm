# Interoperability API (v1)

For programme MISs (SCTP, UBR, CSE-PWP / Mthandizi and others) to send grievances to HGRM and receive updates. An administrator creates a client under **Administration → API clients**, chooses scopes and, optionally, a programme and a webhook URL. The key is shown once.

## Authentication

```
Authorization: Bearer hgrm_<prefix>.<secret>
Accept: application/json
```

Scopes: `cases:read`, `cases:write`, `webhooks:cases`. A client tied to a programme only sees and creates that programme's cases. Every request is logged. Rate limit: 600 requests per minute per key.

## Endpoints (base `https://<domain>/api/interop/v1`)

| Method | Path | Scope | Purpose |
| --- | --- | --- | --- |
| GET | `/reference` | cases:read | Code lists: districts, programmes, case types, statuses |
| GET | `/cases?updated_since=&status=&per_page=` | cases:read | Changed cases, oldest change first (max 500 per page) |
| GET | `/cases/{reference}` | cases:read | One case |
| POST | `/cases` | cases:write | Register a case (idempotent on `external_ref`) |
| POST | `/cases/{reference}/updates` | cases:write | Add an action note (`description`, optional `action_date`) |
| POST | `/cases/{reference}/resolve` | cases:write | Resolve (`resolution_summary`, optional `resolved_at`) |

### Register a case

```json
POST /cases
{
  "external_ref": "SCTP-GRV-88812",
  "description": "Household missed the March payment.",
  "case_type": "GRV_SERVICE_DELIVERY",
  "district": "ZA",
  "village": "Chingale",
  "beneficiary_ref": "ML-001234",
  "complainant": { "first_name": "Chikondi", "last_name": "Banda", "phone": "+265991234567", "gender": "female" }
}
```

Returns `201` with the case, or `200` with the existing case if the same `external_ref` was already sent by this system. Codes come from `/reference`.

### Case payload

```json
{
  "reference": "HGRM-2026-000123", "uuid": "…", "status": "referred", "kind": "grievance",
  "case_type": "GRV_SERVICE_DELIVERY", "programme": "SCTP", "district": "ZA", "traditional_authority": "Mlumbe",
  "village": "Chingale", "beneficiary_ref": "ML-001234", "external_system": "SCTP", "external_ref": "SCTP-GRV-88812",
  "priority": "high", "assigned_level": "district", "channel": "api", "description": "…",
  "resolution_summary": null, "registered_at": "…", "due_at": "…", "resolved_at": null, "closed_at": null, "updated_at": "…"
}
```

Complainant names and phone numbers are never returned. For sensitive case types `description` is `null`.

## Webhooks

Clients with `webhooks:cases` and a webhook URL receive `POST` requests for `case.created`, `case.referred`, `case.escalated`, `case.resolved`, `case.feedback_given` and `case.closed`:

```
X-HGRM-Event: case.resolved
X-HGRM-Delivery: <uuid>            # use to ignore repeats
X-HGRM-Signature: sha256=<hex HMAC-SHA256 of the raw body with your webhook secret>

{"id": "<uuid>", "event": "case.resolved", "data": { …case payload… }}
```

Answer with any 2xx status. Failed deliveries are retried with exponential back-off (2, 4, 8 … minutes, capped at 12 hours), up to 10 attempts; delivery status is visible on the API clients page.

## Errors

Standard HTTP codes with a JSON body: `401` bad key, `403` missing scope or other programme, `404` unknown case, `422` validation errors (`{"message": "...", "errors": {"field": ["..."]}}`), `429` rate limit.
