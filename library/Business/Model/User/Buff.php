<?php
/**
 * Copyright (c) 2023,大事科技
 * 文件名称:Buff.php
 * 摘    要: buff逻辑层
 * 作    者:liuzhixian@somethingbigtech.com
 * 修改日期: 2023/05/24
 */

class Model_User_Buff extends Model_User_Base {
    //每日buff最低生效的品质
    const DAY_BUFF_QUALITY_MIN = 201;

    const BUFF_EXPIRE = 90000;//每日buff有效期

    /** @var Model_Redis_Buff $redis */
    private $redis;

    public function __construct() {
        parent::__construct();
        $this->redis = Redis('Buff');
    }

    /**
     * @desc 获取玩家球员状态
     * @return array
     */
    /*public function getMemberBuffList(){
        //获取玩家球员状态
        $date = date('Ymd');
        $playerMemberDayBuffList = Redis('Buff')->getPlayerMemberDayBuffList($this->uid, $date);
        return array('list' => $playerMemberDayBuffList, 'valid_end_time' => strtotime($date) + 86399);
    }*/

    /**
     * @desc 刷新球员buff
     * @return mixed
     * @throws Exception
     */
    /*public function refreshMemberBuff(){
        $this->addLock();

        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DAY_BUFF, true);
        if (empty($config['refresh_cost_type']) || empty($config['refresh_cost_num'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        $configWeight = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DAY_BUFF_WEIGHT, true);
        if (empty($configWeight['buff_list'])){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取玩家球员状态
        $date = date('Ymd');
        $playerMemberDayBuffList = Redis('Buff')->getPlayerMemberDayBuffList($this->uid, $date);

        //每日第一次免费
        $exchangeResult = array();
        if (!empty($playerMemberDayBuffList)){
            //刷新消耗金币
            $exchange = array();
            tt_cost_to_exchange(array(array($config['refresh_cost_type'] , 0 , $config['refresh_cost_num'])), $exchange);
            $exchangeResult = M('User_Player')->exchange($exchange);
        }

        //取得玩家所有卡，刷新buff
        $playerCardsList = Redis('Cards')->getPlayerCardsList($this->uid, true);
        //可刷新的buff
        $buffs = $configWeight['buff_list'];

        //获取球馆上座人数(提升+4的权重)
        $seatNum = M('User_Stadium')->getSeatNum();
        if (!empty($seatNum)){
            $buffs[4] += $seatNum;
        }

        $memberBuffList = array();
        foreach ($playerCardsList as $playerCardsId => $staticCardId) {
            $staticCardInfo = Static_Data::getCardInfo($staticCardId);
            //金卡及以上才有每日buff
            if (empty($staticCardInfo['quality']) || $staticCardInfo['quality'] < self::DAY_BUFF_QUALITY_MIN) {
                continue;
            }

            if (!empty($staticCardInfo['card_member_id'])){
                $staticCardMemberInfo = Static_Data::getCardMemberInfo($staticCardInfo['card_member_id']);
                if (!empty($staticCardMemberInfo['template_member_id'])){
                    $memberBuffList[$staticCardMemberInfo['template_member_id']] = tt_random_by_weight($buffs);
                }
            }
        }

        Redis('Buff')->setPlayerMemberDayBuffList($this->uid, $date, $memberBuffList, self::BUFF_EXPIRE);

        // 更新玩家的战力
        //M('User_PlayerCPCardRank')->triggerSetPlayersAbility(array($this->uid));
        return array('exchange' => $exchangeResult, 'member_buff_list' => array('list' => $memberBuffList, 'valid_end_time' => strtotime($date) + 86399));
    }*/

    /**
     * @desc 刷新系统球员状态
     * @throws Exception
     */
    /*public function updateSysMemberBuff(){
        $config = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DAY_BUFF, true);
        if (empty($config['refresh_cost_type']) || empty($config['refresh_cost_num']) || empty($config['buff_list'])){
            E(Constant_Status::CONFIG_ERROR);
        }
        $buffs = $config['buff_list'];

        //获取每日buff的球员id列表
        $memberBuffList = Static_Data::getDayBuffMemberIdList();;
        foreach ($memberBuffList as $row){
            //随机buff
            $memberBuffList[$row['id']] = tt_random_by_weight($buffs);
        }
        $date = date('Ymd');
        Redis('Buff')->setSysMemberDayBuffList($date, $memberBuffList, 90000);

        //推送到全服广播
    }*/

