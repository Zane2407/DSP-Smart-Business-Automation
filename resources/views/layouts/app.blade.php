<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ \App\Models\SystemSetting::valueFor('company_name', 'Doctor Sarun Pharma') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased">
<div class="min-h-screen lg:flex">
    <aside class="flex w-full flex-col bg-slate-950 text-slate-100 lg:min-h-screen lg:w-64">
        <div class="border-b border-white/10 px-6 py-6">
            <div class="text-xs font-semibold uppercase tracking-[.18em] text-cyan-300">DSP · Business</div>
            <div class="mt-2 text-lg font-semibold">{{ \App\Models\SystemSetting::valueFor('company_name', 'Doctor Sarun Pharma') }}</div>
        </div>
        <nav class="grid grid-cols-2 gap-1 p-3 text-sm sm:grid-cols-3 lg:block lg:flex-1">
            @php($links = [
                ['Dashboard', 'dashboard', 'dashboard.view'],
                ['Customers', 'customers.index', 'customers.view'],
                ['Leads', 'leads.index', 'leads.view'],
                ['Products', 'products.index', 'products.view'],
                ['Orders', 'orders.index', 'orders.view'],
                ['Approvals', 'approvals.index', 'orders.approve'],
                ['Documents', 'documents.index', 'documents.view'],
                ['Accounting', 'accounting.index', 'accounting.review'],
                ['Reports', 'reports.index', 'reports.view'],
                ['Employees', 'employees.index', 'employees.manage'],
                ['Audit Logs', 'audit.index', 'audit.view'],
                ['Settings', 'settings.index', 'settings.manage'],
                ['Imports', 'imports.index', 'imports.manage'],
            ])
            @foreach($links as [$label, $routeName, $permission])
                @if(auth()->user()->hasPermissionTo($permission))
                    <a href="{{ route($routeName) }}" class="mb-1 block rounded-lg px-3 py-2.5 {{ request()->routeIs($routeName) ? 'bg-cyan-500/15 text-cyan-200' : 'text-slate-300 hover:bg-white/5 hover:text-white' }}">
                        {{ $label }}
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="border-t border-white/10 p-4">
            @php($unreadNotifications = auth()->user()->unreadNotifications()->count())
            <a href="{{ route('notifications.index') }}" class="mb-4 flex items-center justify-between rounded-lg px-3 py-2 text-sm text-slate-300 hover:bg-white/5">
                <span>Notifications</span>
                @if($unreadNotifications)<span class="rounded-full bg-cyan-600 px-2 py-0.5 text-xs text-white">{{ $unreadNotifications }}</span>@endif
            </a>
            <div class="text-sm font-medium">{{ auth()->user()->name }}</div>
            <div class="mt-1 text-xs text-slate-400">{{ auth()->user()->role?->name ?? 'No role' }}</div>
            <form method="POST" action="{{ route('logout') }}" class="mt-4">
                @csrf
                <button class="w-full rounded-lg border border-white/15 px-3 py-2 text-left text-sm text-slate-300 hover:bg-white/5">Sign out</button>
            </form>
        </div>
    </aside>
    <main class="min-w-0 flex-1">
        <header class="border-b border-slate-200 bg-white px-5 py-5 sm:px-8">
            <div class="mx-auto flex max-w-7xl items-center justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[.14em] text-slate-400">DSP Smart Business Automation</p>
                    <h1 class="mt-1 text-xl font-semibold text-slate-900">@yield('heading', 'Dashboard')</h1>
                </div>
                <span class="hidden text-sm text-slate-500 sm:block">{{ now()->format('D, d M Y') }}</span>
            </div>
        </header>
        <section class="mx-auto max-w-7xl px-5 py-6 sm:px-8">
            @if(session('success'))
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="mb-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                    <ul class="list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @yield('content')
        </section>
    </main>
</div>
@livewireScripts
</body>
</html>
