<?php
class Model_Reload_NameMatch extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function expired($playerId, $expireTime) {
        //冠名只看近几天，不会过期

    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        $today = date("Ymd");
        $tomorrow = date("Ymd", strtotime($today) + 86400);
        $last5Day = date("Ymd", strtotime($today) - 86400 * 5);
        $playerNameMatchList = Dao("Game_NameMatch")->query('player_id = ? and day >= ? and day <= ?', array($playerId, $last5Day, $tomorrow));
        if(!empty($playerNameMatchList)){
            foreach ($playerNameMatchList as $row) {
                $saveInfo = $row;
                unset($saveInfo['id']);
                Redis('NameMatch')->setNameMatchInfo($row['server_id'], $row['day'], $row['num'], $saveInfo, 86400*5);
            }
            $this->commitMulti();
        }

    }
}
