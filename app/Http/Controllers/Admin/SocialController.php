<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SocialDeliveryStatus;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Locale;
use App\Models\SocialAccount;
use App\Models\SocialDelivery;
use App\Services\Social\SocialAccounts;
use App\Services\Social\SocialConfiguration;
use App\Services\Social\SocialDistribution;
use App\Services\Social\SocialFailure;
use App\Services\Social\SocialOAuth;
use App\Services\Social\SocialRegistry;
use App\Services\Social\SocialTransport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class SocialController extends Controller
{
    public function __construct(
        private SocialConfiguration $configuration,
        private SocialAccounts $accounts,
        private SocialOAuth $oauth,
        private SocialRegistry $registry,
        private SocialTransport $transport,
    ) {}

    public function index(Request $request)
    {
        return view('admin.social.index', [
            'accounts' => SocialAccount::orderBy('platform')->orderBy('account_name')->paginate(20),
            'choices' => $this->oauth->choices($request),
            'platforms' => $this->registry->platforms(),
            'registry' => $this->registry,
            'locales' => Locale::where('is_active', true)->orderBy('code')->get(),
            'transport' => $this->transport,
        ]);
    }

    public function settings()
    {
        return view('admin.social.settings', [
            'settings' => $this->configuration->current(), 'platforms' => $this->registry->platforms(),
            'locales' => Locale::where('is_active', true)->orderBy('code')->get(),
            'categories' => Category::where('is_active', true)->orderBy('default_name')->get(),
            'transport' => $this->transport,
        ]);
    }

    public function saveSettings(Request $request)
    {
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:0'], 'enabled' => ['required', 'boolean'],
            'platforms' => ['array', 'max:'.count($this->registry->platforms())], 'platforms.*' => ['distinct', Rule::in(array_keys($this->registry->platforms()))],
            'categories' => ['array', 'max:100'], 'categories.*' => ['integer', 'distinct', Rule::exists('categories', 'id')->where('is_active', true)],
            'locales' => ['array', 'max:20'], 'locales.*' => ['distinct', Rule::exists('locales', 'code')->where('is_active', true)],
            'delay_minutes' => ['required', 'integer', 'between:0,1440'],
            'daily_limit' => ['required', 'integer', 'between:0,10000'],
            'account_daily_limit' => ['required', 'integer', 'between:0,10000', 'lte:daily_limit'],
            'max_concurrent' => ['required', 'integer', 'between:0,20'],
            'timezone' => ['required', 'timezone:all'],
            'window_start' => ['nullable', 'required_with:window_end', 'date_format:H:i', 'different:window_end'],
            'window_end' => ['nullable', 'required_with:window_start', 'date_format:H:i'],
            'confirm' => ['required', 'accepted'],
        ]);
        $this->configuration->save($data + ['platforms' => [], 'categories' => [], 'locales' => [], 'window_start' => null, 'window_end' => null], $request->user());

        return back()->with('status', 'Social distribution settings saved.');
    }

    public function connect(Request $request, string $provider)
    {
        $request->validate(['confirm' => ['required', 'accepted']]);

        return redirect()->away($this->oauth->begin($provider, $request), 303, ['Referrer-Policy' => 'no-referrer']);
    }

    public function callback(Request $request, string $provider)
    {
        try {
            $this->oauth->callback($provider, $request);
        } catch (SocialFailure $error) {
            return redirect()->route('admin.social.index')->withErrors(['social' => $error->getMessage()])->header('Referrer-Policy', 'no-referrer');
        }

        return redirect()->route('admin.social.index')->with('status', 'Confirm the authorized destination. Posting starts disabled.')->header('Referrer-Policy', 'no-referrer');
    }

    public function confirm(Request $request)
    {
        $data = $request->validate(['destination' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,64}$/D'], 'confirm' => ['required', 'accepted']]);
        $this->oauth->confirm($data['destination'], $request);

        return redirect()->route('admin.social.index')->with('status', 'Destination verified. Posting is disabled.');
    }

    public function telegram(Request $request)
    {
        $data = $request->validate([
            'bot_token' => ['required', 'string', 'regex:/^[0-9]{4,20}:[A-Za-z0-9_-]{20,100}$/D'],
            'destination' => ['required', 'string', 'regex:/^(?:-[0-9]{5,19}|@[A-Za-z][A-Za-z0-9_]{4,31})$/D'],
            'confirm' => ['required', 'accepted'],
        ]);
        $this->accounts->link('telegram', ['bot_token' => $data['bot_token']], $data['destination'], $request->user());

        return back()->with('status', 'Channel verified. Posting is disabled.');
    }

    public function accountAction(Request $request, SocialAccount $account, string $action)
    {
        $rules = ['version' => ['required', 'integer', 'min:0'], 'confirm' => ['required', 'accepted']];
        if ($action === 'configure') {
            $rules += ['enabled' => ['required', 'boolean'], 'locale' => ['required', Rule::exists('locales', 'code')->where('is_active', true)], 'image' => ['nullable', 'boolean']];
        }
        $data = $request->validate($rules);
        $version = (int) $data['version'];
        match ($action) {
            'configure' => $this->accounts->configure($account->id, $data, $request->user()),
            'verify' => $this->accounts->reverify($account->id, $version, $request->user()),
            'refresh' => $this->accounts->refresh($account->id, $version, $request->user()),
            'disconnect', 'revoke' => $this->accounts->disconnect($account->id, $version, $action === 'revoke', $request->user()),
        };

        return back()->with('status', 'Destination updated. See the current authorization status.');
    }

    public function deliveries(Request $request)
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(SocialDeliveryStatus::class)], 'platform' => ['nullable', Rule::in(array_keys($this->registry->platforms()))],
            'date' => ['nullable', 'date_format:Y-m-d'], 'article' => ['nullable', 'integer', 'min:1'],
        ]);
        $rows = SocialDelivery::with(['publicationEvent', 'socialAccount'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['platform'] ?? null, fn ($query, $platform) => $query->whereHas('socialAccount', fn ($accounts) => $accounts->where('platform', $platform)))
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->whereDate('created_at', $date))
            ->when($filters['article'] ?? null, fn ($query, $article) => $query->whereHas('publicationEvent', fn ($events) => $events->where('article_id', $article)))
            ->latest('id')->paginate(25)->withQueryString();

        return view('admin.social.deliveries', ['deliveries' => $rows, 'platforms' => $this->registry->platforms(), 'states' => SocialDeliveryStatus::cases(), 'filters' => $filters]);
    }

    public function delivery(SocialDelivery $delivery)
    {
        $delivery->load(['publicationEvent', 'socialAccount', 'attempts']);

        return view('admin.social.delivery', compact('delivery'));
    }

    public function deliveryAction(Request $request, SocialDelivery $delivery, string $action, SocialDistribution $distribution)
    {
        $rules = ['confirm' => ['required', 'accepted']];
        if ($action === 'reconcile') {
            $rules += [
                'reference' => ['nullable', 'string', 'regex:/^[0-9]{1,22}$/D'],
                'notes' => ['required', 'string', 'max:500', 'not_regex:/[<>]|https?:|token|secret/i'],
            ];
        }
        $data = $request->validate($rules);
        $distribution->operate($delivery->id, $action, $request->user(), $data['reference'] ?? null, $data['notes'] ?? null);

        return back()->with('status', 'Delivery action recorded. See the current status.');
    }
}
