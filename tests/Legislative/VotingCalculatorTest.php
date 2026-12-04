<?php

namespace Tests\Legislative;

use App\Services\Legislative\VotingCalculator;
use CodeIgniter\Test\CIUnitTestCase;

class VotingCalculatorTest extends CIUnitTestCase
{
    public function testCalculateQuorumForTenMembers(): void
    {
        $this->assertSame(6, VotingCalculator::calculateQuorum(10));
        $this->assertSame(5, VotingCalculator::calculateQuorum(8));
    }

    public function testSimpleMajorityPassesWithoutTie(): void
    {
        $votes = [
            ['vote' => 'AYE', 'is_tiebreaker' => 0],
            ['vote' => 'AYE', 'is_tiebreaker' => 0],
            ['vote' => 'AYE', 'is_tiebreaker' => 0],
            ['vote' => 'AYE', 'is_tiebreaker' => 0],
            ['vote' => 'NAY', 'is_tiebreaker' => 0],
            ['vote' => 'NAY', 'is_tiebreaker' => 0],
        ];

        $res = VotingCalculator::evaluate($votes, 10, 'THIRD_READING');
        $this->assertTrue($res['passed']);
        $this->assertFalse($res['is_tied']);
        $this->assertSame(4, $res['ayes']);
        $this->assertSame(4, $res['required']);
    }

    public function testTieDetectedAndBrokenByViceMayor(): void
    {
        $tiedVotes = [
            ['vote' => 'AYE', 'is_tiebreaker' => 0],
            ['vote' => 'AYE', 'is_tiebreaker' => 0],
            ['vote' => 'AYE', 'is_tiebreaker' => 0],
            ['vote' => 'NAY', 'is_tiebreaker' => 0],
            ['vote' => 'NAY', 'is_tiebreaker' => 0],
            ['vote' => 'NAY', 'is_tiebreaker' => 0],
        ];

        $tied = VotingCalculator::evaluate($tiedVotes, 10, 'THIRD_READING');
        $this->assertFalse($tied['passed']);
        $this->assertTrue($tied['is_tied']);

        $tiedVotes[] = ['vote' => 'AYE', 'is_tiebreaker' => 1];
        $broken = VotingCalculator::evaluate($tiedVotes, 10, 'THIRD_READING');
        $this->assertTrue($broken['passed']);
        $this->assertFalse($broken['is_tied']);
        $this->assertSame(4, $broken['ayes']);
    }

    public function testVetoOverrideRequiresTwoThirdsOfAllMembers(): void
    {
        // 2/3 of 10 = ceil(20/3) = 7
        $sixAyes = array_fill(0, 6, ['vote' => 'AYE', 'is_tiebreaker' => 0]);
        $fail = VotingCalculator::evaluate($sixAyes, 10, 'VETO_OVERRIDE');
        $this->assertFalse($fail['passed']);
        $this->assertSame(7, $fail['required']);

        $sevenAyes = array_fill(0, 7, ['vote' => 'AYE', 'is_tiebreaker' => 0]);
        $pass = VotingCalculator::evaluate($sevenAyes, 10, 'VETO_OVERRIDE');
        $this->assertTrue($pass['passed']);
    }
}
