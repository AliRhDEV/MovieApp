## What changed

## How it was tested

## UI checklist
- [ ] Empty list: uses `<x-empty-state>` with a next step
- [ ] Messages: shown by `<x-flash />` in the layout (no per-page flash blocks)
- [ ] Forms: the button shows the submitting state (`data-no-lock` only for searches and downloads)
- [ ] Page title: `@section('title')` is set («Page · MovieApplication»)
- [ ] Checked at phone width (390 px)
- [ ] Checked in the dark theme
