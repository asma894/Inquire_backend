<?php

namespace App\Helpers;

class MenuHelper
{
    public static function getMenuGroups(): array
    {
        $user = auth()->user();
        $isSuperAdmin = $user && $user->isSuperAdmin();

        $managementItems = [];

        // ── User Management ───────────────────────────────────────────────────
        if ($isSuperAdmin || ($user && $user->hasAnyPermission([
            'consult_user_list', 'create_user', 'edit_user', 'delete_user',
            'activate_user', 'deactivate_user',
        ]))) {
            $userSubItems = [];

            if ($isSuperAdmin || $user->hasPermissionTo('consult_user_list')) {
                $userSubItems[] = ['name' => 'All Users',  'path' => '/users'];
            }
            if ($isSuperAdmin) {
                $userSubItems[] = ['name' => 'Add User', 'path' => '/users/create'];
            }

            if (! empty($userSubItems)) {
                $managementItems[] = [
                    'icon' => 'users-manage',
                    'name' => 'User Management',
                    'subItems' => $userSubItems,
                ];
            }
        }

        // ── Role Management ───────────────────────────────────────────────────
        if ($isSuperAdmin || ($user && $user->hasAnyPermission([
            'consult_roles_list', 'create_role', 'edit_role', 'delete_role',
        ]))) {
            $roleSubItems = [['name' => 'All Roles', 'path' => '/roles']];
            if ($isSuperAdmin || $user->hasPermissionTo('create_role')) {
                $roleSubItems[] = ['name' => 'Create Role', 'path' => '/roles/create'];
            }
            $managementItems[] = [
                'icon' => 'shield',
                'name' => 'Role Management',
                'subItems' => $roleSubItems,
            ];
        }

        // ── Audit Logs ────────────────────────────────────────────────────────
        if ($isSuperAdmin || ($user && $user->hasPermissionTo('consult_logs'))) {
            $managementItems[] = [
                'icon' => 'audit-log',
                'name' => 'Audit Logs',
                'path' => '/audit-logs',
            ];
        }

        // ── Support ───────────────────────────────────────────────────────────
        if ($isSuperAdmin || ($user && $user->hasAnyPermission([
            'support.view', 'support.reply', 'support.close', 'support.delete',
        ]))) {
            $managementItems[] = [
                'icon' => 'support',
                'name' => 'Support',
                'path' => '/support',
            ];
        }

        // ── AI ────────────────────────────────────────────────────────────────
        if ($isSuperAdmin || ($user && $user->hasAnyPermission([
            'ai.logs.view', 'ai.stats.view', 'ai.config.manage',
        ]))) {
            $subItems = [];
            if ($isSuperAdmin || $user->hasPermissionTo('ai.config.manage')) {
                $subItems[] = ['name' => 'AI Configuration', 'path' => '/ai-config'];
            }
            if ($isSuperAdmin || $user->hasAnyPermission(['ai.logs.view', 'ai.stats.view'])) {
                $subItems[] = ['name' => 'AI Usage', 'path' => '/ai-logs'];
            }
            if (! empty($subItems)) {
                $managementItems[] = [
                    'icon' => 'ai',
                    'name' => 'AI',
                    'subItems' => $subItems,
                ];
            }
        }

        // ── Dataset Providers — superadmin only ───────────────────────────────
        if ($isSuperAdmin) {
            $managementItems[] = [
                'icon' => 'database',
                'name' => 'Dataset Providers',
                'path' => '/providers',
            ];
        }

        // ── Billing — superadmin only ─────────────────────────────────────────
        if ($isSuperAdmin) {
            $managementItems[] = [
                'icon' => 'credit-card',
                'name' => 'Billing',
                'subItems' => [
                    ['name' => 'Plans',         'path' => '/plans'],
                    ['name' => 'Subscriptions', 'path' => '/subscriptions'],
                ],
            ];
        }

        // ── Security — superadmin only ────────────────────────────────────────
        if ($isSuperAdmin) {
            $managementItems[] = [
                'icon' => 'lock',
                'name' => 'Security',
                'path' => '/security',
            ];
        }

        $groups = [
            [
                'title' => 'Main',
                'items' => [
                    ['icon' => 'grid',        'name' => 'Dashboard',  'path' => '/'],
                    ['icon' => 'user-circle', 'name' => 'My Profile', 'path' => '/profile'],
                ],
            ],
        ];

        if (! empty($managementItems)) {
            $groups[] = [
                'title' => 'Management',
                'items' => $managementItems,
            ];
        }

        return $groups;
    }

