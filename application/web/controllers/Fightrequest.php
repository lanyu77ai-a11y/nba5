<?php
require PROJECT_PATH.'pb/vendor/autoload.php';

@include_once PROJECT_PATH.'pb/Pb/GreeterClient.php';
@include_once PROJECT_PATH.'pb/Pb/CardInfo.php';
@include_once PROJECT_PATH.'pb/Pb/FightTeam.php';

@include_once PROJECT_PATH.'pb/Pb/FightResponse.php';
@include_once PROJECT_PATH.'pb/Pb/FightRequest.php';
@include_once PROJECT_PATH.'pb/GPBMetadata/Fight.php';

class FightrequestController extends Parent_Controller_Base{
    public function greetAction()
    {
        $client = new \Pb\GreeterClient('10.103.252.71:8881', [
            'credentials' => \Grpc\ChannelCredentials::createInsecure(),
        ]);

        $hostCard1 = new \Pb\CardInfo();
        $hostCard1->setPcid(1);
        $hostCard1->setCardId(1001);
        $hostCard1->setHeight(188);
        $hostCard1->setCardName("库里");

        $hostCard1->setTwoPoints(85);
        $hostCard1->setThreePoints(99);
        $hostCard1->setAssists(91);
        $hostCard1->setRebounds(71);
        $hostCard1->setSteals(91);
        $hostCard1->setBlocks(65);
        $hostCard1->setTwoPointsAccuracy(97);
        $hostCard1->setThreePointsAccuracy(99);
        $hostCard1->setFreeThrowAccuracy(93);
        $hostCard1->setCpDefense(81);
        $hostCard1->setPass(90);
        $hostCard1->setAggress(75);
        $hostCard1->setGiantMoment(95);
        $hostCard1->setPower(99);

        $powerList99 = array(
            1=>600,
            2=>1200,
            3=>1800,
            4=>2520,
        );
        $powerList99Str = json_encode($powerList99);

        $hostCard1->setPowerDist($powerList99Str);
        $hostCard1->setSetPlayedSeconds(2820);

        $hostCard2 = $hostCard1;
        $hostCard3= $hostCard1;
        $hostCard4= $hostCard1;
        $hostCard5= $hostCard1;

        $hostTeam = new \Pb\FightTeam();
        $hostCardList = $guestCardList = array();
        $hostCardList[] = $hostCard1;
        $hostCardList[] = $hostCard2;
        $hostCardList[] = $hostCard3;
        $hostCardList[] = $hostCard4;
        $hostCardList[] = $hostCard5;
        $hostTeam->setCardList($hostCardList);
        $hostTeam->setPlayerId(1);
        $hostTeam->setTeamId(1);
        $hostTeam->setTeamName("勇士");

        $guestTeam = new \Pb\FightTeam();

        $guestCard1 = $hostCard1;
        $guestCard2 = $hostCard1;
        $guestCard3 = $hostCard1;
        $guestCard4 = $hostCard1;
        $guestCard5 = $hostCard1;
        $guestCardList[] = $guestCard1;
        $guestCardList[] = $guestCard2;
        $guestCardList[] = $guestCard3;
        $guestCardList[] = $guestCard4;
        $guestCardList[] = $guestCard5;
        $guestTeam->setCardList($guestCardList);
        $guestTeam->setPlayerId(2);
        $guestTeam->setTeamId(10);
        $guestTeam->setTeamName("太阳");

        $request = new \Pb\FightRequest();
        $request->setHostTeam($hostTeam);
        $request->setGuestTeam($guestTeam);

        list($reply, $status) = $client->FightGreeter($request)->wait();
var_dump($reply,$status);
        exit;

    }


}