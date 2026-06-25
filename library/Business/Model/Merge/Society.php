<?php
class Model_Merge_Society extends Model_Merge_Base {
    /**
     * 排行榜合服
     * @param $fromServerIds
     * @param $serverId
     */
    public function exec($fromServerIds, $serverId) {
        $newNameList = $nameList = [];
        $period = tt_monday_date_format();
        foreach ($fromServerIds as $oldServerId) {
            $societyNameList = Redis('Society')->getSocietyNameList($oldServerId);
            foreach ($societyNameList as $name => $sid) {
                if (!isset($nameList[$name])) {
                    $nameList[$name] = 0;
                } else {
                    ++$nameList[$name];
                    $name .= $nameList[$name];
                    Redis('Society')->setSocietyInfo($sid, ['name' => $name]);
                }
                $newNameList[$name] = $sid;
            }
            Redis('Society')->expireSocietyNameList($oldServerId, $this->expire);

            $societyAbilityList = Redis('Society')->getSocietyAbilityList($oldServerId, 0, -1, true);
            foreach ($societyAbilityList as $sid => $score) {
                Redis('Society')->setSocietyAbilityList($sid, $score, $serverId);
            }
            Redis('Society')->expireSocietyAbilityList($oldServerId, $this->expire);

            $societyLevelList = Redis('Society')->getSocietyLevelList($oldServerId, 0, -1, true);
            foreach ($societyLevelList as $sid => $score) {
                Redis('Society')->setSocietyLevelList($sid, $score, $serverId);
            }
            Redis('Society')->expireSocietyLevelList($oldServerId, $this->expire);

            Redis()->commitMulti();

            //公会BOSS每周排行榜
            $bossList = Redis('SocietyBoss')->getSocietyBossPeriodRankList($oldServerId, $period, 0, -1, true);
            foreach ($bossList as $sid => $score) {
                Redis('SocietyBoss')->setSocietyBossPeriodScore($serverId, $period, $sid, $score, $this->expire);
            }
            Redis()->commitMulti();
        }

        if ($newNameList) {
            Redis('Society')->pSetSocietyNameList($serverId, $newNameList);
            Redis()->commitMulti();
        }
    }
}