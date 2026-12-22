<?php

return [
    'user_model' => null, // Defaults to auth.providers.users.model.
    'user_table' => 'users',
    'guard' => 'web',
    // Null uses native bigint identities. To enable Shortflake use:
    // Skrynya\Laravel\Shortflake\Identifiers\ShortflakeIdGenerator::class.
    'id_generator' => null,
    'load_migrations' => true,
    'route_parameter' => 'organization',
];
