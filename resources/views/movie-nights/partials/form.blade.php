{{-- Shared by the create and edit pages (S3-02). All values are escaped with {{ }}. --}}
@csrf

<div class="field">
    <label for="title">Title</label>
    <input type="text" id="title" name="title" minlength="3" maxlength="120" required
           placeholder="e.g. Friday Sci-Fi Night"
           value="{{ old('title', $night->title) }}">
    @error('title') <div class="field-error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="starts_at">Date and time</label>
    <input type="datetime-local" id="starts_at" name="starts_at" required
           min="{{ now()->timezone(config('app.timezone'))->format('Y-m-d\TH:i') }}"
           value="{{ old('starts_at', $night->starts_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i')) }}">
    <div class="hint">Times are in {{ config('app.timezone') }}.</div>
    @error('starts_at') <div class="field-error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="location">Place <span class="faint">(or a meeting link below)</span></label>
    <input type="text" id="location" name="location" maxlength="255"
           placeholder="e.g. Demo User 01's place, Hamra"
           value="{{ old('location', $night->location) }}">
    @error('location') <div class="field-error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="meeting_url">Meeting link <span class="faint">(optional if you gave a place)</span></label>
    <input type="url" id="meeting_url" name="meeting_url" maxlength="255"
           placeholder="https://meet.example.com/movie-night"
           value="{{ old('meeting_url', $night->meeting_url) }}">
    @error('meeting_url') <div class="field-error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="description">Description <span class="faint">(optional)</span></label>
    <textarea id="description" name="description" maxlength="2000"
              placeholder="e.g. Bring snacks">{{ old('description', $night->description) }}</textarea>
    @error('description') <div class="field-error">{{ $message }}</div> @enderror
</div>
