{{-- Demo partner portal banner (17 Dec 2026): shown on every page when DEMO_MODE is on. --}}
@if(!empty($demoMode))
    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="note">
        <strong>Demo portal.</strong>
        Everything here is sample data for a walkthrough. No emails are sent and no real payments are taken.
        @isset($demoDetails)
            Payment proofs you upload are approved automatically after about a minute, and the demo resets every night.
        @endisset
    </div>
@endif
