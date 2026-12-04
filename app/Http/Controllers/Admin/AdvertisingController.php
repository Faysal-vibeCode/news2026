<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\DomainConflictException;
use App\Http\Controllers\Controller;
use App\Models\AdConfiguration;
use App\Models\AdSenseConnection;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Locale;
use App\Models\Media;
use App\Models\Setting;
use App\Services\Advertising\AdEditorialReview;
use App\Services\Advertising\AdRegistry;
use App\Services\Advertising\AdSettings;
use App\Services\AuditLogService;
use App\Support\PublicMediaPresenter;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AdvertisingController extends Controller
{
    public function __construct(private AdRegistry $registry, private AdSettings $settings, private AuditLogService $audit) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'provider' => ['nullable', Rule::in(array_keys(AdRegistry::PROVIDERS))],
            'placement' => ['nullable', Rule::in(array_keys(AdRegistry::PLACEMENTS))],
            'status' => ['nullable', Rule::in(['on', 'off', 'archived'])],
        ]);
        $query = AdConfiguration::with('placement')->latest('id');
        if (! empty($filters['provider'])) {
            $query->where('provider_key', $filters['provider']);
        }
        if (! empty($filters['placement'])) {
            $query->whereRelation('placement', 'placement_key', $filters['placement']);
        }
        if (($filters['status'] ?? null) === 'archived') {
            $query->whereNotNull('archived_at');
        } elseif (! empty($filters['status'])) {
            $query->whereNull('archived_at')->where('is_active', $filters['status'] === 'on');
        }

        return view('admin.advertising.index', ['ads' => $query->paginate(20)->appends($filters), 'filters' => $filters]);
    }

    public function form(?string $ad = null)
    {
        $ad = $ad === null ? new AdConfiguration : AdConfiguration::findOrFail($ad);

        return view('admin.advertising.form', [
            'ad' => $ad, 'placements' => $this->settings->placements()->get(),
            'categories' => Category::where('is_active', true)->orderBy('default_name')->get(['id', 'default_name']),
            'locales' => Locale::where('is_active', true)->orderBy('code')->pluck('code'),
            'creative' => $ad->creative,
            'publisher' => $this->settings->publisher($this->settings->read()),
        ]);
    }

    public function preview(string $ad)
    {
        $ad = AdConfiguration::findOrFail($ad);
        $publisher = $ad->safe_config_json['publisher'] ?? '';
        $unit = $ad->slot_identifier ?? '';
        $creative = $ad->creative;

        return view('admin.advertising.preview', [
            'ad' => $ad, 'creative' => $creative,
            'image' => $this->settings->isolated() && $this->registry->eligibleCreative($creative) ? PublicMediaPresenter::publicUrl($creative) : null,
            'snippet' => $ad->provider_key === 'adsense' && is_string($publisher) && preg_match(AdRegistry::PUBLISHER_PATTERN, $publisher)
                && preg_match(AdRegistry::UNIT_PATTERN, $unit) ? $this->registry->snippet($publisher, $unit) : null,
        ]);
    }

    public function save(Request $request, ?string $ad = null)
    {
        $ad = $ad === null ? null : AdConfiguration::findOrFail($ad);
        $placements = $this->settings->placements()->pluck('placement_key', 'id');
        $valid = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'provider_key' => ['required', Rule::in(array_keys(AdRegistry::PROVIDERS))],
            'ad_placement_id' => ['required', 'integer', Rule::in($placements->keys()->all())],
            'device_visibility' => ['required', Rule::in(['all', ...AdRegistry::DEVICES])],
            'priority' => ['required', 'integer', 'between:0,1000'],
            'pages' => ['required', 'array', 'min:1', 'max:4'],
            'pages.*' => ['required', 'distinct', Rule::in(array_keys(AdRegistry::PAGES))],
            'locale' => ['nullable', Rule::exists('locales', 'code')->where('is_active', true)],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'starts_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:1970-01-02T00:00', 'before:2038-01-19T00:00'],
            'ends_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after_or_equal:1970-01-02T00:00', 'before:2038-01-19T00:00'],
            'is_active' => ['required', 'boolean'],
            'creative_media_id' => ['exclude_unless:provider_key,direct', 'required', 'integer'],
            'sponsor' => ['exclude_unless:provider_key,direct', 'required', 'string', 'max:100'],
            'destination' => ['exclude_unless:provider_key,direct', 'required', 'string', 'max:1000'],
            'unit' => ['exclude_unless:provider_key,adsense', 'nullable', 'required_without:snippet', 'string', 'regex:'.AdRegistry::UNIT_PATTERN],
            'snippet' => ['exclude_unless:provider_key,adsense', 'nullable', 'string', 'max:3000'],
            'lock_version' => [Rule::requiredIf($ad !== null), 'nullable', 'integer', 'min:0'],
            'format' => ['prohibited'],
            'frequency_cap_minutes' => ['prohibited'],
        ]);
        $key = $placements[(int) $valid['ad_placement_id']];
        if (str_ends_with($key, '_sidebar_banner') && ! in_array($valid['device_visibility'], ['all', 'desktop'], true)) {
            throw ValidationException::withMessages(['device_visibility' => 'Sidebars are available on wide desktop screens only.']);
        }
        if ($key === 'in_content_banner' && array_diff($valid['pages'], ['news.show', 'blog.show'])) {
            throw ValidationException::withMessages(['pages' => 'Inside-article placements require news or blog pages.']);
        }
        if (isset($valid['category_id']) && in_array('home', $valid['pages'], true)) {
            throw ValidationException::withMessages(['category_id' => 'Remove the homepage target to restrict this campaign to a category.']);
        }
        $start = $this->instant($valid['starts_at'] ?? null);
        $end = $this->instant($valid['ends_at'] ?? null);
        if ($start && $end && $end->lessThanOrEqualTo($start)) {
            throw ValidationException::withMessages(['ends_at' => 'End time must be later than the start time.']);
        }
        $config = [
            'pages' => $valid['pages'],
            ...isset($valid['locale']) ? ['locale' => $valid['locale']] : [],
            ...isset($valid['category_id']) ? ['category_id' => (int) $valid['category_id']] : [],
        ];
        $stored = DB::transaction(function () use ($request, $ad, $valid, $config, $start, $end) {
            $stored = $ad ? AdConfiguration::whereKey($ad->id)->lockForUpdate()->firstOrFail() : new AdConfiguration;
            if ($ad && ($stored->archived_at || $stored->lock_version !== (int) $valid['lock_version'])) {
                throw new DomainConflictException('This configuration changed or was archived. Reload it before editing.');
            }
            $media = $publisher = $unit = null;
            if ($valid['provider_key'] === 'direct') {
                $media = Media::whereKey($valid['creative_media_id'])->lockForUpdate()->first();
                if (! $this->registry->eligibleCreative($media)) {
                    throw ValidationException::withMessages(['creative_media_id' => 'Select a ready, public, rights-cleared JPEG, PNG or WebP with alt text and eligible dimensions.']);
                }
                if (! $this->registry->safeDestination($valid['destination'])) {
                    throw ValidationException::withMessages(['destination' => 'Enter a public HTTPS destination without user information or a custom port.']);
                }
                $config += ['sponsor' => $valid['sponsor'], 'destination' => $valid['destination']];
            } else {
                $publisher = $this->settings->publisher($this->settings->read());
                $unit = $valid['unit'] ?? null;
                if (! empty($valid['snippet'])) {
                    $import = $this->registry->import($valid['snippet']);
                    if ($import['publisher'] !== $publisher || ($unit !== null && $unit !== $import['unit'])) {
                        throw ValidationException::withMessages(['snippet' => 'The snippet must match the configured publisher and entered unit.']);
                    }
                    $unit = $import['unit'];
                }
                if ($publisher === null) {
                    throw ValidationException::withMessages(['unit' => 'Save a valid Google publisher in Advertising controls first.']);
                }
                $config += ['publisher' => $publisher, 'format' => 'responsive_display'];
            }
            $stored->fill([
                'name' => $valid['name'], 'provider_key' => $valid['provider_key'],
                'ad_placement_id' => $valid['ad_placement_id'], 'priority' => $valid['priority'],
                'device_visibility' => $valid['device_visibility'], 'is_active' => $valid['is_active'],
                'starts_at' => $start, 'ends_at' => $end, 'safe_config_json' => $config,
                'slot_identifier' => $unit, 'creative_media_id' => $media?->id,
                'frequency_cap_minutes' => null, 'updated_by' => $request->user()->id,
                'lock_version' => (int) $stored->lock_version + 1,
            ])->save();
            $this->audit->record($ad ? 'ads.updated' : 'ads.created', 'ad_configuration', $stored->id, [
                'active' => $stored->is_active, 'provider' => $stored->provider_key,
                'placement_id' => $stored->ad_placement_id, 'version' => $stored->lock_version,
                'changed_fields' => array_keys($stored->getChanges()),
            ], $request->user()->id);

            return $stored;
        }, 3);

        return to_route('admin.ads.edit', $stored)->with('status', 'Advertisement saved.');
    }

    public function archive(Request $request, string $ad)
    {
        $valid = $request->validate(['confirm' => ['accepted'], 'lock_version' => ['required', 'integer']]);
        DB::transaction(function () use ($request, $ad, $valid): void {
            $stored = AdConfiguration::whereKey($ad)->lockForUpdate()->firstOrFail();
            if ($stored->lock_version !== (int) $valid['lock_version'] || $stored->archived_at) {
                throw new DomainConflictException('This configuration changed. Reload it before archiving.');
            }
            $stored->update(['is_active' => false, 'archived_at' => now(), 'lock_version' => $stored->lock_version + 1, 'updated_by' => $request->user()->id]);
            $this->audit->record('ads.archived', 'ad_configuration', $stored->id, [], $request->user()->id);
        }, 3);

        return to_route('admin.ads.index')->with('status', 'Advertisement archived.');
    }

    public function controls()
    {
        return view('admin.advertising.controls', [
            'controls' => $this->settings->read(), 'placements' => $this->settings->placements()->get(),
            'fixtureMode' => $this->settings->isolated(),
            'directServing' => $this->settings->permitted('direct_serving'),
            'sellerPublication' => $this->settings->permitted('seller_publication'),
            'siteVerification' => $this->settings->permitted('site_verification'),
        ]);
    }

    public function saveControls(Request $request)
    {
        $valid = $request->validate([
            'version' => ['required', 'integer', 'min:0'],
            'master' => ['required', 'boolean'],
            'direct' => ['required', 'boolean'],
            'adsense' => ['required', 'boolean'],
            'catalog_approved' => ['required', 'boolean'],
            'publisher' => ['nullable', 'string', 'regex:'.AdRegistry::PUBLISHER_PATTERN],
            'seller_authorized' => ['required', 'boolean'],
            'verification_authorized' => ['required', 'boolean'],
            'confirm_publisher' => ['sometimes', 'accepted'],
            'placements' => ['present', 'array', 'size:'.count(AdRegistry::PLACEMENTS)],
            'placements.*' => ['required', 'boolean'],
        ]);
        if (array_diff_key($valid['placements'], AdRegistry::PLACEMENTS)) {
            throw ValidationException::withMessages(['placements' => 'Use the registered banner placements.']);
        }
        $controls = ['publisher' => $valid['publisher'] ?? null, 'version' => (int) $valid['version'] + 1];
        foreach (['master', 'direct', 'adsense', 'catalog_approved', 'seller_authorized', 'verification_authorized'] as $key) {
            $controls[$key] = (bool) $valid[$key];
        }
        if (($controls['seller_authorized'] || $controls['verification_authorized']) && $controls['publisher'] === null) {
            throw ValidationException::withMessages(['publisher' => 'A publisher is required for seller or verification records.']);
        }
        DB::transaction(function () use ($controls, $valid, $request): void {
            $identity = ['key' => AdSettings::KEY, 'scope_key' => 'global'];
            DB::table('settings')->insertOrIgnore($identity + [
                'group' => 'advertising', 'value_type' => 'json', 'is_public' => false, 'is_sensitive' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $setting = Setting::where($identity)->lockForUpdate()->firstOrFail();
            $before = $this->settings->decode($setting->value);
            if ($before['version'] !== (int) $valid['version']) {
                throw new DomainConflictException('Advertising controls changed. Reload before saving.');
            }
            if (($controls['seller_authorized'] || $controls['verification_authorized'])
                && ($before['publisher'] !== $controls['publisher']
                    || ($controls['seller_authorized'] && ! $before['seller_authorized'])
                    || ($controls['verification_authorized'] && ! $before['verification_authorized']))
                && empty($valid['confirm_publisher'])) {
                throw ValidationException::withMessages(['confirm_publisher' => 'Confirm authorization for this publisher before saving seller or verification records.']);
            }
            $setting->update(['value' => json_encode($controls, JSON_THROW_ON_ERROR), 'updated_by' => $request->user()->id, 'is_public' => false]);
            foreach ($valid['placements'] as $key => $active) {
                $this->settings->placements()->where('placement_key', $key)->update(['is_active' => (bool) $active]);
            }
            $this->audit->record('ads.controls_updated', 'advertising', null, [
                'master' => $controls['master'], 'direct' => $controls['direct'], 'adsense' => $controls['adsense'],
                'catalog_approved' => $controls['catalog_approved'], 'placements' => $valid['placements'],
                'publisher_changed' => $before['publisher'] !== $controls['publisher'],
                'seller_authorized' => $controls['seller_authorized'], 'verification_authorized' => $controls['verification_authorized'],
            ], $request->user()->id);
        }, 3);

        return to_route('admin.ads.controls')->with('status', 'Advertising controls saved.');
    }

    public function reviewForm(Request $request, AdEditorialReview $review)
    {
        $id = $request->validate(['article_id' => ['nullable', 'integer', 'min:1']])['article_id'] ?? null;
        $article = $id === null ? null : Article::publiclyVisible()->with('translations')->findOrFail($id);
        $fingerprint = $article ? $review->fingerprint($article) : null;

        return view('admin.advertising.review', compact('article', 'fingerprint'));
    }

    public function review(Request $request, string $article, AdEditorialReview $review)
    {
        $valid = $request->validate([
            'choice' => ['required', Rule::in(['allow', 'hold'])],
            'fingerprint' => ['required', 'regex:/\A[a-f0-9]{64}\z/'],
        ]);
        DB::transaction(function () use ($request, $article, $review, $valid): void {
            $current = Article::publiclyVisible()->whereKey($article)->lockForUpdate()->firstOrFail();
            $fingerprint = $review->fingerprint($current);
            if (! hash_equals($fingerprint, $valid['fingerprint'])) {
                throw new DomainConflictException('The article changed after review. Reload its current public copy.');
            }
            $current->advertising_review_hash = $valid['choice'] === 'allow' ? $fingerprint : null;
            $current->save();
            $this->audit->record('ads.article_reviewed', 'article', $current->id, ['choice' => $valid['choice']], $request->user()->id);
        }, 3);

        return to_route('admin.ads.review', ['article_id' => $article])->with('status', 'Article advertising review saved.');
    }

    public function reports(Request $request)
    {
        return view('admin.advertising.reports', [
            'reportingConnected' => Schema::hasTable('adsense_connections')
                && AdSenseConnection::where('owner_id', $request->user()->id)->where('state', 'connected')->exists(),
            'entries' => AuditLog::whereIn('action', ['ads.created', 'ads.updated', 'ads.archived', 'ads.controls_updated', 'ads.article_reviewed'])->latest('id')->paginate(20),
        ]);
    }

    private function instant(?string $input): ?CarbonImmutable
    {
        return $input === null ? null : CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $input, config('advertising.schedule_timezone'))->utc();
    }
}
