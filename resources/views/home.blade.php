<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>The Climis Barbershop | Reservasi Online</title>
    <meta name="description" content="Reservasi potong rambut online di The Climis Barbershop. Pilih layanan, kapster, dan jam tanpa antre.">
    <meta name="theme-color" content="#0a0a0a">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-neutral-950 font-sans text-neutral-100 antialiased selection:bg-amber-400 selection:text-neutral-950">

@php
    $whatsappUrl = 'https://wa.me/'.$contact['whatsapp'].'?text='.rawurlencode('Halo The Climis, saya mau tanya soal reservasi.');
    $reserveUrl = url('/pelanggan/reservations/create').($selectedBranch ? '?cabang='.$selectedBranch->slug : '');
    $branchUrl = fn (\App\Models\Branch $branch, string $anchor = ''): string => route('home', ['cabang' => $branch->slug]).$anchor;
    $navLinks = array_filter([
        '#cabang' => $branches->count() > 1 ? 'Cabang' : null,
        '#layanan' => 'Layanan',
        '#kapster' => 'Kapster',
        '#poin' => $rewardService ? 'Poin' : null,
        '#testimoni' => 'Testimoni',
        '#lokasi' => 'Lokasi',
    ]);
@endphp

{{-- Header --}}
<header class="fixed inset-x-0 top-0 z-40 border-b border-white/10 bg-neutral-950/70 backdrop-blur-md">
    <nav class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
        <a href="{{ route('home') }}" class="font-display text-xl font-semibold uppercase tracking-[0.2em]">
            The <span class="text-amber-400">Climis</span>
        </a>

        <div class="hidden gap-8 text-sm text-neutral-300 md:flex">
            @foreach ($navLinks as $href => $label)
                <a href="{{ $href }}" class="transition hover:text-amber-400">{{ $label }}</a>
            @endforeach
        </div>

        <div class="flex items-center gap-2 text-sm">
            @auth
                <a href="{{ auth()->user()->isAdmin() ? url('/admin') : url('/pelanggan') }}" class="rounded-md bg-amber-400 px-4 py-2 font-medium text-neutral-950 transition hover:bg-amber-300">Dashboard</a>
            @else
                <a href="{{ url('/pelanggan/login') }}" class="hidden px-3 py-2 text-neutral-300 transition hover:text-white sm:inline">Masuk</a>
                <a href="{{ url('/pelanggan/register') }}" class="rounded-md bg-amber-400 px-4 py-2 font-medium text-neutral-950 transition hover:bg-amber-300">Daftar</a>
            @endauth

            <button type="button" data-menu-toggle aria-controls="mobile-menu" aria-expanded="false" class="ml-1 inline-flex h-10 w-10 items-center justify-center rounded-md border border-white/15 text-neutral-200 md:hidden">
                <span class="sr-only">Buka menu</span>
                <svg data-menu-icon-open xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" /></svg>
                <svg data-menu-icon-close xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="hidden h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
            </button>
        </div>
    </nav>

    <div id="mobile-menu" class="hidden border-t border-white/10 bg-neutral-950 md:hidden">
        <div class="mx-auto flex max-w-6xl flex-col px-4 py-3">
            @foreach ($navLinks as $href => $label)
                <a href="{{ $href }}" data-menu-link class="border-b border-white/5 py-3 text-neutral-200 last:border-0 hover:text-amber-400">{{ $label }}</a>
            @endforeach
            @guest
                <a href="{{ url('/pelanggan/login') }}" class="py-3 text-neutral-200 hover:text-amber-400">Masuk</a>
            @endguest
        </div>
    </div>
</header>

