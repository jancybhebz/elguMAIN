<?php

namespace App\Services\Legislative;

class VotingCalculator
{
    public static function calculateQuorum(int $totalMembers): int
    {
        if ($totalMembers <= 0) {
            return 1;
        }

        return (int) floor($totalMembers / 2) + 1;
    }

    /**
     * Evaluate SB floor vote based on RA 7160 rules.
     *
     * @param list<array{vote: string, is_tiebreaker?: int|bool}> $votes
     * @param int                                                 $totalMembers Total regular SB members (excluding Vice Mayor)
     * @param string                                              $context      'SECOND_READING' | 'THIRD_READING' | 'VETO_OVERRIDE'
     *
     * @return array<string, mixed>
     */
    public static function evaluate(array $votes, int $totalMembers, string $context = 'THIRD_READING'): array
    {
        $ayes = 0;
        $nays = 0;
        $abstain = 0;
        $absent = 0;
        $tieBreakerVote = null;

        foreach ($votes as $v) {
            $vote = strtoupper((string) ($v['vote'] ?? ''));
            $isTiebreaker = ! empty($v['is_tiebreaker']);

            if ($isTiebreaker) {
                $tieBreakerVote = $vote;
                continue;
            }

            if ($vote === 'AYE') {
                $ayes++;
            } elseif ($vote === 'NAY') {
                $nays++;
            } elseif ($vote === 'ABSTAIN') {
                $abstain++;
            } elseif ($vote === 'ABSENT') {
                $absent++;
            }
        }

        // Veto Override requires 2/3 of ALL members of the Sanggunian (RA 7160, Sec. 54)
        if ($context === 'VETO_OVERRIDE') {
            $required = (int) ceil(($totalMembers * 2) / 3);

            return [
                'passed'   => $ayes >= $required,
                'is_tied'  => false,
                'ayes'     => $ayes,
                'nays'     => $nays,
                'abstain'  => $abstain,
                'absent'   => $absent,
                'required' => $required,
                'rule'     => 'Two-thirds (2/3) of all SB members (RA 7160, Sec. 54)',
            ];
        }

        $presentVoting = $ayes + $nays + $abstain;
        $majority = $presentVoting > 0 ? (int) floor($presentVoting / 2) + 1 : 1;
        $wasTied = ($ayes === $nays && $presentVoting > 0);

        if ($wasTied && $tieBreakerVote === 'AYE') {
            $ayes++;
        } elseif ($wasTied && $tieBreakerVote === 'NAY') {
            $nays++;
        }

        $isTiedNow = ($ayes === $nays && $presentVoting > 0 && ! in_array($tieBreakerVote, ['AYE', 'NAY'], true));

        return [
            'passed'   => $presentVoting > 0 && $ayes >= $majority && ! $isTiedNow,
            'is_tied'  => $isTiedNow,
            'ayes'     => $ayes,
            'nays'     => $nays,
            'abstain'  => $abstain,
            'absent'   => $absent,
            'required' => $majority,
            'rule'     => 'Simple majority of members present',
        ];
    }
}
