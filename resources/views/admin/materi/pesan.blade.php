@if(session('success'))
<div class="mb-4 p-3 bg-green-100 text-green-700 rounded text-sm">{{ session('success') }}</div>
@endif

@if(session('error'))
<div class="mb-4 p-3 bg-red-100 text-red-700 rounded text-sm">{{ session('error') }}</div>
@endif

{{-- 'sesi' sudah ditampilkan oleh layout --}}
@foreach(collect($errors->getMessages())->except('sesi')->flatten() as $pesan)
<div class="mb-4 p-3 bg-red-100 text-red-700 rounded text-sm">{{ $pesan }}</div>
@endforeach