{{-- Hero --}}
<section class="relative isolate flex min-h-[min(92vh,860px)] items-center overflow-hidden pt-20">
    <img src="{{ asset('images/hero.jpg') }}" alt="Interior The Climis Barbershop" class="absolute inset-0 -z-20 h-full w-full object-cover" fetchpriority="high">
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-neutral-950 via-neutral-950/85 to-neutral-950/30"></div>
    <div class="absolute inset-x-0 bottom-0 -z-10 h-40 bg-gradient-to-t from-neutral-950 to-transparent"></div>

    <div class="mx-auto w-full max-w-6xl px-4 py-16">
        <div class="max-w-2xl">
            <div class="mb-5 flex flex-wrap items-center gap-3">
                <p class="inline-flex items-center gap-2 rounded-full border border-amber-400/30 bg-amber-400/10 px-4 py-1.5 text-xs font-medium uppercase tracking-[0.25em] text-amber-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span>
                    Barbershop &amp; Grooming
                </p>
                @if ($selectedBranch && $branches->count() > 1)
                    <details class="group relative">
                        <summary class="inline-flex cursor-pointer list-none items-center gap-2 rounded-full border border-white/20 bg-neutral-950/60 px-4 py-1.5 text-sm backdrop-blur transition hover:border-amber-400 [&::-webkit-details-marker]:hidden">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-4 w-4 text-amber-400"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" /></svg>
                            {{ $selectedBranch->name }}
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-3.5 w-3.5 transition group-open:rotate-180"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                        </summary>
                        <div class="absolute left-0 z-30 mt-2 w-72 overflow-hidden rounded-xl border border-white/10 bg-neutral-900 shadow-2xl">
                            <p class="border-b border-white/10 px-4 py-2 text-xs uppercase tracking-wider text-neutral-400">Pilih cabang</p>
                            @foreach ($branches as $branch)
                                <a href="{{ $branchUrl($branch) }}" @class([
                                    'block px-4 py-3 text-sm transition hover:bg-white/5',
                                    'bg-amber-400/10' => $branch->is($selectedBranch),
                                ])>
                                    <span @class(['block font-medium', 'text-amber-300' => $branch->is($selectedBranch)])>{{ $branch->name }}</span>
                                    <span class="block text-xs text-neutral-400">{{ $branch->address }}</span>
                                </a>
                            @endforeach
                        </div>
                    </details>
                @endif
            </div>
            <h1 class="font-display text-5xl font-semibold uppercase leading-[1.05] tracking-wide md:text-7xl">
                Tampil rapi <br><span class="text-amber-400">tanpa antre.</span>
            </h1>
            <p class="mt-6 max-w-lg text-lg text-neutral-300">Pilih layanan, kapster favorit, dan jam yang masih kosong. Datang sesuai jadwal, langsung dilayani.</p>

            <div class="mt-9 flex flex-wrap gap-3">
                <a href="{{ $reserveUrl }}" class="inline-flex items-center gap-2 rounded-md bg-amber-400 px-6 py-3.5 font-semibold text-neutral-950 transition hover:bg-amber-300">
                    Reservasi Sekarang
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" /></svg>
                </a>
                <a href="#layanan" class="rounded-md border border-white/25 bg-white/5 px-6 py-3.5 font-medium backdrop-blur transition hover:border-amber-400 hover:text-amber-400">Lihat Layanan</a>
            </div>

            <dl class="mt-14 grid max-w-lg grid-cols-3 gap-6 border-t border-white/15 pt-8">
                <div>
                    <dt class="text-xs uppercase tracking-wider text-neutral-400">Cabang</dt>
                    <dd class="mt-1 font-display text-3xl font-semibold text-amber-400">{{ $branches->count() }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wider text-neutral-400">Kapster</dt>
                    <dd class="mt-1 font-display text-3xl font-semibold text-amber-400">{{ $branches->sum('barbers_count') }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wider text-neutral-400">Rating</dt>
                    <dd class="mt-1 font-display text-3xl font-semibold text-amber-400">{{ $averageRating ? number_format($averageRating, 1, ',', '') : '24/7' }}<span class="text-base text-neutral-400">{{ $averageRating ? '/5' : '' }}</span></dd>
                </div>
            </dl>
        </div>
    </div>
</section>

{{-- Cabang --}}
@if ($branches->count() > 1)
    <section id="cabang" class="scroll-mt-20 py-24">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-sm font-medium uppercase tracking-[0.25em] text-amber-400">Lokasi</p>
            <h2 class="mt-2 font-display text-4xl font-semibold uppercase tracking-wide">Cabang Kami</h2>
            <p class="mt-2 text-neutral-400">Pilih cabang terdekat. Kapster, jam buka, dan lokasi di halaman ini akan menyesuaikan.</p>

            <div @class(["mt-12 grid gap-5 md:grid-cols-2", "lg:grid-cols-3" => $branches->count() > 2])>
                @foreach ($branches as $branch)
                    <article @class([
                        'group flex flex-col overflow-hidden rounded-2xl border bg-neutral-900 transition',
                        'border-amber-400 ring-2 ring-amber-400/30' => $branch->is($selectedBranch),
                        'border-white/10 hover:border-amber-400/60' => ! $branch->is($selectedBranch),
                    ])>
                        <div class="relative aspect-[16/9] overflow-hidden bg-neutral-800">
                            @if ($branch->image_url)
                                <img src="{{ $branch->image_url }}" alt="{{ $branch->name }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                            @endif
                            @if ($branch->is($selectedBranch))
                                <span class="absolute top-3 left-3 rounded-full bg-amber-400 px-3 py-1 text-xs font-semibold text-neutral-950">Sedang dilihat</span>
                            @endif
                        </div>
                        <div class="flex flex-1 flex-col p-6">
                            <h3 class="font-display text-2xl font-semibold uppercase tracking-wide">{{ $branch->name }}</h3>
                            <p class="mt-1 flex-1 text-sm text-neutral-400">{{ $branch->address }}</p>
                            <p class="mt-3 text-xs uppercase tracking-wider text-amber-400">{{ $branch->barbers_count }} kapster</p>
                            <div class="mt-5 flex gap-2">
                                <a href="{{ $branchUrl($branch, '#kapster') }}" class="flex-1 rounded-md border border-white/20 px-4 py-2.5 text-center text-sm font-medium transition hover:border-amber-400 hover:text-amber-400">Lihat cabang</a>
                                <a href="{{ url('/pelanggan/reservations/create').'?cabang='.$branch->slug }}" class="flex-1 rounded-md bg-amber-400 px-4 py-2.5 text-center text-sm font-semibold text-neutral-950 transition hover:bg-amber-300">Reservasi</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Layanan --}}
