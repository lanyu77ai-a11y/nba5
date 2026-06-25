<?php

/**
 * 数据校验
 */
class Model_Admin_Validate extends Dao_Static_Base {
    /**
     * [validData 数据校验]
     * @param $data 格式：['固定标记'=>值,....]如：['reward'=>1000001,....]
     * @throws Exception
     * @Author: Lvzhaoxing
     * @Time: 2023/12/28   11:21
     */
    public function validData($data){
        $errorMsg = '';
        foreach ($data as $tag => $value){
            if(empty($value)){
                continue;
            }
            list($tag,) = explode('@', $tag);//同名分隔符
            switch ($tag){
                case "reward"://奖励+道具
                    $rewardDetail = Dao('Static_RewardDetail');
                    $item = Dao('Static_Item');
                    //检测奖励是否存在
                    $rewardInfo = $rewardDetail->find("id = ?", [$value]);
                    if(empty($rewardInfo)){
                        $errorMsg = "奖励不存在:".$value;
                        break;
                    }
                    //检测道具是否存在
                    for ($idx=1; $idx <=5 ; $idx++) {
                        if($rewardInfo['award_type_'.$idx] == 100){//道具
                            $itemInfo = $item->find('id = ?', $rewardInfo['award_id_'.$idx]);
                            if(empty($itemInfo)){
                                $errorMsg = "奖励(".$value.")下的道具不存在:".$rewardInfo['award_id_'.$idx];
                                break;
                            }
                        }
                    }
                    break;
                case "item"://道具
                    $row = Dao('Static_Item')->findById($value);
                    if(empty($row)){
                        $errorMsg = '道具不存在:'.$value;
                        break;
                    }
                    if($row['type'] == 5){//宝箱
                        list($dropId) = explode(':', $row['drop_ids']);
                        if(empty($dropId)){//0是错误的配置
                            $errorMsg = '道具:'.$value." 宝箱:$dropId 不存在";
                            break;
                        }
                        $this->validData(['drop'=>$dropId]);
                    }
                    break;
                case "activity"://活动
                    $row = Dao('Static_Activity')->findById($value);
                    if(empty($row)){
                        $errorMsg = '活动不存在:'.$value;
                    }
                    break;
                case "activity_detail"://活动明细
                    $row = Dao('Static_ActivityDetail')->findById($value);
                    if(empty($row)){
                        $errorMsg = '活动明细不存在:'.$value;
                    }else{
                        $this->validData(['reward'=>$row['reward_detail_id']]);
                    }
                    break;
                case "card_member"://卡牌球员
                    $row = Dao('Static_CardMember')->findById($value);
                    if(empty($row)){
                        $errorMsg = '卡牌球员不存在:'.$value;
                    }
                    break;
                case "template_card_member"://卡牌球员自定义ID
                    $row = Dao('Static_CardMember')->find('template_member_id=?', [$value]);
                    if(empty($row)){
                        $errorMsg = '自定义卡牌球员ID不存在:'.$value;
                    }
                    break;
                case "card_book"://卡册
                    $row = Dao('Static_CardBook')->findById($value);
                    if(empty($row)){
                        $errorMsg = '卡册不存在:'.$value;
                    }
                    break;
                case "coach_card_book"://教练卡册
                    $row = Dao('Static_CoachCardBook')->findById($value);
                    if(empty($row)){
                        $errorMsg = '教练卡册不存在:'.$value;
                    }
                    break;
                case "team"://球队
                    $row = Dao('Static_Team')->findById($value);
                    if(empty($row)){
                        $errorMsg = '球队不存在:'.$value;
                    }
                    break;
                case "dropbase"://宝箱内容
                    $row = Dao('Static_DropBase')->find('drop_id=?' ,[$value]);
                    if(empty($row)){
                        $errorMsg = "宝箱内容不存在:$value";
                    }
                    break;
                case "card"://卡牌
                    $row = Dao('Static_Card')->findById($value);
                    if(empty($row)){
                        $errorMsg = "卡牌不存在:$value";
                    }
                    break;
                case "coach_card"://教练卡牌
                    $row = Dao('Static_CoachCard')->findById($value);
                    if(empty($row)){
                        $errorMsg = "教练卡牌不存在:$value";
                    }
                    break;
                case "card_shop"://卡包
                    $row = Dao('Static_CardShop')->findById($value);
                    if(empty($row)){
                        $errorMsg = "卡包不存在:$value";
                    }
                    break;

                case "reward_range"://范特西奖励档次
                    $row = Dao('Static_Cross_FantasyRewardRange')->findById($value);
                    if(empty($row)){
                        $errorMsg = "范特西奖励档次不存在:$value";
                    }
                    break;
                case "moment"://巨星时刻
                    $row = Dao('Static_ActivityMoment')->findById($value);
                    if(empty($row)){
                        $errorMsg = "巨星时刻不存在:$value";
                    }
                    break;
                case "npc"://NPC
                    $row = Dao('Static_Npc')->findById($value);
                    if(empty($row)){
                        $errorMsg = "NPC不存在:$value";
                    }
                    break;

                case "month_card"://月卡
                    $row = Dao('Static_MonthCard')->findById($value);
                    if(empty($row)){
                        $errorMsg = "月卡不存在:$value";
                    }
                    break;

                case "message"://消息
                    $row = Dao('Static_Message')->findById($value);
                    if(empty($row)){
                        $errorMsg = "消息不存在:$value";
                    }
                    if(!empty($row['reward_detail_id'])){
                        $rewardInfo = Dao('Static_RewardDetail')->findById($row['reward_detail_id']);
                        if(empty($rewardInfo)){
                            $errorMsg = "消息(".$value.")下的奖励不存在:".$row['reward_detail_id'];
                        }
                    }
                    break;

            }
        }
        return $errorMsg;
    }
}
