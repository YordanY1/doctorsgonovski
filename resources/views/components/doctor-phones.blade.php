{{-- One call button per doctor, labelled with the specialty so patients dial the right one. --}}
@props(['buttonClass' => 'btn btn-outline-light'])

@foreach (config('clinic.doctors') as $doctor)
    <a href="tel:{{ $doctor['phone'] }}" class="{{ $buttonClass }}">
        <i class="fas fa-phone"></i>
        <span class="font-medium opacity-80">{{ $doctor['role'] }}</span>
        {{ $doctor['phone_display'] }}
    </a>
@endforeach
