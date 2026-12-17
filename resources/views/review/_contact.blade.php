{{-- Who the Secretariat has e-mailed about an application, and whether they have replied. $c: the contact summary (or null); $stage: the application's stage --}}
@php
  $fmt = fn ($t) => \Carbon\Carbon::parse($t)->format('d M');
  $full = fn ($t) => \Carbon\Carbon::parse($t)->format('d M Y H:i');
@endphp
@if(!empty($c))
  @if(!empty($c->replied_at))
    <div><span style="display:inline-block;margin-top:3px;padding:1px 7px;border-radius:10px;font-size:.7rem;font-weight:600;background:#e3f4ea;color:#17683a;white-space:nowrap;" title="E-mailed {{ $full($c->last_at) }}{{ $c->last_by ? ' by ' . $c->last_by : '' }}{{ $c->count > 1 ? ' (' . $c->count . ' e-mails)' : '' }} · replied {{ $full($c->replied_at) }}"><i class="fas fa-reply"></i> Replied {{ $fmt($c->replied_at) }}</span></div>
  @else
    <div><span style="display:inline-block;margin-top:3px;padding:1px 7px;border-radius:10px;font-size:.7rem;font-weight:600;background:#e6eefb;color:#1d4c9c;white-space:nowrap;" title="E-mailed {{ $full($c->last_at) }}{{ $c->last_by ? ' by ' . $c->last_by : '' }}{{ $c->count > 1 ? ' (' . $c->count . ' e-mails)' : '' }} · no reply added yet"><i class="far fa-envelope"></i> Emailed {{ $fmt($c->last_at) }}</span></div>
  @endif
@elseif(($stage ?? '') === 'Question')
  <div><span style="display:inline-block;margin-top:3px;padding:1px 7px;border-radius:10px;font-size:.7rem;font-weight:600;background:#fff3dc;color:#8a5a00;white-space:nowrap;" title="Nobody has e-mailed this applicant from the MIS"><i class="far fa-envelope"></i> Not emailed</span></div>
@endif
