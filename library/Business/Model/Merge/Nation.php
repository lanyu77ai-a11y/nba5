<?php
//全国大赛
class Model_Merge_Nation extends Model_Merge_Base {
    private array $mergeNationList = array();

    public function exec($fromServerIds, $serverId) {
        //合服逻辑
        $bigServerId = C('CENTER_CONFIG.server_id');
        foreach ($fromServerIds as $fromServerId){
            $joinList = Redis("Nation")->getServerHisList($bigServerId, $fromServerId);
            if(!empty($joinList)){
                foreach ($joinList as $joinStr){
                    if(isset($this->mergeNationList[$joinStr])){
                        continue;
                    }
                    list($hisPeriod, $hisperiodIndex) = explode(":", $joinStr);
                    $centerNation = Redis("Nation")->getCenterNationInfo($hisPeriod, $hisperiodIndex);
                    //历届冠军id
                    if(!empty($centerNation['champion_id'])){
                        list($chamBserverId, $chamServerId, $chamUid) = explode(":", $centerNation['champion_id']);
                        if($chamBserverId == $bigServerId && in_array($chamServerId, $fromServerIds)){
                            $newChampionId = tt_create_rkey(array($bigServerId, $serverId, $chamUid));
                            Redis("Nation")->setCenterNationInfo($hisPeriod, $hisperiodIndex, array('champion_id'=>$newChampionId));
                        }
                    }
                    $this->mergeNationList[$joinStr] = $joinStr;
                }
            }
            
            //本服参与历史记录
            $hisList = Redis("Nation")->getServerHisList($bigServerId, $fromServerId);
            if($hisList){
                foreach ($hisList as $addStr){
                    list($addPeriod, $addPeriodIndex) = explode(":", $addStr);
                    Redis("Nation")->addServerLivePeriodIndex($bigServerId, $serverId, $addPeriod, $addPeriodIndex);
                }
            }
            Redis()->commitMulti();
        }
        Redis()->commitMulti();

        //忽略同步数据库
        Redis()->ignoreSync(true);
        //正在进行中的本期全国大赛
        $periodIndex = 0;
        //直接读DB
        $templateList = Static_CrossDbData::getNationTemplate();
        if(!empty($templateList)){
            foreach ($templateList as $template){
                $serverList = json_decode($template['server_list'], true);
                if(isset($serverList[$bigServerId])){
                    $periodIndex = $template['period_index'];
                    break;
                }
            }
        }
        if(!empty($periodIndex)){
            $period = tt_monday_date_format();
            $nation = Redis("Nation")->getCenterNationInfo($period, $periodIndex);
            if ($nation) {
                for ($countryId = 0; $countryId <= Model_User_Nation::COUNTRY_NUM; $countryId ++){
                    for ($round = 1;$round<= $nation['round']; $round ++){
                        //每一轮玩家坑位列表
                        $posList = Redis("Nation")->getRoundPlayerList($period, $periodIndex, $countryId, $round, true);
                        if(!empty($posList)){
                            foreach ($posList as $posStr => $pos){
                                list($posBserverId, $posServerId, $posUid) = explode(":", $posStr);
                                //合服区的玩家
                                if($posBserverId == $bigServerId && in_array($posServerId, $fromServerIds)){
                                    $newPosStr = tt_create_rkey(array($bigServerId, $serverId, $posUid));
                                    //删除旧,增加新
                                    Redis("Nation")->remRoundPlayerPos($period, $periodIndex, $countryId, $round,$posStr);
                                    Redis("Nation")->addRoundPlayerPos($period, $periodIndex, $countryId, $round,$newPosStr, $pos);

                                    if($round == 1){
                                        $oldPlayerPeriodkey = tt_create_rkey(array(Model_Redis_Nation::PLAYER_PERIOD_NATION_TABLE, $period, $periodIndex, $posStr));
                                        $newPlayerPeriodkey = tt_create_rkey(array(Model_Redis_Nation::PLAYER_PERIOD_NATION_TABLE, $period, $periodIndex, $newPosStr));
                                        Redis("Nation")->crossRename($oldPlayerPeriodkey, $newPlayerPeriodkey);
                                        //更新serverId
                                        Redis("Nation")->setPlayerNationByPeriod($newPosStr, $period, $periodIndex, array('server_id'=>$serverId));
                                    }
                                }
                            }
                            Redis()->commitMulti();
                        }
                    }

                    //县种子队
                    $seedList = Redis("Nation")->getCountrySeedList($period, $periodIndex, $countryId, true);
                    if(!empty($seedList)){
                        foreach ($seedList as $seedStr=>$seedRank){
                            list($seedBserverId, $seedServerId, $seedUid) = explode(":", $seedStr);
                            //合服区的玩家
                            if($seedBserverId == $bigServerId && in_array($seedServerId, $fromServerIds)){
                                $newSeedStr = tt_create_rkey(array($bigServerId, $serverId, $seedUid));
                                //删除旧,增加新
                                Redis("Nation")->remCountrySeedList($period, $periodIndex, $countryId, $seedStr);
                                Redis("Nation")->addCountrySeedList($period, $periodIndex, $countryId, $newSeedStr, $seedRank);
                            }
                        }
                        Redis()->commitMulti();
                    }
                    Redis()->commitMulti();


                    //比赛玩家id
                    $roundMatchList = Redis("Nation")->getCountryMatchList($period, $periodIndex, $countryId, 0, "+inf");
                    if(!empty($roundMatchList)){
                        foreach ($roundMatchList as $nationMatchId){
                            $nationMatch = Redis("Nation")->getCenterMatchInfo($nationMatchId);
                            $updateMatch = array();
                            //主客场玩家，胜者
                            foreach (array('guest_player_str', 'host_player_str', 'winner') as $field){
                                if(!empty($nationMatch[$field])){
                                    $matchPlayerStr = $nationMatch[$field];
                                    list($matchBserverId, $matchServerId, $matchkUid) = explode(":", $matchPlayerStr);
                                    //合服区的玩家
                                    if($matchBserverId == $bigServerId && in_array($matchServerId, $fromServerIds)){
                                        $newMatchPlayerStr = tt_create_rkey(array($bigServerId, $serverId, $matchkUid));
                                        $updateMatch[$field] = $newMatchPlayerStr;
                                    }
                                }
                            }
                            if(!empty($updateMatch)){
                                Redis("Nation")->setCenterMatchInfo($nationMatchId, $updateMatch) ;
                            }
                            Redis()->commitMulti();
                        }
                    }
                }
            }

            //全国大赛种子
            $nationSeedList = Redis("Nation")->getNationSeedPlayerList($period, $periodIndex);
            if(!empty($nationSeedList)){
                foreach ($nationSeedList as $nationSeedStr=>$nationLevel){
                    list($naseedBserverId, $naseedServerId, $naseedUid) = explode(":", $nationSeedStr);
                    //合服区的玩家
                    if($naseedBserverId == $bigServerId && in_array($naseedServerId, $fromServerIds)){
                        $newNaSeedStr = tt_create_rkey(array($bigServerId, $serverId, $naseedUid));
                        //删除旧,增加新
                        Redis("Nation")->remNationSeedPlayer($period, $periodIndex, $nationSeedStr);
                        Redis("Nation")->addNationSeedPlayer($period, $periodIndex, $newNaSeedStr, $nationLevel);
                    }
                }
                Redis()->commitMulti();
            }

            //县大赛玩家排名
            $countryRankList = Redis("Nation")->getCountryPlayerRank($period, $periodIndex);
            if(!empty($countryRankList)){
                foreach ($countryRankList as $cRankStr=>$cRank){
                    list($crankBserverId, $crankServerId, $crankUid) = explode(":", $cRankStr);
                    //合服区的玩家
                    if($crankBserverId == $bigServerId && in_array($crankServerId, $fromServerIds)){
                        $newCrankStr = tt_create_rkey(array($bigServerId, $serverId, $crankUid));
                        //删除旧,增加新
                        Redis("Nation")->remCountryPlayerRank($period, $periodIndex, $cRankStr);
                        Redis("Nation")->addCountryPlayerRank($period, $periodIndex, $newCrankStr, $cRank);
                    }
                }
                Redis()->commitMulti();
            }
        }
        Redis()->commitMulti();
        //还原 忽略同步数据库
        Redis()->ignoreSync(false);
        //更新数据库里的旧server_id
        $oldServerIdStr = implode(',', $fromServerIds);
        Dao('Game_Cross_PlayerPeriodNation')->executeSql("UPDATE `player_period_nation` SET server_id = $serverId  WHERE big_server_id = $bigServerId  AND server_id IN ( $oldServerIdStr )");

        $this->clear();
    }


    protected function clear() {
        $this->mergeNationList = [];

    }
}