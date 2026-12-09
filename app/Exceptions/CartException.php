<?php

namespace App\Exceptions;

use RuntimeException;

/** A problem the customer can understand (out of stock, wrong size...). */
class CartException extends RuntimeException
{
}