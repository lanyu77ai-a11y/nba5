<?php
class Model_Reload_ActivityGiftTimeLimit extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        $activityList = $this->getGiftTimeLimitActivity();
        if (!empty($activityList['list'])){
            foreach ($activityList['list'] as $row){
                if (!empty($row['gift_list'])){
                    foreach ($row['gift_list'] as $giftId){
                        //玩家购买限时礼包
                        $key = tt_create_rkey(array(Model_Redis_Activity::PLAYER_ACTIVITY_GIFT_TIME_LIMIT, $playerId, $row['info']['activity_id'], $row['info']['batch_no'], $giftId));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }

                if (!empty($row['gift_type_list'])){
                    foreach ($row['gift_type_list'] as $type){
                        //玩家限时礼包类型表
                        $key = tt_create_rkey(array(Model_Redis_Activity::PLAYER_ACTIVITY_GIFT_TIME_LIMIT_TYPE, $playerId, $row['info']['activity_id'], $row['info']['batch_no'], $type));
                        $this->redis->expireAt($key, $expireTime);
                    }
                }
            }
        }
        $this->commitMulti();
    }

    /**
     * @desc 获取有效期内限时礼包
     * @throws Exception
     */
    private function getGiftTimeLimitActivity(){
        $activityList = array();
        $staticActivityList = Static_Data::getTypeActivityList($this->serverId,Constant_Param::ACTIVITY_TYPE_GIFT_TIME_LIMIT);
        if(!empty($staticActivityList)){
            foreach ($staticActivityList as $activityInfo){
                $data = array('info' => array('activity_id' => $activityInfo['id'], 'batch_no' => date('Ymd', $activityInfo['start_time'])));

                $activityList['activity_ids'][] = $activityInfo['id'];

                //获取限时礼包类别列表
                $giftTimeLimitTypeList = Static_Data::getActivityGiftTimeTypeList($activityInfo['id']);
                if (!empty($giftTimeLimitTypeList)){
                    foreach ($giftTimeLimitTypeList as $row){
                        //礼包类型
                        $data['gift_type_list'][] = $row['type'];
                        //限时礼包
                        $giftTimeLimitList = Static_Data::getActivityGiftTimeLimitList($activityInfo['id'], $row['type']);
                        if(!empty($giftTimeLimitList)){
                            foreach ($giftTimeLimitList as $giftTimeLimitRow){
                                $data['gift_list'][] = $giftTimeLimitRow['id'];
                            }
                        }
                    }
                }

                $activityList['list'][] = $data;
            }
        }
        return $activityList;
    }

    /**
     * 从数据库重新加载玩家武将数据至redis
     * @param $playerId
     * @param $expireTime
     * @return bool
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $activityList = $this->getGiftTimeLimitActivity();
        if (!empty($activityList['activity_ids'])){
            $activityIdStr = implode(',', $activityList['activity_ids']);

            $start = 0;
            while (true) {
                $playerActivityGiftTimeLimitList = Dao("Game_PlayerActivityGiftTimeLimit")->query('player_id = ? and activity_id IN ( '.$activityIdStr.' )', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
                if (empty($playerActivityGiftTimeLimitList)) {
                    break;
                }
                foreach ($playerActivityGiftTimeLimitList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('Activity')->setPlayerActivityGiftTimeLimitInfo($playerId, $info['activity_id'], $info['period'], $info['gift_id'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
                $start += self::PAGE_LIMIT;
            }

            $start = 0;
            while (true) {
                $playerActivityGiftTimeLimitTypeList = Dao("Game_PlayerActivityGiftTimeLimitType")->query('player_id = ? and activity_id IN ( '.$activityIdStr.' )', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
                if (empty($playerActivityGiftTimeLimitTypeList)) {
                    break;
                }
                foreach ($playerActivityGiftTimeLimitTypeList as $info) {
                    $saveInfo = $info;
                    unset($saveInfo['id']);
                    Redis('Activity')->setPlayerActivityGiftTimeLimitTypeInfo($playerId, $info['activity_id'], $info['period'], $info['type'], $saveInfo, $expireTime);
                }
                $this->commitMulti();
                $start += self::PAGE_LIMIT;
            }
        }

        return true;
    }

}
