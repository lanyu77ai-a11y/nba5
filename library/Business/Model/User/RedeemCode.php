<?php


/**
 * 兑换码
 * Class Model_User_Redeemcode
 */
class Model_User_RedeemCode extends Model_User_Base {

    //兑换码记录前端最大显示个数
    const MAX_REDEEM_CODE_LIST = 3;

    /**
     * 获得玩家使用兑换码记录
     */
    public function getPlayerRedeemList(){
        $result['list'] = array();
        $redeemList = Redis('RedeemCode')->getPlayerRedeemCodeList($this->uid);
        if($redeemList){
            foreach($redeemList as $playerRedeemId){
                $playerRedeem = Redis('RedeemCode')->getPlayerRedeemCode($playerRedeemId);
                if(empty($playerRedeem)){
                    Redis('RedeemCode')->delPlayerRedeemCodeList($this->uid, $playerRedeemId);
                    continue;
                }
                $thridContent = $playerRedeem['third_redeem_content'];
                $content = empty($thridContent)?$playerRedeem['redeem_content']:$thridContent;
                if(count($result['list']) < self::MAX_REDEEM_CODE_LIST){
                    $result['list'][] = array(
                        'redeem_content'=>$content,
                    );
                }else{
                    Redis('RedeemCode')->delPlayerRedeemCodeList($this->uid, $playerRedeemId);
                }
            }
        }
        return $result;
    }

    /**
     * 玩家使用兑换码
     * @param $content
     * @return array|bool
     * @throws Exception
     */
    public function getAvailableRedeem($content){
        $this->addLock();
        $nowTime = tt_time();
        $content = strtoupper($content);
        $redeemCode = Static_Data::getRedeemCodeInfo($content);//优先区服兑换码
        //静态数据过期，则走DB查询
        if (!$redeemCode) {
            $redeemCode = Static_DbData::getRedeemCodeInfo($content);
            //这里不用重置缓存,最终会走到修改兑换码使用次数逻辑
        }

        //不存在该兑换码
        if (empty($redeemCode['state'])){
            E(Constant_Status::ERROR_REDEEM_CONTENT);
        }

        //如果有指定服务器，则需要验证服务器
        if (!empty($redeemCode['server_id']) && $redeemCode['server_id'] != $this->serverId){
            E(Constant_Status::ERROR_REDEEM_CONTENT);
        }

        //兑换时间限制(再次检查缓存数据)
        if($nowTime < $redeemCode['start_time'] || $nowTime >= $redeemCode['expire_time']){
            E(Constant_Status::ERROR_REDEEM_CONTENT) ;
        }

        $player = Redis('Player')->getPlayerById($this->uid);
        //游客限制
        if(!$redeemCode['for_guest']){
            if(!empty($player['is_guest']) && !Constant_Param::GUEST_AVAILABLE_PAYMENT){
                E(Constant_Status::GUEST_ERROR);
            }
        }
        //限制使用条件
        if(!empty($redeemCode['conditions'])){
            $this->isCodeAvailabel($redeemCode['conditions'], $player, $nowTime);
        }
        //渠道限制
        if(!empty($redeemCode['platform'])){
            if(strcasecmp($redeemCode['platform'] , $player['channel']) !== 0){
                E(Constant_Status::REDEEM_CANNOT_USE);
            }
        }

        $usedRedeemCode = Redis('RedeemCode')->getRedeemCodeInfo($redeemCode['id']);
        //已被使用完毕
        if(!empty($usedRedeemCode['finish_time']) || (!empty($usedRedeemCode['used_times']) && $usedRedeemCode['used_times'] >= $redeemCode['redeem_times']) || $redeemCode['used_times'] >= $redeemCode['redeem_times']){
            if($redeemCode['redeem_times'] > 1){
                E(Constant_Status::REDEEM_TOP_OF_USE_TIMES);
            }else{
                E(Constant_Status::REDEEM_CONTENT_ALREADY_TOKEN);
            }
        }
        //同渠道，同批次 单个玩家限制兑换次数
        $usedTimes = Redis('RedeemCode')->getRedeemCodeTypeTimes($this->uid, $redeemCode['channel'], $redeemCode['batch']);
        if(!empty($usedTimes)){
            if($usedTimes >= $redeemCode['single_repeat_times']){
                E(Constant_Status::REDEEM_OUT_OF_USE_TIMES);
            }
        }
        //单个兑换码使用加锁限制
        $lockKey = 'redeem_code_lock:'.$redeemCode['id'];
        if (!$this->addLock($lockKey)){
            E(Constant_Status::PLAYER_LOCKED);
        }
        //开始发放奖励
        $rewardList =  Static_Data::getRewardDetailInfo($redeemCode['reward_detail_id']);
        $exchange = array();
        if(isset($rewardList['awards']) && $rewardList['awards']) {
            foreach($rewardList['awards'] as $award) {
                tt_reward_to_exchange(array($award), $exchange);
            }
        }
        $exchangeResult = M('User_Player')->exchange($exchange);
        //创建玩家兑换记录
        $playerRedeemId = $this->createPlayerRedeem($redeemCode);
        $result = array('exchange'=>$exchangeResult, 'player_redeem_code_id'=>$playerRedeemId);
        return $result;
    }

