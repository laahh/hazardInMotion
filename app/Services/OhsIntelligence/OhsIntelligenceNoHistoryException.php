<?php

namespace App\Services\OhsIntelligence;

use RuntimeException;

/** The source keeps no data for the selected past date: shown as "not available", never as zero. */
class OhsIntelligenceNoHistoryException extends RuntimeException
{
}
