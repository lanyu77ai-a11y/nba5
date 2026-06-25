<?php
//个人Boss
class Model_Reload_BossPersonal extends Model_Reload_Base {
    /**
     * 登录加载(缓存延期)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //球员BOSS + 教练BOSS
        foreach (array(Constant_Param::COMMON_CARD_TYPE, Constant_Param::COACH_CARD_TYPE) as $personalType){
            $bossKey = Model_Redis_BossPersonal::TABLE_PLAYER_BOSS_PEROSNAL;
            if($personalType == Constant_Param::COACH_CARD_TYPE){
                $bossKey = Model_Redis_BossPersonal::TABLE_PLAYER_CAOCH_BOSS_PEROSNAL;
            }
            $key = tt_create_rkey(array($bossKey, $playerId));
            $info = $this->redis->hGetAll($key);
            if(!empty($info['curr_id'])){
                $bossPersonalIds = $this->getBossPersonalIds($personalType);
                foreach ($bossPersonalIds as $num =>$bossId){
                    $detailKey = tt_create_rkey(array(Model_Redis_BossPersonal::TABLE_PLAYER_BOSS_PEROSNAL_DETAIL, $playerId, $bossId));
                    $createTime = $this->redis->hGet($detailKey, 'create_time');
                    if(!empty($createTime)){
                        $this->redis->expireAt($detailKey, $expireTime);
                    }
                }
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
        }


        //通行证奖励
        $batchNo = tt_monday_date_format();

        $key = tt_create_rkey(array(Model_Redis_BossPersonal::BOSS_PERSONAL_PASSPORT, $batchNo, $playerId));
        $this->redis->expireAt($key, $expireTime);

        $levelList = Static_Data::getBossPassportLevelList(Model_User_BossPersonal::BossPassport);
        foreach ($levelList as $id) {
            $hasReward = Redis('BossPersonal')->hasPlayerBossPersonalPassport($batchNo, $id, $playerId);
            if(!empty($hasReward)) {
                $key = tt_create_rkey(array(Model_Redis_BossPersonal::BOSS_PERSONAL_PASSPORT_REWARD, $batchNo, $id, $playerId));
                $this->redis->expireAt($key, $expireTime);
            }
        }
        $this->commitMulti();
    }

    /**
     * 按类型获取所有个人BOSS id
     * @return mixed|null
     * @throws Exception
     */
    private function getBossPersonalIds($personalType){
        $cacheKey = tt_create_rkey(array('boss_personal_ids', $personalType));
        $bossPersonalIds = $this->getData($cacheKey);
        if(empty($bossPersonalIds)){
            $bossPersonalIds = Static_Data::getBossPersonalList($personalType);
            if(!empty($bossPersonalIds)){
                $this->setData($cacheKey, $bossPersonalIds);
            }
        }
        return $bossPersonalIds;
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime){
        $playerBossPersonal = Dao("Game_PlayerBossPersonal")->find('id = ? ', array($playerId));
        if (!empty($playerBossPersonal)) {
            Redis('BossPersonal')->setPlayerBossPersonal($playerId, Constant_Param::COMMON_CARD_TYPE, $playerBossPersonal, $expireTime);
            $detailList = Dao("Game_PlayerBossPersonalDetail")->query('player_id = ? ', array($playerId));
            if($detailList){
                foreach ($detailList as $row) {
                    $saveRow = $row;
                    unset($saveRow['id']);
                    Redis('BossPersonal')->setPlayerBossPersonalDetail($playerId, $row['boss_id'], $saveRow, $expireTime);
                }
            }
            $this->commitMulti();
        }
        //教练
        $playerCoachBossPersonal = Dao("Game_PlayerCoachBossPersonal")->find('id = ? ', array($playerId));
        if (!empty($playerCoachBossPersonal)) {
            Redis('BossPersonal')->setPlayerBossPersonal($playerId, Constant_Param::COACH_CARD_TYPE, $playerCoachBossPersonal, $expireTime);
            $this->commitMulti();
        }


        //玩家通行证奖励
        $batchNo = tt_monday_date_format();

        $playerBossPersonalPassportInfo = Dao("Game_PlayerBossPersonalPassport")->find('batch_no = ? and player_id = ?', array($batchNo, $playerId));
        if(!empty($playerBossPersonalPassportInfo)) {
            unset($playerBossPersonalPassportInfo['id']);
            Redis('BossPersonal')->reloadPlayerBossPersonalPassport($batchNo, $playerId, $playerBossPersonalPassportInfo, $expireTime);
        }

        $playerBossPersonalPassportRewardList = Dao("Game_PlayerBossPersonalPassportReward")->query('batch_no = ? and player_id = ?', array($batchNo, $playerId));
        if(!empty($playerBossPersonalPassportRewardList)){
            foreach ($playerBossPersonalPassportRewardList as $playerBossPersonalPassportRewardInfo){
                unset($playerBossPersonalPassportRewardInfo['id']);
                Redis('BossPersonal')->addPlayerBossPersonalPassport($batchNo, $playerBossPersonalPassportRewardInfo['level_id'], $playerBossPersonalPassportRewardInfo, $playerId, $expireTime);
            }
            $this->commitMulti();
        }

        $this->commitMulti();

    }
}
