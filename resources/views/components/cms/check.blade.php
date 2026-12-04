@props(['name', 'label', 'value' => false])
<div class="form-check admin-check mb-2">
    <input type="hidden" name="{{ $name }}" value="0">
    <input id="check-{{ $name }}" class="form-check-input" type="checkbox" name="{{ $name }}" value="1" @checked(filter_var(old($name, $value), FILTER_VALIDATE_BOOLEAN))>
    <label class="form-check-label" for="check-{{ $name }}">{{ $label }}</label>
</div>
