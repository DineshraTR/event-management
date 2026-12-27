# Vendor / Processor Register & Cross-Border Transfer Log

**Act References:** PDPA ss.21–22 (Processors & Sub-processors), s.26 (Cross-border Data Flows), Schedule V 1(g)–(h)

> **Action Required (Organisational):** Fill in the `[TO CONFIRM]` fields below after confirming hosting region and executing written Data Processing Agreements (DPAs).

| Vendor / Service | Role | Personal Data Transmitted | Purpose | Processing Country / Region | Written DPA Signed (ss.21–22)? | Cross-Border Transfer Basis (s.26) | Status / Notes |
|---|---|---|---|---|---|---|---|
| **FitSMS** (`app.fitsms.lk`) | Processor | Customer phone number (`947XXXXXXXX`), name, quotation/order/receipt numbers & amounts | Transactional SMS (and optional consented marketing SMS) | Sri Lanka `[TO CONFIRM sub-processors]` | `[ ] Pending` | Domestic if processed in Sri Lanka; otherwise confirm s.26 safeguard | Rotate exposed API token; confirm data retention & deletion at FitSMS |
| **Shared Hosting Provider** (`system.ceylonweddingcompany.com`) | Processor | Full application database, encrypted `nic`, sessions, logs, backups | Web hosting, MySQL database & backups | `[TO CONFIRM country/region]` | `[ ] Pending` | `[TO CONFIRM: adequacy decision s.26(2), binding instrument s.26(4), or move to SL]` | Enforce HTTPS, `SESSION_ENCRYPT=true`, `SESSION_SECURE_COOKIE=true`, encrypted backups |
| **External CDNs** (`fonts.googleapis.com`, `cdn.jsdelivr.net`, `code.jquery.com`, `cdnjs.cloudflare.com`) | Third-party asset hosts | Staff browser IP address & User-Agent on page load | Serving Bootstrap, jQuery, Select2, Chart.js, FullCalendar, Google Fonts | Global / USA / EU | N/A (public CDNs) | **Eliminate transfer:** self-host assets via Vite (`public/build`) | Planned technical upgrade to remove external CDN dependency |

## Mandatory Processor Contract Clauses (PDPA ss.21–22)
Every written contract with FitSMS and the hosting provider must specify:
1. Subject-matter, duration, nature, and purpose of processing.
2. Types of personal data and categories of data subjects.
3. Controller's obligations and rights; processor acts **only on written instructions**.
4. Confidentiality obligation on all processor personnel (employees, contractors, affiliates — s.22(5)).
5. Appropriate technical and organisational security measures (s.10).
6. Sub-processor restrictions and equal flow-down liability.
7. Audit/inspection support and secure erasure or return of all personal data at contract end.
