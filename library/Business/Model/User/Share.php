<?php

/**
 * @Notes:分享
 * 逻辑：A分享给B,B注册后通知A/B等级提升后通知A/B充值成功后通知A  A处理通知逻辑完成相应活动
 * @Interface Model_User_Share
 * @author: Lvzhaoxing
 * @Time: 2023/8/18   13:55
 */
class Model_User_Share extends Model_User_Base {
    const WX_BIND_TYPE = 1;//微信绑定方式
    const CODE_BIND_TYPE = 2;//邀请码绑定方式
    /*********************************************邀请人服操作start*************************************************************/

    /**
     * [createShareUrl 创建分享地址]
     * @param $activityId
     * @Author: Lvzhaoxing
     * @Time: 2023/8/21   14:15
     */
    public function createShareUrl($activityId){
        $now = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo) ||
            empty($activityInfo['state']) ||
            $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_WX_SHARE ||
            $activityInfo['start_time'] > $now ||
            $activityInfo['end_time'] < $now
        ){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //游戏请求平台，获取游戏域名
        $playerInfo = M('User_Player')->getPlayerInfo(['channel','user_code','third_uid']);
        $data = [
            'game_id'=>C('APP_INFO.game_id'),
            'server_id'=>C('APP_INFO.server_id'),
            'time' => tt_time(),
        ];
        $gameUrl = M('User_Share')->getGameUrl($data);
        $data['channel'] = $playerInfo['channel'];
        $data['third_uid'] = $playerInfo['third_uid'];
        $data['user_code'] = $playerInfo['user_code'];
        $data['sign'] = M('Common_Sign', C('APP_INFO.game_to_game_private_key'))->getSign($data);//游戏-游戏的签名
        $shareUrl = $gameUrl.'/share.html?'.base64_encode(http_build_query($data));
        return $shareUrl;
    }

    /**
     * [shareNumTrigger 分享次数+1]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/17   20:25
     */
    public function shareNumTrigger($activityId){
        $now = tt_time();
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo) ||
            empty($activityInfo['state']) ||
            $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_WX_SHARE ||
            $activityInfo['start_time'] > $now ||
            $activityInfo['end_time'] < $now
        ){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $this->addLock();
        $data = [
            'type' => Constant_Param::ACTIVITY_WX_SHARE_NUM
        ];
        return $this->sourceTrigger($data);
    }

    /**
     * [sourceRegTrigger 被邀请人注册回调账号源]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/8/18   11:03
     */
    public function sourceRegTrigger($userCode, $invitedThirdUid, $bindType, $bindTime){
        $now = tt_time();
        $playerId = Redis('Player')->getPlayerIdByCode($userCode);
        if(empty($playerId) || empty($invitedThirdUid)){
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }
        M('User_Player')->setPlayerId($playerId);
        $data = [
            'type' => Constant_Param::ACTIVITY_WX_SHARE_INVITE_NUM,
        ];

        //活动有效性(微信分享和邀请码分享是2个活动)
        if($bindType == 1){//微信
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_WX_SHARE);
        }else{
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_CODE_SHARE);
        }
        if (empty($activityInfo)) {//被邀请人绑定后邀请人才开活动 不生效
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if(!empty($bindTime) && $bindTime < $activityInfo['start_time']) {
            E(Constant_Status::ACTIVITY_NOT_BEGIN);
        }
        //活动批次号
        $batchNo = date('Ymd', $activityInfo['start_time']).'0';

        //同一个third_uid只能绑定一次（多区服third_uid相同）
        $playerShareInvitedInfo = Redis('ShareInvited')->getShareInvitedInfo($this->uid, $batchNo, $invitedThirdUid, ['invited_num']);
        if(!empty($playerShareInvitedInfo['invited_num'])){
            E(Constant_Status::SHARE_SERVER_EXIETS);
        }
        $result = $this->sourceTrigger($data);
        if($result){//在邀请人服记录被邀请人的注册数
            Redis('ShareInvited')->addShareInvitedThirdUid($this->uid, $batchNo, $invitedThirdUid, $this->playerExpireTime);
            //设定初始值
            Redis('ShareInvited')->setShareInvited($this->uid, $batchNo, $invitedThirdUid, ['invited_level'=>1, 'invited_amount'=>0,'bind_time'=>$now], $this->playerExpireTime);
        }
        return $result;
    }

    /**
     * [sourceLevelTrigger 被邀请人等级提升回调账号源]
     * @param $userCode
     * @param $level
     * @return bool
     * @Author: Lvzhaoxing
     * @Time: 2023/8/18   16:22
     */
    public function sourceLevelTrigger($userCode, $invitedThirdUid, $level,$bindType, $bindTime){
        $playerId = Redis('Player')->getPlayerIdByCode($userCode);//邀请人的信息
        if(empty($playerId) || empty($invitedThirdUid)){
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }
        M('User_Player')->setPlayerId($playerId);
        //活动有效性(微信分享和邀请码分享是2个活动)
        if($bindType == 1){//微信
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_WX_SHARE);
        }else{
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_CODE_SHARE);
        }
        if (empty($activityInfo) || $bindTime < $activityInfo['start_time']) {//被邀请人绑定后邀请人才开活动 不生效
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //活动批次号
        $batchNo = date('Ymd', $activityInfo['start_time']).'0';
        $data = [
            'type' => Constant_Param::ACTIVITY_WX_SHARE_LEVEL,
            'batch_no' => $batchNo,
            'invited_third_uid' => $invitedThirdUid,
            'level' => $level,
            'bind_type' => $bindType,
        ];
        //已绑定才能累计
        $playerShareInvitedInfo = Redis('ShareInvited')->getShareInvitedInfo($this->uid, $batchNo, $invitedThirdUid, ['invited_level']);
        if(empty($playerShareInvitedInfo['invited_level'])){
            E(Constant_Status::SHARE_SERVER_EXIETS);
        }
        $result = $this->sourceTrigger($data);
        if($result){//在邀请人服记录被邀请人的等级
            Redis('ShareInvited')->setShareInvited($this->uid, $batchNo, $invitedThirdUid, ['invited_level'=>$level], $this->playerExpireTime);
        }
        return $result;
    }

    /**
     * [sourcePayTrigger 被邀请人充值成功回调账号源]
     * @param $userCode
     * @param $amount
     * @return bool
     * @Author: Lvzhaoxing
     * @Time: 2023/8/18   16:29
     */
    public function sourcePayTrigger($userCode, $invitedThirdUid, $amount, $bindType, $bindTime){
        $playerId = Redis('Player')->getPlayerIdByCode($userCode);//查询邀请人
        if(empty($playerId) || empty($invitedThirdUid)){
            E(Constant_Status::PLATFORM_PLAYER_NOT_EXISTS);
        }
        M('User_Player')->setPlayerId($playerId);
        //活动有效性(微信分享和邀请码分享是2个活动)
        if($bindType == 1){//微信
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_WX_SHARE);
        }else{
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_CODE_SHARE);
        }
        if (empty($activityInfo) || $bindTime < $activityInfo['start_time']) {//被邀请人绑定后邀请人才开活动 不生效
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //活动批次号
        $batchNo = date('Ymd', $activityInfo['start_time']).'0';
        $data = [
            'type' => Constant_Param::ACTIVITY_SHARE_PAY,
            'batch_no' => $batchNo,
            'invited_third_uid' => $invitedThirdUid,
            'amount' => $amount,
            'bind_type' => $bindType,
        ];

        //已绑定才能累计
        $playerShareInvitedInfo = Redis('ShareInvited')->getShareInvitedInfo($this->uid, $batchNo, $invitedThirdUid, ['invited_level']);
        if(empty($playerShareInvitedInfo['invited_level'])){
            E(Constant_Status::SHARE_SERVER_EXIETS);
        }
        $result = $this->sourceTrigger($data);
        if($result){//在邀请人服记录被邀请人的金额
            Redis('ShareInvited')->incrShareInvited($this->uid, $batchNo, $invitedThirdUid, 'invited_amount', $amount, $this->playerExpireTime);
        }
        return $result;
    }

    /**
     * [getShareCode 邀请码分享，获取邀请码]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/21   15:15
     */
    public function getShareCode(){
        $now = tt_time();
        $playerInfo = M('User_Player')->getPlayerInfo(['channel','user_code','third_uid']);
        $data = [
            'game_id' => C('APP_INFO.game_id'),
            'server_id' => C('APP_INFO.server_id'),
            'channel' => $playerInfo['channel'],
            'time' => $now,
            'user_code' => $playerInfo['user_code'],
            'third_uid' => $playerInfo['third_uid'],
        ];
        $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
        $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/saveShareCode', $data);
        $result = json_decode($result , true);
        if(!isset($result['status']) || $result['status'] < 0 || empty($result['result']['share_code'])){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL, $result['message'] ?? '');
        }
        return $result['result']['share_code'];
    }

    /*********************************************邀请人服操作end*************************************************************/




    /*********************************************被邀请人服操作start*************************************************************/
    /**
     * [shareInvitedRegTrigger 被邀请人注册时触发(建立绑定关系)：通知源账号]
     * @param $params
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/17   16:53
     */
    public function shareInvitedRegTrigger($params){//thirdUser
        $now = tt_time();
        $postSign = $params['share_sign'];
        $data = [
            'game_id'=>$params['share_game_id'],
            'server_id'=>$params['share_server_id'],
            'channel'=>$params['share_channel'],
            'time' => $params['share_time'],
            'third_uid'=>$params['share_third_uid'],
            'user_code'=>$params['share_user_code'],
        ];
        $sign = M('Common_Sign', C('APP_INFO.game_to_game_private_key'))->getSign($data);
        if($sign != $postSign){//防止数据篡改
            return false;
        }
        //非同渠道
        if($params['tz_channel'] != $data['channel']){
            return false;
        }
        //同渠道同三方账号
        if($params['tz_third_uid'] == $data['third_uid']){
            return false;
        }
        $batchNo = 0;
        //绑定的不能再绑
        $playerShareRelationInfo = Redis('ShareRelation')->getShareRelationInfo($this->uid, $batchNo, ['bind_time']);
        if(!empty($playerShareRelationInfo['bind_time'])){
            return false;
        }
        //通知邀请人服
        $result = $this->noticeSource($data['game_id'], $data['server_id'], $data['channel'], $data['user_code'], Constant_Param::ACTIVITY_WX_SHARE_INVITE_NUM, ['bind_time'=>$now, 'third_uid'=>$params['tz_third_uid'], 'bind_type'=>self::WX_BIND_TYPE]);
        if(!isset($result['status']) || $result['status'] < 0){
            return false;
        }
        if($result['result']){
            //绑定类型
            Redis('PlayerExtra')->savePlayerExtra($this->uid, ['share_invited_bind_type'=>self::WX_BIND_TYPE], $this->playerExpireTime);
            //记录邀请关系
            Redis('ShareRelation')->setShareRelation($this->uid, $batchNo,['bind_time'=>$now,'share_invite_channel'=>$data['channel'],'share_invite_server_id'=>$data['server_id'], 'share_invite_third_uid'=>$data['third_uid'],'share_invite_user_code'=>$data['user_code']], $this->playerExpireTime);
        }
        return true;
    }


    /**
     * [levelUpShareTrigger 被邀请人升级：通知源账号]
     * @param $level
     * @Author: Lvzhaoxing
     * @Time: 2023/8/18   13:32
     */
    public function levelUpShareTrigger($level){
        $batchNo = 0;
        //当前玩家是否是受邀玩家
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['share_invited_bind_type']);
        if(empty($playerExtraInfo['share_invited_bind_type'])){
            return false;
        }
        if((int)$playerExtraInfo['share_invited_bind_type'] == 2){//邀请码方式，需要检测当前服的活动
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_CODE_SHARE);
            if(empty($activityInfo)){
                return false;
            }
            //活动批次号
            $batchNo = date('Ymd', $activityInfo['start_time']).'0';
        }
        //当前玩家是否是受邀玩家(是否已绑定)
        $playerShareRelationInfo = Redis('ShareRelation')->getShareRelationInfo($this->uid, $batchNo,['bind_time','share_invite_channel','share_invite_server_id', 'share_invite_user_code','share_invite_third_uid']);
        if(empty($playerShareRelationInfo['bind_time'])){
            return false;
        }
        //渠道检测
        if(!$this->checkSharePlayer($playerShareRelationInfo['share_invite_channel'], $playerShareRelationInfo['share_invite_third_uid'])){
            return false;
        }
        $playerInfo = M('User_Player')->getPlayerInfo(['third_uid']);
        //通知邀请人服
        $result = $this->noticeSource(C('APP_INFO.game_id'), $playerShareRelationInfo['share_invite_server_id'], $playerShareRelationInfo['share_invite_channel'], $playerShareRelationInfo['share_invite_user_code'], Constant_Param::ACTIVITY_WX_SHARE_LEVEL, ['level'=>$level, 'bind_time'=>$playerShareRelationInfo['bind_time'],'third_uid'=>$playerInfo['third_uid']]);
        if(!isset($result['status']) || $result['status'] < 0 || !$result['result']){
            return false;
        }
        return $result;
    }

    /**
     * [rechargeShareTrigger 被邀请人充值：通知源账号]
     * @Author: Lvzhaoxing
     * @Time: 2023/8/18   10:48
     */
    public function rechargeShareTrigger($playerId, $amount){
        M('User_Player')->setPlayerId($playerId);
        $batchNo = 0;
        //当前玩家是否是受邀玩家
        $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['share_invited_bind_type']);
        if(empty($playerExtraInfo['share_invited_bind_type'])){
            return false;
        }
        if((int)$playerExtraInfo['share_invited_bind_type'] == 2){//邀请码方式，需要检测当前服的活动
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_CODE_SHARE);
            if(empty($activityInfo)){
                return false;
            }
            //活动批次号
            $batchNo = date('Ymd', $activityInfo['start_time']).'0';
        }

        //当前玩家是否是受邀玩家(是否已绑定)
        $playerShareRelationInfo = Redis('ShareRelation')->getShareRelationInfo($this->uid, $batchNo, ['bind_time','share_invite_channel','share_invite_server_id', 'share_invite_user_code','share_invite_third_uid']);
        if(empty($playerShareRelationInfo['bind_time'])){
            return false;
        }
        //渠道检测
        if(!$this->checkSharePlayer($playerShareRelationInfo['share_invite_channel'], $playerShareRelationInfo['share_invite_third_uid'])){
            return false;
        }
        $playerInfo = M('User_Player')->getPlayerInfo(['third_uid']);
        //通知邀请人服
        $result = $this->noticeSource(C('APP_INFO.game_id'), $playerShareRelationInfo['share_invite_server_id'], $playerShareRelationInfo['share_invite_channel'], $playerShareRelationInfo['share_invite_user_code'], Constant_Param::ACTIVITY_SHARE_PAY, ['amount'=>$amount, 'bind_time'=>$playerShareRelationInfo['bind_time'], 'third_uid'=>$playerInfo['third_uid']]);
        if(!isset($result['status']) || $result['status'] < 0){
            return false;
        }
        return $result;
    }


    /**
     * [saveShareCode 绑定关系（被邀请人 输入邀请码）]
     * 检测本服活动有效性-》检测邀请人服活动有效性-》检测邀请码有效性
     * @Author: Lvzhaoxing
     * @Time: 2023/8/21   19:25
     */
    public function saveShareCode($shareCode, $activityId){
        $this->addLock();
        $now = tt_time();
        //活动有效性(本服的)
        $activityInfo = Static_Data::getActivityInfo($activityId);
        if(empty($activityInfo) ||
            empty($activityInfo['state']) ||
            $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_CODE_SHARE ||
            $activityInfo['start_time'] > $now ||
            $activityInfo['end_time'] < $now
        ){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $activityList = Static_Data::getActivityList($this->serverId, $activityInfo['group']);
        if(!in_array($activityId, array_column($activityList, 'id'))){//不属于当前区的活动
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        //获取批次号
        $batchNo = date('Ymd', $activityInfo['start_time']).'0';
        //检测是否已经存在绑定关系
        $playerShareRelationInfo = Redis('ShareRelation')->getShareRelationInfo($this->uid, $batchNo, [
            'bind_time','share_invite_channel','share_invite_server_id','share_invite_user_code'
        ]);
        if(!empty($playerShareRelationInfo['bind_time'])){
            E(Constant_Status::SHARE_BIND_EXIST);
        }

        $playerInfo = M('User_Player')->getPlayerInfo(['channel','third_uid']);
        //获取邀请码有效性(返回share_code表)
        $platfromShareCodeInfo = $this->checkShareCode($shareCode);
        //同渠道限制
        if($playerInfo['channel'] != $platfromShareCodeInfo['channel']){
            E(Constant_Status::SHARE_CHANNEL);
        }
        //是不是同一个人
        if($platfromShareCodeInfo['third_uid'] == $playerInfo['third_uid']){
            E(Constant_Status::SHARE_USER);
        }
        //验证code一致性
        if($shareCode != $platfromShareCodeInfo['code']){
            E(Constant_Status::SHARE_UN_CODE);
        }
        //验证是否当前玩家是否已经被邀请码的玩家绑定过(不能互相绑定(third_uid相同也不行)，只能单向绑定)
        $playerShareInvitedInfo = Redis('ShareInvited')->getShareInvitedInfo($this->uid, $batchNo, $platfromShareCodeInfo['third_uid'], ['bind_time']);
        if(!empty($playerShareInvitedInfo['bind_time'])){
            E(Constant_Status::SHARE_MUTUAL_BIND);
        }
        //通知邀请人服(bind_time用来比较邀请人服的活动时间，活动开启时间必须大于活动开始时间)
        $result = $this->noticeSource(C('APP_INFO.game_id'), C('APP_INFO.server_id'), $platfromShareCodeInfo['channel'], $platfromShareCodeInfo['user_code'], Constant_Param::ACTIVITY_WX_SHARE_INVITE_NUM, ['bind_time'=>$now, 'third_uid'=>$playerInfo['third_uid']]);
        if(!isset($result['status']) || $result['status'] < 0 || !$result['result']){
            E($result['message'] ?? Constant_Status::PARAM_ERROR);
        }
        //绑定类型
        Redis('PlayerExtra')->savePlayerExtra($this->uid, ['share_invited_bind_type'=>self::CODE_BIND_TYPE], $this->playerExpireTime);
        //记录邀请关系
        Redis('ShareRelation')->setShareRelation($this->uid, $batchNo,['bind_time'=>$now,'share_invite_channel'=>$platfromShareCodeInfo['channel'],'share_invite_server_id'=>$platfromShareCodeInfo['server_id'], 'share_invite_third_uid'=>$platfromShareCodeInfo['third_uid'],'share_invite_user_code'=>$platfromShareCodeInfo['user_code']], $this->playerExpireTime);
        //触发活动任务
        M('Common_Tracer')->activity([
            Constant_Param::ACTIVITY_SHARE_NUM => 1,
        ], $this->uid, tt_time());
        return $result['result'];
    }

    /**
     * [checkShareCode 检测分享码的有效性]
     * @param $shareCode
     * @Author: Lvzhaoxing
     * @Time: 2023/8/21   20:04
     */
    private function checkShareCode($shareCode){
        $now = tt_time();
        $data = [
            'share_code' => $shareCode,
            'time' => $now,
        ];
        $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
        $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/getShareCode', $data);
        $result = json_decode($result , true);
        if(!isset($result['status']) || $result['status'] < 0){
            E(Constant_Status::SHARE_UN_CODE, $result['message'] ?? '');
        }
        return $result['result'];
    }

    /*********************************************被邀请人服操作end*************************************************************/


    /**
     * [getGameUrl 获取游戏地址，通过平台获取]
     * @param $data['game_id','server_id']必要参数
     * game_id+server_id:目的是获取游戏web地址
     * channel/third_uid:检测只有同区服才可以被邀请
     * user_code:定位是邀请人(不需要third_uid,游戏web地址已经决定是哪个服务器)
     * @return mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/17   14:18
     */
    public function getGameUrl($data){
        $data['sign'] = M('Common_Sign', C('APP_INFO.api.private_key'))->getSign($data);
        $result = tt_send_post(C('APP_INFO.api.domain').'/Platform/getGameServerInfo', $data);
        $result = json_decode($result , true);
        if(!isset($result['status']) || $result['status'] < 0){
            E(Constant_Status::PLATFORM_PARAM_ILLEGAL, $result['message'] ?? '');
        }
        return $result['result']['inside_url'];
    }


    /**
     * [sourceTrigger 邀请的人/被邀请的人 触发事件]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/8/17   17:00
     */
    private function sourceTrigger($data){
        $nowTime = tt_time();
        switch ($data['type']){
            case Constant_Param::ACTIVITY_WX_SHARE_NUM://分享次数(邀请人触发的)
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_WX_SHARE_NUM => 1,
                ], $this->uid, $nowTime);
                break;
            case Constant_Param::ACTIVITY_WX_SHARE_INVITE_NUM://邀请人数(被邀请人触发)
                M('Common_Tracer')->activity([
                    Constant_Param::ACTIVITY_WX_SHARE_INVITE_NUM => 1,
                ], $this->uid, $nowTime);
                break;
            case Constant_Param::ACTIVITY_WX_SHARE_LEVEL://被邀请的等级(被邀请人触发)
                if(empty($data['level'])){
                    return false;
                }
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $this->uid, 'updateSharePlayerActivityType', [
                    'player_id' => $this->uid,
                    'batch_no' => $data['batch_no'],
                    'invited_third_uid' => $data['invited_third_uid'],
                    'bind_type' => $data['bind_type'],
                    'level' => $data['level'],
                ]);

                break;
            case Constant_Param::ACTIVITY_SHARE_PAY://被邀请人的充值(被邀请人触发)
                if(!isset($data['amount']) || empty($data['amount'])){
                    return false;
                }
                Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $this->uid, 'updateSharePlayerActivityType', [
                    'player_id' => $this->uid,
                    'batch_no' => $data['batch_no'],
                    'invited_third_uid' => $data['invited_third_uid'],
                    'bind_type' => $data['bind_type'],
                    'amount' => $data['amount'],
                ]);
                break;
            default:
                return false;
                break;
        }
        return true;
    }




    /**
     * [checkSharePlayer 检测被邀请的玩家是否可以通知邀请人]
     * @param $channel  邀请人的渠道
     * @param $thirdUid 邀请人的三方id
     * @return false|void
     * @Author: Lvzhaoxing
     * @Time: 2023/8/18   12:02
     */
    private function checkSharePlayer($channel, $thirdUid){
        $playerInfo = M('User_Player')->getPlayerInfo(['channel', 'third_uid']);
        //非同渠道
        if($playerInfo['channel'] != $channel){
            return false;
        }
        //同渠道同三方账号
        if($playerInfo['third_uid'] == $thirdUid){
            return false;
        }
        return true;
    }

    /**
     * [noticeSource 通知邀请人服]
     * @param $shareGameId 邀请人的游戏id
     * @param $shareServerId 邀请人的区服
     * @param $shareChannel 邀请人的渠道
     * @param $shareUserCode 邀请人的user_code
     * @param $type 类型
     * @param $otherParams 额外的透传数据如["amount"=>100]
     * @return mixed
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/8/18   16:10
     */
    private function noticeSource($shareGameId, $shareServerId, $shareChannel, $shareUserCode, $type, $otherParams=[]){
        $data = [];
        $data['game_id'] = $shareGameId;
        $data['server_id'] = $shareServerId;
        $data['channel'] = $shareChannel;
        $data['user_code'] = $shareUserCode;
        //通知源账号（需要先通知平台获取源账号所在地址）
        $data['type'] = $type;
        $data['time'] = tt_time();
        $data = $data+$otherParams;
        if(isset($otherParams['bind_type'])){//注册时
            $data['bind_type'] = $otherParams['bind_type'];
        }else{
            $playerExtraInfo = Redis('PlayerExtra')->getPlayerExtraById($this->uid, ['share_invited_bind_type']);
            $data['bind_type'] = (int)$playerExtraInfo['share_invited_bind_type'];
        }
        $gameUrl = $this->getGameUrl($data);
        $data['sign'] = M('Common_Sign', C('APP_INFO.game_to_game_private_key'))->getSign($data);//游戏-游戏的签名
        $result = tt_send_post($gameUrl.'/api/shareNotice', $data);//通知邀请人服
        $result = json_decode($result , true);
        return $result;
    }

    /**
     * [queueUpdateShare 被邀请人等级/充值回调]
     * @param $data
     * @Author: Lvzhaoxing
     * @Time: 2023/8/25   11:03
     */
    public function queueUpdateShare($data){
        $now = tt_time();
        $this->setPlayerId($data['player_id']);
        $playerShareInvitedInfo = Redis('ShareInvited')->getShareInvitedInfo($this->uid, $data['batch_no'], $data['invited_third_uid'], ['bind_time']);
        if(!isset($data['bind_type']) || empty($data['bind_type'])){
            return false;
        }
        $bindType = (int)$data['bind_type'];
        if($bindType == 1){//微信分享
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_WX_SHARE);
        }else if($bindType == 2){//邀请码分享
            $activityInfo = Static_Data::getTypeActivityValidTime($this->serverId, Constant_Param::ACTIVITY_TYPE_CODE_SHARE);
        }
        if (empty($activityInfo) || (int)$playerShareInvitedInfo['bind_time'] < $activityInfo['start_time']) {//被邀请人绑定后邀请人才开活动 不生效
            return false;
        }
        //活动批次号
        $batchNo = date('Ymd', $activityInfo['start_time']).'0';
        if($batchNo != $data['batch_no']){//不是同一个活动
            return false;
        }
        //被邀请人集合
        $invitedList = Redis('ShareInvited')->getShareInvitedThirdUid($this->uid, $batchNo);
        $playerShareInvitedList = Redis('ShareInvited')->pipeGetShareInvitedList($this->uid, $batchNo, $invitedList, ['invited_level','invited_amount']);
        //明细
        $activityDetailList = Static_Data::getActivityDetailList($activityInfo['id']);
        foreach ($activityDetailList as $key=>$activityIds){
            $detailId = $activityIds['id'];
            $detailInfo = Static_Data::getActivityDetailInfo($detailId);
            if($detailInfo['cond_type'] == Constant_Param::ACTIVITY_WX_SHARE_LEVEL){//等级
                $type = Constant_Param::ACTIVITY_WX_SHARE_LEVEL;
                $num = 0;//人数
                foreach ($playerShareInvitedList as $shareInvitedInfo){
                    if($detailInfo['cond_refer_contain']){
                        if($shareInvitedInfo['invited_level'] >= $detailInfo['cond_refer']){
                            $num ++;
                        }
                    }else{
                        if($shareInvitedInfo['invited_level'] > $detailInfo['cond_refer']){
                            $num ++;
                        }
                    }
                }
            }else if($detailInfo['cond_type'] == Constant_Param::ACTIVITY_SHARE_PAY){//充值
                $type = Constant_Param::ACTIVITY_SHARE_PAY;
                $num = 0;//人数
                foreach ($playerShareInvitedList as $shareInvitedInfo){
                    if($detailInfo['cond_refer_contain']){
                        if($shareInvitedInfo['invited_amount'] >= $detailInfo['cond_refer']){
                            $num ++;
                        }
                    }else{
                        if($shareInvitedInfo['invited_amount'] > $detailInfo['cond_refer']){
                            $num ++;
                        }
                    }
                }
            }else{
                continue;
            }
            if($num > 0){
                M('Common_Tracer')->activity([
                    $type => $num,
                ], $this->uid, $now,[
                    $type => $detailInfo['cond_refer']
                ]);
            }
        }
        Redis()->commitMulti();
        return true;
    }

    /**
     * 组装分享人信息
     * @return mixed
     */
    public function getShareInfo($activityId) {
        $activityInfo = Static_Data::getActivityInfo($activityId);
        $now = tt_time();
        if(empty($activityInfo) ||
            empty($activityInfo['state']) ||
            $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_WX_SHARE ||
            $activityInfo['start_time'] > $now ||
            $activityInfo['end_time'] < $now
        ){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        $playerInfo = Redis('Player')->getPlayerById($this->uid, ['channel','user_code','third_uid']);
        $shareData['game_id'] = C('APP_INFO.game_id');
        $shareData['server_id'] = C('APP_INFO.server_id');
        $shareData['time'] = $now;
        $shareData['channel'] = $playerInfo['channel'];
        $shareData['third_uid'] = $playerInfo['third_uid'];
        $shareData['user_code'] = $playerInfo['user_code'];
        $shareData['sign'] = M('Common_Sign', C('APP_INFO.game_to_game_private_key'))->getSign($shareData);//游戏-游戏的签名
        $shareData['activity_id'] = $activityId;

        return $shareData;
    }
}