<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Nubicus\PlatformCore\Application\UseCases\RegisterWorkspace;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('boltoni:bootstrap-admins', function (RegisterWorkspace $registerWorkspace) {
    $superEmail = trim((string) env('SUPER_ADMIN_EMAIL', 'admin@erpmarket.com'));
    $superPassword = (string) env('SUPER_ADMIN_PASSWORD', 'Admin@123');
    $superName = trim((string) env('SUPER_ADMIN_NAME', 'Platform Super Admin')) ?: 'Platform Super Admin';

    if ($superEmail !== '' && $superPassword !== '') {
        /** @var User|null $superUser */
        $superUser = User::query()->where('email', $superEmail)->first();

        if ($superUser === null) {
            $result = $registerWorkspace->execute(
                name: $superName,
                email: $superEmail,
                password: $superPassword,
                tenantName: 'Boltoni Platform HQ',
                companyName: 'Boltoni Global HQ',
            );
            $superUser = $result['user'];
        } else {
            $superUser->forceFill([
                'name' => $superName,
                'password' => Hash::make($superPassword),
            ]);
        }

        $superUser->forceFill([
            'is_super_admin' => true,
            'is_developer' => true,
        ])->save();

        $this->info("Super Admin ready: {$superEmail}");
    }

    $devEmail = trim((string) env('DEVELOPER_EMAIL', 'dev@erpmarket.com'));
    $devPassword = (string) env('DEVELOPER_PASSWORD', 'Dev@12345');
    $devName = trim((string) env('DEVELOPER_NAME', 'Platform Developer')) ?: 'Platform Developer';

    if ($devEmail !== '' && $devPassword !== '' && strcasecmp($devEmail, $superEmail) !== 0) {
        /** @var User|null $devUser */
        $devUser = User::query()->where('email', $devEmail)->first();

        if ($devUser === null) {
            $result = $registerWorkspace->execute(
                name: $devName,
                email: $devEmail,
                password: $devPassword,
                tenantName: 'Boltoni Engineering',
                companyName: 'DevOps & Engineering',
            );
            $devUser = $result['user'];
        } else {
            $devUser->forceFill([
                'name' => $devName,
                'password' => Hash::make($devPassword),
            ]);
        }

        $devUser->forceFill([
            'is_developer' => true,
        ])->save();

        $this->info("Developer account ready: {$devEmail}");
    }
})->purpose('Bootstrap Super Admin and Developer accounts from environment variables');