<section id="layanan" class="scroll-mt-20 border-t border-white/10 py-24">
    <div class="mx-auto max-w-6xl px-4">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-amber-400">Menu</p>
                <h2 class="mt-2 font-display text-4xl font-semibold uppercase tracking-wide">Layanan &amp; Harga</h2>
                <p class="mt-2 text-neutral-400">
                    Harga sudah termasuk keramas dan styling. Bisa pesan beberapa layanan sekaligus.
                    @if ($selectedBranch && $branches->count() > 1)
                        Menampilkan layanan &amp; harga di <span class="text-amber-300">{{ $selectedBranch->name }}</span>.
                    @endif
                </p>
            </div>
            <a href="{{ $reserveUrl }}" class="text-sm font-medium text-amber-400 hover:text-amber-300">Pesan layanan &rarr;</a>
        </div>

        @if ($branches->count() > 1)
            <div class="mt-6 flex flex-wrap gap-2">
                @foreach ($branches as $branch)
                    <a href="{{ $branchUrl($branch, '#layanan') }}" @class([
                        'rounded-full border px-4 py-1.5 text-sm transition',
                        'border-amber-400 bg-amber-400 font-semibold text-neutral-950' => $branch->is($selectedBranch),
                        'border-white/15 text-neutral-300 hover:border-amber-400 hover:text-amber-400' => ! $branch->is($selectedBranch),
                    ])>{{ $branch->name }}</a>
                @endforeach
            </div>
        @endif

        <div class="mt-12 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($services as $service)
                <article class="group flex flex-col overflow-hidden rounded-2xl border border-white/10 bg-neutral-900 transition hover:-translate-y-1 hover:border-amber-400/60">
                    @if ($service->image)
                        <div class="aspect-[16/10] overflow-hidden">
                            <img src="{{ Storage::disk('public')->url($service->image) }}" alt="{{ $service->name }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                        </div>
                    @endif
                    <div class="flex flex-1 flex-col p-6">
                        <div class="flex items-start justify-between gap-4">
                            <h3 class="text-lg font-semibold">{{ $service->name }}</h3>
                            <span class="shrink-0 rounded-full bg-amber-400/10 px-3 py-1 text-xs text-amber-300">{{ $service->duration_minutes }} menit</span>
                        </div>
                        <p class="mt-2 flex-1 text-sm leading-relaxed text-neutral-400">{{ $service->description }}</p>
                        <p class="mt-5 font-display text-2xl font-semibold text-amber-400">Rp {{ number_format($service->branch_price, 0, ',', '.') }}</p>
                    </div>
                </article>
            @empty
                <p class="text-neutral-400">Belum ada layanan di cabang ini.</p>
            @endforelse
        </div>
    </div>
