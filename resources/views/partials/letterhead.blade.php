@php $d = \App\Models\PharmacyDetail::first(); @endphp
<div style="text-align:center">
    @if ($d->logo) <img src="{{ $d->logo }}" alt="" style="max-height:70px;max-width:60%"> @endif
    <h2 style="margin:4px 0">{{ tenant('name') }}</h2>
    @foreach ([$d->legal_name, $d->tagline, collect([$d->address, $d->town, $d->county])->filter()->join(', '), $d->postal_address,
        collect([$d->phone, $d->phone_alt])->filter()->join(' / '), collect([$d->email, $d->website])->filter()->join(' | ')] as $line)
        @if ($line) <div>{{ $line }}</div> @endif
    @endforeach
    @if ($d->kra_pin) <div>PIN: {{ $d->kra_pin }}</div> @endif
    @if ($d->ppb_licence) <div>PPB licence: {{ $d->ppb_licence }}</div> @endif
    @if ($d->mpesa_till) <div>M-Pesa till: {{ $d->mpesa_till }}</div> @endif
    @if ($d->mpesa_paybill) <div>Paybill: {{ $d->mpesa_paybill }}</div> @endif
</div>
