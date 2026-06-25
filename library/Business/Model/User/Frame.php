<?php

/**
 * 头像框
 */
class Model_User_Frame extends Model_User_Base
{
    /** @var Model_Redis_Frame $redis */
    private $redis;

    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('Frame');
    }

    function buildDao()
    {

    }

    /**
     * 使用头像框
     * @param $headFrameId
     * @return bool||array
     */
    public function setPlayerUseHeadFrame($headFrameId){
        $this->addLock();
        //玩家穿戴头像框
        $playerId = $this->uid;
        $playerHeadInfo = $this->getPlayerHeadFrameInfo($playerId);
        if($headFrameId == $playerHeadInfo['id']){
            E(Constant_Status::HEAD_FRAME_IS_USE);
        }

        $headFrameList = Static_Data::getHeadFrameList();
        if(!isset($headFrameList[$headFrameId])){
            E(Constant_Status::PARAM_ERROR);
        }
        $nowTime = tt_time();
        $playerHaveHeadLimitTime = $this->redis->getPlayerHeadFrameScore($playerId, $headFrameId);
        //头像框已过期
        if(empty($playerHaveHeadLimitTime) || ($playerHaveHeadLimitTime != 1 && $playerHaveHeadLimitTime < $nowTime)){
            E(Constant_Status::HEAD_FRAME_NO_HAVE);
        }

        //记录上个头像框信息
        $this->redis->addPlayerLastHeadFrame($playerId, array('head_frame_id' => $headFrameId), $this->playerExpireTime);

        //更新玩家头像框ID
        Redis('Player')->save($playerId, array('head_frame_id' => $headFrameId));
        return true;
    }

    /**
     * 头像框列表
     */
    public function getHeadFrameList(){
        $playerHaveList = $playerNoHaveList = array();
        $nowTime = tt_time();
        $headFrameList = Static_Data::getHeadFrameList();
        $playerId = $this->uid;
        //玩家已获得头像框
        $playerHaveHeadList = $this->redis->getPlayerHeadFrameList($playerId);
        //玩家穿戴头像框
        $playerHeadInfo = $this->getPlayerHeadFrameInfo($playerId);
        //新头像框红点
//        $flagKey = tt_create_rkey(array('player_flag_list', "head_frame", $this->uid));
//        $flagList = $this->redis->zRange($flagKey, 0, 0);
        $flagList = array();
        foreach($headFrameList as $headFrameId){
            $headInfo = Static_Data::getHeadFrameInfo($headFrameId);
            if(isset($playerHaveHeadList[$headFrameId]) && ($playerHaveHeadList[$headFrameId] == 1 || $playerHaveHeadList[$headFrameId] > $nowTime)){
                //未过期
                $headInfo['is_long'] = 1;
                $headInfo['is_use'] = $playerHeadInfo['id'] == $headFrameId ? 1 : 0;
                if (in_array($headFrameId, $flagList)) {
                    $headInfo['is_new'] = 1;
                } else{
                    $headInfo['is_new'] = 0;
                }
                if($playerHaveHeadList[$headFrameId] > 1){
                    $headInfo['is_long'] = 0;
                    $headInfo['countdown_time'] = $playerHaveHeadList[$headFrameId] - $nowTime > 0 ? $playerHaveHeadList[$headFrameId] - $nowTime : 0;
                }
                $playerHaveList[] = $headInfo;
            }else{
                $playerNoHaveList[] = $headInfo;
            }
        }

        $list = array(
            'have_list' => $playerHaveList,
            'no_have_list' => $playerNoHaveList,
            'player_use_info' => $playerHeadInfo
        );

        return $list;
    }

    /**
     * 获得玩家头像框信息
     * @param $playerId
     * @return array
     * @throws Exception
     */
    public function getPlayerHeadFrameInfo($playerId) {
        $nowTime = tt_time();
        //玩家信息
        $playerInfo = Redis('Player')->getPlayerById($playerId, array('head_frame_id'));
        //默认头像框
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DEFAULT_FRAME, true);
        if(empty($config['head_frame'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        if (!empty($playerInfo["head_frame_id"])) {
            $headFrameId = $playerInfo["head_frame_id"];
            $headFrameTime = $this->redis->getPlayerHeadFrameScore($playerId, $headFrameId);
            //限时已过期取默认
            if($headFrameTime > 1 && $nowTime > $headFrameTime){
                $headFrameId = $config['head_frame'];
            }

        } else{
            $headFrameId = $config['head_frame'];
        }

        return Static_Data::getHeadFrameInfo($headFrameId);
    }

    /**
     * 获取默认头像框
     */
    public function getDefaultHeadFrame(){
        //默认头像框
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DEFAULT_FRAME, true);
        if(empty($config['head_frame'])) {
            E(Constant_Status::CONFIG_ERROR);
        }
        return Static_Data::getHeadFrameInfo($config['head_frame']);
    }

    /**
     * 玩家已拥有的头像框
     * @return array
     */
    public function haveHeadFrameMap() {
        $result = array();
        $playerId = $this->uid;
        // 玩家已拥有的永久头像框
        $list = $this->redis->getPlayerHeadFrameList($playerId);
        foreach ($list as $headFrameId => $limitTime) {
            if ($limitTime == 1) { // 永久
                $result[$headFrameId] = $headFrameId;
            }
        }
        // 玩家在背包中未开出的永久头像框
        $bagList = Redis('PlayerBag')->getItemSortList($playerId);

        foreach($bagList as $itemId) {
            $bagInfo = Redis('PlayerBag')->getBagInfo($this->uid, $itemId, ['num']);
            if (empty($bagInfo['num'])) {
                continue;
            }
            $staticItemInfo = Static_Data::getItemInfo($itemId);
            if (!$staticItemInfo) {
                continue;
            }

            //筛选道具类型
            if ($staticItemInfo['type'] != Constant_Param::ITEM_TYPE_HEAD_FRAME) {
                continue;
            }

            list($id, $limitTime) = explode('|', $staticItemInfo['args']);
            if (empty($limitTime)) { // 永久
                $result[$id] = 1;
            }
        }
        return $result;
    }

    /**
     * 创建一条新的头像框
     * @param int $itemId 道具id arg titleId|0 第二个参数 0 永久 大于0 代表多少天
     * @param int $playerId
     * @param int $num
     * @return int
     */
    public function createPlayerHeadFrame($itemId, $playerId, $num = 1) {
        $staticItemInfo = Static_Data::getItemInfo($itemId);
        list($headFrameId, $limitTime) = explode('|',$staticItemInfo['args']);
        $playerFrameLimitTime = $this->redis->getPlayerHeadFrameScore($playerId, $headFrameId);
        //永久
        if (!empty($playerFrameLimitTime) && $playerFrameLimitTime == 1) {
            return $playerFrameLimitTime;
        }

        $nowTime = tt_time();
        //限时头像框
        if($limitTime){
            if($playerFrameLimitTime && $playerFrameLimitTime > $nowTime){
                $limitTime = $playerFrameLimitTime + 86400 * $limitTime * $num;
            } else{
                $limitTime = $nowTime + 86400 * $limitTime * $num;
            }
        } else{
            $limitTime = 1;
        }

        $this->redis->addPlayerHeadFrameList($playerId, $headFrameId, $limitTime, $this->playerExpireTime);
        // 增加玩家头像详情
        $data = array(
            'limit_time' => $limitTime,
            'create_time' => tt_time(),
        );

        $this->redis->setPlayerHeadFrameInfo($playerId, $headFrameId, $data, $this->playerExpireTime);

        //获得头像框日志
        M('Common_Tracer')->trace(Model_Common_Tracer::PLAYER_HEAD_FRAME, $playerId, $headFrameId, $itemId);
        return true;
    }

}