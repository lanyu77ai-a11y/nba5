<?php
set_time_limit(0);
//exit;

Yaf_Loader::import(PROJECT_PATH.'pb/vendor/autoload.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/GreeterClient.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/CardInfo.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/FightTeam.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/ShowTeam.php');
Yaf_Loader::import(PROJECT_PATH.'pb/GPBMetadata/Fight.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/FightRequest.php');
Yaf_Loader::import(PROJECT_PATH.'pb/Pb/FightResponse.php');


class FightController extends Parent_Controller_Base {



    public function init() {

    }


    public function IndexAction() {
        $postData = $this->post();
        if(!empty($postData)) {
            header("Content-type:text/html;charset=utf-8");
            $args = array();
            $matchTimes = isset($postData['match_times']) && $postData['match_times'] ? $postData['match_times'] : 1;

            $winTimes = array();
            $scores = array(
                'host' => 0,
                'guest' => 0,
            );

            $intros = array();
            $tactics = array();
            $fightTeams = array();
            $fightCoaches = array();



            if(count($postData['data-join']) != 2){
                echo "打不起来";
                exit;
            }

            $hostTeam = new \Pb\FightTeam();

            $hostCardList = $this->getFightTeamLineup($postData, 0);

            //比赛双方展示信息
            $hostShowTeamObj = new \Pb\ShowTeam();
            $hostShowTeamObj->setServerId(C('APP_INFO.server_id'));
            $hostShowTeamObj->setTeamId(15);
            $hostShowTeamObj->setUserCode("ABCDE");
            $hostShowTeamObj->setName("勇士");
            $hostShowTeamObj->setImage('');
            $hostShowTeamObj->setTeamAbility( 0);
            $hostShowTeamObj->setOriginalTeamAbility( 0);
            $hostShowTeamObj->setDivision(0);
            $hostShowTeamObj->setRank(0);
            $hostShowTeamObj->setIsRobot(0);

            $hostTeam->setInitCardList($hostCardList);
            $hostTeam->setPlayerId(1);
            $hostTeam->setTeamId(15); //区分球队id，不能重复，目前用1，2代替
            $hostTeam->setTeamName("勇士");
            $hostTeam->setShowTeam($hostShowTeamObj);



            $guestTeam = new \Pb\FightTeam();
            $guestCardList = $this->getFightTeamLineup($postData, 1);
            $guestShowTeamObj = new \Pb\ShowTeam();
            $guestShowTeamObj->setServerId(C('APP_INFO.server_id'));
            $guestShowTeamObj->setTeamId(30);
            $guestShowTeamObj->setUserCode("FGHIJ");
            $guestShowTeamObj->setName("太阳");
            $guestShowTeamObj->setImage('');
            $guestShowTeamObj->setTeamAbility( 0);
            $guestShowTeamObj->setOriginalTeamAbility( 0);
            $guestShowTeamObj->setDivision(0);
            $guestShowTeamObj->setRank(0);
            $guestShowTeamObj->setIsRobot(0);

            $guestTeam->setInitCardList($guestCardList);
            $guestTeam->setPlayerId(2);
            $guestTeam->setTeamId(30); //区分球队id，不能重复，目前用1，2代替
            $guestTeam->setTeamName("太阳");
            $guestTeam->setShowTeam($guestShowTeamObj);

            if(empty($hostTeam) || empty($guestTeam) ) {
                echo "打不起来";
                exit;
            }

            echo "<pre>";


            $request = new \Pb\FightRequest();
            $request->setFightType(Model_User_Fight::FIGHT_TYPE_PVE);
            $request->setFightStage(0);
            $request->setHostTeam($hostTeam);
            $request->setGuestTeam($guestTeam);
            $request->setMatchId(1);
            $cacheOnly = true;
            $request->setCacheOnly($cacheOnly);

            $rpcClient = new \Pb\GreeterClient('127.0.0.1:1019', [
                'credentials' => \Grpc\ChannelCredentials::createInsecure(),
            ]);

            $rows = array();
            $totalMatchTimes = 0;
            $hostWin = $guestWin = 0;
            $cardMatchList = array();
            for($i = 1; $i <= $matchTimes; $i++) {
                list($reply, $status) = $rpcClient->FightGreeter($request)->wait();
                if($status->code == 0){
                    $reply = json_decode($reply->getReply(), true);
                    if($reply['match_live']['host_score'] > $reply['match_live']['guest_score']){
                        $hostWin ++;
                    }else{
                        $guestWin ++;
                    }

                    foreach (array($reply['host_team'], $reply['guest_team']) as $team){
                        foreach ($team['card_list'] as $card){
                            if(!isset($cardMatchList[$card['card_name']])){
                                $cardMatchList[$card['card_name']] = array(
                                    //2分命中
                                    'twht'=>0,
                                    //2分出手
                                    'twt'=>0,
                                    //3分命中
                                    'thht'=>0,
                                    //3分出手
                                    'tht'=>0,
                                    //罚球命中
                                    'fht'=>0,
                                    //罚球出手
                                    'ft'=>0,
                                    //得分
                                    'p'=>0,
                                    //进攻篮板
                                    'oft'=>0,
                                    //防守篮板
                                    'det'=>0,
                                    //总篮板
                                    'rt'=>0,
                                    //助攻
                                    'at'=>0,
                                    //抢断
                                    'st'=>0,
                                    //封盖
                                    'bt'=>0,
                                    //失误
                                    'tt'=>0,
                                    //犯规
                                    'fot'=>0,
                                    //出场时间
                                    'sp'=>0,
                                );
                            }
                            foreach ($cardMatchList[$card['card_name']] as $field =>$val){
                                if(!empty($card['card_match'][$field])){
                                    $cardMatchList[$card['card_name']][$field] += $card['card_match'][$field];
                                }
                            }
                        }

                    }

                }

            }

            echo "勇士胜场:", $hostWin, "\n";
            echo "太阳胜场:", $guestWin, "\n";

            foreach ($cardMatchList as $name =>$match){
                //库里：2分命中+2分投篮+2分命中率+3分命中+3分投篮+3分命中率+总命中+总投篮+总命中率+罚球命中+罚球投篮+罚球命中率+
                //得分+前场板+后场板+篮板+助攻+抢断+封盖+失误+犯规

                $twhtAvg = bcdiv($match['twht'], $matchTimes, 1);

                $twtAvg = bcdiv($match['twt'], $matchTimes, 1);
                $tAvg= $thtAvg = $fAvg = $pavg = $threeAvg = $playerMinAvg = 0;
                if($match['twt']){
                    $tAvg = bcdiv($match['twht'], $match['twt'], 3) * 100;
                }
                $thhtAvg = bcdiv($match['thht'], $matchTimes, 1);
                $thtAvg = bcdiv($match['tht'], $matchTimes, 1);
                if($match['tht']) {
                    $threeAvg = bcdiv($match['thht'], $match['tht'], 3) * 100;
                }
                $fhtAvg = bcdiv($match['fht'], $matchTimes, 1);
                $ftAvg = bcdiv($match['ft'], $matchTimes, 1);
                if($match['ft']) {
                    $fAvg = bcdiv($match['fht'], $match['ft'], 3) * 100;
                }

                $pavg = bcdiv($match['p'], $matchTimes, 1);

                $oftAvg = bcdiv($match['oft'], $matchTimes, 1);
                $detAvg = bcdiv($match['det'], $matchTimes, 1);
                $atAvg = bcdiv($match['at'], $matchTimes, 1);
                $stAvg = bcdiv($match['st'], $matchTimes, 1);
                $btAvg =  bcdiv($match['bt'], $matchTimes, 1);
                $ttAvg =  bcdiv($match['tt'], $matchTimes, 1);
                $fotAvg = bcdiv($match['fot'], $matchTimes, 1);

                if($match['sp'] > 0){
                    $totalSeconds = $match['sp'] / 10;
                    $avgSeconds = bcdiv($totalSeconds, $matchTimes, 1);
                    $playerMinAvg = bcdiv($avgSeconds, 60, 1);
                }

                $str = $name.':2分命中='.$twhtAvg.' 2分出手='.$twtAvg.' 2分命中率='.$tAvg;
                $str.= ' 3分命中='.$thhtAvg.' 3分出手='.$thtAvg.' 3分命中率='.$threeAvg;
                $str.= ' 罚球命中='.$fhtAvg.' 罚球分出手='.$ftAvg.' 罚球命中率='.$fAvg;
                $str.= ' 场均得分='.$pavg;
                $str.= ' 前场篮板='.$oftAvg;
                $str.= ' 后场篮板='.$detAvg;
                $str.= ' 助攻='.$atAvg;
                $str.= ' 抢断='.$stAvg;
                $str.= ' 封盖='.$btAvg;
                $str.= ' 失误='.$ttAvg;
                $str.= ' 犯规='.$fotAvg;
                $str.= ' 出场分钟='.$playerMinAvg;

                echo $str."\n";
            }


            exit;
        }
    }

