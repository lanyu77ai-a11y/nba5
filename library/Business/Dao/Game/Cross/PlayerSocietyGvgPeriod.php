<?php
//跨服：玩家单期全国大赛信息表
class Dao_Game_Cross_PlayerSocietyGvgPeriod extends Dao_Game_Cross_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "player_society_gvg_period";
    }
}