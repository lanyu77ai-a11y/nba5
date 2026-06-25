<?php
class Model_Reload_Tower extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function expired($playerId, $expireTime) {
        //玩家爬塔主表
        $key = tt_create_rkey(array(Model_Redis_Tower::TABLE_PLAYER_TOWER, $playerId));
        $this->redis->expireAt($key, $expireTime);

        //玩家爬塔当期信息
        $key = tt_create_rkey(array(Model_Redis_Tower::TABLE_PLAYER_TOWER_BATCH, $playerId, date('Ymd')));
        $this->redis->expireAt($key, $expireTime);

        //排行
        $key = tt_create_rkey(array(Model_Redis_Tower::PLAYER_TOWER_RANK_LIST, $this->serverId));
        $this->redis->expireAt($key, $expireTime);

        //通行证奖励
        $batchNo = $this->getData('period');
        $levelList = Static_Data::getTowerPassportLevelList();
        foreach ($levelList as $id) {
            $isHas = Redis('Tower')->hasPlayerTowerPassportInfo($batchNo, $id, $playerId);
            if(!empty($isHas)) {
                $key = tt_create_rkey(array(Model_Redis_Tower::PLAYER_TOWER_PASSPORT_REWARD, $batchNo, $id, $playerId));
                $this->redis->expireAt($key, $expireTime);
            }
        }

        $this->commitMulti();
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     */
    public function reload($playerId, $expireTime){
        //玩家爬塔主表
        $playerTowerInfo = Dao("Game_PlayerTower")->findById($playerId);
        if (!empty($playerTowerInfo)){
            unset($playerTowerInfo['id']);
            Redis('Tower')->setPlayerTower($playerId, $playerTowerInfo, $expireTime);
        }

        //玩家爬塔当期信息
        $playerTowerBatchInfo = Dao("Game_PlayerTowerBatch")->find('player_id = ? and batch_no = ?', array($playerId, date('Ymd')));
        if (!empty($playerTowerBatchInfo)){
            unset($playerTowerBatchInfo['id']);
            Redis('Tower')->setPlayerTowerBatch($playerId, date('Ymd'), $playerTowerBatchInfo, $expireTime);
        }

        //玩家排行榜
        $playerTowerInfo = Dao("Game_PlayerTower")->findById($playerId);
        if(!empty($playerTowerInfo['last_tower_id'])) {
            Redis('Tower')->savePlayerTowerRank($this->serverId, $playerId, $playerTowerInfo['last_tower_id']);
        }

        //玩家通行证奖励
        $batchNo = $this->getData('period');
        $playerTowerPassportRewardList = Dao("Game_PlayerTowerPassportReward")->query('batch_no = ? and player_id = ?', array($batchNo, $playerId));
        if(!empty($playerTowerPassportRewardList)){
            foreach ($playerTowerPassportRewardList as $playerTowerPassportRewardInfo){
                unset($playerTowerPassportRewardInfo['id']);
                Redis('Tower')->addPlayerTowerPassport($batchNo, $playerTowerPassportRewardInfo['level_id'], $playerTowerPassportRewardInfo, $playerId, $expireTime);
            }
        }

        $this->commitMulti();
        return true;
    }

}
