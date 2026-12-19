<?php

namespace App\Sources;

use RuntimeException;

/** A fetch or parse failure; the message is for logs, never shown to the user. */
class CampaignSourceException extends RuntimeException {}
