@extends('layouts.app')
@section('title', 'PDPA Data Subject Requests')
@section('page-title', 'PDPA Rights Requests (21-Working-Day SLA)')

@section('content')
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
    <div>
        <h4 class="fw-bold text-dark mb-1">Data Subject Rights Register (PDPA ss.13–19)</h4>
        <p class="text-muted small mb-0">Track written access, rectification, erasure, withdrawal, and objection requests within Sri Lanka's 21-working-day statutory deadline.</p>
    </div>
    <button type="button" class="btn btn-primary btn-sm shadow-sm" data-bs-toggle="modal" data-bs-target="#newDsrModal">
        <i class="bi bi-plus-lg me-1"></i> Log New Request
    </button>
</div>

@if($errors->any())
    <div class="alert alert-danger py-2 mb-3">
        <ul class="mb-0 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif

<div class="row g-3 mb-4">
    <div class="col-6 col-md-2"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Total</div><div class="fs-4 fw-bold">{{ $stats['total'] }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Open</div><div class="fs-4 fw-bold text-primary">{{ $stats['open'] }}</div></div></div>
    <div class="col-6 col-md-2"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Overdue</div><div class="fs-4 fw-bold text-danger">{{ $stats['overdue'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Granted</div><div class="fs-4 fw-bold text-success">{{ $stats['granted'] }}</div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm p-3"><div class="small text-muted">Refused (Logged s.17(3))</div><div class="fs-4 fw-bold text-secondary">{{ $stats['refused'] }}</div></div></div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small">
                <tr>
                    <th>#</th>
                    <th>Requester &amp; Capacity</th>
                    <th>Type</th>
                    <th>Received / Due (21d)</th>
                    <th>Status</th>
                    <th>Verified / Appeal Info</th>
                    <th class="text-end pe-3">Action</th>
                </tr>
            </thead>
            <tbody class="small">
                @forelse($requests as $dsr)
                    @php
                        $isOverdue = in_array($dsr->status, ['received', 'in_progress']) && $dsr->due_date && $dsr->due_date->isPast();
                    @endphp
                    <tr>
                        <td class="fw-bold">#{{ $dsr->id }}</td>
                        <td>
                            <div class="fw-semibold">{{ $dsr->requester_name }}</div>
                            <div class="text-muted">{{ ucfirst($dsr->requester_capacity) }} @if($dsr->customer) · Customer #{{ $dsr->customer_id }} @endif</div>
                        </td>
                        <td><span class="badge bg-light text-dark border">{{ str_replace('_', ' ', ucfirst($dsr->request_type)) }}</span></td>
                        <td>
                            <div>In: {{ $dsr->received_at?->format('Y-m-d') }}</div>
                            <div class="{{ $isOverdue ? 'text-danger fw-bold' : 'text-muted' }}">Due: {{ $dsr->due_date?->format('Y-m-d') }} @if($isOverdue) (OVERDUE) @endif</div>
                        </td>
                        <td>
                            <span class="badge {{ match($dsr->status) { 'granted' => 'bg-success', 'refused' => 'bg-danger', 'in_progress' => 'bg-warning text-dark', default => 'bg-primary' } }}">
                                {{ str_replace('_', ' ', ucfirst($dsr->status)) }}
                            </span>
                            @if($dsr->refusal_reason)
                                <div class="text-muted mt-1" style="max-width:220px;">Reason: {{ \Illuminate\Support\Str::limit($dsr->refusal_reason, 70) }}</div>
                            @endif
                        </td>
                        <td>
                            <div>ID Verified: {!! $dsr->identity_verified_at ? '<span class="text-success fw-semibold">Yes</span>' : '<span class="text-muted">No</span>' !!}</div>
                            <div>Appeal Rights (s.19): {!! $dsr->appeal_rights_notified ? '<span class="text-success fw-semibold">Notified</span>' : '<span class="text-muted">Pending</span>' !!}</div>
                        </td>
                        <td class="text-end pe-3">
                            <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#updateDsrModal{{ $dsr->id }}">Update</button>
                        </td>
                    </tr>

                    <!-- Update Modal -->
                    <div class="modal fade" id="updateDsrModal{{ $dsr->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <form method="POST" action="{{ route('admin.dsr.update', $dsr) }}" class="modal-content">
                                @csrf @method('PATCH')
                                <div class="modal-header"><h6 class="modal-title fw-bold">Update DSR #{{ $dsr->id }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Status</label>
                                        <select name="status" class="form-select form-select-sm" required>
                                            @foreach(['received' => 'Received', 'in_progress' => 'In Progress', 'granted' => 'Granted', 'refused' => 'Refused (s.17(2))'] as $k => $lbl)
                                                <option value="{{ $k }}" {{ $dsr->status === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Refusal Reason (Required if Refused — PDPA s.17(2)-(3))</label>
                                        <textarea name="refusal_reason" rows="2" class="form-control form-control-sm" placeholder="Cite statutory s.17(2) ground if refusing">{{ $dsr->refusal_reason }}</textarea>
                                    </div>
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="identity_verified" value="1" id="ver{{ $dsr->id }}" {{ $dsr->identity_verified_at ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="ver{{ $dsr->id }}">Requester identity / authority verified</label>
                                    </div>
                                    <div class="form-check mb-3">
                                        <input class="form-check-input" type="checkbox" name="appeal_rights_notified" value="1" id="app{{ $dsr->id }}" {{ $dsr->appeal_rights_notified ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="app{{ $dsr->id }}">Written response informed subject of right to appeal to the Authority (s.19)</label>
                                    </div>
                                    <div>
                                        <label class="form-label small fw-semibold">Notes</label>
                                        <textarea name="notes" rows="2" class="form-control form-control-sm">{{ $dsr->notes }}</textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-sm btn-primary">Save Update</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">No Data Subject Requests logged yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($requests->hasPages())
        <div class="card-footer bg-white">{{ $requests->links() }}</div>
    @endif
</div>

<!-- New DSR Modal -->
<div class="modal fade" id="newDsrModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.dsr.store') }}" class="modal-content">
            @csrf
            <div class="modal-header"><h6 class="modal-title fw-bold">Log Written Data Subject Request</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Requester Name <span class="text-danger">*</span></label>
                    <input type="text" name="requester_name" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Requester Contact (Email / Phone)</label>
                    <input type="text" name="requester_contact" class="form-control form-control-sm">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Capacity (s.17(5))</label>
                        <select name="requester_capacity" class="form-select form-select-sm" required>
                            <option value="self">Data Subject (Self)</option>
                            <option value="guardian">Parent / Guardian</option>
                            <option value="representative">Authorised Representative</option>
                            <option value="heir">Heir (within 10 yrs of death)</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Request Type</label>
                        <select name="request_type" class="form-select form-select-sm" required>
                            <option value="access">Access (s.13)</option>
                            <option value="withdraw_consent">Withdraw Consent (s.14)</option>
                            <option value="objection">Object / Refrain (s.14)</option>
                            <option value="rectification">Rectification (s.15)</option>
                            <option value="erasure">Erasure (s.16)</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">Linked Customer (Optional)</label>
                        <select name="customer_id" class="form-select form-select-sm">
                            <option value="">-- None / Staff / Other --</option>
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}">{{ $c->name }} ({{ $c->phone ?: 'No phone' }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Received Date</label>
                        <input type="date" name="received_at" class="form-control form-control-sm" value="{{ now()->toDateString() }}">
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold">Notes</label>
                    <textarea name="notes" rows="2" class="form-control form-control-sm" placeholder="Summary of written request"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-sm btn-primary">Log Request (Auto +21 Working Days)</button>
            </div>
        </form>
    </div>
</div>
@endsection
