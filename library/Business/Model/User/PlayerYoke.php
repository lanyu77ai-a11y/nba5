<?php

/**
 * 玩法：羁绊
 */
class Model_User_PlayerYoke extends Model_User_Base
{
    //没有羁绊的阵容类型
    const NO_LINEUP_TYPE_YOKE_LIST = array();

    public function __construct()
    {
        parent::__construct();
    }

    function buildDao()
    {

    }

    /**
     * 全部羁绊列表
     * @param $isRecommend
     * @param int $num
     * @param int $teamId
     * @param int $offset
     * @param int $limit
     * @return array
     * @throws Exception
     */
    public function getAllYokeList($isRecommend, $num = 0, $teamId = 0, $offset = 0, $limit = 20){
        $yokeList = Static_Data::getCardYokeList();
        $playerId = $this->uid;
        $lineIds = $this->getYokeLineupList($playerId);
        $lineupCards = array();
        foreach($lineIds as $lineupId) {
            M('User_Lineup')->getLineupCardList($lineupId, $lineupCards);
        }

        $list = array();
        $j = $pageNum = 0;
        foreach($yokeList as $yokeListInfo){
            $yokeId = $yokeListInfo['id'];
            $yokeInfo = Static_Data::getCardYoke($yokeId);
            //筛选推荐羁绊
            if(!empty($isRecommend) && empty($yokeInfo['is_recommend'])) {
                continue;
            }

            //筛选指定球员数量的羁绊
            if(!empty($num) && $yokeInfo['num'] != $num) {
                continue;
            }

            //筛选指定球队的羁绊
            if(!empty($teamId)) {
                $memberList = Static_Data::getCardYokeDetail($yokeId);
                $hasTeam = 0;
                foreach ($memberList as $templateMemberId => $memberInfo) {
                    $cardLists = Static_Data::getYokeMemberChangeCpCard($templateMemberId);
                    foreach ($cardLists as $cardId) {
                        $staticCardInfo = Static_Data::getCardInfo($cardId);
                        if($staticCardInfo['team_id'] == $teamId) {
                            $hasTeam = 1;
                            break;
                        }
                    }
                }
                if(empty($hasTeam)) {
                    continue;
                }
            }
            $pageNum ++;
            if($pageNum <= $offset) {
                continue;
            }

            if($pageNum > $offset + $limit) {
                break;
            }

            $list[$j] = array(
                'name' => $yokeInfo['name'],
                'yoke_id' => $yokeId,
                'desc' => $yokeInfo['desc'],
                'intro' => $yokeInfo['intro'],
            );

            $newYokeDetail = array();
            $yokeMemberInfo = Static_Data::getCardYokeDetail($yokeId);
            foreach($yokeMemberInfo as $yokeMember => $yokeDetailId) {
                //球员换位置
                $yokeDetail = Static_Data::getCardYokeDetailById($yokeDetailId);
                $playerCardList = Redis('Cards')->getPlayerTemplateMemberCards($playerId, $yokeMember);
                $yokeDetail['is_have'] = !empty($playerCardList) ? 1 : 0;
                $yokeDetail['is_battle'] = isset($lineupCards[$yokeMember]) ? 1 : 0;
                $newYokeDetail[] = $yokeDetail;
            }

            $list[$j]['member_info'] = $newYokeDetail;

            if(empty($yokeDetail['is_battle']) && !empty($yokeDetail['is_have'])){
                //没有上阵 而且 是都有的
                $list[$j]['is_activation'] = 1;//可激活
            }elseif(!empty($yokeDetail['is_battle']) && !empty($yokeDetail['is_have'])){
                //都上阵
                $list[$j]['is_activation'] = 2;//已激活
            }else{
                $list[$j]['is_activation'] = 0;//不显示
            }
            $j++;
        }

        $isLastPage = 1;
        if(count($list) >= $limit) {
            $isLastPage = 0;
        }

        return array('list' => $list, 'is_last_page' => $isLastPage, 'offset' => $offset + $limit);
    }