    public static function getIconSvg(string $icon): string
    {
        $icons = [
            'grid' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M2.5 3.75C2.5 3.05964 3.05964 2.5 3.75 2.5H7.91667C8.60702 2.5 9.16667 3.05964 9.16667 3.75V7.91667C9.16667 8.60702 8.60702 9.16667 7.91667 9.16667H3.75C3.05964 9.16667 2.5 8.60702 2.5 7.91667V3.75ZM10.8333 3.75C10.8333 3.05964 11.393 2.5 12.0833 2.5H16.25C16.9404 2.5 17.5 3.05964 17.5 3.75V7.91667C17.5 8.60702 16.9404 9.16667 16.25 9.16667H12.0833C11.393 9.16667 10.8333 8.60702 10.8333 7.91667V3.75ZM2.5 12.0833C2.5 11.393 3.05964 10.8333 3.75 10.8333H7.91667C8.60702 10.8333 9.16667 11.393 9.16667 12.0833V16.25C9.16667 16.9404 8.60702 17.5 7.91667 17.5H3.75C3.05964 17.5 2.5 16.9404 2.5 16.25V12.0833ZM10.8333 12.0833C10.8333 11.393 11.393 10.8333 12.0833 10.8333H16.25C16.9404 10.8333 17.5 11.393 17.5 12.0833V16.25C17.5 16.9404 16.9404 17.5 16.25 17.5H12.0833C11.393 17.5 10.8333 16.9404 10.8333 16.25V12.0833Z"/></svg>',
            'user-circle' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M10 1.66667C5.39763 1.66667 1.66667 5.39763 1.66667 10C1.66667 14.6024 5.39763 18.3333 10 18.3333C14.6024 18.3333 18.3333 14.6024 18.3333 10C18.3333 5.39763 14.6024 1.66667 10 1.66667ZM7.5 8.33333C7.5 6.9526 8.61929 5.83333 10 5.83333C11.3807 5.83333 12.5 6.9526 12.5 8.33333C12.5 9.71405 11.3807 10.8333 10 10.8333C8.61929 10.8333 7.5 9.71405 7.5 8.33333ZM5.27259 14.2226C5.92452 12.9359 7.35341 12.0833 10 12.0833C12.6466 12.0833 14.0755 12.9359 14.7274 14.2226C13.4088 15.6156 11.8051 16.25 10 16.25C8.19493 16.25 6.59117 15.6156 5.27259 14.2226Z"/></svg>',
            'users-manage' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>',
            'shield' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M10 1.66667L3.33333 4.16667V9.16667C3.33333 13.0833 6.16667 16.75 10 17.5C13.8333 16.75 16.6667 13.0833 16.6667 9.16667V4.16667L10 1.66667ZM13.0893 8.08926C13.4147 7.76382 13.4147 7.23618 13.0893 6.91074C12.7638 6.58531 12.2362 6.58531 11.9107 6.91074L9.16667 9.65482L8.08926 8.57741C7.76382 8.25198 7.23618 8.25198 6.91074 8.57741C6.58531 8.90285 6.58531 9.43049 6.91074 9.75592L8.57741 11.4226C8.90285 11.748 9.43049 11.748 9.75592 11.4226L13.0893 8.08926Z"/></svg>',
            'audit-log' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M7.5 1.66667C7.5 1.20643 7.8731 0.833333 8.33333 0.833333H11.6667C12.1269 0.833333 12.5 1.20643 12.5 1.66667C12.5 2.1269 12.1269 2.5 11.6667 2.5H8.33333C7.8731 2.5 7.5 2.1269 7.5 1.66667ZM4.16667 2.5C3.24619 2.5 2.5 3.24619 2.5 4.16667V16.6667C2.5 17.5871 3.24619 18.3333 4.16667 18.3333H15.8333C16.7538 18.3333 17.5 17.5871 17.5 16.6667V4.16667C17.5 3.24619 16.7538 2.5 15.8333 2.5H14.1667C14.1667 3.42048 13.4205 4.16667 12.5 4.16667H7.5C6.57952 4.16667 5.83333 3.42048 5.83333 2.5H4.16667ZM13.0893 8.42259C13.4147 8.09715 13.4147 7.56951 13.0893 7.24408C12.7638 6.91864 12.2362 6.91864 11.9107 7.24408L9.16667 9.98816L8.08926 8.91074C7.76382 8.58531 7.23618 8.58531 6.91074 8.91074C6.58531 9.23618 6.58531 9.76382 6.91074 10.0893L8.57741 11.7559C8.90285 12.0814 9.43049 12.0814 9.75592 11.7559L13.0893 8.42259Z"/></svg>',
            'support' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 17h-2v-2h2v2zm2.07-7.75l-.9.92C13.45 12.9 13 13.5 13 15h-2v-.5c0-1.1.45-2.1 1.17-2.83l1.24-1.26c.37-.36.59-.86.59-1.41 0-1.1-.9-2-2-2s-2 .9-2 2H8c0-2.21 1.79-4 4-4s4 1.79 4 4c0 .88-.36 1.68-.93 2.25z"/></svg>',
            'ai' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 2a2 2 0 0 1 2 2c0 .74-.4 1.39-1 1.73V7h1a7 7 0 0 1 7 7h1a1 1 0 0 1 0 2h-1v1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-1H2a1 1 0 0 1 0-2h1a7 7 0 0 1 7-7h1V5.73c-.6-.34-1-.99-1-1.73a2 2 0 0 1 2-2zM9 9a5 5 0 0 0-5 5v3h16v-3a5 5 0 0 0-5-5H9zm1 3a1 1 0 1 1 0 2 1 1 0 0 1 0-2zm4 0a1 1 0 1 1 0 2 1 1 0 0 1 0-2z"/></svg>',
            'database' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 3C7.03 3 3 4.79 3 7v10c0 2.21 4.03 4 9 4s9-1.79 9-4V7c0-2.21-4.03-4-9-4zm0 2c4.42 0 7 .99 7 2s-2.58 2-7 2-7-.99-7-2 2.58-2 7-2zm0 14c-4.42 0-7-.99-7-2v-2.08c1.5 1.02 4.24 1.58 7 1.58s5.5-.56 7-1.58V17c0 1.01-2.58 2-7 2zm0-6c-4.42 0-7-.99-7-2V8.92c1.5 1.02 4.24 1.58 7 1.58s5.5-.56 7-1.58V11c0 1.01-2.58 2-7 2z"/></svg>',
            'credit-card' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M20 4H4c-1.11 0-2 .89-2 2v12c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V6c0-1.11-.89-2-2-2zm0 14H4v-6h16v6zm0-10H4V6h16v2z"/></svg>',
            'ai-logs' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4zm2.5 2.1h-15V5h15v14.1zm0-16.1h-15C3.1 3 2 4.1 2 5.3V19c0 1.1 1.1 2 2.5 2h15c1.4 0 2.5-.9 2.5-2V5.3C22 4.1 20.9 3 19.5 3z"/></svg>',
            'dataset' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M3 5a2 2 0 012-2h14a2 2 0 012 2v2a2 2 0 01-2 2H5a2 2 0 01-2-2V5zm0 6a2 2 0 012-2h14a2 2 0 012 2v2a2 2 0 01-2 2H5a2 2 0 01-2-2v-2zm0 6a2 2 0 012-2h14a2 2 0 012 2v2a2 2 0 01-2 2H5a2 2 0 01-2-2v-2z"/></svg>',
            'lock' => '<svg class="fill-current" width="20" height="20" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path d="M12 1a5 5 0 00-5 5v3H6a2 2 0 00-2 2v9a2 2 0 002 2h12a2 2 0 002-2v-9a2 2 0 00-2-2h-1V6a5 5 0 00-5-5zm3 8H9V6a3 3 0 016 0v3zm-3 4a2 2 0 011 3.73V19a1 1 0 01-2 0v-2.27A2 2 0 0112 13z"/></svg>',
        ];

        return $icons[$icon] ?? '<svg class="fill-current" width="20" height="20" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><circle cx="10" cy="10" r="7" fill="none" stroke="currentColor" stroke-width="1.5"/></svg>';
    }
}
