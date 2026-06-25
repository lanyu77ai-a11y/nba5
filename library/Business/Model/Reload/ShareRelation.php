<?php
class Model_Reload_ShareRelation extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $now = tt_time();
        //邀请码的方式
        $activityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_CODE_SHARE);
        foreach ($activityList as $activityInfo){
            if($activityInfo['start_time'] > $now){//过滤未开始的活动
                continue;
            }
            $batchNo = date('Ymd', $activityInfo['start_time']).'0';
            $key = tt_create_rkey([Model_Redis_ShareRelation::TABLE_PLAYER_SHARE_RELATION, $playerId, $batchNo]);
            $this->redis->expireAt($key, $expireTime);
        }
        //分享的方式
        $batchNo = 0;
        $key = tt_create_rkey([Model_Redis_ShareRelation::TABLE_PLAYER_SHARE_RELATION, $playerId, $batchNo]);
        $this->redis->expireAt($key, $expireTime);

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        //一个玩家可以参加多个活动
        $playerShareRelationList = Dao("Game_PlayerShareRelation")->query('player_id=?',[$playerId]);
        foreach($playerShareRelationList as $info){
            unset($info['id']);
            Redis('ShareRelation')->setShareRelation($playerId, $info['batch_no'], $info, $expireTime);
	    $this->commitMulti();
        }
        $this->commitMulti();
    }
}