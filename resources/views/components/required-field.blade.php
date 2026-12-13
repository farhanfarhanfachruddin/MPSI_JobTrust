@props([
    'for' => null,
    'labelClass' => 'block text-xs font-bold text-slate-700',
    'hint' => null,
    'showWhen' => null,
    'optionalWhen' => null,
])

@php
    $showExpr = $showWhen
        ? "({$showWhen}) && !focused && !hasValue"
        : '!focused && !hasValue';
@endphp

<div x-data="{
        focused: false,
        hasValue: false,
        sync() {
            const ctrl = this.$el.querySelector('input, select, textarea');
            if (!ctrl) {
                this.hasValue = false;
                return;
            }
            if (ctrl.type === 'file') {
                this.hasValue = !!(ctrl.files && ctrl.files.length > 0);
                return;
            }
            this.hasValue = String(ctrl.value ?? '').trim().length > 0;
        }
    }"
     x-init="$nextTick(() => sync())"
     @focusin="focused = true"
     @focusout="focused = false; sync()"
     @input="sync()"
     @change="sync()"
     {{ $attributes }}>
    <div class="flex items-center justify-between gap-2 mb-1.5">
        @if (isset($label))
            {{ $label }}
        @else
            <label @if ($for) for="{{ $for }}" @endif class="{{ $labelClass }}">
                {{ $labelText ?? '' }}
            </label>
        @endif

        <div class="flex shrink-0 items-center gap-2">
            @if ($hint)
                <span class="text-[11px] font-medium text-slate-400">{{ $hint }}</span>
            @endif
            @if ($optionalWhen)
                <span x-show="{{ $optionalWhen }}" x-cloak class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600">Opsional</span>
                <span x-show="!({{ $optionalWhen }})"
                      :class="({{ $showExpr }}) ? 'opacity-100' : 'opacity-0'"
                      aria-hidden="true"
                      class="text-rose-500 font-semibold text-sm leading-none select-none transition-opacity duration-150">*</span>
            @else
                <span :class="({{ $showExpr }}) ? 'opacity-100' : 'opacity-0'"
                      aria-hidden="true"
                      class="text-rose-500 font-semibold text-sm leading-none select-none transition-opacity duration-150">*</span>
            @endif
        </div>
    </div>

    {{ $slot }}
</div>
