<?php
class Dao_Game_PlayerCoachCardBookMember extends Dao_Game_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "player_coach_card_book_member";
    }
}