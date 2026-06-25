<?php
class Model_Reload_ActivityDoll extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        foreach ([Constant_Param::ACTIVITY_DOLL, Constant_Param::ACTIVITY_EGG] as $activityType){
            $activityList = Static_Data::getTypeActivityList($this->serverId,$activityType);
            foreach ($activityList as $activityInfo){
                if($activityInfo['type'] == Constant_Param::ACTIVITY_DOLL){//抓抓乐
                    $detailList = M('User_Activity')->detail($activityInfo['id'], 1)['list'];
                    if(empty($detailList[0]['daily'])){//不重置
                        $batch = 0;
                        $key = tt_create_rkey([Model_Redis_ActivityDoll::TABLE_PLAYER_ACTIVITY_DOLL, $playerId, $activityInfo['id'], $batch]);
                        $this->redis->expireAt($key, $expireTime);
                    }else{
                        $days = ceil(($activityInfo['end_time'] - $activityInfo['start_time'])/86400);
                        for ($day=1; $day<=$days; $day++){
                            $batch = date('Ymd', $activityInfo['start_time']+$day*86400);
                            $key = tt_create_rkey([Model_Redis_ActivityDoll::TABLE_PLAYER_ACTIVITY_DOLL, $playerId, $activityInfo['id'], $batch]);
                            $this->redis->expireAt($key, $expireTime);
                        }
                    }
                }else if($activityInfo['type'] == Constant_Param::ACTIVITY_EGG){//砸金蛋
                    $eggRewardList = Static_Data::getActivityEggRewardList($activityInfo['id']);
                    foreach ($eggRewardList as $eggRewardRow){
                        $key = tt_create_rkey([Model_Redis_ActivityDoll::TABLE_PLAYER_ACTIVITY_EGG, $playerId, $activityInfo['id'], $eggRewardRow['id']]);
                        $this->redis->expireAt($key, $expireTime);
                    }
                    //砸金蛋手气值
                    $key = tt_create_rkey([Model_Redis_ActivityDoll::TABLE_PLAYER_ACTIVITY_EGG_BINGO, $playerId, $activityInfo['id']]);
                    $this->redis->expireAt($key, $expireTime);
                }
                $this->commitMulti();
            }
        }

    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        foreach ([Constant_Param::ACTIVITY_DOLL, Constant_Param::ACTIVITY_EGG] as $activityType) {
            $activityList = Static_Data::getTypeActivityList($this->serverId, $activityType);
            foreach ($activityList as $activityInfo){
                if($activityInfo['type'] == Constant_Param::ACTIVITY_DOLL){//娃娃机
                    $playerActivityDollList = Dao("Game_PlayerActivityDoll")->query('player_id=? and activity_id=?',[$playerId, $activityInfo['id']]);
                    foreach($playerActivityDollList as $info){
                        unset($info['id']);
                        Redis('ActivityDoll')->setPlayerDollInfo($playerId, $info['activity_id'], $info['batch_no'], $info, $expireTime);
                    }
                }else if($activityInfo['type'] == Constant_Param::ACTIVITY_EGG){//砸金蛋
                    $playerActivityEggList = Dao("Game_PlayerActivityEgg")->query('player_id=? and activity_id=?',[$playerId, $activityInfo['id']]);
                    foreach($playerActivityEggList as $info){
                        unset($info['id']);
                        Redis('ActivityDoll')->setPlayerEggInfo($playerId, $info['activity_id'], $info['egg_id'], $info, $expireTime);
                    }
                    //砸金蛋手气值
                    $playerActivityEggBingo = Dao("Game_PlayerActivityEggBingo")->query('player_id=? and activity_id=?',[$playerId, $activityInfo['id']]);
                    if(!empty($playerActivityEggBingo)){
                        unset($playerActivityEggBingo['id']);
                        Redis('ActivityDoll')->setPlayerEggBingoInfo($playerId, $activityInfo['id'], $playerActivityEggBingo, $expireTime);
                    }
                }
                $this->commitMulti();
            }
        }
    }
}