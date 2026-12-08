<?php

namespace App\Libraries\Tts;

use App\Models\Tts\TtsPronunciationModel;

class TextChunkerService
{
    private const HONORIFIC_ABBREVIATIONS = [
        'Brgy.', 'Hon.', 'Atty.', 'Engr.', 'Dr.', 'Sec.', 'No.', 'Inc.',
        'Mr.', 'Mrs.', 'Ms.', 'Jr.', 'Sr.', 'St.', 'Pres.', 'Gov.',
        'Rep.', 'Sen.', 'Res.', 'Ord.', 'Art.', 'Prof.', 'Gen.', 'Col.',
    ];

    private TtsPronunciationModel $pronunciationModel;

    public function __construct(?TtsPronunciationModel $pronunciationModel = null)
    {
        $this->pronunciationModel = $pronunciationModel ?? new TtsPronunciationModel();
    }

    /**
     * Normalizes text using pronunciation lexicon while masking SSML-Lite tags,
     * and returns both normalized text and applied rule count.
     *
     * @return array{normalized_text: string, rules_applied: int}
     */
    public function normalizeText(string $inputText, ?int $userId = null): array
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", $inputText));
        if ($text === '') {
            return ['normalized_text' => '', 'rules_applied' => 0];
        }

        // 1. Mask [pause:Xms], [pause:Xs], and [say as="phonetic"]...[/say]
        $masks = [];
        $text  = preg_replace_callback(
            '/\[pause\s*:\s*(\d+(?:\.\d+)?)\s*(ms|s)\]/i',
            static function (array $m) use (&$masks): string {
                $token         = '__TTS_PAUSE_' . count($masks) . '__';
                $ms            = strtolower($m[2]) === 's' ? (int) round((float) $m[1] * 1000) : (int) $m[1];
                $ms            = max(50, min(10000, $ms));
                $masks[$token] = '[pause:' . $ms . 'ms]';
                return ' ' . $token . ' ';
            },
            $text
        ) ?? $text;

        $text = preg_replace_callback(
            '/\[say\s+as\s*=\s*"phonetic"\s*\](.*?)\[\/say\]/is',
            static function (array $m) use (&$masks): string {
                $token         = '__TTS_PHONETIC_' . count($masks) . '__';
                $masks[$token] = trim($m[1]);
                return $token;
            },
            $text
        ) ?? $text;

        // 2. Apply ordered pronunciation rules (personal overrides global)
        $rules        = $this->pronunciationModel->getOrderedActiveRules($userId);
        $rulesApplied = 0;

        foreach ($rules as $rule) {
            $pattern     = (string) ($rule['term_pattern'] ?? '');
            $replacement = (string) ($rule['phonetic_replacement'] ?? '');
            if ($pattern === '') {
                continue;
            }

            if ((int) ($rule['is_regex'] ?? 0) === 1) {
                $delimited = '~' . str_replace('~', '\~', $pattern) . '~u';
                $count     = 0;
                $replaced  = @preg_replace($delimited, $replacement, $text, -1, $count);
                if ($replaced !== null && $count > 0) {
                    $text = $replaced;
                    $rulesApplied += $count;
                }
            } else {
                $count = 0;
                $text  = str_ireplace($pattern, $replacement, $text, $count);
                $rulesApplied += $count;
            }
        }

        // 3. Unmask tags
        if ($masks !== []) {
            $text = strtr($text, $masks);
        }

        // Collapse excessive horizontal spaces while preserving newlines
        $text = preg_replace('/[ \t]{2,}/', ' ', $text) ?? $text;

