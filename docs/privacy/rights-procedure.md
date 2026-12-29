# Data Subject Rights (DSR) & Authority Cooperation SOP

**Act References:** PDPA ss.13–17, s.19 (Appeals), s.32, s.35, s.38

## 1. Receiving & Logging Requests (s.17)
- Requests may arrive in writing (email, letter, WhatsApp/electronic message, or in person — s.56 defines "written" to include electronic).
- Log every request immediately in the Admin DSR Register (`POST /admin/data-subject-requests`), which automatically calculates the **21 working days** statutory deadline (s.17(1)).
- **Verify Identity:** Confirm the requester's identity before disclosing or erasing data. For requests by a **parent/guardian** (minor under 16), **authorised representative**, or **heir (within 10 years of death)** (s.17(5)), verify legal authority/documentation.

## 2. Fulfilling Each Right in the Application
- **Right of Access (s.13):** Use Admin button **Export Data (PDPA)** on a customer (`GET /admin/customers/{id}/export-data`) or **Export** on a staff user (`GET /admin/users/{id}/export-data`) and provide the JSON export + link to `/privacy-policy` (Schedule V details).
- **Withdrawal of Consent / Objection (s.14):** Click **Opt-Out SMS (s.14)** on the customer profile (`POST /admin/customers/{id}/withdraw-consent`) or edit `/customers/{id}/edit` to enable **SMS Opt-Out** and/or **Restrict Further Processing**. `FitSmsService` immediately suppresses further SMS and records the withdrawal in `customer_consents`.
- **Rectification (s.15):** Update inaccurate fields in `/customers/{id}/edit` or `/users/{id}/edit` and confirm completion in writing.
- **Erasure (s.16):** Where no overriding legal obligation (e.g. statutory tax retention) prevents erasure, use Admin button **Erase PII (PDPA)** (`POST /admin/customers/{id}/erase`), which irreversibly anonymises customer PII and scrubs `sms_logs` and `audit_logs` while preserving accounting totals. Deleting a staff user (`UserController::destroy`) automatically terminates active sessions and anonymises `audit_logs`. Inform the requester that rolling encrypted database backups expire automatically within **30 days**.

## 3. Refusals & Right of Appeal (ss.17(2)–(3), 19)
- A request may only be refused on statutory grounds under s.17(2) (e.g., inability to verify identity, legal requirement to process/retain, rights of others, technical/operational feasibility).
- **Always record the refusal reason** in `data_subject_requests.refusal_reason` (must be produced to the Authority on request under s.17(3)).
- Every written response (grant, partial grant, or refusal) must inform the data subject of their **right to appeal to the Data Protection Authority of Sri Lanka** under s.19.

## 4. Cooperation with the Authority (ss.17(3), 25, 32, 35, 38)
- **Regulator Liaison:** Ceylon Wedding Company Privacy Officer (`privacy@ceylonweddingcompany.com` / `0777524937`)
- Maintain ready access to: `docs/privacy/data-inventory.md`, `data_subject_requests` refusal log, `audit_logs`, and `docs/privacy/breach-runbook.md`.
- Written directives from the Authority under s.35 bind from the date of communication; escalate immediately to management to comply within the prescribed period (non-compliance carries penalties up to **Rs. 10 million** per non-compliance under s.38).
