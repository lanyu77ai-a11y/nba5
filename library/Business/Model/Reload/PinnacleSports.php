<?php
class Model_Reload_PinnacleSports extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $now = tt_time();
        $today = date('Ymd');
        $week = tt_monday_date_format();
        //每日战斗次数
        $key = tt_create_rkey([Model_Redis_PinnacleSports::TABLE_PLAYER_PINNACLE_SPORTS, $playerId, $today]);
        $this->redis->expireAt($key, $expireTime);
        $this->commitMulti();

        //每周累计信息
        $typeIds = Static_Data::getPinnacleSportsTypeList();
        foreach ($typeIds as $typeId) {
            $key = tt_create_rkey([Model_Redis_PinnacleSports::TABLE_PLAYER_PINNACLE_SPORTS_TOTAL, $playerId, $typeId, $week]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();

            //类型每日比赛信息
            $key = tt_create_rkey([Model_Redis_PinnacleSports::TABLE_PLAYER_PINNACLE_SPORTS_BATCH, $playerId, $typeId, $today]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();

            //刷新对手信息
            $playerBatchInfo = Redis('PinnacleSports')->getPlayerPinnacleSportsBatchInfo($playerId, $typeId, $today, ['times']);
            if(!empty($playerBatchInfo['times'])){
                $key = tt_create_rkey([Model_Redis_PinnacleSports::TABLE_PLAYER_PINNACLE_SPORTS_BATCH, $playerId, $typeId, $today, (int)$playerBatchInfo['times']]);
                $this->redis->expireAt($key, $expireTime);
                $this->commitMulti();
            }

            //阵容信息
            $key = tt_create_rkey([Model_Redis_PinnacleSports::TABLE_PLAYER_PINNACLE_SPORTS_LINEUP, $playerId, $typeId]);
            $this->redis->expireAt($key, $expireTime);
            $this->commitMulti();
        }


        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     */
    public function reload($playerId, $expireTime) {
        $week = tt_monday_date_format();

        $playerLineupList = Dao('Game_PlayerPinnacleSportsLineup')->query('player_id=?', [$playerId], '*', 'id asc');
        foreach ($playerLineupList as $playerLineupInfo) {
            unset($playerLineupInfo['id']);
            Redis('PinnacleSports')->savePlayerPinnacleSportsLineupInfo($playerId, $playerLineupInfo['type_id'], $playerLineupInfo, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();

        $list = Dao('Game_PlayerPinnacleSportsTotal')->query('player_id=? and week_batch=?', [$playerId, $week], '*', 'id asc');
        foreach ($list as $info) {
            unset($info['id']);
            Redis('PinnacleSports')->savePlayerPinnacleSportTotalInfo($playerId, $info['type_id'], $info['week_batch'], $info, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();

        $dayList = [];
        for($i=0; $i<=6; $i++){
            $dayList[] = date('Ymd',strtotime($week)+$i*86400);
        }

        $list = Dao('Game_PlayerPinnacleSports')->query('player_id=? and day_batch in ('.implode(',', $dayList).')', [$playerId], '*', 'id asc');
        foreach ($list as $info){
            unset($info['id']);
            Redis('PinnacleSports')->savePlayerPinnacleSportsInfo($playerId, $info['day_batch'], $info, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();

        $list = Dao('Game_PlayerPinnacleSportsBatch')->query('player_id=? and day_batch in ('.implode(',', $dayList).')', [$playerId], '*', 'id asc');
        foreach ($list as $info){
            unset($info['id']);
            Redis('PinnacleSports')->savePlayerPinnacleSportsBatchInfo($playerId, $info['type_id'], $info['day_batch'], $info, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();

        $list = Dao('Game_PlayerPinnacleSportsBatchTimes')->query('player_id=? and day_batch in ('.implode(',', $dayList).')', [$playerId], '*', 'id asc');
        foreach ($list as $info){
            unset($info['id']);
            Redis('PinnacleSports')->savePlayerPinnacleSportsBatchTimesInfo($playerId, $info['type_id'], $info['day_batch'], $info['times'], $info, $expireTime);
            $this->commitMulti();
        }
        $this->commitMulti();

    }
}