</section>

{{-- Kapster --}}
<section id="kapster" class="scroll-mt-20 border-t border-white/10 bg-neutral-900/40 py-24">
    <div class="mx-auto max-w-6xl px-4">
        <p class="text-sm font-medium uppercase tracking-[0.25em] text-amber-400">Tim Kami</p>
        <h2 class="mt-2 font-display text-4xl font-semibold uppercase tracking-wide">Kapster Kami</h2>
        <p class="mt-2 text-neutral-400">
            Pilih kapster favorit saat membuat reservasi.
            @if ($selectedBranch && $branches->count() > 1)
                Menampilkan kapster di <span class="text-amber-300">{{ $selectedBranch->name }}</span>.
            @endif
        </p>

        @if ($branches->count() > 1)
            <div class="mt-6 flex flex-wrap gap-2">
                @foreach ($branches as $branch)
                    <a href="{{ $branchUrl($branch, '#kapster') }}" @class([
                        'rounded-full border px-4 py-1.5 text-sm transition',
                        'border-amber-400 bg-amber-400 font-semibold text-neutral-950' => $branch->is($selectedBranch),
                        'border-white/15 text-neutral-300 hover:border-amber-400 hover:text-amber-400' => ! $branch->is($selectedBranch),
                    ])>{{ $branch->name }}</a>
                @endforeach
            </div>
        @endif

        <div class="mt-12 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($barbers as $barber)
                <article class="group overflow-hidden rounded-2xl border border-white/10 bg-neutral-900">
                    <div class="relative aspect-[4/3] overflow-hidden bg-neutral-800">
                        <img
                            src="{{ $barber->photo ? Storage::disk('public')->url($barber->photo) : 'https://ui-avatars.com/api/?size=400&background=171717&color=fbbf24&name='.urlencode($barber->name) }}"
                            alt="Foto {{ $barber->name }}" loading="lazy"
                            class="h-full w-full object-cover object-top grayscale transition duration-500 group-hover:scale-105 group-hover:grayscale-0">
                        <div class="absolute inset-0 bg-gradient-to-t from-neutral-950/90 via-transparent to-transparent"></div>
                        <div class="absolute inset-x-0 bottom-0 p-5">
                            <h3 class="font-display text-2xl font-semibold uppercase tracking-wide">{{ $barber->name }}</h3>
                            <p class="text-sm text-amber-400">{{ $barber->specialty }}</p>
                            @if ($barber->ratings_count > 0)
                                <p class="mt-1 flex items-center gap-1 text-sm text-neutral-200" aria-label="Rating {{ number_format($barber->reservations_avg_rating, 1, ',', '') }} dari 5">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="h-4 w-4 text-amber-400"><path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" /></svg>
                                    {{ number_format($barber->reservations_avg_rating, 1, ',', '') }}
                                    <span class="text-neutral-400">({{ $barber->ratings_count }} ulasan)</span>
                                </p>
                            @endif
                        </div>
                    </div>
                    <p class="p-5 text-sm text-neutral-400">{{ $barber->bio }}</p>
                </article>
            @empty
                <p class="text-neutral-400">Belum ada kapster aktif di cabang ini.</p>
            @endforelse
        </div>
    </div>
