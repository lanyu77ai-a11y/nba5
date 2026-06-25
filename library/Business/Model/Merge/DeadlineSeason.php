<?php
//限时联赛合服
class Model_Merge_DeadlineSeason extends Model_Merge_Base {
    public function exec($fromServerIds, $serverId) {
        $lastPeriod = tt_monday_date_format(-1);
        $currPeriod = tt_monday_date_format();
        $nextPeriod = tt_monday_date_format(1);
        foreach (array(0, $lastPeriod, $currPeriod, $nextPeriod) as $showPeriod){
            $staticDeadlineSeasonIds = Static_Data::getPeriodDeadLineSeasonList($showPeriod);
            if(empty($staticDeadlineSeasonIds)){
                continue;
            }
            foreach ($staticDeadlineSeasonIds as $id){
                $staticDeadlineSeason = Static_Data::getDeadLineSeasonInfo($id);
                if(empty($staticDeadlineSeason['state']) || $staticDeadlineSeason['period'] != $showPeriod){
                    continue;
                }

                //跨服房间不用合
                if(!empty($staticDeadlineSeason['is_cross'])){
                    continue;
                }

                if (empty($showPeriod)){
                    $renamePeriods = array($lastPeriod, $currPeriod, $nextPeriod);
                }else{
                    $renamePeriods = array($showPeriod);
                }
                foreach ($fromServerIds as $fromServerId){
                    foreach ($renamePeriods  as $renamePeriod){
                        $periodExpireTime = strtotime($renamePeriod) + 86400*30;
                        //参与玩家列表
                        //只能一个个循环累加，不能直接rename(可能多个源服务器合并成一个服务器)
                        $joinList = Redis('DeadlineSeason')->getDeadlinePeriodJoinList($renamePeriod, $id, $fromServerId, 0, -1, true);
                        if($joinList){
                            foreach ($joinList as $joinUid=>$joinScore){
                                Redis('DeadlineSeason')->addDeadlinePeriodJoinList($joinUid, $joinScore, $renamePeriod, $id, $serverId, $periodExpireTime);
                                Redis()->commitMulti();
                            }
                        }

                        //本周已创建season列表
                        $oldCkey = tt_create_rkey(array(Model_Redis_DeadlineSeason::DEADLINE_SEASON_PERIOD_CREATE_LIST, $renamePeriod, $id, $fromServerId));
                        $newCkey = tt_create_rkey(array(Model_Redis_DeadlineSeason::DEADLINE_SEASON_PERIOD_CREATE_LIST, $renamePeriod, $id, $serverId));
                        Redis('DeadlineSeason')->solidRename($oldCkey, $newCkey);

                        //创建锁
                        $oldLockKey = tt_create_rkey(array('QUEUE_PERIOD_DEADLINE_SEASON_CREATE_LOCK', $renamePeriod, $id, $fromServerId));
                        $newLockKey = tt_create_rkey(array('QUEUE_PERIOD_DEADLINE_SEASON_CREATE_LOCK', $renamePeriod, $id, $serverId));
                        Redis('DeadlineSeason')->solidRename($oldLockKey, $newLockKey);
                        Redis()->commitMulti();
                    }
                    Redis()->commitMulti();
                }
            }
        }
        Redis()->commitMulti();
    }

}
