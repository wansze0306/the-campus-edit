{{-- Module: Event Registration (Module 2) | Author: Gan Li Hui --}}
{{-- $action comes from App\View\Composers\EventRegistrationPanelComposer (calculated on the server). --}}
@php
    use App\Support\RegistrationAction;
    use App\Support\RegistrationAvailability;

    $availability = $action?->availability;
    $registration = $action?->registration;
@endphp
<section class="registration-panel" id="registration" aria-labelledby="registration-heading">
    <div class="registration-panel-head">
        <div class="eyebrow" id="registration-heading">REGISTRATION</div>
        @if ($availability)
            <span class="availability-badge is-{{ $availability->status }}">{{ $availability->label() }}</span>
        @endif
    </div>

    @if (session('registration_error'))
        <p class="registration-message is-error" role="alert">{{ session('registration_error') }}</p>
    @endif

    @if ($availability && $availability->status !== RegistrationAvailability::PAST)
        <p class="registration-seats">
            <strong>{{ number_format($availability->remaining()) }}</strong>
            of {{ number_format($availability->capacity) }} seats left
        </p>
    @endif

    @switch($action?->state)
        @case(RegistrationAction::REGISTERED)
            <p class="registration-message is-success">You are registered for this event.</p>
            <dl class="registration-code">
                <dt>Registration reference</dt>
                <dd>{{ $registration->registration_code }}</dd>
            </dl>
            <div class="registration-actions">
                <a href="{{ route('registrations.show', $registration) }}" class="btn">VIEW MY REGISTRATION</a>
                @if ($event->start_at->isFuture())
                    <a href="{{ route('registrations.cancel.confirm', $registration) }}" class="btn btn-ghost">CANCEL REGISTRATION</a>
                @endif
            </div>
            @break

        @case(RegistrationAction::PAST)
        @case(null)
            <p class="registration-state">PAST EVENT</p>
            <p class="registration-note">This event has ended. Registration is no longer available.</p>
            @if ($registration?->isActive())
                <a href="{{ route('registrations.show', $registration) }}" class="text-link">VIEW MY REGISTRATION &nearr;</a>
            @endif
            @break

        @case(RegistrationAction::STARTED)
            <p class="registration-state">EVENT STARTED</p>
            <p class="registration-note">Registration is closed because this event has already started.</p>
            @break

        @case(RegistrationAction::CLOSED)
            <p class="registration-state">REGISTRATION CLOSED</p>
            <p class="registration-note">Registration closed on {{ $event->registration_deadline?->campus()->format('d M Y, g:i A') }} ({{ \App\Support\CampusTime::LABEL }}).</p>
            @break

        @case(RegistrationAction::FULL)
            <p class="registration-state">FULLY BOOKED</p>
            <p class="registration-note">Every seat is taken. Seats are released when a participant cancels, so please check again later.</p>
            @break

        @case(RegistrationAction::CANCELLED)
            <p class="registration-state">REGISTRATION CANCELLED</p>
            <p class="registration-note">You cancelled your registration on {{ $registration->cancelled_at?->campus()->format('d M Y, g:i A') }}. You may register again while seats are available.</p>
            <div class="registration-actions">
                <a href="{{ route('events.registration.start', $event) }}" class="btn btn-register">REGISTER AGAIN</a>
                <a href="{{ route('registrations.show', $registration) }}" class="text-link">VIEW CANCELLED REGISTRATION &nearr;</a>
            </div>
            @break

        @case(RegistrationAction::STUDENTS_ONLY)
            <p class="registration-note">Only student accounts can register for events.</p>
            @break

        @default
            <a href="{{ route('events.registration.start', $event) }}" class="btn btn-register">REGISTER NOW</a>
            <p class="registration-hint">
                @guest
                    Sign in with your student account first. You will review your details before anything is booked.
                @else
                    You will review the event and your details before confirming. One seat per student.
                @endguest
            </p>
    @endswitch
</section>