</section>

{{-- Galeri --}}
@if ($galleryImages->isNotEmpty())
    <section id="galeri" class="scroll-mt-20 border-t border-white/10 py-24">
        <div class="mx-auto max-w-6xl px-4">
            <p class="text-sm font-medium uppercase tracking-[0.25em] text-amber-400">Galeri</p>
            <h2 class="mt-2 font-display text-4xl font-semibold uppercase tracking-wide">Suasana &amp; Hasil Kerja</h2>
            <p class="mt-2 text-neutral-400">Sedikit gambaran pengalaman cukur di The Climis.</p>

            <div class="mt-12 grid grid-flow-dense auto-rows-[160px] grid-cols-2 gap-3 md:auto-rows-[200px] md:grid-cols-4">
                @foreach ($galleryImages as $index => $imageUrl)
                    <figure @class([
                        'group overflow-hidden rounded-xl bg-neutral-800',
                        'col-span-2 row-span-2' => $index === 0,
                        'row-span-2' => in_array($index, [3, 6], true),
                        'col-span-2' => $index === 9,
                    ])>
                        <img src="{{ $imageUrl }}" alt="Galeri The Climis {{ $index + 1 }}" loading="lazy" class="h-full w-full object-cover transition duration-500 group-hover:scale-105">
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Program Poin --}}
@if ($rewardService)
    <section id="poin" class="scroll-mt-20 border-t border-white/10 py-24">
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 lg:grid-cols-2">
            <div>
                <p class="text-sm font-medium uppercase tracking-[0.25em] text-amber-400">Program Poin</p>
                <h2 class="mt-2 font-display text-4xl font-semibold uppercase tracking-wide">Makin sering cukur, <span class="text-amber-400">makin untung</span></h2>
                <p class="mt-3 text-neutral-400">Setiap reservasi yang selesai memberi Anda 1 poin, apa pun layanannya dan di cabang mana pun. Kumpulkan {{ $pointsPerReward }} poin, lalu tukarkan saat membuat reservasi berikutnya.</p>

                <ul class="mt-8 space-y-3">
                    <li class="flex items-center gap-4 rounded-2xl border border-white/10 bg-neutral-900 p-5">
                        <span class="flex h-14 w-14 shrink-0 flex-col items-center justify-center rounded-xl bg-amber-400 text-neutral-950">
                            <span class="font-display text-2xl leading-none font-semibold">{{ $pointsPerReward }}</span>
                            <span class="text-[10px] font-semibold uppercase">poin</span>
                        </span>
                        <span>
                            <span class="block font-semibold">{{ $rewardService->name }} Gratis</span>
                            <span class="block text-sm text-neutral-400">Setelah {{ $pointsPerReward }} kali reservasi selesai, {{ $rewardService->name }} berikutnya gratis.</span>
                        </span>
                    </li>
                </ul>
            </div>

            <div class="rounded-3xl border border-amber-400/30 bg-gradient-to-br from-neutral-900 to-neutral-950 p-8 shadow-2xl shadow-amber-400/5">
                <div class="flex items-center justify-between">
                    <p class="font-display text-xl font-semibold uppercase tracking-[0.2em]">The <span class="text-amber-400">Climis</span></p>
                    <p class="text-xs uppercase tracking-wider text-neutral-400">Kartu Poin</p>
                </div>
                <div class="mt-8 grid gap-3" style="grid-template-columns: repeat({{ $pointsPerReward + 1 }}, minmax(0, 1fr));">
                    @for ($stamp = 1; $stamp <= $pointsPerReward; $stamp++)
                        <span @class([
                            'flex aspect-square items-center justify-center rounded-full border-2 text-sm font-semibold',
                            'border-amber-400 bg-amber-400/15 text-amber-300' => $stamp <= $pointsPerReward - 2,
                            'border-dashed border-white/20 text-neutral-500' => $stamp > $pointsPerReward - 2,
                        ])>{{ $stamp }}</span>
                    @endfor
                    <span class="flex aspect-square items-center justify-center rounded-full bg-amber-400 text-xs font-bold text-neutral-950 uppercase">Free</span>
                </div>
                <p class="mt-8 text-sm text-neutral-300">Kumpulkan <span class="font-semibold text-amber-300">{{ $pointsPerReward }} poin</span>, dapatkan <span class="font-semibold text-amber-300">{{ $rewardService->name }}</span> gratis.</p>
                <a href="{{ $reserveUrl }}" class="mt-6 inline-block rounded-md bg-amber-400 px-6 py-3 font-semibold text-neutral-950 transition hover:bg-amber-300">Mulai kumpulkan poin</a>
            </div>
        </div>
    </section>
