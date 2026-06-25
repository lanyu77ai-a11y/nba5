<?php
class Model_Redis_Society extends Model_Redis_Base {

    const PLAYER_SOCIETY_SIGN_KEY             = 'player_society_sign';//玩家联盟签到信息
    const PLAYER_SOCIETY_SIGN_TASK_REWARD_KEY = 'player_society_sign_task_reward';//玩家联盟签到任务领奖信息
    const PLAYER_SOCIETY_PURCHASE_KEY         = 'player_society_purchase';//玩家联盟采购礼包信息
    const PLAYER_SOCIETY_RECHARGE_KEY         = 'player_society_recharge';//玩家联盟充值信息
    const PLAYER_SOCIETY_EXP_DAY_KEY          = 'player_society_exp_day';//玩家联盟每日经验信息
    const PLAYER_SOCIETY_FORGE_DAY_KEY        = 'player_society_forge_day';//玩家联盟每日打造信息
    const PLAYER_SOCIETY_RED_PACKET_KEY       = 'player_society_red_packet';//玩家联盟红包表


    //主库(无过期)
    const PLAYER_SOCIETY_MASTER_KEY                 = 'player_society_master';//玩家联盟主表
    const PLAYER_SOCIETY_KEY                        = 'player_society';//玩家参与联盟表
    const PLAYER_SOCIETY_APPLY_LIST_KEY             = 'player_society_apply_list';//玩家申请联盟列表
    const SOCIETY_KEY                               = 'society';//联盟
    const SOCIETY_NAME_LIST_KEY                     = 'society_name_list';//联盟集合
    const SOCIETY_PLAYER_LIST_KEY                   = 'society_player_list';//联盟成员玩家列表
    const SOCIETY_ABILITY_LIST_KEY                  = 'society_ability_list';//联盟战力列表
    const SOCIETY_LEVEL_LIST_KEY                    = 'society_level_list';//联盟等级列表
    const SOCIETY_APPLY_LIST_KEY                    = 'society_apply_list';//联盟申请玩家列表
    const SOCIETY_APPLY_INHERIT_LIST_KEY            = 'society_apply_inherit_list';//联盟申请继承玩家列表
    const SOCIETY_INHERIT_LIST_KEY                  = 'society_inherit_list';//联盟继承列表(脚本)
    const SOCIETY_INHERIT_HINT_LIST_KEY             = 'society_inherit_hint_list';//联盟继承玩家提示列表
    const SOCIETY_INHERIT_HINT_MESSAGE_LIST_KEY     = 'society_inherit_hint_message_list';//联盟继承玩家提示邮件列表
    const SOCIETY_LOG_KEY                           = 'society_log';//联盟日志
    const SOCIETY_LOG_LIST_KEY                      = 'society_log_list';//联盟日志列表
    const SOCIETY_SIGN_KEY                          = 'society_sign';//联盟签到信息
    const SOCIETY_PURCHASE_KEY                      = 'society_purchase';//联盟采购礼包表
    const SOCIETY_PURCHASE_LIST_KEY                 = 'society_purchase_list';//联盟采购礼包砍价列表
    const SOCIETY_RECHARGE_KEY                      = 'society_recharge';//联盟充值表
    const SOCIETY_RECHARGE_MEMBER_LIST_KEY          = 'society_recharge_member_list';//联盟充值成员表
    const SOCIETY_FORGE_DAY_KEY                     = 'society_forge_day';//联盟打造每日表
    const SOCIETY_FORGE_DAY_RANK_KEY                = 'society_forge_day_rank';//联盟打造每日排行榜
    const PLAYER_SOCIETY_FORGE_DAY_RANK_KEY         = 'player_society_forge_day_rank';//玩家联盟每日打造排行榜
    const SOCIETY_FORGE_DAY_GAIN_REWARD_NO_LIST_KEY = 'society_forge_day_gain_reward_no_list';//联盟打造每日奖励领取位置列表
    const SOCIETY_RED_PACKET_KEY                    = 'society_red_packet';//联盟红包表
    const SOCIETY_RED_PACKET_LIST_KEY               = 'society_red_packet_list';//联盟红包列表


