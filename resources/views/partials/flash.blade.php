@if (session('flash'))
  <div class="pesan {{ session('flash')[0] }}" role="alert">{{ session('flash')[1] }}</div>
@endif
@if (session('pesan_galat'))
  <div class="pesan galat" role="alert">{{ session('pesan_galat') }}</div>
@endif
