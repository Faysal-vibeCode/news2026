<?php

namespace App\Http\Requests\Admin\Cms;

use App\Enums\ArticleContentType;
use App\Models\Article;
use App\Models\ArticleTranslation;
use App\Support\CmsContent;
use App\Support\InputSanitizer;
use App\Support\PublicSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $article = $this->route('article');

        return $article ? $this->user()->can('update', $article) : $this->user()->can('create', Article::class);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('content_type')) {
            $this->merge(['content_type' => $this->route('article')?->content_type->value ?? ArticleContentType::News->value]);
        } elseif (is_string($this->input('content_type'))) {
            $this->merge(['content_type' => strtolower($this->input('content_type'))]);
        }
        if (! $this->filled('slug') && is_string($this->input('headline'))) {
            $base = mb_substr(InputSanitizer::prepareSlug($this->input('headline')), 0, 160);
            $slug = $base;
            $suffix = 2;
            $article = $this->route('article');
            $locale = $this->input('locale', 'en');
            if (! is_string($locale)) {
                return;
            }
            while (ArticleTranslation::where('locale', $locale)->where('slug', $slug)->when($article, fn ($q) => $q->where('article_id', '!=', $article->id))->exists()) {
                $slug = $base.'-'.$suffix++;
            }
            $this->merge(['slug' => $slug]);
        }
    }

    public function rules(): array
    {
        return [
            'editor_ai_run_id' => ['nullable', 'integer', 'min:1'],
            'focus_keyword' => CmsContent::plainRules(120),
            'revision_id' => ['required', 'integer', 'min:0'],
            'locale' => ['required', 'string', CmsContent::localeRule()],
            'headline' => CmsContent::plainRules(255, true),
            'slug' => CmsContent::slugRules(),
            'summary' => CmsContent::plainRules(3000),
            'body' => ['nullable', 'string', 'max:200000'],
            'author_id' => ['required', 'integer', Rule::exists('users', 'id')->where('status', 'active')],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'content_type' => ['required', Rule::in([$this->route('article')?->content_type->value ?? ArticleContentType::News->value])],
            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'og_image_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'is_featured' => ['required', 'boolean'],
            'is_story' => ['required', 'boolean'],
            'story_expires_at' => ['nullable', 'date', 'after:now'],
            'event_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'event_occurred_at' => ['nullable', 'date', 'before_or_equal:now'],
            'seo_title' => CmsContent::plainRules(255),
            'seo_description' => CmsContent::plainRules(500),
            'canonical_url' => CmsContent::canonicalRules(),
            'og_title' => CmsContent::plainRules(255),
            'og_description' => CmsContent::plainRules(500),
            'robots_index' => ['required', 'boolean'],
            'correction_reason' => CmsContent::plainRules(3000),
            'is_significant_correction' => ['sometimes', 'boolean'],
            'sources' => ['nullable', 'array', 'max:20'],
            'sources.*' => ['array:url,publisher_name,source_type,source_published_at,retrieved_at,evidence_excerpt,verification_notes'],
            'sources.*.url' => ['required', 'url:https', 'max:1000', 'distinct', function ($attribute, $value, $fail): void {
                if (is_string($value) && PublicSource::url($value) === null) {
                    $fail('Use a public HTTPS source URL without credentials or tokens.');
                }
            }],
            'sources.*.publisher_name' => CmsContent::plainRules(190, true),
            'sources.*.source_type' => ['required', Rule::in(['primary', 'official', 'secondary'])],
            'sources.*.source_published_at' => ['nullable', 'date', 'before_or_equal:now'],
            'sources.*.retrieved_at' => ['required', 'date', 'before_or_equal:now'],
            'sources.*.evidence_excerpt' => CmsContent::plainRules(10000),
            'sources.*.verification_notes' => CmsContent::plainRules(5000),
            'status' => ['prohibited'], 'verification_status' => ['prohibited'], 'published_at' => ['prohibited'],
            'is_ai_assisted' => ['prohibited'],
        ];
    }
}
