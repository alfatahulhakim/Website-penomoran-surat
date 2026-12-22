<x-layouts.admin title="Profil Pengguna">
    <x-page-header title="Pengaturan Profil" description="Perbarui informasi akun dan jaga keamanan akses Anda." />

    <div class="grid max-w-3xl gap-5">
        <x-card><div class="max-w-xl">@include('profile.partials.update-profile-information-form')</div></x-card>
        <x-card><div class="max-w-xl">@include('profile.partials.update-password-form')</div></x-card>
        <x-card><div class="max-w-xl">@include('profile.partials.delete-user-form')</div></x-card>
    </div>
</x-layouts.admin>
