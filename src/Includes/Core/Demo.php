<?php

/**
 * ProjectPress Demo User Manager
 *
 * Installs and removes 28 demonstration WordPress users.
 *
 * IMPORTANT:
 * - Execute within WordPress.
 * - Intended for development and staging environments.
 * - Removal permanently deletes installer-created accounts.
 */
namespace ProjectPress\Includes\Core;

if (!defined("ABSPATH")) {
    exit();
}

final class Demo {
    /**
     * Metadata identifying accounts created by this installer.
     */
    private const USER_META_KEY = "_projectpress_demo_user";
    /**
     * Install demo data
     *
     * @since 1.0.0
     */
    public static function install(): void {
        self::install_demo_users();
    }
    /**
     * Demo account definitions.
     */
    private static function demo_users(): array {
        return [
            // Original 8 users
            ["demo_admin", "Demo", "Administrator", "administrator"],
            ["demo_manager", "James", "Wilson", "subscriber"],
            ["demo_teamlead", "Sarah", "Mitchell", "subscriber"],
            ["demo_developer1", "Michael", "Brown", "subscriber"],
            ["demo_developer2", "Emily", "Taylor", "subscriber"],
            ["demo_designer", "Olivia", "Harris", "subscriber"],
            ["demo_tester", "Daniel", "Clark", "subscriber"],
            ["demo_client", "Robert", "Evans", "subscriber"],

            // Additional 20 users
            ["demo_user09", "Thomas", "Anderson", "subscriber"],
            ["demo_user10", "Charlotte", "Bennett", "subscriber"],
            ["demo_user11", "William", "Carter", "subscriber"],
            ["demo_user12", "Amelia", "Davies", "subscriber"],
            ["demo_user13", "George", "Edwards", "subscriber"],
            ["demo_user14", "Isabella", "Foster", "subscriber"],
            ["demo_user15", "Harry", "Green", "subscriber"],
            ["demo_user16", "Sophia", "Hughes", "subscriber"],
            ["demo_user17", "Jack", "Jackson", "subscriber"],
            ["demo_user18", "Grace", "King", "subscriber"],
            ["demo_user19", "Noah", "Lewis", "subscriber"],
            ["demo_user20", "Freya", "Morgan", "subscriber"],
            ["demo_user21", "Oliver", "Nelson", "subscriber"],
            ["demo_user22", "Lily", "Parker", "subscriber"],
            ["demo_user23", "Leo", "Roberts", "subscriber"],
            ["demo_user24", "Ella", "Scott", "subscriber"],
            ["demo_user25", "Arthur", "Turner", "subscriber"],
            ["demo_user26", "Mia", "Walker", "subscriber"],
            ["demo_user27", "Oscar", "White", "subscriber"],
            ["demo_user28", "Ava", "Young", "subscriber"],
        ];
    }

    /**
     * Install demo accounts.
     *
     * @return array Installation results.
     */
    private static function install_demo_users(): array {
        if (!current_user_can("create_users")) {
            return [
                "error" => "Insufficient permissions to create users.",
            ];
        }

        $results = [
            "created" => [],
            "skipped" => [],
            "failed" => [],
        ];

        foreach (self::demo_users() as [$username, $first, $last, $role]) {
            if (username_exists($username)) {
                $results["skipped"][] = $username;
                continue;
            }

            $email = $username . "@example.com";

            if (email_exists($email)) {
                $results["skipped"][] = $username;
                continue;
            }

            $password = wp_generate_password(20, true, true);

            $userId = wp_insert_user([
                "user_login" => $username,
                "user_pass" => $password,
                "user_email" => $email,
                "first_name" => $first,
                "last_name" => $last,
                "display_name" => $first . " " . $last,
                "role" => $role,
            ]);

            if (is_wp_error($userId)) {
                $results["failed"][$username] = $userId->get_error_message();

                continue;
            }

            // Mark the account as created by this installer.
            update_user_meta($userId, self::USER_META_KEY, "1");

            $results["created"][$username] = [
                "id" => $userId,
                "username" => $username,
                "password" => $password,
                "role" => $role,
            ];
        }

        return $results;
    }

    /**
     * Remove demo accounts created by this installer.
     *
     * @return array Removal results.
     */
    public static function remove_demo_users(): array {
        if (!current_user_can("delete_users")) {
            return [
                "error" => "Insufficient permissions to delete users.",
            ];
        }

        require_once ABSPATH . "wp-admin/includes/user.php";

        $results = [
            "removed" => [],
            "failed" => [],
        ];

        $users = get_users([
            "meta_key" => self::USER_META_KEY,
            "meta_value" => "1",
            "fields" => "all",
        ]);

        foreach ($users as $user) {
            // Never delete the currently authenticated account.
            if ((int) $user->ID === get_current_user_id()) {
                $results["failed"][] = [
                    "username" => $user->user_login,
                    "reason" => "Cannot delete current user.",
                ];

                continue;
            }

            // Only remove accounts from our defined demo list.
            $allowedUsernames = array_column(self::demo_users(), 0);

            if (!in_array($user->user_login, $allowedUsernames, true)) {
                continue;
            }

            // Reassign authored content to the current administrator.
            $deleted = wp_delete_user($user->ID, get_current_user_id());

            if ($deleted) {
                $results["removed"][] = $user->user_login;
            } else {
                $results["failed"][] = [
                    "username" => $user->user_login,
                    "reason" => "WordPress could not delete the account.",
                ];
            }
        }

        return $results;
    }

    /**
     * Count installed demo accounts.
     */
    public static function count(): int {
        return count(
            get_users([
                "meta_key" => self::USER_META_KEY,
                "meta_value" => "1",
                "fields" => "ID",
            ]),
        );
    }
}
