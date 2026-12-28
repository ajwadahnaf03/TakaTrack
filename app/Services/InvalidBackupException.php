<?php

namespace App\Services;

use RuntimeException;

/** The uploaded file cannot be restored. The message is shown to the user. */
class InvalidBackupException extends RuntimeException {}