    /**
     * @desc 获取阵容球员每日状态
     * @param $lineupId
     * @return mixed
     * @throws Exception
     */
    public function getLineupBuffInfo($lineupId){
        $this->addLock();

        //获取阵容卡牌
        $lineupInfo = M('User_Lineup')->getLineupInfoAll($lineupId);

        //是否为当前玩家的阵容
        if($lineupInfo['lineup_info']['player_id'] != $this->uid){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        $date = $this->getDate();

        //获取阵容buff临时信息(未操作放弃保存的buff)
        $dayBuffInfo = $this->redis->getPlayerLineupMemberDayBuffInfo($lineupId, $date);

        //获取玩家每日buff信息(玩家刷新次数)
        $refreshNum = $this->getRefreshNum();

        //获取卡牌buff
        $playerMemberDayBuffList = $this->redis->getPlayerMemberDayBuffList($this->uid, $date);

        //当前buff
        $currBuffList = array();

        if (!empty($lineupInfo['lineup_cards'])){
            foreach ($lineupInfo['lineup_cards'] as $lineupCardsRow){
                if (!empty($lineupCardsRow['cards_id']) && isset($playerMemberDayBuffList[$lineupCardsRow['cards_id']])){
                    $currBuffList[$lineupCardsRow['cards_id']] = $playerMemberDayBuffList[$lineupCardsRow['cards_id']];
                }
            }
        }

        $tmpBuffList  = !empty($dayBuffInfo['buff_list_tmp']) ? json_decode($dayBuffInfo['buff_list_tmp'], true) : array();

        //获取刷新权重配置
        $weightConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DAY_BUFF_WEIGHT, true);
        if (empty($weightConfig)){
            E(Constant_Status::CONFIG_ERROR);
        }

        $buffIdList = array();
        //每日buff对应的buff_id
        foreach ($weightConfig as $key => $value){
            $buffIdList[$key] = $value['buff_id'];
        }

        return array('refresh_num' => $refreshNum, 'curr_buff_list' => $currBuffList, 'tmp_buff_list' => $tmpBuffList, 'buff_id_list' => $buffIdList);
    }

