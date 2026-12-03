<?php

declare(strict_types=1);

namespace Harvardartmuseums\HamAPI\Exceptions;

/**
 * The requested record does not exist (or is not public).
 *
 * The API reports this with HTTP 200 and a {"error":"Not found","status":404}
 * body, so the client inspects the body rather than the HTTP status.
 */
class RecordNotFoundException extends ApiRequestException {}
