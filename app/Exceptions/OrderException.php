<?php

namespace App\Exceptions;

use RuntimeException;

/** A problem the customer can understand while placing or cancelling an order. */
class OrderException extends RuntimeException
{
}