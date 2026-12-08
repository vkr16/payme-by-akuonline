@auth
    @unless (auth()->user()->hasVerifiedEmail())
        <div role="alert" class="p-4 rounded-2xl bg-amber-50 border border-amber-200/80 flex flex-col sm:flex-row sm:items-center gap-3">
            <div class="flex items-start gap-3 flex-1 min-w-0">
                <span class="w-9 h-9 shrink-0 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center">
                    <i class="fa-light fa-envelope-circle-check"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-sm font-bold text-amber-950 leading-tight">Email kamu belum diverifikasi</p>
                    <p class="text-xs text-amber-900/80 leading-snug mt-1">
                        Verifikasi <strong class="break-all">{{ auth()->user()->email }}</strong> supaya akunmu aman dan kamu bisa memulihkan kata sandi kapan saja.
                    </p>
                </div>
            </div>
            <form action="{{ route('verification.send') }}" method="POST" class="sm:shrink-0">
                @csrf
                <button type="submit" class="touch-target w-full sm:w-auto px-4 rounded-xl btn-primary font-bold text-sm shadow-xs inline-flex items-center justify-center gap-2 cursor-pointer">
                    <i class="fa-light fa-paper-plane text-xs"></i>
                    <span>Kirim Email Verifikasi</span>
                </button>
            </form>
        </div>
    @endunless
@endauth
