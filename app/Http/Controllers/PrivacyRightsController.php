<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\DataSubjectRequest;
use App\Models\SmsLog;
use App\Models\User;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PrivacyRightsController extends Controller
{
    /**
     * PDPA s.13 Right of Access: Export all personal data held for a customer as JSON.
     */
    public function exportCustomerData(Customer $customer)
    {
        $customer->load(['consents', 'events', 'orders', 'payments', 'cheques', 'quotations', 'smsLogs']);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'law' => 'Personal Data Protection Act, No. 9 of 2022 (Sri Lanka) - Section 13 Access Export',
            'privacy_notice_url' => route('privacy.policy'),
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'company_name' => $customer->company_name,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'phone2' => $customer->phone2,
                'address' => $customer->address,
                'city' => $customer->city,
                'postal_code' => $customer->postal_code,
                'nic' => $customer->nic,
                'dob' => $customer->dob?->toDateString(),
                'lead_source' => $customer->lead_source,
                'notes' => $customer->notes,
                'is_active' => $customer->is_active,
                'sms_opt_out' => $customer->sms_opt_out,
                'processing_restricted' => $customer->processing_restricted,
                'erased_at' => $customer->erased_at?->toIso8601String(),
                'created_at' => $customer->created_at?->toIso8601String(),
            ],
            'consents' => $customer->consents->map(fn ($c) => [
                'purpose' => $c->purpose,
                'granted' => $c->granted,
                'policy_version' => $c->policy_version,
                'channel' => $c->channel,
                'recorded_at' => $c->created_at?->toIso8601String(),
            ]),
            'events' => $customer->events->map(fn ($e) => $e->only(['id', 'event_no', 'event_name', 'event_date', 'venue', 'status', 'total_amount'])),
            'quotations' => $customer->quotations->map(fn ($q) => $q->only(['id', 'quotation_no', 'quotation_date', 'event_name', 'status', 'total_amount'])),
            'orders' => $customer->orders->map(fn ($o) => $o->only(['id', 'order_no', 'order_date', 'status', 'total_amount', 'paid_amount', 'balance'])),
            'payments' => $customer->payments->map(fn ($p) => $p->only(['id', 'payment_no', 'payment_date', 'amount', 'payment_method', 'status'])),
            'cheques' => $customer->cheques->map(fn ($ch) => $ch->only(['id', 'type', 'cheque_number', 'cheque_date', 'amount', 'payer_bank', 'status'])),
            'sms_logs' => $customer->smsLogs->map(fn ($s) => $s->only(['id', 'type', 'sender_id', 'status', 'sent_at'])),
        ];

        AuditLogger::log(
            'pdpa_access_export',
            'Customer',
            "Customer #{$customer->id}",
            "Exported personal data bundle for customer #{$customer->id} under PDPA s.13",
            $customer->id
        );

        $filename = "pdpa-export-customer-{$customer->id}-" . now()->format('Ymd') . '.json';

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * PDPA s.16 Right to Erasure: Irreversibly anonymise customer PII while preserving accounting totals.
     */
    public function eraseCustomerData(Request $request, Customer $customer)
    {
        if ($customer->erased_at) {
            return redirect()->back()->with('info', 'This customer record has already been anonymised/erased.');
        }

        DB::transaction(function () use ($customer) {
            // Irreversibly overwrite personal identifiers; preserve financial links for statutory accounting
            $customer->update([
                'name' => "Erased Customer #{$customer->id}",
                'company_name' => null,
                'email' => null,
                'phone' => null,
                'phone2' => null,
                'address' => null,
                'city' => null,
                'postal_code' => null,
                'nic' => null,
                'dob' => null,
                'notes' => null,
                'lead_source' => null,
                'is_active' => false,
                'sms_opt_out' => true,
                'sms_opt_out_at' => now(),
                'processing_restricted' => true,
                'processing_restricted_at' => now(),
                'erased_at' => now(),
            ]);

            // Redact SMS logs for this customer
            SmsLog::where('customer_id', $customer->id)->update([
                'recipient' => 'REDACTED',
                'message' => '[Erased under PDPA s.16]',
                'response_body' => null,
            ]);

            // Scrub historical audit snapshots referencing this customer
            AuditLog::where('module', 'Customer')
                ->where('record_id', $customer->id)
                ->update([
                    'record_title' => "Erased Customer #{$customer->id}",
                    'old_values' => null,
                    'new_values' => null,
                ]);
        });

        AuditLogger::log(
            'pdpa_erased',
            'Customer',
            "Erased Customer #{$customer->id}",
            "Irreversibly anonymised personal data for customer #{$customer->id} under PDPA s.16 (accounting totals preserved)",
            $customer->id
        );

        return redirect()->route('customers.show', $customer)->with('success', 'Customer personal data has been irreversibly anonymised under PDPA s.16.');
    }

    /**
     * PDPA s.13 Right of Access (Staff): Export all personal data held for a staff user as JSON.
     */
    public function exportUserData(User $user)
    {
        $auditLogs = AuditLog::where('user_id', $user->id)
            ->latest('id')
            ->limit(200)
            ->get(['id', 'action', 'module', 'record_id', 'description', 'ip_address', 'created_at']);

        $payload = [
            'exported_at' => now()->toIso8601String(),
            'law' => 'Personal Data Protection Act, No. 9 of 2022 (Sri Lanka) - Section 13 Staff Access Export',
            'privacy_notice_url' => route('privacy.policy'),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at?->toIso8601String(),
            ],
            'recent_audit_logs' => $auditLogs,
        ];

        AuditLogger::log(
            'pdpa_access_export',
            'User',
            "User #{$user->id}",
            "Exported personal data bundle for staff user #{$user->id} under PDPA s.13",
            $user->id
        );

        $filename = "pdpa-export-user-{$user->id}-" . now()->format('Ymd') . '.json';

        return response()->json($payload, 200, [
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * PDPA s.14 Withdrawal of Consent: One-click opt-out of all SMS and append withdrawal proof.
     */
    public function withdrawCustomerConsent(Request $request, Customer $customer)
    {
        $customer->update([
            'sms_opt_out' => true,
            'sms_opt_out_at' => now(),
        ]);

        foreach (['transactional_sms', 'marketing_sms'] as $purpose) {
            CustomerConsent::create([
                'customer_id' => $customer->id,
                'purpose' => $purpose,
                'granted' => false,
                'policy_version' => CustomerConsent::POLICY_VERSION,
                'channel' => 'admin_withdrawal',
                'recorded_by' => Auth::id(),
                'ip_address' => $request->ip(),
                'notes' => 'Consent withdrawn under PDPA s.14',
            ]);
        }

        AuditLogger::log(
            'pdpa_consent_withdrawn',
            'Customer',
            "Customer #{$customer->id}",
            "Recorded PDPA s.14 SMS consent withdrawal for customer #{$customer->id}",
            $customer->id
        );

        return redirect()->route('customers.show', $customer)->with('success', 'Customer SMS consent withdrawn and opt-out activated under PDPA s.14.');
    }

    /**
     * PDPA s.17 & s.19: List Data Subject Requests (21-working-day SLA register).
     */
    public function indexDsr(Request $request)
    {
        $requests = DataSubjectRequest::with('customer')->latest('id')->paginate(25);

        if ($request->expectsJson()) {
            return response()->json($requests);
        }

        $today = Carbon::today();
        $stats = [
            'total' => DataSubjectRequest::count(),
            'open' => DataSubjectRequest::whereIn('status', ['received', 'in_progress'])->count(),
            'overdue' => DataSubjectRequest::whereIn('status', ['received', 'in_progress'])->whereDate('due_date', '<', $today)->count(),
            'granted' => DataSubjectRequest::where('status', 'granted')->count(),
            'refused' => DataSubjectRequest::where('status', 'refused')->count(),
        ];
        $customers = Customer::orderBy('name')->get(['id', 'name', 'phone']);

        return view('privacy.dsr_index', compact('requests', 'stats', 'customers'));
    }

    /**
     * PDPA s.17: Log a new written Data Subject Request and auto-compute 21-working-day due date.
     */
    public function storeDsr(Request $request)
    {
        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'requester_name' => 'required|string|max:255',
            'requester_contact' => 'nullable|string|max:255',
            'requester_capacity' => 'required|in:self,guardian,representative,heir',
            'request_type' => 'required|in:access,rectification,erasure,withdraw_consent,objection',
            'received_at' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $received = isset($validated['received_at']) ? Carbon::parse($validated['received_at']) : Carbon::today();
        $validated['received_at'] = $received->toDateString();
        $validated['due_date'] = DataSubjectRequest::addWorkingDays($received, 21)->toDateString();
        $validated['status'] = 'received';
        $validated['handled_by'] = Auth::id();

        $dsr = DataSubjectRequest::create($validated);

        AuditLogger::log('dsr_created', 'PDPA', "DSR #{$dsr->id}", "Logged {$dsr->request_type} request (due {$dsr->due_date->toDateString()})", $dsr->id);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'dsr' => $dsr], 201);
        }

        return redirect()->route('admin.dsr.index')->with('success', "DSR #{$dsr->id} logged. Statutory 21-working-day deadline: {$dsr->due_date->format('M d, Y')}.");
    }

    /**
     * PDPA s.17 & s.19: Update DSR status, identity verification, refusal reason (s.17(2)), and appeal-rights notice.
     */
    public function updateDsr(Request $request, DataSubjectRequest $dsr)
    {
        $validated = $request->validate([
            'status' => 'required|in:received,in_progress,granted,refused',
            'identity_verified' => 'nullable|boolean',
            'refusal_reason' => 'required_if:status,refused|nullable|string',
            'appeal_rights_notified' => 'nullable|boolean',
            'notes' => 'nullable|string',
        ]);

        $update = [
            'status' => $validated['status'],
            'refusal_reason' => $validated['refusal_reason'] ?? $dsr->refusal_reason,
            'appeal_rights_notified' => $request->boolean('appeal_rights_notified', $dsr->appeal_rights_notified),
            'notes' => $validated['notes'] ?? $dsr->notes,
            'handled_by' => Auth::id(),
        ];

        if ($request->boolean('identity_verified') && !$dsr->identity_verified_at) {
            $update['identity_verified_at'] = now();
        }
        if (in_array($validated['status'], ['granted', 'refused'], true) && !$dsr->responded_at) {
            $update['responded_at'] = now();
        }

        $dsr->update($update);

        AuditLogger::log('dsr_updated', 'PDPA', "DSR #{$dsr->id}", "Updated DSR #{$dsr->id} status to {$dsr->status}", $dsr->id);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'dsr' => $dsr->fresh()]);
        }

        return redirect()->route('admin.dsr.index')->with('success', "DSR #{$dsr->id} updated to '{$dsr->status}'.");
    }
}
