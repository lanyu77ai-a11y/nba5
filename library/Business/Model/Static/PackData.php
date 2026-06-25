<?php

/**
 * 处理前端静态数据类
 */
class Model_Static_PackData extends Dao_Static_Base {
    /**
     * 静态数据表(每个表必须有字段uptime,且用id做主键)
     * @var string[]
     */
    private $tables = array(
        'card'               => '*',
        'card_member'        => '*',
        'card_quality'       => '*',
        'card_season'        => '*',
        'card_show_quality'  => '*',
        'card_star'          => '*',
        'card_star_quality_rate' => '*',
        'card_level'         => '*',
        'buff'               => '*',
        'item'               => '*',
        'error_message'      => '*',
        'match'              => '*',
    //    'member'             => 'id, height, weight, weight_b, height_y',
        'team'               => '*',
        'card_power_minutes' => 'id, full, substate',
        'resource'           => '*',
        'card_points'        => '*',
        'parameter'          => 'id,value',
        'card_duty'          => '*',
        'card_duty_floor'    => '*',
        'card_duty_type'     => '*',
        'card_duty_level'    => '*',
        'tactics'            => 'id,type,name',
        'level'              => '*',
        'npc'                => '*',
        'npc_detail'         => '*',
        'fight_event'        => '*',
        'team_skin'          => '*',
        'team_icon'          => '*',
        'honor'              => '*',
        'honor_point'        => '*',
        'functions'          => '*',
        'season_level'       => 'id, name, level',
        'task'               => 'id, guide',
//        'helptext'           => '*',//只有前端使用，必须版本打包（使用GO打包工具）
//        'card_season_team'   => '*',//只有前端使用，必须版本打包（使用GO打包工具）
        'card_factor'        => '*',
        'card_factor_buff'   => 'id, card_factor_id, buff_id, attr_type, icon',
        'guide'              => '*',
        'skill'              => '*',
        'skill_advance'      => '*',
        'skill_intensify'    => '*',
        'skill_quality'      => '*',
        'title'              => '*',
        'card_yoke_level_buff'  => '*',
        'guide_optional'        => '*',
        'card_shine'        =>  '*',
        'gift'              => '*',
        'emoji'             => '*',
        'card_skin'         => '*',
//        'fantasy_member'    => '*',
        'card_book'         => '*',
        'card_nickname'     => '*',
        'card_poker'        => '*',
        'coach_card'        => '*',
        'coach_position'    => '*',
        'coach_card_book'   => '*',
        'coach_card_level'  => '*',
        'coach_card_star'   => '*',
        'coach_further'     => '*',
        'coach_further_detail'   => '*',
        'coach_further_detail_level'   => '*',
        'deadline_season' => '*',
        'society_gvg_morale_level'     => '*',
        'coach_further_cost' => '*',
        'card_iron'        =>  '*',
        'season_stage_team'=> 'id, season_id, team_id, team_name, icon',
        'season_stage_match'=> '*',
        'card_recycle' => '*',
        'card_proficient_train_level' => '*',
        'star_career_member' => 'id,sort',
        'coach_famous_recycle' => 'id,quality,ability_min,ability_max,famous_type,famous',
        'coach_badge' => '*',
        'coach_badge_additional_buff' => '*',
        'coach_badge_additional_buff_weight' => '*',
        'coach_badge_composite' => '*',
        'coach_badge_level' => '*',
        'coach_badge_quality' => '*',
        'coach_badge_shop' => '*',
        'coach_badge_shop_detail' => '*',
        'coach_badge_suit_buff' => '*',
        'coach_badge_suit' => '*',
        'ad' => 'id,adv_ids,type,sub_type',
        'card_feature' => '*',
        'card_feature_quality' => '*',
        'card_feature_attr' => 'id,buff_id',

    );

    /**
     * 指定筛选条件
     * @var array
     */
    private $tableConds = array(
        'parameter'         => 'packable > 0',
        'item'              => 'type in (21, 25, 33,41, 63)',
    );


    /**
     * 生成json文件
     * @return array
     */
    public function create($nowTime) {
        return array();
        //兼容0的数据
        $result = $this->getData(-1);
        $result['last_uptime'] = $nowTime;
        return $result;
    }

    public function diff($lastUptime) {
        return $this->getData($lastUptime);
    }

    private function getData($lastUptime) {
        $result = array();
        $tables = $this->tables;
        $tableConds = $this->tableConds;

        foreach ($tables as $table => $fields) {
            if ($fields != "*" && strpos($fields, 'uptime') === false) {
                $fields .= ', uptime';
            }
            $sql = "SELECT ".$fields." FROM `" . $table . "` WHERE `uptime` > ".$lastUptime;
            if(isset($tableConds[$table]) && $tableConds[$table]){
                $sql.= ' and ' . $tableConds[$table];
            }
            $list = $this->querySql($sql);
            if (empty($list)) {
                continue;
            }

            foreach ($list as $item) {
                $result[$table][$item['id']] = $item;
            }
        }
        return $result;
    }
}