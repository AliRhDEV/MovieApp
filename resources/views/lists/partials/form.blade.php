{{-- Shared by the create and edit pages. --}}
@csrf

<div class="field">
    <label for="title">{{ __('Title') }}</label>
    <input type="text" id="title" name="title" maxlength="100" required
           placeholder="{{ __('e.g. Best of 2010') }}"
           value="{{ old('title', $list->title) }}" @error('title') aria-invalid="true" aria-describedby="error-title" @enderror>
    @error('title') <div class="field-error" id="error-title">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="description">{{ __('Description') }} <span class="faint">{{ __('(optional)') }}</span></label>
    <textarea id="description" name="description" maxlength="1000"
              placeholder="{{ __('What ties these movies together?') }}" @error('description') aria-invalid="true" aria-describedby="error-description" @enderror>{{ old('description', $list->description) }}</textarea>
    @error('description') <div class="field-error" id="error-description">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label class="checkbox">
        <input type="checkbox" name="is_public" value="1" @checked(old('is_public', $list->is_public)) @error('is_public') aria-invalid="true" aria-describedby="error-is-public" @enderror>
        {{ __('Make this list public') }}
    </label>
    <div class="hint">{{ __('Public lists can be seen by every member. Private lists are only visible to you.') }}</div>
    @error('is_public') <div class="field-error" id="error-is-public">{{ $message }}</div> @enderror
</div>
