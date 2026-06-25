<?php
//商城限购加载
class Model_Reload_Shop extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
         $limitShopList = Static_Data::getLimitShopList();
         if($limitShopList){
             foreach ($limitShopList as $shopId){
                 //玩家限购key延期
                 $key = tt_create_rkey(array(Model_Redis_Shop::PLAYER_SHOP_TABLE, $playerId, $shopId, 1, 0));
                 $buyNum = (int)$this->redis->hGet($key, 'buy_num');
                 if($buyNum){
                     $this->redis->expireAt($key, $expireTime);
                     $this->commitMulti();
                 }
             }
         }

        //玩家名人堂抽包表
        $key = tt_create_rkey(array(Model_Redis_Shop::PLAYER_SUPPER_FAMOUS_KEY, $playerId));
        $this->redis->expireAt($key, $expireTime);

        //玩家教练名人堂抽包表
        $key = tt_create_rkey(array(Model_Redis_Shop::PLAYER_COACH_SUPPER_FAMOUS_KEY, $playerId));
        $this->redis->expireAt($key, $expireTime);

        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime){
        $nowTime = tt_time();
        $period = tt_monday_date_format();
        $nextPeriod = tt_monday_date_format(1);
        $expireKeyList = [];
        $playerShopList = Dao("Game_Player")->querySql('select  * from player_shop where player_id =? and  (type = 1 or (sub_type >= ? and sub_type < ?))', array($playerId, $period, $nextPeriod));
        if (!empty($playerShopList)) {
            foreach ($playerShopList as $row) {
                $saveRow = $row;
                unset($saveRow['id']);
                $saveExpireTime = $expireTime;
                //玩家总限购
                if ($row['type'] == 1) {
                    $key = tt_create_rkey(array(Model_Redis_Shop::TYPE_SHOP_PLAYER_BUY, $row['shop_id']));
                    $this->redis->hSet($key, $playerId, $row['buy_num']);
                }
                //每日限购
                if ($row['type'] == 2) {
                    $today = date("Ymd");
                    $key = tt_create_rkey(array(Model_Redis_Shop::TYPE_SHOP_PLAYER_DAY_BUY, $row['shop_id'], $today));
                    $this->redis->hSet($key, $playerId, $row['buy_num']);
                    $saveExpireTime = $nowTime + 86400 ;
                    $expireKeyList[$key] = $saveExpireTime;
                }
                //每周限购
                if ($row['type'] == 3) {
                    $period = tt_monday_date_format();
                    $key = tt_create_rkey(array(Model_Redis_Shop::TYPE_SHOP_PLAYER_WEEK_BUY, $row['shop_id'], $period));
                    $this->redis->hSet($key, $playerId, $row['buy_num']);
                    $saveExpireTime = strtotime($nextPeriod) + 86400 * 2;
                    $expireKeyList[$key] = $saveExpireTime;
                }
                Redis('Shop')->savePlayerShop($playerId, $row['shop_id'], $row['type'], $row['sub_type'], $saveRow, $saveExpireTime);
            }

            foreach ($expireKeyList as $key => $expireTime) {
                $this->redis->expire($key, $expireTime);
            }

            $this->commitMulti();
        }

        //名人堂抽包
        $playerSupperFamousInfo = Dao('Game_PlayerSupperFamous')->find('id = ?', $playerId);
        if(!empty($playerSupperFamousInfo)){
            unset($playerSupperFamousInfo['id']);
            Redis('Shop')->reloadPlayerSupperFamousInfo($playerId, $playerSupperFamousInfo, $expireTime);
        }

        //教练名人堂抽包
        $playerCoachSupperFamousInfo = Dao('Game_PlayerCoachSupperFamous')->find('id = ?', $playerId);
        if(!empty($playerCoachSupperFamousInfo)){
            unset($playerCoachSupperFamousInfo['id']);
            Redis('Shop')->reloadPlayerCoachSupperFamousInfo($playerId, $playerCoachSupperFamousInfo, $expireTime);
        }
    }
}
