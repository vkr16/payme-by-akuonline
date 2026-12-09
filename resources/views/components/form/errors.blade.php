@if($errors->any())
    <div role="alert" class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-medium space-y-1">
        @foreach($errors->all() as $error)
            <p class="flex items-start gap-2"><i class="fa-light fa-circle-exclamation mt-0.5 text-rose-600"></i><span>{{ $error }}</span></p>
        @endforeach
    </div>
@endif
