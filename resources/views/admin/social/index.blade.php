@extends('layouts.admin')
@section('title', 'Social Share Config')
@section('workspaceTitle', 'Social Share Config')
@section('content')
<section class="admin-card p-3 p-lg-4">
    <h1 class="h4">Social Share Config</h1>
    @include('admin.social.nav')
    <p>{{ $transport->isolated() ? 'Isolated provider fixtures. No live connections or external posts.' : 'Destinations require an approved provider application and verified permissions.' }}</p>

    @if ($choices)
        <form method="POST" action="{{ route('admin.social.confirm') }}" class="border rounded p-3 mb-3">
            @csrf
            <label class="form-label" for="social-choice">Authorized destination</label>
            <select class="form-select mb-2" id="social-choice" name="destination" required>
                @foreach ($choices as $id => $name)<option value="{{ $id }}">{{ $name }} (#{{ $id }})</option>@endforeach
            </select>
            <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required> Link this destination with posting disabled</label>
            <button class="btn btn-admin-red" type="submit">Confirm destination</button>
        </form>
    @endif

    <div class="d-flex flex-wrap gap-3 mb-3">
        @foreach ($registry->oauthPlatforms() as $provider)
            <form method="POST" action="{{ route('admin.social.connect', $provider) }}" class="border rounded p-3">
                @csrf
                <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required> Authorize an owned destination</label>
                <button class="btn btn-outline-dark" type="submit" @disabled(! $transport->enabled($provider))>Connect {{ $platforms[$provider] }}</button>
                @unless ($transport->enabled($provider))<p class="small mb-0 mt-2">Provider access disabled</p>@endunless
            </form>
        @endforeach
    </div>

    <details class="border rounded p-3 mb-3">
        <summary>Verify Telegram channel</summary>
        <form method="POST" action="{{ route('admin.social.telegram') }}" class="mt-2">
            @csrf
            <label for="telegram-destination" class="form-label">Channel username or numeric ID</label>
            <input id="telegram-destination" name="destination" class="form-control mb-2" maxlength="33" required>
            <label for="telegram-token" class="form-label">Bot token</label>
            <input id="telegram-token" name="bot_token" class="form-control mb-2" type="password" autocomplete="new-password" maxlength="125" required>
            <label class="form-check mb-2"><input class="form-check-input" type="checkbox" name="confirm" value="yes" required> Verify the channel and its posting permission</label>
            <button class="btn btn-outline-dark" type="submit" @disabled(! $transport->enabled('telegram'))>Verify and link Telegram</button>
        </form>
    </details>

    <h2 class="h5">Linked destinations</h2>
    @forelse ($accounts as $account)
        <details class="border rounded p-3 mb-2">
            <summary class="text-break">{{ $platforms[$account->platform] ?? $account->platform }} · {{ $account->account_name }} · {{ str_replace('_', ' ', $account->permission_state) }}{{ $account->credential_expires_at?->isPast() ? ' (expired)' : '' }} · Posting {{ $account->is_active ? 'enabled' : 'disabled' }}{{ $account->is_simulated ? ' · fixture' : '' }}</summary>
            <p class="text-break mt-2">Destination {{ $account->remote_account_key }} · Verified {{ $account->verified_at?->toIso8601String() ?? 'not verified' }} · Known expiry {{ $account->credential_expires_at?->toIso8601String() ?? 'not reported' }}</p>
            <p class="text-break">Permissions: {{ implode(', ', $account->permissions_json ?? []) }}</p>
            <form method="POST" action="{{ route('admin.social.accounts.action', [$account, 'configure']) }}">
                @csrf
                <input type="hidden" name="version" value="{{ $account->authorization_version }}">
                <input type="hidden" name="enabled" value="0">
                <label class="form-check mb-2"><input type="checkbox" class="form-check-input" name="enabled" value="1" @checked($account->is_active)> Enable for new publication events</label>
                <label for="social-locale-{{ $account->id }}" class="form-label">Post language</label>
                <select id="social-locale-{{ $account->id }}" name="locale" class="form-select mb-2" required>
                    @foreach ($locales as $locale)<option value="{{ $locale->code }}" @selected(($account->distribution_json['locale'] ?? 'en') === $locale->code)>{{ $locale->native_name }}</option>@endforeach
                </select>
                @if ($registry->supportsImage($account->platform))
                    @if ($registry->requiresImage($account->platform))
                        <p class="small">An approved public image is required for this destination.</p>
                    @else
                        <label class="form-check mb-2"><input type="checkbox" class="form-check-input" name="image" value="1" @checked($account->distribution_json['image'] ?? false)> Require approved public image</label>
                    @endif
                @endif
                <label class="form-check mb-2"><input type="checkbox" class="form-check-input" name="confirm" value="yes" required> Apply this destination configuration</label>
                <button class="btn btn-outline-dark mb-3" type="submit">Save destination</button>
            </form>
            <div class="d-flex flex-wrap gap-3">
                @foreach (['verify' => 'Verify permissions', 'refresh' => 'Refresh credential', 'disconnect' => 'Disconnect locally', 'revoke' => 'Revoke X grant'] as $action => $label)
                    @if (($action === 'refresh' && ! $registry->supportsRefresh($account->platform)) || ($action === 'revoke' && $account->platform !== 'x')) @continue @endif
                    @if ($account->permission_state === 'disconnected' || $account->permission_state === 'revoked') @continue @endif
                    <form method="POST" action="{{ route('admin.social.accounts.action', [$account, $action]) }}">
                        @csrf
                        <input type="hidden" name="version" value="{{ $account->authorization_version }}">
                        <label class="form-check mb-1"><input type="checkbox" class="form-check-input" name="confirm" value="yes" required> Confirm {{ strtolower($label) }}</label>
                        <button type="submit" class="btn btn-outline-dark" @disabled($action !== 'disconnect' && ! $transport->enabled($account->platform))>{{ $label }}</button>
                    </form>
                @endforeach
            </div>
        </details>
    @empty
        <p>No destinations linked.</p>
    @endforelse
    {{ $accounts->links() }}
</section>
@endsection
