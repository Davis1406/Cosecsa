{{-- What has changed for the person a letter went to: $d = ['pending' => details changed in Salesforce but not yet brought across,
     'updated' => changes brought across since the letter was sent]. $compact = true for the report's table cell. --}}
@php
  $d = json_decode(json_encode($d ?? null), true) ?: [];
  $pending = $d['pending'] ?? [];
  $updated = $d['updated'] ?? [];
  $compact = $compact ?? false;
  $val = fn ($v) => ($v === null || $v === '') ? '—' : $v;
@endphp
@if($pending)
  <div class="ld-box ld-pending">
    <div class="ld-title"><i class="fas fa-cloud-download-alt"></i> Changed in Salesforce, not updated here yet</div>
    @foreach($pending as $c)
      <div class="ld-line"><b>{{ $c['label'] }}</b> <span class="ld-old">{{ $val($c['old']) }}</span> <i class="fas fa-long-arrow-alt-right"></i> <span class="ld-new">{{ $val($c['new']) }}</span>@if(empty($c['can_apply'])) <span class="ld-note" title="{{ $c['reason'] ?? '' }}">({{ $c['reason'] ?? 'cannot be updated' }})</span>@endif</div>
    @endforeach
  </div>
@endif
@if($updated)
  <div class="ld-box ld-updated">
    <div class="ld-title"><i class="fas fa-sync-alt"></i> Updated since this letter was sent</div>
    @foreach($updated as $c)
      <div class="ld-line"><b>{{ $c['label'] }}</b> <span class="ld-old">{{ $val($c['old']) }}</span> <i class="fas fa-long-arrow-alt-right"></i> <span class="ld-new">{{ $val($c['new']) }}</span>@if(!$compact) <span class="ld-note">{{ \Carbon\Carbon::parse($c['at'])->format('d M Y') }}@if(!empty($c['by'])) · {{ $c['by'] }}@endif</span>@endif</div>
    @endforeach
  </div>
@endif
@once
<style>
  .ld-box { border-radius:6px; padding:.35rem .6rem; margin:.15rem 0; font-size:.8rem; line-height:1.45; }
  .ld-pending { background:#fff6e0; border:1px solid #f0d9a0; color:#6b4a00; }
  .ld-updated { background:#e9f6ee; border:1px solid #bfe3cc; color:#17683a; }
  .ld-title { font-weight:700; font-size:.74rem; text-transform:uppercase; letter-spacing:.03em; margin-bottom:.1rem; }
  .ld-old { text-decoration:line-through; opacity:.7; }
  .ld-new { font-weight:600; }
  .ld-note { opacity:.75; font-size:.74rem; }
  body.dark-mode .ld-pending { background:rgba(245,158,11,.15); border-color:rgba(245,158,11,.4); color:#fcd34d; }
  body.dark-mode .ld-updated { background:rgba(34,197,94,.14); border-color:rgba(34,197,94,.35); color:#86efac; }
</style>
@endonce
