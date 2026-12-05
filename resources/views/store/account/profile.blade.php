@extends('store.layouts.app')

@section('title', 'My Account')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h3 class="fw-bold mb-1">My Account</h3>
            <p class="text-muted small mb-0">Manage your contact details, delivery addresses, and recent orders.</p>
        </div>
        <a href="{{ route('store.account.orders') }}" class="btn btn-outline-success btn-sm fw-semibold">
            <i class="bi bi-bag-check me-1"></i> View All Orders
        </a>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12 col-md-4">
            <div class="card-store p-3">
                <div class="small text-muted">Total Orders Placed</div>
                <div class="fs-4 fw-bold text-success">{{ $totalOrders }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card-store p-3">
                <div class="small text-muted">Total Spent</div>
                <div class="fs-4 fw-bold text-dark">{{ $currencySymbol }}{{ number_format($totalSpent, 2) }}</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card-store p-3">
                <div class="small text-muted">Saved Addresses</div>
                <div class="fs-4 fw-bold text-dark">{{ $addresses->count() }}</div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-12 col-lg-6">
            <div class="card-store p-4 mb-4">
                <h5 class="fw-bold mb-3 pb-2 border-bottom">Profile Details</h5>
                <form method="POST" action="{{ route('store.account.profile.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" value="{{ old('name', $customer->name) }}"
                               class="form-control @error('name') is-invalid @enderror" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Email Address</label>
                            <input type="email" name="email" value="{{ old('email', $customer->email) }}"
                                   class="form-control @error('email') is-invalid @enderror" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Phone Number</label>
                            <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}"
                                   class="form-control @error('phone') is-invalid @enderror" required>
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <hr class="my-3">
                    <div class="small text-muted mb-2">Change Password (leave blank to keep current password)</div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Current Password</label>
                        <input type="password" name="current_password"
                               class="form-control @error('current_password') is-invalid @enderror">
                        @error('current_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">New Password</label>
                            <input type="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror">
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label small fw-semibold">Confirm New Password</label>
                            <input type="password" name="password_confirmation" class="form-control">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-emerald fw-semibold">
                        <i class="bi bi-check2 me-1"></i> Save Profile
                    </button>
                </form>
            </div>

            <div class="card-store p-4">
                <h5 class="fw-bold mb-3 pb-2 border-bottom">Recent Orders</h5>
                @if ($recentOrders->isEmpty())
                    <p class="text-muted small mb-0">You have not placed any orders yet.</p>
                @else
                    <div class="list-group list-group-flush">
                        @foreach ($recentOrders as $order)
                            <a href="{{ route('store.account.orders.show', $order) }}"
                               class="list-group-item list-group-item-action px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold small">#{{ $order->order_number }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">
                                        {{ $order->ordered_at?->format('d M Y, h:i A') }} &bull; {{ $order->items_count }} {{ Str::plural('item', $order->items_count) }}
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold small text-success">{{ $currencySymbol }}{{ number_format((float) $order->total_amount, 2) }}</div>
                                    <span class="badge {{ $order->status_badge_class }}">{{ $order->status_label }}</span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card-store p-4 mb-4">
                <h5 class="fw-bold mb-3 pb-2 border-bottom">Saved Delivery Addresses</h5>

                @if ($addresses->isEmpty())
                    <p class="text-muted small mb-0">No saved delivery addresses yet. Add one below for faster checkout.</p>
                @else
                    <div class="vstack gap-2">
                        @foreach ($addresses as $address)
                            <div class="border rounded-3 p-3 d-flex justify-content-between align-items-start gap-2">
                                <div class="small">
                                    <div class="fw-semibold text-dark">
                                        {{ $address->label }}
                                        @if ($address->is_default)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">Default</span>
                                        @endif
                                    </div>
                                    <div>{{ $address->recipient_name }} &bull; {{ $address->phone }}</div>
                                    <div class="text-muted">{{ $address->formatted_address }}</div>
                                </div>
                                <form method="POST" action="{{ route('store.account.addresses.destroy', $address) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete address">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="card-store p-4">
                <h5 class="fw-bold mb-3 pb-2 border-bottom">Add New Address</h5>
                <form method="POST" action="{{ route('store.account.addresses.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">Label</label>
                            <input type="text" name="label" value="{{ old('label', 'Home') }}" class="form-control @error('label') is-invalid @enderror" required>
                            @error('label') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">Recipient Name</label>
                            <input type="text" name="recipient_name" value="{{ old('recipient_name', $customer->name) }}" class="form-control @error('recipient_name') is-invalid @enderror" required>
                            @error('recipient_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" class="form-control @error('phone') is-invalid @enderror" required>
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Address Line 1</label>
                            <input type="text" name="address_line_1" value="{{ old('address_line_1') }}" class="form-control @error('address_line_1') is-invalid @enderror" required>
                            @error('address_line_1') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Address Line 2 (Optional)</label>
                            <input type="text" name="address_line_2" value="{{ old('address_line_2') }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">City</label>
                            <input type="text" name="city" value="{{ old('city') }}" class="form-control @error('city') is-invalid @enderror" required>
                            @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">State</label>
                            <input type="text" name="state" value="{{ old('state') }}" class="form-control @error('state') is-invalid @enderror" required>
                            @error('state') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label small fw-semibold">Postal Code</label>
                            <input type="text" name="postal_code" value="{{ old('postal_code') }}" class="form-control @error('postal_code') is-invalid @enderror" required>
                            @error('postal_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" id="isDefaultAddress" name="is_default" value="1">
                                <label class="form-check-label small" for="isDefaultAddress">Set as default delivery address</label>
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-outline-success fw-semibold mt-3">
                        <i class="bi bi-plus-lg me-1"></i> Save Address
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
