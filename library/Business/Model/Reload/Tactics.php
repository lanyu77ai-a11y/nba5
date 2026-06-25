<?php
class Model_Reload_Tactics extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $tacticsIds = $this->getAllTacticsIds();
        foreach ($tacticsIds as $id){
            $playerTacticsInfo = Redis('Tactics')->getPlayerTacticsInfo($playerId, $id);
            if(!empty($playerTacticsInfo['level'])){
                $key = tt_create_rkey(array(Model_Redis_Tactics::TABLE_PLAYER_TACTICS, $playerId, $id));
                $this->redis->expireAt($key, $expireTime);
            }
        }
        $this->commitMulti();
    }

    /**
     * 获取所有战术id
     * @return mixed|null
     * @throws Exception
     */
    private function getAllTacticsIds(){
        $tacticsIds = $this->getData('all_tactics_ids');
        if(empty($tacticsIds)){
            $tacticsList = Static_Data::getCardTacticsList();
            if(!empty($tacticsList)){
                foreach ($tacticsList as $row){
                    $tacticsIds[] = $row['id'];
                }
                $this->setData('all_tactics_ids', $tacticsIds);
            }
        }
        return $tacticsIds;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $list = Dao("Game_PlayerTactics")->query('player_id = ? ', array($playerId));
        if($list){
            foreach ($list as $row){
                unset($row['id']);
                Redis('Tactics')->setPlayerTacticsInfo($playerId, $row['tactics_id'], $row, $expireTime);
            }
            $this->commitMulti();
        }
    }
}
