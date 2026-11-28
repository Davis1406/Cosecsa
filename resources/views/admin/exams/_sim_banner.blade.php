{{-- Shown on every page of the Exam Simulation. $note says what this page is; $results (optional) links to the simulated results. --}}
<div class="d-flex flex-wrap align-items-center d-print-none sim-banner" style="gap:.75rem;margin:10px 10px 14px;padding:10px 14px;border:2px dashed #a02626;border-radius:8px;background:rgba(160,38,38,.08);">
    <strong style="letter-spacing:.06em;"><i class="fas fa-flask mr-1"></i> SIMULATION</strong>
    <span class="mr-auto">{{ $note }}</span>
    @if (!empty($results))
        <a href="{{ $results }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-chart-bar mr-1"></i> Simulation results</a>
    @endif
    <a href="{{ url('admin/exams/simulation') }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-arrow-left mr-1"></i> Exam Simulation</a>
</div>