    /**
     * 当前羁绊详情
     * @param $lineupId
     * @return array
     */
    public function getPlayerYokeDetail($lineupId){
        $list = $cardList = array();
        $lineupCards =  array();
        list($yokeIds) = M('User_Lineup')->getLineupCardList($lineupId, $lineupCards);
        if(!empty($yokeIds)) {
            foreach($yokeIds as $yokeId => $yokeLevelId){
                $memberList = Static_Data::getCardYokeDetail($yokeId);
                $yokeInfo = Static_Data::getCardYoke($yokeId);
                $yokeLevelInfo = Static_Data::getCardYokeLevelInfo($yokeLevelId);
                foreach ($memberList as $templateMemberId => $memberInfo) {
                    if(isset($lineupCards[$templateMemberId])) {
                        $cardList[] = $lineupCards[$templateMemberId];
                    }
                }
                $list[] = array(
                    'Yoke_info'=> $yokeInfo,
                    'yoke_id' => $yokeId,
                    'yoke_level_info' => $yokeLevelInfo,
                    'list' => $cardList,
                    'lineup_id' => $lineupId,
                );
            }
        }
        return array(
            'list' => $list
        );
    }

    /**
     * 羁绊详情
     * @param $yokeId
     * @return array[]
     * @throws Exception
     */
    public function getYokeDetail($yokeId , $lineupId = 0) {
        $playerId = $this->uid;
        $lineupCards = array();
        if(!empty($lineupId)) {
            $lineIds[] = $lineupId;
        } else {
            $lineIds = $this->getYokeLineupList($playerId);
        }
        foreach($lineIds as $lineupId) {
            M('User_Lineup')->getLineupCardList($lineupId, $lineupCards);
        }

        $staticYokeDetailList = Static_Data::getCardYokeDetail($yokeId);

        //获取羁绊觉醒等级列表
        $staticYokeLevelList = Static_Data::getCardYokeLevelList($yokeId);
        $list = $yokeBuffList = $starList = $templateMemberNum = array();
        $hasNum = 0;
        $totalNum = count($staticYokeDetailList);
        foreach ($staticYokeDetailList as $templateMemberId => $yokeDetailId) {
            $playerCardList = Redis('Cards')->getPlayerTemplateMemberCards($playerId, $templateMemberId);
//            $starList[$templateMemberId] = $this->getCardMinStageStar($yokeId, $playerCardList);
            $lineupPlayerCardId = 0;
            if(!empty($lineupCards[$templateMemberId])) {
                $lineupPlayerCardId = $lineupCards[$templateMemberId]['player_card_id'];
            }
            $starList[$templateMemberId] = $this->getCardMinStageStar($yokeId, array($lineupPlayerCardId));

            $yokeDetail = Static_Data::getCardYokeDetailById($yokeDetailId);
            $yokeDetail['is_have'] = 0;
            if(!empty($playerCardList)) {
                $yokeDetail['is_have'] = 1;
                $hasNum ++;
            }
            $yokeDetail['is_battle'] = isset($lineupCards[$templateMemberId]) ? 1 : 0;
            $list[] = $yokeDetail;
        }

        $minStarInfo = min($starList);

        foreach ($staticYokeLevelList as $levelId) {
            $staticYokeLevelInfo = Static_Data::getCardYokeLevelInfo($levelId);
            $staticYokeBuffList = Static_Data::getCardYokeLevelBuffList($staticYokeLevelInfo['id']);
            $staticYokeLevelInfo['num'] = 0;
            foreach ($staticYokeBuffList as $yokeBuffId) {
                $yokeLevelBuffInfo = Static_Data::getCardYokeLevelBuffInfo($yokeBuffId);
                $staticYokeLevelInfo['yoke_buff'][] = $yokeLevelBuffInfo;
            }

            //获取羁绊上卡牌满足挑战的数量
            foreach ($staticYokeDetailList as $templateMemberId => $yokeDetailId) {
                $stage = $starList[$templateMemberId]['stage'] ?? 0;
                $star = $starList[$templateMemberId]['star'] ?? 0;
                if($stage > $staticYokeLevelInfo['stage'] || ($stage == $staticYokeLevelInfo['stage'] && $star >= $staticYokeLevelInfo['star'])) {
                    $staticYokeLevelInfo['num'] ++;
                }
            }
            //达成等级要求数量
            //0未达成 1已达成 2当前所在
            $staticYokeLevelInfo['is_has'] = 0;
            if($hasNum < $totalNum) {
                $staticYokeLevelInfo['num'] = $staticYokeLevelInfo['num'] > $hasNum ? $hasNum : $staticYokeLevelInfo['num'];
            } else {
                if($minStarInfo['stage'] > $staticYokeLevelInfo['stage'] || ($minStarInfo['stage'] >= $staticYokeLevelInfo['stage'] && $minStarInfo['star'] > $staticYokeLevelInfo['star'])) {
                    $staticYokeLevelInfo['is_has'] = 1;
                } elseif($minStarInfo['stage'] == $staticYokeLevelInfo['stage'] && $minStarInfo['star'] == $staticYokeLevelInfo['star']) {
                    $staticYokeLevelInfo['is_has'] = 2;
                }
            }


            $yokeBuffList[] = $staticYokeLevelInfo;
        }
        $yokeInfo = Static_Data::getCardYoke($yokeId);
        return array(
            'yoke_info' => $yokeInfo,
            'list' => $list,
            'yoke_buff_list' => $yokeBuffList,
            'total_num' => $totalNum,
        );
    }

