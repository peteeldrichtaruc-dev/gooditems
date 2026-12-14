<?php

namespace App\Exceptions;

use RuntimeException;

/** The basket changed between review and placing; the message says how, in the shopper's words. */
class CheckoutChanged extends RuntimeException {}
