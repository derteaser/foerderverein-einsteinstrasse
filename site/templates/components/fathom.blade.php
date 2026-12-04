{{-- Fathom tracker; skipped for admins and without a site id, see App\Analytics\Fathom --}}
@php($fathomScript = \App\Analytics\Fathom::scriptUrl($kirby))
@if ($fathomScript)
  <script src="{{ $fathomScript }}" data-site="{{ \App\Analytics\Fathom::siteId($kirby) }}" defer></script>
@endif
