<?php

namespace App\Exceptions;

/** PayMongo understood the request and said no (a 4xx, like "already paid"). */
class PayMongoRefused extends PayMongoUnavailable {}
