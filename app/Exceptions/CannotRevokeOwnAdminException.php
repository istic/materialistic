<?php

namespace App\Exceptions;

use RuntimeException;

class CannotRevokeOwnAdminException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('You cannot revoke your own admin role.');
    }
}
