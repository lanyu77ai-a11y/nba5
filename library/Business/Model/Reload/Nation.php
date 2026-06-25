<?php
class Model_Reload_Nation extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $bigServerId = C('CENTER_CONFIG.server_id');
        $playerIdStr = tt_create_rkey(array($bigServerId, $this->serverId, $playerId));
        $joinList = Redis('Nation')->getPlayerHisList($playerIdStr);
        if(!empty($joinList)){
            foreach ($joinList as $joinStr) {
                list($joinPeriod, $periodIndex) = explode(":", $joinStr);
                $playerPeriodKey = tt_create_rkey([Model_Redis_Nation::PLAYER_PERIOD_NATION_TABLE, $joinPeriod, $periodIndex, $playerIdStr]);
                $this->crossRedis->expireAt($playerPeriodKey, $expireTime);
            }
            $historyKey = tt_create_rkey(array(Model_Redis_Nation::PREFIX, Model_Redis_Nation::PLAYER_HISTORY_NATION_LIST, $playerIdStr));
            $this->crossRedis->expireAt($historyKey, $expireTime);

            //全国大赛生涯
            $typeList = Static_CrossData::getNationCareerTypeList();
            foreach ($typeList as $type =>$subList) {
                foreach ($subList as $subType) {
                    $careerKey = tt_create_rkey([Model_Redis_Nation::PLAYER_NATION_CAREER_TABLE, $playerId, $type, $subType]);
                    $careerNum = (int)$this->redis->hGet($careerKey, "num");
                    if($careerNum){
                        $this->redis->expireAt($careerKey, $expireTime);
                    }
                }
            }
            $this->commitMulti();
        }
        return true;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @return bool|void
     */
    public function reload($playerId, $expireTime){
        $bigServerId = C('CENTER_CONFIG.server_id');
        $playerList = Dao('Game_Cross_PlayerPeriodNation')->query(
            "big_server_id = ? and server_id= ? and player_id =?" ,
            array($bigServerId, $this->serverId, $playerId));
        if (!empty($playerList)) {
            $playerIdStr = tt_create_rkey(array($bigServerId, $this->serverId, $playerId));
            foreach ($playerList as $info) {
                $saveInfo = $info;
                unset($saveInfo['id']);
                //玩家单期纪录
                Redis('Nation')->setPlayerNationByPeriod($playerIdStr, $info['period'], $info['period_index'], $saveInfo, $expireTime);
                //玩家历史参与记录++
                Redis('Nation')->addPlayerHisList($playerIdStr, $info['period'], $info['period_index'], $expireTime);
                $this->commitMulti();
            }
        }
        //生涯
        $playerCareerList = Dao("Game_PlayerNationCareer")->query('player_id = ? ', array($playerId));
        if($playerCareerList){
            foreach ($playerCareerList as $row){
                $saveInfo = $row;
                unset($saveInfo['id']);
                Redis('Nation')->setNationCareer($playerId, $row['type'], $row['sub_type'], $saveInfo, $expireTime);
            }
            $this->commitMulti();
        }

        //全国大赛公共数据
        $nationList = Dao('Game_Cross_PlayerPeriodNation')->querySql("SELECT * FROM `nation` " );
        $lastPeriodList = array();
        if($nationList){
            foreach ($nationList as $nationRow){
                $period = $nationRow['period'];
                $periodIndex = $nationRow['period_index'];
                if(!isset($lastPeriodList[$periodIndex])){
                    $lastPeriodList[$periodIndex] = 0;
                }
                if($period > $lastPeriodList[$periodIndex]){
                    $lastPeriodList[$periodIndex] = $period;
                }
                $nationInfo = Redis('Nation')->getCenterNationInfo($period, $periodIndex);
                if(empty($nationInfo)){
                    $saveRow = $nationRow;
                    unset($saveRow['id']);
                    Redis('Nation')->setCenterNationInfo($period, $periodIndex, $saveRow);
                    $serverList = json_decode($nationRow['server_list'], true);
                    foreach ($serverList as $bigServerId =>$subList){
                        foreach ($subList as $subServerId){
                            Redis('Nation')->addServerLivePeriodIndex($bigServerId, $subServerId, $period, $periodIndex);
                        }
                    }
                }
            }
            if($lastPeriodList){
                foreach ($lastPeriodList as $checkPeriodIndex=>$lastPeriod){
                    $livePeriod = Redis('Nation')->getIndexLivePeriod($checkPeriodIndex);
                    if(empty($livePeriod)){
                        Redis('Nation')->setIndexLivePeriod($checkPeriodIndex, $lastPeriod);
                    }
                }
            }
        }
        $this->commitMulti();
        return true;
    }
}
