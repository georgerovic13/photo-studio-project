@extends(auth()->user()->isAdmin() ? 'layouts.admin' : 'layouts.client')

@section('title', 'Account security · Lumen Studio')
@section('topbar', 'Account security')

@section('content')
    <div class="container-wide">
        <div class="page-heading">
            <div>
                <div class="eyebrow mb-2">Your account</div>
                <h1>Account security</h1>
                <p>Manage sign-in verification and passkeys for {{ $user->email }}.</p>
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-info" role="status">{{ session('status') }}</div>
        @endif
        <div class="alert alert-danger" role="alert" data-security-error hidden></div>
        <div class="alert alert-danger" role="alert" data-passkey-error hidden></div>
        <div class="alert alert-success" role="status" data-security-success hidden></div>

        <div class="row g-4">
            <div class="col-lg-6">
                <section class="surface surface-pad h-100">
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <span class="avatar"><i class="bi bi-shield-check"></i></span>
                        <div>
                            <h2 class="h5 mb-1">Two-factor authentication</h2>
                            <p class="small text-muted-ink mb-0">Use an authenticator app for an extra sign-in check.</p>
                        </div>
                    </div>

                    @if ($user->two_factor_confirmed_at)
                        <div class="alert alert-success" role="status">Two-factor authentication is enabled.</div>

                        <button class="btn btn-outline-ink btn-sm mb-3" type="button" data-recovery-codes data-recovery-codes-url="{{ route('two-factor.recovery-codes') }}">
                            <i class="bi bi-key"></i> Show recovery codes
                        </button>
                        <ul class="list-unstyled d-flex flex-wrap gap-2 mb-3" data-recovery-code-list hidden></ul>

                        <form method="POST" action="{{ route('two-factor.regenerate-recovery-codes') }}" data-confirm="Generate new recovery codes? Your current recovery codes will stop working." data-confirm-title="Regenerate recovery codes" data-confirm-button="Regenerate codes" data-confirm-variant="warning" data-loading class="mb-2">
                            @csrf
                            <button class="btn btn-outline-ink btn-sm" type="submit" data-loading-label="Generating…">
                                <i class="bi bi-arrow-repeat"></i> Regenerate recovery codes
                            </button>
                        </form>

                        <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="Turn off two-factor authentication for this account?" data-confirm-title="Disable two-factor authentication" data-confirm-button="Disable 2FA" data-confirm-variant="danger" data-loading>
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm" type="submit" data-loading-label="Disabling…">
                                <i class="bi bi-shield-x"></i> Disable 2FA
                            </button>
                        </form>
                    @elseif ($user->two_factor_secret)
                        <p class="small">Finish setup by scanning the QR code with your authenticator app, then enter its six-digit code.</p>

                        <div data-two-factor-setup data-qr-url="{{ route('two-factor.qr-code') }}" data-secret-url="{{ route('two-factor.secret-key') }}">
                            <button class="btn btn-outline-ink btn-sm mb-3" type="button" data-show-two-factor-setup>
                                <i class="bi bi-qr-code"></i> Show setup QR code
                            </button>

                            <div data-two-factor-setup-details hidden>
                                <div class="text-center mb-3">
                                    <img class="img-fluid bg-white p-2 rounded" data-two-factor-qr alt="Two-factor setup QR code">
                                </div>
                                <p class="small mb-1">Or enter this key manually:</p>
                                <code class="d-inline-block mb-3 user-select-all" data-two-factor-secret></code>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('two-factor.confirm') }}" data-loading>
                            @csrf
                            <label class="form-label" for="two_factor_code">Authentication code</label>
                            <div class="input-group">
                                <input class="form-control @error('code') is-invalid @enderror" id="two_factor_code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required>
                                <button class="btn btn-primary" type="submit" data-loading-label="Confirming…">Confirm setup</button>
                            </div>
                            @error('code') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                        </form>
                    @else
                        <p class="small">Add a time-based code from an authenticator app to your sign-in process.</p>
                        <form method="POST" action="{{ route('two-factor.enable') }}" data-loading>
                            @csrf
                            <button class="btn btn-primary btn-sm" type="submit" data-loading-label="Starting setup…">
                                <i class="bi bi-shield-plus"></i> Enable 2FA
                            </button>
                        </form>
                    @endif
                </section>
            </div>

            <div class="col-lg-6">
                <section class="surface surface-pad h-100">
                    <div class="d-flex align-items-start gap-3 mb-3">
                        <span class="avatar"><i class="bi bi-fingerprint"></i></span>
                        <div>
                            <h2 class="h5 mb-1">Passkeys</h2>
                            <p class="small text-muted-ink mb-0">Sign in with a device or password manager instead of typing your password.</p>
                        </div>
                    </div>

                    @if ($user->passkeys->isEmpty())
                        <p class="small">No passkeys have been added to this account.</p>
                    @else
                        <div class="list-group list-group-flush mb-3">
                            @foreach ($user->passkeys as $passkey)
                                <div class="list-group-item px-0 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <div>
                                        <div class="fw-semibold">{{ $passkey->name }}</div>
                                        <div class="small text-muted-ink">
                                            Added {{ $passkey->created_at->format('M j, Y') }}
                                            @if ($passkey->last_used_at)
                                                · Last used {{ $passkey->last_used_at->diffForHumans() }}
                                            @endif
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('passkey.destroy', $passkey) }}" data-confirm="Remove the passkey &quot;{{ $passkey->name }}&quot;? It will no longer be able to sign in." data-confirm-title="Remove passkey" data-confirm-button="Remove passkey" data-confirm-variant="danger" data-loading>
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-outline-danger btn-sm" type="submit" data-loading-label="Removing…">
                                            <i class="bi bi-trash"></i> Remove
                                        </button>
                                    </form>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="row g-2 align-items-end">
                        <div class="col">
                            <label class="form-label" for="passkey_name">Passkey name</label>
                            <input class="form-control" id="passkey_name" type="text" maxlength="255" placeholder="e.g. MacBook or phone" data-passkey-name>
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-primary" type="button" data-passkey-register>
                                <i class="bi bi-plus-lg"></i> Add passkey
                            </button>
                        </div>
                    </div>
                    <p class="small text-muted-ink mt-2 mb-0">A recent password confirmation is required to add or remove a passkey.</p>
                    <p class="small text-muted-ink mt-2 mb-0" data-passkey-unsupported hidden>Passkeys are not supported in this browser.</p>
                </section>
            </div>
        </div>
    </div>
@endsection
