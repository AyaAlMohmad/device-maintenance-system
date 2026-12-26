<?php

namespace App\Notifications;

use App\Enums\FaultStatus;
use App\Enums\MaintenanceType;
use App\Enums\UserRole;
use App\Models\Device;
use App\Models\Fault;
use App\Models\Lab;
use App\Models\Maintenance;
use App\Models\User;

class NotificationMessage
{
    /**
     * Parameters stored as enum values, translated when shown.
     */
    private const ENUMS = [
        'type' => MaintenanceType::class,
        'status' => FaultStatus::class,
        'role' => UserRole::class,
    ];

    /**
     * Translate a stored notification into the current language.
     *
     * Notifications stored before translation keys were saved only hold the final `message`.
     *
     * @param  array{key?: string, params?: array<string, string>, message?: string}  $data
     */
    public static function render(array $data): string
    {
        if (! isset($data['key'])) {
            return $data['message'] ?? '';
        }

        $params = $data['params'] ?? [];

        foreach (self::ENUMS as $name => $enum) {
            if (isset($params[$name])) {
                $params[$name] = $enum::from($params[$name])->label();
            }
        }

        return __($data['key'], $params);
    }

    /**
     * Get the page to open for the notification, unless its record was deleted or the user may not see it.
     *
     * A notification about an account leads to the user's page for those who may edit
     * it, to "my account" for its owner and to the dashboard for anyone else.
     *
     * @param  array{url?: string}  $data
     */
    public static function link(array $data, User $user): ?string
    {
        $url = $data['url'] ?? '';

        if (preg_match('#^/users/(\d+)/edit$#', $url, $matches)) {
            $account = User::find($matches[1]);

            return match (true) {
                $account === null => null,
                $user->can('update', $account) && ! $account->is($user) => url($url),
                $account->is($user) => route('account.edit'),
                default => route('dashboard'),
            };
        }

        if (! preg_match('#^/(faults|maintenances|devices|labs)/(\d+)$#', $url, $matches)) {
            return null;
        }

        $model = match ($matches[1]) {
            'faults' => Fault::class,
            'maintenances' => Maintenance::class,
            'devices' => Device::class,
            'labs' => Lab::class,
        };
        $record = $model::find($matches[2]);

        return $record !== null && $user->can('view', $record) ? url($url) : null;
    }
}
