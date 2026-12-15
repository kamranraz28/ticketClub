<x-mail::layout>
{{-- No <x-slot:header> on purpose: inlining ticketclub.png as base64 made the
     rendered message ~1.65 MB, which trips Gmail's 102 KB clipping limit and
     replaces the body with a "View entire message" link. --}}

{{-- Body --}}
{!! $slot !!}

{{-- Subcopy --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Footer --}}
<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}<br>
Powered by [Synergy Interface Ltd.](https://synergyinterface.com/web/)
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
