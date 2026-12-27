@extends('layouts.app')
@section('title', 'Edit Customer - ' . $customer->name)
@section('page-title', 'Edit Customer')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-8 col-xl-7">
        
        <!-- Simple Page Header -->
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div>
                <h4 class="fw-bold text-dark mb-1">Edit Customer</h4>
                <p class="text-muted small mb-0">Update customer details below.</p>
            </div>
            <a href="{{ route('customers.index') }}" class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to List
            </a>
        </div>

        @if($errors->any())
            <div class="alert alert-danger py-2 mb-3">
                <ul class="mb-0 small">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Simple, Clean Card -->
        <div class="card shadow-sm border-0 mb-4" style="border-radius: 12px; border: 1px solid #e2e8f0 !important;">
            <div class="card-body p-4">
                <form method="POST" action="{{ route('customers.update', $customer) }}">
                    @csrf
                    @method('PUT')

                    <div class="row g-3">
                        <!-- Full Name -->
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark mb-1">
                                Full Name <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" 
                                value="{{ old('name', $customer->name) }}" placeholder="Customer Name" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <!-- Phone -->
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-dark mb-1">
                                Phone Number <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" 
                                value="{{ old('phone', $customer->phone) }}" placeholder="077 123 4567" required>
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <!-- Alternate Phone -->
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-dark mb-1">
                                Alternate Phone / WhatsApp
                            </label>
                            <input type="text" name="phone2" class="form-control @error('phone2') is-invalid @enderror" 
                                value="{{ old('phone2', $customer->phone2) }}" placeholder="071 987 6543">
                            @error('phone2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <!-- Email -->
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-dark mb-1">
                                Email Address
                            </label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" 
                                value="{{ old('email', $customer->email) }}" placeholder="email@example.com">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <!-- NIC (Optional) -->
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold text-dark mb-1">
                                NIC / ID Number <span class="text-muted fw-normal">(Optional)</span>
                            </label>
                            <input type="text" name="nic" class="form-control @error('nic') is-invalid @enderror" 
                                value="{{ old('nic', $customer->nic) }}" placeholder="199012345678 or 901234567V">
                            @error('nic')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <!-- Address -->
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark mb-1">
                                Address
                            </label>
                            <textarea name="address" rows="2" class="form-control @error('address') is-invalid @enderror" 
                                placeholder="Customer Address">{{ old('address', $customer->address) }}</textarea>
                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <!-- Notes -->
                        <div class="col-12">
                            <label class="form-label small fw-semibold text-dark mb-1">
                                Notes
                            </label>
                            <textarea name="notes" rows="2" class="form-control @error('notes') is-invalid @enderror" 
                                placeholder="Any additional notes or preferences">{{ old('notes', $customer->notes) }}</textarea>
                            <small class="text-muted">Do not record health, religious, ethnic, or children's (under 16) personal details in free-text notes (PDPA Sri Lanka).</small>
                            @error('notes')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <!-- PDPA Consent & Withdrawal Controls (English & Sinhala) -->
                        <div class="col-12">
                            <div class="p-3 bg-light border rounded-3">
                                <div class="small fw-bold text-dark mb-1">
                                    Privacy, Consent &amp; Opt-Out / පෞද්ගලිකත්වය සහ කැමැත්ත ඉවත් කිරීම (PDPA ss.14, 27)
                                </div>
                                <p class="small text-muted mb-2">
                                    Consent may be withdrawn at any time. Changes are recorded in the append-only consent log.
                                    <a href="{{ route('privacy.policy') }}" target="_blank" class="fw-semibold">Privacy Notice / රහස්‍යතා දැන්වීම</a>
                                </p>
                                <div class="form-check mb-1">
                                    <input class="form-check-input" type="checkbox" name="consent_transactional_sms" id="consentTransactionalSms" value="1"
                                        {{ old('consent_transactional_sms', $hasTransactionalSmsConsent && !$customer->sms_opt_out) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="consentTransactionalSms">
                                        Transactional SMS consent (quotations, orders, receipts) / ගනුදෙනු කෙටි පණිවුඩ කැමැත්ත
                                    </label>
                                </div>
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="consent_marketing_sms" id="consentMarketingSms" value="1"
                                        {{ old('consent_marketing_sms', $hasMarketingSmsConsent) ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="consentMarketingSms">
                                        Promotional / marketing SMS consent / ප්‍රවර්ධන කෙටි පණිවුඩ කැමැත්ත
                                    </label>
                                </div>
                                <hr class="my-2">
                                <div class="form-check form-switch mb-1">
                                    <input class="form-check-input" type="checkbox" name="sms_opt_out" id="smsOptOut" value="1"
                                        {{ old('sms_opt_out', $customer->sms_opt_out) ? 'checked' : '' }}>
                                    <label class="form-check-label small text-danger fw-semibold" for="smsOptOut">
                                        SMS Opt-Out (Stop all SMS via FitSMS) / සියලුම SMS නවත්වන්න
                                    </label>
                                </div>
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" name="processing_restricted" id="processingRestricted" value="1"
                                        {{ old('processing_restricted', $customer->processing_restricted) ? 'checked' : '' }}>
                                    <label class="form-check-label small text-warning fw-semibold" for="processingRestricted">
                                        Restrict Further Processing (PDPA s.14 objection) / දත්ත සැකසීම සීමා කරන්න
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Active Status Switch -->
                        <div class="col-12">
                            <div class="form-check form-switch pt-2">
                                <input class="form-check-input" type="checkbox" name="is_active" id="isActive" value="1" 
                                    {{ old('is_active', $customer->is_active) ? 'checked' : '' }} style="cursor: pointer;">
                                <label class="form-check-label small fw-semibold" for="isActive">
                                    Active Customer
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Footer Buttons -->
                    <div class="d-flex justify-content-end gap-2 pt-3 mt-4 border-top">
                        <a href="{{ route('customers.index') }}" class="btn btn-light border px-4">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary px-4 shadow-sm">
                            <i class="bi bi-check2 me-1"></i> Update Customer
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>
@endsection