    /**
     * @desc    获取玩家联盟签到信息
     * @param   $playerId      int  玩家ID
     * @param   $signType      int  签到类型
     * @param   $day           int  签到日期
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerSocietySignInfo($playerId, $signType, $day, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_SIGN_KEY, $playerId, $signType, $day));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家联盟签到信息
     * @param   $playerId      int      玩家ID
     * @param   $signType      int      签到类型
     * @param   $day           int      签到日期
     * @param   $data          array    要设置的信息
     * @param   $expireTime    int      有效期
     */
    public function setPlayerSocietySignInfo($playerId, $signType, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_SIGN_KEY, $playerId, $signType, $day));

        if(isset($data['sign_num'])) {
            if (!empty($data['sign_num'])){
                $this->redis->hIncrBy($key, 'sign_num', $data['sign_num']);
            }
            unset($data['sign_num']);
        }

        if(isset($data['ad_society_sign_num'])) {
            if (!empty($data['ad_society_sign_num'])){
                $this->redis->hIncrBy($key, 'ad_society_sign_num', $data['ad_society_sign_num']);
            }
            unset($data['ad_society_sign_num']);
        }

        if(isset($data['ad_society_sign_used_num'])) {
            if (!empty($data['ad_society_sign_used_num'])){
                $this->redis->hIncrBy($key, 'ad_society_sign_used_num', $data['ad_society_sign_used_num']);
            }
            unset($data['ad_society_sign_used_num']);
        }
        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expire($key, $expireTime);
    }

    /**
     * @desc    设置玩家联盟签到信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $signType      int      签到类型
     * @param   $day           int      签到日期
     * @param   $data          array    要设置的信息
     * @param   $expireTime    int      有效期
     */
    public function reloadPlayerSocietySignInfo($playerId, $signType, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_SIGN_KEY, $playerId, $signType, $day));

        $this->redis->hMSet($key, $data);
        $this->redis->expire($key, $expireTime);
    }


    /**
     * @desc    获取玩家联盟签到任务领奖信息
     * @param   $playerId      int  玩家ID
     * @param   $taskId        int  任务ID
     * @param   $day           int  签到日期
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerSocietySignTaskRewardInfo($playerId, $taskId, $day, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_SIGN_TASK_REWARD_KEY, $playerId, $taskId, $day));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家联盟签到任务领奖信息
     * @param   $playerId      int      玩家ID
     * @param   $taskId        int      任务ID
     * @param   $day           int      签到日期
     * @param   $data          array    要设置的信息
     * @param   $expireTime    int      有效期
     */
    public function setPlayerSocietySignTaskRewardInfo($playerId, $taskId, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_SIGN_TASK_REWARD_KEY, $playerId, $taskId, $day));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expire($key, $expireTime);
    }


    /**
     * @desc    获取玩家联盟采购礼包信息
     * @param   $playerId      int  玩家ID
     * @param   $day           int  日期
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerSocietyPurchaseInfo($playerId, $day, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_PURCHASE_KEY, $playerId, $day));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家联盟采购礼包信息
     * @param   $playerId      int      玩家ID
     * @param   $day           int      日期
     * @param   $data          array    要设置的信息
     * @param   $expireTime    int      有效期
     */
    public function setPlayerSocietyPurchaseInfo($playerId, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_PURCHASE_KEY, $playerId, $day));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expire($key, $expireTime);
    }


    /**
     * @desc    获取玩家联盟充值信息
     * @param   $playerId      int  玩家ID
     * @param   $day           int  日期
     * @param   $rechargeId    int  充值ID(静态库society_recharge主键id)
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerSocietyRechargeInfo($playerId, $day, $rechargeId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_RECHARGE_KEY, $playerId, $day, $rechargeId));

        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家联盟充值信息
     * @param   $playerId      int      玩家ID
     * @param   $day           int      日期
     * @param   $rechargeId    int      充值ID(静态库society_recharge主键id)
     * @param   $data          array    要设置的信息
     * @param   $expireTime    int      有效期
     */
    public function setPlayerSocietyRechargeInfo($playerId, $day, $rechargeId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_RECHARGE_KEY, $playerId, $day, $rechargeId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $expireTime);
    }


    /**
     * @desc    获取玩家联盟每日经验信息
     * @param   $playerId      int  玩家ID
     * @param   $societyId     int  联盟ID
     * @param   $day           int  日期
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerSocietyExpDayInfo($playerId, $societyId, $day, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_EXP_DAY_KEY, $playerId, $societyId, $day));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家联盟每日经验信息
     * @param   $playerId      int      玩家ID
     * @param   $societyId     int      联盟ID
     * @param   $day           int      签到日期
     * @param   $data          array    要设置的信息
     * @param   $expireTime    int      有效期
     */
    public function setPlayerSocietyExpDayInfo($playerId, $societyId, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_EXP_DAY_KEY, $playerId, $societyId, $day));

        if(isset($data['exp'])) {
            if (!empty($data['exp'])){
                $this->redis->hIncrBy($key, 'exp', $data['exp']);
            }
            unset($data['exp']);
        }

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expire($key, $expireTime);
    }

    /**
     * @desc    设置玩家联盟每日经验信息(从mysql重新载入用)
     * @param   $playerId      int      玩家ID
     * @param   $societyId     int      联盟ID
     * @param   $day           int      签到日期
     * @param   $data          array    要设置的信息
     * @param   $expireTime    int      有效期
     */
    public function reloadPlayerSocietyExpDayInfo($playerId, $societyId, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_EXP_DAY_KEY, $playerId, $societyId, $day));

        $this->redis->hMSet($key, $data);
        $this->redis->expire($key, $expireTime);
    }

    /**
     * @desc    删除玩家联盟每日经验信息
     * @param   $playerId      int      玩家ID
     * @param   $societyId     int      联盟ID
     * @param   $day           int      签到日期
     */
    public function delPlayerSocietyExpDayInfo($playerId, $societyId, $day){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_EXP_DAY_KEY, $playerId, $societyId, $day));
        $this->redis->delete($key);
    }


    /**
     * @desc 获取玩家联盟每日打造信息
     * @param $playerId
     * @param $day
     * @param array $fields
     * @return array|bool|int|string
     */
    public function getPlayerSocietyForgeDayInfo($playerId, $day, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_FORGE_DAY_KEY, $playerId, $day));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置玩家联盟每日打造信息
     * @param $playerId
     * @param $day
     * @param $data
     * @param $expireTime
     */
    public function setPlayerSocietyForgeDayInfo($playerId, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_FORGE_DAY_KEY, $playerId, $day));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expire($key, $expireTime);
    }

    /**
     * @desc 计数玩家联盟每日打造信息
     * @param $playerId
     * @param $day
     * @param $data
     * @param $ttl
     */
    public function hIncrByPlayerSocietyForgeDayInfo($playerId, $day, $data, $ttl) {
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_FORGE_DAY_KEY, $playerId, $day));

        foreach ($data as $filed => $num) {
            $this->redis->hIncrBy($key, $filed, $num);
        }

        $this->redis->expire($key, $ttl);
    }


    //-----------------------------solidRedis---------------------------------------//

    /**
     * @desc    获取玩家联盟主表信息
     * @param   $playerId      int  玩家ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getPlayerSocietyMasterInfo($playerId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_MASTER_KEY, $playerId));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置玩家联盟主表信息
     * @param   $playerId      int      玩家ID
     * @param   $data          array    要设置的信息
     */
    public function setPlayerSocietyMasterInfo($playerId, $data){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_MASTER_KEY, $playerId));

        if(!empty($data)) {
            $this->solidRedis->hMSet($key, $data);
        }
    }

    /**
     * @desc 玩家联盟id
     * @return int
     */
    public function getPlayerSocietyCreateId() {
        return $this->getCreateId(self::PLAYER_SOCIETY_KEY);
    }

    /**
     * @desc    获取玩家联盟信息
     * @param   $playerSocietyId    int  玩家联盟id
     * @param   $fields             array
     * @return  array|bool|int|string
     */
    public function getPlayerSocietyInfo($playerSocietyId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_KEY, $playerSocietyId));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 获取玩家联盟信息(一次获取多个)
     * @param $ids
     * @param array $fields
     * @return array|false|null
     * @throws Exception
     */
    public function getPlayerSocietyInfoMore($ids, array $fields) {
        $keys = [];
        foreach ($ids as $id) {
            $keys[] = tt_create_rkey(array(self::PLAYER_SOCIETY_KEY, $id));
        }
        return $this->solidRedis->pipeline($keys, 'hMGet', $fields);
    }

    /**
     * @desc    设置玩家联盟信息
     * @param   $playerSocietyId    int      玩家联盟id
     * @param   $data               array    要设置的信息
     */
    public function setPlayerSocietyInfo($playerSocietyId, $data){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_KEY, $playerSocietyId));

        if(!empty($data)) {
            $this->solidRedis->hMSet($key, $data);
        }
    }

    /**
     * @desc    删除玩家联盟信息
     * @param   $playerSocietyId    int      玩家联盟id
     */
    public function delPlayerSocietyInfo($playerSocietyId){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_KEY, $playerSocietyId));
        $this->solidRedis->delete($key);
    }

    /**
     * @desc 设置玩家申请联盟列表
     * @param $playerId
     * @param $societyId
     * @param $score
     */
    public function setPlayerSocietyApplyList($playerId, $societyId, $score){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_APPLY_LIST_KEY, $playerId));
        $this->solidRedis->zAdd($key, $score, $societyId);
    }

    /**
     * @desc 获取玩家申请记录时间
     * @param $playerId
     * @param $societyId
     * @return float
     */
    public function getPlayerSocietyApplyScore($playerId, $societyId){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_APPLY_LIST_KEY, $playerId));
        return $this->solidRedis->zScore($key , $societyId);
    }

    /**
     * @desc 获取玩家申请记录列表
     * @param $playerId
     * @param $startTime
     * @param $endTime
     * @return array
     */
    public function getPlayerSocietyApplyList($playerId, $startTime, $endTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_APPLY_LIST_KEY, $playerId));
        return $this->solidRedis->zRangeByScore($key, $startTime, $endTime);
    }

    /**
     * @desc 获取玩家申请记录列表
     * @param $playerId
     * @return array
     */
    public function getPlayerSocietyAllApplyList($playerId){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_APPLY_LIST_KEY, $playerId));
        return $this->solidRedis->zRange($key, 0, -1);
    }

    /**
     * @desc 删除玩家申请记录
     * @param $playerId
     * @param $societyId
     */
    public function remPlayerSocietyApplyList($playerId, $societyId){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_APPLY_LIST_KEY, $playerId));
        $this->solidRedis->zRem($key , $societyId);
    }

    /**
     * @desc 删除玩家申请记录列表
     * @param $playerId
     */
    public function delPlayerSocietyApplyList($playerId){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_APPLY_LIST_KEY, $playerId));
        $this->solidRedis->delete($key);
    }



    /**
     * @desc 加入联盟名称集合
     * @param $name
     * @param $societyId
     * @param $serverId
     */
    public function setSocietyNameList($name, $societyId, $serverId){
        $key = tt_create_rkey(array(self::SOCIETY_NAME_LIST_KEY, $serverId));
        $this->solidRedis->hSet($key ,$name ,$societyId);
    }

    /**
     * @desc 根据联盟名称获取联盟ID
     * @param $name
     * @param $serverId
     * @return array|bool|int|string
     */
    public function getSocietyIdByName($name, $serverId){
        $key = tt_create_rkey(array(self::SOCIETY_NAME_LIST_KEY, $serverId));
        return $this->solidRedis->hGet($key ,$name);
    }

    /**
     * @desc 删除联盟名称集合
     * @param $name
     * @param $serverId
     */
    public function delSocietyNameList($name, $serverId){
        $key = tt_create_rkey(array(self::SOCIETY_NAME_LIST_KEY, $serverId));
        $this->solidRedis->hDel($key ,$name);
    }

    public function getSocietyNameList($serverId) {
        $key = tt_create_rkey(array(self::SOCIETY_NAME_LIST_KEY, $serverId));
        return $this->solidRedis->hGetAll($key);
    }

    public function pSetSocietyNameList($serverId, $nameList) {
        $key = tt_create_rkey(array(self::SOCIETY_NAME_LIST_KEY, $serverId));
        $this->solidRedis->hMSet($key, $nameList);
    }

    public function expireSocietyNameList($serverId, $expire) {
        $key = tt_create_rkey(array(self::SOCIETY_NAME_LIST_KEY, $serverId));
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * @desc 联盟id
     * @return int
     */
    public function getSocietyCreateId() {
        return $this->getCreateId(self::SOCIETY_KEY);
    }

    /**
     * @desc    获取联盟信息
     * @param   $societyId int  联盟ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getSocietyInfo($societyId, $fields = array()){
        $key = tt_create_rkey(array(self::SOCIETY_KEY, $societyId));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置联盟信息
     * @param   $societyId     int      联盟ID
     * @param   $data          array    要设置的信息
     */
    public function setSocietyInfo($societyId, $data){
        $key = tt_create_rkey(array(self::SOCIETY_KEY, $societyId));

        foreach (['num', 'exp', 'honor_champion', 'honor_league', 'honor_development'] as $field) {
            if(!empty($data[$field])) {
                $this->solidRedis->hIncrBy($key, $field, $data[$field]);
            }
            unset($data[$field]);
        }
        if(!empty($data)) {
            $this->solidRedis->hMSet($key, $data);
        }
    }

    /**
     * @desc    删除联盟信息
     * @param   $societyId int  联盟ID
     */
    public function delSocietyInfo($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_KEY, $societyId));

        $this->solidRedis->delete($key);
    }

    /**
     * @desc 更新玩家联盟列表
     * @param $societyId
     * @param $playerSocietyId
     * @param $score
     */
    public function setSocietyPlayerList($societyId , $playerSocietyId , $score){
        $key = tt_create_rkey(array(self::SOCIETY_PLAYER_LIST_KEY , $societyId));
        $this->solidRedis->zAdd($key , $score , $playerSocietyId);
    }

    /**
     * @desc 移除玩家联盟列表
     * @param $societyId
     * @param $playerSocietyId
     */
    public function remSocietyPlayerList($societyId , $playerSocietyId){
        $key = tt_create_rkey(array(self::SOCIETY_PLAYER_LIST_KEY , $societyId));
        $this->solidRedis->zRem($key, $playerSocietyId);
    }

    /**
     * @desc 获取联盟玩家列表
     * @param $societyId
     * @return array
     */
    public function getSocietyPlayerList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_PLAYER_LIST_KEY , $societyId));
        return $this->solidRedis->zRevRange($key , 0 , -1);
    }

    /**
     * @desc 删除联盟玩家列表
     * @param $societyId
     */
    public function delSocietyPlayerList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_PLAYER_LIST_KEY , $societyId));
        $this->solidRedis->delete($key);
    }

    /**
     * @desc 设置联盟战力列表
     * @param $societyId
     * @param $score
     * @param $serverId
     */
    public function setSocietyAbilityList($societyId, $score, $serverId){
        $key = tt_create_rkey(array(self::SOCIETY_ABILITY_LIST_KEY, $serverId));
        $this->solidRedis->zAdd($key, $score, $societyId);
    }

    /**
     * @desc 移除联盟战力列表
     * @param $societyId
     * @param $serverId
     */
    public function remSocietyAbilityList($societyId, $serverId){
        $key = tt_create_rkey(array(self::SOCIETY_ABILITY_LIST_KEY, $serverId));
        $this->solidRedis->zRem($key, $societyId);
    }

    public function expireSocietyAbilityList($serverId, $expire) {
        $key = tt_create_rkey(array(self::SOCIETY_ABILITY_LIST_KEY, $serverId));
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * @desc 获取联盟战力列表
     * @param $serverId
     * @param int $start
     * @param int $end
     * @param $withScores
     * @return array|void
     */
    public function getSocietyAbilityList($serverId, $start = 0, $end = -1, $withScores = null) {
        $key = tt_create_rkey(array(self::SOCIETY_ABILITY_LIST_KEY, $serverId));
        return $this->solidRedis->zRevRange($key, $start, $end, $withScores);
    }

    /**
     * @desc 获取指定联盟战力排名
     * @param $serverId
     * @param $societyId
     * @return int
     */
    public function getSocietyAbilityRank($societyId, $serverId) {
        $key = tt_create_rkey(array(self::SOCIETY_ABILITY_LIST_KEY, $serverId));
        return $this->solidRedis->zRevRank($key, $societyId);
    }

    /**
     * @desc 设置联盟等级列表
     * @param $societyId
     * @param $score
     * @param $serverId
     */
    public function setSocietyLevelList($societyId, $score, $serverId){
        $key = tt_create_rkey(array(self::SOCIETY_LEVEL_LIST_KEY, $serverId));
        $this->solidRedis->zAdd($key, $score, $societyId);
    }

    /**
     * @desc 移除联盟等级列表
     * @param $societyId
     * @param $serverId
     */
    public function remSocietyLevelList($societyId, $serverId){
        $key = tt_create_rkey(array(self::SOCIETY_LEVEL_LIST_KEY, $serverId));
        $this->solidRedis->zRem($key, $societyId);
    }

    public function expireSocietyLevelList($serverId, $expire){
        $key = tt_create_rkey(array(self::SOCIETY_LEVEL_LIST_KEY, $serverId));
        $this->solidRedis->expire($key, $expire);
    }

    /**
     * @desc 获取联盟等级列表
     * @param $serverId
     * @param int $start
     * @param int $end
     * @param $withScores
     * @return array|void
     */
    public function getSocietyLevelList($serverId, $start = 0, $end = -1, $withScores = null) {
        $key = tt_create_rkey(array(self::SOCIETY_LEVEL_LIST_KEY, $serverId));
        return $this->solidRedis->zRevRange($key, $start, $end, $withScores);
    }

    /**
     * @desc 设置联盟申请列表
     * @param $playerId
     * @param $societyId
     * @param $score
     */
    public function setSocietyApplyList($playerId, $societyId, $score){
        $key = tt_create_rkey(array(self::SOCIETY_APPLY_LIST_KEY, $societyId));
        $this->solidRedis->zAdd($key, $score, $playerId);
    }

    /**
     * @desc 获取玩家申请记录时间
     * @param $playerId
     * @param $societyId
     * @return float
     */
    public function getSocietyApplyPlayerScore($playerId, $societyId){
        $key = tt_create_rkey(array(self::SOCIETY_APPLY_LIST_KEY, $societyId));
        return $this->solidRedis->zScore($key , $playerId);
    }

    /**
     * @desc 获取联盟申请列表
     * @param $societyId
     * @param $startTime
     * @param $endTime
     * @return array
     */
    public function getSocietyApplyList($societyId, $startTime, $endTime){
        $key = tt_create_rkey(array(self::SOCIETY_APPLY_LIST_KEY, $societyId));
        return $this->solidRedis->zRangeByScore($key, $startTime, $endTime);
    }

    /**
     * @desc 获取联盟申请所有列表
     * @param $societyId
     * @return array
     */
    public function getSocietyApplyAllList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_APPLY_LIST_KEY, $societyId));
        return $this->solidRedis->zRange($key , 0 , -1 , true);
    }

    /**
     * @desc 删除联盟申请列表指定玩家
     * @param $playerId
     * @param $societyId
     */
    public function remSocietyApplyList($playerId, $societyId){
        $key = tt_create_rkey(array(self::SOCIETY_APPLY_LIST_KEY, $societyId));
        $this->solidRedis->zRem($key, $playerId);
    }

    /**
     * @desc 删除联盟申请列表
     * @param $societyId
     */
    public function delSocietyApplyList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_APPLY_LIST_KEY, $societyId));
        $this->solidRedis->delete($key);
    }

    /**
     * @desc 设置联盟申请继承玩家列表
     * @param $playerId
     * @param $societyId
     * @param $score
     */
    public function setSocietyApplyInheritList($playerId, $societyId, $score){
        $key = tt_create_rkey(array(self::SOCIETY_APPLY_INHERIT_LIST_KEY, $societyId));
        $this->solidRedis->zAdd($key, $score, $playerId);
    }

    /**
     * @desc 获取联盟申请继承所有玩家列表
     * @param $societyId
     * @return array
     */
    public function getSocietyInheritApplyAllList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_APPLY_INHERIT_LIST_KEY, $societyId));
        return $this->solidRedis->zRange($key , 0 , -1);
    }

    /**
     * @desc 获取玩家申请继承记录时间
     * @param $playerId
     * @param $societyId
     * @return float
     */
    public function getSocietyApplyInheritPlayerScore($playerId, $societyId){
        $key = tt_create_rkey(array(self::SOCIETY_APPLY_INHERIT_LIST_KEY, $societyId));
        return $this->solidRedis->zScore($key , $playerId);
    }

    /**
     * @desc 删除玩家申请继承记录列表
     * @param $societyId
     */
    public function delSocietyApplyInheritList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_APPLY_INHERIT_LIST_KEY, $societyId));
        $this->solidRedis->delete($key);
    }

    /**
     * @desc 设置联盟继承列表(脚本)
     * @param $societyId
     * @param $score
     */
    public function setSocietyInheritList($societyId, $score){
        $key = tt_create_rkey(array(self::SOCIETY_INHERIT_LIST_KEY));
        $this->solidRedis->zAdd($key, $score, $societyId);
    }

    /**
     * @desc 获取继承记录时间
     * @param $societyId
     * @return float
     */
    public function getSocietyInheritScore($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_INHERIT_LIST_KEY));
        return $this->solidRedis->zScore($key , $societyId);
    }


    /**
     * @desc 获取联盟继承列表
     * @param $startTime
     * @param $endTime
     * @return array
     */
    public function getSocietyInheritList($startTime, $endTime){
        $key = tt_create_rkey(array(self::SOCIETY_INHERIT_LIST_KEY));
        return $this->solidRedis->zRangeByScore($key, $startTime, $endTime);
    }

    /**
     * @desc 移除设置联盟继承列表(脚本)
     * @param $societyId
     */
    public function remSocietyInheritList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_INHERIT_LIST_KEY));
        $this->solidRedis->zRem($key, $societyId);
    }

    /**
     * @desc 设置联盟日志列表
     * @param $societyId
     * @param $societyLogId
     * @param $score
     */
    public function addSocietyLogList($societyId, $societyLogId, $score){
        $key = tt_create_rkey(array(self::SOCIETY_LOG_LIST_KEY, $societyId));
        $this->solidRedis->zAdd($key, $score, $societyLogId);
    }

    /**
     * @desc 获取联盟日志列表
     * @param $societyId
     * @param $start
     * @param $end
     * @return array
     */
    public function getSocietyLogList($societyId, $start, $end){
        $key = tt_create_rkey(array(self::SOCIETY_LOG_LIST_KEY, $societyId));
        return $this->solidRedis->zRevRange($key , $start , $end);
    }

    /**
     * @desc 删除联盟日志列表
     * @param $societyId
     */
    public function delSocietyLogList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_LOG_LIST_KEY, $societyId));
        $this->solidRedis->delete($key);
    }

    /**
     * @desc 联盟日志id
     * @return int
     */
    public function getSocietyLogCreateId() {
        return $this->getCreateId(self::SOCIETY_LOG_KEY);
    }

    /**
     * @desc    获取联盟日志信息
     * @param   $societyLogId int  联盟日志ID
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getSocietyLogInfo($societyLogId, $fields = array()){
        $key = tt_create_rkey(array(self::SOCIETY_LOG_KEY, $societyLogId));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置联盟日志信息
     * @param   $societyLogId     int      联盟日志ID
     * @param   $data          array    要设置的信息
     * @param   $expireTime
     */
    public function setSocietyLogInfo($societyLogId, $data, $expireTime){
        $key = tt_create_rkey(array(self::SOCIETY_LOG_KEY, $societyLogId));

        if(!empty($data)) {
            $this->solidRedis->hMSet($key, $data);
        }

        $this->solidRedis->expire($key, $expireTime);
    }


    /**
     * @desc    获取联盟日志签到信息
     * @param   $societyId  int  联盟ID
     * @param   $day        int  日期
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getSocietySignInfo($societyId, $day, $fields = array()){
        $key = tt_create_rkey(array(self::SOCIETY_SIGN_KEY, $societyId, $day));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置联盟签到信息
     * @param   $societyId      int      联盟ID
     * @param   $day            int      日期
     * @param   $data           array    要设置的信息
     * @param   $expireTime     int      有效期
     */
    public function setSocietySignInfo($societyId, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::SOCIETY_SIGN_KEY, $societyId, $day));

        if(isset($data['active'])) {
            if (!empty($data['active'])){
                $this->solidRedis->hIncrBy($key, 'active', $data['active']);
            }
            unset($data['active']);
        }

        if(!empty($data)) {
            $this->solidRedis->hMSet($key, $data);
        }

        $this->solidRedis->expire($key, $expireTime);
    }


    /**
     * @desc    获取联盟采购礼包信息
     * @param   $societyId  int  联盟ID
     * @param   $day        int  日期
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getSocietyPurchaseInfo($societyId, $day, $fields = array()){
        $key = tt_create_rkey(array(self::SOCIETY_PURCHASE_KEY, $societyId, $day));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置联盟采购礼包信息
     * @param   $societyId      int      联盟ID
     * @param   $day            int      日期
     * @param   $data           array    要设置的信息
     * @param   $expireTime     int      有效期
     */
    public function setSocietyPurchaseInfo($societyId, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::SOCIETY_PURCHASE_KEY, $societyId, $day));

        foreach (array('bargain_price', 'bargain_member_num', 'buy_member_num') as $field){
            if(isset($data[$field])) {
                if (!empty($data[$field])){
                    $this->solidRedis->hIncrBy($key, $field, $data[$field]);
                }
                unset($data[$field]);
            }
        }

        if(!empty($data)) {
            $this->solidRedis->hMSet($key, $data);
        }

        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @desc 添加联盟采购礼包砍价列表
     * @param $societyId
     * @param $day
     * @param $playerId
     * @param $price
     * @param $expireTime
     */
    public function addSocietyPurchaseList($societyId, $day, $playerId, $price, $expireTime){
        $key = tt_create_rkey(array(self::SOCIETY_PURCHASE_LIST_KEY, $societyId, $day));
        $this->solidRedis->zAdd($key, $price, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @desc 获取联盟采购礼包砍价列表
     * @param $societyId
     * @param $day
     * @return array|void
     */
    public function getSocietyPurchaseList($societyId, $day){
        $key = tt_create_rkey(array(self::SOCIETY_PURCHASE_LIST_KEY, $societyId, $day));
        return $this->solidRedis->zRevRange($key, 0, -1, true);
    }

    /**
     * @desc    获取联盟充值信息
     * @param   $societyId  int  联盟ID
     * @param   $day        int  日期
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getSocietyRechargeInfo($societyId, $day, $fields = array()){
        $key = tt_create_rkey(array(self::SOCIETY_RECHARGE_KEY, $societyId, $day));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置联盟充值信息
     * @param   $societyId      int      联盟ID
     * @param   $day            int      日期
     * @param   $data           array    要设置的信息
     * @param   $expireTime     int      有效期
     */
    public function setSocietyRechargeInfo($societyId, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::SOCIETY_RECHARGE_KEY, $societyId, $day));

        foreach (array('recharge_member_num') as $field){
            if(isset($data[$field])) {
                if (!empty($data[$field])){
                    $this->solidRedis->hIncrBy($key, $field, $data[$field]);
                }
                unset($data[$field]);
            }
        }

        if(!empty($data)) {
            $this->solidRedis->hMSet($key, $data);
        }

        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @desc 设置联盟充值成员表
     * @param $playerId
     * @param $societyId
     * @param $day
     * @param $score
     * @param $expireTime
     */
    public function setSocietyRechargeMemberList($playerId, $societyId, $day, $score, $expireTime){
        $key = tt_create_rkey(array(self::SOCIETY_RECHARGE_MEMBER_LIST_KEY, $societyId, $day));
        $this->solidRedis->zAdd($key, $score, $playerId);
        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @desc 获取联盟成员充值时间
     * @param $playerId
     * @param $societyId
     * @param $day
     * @return float
     */
    public function getSocietyRechargeMemberScore($playerId, $societyId, $day){
        $key = tt_create_rkey(array(self::SOCIETY_RECHARGE_MEMBER_LIST_KEY, $societyId, $day));
        return $this->solidRedis->zScore($key , $playerId);
    }

    /**
     * @desc 设置联盟继承玩家提示列表
     * @param $playerId
     * @param $societyId
     * @param $score
     */
    public function setSocietyInheritHintList($playerId, $societyId, $score){
        $key = tt_create_rkey(array(self::SOCIETY_INHERIT_HINT_LIST_KEY, $societyId));
        $this->solidRedis->zAdd($key, $score, $playerId);
    }

    /**
     * @desc 获取联盟继承玩家提示时间
     * @param $playerId
     * @param $societyId
     * @return float
     */
    public function getSocietyInheritHintPlayerScore($playerId, $societyId){
        $key = tt_create_rkey(array(self::SOCIETY_INHERIT_HINT_LIST_KEY, $societyId));
        return $this->solidRedis->zScore($key , $playerId);
    }

    /**
     * @desc 删除联盟继承玩家提示列表
     * @param $societyId
     */
    public function delSocietyInheritHintList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_INHERIT_HINT_LIST_KEY, $societyId));
        $this->solidRedis->delete($key);
    }



    /**
     * @desc 设置联盟继承玩家提示邮件列表
     * @param $playerId
     * @param $societyId
     * @param $score
     */
    public function setSocietyInheritHintMessageList($playerId, $societyId, $score){
        $key = tt_create_rkey(array(self::SOCIETY_INHERIT_HINT_MESSAGE_LIST_KEY, $societyId));
        $this->solidRedis->zAdd($key, $score, $playerId);
    }

    /**
     * @desc 获取联盟继承玩家邮件提示时间
     * @param $playerId
     * @param $societyId
     * @return float
     */
    public function getSocietyInheritHintMessagePlayerScore($playerId, $societyId){
        $key = tt_create_rkey(array(self::SOCIETY_INHERIT_HINT_MESSAGE_LIST_KEY, $societyId));
        return $this->solidRedis->zScore($key , $playerId);
    }

    /**
     * @desc 删除联盟继承玩家提示邮件列表
     * @param $societyId
     */
    public function delSocietyInheritHintMessageList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_INHERIT_HINT_MESSAGE_LIST_KEY, $societyId));
        $this->solidRedis->delete($key);
    }

    /**
     * @desc    获取联盟每日打造信息
     * @param   $societyId  int  联盟ID
     * @param   $day        int  日期
     * @param   $fields    array
     * @return  array|bool|int|string
     */
    public function getSocietyForgeDayInfo($societyId, $day, $fields = array()){
        $key = tt_create_rkey(array(self::SOCIETY_FORGE_DAY_KEY, $societyId, $day));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc    设置联盟每日打造信息
     * @param   $societyId      int      联盟ID
     * @param   $day            int      日期
     * @param   $data           array    要设置的信息
     * @param   $expireTime     int      有效期
     */
    public function setSocietyForgeDayInfo($societyId, $day, $data, $expireTime){
        $key = tt_create_rkey(array(self::SOCIETY_FORGE_DAY_KEY, $societyId, $day));
        if(!empty($data)) {
            $this->solidRedis->hMSet($key, $data);
        }

        $this->solidRedis->expire($key, $expireTime);
    }

    /**
     * @desc 计数联盟每日打造信息
     * @param $societyId
     * @param $day
     * @param $data
     * @param $ttl
     */
    public function hIncrBySocietyForgeDayInfo($societyId, $day, $data, $ttl) {
        $key = tt_create_rkey(array(self::SOCIETY_FORGE_DAY_KEY, $societyId, $day));

        foreach ($data as $filed => $num) {
            $this->solidRedis->hIncrBy($key, $filed, $num);
        }

        $this->solidRedis->expire($key, $ttl);
    }

    /**
     * @desc 设置联盟打造每日排行榜列表
     * @param $serverId
     * @param $day
     * @param $societyId
     * @param $score
     * @param $ttl
     */
    public function setSocietyForgeDayRankList($serverId, $day, $societyId, $score, $ttl){
        $key = tt_create_rkey(array(self::SOCIETY_FORGE_DAY_RANK_KEY, $serverId, $day));
        $this->solidRedis->zAdd($key, $score, $societyId);
        $this->solidRedis->expire($key, $ttl);
    }

    /**
     * @desc 获取联盟打造每日排行榜列表
     * @param $serverId
     * @param $day
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getSocietyForgeDayRankList($serverId, $day, $start = 0, $end = -1) {
        $key = tt_create_rkey(array(self::SOCIETY_FORGE_DAY_RANK_KEY, $serverId, $day));
        return $this->solidRedis->zRevRange($key, $start, $end);
    }


    /**
     * @desc 设置玩家每日打造排行榜列表
     * @param $societyId
     * @param $day
     * @param $playerId
     * @param $score
     * @param $ttl
     */
    public function setPlayerSocietyForgeDayRankList($societyId, $day, $playerId, $score, $ttl){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_FORGE_DAY_RANK_KEY, $societyId, $day));
        $this->solidRedis->zAdd($key, $score, $playerId);
        $this->solidRedis->expire($key, $ttl);
    }

    /**
     * @desc 获取玩家打造每日排行榜列表
     * @param $societyId
     * @param $day
     * @param int $start
     * @param int $end
     * @return array|void
     */
    public function getPlayerSocietyForgeDayRankList($societyId, $day, $start = 0, $end = -1) {
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_FORGE_DAY_RANK_KEY, $societyId, $day));
        return $this->solidRedis->zRevRange($key, $start, $end);
    }

    /**
     * @desc 移除玩家每日打造排行榜列表
     * @param $societyId
     * @param $day
     * @param $playerId
     */
    public function remPlayerSocietyForgeDayRankList($societyId, $day, $playerId){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_FORGE_DAY_RANK_KEY, $societyId, $day));
        $this->solidRedis->zRem($key ,$playerId);
    }

    /**
     * @desc 添加联盟打造每日奖励领取位置列表
     * @param $societyId
     * @param $day
     * @param $playerId
     * @param $no
     * @param $ttl
     */
    public function addSocietyForgeDayGainRewardNoList($societyId, $day, $playerId, $no, $ttl){
        $key = tt_create_rkey(array(self::SOCIETY_FORGE_DAY_GAIN_REWARD_NO_LIST_KEY, $societyId, $day));
        $this->solidRedis->zAdd($key, $playerId, $no);
        $this->solidRedis->expire($key, $ttl);
    }

    /**
     * @desc 获取联盟打造每日奖励领取位置分值(玩家ID)
     * @param $societyId
     * @param $day
     * @param $no
     * @return int
     */
    public function getSocietyForgeDayGainRewardNoScore($societyId, $day, $no) {
        $key = tt_create_rkey(array(self::SOCIETY_FORGE_DAY_GAIN_REWARD_NO_LIST_KEY, $societyId, $day));
        return (int)$this->solidRedis->zRank($key, $no);
    }

    /**
     * @desc 获取联盟打造每日奖励领取位置列表
     * @param $societyId
     * @param $day
     * @return array
     */
    public function getSocietyForgeDayGainRewardNoList($societyId, $day){
        $key = tt_create_rkey(array(self::SOCIETY_FORGE_DAY_GAIN_REWARD_NO_LIST_KEY, $societyId, $day));
        return $this->solidRedis->zRange($key, 0, -1, true);
    }

    /**
     * @desc 获取联盟红包id
     * @return int
     */
    public function getSocietyRedPacketCreateId() {
        return $this->getCreateId(self::SOCIETY_RED_PACKET_KEY);
    }

    /**
     * @desc 获取联盟红包信息
     * @param $redPacketId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getSocietyRedPacketInfo($redPacketId, $fields = array()){
        $key = tt_create_rkey(array(self::SOCIETY_RED_PACKET_KEY, $redPacketId));
        if ($fields) {
            $result = $this->solidRedis->hMGet($key, $fields);
        } else {
            $result = $this->solidRedis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置获取联盟红包信息
     * @param $redPacketId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setSocietyRedPacketInfo($redPacketId, $data, $expireTime){
        $key = tt_create_rkey(array(self::SOCIETY_RED_PACKET_KEY, $redPacketId));
        if(!empty($data)) {
            $this->solidRedis->hMSet($key, $data);
        }

        $this->solidRedis->expireAt($key, $expireTime);
    }

    /**
     * @desc 计数获取联盟红包信息
     * @param $redPacketId
     * @param $data
     * @return void
     */
    public function hIncrBySocietyRedPacketInfo($redPacketId, $data) {
        $key = tt_create_rkey(array(self::SOCIETY_RED_PACKET_KEY, $redPacketId));

        foreach ($data as $filed => $num) {
            $this->solidRedis->hIncrBy($key, $filed, $num);
        }
    }

    /**
     * @desc 玩家联盟红包信息
     * @param $playerId
     * @param $redPacketId
     * @param $fields
     * @return array|bool|int|string
     */
    public function getPlayerSocietyRedPacketInfo($playerId, $redPacketId, $fields = array()){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_RED_PACKET_KEY, $playerId, $redPacketId));
        if ($fields) {
            $result = $this->redis->hMGet($key, $fields);
        } else {
            $result = $this->redis->hGetAll($key);
        }
        return $result;
    }

    /**
     * @desc 设置玩家联盟红包信息
     * @param $playerId
     * @param $redPacketId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function setPlayerSocietyRedPacketInfo($playerId, $redPacketId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_RED_PACKET_KEY, $playerId, $redPacketId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 重载玩家联盟红包信息
     * @param $playerId
     * @param $redPacketId
     * @param $data
     * @param $expireTime
     * @return void
     */
    public function reloadPlayerSocietyRedPacketInfo($playerId, $redPacketId, $data, $expireTime){
        $key = tt_create_rkey(array(self::PLAYER_SOCIETY_RED_PACKET_KEY, $playerId, $redPacketId));

        if(!empty($data)) {
            $this->redis->hMSet($key, $data);
        }
        $this->redis->expireAt($key, $expireTime);
    }

    /**
     * @desc 保存联盟红包列表
     * @param $societyId
     * @param $redPacketId
     * @return void
     */
    public function addSocietyRedPacketList($societyId, $redPacketId){
        $key = tt_create_rkey(array(self::SOCIETY_RED_PACKET_LIST_KEY, $societyId));
        $this->solidRedis->zAdd($key, $redPacketId, $redPacketId);
    }

    /**
     * @desc 获取联盟红包列表
     * @param $societyId
     * @return array|null
     */
    public function getSocietyRedPacketList($societyId){
        $key = tt_create_rkey(array(self::SOCIETY_RED_PACKET_LIST_KEY, $societyId));
        return $this->solidRedis->zRange($key, 0, -1);
    }

    /**
     * @desc 移除联盟红包列表
     * @param $societyId
     * @param $redPacketId
     * @return void
     */
    public function remSocietyRedPacketList($societyId, $redPacketId){
        $key = tt_create_rkey(array(self::SOCIETY_RED_PACKET_LIST_KEY, $societyId));
        $this->solidRedis->zRem($key, $redPacketId);
    }
}
