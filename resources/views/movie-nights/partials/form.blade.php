{{-- Shared by the create and edit pages (S3-02). All values are escaped with {{ }}. --}}
@csrf

<div class="field">
    <label for="title">{{ __('Title') }}</label>
    <input type="text" id="title" name="title" minlength="3" maxlength="120" required
           placeholder="{{ __('e.g. Friday Sci-Fi Night') }}"
           value="{{ old('title', $night->title) }}" @error('title') aria-invalid="true" aria-describedby="error-title" @enderror>
    @error('title') <div class="field-error" id="error-title">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="starts_at">{{ __('Date and time') }}</label>
    <input type="datetime-local" id="starts_at" name="starts_at" required
           min="{{ now()->timezone(config('app.timezone'))->format('Y-m-d\TH:i') }}"
           value="{{ old('starts_at', $night->starts_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i')) }}" @error('starts_at') aria-invalid="true" aria-describedby="error-starts-at" @enderror>
    <div class="hint">{{ __('Times are in :timezone.', ['timezone' => config('app.timezone')]) }}</div>
    @error('starts_at') <div class="field-error" id="error-starts-at">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="location">{{ __('Place') }} <span class="faint">{{ __('(or a meeting link below)') }}</span></label>
    <input type="text" id="location" name="location" maxlength="255"
           placeholder="{{ __('e.g. Demo User 01\'s place, Hamra') }}"
           value="{{ old('location', $night->location) }}" @error('location') aria-invalid="true" aria-describedby="error-location" @enderror>
    @error('location') <div class="field-error" id="error-location">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="meeting_url">{{ __('Meeting link') }} <span class="faint">{{ __('(optional if you gave a place)') }}</span></label>
    <input type="url" id="meeting_url" name="meeting_url" maxlength="255"
           placeholder="https://meet.example.com/movie-night"
           value="{{ old('meeting_url', $night->meeting_url) }}" @error('meeting_url') aria-invalid="true" aria-describedby="error-meeting-url" @enderror>
    @error('meeting_url') <div class="field-error" id="error-meeting-url">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="description">{{ __('Description') }} <span class="faint">{{ __('(optional)') }}</span></label>
    <textarea id="description" name="description" maxlength="2000"
              placeholder="{{ __('e.g. Bring snacks') }}" @error('description') aria-invalid="true" aria-describedby="error-description" @enderror>{{ old('description', $night->description) }}</textarea>
    @error('description') <div class="field-error" id="error-description">{{ $message }}</div> @enderror
</div>