@endif

{{-- Testimoni --}}
@if ($testimonials->isNotEmpty())
    <section id="testimoni" class="scroll-mt-20 border-t border-white/10 bg-neutral-900/40 py-24">
        <div class="mx-auto max-w-6xl px-4">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div>
                    <p class="text-sm font-medium uppercase tracking-[0.25em] text-amber-400">Testimoni</p>
                    <h2 class="mt-2 font-display text-4xl font-semibold uppercase tracking-wide">Kata Pelanggan</h2>
                    <p class="mt-2 text-neutral-400">Cerita dari mereka yang sudah mencoba.</p>
                </div>
                <div class="flex items-center gap-4 rounded-2xl border border-white/10 bg-neutral-900 px-5 py-4">
                    <p class="font-display text-4xl font-semibold text-amber-400">{{ number_format($averageRating, 1, ',', '') }}</p>
                    <div>
                        <div class="flex text-amber-400" aria-hidden="true">
                            @for ($star = 1; $star <= 5; $star++)
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" @class(['h-4 w-4', 'opacity-30' => $star > round($averageRating)])><path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" /></svg>
                            @endfor
                        </div>
                        <p class="mt-1 text-xs text-neutral-400">dari {{ $testimonials->count() }} ulasan</p>
                    </div>
                </div>
            </div>

            <div class="mt-12 gap-5 sm:columns-2 lg:columns-3">
                @foreach ($testimonials as $testimonial)
                    <figure class="mb-5 break-inside-avoid rounded-2xl border border-white/10 bg-neutral-900 p-6">
                        <div class="flex text-amber-400" role="img" aria-label="Rating {{ $testimonial->rating }} dari 5">
                            @for ($star = 1; $star <= 5; $star++)
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" @class(['h-4 w-4', 'opacity-25' => $star > $testimonial->rating])><path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" /></svg>
                            @endfor
                        </div>
                        <blockquote class="mt-4 leading-relaxed text-neutral-200">&ldquo;{{ $testimonial->content }}&rdquo;</blockquote>
                        <figcaption class="mt-5 flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-400/15 font-semibold text-amber-300">{{ str($testimonial->name)->explode(' ')->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('') }}</span>
                            <span>
                                <span class="block font-medium">{{ $testimonial->name }}</span>
                                @if ($testimonial->subtitle)
                                    <span class="block text-xs text-neutral-400">{{ $testimonial->subtitle }}</span>
                                @endif
                            </span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>
@endif

{{-- Cara Reservasi --}}
<section id="cara" class="scroll-mt-20 border-t border-white/10 py-24">
    <div class="mx-auto max-w-6xl px-4">
        <p class="text-sm font-medium uppercase tracking-[0.25em] text-amber-400">Mudah</p>
        <h2 class="mt-2 font-display text-4xl font-semibold uppercase tracking-wide">Cara Reservasi</h2>
        <ol class="mt-12 grid gap-5 md:grid-cols-4">
            @foreach ([
                ['Daftar akun', 'Buat akun pelanggan dengan nama, email, dan nomor HP.'],
                ['Pilih jadwal', 'Pilih cabang, layanan, kapster, tanggal, dan jam yang tersedia.'],
                ['Tunggu konfirmasi', 'Admin akan mengonfirmasi reservasi Anda.'],
                ['Datang & kumpulkan poin', 'Tunjukkan kode reservasi saat tiba. Setiap kunjungan selesai menambah poin.'],
            ] as $index => [$title, $text])
                <li class="relative rounded-2xl border border-white/10 bg-neutral-900 p-6">
                    <span class="font-display text-5xl font-semibold text-amber-400/25">0{{ $index + 1 }}</span>
                    <h3 class="mt-3 font-semibold">{{ $title }}</h3>
                    <p class="mt-1 text-sm text-neutral-400">{{ $text }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- Jam & Lokasi --}}
