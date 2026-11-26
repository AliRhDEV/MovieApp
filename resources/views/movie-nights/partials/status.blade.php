{{-- Status pill (S3-02). Labels and colours come from App\Support\MovieNightStatus; the stored key stays English (S3-31 BR-2). --}}
<span class="badge {{ \App\Support\MovieNightStatus::BADGES[$night->status] ?? 'badge-private' }}">
    {{ __(\App\Support\MovieNightStatus::label($night->status)) }}
</span>
