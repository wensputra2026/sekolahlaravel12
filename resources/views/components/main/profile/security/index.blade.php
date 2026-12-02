@props(['data' => null])
@php
    $defaultData = include resource_path('views/components/main/profile/security/data.php');
    $securityData = $data ?? $defaultData['defaultSecuritySettings'];
@endphp

<x-ui.card
    x-data="{
        twoFactorEnabled: {{ ($securityData['twoFactorEnabled'] ?? false) ? 'true' : 'false' }},
        toggle2fa() {
            fetch('{{ route('profile.2fa.toggle') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]') ? document.querySelector('meta[name=csrf-token]').getAttribute('content') : ''
                }
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    this.twoFactorEnabled = data.two_factor_enabled;
                }
            });
        }
    }"
    {{ $attributes->merge(['class' => 'rounded-2xl border border-gray-200 bg-white p-5 lg:p-6 dark:border-gray-700 dark:bg-white/3']) }}
>
    <h4 class="text-lg font-semibold text-gray-800 dark:text-white/90">Security</h4>

    <div class="mt-1">
        <x-main.profile.security.security-item
            title="Change Password"
            description="Receive real-time notifications and team alerts."
            has-divider
        >
            <x-slot:action>
                <x-ui.dialog>
                    <x-ui.button type="button" variant="outline" class="gap-2" @click="show()">
                        <x-svg.pencil class="size-5" />
                        <span>Change Password</span>
                    </x-ui.button>

                    <x-main.profile.security.change-password-modal />
                </x-ui.dialog>
            </x-slot:action>
        </x-main.profile.security.security-item>

        <x-main.profile.security.security-item
            title="Two-factor authentication (2FA)"
            description="Keep your account secure by enabling 2FA"
        >
            <x-slot:action>
                <div @click="toggle2fa()">
                    <x-ui.switch size="sm" model="twoFactorEnabled" aria-label="Toggle two-factor authentication" />
                </div>
            </x-slot:action>
        </x-main.profile.security.security-item>
    </div>
</x-ui.card>
