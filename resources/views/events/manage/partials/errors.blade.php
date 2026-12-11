{{-- Module: Event Management (Module 1) | Author: Lee Wan Sze --}}
@if ($errors->any())
    <div class="alert alert-error" role="alert">
        <strong>Please check the form.</strong>
        @foreach ($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif
