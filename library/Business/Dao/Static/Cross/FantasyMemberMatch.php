<?php
class Dao_Static_Cross_FantasyMemberMatch extends Dao_Static_Cross_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "fantasy_member_match";
    }

    public function defaultFields() {
        return [
            'team_id'            => 0,
            'season'             => 0,
            'date'               => 0,
            'salary'             => 0,
            'period'             => 0,
            'remain_minute'      => 0,
            'remain_second'      => 0,
            'match_minute'       => 0,
            'match_second'       => 0,
            'match_total_second' => 0,
            'init_court'         => 0,
            'court'              => 0,
            'points'             => 0,
            'rebounds'           => 0,
            'assists'            => 0,
            'steals'             => 0,
            'blocks'             => 0,
            'tournovers'         => 0,
            'threepoints'        => 0,
            'tf'                 => 0,
            'blka'               => 0,
            'pipm'               => 0,
            'pipa'               => 0,
            'pip'                => 0,
            'fbptsm'             => 0,
            'fbptsa'             => 0,
            'fbpts'              => 0,
            'dreb'               => 0,
            'oreb'               => 0,
            'ftm'                => 0,
            'fta'                => 0,
            'tpa'                => 0,
            'fgm'                => 0,
            'fga'                => 0,
            'fouls'              => 0,
            'pm'                 => 0,
            'pos'                => '',
            'position'           => 0,
            'score'              => '0.0',
            'is_disport'         => 0,
        ];
    }
}