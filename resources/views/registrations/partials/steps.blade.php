{{-- Module: Event Registration (Module 2) | Author: Gan Li Hui --}}
<ol class="registration-steps" aria-label="Registration progress">
    @foreach ([1 => 'Event details', 2 => 'Review', 3 => 'Confirmed'] as $number => $label)
        <li @class(['is-done' => $number < $current, 'is-current' => $number === $current]) @if ($number === $current) aria-current="step" @endif>
            <span>{{ sprintf('%02d', $number) }}</span>{{ $label }}
        </li>
    @endforeach
</ol>