    /**
     * 羁绊列表
     * @param $lineupId
     * @return array
     */
    public function getPlayerLineupYokeList($lineupId){
        $playerId = $this->uid;
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('player_id', 'type'));
        if(empty($lineupInfo) || $lineupInfo['player_id'] != $playerId) {
            E(Constant_Status::PARAM_ERROR);
        }
        $memberYokeList = $lineUpStar = $list = $templateMemberList = $lineupCards = $yokeNames = array();
        //已选羁绊数量|总数量
        $hasNum = $totalNum = 0;
        //获取玩家羁绊列表
        list($yokeIds, $templatePos) = M('User_Lineup')->getLineupCardList($lineupId, $lineupCards);

        if(!empty($lineupCards)) {
            foreach($lineupCards as $templateMemberId => $cpCardsInfo) {
                $lineUpStar[$templateMemberId] = $cpCardsInfo;
                $templateMemberList[$templateMemberId] = $cpCardsInfo['player_card_id'];
                //根据球员Pid获取所有羁绊列表
                $yokeList = Static_Data::getTemplateMemberYokeList($templateMemberId);
                if (!empty($yokeList)) {
                    foreach ($yokeList as $yokeId => $yokeMemberList) {
                        $memberYokeList[$yokeId] = $yokeList[$yokeId];
                    }
                }
            }

            foreach($memberYokeList as $yokeId => $yokeMemberList) {
                $diffArray = array_diff_key($yokeMemberList, $lineUpStar);
                if(empty($diffArray)){
                    //寻找最小的星级
                    $lastStar = $yokeMemberInfo = $yokeMemberId = array();
                    foreach($yokeMemberList as $templateMemberId => $yokeDetailId){
                        $yokeMemberId[] = $templateMemberId;
                        $yokeMemberInfo[] = Static_Data::getCardYokeDetailById($yokeDetailId);

                        $lastStar[$templateMemberId] = array(
                            'stage' => 0,
                            'star' => 0
                        );
                        if(!empty($lineUpStar[$templateMemberId]['player_card_id'])) {
                            $lastStar[$templateMemberId] = $this->getCardMinStageStar($yokeId, array($lineUpStar[$templateMemberId]['player_card_id']), $lineupInfo['type']);
                        }
                    }
                    $minStar = min($lastStar);
                    //根据阶段和星级获取羁绊等级详情
                    $yokeLevelInfo = Static_Data::getCardYokeLevelInfoByStar($yokeId, $minStar['stage'], $minStar['star']);

                    $yokeLevelBuffList = Static_Data::getCardYokeLevelBuffList($yokeLevelInfo['id']);
                    $yokeBuffList = array();
                    foreach ($yokeLevelBuffList as $yokeLevelBuffId) {
                        $yokeLevelBuffInfo = Static_Data::getCardYokeLevelBuffInfo($yokeLevelBuffId);
                        $yokeBuffInfo['desc'] = $yokeLevelBuffInfo['desc'];
                        $yokeBuffInfo['buff_id'] = $yokeLevelBuffInfo['buff_id'];
                        $yokeBuffList[] = $yokeBuffInfo;
                    }
                    $yokeInfo = Static_Data::getCardYoke($yokeId);
                    $isUse = isset($yokeIds[$yokeId]) ? 1 : 0;
                    if(!empty($isUse)) {
                        $yokeNames[] = $yokeInfo['name'];
                        $hasNum ++;
                    }
                    $totalNum ++;
                    //最后上场能够激活的羁绊星级
                    $list[$yokeId] = array(
                        'yoke_id' => $yokeId,
                        'name' => $yokeInfo['name'],
                        'desc' => $yokeInfo['desc'],
                        'intro' => $yokeInfo['intro'],
                        'yoke_member_info' => $yokeMemberInfo,
                        'is_use' => $isUse,
                        'min_star' => $minStar,
                        'level' => $yokeLevelInfo['level'],
                        'level_desc' => $yokeLevelInfo['desc'],
                        'yoke_level_id' => $yokeLevelInfo['id'],
                        'yoke_buff_list' => $yokeBuffList,
                        'member_info' => $yokeMemberId,
                        'is_radio' => array(),
                    );
                }
            }
        }