        return [
            'normalized_text' => trim($text),
            'rules_applied'   => $rulesApplied,
        ];
    }

    /**
     * Splits normalized text into ordered chunks of ~280-420 characters with pause_after_ms.
     *
     * @return list<array{chunk_index: int, chunk_text: string, pause_after_ms: int}>
     */
    public function chunkText(
        string $normalizedText,
        int $targetChars = 380,
        float $pauseMultiplier = 1.0,
        int $defaultSentencePauseMs = 250
    ): array {
        $text = trim($normalizedText);
        if ($text === '') {
            return [];
        }

        $targetChars     = max(200, min(450, $targetChars));
        $maxChars        = min(440, $targetChars + 40);
        $pauseMultiplier = max(0.5, min(2.0, $pauseMultiplier));

        // Tier 1: Split on explicit [pause:Xms] markers
        $explicitSegments = preg_split(
            '/(\[pause:\d+ms\])/i',
            $text,
            -1,
            PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY
        ) ?: [$text];

        $rawUnits = [];
        for ($i = 0; $i < count($explicitSegments); $i++) {
            $seg = trim($explicitSegments[$i]);
            if ($seg === '' || preg_match('/^\[pause:(\d+)ms\]$/i', $seg)) {
                continue;
            }

            $explicitPause = 0;
            if (isset($explicitSegments[$i + 1]) && preg_match('/^\[pause:(\d+)ms\]$/i', trim($explicitSegments[$i + 1]), $pm)) {
                $explicitPause = (int) round((int) $pm[1] * $pauseMultiplier);
            }

            // Tier 2: Paragraph breaks
            $paragraphs = preg_split('/\n\s*\n+/', $seg) ?: [$seg];
            $pCount     = count($paragraphs);
            foreach ($paragraphs as $pIdx => $para) {
                $para = trim((string) preg_replace('/\s+/', ' ', $para));
                if ($para === '') {
                    continue;
                }
                $isLastPara = ($pIdx === $pCount - 1);
                $pauseMs    = $isLastPara && $explicitPause > 0
                    ? $explicitPause
                    : ($isLastPara ? 0 : (int) round(700 * $pauseMultiplier));

                $rawUnits[] = ['text' => $para, 'pause_after_ms' => $pauseMs];
            }
        }

        // Tier 3 & 4: Sentence & clause splitting when unit exceeds $maxChars
        $chunks = [];
        $idx    = 0;

        foreach ($rawUnits as $unit) {
            $unitText  = $unit['text'];
            $unitPause = $unit['pause_after_ms'];

            if (mb_strlen($unitText) <= $maxChars) {
                $chunks[] = [
                    'chunk_index'    => $idx++,
                    'chunk_text'     => $unitText,
                    'pause_after_ms' => $unitPause > 0 ? $unitPause : (int) round($defaultSentencePauseMs * $pauseMultiplier),
                ];
                continue;
            }

            $sentences = $this->splitSentencesWithGuards($unitText);
            $buffer    = '';
            $sCount    = count($sentences);

            foreach ($sentences as $sIdx => $sentence) {
                $sentence = trim($sentence);
                if ($sentence === '') {
                    continue;
                }

                if (mb_strlen($sentence) > $maxChars) {
                    if ($buffer !== '') {
                        $chunks[] = [
                            'chunk_index'    => $idx++,
                            'chunk_text'     => trim($buffer),
                            'pause_after_ms' => (int) round($defaultSentencePauseMs * $pauseMultiplier),
                        ];
                        $buffer = '';
                    }
                    $clauses = $this->splitClausesFallback($sentence, $targetChars, $maxChars);
                    $cCount  = count($clauses);
                    foreach ($clauses as $cIdx => $clause) {
                        $isFinal  = ($sIdx === $sCount - 1) && ($cIdx === $cCount - 1);
                        $chunks[] = [
                            'chunk_index'    => $idx++,
                            'chunk_text'     => trim($clause),
                            'pause_after_ms' => $isFinal && $unitPause > 0
                                ? $unitPause
                                : (int) round(($isFinal ? $defaultSentencePauseMs : 150) * $pauseMultiplier),
                        ];
                    }
                    continue;
                }

                $candidate = $buffer === '' ? $sentence : ($buffer . ' ' . $sentence);
                if (mb_strlen($candidate) <= $targetChars) {
                    $buffer = $candidate;
                } else {
                    if ($buffer !== '') {
                        $chunks[] = [
                            'chunk_index'    => $idx++,
                            'chunk_text'     => trim($buffer),
                            'pause_after_ms' => (int) round($defaultSentencePauseMs * $pauseMultiplier),
                        ];
                    }
                    $buffer = $sentence;
                }
            }

            if ($buffer !== '') {
                $chunks[] = [
                    'chunk_index'    => $idx++,
                    'chunk_text'     => trim($buffer),
                    'pause_after_ms' => $unitPause > 0 ? $unitPause : (int) round($defaultSentencePauseMs * $pauseMultiplier),
                ];
            }
        }

        // Remove trailing pause on the very last chunk (handled by tail_padding_ms)
        if ($chunks !== []) {
            $chunks[count($chunks) - 1]['pause_after_ms'] = 0;
        }

        return $chunks;
    }

    /**
     * @return list<string>
     */
    private function splitSentencesWithGuards(string $text): array
    {
        $placeholders = [];
        $masked       = $text;

        foreach (self::HONORIFIC_ABBREVIATIONS as $abbr) {
            $token = '__ABBR_' . count($placeholders) . '__';
            if (stripos($masked, $abbr) !== false) {
                $placeholders[$token] = $abbr;
                $masked = str_ireplace($abbr, $token, $masked);
            }
        }

        // Also guard decimal numbers like 1.50 or 10.5
        $masked = preg_replace('/(\d)\.(\d)/', '$1__DEC__$2', $masked) ?? $masked;

        $parts = preg_split('/(?<=[.!?])\s+(?=[A-Z0-9"(\[])/u', $masked) ?: [$masked];

        $out = [];
        foreach ($parts as $part) {
            $restored = str_replace('__DEC__', '.', $part);
            if ($placeholders !== []) {
                $restored = strtr($restored, $placeholders);
            }
            $out[] = trim($restored);
        }

        return $out;
    }

    /**
     * @return list<string>
     */
    private function splitClausesFallback(string $sentence, int $targetChars, int $maxChars): array
    {
        $clauses = preg_split('/(?<=[;:—,])\s+/u', $sentence) ?: [$sentence];
        $result  = [];
        $buffer  = '';

        foreach ($clauses as $clause) {
            $clause = trim($clause);
            if ($clause === '') {
                continue;
            }

            if (mb_strlen($clause) > $maxChars) {
                if ($buffer !== '') {
                    $result[] = $buffer;
                    $buffer   = '';
                }
                // Hard word-wrap fallback
                $words = preg_split('/\s+/', $clause) ?: [$clause];
                $wBuf  = '';
                foreach ($words as $word) {
                    $cand = $wBuf === '' ? $word : ($wBuf . ' ' . $word);
                    if (mb_strlen($cand) <= $targetChars) {
                        $wBuf = $cand;
                    } else {
                        if ($wBuf !== '') {
                            $result[] = $wBuf;
                        }
                        $wBuf = $word;
                    }
                }
                if ($wBuf !== '') {
                    $result[] = $wBuf;
                }
                continue;
            }

            $cand = $buffer === '' ? $clause : ($buffer . ' ' . $clause);
            if (mb_strlen($cand) <= $targetChars) {
                $buffer = $cand;
            } else {
                if ($buffer !== '') {
                    $result[] = $buffer;
                }
                $buffer = $clause;
            }
        }

        if ($buffer !== '') {
            $result[] = $buffer;
        }

        return $result;
    }
}
