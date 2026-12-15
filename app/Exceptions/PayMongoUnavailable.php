<?php

namespace App\Exceptions;

use RuntimeException;

/** A PayMongo call failed (not set up, unreachable, or refused). */
class PayMongoUnavailable extends RuntimeException {}
