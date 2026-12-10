<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Sign in · DSP Business</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="grid min-h-screen place-items-center bg-slate-950 px-4 py-10">
<main class="w-full max-w-md rounded-2xl bg-white p-8 shadow-xl">
    <p class="text-xs font-semibold uppercase tracking-[.18em] text-cyan-700">DSP · Business</p>
    <h1 class="mt-3 text-2xl font-semibold text-slate-900">Sign in to your workspace</h1>
    <p class="mt-2 text-sm text-slate-500">Use your company account. Access is limited to authorized LAN users.</p>
    <form class="mt-8 space-y-5" method="POST" action="{{ route('login.store') }}">
        @csrf
        <div>
            <label for="email" class="mb-1 block text-sm font-medium">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
        </div>
        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="w-full rounded-lg border border-slate-300 px-3 py-2.5">
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-600"><input name="remember" type="checkbox" value="1" class="rounded border-slate-300"> Remember me on this device</label>
        @error('email')<p class="text-sm text-rose-700">{{ $message }}</p>@enderror
        <button class="w-full rounded-lg bg-cyan-700 px-4 py-3 font-semibold text-white hover:bg-cyan-800">Sign in</button>
    </form>
</main>
</body>
</html>
