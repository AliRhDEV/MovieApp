{{-- Status pill (S3-02). Labels and colours come from App\Support\MovieNightStatus. --}}
<span class="badge {{ \App\Support\MovieNightStatus::BADGES[$night->status] ?? 'badge-private' }}">
    {{ \App\Support\MovieNightStatus::label($night->status) }}
</span>