    private function getFightTeamLineup($postData, $times) {
        $fightCardList = [];
        for($pos = 1; $pos <= 10; $pos++) {
            $fightCard = new \Pb\CardInfo();
            $fightCard->setPcid($postData['card_id_'.$pos][$times]);
            $fightCard->setCardId($postData['card_id_'.$pos][$times]);

            $fightCard->setCardName($postData['name_'.$pos][$times]);

            $fightCard->setTwoPoints($postData['two_points_'.$pos][$times]);
            $fightCard->setThreePoints($postData['three_points_'.$pos][$times]);
            $fightCard->setAssists($postData['assists_'.$pos][$times]);
            $fightCard->setRebounds($postData['rebounds_'.$pos][$times]);
            $fightCard->setSteals($postData['steals_'.$pos][$times]);
            $fightCard->setBlocks($postData['blocks_'.$pos][$times]);
            $fightCard->setTwoPointsAccuracy($postData['two_points_accuracy_'.$pos][$times]);
            $fightCard->setThreePointsAccuracy($postData['three_points_accuracy_'.$pos][$times]);
            $fightCard->setCpDefense($postData['cp_defense_'.$pos][$times]);
            $fightCard->setPass($postData['pass_'.$pos][$times]);
            $fightCard->setHeight($postData['height_'.$pos][$times]);
            $fightCard->setPower($postData['power_'.$pos][$times]);
            $fightCard->setFreeThrowAccuracy($postData['free_throw_accuracy_'.$pos][$times]);

            $fightCard->setAggress($postData['aggress_'.$pos][$times]);
            $fightCard->setGiantMoment($postData['giant_moment_'.$pos][$times]);

//            $staticCardPowerMinutesInfo = Static_Data::getCardPowerMinutesInfo($postData['power_'.$pos][$times]);
//            if ($staticCardPowerMinutesInfo) {
//                $powerDist = [];
//                for ($period = 1; $period <= 4; $period++) {
//                    $powerDist[$period] = (int)$staticCardPowerMinutesInfo['period_total_'.$period] * 60;
//                }
//                $staticCardPowerMinutesInfo['power_dist'] = $powerDist;
//            }
            $powerDist = [];
            $powerMinute = $postData['power_'.$pos][$times];
            $periodMinute = $powerMinute / 4;
            $powerDist[1] = $periodMinute * 60;
            $powerDist[2] = $periodMinute * 60 * 2;
            $powerDist[3] = $periodMinute * 60 * 3;
            $powerDist[4] = $powerMinute * 60;

            $fightCard->setPowerDist(json_encode($powerDist));
            $fightCard->setSetPlayedSeconds($powerMinute * 60);
            $fightCard->setAbility(90);
            $fightCardList[] = $fightCard;
        }
        return $fightCardList;
    }

}
