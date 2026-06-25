<?php
class Model_Redis_RedPacket extends Model_Redis_Base {

    const RED_PACKET_KEY                    = 'red_packet';
    const PLAYER_RED_PACKET_KEY             = 'player_red_packet';
    const PLAYER_RED_PACKET_ROB_KEY         = 'player_red_packet_rob';
    const RED_PACKET_ROB_QUEUE_KEY          = 'red_packet_rob_queue';           //抢红包防并发队列
    const RED_PACKET_ROB_AMOUNT_KEY         = 'red_packet_rob_amount';          //红包金额集合
    const RED_PACKET_LIST_KEY               = 'red_packet_list';                //红包集合
    const RED_PACKET_ROB_LIST_KEY           = 'red_packet_rob_list';            //红包已抢金额列表
    const PLAYER_RED_PACKET_REWARD_KEY      = 'player_red_packet_reward';       //玩家已领取奖励数据
    const RED_PACKET_ROB_SEND_RANK_LIST_KEY = 'red_packet_rob_send_rank_list';  //抢红包排行榜
    const RED_PACKET_NEW_LIST_KEY           = 'red_packet_new_list';            //最新红包条数
    const RED_PACKET_SYS_NOTIFY_LIST_KEY    = 'red_packet_sys_notify_list';    //等待推送全服红包

