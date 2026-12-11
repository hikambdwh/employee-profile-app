<x-layout title="MPP Access">
    <main class="kanmo-page flex min-h-screen items-center justify-center px-5 py-10">
        <section class="kanmo-card w-full max-w-md space-y-5 p-8">
            <p class="text-xs font-bold uppercase tracking-widest text-kanmo-600">Kanmo HR / MPP</p>
            <h1 class="text-2xl font-bold">MPP access unavailable</h1>
            <p class="text-sm leading-6 text-slate-600">You are signed in as {{ auth()->user()->name }}. This account
                does not have MPP access. Sign out to use a different account, or contact HROD to request access.</p>
            <form method="POST" action="{{ route('mpp.logout') }}">
                @csrf
                <button class="kanmo-btn-primary w-full" type="submit">Sign out and switch account</button>
            </form>
            <a href="{{ route('home') }}" class="kanmo-btn-secondary w-full">Return to your application</a>
        </section>
    </main>
</x-layout>
