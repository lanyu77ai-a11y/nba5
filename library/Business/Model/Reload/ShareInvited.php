<?php
class Model_Reload_ShareInvited extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        //活动有效性(微信分享和邀请码分享是2个活动)
        $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_WX_SHARE);
        if (empty($activityInfo)) {
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_CODE_SHARE);
        }
        if(empty($activityInfo)){
            return true;
        }
        $batchNo = date('Ymd', $activityInfo['start_time']).'0';
        $key = tt_create_rkey([Model_Redis_ShareInvited::PLAYER_SHARE_INVITED_LIST, $playerId, $batchNo]);
        $this->redis->expireAt($key, $expireTime);

        $invitedThirdUids = Redis('ShareInvited')->getShareInvitedThirdUid($playerId, $batchNo);
        foreach ($invitedThirdUids as $invitedThirdUid){
            $key = tt_create_rkey([Model_Redis_ShareInvited::TABLE_PLAYER_SHARE_INVITED, $playerId, $batchNo, $invitedThirdUid]);
            $this->redis->expireAt($key, $expireTime);
        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $playerShareInvitedList = Dao("Game_PlayerShareInvited")->query('player_id=?',[$playerId]);
        foreach($playerShareInvitedList as $info){
            unset($info['id']);
            Redis('ShareInvited')->addShareInvitedThirdUid($playerId, $info['batch_no'], $info['invited_third_uid'], $expireTime);
            Redis('ShareInvited')->setShareInvited($playerId, $info['batch_no'],$info['invited_third_uid'], $info, $expireTime);
        }
        $this->commitMulti();
    }
}