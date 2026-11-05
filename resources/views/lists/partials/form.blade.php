{{-- Shared by the create and edit pages. --}}
@csrf

<div class="field">
    <label for="title">Title</label>
    <input type="text" id="title" name="title" maxlength="100" required
           placeholder="e.g. Best of 2010"
           value="{{ old('title', $list->title) }}">
    @error('title') <div class="field-error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label for="description">Description <span class="faint">(optional)</span></label>
    <textarea id="description" name="description" maxlength="1000"
              placeholder="What ties these movies together?">{{ old('description', $list->description) }}</textarea>
    @error('description') <div class="field-error">{{ $message }}</div> @enderror
</div>

<div class="field">
    <label class="checkbox">
        <input type="checkbox" name="is_public" value="1" @checked(old('is_public', $list->is_public))>
        Make this list public
    </label>
    <div class="hint">Public lists can be seen by every member. Private lists are only visible to you.</div>
    @error('is_public') <div class="field-error">{{ $message }}</div> @enderror
</div>
