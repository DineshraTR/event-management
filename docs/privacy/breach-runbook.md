# Personal Data Breach Response Runbook & Register

**Act References:** PDPA s.23 (Personal Data Breach Notification), s.12(1)(f) (Internal breach detection)

> **Important:** The PDPA does not state a fixed hour deadline in the Act text; notification circumstances, timing, and form are set by **Authority rules under s.23(2)**. Confirm the latest gazetted rules before a breach occurs.

## 1. Incident Owner
- **Primary Owner:** Ceylon Wedding Company Privacy Officer · Phone: `0777524937` · Email: `privacy@ceylonweddingcompany.com`
- **Technical Escalation:** System Administrator / Hosting Support Contact

## 2. Response Workflow
1. **Detect & Log (Hour 0):** Identify unauthorised access, credential leak, accidental disclosure, or data loss (review `audit_logs`, `storage/logs/laravel.log`, hosting access logs).
2. **Contain Immediately:**
   - Rotate compromised secrets (`FIT_SMS_API_TOKEN`, `APP_KEY`, DB passwords, cPanel passwords).
   - Deactivate compromised staff accounts in `/users` (automatically terminates active DB sessions).
   - Isolate affected endpoints or take the app into maintenance mode if actively exploited.
3. **Assess Scope & Risk:**
   - Determine which tables/records were affected, number of data subjects, whether NICs/financial records/special-category data were exposed, and whether data was encrypted.
4. **Notify Authority & Affected Data Subjects (s.23):**
   - Notify the **Data Protection Authority of Sri Lanka** in the form, manner, and timeframe set by current s.23 rules.
   - Notify affected data subjects where required by s.23 rules (with plain-language advice on protective steps).
5. **Remediate & Post-Mortem:** Fix root cause, update controls, and record lessons learned below.

## 3. Breach Register
| Incident ID | Detected At | Summary | Categories & Count Affected | Contained At | Authority Notified? | Data Subjects Notified? | Root Cause & Fix |
|---|---|---|---|---|---|---|---|
| `BR-2026-001` | 2026-12-27 | Audit discovered hardcoded FitSMS token in `config/services.php` and committed `_____env.zip` / `database/event_management.sql` in Git | Credentials + seeded/exported user records | Pending credential rotation & Git history scrub | Assess if repo was public/accessed | Assess if real PII exposed | Removed from Git & code; rotate all credentials immediately |
