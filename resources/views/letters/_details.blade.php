{{-- What has changed for the person a letter went to: $d = ['pending' => details changed in Salesforce but not yet brought across,
     'updated' => changes brought across since the letter was sent]. $compact = true for the tables (one small line per change). --}}
@php
  $d = json_decode(json_encode($d ?? null), true) ?: [];
  $pending = $d['pending'] ?? [];
  $compact = $compact ?? false;
  $val = fn ($v) => ($v === null || $v === '') ? '—' : $v;
  // several updates of the same field read as one: what it was when the letter went out → what it is now
  $updated = [];
  foreach ($d['updated'] ?? [] as $c) {
      $f = $c['field'] ?? $c['label'];
      $updated[$f] = isset($updated[$f]) ? array_merge($c, ['old' => $updated[$f]['old']]) : $c;
  }
  $one = fn ($v) => strtolower(preg_replace('/^(\S+) \1$/iu', '$1', trim((string) $v)));   // "Elnatan Elnatan" is the one word Elnatan
  $updated = array_values(array_filter($updated, fn ($c) => $one($c['old']) !== $one($c['new'])));
@endphp
@if($compact)
  @foreach($pending as $c)
    <div class="ld-chip ld-pending" title="Changed in Salesforce, not updated here yet{{ empty($c['can_apply']) ? ' — ' . ($c['reason'] ?? 'cannot be updated') : '' }}"><i class="fas fa-cloud-download-alt"></i> <b>{{ $c['label'] }}</b> <span class="ld-old">{{ $val($c['old']) }}</span><i class="fas fa-long-arrow-alt-right"></i><span class="ld-new">{{ $val($c['new']) }}</span>@if(!empty($c['note'])) <span class="ld-note">({{ $c['note'] }})</span>@endif @if(empty($c['can_apply'])) <span class="ld-note">({{ $c['reason'] ?? 'cannot be updated' }})</span>@endif</div>
  @endforeach
  @foreach($updated as $c)
    <div class="ld-chip ld-updated" title="Updated since this letter was sent, {{ \Carbon\Carbon::parse($c['at'])->format('d M Y') }}{{ !empty($c['by']) ? ' by ' . $c['by'] : '' }}"><i class="fas fa-check"></i> <b>{{ $c['label'] }}</b> <span class="ld-old">{{ $val($c['old']) }}</span><i class="fas fa-long-arrow-alt-right"></i><span class="ld-new">{{ $val($c['new']) }}</span>@if(!empty($c['note'])) <span class="ld-note">({{ $c['note'] }})</span>@endif</div>
  @endforeach
@else
  @if($pending)
    <div class="ld-box ld-pending">
      <div class="ld-title"><i class="fas fa-cloud-download-alt"></i> Changed in Salesforce, not updated here yet</div>
      @foreach($pending as $c)
        <div class="ld-line"><b>{{ $c['label'] }}</b> <span class="ld-old">{{ $val($c['old']) }}</span> <i class="fas fa-long-arrow-alt-right"></i> <span class="ld-new">{{ $val($c['new']) }}</span>@if(!empty($c['note'])) <span class="ld-note">({{ $c['note'] }})</span>@endif @if(empty($c['can_apply'])) <span class="ld-note" title="{{ $c['reason'] ?? '' }}">({{ $c['reason'] ?? 'cannot be updated' }})</span>@endif</div>
      @endforeach
    </div>
  @endif
  @if($updated)
    <div class="ld-box ld-updated">
      <div class="ld-title"><i class="fas fa-sync-alt"></i> Updated since this letter was sent</div>
      @foreach($updated as $c)
        <div class="ld-line"><b>{{ $c['label'] }}</b> <span class="ld-old">{{ $val($c['old']) }}</span> <i class="fas fa-long-arrow-alt-right"></i> <span class="ld-new">{{ $val($c['new']) }}</span>@if(!empty($c['note'])) <span class="ld-note">({{ $c['note'] }})</span>@endif <span class="ld-note">{{ \Carbon\Carbon::parse($c['at'])->format('d M Y') }}@if(!empty($c['by'])) · {{ $c['by'] }}@endif</span></div>
      @endforeach
    </div>
  @endif
@endif
@once
<style>
  .ld-box { border-radius:6px; padding:.35rem .6rem; margin:.15rem 0; font-size:.8rem; line-height:1.45; }
  .ld-chip { display:block; width:fit-content; max-width:100%; border-radius:4px; padding:.05rem .4rem; margin:.1rem 0; font-size:.74rem; line-height:1.4; white-space:normal; }
  .ld-chip > i:first-child { font-size:.68rem; margin-right:.15rem; }
  .ld-chip > i.fa-long-arrow-alt-right { margin:0 .25rem; opacity:.7; }
  .ld-pending { background:#fff6e0; border:1px solid #f0d9a0; color:#6b4a00; }
  .ld-updated { background:#e9f6ee; border:1px solid #bfe3cc; color:#17683a; }
  .ld-title { font-weight:700; font-size:.74rem; text-transform:uppercase; letter-spacing:.03em; margin-bottom:.1rem; }
  .ld-old { text-decoration:line-through; opacity:.7; }
  .ld-new { font-weight:600; }
  .ld-note { opacity:.75; font-size:.7rem; }
  body.dark-mode .ld-pending { background:rgba(245,158,11,.15); border-color:rgba(245,158,11,.4); color:#fcd34d; }
  body.dark-mode .ld-updated { background:rgba(34,197,94,.14); border-color:rgba(34,197,94,.35); color:#86efac; }
</style>
@endonce
