@props(['name', 'label', 'value' => '', 'type' => 'text', 'required' => false, 'max' => null, 'help' => null, 'rows' => 5])
@php
$key = str_replace(['[', ']'], ['.', ''], $name);
$id = 'field-'.str_replace(['.', '_'], '-', $key);
$current = old($key, $value);
$current = is_scalar($current) ? (string) $current : '';
@endphp
<div class="mb-3">
    <label for="{{ $id }}" class="form-label fw-semibold">{{ $label }}</label>
    @if ($type === 'textarea' || $type === 'richtext')
    @if ($type === 'richtext')
    <div class="d-flex flex-wrap gap-1 mb-2" role="toolbar" aria-label="{{ $label }} formatting" data-editor-toolbar="{{ $id }}">
        @foreach (['p' => 'Paragraph', 'h2' => 'Heading', 'strong' => 'Bold', 'em' => 'Italic', 'ul' => 'Bullets', 'ol' => 'Numbered list', 'blockquote' => 'Quote', 'a' => 'Link'] as $tag => $text)
        <button type="button" class="btn btn-sm btn-outline-dark" data-format="{{ $tag }}">{{ $text }}</button>
        @endforeach
    </div>
    @endif
    <textarea id="{{ $id }}" name="{{ $name }}" rows="{{ $rows }}" class="form-control @error($key) is-invalid @enderror" @required($required) @if ($max) maxlength="{{ $max }}" @endif @if ($help) aria-describedby="{{ $id }}-help" @endif>{{ $current }}</textarea>
    @else
    <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $current }}" class="form-control @error($key) is-invalid @enderror" @required($required) @if ($max) maxlength="{{ $max }}" @endif @if ($help) aria-describedby="{{ $id }}-help" @endif {{ $attributes }}>
    @endif
    @if ($help)<div id="{{ $id }}-help" class="form-text">{{ $help }}</div>@endif
    @error($key)<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
