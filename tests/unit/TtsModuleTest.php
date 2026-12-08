<?php

namespace Tests\Unit;

use App\Filters\TtsPermissionFilter;
use App\Libraries\Tts\TextChunkerService;
use App\Models\Tts\TtsAuditLogModel;
use App\Models\Tts\TtsPronunciationModel;
use App\Validation\TtsRules;
use CodeIgniter\Test\CIUnitTestCase;
use RuntimeException;

class TtsModuleTest extends CIUnitTestCase
{
    public function testSsrfKokoroEndpointValidation(): void
    {
        $rules = new TtsRules();
        $err   = null;

        $this->assertTrue($rules->valid_kokoro_endpoint('http://127.0.0.1:8880', $err));
        $this->assertTrue($rules->valid_kokoro_endpoint('http://localhost:8880', $err));
        $this->assertTrue($rules->valid_kokoro_endpoint('http://[::1]:8880', $err));

        $this->assertFalse($rules->valid_kokoro_endpoint('http://169.254.169.254/latest', $err));
        $this->assertFalse($rules->valid_kokoro_endpoint('http://10.0.0.5:8880', $err));
        $this->assertFalse($rules->valid_kokoro_endpoint('ftp://127.0.0.1:8880', $err));
    }

    public function testSafeRegexAndNumericBoundsValidation(): void
    {
        $rules = new TtsRules();
        $err   = null;

        $this->assertTrue($rules->valid_safe_regex('\bRA\s+(\d+)\b', $err));
        $this->assertFalse($rules->valid_safe_regex('(a+)+', $err));
        $this->assertFalse($rules->valid_safe_regex('([a-z]+)*', $err));

        $this->assertTrue($rules->valid_speech_rate('1.00', $err));
        $this->assertFalse($rules->valid_speech_rate('2.50', $err));

        $this->assertTrue($rules->valid_pitch_shift('-2.5', $err));
        $this->assertFalse($rules->valid_pitch_shift('6.0', $err));

        $this->assertTrue($rules->valid_pause_multiplier('1.5', $err));
        $this->assertFalse($rules->valid_pause_multiplier('3.0', $err));

        $this->assertTrue($rules->valid_tail_padding('250', $err));
        $this->assertFalse($rules->valid_tail_padding('1500', $err));

        $this->assertTrue($rules->valid_sync_lt_max(400, 25000, $err));
        $this->assertFalse($rules->valid_sync_lt_max(25000, 25000, $err));
    }

    public function testTextChunkerMasksTagsAndGuardsHonorifics(): void
    {
        $mockPron = $this->createMock(TtsPronunciationModel::class);
        $mockPron->method('getOrderedActiveRules')->willReturn([
            [
                'term_pattern'         => '\bBrgy\.?',
                'phonetic_replacement' => 'Barangay',
                'is_regex'             => 1,
                'priority_order'       => 20,
            ],
            [
                'term_pattern'         => 'Quinale',
                'phonetic_replacement' => 'Kee-nah-leh',
                'is_regex'             => 0,
                'priority_order'       => 40,
            ],
        ]);

        $chunker = new TextChunkerService($mockPron);
        $input   = 'Hon. Punong Barangay of Brgy. Quinale [pause:600ms] spoke about [say as="phonetic"]Quinale[/say].';
        $norm    = $chunker->normalizeText($input, 1);

        $this->assertSame(
            'Hon. Punong Barangay of Barangay Kee-nah-leh [pause:600ms] spoke about Quinale.',
            $norm['normalized_text']
        );
        $this->assertSame(2, $norm['rules_applied']);

        $chunks = $chunker->chunkText($norm['normalized_text'], 380, 1.0, 250);
        $this->assertCount(2, $chunks);
        $this->assertSame(600, $chunks[0]['pause_after_ms']);
        $this->assertSame(0, $chunks[1]['pause_after_ms']);
    }

    public function testAuditLogModelEnforcesAppendOnly(): void
    {
        $model = new TtsAuditLogModel();

        $this->expectException(RuntimeException::class);
        $model->update(1, ['event_type' => 'tampered']);
    }

    public function testPermissionFilterRoleMatrix(): void
    {
        $this->assertContains('tts.studio.access', TtsPermissionFilter::ROLE_PERMISSIONS['TTS_VIEWER']);
        $this->assertNotContains('tts.synthesize.sync', TtsPermissionFilter::ROLE_PERMISSIONS['TTS_VIEWER']);
        $this->assertContains('tts.synthesize.queue', TtsPermissionFilter::ROLE_PERMISSIONS['TTS_CREATOR']);
        $this->assertContains('tts.lexicon.global', TtsPermissionFilter::ROLE_PERMISSIONS['TTS_EDITOR']);
        $this->assertContains('tts.settings.manage', TtsPermissionFilter::ROLE_PERMISSIONS['TTS_ADMIN']);
        $this->assertContains('tts.audit.view', TtsPermissionFilter::ROLE_PERMISSIONS['TTS_ADMIN']);
    }
}
