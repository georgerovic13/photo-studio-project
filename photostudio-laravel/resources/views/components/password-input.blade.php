@props(['id', 'name', 'autocomplete'])

<div class="password-input-wrap">
    <div class="password-input-control">
        <input {{ $attributes->merge([
            'class' => 'form-control'.($errors->has($name) ? ' is-invalid' : ''),
            'id' => $id,
            'name' => $name,
            'type' => 'password',
            'autocomplete' => $autocomplete,
        ]) }}>
        <button
            class="password-toggle"
            type="button"
            aria-label="Show password"
            aria-pressed="false"
            aria-controls="{{ $id }}"
            data-password-toggle
        >
            <i class="bi bi-eye" aria-hidden="true"></i>
        </button>
    </div>
    {{ $slot }}
</div>
