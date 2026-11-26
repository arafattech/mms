{{-- Call to action band at the bottom of public pages. --}}
<section class="mx-auto mt-16 max-w-6xl px-4">
    <div class="rounded-3xl bg-gradient-to-br from-brand to-brand-light p-8 text-center text-white shadow-lg md:p-12">
        <h2 class="text-2xl font-extrabold md:text-3xl">Ready to look after your family's medicines in one place?</h2>
        <p class="mx-auto mt-2 max-w-2xl text-lg text-white/90">
            Send us a short request. Our team will call you, set everything up and send you the boxes.
        </p>
        <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
            <a href="{{ route('site.request') }}" class="w-full rounded-xl bg-white px-8 py-4 text-lg font-bold text-brand shadow hover:bg-slate-100 sm:w-auto">Request an account</a>
            <a href="{{ route('site.support') }}" class="w-full rounded-xl border-2 border-white/70 px-8 py-4 text-lg font-semibold text-white hover:bg-white/10 sm:w-auto">Talk to us first</a>
        </div>
    </div>
</section>
