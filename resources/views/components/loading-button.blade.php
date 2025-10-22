@props([
  'label' => null,
  'class' => 'btn btn-primary',
])

<button {{ $attributes->merge(['class' => $class]) }} data-loading="btn">
  <span class="spinner-border spinner-border-sm me-2 d-none" role="status" aria-hidden="true" data-spinner></span>
  <span>{{ $label ?? $slot }}</span>
</button>
