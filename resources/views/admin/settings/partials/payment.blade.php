<div class="card card-clean p-4">
    <div class="pb-3 mb-4 border-bottom">
        <h5 class="fw-bold mb-1">Payment Gateway Settings</h5>
        <p class="text-muted small mb-0">Enable checkout payment options and manage Razorpay credentials securely.</p>
    </div>

    <div class="alert alert-success bg-success-subtle text-success border-success-subtle small d-flex align-items-start gap-2 mb-4">
        <i class="bi bi-shield-lock-fill mt-1"></i>
        <div>
            <strong>Security Notice:</strong> Payment secrets are encrypted at rest and never rendered in plain text or exposed to the customer storefront. Environment variables (<code>RAZORPAY_KEY_ID</code>, <code>RAZORPAY_KEY_SECRET</code>) take precedence when defined.
        </div>
    </div>

    <form method="POST" action="{{ route('admin.settings.payment.update') }}" novalidate autocomplete="off">
        @csrf
        @method('PUT')

        <div class="row g-3 mb-4">
            <div class="col-12 col-md-6">
                <div class="form-check form-switch p-3 border rounded-3 bg-light d-flex align-items-center justify-content-between h-100">
                    <div>
                        <label class="form-check-label fw-semibold d-block" for="codEnabled">Cash on Delivery (COD)</label>
                        <span class="small text-muted">Allow customers to pay in cash upon delivery.</span>
                    </div>
                    <input class="form-check-input fs-5 m-0" type="checkbox" role="switch"
                           id="codEnabled" name="cod_enabled" value="1"
                           {{ old('cod_enabled', $settings['cod_enabled']) ? 'checked' : '' }}>
                </div>
            </div>

            <div class="col-12 col-md-6">
                <div class="form-check form-switch p-3 border rounded-3 bg-light d-flex align-items-center justify-content-between h-100">
                    <div>
                        <label class="form-check-label fw-semibold d-block" for="razorpayEnabled">Razorpay Online Payment</label>
                        <span class="small text-muted">Accept UPI, cards, and netbanking via Razorpay.</span>
                    </div>
                    <input class="form-check-input fs-5 m-0" type="checkbox" role="switch"
                           id="razorpayEnabled" name="razorpay_enabled" value="1"
                           {{ old('razorpay_enabled', $settings['razorpay_enabled']) ? 'checked' : '' }}>
                </div>
            </div>
        </div>

        <div class="border rounded-3 p-3 bg-light">
            <h6 class="fw-bold mb-3">Razorpay Credentials (Encrypted Storage)</h6>

            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="razorpayKeyId" class="form-label fw-semibold mb-0">Razorpay Key ID</label>
                        @if ($paymentCredentials['key_id_configured'])
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                Configured ({{ $paymentCredentials['key_id_masked'] }})
                            </span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border">Not Set</span>
                        @endif
                    </div>
                    <input type="password" id="razorpayKeyId" name="razorpay_key_id"
                           value=""
                           autocomplete="new-password"
                           placeholder="{{ $paymentCredentials['key_id_configured'] ? 'Leave blank to keep existing Key ID' : 'Enter new Razorpay Key ID' }}"
                           class="form-control @error('razorpay_key_id') is-invalid @enderror">
                    @error('razorpay_key_id') <div class="invalid-feedback">{{ $message }}</div> @enderror

                    @if ($paymentCredentials['key_id_source'] === 'encrypted_db')
                        <div class="form-check small mt-2">
                            <input class="form-check-input" type="checkbox" name="clear_razorpay_key_id" value="1" id="clearKeyId">
                            <label class="form-check-label text-danger" for="clearKeyId">Clear stored Key ID</label>
                        </div>
                    @endif
                </div>

                <div class="col-12 col-md-6">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="razorpayKeySecret" class="form-label fw-semibold mb-0">Razorpay Key Secret</label>
                        @if ($paymentCredentials['key_secret_configured'])
                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                Configured ({{ $paymentCredentials['key_secret_masked'] }})
                            </span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border">Not Set</span>
                        @endif
                    </div>
                    <input type="password" id="razorpayKeySecret" name="razorpay_key_secret"
                           value=""
                           autocomplete="new-password"
                           placeholder="{{ $paymentCredentials['key_secret_configured'] ? 'Leave blank to keep existing Secret' : 'Enter new Razorpay Key Secret' }}"
                           class="form-control @error('razorpay_key_secret') is-invalid @enderror">
                    @error('razorpay_key_secret') <div class="invalid-feedback">{{ $message }}</div> @enderror

                    @if ($paymentCredentials['key_secret_source'] === 'encrypted_db')
                        <div class="form-check small mt-2">
                            <input class="form-check-input" type="checkbox" name="clear_razorpay_key_secret" value="1" id="clearKeySecret">
                            <label class="form-check-label text-danger" for="clearKeySecret">Clear stored Key Secret</label>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top d-flex justify-content-end">
            <button type="submit" class="btn btn-emerald fw-semibold px-4">
                <i class="bi bi-check2-circle me-1"></i> Save Payment Settings
            </button>
        </div>
    </form>
</div>