<section id="lokasi" class="scroll-mt-20 border-t border-white/10 bg-neutral-900/40 py-24">
    <div class="mx-auto grid max-w-6xl gap-10 px-4 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <p class="text-sm font-medium uppercase tracking-[0.25em] text-amber-400">Kunjungi Kami</p>
            <h2 class="mt-2 font-display text-4xl font-semibold uppercase tracking-wide">Jam &amp; Lokasi</h2>
            @if ($selectedBranch)
                <p class="mt-2 text-lg text-amber-300">{{ $selectedBranch->name }}</p>
            @endif
            <p class="mt-1 text-neutral-400">Reservasi dapat dibuat hingga 30 hari ke depan.</p>

            @if ($branches->count() > 1)
                <div class="mt-5 flex flex-wrap gap-2">
                    @foreach ($branches as $branch)
                        <a href="{{ $branchUrl($branch, '#lokasi') }}" @class([
                            'rounded-full border px-4 py-1.5 text-sm transition',
                            'border-amber-400 bg-amber-400 font-semibold text-neutral-950' => $branch->is($selectedBranch),
                            'border-white/15 text-neutral-300 hover:border-amber-400 hover:text-amber-400' => ! $branch->is($selectedBranch),
                        ])>{{ $branch->name }}</a>
                    @endforeach
                </div>
            @endif

            <ul id="jam" class="mt-8 divide-y divide-white/10 rounded-2xl border border-white/10 bg-neutral-900">
                @foreach ($operatingHours as $hour)
                    <li @class([
                        'flex justify-between px-5 py-3 text-sm',
                        'bg-amber-400/5' => $hour->day_of_week === now()->dayOfWeek,
                    ])>
                        <span @class(['font-semibold text-amber-300' => $hour->day_of_week === now()->dayOfWeek])>
                            {{ $hour->day_name }}
                            @if ($hour->day_of_week === now()->dayOfWeek)
                                <span class="ml-1 text-xs font-normal text-amber-400/80">(hari ini)</span>
                            @endif
                        </span>
                        @if ($hour->is_open)
                            <span class="text-neutral-300">{{ substr($hour->open_time, 0, 5) }} - {{ substr($hour->close_time, 0, 5) }}</span>
                        @else
                            <span class="text-red-400">Tutup</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="flex flex-col gap-5 lg:col-span-3">
            <div class="aspect-[16/10] overflow-hidden rounded-2xl border border-white/10 bg-neutral-800">
                <iframe
                    title="Peta lokasi {{ $selectedBranch?->name ?? 'The Climis Barbershop' }}"
                    src="https://www.google.com/maps?q={{ urlencode($contact['maps_query']) }}&output=embed"
                    class="h-full w-full grayscale invert-[0.9] hue-rotate-180"
                    loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($contact['maps_query']) }}" target="_blank" rel="noopener" class="rounded-2xl border border-white/10 bg-neutral-900 p-5 transition hover:border-amber-400/60">
                    <p class="text-xs uppercase tracking-wider text-neutral-400">Alamat</p>
                    <p class="mt-1 text-sm">{{ $contact['address'] }}</p>
                </a>
                <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="rounded-2xl border border-white/10 bg-neutral-900 p-5 transition hover:border-amber-400/60">
                    <p class="text-xs uppercase tracking-wider text-neutral-400">WhatsApp</p>
                    <p class="mt-1 text-sm">+{{ $contact['whatsapp'] }}</p>
                </a>
                <a href="https://instagram.com/{{ $contact['instagram'] }}" target="_blank" rel="noopener" class="rounded-2xl border border-white/10 bg-neutral-900 p-5 transition hover:border-amber-400/60">
                    <p class="text-xs uppercase tracking-wider text-neutral-400">Instagram</p>
                    <p class="mt-1 text-sm">{{ '@'.$contact['instagram'] }}</p>
                </a>
            </div>
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="relative isolate overflow-hidden border-t border-white/10 py-20">
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_center,rgba(251,191,36,0.16),transparent_65%)]"></div>
    <div class="mx-auto max-w-3xl px-4 text-center">
        <h2 class="font-display text-4xl font-semibold uppercase tracking-wide md:text-5xl">Siap ganti gaya?</h2>
        <p class="mt-3 text-neutral-400">Amankan slot kapster favorit Anda sekarang. Cuma butuh kurang dari satu menit.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ $reserveUrl }}" class="rounded-md bg-amber-400 px-8 py-3.5 font-semibold text-neutral-950 transition hover:bg-amber-300">Buat Reservasi</a>
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="rounded-md border border-white/25 px-8 py-3.5 font-medium transition hover:border-amber-400 hover:text-amber-400">Tanya via WhatsApp</a>
        </div>
    </div>
