<?php

namespace App\Validation;

class LegislativeRules
{
    /**
     * @return array<string, string>
     */
    public static function measureStoreRules(): array
    {
        return [
            'type'              => 'required|in_list[Ordinance,Resolution]',
            'title'             => 'required|min_length[10]|max_length[2000]',
            'body_html'         => 'required|min_length[10]',
            'principal_user_id' => 'required|is_natural_no_zero',
            'author_role'       => 'permit_empty|in_list[Principal,Executive_Endorsement]',
            'is_appropriation'  => 'permit_empty|in_list[0,1]',
            'is_penal'          => 'permit_empty|in_list[0,1]',
            'is_tax'            => 'permit_empty|in_list[0,1]',
            'remarks'           => 'permit_empty|max_length[500]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function measureUpdateRules(): array
    {
        return [
            'type'             => 'required|in_list[Ordinance,Resolution]',
            'title'            => 'required|min_length[10]|max_length[2000]',
            'body_html'        => 'required|min_length[10]',
            'stage'            => 'permit_empty|in_list[Draft,Committee_Amended,2nd_Reading,Clean_Copy,Final]',
            'is_appropriation' => 'permit_empty|in_list[0,1]',
            'is_penal'         => 'permit_empty|in_list[0,1]',
            'is_tax'           => 'permit_empty|in_list[0,1]',
            'remarks'          => 'permit_empty|max_length[500]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function urgencyRules(): array
    {
        return [
            'urgency_cert_file' => 'uploaded[urgency_cert_file]|max_size[urgency_cert_file,10240]|ext_in[urgency_cert_file,pdf]|mime_in[urgency_cert_file,application/pdf]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function committeeRules(): array
    {
        return [
            'code'               => 'required|alpha_dash|min_length[2]|max_length[30]',
            'name'               => 'required|min_length[3]|max_length[150]',
            'chair_user_id'      => 'permit_empty|is_natural_no_zero',
            'vice_chair_user_id' => 'permit_empty|is_natural_no_zero',
            'is_mandatory'       => 'permit_empty|in_list[0,1]',
            'is_active'          => 'permit_empty|in_list[0,1]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function referMeasureRules(): array
    {
        return [
            'measure_id'    => 'required|is_natural_no_zero',
            'committee_id'  => 'required|is_natural_no_zero',
            'referral_date' => 'required|valid_date[Y-m-d]',
            'remarks'       => 'permit_empty|max_length[1000]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function hearingRules(): array
    {
        return [
            'hearing_date'  => 'required|valid_date[Y-m-d]',
            'hearing_venue' => 'required|min_length[3]|max_length[150]',
            'remarks'       => 'permit_empty|max_length[1000]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function committeeReportRules(): array
    {
        return [
            'recommendation' => 'required|in_list[Approve,Amend,Archive]',
            'remarks'        => 'permit_empty|max_length[2000]',
            'report_file'    => 'uploaded[report_file]|max_size[report_file,10240]|ext_in[report_file,pdf]|mime_in[report_file,application/pdf]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function sessionStoreRules(): array
    {
        return [
            'session_no'           => 'required|min_length[3]|max_length[50]',
            'session_date'         => 'required|valid_date[Y-m-d]',
            'type'                 => 'required|in_list[Regular,Special]',
            'presiding_officer_id' => 'required|is_natural_no_zero',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function voteRecordRules(): array
    {
        return [
            'measure_id'     => 'required|is_natural_no_zero',
            'reading_stage'  => 'required|in_list[2nd,3rd,Veto_Override]',
            'user_id'        => 'required|is_natural_no_zero',
            'vote'           => 'required|in_list[Yes,No,Abstain,Absent]',
            'is_tie_breaker' => 'permit_empty|in_list[0,1]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function mayorActionRules(): array
    {
        return [
            'action'       => 'required|in_list[Approved,Vetoed]',
            'date_acted'   => 'required|valid_date[Y-m-d]',
            'reference_no' => 'permit_empty|max_length[100]',
            'remarks'      => 'permit_empty|max_length[2000]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function spActionRules(): array
    {
        return [
            'action'       => 'required|in_list[Declared_Valid,Returned_Invalidated]',
            'date_acted'   => 'required|valid_date[Y-m-d]',
            'reference_no' => 'required|min_length[2]|max_length[100]',
            'remarks'      => 'permit_empty|max_length[2000]',
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function postingRules(): array
    {
        return [
            'posting_start_date' => 'required|valid_date[Y-m-d]',
            'newspaper_name'     => 'permit_empty|max_length[150]',
            'publication_date'   => 'permit_empty|valid_date[Y-m-d]',
        ];
    }
}
