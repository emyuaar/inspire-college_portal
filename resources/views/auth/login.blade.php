<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/brand/favicon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    <meta name="theme-color" content="#29104A">
    {{-- Search: people look for "portal inspire login" / "inspire portal login" (SEO tracker fix #9, 12 Dec 2026). --}}
    <title>Student Portal Login | Inspire College of Learning (ICOL)</title>
    <meta name="description" content="Log in to the Inspire College of Learning (ICOL) student portal with your ICOL email address to open your lessons, submit assignments and see your feedback and results.">
    <link rel="canonical" href="https://portal.inspirecollegeoflearning.com/">
    <meta property="og:title" content="Student Portal Login | Inspire College of Learning (ICOL)">
    <meta property="og:description" content="Log in to the ICOL student portal to open your lessons, submit assignments and see your results.">
    <meta property="og:url" content="https://portal.inspirecollegeoflearning.com/">
    <meta property="og:site_name" content="Inspire College of Learning">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        :root {
            --ds-navy: #29104A;
            --ds-pink: #8624E1;
        }

        body {
            font-family: "ICOL Text", "Atkinson Hyperlegible Next", sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        /* Custom focus ring for brand alignment */
        .ds-input:focus {
            outline: none;
            border-color: var(--ds-pink);
            box-shadow: 0 0 0 4px rgba(134, 36, 225, 0.1);
        }

        /* Checkbox custom style */
        .ds-checkbox {
            color: var(--ds-pink);
            border-radius: 4px;
            border-color: #cbd5e1;
        }

        .ds-checkbox:focus {
            box-shadow: 0 0 0 2px rgba(134, 36, 225, 0.2);
        }
    </style>
</head>

<body class="min-h-screen bg-white md:bg-slate-50 flex">

    {{-- LEFT COLUMN: BRANDING (Desktop Only) --}}
    <div
        class="hidden md:flex md:w-1/2 lg:w-[45%] bg-[#29104A] relative overflow-hidden flex-col justify-between p-12 text-white">

        {{-- Content --}}
        <div class="relative z-10">
            <img src="{{ asset('images/icol-logo-light.png') }}" alt="Inspire College of Learning"
                class="h-10 mb-8">

            <p class="text-4xl font-bold leading-tight mb-4">
                Welcome to the <br>
                <span class="text-[#FFB800]">ICOL Student Portal</span>
            </p>
            <p class="text-slate-300 text-lg max-w-md leading-relaxed">
                Your course, lessons and assignments in one place.
            </p>
            <ul class="mt-8 space-y-3 text-slate-200">
                @foreach(['Open your lessons and study materials', 'Submit assignments and read your tutor\'s feedback', 'See your results and keep your details up to date'] as $point)
                    <li class="flex items-start gap-3"><svg class="w-5 h-5 mt-0.5 shrink-0 text-[#FFB800]" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>{{ $point }}</li>
                @endforeach
            </ul>
        </div>

        <div class="relative z-10 text-sm text-slate-400">
            &copy; {{ date('Y') }} Inspire College of Learning. All rights reserved.
        </div>
    </div>

    {{-- RIGHT COLUMN: LOGIN FORM --}}
    <div class="w-full md:w-1/2 lg:w-[55%] flex flex-col items-center justify-center p-6 md:p-12 bg-white relative">

        <div class="w-full max-w-[420px] space-y-8">

            {{-- Mobile Logo (Visible only on mobile) --}}
            <div class="md:hidden text-center mb-8">
                <img src="{{ asset('images/icol-logo.png') }}" alt="Inspire College of Learning"
                    class="h-10 mx-auto">
            </div>

            {{-- Header --}}
            <div class="text-center md:text-left">
                <h1 class="text-2xl md:text-3xl font-bold text-slate-900 tracking-tight">Student portal login</h1>
                <p class="text-slate-500 mt-2 text-sm">
                    Log in with your ICOL email address and your password.
                </p>
            </div>

            @include('demo.banner')

            {{-- Alerts / Errors --}}
            @if($errors->any() || session('error'))
                <div class="rounded-xl bg-red-50 border border-red-100 p-4 flex items-start gap-3">
                    <svg class="w-5 h-5 text-red-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="text-sm text-red-700 font-medium">
                        {{ session('error') ?? $errors->first() }}
                    </div>
                </div>
            @endif

            {{-- "Your password has been reset/set successfully" after the reset page (was never shown before 4 Dec 2026) --}}
            @if(session('success'))
                <div class="rounded-xl bg-green-50 border border-green-100 p-4 text-sm text-green-800 font-medium" role="status">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('info'))
                <div class="rounded-xl bg-blue-50 border border-blue-100 p-4 flex items-start gap-3">
                    <svg class="w-5 h-5 text-blue-600 mt-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <div class="text-sm text-blue-700 font-medium">
                        {{ session('info') }}
                    </div>
                </div>
            @endif

            {{-- Form --}}
            <form method="POST" action="{{ route('portal.login.submit') }}" class="space-y-5">
                @csrf

                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">
                        ICOL email address
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                        placeholder="ICOL123@inspirecollegeoflearning.com" autocomplete="username"
                        class="ds-input block w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 text-slate-900 placeholder:text-slate-400 focus:bg-white transition-all text-[16px] sm:text-sm shadow-sm"
                        style="min-height: 48px;"> {{-- Tap friendly height --}}
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="password" class="block text-sm font-semibold text-slate-700">
                            Password
                        </label>
                        {{-- Forgot Password Link --}}
                        <a href="{{ route('password.request') }}" class="text-sm font-semibold text-[#29104A] hover:text-[#8624E1] transition-colors">
                            Forgot password?
                        </a>
                    </div>
                    <input type="password" id="password" name="password" required placeholder="••••••••" autocomplete="current-password"
                        class="ds-input block w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 text-slate-900 placeholder:text-slate-400 focus:bg-white transition-all text-[16px] sm:text-sm shadow-sm"
                        style="min-height: 48px;">
                </div>

                <div class="flex items-center pt-1">
                    <input id="remember" name="remember" type="checkbox"
                        class="ds-checkbox h-5 w-5 rounded border-slate-300 text-[#8624E1] focus:ring-[#8624E1]">
                    <label for="remember" class="ml-3 block text-sm text-slate-600">
                        Remember me for 30 days
                    </label>
                </div>

                <button type="submit"
                    class="w-full flex items-center justify-center rounded-full bg-[#8624E1] py-3.5 px-4 text-sm font-bold text-white shadow-lg shadow-pink-900/10 hover:bg-[#6B17B8] hover:shadow-xl hover:scale-[1.01] active:scale-[0.98] transition-all duration-200">
                    Log in to the portal
                </button>
            </form>

            {{-- Help for learners who cannot get in (12 Dec 2026) --}}
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm text-slate-600">
                <p class="font-semibold text-slate-800">Can't log in?</p>
                <p class="mt-1">Use <a href="{{ route('password.request') }}" class="font-semibold text-[#29104A] underline hover:text-[#8624E1]">Forgot password?</a> to set a new one, or email <a href="mailto:admissions@inspirecollegeoflearning.com" class="font-semibold text-[#29104A] underline hover:text-[#8624E1]">admissions@inspirecollegeoflearning.com</a>.</p>
                <p class="mt-2">Not a student yet? <a href="{{ rtrim(config('app.website_url'), '/') }}/courses" class="font-semibold text-[#29104A] underline hover:text-[#8624E1]">Browse our courses</a></p>
            </div>

            {{-- Footer Text --}}
            <p class="text-center text-xs text-slate-400 mt-8">
                By logging in, you agree to our <a href="https://inspirecollegeoflearning.com/terms-and-conditions" class="underline hover:text-slate-600">Terms of Service</a>
                and <a href="https://inspirecollegeoflearning.com/gdpr-and-retention-of-records-policy" class="underline hover:text-slate-600">Privacy Policy</a>.
            </p>
        </div>
    </div>

</body>

</html>