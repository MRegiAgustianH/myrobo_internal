@if(session('success'))
<div class="mb-4 p-3 rounded-xl bg-green-50 text-green-800 border border-green-200 text-sm" role="status">{{ session('success') }}</div>
@endif
@if($errors->any())
<div class="mb-4 p-3 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm" role="alert">
    <p class="font-medium">Belum tersimpan. Periksa isian berikut:</p>
    <ul class="list-disc ml-5 mt-1">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
</div>
@endif
