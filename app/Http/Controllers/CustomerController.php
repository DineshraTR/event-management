<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerConsent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $hasEvents = $request->input('has_events');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = Customer::withCount(['events', 'orders']);

        if ($search) {
            $nicHash = Customer::hashNic($search);
            $query->where(function ($q) use ($search, $nicHash) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('company_name', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('phone2', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('nic_hash', $nicHash)
                  ->orWhere('nic', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($status !== null && $status !== '') {
            $query->where('is_active', $status === '1' || $status === 'active');
        }

        if ($hasEvents === 'yes') {
            $query->has('events');
        } elseif ($hasEvents === 'no') {
            $query->doesntHave('events');
        }

        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $customers = $query->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('customers.index', compact('customers'));
    }

    public function create()
    {
        return view('customers.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:25',
            'phone2' => 'nullable|string|max:25',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'nic' => ['nullable', 'string', 'max:30', 'regex:/^(?:[0-9]{9}[vVxX]|[0-9]{12})$/'],
            'dob' => 'nullable|date|before_or_equal:-16 years',
            'lead_source' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'is_active' => 'nullable|boolean',
        ], [
            'nic.regex' => 'NIC must be a valid Sri Lankan NIC (9 digits followed by V/X, or 12 digits).',
            'dob.before_or_equal' => 'Customer must be at least 16 years old (PDPA child-data protection).',
        ]);
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;
        $validated['sms_opt_out'] = !$request->boolean('consent_transactional_sms');
        $validated['sms_opt_out_at'] = $validated['sms_opt_out'] ? now() : null;

        $customer = Customer::create($validated);

        // Append-only Schedule III consent records
        foreach (['transactional_sms' => 'consent_transactional_sms', 'marketing_sms' => 'consent_marketing_sms'] as $purpose => $field) {
            CustomerConsent::create([
                'customer_id' => $customer->id,
                'purpose' => $purpose,
                'granted' => $request->boolean($field),
                'policy_version' => CustomerConsent::POLICY_VERSION,
                'channel' => 'staff_form',
                'recorded_by' => Auth::id(),
                'ip_address' => $request->ip(),
            ]);
        }

        \App\Services\AuditLogger::log(
            'created',
            'Customer',
            $customer->name,
            "Added new customer #{$customer->id}",
            $customer->id,
            null,
            $customer->toArray()
        );

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'customer' => $customer]);
        }
        return redirect()->route('customers.index')->with('success', 'Customer created successfully.');
    }

    public function show(Customer $customer)
    {
        $customer->load(['events.subCategory', 'orders.payments']);
        $totalBilled = $customer->orders()->sum('total_amount');
        $totalPaid = $customer->payments()->sum('amount');
        $totalBalance = $totalBilled - $totalPaid;
        return view('customers.show', compact('customer', 'totalBilled', 'totalPaid', 'totalBalance'));
    }

    public function edit(Customer $customer)
    {
        $hasTransactionalSmsConsent = CustomerConsent::hasActiveConsent($customer->id, 'transactional_sms');
        $hasMarketingSmsConsent = CustomerConsent::hasActiveConsent($customer->id, 'marketing_sms');
        return view('customers.edit', compact('customer', 'hasTransactionalSmsConsent', 'hasMarketingSmsConsent'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'required|string|max:25',
            'phone2' => 'nullable|string|max:25',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'nic' => ['nullable', 'string', 'max:30', 'regex:/^(?:[0-9]{9}[vVxX]|[0-9]{12})$/'],
            'dob' => 'nullable|date|before_or_equal:-16 years',
            'lead_source' => 'nullable|string|max:100',
            'notes' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'sms_opt_out' => 'nullable|boolean',
            'processing_restricted' => 'nullable|boolean',
        ], [
            'nic.regex' => 'NIC must be a valid Sri Lankan NIC (9 digits followed by V/X, or 12 digits).',
            'dob.before_or_equal' => 'Customer must be at least 16 years old (PDPA child-data protection).',
        ]);
        $validated['is_active'] = $request->has('is_active') ? $request->boolean('is_active') : true;

        $smsOptOut = $request->boolean('sms_opt_out') || !$request->boolean('consent_transactional_sms');
        $validated['sms_opt_out'] = $smsOptOut;
        if ($smsOptOut && !$customer->sms_opt_out) {
            $validated['sms_opt_out_at'] = now();
        } elseif (!$smsOptOut) {
            $validated['sms_opt_out_at'] = null;
        }

        $restricted = $request->boolean('processing_restricted');
        $validated['processing_restricted'] = $restricted;
        if ($restricted && !$customer->processing_restricted) {
            $validated['processing_restricted_at'] = now();
        } elseif (!$restricted) {
            $validated['processing_restricted_at'] = null;
        }

        $oldValues = $customer->toArray();
        $customer->update($validated);

        // Append-only Schedule III consent updates (record only when state changes)
        foreach (['transactional_sms' => 'consent_transactional_sms', 'marketing_sms' => 'consent_marketing_sms'] as $purpose => $field) {
            $newGranted = $request->boolean($field);
            $prevGranted = CustomerConsent::hasActiveConsent($customer->id, $purpose);
            if ($newGranted !== $prevGranted) {
                CustomerConsent::create([
                    'customer_id' => $customer->id,
                    'purpose' => $purpose,
                    'granted' => $newGranted,
                    'policy_version' => CustomerConsent::POLICY_VERSION,
                    'channel' => 'staff_form',
                    'recorded_by' => Auth::id(),
                    'ip_address' => $request->ip(),
                ]);
            }
        }

        \App\Services\AuditLogger::log(
            'updated',
            'Customer',
            $customer->name,
            "Updated profile details for customer #{$customer->id}",
            $customer->id,
            $oldValues,
            $customer->fresh()->toArray()
        );

        return redirect()->route('customers.index')->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        $oldValues = $customer->toArray();
        $customer->update(['is_active' => false]);

        \App\Services\AuditLogger::log(
            'deactivated',
            'Customer',
            $customer->name,
            "Deactivated customer {$customer->name}",
            $customer->id,
            $oldValues,
            ['is_active' => false]
        );

        return redirect()->route('customers.index')->with('success', 'Customer deactivated successfully.');
    }

    public function toggleStatus(Customer $customer)
    {
        $customer->update(['is_active' => !$customer->is_active]);
        $status = $customer->is_active ? 'activated' : 'deactivated';
        return redirect()->back()->with('success', "Customer {$status} successfully.");
    }

    public function quickStore(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'company_name' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'nic' => 'nullable|string|max:50',
        ]);
        $validated['is_active'] = true;
        $customer = Customer::create($validated);
        return response()->json([
            'success' => true,
            'customer' => $customer,
            'message' => 'Customer created successfully.'
        ]);
    }

    public function search(Request $request)
    {
        $query = $request->get('q', '');
        $customers = Customer::where('name', 'like', "%$query%")
            ->orWhere('phone', 'like', "%$query%")
            ->limit(10)
            ->get(['id', 'name', 'phone', 'email']);
        return response()->json($customers);
    }
}
