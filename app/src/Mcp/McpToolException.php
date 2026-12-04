<?php

namespace App\Mcp;

use RuntimeException;

/** Fehler, der als verständliche Meldung an Claude zurückgeht (Tool-Ergebnis mit isError) */
class McpToolException extends RuntimeException
{
}
