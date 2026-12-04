<!DOCTYPE html>
<html lang="en">
{{-- Forgot password (4 Dec 2026): same layout as auth/login. Sends a reset link to the learner's personal email
     (App\Services\PasswordResetLinkService); the answer is the same whether or not the email has an account. --}}
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/brand/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('images/brand/favicon-192.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/brand/apple-touch-icon.png') }}">
    <meta name="theme-color" content="#29104A">
    <meta name="robots" content="noindex">
    <title>Forgot password - Inspire College Portal</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { font-family: "ICOL Text", "Atkinson Hyperlegible Next", sans-serif; -webkit-font-smoothing: antialiased; }
        .ds-input:focus { outline: none; border-color: #8624E1; box-shadow: 0 0 0 4px rgba(134, 36, 225, 0.1); }
    </style>
</head>

<body class="min-h-screen bg-white md:bg-slate-50 flex">

    <div class="hidden md:flex md:w-1/2 lg:w-[45%] bg-[#29104A] relative overflow-hidden flex-col justify-between p-12 text-white">
        <div class="relative z-10">
            <img src="{{ asset('images/icol-logo-light.png') }}" alt="Inspire College of Learning" class="h-10 mb-8">
            <h1 class="text-4xl font-bold leading-tight mb-4">Forgot your <br><span class="text-[#FFB800]">password?</span></h1>
            <p class="text-slate-300 text-lg max-w-md leading-relaxed">
                We'll email you a link to choose a new one. It works for the portal and your Microsoft student account.
            </p>
        </div>
        <div class="relative z-10 text-sm text-slate-400">&copy; {{ date('Y') }} Inspire College of Learning. All rights reserved.</div>
    </div>

    <div class="w-full md:w-1/2 lg:w-[55%] flex flex-col items-center justify-center p-6 md:p-12 bg-white">
        <div class="w-full max-w-[420px] space-y-8">

            <div class="md:hidden text-center mb-8">
                <img src="{{ asset('images/icol-logo.png') }}" alt="Inspire College of Learning" class="h-10 mx-auto">
            </div>

            <div class="text-center md:text-left">
                <h2 class="text-2xl md:text-3xl font-bold text-slate-900 tracking-tight">Reset your password</h2>
                <p class="text-slate-500 mt-2 text-sm">
                    Type your portal login or your personal email. We'll send the link to the personal email we have on file.
                </p>
            </div>

            @if(session('sent'))
                <div class="rounded-xl bg-green-50 border border-green-100 p-4 text-sm text-green-800" role="status">
                    <p class="font-semibold">Check your email</p>
                    <p class="mt-1">
                        If <strong>{{ old('email') }}</strong> belongs to a portal account, a reset link is on its way to your personal email.
                        It works for {{ max(1, intdiv((int) config('auth.passwords.users.expire', 60), 60)) }} hours. Please check your spam folder too.
                    </p>
                    <p class="mt-2">Nothing after 10 minutes? Write to
                        <a href="mailto:admissions@inspirecollegeoflearning.com" class="font-semibold underline">admissions@inspirecollegeoflearning.com</a>.
                    </p>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-xl bg-red-50 border border-red-100 p-4 text-sm text-red-700 font-medium" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 mb-1.5">Email address</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        placeholder="name@example.com"
                        class="ds-input block w-full rounded-xl border-slate-300 bg-slate-50 px-4 py-3 text-slate-900 placeholder:text-slate-400 focus:bg-white transition-all text-[16px] sm:text-sm shadow-sm"
                        style="min-height: 48px;">
                </div>

                <button type="submit"
                    class="w-full flex items-center justify-center rounded-full bg-[#8624E1] py-3.5 px-4 text-sm font-bold text-white shadow-lg hover:bg-[#6B17B8] transition-all duration-200">
                    Email me a reset link
                </button>
            </form>

            <p class="text-center text-sm">
                <a href="{{ route('portal.login') }}" class="font-semibold text-[#29104A] hover:text-[#8624E1]">&larr; Back to sign in</a>
            </p>
        </div>
    </div>
</body>
</html>
