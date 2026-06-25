<?php
class Dao_Game_PlayerCards extends Dao_Game_Base {
    /**
     * 设置表名建立Dao与表的关系
     * @return string 表名称
     */
    protected function assignTableName() {
        return "player_cards";
    }

    /**
     * 数据库获取玩家卡牌数据
     * @param $playerCardId
     * @param $fields
     * @return mixed
     */
    public function getPlayerCards($playerCardId, $fields = '*') {
        return $this->find('id = ?', array($playerCardId), $fields);
    }
}