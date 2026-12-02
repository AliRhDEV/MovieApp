@php $myResponse = $night->participants->firstWhere('user_id', auth()->id())?->response; @endphp
<section class="panel night-respond" aria-labelledby="your-answer">
    <h2 id="your-answer">{{ __('Your answer') }}</h2>
    <div class="actions segmented" role="group" aria-label="{{ __('Respond to invitation') }}">
        @foreach(['accepted' => __('Going'), 'maybe' => __('Maybe'), 'declined' => __("Can't go")] as $value => $label)
            <form method="POST" action="{{ route('movie-nights.respond', $night) }}">
                @csrf
                <input type="hidden" name="response" value="{{ $value }}">
                <button class="btn {{ $myResponse === $value ? 'btn-primary' : 'btn-secondary' }}" type="submit"
                    aria-pressed="{{ $myResponse === $value ? 'true' : 'false' }}">{{ $label }}</button>
            </form>
        @endforeach
    </div>
    @error('response') <div class="field-error" role="alert">{{ $message }}</div> @enderror
</section>
