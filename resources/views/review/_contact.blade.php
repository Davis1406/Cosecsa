{{-- Who the Secretariat has e-mailed about an application, and whether they have replied: an e-mail icon only once someone has been written to
     (green with a reply arrow once they have replied), placed in front of the stage label ($after = true puts it after other text). Nothing is shown for an application nobody has e-mailed. $c: the contact summary (or null) --}}
@php
  $full = fn ($t) => \Carbon\Carbon::parse($t)->format('d M Y H:i');
@endphp
@if(!empty($c))
  @php
    $tip = 'E-mailed ' . $full($c->last_at) . ($c->last_by ? ' by ' . $c->last_by : '') . ($c->count > 1 ? ' (' . $c->count . ' e-mails)' : '');
  @endphp
  @if(!empty($c->replied_at))
    <span style="display:inline-block;margin-{{ ($after ?? false) ? 'left' : 'right' }}:5px;color:#17683a;font-size:.95rem;white-space:nowrap;" title="{{ $tip }} · replied {{ $full($c->replied_at) }}"><i class="fas fa-envelope"></i><i class="fas fa-reply" style="font-size:.6rem;margin-left:1px;vertical-align:super;"></i></span>
  @else
    <span style="display:inline-block;margin-{{ ($after ?? false) ? 'left' : 'right' }}:5px;color:#1d4c9c;font-size:.95rem;" title="{{ $tip }} · no reply added yet"><i class="fas fa-envelope"></i></span>
  @endif
@endif