    /**
     * 创建玩家使用兑换码记录
     */
    public function createPlayerRedeem($redeemCode){
        $nowTime = tt_time();
        $playerRedeemId = Redis('RedeemCode')->getPlayerRedeemCodeCreateId();
        $data = array(
            'id'=>$playerRedeemId,
            'player_id'=>$this->uid,
            'redeem_id'=>$redeemCode['id'],
            'channel'=>$redeemCode['channel'],
            'batch'=>$redeemCode['batch'],
            'channel_batch'=>$redeemCode['channel'].'_'.$redeemCode['batch'],
            'redeem_content'=>$redeemCode['redeem_content'],
            'third_redeem_content'=>$redeemCode['third_redeem_content'],
            'create_time'=>$nowTime,
        );
        //三天有效
        $expireTime = $nowTime + 86400 * 3;
        //新增玩家使用记录
        Redis('RedeemCode')->setPlayerRedeemCode($playerRedeemId, $data, $expireTime);
        Redis('RedeemCode')->addPlayerRedeemCodeList($this->uid, $playerRedeemId , $nowTime, $this->playerExpireTime);
        Redis('RedeemCode')->addRedeemCodeTypeTimes($this->uid, $redeemCode['channel'], $redeemCode['batch'], $this->playerExpireTime);
        $redeemCodeExpire = $redeemCode['expire_time'] + 86400 * 15;
        $allUsedTimes = Redis('RedeemCode')->addRedeemCodeUseTimes($redeemCode['id'], $redeemCode['redeem_times'],$redeemCodeExpire);
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $redeemCode['id'], 'updateRedeemCodeUsedTimes', array(
            'redeem_code_id' => $redeemCode['id'],
            'used_times' => $allUsedTimes,
        ));
        return $playerRedeemId;
    }

    /**
     * 更新兑换码已使用次数
     * @param $redeemCodeId
     * @param $usedTimes
     * @return bool
     * @throws Exception
     */
    public function queueUpdateRedeemCodeUsedTimes($redeemCodeId, $usedTimes){
        $redeemCode = Static_Data::getRedeemCodeById($redeemCodeId);
        if (empty($redeemCode)) {
            $redeemCode = Static_DbData::getRedeemCodeById($redeemCodeId);
        }
        if($redeemCode && $usedTimes <= $redeemCode['redeem_times']){
            Dao('Static_RedeemCode')->updateById($redeemCodeId, array('used_times' => $usedTimes));
            //重置缓存
            Static_ResetData::redeemCode([$redeemCodeId]);
        }
        return true;
    }


    /*
     * 判断兑换码是否满足使用条件
     */
    public function isCodeAvailabel($redeemCodeCondition , $player , $nowTime){
        $conditionds = explode('|' , $redeemCodeCondition);
        foreach ($conditionds as $str){
            list($type , $value) = explode(":" , $str);
            switch($type){
                case "is_novice":
                    //新手玩家(注册之后的7天内可以使用)
                    if($player['create_time'] > $nowTime - 86400 *7){
                        E(Constant_Status::REDEEM_CONTENT_USE_ONLY_NEW_COMER);
                    }
                    break;
                case "vip":
                    //vip
                    if($value && $player['vip'] < $value){
                        E(Constant_Status::REDEEM_CONTENT_USE_LIMIT_VIP_LEVEL);
                    }
                    break;
                case "level":
                    //level
                    if($value && $player['level'] < $value){
                        E(Constant_Status::REDEEM_CONTENT_USE_LIMIT_LEVEL);
                    }
                    break;
                case "from":
                    //指定来源
                    if($value){
                        $fromList = explode("," , $value);
                        if(!in_array($player['from'] , $fromList)){
                            E(Constant_Status::REDEEM_CONTENT_USE_LIMIT_FROM);
                        }
                    }
                    break;
                case "sub_from":
                    //指定来源
                    if($value){
                        $fromList = explode("," , $value);
                        if(!in_array($player['sub_from'] , $fromList)){
                            E(Constant_Status::REDEEM_CONTENT_USE_LIMIT_FROM);
                        }
                    }
                    break;
                default:
                    break;
            }
        }
        return true;
    }
}
