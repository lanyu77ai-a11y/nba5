<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Society.php
 * 摘    要: Society逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/8/1
 */

class Model_User_Society extends Model_User_Base {

    //正常状态
    const STATE_NORMAL = 2;

    //审核类型
    const VERIFY_TYPE_NO_COND = 1;//无需审核
    const VERIFY_TYPE_CHECK   = 2;//需要审核

    //联盟日志类型
    const LOG_TYPE_CREATE_SOCIETY      = 1;//联盟创建
    const LOG_TYPE_LEADER_TRANSFER     = 2;//盟主转让
    const LOG_TYPE_LEADER_INHERIT      = 3;//盟主继承
    const LOG_TYPE_JOIN_SOCIETY        = 4;//加入联盟
    const LOG_TYPE_QUIT_SOCIETY        = 5;//退出联盟
    const LOG_TYPE_REMOVE_SOCIETY      = 6;//踢出联盟
    const LOG_TYPE_SET_SUB_LEADER      = 7;//任命副盟主
    const LOG_TYPE_CANCEL_SUB_LEADER   = 8;//解除副盟主
    const LOG_TYPE_UPDATE_ICON         = 9;//修改旗帜
    const LOG_TYPE_UPDATE_SOCIETY_NAME = 10;//修改名称
    const LOG_TYPE_UPDATE_SLOGAN       = 11;//修改联盟公告
    const LOG_TYPE_SIGN                = 12;//联盟签到
    const LOG_TYPE_FORGE               = 13;//联盟打造
    const LOG_TYPE_SOCIETY_GVG_RANK    = 14;//联盟排行榜奖励


    const SIGN_EXPIRE       = 172800;         //签到有效期(2天)
    const PURCHASE_EXPIRE   = 172800;         //采购有效期(2天)
    const RECHARGE_EXPIRE   = 691200;         //充值有效期(8天)
    const PLAYER_EXP_EXPIRE = 691200;         //玩家每日经验有效期(8天)

    const SOCIETY_LIMIT_NUM      = 50;//联盟列表分页数量上限
    const SOCIETY_LOG_LIMIT_NUM  = 50;//联盟日志列表分页数量上限
    const SOCIETY_CHAT_LIMIT_NUM = 50;//联盟聊天列表分页数量上限

    const SOCIETY_FORGE_EXPIRE = 86400*3;//打造相关有效期

    /** @var Model_Redis_Society $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Society');
    }

    /**
     * @desc 获取登陆数据
     * @param int $playerId
     * @return array
     */
    public function getLoginData($playerId = 0){
        if(empty($playerId)) {
            $playerId = $this->uid;
        }
        $societyId = $this->getPlayerSocietyId($playerId);
        if(!empty($societyId)){
            $society = $this->redis->getSocietyInfo($societyId);
        }

        $imageList = !empty($society['image_list']) ? json_decode($society['image_list'], true) : [];

        return array('society_id' => $societyId, 'society_name' => !empty($society['name']) ? $society['name'] : '', 'society_image_list' => $imageList);
    }

    /**
     * @desc 获取当前玩家所在公会
     * @return array
     * @throws Exception
     */
    public function getMySociety(){
        $society = array();
        $societyId = $this->getPlayerSocietyId($this->uid);
        if($societyId){
            $society = $this->redis->getSocietyInfo($societyId);
        }

        $result = array(
            'society_id'   => $societyId,
            'society_info' => $society,
        );

        if(!$societyId){
            //获取玩家当前等级
            $player = Redis('Player')->getPlayerById($this->uid, ['id', 'level']);
            $result['player_level'] = $player['level'];
        }
        return $result;
    }

