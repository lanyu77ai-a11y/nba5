<?php
class Model_Redis_PlayerActivity extends Model_Redis_Base {

    /**
     * 用户参与活动集合
     */
    const TABLE_PLAYER_ACTIVITY = 'player_activity';

    /**
     * 用户活动类型 奖励值
     */
    const TABLE_PLAYER_ACTIVITY_TYPE = 'player_activity_type';

    /**
     * 首充是否显示
     */
    const TABLE_PLAYER_ACTIVITY_FIRST_PAY_IS_SHOW = 'player_activity_first_pay_is_show';
    /**
     * 首充礼包是否显示
     */
    const TABLE_PLAYER_ACTIVITY_FIRST_PAY_GIFT_IS_SHOW = 'player_activity_first_pay_gift_is_show';

    /**
     * 玩家新手考核
     */
    const TABLE_PLAYER_ACTIVITY_ASSESS = 'player_activity_assess';


    /**
     * [getPlayerActivity 获取用户活动信息]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $batchNo          [description]
     * @param    [type]       $playerId         [description]
     * @param    [type]       $activityDetailId [description]
     * @param    [type]       $playerExpireTime [description]
     */
    public function getPlayerActivity($playerId, $activityDetailId, $batchNo, $fields=[]){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY, $playerId, $activityDetailId, $batchNo]);
        return $this->getInfoByKey($key, $fields);
    }

    /**
     * @param $playerId
     * @param $activityDetailIds
     * @param $fields
     * @return array|false|void
     * @throws Exception
     */
    public function getPlayerActivities($playerId, $activityDetailIds, $fields) {
        $keys= [];
        foreach ($activityDetailIds as $k => $activityDetailArr) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY, $playerId, $activityDetailArr[0], $activityDetailArr[1]]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * [setPlayerActivity 设置用户活动]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    $playerId
     * @param    [type]       $playerActivityId [description]
     * @param    array        $fields           [description]
     * @param    [type]       $playerExpireTime [description]
     */
    public function setPlayerActivity($playerId, $activityDetailId, $batchNo, $fields, $playerExpireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY,$playerId,$activityDetailId,$batchNo]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $playerExpireTime);
    }

    //自增
    public function setPlayerActivityHIncr($playerId, $activityDetailId, $batchNo, $field, $value){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY, $playerId, $activityDetailId, $batchNo]);
        $this->redis->hIncrBy($key, $field, $value);
    }

    /**
     * [getPlayerActivityTypeValue 获取类型值]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $playerId [description]
     * @param    [type]       $batchNo  [description]
     * @param    [type]       $type     [description]
     * @param    [type]       $refers   [description]
     * @param    [type]       $fields   [description]
     * @return   int
     */
    public function getPlayerActivityTypeRefers($playerId, $batchNo, $type, $refers, $fields){
        $keys = [];
        foreach ($refers as $refer) {
            $keys[] = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_TYPE, $playerId, $batchNo, $type, $refer[0], $refer[1]]);
        }
        return $this->redis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * [setPlayerActivityType 保存玩家类型进度信息]
     * @Author   lvzhaoxing
     * @DateTime {{DateTime}}
     * @param    [type]       $playerId   [description]
     * @param    [type]       $batchNo    [description]
     * @param    [type]       $type       [description]
     * @param    [type]       $refer      [description]
     * @param    [type]       $fields     [description]
     * @param    [type]       $expireTime [description]
     */
    public function setPlayerActivityType($playerId, $batchNo, $type, $refer, $isContain, $fields, $expireTime){
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_TYPE, $playerId, $batchNo, $type, $refer, $isContain]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * 清空活动详情进度（开采钻石活动独立的批次号）
     * @param $playerId
     * @param $batchNo
     * @param $type
     * @param $refers
     * @param $fields
     * @throws Exception
     */
    public function clearPlayerActivityTypeRefers($playerId, $batchNo, $type, $refers, $fields){
        foreach ($refers as $refer) {
            $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_TYPE, $playerId, $batchNo, $type, $refer[0], $refer[1]]);
            $this->redis->hMSet($key, $fields);
        }

    }

    /**
     * 首充是否弹出
     * @param $playerId
     * @return int
     */
    public function firstPayIsShow($playerId){
        $bol = 0;//不显示
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_FIRST_PAY_IS_SHOW, $playerId]);
        if(!(int) $this->redis->get($key)){
            $expireTime = tt_today_zero()+86400-1;
            $this->redis->set($key, 1);
            $this->redis->expireAt($key, $expireTime);
            $bol = 1;
        }
        return $bol;
    }

    /**
     * 首充礼包是否弹出
     * @param $playerId
     * @return int
     */
    public function firstPayGigtIsShow($playerId){
        $bol = 0;//不显示
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_FIRST_PAY_GIFT_IS_SHOW, $playerId]);
        if(!(int) $this->redis->get($key)){
            $expireTime = tt_today_zero()+86400-1;
            $this->redis->set($key, 1);
            $this->redis->expireAt($key, $expireTime);
            $bol = 1;
        }
        return $bol;
    }

    public function hIncrAccessScore($playerId, $field, $addValue, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_ASSESS, $playerId]);
        $this->redis->hIncrBy($key, $field, $addValue);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function setAccess($playerId, $fields, $expireAtTime) {
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_ASSESS, $playerId]);
        $this->redis->hMSet($key, $fields);
        $this->redis->expireAt($key, $expireAtTime);
    }

    public function getAccess($playerId, $fields) {
        $key = tt_create_rkey([self::TABLE_PLAYER_ACTIVITY_ASSESS, $playerId]);
        return $this->redis->hMGet($key, $fields);
    }
}