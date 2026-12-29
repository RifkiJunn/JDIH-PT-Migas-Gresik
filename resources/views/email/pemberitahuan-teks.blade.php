{!! $kepala !!}

@if ($nama)
Halo {!! $nama !!},
@endif
{!! $keterangan !!}

@if ($judul)
{!! $judul !!}

@endif
@foreach ($rincian as $label => $nilai)
{!! $label !!}: {!! $nilai !!}
@endforeach
@if ($catatan)

Catatan:
{!! $catatan !!}
@endif

{!! $tombol !!}: {!! $tautan !!}