    /**
     * @desc 刷新阵容球员每日状态
     * @param $lineupId
     * @return mixed
     * @throws Exception
     */
    public function refreshLineupBuff($lineupId){
        $this->addLock();

        //获取阵容卡牌
        $lineupInfo = M('User_Lineup')->getLineupInfoAll($lineupId);

        //是否为当前玩家的阵容
        if($lineupInfo['lineup_info']['player_id'] != $this->uid){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        //获取日期
        $date = $this->getDate();

        //获取阵容buff临时信息(未操作放弃保存的buff)
        $dayBuffInfo = $this->redis->getPlayerLineupMemberDayBuffInfo($lineupId, $date);

        //获取玩家每日buff信息(玩家刷新次数)
        $refreshNum = $this->getRefreshNum();

        //获取卡牌buff
        $playerMemberDayBuffList = $this->redis->getPlayerMemberDayBuffList($this->uid, $date);

        $exchangeResult = array();

        $tmpBuffList = array();

        //当前buff
        $currBuffList = array();
        if (!empty($lineupInfo['lineup_cards'])){
            foreach ($lineupInfo['lineup_cards'] as $lineupCardsRow){
                if (!empty($lineupCardsRow['cards_id']) && isset($playerMemberDayBuffList[$lineupCardsRow['cards_id']])){
                    $currBuffList[$lineupCardsRow['cards_id']] = $playerMemberDayBuffList[$lineupCardsRow['cards_id']];
                }
            }
        }

        //获取刷新权重配置
        $weightConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DAY_BUFF_WEIGHT, true);
        if (empty($weightConfig)){
            E(Constant_Status::CONFIG_ERROR);
        }

        //获取当日免费广告次数
        list(, $adHasFreeNum, ) = $this->_getAdFreeNum($this->uid, $date);
        //如果有buff未被确认，则本次刷新buff
        if (empty($dayBuffInfo['buff_list_tmp'])){
            $currRefreshNum = $refreshNum + 1;

            //获取刷新消耗配置
            $refreshConfig = Static_Data::getParam(Constant_Param::SOLID_PARAMETER_DAY_BUFF, true);
            if (empty($refreshConfig)){
                E(Constant_Status::CONFIG_ERROR);
            }

            if (!empty($refreshConfig[$currRefreshNum])){
                $costArr = $refreshConfig[$currRefreshNum];
            }else{
                $costArr = $refreshConfig[count($refreshConfig)];
            }
            //每日第一次免费||||广告免费
            if (!empty($costArr['refresh_cost_num']) && empty($adHasFreeNum)){
                //刷新消耗资源
                $exchange = array();
                tt_cost_to_exchange(array(array($costArr['refresh_cost_type'] , 0 , $costArr['refresh_cost_num'])), $exchange);
                $exchangeResult = M('User_Player')->exchange($exchange);
            }

            //可刷新的buff
            $buffs = array();
            foreach ($weightConfig as $key => $value){
                $buffs[$key] = $value['weight'];
            }

            //获取球馆上座人数(提升+4的权重)
            $seatNum = M('User_Stadium')->getSeatNum();
            if (!empty($seatNum)){
                $buffs[4] += $seatNum;
            }

            $memberBuffList = array();
            if (!empty($lineupInfo['lineup_cards'])){
                foreach ($lineupInfo['lineup_cards'] as $pos => $lineupCardsInfo){
                    if (!empty($lineupCardsInfo['cards_id'])){
                        $playerMemberDayBuffList[$lineupCardsInfo['cards_id']] = $memberBuffList[$lineupCardsInfo['cards_id']] = tt_random_by_weight($buffs);
                    }
                }
            }

            //之前阵容没有buff，则直接替换
            if (empty($currBuffList)){
                $currBuffList = $memberBuffList;
                //设置玩家球员状态
                $this->redis->setPlayerMemberDayBuffList($this->uid, $date, $playerMemberDayBuffList, self::BUFF_EXPIRE);
            }else{
                $updateData['buff_list_tmp'] = json_encode($memberBuffList);
                $tmpBuffList = $memberBuffList;
                $this->redis->setPlayerLineupMemberDayBuffInfo($lineupId, $date, $updateData, self::BUFF_EXPIRE);
            }

            //设置玩家每日buff信息
            $this->redis->setPlayerDayBuffInfo($this->uid, $date, array('refresh_num' => 1), self::BUFF_EXPIRE);
        }else{
            $tmpBuffList = $dayBuffInfo['buff_list_tmp'];
        }

        $buffIdList = array();
        //每日buff对应的buff_id
        foreach ($weightConfig as $key => $value){
            $buffIdList[$key] = $value['buff_id'];
        }

        if ($adHasFreeNum > 0){
            Redis('PlayerExtra')->hIncrByPlayerDate($this->uid, $date, ['ad_refresh_lineup_used_num' => 1]);
        }
        return array('exchange' => $exchangeResult, 'curr_buff_list' => $currBuffList, 'tmp_buff_list' => $tmpBuffList, 'buff_id_list' => $buffIdList);
    }

    /**
     * @desc 刷新阵容球员每日状态
     * @param   $lineupId
     * @param   $isRetain     int   是否保留 0:放弃 1:保留
     * @return mixed
     * @throws Exception
     */
    public function operateLineupBuff($lineupId, $isRetain){
        $this->addLock();

        //获取阵容卡牌
        $lineupInfo = M('User_Lineup')->getLineupInfoAll($lineupId);

        //是否为当前玩家的阵容
        if($lineupInfo['lineup_info']['player_id'] != $this->uid){
            E(Constant_Status::LINEUP_NOT_EXIST);
        }

        $date = $this->getDate();

        $dayBuffInfo = $this->redis->getPlayerLineupMemberDayBuffInfo($lineupId, $date);
        if (empty($dayBuffInfo['buff_list_tmp'])){
            E(Constant_Status::LINEUP_BUFF_NOT_EXIST);
        }

        //临时buff
        $buffListTmp = json_decode($dayBuffInfo['buff_list_tmp'], true);

        //保留
        if (!empty($isRetain)){
            //获取卡牌buff
            $playerMemberDayBuffList = $this->redis->getPlayerMemberDayBuffList($this->uid, $date);

            //更新buff
            if (!empty($lineupInfo['lineup_cards'])){
                foreach ($lineupInfo['lineup_cards'] as $lineupCardsRow){
                    if (!empty($lineupCardsRow['cards_id']) && isset($buffListTmp[$lineupCardsRow['cards_id']])){
                        $playerMemberDayBuffList[$lineupCardsRow['cards_id']] = $buffListTmp[$lineupCardsRow['cards_id']];
                    }
                }
            }

            //设置玩家球员状态
            $this->redis->setPlayerMemberDayBuffList($this->uid, $date, $playerMemberDayBuffList, self::BUFF_EXPIRE);
        }

        //保存阵容buff临时信息(未操作放弃保存的buff)
        $this->redis->setPlayerLineupMemberDayBuffInfo($lineupId, $date, array('buff_list_tmp' => ''), self::BUFF_EXPIRE);

        return true;
    }


