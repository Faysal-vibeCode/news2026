@php
    $claude = $providers->get('anthropic');
    $openai = $providers->get('openai');
    $oauth = app(\App\Services\Ai\ClaudeOAuth::class);
    $readyToLink = $oauth->available() && app(\App\Services\Ai\AiTransport::class)->allowed();
@endphp
<div class="ai-sso-provider">
    <h2>Claude organization</h2>
    @if ($claude && $oauth->usesOAuth($claude) && $claude->getRawOriginal('encrypted_credentials'))
        <a class="btn btn-outline-dark" href="{{ route('admin.ai.providers.edit', $claude) }}">Manage linked organization</a>
    @elseif ($claude && $oauth->usesOAuth($claude) && $readyToLink)
        <form method="POST" action="{{ route('admin.ai.claude.link', $claude) }}" data-single-submit>
            @csrf
            <input type="hidden" name="version" value="{{ $claude->lock_version }}">
            <input type="hidden" name="confirm" value="yes">
            <button class="btn btn-admin-red" type="submit">Link Claude organization</button>
        </form>
        <p>Text API usage is billed to the Claude organization you approve.</p>
    @elseif ($readyToLink)
        <a class="btn btn-outline-dark" href="{{ $claude ? route('admin.ai.providers.edit', $claude) : route('admin.ai.providers.create', ['provider' => 'anthropic', 'auth' => 'claude_oauth']) }}">Configure Claude sign-in</a>
        <p>Select Claude organization sign-in and save the provider to link it.</p>
    @else
        <p>Requires a Claude OAuth app, a user profile, host identity credentials, and enabled live requests.</p>
    @endif
</div>
<div class="ai-sso-provider">
    <h2>OpenAI / ChatGPT</h2>
    <p>Personal ChatGPT plan access for a hosted app requires OpenAI partner approval. OpenAI project workload identity is available in provider settings.</p>
    <a href="{{ $openai ? route('admin.ai.providers.edit', $openai) : route('admin.ai.providers.create', ['provider' => 'openai']) }}">Configure OpenAI</a>
</div>
<div class="ai-sso-provider">
    <h2>Grok, Gemini and Perplexity</h2>
    <p>Connect these providers with a developer API key.</p>
    <a href="{{ route('admin.ai.providers.index', ['tab' => 'keys']) }}">Open API Key setup</a>
</div>
