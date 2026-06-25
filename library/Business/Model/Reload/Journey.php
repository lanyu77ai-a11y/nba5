<?php

class Model_Reload_Journey extends Model_Reload_Base
{

    /**
     * 登录加载（缓存过期设置）
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime)
    {
        //玩家征程进度
        $key = tt_create_rkey(array(Model_Redis_Journey::TABLE_PLAYER_JOURNEY, $playerId));
        $this->redis->expireAt($key, $expireTime);

        $this->commitMulti();
    }

    /**
     * 从数据库重新加载玩家数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     */
    public function reload($playerId, $expireTime)
    {
        //玩家征程进度
        $playerJourneyInfo = Dao("Game_PlayerJourney")->findById($playerId);
        if (!empty($playerJourneyInfo)) {
            unset($playerJourneyInfo['id']);
            Redis('Journey')->setPlayerJourney($playerId, $playerJourneyInfo, $expireTime);
        }

        //玩家关卡奖励领取记录（量可能大，按需增量加载，这里只加载从DB来的记录）
        $levelRewardList = Dao("Game_PlayerJourneyLevelReward")->query(
            'player_id = ?',
            array($playerId)
        );
        if (!empty($levelRewardList)) {
            foreach ($levelRewardList as $rewardInfo) {
                unset($rewardInfo['id']);
                Redis('Journey')->setLevelReward(
                    $playerId,
                    $rewardInfo['level_id'],
                    $rewardInfo,
                    $expireTime
                );
            }
        }

        $this->commitMulti();
        return true;
    }

}
