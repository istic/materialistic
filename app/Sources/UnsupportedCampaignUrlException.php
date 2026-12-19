<?php

namespace App\Sources;

use RuntimeException;

/** The URL cannot be handled automatically; the message is safe to show to the user. */
class UnsupportedCampaignUrlException extends RuntimeException {}
