<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Another picker claimed some of the units a new pick list was about to take, between reading
 * them and claiming them. App\Services\Picking::start() catches it and tries again with fresh
 * units; nobody outside it should see one.
 */
class PickListConflict extends RuntimeException {}