</section>

{{-- Footer --}}
<footer class="border-t border-white/10 bg-neutral-950 pt-16 pb-8 text-sm">
    <div class="mx-auto grid max-w-6xl gap-10 px-4 md:grid-cols-4">
        <div class="md:col-span-2">
            <a href="{{ route('home') }}" class="font-display text-xl font-semibold uppercase tracking-[0.2em]">The <span class="text-amber-400">Climis</span></a>
            <p class="mt-3 max-w-sm text-neutral-400">Barbershop dengan sistem reservasi online. Pilih jadwal sendiri, datang, dan langsung dilayani kapster profesional.</p>
        </div>
        <div>
            <p class="font-semibold uppercase tracking-wider text-neutral-300">Navigasi</p>
            <ul class="mt-3 space-y-2 text-neutral-400">
                @foreach ($navLinks as $href => $label)
                    <li><a href="{{ $href }}" class="hover:text-amber-400">{{ $label }}</a></li>
                @endforeach
            </ul>
        </div>
        <div>
            <p class="font-semibold uppercase tracking-wider text-neutral-300">Kontak</p>
            <ul class="mt-3 space-y-2 text-neutral-400">
                @if ($branches->count() > 1)
                    @foreach ($branches as $branch)
                        <li><a href="{{ $branchUrl($branch, '#lokasi') }}" class="hover:text-amber-400"><span class="block text-neutral-200">{{ $branch->name }}</span>{{ $branch->address }}</a></li>
                    @endforeach
                @else
                    <li>{{ $contact['address'] }}</li>
                @endif
                <li><a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="hover:text-amber-400">WA +{{ $contact['whatsapp'] }}</a></li>
                <li><a href="https://instagram.com/{{ $contact['instagram'] }}" target="_blank" rel="noopener" class="hover:text-amber-400">{{ '@'.$contact['instagram'] }}</a></li>
                <li><a href="mailto:{{ $contact['email'] }}" class="hover:text-amber-400">{{ $contact['email'] }}</a></li>
            </ul>
        </div>
    </div>
    <p class="mx-auto mt-12 max-w-6xl border-t border-white/10 px-4 pt-6 text-center text-neutral-500">&copy; {{ date('Y') }} The Climis Barbershop. Sistem Informasi Reservasi Pelanggan.</p>
</footer>

{{-- Floating WhatsApp --}}
<a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="fixed right-5 bottom-5 z-40 inline-flex items-center gap-2 rounded-full bg-emerald-500 py-3 pr-5 pl-4 font-medium text-white shadow-lg shadow-emerald-500/30 transition hover:bg-emerald-400">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" class="h-5 w-5"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" /></svg>
    <span class="hidden sm:inline">Chat WhatsApp</span>
    <span class="sr-only sm:hidden">Chat WhatsApp</span>
</a>

</body>
</html>
