<?php

namespace App\Debug;

use CodeIgniter\Debug\ExceptionHandler;

/**
 * CI4's trace masker expects every backtrace frame to contain an `args` key.
 * PHP can omit it for internal or incomplete frames, which otherwise causes a
 * second fatal error while the original exception is being rendered.
 */
class CimsExceptionHandler extends ExceptionHandler
{
    protected function maskSensitiveData(array $trace, array $keysToMask, string $path = ''): array
    {
        foreach ($trace as $index => $frame) {
            $trace[$index]['args'] = $frame['args'] ?? [];
        }

        return parent::maskSensitiveData($trace, $keysToMask, $path);
    }
}
