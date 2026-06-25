<?php
class Model_Reload_MonthCard extends Model_Reload_Base {
    //月卡
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $monthCardIds = $this->getMonthCardIds();
        if(!empty($monthCardIds)){
            foreach ($monthCardIds as $monthCardId) {
                $playerMonthCardRow = Redis('MonthCard')->getPlayerMonthCard($playerId, $monthCardId, ['end_time', 'reward_time']);
                if(!empty($playerMonthCardRow['end_time'])){
                    $playerMonthCardKey = tt_create_rkey(array(Model_Redis_MonthCard::TABLE_PLAY_MONTH_CARD, $playerId, $monthCardId));
                    $this->redis->expireAt($playerMonthCardKey, $expireTime);
                }
            }
            $this->commitMulti();
        }
    }

    /**
     * 获取所有月卡id
     * @return mixed|null
     * @throws Exception
     */
    private function getMonthCardIds(){
        $monthCardIds = $this->getData('month_card_ids');
        if(empty($monthCardIds)){
            $monthCardIds = Static_Data::getAllMonthCardList();
            if(!empty($monthCardIds)){
                $this->setData('month_card_ids', $monthCardIds);
            }
        }
        return $monthCardIds;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime){
        //玩家月卡列表
        $playerMonthList = Dao("Game_PlayerMonthCard")->query('player_id = ? and end_time > ?', array($playerId, 0));
        if (!empty($playerMonthList)) {
            foreach ($playerMonthList as $row) {
                $saveRow = $row;
                unset($saveRow['id']);
                Redis('MonthCard')->setPlayerMonthCard($playerId, $row['month_card_id'], $saveRow, $expireTime);
            }
            $this->commitMulti();
        }
    }
}
