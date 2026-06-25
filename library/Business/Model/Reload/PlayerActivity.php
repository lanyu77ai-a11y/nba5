<?php
class Model_Reload_PlayerActivity extends Model_Reload_Base {
    /**
     * 登录加载(缓存)
     * @param $playerId
     * @param $expireTime
     */
    public function expired($playerId, $expireTime) {
        $time = tt_time();
        $start = 0;
        while(true) {
            $playerActivityList = Dao('Game_PlayerActivity')->query('player_id = ?', [$playerId], '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerActivityList)){
                break;
            }
            foreach ($playerActivityList as $key => $value) {
                $detailRow = Static_Data::getActivityDetailInfo($value['activity_detail_id']);
                if(empty($detailRow) || empty($detailRow['state'])) {
                    continue;
                }
                $activityRow = Static_Data::getActivityInfo($detailRow['activity_id']);
                if(empty($activityRow) || empty($activityRow['state'])){
                    continue;
                }

                M('User_Activity')->getActivityTimeByPlayer($activityRow);
                if($activityRow['reward_end_time'] < $time) {
                    continue;
                }

                $key = tt_create_rkey([Model_Redis_PlayerActivity::TABLE_PLAYER_ACTIVITY, $playerId, $value['activity_detail_id'], $value['batch_no']]);
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerActivityType")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                $key = tt_create_rkey([Model_Redis_PlayerActivity::TABLE_PLAYER_ACTIVITY_TYPE, $playerId, $row['batch_no'], $row['type'], $row['refer'], $row['is_contain']]);
                $this->redis->expireAt($key, $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $key = tt_create_rkey([Model_Redis_PlayerActivity::TABLE_PLAYER_ACTIVITY_ASSESS, $playerId]);
        $this->redis->expireAt($key, $expireTime);
        $this->commitMulti();
    }

    /**
     * 登录加载(数据库)
     * @param $playerId
     * @param $expireTime
     * @throws Exception
     */
    public function reload($playerId, $expireTime) {
        $time = tt_time();
        $start = 0;
        while(true) {
            $playerActivityList = Dao('Game_PlayerActivity')->query('player_id = ?', [$playerId], '*', 'id desc', $start, self::PAGE_LIMIT);
            if(empty($playerActivityList)){
                break;
            }
            foreach ($playerActivityList as $key => $value) {
                $detailRow = Static_Data::getActivityDetailInfo($value['activity_detail_id']);
                if(empty($detailRow) || empty($detailRow['state'])) {
                    continue;
                }
                $activityRow = Static_Data::getActivityInfo($detailRow['activity_id']);
                if(empty($activityRow) || empty($activityRow['state'])){
                    continue;
                }

                M('User_Activity')->getActivityTimeByPlayer($activityRow);
                if($activityRow['reward_end_time'] < $time) {
                    continue;
                }

                Redis('PlayerActivity')->setPlayerActivity($playerId, $value['activity_detail_id'], $value['batch_no'],
                    [
                        'state'=>$value['state'],
                        'reward_time'=>$value['reward_time'],
                        'reward_times'=>$value['reward_times'],
                    ],
                    $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $start = 0;
        while (true) {
            $list = Dao("Game_PlayerActivityType")->query('player_id = ?', array($playerId), '*', 'id desc', $start, self::PAGE_LIMIT);
            if (empty($list)) {
                break;
            }
            foreach ($list as $row) {
                Redis('PlayerActivity')->setPlayerActivityType($playerId, $row['batch_no'], $row['type'], $row['refer'], $row['is_contain'],
                    ['value' => $row['value'], 'update_time' => $row['update_time']], $expireTime);
            }
            $this->commitMulti();
            $start += self::PAGE_LIMIT;
        }

        $playerActivityAssess = Dao("Game_PlayerActivityAssess")->findById($playerId);
        if ($playerActivityAssess) {
            Redis('PlayerActivity')->setAccess($playerId, $playerActivityAssess, $expireTime);
            $this->commitMulti();
        }
    }
}