    /**
     * @desc 获取联盟列表
     * @param $type int 类型 1:战力 2:等级
     * @param $offset
     * @param $limit
     * @return array
     * @throws Exception
     */
    public function getSocietyList($type, $offset, $limit){
        if ($limit >= self::SOCIETY_LIMIT_NUM){
            $limit = self::SOCIETY_LIMIT_NUM;
        }

        if ($type == 1){
            $societyList = $this->redis->getSocietyAbilityList($this->serverId, $offset, $offset + $limit - 1);
        }else{
            $societyList = $this->redis->getSocietyLevelList($this->serverId, $offset, $offset + $limit - 1);
        }

        $isLastPage = (count($societyList) < $limit) ? 1 : 0;

        $list = array();
        if($societyList){
            foreach($societyList as $societyId){
                $societyInfo = $this->redis->getSocietyInfo($societyId);
                if($societyInfo && $societyInfo['state']){
                    //是否已提交申请
                    $societyInfo['is_apply'] = $this->isApply($this->uid , $societyId);
                    $list[] = array(
                        'id'          => $societyInfo['id'],
                        'name'        => $societyInfo['name'],
                        'image_list'  => !empty($societyInfo['image_list']) ? json_decode($societyInfo['image_list'], true) : [],
                        'ability'     => !empty($societyInfo['ability']) ? $societyInfo['ability'] : 0,
                        'level'       => $societyInfo['level'],
                        'num'         => !empty($societyInfo['num']) ? $societyInfo['num'] : 0,
                        'max_num'     => $societyInfo['max_num'],
                        'verify_type' => $societyInfo['verify_type'],
                        'is_apply'    => $societyInfo['is_apply'],
                        'manifesto'    => $societyInfo['manifesto'] ?? '',
                    );
                }
            }
        }

        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_JOIN_SOCIETY_TIMES => 1,
        ], $this->uid, tt_time());

        $result = array(
            'list'         => $list,
            'offset'       => $offset + $limit,
            'is_last_page' => $isLastPage,
        );
        return $result;
    }

    /**
     * @desc 按名称或ID精确查找联盟
     * @param $keyword
     * @return array
     * @throws Exception
     */
    public function searchSociety($keyword){
        //根据ID获取
        $societyInfo = $this->redis->getSocietyInfo(intval($keyword));
        if (empty($societyInfo)){
            //根据名称获取
            $societyId = $this->redis->getSocietyIdByName($keyword, $this->serverId);
            if(!empty($societyId)){
                $societyInfo = $this->redis->getSocietyInfo($societyId);
            }
        }
        if (!empty($societyInfo)){
            //是否已提交申请
            $societyInfo['is_apply'] = $this->isApply($this->uid , $societyInfo['id']);

            $playerInfo = Redis('Player')->getPlayerById($societyInfo['leader']);
            $serverId = !empty($playerInfo['server_id']) ? $playerInfo['server_id'] : 0;
            if ($this->serverId != $serverId){
                $societyInfo = array();
            }
        }

        $societyData = array();
        if (!empty($societyInfo)){
            $societyData = array(
                'id'         => $societyInfo['id'],
                'name'       => $societyInfo['name'],
                'image_list' => !empty($societyInfo['image_list']) ? json_decode($societyInfo['image_list'], true) : [],
                'ability'    => !empty($societyInfo['ability']) ? $societyInfo['ability'] : 0,
                'level'      => $societyInfo['level'],
                'num'        => !empty($societyInfo['num']) ? $societyInfo['num'] : 0,
                'max_num'    => $societyInfo['max_num'],
                'is_apply'   => $societyInfo['is_apply'],
            );
        }

        $result = array(
            'society_info'=> $societyData
        );

        return $result;
    }

    /**
     * @desc 申请加入联盟
     * @param $societyId
     * @return array|int
     * @throws Exception
     */
    public function apply($societyId){
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SOCIETY)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中 && 不在白名单内
        if ($noticeStop["state"] == 1) { // 停服状态
            E(Constant_Status::PARAM_ERROR);
        }

        $now = tt_time();

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //已加入其他联盟
        if(!empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_HAS_JOIN_CANNOT_APPLY);
        }

        //一天不能更换两次联盟
        $lastPlayerSocietyId = !empty($playerSocietyMasterInfo['last_player_society_id']) ? $playerSocietyMasterInfo['last_player_society_id'] : 0;
        $lastQuitTime = !empty($playerSocietyMasterInfo['last_quit_time']) ? $playerSocietyMasterInfo['last_quit_time'] : 0;

        //获取玩家当前等级
        $player = Redis('Player')->getPlayerById($this->uid, ['id', 'level']);
        //等级不足
        if($player['level'] < $paraArr['min_level']){
            E(Constant_Status::SOCIETY_UNDER_MIN_LEVEL_CANNOT_CREATE);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //联盟人数已满
        if($society['num'] >= $society['max_num']){
            E(Constant_Status::SOCIETY_USER_FULL);
        }

        //是否为一个服
        $leaderPlayerInfo = Redis('Player')->getPlayerById($society['leader']);
        $serverId = !empty($leaderPlayerInfo['server_id']) ? $leaderPlayerInfo['server_id'] : 0;
        if ($this->serverId != $serverId){
            E(Constant_Status::PARAM_ERROR);
        }

        //已申请,不能重复提交(申请未过期)
        $applyTime = $this->redis->getPlayerSocietyApplyScore($this->uid, $societyId);

        if(!empty($applyTime)){
            E(Constant_Status::SOCIETY_APPLY_ALREADY);
        }

        //玩家申请数量限制
        $playerApplyList = $this->redis->getPlayerSocietyApplyList($this->uid, 0 , $now);
        if(count($playerApplyList) >= $paraArr['player_max_apply_num']){
            E(Constant_Status::SOCIETY_PLAYER_APPLY_NUM_LIMIT);
        }

        //加入联盟时间检测
        if($lastPlayerSocietyId){
            if(!$this->_checkJoinSocietyTime($paraArr['quit_cd_hour'], $lastQuitTime)){
                $allowJoinTime = $this->_getCountDownTime($lastQuitTime + $paraArr['quit_cd_hour'] * 3600 - $now);
                M('Common_ErrorResult')->setErrorResult([$paraArr['quit_cd_hour'], $allowJoinTime]);
                E(Constant_Status::SOCIETY_JOIN_TIME_CD);
            }
        }

        //申请数量限制
        $applyList = $this->redis->getSocietyApplyList($societyId, 0, $now);
        if(count($applyList) >= $paraArr['society_max_apply_num']){
            E(Constant_Status::SOCIETY_APPLY_NUM_LIMIT);
        }

        //单个联盟加锁
        $lockKey = 'society_apply_lock:'.$societyId;
        if (!$this->addLock($lockKey, 2)){
            E(Constant_Status::PLAYER_LOCKED);
        }

        //无需验证, 直接加入本联盟
        if($society['verify_type'] == self::VERIFY_TYPE_NO_COND){
            $joinState = 1;
            $this->joinSociety($this->uid , $society , $lastPlayerSocietyId);
        }else{
            $joinState = 0;
            //待审批 , 加入玩家申请列表
            $this->redis->setPlayerSocietyApplyList($this->uid, $societyId, $now);
            //联盟申请列表++
            $this->redis->setSocietyApplyList($this->uid, $societyId, $now);
            //最近一次申请加入时间
            $this->setSociety(array('last_apply_time' => $now) , $societyId);
            //更新红点(盟主和副盟主)
            $flagPlayerIdArr = array($society['leader']);

            if (!empty($society['sub_leader_1'])){
                $flagPlayerIdArr[] = $society['sub_leader_1'];
            }
            if (!empty($society['sub_leader_2'])){
                $flagPlayerIdArr[] = $society['sub_leader_2'];
            }

            if (!empty($flagPlayerIdArr)){
                foreach ($flagPlayerIdArr as $flagPlayerId){
                    M('User_Flag')->triggerFlag($flagPlayerId, 'society');
                }
            }
        }

        $result = array(
            'join_state'   => $joinState,
            'society_name' => $society['name']
        );

        return $result;
    }

    /**
     * @desc 取消申请加入联盟
     * @param $societyId
     * @return array|int
     * @throws Exception
     */
    public function cancelApply($societyId){
        $this->addLock();

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //已加入其他联盟
        if(!empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_HAS_JOIN_CANNOT_APPLY);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //是否申请过
        $applyTime = $this->redis->getPlayerSocietyApplyScore($this->uid, $societyId);
        if(empty($applyTime)){
            E(Constant_Status::SOCIETY_APPLY_NOT_EXISTS);
        }

        //单个联盟加锁
        $lockKey = 'society_apply_lock:'.$societyId;
        if (!$this->addLock($lockKey, 2)){
            E(Constant_Status::PLAYER_LOCKED);
        }


        //删除玩家申请记录
        $this->redis->remPlayerSocietyApplyList($this->uid, $societyId);
        //删除联盟申请列表指定玩家
        $this->redis->remSocietyApplyList($this->uid, $societyId);

        return true;
    }

    /**
     * @desc 创建新联盟
     * @param $name:联盟名称
     * @param $slogan:口号
     * @param $verifyType:审核条件类型
     * @param $imageList:联盟图标组合(数组组合)
     * @return int|array
     * @throws Exception
     */
    public function createNewSociety($name , $slogan, $verifyType, $imageList, $manifesto){
        $this->addLock();

        $now = tt_time();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SOCIETY)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //已加入其他联盟
        if(!empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_HAS_JOIN_CANNOT_CREATE);
        }

        $lastPlayerSocietyId = !empty($playerSocietyMasterInfo['last_player_society_id']) ? $playerSocietyMasterInfo['last_player_society_id'] : 0;
        $lastQuitTime        = !empty($playerSocietyMasterInfo['last_quit_time']) ? $playerSocietyMasterInfo['last_quit_time'] : 0;

        //获取玩家当前等级
        $player = Redis('Player')->getPlayerById($this->uid, ['id', 'level', 'player_name']);

        //等级不足
        if($player['level'] < $paraArr['min_level']){
            E(Constant_Status::SOCIETY_UNDER_MIN_LEVEL_CANNOT_CREATE);
        }

        //加入联盟集合
        $nameExists = $this->redis->getSocietyIdByName($name, $this->serverId);
        if($nameExists){
            E(Constant_Status::SOCIETY_NAME_IS_EXISTS);
        }

        //联盟名称操作加锁
        if (!$this->addLock(tt_create_rkey(array('SOCIETY_NAME' ,$name)))){
            E(Constant_Status::PLAYER_LOCKED);
        }

        //违禁词
        M('User_Home')->checkMaskWord($name);
        //口号
        M('User_Home')->checkMaskWord(tt_trim($slogan));
        //宣言
        if(!empty($manifesto)) {
            M('User_Home')->checkMaskWord(tt_trim($manifesto));
        }

        //加入审核条件
        if(!in_array($verifyType , $paraArr['verify_type_list'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //加入联盟时间检测
        if($lastPlayerSocietyId){
            if(!$this->_checkJoinSocietyTime($paraArr['quit_cd_hour'], $lastQuitTime)){
                $allowJoinTime = $this->_getCountDownTime($lastQuitTime + $paraArr['quit_cd_hour'] * 3600 - $now);
                M('Common_ErrorResult')->setErrorResult([$paraArr['quit_cd_hour'], $allowJoinTime]);
                E(Constant_Status::SOCIETY_CREATE_TIME_CD);
            }
        }

        //扣除资源
        $exchangeResult = array();
        if($paraArr['create_cost_num']){
            $exchange = array();
            tt_cost_to_exchange(array(array($paraArr['create_cost_type'], 0,  $paraArr['create_cost_num'])), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        /** @var Model_User_Lineup $lineupMdl */
        $lineupMdl = M("User_Lineup");

        //根据类型获取玩家阵容ID
        $societyAbility = 0;
        $lineupId = $lineupMdl->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (!empty($lineupId)){
            //获取阵容数据
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
            if (!empty($lineupInfo['ability'])){
                //联盟总战力
                $societyAbility = $lineupInfo['ability'];
            }
        }

        //获取随机采购礼包
        $purchaseId = $this->_getSocietyPurchaseId();

        $level = 1;
        $societyLevel = Static_Data::getSocietyLevelInfo($level);

        $newSociety = array(
            //人数
            'num'                  => 1,
            'name'                 => $name,
            'slogan'               => $slogan,
            'manifesto'            => $manifesto,
            'verify_type'          => $verifyType,
            'image_list'           => $imageList,
            //会长
            'leader'               => $this->uid,
            'sub_leader_1'         => 0,
            'sub_leader_2'         => 0,
            //创建玩家Id
            'creater'              => $this->uid,
            'level'                => $level,
            'ability'              => $societyAbility,
            //状态 (1=正常 0=解散)
            'state'                => 1,
            'create_time'          => $now,
            'max_num'              => $societyLevel['max_num'],
            'dismiss_time'         => 0,
            'exp'                  => 0,
            'check_apply_time'     => 0,
            'purchase_id'          => $purchaseId,
            'refresh_purchase_day' => date('Ymd'),
        );
        $newSocietyId = $this->setSociety($newSociety);
        $newSociety['id'] = $newSocietyId;


        $day = date('Ymd');
        //设置联盟采购礼包信息
        $this->redis->setSocietyPurchaseInfo($newSocietyId, $day, array('purchase_id' => $purchaseId, 'max_num' => $societyLevel['max_num']), self::PURCHASE_EXPIRE);

        //更新联盟排序
        /*$leftNum = $societyLevel['max_num'] - 1;
        $this->updateSocietyList($newSocietyId , $leftNum , $level , $now);*/

        //加入联盟名称集合
        $this->redis->setSocietyNameList($name, $newSocietyId, $this->serverId);

        //添加日志
        $this->addSocietyLogList($newSocietyId, self::LOG_TYPE_CREATE_SOCIETY, array('player_name' => $player['player_name'], 'society_name' => $name));

        //玩家加入联盟
        $this->joinSociety($this->uid , $newSociety , $lastPlayerSocietyId, 1);

        //更新联盟战力排名
        $this->updateSocietyAbilityList($newSocietyId, $societyAbility, $newSociety['create_time'], $this->serverId);
        //更新联盟等级排名
        $this->updateSocietyLevelList($newSocietyId, $newSociety['level'], $newSociety['create_time'], $this->serverId);

        //给玩家发送通知消息
        $staticMessage = Static_Data::getMessageById(Constant_Param::MESSAGE_SOCIETY_CREATE);
        if($staticMessage){
            M('User_Message')->createPlayerMessage($staticMessage, array($name));
        }
        $result = array(
            'exchange'     => $exchangeResult,
            'society_id'   => $newSocietyId,
            'society_name' => $name,
        );

        return $result;
    }

    /**
     * @desc 联盟主页面
     * @return array
     * @throws Exception
     */
    public function main(){
        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }
        $society['exp'] = !empty($society['exp']) ? $society['exp'] : 0;
        //公会荣誉
        $society['honor_champion'] = !empty($society['honor_champion']) ? $society['honor_champion'] : 0;
        $society['honor_league'] = !empty($society['honor_league']) ? $society['honor_league'] : 0;
        $society['honor_development'] = !empty($society['honor_development']) ? $society['honor_development'] : 0;
        $society['image_list'] = !empty($society['image_list']) ? json_decode($society['image_list'], true) : [];

        //获取联盟战力排行
        $societyAbilityRank = $this->redis->getSocietyAbilityRank($societyId, $this->serverId);
        $society['ability_rank'] = $societyAbilityRank;

        $leader = Redis('Player')->getPlayerById($society['leader'], ['player_name', 'login_time']);
        $society['leader_player_name'] = $leader['player_name'];

        //$chatStatus = (int)M('Static_Parameter')->getFuncSwitchStatus('chat');

        //不是本联盟成员,只展示基础信息
        if($playerSocietyInfo['society_id'] != $societyId){
            $result = array(
                'is_leader'    => 0,
                //'is_chat'      => $chatStatus,
                'society_info' => $society,
            );
            return $result;
        }

        $now = tt_time();
        $maxLevel = Static_Data::getSocietyMaxLevelInfo();
        $nextLevel = $society['level'] < $maxLevel['level']?$society['level']+1:$society['level'];
        $next =  Static_Data::getSocietyLevelInfo($nextLevel);
        $society['next_level'] = $next;

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取身份
        $isLeader = $this->getLeaderType($society);
        //会长才能看到的信息
        if($isLeader){
            //有效期内的申请数量
            $applyList = $this->redis->getSocietyApplyList($societyId, 0 , $now);
            $society['apply_num'] = count($applyList);
        }

        //是否触发继承盟主
        $isTriggerInheritLeader = 0;
        if ($this->uid != $society['leader']){
            $todayTime = tt_time();
            $checkTime = $todayTime - 86400 * $paraArr['offline_day'];
            if($leader['login_time'] <= $checkTime){
                //获取联盟继承玩家提示时间
                $inheritHintTime = $this->redis->getSocietyInheritHintPlayerScore($this->uid, $societyId);
                if (empty($inheritHintTime)){
                    $isTriggerInheritLeader = 1;
                    //设置联盟继承玩家提示列表
                    $this->redis->setSocietyInheritHintList($this->uid, $societyId, tt_time());
                }
            }
        }

        $societyData = array(
            'id'                 => $society['id'],
            'name'               => $society['name'],
            'ability'            => $society['ability'],
            'ability_rank'       => $society['ability_rank'],
            'exp'                => $society['exp'],
            'image_list'         => $society['image_list'],
            'leader'             => $society['leader'],
            'leader_player_name' => $society['leader_player_name'],
            'level'              => $society['level'],
            'slogan'             => $society['slogan'],
            'manifesto'          => $society['manifesto'] ?? '',
            'num'                => $society['num'],
            'max_num'            => $society['max_num'],
            'next_level'         => $society['next_level'],
            'honor_champion'         => $society['honor_champion'],
            'honor_league'         => $society['honor_league'],
            'honor_development'         => $society['honor_development'],
        );

        //获取公会战状态
        $societyGvgStatus = M('User_SocietyGvg')->getSocietyGvgStatus();

        $result = array(
            'is_leader'         => $isLeader,
            'society_info'      => $societyData,
            'is_inherit_leader' => $isTriggerInheritLeader,
            'society_boss_able' => M('User_SocietyBoss')->isAble($societyId),
            'society_gvg_info' => ['status' => $societyGvgStatus],
        );

        return $result;
    }

    /**
     * @desc 申请继承盟主
     * @return array|bool
     * @throws Exception
     */
    public function applyInherit(){
        $this->addLock();

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $leader = Redis('Player')->getPlayerById($society['leader'], ['player_name', 'login_time']);

        //是否可以继承盟主
        $todayTime = tt_time();
        $checkTime = $todayTime - 86400 * $paraArr['offline_day'];
        if($leader['login_time'] > $checkTime){
            E(Constant_Status::SOCIETY_INHERIT_LEADER_ERROR);
        }

        //是否已经申请过继承
        $applyTime = $this->redis->getSocietyApplyInheritPlayerScore($this->uid, $societyId);
        if(!empty($applyTime)){
            E(Constant_Status::SOCIETY_INHERIT_ALREADY_APPLY);
        }

        $now = tt_time();
        //设置联盟申请继承玩家列表
        $this->redis->setSocietyApplyInheritList($this->uid, $societyId, $now);

        //设置联盟继承列表(脚本)
        $inheritCalmEndTime = $this->redis->getSocietyInheritScore($societyId);
        if (empty($inheritCalmEndTime)){
            $this->redis->setSocietyInheritList($societyId, $now + $paraArr['inherit_calm_second']);
        }

        return true;
    }

    /**
     * @desc 获取联盟成员列表
     * @return array
     * @throws Exception
     */
    public function memberList($fromBoss = 0){
        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //所有玩家列表
        $idList = $this->redis->getSocietyPlayerList($societyId);

        //当前登陆玩家信息
        $currPlayerInfo = array();
        $memberList = array();
        $totalAbility = 0 ;
        foreach($idList as $id){
            //获取玩家联盟信息
            $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($id);

            if(!$playerSocietyInfo || $playerSocietyInfo['state'] != self::STATE_NORMAL){
                continue;
            }
            $playerSocietyInfo['ability'] = !empty($playerSocietyInfo['ability']) ? $playerSocietyInfo['ability'] : 0;

            $playerInfo              = $this->getPlayerInfo($playerSocietyInfo['player_id'], $playerSocietyInfo['ability']);
            $playerInfo['is_leader'] = $this->getLeaderType($society, $playerSocietyInfo['player_id']);

            //7日贡献
            $playerInfo['society_exp'] = $this->_getPlayerSevenDayExp($playerSocietyInfo['player_id'], $societyId);

            //获取最后登陆时间
            $player = Redis('Player')->getPlayerById($playerSocietyInfo['player_id'], array('login_time'));
            $playerInfo['last_login_time'] = $player['login_time'];
            $playerInfo['join_time'] = $playerSocietyInfo['create_time'];

            //公会boss
            if($fromBoss){
                $playerSocietyLineupId =  M('User_Lineup')->getLineupIdByType($playerSocietyInfo['player_id'], Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
                //阵容不存在
                if(empty($playerSocietyLineupId)){
                    continue;
                }
                $societyLineupInfo = Redis('Lineup')->getLineupInfo($playerSocietyLineupId, ['type', 'player_id', 'max_ability', 'ability']);
                $playerInfo['ability'] = $playerSocietyInfo['ability'] = $societyLineupInfo['ability'];
                //称号
                $playerInfo['titles'] = M('User_Title')->getTitleBattleList($playerSocietyInfo['player_id'])['position'];
            }

            $memberList[] = $playerInfo;
            $totalAbility += $playerInfo['ability'];

            //当前登陆玩家信息
            if ($this->uid == $playerSocietyInfo['player_id']){
                $currPlayerInfo = $playerInfo;
            }
        }

        //战力不一致 , 再次更新
        if($totalAbility != $society['ability']){
            //设置联盟信息
            $this->redis->setSocietyInfo($societyId, array('ability' => $totalAbility));
            //更新联盟战力排名
            $this->updateSocietyAbilityList($societyId, $totalAbility, $society['create_time'], $this->serverId);
        }

        //继承时间
        $inheritCalmEndTime = $playerApplyInheritTime = 0;
        if ($society['leader'] != $this->uid){
            //设置联盟继承列表(脚本)
            $inheritCalmEndTime = (int)$this->redis->getSocietyInheritScore($societyId);

            //是否已经申请过继承
            $playerApplyInheritTime = (int)$this->redis->getSocietyApplyInheritPlayerScore($this->uid, $societyId);
        }

        $currPlayerInfo['apply_inherit_time'] = $playerApplyInheritTime;

        $leader = Redis('Player')->getPlayerById($society['leader'], ['player_name', 'login_time']);
        //是否触发继承盟主
        $isTriggerInheritLeader = 0;
        if ($this->uid != $society['leader']){
            $todayTime = tt_time();
            $checkTime = $todayTime - 86400 * $paraArr['offline_day'];
            if($leader['login_time'] <= $checkTime){
                $isTriggerInheritLeader = 1;
            }
        }

        //排序（盟主、副盟主、战力高、加入时间）
        array_multisort(array_column($memberList, 'is_leader'), SORT_DESC, array_column($memberList, 'ability'), SORT_DESC, array_column($memberList, 'join_time'), SORT_ASC, $memberList);

        //已拥有的副盟主数量
        $hasSubLeaderNum = 0;
        if(!empty($society['sub_leader_1'])){
            $hasSubLeaderNum += 1;
        }
        if(!empty($society['sub_leader_2'])){
            $hasSubLeaderNum += 1;
        }

        //副盟主是否还有空位
        $societyLevel = Static_Data::getSocietyLevelInfo($society['level']);
        //剩余可设置副盟主数量
        $surplusLeaderNum = $societyLevel['sub_leader_num'] - $hasSubLeaderNum;
        $surplusLeaderNum = $surplusLeaderNum > 0 ? $surplusLeaderNum : 0;

        $result = array(
            'list'              => $memberList,
            'curr_player_info'  => $currPlayerInfo,
            'society_info'      => array('name' => $society['name'], 'inherit_calm_end_time' => $inheritCalmEndTime, 'is_inherit_leader' => $isTriggerInheritLeader, 'surplus_sub_leader_num' => $surplusLeaderNum),
        );

        return $result;
    }

    /**
     * @desc 联盟申请加入列表
     * @return array
     * @throws Exception
     */
    public function applyList(){
        $now = tt_time();

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //不是会长, 不能操作
        $isLeader = $this->getLeaderType($society);
        if(!$isLeader){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);

        //按申请时间正序展示
        $list = array();

        //获取联盟申请所有列表
        $applyList = $this->redis->getSocietyApplyAllList($societyId);
        if($applyList){
            foreach($applyList as $uid =>$applyTime){

                $playerInfo = $this->getPlayerInfo($uid);
                $playerInfo['apply_time'] = $applyTime;
                $list[] = $playerInfo;

                if(count($list) >= $paraArr['society_max_apply_num']){
                    break;
                }
            }
        }

        //更新最近一次查看申请列表时间
        $this->setSociety(array('check_apply_time' => $now) , $societyId);

        //玩家最后一次查看时间
        Redis('Flag')->setPlayerFlagTime($this->uid, ['society_apply' => $now], $this->playerExpireTime);

        //触发红点
        M('User_Flag')->triggerFlag($this->uid, 'society');

        $result = array(
            'list'         => $list,
            'apply_num'    => count($list),
            'society_info' => array('verify_type' => $society['verify_type'])
        );

        return $result;
    }

    /**
     * @desc 处理玩家申请列表
     * @param $userCode
     * @param int $isJoin
     * @return array|bool|int
     * @throws Exception
     */
    public function dealApply($userCode, $isJoin = 0){
        $this->addLock();

        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中 && 不在白名单内
        if ($noticeStop["state"] == 1) { // 停服状态
            E(Constant_Status::PARAM_ERROR);
        }

        $now = tt_time();

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $applyUid = Redis('Player')->getPlayerIdByCode($userCode);
        if(empty($applyUid)){
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $isLeader = $this->getLeaderType($society);
        //不是会长, 不能操作
        if(!$isLeader){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        //人数已满
        if(!empty($isJoin) && $society['num'] >= $society['max_num']){
            E(Constant_Status::SOCIETY_USER_FULL);
        }

        //查无申请记录
        $applyTime = $this->redis->getSocietyApplyPlayerScore($applyUid, $societyId);
        if(!$applyTime){
            E(Constant_Status::SOCIETY_WITHOUT_APPLY_INFO);
        }

        //获取申请玩家联盟主表信息
        $applyPlayerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($applyUid);
        $lastQuitTime = !empty($applyPlayerSocietyMasterInfo['last_quit_time']) ? $applyPlayerSocietyMasterInfo['last_quit_time'] : 0;

        //已加入其他联盟
        if(!empty($isJoin) && isset($applyPlayerSocietyMasterInfo['player_society_id']) && $applyPlayerSocietyMasterInfo['player_society_id']){
            E(Constant_Status::SOCIETY_PLAYER_HAS_JOIN_CANNOT_JOIN);
        }

        $lastId = 0;
        if(!empty($isJoin) && !empty($applyPlayerSocietyMasterInfo['last_player_society_id'])){
            $lastId = $applyPlayerSocietyMasterInfo['last_player_society_id'];
            //加入联盟时间检测
            if(!$this->_checkJoinSocietyTime($paraArr['quit_cd_hour'], $lastQuitTime)){
                $allowJoinTime = $this->_getCountDownTime($lastQuitTime + $paraArr['quit_cd_hour'] * 3600 - $now);
                M('Common_ErrorResult')->setErrorResult([$paraArr['quit_cd_hour'], $allowJoinTime]);
                E(Constant_Status::SOCIETY_DEAL_APPLY_JOIN_TIME_CD);
            }
        }

        //联盟操作加锁
        if (!$this->addLock(tt_create_rkey(array('SOCIETY_DEAL_APPLY' , $societyId)))){
            E(Constant_Status::PLAYER_LOCKED);
        }

        //是否允许加入
        if($isJoin){
            //单个联盟加锁
            $lockKey = 'society_apply_lock:'.$societyId;
            if (!$this->addLock($lockKey, 2)){
                E(Constant_Status::PLAYER_LOCKED);
            }

            //玩家加入
            $this->joinSociety($applyUid , $society , $lastId);

            //人数已满,其他申请作废
            if($society['num'] + 1 >= $society['max_num']){
                $this->clearSocietyApply($societyId);
            }

            //推送玩家
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, [
                'society_change' => [
                    'society_id'   => $societyId,
                    'society_name' => $society['name']
                ],
            ], [$applyUid]);

        }else{
            //拒绝玩家的申请, 清除相关申请记录
            $this->clearPlayerApply($applyUid , $societyId);
        }


        $result = array(
            'is_join'=>$isJoin,
        );

        return $result;
    }

    /**
     * @desc 处理联盟申请(全部接受或拒绝)
     * @param int $isJoin
     * @return array|bool|int
     * @throws Exception
     */
    public function dealAllApply($isJoin = 0){
        $this->addLock();

        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中 && 不在白名单内
        if ($noticeStop["state"] == 1) { // 停服状态
            E(Constant_Status::PARAM_ERROR);
        }

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $isLeader = $this->getLeaderType($society);
        //不是会长, 不能操作
        if(!$isLeader){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        //获取联盟申请所有列表
        $applyList = $this->redis->getSocietyApplyAllList($societyId);

        if (empty($applyList)){
            E(Constant_Status::SOCIETY_WITHOUT_APPLY_INFO);
        }

        //联盟操作加锁
        if (!$this->addLock(tt_create_rkey(array('SOCIETY_DEAL_APPLY' , $societyId)))){
            E(Constant_Status::PLAYER_LOCKED);
        }

        if($applyList){
            foreach($applyList as $uid =>$applyTime){
                //获取申请玩家联盟主表信息
                $applyPlayerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($uid);

                //已加入其他联盟
                if(isset($applyPlayerSocietyMasterInfo['player_society_id']) && $applyPlayerSocietyMasterInfo['player_society_id']){
                    continue;
                }

                $lastQuitTime = !empty($applyPlayerSocietyMasterInfo['last_quit_time']) ? $applyPlayerSocietyMasterInfo['last_quit_time'] : 0;

                $lastId = 0;
                if(!empty($applyPlayerSocietyMasterInfo['last_player_society_id'])){
                    $lastId = $applyPlayerSocietyMasterInfo['last_player_society_id'];
                    //加入联盟时间检测
                    if(!$this->_checkJoinSocietyTime($paraArr['quit_cd_hour'], $lastQuitTime)){
                        continue;
                    }
                }

                //是否允许加入
                if($isJoin){
                    //人数已满
                    if($society['num'] >= $society['max_num']){
                        continue;
                    }

                    //玩家加入
                    $this->joinSociety($uid , $society , $lastId);


                    //人数已满,其他申请作废
                    if($society['num'] + 1 >= $society['max_num']){
                        $this->clearSocietyApply($societyId);
                    }

                    //推送玩家
                    M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, [
                        'society_change' => [
                            'society_id'   => $societyId,
                            'society_name' => $society['name']
                        ],
                    ], [$uid]);

                    $society['num'] += 1;

                }else{
                    //拒绝玩家的申请, 清除相关申请记录
                    $this->clearPlayerApply($uid , $societyId);
                }
            }
        }

        $result = array(
            'is_full' => ($society['num'] >= $society['max_num']) ? 1 : 0,
        );

        return $result;
    }

    /**
     * @desc 更新联盟公告
     * @param string $slogan
     * @return array|bool
     * @throws Exception
     */
    public function updateSlogan($slogan){
        $this->addLock();

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //违禁词
        M('User_Home')->checkMaskWord(tt_trim($slogan));

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //不是会长, 不能操作
        $isLeader = $this->getLeaderType($society);
        if(!$isLeader){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        $updateArr = array();
        if($slogan && $slogan != $society['slogan']){
            $updateArr['slogan'] = $slogan;
        }

        if(empty($updateArr)){
            E(Constant_Status::SOCIETY_UPDATE_EMPTY);
        }

        $this->setSociety($updateArr ,$societyId);

        //获取操纵者玩家昵称
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['player_name']);

        //添加日志
        $this->addSocietyLogList($societyId, self::LOG_TYPE_UPDATE_SLOGAN, array('player_name' => $playerInfo['player_name']));

        return $updateArr;
    }

    /**
     * 更新联盟宣言
     * @param $manifesto
     * @return array
     * @throws Exception
     */
    public function updateManifesto($manifesto){
        $this->addLock();

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //违禁词
        M('User_Home')->checkMaskWord(tt_trim($manifesto));

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //不是会长, 不能操作
        $isLeader = $this->getLeaderType($society);
        if(!$isLeader){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        $updateArr = array();
        $currentManifesto = $society['manifesto'] ?? '';
        if($manifesto && $manifesto != $currentManifesto){
            $updateArr['manifesto'] = $manifesto;
        }

        if(empty($updateArr)){
            E(Constant_Status::SOCIETY_UPDATE_EMPTY);
        }

        $this->setSociety($updateArr ,$societyId);

        return $updateArr;
    }

    /**
     * @desc 更新联盟图标
     * @param string $imageList
     * @return array|bool
     * @throws Exception
     */
    public function updateIcon($imageList){
        $this->addLock();

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //不是会长, 不能操作
        $isLeader = $this->getLeaderType($society);
        if(!$isLeader){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $updateArr = array();
        $exchangeRes = array();
        if (!empty($society['image_list'])){
            $society['image_list'] = json_decode($society['image_list'], true);
        }
        //图标
        if(!empty($imageList) && $imageList != $society['image_list']){
            //只有会长可以修改图标
            if($society['leader'] != $this->uid){
                E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
            }
            $updateArr['image_list'] = $imageList;

            if(!empty($paraArr['update_icon_cost_num'])){
                $exchange = array();
                tt_cost_to_exchange(array(array($paraArr['update_icon_cost_type'], 0,  $paraArr['update_icon_cost_num'])), $exchange);
                $exchangeRes = M('User_Player')->exchange($exchange);
            }
        }

        if(empty($updateArr)){
            E(Constant_Status::SOCIETY_UPDATE_EMPTY);
        }

        $this->setSociety($updateArr ,$societyId);

        //获取操纵者玩家昵称
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['player_name']);

        //添加日志
        $this->addSocietyLogList($societyId, self::LOG_TYPE_UPDATE_ICON, array('player_name' => $playerInfo['player_name']));

        $result = array(
            'exchange'   => $exchangeRes
        );

        return $result;
    }

    /**
     * @desc 更新加入方式
     * @param string $verifyType
     * @return array|bool
     * @throws Exception
     */
    public function updateVerifyType($verifyType){
        $this->addLock();

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //不是会长, 不能操作
        $isLeader = $this->getLeaderType($society);
        if(!$isLeader){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        $updateArr = array();

        if($verifyType && $verifyType != $society['verify_type']){
            $updateArr['verify_type'] = $verifyType;
        }

        if(empty($updateArr)){
            E(Constant_Status::SOCIETY_UPDATE_EMPTY);
        }

        $this->setSociety($updateArr ,$societyId);

        return $updateArr;
    }

    /**
     * @desc 更新联盟名称
     * @param string $name
     * @return array|bool
     * @throws Exception
     */
    public function updateSocietyName($name){
        $this->addLock();

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //违禁词
        M('User_Home')->checkMaskWord($name);

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //不是会长, 不能操作
        $isLeader = $this->getLeaderType($society);
        if(!$isLeader){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        //名称没有变化
        if ($society['name'] == $name){
            E(Constant_Status::SOCIETY_NAME_NOT_CHANGE);
        }

        //名称是否存在
        $nameExists = $this->redis->getSocietyIdByName($name, $this->serverId);
        if($nameExists){
            E(Constant_Status::SOCIETY_NAME_IS_EXISTS);
        }

        //只有会长可以修改
        if($society['leader'] != $this->uid){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        //联盟名称操作加锁
        if (!$this->addLock(tt_create_rkey(array('SOCIETY_NAME' ,$name)))){
            E(Constant_Status::PLAYER_LOCKED);
        }

        $exchangeRes = array();

        if(!empty($paraArr['update_name_cost_num'])){
            $exchange = array();
            tt_cost_to_exchange(array(array($paraArr['update_name_cost_type'], 0,  $paraArr['update_name_cost_num'])), $exchange);
            $exchangeRes = M('User_Player')->exchange($exchange);
        }

        //更换图标次数
        $updateArr = array('name' => $name);

        //加入联盟名称集合
        $this->redis->setSocietyNameList($name, $societyId, $this->serverId);
        //移除老的集合
        $this->redis->delSocietyNameList($society['name'], $this->serverId);

        $this->setSociety($updateArr ,$societyId);

        //获取操纵者玩家昵称
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['player_name']);

        //添加日志
        $this->addSocietyLogList($societyId, self::LOG_TYPE_UPDATE_SOCIETY_NAME, array('player_name' => $playerInfo['player_name'], 'new_society_name' => $name));

        //获取联盟玩家列表
        $societyPlayerList = $this->redis->getSocietyPlayerList($societyId);
        if(!empty($societyPlayerList)) {
            $playerList = array();
            $playerSocietyList = $this->redis->getPlayerSocietyInfoMore($societyPlayerList, array('player_id'));
            if (!empty($playerSocietyList)){
                foreach ($playerSocietyList as $playerSocietyRow){
                    if (empty($playerSocietyRow['player_id'])){
                        continue;
                    }
                    $playerList[] = $playerSocietyRow['player_id'];
                }

                //推送给联盟成员
                if(!empty($playerList)) {
                    //推送玩家
                    M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, [
                        'society_change' => [
                            'society_id'   => $societyId,
                            'society_name' => $name
                        ],
                    ], $playerList);
                }
            }
        }

        $result = array(
            'exchange'   => $exchangeRes
        );

        return $result;
    }

    /**
     * @desc 玩家主动退出联盟
     * @return int
     * @throws Exception
     */
    public function quitSociety(){
        $this->addLock();

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //盟主,不能退出
        if($society['leader'] == $this->uid){
            //只要还有其他玩家, 会长不能退出
            $list = $this->redis->getSocietyPlayerList($societyId);

            if(count($list) != 1){
                E(Constant_Status::SOCIETY_PLAYER_LEADER_CANNOT_QUIT);
            }

            $playerSocietyId = current($list);

            //获取玩家联盟信息
            $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyId);

            if($playerSocietyInfo['player_id'] != $this->uid){
                E(Constant_Status::SOCIETY_NOT_JOIN_IN);
            }
            //
        }
        $this->signSocietyOut($society , $playerSocietyMasterInfo['player_society_id']);

        //获取玩家昵称
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['player_name']);

        //添加日志
        $this->addSocietyLogList($society['id'], self::LOG_TYPE_QUIT_SOCIETY, array('player_name' => $playerInfo['player_name']));

        return true;
    }

    /**
     * @desc 会长将某个玩家移出联盟
     * @param $userCode
     * @return int
     * @throws Exception
     */
    public function removeSocietyPlayer($userCode){
        $this->addLock();

        $removePlayerId = Redis('Player')->getPlayerIdByCode($userCode);
        if(empty($removePlayerId)){
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        $society = $this->redis->getSocietyInfo($societyId);
        if(!$society || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //不是会长,不能执行此操作
        $isLeader = $this->getLeaderType($society);
        if(!$isLeader){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        //不是本联盟成员
        $removePlayerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($removePlayerId, array('player_society_id'));
        if(empty($removePlayerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $removePlayerSocietyInfo = $this->redis->getPlayerSocietyInfo($removePlayerSocietyMasterInfo['player_society_id']);
        if($removePlayerSocietyInfo['society_id'] != $societyId || $removePlayerSocietyInfo['state'] != self::STATE_NORMAL) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //玩家退出联盟
        $this->signSocietyOut($society , $removePlayerSocietyInfo['id'], $removePlayerId , 1);

        //获取操纵者玩家昵称
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['player_name']);

        //获取被移除的玩家昵称
        $removePlayerInfo = Redis('Player')->getPlayerById($removePlayerId, ['player_name']);

        //添加日志
        $this->addSocietyLogList($society['id'], self::LOG_TYPE_REMOVE_SOCIETY, array('operate_player_name' => $playerInfo['player_name'], 'out_player_name' => $removePlayerInfo['player_name']));

        //推送玩家
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, [
            'society_change' => [
                'society_id'   => 0,
                'society_name' => ''
            ],
        ], [$removePlayerId]);

        return true;
    }

    /**
     * @desc 设置副会长
     * @param $userCode
     * @return array|int
     * @throws Exception
     */
    public function setSubLeader($userCode){
        $this->addLock();

        $subLeaderId = Redis('Player')->getPlayerIdByCode($userCode);
        if(empty($subLeaderId)){
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //不是会长,不能执行此操作
        if($society['leader'] != $this->uid){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        //已拥有的副盟主数量
        $hasSubLeaderNum = 0;
        if(!empty($society['sub_leader_1'])){
            $hasSubLeaderNum += 1;
        }

        if(!empty($society['sub_leader_2'])){
            $hasSubLeaderNum += 1;
        }

        //副盟主是否还有空位
        $societyLevel = Static_Data::getSocietyLevelInfo($society['level']);
        if ($hasSubLeaderNum >= $societyLevel['sub_leader_num']){
            E(Constant_Status::SOCIETY_SUB_LEADER_TWO_POS);
        }

        //设置副会长名额不足,联盟只能设置两名副会长
        $subLeaderNo = 0;
        if(empty($society['sub_leader_1'])){
            $subLeaderNo = 1;
        } else if(empty($society['sub_leader_2'])){
            $subLeaderNo = 2;
        }

        if(empty($subLeaderNo)){
            E(Constant_Status::SOCIETY_SUB_LEADER_TWO_POS);
        }

        //已经是会长 || 副会长
        $isLeader = $this->getLeaderType($society , $subLeaderId);
        if($isLeader){
            E(Constant_Status::SOCIETY_IS_SUB_LEADER);
        }

        //----新会长不是本联盟成员
        //获取玩家联盟主表信息
        $subLeaderPlayerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($subLeaderId);

        //尚未加入联盟
        if(empty($subLeaderPlayerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $subLeaderPlayerSocietyInfo = $this->redis->getPlayerSocietyInfo($subLeaderPlayerSocietyMasterInfo['player_society_id']);
        if($subLeaderPlayerSocietyInfo['society_id'] != $societyId || $subLeaderPlayerSocietyInfo['state'] != self::STATE_NORMAL) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //更新副会长
        $this->setSociety(array('sub_leader_'.$subLeaderNo=>$subLeaderId) , $societyId);

        //更新会员排序
        //更新排序
        $this->updatePlayerSocietyScore($societyId , $subLeaderPlayerSocietyMasterInfo['player_society_id'] , 1);

        //获取操纵者玩家昵称
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['player_name']);

        //副盟主的玩家昵称
        $subLeaderPlayerInfo = Redis('Player')->getPlayerById($subLeaderId, ['player_name']);

        //添加日志
        $this->addSocietyLogList($societyId, self::LOG_TYPE_SET_SUB_LEADER, array('operate_player_name' => $playerInfo['player_name'], 'sub_leader_player_name' => $subLeaderPlayerInfo['player_name']));

        //更新红点
        M('User_Flag')->triggerFlag($subLeaderId, 'society');

        return true;
    }

    /**
     * @desc 取消副盟主
     * @param $userCode
     * @return array|bool
     * @throws Exception
     */
    public function cancelSubLeader($userCode){
        $this->addLock();

        $subLeaderId = Redis('Player')->getPlayerIdByCode($userCode);
        if(empty($subLeaderId)){
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //不是会长,不能执行此操作
        if($society['leader'] != $this->uid){
            E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
        }

        //设置副会长名额不足,联盟只能设置两名副会长
        $num = 0;
        if($society['sub_leader_1'] == $subLeaderId){
            $num =1;
        }else if($society['sub_leader_2'] == $subLeaderId){
            $num =2;
        }

        if(empty($num)){
            E(Constant_Status::SOCIETY_SUB_LEADER_TWO_POS);
        }

        //----新会长不是本联盟成员
        //获取玩家联盟主表信息
        $subLeaderPlayerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($subLeaderId);

        //尚未加入联盟
        if(empty($subLeaderPlayerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $subLeaderPlayerSocietyInfo = $this->redis->getPlayerSocietyInfo($subLeaderPlayerSocietyMasterInfo['player_society_id']);
        if($subLeaderPlayerSocietyInfo['society_id'] != $societyId || $subLeaderPlayerSocietyInfo['state'] != self::STATE_NORMAL) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //更新副会长
        $this->setSociety(array('sub_leader_'.$num=>0) , $societyId);

        //更新会员排序
        $this->updatePlayerSocietyScore($societyId , $subLeaderPlayerSocietyMasterInfo['player_society_id'] , 0);

        //获取操纵者玩家昵称
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['player_name']);

        //副盟主的玩家昵称
        $subLeaderPlayerInfo = Redis('Player')->getPlayerById($subLeaderId, ['player_name']);

        //添加日志
        $this->addSocietyLogList($societyId, self::LOG_TYPE_CANCEL_SUB_LEADER, array('operate_player_name' => $playerInfo['player_name'], 'sub_leader_player_name' => $subLeaderPlayerInfo['player_name']));

        //更新红点
        M('User_Flag')->triggerFlag($subLeaderId, 'society');

        return true;
    }

    /**
     * @desc 转移会长职务给普通会员
     * 如果新会长是副会长 , 副会长职务顺便置为空
     * @param $userCode
     * @param $fromSystem
     * @return array|int
     * @throws Exception
     */
    public function transferLeader($userCode , $fromSystem = 0){
        if (!$fromSystem){
            $this->addLock();
        }

        $newLeaderId = Redis('Player')->getPlayerIdByCode($userCode);
        if(empty($newLeaderId)){
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //不是会长,不能执行此操作
        if($society['leader'] != $this->uid){
            if(!$fromSystem){
                E(Constant_Status::SOCIETY_PLAYER_NOT_LEADER);
            }
        }

        //新旧会长一样
        if($society['leader'] == $newLeaderId){
            E(Constant_Status::SOCIETY_LEADER_IS_NOT_CHANGE);
        }

        //老盟主信息
        $oldPlayerInfo = Redis('Player')->getPlayerById($this->uid , array('player_name'));

        //新盟主信息
        $playerInfo = Redis('Player')->getPlayerById($newLeaderId , array('player_name' ,'login_time'));

        //----新会长不是本联盟成员
        //获取玩家联盟主表信息
        $newLeaderPlayerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($newLeaderId);

        //尚未加入联盟
        if(empty($newLeaderPlayerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $newLeaderPlayerSocietyInfo = $this->redis->getPlayerSocietyInfo($newLeaderPlayerSocietyMasterInfo['player_society_id']);
        if($newLeaderPlayerSocietyInfo['society_id'] != $societyId || $newLeaderPlayerSocietyInfo['state'] != self::STATE_NORMAL) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //原会长联盟主表信息
        $leaderPlayerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($society['leader']);

        $updateArr = array('leader'=>$newLeaderId);
        //如果新盟主原来是副盟主
        if(!empty($society['sub_leader_1']) && $society['sub_leader_1'] == $newLeaderId){
            $updateArr['sub_leader_1'] = 0;
        }else if(!empty($society['sub_leader_2']) && $society['sub_leader_2'] == $newLeaderId){
            $updateArr['sub_leader_2'] = 0;
        }

        //更新会长
        $this->setSociety($updateArr , $societyId);

        //更新会员排序
        $this->updatePlayerSocietyScore($societyId , $leaderPlayerSocietyMasterInfo['player_society_id']);
        $this->updatePlayerSocietyScore($societyId , $newLeaderPlayerSocietyMasterInfo['player_society_id'] , 2);

        //添加日志
        $this->addSocietyLogList($society['id'], self::LOG_TYPE_LEADER_TRANSFER, array('old_leader_player_name' => $oldPlayerInfo['player_name'], 'new_leader_player_name' => $playerInfo['player_name']));

        //更新红点
        M('User_Flag')->triggerFlag($newLeaderId, 'society');
        M('User_Flag')->triggerFlag($this->uid, 'society');

        return true;
    }


    /**
     * @desc 加入联盟时间检测
     * @param $quitCdHour int 退出联盟再加入冻结小时
     * @param $lastQuitTime int 最后退出时间
     * @return int
     */
    private function _checkJoinSocietyTime($quitCdHour, $lastQuitTime=0){
        $isAllowJoin = 1;

        $currTime = tt_time();
        if (!empty($lastQuitTime) && ($lastQuitTime + $quitCdHour * 3600) > $currTime){
            $isAllowJoin = 0;
        }

        return $isAllowJoin;
    }

    /**
     * @desc 今天是否已经交换过一次联盟
     * @param $lastPlayerSocietyId
     * @return int
     */
    /*private function isSwitchSociety($lastPlayerSocietyId){
        $isSwitch = 0;
        $today = date("Ymd");
        if($lastPlayerSocietyId){
            $PlayerSocietyInfo = $this->redis->getPlayerSocietyInfo($lastPlayerSocietyId, array('create_time','last_player_society_id'));
            if(date("Ymd" , $PlayerSocietyInfo['create_time']) == $today && $PlayerSocietyInfo['last_player_society_id']){
                $lastSociety = $this->redis->getPlayerSocietyInfo($PlayerSocietyInfo['last_player_society_id'] , array('create_time'));
                if(date("Ymd" , $lastSociety['create_time']) == $today){
                    $isSwitch = 1;
                }
            }
        }
        return $isSwitch;
    }*/

    /**
     * @desc 保存联盟信息
     * @param $data
     * @param int $id
     * @return int
     */
    public function setSociety($data , $id = 0){
        if(isset($data['image_list']) && $data['image_list']){
            $data['image_list'] = json_encode($data['image_list']);
        }

        if(!$id){
            $id = $this->redis->getSocietyCreateId();
            $data['id'] = $id;
        }

        $this->redis->setSocietyInfo($id, $data);

        return $id;
    }

    /**
     * @desc 玩家加入某个联盟
     * @param $playerId
     * @param $society
     * @param $lastPlayerSocietyId
     * @param $isCreate int 是否为创建
     * @return bool
     * @throws Exception
     */
    public function joinSociety($playerId , $society , $lastPlayerSocietyId, $isCreate=0){
        $currLoginPlayerId = $this->uid;
        $now = tt_time();
        //单个玩家加入锁
        if (!$this->addLock('society_player_join_lock:'.$playerId, 2)){
            E(Constant_Status::PLAYER_LOCKED);
        }

        /** @var Model_User_Lineup $lineupMdl */
        $lineupMdl = M("User_Lineup");

        $ability = 0;
        //根据类型获取玩家阵容ID
        $lineupId = $lineupMdl->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (!empty($lineupId)){
            //获取阵容数据
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
            if (!empty($lineupInfo['ability'])){
                $ability = $lineupInfo['ability'];
            }
        }

        $data = array(
            'player_id'              => $playerId,
            'society_id'             => $society['id'],
            'state'                  => 2,
            'create_time'            => $now,
            'quit_time'              => 0,
            'last_player_society_id' => $lastPlayerSocietyId,
            'ability'                => $ability,
        );
        $newId = $this->setPlayerSociety($data);

        //联盟人数++
        if (empty($isCreate)){
            $this->redis->setSocietyInfo($society['id'], array('num' => 1));
        }

        //清除玩家所有申请记录
        $this->clearPlayerApply($playerId);

        //本联盟玩家列表 ++
        $isLeader = $this->getLeaderType($society , $playerId);

        //更新玩家本联盟排序
        $this->updatePlayerSocietyScore($society['id'] , $newId, $isLeader);

        //更新玩家所在联盟
        $this->redis->setPlayerSocietyMasterInfo($playerId, array('player_society_id'=>$newId));

        if ($society['leader'] != $this->uid){
            //给玩家发送通知消息
            $staticMessage = Static_Data::getMessageById(Constant_Param::MESSAGE_SOCIETY_PLAYER_JOIN_IN);
            if($staticMessage){
                M('User_Message')->setPlayerId($playerId)->createPlayerMessage($staticMessage, array($society['name']));
                //切回为登陆者
                M('User_Player')->setPlayerId($currLoginPlayerId);
            }

            $playerInfo = Redis('Player')->getPlayerById($playerId , array('player_name' ,'login_time'));
            //添加日志
            $this->addSocietyLogList($society['id'], self::LOG_TYPE_JOIN_SOCIETY, array('player_name' => $playerInfo['player_name']));
        }

        //更新联盟战力
        if (empty($isCreate)){
            $this->triggerUpdateSocietyAbility($society['id']);
        }

        //更新红点
        M('User_Flag')->triggerFlag($playerId, 'society');
        return true;
    }

    /**
     * @desc 保存玩家所在联盟
     * @param $data
     * @param int $id
     * @return int
     * @throws Exception
     */
    public function setPlayerSociety($data , $id = 0){
        if(!$id){
            $id = $this->redis->getPlayerSocietyCreateId();
            $data['id'] = $id;
        }

        $this->redis->setPlayerSocietyInfo($id, $data);

        return $id;
    }

    /**
     * @desc 获取身份
     * @param $playerId
     * @param $society
     * @return int
     */
    public function getLeaderType($society , $playerId = 0){
        if(!$playerId){
            $playerId = $this->uid;
        }
        $isLeader = 0;
        if($playerId == $society['leader']){
            $isLeader = 2;
        }else if((!empty($society['sub_leader_1']) && $playerId == $society['sub_leader_1']) || (!empty($society['sub_leader_2']) && $playerId == $society['sub_leader_2'])){
            $isLeader = 1;
        }
        return $isLeader;
    }

    /**
     * @desc 更新玩家本联盟排序
     * @param $societyId
     * @param $playerSocietyId
     * @param int $isLeader
     * @return bool
     */
    public function updatePlayerSocietyScore($societyId , $playerSocietyId , $isLeader = 0){
        $score = $isLeader;

        $this->redis->setSocietyPlayerList($societyId, $playerSocietyId, $score);
        return true;
    }

    /**
     * @desc 更新联盟战力
     * @param $societyId int 联盟ID
     */
    public function triggerUpdateSocietyAbility($societyId){
        $data = array(
            'society_id'  => $societyId
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $societyId, 'updateSocietyAbility', $data);
    }

    /**
     * @desc 更新联盟总战力
     * @param $societyId
     * @return bool
     */
    public function queueUpdateSocietyAbility($societyId){
        /** @var Model_User_Lineup $lineupMdl */
        $lineupMdl = M("User_Lineup");

        $serverId = 0;

        $societyAbility = 0;
        $society = $this->redis->getSocietyInfo($societyId);
        if($society && $society['state']){

            //获取联盟玩家列表
            $list = $this->redis->getSocietyPlayerList($societyId);
            if(!empty($list)){
                foreach($list as $playerSocietyId){
                    $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyId, array('state' , 'player_id', 'ability'));
                    $playerSocietyInfo['ability'] = !empty($playerSocietyInfo['ability']) ? $playerSocietyInfo['ability'] : 0;

                    if($playerSocietyInfo && $playerSocietyInfo['state'] == self::STATE_NORMAL){
                        //根据类型获取玩家阵容ID
                        $lineupId = $lineupMdl->getLineupIdByType($playerSocietyInfo['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON);
                        if (!empty($lineupId)){
                            //获取阵容数据
                            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
                            if (!empty($lineupInfo['ability'])){
                                //联盟总战力
                                $societyAbility += $lineupInfo['ability'];
                            }
                        }else{//玩家数据过期时
                            //联盟总战力
                            $societyAbility += $playerSocietyInfo['ability'];
                        }

                        if (empty($serverId) && !empty($playerSocietyInfo['player_id'])){
                            $playerInfo = Redis('Player')->getPlayerById($playerSocietyInfo['player_id']);
                            $serverId = !empty($playerInfo['server_id']) ? $playerInfo['server_id'] : 0;
                        }
                    }
                }
            }

            //更新联盟共战力
            $this->setSociety(array('ability' => $societyAbility) , $societyId);
            //更新联盟战力排名
            if (!empty($serverId)){
                $this->updateSocietyAbilityList($societyId, $societyAbility, $society['create_time'], $serverId);
            }

            Redis()->commitMulti();
        }

        return true;
    }

    /**
     * @desc 更新联盟战力排名
     * @param $societyId
     * @param $ability
     * @param $createTime
     * @param $serverId
     */
    public function updateSocietyAbilityList($societyId, $ability, $createTime, $serverId){
        $timeScore = tt_rank_decimal($createTime);
        $score = $ability + $timeScore;

        $this->redis->setSocietyAbilityList($societyId, $score, $serverId);
    }

    /**
     * @desc 更新联盟等级排名
     * @param $societyId
     * @param $level
     * @param $createTime
     * @param $serverId
     */
    public function updateSocietyLevelList($societyId, $level, $createTime, $serverId){
        $timeScore = tt_rank_decimal($createTime);
        $score = $level + $timeScore;

        $this->redis->setSocietyLevelList($societyId, $score, $serverId);
    }

    /**
     * @desc 玩家是否已申请加入该联盟
     * @param $playerId
     * @param $societyId
     * @return int
     * @throws Exception
     */
    private function isApply($playerId , $societyId){

        $applyTime = $this->redis->getPlayerSocietyApplyScore($playerId, $societyId);
        $applyTime = intval($applyTime);

        //是否已提交申请
        $isApply = 0;
        if($applyTime){
            $isApply = 1;
        }

        return $isApply;
    }

    /**
     * @desc 清除玩家申请记录
     * @param $playerId
     * @param $societyId
     * @return bool
     */
    public function clearPlayerApply($playerId , $societyId = 0){
        if($societyId){
            //删除玩家申请记录
            $this->redis->remPlayerSocietyApplyList($playerId, $societyId);
            //删除联盟申请列表
            $this->redis->remSocietyApplyList($playerId, $societyId);
        }else{
            //清除所有记录
            $applySocietyList = $this->redis->getPlayerSocietyAllApplyList($playerId);
            if(!empty($applySocietyList)){
                foreach($applySocietyList as $applySocietyId){
                    //删除联盟申请列表
                    $this->redis->remSocietyApplyList($playerId, $applySocietyId);
                }
            }
            //删除玩家申请记录列表
            $this->redis->delPlayerSocietyApplyList($playerId);
        }

        return true;
    }

    /**
     * @desc 清除联盟申请记录
     * @param $societyId
     * @param int $playerId
     * @return bool
     */
    public function clearSocietyApply($societyId , $playerId  = 0){
        return true;
        //也许哪天会启用
        if($playerId){
            //删除玩家申请记录
            $this->redis->remPlayerSocietyApplyList($playerId, $societyId);
            //删除联盟申请列表
            $this->redis->remSocietyApplyList($playerId, $societyId);
        }else{//清除联盟所有玩家申请记录

            //获取联盟申请所有列表
            $applySocietyList = $this->redis->getSocietyApplyAllList($societyId);
            if($applySocietyList){
                foreach($applySocietyList as $uid){
                    //删除玩家申请记录
                    $this->redis->remPlayerSocietyApplyList($uid, $societyId);
                }
            }
            $this->redis->delSocietyApplyList($societyId);
        }
        return true;
    }

    /**
     * @desc 获取玩家所在联盟ID
     * @param int $playerId
     * @return int
     */
    public function getPlayerSocietyId($playerId = 0){
        $societyId = 0;
        if(!$playerId){
            $playerId = $this->uid;
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($playerId);

        if(!empty($playerSocietyMasterInfo['player_society_id'])){
            $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id'], array('state', 'society_id'));
            if($playerSocietyInfo['state'] && $playerSocietyInfo['state'] == self::STATE_NORMAL){
                $societyId = $playerSocietyInfo['society_id'];
            }
        }
        return $societyId;
    }

    /**
     * @desc 公公申请数量是否已满
     * @param $societyId
     * @param int $addApplyNum
     * @param null $paraArr
     * @return int
     * @throws Exception
     */
    public function isApplyFull($societyId , $addApplyNum = 0 ,$paraArr =null){
        $now = tt_time();
        if(empty($paraArr)){
            $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);
        }

        $applyList = $this->redis->getSocietyApplyList($societyId, 0 , $now);

        $applyCount = count($applyList);
        if($addApplyNum){
            $applyCount += $addApplyNum;
        }
        $isApplyFull = $applyCount >= $paraArr['society_max_apply_num']?1:0;
        return $isApplyFull;
    }

    /**
     * @desc 获取玩家基础信息
     * @param int $playerId
     * @param $ability int 存在联盟成员上的战力(玩家数据过期使用)
     * @return mixed
     */
    private function getPlayerInfo($playerId = 0, $ability=0){
        if(!$playerId){
            $playerId = $this->uid;
        }

        $playerInfo = Redis('Player')->getPlayerById($playerId, ['player_name', 'image', 'level', 'online_time', 'team_id', 'user_code', 'channel']);

        /** @var Model_User_Lineup $lineupMdl */
        $lineupMdl = M("User_Lineup");

        $playerInfo['ability'] = 0;
        //根据类型获取玩家阵容ID
        $lineupId = $lineupMdl->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
        if (!empty($lineupId)){
            //获取阵容数据
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
            $playerInfo['ability'] = !empty($lineupInfo['ability']) ? $lineupInfo['ability'] : 0;
        }else{
            $playerInfo['ability'] = $ability;
        }

        if (!empty($playerInfo['online_time'])){
            //心跳每2分钟一次,所以这里+5分钟
            $playerInfo['online_time'] += 300;
        }

        //段位
        $playerInfo['season_level'] = M('User_Season')->getLevel($playerId);

        if($playerInfo['channel'] == 'linking'){
            $playerInfo['image'] = '';
        }

        return $playerInfo;
    }

    /**
     * @desc 单个玩家退出联盟
     * @param $society
     * @param $playerSocietyId
     * @param $playerId
     * @param int $state:0=主动退出 1=被移出 3=系统解散联盟
     * @return bool
     * @throws Exception
     */
    public function signSocietyOut($society , $playerSocietyId , $playerId = 0 , $state = 0){
        //退出联盟并发锁
        $lockKey = tt_create_rkey(array('QUIT_SOCIETY_LOCK' , $society['id']));
        if (!$this->addLock($lockKey)){
            E(Constant_Status::PLAYER_LOCKED);
        }

        //当前登陆玩家id
        $currLoginPlayerId = $this->uid;

        $societyId = $society['id'];
        if(!$playerId){
            $playerId = $this->uid;
        }

        if ($playerId != $this->uid){
            $lockKey = tt_create_rkey(array(Model_Redis_Player::TABLE_LOCK, $playerId));
            if (!$this->addLock($lockKey)){
                E(Constant_Status::PLAYER_LOCKED);
            }
        }

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $now = tt_time();
        $updateArr = array(
            'state'     => $state,
            'quit_time' => $now,
        );
        //保存玩家所在联盟
        $this->setPlayerSociety($updateArr , $playerSocietyId);

        //删除玩家联盟信息
        $this->redis->delPlayerSocietyInfo($playerSocietyId);

        //联盟人数--
        $updateSocietyData = array('num' => -1);

        if(empty($society['sub_leader_1'])){
            $society['sub_leader_1'] = 0;
        }

        if(empty($society['sub_leader_2'])){
            $society['sub_leader_2'] = 0;
        }

        //如果是副盟主，则需要解除职位
        if($society['sub_leader_1'] == $playerId) {
            $updateSocietyData['sub_leader_1'] = 0;
        } else if($society['sub_leader_2'] == $playerId) {
            $updateSocietyData['sub_leader_2'] = 0;
        }

        //设置联盟信息
        $this->redis->setSocietyInfo($societyId, $updateSocietyData);

        //本联盟玩家列表 --
        $this->redis->remSocietyPlayerList($societyId, $playerSocietyId);

        //更新玩家当前联盟为空, 上一个联盟
        $this->redis->setPlayerSocietyMasterInfo($playerId, array('player_society_id' => 0, 'last_player_society_id' => $playerSocietyId, 'last_quit_time' => $now));

        //近7日贡献清零(联盟经验)
        $this->_delPlayerSevenDayExp($playerId, $societyId);

        //公会BOSS单日记录清除
        $today = date("Ymd");
        Redis("SocietyBoss")->remPlayerSocietyBossDayScore($playerId, $today, $societyId);

        //移除玩家每日打造排行榜列表
        $day = date('Ymd');
        $this->redis->remPlayerSocietyForgeDayRankList($societyId, $day, $playerId);
        //打造度、消耗打造券数量
        $this->redis->setPlayerSocietyForgeDayInfo($playerId, $day, array('forge_exp' => 0, 'cost_forge_ticket_num' => 0), self::SOCIETY_FORGE_EXPIRE);

        //会长退出 , 解散联盟
        $isDismiss = false;
        if($society['leader'] == $playerId){
            $this->dismissSociety($societyId , $society['name']);
            $message = Static_Data::getMessageById(Constant_Param::MESSAGE_SOCIETY_DISMISS);
            if($message){
                //给玩家发送通知消息
                M('User_Message')->createPlayerMessage($message, array($society['name']));
            }
            $isDismiss = true;
        }else{
            //玩家退出联盟清除联盟玩家战力排序列表
            $this->triggerUpdateSocietyAbility($societyId);
        }

        //退出联盟小队
        M('User_SocietyGvg')->societyOut($societyId, $playerId, $isDismiss);

        //************************这里会setPlayerId谨慎加代码**********************
        //被移出
        if($state == 1){
            $message = Static_Data::getMessageById(Constant_Param::MESSAGE_SOCIETY_REMOVE_PLAYER);
            if($message){
                //给玩家发送通知消息
                M('User_Message')->setPlayerId($playerId)->createPlayerMessage($message, array($society['name']));
            }
        }

        //贡献度保留70%
        if (!empty($paraArr['quit_society_contribute_deduct'])){
            //剩余金币数量
            $playerResource = M("User_Resource")->getAllResource(array('society_contribute'));
            if (!empty($playerResource['society_contribute'])){
                $deductNum = intval(bcmul($playerResource['society_contribute'], $paraArr['quit_society_contribute_deduct']));
                if ($deductNum > 0){
                    //扣除玩家资源
                    $exchange = array();
                    tt_cost_to_exchange(array(array(Constant_Param::RESOURCE_TYPE_SOCIETY_CONTRIBUTE , 0 , $deductNum)), $exchange);
                    M('User_Player')->setPlayerId($playerId)->exchange($exchange, 1);
                }
            }
        }

        //更新红点
        M('User_Flag')->triggerFlag($playerId, 'society');

        //切回为登陆者
        M('User_Player')->setPlayerId($currLoginPlayerId);
        //************************end*******************************************

        return true;
    }

    /**
     * @desc 会长退出,解散联盟
     * @param $societyId
     * @param $name
     * @return bool
     * @throws Exception
     */
    public function dismissSociety($societyId , $name){
        $updateArr = array(
            'num'          => 0,
            'state'        => 0,
            'ability'      => 0,
            'sub_leader_1' => 0,
            'sub_leader_2' => 0,
            'dismiss_time' => tt_time(),
        );

        $this->setSociety($updateArr , $societyId);

        //移出名称列表
        $this->redis->delSocietyNameList($name, $this->serverId);

        //联盟成员列表清空
        $this->redis->delSocietyPlayerList($societyId);

        //联盟申请玩家列表
        $this->redis->delSocietyApplyList($societyId);

        //日志
        $this->redis->delSocietyLogList($societyId);

        //移除联盟战力列表
        $this->redis->remSocietyAbilityList($societyId, $this->serverId);

        //移除联盟等级列表
        $this->redis->remSocietyLevelList($societyId, $this->serverId);

        //删除联盟
        $this->redis->delSocietyInfo($societyId);

        //删除聊天列表
        Redis('Chat')->delChatList(Model_User_Chat::TYPE_SOCIETY, $societyId);

        //下架联盟租借市场卡牌
        Redis('Lease')->triggerDismissSocietyMarket($societyId, $this->serverId);

        return true;
    }

    /**
     * @desc 脚本选盟主继承人
     */
    public function cronChooseSocietyInherit(){
        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);

        $now = tt_time();
        //$startTime = $now - $paraArr['inherit_calm_second'];
        $startTime = 0;

        //获取联盟继承列表
        $list = $this->redis->getSocietyInheritList($startTime, $now);
        if(!empty($list)){
            foreach($list as $societyId){
                //选盟主继承人
                $this->triggerChooseSocietyInherit($societyId);

                Redis()->commitMulti();
            }
        }
        return true;
    }

    /**
     * @desc 选盟主继承人
     * @param $societyId int 联盟ID
     */
    public function triggerChooseSocietyInherit($societyId){
        $data = array(
            'society_id'  => $societyId
        );

        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $societyId, 'chooseSocietyInherit', $data);
    }

    /**
     * @desc 选盟主继承人
     * @param $societyId
     * @return bool
     * @throws Exception
     */
    public function queueChooseSocietyInherit($societyId){
        //选盟主继承人并发锁
        if (!$this->addLock(tt_create_rkey(array('SOCIETY_CHOOSE_SOCIETY_INHERIT_LOCK' , $societyId)))){
            return false;
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            return false;
        }

        $leader = Redis('Player')->getPlayerById($society['leader'], ['player_name', 'login_time']);

        //获取参数
        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);

        //是否可以继承盟主
        $todayTime = tt_time();
        $checkTime = $todayTime - 86400 * $paraArr['offline_day'];
        if($leader['login_time'] > $checkTime){
            return false;
        }

        //获取申请人列表
        $playerIdList = $this->redis->getSocietyInheritApplyAllList($societyId);

        /** @var Model_User_Lineup $lineupMdl */
        $lineupMdl = M("User_Lineup");

        $list = array();

        if (!empty($playerIdList)){
            foreach ($playerIdList as $playerId){
                //获取玩家联盟主表信息
                $newLeaderPlayerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($playerId);
                //尚未加入联盟
                if(empty($newLeaderPlayerSocietyMasterInfo['player_society_id'])){
                    continue;
                }
                //获取玩家联盟信息
                $newLeaderPlayerSocietyInfo = $this->redis->getPlayerSocietyInfo($newLeaderPlayerSocietyMasterInfo['player_society_id']);
                if($newLeaderPlayerSocietyInfo['society_id'] != $societyId || $newLeaderPlayerSocietyInfo['state'] != self::STATE_NORMAL) {
                    continue;
                }

                $ability = 0;
                //根据类型获取玩家阵容ID
                $lineupId = $lineupMdl->getLineupIdByType($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);
                if (!empty($lineupId)){
                    //获取阵容数据
                    $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
                    if (!empty($lineupInfo['ability'])){
                        $ability = $lineupInfo['ability'];
                    }
                }

                $createTime = 0;
                //获取玩家联盟主表信息
                $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($playerId);

                if(!empty($playerSocietyMasterInfo['player_society_id'])){
                    $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id'], array('create_time'));
                    if (!empty($playerSocietyInfo['create_time'])){
                        $createTime  = $playerSocietyInfo['create_time'];
                    }
                }

                $list[] = array(
                    'is_sub_leader' => in_array($playerId, array($society['sub_leader_1'], $society['sub_leader_2'])) ? 1 : 0,
                    'ability'       => $ability,
                    'create_time'   => $createTime,
                    'player_id'     => $playerId,
                );
            }
        }

        if (!empty($list)){
            //副盟主、战力高、加入时间早
            array_multisort(array_column($list, 'is_sub_leader'), SORT_DESC, array_column($list, 'ability'), SORT_DESC, array_column($list, 'create_time'), SORT_ASC, $list);

            if (!empty($list[0]['player_id'])){
                $this->sysTransferLeader($list[0]['player_id'], $societyId);

                //删除玩家申请继承记录列表
                $this->redis->delSocietyApplyInheritList($societyId);

                //删除联盟继承玩家提示列表
                $this->redis->delSocietyInheritHintList($societyId);

                //删除联盟继承玩家提示邮件列表
                $this->redis->delSocietyInheritHintMessageList($societyId);

                //移除设置联盟继承列表(脚本)
                $this->redis->remSocietyInheritList($societyId);

                //获取新盟主昵称
                $playerInfo = Redis('Player')->getPlayerById($list[0]['player_id'], ['player_name']);
                //添加日志
                $this->addSocietyLogList($societyId, self::LOG_TYPE_LEADER_INHERIT, array('old_leader_player_name' => $leader['player_name'], 'new_leader_player_name' => $playerInfo['player_name']));
            }
        }

        Redis()->commitMulti();

        return true;
    }

    /**
     * @desc 联盟触发(登陆)
     * @param $playerId
     */
    public function triggerLoginSociety($playerId){
        $data = array(
            'player_id'  => $playerId,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'loginSociety', $data);
    }

    /**
     * @desc 触发登陆
     * @param $playerId
     * @return bool
     * @throws Exception
     */
    public function queueLoginSociety($playerId){
        $currLoginPlayerId = $this->uid;
        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($playerId);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            return false;
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //尚未加入联盟
        if(empty($playerSocietyInfo['society_id'])){
            return false;
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($playerSocietyInfo['society_id']);
        if(empty($society) || empty($society['state'])){
            return false;
        }

        $now = tt_time();

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);

        //盟主
        if ($society['leader'] == $playerId){
            $inheritCalmEndTime = $this->redis->getSocietyInheritScore($society['id']);
            //继承者触发冷静期之前登陆可以取消本次继承
            if (!empty($inheritCalmEndTime) && $now <= $inheritCalmEndTime){
                //删除玩家申请继承记录列表
                $this->redis->delSocietyApplyInheritList($society['id']);

                //删除联盟继承玩家提示列表
                $this->redis->delSocietyInheritHintList($society['id']);

                //删除联盟继承玩家提示邮件列表
                $this->redis->delSocietyInheritHintMessageList($society['id']);

                //移除设置联盟继承列表(脚本)
                $this->redis->remSocietyInheritList($society['id']);
            }
        }else{
            $leader = Redis('Player')->getPlayerById($society['leader'], ['player_name', 'login_time']);

            //是否触发继承盟主邮件
            $todayTime = tt_time();
            $checkTime = $todayTime - 86400 * $paraArr['offline_day'];
            if($leader['login_time'] <= $checkTime){
                //获取联盟继承玩家提示邮件时间
                $inheritHintMessageTime = $this->redis->getSocietyInheritHintMessagePlayerScore($playerId, $society['id']);
                if (empty($inheritHintMessageTime)){
                    //设置联盟继承玩家提示邮件列表
                    $this->redis->setSocietyInheritHintMessageList($playerId, $society['id'], tt_time());

                    //给联盟成员发送通知消息
                    $message = Static_Data::getMessageById(Constant_Param::MESSAGE_SOCIETY_INHERIT_HINT);
                    if($message){
                        $idList = $this->redis->getSocietyPlayerList($society['id']);
                        foreach($idList as $id){
                            $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($id);
                            if (!empty($playerSocietyInfo['player_id']) && $playerSocietyInfo['player_id'] != $society['leader']){
                                M('User_Message')->setPlayerId($playerSocietyInfo['player_id'])->createPlayerMessage($message, array($leader['player_name'] , $paraArr['offline_day']));
                            }
                        }
                    }
                }
            }
        }

        //切回为登陆者
        M('User_Player')->setPlayerId($currLoginPlayerId);

        Redis()->commitMulti();
    }

    /**
     * 增加联盟日志
     * @param $societyId
     * @param $logType
     * @param $params
     * @return bool
     */
    public function addSocietyLogList($societyId , $logType , $params){
        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中
        if ($noticeStop["state"] == 1) { // 停服状态
            return true;
        }

        $time =  tt_time();

        $societyLogId = $this->redis->getSocietyLogCreateId();

        $data = array('type' => $logType, 'society_id' => $societyId, 'content' => json_encode($params), 'create_time' => $time);
        //10天有效期
        $this->redis->setSocietyLogInfo($societyLogId, $data, 864000);

        //设置联盟日志列表
        $this->redis->addSocietyLogList($societyId, $societyLogId, $time);

        return true;
    }

    /**
     * @desc 获取联盟日志列表
     * @param $offset
     * @param $limit
     * @return array
     * @throws Exception
     */
    public function getLogList($offset, $limit){
        if ($limit >= self::SOCIETY_LOG_LIMIT_NUM){
            $limit = self::SOCIETY_LOG_LIMIT_NUM;
        }

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($this->uid);

        //尚未加入联盟
        if(empty($playerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);

        //已经退出联盟
        if($playerSocietyInfo['quit_time'] || empty($playerSocietyInfo['society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $societyId = $playerSocietyInfo['society_id'];

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $societyLogList = $this->redis->getSocietyLogList($societyId, $offset, $offset + $limit - 1);

        $list = array();

        if(!empty($societyLogList)){
            foreach($societyLogList as $societyLogId){
                $societyLogInfo = $this->redis->getSocietyLogInfo($societyLogId);
                if (!empty($societyLogInfo['content'])){
                    $societyLogInfo['content'] = json_decode($societyLogInfo['content'], true);
                    $list[] = $societyLogInfo;
                }
            }
        }

        $isLastPage = (count($list) < $limit) ? 1 : 0;

        return array(
            'list'         => $list,
            'offset'       => $offset + $limit,
            'is_last_page' => $isLastPage,
        );
    }

    /**
     * @desc 联盟聊天发言
     * @param string $message
     * @return array|int
     * @throws Exception
     */
    public function chatSpeak($message) {
        $this->addLock();
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SOCIETY_CHAT)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }
        $data = $this->societyChatSpeak($message);
        return $data;
    }

    /**
     * 公会赛事分享
     * @param $matchId
     * @param $extraInfo
     * @return array
     * @throws Exception
     */
    public function chatShare($matchId, $extraInfo = []) {
        $message = json_encode(M('User_Season')->showMatchInfo($matchId, $extraInfo));
        $data = $this->societyChatSpeak($message, Constant_Param::CHAT_MESSAGE_TYPE_MATCH_SHARE);
        return $data;
    }

    /**
     * @desc 联盟聊天队列执行
     * @param $type
     * @param $typeId
     * @param $playerId
     * @param $messageType
     * @param $message
     * @param $time
     * @param $speakPlayerInfo
     * @return bool
     * @throws Exception
     */
    public function queueSocietyChatSpeak($type, $typeId, $playerId, $messageType, $message, $time, $speakPlayerInfo) {
        $societyId = $typeId;

        //获取联盟玩家列表
        $societyPlayerList = $this->redis->getSocietyPlayerList($societyId);
        if(empty($societyPlayerList)) {
            return false;
        }

        $playerList = array();
        $playerSocietyList = $this->redis->getPlayerSocietyInfoMore($societyPlayerList, array('player_id'));
        if (!empty($playerSocietyList)){
            foreach ($playerSocietyList as $playerSocietyRow){
                if (empty($playerSocietyRow['player_id'])){
                    continue;
                }
                if ($messageType == Constant_Param::CHAT_MESSAGE_TYPE_TEXT && $playerSocietyRow['player_id'] == $playerId) {
                    //排除发言人(文字聊天)
                    continue;
                }

                $playerList[] = $playerSocietyRow['player_id'];
            }
        }

        /** @var Model_User_Chat $chatMdl */
        $chatMdl = M("User_Chat");

        //添加聊天信息
        $chatMdl->addChat($type, $typeId, $playerId, $messageType, $message, $time, array());

        //推送给联盟成员
        if(!empty($playerList)) {
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, [
                'society_chat' => [
                    'type'              => $type,
                    'type_id'           => $societyId,
                    'player_id'         => $playerId,
                    'message_type'      => (int)$messageType,
                    'message'           => (string)$message,
                    'time'              => $time,
                    'speak_player_info' => $speakPlayerInfo,
                ],
            ], $playerList);
        }

        Redis()->commitMulti();

        return true;
    }

    /**
     * @desc 联盟聊天首页
     * @param $offset
     * @param $limit
     * @return array|int
     * @throws Exception
     */
    public function chatList($offset, $limit) {
        if ($limit >= self::SOCIETY_CHAT_LIMIT_NUM){
            $limit = self::SOCIETY_CHAT_LIMIT_NUM;
        }

        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        /** @var Model_User_Chat $chatMdl */
        $chatMdl = M("User_Chat");

        $chatList = $chatMdl->getChatList(Model_User_Chat::TYPE_SOCIETY, $societyId, $offset, $limit);

        //改为读取
        if (!empty($chatList)){
            foreach ($chatList as &$chatRow){
                if (empty($speakPlayerList[$chatRow['player_id']])){
                    $speakPlayerList[$chatRow['player_id']] = $chatRow['speak_player_info'] = $this->getSpeakPlayerInfo($chatRow['player_id'], $society);
                }else{
                    $chatRow['speak_player_info'] = $speakPlayerList[$chatRow['player_id']];
                }
                unset($chatRow['player_id']);
            }
        }

        $isLastPage = (count($chatList) < $limit) ? 1 : 0;

        return array(
            'list'         => $chatList,
            'offset'       => $offset + $limit,
            'is_last_page' => $isLastPage,
        );
    }

    /**
     * @desc 获取发言玩家基础信息
     * @param $playerId int
     * @param $society  array
     * @return mixed
     */
    private function getSpeakPlayerInfo($playerId, $society=array()){

        $playerInfo = Redis('Player')->getPlayerById($playerId, ['player_name', 'image', 'team_id', 'user_code']);

        $playerInfo['leader_type'] = $this->getLeaderType($society, $playerId);

        //段位
        $playerInfo['season_level'] = M('User_Season')->getLevel($playerId);

        return $playerInfo;
    }

    /**
     * @desc 获取联盟签到列表
     * @param $isReturnFlag int 是否返回红点
     * @return array|int
     * @throws Exception
     */
    public function getSignList($isReturnFlag=0) {
        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $day = date('Ymd');
        //联盟活跃度
        $societySignInfo = $this->redis->getSocietySignInfo($societyId, $day);
        $societySignInfo['active'] = !empty($societySignInfo['active']) ? $societySignInfo['active'] : 0;

        //活跃任务列表
        $taskList = array();
        //获取联盟签到任务列表
        $staticSocietySignTaskList = Static_Data::getSocietySignTaskList();
        if (!empty($staticSocietySignTaskList)){
            foreach ($staticSocietySignTaskList as $staticSocietySignTaskRow){
                $staticSocietySignTaskInfo = Static_Data::getSocietySignTaskInfo($staticSocietySignTaskRow['id']);

                $staticSocietySignTaskInfo['reward_list'] = array();

                if (!empty($staticSocietySignTaskInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSocietySignTaskInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $staticSocietySignTaskInfo['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                //是否已领取
                $playerSocietySignTaskRewardInfo = $this->redis->getPlayerSocietySignTaskRewardInfo($this->uid, $staticSocietySignTaskInfo['id'], $day);
                $staticSocietySignTaskInfo['player_reward_time'] = !empty($playerSocietySignTaskRewardInfo['reward_time']) ? $playerSocietySignTaskRewardInfo['reward_time'] : 0;

                //可领取活跃度任务
                if (!empty($isReturnFlag) && empty($staticSocietySignTaskInfo['player_reward_time']) && $societySignInfo['active'] >= $staticSocietySignTaskInfo['active']){
                    return 1;
                }

                $taskList[] = array(
                    'task_id'            => $staticSocietySignTaskInfo['id'],
                    'reward_list'        => $staticSocietySignTaskInfo['reward_list'],
                    'active'             => $staticSocietySignTaskInfo['active'],
                    'player_reward_time' => $staticSocietySignTaskInfo['player_reward_time']
                );
            }
        }

        $list = array();

        //签到列表
        $staticSocietySignList = Static_Data::getSocietySignList();
        if (!empty($staticSocietySignList)){
            foreach ($staticSocietySignList as $staticSocietySignRow){
                $staticSocietySignInfo = Static_Data::getSocietySignInfo($staticSocietySignRow['type']);

                $staticSocietySignInfo['reward_list'] = array();

                if (!empty($staticSocietySignInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSocietySignInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $staticSocietySignInfo['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                //当前签到次数
                $playerSocietySignInfo = $this->redis->getPlayerSocietySignInfo($this->uid, $staticSocietySignRow['type'], $day);
                $playerSocietySignInfo['ad_society_sign_num'] = !empty($playerSocietySignInfo['ad_society_sign_num']) ? $playerSocietySignInfo['ad_society_sign_num'] : 0;
                $playerSocietySignInfo['ad_society_sign_used_num'] = !empty($playerSocietySignInfo['ad_society_sign_used_num']) ? $playerSocietySignInfo['ad_society_sign_used_num'] : 0;
                $adHasFreeNum = $playerSocietySignInfo['ad_society_sign_num'] - $playerSocietySignInfo['ad_society_sign_used_num'];
                $adHasFreeNum = ($adHasFreeNum >= 0) ? $adHasFreeNum : 0;
                //每日签到上限
                $staticSocietySignInfo['day_free_num'] += $playerSocietySignInfo['ad_society_sign_num'];
                $staticSocietySignInfo['day_max_num'] += $playerSocietySignInfo['ad_society_sign_num'];
                $staticSocietySignInfo['has_sign_num'] = !empty($playerSocietySignInfo['sign_num']) ? $playerSocietySignInfo['sign_num'] : 0;

                //需要是需要消耗道具，则需要显示道具信息
                $staticSocietySignInfo['cost_item_icon'] = '';
                if ($staticSocietySignInfo['cost_type'] == Constant_Param::AWARD_TYPE_ITEM && !empty($staticSocietySignInfo['cost_item_id'])){
                    //道具静态信息数据
                    $staticItemInfo = Static_Data::getItemInfo($staticSocietySignInfo["cost_item_id"]);
                    $staticSocietySignInfo['cost_item_icon'] = $staticItemInfo['icon'];
                }

                //有免费签到次数
                if (!empty($isReturnFlag)){
                    if ((empty($staticSocietySignInfo['has_sign_num']) && !empty($staticSocietySignInfo['day_free_num'])) || !empty($adHasFreeNum))
                        return 1;
                }

                $list[] = $staticSocietySignInfo;
            }
        }

        //有免费签到次数
        if (!empty($isReturnFlag)){
            return 0;
        }

        return array(
            'society_sign_info' => $societySignInfo,
            'task_list'         => $taskList,
            'sign_list'         => $list,
        );
    }

    /**
     * @desc 联盟签到
     * @param $type
     * @return mixed
     * @throws Exception
     */
    public function sign($type) {
        $this->addLock();

        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中 && 不在白名单内
        if ($noticeStop["state"] == 1) { // 停服状态
            E(Constant_Status::PARAM_ERROR);
        }

        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //获取联盟签到信息
        $staticSocietySignInfo = Static_Data::getSocietySignInfo($type);
        if (empty($staticSocietySignInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $day = date('Ymd');
        //当前签到次数
        $playerSocietySignInfo = $this->redis->getPlayerSocietySignInfo($this->uid, $type, $day);
        $playerSocietySignInfo['sign_num'] = !empty($playerSocietySignInfo['sign_num']) ? $playerSocietySignInfo['sign_num'] : 0;
        $playerSocietySignInfo['ad_society_sign_num'] = !empty($playerSocietySignInfo['ad_society_sign_num']) ? $playerSocietySignInfo['ad_society_sign_num'] : 0;
        $playerSocietySignInfo['ad_society_sign_used_num'] = !empty($playerSocietySignInfo['ad_society_sign_used_num']) ? $playerSocietySignInfo['ad_society_sign_used_num'] : 0;
        $adHasFreeNum = $playerSocietySignInfo['ad_society_sign_num'] - $playerSocietySignInfo['ad_society_sign_used_num'];
        $adHasFreeNum = ($adHasFreeNum >= 0) ? $adHasFreeNum : 0;

        //签到次数是否足够
        if ($playerSocietySignInfo['sign_num'] >= ($staticSocietySignInfo['day_max_num'] + $playerSocietySignInfo['ad_society_sign_num'])){
            E(Constant_Status::SOCIETY_SIGN_LIMIT_NUM);
        }

        //扣除玩家资源
        $exchange = array();
        //免费签到次数已超，则付费
        if (empty($adHasFreeNum) && $playerSocietySignInfo['sign_num'] >= ($staticSocietySignInfo['day_free_num']+$playerSocietySignInfo['ad_society_sign_num'])){
            if (!empty($staticSocietySignInfo['cost_type']) && !empty($staticSocietySignInfo['cost_num'])){
                tt_cost_to_exchange(array(array($staticSocietySignInfo['cost_type'] , $staticSocietySignInfo['cost_item_id'] , $staticSocietySignInfo['cost_num'])), $exchange);
            }
        }

        //获取奖励奖品
        if (!empty($staticSocietySignInfo['reward_detail_id'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSocietySignInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo['awards'])){
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
            }
        }

        $currTime = tt_time();
        $updatePlayerSocietySignData = array('sign_num' => 1, 'last_sign_time' => $currTime);
        //使用广告免费次数
        if (!empty($adHasFreeNum)){
            $updatePlayerSocietySignData['ad_society_sign_used_num'] = 1;
        }

        //--1.设置玩家签到信息
        $this->redis->setPlayerSocietySignInfo($this->uid, $type, $day,$updatePlayerSocietySignData, self::SIGN_EXPIRE);

        //--2.增加联盟活跃度
        if (!empty($staticSocietySignInfo['active'])){
            $this->redis->setSocietySignInfo($societyId, $day, array('active' => $staticSocietySignInfo['active']), self::SIGN_EXPIRE);
        }

        //--3.增加联盟经验
        if (!empty($staticSocietySignInfo['exp'])){
            //设置联盟信息(增加经验)
            $this->redis->setSocietyInfo($societyId, array('exp' => $staticSocietySignInfo['exp']));
            //设置玩家联盟每日经验信息
            $this->redis->setPlayerSocietyExpDayInfo($this->uid, $societyId, $day, array('exp' => $staticSocietySignInfo['exp']), self::PLAYER_EXP_EXPIRE);
        }

        //--4.联盟等级队列更新
        $this->triggerUpdateSocietyLevel($societyId);

        //获取操纵者玩家昵称
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['player_name']);

        //添加日志
        $this->addSocietyLogList($societyId, self::LOG_TYPE_SIGN, array('player_name' => $playerInfo['player_name'], 'type' => $staticSocietySignInfo['type'], 'exp' => $staticSocietySignInfo['exp']));

        $exchangeResult = M('User_Player')->exchange($exchange);

        $result = array(
            'exchange'   => $exchangeResult,
        );

        //联盟签到次数
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_SOCIETY_SIGN_TIMES => 1,
        ], $this->uid, $currTime,[], tt_monday_date_format());

        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_SOCIETY_SIGN_TIMES => 1,
        ], $this->uid, $currTime,[
            Constant_Param::ACTIVITY_SOCIETY_SIGN_TIMES => $type,
        ], tt_monday_date_format());

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'society');

        return $result;
    }

    /**
     * @desc 更新联盟等级
     * @param $societyId int 联盟ID
     */
    public function triggerUpdateSocietyLevel($societyId){
        $data = array(
            'society_id'  => $societyId
        );

        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $societyId, 'updateSocietyLevel', $data);
    }

    /**
     * @desc 更新联盟等级
     * @param $societyId
     * @return bool
     * @throws Exception
     */
    public function queueUpdateSocietyLevel($societyId){

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            return false;
        }

        $society['exp'] = !empty($society['exp']) ? $society['exp'] : 0;
        //获取新等级
        $newLevel = $this->getSocietyLevel($society['exp']);

        //更新等级
        if ($society['level'] != $newLevel){
            //联盟等级信息
            $staticSocietyLevelInfo = Static_Data::getSocietyLevelInfo($newLevel);
            //设置联盟信息
            $this->redis->setSocietyInfo($societyId, array('level' => $newLevel, 'max_num' => $staticSocietyLevelInfo['max_num']));

            $playerInfo = Redis('Player')->getPlayerById($society['leader']);
            $serverId = !empty($playerInfo['server_id']) ? $playerInfo['server_id'] : 0;

            //更新联盟等级排名
            if (!empty($serverId)){
                $this->updateSocietyLevelList($societyId, $newLevel, $society['create_time'], $serverId);
            }
        }

        Redis()->commitMulti();

        return true;
    }

    /**
     * @desc 获取联盟等级
     * @param $exp
     * @return int
     * @throws Exception
     */
    public function getSocietyLevel($exp){
        $currLevel = 1;

        $maxLevel = Static_Data::getSocietyMaxLevelInfo();

        for ($level = 1; $level <= $maxLevel['level']; $level++){
            $staticSocietyLevelInfo = Static_Data::getSocietyLevelInfo($level);

            if ($exp >= $staticSocietyLevelInfo['exp'] && $currLevel < $staticSocietyLevelInfo['level']){
                $currLevel = $level;
            }

        }

        return $currLevel;
    }

    /**
     * @desc 领取联盟签到任务奖励
     * @param $taskId
     * @return mixed
     * @throws Exception
     */
    public function gainSignTaskReward($taskId){
        $this->addLock();

        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //获取任务信息
        $staticSocietySignTaskInfo = Static_Data::getSocietySignTaskInfo($taskId);
        if (empty($staticSocietySignTaskInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticSocietySignTaskInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSocietySignTaskInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $day = date('Ymd');

        //联盟活跃度
        $societySignInfo = $this->redis->getSocietySignInfo($societyId, $day);
        $societySignInfo['active'] = !empty($societySignInfo['active']) ? $societySignInfo['active'] : 0;

        //获取玩家联盟签到任务领奖信息
        $playerSocietySignTaskRewardInfo = $this->redis->getPlayerSocietySignTaskRewardInfo($this->uid, $staticSocietySignTaskInfo['id'], $day);

        //是否已领奖
        if (!empty($playerSocietySignTaskRewardInfo['reward_time'])){
            E(Constant_Status::SOCIETY_SIGN_TASK_REWARD_HAS_GIAN);
        }

        //是否满足条件
        if (empty($societySignInfo['active']) || $societySignInfo['active'] < $staticSocietySignTaskInfo['active']){
            E(Constant_Status::SOCIETY_SIGN_TASK_NUM_NOT_ENOUGH);
        }

        //--1.设置玩家成就领奖信息
        $this->redis->setPlayerSocietySignTaskRewardInfo($this->uid, $staticSocietySignTaskInfo['id'], $day, array('reward_time' => tt_time()), self::SIGN_EXPIRE);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);


        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'society');

        return $result;
    }

    /**
     * @desc 脚本生成联盟采购礼包
     * @throws Exception
     */
    public function cronCreatePurchaseGift(){
        //生成采购礼包锁
        if (!$this->addLock('SOCIETY_CRON_CREATE_PURCHASE_GIFT_LOCK')){
            return false;
        }

        $day = date('Ymd');

        $staticServerList = Static_Data::getOpenServerList();
        if (!empty($staticServerList)){
            foreach ($staticServerList as $staticServerRow){
                //获取联盟等级列表
                $societyList = $this->redis->getSocietyLevelList($staticServerRow['id']);

                if (!empty($societyList)){
                    foreach ($societyList as $societyId){
                        if (empty($societyId)){
                            continue;
                        }
                        //当天是否已经有数据
                        $purchaseInfo =$this->redis->getSocietyPurchaseInfo($societyId, $day);
                        if (!empty($purchaseInfo)){
                            continue;
                        }

                        //获取联盟信息
                        $society = $this->redis->getSocietyInfo($societyId);
                        if (empty($society)){
                            continue;
                        }

                        $society['purchase_id']          = !empty($society['purchase_id']) ? $society['purchase_id'] : 0;

                        //需要生成采购礼包
                        $purchaseId = $this->_getSocietyPurchaseId($society['purchase_id']);

                        if (!empty($purchaseId)){
                            //--1.保存联盟信息
                            $this->setSociety(array('refresh_purchase_day' => $day, 'purchase_id' => $purchaseId), $societyId);

                            //--2.设置联盟采购礼包信息
                            $this->redis->setSocietyPurchaseInfo($societyId, $day, array('purchase_id' => $purchaseId, 'max_num' => $society['max_num']), self::PURCHASE_EXPIRE);

                            Redis()->commitMulti();
                        }
                    }
                }
            }
        }

        Redis()->commitMulti();
    }

    /**
     * @desc 获取采购礼包ID
     * @param int $lastId
     * @return int
     * @throws Exception
     */
    private function _getSocietyPurchaseId($lastId=0){
        $newId = 0;

        $societyPurchaseList = Static_Data::getSocietyPurchaseList();

        if (!empty($lastId)){
            $purchaseGiftInfo = Static_Data::getSocietyPurchaseInfo($lastId);
            $lastSort = $purchaseGiftInfo['sort'];

            if (!empty($societyPurchaseList)){
                foreach ($societyPurchaseList as $societyPurchaseRow){
                    $staticPurchaseInfo = Static_Data::getSocietyPurchaseInfo($societyPurchaseRow['id']);
                    if ($staticPurchaseInfo['sort'] > $lastSort && empty($newId)){
                        $newId = $staticPurchaseInfo['id'];
                    }
                }
            }
        }else{
            $randKey = array_rand($societyPurchaseList);
            $newId = $societyPurchaseList[$randKey]['id'];
        }

        if (empty($newId)){
            $newId = $societyPurchaseList[0]['id'];
        }

        return $newId;
    }

    /**
     * @desc 获取联盟采购
     * @throws Exception
     */
    public function getPurchaseInfo() {
        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $day = date('Ymd');

        $purchaseId = 0;
        //当天是否已经有数据
        $purchaseInfo = $this->redis->getSocietyPurchaseInfo($societyId, $day);
        if (empty($purchaseInfo)){
            if (!empty($society['purchase_id'])){
                $purchaseId = $this->_getSocietyPurchaseId($society['purchase_id']);
            }
        }else{
            $purchaseId = $purchaseInfo['purchase_id'];
        }

        //已砍价格
        $purchaseInfo['bargain_price'] = !empty($purchaseInfo['bargain_price']) ? $purchaseInfo['bargain_price'] : 0;

        //获取联盟采购礼包信息
        $staticPurchaseInfo = Static_Data::getSocietyPurchaseInfo($purchaseId);
        if (empty($staticPurchaseInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $staticPurchaseInfo['reward_list'] = array();

        if (!empty($staticPurchaseInfo['reward_detail_id'])){
            //获取奖励奖品
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticPurchaseInfo['reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                $staticPurchaseInfo['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
            }
        }

        //是否已砍价
        $playerSocietyPurchaseInfo = $this->redis->getPlayerSocietyPurchaseInfo($this->uid, $day);

        //获取砍价列表
        $purchaseList = array();
        $purchasePlayerList = $this->redis->getSocietyPurchaseList($societyId, $day);
        if (!empty($purchasePlayerList)){
            foreach ($purchasePlayerList as $purchasePlayerId => $bargainPrice){
                $playerInfo = Redis('Player')->getPlayerById($purchasePlayerId, ['player_name']);
                $purchaseList[] = array('player_name' => $playerInfo['player_name'], 'bargain_price' => $bargainPrice);
            }
        }

        $staticPurchaseInfo['bargain_price'] = $purchaseInfo['bargain_price'];

        //玩家最后一次查看时间
        Redis('Flag')->setPlayerFlagTime($this->uid, ['society_price_min' => tt_time()], $this->playerExpireTime);

        //触发红点
        M('User_Flag')->triggerFlag($this->uid, 'society');

        $staticPurchaseData = array(
            'id'                => $staticPurchaseInfo['id'],
            'cost_type'         => $staticPurchaseInfo['cost_type'],
            'cost_num'          => $staticPurchaseInfo['cost_num'],
            'bargain_price_min' => $staticPurchaseInfo['bargain_price_min'],
            'bargain_price'     => $staticPurchaseInfo['bargain_price'],
            'exp'               => $staticPurchaseInfo['exp'],
            'reward_list'       => $staticPurchaseInfo['reward_list'],
        );
        return array(
            'purchase_info' => $staticPurchaseData,
            'has_bargain'   => !empty($playerSocietyPurchaseInfo['bargain_time']) ? 1 : 0,
            'has_buy'       => !empty($playerSocietyPurchaseInfo['buy_time']) ? 1 : 0,
            'purchase_list' => $purchaseList,
        );
    }

    /**
     * @desc 联盟采购砍价
     * @throws Exception
     */
    public function bargainPurchase() {
        $this->addLock();

        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中 && 不在白名单内
        if ($noticeStop["state"] == 1) { // 停服状态
            E(Constant_Status::PARAM_ERROR);
        }

        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $day = date('Ymd');
        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);

        //砍价时间验证
        $time             = tt_time();
        $bargainStartHour = strtotime(date("Y-m-d {$paraArr['purchase_bargain_start_hour']}:00:00"));
        $bargainEndHour   = strtotime(date("Y-m-d {$paraArr['purchase_bargain_end_hour']}:00:00"));
        if ($time < $bargainStartHour){
            E(Constant_Status::SOCIETY_PURCHASE_BARGAIN_NOT_START);
        }
        if ($time > $bargainEndHour){
            E(Constant_Status::SOCIETY_PURCHASE_BARGAIN_IS_END);
        }

        //当天是否已经有数据
        $purchaseInfo = $this->redis->getSocietyPurchaseInfo($societyId, $day);
        if (empty($purchaseInfo)){
            E(Constant_Status::SOCIETY_PURCHASE_NOT_EXIST);
        }
        $purchaseInfo['bargain_price'] = !empty($purchaseInfo['bargain_price']) ? $purchaseInfo['bargain_price'] : 0;
        $purchaseInfo['bargain_member_num'] = !empty($purchaseInfo['bargain_member_num']) ? $purchaseInfo['bargain_member_num'] : 0;

        //是否已砍价
        $playerSocietyPurchaseInfo = $this->redis->getPlayerSocietyPurchaseInfo($this->uid, $day);
        if (!empty($playerSocietyPurchaseInfo['bargain_time'])){
            E(Constant_Status::SOCIETY_PURCHASE_ALREADY_BARGAIN);
        }

        //联盟砍价人数上限
        $surplusMemberNum = $purchaseInfo['max_num'] - $purchaseInfo['bargain_member_num'];
        if ($surplusMemberNum <= 0){
            E(Constant_Status::SOCIETY_PURCHASE_MAX_NUM);
        }

        //获取联盟采购礼包信息
        $staticPurchaseInfo = Static_Data::getSocietyPurchaseInfo($purchaseInfo['purchase_id']);
        if (empty($staticPurchaseInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //采购礼包砍价并发锁
        if (!$this->addLock(tt_create_rkey(array('SOCIETY_BARGAIN_PURCHASE_GIFT_LOCK' , $societyId)))){
            E(Constant_Status::PLAYER_LOCKED);
        }

        //获取随机数
        $staticSocietyLevelInfo = Static_Data::getSocietyLevelInfo($society['level']);
        $rand = rand($staticSocietyLevelInfo['purchase_rand_min']*10, $staticSocietyLevelInfo['purchase_rand_max']*10);
        $rand = $rand/10;

        $bargainPrice = $this->_getBargainPrice($staticPurchaseInfo['cost_num'], $purchaseInfo['bargain_price'], $staticPurchaseInfo['price_coefficient'], $surplusMemberNum, $rand);

        //价格是否最低
        $isPriceMin = 0;
        if ($purchaseInfo['bargain_price'] + $bargainPrice > ($staticPurchaseInfo['cost_num'] - $staticPurchaseInfo['bargain_price_min'])){
            $bargainPrice = $staticPurchaseInfo['cost_num'] - $staticPurchaseInfo['bargain_price_min'] - $purchaseInfo['bargain_price'];
            $isPriceMin = 1;
            //-------最低价，则给全员红点
            //获取联盟玩家列表
            $societyPlayerList = $this->redis->getSocietyPlayerList($societyId);
            if(!empty($societyPlayerList)) {
                $playerSocietyList = $this->redis->getPlayerSocietyInfoMore($societyPlayerList, array('player_id'));
                if (!empty($playerSocietyList)){
                    foreach ($playerSocietyList as $playerSocietyRow){
                        if (empty($playerSocietyRow['player_id'])){
                            continue;
                        }
                        if ($playerSocietyRow['player_id'] == $this->uid){
                            continue;
                        }
                        M('User_Flag')->triggerFlag($playerSocietyRow['player_id'], 'society');
                    }
                }
            }
        }

        //--1.设置联盟采购礼包信息
        $updateSocietyPurchaseData = array('bargain_price' => $bargainPrice, 'bargain_member_num' => 1);
        if ($isPriceMin){
            $updateSocietyPurchaseData['price_min_time'] = $time;
        }
        $this->redis->setSocietyPurchaseInfo($societyId, $day, $updateSocietyPurchaseData, self::PURCHASE_EXPIRE);

        //--2.设置玩家联盟采购礼包信息
        $this->redis->setPlayerSocietyPurchaseInfo($this->uid, $day, array('bargain_society_id' => $societyId, 'bargain_price' => $bargainPrice, 'bargain_time' => $time), self::PURCHASE_EXPIRE);

        //--3.添加联盟采购礼包砍价列表
        $this->redis->addSocietyPurchaseList($societyId, $day, $this->uid, $bargainPrice, self::PURCHASE_EXPIRE);

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'society');

        return array('bargain_price' => $bargainPrice);
    }

    /**
     * @desc 联盟采购购买
     * @throws Exception
     */
    public function buyPurchase() {
        $this->addLock();

        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $day = date('Ymd');
        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);

        //砍价时间验证
        $time             = tt_time();
        $buyStartHour = strtotime(date("Y-m-d {$paraArr['purchase_buy_start_hour']}:00:00"));
        $buyEndHour   = strtotime(date("Y-m-d {$paraArr['purchase_buy_end_hour']}:00:00"));
        if ($time < $buyStartHour){
            E(Constant_Status::SOCIETY_PURCHASE_BUY_NOT_START);
        }
        if ($time > $buyEndHour){
            E(Constant_Status::SOCIETY_PURCHASE_BUY_IS_END);
        }

        //当天是否已经有数据
        $purchaseInfo = $this->redis->getSocietyPurchaseInfo($societyId, $day);
        if (empty($purchaseInfo)){
            E(Constant_Status::SOCIETY_PURCHASE_NOT_EXIST);
        }
        $purchaseInfo['bargain_price'] = !empty($purchaseInfo['bargain_price']) ? $purchaseInfo['bargain_price'] : 0;

        //是否已购买
        $playerSocietyPurchaseInfo = $this->redis->getPlayerSocietyPurchaseInfo($this->uid, $day);
        if (!empty($playerSocietyPurchaseInfo['buy_time'])){
            E(Constant_Status::SOCIETY_PURCHASE_ALREADY_BUY);
        }

        //获取联盟采购礼包信息
        $staticPurchaseInfo = Static_Data::getSocietyPurchaseInfo($purchaseInfo['purchase_id']);
        if (empty($staticPurchaseInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //购买价格
        $buyPrice = $staticPurchaseInfo['cost_num'] - $purchaseInfo['bargain_price'];

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticPurchaseInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //--1.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);

        //--2.扣除资源
        tt_cost_to_exchange(array(array($staticPurchaseInfo['cost_type'], 0,  $buyPrice)), $exchange);

        $exchangeRes = M('User_Player')->exchange($exchange);

        //--3.设置联盟采购礼包信息
        $this->redis->setSocietyPurchaseInfo($societyId, $day, array('buy_member_num' => $buyPrice), self::PURCHASE_EXPIRE);

        //--4.设置购买记录
        $this->redis->setPlayerSocietyPurchaseInfo($this->uid, $day, array('buy_society_id' => $societyId, 'buy_price' => $buyPrice, 'buy_time' => $time), self::PURCHASE_EXPIRE);

        //--5.增加联盟经验
        if (!empty($staticPurchaseInfo['exp'])){
            //设置联盟信息(增加经验)
            $this->redis->setSocietyInfo($societyId, array('exp' => $staticPurchaseInfo['exp']));
            //设置玩家联盟每日经验信息
            $this->redis->setPlayerSocietyExpDayInfo($this->uid, $societyId, $day, array('exp' => $staticPurchaseInfo['exp']), self::PLAYER_EXP_EXPIRE);
        }

        //--6.联盟等级队列更新
        $this->triggerUpdateSocietyLevel($societyId);

        return array('exchange' => $exchangeRes);
    }

    /**
     * @desc 获取砍价
     * @param $oldPrice int 原价
     * @param $hasBargainPrice int 已砍总价
     * @param $priceCoefficient float 价格系数
     * @param $surplusMemberNum int 剩余可砍人数
     * @param $rand float 随机数
     * @return float|int|string|null
     */
    private function _getBargainPrice($oldPrice, $hasBargainPrice, $priceCoefficient, $surplusMemberNum, $rand){

        $res = bcmul($oldPrice, $priceCoefficient, 4);
        $res = bcsub($res, $hasBargainPrice, 4);
        $res = bcdiv($res, $surplusMemberNum, 4);
        $res = bcmul($res, $rand, 4);

        //进一取整
        $res = ceil($res);

        if ($res < 0){
            $res = 0;
        }

        return $res;
    }

    /**
     * @desc 获取联盟充值
     * @param $isReturnFlag int 是否返回红点
     * @return array|int
     * @throws Exception
     */
    public function getRechargeInfo($isReturnFlag=0) {
        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $day = tt_monday_date_format();

        //获取联盟充值信息
        $societyRechargeInfo = $this->redis->getSocietyRechargeInfo($societyId, $day);
        $societyRechargeInfo['recharge_member_num'] = !empty($societyRechargeInfo['recharge_member_num']) ? $societyRechargeInfo['recharge_member_num'] : 0;

        $list = array();

        $staticSocietyRechargeList = Static_Data::getSocietyRechargeList();
        if (!empty($staticSocietyRechargeList)){
            foreach ($staticSocietyRechargeList as $staticSocietyRechargeRow){
                $staticSocietyRechargeInfo = Static_Data::getSocietyRechargeInfo($staticSocietyRechargeRow['id']);

                $staticSocietyRechargeInfo['reward_list'] = array();

                if (!empty($staticSocietyRechargeInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSocietyRechargeInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $staticSocietyRechargeInfo['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                    }
                }

                //是否已领取
                $playerSocietyRechargeInfo = $this->redis->getPlayerSocietyRechargeInfo($this->uid, $day, $staticSocietyRechargeInfo['id']);
                $staticSocietyRechargeInfo['player_has_reward'] = !empty($playerSocietyRechargeInfo['reward_time']) ? 1 : 0;

                //红点有奖励可领取
                if (!empty($isReturnFlag) && empty($playerSocietyRechargeInfo['reward_time']) && $societyRechargeInfo['recharge_member_num'] >= $staticSocietyRechargeInfo['recharge_member_num']){
                    return 1;
                }

                $list[] = array(
                    'recharge_id'         => $staticSocietyRechargeInfo['id'],
                    'recharge_member_num' => $staticSocietyRechargeInfo['recharge_member_num'],
                    'reward_list'         => $staticSocietyRechargeInfo['reward_list'],
                    'player_has_reward'   => $staticSocietyRechargeInfo['player_has_reward']
                );
            }
        }

        if (!empty($isReturnFlag)){
            return 0;
        }

        return array(
            'society_recharge_info' => $societyRechargeInfo,
            'list'                  => $list
        );
    }

    /**
     * @desc 领取联盟充值奖励
     * @param $rechargeId
     * @return mixed
     * @throws Exception
     */
    public function gainRechargeReward($rechargeId){
        $this->addLock();

        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //获取充值信息
        $staticSocietyRechargeInfo = Static_Data::getSocietyRechargeInfo($rechargeId);
        if (empty($staticSocietyRechargeInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }

        if (empty($staticSocietyRechargeInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //获取奖励奖品
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSocietyRechargeInfo['reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $day = tt_monday_date_format();

        //获取联盟充值信息
        $societyRechargeInfo = $this->redis->getSocietyRechargeInfo($societyId, $day);
        $societyRechargeInfo['recharge_member_num'] = !empty($societyRechargeInfo['recharge_member_num']) ? $societyRechargeInfo['recharge_member_num'] : 0;

        //获取玩家联盟充值信息
        $playerSocietyRechargeInfo = $this->redis->getPlayerSocietyRechargeInfo($this->uid, $day, $rechargeId);

        //是否已领奖
        if (!empty($playerSocietyRechargeInfo['reward_time'])){
            E(Constant_Status::SOCIETY_RECHARGE_REWARD_HAS_GIAN);
        }

        //是否满足条件
        if (empty($societyRechargeInfo['recharge_member_num']) || $societyRechargeInfo['recharge_member_num'] < $staticSocietyRechargeInfo['recharge_member_num']){
            E(Constant_Status::SOCIETY_RECHARGE_NUM_NOT_ENOUGH);
        }

        //--1.设置玩家领奖信息
        $this->redis->setPlayerSocietyRechargeInfo($this->uid, $day, $rechargeId, array('reward_time' => tt_time(), 'society_id' => $societyId), $this->playerExpireTime);

        //--2.领取奖励
        $exchange = array();
        tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange);
        $exchangeRes = M('User_Player')->exchange($exchange);

        //--3.增加联盟经验
        if (!empty($staticSocietyRechargeInfo['exp'])){
            //设置联盟信息(增加经验)
            $this->redis->setSocietyInfo($societyId, array('exp' => $staticSocietyRechargeInfo['exp']));
            //设置玩家联盟每日经验信息
            $this->redis->setPlayerSocietyExpDayInfo($this->uid, $societyId, date('Ymd'), array('exp' => $staticSocietyRechargeInfo['exp']), self::PLAYER_EXP_EXPIRE);
        }

        //--4.联盟等级队列更新
        $this->triggerUpdateSocietyLevel($societyId);


        $result = array(
            'exchange'   => $exchangeRes,
        );

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'society');

        return $result;
    }

    /**
     * @desc 触发联盟充值队列
     * @param $playerId int 玩家ID
     * @param $glamour int 魅力值
     * @return bool
     */
    public function triggerUpdateSocietyRecharge($playerId, $glamour){
        //获取玩家所在联盟ID
        $societyId = $this->getPlayerSocietyId($playerId);
        if(empty($societyId)) {
            return false;
        }

        $data = array(
            'player_id' => $playerId,
            'glamour'   => $glamour,
        );

        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'updateSocietyRecharge', $data);
    }

    /**
     * @desc 联盟充值
     * @param $playerId int 玩家ID
     * @param $glamour int 魅力值
     * @return bool
     * @throws Exception
     */
    public function queueUpdateSocietyRecharge($playerId, $glamour){
        //获取玩家所在联盟ID
        $societyId = $this->getPlayerSocietyId($playerId);
        if(empty($societyId)) {
            return false;
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            return false;
        }

        $day = tt_monday_date_format();

        //是否已记录过
        $rechargeTime = $this->redis->getSocietyRechargeMemberScore($playerId, $societyId, $day);
        if (empty($rechargeTime)){
            //--1.设置联盟充值成员表
            $this->redis->setSocietyRechargeMemberList($playerId, $societyId, $day, tt_time(), self::RECHARGE_EXPIRE);

            //--2.设置联盟充值信息
            $this->redis->setSocietyRechargeInfo($societyId, $day, array('recharge_member_num' => 1), self::RECHARGE_EXPIRE);
        }

        $currTime = time();
        //联盟红包
        $staticRedPacketInfo  = Static_Data::getSocietyRedPacketInfoByConditionNum($glamour);
        if (!empty($staticRedPacketInfo['id'])){
            //获取红包配置
            $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_RED_PACKET, true);

            //每人每日限制次数上限
            $date = date('Ymd');
            $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($playerId, $date, ['society_create_red_packet_times']);
            $times = (int)$playerDateInfo['society_create_red_packet_times'];
            if ($times < $config['create_day_limit_mum']){
                $createRedPacketData = array(
                    'society_id'    => $societyId,
                    'red_packet_id' => $staticRedPacketInfo['id'],
                    'player_id'     => $playerId,
                    'create_time'   => $currTime,
                    'expire_time'   => $currTime + $config['expire_days']*86400,
                );
                //创建红包
                $this->createRedPacket($createRedPacketData);
                //计数
                Redis('PlayerExtra')->setPlayerDate($playerId, $date, ['society_create_red_packet_times' => $times + 1]);
            }
        }

        //--3.更新红点
        //获取联盟玩家列表
        $societyPlayerList = $this->redis->getSocietyPlayerList($societyId);
        if(!empty($societyPlayerList)) {
            $playerSocietyList = $this->redis->getPlayerSocietyInfoMore($societyPlayerList, array('player_id'));
            if (!empty($playerSocietyList)){
                foreach ($playerSocietyList as $playerSocietyRow){
                    if (empty($playerSocietyRow['player_id'])){
                        continue;
                    }
                    //更新红点
                    M('User_Flag')->triggerFlag($playerSocietyRow['player_id'], 'society');
                }
            }
        }

        Redis()->commitMulti();

        return true;
    }

    /**
     * @desc 获取玩家近7天联盟经验
     * @param $playerId
     * @param $societyId
     * @return int
     */
    private function _getPlayerSevenDayExp($playerId, $societyId){

        $totalExp = 0;
        for ($i = 0; $i <= 6; $i++) {
            $day = date("Ymd", strtotime("-{$i} day")); //前N天
            $playerSocietyExpDayInfo = $this->redis->getPlayerSocietyExpDayInfo($playerId, $societyId, $day);
            if (!empty($playerSocietyExpDayInfo['exp'])){
                $totalExp += $playerSocietyExpDayInfo['exp'];
            }
        }

        return $totalExp;
    }

    /**
     * @desc 删除玩家近7天联盟经验
     * @param $playerId
     * @param $societyId
     */
    private function _delPlayerSevenDayExp($playerId, $societyId){
        for ($i = 0; $i <= 6; $i++) {
            $day = date("Ymd", strtotime("-{$i} day")); //前N天
            $this->redis->delPlayerSocietyExpDayInfo($playerId, $societyId, $day);
        }
    }

    /**
     * @desc 更新成员战力
     * @param $playerId
     * @param $ability
     * @return bool
     * @throws Exception
     */
    public function updateMemberAbility($playerId, $ability){

        //玩家联盟主表信息
        $playerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($playerId);
        if (empty($playerSocietyMasterInfo['player_society_id'])){
            return false;
        }
        //玩家联盟信息
        $playerSocietyInfo = $this->redis->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id'], array('state', 'society_id', 'ability'));
        if(!empty($playerSocietyInfo['state']) && $playerSocietyInfo['state'] == self::STATE_NORMAL && !empty($playerSocietyInfo['society_id'])){
            $societyId = $playerSocietyInfo['society_id'];

            //联盟不存在或者已经解散
            $society = $this->redis->getSocietyInfo($societyId);
            if(empty($society) || empty($society['state'])){
                return false;
            }

            $playerSocietyInfo['ability'] = !empty($playerSocietyInfo['ability']) ? $playerSocietyInfo['ability'] : 0;
            if ($ability != $playerSocietyInfo['ability']){
                //更新成员战力
                $this->setPlayerSociety(array('ability' => $ability), $playerSocietyMasterInfo['player_society_id']);

                //更新联盟战力
                $this->triggerUpdateSocietyAbility($societyId);
            }
        }

        return true;
    }


    /**
     * @desc 更新联盟名称推送
     * @param $societyId
     * @param $name
     * @return bool
     * @throws Exception
     */
    public function queueUpdateSocietyName($societyId, $name) {

        //获取联盟玩家列表
        $societyPlayerList = $this->redis->getSocietyPlayerList($societyId);
        if(empty($societyPlayerList)) {
            return false;
        }

        $playerList = array();
        $playerSocietyList = $this->redis->getPlayerSocietyInfoMore($societyPlayerList, array('player_id'));
        if (!empty($playerSocietyList)){
            foreach ($playerSocietyList as $playerSocietyRow){
                if (empty($playerSocietyRow['player_id'])){
                    continue;
                }
                $playerList[] = $playerSocietyRow['player_id'];
            }
        }

        //推送给联盟成员
        if(empty($playerList)) {
            return false;
        }

        //推送玩家
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, [
            'society_change' => [
                'society_id'   => 0,
                'society_name' => ''
            ],
        ], $playerList);

        Redis()->commitMulti();

        return true;
    }

    /**
     * @desc 获取倒计时时间
     * @param $seconds
     * @return string
     */
    private function _getCountDownTime($seconds){
        $hour = intval($seconds/3600);
        $min = intval(($seconds % 3600) / 60);

        if ($hour <=0 ){
            return "{$min}分钟";
        }else{
            return "{$hour}小时{$min}分钟";
        }
    }

    /**
     * @desc 更新红点
     * @return array
     * @throws Exception
     */
    public function queueUpdateFlag(){
        $data = array(
            'recharge' => 0,
            'purchase' => 0,
            'sign' => 0,
            'apply' => 0,
            'price_min' => 0,
            'boss' => 0,
            'cup_upgrade' => 0,
            'cup_reward' => 0,
            'need_forge' => 0,
            'red_packet' => 0,
            'lease_deal' => 0,
            'lease_market' => 0,
        );
        $now = tt_time();
        //没有公会
        $societyId = $this->getPlayerSocietyId($this->uid);
        if(!empty($societyId)){
            //获取联盟充值
            $data['recharge'] = $this->getRechargeInfo(1);
            //联盟采购
            $day = date('Ymd');
            //当天是否已经有数据
            $purchaseInfo = $this->redis->getSocietyPurchaseInfo($societyId, $day);
            if (!empty($purchaseInfo['purchase_id'])){
                //砍价时间
                $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY, true);

                //获取联盟采购礼包信息
                $staticPurchaseInfo = Static_Data::getSocietyPurchaseInfo($purchaseInfo['purchase_id']);
                if (!empty($staticPurchaseInfo)){
                    $purchaseInfo['bargain_price'] = !empty($purchaseInfo['bargain_price']) ? $purchaseInfo['bargain_price'] : 0;
                    //可砍价格
                    if (($staticPurchaseInfo['cost_num'] - $purchaseInfo['bargain_price']) > $staticPurchaseInfo['bargain_price_min']){
                        $bargainStartHour = strtotime(date("Y-m-d {$paraArr['purchase_bargain_start_hour']}:00:00"));
                        $bargainEndHour   = strtotime(date("Y-m-d {$paraArr['purchase_bargain_end_hour']}:00:00"));
                        if ($now >= $bargainStartHour && $now <= $bargainEndHour){
                            $playerSocietyPurchaseInfo = $this->redis->getPlayerSocietyPurchaseInfo($this->uid, $day);
                            $data['purchase'] = empty($playerSocietyPurchaseInfo['bargain_time']) ? 1 : 0;
                        }
                    }else{
                        //最低价格、未购买、在购买时间内、未看过
                        $playerSocietyPurchaseInfo = $this->redis->getPlayerSocietyPurchaseInfo($this->uid, $day);
                        //未购买
                        if (empty($playerSocietyPurchaseInfo['buy_time'])){
                            //砍价时间验证
                            $buyStartHour = strtotime(date("Y-m-d {$paraArr['purchase_buy_start_hour']}:00:00"));
                            $buyEndHour   = strtotime(date("Y-m-d {$paraArr['purchase_buy_end_hour']}:00:00"));
                            //在购买时间内
                            if ($now >= $buyStartHour && $now <= $buyEndHour){
                                $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['society_price_min']);
                                $playerFlagTimeInfo['society_price_min'] = !empty($playerFlagTimeInfo['society_price_min']) ? $playerFlagTimeInfo['society_price_min'] : 0;
                                if (!empty($purchaseInfo['price_min_time']) && $playerFlagTimeInfo['society_price_min'] < $purchaseInfo['price_min_time']){
                                    $data['price_min'] = 1;
                                }
                            }
                        }
                    }
                }
            }

            //签到
            $data['sign'] = $this->getSignList(1);
            if (empty($data['sign'])){
                $staticSocietySignList = Static_Data::getSocietySignList();
                if (!empty($staticSocietySignList)) {
                    foreach ($staticSocietySignList as $staticSocietySignRow) {
                        $unWatchNum = M('User_Ad')->unWatchNum(Model_User_Ad::AD_TYPE_SOCIETY_SIGN, $staticSocietySignRow['type']);
                        if (!empty($unWatchNum)){
                            $data['sign'] = 1;
                            break;
                        }
                    }
                }
            }

            //是否为盟主和副盟主
            $society = $this->redis->getSocietyInfo($societyId);
            if(!empty($society['state'])){
                $isLeader = $this->getLeaderType($society, $this->uid);
                if(!empty($isLeader)){
                    $society['last_apply_time'] = !empty($society['last_apply_time']) ? $society['last_apply_time'] : 0;

                    $playerFlagTimeInfo = Redis('Flag')->getPlayerFlagTime($this->uid, ['society_apply']);
                    $playerFlagTimeInfo['society_apply'] = !empty($playerFlagTimeInfo['society_apply']) ? $playerFlagTimeInfo['society_apply'] : 0;

                    //申请列表里面是否有人
                    $applyList = $this->redis->getSocietyApplyList($societyId, 0, $now);
                    if(count($applyList) > 0 && $playerFlagTimeInfo['society_apply'] < $society['last_apply_time']){
                        $data['apply'] = 1;
                    }
                }
            }

            //公会boss
            $data['boss'] = M('User_SocietyBoss')->getSocietyBossFlag($societyId);

            //获取玩家联盟每日打造信息
            $playerSocietyForgeDayInfo = $this->redis->getPlayerSocietyForgeDayInfo($this->uid, $day);

            //获取联盟每日打造信息
            $societyForgeDayInfo = $this->redis->getSocietyForgeDayInfo($societyId, $day);
            //奖杯等级
            $societyForgeDayInfo['cup_level'] = !empty($societyForgeDayInfo['cup_level']) ? $societyForgeDayInfo['cup_level'] : 1;
            //打造度
            $societyForgeDayInfo['forge_exp'] = !empty($societyForgeDayInfo['forge_exp']) ? $societyForgeDayInfo['forge_exp'] : 0;

            if (!empty($societyForgeDayInfo['last_upgrade_level_time'])){
                if (empty($playerSocietyForgeDayInfo['last_view_time']) || $societyForgeDayInfo['last_upgrade_level_time'] > $playerSocietyForgeDayInfo['last_view_time']){
                    $data['cup_upgrade'] = 1;
                }
            }

            $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_FORGE, true);
            //是否在打造时间内
            $forgeStartHour = strtotime(date("Y-m-d {$paraArr['forge_start_time']}:00"));
            $forgeEndHour   = strtotime(date("Y-m-d {$paraArr['forge_end_time']}:00"));

            //是否在领奖时间内
            $showStartHour = strtotime(date("Y-m-d {$paraArr['show_start_time']}:00"));
            $showEndHour = strtotime(date("Y-m-d {$paraArr['show_end_time']}:00"));

            //下一个奖杯信息
            $staticNextSocietyForgeCupInfo = Static_Data::getSocietyForgeCupInfo($societyForgeDayInfo['cup_level'] + 1);

            //打造期间
            if ($now >= $forgeStartHour && $now <= $forgeEndHour){
                if (!empty($staticNextSocietyForgeCupInfo)){
                    $costTypeField = Constant_HashMap::$resourceDes[$paraArr['forge_cost_type']];

                    $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField));
                    $forgeTicket = (int)$playerResource[$costTypeField];

                    if ($forgeTicket > 0){
                        $data['need_forge'] = 1;
                    }
                }
            }

            //领奖时间内或者奖杯已到最高等级
            if (($now >= $showStartHour && $now <= $showEndHour) || empty($staticNextSocietyForgeCupInfo)){
                //达到最低打造度才有奖励
                if ($societyForgeDayInfo['forge_exp'] >= $paraArr['cup_reward_min_forge_exp'] && empty($playerSocietyForgeDayInfo['gain_cup_reward_time'])){
                    $totalNum = 0;
                    //获取联盟打造奖杯奖励列表
                    $staticSocietyForgeCupRewardList = Static_Data::getSocietyForgeCupRewardList($societyForgeDayInfo['cup_level']);
                    if (!empty($staticSocietyForgeCupRewardList)){
                        foreach ($staticSocietyForgeCupRewardList as $staticSocietyForgeCupRewardRow){
                            //获取联盟打造奖杯奖励信息
                            $staticCupRewardInfo = Static_Data::getSocietyForgeCupRewardInfo($staticSocietyForgeCupRewardRow['id']);
                            $totalNum += $staticCupRewardInfo['num'];
                        }
                    }

                    //已领取
                    $forgeDayGainRewardNoList = $this->redis->getSocietyForgeDayGainRewardNoList($societyId, $day);
                    //还有可领取奖励
                    if (count($forgeDayGainRewardNoList) < $totalNum){
                        $data['cup_reward'] = 1;
                    }
                }
            }

            //可领取红包
            $redPacketList = $this->redis->getSocietyRedPacketList($societyId);
            if(!empty($redPacketList)){
                foreach($redPacketList as $redPacketId){
                    $societyRedPacketInfo = $this->redis->getSocietyRedPacketInfo($redPacketId);
                    if(!empty($societyRedPacketInfo)){
                        //获取联盟红包信息
                        $staticSocietyRedPacketInfo = Static_Data::getSocietyRedPacketInfo($societyRedPacketInfo['red_packet_id']);
                        //玩家联盟红包信息
                        $playerSocietyRedPacketInfo = $this->redis->getPlayerSocietyRedPacketInfo($this->uid, $redPacketId);
                        $gainNum = !empty($societyRedPacketInfo['gain_num']) ? $societyRedPacketInfo['gain_num'] : 0;

                        //未领奖且红包数量足够
                        if (empty($playerSocietyRedPacketInfo['gain_reward_time']) && $gainNum < $staticSocietyRedPacketInfo['red_packet_num']){
                            $data['red_packet'] = 1;
                            break;
                        }
                    }
                }
            }

            //公会短工租借
            $data['lease_deal'] = M('User_Lease')->getCardLeaseDealFlag($societyId);
            $data['lease_market'] = M('User_Lease')->getCardLeaseMarketFlag($societyId);
        }

        M('User_Flag')->setPlayerFlag(['society' => $data]);

        Redis()->commitMulti();

        return array('society' => $data);
    }


    /**
     * @desc 系统更换盟主
     * @param $newLeaderId
     * @param $societyId
     * @return array|int
     * @throws Exception
     */
    public function sysTransferLeader($newLeaderId, $societyId){
        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //老盟主信息
        $oldPlayerInfo = Redis('Player')->getPlayerById($society['leader'] , array('player_name'));

        //新盟主信息
        $playerInfo = Redis('Player')->getPlayerById($newLeaderId , array('player_name' ,'login_time'));

        //----新会长不是本联盟成员
        //获取玩家联盟主表信息
        $newLeaderPlayerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($newLeaderId);

        //尚未加入联盟
        if(empty($newLeaderPlayerSocietyMasterInfo['player_society_id'])){
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //获取玩家联盟信息
        $newLeaderPlayerSocietyInfo = $this->redis->getPlayerSocietyInfo($newLeaderPlayerSocietyMasterInfo['player_society_id']);
        if($newLeaderPlayerSocietyInfo['society_id'] != $societyId || $newLeaderPlayerSocietyInfo['state'] != self::STATE_NORMAL) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //原会长联盟主表信息
        $leaderPlayerSocietyMasterInfo = $this->redis->getPlayerSocietyMasterInfo($society['leader']);

        $updateArr = array('leader'=>$newLeaderId);
        //如果新盟主原来是副盟主
        if(!empty($society['sub_leader_1']) && $society['sub_leader_1'] == $newLeaderId){
            $updateArr['sub_leader_1'] = 0;
        }else if(!empty($society['sub_leader_2']) && $society['sub_leader_2'] == $newLeaderId){
            $updateArr['sub_leader_2'] = 0;
        }

        //更新会长
        $this->setSociety($updateArr , $societyId);

        //更新会员排序
        $this->updatePlayerSocietyScore($societyId , $leaderPlayerSocietyMasterInfo['player_society_id']);
        $this->updatePlayerSocietyScore($societyId , $newLeaderPlayerSocietyMasterInfo['player_society_id'] , 2);

        //添加日志
        $this->addSocietyLogList($society['id'], self::LOG_TYPE_LEADER_TRANSFER, array('old_leader_player_name' => $oldPlayerInfo['player_name'], 'new_leader_player_name' => $playerInfo['player_name']));

        //更新红点
        M('User_Flag')->triggerFlag($newLeaderId, 'society');
        M('User_Flag')->triggerFlag($society['leader'], 'society');

        return true;
    }

    /**
     * @return array
     * @throws Exception
     */
    private function checkSocietySpeak() {
        //获取玩家所在联盟ID
        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $society['id'] = $societyId;
        return $society;
    }

    /**
     * @param $message
     * @return array
     * @throws Exception
     */
    public function societyChatSpeak($message, $messageType = Constant_Param::CHAT_MESSAGE_TYPE_TEXT) {
        $society = $this->checkSocietySpeak();
        $societyId = $society['id'];

        $nowTime = tt_time();

        /** @var Model_User_Chat $chatMdl */
        $chatMdl = M("User_Chat");
        $chatMdl->checkSaveSpeak($message, $messageType, $nowTime);

        //获取发言玩家基础信息
        $speakPlayerInfo = $this->getSpeakPlayerInfo($this->uid, $society);

        $data = array(
            'type'              => Model_User_Chat::TYPE_SOCIETY,
            'type_id'           => $societyId,
            'player_id'         => $this->uid,
            'message'           => $message,
            'message_type'      => $messageType,
            'time'              => $nowTime,
            'speak_player_info' => $speakPlayerInfo,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $societyId, 'societyChatSpeak', $data);

        return $data;
    }

    /**
     * @desc 获取玩家联盟信息(mysql)
     * @param $playerId
     * @return array
     */
    public function getPlayerSocietyInfoByDb($playerId){
        $societyId = 0;
        //玩家联盟主表
        $playerSocietyMasterInfo = Dao("Game_PlayerSocietyMaster")->find('id = ?', array($playerId), 'player_society_id');

        if(!empty($playerSocietyMasterInfo['player_society_id'])){
            $playerSocietyInfo = Dao("Game_PlayerSociety")->find('id = ?', array($playerSocietyMasterInfo['player_society_id']), 'state,society_id');
            if($playerSocietyInfo['state'] && $playerSocietyInfo['state'] == self::STATE_NORMAL){
                $societyId = $playerSocietyInfo['society_id'];
            }
        }

        if(!empty($societyId)){
            $society = $this->redis->getSocietyInfo($societyId);
        }

        $imageList = !empty($society['image_list']) ? json_decode($society['image_list'], true) : [];

        return array('society_id' => $societyId, 'society_name' => !empty($society['name']) ? $society['name'] : '', 'society_image_list' => $imageList);
    }

    /**
     * @desc 获得联盟打造首页信息
     * @return array
     * @throws Exception
     */
    public function getForgeIndex(){
        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //获取参数信息
        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_FORGE, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $day = date('Ymd');
        //获取联盟每日打造信息
        $societyForgeDayInfo = $this->redis->getSocietyForgeDayInfo($societyId, $day);
        //奖杯等级
        $societyForgeDayInfo['cup_level'] = !empty($societyForgeDayInfo['cup_level']) ? $societyForgeDayInfo['cup_level'] : 1;
        //打造度
        $societyForgeDayInfo['forge_exp'] = !empty($societyForgeDayInfo['forge_exp']) ? $societyForgeDayInfo['forge_exp'] : 0;

        //当前奖杯信息
        $staticSocietyForgeCupInfo = Static_Data::getSocietyForgeCupInfo($societyForgeDayInfo['cup_level']);
        //下一个奖杯信息
        $staticNextSocietyForgeCupInfo = Static_Data::getSocietyForgeCupInfo($societyForgeDayInfo['cup_level'] + 1);

        $cupInfo = array(
            'curr_cup_info' => array('id' => !empty($staticSocietyForgeCupInfo['id']) ? $staticSocietyForgeCupInfo['id'] : 0),
            'next_cup_info' => array('id' => !empty($staticNextSocietyForgeCupInfo['id']) ? $staticNextSocietyForgeCupInfo['id'] : 0),
        );

        $now = tt_time();
        //是否在打造时间内
        $forgeStartHour = strtotime(date("Y-m-d {$paraArr['forge_start_time']}:00"));
        $forgeEndHour   = strtotime(date("Y-m-d {$paraArr['forge_end_time']}:00"));

        //是否在领奖时间内
        $showStartHour = strtotime(date("Y-m-d {$paraArr['show_start_time']}:00"));
        $showEndHour = strtotime(date("Y-m-d {$paraArr['show_end_time']}:00"));

        $partList = array();
        $rewardNoList = array();
        //打造期间
        if ($now >= $forgeStartHour && $now <= $forgeEndHour){
            //获取联盟打造部位类别列表
            $staticSocietyForgePartTypeList = Static_Data::getSocietyForgePartTypeList();
            if (empty($staticSocietyForgePartTypeList)){
                E(Constant_Status::CONFIG_ERROR);
            }

            foreach ($staticSocietyForgePartTypeList as $type){
                $info = array('type' => $type,'has_exp' => 0, 'need_exp' => 0);

                //部位等级
                $societyForgeDayInfo['part_'.$type.'_level'] = !empty($societyForgeDayInfo['part_'.$type.'_level']) ? $societyForgeDayInfo['part_'.$type.'_level'] : 1;
                //部位经验
                $societyForgeDayInfo['part_'.$type.'_exp'] = !empty($societyForgeDayInfo['part_'.$type.'_exp']) ? $societyForgeDayInfo['part_'.$type.'_exp'] : 0;

                $info['level'] = $societyForgeDayInfo['part_'.$type.'_level'];

                $staticSocietyForgePartLevelInfo = Static_Data::getSocietyForgePartLevelInfo($type, $societyForgeDayInfo['part_'.$type.'_level']);

                //上一个等级
                $staticLastSocietyForgePartLevelInfo = array();
                $lastLevelExp = 0;
                if ($societyForgeDayInfo['part_'.$type.'_level'] - 1 > 0){
                    $staticLastSocietyForgePartLevelInfo = Static_Data::getSocietyForgePartLevelInfo($type, $societyForgeDayInfo['part_'.$type.'_level'] - 1);
                    $lastLevelExp = !empty($staticLastSocietyForgePartLevelInfo['upgrade_exp']) ? $staticLastSocietyForgePartLevelInfo['upgrade_exp'] : 0;
                }

                if (!empty($staticSocietyForgePartLevelInfo['upgrade_exp'])){
                    $info['has_exp'] = $societyForgeDayInfo['part_'.$type.'_exp'] - $lastLevelExp;
                    $info['need_exp'] = $staticSocietyForgePartLevelInfo['upgrade_exp'] - $lastLevelExp;
                }else{
                    if (!empty($staticLastSocietyForgePartLevelInfo['level']) && $staticLastSocietyForgePartLevelInfo['level'] - 1 > 0){
                        $staticLast2SocietyForgePartLevelInfo = Static_Data::getSocietyForgePartLevelInfo($type, $staticLastSocietyForgePartLevelInfo['level'] - 1);
                        $info['has_exp'] =  $lastLevelExp - $staticLast2SocietyForgePartLevelInfo['upgrade_exp'];
                    }
                }

                $info['has_exp'] = $info['has_exp'] > 0 ? $info['has_exp'] : 0;

                $partList[] = $info;
            }

            //如果已经打造到了最高级。则状态为可领奖状态
            if (empty($staticNextSocietyForgeCupInfo['id'])){
                $isForgeTime = 0;
            }else{
                $isForgeTime = 1;
            }
        }

        if (empty($isForgeTime) || ($now >= $showStartHour && $now <= $showEndHour)){
            //达到最低打造度才有奖励
            if ($societyForgeDayInfo['forge_exp'] >= $paraArr['cup_reward_min_forge_exp']){
                /** @var Model_User_Fight $fightModel */
                $fightModel = M('User_Fight');

                $totalNum = 0;
                //获取联盟打造奖杯奖励列表
                $staticSocietyForgeCupRewardList = Static_Data::getSocietyForgeCupRewardList($societyForgeDayInfo['cup_level']);
                if (!empty($staticSocietyForgeCupRewardList)){
                    foreach ($staticSocietyForgeCupRewardList as $staticSocietyForgeCupRewardRow){
                        //获取联盟打造奖杯奖励信息
                        $staticCupRewardInfo = Static_Data::getSocietyForgeCupRewardInfo($staticSocietyForgeCupRewardRow['id']);
                        $totalNum += $staticCupRewardInfo['num'];
                    }
                }

                $forgeDayGainRewardNoList = $this->redis->getSocietyForgeDayGainRewardNoList($societyId, $day);

                for($no = 1; $no <= $totalNum; $no++){
                    $rewardNoList[$no] = array();
                    if (!empty($forgeDayGainRewardNoList[$no])){
                        $playerIdValue = $forgeDayGainRewardNoList[$no];

                        $playerInfo = $fightModel->showPlayerInfo($playerIdValue, Model_User_Lineup::LINEUP_TYPE_SEASON);
                        $rewardNoList[$no]['player_info'] = $playerInfo;

                        //获取玩家联盟每日打造信息
                        $playerSocietyForgeDayInfo = $this->redis->getPlayerSocietyForgeDayInfo($playerIdValue, $day);
                        if (!empty($playerSocietyForgeDayInfo['gain_cup_reward_id'])){
                            $staticCupRewardInfo = Static_Data::getSocietyForgeCupRewardInfo($playerSocietyForgeDayInfo['gain_cup_reward_id']);
                            if (!empty($staticCupRewardInfo['reward_detail_id'])){
                                //获取奖励奖品
                                $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticCupRewardInfo['reward_detail_id']);
                                if (!empty($rewardDetailInfo)){
                                    $rewardNoList[$no]['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                                }
                            }
                        }
                    }
                }
            }

            $isForgeTime = 0;
        }

        $playerFlagInfo = M('User_Flag')->getPlayerFlag($this->uid, ['society']);
        if (!empty($playerFlagInfo['society']['cup_upgrade'])){
            //更新查看升级时间
            $this->redis->setPlayerSocietyForgeDayInfo($this->uid, $day, array('last_view_time' => $now), self::SOCIETY_FORGE_EXPIRE);
            //更新红点
            M('User_Flag')->triggerFlag($this->uid, 'society');
        }

        return array(
            'cup_info'       => $cupInfo,
            'param'          => array(
                'forge_start_time'         => $paraArr['forge_start_time'],
                'forge_end_time'           => $paraArr['forge_end_time'],
                'show_start_time'          => $paraArr['show_start_time'],
                'show_end_time'            => $paraArr['show_end_time'],
                'cup_reward_min_forge_exp' => $paraArr['cup_reward_min_forge_exp'],
            ),
            'part_list'      => $partList,
            'reward_no_list' => $rewardNoList,
            'is_forge_time'  => $isForgeTime,
        );
    }

    /**
     * @desc 获得联盟打造部位信息
     * @param $type
     * @return array
     * @throws Exception
     */
    public function getForgePartInfo($type){
        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //获取参数信息
        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_FORGE, true);
        if (empty($paraArr)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //打造奖励
        $rewardDetailInfo = Static_Data::getRewardDetailInfo($paraArr['forge_reward_detail_id']);
        if (empty($rewardDetailInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }
        $rewardList = tt_get_view_rewards($rewardDetailInfo['awards']);

        //获取联盟打造部位经验列表
        $ForgeExpList = array();
        $staticSocietyForgePartExpList = Static_Data::getSocietyForgePartExpList();
        if (!empty($staticSocietyForgePartExpList)){
            foreach ($staticSocietyForgePartExpList as $row){
                //获取联盟打造部位经验信息
                $staticSocietyForgePartExpInfo = Static_Data::getSocietyForgePartExpInfo($row['id']);
                $ForgeExpList[] = array('id' => $staticSocietyForgePartExpInfo['id'], 'exp' => $staticSocietyForgePartExpInfo['exp']);
            }
        }

        $day = date('Ymd');
        //获取联盟每日打造信息
        $societyForgeDayInfo = $this->redis->getSocietyForgeDayInfo($societyId, $day);

        $partInfo = array('has_exp' => 0, 'need_exp' => 0);

        //部位等级
        $societyForgeDayInfo['part_'.$type.'_level'] = !empty($societyForgeDayInfo['part_'.$type.'_level']) ? $societyForgeDayInfo['part_'.$type.'_level'] : 1;
        //部位经验
        $societyForgeDayInfo['part_'.$type.'_exp'] = !empty($societyForgeDayInfo['part_'.$type.'_exp']) ? $societyForgeDayInfo['part_'.$type.'_exp'] : 0;

        $partInfo['level'] = $societyForgeDayInfo['part_'.$type.'_level'];

        $staticSocietyForgePartLevelInfo = Static_Data::getSocietyForgePartLevelInfo($type, $societyForgeDayInfo['part_'.$type.'_level']);
        if (!empty($staticSocietyForgePartLevelInfo['upgrade_exp'])){
            $lastLevelExp = 0;
            if ($societyForgeDayInfo['part_'.$type.'_level'] - 1 > 0){
                $staticLastSocietyForgePartLevelInfo = Static_Data::getSocietyForgePartLevelInfo($type, $societyForgeDayInfo['part_'.$type.'_level'] - 1);
                $lastLevelExp = $staticLastSocietyForgePartLevelInfo['upgrade_exp'];
            }

            $partInfo['has_exp'] = $societyForgeDayInfo['part_'.$type.'_exp'] - $lastLevelExp;
            $partInfo['need_exp'] = $staticSocietyForgePartLevelInfo['upgrade_exp'] - $lastLevelExp;
        }

        return array(
            'param'             => array('forge_cost_type' => $paraArr['forge_cost_type'], 'forge_cost_num' => $paraArr['forge_cost_num'], 'forge_num_list' => $paraArr['forge_num_list'], 'society_exp' => $paraArr['forge_society_exp']),
            'part_info'         => $partInfo,
            'exp_list'          => $ForgeExpList,
            'forge_reward_list' => $rewardList
        );
    }

    /**
     * @desc 获得联盟打造部位奖励信息
     * @param $type
     * @return array
     * @throws Exception
     */
    public function getForgePartRewardInfo($type){
        $list = array();

        $societyForgePartLevelList = Static_Data::getSocietyForgePartLevelList($type);
        if (!empty($societyForgePartLevelList)){
            foreach ($societyForgePartLevelList as $societyForgePartLevelRow){
                $staticSocietyForgePartLevelInfo = Static_Data::getSocietyForgePartLevelInfo($type, $societyForgePartLevelRow['level']);

                if (!empty($staticSocietyForgePartLevelInfo['reward_detail_id'])){
                    //获取奖励奖品
                    $rewardDetailInfo = Static_Data::getRewardDetailInfo($staticSocietyForgePartLevelInfo['reward_detail_id']);
                    if (!empty($rewardDetailInfo)){
                        $list[] = array(
                            'level'       => $staticSocietyForgePartLevelInfo['level'],
                            'reward_list' => tt_get_view_rewards($rewardDetailInfo['awards']),
                            'society_exp' => $staticSocietyForgePartLevelInfo['society_exp'],
                        );
                    }
                }
            }
        }

        return $list;
    }

    /**
     * @desc 联盟打造
     * @param $type
     * @param $expId
     * @param $num
     * @return array
     * @throws Exception
     */
    public function forge($type, $expId, $num){
        $this->addLock();

        /** @var Model_Static_Parameter $paramModel */
        $paramModel = M("Static_Parameter");
        $noticeStop = $paramModel->getFrontNoticeStop();
        // 维护中 && 不在白名单内
        if ($noticeStop["state"] == 1) { // 停服状态
            E(Constant_Status::PARAM_ERROR);
        }

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_SOCIETY)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        //获取联盟打造部位经验信息
        $staticSocietyForgePartExpInfo = Static_Data::getSocietyForgePartExpInfo($expId);
        if (empty($staticSocietyForgePartExpInfo)){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取联盟打造部位类别列表
        $staticSocietyForgePartTypeList = Static_Data::getSocietyForgePartTypeList();
        if (empty($staticSocietyForgePartTypeList)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])) {
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_FORGE, true);

        //验证打造倍数
        if (!in_array($num, $paraArr['forge_num_list'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $now = tt_time();
        //是否在打造时间内
        $forgeStartHour = strtotime(date("Y-m-d {$paraArr['forge_start_time']}:00"));
        $forgeEndHour   = strtotime(date("Y-m-d {$paraArr['forge_end_time']}:00"));

        if ($now < $forgeStartHour){
            E(Constant_Status::SOCIETY_FORGE_TIME_NOT_START);
        }

        if ($now > $forgeEndHour){
            E(Constant_Status::SOCIETY_FORGE_TIME_IS_OVER);
        }

        //同一个部位并发锁
        if (!$this->addLock(tt_create_rkey(array('SOCIETY_FORGE_PART_LOCK' , $societyId, $type)))){
            E(Constant_Status::PLAYER_LOCKED);
        }

        $day = date('Ymd');
        //获取联盟每日打造信息
        $societyForgeDayInfo = $this->redis->getSocietyForgeDayInfo($societyId, $day);
        //奖杯等级
        $societyForgeDayInfo['cup_level'] = !empty($societyForgeDayInfo['cup_level']) ? $societyForgeDayInfo['cup_level'] : 1;
        //部位等级
        $societyForgeDayInfo['part_'.$type.'_level'] = !empty($societyForgeDayInfo['part_'.$type.'_level']) ? $societyForgeDayInfo['part_'.$type.'_level'] : 1;
        //部位经验
        $societyForgeDayInfo['part_'.$type.'_exp'] = !empty($societyForgeDayInfo['part_'.$type.'_exp']) ? $societyForgeDayInfo['part_'.$type.'_exp'] : 0;
        //打造度
        $societyForgeDayInfo['forge_exp'] = !empty($societyForgeDayInfo['forge_exp']) ? $societyForgeDayInfo['forge_exp'] : 0;

        //部位等级高于奖杯等级。则无法打造
        if ($societyForgeDayInfo['part_'.$type.'_level'] > $societyForgeDayInfo['cup_level']){
            E(Constant_Status::SOCIETY_FORGE_PART_LEVEL_IS_HIGH);
        }

        //获取联盟打造部位等级信息
        $staticSocietyForgePartLevelInfo = Static_Data::getSocietyForgePartLevelInfo($type, $societyForgeDayInfo['part_'.$type.'_level']);
        if (empty($staticSocietyForgePartLevelInfo['upgrade_exp'])){
            E(Constant_Status::SOCIETY_FORGE_PART_LEVEL_IS_MAX);
        }

        $time = tt_time();
        $timeScore = tt_rank_decimal($time);

        //获取玩家联盟每日打造信息
        $playerSocietyForgeDayInfo = $this->redis->getPlayerSocietyForgeDayInfo($this->uid, $day);
        $playerSocietyForgeDayInfo['cost_forge_ticket_num'] = !empty($playerSocietyForgeDayInfo['cost_forge_ticket_num']) ? $playerSocietyForgeDayInfo['cost_forge_ticket_num'] : 0;

        //更新当日首次打造所在联盟ID
        if (empty($playerSocietyForgeDayInfo['first_forge_society_id'])){
            $this->redis->setPlayerSocietyForgeDayInfo($this->uid, $day, array('first_forge_society_id' => $societyId), self::SOCIETY_FORGE_EXPIRE);
        }

        $exchange = array();
        //--1.扣除资源
        if(!empty($paraArr['forge_cost_num'])){
            $costTypeField = Constant_HashMap::$resourceDes[$paraArr['forge_cost_type']];

            $playerResource = Redis('Resource')->getById($this->uid, array($costTypeField));
            $forgeTicket = (int)$playerResource[$costTypeField];

            $diamondRatio = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DIAMOND_RATIO, true);

            if($forgeTicket < $paraArr['forge_cost_num']*$num && !empty($diamondRatio[$paraArr['forge_cost_type']])){
                //转盘券不足，使用钻石抵扣
                M("User_Resource")->diamondDeduction($paraArr['forge_cost_type'] , $paraArr['forge_cost_num']*$num, $exchange);
            }else{
                tt_cost_to_exchange(array(array($paraArr['forge_cost_type'], 0,  $paraArr['forge_cost_num'])), $exchange, $num);
            }

            //计数玩家联盟每日打造信息(消耗打造券数量)
            $this->redis->hIncrByPlayerSocietyForgeDayInfo($this->uid, $day, array('cost_forge_ticket_num' => $paraArr['forge_cost_num']*$num), self::SOCIETY_FORGE_EXPIRE);

            //设置玩家联盟每日打造排行榜
            $score = $playerSocietyForgeDayInfo['cost_forge_ticket_num'] + $paraArr['forge_cost_num']*$num + $timeScore;
            $this->redis->setPlayerSocietyForgeDayRankList($societyId, $day, $this->uid, $score, self::SOCIETY_FORGE_EXPIRE);
        }

        //--2.打造奖励
        if (!empty($paraArr['forge_reward_detail_id'])){
            $rewardDetailInfo = Static_Data::getRewardDetailInfo($paraArr['forge_reward_detail_id']);
            if (!empty($rewardDetailInfo)){
                tt_reward_to_exchange($rewardDetailInfo['awards'], $exchange, $num);
            }
        }

        //新增联盟经验
        $totalAddSocietyExp = $paraArr['forge_society_exp'] * $num;

        $updateSocietyForgeData = array();
        $noticeArr = array();
        //--5.增加打造经验
        if (!empty($staticSocietyForgePartExpInfo['exp'])){
            $newTotalForgeExp = $societyForgeDayInfo['part_'.$type.'_exp'] + ($staticSocietyForgePartExpInfo['exp'] * $num);

            //升级
            if ($newTotalForgeExp >= $staticSocietyForgePartLevelInfo['upgrade_exp']){
                //打造度不能溢出
                $updateSocietyForgeData['part_'.$type.'_exp'] = $staticSocietyForgePartLevelInfo['upgrade_exp'];
                $updateSocietyForgeData['part_'.$type.'_level'] = $societyForgeDayInfo['part_'.$type.'_level'] + 1;
                //本次新增打造度
                $currAddForgeExp = $staticSocietyForgePartLevelInfo['upgrade_exp'] - $societyForgeDayInfo['part_'.$type.'_exp'];

                //打造升级奖励
                $staticNewSocietyForgePartLevelInfo = Static_Data::getSocietyForgePartLevelInfo($type, $updateSocietyForgeData['part_'.$type.'_level']);
                if (!empty($staticNewSocietyForgePartLevelInfo['reward_detail_id'])){
                    $newLevelRewardDetailInfo = Static_Data::getRewardDetailInfo($staticNewSocietyForgePartLevelInfo['reward_detail_id']);
                    if (!empty($newLevelRewardDetailInfo)){
                        tt_reward_to_exchange($newLevelRewardDetailInfo['awards'], $exchange);
                    }
                }

                //打造部件升级新增联盟经验
                if (!empty($staticSocietyForgePartLevelInfo['society_exp'])){
                    $totalAddSocietyExp += $staticSocietyForgePartLevelInfo['society_exp'];
                }

                //是否触发所有部位升级
                if ($updateSocietyForgeData['part_'.$type.'_level'] > $societyForgeDayInfo['cup_level']){
                    $totalNum = 1;

                    foreach ($staticSocietyForgePartTypeList as $typeValue){
                        if ($typeValue == $type){
                            continue;
                        }
                        //部位等级
                        $societyForgeDayInfo['part_'.$typeValue.'_level'] = !empty($societyForgeDayInfo['part_'.$typeValue.'_level']) ? $societyForgeDayInfo['part_'.$typeValue.'_level'] : 1;

                        if ($societyForgeDayInfo['part_'.$typeValue.'_level'] > $societyForgeDayInfo['cup_level']){
                            $totalNum++;
                        }
                    }

                    //奖杯升级
                    if ($totalNum == count($staticSocietyForgePartTypeList)){
                        $updateSocietyForgeData['cup_level'] = $societyForgeDayInfo['cup_level'] + 1;
                        $updateSocietyForgeData['last_upgrade_level_time'] = $now;
                    }
                }

                $noticeArr['part'] = [
                    'type'  => $type,
                    'level' => $updateSocietyForgeData['part_' . $type . '_level']
                ];

                if (!empty($updateSocietyForgeData['cup_level'])){
                    $noticeArr['cup'] = [
                        'level' => $updateSocietyForgeData['cup_level']
                    ];
                }

            }else{
                $updateSocietyForgeData['part_'.$type.'_exp'] = $newTotalForgeExp;
                //本次新增打造度
                $currAddForgeExp = $staticSocietyForgePartExpInfo['exp'] * $num;
            }

            if (!empty($currAddForgeExp)){
                //计数联盟每日打造信息
                $this->redis->hIncrBySocietyForgeDayInfo($societyId, $day, array('forge_exp' => $currAddForgeExp), self::SOCIETY_FORGE_EXPIRE);
                //计数玩家联盟每日打造信息
                $this->redis->hIncrByPlayerSocietyForgeDayInfo($this->uid, $day, array('forge_exp' => $currAddForgeExp), self::SOCIETY_FORGE_EXPIRE);
                //设置联盟每日打造排行榜
                $score = $societyForgeDayInfo['forge_exp'] + $currAddForgeExp + $timeScore;
                $this->redis->setSocietyForgeDayRankList($this->serverId, $day, $societyId, $score, self::SOCIETY_FORGE_EXPIRE);
            }

            //设置联盟每日打造信息
            if (!empty($updateSocietyForgeData)){
                $this->redis->setSocietyForgeDayInfo($societyId, $day, $updateSocietyForgeData, self::SOCIETY_FORGE_EXPIRE);
            }
        }

        //--.增加联盟经验
        if (!empty($totalAddSocietyExp)){
            //设置联盟信息(增加经验)
            $this->redis->setSocietyInfo($societyId, array('exp' => $totalAddSocietyExp));
            //设置玩家联盟每日经验信息
            $this->redis->setPlayerSocietyExpDayInfo($this->uid, $societyId, $day, array('exp' => $totalAddSocietyExp), self::PLAYER_EXP_EXPIRE);

            //获取操纵者玩家昵称
            $playerInfo = Redis('Player')->getPlayerById($this->uid, ['player_name']);

            //--4.添加日志
            $this->addSocietyLogList($societyId, self::LOG_TYPE_FORGE, array('player_name' => $playerInfo['player_name'], 'exp' => $totalAddSocietyExp));
        }

        //--5.联盟等级队列更新
        $this->triggerUpdateSocietyLevel($societyId);

        //--6.获取奖励
        $exchangeRes = M('User_Player')->exchange($exchange);

        M('User_Flag')->triggerFlag($this->uid, 'society');

        $result = array(
            'exchange' => $exchangeRes,
            'upgrade_info' => $noticeArr,
            'society_exp' => $totalAddSocietyExp,
        );

        return $result;
    }

    /**
     * @desc 获取联盟打造每日排行榜
     * @param $offset
     * @param $limit
     * @return array
     * @throws Exception
     */
    public function getSocietyForgeDayRank($offset, $limit){
        //当前玩家的联盟ID
        $currSocietyId = $this->getPlayerSocietyId($this->uid);

        $mySocietyRankInfo = array();

        $day = date('Ymd');
        $societyForgeDayRankList = $this->redis->getSocietyForgeDayRankList($this->serverId, $day, $offset, $offset + $limit - 1);

        $list = array();
        if($societyForgeDayRankList){
            $rank = 1;
            foreach($societyForgeDayRankList as $societyId){
                //格式化联盟打造每日排行榜信息
                $row = $this->_formatSocietyForgeDayRankInfo($societyId, $day, $rank);

                $list[] = $row;

                if ($currSocietyId == $societyId){
                    $mySocietyRankInfo = $row;
                }
                $rank++;
            }
        }

        if($currSocietyId && empty($mySocietyRankInfo)){
            $mySocietyRankInfo = $this->_formatSocietyForgeDayRankInfo($currSocietyId, $day, 0);
        }

        $result = array(
            'list'                 => $list,
            'my_society_rank_info' => $mySocietyRankInfo
        );

        return $result;
    }

    /**
     * @desc 格式化联盟打造每日排行榜信息
     * @param $societyId
     * @param $day
     * @param $rank
     * @return array
     */
    private function _formatSocietyForgeDayRankInfo($societyId, $day, $rank){
        //获取联盟信息
        $societyInfo = $this->redis->getSocietyInfo($societyId);
        //获取联盟每日打造信息
        $societyForgeDayInfo = $this->redis->getSocietyForgeDayInfo($societyId, $day);

        $row = array(
            'id'          => $societyInfo['id'],
            'name'        => $societyInfo['name'],
            'image_list'  => !empty($societyInfo['image_list']) ? json_decode($societyInfo['image_list'], true) : [],
            'level'       => $societyInfo['level'],
            'rank'        => $rank,
            'cup_level'   => !empty($societyForgeDayInfo['cup_level']) ? $societyForgeDayInfo['cup_level'] : 1, //奖杯等级
            'forge_exp'   => !empty($societyForgeDayInfo['forge_exp']) ? $societyForgeDayInfo['forge_exp'] : 0,//打造度
        );

        return $row;
    }

    /**
     * @desc 获取玩家打造每日排行榜
     * @param $offset
     * @param $limit
     * @return array
     * @throws Exception
     */
    public function getPlayerForgeDayRank($offset, $limit){
        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        $myRankInfo = array();

        $day = date('Ymd');
        $playerForgeDayRankList = $this->redis->getPlayerSocietyForgeDayRankList($societyId, $day, $offset, $offset + $limit - 1);

        $list = array();
        if($playerForgeDayRankList){
            $rank = 1;
            foreach($playerForgeDayRankList as $playerId){
                //格式玩家打造每日排行榜信息
                $row = $this->_formatPlayerForgeDayRankInfo($playerId, $day, $rank);

                $list[] = $row;

                if ($this->uid == $playerId){
                    $myRankInfo = $row;
                }
                $rank++;
            }
        }

        if(empty($myRankInfo)){
            $myRankInfo = $this->_formatPlayerForgeDayRankInfo($this->uid, $day, 0);
        }

        $result = array(
            'list'         => $list,
            'my_rank_info' => $myRankInfo
        );

        return $result;
    }

    /**
     * @desc 格式玩家打造每日排行榜信息
     * @param $playerId
     * @param $day
     * @param $rank
     * @return array
     */
    private function _formatPlayerForgeDayRankInfo($playerId, $day, $rank){
        //玩家信息
        $itemPlayerInfo = M('User_Fight')->showPlayerInfo($playerId, Model_User_Lineup::LINEUP_TYPE_SEASON);

        //获取玩家联盟每日打造信息
        $playerSocietyForgeDayInfo = $this->redis->getPlayerSocietyForgeDayInfo($playerId, $day);

        $myRankInfo = array(
            'player_info'           => $itemPlayerInfo,
            'rank'                  => $rank,
            'cost_forge_ticket_num' => !empty($playerSocietyForgeDayInfo['cost_forge_ticket_num']) ? $playerSocietyForgeDayInfo['cost_forge_ticket_num'] : 0, //消耗打造券数量
            'forge_exp'             => !empty($playerSocietyForgeDayInfo['forge_exp']) ? $playerSocietyForgeDayInfo['forge_exp'] : 0,//打造度
        );

        return $myRankInfo;
    }

    /**
     * @desc 获得联盟打造奖杯奖励信息
     * @return array
     * @throws Exception
     */
    public function getForgeCupRewardInfo(){
        $list = array();

        //联盟打造奖杯
        $societyForgeCupList = Static_Data::getSocietyForgeCupList();
        if (!empty($societyForgeCupList)){
            foreach ($societyForgeCupList as $societyForgeCupRow){
                $societyForgeCupInfo = Static_Data::getSocietyForgeCupInfo($societyForgeCupRow['id']);
                $row = array('id' => $societyForgeCupInfo['id'], 'title' => $societyForgeCupInfo['title'], 'cup_reward_list' => array());

                //获取联盟打造奖杯奖励列表
                $societyForgeCupRewardList = Static_Data::getSocietyForgeCupRewardList($societyForgeCupRow['id']);
                if (!empty($societyForgeCupRewardList)){
                    foreach ($societyForgeCupRewardList as $societyForgeCupRewardRow){
                        //获取联盟打造奖杯奖励信息
                        $societyForgeCupRewardInfo = Static_Data::getSocietyForgeCupRewardInfo($societyForgeCupRewardRow['id']);
                        $rewardList['num'] = $societyForgeCupRewardInfo['num'];
                        if (!empty($societyForgeCupRewardInfo['reward_detail_id'])){
                            //获取奖励奖品
                            $rewardDetailInfo = Static_Data::getRewardDetailInfo($societyForgeCupRewardInfo['reward_detail_id']);
                            if (!empty($rewardDetailInfo)){
                                $rewardList['reward_list'] = tt_get_view_rewards($rewardDetailInfo['awards']);
                            }
                        }
                        $row['cup_reward_list'][] = $rewardList;
                    }
                }

                $list[] = $row;
            }
        }

        return $list;
    }

    /**
     * @desc 领取奖杯奖励
     * @param $no
     * @return array
     * @throws Exception
     */
    public function gainForgeCupReward($no){
        $this->addLock();
        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        $day = date('Ymd');
        //是否在时间范围内
        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_FORGE, true);

        $now = tt_time();
        //是否在领奖时间内
        $startHour = strtotime(date("Y-m-d {$paraArr['show_start_time']}:00"));
        $endHour   = strtotime(date("Y-m-d {$paraArr['show_end_time']}:00"));

        //获取联盟每日打造信息
        $societyForgeDayInfo = $this->redis->getSocietyForgeDayInfo($societyId, $day);
        //奖杯等级
        $societyForgeDayInfo['cup_level'] = !empty($societyForgeDayInfo['cup_level']) ? $societyForgeDayInfo['cup_level'] : 1;
        //奖杯领奖信息
        $societyForgeDayInfo['cup_reward_detail'] = !empty($societyForgeDayInfo['cup_reward_detail']) ? json_decode($societyForgeDayInfo['cup_reward_detail'], true) : array();
        //打造度
        $societyForgeDayInfo['forge_exp'] = !empty($societyForgeDayInfo['forge_exp']) ? $societyForgeDayInfo['forge_exp'] : 0;

        //非领奖时间段
        if ($now < $startHour || $now > $endHour){
            //下一个奖杯信息
            $staticNextSocietyForgeCupInfo = Static_Data::getSocietyForgeCupInfo($societyForgeDayInfo['cup_level'] + 1);
            //如果已经打造到了最高级。则状态为可领奖状态
            if (!empty($staticNextSocietyForgeCupInfo['id'])){
                E(Constant_Status::SOCIETY_FORGE_CUP_REWARD_TIME_OUT);
            }
        }

        //是否已经领取过
        //获取玩家联盟每日打造信息
        $playerSocietyForgeDayInfo = $this->redis->getPlayerSocietyForgeDayInfo($this->uid, $day);
        if (!empty($playerSocietyForgeDayInfo['gain_cup_reward_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //是否和首次打造联盟是同一个联盟
        if (!empty($playerSocietyForgeDayInfo['first_forge_society_id']) && $playerSocietyForgeDayInfo['first_forge_society_id'] != $societyId){
            E(Constant_Status::SOCIETY_FORGE_FIRST_NOT_SAME);
        }

        //并发锁
        if (!$this->addLock(tt_create_rkey(array('SOCIETY_GAIN_FORGE_CUP_REWARD_LOCK' , $societyId)))){
            E(Constant_Status::PLAYER_LOCKED);
        }

        //位置有没被领取
        $res = $this->redis->getSocietyForgeDayGainRewardNoScore($societyId, $day, $no);
        if (!empty($res)){
            E(Constant_Status::SOCIETY_FORGE_CUP_REWARD_NO_IS_GAIN);
        }

        //达到最低打造度才有奖励
        if ($societyForgeDayInfo['forge_exp'] < $paraArr['cup_reward_min_forge_exp']){
            M('Common_ErrorResult')->setErrorResult([$paraArr['cup_reward_min_forge_exp']]);
            E(Constant_Status::SOCIETY_FORGE_CUP_REWARD_NOT_ENOUGH);
        }

        //权重
        $weightList = array();
        //获取联盟打造奖杯奖励列表
        $staticSocietyForgeCupRewardList = Static_Data::getSocietyForgeCupRewardList($societyForgeDayInfo['cup_level']);
        if (!empty($staticSocietyForgeCupRewardList)){
            foreach ($staticSocietyForgeCupRewardList as $staticSocietyForgeCupRewardRow){
                //获取联盟打造奖杯奖励信息
                $staticCupRewardInfo = Static_Data::getSocietyForgeCupRewardInfo($staticSocietyForgeCupRewardRow['id']);
                $num = $staticCupRewardInfo['num'];

                //去除已抽中的数量
                if (!empty($societyForgeDayInfo['cup_reward_detail'][$staticCupRewardInfo['id']])){
                    $num = $staticCupRewardInfo['num'] - $societyForgeDayInfo['cup_reward_detail'][$staticCupRewardInfo['id']];
                    $num = ($num > 0) ? $num : 0;
                }
                if (!empty($num) && !empty($staticCupRewardInfo['weight'])){
                    $weightList[$staticCupRewardInfo['id']] = $num*$staticCupRewardInfo['weight'];
                }
            }
        }

        //是否还有足够的奖励
        if (empty($weightList)){
            E(Constant_Status::SOCIETY_FORGE_CUP_REWARD_IS_EMPTY);
        }

        //随机权重
        $chosenId = tt_random_by_weight($weightList);
        $staticCupRewardInfo = Static_Data::getSocietyForgeCupRewardInfo($chosenId);
        if (empty($staticCupRewardInfo['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $reward = Static_Data::getRewardDetailInfo($staticCupRewardInfo['reward_detail_id']);
        if (empty($reward)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        //--1.领取奖励
        $exchange = array();
        if (isset($reward['awards']) && $reward['awards']) {
            tt_reward_to_exchange($reward['awards'], $exchange);
        }

        $exchangeRes = M('User_Player')->exchange($exchange);

        //--2.添加联盟打造每日奖励领取位置列表
        $this->redis->addSocietyForgeDayGainRewardNoList($societyId, $day, $this->uid, $no, self::SOCIETY_FORGE_EXPIRE);

        //--3.更新联盟奖励信息
        $updateCupRewardDetail = $societyForgeDayInfo['cup_reward_detail'];
        if (empty($updateCupRewardDetail[$chosenId])){
            $updateCupRewardDetail[$chosenId] = 1;
        }else{
            $updateCupRewardDetail[$chosenId]++;
        }
        $this->redis->setSocietyForgeDayInfo($societyId, $day, array('cup_reward_detail' => json_encode($updateCupRewardDetail)), self::SOCIETY_FORGE_EXPIRE);
        //--4.更新玩家领奖信息
        $this->redis->setPlayerSocietyForgeDayInfo($this->uid, $day, array('gain_cup_reward_id' => $chosenId, 'gain_cup_reward_time' => tt_time(), 'gain_cup_reward_no' => $no), self::SOCIETY_FORGE_EXPIRE);

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'society');

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 联盟打造未领奖发放邮件奖励
     * @return bool
     * @throws Exception
     */
    public function cronSendForgeReward() {
        $day = date('Ymd', strtotime('-1 day'));

        $lockKey = tt_create_rkey(array('LOCK_SOCIETY_SEND_FORGE_REWARD', $day));
        $lockResult = $this->addLock($lockKey, 86400 * 8, false);
        if(!$lockResult){
            return false;
        }

        $start = 0;
        $count = 1000;

        $societyForgeDayArr = array();
        $messageArr = array();

        //是否在时间范围内
        $paraArr = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_SOCIETY_FORGE, true);

        while (true) {
            $list = Dao('Game_PlayerSocietyForgeDay')->query('day = ? AND gain_cup_reward_time = ? AND forge_exp > ? ', [$day, 0, 0], 'player_id,first_forge_society_id', 'id asc', $start, $count);
            if (empty($list)) {
                break;
            }

            foreach ($list as $info){
                if (empty($info['player_id']) || empty($info['first_forge_society_id'])){
                    continue;
                }

                //获取玩家联盟每日打造信息
                $playerSocietyForgeDayInfo = $this->redis->getPlayerSocietyForgeDayInfo($info['player_id'], $day);
                if (!empty($playerSocietyForgeDayInfo['gain_cup_reward_time'])){
                    continue;
                }

                $societyId = $info['first_forge_society_id'];

                M('User_Player')->setPlayerId($info['player_id']);

                if (empty($societyForgeDayArr[$societyId])){
                    //获取联盟每日打造信息
                    $societyForgeDayInfo = $this->redis->getSocietyForgeDayInfo($societyId, $day);
                    //奖杯等级
                    $societyForgeDayInfo['cup_level'] = !empty($societyForgeDayInfo['cup_level']) ? $societyForgeDayInfo['cup_level'] : 1;
                    //打造度
                    $societyForgeDayInfo['forge_exp'] = !empty($societyForgeDayInfo['forge_exp']) ? $societyForgeDayInfo['forge_exp'] : 0;

                    $societyForgeDayArr[$societyId] = $societyForgeDayInfo;
                }

                if (empty($societyForgeDayArr[$societyId])){
                    continue;
                }

                //联盟达到最低打造度才有奖励
                if (empty($societyForgeDayArr[$societyId]['forge_exp']) || $societyForgeDayArr[$societyId]['forge_exp'] < $paraArr['cup_reward_min_forge_exp']){
                    continue;
                }

                if (empty($societyForgeDayArr[$societyId]['cup_level'])){
                    continue;
                }
                $staticSocietyForgeCupInfo = Static_Data::getSocietyForgeCupInfo($societyForgeDayArr[$societyId]['cup_level']);
                if (empty($staticSocietyForgeCupInfo['message_id'])){
                    continue;
                }
                if (empty($messageArr[$staticSocietyForgeCupInfo['message_id']])){
                    $messageArr[$staticSocietyForgeCupInfo['message_id']] = Static_Data::getMessageById($staticSocietyForgeCupInfo['message_id']);
                }
                if (empty($messageArr[$staticSocietyForgeCupInfo['message_id']])){
                    continue;
                }
                //发送邮件
                M('User_Message')->createPlayerMessage($messageArr[$staticSocietyForgeCupInfo['message_id']]);
                Redis()->commitMulti();
            }
            $start += $count;
            echo '.';
        }
        echo "OK", PHP_EOL;

        return true;
    }

    /**
     * 创建公会阵容(如果不存在阵容)
     * @return array
     * @throws Exception
     */
    public function buildLineup() {
        $newLineupInfo = array();
        //玩家公会Boss阵容复制
        $lineupId = M('User_Lineup')->getLineupIdByType($this->uid, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
        if(empty($lineupId)){
            $lockKey = tt_create_rkey(['LOCK:SOCIETY_BUILD', $this->uid]);
            if (!$this->addLock($lockKey)) {
                E(Constant_Status::PLAYER_LOCKED);
            }
            $lineupInfo = M('User_Lineup')->copyLineup(Model_User_Lineup::LINEUP_TYPE_SEASON, Model_User_Lineup::LINEUP_TYPE_SOCIETY_BOSS);
            if(empty($lineupInfo['lineup_info']['id'])){
                E(Constant_Status::DATA_EXCEPTION);
            }
            $lineupId = $lineupInfo['lineup_info']['id'];
            $lineupAbility = $lineupInfo['lineup_info']['ability'];
            //获取复制阵容格式化数据(返回给前端用)
            $newLineupInfo = M('User_Lineup')->getFormatCopyLineData($lineupInfo);
        } else {
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('ability'));
            $lineupAbility = $lineupInfo['ability'];
        }
        return [$lineupId, $lineupAbility, $newLineupInfo];
    }

    /**
     * 获取工会信息
     * @param $societyId
     * @return array|bool|int|string
     * @throws Exception
     */
    public function getSocietyInfo($societyId) {
        $society = $this->redis->getSocietyInfo($societyId, array('name', 'slogan', 'manifesto', 'image_list', 'num', 'max_num', 'ability', 'leader'));
        if(empty($society)) {
            E(Constant_Status::PARAM_ERROR);
        }
        $society['image_list'] = !empty($society['image_list']) ? json_decode($society['image_list'], true) : array();
        $playerInfo = Redis('Player')->getPlayerById($society['leader'], array('server_id', 'original_server_id'));
        $society['server_id'] = !empty($playerInfo['original_server_id']) ? $playerInfo['original_server_id'] : $playerInfo['server_id'];
        return $society;
    }

    /**
     * @desc 获取跨服联盟信息
     * @param $playerId
     * @return array
     */
    public function getSocietyInfoCross($playerId){
        if(empty($playerId)) {
            $playerId = $this->uid;
        }
        $societyId = $this->getPlayerSocietyId($playerId);
        if(!empty($societyId)){
            $society = $this->redis->getSocietyInfo($societyId);
        }

        $imageList = !empty($society['image_list']) ? json_decode($society['image_list'], true) : [];

        return array('society_id' => $societyId, 'society_name' => !empty($society['name']) ? $society['name'] : '', 'society_image_list' => $imageList);
    }

    /**
     * @desc 创建红包
     * @param $data
     * @return int
     */
    public function createRedPacket($data){
        $id = $this->redis->getSocietyRedPacketCreateId();
        $data['id'] = $id;

        //设置获取联盟红包信息
        $this->redis->setSocietyRedPacketInfo($id, $data, $data['expire_time']);

        //保存联盟红包列表
        $this->redis->addSocietyRedPacketList($data['society_id'], $id);
        return $id;
    }

    /**
     * @desc 领红包
     * @param $redPacketId
     * @return array
     * @throws Exception
     */
    public function gainRedPacket($redPacketId){
        $this->addLock();
        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //获取联盟红包信息
        $societyRedPacketInfo = $this->redis->getSocietyRedPacketInfo($redPacketId);
        //红包是否存在，或者非本联盟的红包
        if (empty($societyRedPacketInfo) || $societyRedPacketInfo['society_id'] != $societyId){
            E(Constant_Status::PARAM_ERROR);
        }

        //获取联盟红包信息
        $staticSocietyRedPacketInfo = Static_Data::getSocietyRedPacketInfo($societyRedPacketInfo['red_packet_id']);

        if (empty($staticSocietyRedPacketInfo)){
            E(Constant_Status::CONFIG_ERROR);
        }
        //红包是否已经被抢完
        if (!empty($societyRedPacketInfo['gain_num']) && $societyRedPacketInfo['gain_num'] >= $staticSocietyRedPacketInfo['red_packet_num']){
            E(Constant_Status::SOCIETY_RED_PACKET_NUM_NOT_ENOUGH);
        }

        //是否已经领取过
        $playerSocietyRedPacketInfo = $this->redis->getPlayerSocietyRedPacketInfo($this->uid, $redPacketId);
        if (!empty($playerSocietyRedPacketInfo['gain_reward_time'])){
            E(Constant_Status::SOCIETY_RED_PACKET_HAS_GAIN);
        }

        //并发锁
        if (!$this->addLock(tt_create_rkey(array('SOCIETY_GAIN_RED_PACKET_LOCK' , $redPacketId)))){
            E(Constant_Status::PLAYER_LOCKED);
        }

        $reward = Static_Data::getRewardDetailInfo($staticSocietyRedPacketInfo['reward_detail_id']);
        if (empty($reward)){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $currTime = tt_time();

        //--1.领取奖励
        $exchange = array();
        if (isset($reward['awards']) && $reward['awards']) {
            tt_reward_to_exchange($reward['awards'], $exchange);
        }
        $exchangeRes = M('User_Player')->exchange($exchange);

        //--2.设置玩家联盟红包信息
        $this->redis->setPlayerSocietyRedPacketInfo($this->uid, $redPacketId, array('gain_reward_time' => $currTime), $this->playerExpireTime);
        //--3.计数获取联盟红包信息
        $this->redis->hIncrBySocietyRedPacketInfo($redPacketId, ['gain_num' => 1]);

        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'society');

        $result = array(
            'exchange'   => $exchangeRes,
        );

        return $result;
    }

    /**
     * @desc 获取红包列表
     * @return array
     * @throws Exception
     */
    public function getRedPacketList(){
        $societyId = $this->getPlayerSocietyId();
        if(empty($societyId)) {
            E(Constant_Status::SOCIETY_NOT_JOIN_IN);
        }

        //联盟不存在或者已经解散
        $society = $this->redis->getSocietyInfo($societyId);
        if(empty($society) || empty($society['state'])){
            E(Constant_Status::SOCIETY_NOT_EXISTS_OR_DISMISS);
        }

        //获取联盟红包列表
        $redPacketList = $this->redis->getSocietyRedPacketList($societyId);

        $list = array();
        if($redPacketList){
            foreach($redPacketList as $redPacketId){
                $societyRedPacketInfo = $this->redis->getSocietyRedPacketInfo($redPacketId);
                if(!empty($societyRedPacketInfo)){
                    //获取联盟红包信息
                    $staticSocietyRedPacketInfo = Static_Data::getSocietyRedPacketInfo($societyRedPacketInfo['red_packet_id']);
                    //玩家联盟红包信息
                    $playerSocietyRedPacketInfo = $this->redis->getPlayerSocietyRedPacketInfo($this->uid, $redPacketId);

                    $list[] = array(
                        'id'                 => $redPacketId,
                        'type'               => $staticSocietyRedPacketInfo['type'],
                        'red_packet_num'     => $staticSocietyRedPacketInfo['red_packet_num'],
                        'gain_num'           => !empty($societyRedPacketInfo['gain_num']) ? $societyRedPacketInfo['gain_num'] : 0,
                        'expire_time'        => $societyRedPacketInfo['expire_time'],
                        'gain_reward_time'   => !empty($playerSocietyRedPacketInfo['gain_reward_time']) ? $playerSocietyRedPacketInfo['gain_reward_time'] : 0,
                        'create_player_info' => M('User_Fight')->showPlayerInfo($societyRedPacketInfo['player_id'], Model_User_Lineup::LINEUP_TYPE_SEASON),
                    );
                }else{
                    //移除过期红包
                    $this->redis->remSocietyRedPacketList($societyId, $redPacketId);
                }
            }
        }

        $result = array(
            'list'         => $list,
        );
        return $result;
    }

    /**
     * @desc 增加广告免费次数
     * @param $subtype
     * @param $num
     * @return true
     */
    public function addAdSignFreeNum($subtype, $num){
        $date = date("Ymd");

        //广告免费次数
        $this->redis->setPlayerSocietySignInfo($this->uid, $subtype, $date, ['ad_society_sign_num' => $num], self::SIGN_EXPIRE);
        //更新红点
        M('User_Flag')->triggerFlag($this->uid, 'society');

        return true;
    }
}

