<?php
class Model_Reload_PassportCommon extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $week = tt_monday_date_format();
        $typeIds = Static_Data::getPassportCommonTypeList();
        foreach ($typeIds as $typeId){
            $passportRow = Static_Data::getPassportCommonInfo($typeId);
            if($passportRow['type'] == 1){//巅峰之路,TODO::不同type对应的批次号不同
                $week = tt_monday_date_format();
            }
            $key = tt_create_rkey([Model_Redis_PassportCommon::TABLE_PLAYER_PASSPORT_COMMON, $playerId, $typeId, $week]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();

            $passportRewardIds = Static_Data::getPassportCommonList($typeId);
            foreach ($passportRewardIds as $passportRewardId){
                $key = tt_create_rkey([Model_Redis_PassportCommon::TABLE_PLAYER_PASSPORT_COMMON_REWARD, $playerId, $week, $passportRewardId]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }
        }
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $week = tt_monday_date_format();
        //购买通行证
        $playerPassportList = Dao('Game_PlayerPassportCommon')->query('player_id=? and period >=?', [$playerId, $week], '*', 'id asc');
        foreach ($playerPassportList as $playerPassportInfo) {
            if($playerPassportInfo['passport_type'] == 1){
                unset($playerPassportInfo['id']);
                Redis('PassportCommon')->setPlayerPassportInfo($playerId, $playerPassportInfo['passport_type'], $playerPassportInfo['period'], $playerPassportInfo, $expireTime);
                $this->commitMulti();
            }
        }

        //领取的通行证奖励
        $playerPassportRewardList = Dao('Game_PlayerPassportCommonReward')->query('player_id=? and period>=?', [$playerId, $week], '*', 'id asc');
        foreach ($playerPassportRewardList as $playerPassportRewardInfo) {
            unset($playerPassportRewardInfo['id']);
            Redis('PassportCommon')->setPlayerPassportRewardInfo($playerId, $playerPassportRewardInfo['period'], $playerPassportRewardInfo['passport_id'], $playerPassportRewardInfo, $expireTime);
            $this->commitMulti();
        }

        $this->commitMulti();
    }
}