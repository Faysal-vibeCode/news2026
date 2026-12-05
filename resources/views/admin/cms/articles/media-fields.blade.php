@foreach (['featured_media_id' => 'Featured image', 'og_image_media_id' => 'Social image'] as $key => $label)
            <div class="col-12 col-lg-6"><label for="{{ $key }}" class="form-label">{{ $label }}</label><select id="{{ $key }}" name="{{ $key }}" class="form-select"><option value="">None</option>@foreach ($media as $image)<option value="{{ $image->id }}" @selected(old($key, $fields[$key] ?? '') == $image->id)>#{{ $image->id }} · {{ $image->alt_text ?: $image->original_filename }} ({{ $image->visibility->value }})</option>@endforeach</select><x-cms.media-picker :name="$key" :value="$fields[$key] ?? null" /><div class="form-text">Private media may be saved in drafts. Release an image with cleared rights and alternative text before editorial submission.</div></div>
            @endforeach
            @if ($featuredImage)
            <div class="col-12 small">
                <a href="{{ route('admin.media.edit', $featuredImage) }}">Edit featured image caption and alternative text</a>
                @if ($featuredImage->caption)<p class="mb-0">{{ $featuredImage->caption }}</p>@endif
                @if ($featuredImage->alt_text)<p class="mb-0">Alternative text: {{ $featuredImage->alt_text }}</p>@endif
            </div>
            @endif
