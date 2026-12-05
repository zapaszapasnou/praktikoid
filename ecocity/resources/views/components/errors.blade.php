@if ($errors->any())
    <div class="alert" role="alert">
        @foreach (array_unique($errors->all()) as $message)<p>{{ $message }}</p>@endforeach
    </div>
@endif
