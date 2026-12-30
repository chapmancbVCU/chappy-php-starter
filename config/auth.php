<?php
/**
 * Authentication Configuration.
 */

 return [
    // The model the framework uses for users.  Must extend Core\Models\User.
    'user_model' => App\Models\Users::class,

    // ACLs for the first user that registers.  Any that are missing from the acl 
    // table are added.  Names must match app/acl.json.
    'first_user_acls' => ['Admin', 'DBInspector'],
];
