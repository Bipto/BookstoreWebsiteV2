<?php

require_once '/var/www/shared/rest_builder.php';
require_once '/var/www/shared/db/db.php';
require_once '/var/www/shared/db/postgres_compiler.php';

enum LoginStatus
{
    case NO_ACCOUNT;
    case INVALID_PASSWORD;
    case VALIDATED;
}

class AuthService
{
    public static function validateLogin(RelationalDatabase $db, string $email, string $password): ?LoginStatus
    {
        try {
            $queryBuilder = QueryBuilder::table('bookstore.users')
                ->select()
                ->where(new WhereGroup(new WhereEqual('email', new Constant($email))));

            $results = $db->executeAndReturnOne(
                new PostgresCompiler(),
                $queryBuilder
            );

            if ($results === false) {
                return LoginStatus::NO_ACCOUNT;
            }

            if (!$password)
                return LoginStatus::NO_ACCOUNT;

            if ($password && password_verify($password, $results['password']))
                return LoginStatus::VALIDATED;

            return null;
        } catch (Exception $e) {
            error_log($e->getMessage());
            return null;
        }
    }
}
