<?php

namespace App\Services;

class SmsSegmentCalculator
{
    public function calculate(string $text): array
    {
        $gsmBasic = <<<'GSM'
@£$¥èéùìòÇ
Øø
ÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉ !"#¤%&'()*+,-./0123456789:;<=>?¡ABCDEFGHIJKLMNOPQRSTUVWXYZÄÖÑÜ§¿abcdefghijklmnopqrstuvwxyzäöñüà
GSM;
        $gsmExtension = "^{}\\[~]|€";
        $gsm = true;
        $units = 0;
        foreach (mb_str_split($text, 1, 'UTF-8') as $character) {
            if (str_contains($gsmExtension, $character)) $units += 2;
            elseif (str_contains($gsmBasic, $character)) $units++;
            else { $gsm = false; break; }
        }
        if (! $gsm) $units = mb_strlen($text, 'UTF-8');
        $single = $gsm ? 160 : 70;
        $multipart = $gsm ? 153 : 67;
        return ['encoding' => $gsm ? 'GSM-7' : 'UCS-2', 'units' => $units, 'segments' => $units === 0 ? 0 : ($units <= $single ? 1 : (int) ceil($units / $multipart))];
    }
}