    /**
     * @desc 获取期次日期
     * @return string 日期
     */
    public function getDate(){
        $hour = 5;
        $periodTime = $now = tt_time();
        $resetTime = tt_str_to_time(tt_build_date("Y-m-d {$hour}:00:00", $now));
        //每日日期判断,如果当前时间大于重置时间，但是小于24点,则返回第二天的日期
        $tomorrow = strtotime(tt_build_date('Y-m-d',strtotime("+1 day")));
        if ($now >= $resetTime && $now < $tomorrow){
            $periodTime = $tomorrow;
        }
        return date('Ymd', $periodTime);
    }

    /**
     * @desc 获取阵容刷新次数
     * @return int
     */
    public function getRefreshNum(){
        //卡牌每日buff
        $date = $this->getDate();
        //获取当日免费广告次数
        list($adRefreshLineupNum, $adHasFreeNum, $adRefreshLineupUsedNum) = $this->_getAdFreeNum($this->uid, $date);
        if ($adHasFreeNum > 0){
            return 0;
        }
        //获取玩家每日buff信息(玩家刷新次数)
        $playerDayBuffInfo = Redis('Buff')->getPlayerDayBuffInfo($this->uid, $date);
        $refreshNum = !empty($playerDayBuffInfo['refresh_num']) ? $playerDayBuffInfo['refresh_num'] : 0;
        $refreshNum -= $adRefreshLineupUsedNum;

        if ($refreshNum < 0){
            $refreshNum = 0;
        }

        return $refreshNum;
    }

    /**
     * @desc 获取当日免费广告次数
     * @param $playerId
     * @param $date
     * @return int|mixed
     */
    private function _getAdFreeNum($playerId, $date){
        //广告免费次数
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($playerId, $date, ['ad_refresh_lineup_num', 'ad_refresh_lineup_used_num']);
        $playerDateInfo['ad_refresh_lineup_num'] = !empty($playerDateInfo['ad_refresh_lineup_num']) ? $playerDateInfo['ad_refresh_lineup_num'] : 0;
        $playerDateInfo['ad_refresh_lineup_used_num'] = !empty($playerDateInfo['ad_refresh_lineup_used_num']) ? $playerDateInfo['ad_refresh_lineup_used_num'] : 0;

        $adHasFreeNum = $playerDateInfo['ad_refresh_lineup_num'] - $playerDateInfo['ad_refresh_lineup_used_num'];
        $adHasFreeNum = ($adHasFreeNum >= 0) ? $adHasFreeNum : 0;

        return [$playerDateInfo['ad_refresh_lineup_num'], $adHasFreeNum, $playerDateInfo['ad_refresh_lineup_used_num']];
    }

    /**
     * @desc 增加广告免费次数
     * @param $num
     * @return true
     */
    public function addAdFreeNum($num){
        $date = date("Ymd");
        //广告免费次数
        $playerDateInfo = Redis('PlayerExtra')->getPlayerDate($this->uid, $date, ['ad_refresh_lineup_num']);
        if (empty($playerDateInfo['ad_refresh_lineup_num'])){
            Redis('PlayerExtra')->hIncrByPlayerDate($this->uid, $date, ['ad_refresh_lineup_num' => $num]);
        }

        return true;
    }
}

