<?php
class Model_Reload_Society extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $day = date('Ymd');

        //获取玩家联盟主表信息
        $playerSocietyMasterInfo = Redis('Society')->getPlayerSocietyMasterInfo($playerId);
        if (!empty($playerSocietyMasterInfo['player_society_id'])){
            $playerSocietyInfo = Redis('Society')->getPlayerSocietyInfo($playerSocietyMasterInfo['player_society_id']);
            //玩家联盟每日经验信息
            if (!empty($playerSocietyInfo['society_id'])){
                for ($i = 0; $i <= 6; $i++) {
                    $expDay = date("Ymd", strtotime("-{$i} day")); //前N天
                    $key = tt_create_rkey(array(Model_Redis_Society::PLAYER_SOCIETY_EXP_DAY_KEY, $playerId, $playerSocietyInfo['society_id'], $expDay));
                    $this->redis->expire($key, Model_User_Society::PLAYER_EXP_EXPIRE);
                }
            }
        }

        //联盟签到
        $societySignList = Static_Data::getSocietySignList();
        if (!empty($societySignList)){
            foreach ($societySignList as $societySignRow){
                $key = tt_create_rkey(array(Model_Redis_Society::PLAYER_SOCIETY_SIGN_KEY, $playerId, $societySignRow['type'], $day));
                $this->redis->expire($key, Model_User_Society::SIGN_EXPIRE);
            }
        }

        //联盟签到任务奖励
        $societySignTaskList = Static_Data::getSocietySignTaskList();
        if (!empty($societySignTaskList)){
            foreach ($societySignTaskList as $societySignTaskRow){
                $key = tt_create_rkey(array(Model_Redis_Society::PLAYER_SOCIETY_SIGN_TASK_REWARD_KEY, $playerId, $societySignTaskRow['id'], $day));
                $this->redis->expire($key, Model_User_Society::SIGN_EXPIRE);
            }
        }

        //玩家联盟采购礼包信息
        $key = tt_create_rkey(array(Model_Redis_Society::PLAYER_SOCIETY_PURCHASE_KEY, $playerId, $day));
        $this->redis->expire($key, Model_User_Society::PURCHASE_EXPIRE);


        //联盟充值
        $weekDay = tt_monday_date_format();
        $societyRechargeList = Static_Data::getSocietyRechargeList();
        if (!empty($societyRechargeList)){
            foreach ($societyRechargeList as $societyRechargeRow){
                $key = tt_create_rkey(array(Model_Redis_Society::PLAYER_SOCIETY_PURCHASE_KEY, $playerId, $weekDay, $societyRechargeRow['id']));
                $this->redis->expireAt($key, $expireTime);
            }
        }

        //玩家联盟红包信息
        $currTime = tt_time();
        $playerSocietyRedPacketList = Dao('Game_PlayerSocietyRedPacket')->querySql("SELECT prp.red_packet_id FROM player_society_red_packet prp left join society_red_packet rp on rp.id = prp.red_packet_id WHERE prp.player_id = ? and rp.expire_time >= ? ", [$playerId, $currTime]);

        if(!empty($playerSocietyRedPacketList)) {
            foreach ($playerSocietyRedPacketList as $row) {
                if (empty($row['red_packet_id'])) {
                    continue;
                }
                $key = tt_create_rkey(array(Model_Redis_Society::PLAYER_SOCIETY_RED_PACKET_KEY, $playerId, $row['red_packet_id']));
                $this->redis->expireAt($key, $expireTime);
            }
        }

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        /** @var Model_Redis_Society $redisSociety */
        $redisSociety = Redis('Society');

        $day = date('Ymd');

        //玩家联盟主表
        $playerSocietyMasterInfo = Dao("Game_PlayerSocietyMaster")->find('id = ?', array($playerId));
        if (!empty($playerSocietyMasterInfo)){

            if (!empty($playerSocietyMasterInfo['player_society_id'])){
                $playerSocietyInfo = Dao("Game_PlayerSociety")->find('id = ?', array($playerSocietyMasterInfo['player_society_id']));
            }
        }

        //玩家联盟签到信息
        $start = 0;
        while (true) {
            $playerSocietySignList = Dao("Game_PlayerSocietySign")->query('player_id = ? and day = ? ', array($playerId, $day), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerSocietySignList)) {
                break;
            }
            foreach ($playerSocietySignList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisSociety->reloadPlayerSocietySignInfo($playerId, $row['sign_type'], $row['day'], $row, Model_User_Society::SIGN_EXPIRE);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家联盟签到任务领奖信息
        $start = 0;
        while (true) {
            $playerSocietySignTaskRewardList = Dao("Game_PlayerSocietySignTaskReward")->query('player_id = ? and day = ? ', array($playerId, $day), '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerSocietySignTaskRewardList)) {
                break;
            }
            foreach ($playerSocietySignTaskRewardList as $row) {
                if (empty($row['player_id'])) {
                    continue;
                }
                unset($row['id']);
                $redisSociety->setPlayerSocietySignTaskRewardInfo($playerId, $row['task_id'], $row['day'], $row, Model_User_Society::SIGN_EXPIRE);
            }

            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        //玩家联盟采购礼包信息
        $playerSocietyPurchaseInfo = Dao("Game_PlayerSocietyPurchase")->find('player_id = ? and day = ? ', array($playerId, $day));
        if (!empty($playerSocietyPurchaseInfo)){
            unset($playerSocietyPurchaseInfo['id']);
            $redisSociety->setPlayerSocietyPurchaseInfo($playerId, $day, $playerSocietyPurchaseInfo, Model_User_Society::PURCHASE_EXPIRE);
            $this->commitMulti();
        }

        //玩家联盟充值信息
        $weekDay = tt_monday_date_format();
        $playerSocietyRechargeInfo = Dao("Game_PlayerSocietyRecharge")->find('player_id = ? and day = ? ', array($playerId, $weekDay));
        if (!empty($playerSocietyRechargeInfo)){
            unset($playerSocietyRechargeInfo['id']);
            $redisSociety->setPlayerSocietyRechargeInfo($playerId, $weekDay, $playerSocietyRechargeInfo['recharge_id'],$playerSocietyRechargeInfo, $expireTime);
            $this->commitMulti();
        }

        //玩家联盟每日经验信息
        if (!empty($playerSocietyInfo['society_id'])){
            for ($i = 0; $i <= 6; $i++) {
                $expDay = date("Ymd", strtotime("-{$i} day")); //前N天

                $playerSocietyExpDayInfo = Dao("Game_PlayerSocietyExpDay")->find('player_id = ? and society_id =? and day = ? ', array($playerId, $playerSocietyInfo['society_id'], $expDay));
                if (!empty($playerSocietyExpDayInfo)){
                    unset($playerSocietyExpDayInfo['id']);
                    $redisSociety->reloadPlayerSocietyExpDayInfo($playerId, $playerSocietyInfo['society_id'], $expDay, $playerSocietyExpDayInfo, Model_User_Society::PLAYER_EXP_EXPIRE);
                    $this->commitMulti();
                }
            }
        }

        //玩家联盟红包信息
        $currTime = tt_time();
        $playerSocietyRedPacketList = Dao('Game_PlayerSocietyRedPacket')->querySql("SELECT prp.*  FROM player_society_red_packet prp left join society_red_packet rp on rp.id = prp.red_packet_id WHERE prp.player_id = ? and rp.expire_time >= ? ", [$playerId, $currTime]);

        if(!empty($playerSocietyRedPacketList)) {
            foreach ($playerSocietyRedPacketList as $row) {
                if (empty($row['red_packet_id'])) {
                    continue;
                }

                unset($row['id']);
                $redisSociety->reloadPlayerSocietyRedPacketInfo($playerId, $row['red_packet_id'], $row, $expireTime);
                $this->commitMulti();
            }
        }
    }
}