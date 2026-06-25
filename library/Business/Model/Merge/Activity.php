<?php
class Model_Merge_Activity extends Model_Merge_Base {
    /**
     * 活动合服
     * 当前只影响到扑克牌|球队保卫战
     * @param $fromServerIds
     * @param $serverId
     */
    public function exec($fromServerIds, $serverId) {
        $nowTime = tt_time();
        $roundFinishList = [];
        $activityExpireList = [];
        foreach ($fromServerIds as $oldServerId) {
            $typeActivityList = Static_Data::getTypeActivityListRewardEndTime($oldServerId, Constant_Param::ACTIVITY_POKER);
            foreach ($typeActivityList as $typeActivity) {
                $activityId = $typeActivity['id'];
                $rounds = Static_Data::getActivityPokerRoundList($activityId);
                $activityInfo = Static_Data::getServerActivityInfo($oldServerId, $activityId);
                $expireSeconds = $activityInfo['reward_end_time'] + 86400 * 7 - $nowTime;
                foreach ($rounds as $round) {
                    $finishTime = Redis('ActivityPoker')->getPokerRoundFinishServer($activityId, $round, $oldServerId);
                    if ($finishTime) {
                        $roundFinishList[$activityId][$round] = $finishTime;
                    }
                }
                $activityExpireList[$activityId] = $expireSeconds;
            }

            $count = 0;
            $typeActivityList = Static_Data::getTypeActivityListRewardEndTime($oldServerId, Constant_Param::ACTIVITY_TYPE_TEAM_DEFENSE);
            foreach ($typeActivityList as $typeActivity) {
                $activityId = $typeActivity['id'];
                $batchNo = date('Ymd', $typeActivity['start_time']);
                $expire = $typeActivity['reward_end_time'] - $nowTime + 86400 * 7;
                foreach (Model_User_ActivityTeamDefense::TEAM_DEFENSE_LIST as $type) {
                    $rankKey = Redis('ActivityTeamDefense')->getRankKey($oldServerId, $activityId, $batchNo, $type);
                    $rankList = Redis('Activity')->zRevRange($rankKey, 0, - 1, true);
                    foreach ($rankList as $playerId => $score) {
                        ++$count;
                        Redis('ActivityTeamDefense')->addPlayerTeamDefenseRankList($activityId, $batchNo, $score, $serverId, $playerId, $type, $expire);
                        if ($count % $this->pipeMod == 0) {
                            Redis()->commitMulti();
                        }
                    }
                }
            }
            Redis()->commitMulti();
        }

        foreach ($roundFinishList as $activityId => $roundList) {
            foreach ($roundList as $round => $finishTime) {
                Redis('ActivityPoker')->setPokerRoundFinishServer($activityId, $round, $serverId, $finishTime, $activityExpireList[$activityId]);
            }
        }
        Redis()->commitMulti();
    }
}