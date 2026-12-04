<?php

namespace App\Exceptions;

use RuntimeException;

/** Checkout ditolak karena aturan bisnis (PO tutup, kuota penuh, dll). Pesannya aman ditampilkan ke pembeli. */
class CheckoutException extends RuntimeException {}
