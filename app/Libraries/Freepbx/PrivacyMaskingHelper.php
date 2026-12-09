<?php

namespace App\Libraries\Freepbx;

use App\Models\PbxPermissionModel;
use App\Models\PbxSettingModel;

class PrivacyMaskingHelper
{
    /**
     * Sensitive social/health offices requiring strict RA 10173 masking.
     */
    private const STRICT_OFFICES = ['MSWDO', 'MHO'];

    /**
     * Corporate / institutional keywords that remain unmasked.
     */
    private const CORPORATE_PATTERN = '/\b(inc\.?|corp\.?|corporation|llc|ltd\.?|opc|co\.|company|foundation|association|cooperative|coop|barangay|lgu|municipal|municipality|office|department|enterprise|trading|hardware|pharmacy|hospital|school|church)\b/i';

    /**
     * Determines whether PII should be masked for the current viewer & office.
     */
    public static function shouldMask(
        ?string $officeCode,
        ?PbxPermissionModel $permModel = null,
        ?PbxSettingModel $settingModel = null,
        bool $isExport = false
    ): bool {
        $permModel    ??= new PbxPermissionModel();
        $settingModel ??= new PbxSettingModel();

        $canUnmask = $permModel->userHasAny(['pbx.pii.unmask']);
        if (! $canUnmask) {
            return true;
        }

        if ($isExport && (bool) $settingModel->getValue('privacy_mask_exports_default', true)) {
            return true;
        }

        $upperOffice = strtoupper(trim((string) $officeCode));
        if (
            in_array($upperOffice, self::STRICT_OFFICES, true)
            && (bool) $settingModel->getValue('privacy_mask_mswdo_strict', true)
        ) {
            // Even authorized users see masked MSWDO/MHO rows until explicit Reveal
            return true;
        }

        return false;
    }

    /**
     * Masks Philippine mobile/landline numbers per RA 10173 conventions:
     * - Mobile: 0917-***-4567
     * - Landline: (049) ***-1234
     * - Internal extensions (<= 5 digits) remain unmasked.
     */
    public static function maskPhone(?string $phone): string
    {
        $raw = trim((string) $phone);
        if ($raw === '') {
            return '';
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if (strlen($digits) <= 5) {
            return $raw;
        }

        // +639XXXXXXXXX -> 0917-***-4567
        if (str_starts_with($digits, '639') && strlen($digits) === 12) {
            $local = '0' . substr($digits, 2);
            return substr($local, 0, 4) . '-***-' . substr($local, -4);
        }

        // 09XXXXXXXXX -> 0917-***-4567
        if (str_starts_with($digits, '09') && strlen($digits) === 11) {
            return substr($digits, 0, 4) . '-***-' . substr($digits, -4);
        }

        // Landline with area code (e.g., 0495571234 or 0281234567)
        if (str_starts_with($digits, '0') && strlen($digits) >= 9) {
            $areaLen = str_starts_with($digits, '02') ? 2 : 3;
            $area = substr($digits, 0, $areaLen);
            return "({$area}) ***-" . substr($digits, -4);
        }

        // Generic fallback
        return substr($raw, 0, 3) . str_repeat('*', max(3, strlen($raw) - 6)) . substr($raw, -3);
    }

    /**
     * Masks personal citizen names (`J*** C***** D*** C***`) while leaving corporate/LGU names unmasked.
     */
    public static function maskName(?string $name): string
    {
        $raw = trim((string) $name);
        if ($raw === '' || strtoupper($raw) === 'UNKNOWN') {
            return $raw;
        }

        if (preg_match(self::CORPORATE_PATTERN, $raw) === 1) {
            return $raw;
        }

        $parts = preg_split('/\s+/', $raw) ?: [];
        $masked = [];
        foreach ($parts as $part) {
            $len = mb_strlen($part);
            if ($len <= 1) {
                $masked[] = $part;
            } else {
                $masked[] = mb_substr($part, 0, 1) . str_repeat('*', $len - 1);
            }
        }

        return implode(' ', $masked);
    }
}
