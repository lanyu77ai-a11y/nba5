<?php
class Model_Reload_Friends extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $batchNo = $this->getData('period');
        $key = tt_create_rkey(array(Model_Redis_Friends::PLAYER_FRIEND_LIST, $playerId));
        $this->redis->expireAt($key, $expireTime);
        $list = Redis('Friends')->getFriendsList($playerId);
        foreach ($list as $otherPlayerId => $time) {
            $key = tt_create_rkey(array(Model_Redis_Friends::PLAYER_FRIEND, $playerId, $otherPlayerId));
            $this->redis->expireAt($key, $expireTime);

            $minPlayerId = min($playerId, $otherPlayerId);
            $maxPlayerId = max($playerId, $otherPlayerId);
            $key = tt_create_rkey(array(Model_Redis_Friends::PLAYER_FRIEND_FIGHT, $minPlayerId, $maxPlayerId));
            $this->redis->expireAt($key, $expireTime);
        }

        $day = date('Ymd');
        $key = tt_create_rkey(array(Model_Redis_Friends::PLAYER_FRIEND_FIGHT_NUM, $playerId, $day));
        $this->redis->expireAt($key, $expireTime);

        $key = tt_create_rkey(array(Model_Redis_Friends::PLAYER_FRIEND_INFO, $playerId));
        $this->redis->expireAt($key, $expireTime);

        $key = tt_create_rkey(array(Model_Redis_Friends::PLAYER_APPLY_FRIEND_LIST, $playerId));
        $this->redis->expireAt($key, $expireTime);

        $key = tt_create_rkey([Model_Redis_Friends::PLAYER_FRIEND_REWARD_LIST, $playerId]);
        $this->redis->expireAt($key, $expireTime);
        $key = tt_create_rkey([Model_Redis_Friends::PLAYER_FRIEND_MATCH_LIST, $playerId]);
        $this->redis->expireAt($key, $expireTime);
        $receivedList = Redis('Friends')->getList($playerId);
        foreach ($receivedList as $pointId) {
            $key = tt_create_rkey([Model_Redis_Friends::PLAYER_FRIEND_REWARD, $playerId, $pointId]);
            $this->redis->expireAt($key, $expireTime);
        }

        $key = tt_create_rkey([Model_Redis_Friends::PLAYER_FRIEND_MATCH_LIST, $batchNo, $playerId]);
        $this->redis->expireAt($key, $expireTime);

    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $nowTime = tt_time();
        $batchNo = $this->getData('period');
        $list = Dao("Game_PlayerFriend")->query('player_id = ?', array($playerId));
        foreach ($list as $info) {
            if(empty($info['state'])) {
                continue;
            }
            unset($info['id']);
            Redis('Friends')->setPlayerFriendInfo($playerId, $info['other_id'], $info, $expireTime);

            if($info['state'] == 1) {
                Redis('Friends')->addPlayerApplyList($info['other_id'], $playerId, $expireTime);
            }

            if($info['state'] == 2) {
                Redis('Friends')->addPlayerFriendList($playerId, $info['other_id'], $nowTime, $expireTime);
            }
        }

        $friendInfo = Dao("Game_PlayerFriendInfo")->find('player_id = ?', array($playerId));
        unset($friendInfo['id']);
        Redis('Friends')->setPlayerFriendSystemInfo($playerId, $friendInfo, $expireTime);


        $day = date('Ymd');
        $friendFightNum = Dao("Game_PlayerFriendFightNum")->find('player_id = ? and batch_no = ?', array($playerId, $day));
        unset($friendFightNum['id']);
        Redis('Friends')->reloadPlayerFightNum($playerId, $day, $friendFightNum, $expireTime);


        $friendFightList = Dao("Game_PlayerFriendFight")->query('player_id = ? or other_id = ?', array($playerId, $playerId));
        foreach ($friendFightList as $info) {
            unset($info['id']);
            Redis('Friends')->setPlayerFightInfo($info['player_id'], $info['other_id'], $info, $expireTime);
        }

        //领奖记录
        $friendFightRewardList = Dao("Game_PlayerFriendReward")->query('player_id = ?', array($playerId));
        foreach ($friendFightRewardList as $info) {
            Redis('Friends')->setInfo($playerId, $info['points_id'], ['reward_time' => $info['reward_time']], $expireTime);
            Redis('Friends')->addList($playerId, $info['points_id'], $expireTime);
        }

        //战报
        $friendMatchList = Dao("Game_PlayerFriendMatch")->query('batch_no = ? and player_id = ?', array($batchNo, $playerId));
        foreach ($friendMatchList as $matchInfo) {
            unset($matchInfo['id']);
            Redis('Friends')->addPlayerMatchList($batchNo, $playerId, $matchInfo['match_id'], $expireTime);
            Redis('Friends')->addPlayerMatch($batchNo, $playerId, $matchInfo['match_id'], $matchInfo, $expireTime);
        }

        //战绩
        $friendMatchList = Dao("Game_PlayerFriendRecord")->query('batch_no = ? and player_id = ?', array($batchNo, $playerId));
        foreach ($friendMatchList as $recordInfo) {
            unset($recordInfo['id']);
            Redis('Friends')->reloadPlayerMatchRecord($batchNo, $playerId, $recordInfo, $expireTime);
        }
    }
}