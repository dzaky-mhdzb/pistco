<?php

if (! function_exists('rupiah')) {
    /** Format angka menjadi "Rp25.000". */
    function rupiah(int|float|null $nilai): string
    {
        return 'Rp'.number_format((float) $nilai, 0, ',', '.');
    }
}