    /**
     * @desc    获取红包信息
     * @param   $redPacketId      int 红包ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getRedPacketInfo($redPacketId, $fields = array())
    {
        $key = tt_create_rkey(array(self::RED_PACKET_KEY, $redPacketId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    保存红包信息
     * @param   $data       array   要设置的数据
     * @param   $expireTime int     有效期
     * @return int
     */
    public function setRedPacketInfo($data, $expireTime=0)
    {
        if (empty($data['id'])){
            $id = $this->getCreateId(self::RED_PACKET_KEY);
        }else{
            $id = $data['id'];
            unset($data['id']);
        }
        $key = tt_create_rkey(array(self::RED_PACKET_KEY , $id));

        if(isset($data['rob_amount'])) {
            $this->redis->hIncrBy($key, 'rob_amount', $data['rob_amount'], true);
            unset($data['rob_amount']);
        }

        if(isset($data['rob_num'])) {
            $this->redis->hIncrBy($key, 'rob_num', $data['rob_num'], true);
            unset($data['rob_num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }

        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }

        return $id;
    }

    /**
     * @desc    设置玩家红包信息
     * @param   $playerId   int     玩家ID
     * @param   $period     int     期次
     * @param   $expireTime int     有效期
     * @param   $data
     */
    public function setPlayerRedPacketInfo($playerId, $period, $data, $expireTime=0){
        $key = tt_create_rkey(array(self::PLAYER_RED_PACKET_KEY, $playerId, $period));

        if(isset($data['send_gold_ingot'])) {
            $this->redis->hIncrBy($key, 'send_gold_ingot', $data['send_gold_ingot']);
            unset($data['send_gold_ingot']);
        }

        if(isset($data['rob_amount'])) {
            $this->redis->hIncrBy($key, 'rob_amount', $data['rob_amount']);
            unset($data['rob_amount']);
        }

        if(isset($data['rob_red_packet_num'])) {
            $this->redis->hIncrBy($key, 'rob_red_packet_num', $data['rob_red_packet_num']);
            unset($data['rob_red_packet_num']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }

        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
    }

    /**
     * @desc    获取玩家红包信息
     * @param   $playerId   int     玩家ID
     * @param   $period int 期次
     * @param   $fields array 字段
     * @return  array|bool|int|string
     */
    public function getPlayerRedPacketInfo($playerId, $period, $fields = array())
    {
        $key = tt_create_rkey(array(self::PLAYER_RED_PACKET_KEY, $playerId, $period));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置红包列表
     * @param $period       int     期次
     * @param $redPacketId  int     拍卖品id
     * @param $societyId    int     公会ID 0表示全服
     * @param $score        int     分数
     * @param $expireTime   int     有效期
     * @return mixed
     */
    public function setRedPacketList($period, $redPacketId, $societyId, $score, $expireTime=0){
        $key = tt_create_rkey(array(self::RED_PACKET_LIST_KEY, $period, $societyId));
        $res =  $this->redis->zAdd($key, $score, $redPacketId);
        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
        return $res;
    }

    /**
     * @desc 获取红包列表
     * @param $period      int    期次
     * @param $societyId   int    公会ID 0表示全服
     * @param $minScore    int    开始积分
     * @param $maxScore    int    结束积分
     * @return array
     */
    public function getRedPacketList($period, $societyId, $minScore, $maxScore){
        $key = tt_create_rkey(array(self::RED_PACKET_LIST_KEY, $period, $societyId));
        return $this->redis->zRangeByScore($key, $minScore, $maxScore);
    }

    /**
     * @desc 设置红包已抢金额列表
     * @param $redPacketId
     * @param $playerId
     * @param $score
     * @param $expireTime   int     有效期
     */
    public function setRedPacketRobList($redPacketId, $playerId, $score, $expireTime=0){
        $key = tt_create_rkey(array(self::RED_PACKET_ROB_LIST_KEY, $redPacketId));
        $this->redis->zAdd($key, $score, $playerId);

        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
    }

    /**
     * @desc 获取红包已抢金额列表(抢红包正序)
     * @param $redPacketId
     * @param $start
     * @param $end
     * @return array
     */
    public function getRedPacketRobList($redPacketId, $start=0, $end=-1){
        $key = tt_create_rkey(array(self::RED_PACKET_ROB_LIST_KEY, $redPacketId));
        return $this->redis->zRange($key, $start, $end);
    }

    /**
     * @desc 获取红包已抢金额列表(抢红包倒序)
     * @param $redPacketId
     * @param $start
     * @param $end
     * @return array
     */
    public function getRedPacketRobListDesc($redPacketId, $start=0, $end=-1){
        $key = tt_create_rkey(array(self::RED_PACKET_ROB_LIST_KEY, $redPacketId));
        return $this->redis->zRevRange($key, $start, $end);
    }

    /**
     * @desc    设置玩家抢红包信息
     * @param   $playerId       int     玩家ID
     * @param   $redPacketId    int     红包ID
     * @param   $data
     * @param   $expireTime     int     有效期
     */
    public function setPlayerRedPacketRobInfo($playerId, $redPacketId, $data, $expireTime=0){
        $key = tt_create_rkey(array(self::PLAYER_RED_PACKET_ROB_KEY, $playerId, $redPacketId));
        $this->redis->hMSet($key, $data);

        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
    }

    /**
     * @desc    获取玩家抢红包信息
     * @param   $playerId       int     玩家ID
     * @param   $redPacketId    int     红包ID
     * @param   $fields         array   字段
     * @return  array|bool|int|string
     */
    public function getPlayerRedPacketRobInfo($playerId, $redPacketId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_RED_PACKET_ROB_KEY, $playerId, $redPacketId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 获取玩家已获取奖励信息
     * @param $playerId       int     玩家ID
     * @param $period int   期次
     * @param $fields array 字段信息
     * @return array|bool|int|string
     */
    public function getPlayerRewardInfo($playerId, $period, $fields = array()) {
        $key = tt_create_rkey(array(self::PLAYER_RED_PACKET_REWARD_KEY, $playerId, $period));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置玩家已获取奖励信息
     * @param $playerId       int     玩家ID
     * @param $period       int     期次
     * @param $fields       array   字段信息
     * @param $expireTime   int     有效期
     */
    public function setPlayerRewardInfo($playerId, $period, $fields, $expireTime=0) {
        $key = tt_create_rkey(array(self::PLAYER_RED_PACKET_REWARD_KEY, $playerId, $period));

        $this->redis->hMSet($key, $fields);

        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
    }

    /**
     * @desc 增加抢红包排行榜积分
     * @param   $playerId       int     玩家ID
     * @param   $period
     * @param   $score
     * @param   $expireTime     int     有效期
     */
    public function addRobRankScore($playerId, $period, $score, $expireTime=0) {
        $key = tt_create_rkey(array(self::RED_PACKET_ROB_SEND_RANK_LIST_KEY, $period));
        $this->redis->zAdd($key, $score, $playerId);

        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
    }

    /**
     * @desc 获取抢红包排行榜
     * @param $period
     * @param $maxRank
     * @return array|int|void
     */
    public function getRobRankList($period, $maxRank = -1) {
        $key = tt_create_rkey(array(self::RED_PACKET_ROB_SEND_RANK_LIST_KEY, $period));
        $result = $this->redis->zRevRange($key, 0, $maxRank, true);
        return $result;
    }

    /**
     * @desc 获取红包最大金额
     * @param $redPacketId
     * @return int
     */
    public function getRedPacketMaxAmount($redPacketId){
        $maxAmount = 0;
        //保存到红包金额列表
        $key = tt_create_rkey(array(self::RED_PACKET_ROB_AMOUNT_KEY, $redPacketId));
        $res = $this->redis->zRevRange($key, 0, 0, true);
        if (!empty($res)){
            $res = array_values($res);
            if (!empty($res[0])){
                $maxAmount = $res[0];
            }
        }

        return $maxAmount;
    }

    /**
     * @desc 设置红包金额列表
     * @param $redPacketId
     * @param $redPacketNo
     * @param $amount
     * @param $expireTime
     * @return void
     */
    public function setRedPacketAmountList($redPacketId, $redPacketNo, $amount, $expireTime=0) {
        $key = tt_create_rkey(array(self::RED_PACKET_ROB_AMOUNT_KEY, $redPacketId));
        $this->redis->zAdd($key, $amount, $redPacketNo);
        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
    }

    /**
     * @desc 根据编号获取红包金额
     * @param $redPacketId
     * @param $robAmountNo
     * @return float
     */
    public function getRedPacketAmountByNo($redPacketId, $robAmountNo) {
        $key = tt_create_rkey(array(self::RED_PACKET_ROB_AMOUNT_KEY, $redPacketId));
        return $this->redis->zScore($key, $robAmountNo);
    }

    /**
     * @desc 添加最新的红包列表
     * @param $period
     * @param $redPacketId
     * @param $expireTime
     */
    public function addRedPacketNewList($period, $redPacketId, $expireTime = 0){
        $key = tt_create_rkey(array(self::RED_PACKET_NEW_LIST_KEY, $period));
        $this->redis->lPush($key, $redPacketId);
        $this->redis->lTrim($key, 0, 4);
        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
    }

    /**
     * @desc 获取最新的红包列表
     * @param $period
     * @return array
     * @throws Exception
     */
    public function getRedPacketNewList($period){
        $key = tt_create_rkey(array(self::RED_PACKET_NEW_LIST_KEY, $period));
        return $this->redis->lRange($key, 0, -1);
    }

    /**
     * @desc 设置抢红包防并发队列
     * @param $redPacketNo
     * @param $redPacketId
     * @param $expireTime
     * @return void
     */
    public function setRedPacketRobQueue($redPacketId, $redPacketNo, $expireTime=0){
        $key = tt_create_rkey(array(self::RED_PACKET_ROB_QUEUE_KEY, $redPacketId));
        $this->redis->rPush($key, $redPacketNo);
        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
    }

    /**
     * @desc 移除抢红包防并发队列
     * @param $redPacketId
     * @return mixed
     * @throws Exception
     */
    public function popRedPacketRobQueue($redPacketId){
        $key = tt_create_rkey(array(self::RED_PACKET_ROB_QUEUE_KEY, $redPacketId));
        return $this->redis->lPop($key);
    }

    /**
     * @desc 设置系统预约红包待通知列表
     * @param $activityId   int     活动ID
     * @param $period       int     期次
     * @param $redPacketId  int     拍卖品id
     * @param $score        int     分数
     * @param $expireTime   int     有效期
     * @return mixed
     */
    public function setRedPacketSysNotifyList($activityId, $period, $redPacketId, $score, $expireTime=0){
        $key = tt_create_rkey(array(self::RED_PACKET_SYS_NOTIFY_LIST_KEY, $activityId, $period));
        $res =  $this->redis->zAdd($key, $score, $redPacketId);
        if (!empty($expireTime)){
            $this->redis->expire($key, $expireTime);
        }
        return $res;
    }

    /**
     * @desc 获取系统预约红包待通知列表
     * @param $activityId
     * @param $period
     * @param $minScore
     * @param $maxScore
     * @return array
     */
    public function getRedPacketSysNotifyList($activityId, $period, $minScore, $maxScore){
        $key = tt_create_rkey(array(self::RED_PACKET_SYS_NOTIFY_LIST_KEY, $activityId, $period));
        return $this->redis->zRangeByScore($key, $minScore, $maxScore);
    }

    /**
     * @desc 删除系统预约红包待通知列表
     * @param $activityId
     * @param $period
     * @param $redPacketId
     * @return int|null
     */
    public function remRedPacketSysNotifyList($activityId, $period, $redPacketId){
        $key = tt_create_rkey(array(self::RED_PACKET_SYS_NOTIFY_LIST_KEY, $activityId, $period));
        return  $this->redis->zRem($key, $redPacketId);
    }
}