        if(count($list) > 1){
            foreach($list as $yokeId => $yokeInfo){
                $memberInfo = $yokeInfo['member_info'];
                foreach($list as $nextYokeId => $nextYokeInfo){
                    if($nextYokeId == $yokeId){
                        continue;
                    }
                    $nextMemberInfo = $nextYokeInfo['member_info'];
                    $intersectInfo = array_intersect($memberInfo,$nextMemberInfo);
                    //同球员PID只能激活一个羁绊
                    if($intersectInfo){
                        array_push($list[$yokeId]['is_radio'], $nextYokeId);
                    }
                }
            }
        }

        return array(
            'list' => $list,
            'template_member_list' => $templateMemberList,
            'yoke_ids' => $yokeIds,
            'yoke_names' => $yokeNames,
            'has_num' => $hasNum,
            'total_num' => $totalNum,
            'template_member_pos' => $templatePos,
        );
    }

    /**
     * 保存羁绊
     * @param $lineupId
     * @param $yokeIds
     * @return bool
     * @throws Exception
     */
    public function setPlayerLineupYoke($lineupId, $yokeIds){
        $this->addLock();
        $playerId = $this->uid;
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('player_id', 'type'));

        if(in_array($lineupInfo['type'], self::NO_LINEUP_TYPE_YOKE_LIST)) {
            E(Constant_Status::PARAM_ERROR);
        }
        if(empty($lineupInfo) || $lineupInfo['player_id'] != $playerId) {
            E(Constant_Status::PARAM_ERROR);
        }
        $lineupYokeInfo = $this->getPlayerLineupYokeList($lineupId);
        //球员位置关系
        $templateMemberPosList = $lineupYokeInfo['template_member_pos'];
        foreach($yokeIds as $yokeId){
            //羁绊不存在
            if(!isset($lineupYokeInfo['list'][$yokeId])){
                E(Constant_Status::PARAM_ERROR);
            }
            if(!empty($lineupYokeInfo['list'][$yokeId]['is_radio'])){
                foreach($lineupYokeInfo['list'][$yokeId]['is_radio'] as $radioYokeId) {
                    //同球员PID已存在羁绊
                    if(in_array($radioYokeId, $yokeIds)){
                        E(Constant_Status::PARAM_ERROR);
                    }
                }
            }
        }

        //更新羁绊数据
        $this->_updateLineupYokeData($lineupId, $yokeIds, $templateMemberPosList, $lineupYokeInfo['list']);

        //更新阵容战力
        M('User_Lineup')->triggerUpPlayerLineupAbility($playerId, $lineupId);
        return true;
    }

    /**
     * 更新玩家的羁绊
     * @param $lineupId
     * @return bool
     */
    public function queueUpdatePlayerYoke($lineupId){
        $playerId = $this->uid;
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('player_id', 'type'));

        if(in_array($lineupInfo['type'], self::NO_LINEUP_TYPE_YOKE_LIST)) {
            return false;
        }
        if(empty($lineupInfo) || $lineupInfo['player_id'] != $playerId) {
            return false;
        }
        $lineupYokeInfo = $this->getPlayerLineupYokeList($lineupId);
        //球员位置关系
        $templateMemberPosList = $lineupYokeInfo['template_member_pos'];
        $yokeList = $sameYokeIds = $rankList = array();
        foreach($lineupYokeInfo['list'] as $yokeId => $yokeInfo){
            $yokeLevelBuffList = Static_Data::getCardYokeLevelBuffList($yokeInfo['yoke_level_id']);
            $yokeMemberBuffNum = 0;
            foreach ($yokeLevelBuffList as $yokeLevelBuffId) {
                $yokeLevelBuffInfo = Static_Data::getCardYokeLevelBuffInfo($yokeLevelBuffId);
                $yokeMemberBuffInfo = Static_Data::getBuffInfo($yokeLevelBuffInfo['buff_id']);
                foreach (Constant_HashMap::$cardFightAttrs as $attr) {
                    if (!empty($yokeMemberBuffInfo[$attr])) {
                        $yokeMemberBuffNum += $yokeMemberBuffInfo[$attr];
                    }
                }
            }
            $rankList[$yokeId]['is_use'] = $yokeInfo['is_use'];
            $rankList[$yokeId]['radio_num'] = count($yokeInfo['is_radio']);
            $rankList[$yokeId]['total_buff'] = $yokeMemberBuffNum;
            $rankList[$yokeId]['is_radio'] = $yokeInfo['is_radio'];
        }
        //排序方式：获取同球员少的，buff总和多的
        $keys = array_keys($rankList);
        array_multisort(array_column($rankList, 'is_use'), SORT_DESC, array_column($rankList, 'radio_num'), SORT_ASC, array_column($rankList, 'total_buff'), SORT_DESC, $rankList, $keys);
        $rankList = array_combine($keys, $rankList);

        foreach($rankList as $useRadioYokeId => $rankInfo){
            //如果已在互斥羁绊中，则跳出循环
            if(isset($sameYokeIds[$useRadioYokeId])) {
                continue;
            }
            //保存本次要生效的羁绊
            $yokeList[$useRadioYokeId] = $useRadioYokeId;
            //本次生效的羁绊放入互斥羁绊
            $sameYokeIds[$useRadioYokeId] = $useRadioYokeId;
            //保存本次生效羁绊的互斥羁绊
            if (!empty($lineupYokeInfo['list'][$useRadioYokeId]['is_radio'])){
                foreach ($lineupYokeInfo['list'][$useRadioYokeId]['is_radio'] as $radioYokeId) {
                    $sameYokeIds[$radioYokeId] = $radioYokeId;
                }
            }
        }

        //更新羁绊数据
        $this->_updateLineupYokeData($lineupId, $yokeList, $templateMemberPosList, $lineupYokeInfo['list']);

        //更新阵容战力
        M('User_Lineup')->triggerUpPlayerLineupAbility($playerId, $lineupId);

        Redis()->commitMulti();
        return true;
    }

    /**
     * 更新阵容羁绊数据
     * @param $lineupId
     * @param $yokeList
     * @param $templateMemberPosList
     * @param $allYokeList
     * @return bool
     * @throws Exception
     */
    private function _updateLineupYokeData($lineupId, $yokeList, $templateMemberPosList, $allYokeList) {
        $yokeMemberList = array();
        foreach ($yokeList as $yokeId) {
            $yokeMemberList[$yokeId] = Static_Data::getCardYokeDetail($yokeId);
        }

        foreach ($templateMemberPosList as $pos => $templateMemberId) {
            $yokeLevelId = 0;
            if(!empty($yokeMemberList)) {
                foreach ($yokeMemberList as $yokeId => $yokeMemberInfo) {
                    if(!empty($yokeMemberInfo[$templateMemberId])) {
                        $yokeLevelId = $allYokeList[$yokeId]['yoke_level_id'] ?: 0;
                        break;
                    }
                }
            }
            Redis('Lineup')->setLineupCardsInfo($lineupId, $pos, array('yoke_level_id' => $yokeLevelId), $this->playerExpireTime);
        }

        return true;
    }

    /**
     * 获取卡牌列表最小专职升星
     * @param $yokeId
     * @param $playerCardList
     * @return int[]|mixed
     * @throws Exception
     */
    public function getCardMinStageStar($yokeId, $playerCardList, $lineupType=0) {
        $minInfo =  array(
            'stage' => 0,
            'star' => 0,
        );

        $list = $result = array();
        if(!empty($playerCardList)) {
            foreach ($playerCardList as $playerCardId) {
                if($lineupType == Model_User_Lineup::LINEUP_TYPE_SIMULATE){
                    if(empty($playerCardId)){
                        continue;
                    }
                    $simulateCardsRow = Static_CrossData::getSimulateCardsRow($playerCardId);
                    $playerCardsInfo = [
                        'card_id' => $simulateCardsRow['card_id'],
                        'star' => 5,
                        'duty_ids' => json_decode($simulateCardsRow['duty_ids'], true)
                    ];
                }else{
                    $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardId, array('card_id', 'star', 'duty_ids'));
                }

                $info['stage'] = 0;
                $info['star'] = $playerCardsInfo['star'] ?: 0;
                if(!empty($playerCardsInfo['duty_ids'])) {
                    $dutyMasterId = $playerCardsInfo['duty_ids'][Model_User_Cards::MIN_DUTY_FLOOR]['duty_master_id'] ?? 0;
                    if(!empty($dutyMasterId)) {
                        $staticDutyInfo = Static_Data::getCardDutyInfo($dutyMasterId);
                        $info['stage'] = $staticDutyInfo['stage'];
                        $info['star'] = $staticDutyInfo['level'];
                    }
                }

                $list[] = $info;
            }
        }
        if(!empty($list)) {
            $minInfo = min($list);
        }

        //根据数据取当前满足最大等级的数据
        $cardYokeLevelList = Static_Data::getCardYokeLevelList($yokeId);
        foreach ($cardYokeLevelList as $yokeLevelId) {
            $cardYokeLevelInfo = Static_Data::getCardYokeLevelInfo($yokeLevelId);
            if($cardYokeLevelInfo['stage'] < $minInfo['stage'] || ($cardYokeLevelInfo['stage'] == $minInfo['stage'] && $cardYokeLevelInfo['star'] <= $minInfo['star'])) {
                $info['stage'] = $cardYokeLevelInfo['stage'];
                $info['star'] = $cardYokeLevelInfo['star'];
                $result[] = $info;
            }
        }

        if(!empty($result)) {
            $minInfo = max($result);
        }

        return $minInfo;
    }

    /**
     * 获取该球员羁绊
     * @param $playerCardId
     * @return array
     * @throws Exception
     */
    public function getPlayerCardsYoke($playerCardId) {
        $playerId = $this->uid;
        $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardId, array('id', 'card_id', 'star'));
        $staticCardInfo = Static_Data::getCardInfo($playerCardsInfo['card_id']);
        $staticMemberInfo = Static_Data::getCardMemberInfo($staticCardInfo['card_member_id']);
        $templateMemberId = $staticMemberInfo['template_member_id'];
        //球员换取羁绊列表
        $list  = array();
        $j = 0;
        //上阵球员
        $lineIds = $this->getYokeLineupList($playerId);
        $lineupCards = array();
        foreach($lineIds as $lineupId) {
            M('User_Lineup')->getLineupCardList($lineupId, $lineupCards);
        }
        //根据球员Pid获取所有羁绊列表
        $staticYokeList = Static_Data::getTemplateMemberYokeList($templateMemberId);
        $hasNum = 0;
        foreach($staticYokeList as $yokeId => $yokeMemberList){
            $yokeInfo = Static_Data::getCardYoke($yokeId);
            $list[$j] = array(
                'name' => $yokeInfo['name'],
                'desc' => $yokeInfo['desc'],
                'intro' => $yokeInfo['intro'],
                'yoke_id' => $yokeId,
            );
            $newYokeDetail = array();
            $battleFlag = $haveFlag = 0;
            foreach($yokeMemberList as $yokeMember => $yokeDetailId) {
                //球员换位置
                $yokeDetail = Static_Data::getCardYokeDetailById($yokeDetailId);
                $playerCardList = Redis('Cards')->getPlayerTemplateMemberCards($playerId, $yokeMember);
                $yokeDetail['is_have'] = !empty($playerCardList) ? 1 : 0;
                $yokeDetail['is_battle'] = isset($lineupCards[$yokeMember]) ? 1 : 0;

                if(!empty($yokeDetail['is_battle'])){
                    $battleFlag ++;
                }

                if(!empty($yokeDetail['is_have'])){
                    $haveFlag ++;
                }
                $newYokeDetail[] = $yokeDetail;
            }

            $list[$j]['member_info'] = $newYokeDetail;

            $yokeMemberNum = count($yokeMemberList);
            if($haveFlag >= $yokeMemberNum){
                //没有上阵 而且 是都有的
                $list[$j]['is_activation'] = 1;//可激活
                $hasNum ++;
            }else{
                $list[$j]['is_activation'] = 0;//不显示
            }
            $j++;
        }

        $memberYokeDetail = array();
        if(!empty($list)){
            foreach($list as $yokeInfo => $yokeDetail){
                foreach($yokeDetail['member_info'] as $memberInfo ){
                    if($memberInfo['template_member_id'] != $templateMemberId){
                        $memberYokeDetail['other_member'][$memberInfo['template_member_id']] = array(
                            'template_member_name' => $memberInfo['template_member_name'],
                            'card_id' => $memberInfo['card_id'],
                            'is_have' => $memberInfo['is_have'],
                            'is_battle' => $memberInfo['is_battle'],
                        );
                    }
                }
            }
        }
        return array(
            'list' => $list,
            'member_yoke_detail' => $memberYokeDetail,
            'total_num' => count($staticYokeList),
            'has_num' => $hasNum,
        );
    }

    /**
     * 更新玩家羁绊
     * @param $playerId
     * @param $lineupId
     */
    public function triggerSetPlayerYoke($playerId, $lineupId){
        $controller = Yaf_Dispatcher::getInstance()->getRequest()->getControllerName();
        $action = Yaf_Dispatcher::getInstance()->getRequest()->getActionName();
        $data = array(
            'player_id' => $playerId,
            'lineup_id' =>$lineupId,
            'controller' => $controller,
            'action'     => $action,
        );
        Redis('Queue')->addQueue(Model_Redis_Queue::TYPE_STATISTIC, $playerId, 'updatePlayerYoke', $data);
    }

    /**
     * 登录触发羁绊更新
     * @param $playerId
     */
    public function loginTriggerYoke($playerId) {
        $lineupList = $this->getYokeLineupList($playerId);
        foreach ($lineupList as $lineupId) {
            M('User_PlayerYoke')->triggerSetPlayerYoke($playerId, $lineupId);
        }
    }

    /**
     * 获取需要更新羁绊的阵容列表
     * @param $playerId
     * @return array
     */
    public function getYokeLineupList($playerId) {
        $lineIds = M('User_Lineup')->getLineupList($playerId);
        $lineupIds = array();
        foreach($lineIds as $lineupId) {
            $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('type'));
            if(in_array($lineupInfo['type'], self::NO_LINEUP_TYPE_YOKE_LIST)) {
                continue;
            }

            $lineupIds[] = $lineupId;
        }
        return $lineupIds;
    }


    /**
     * 复制保存阵容羁绊
     * @param $lineupId
     * @param $copyLineupId
     * @return bool
     * @throws Exception
     */
    public function copyLineupYokeList($lineupId, $copyLineupId){
        $lineupInfo = Redis('Lineup')->getLineupInfo($lineupId, array('player_id'));
        if(empty($lineupInfo['player_id'])) {
            return false;
        }
        $copyLineupInfo = Redis('Lineup')->getLineupInfo($copyLineupId, array('player_id'));
        if(empty($copyLineupInfo['player_id'])) {
            return false;
        }

        $lineupCards = array();
        list($yokeIds, $templatePos) = M('User_Lineup')->getLineupCardList($copyLineupId, $lineupCards);
        //新增羁绊或修改生效羁绊星数
        $yokeList = array();
        foreach ($yokeIds as $yokeId => $yokeLevelId) {
            $yokeList[$yokeId]['yoke_level_id'] = $yokeLevelId;
        }
        //更新羁绊数据
        $this->_updateLineupYokeData($lineupId, array_keys($yokeIds), $templatePos, $yokeList);

        return true;
    }

    /**
     * 根据球员PID获取今天卡列表
     * @param $templateMemberId
     * @return array
     */
    public function getCardList($templateMemberId) {
        $cardLists = Static_Data::getYokeMemberChangeCpCard($templateMemberId);
        $list = array();
        $hasNum = 0;
        $playerCardLists = Redis('Cards')->getPlayerTemplateMemberCards($this->uid, $templateMemberId);
        foreach ($cardLists as $cardId) {
            $info['is_has'] = 0;
            $info['card_id'] = $cardId;
            foreach ($playerCardLists as $playerCardId) {
                $playerCardsInfo = Redis('Cards')->getPlayerCardsInfo($playerCardId, array('card_id'));
                if(!empty($playerCardsInfo['card_id']) && $playerCardsInfo['card_id'] == $cardId) {
                    $info['is_has'] = 1;
                    $hasNum ++;
                    break;
                }
            }
            $list[] = $info;
        }
        return array(
            'list' => $list,
            'total_num' => count($list),
            'has_num' => $hasNum,
        );
    }

}