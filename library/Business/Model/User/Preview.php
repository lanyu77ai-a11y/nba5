<?php

/**
 * @Notes:功能预览
 * @Interface Model_User_Preview
 * @Time: 2025/3/25   17:47
 */
class Model_User_Preview extends Model_User_Base{
    private $redis;
    public function __construct()
    {
        parent::__construct();
        $this->redis = Redis('Preview');
    }

    public function previewStatus(){
        $result = [
            'is_open' => 0,
        ];
        if(!M('User_Function')->isOpen(Model_User_Function::SWITCH_PREVIEW)){
            return $result;
        }
        //列表
        $previewIds = Static_Data::getPreviewList();

        //领取记录
        $linkNum = 0;
        $allNum = 0;
        $playerPreviewList = $this->redis->pipePlayerPreview($this->uid, $previewIds, ['create_time']);
        foreach ($previewIds as $idx => $previewId){
            $previewRow = Static_Data::getPreview($previewId);
            if(empty($previewRow['state'])){
                continue;
            }
            $functionRow = Static_Data::getFunctionRow($previewRow['function_id']);
            if(empty($functionRow['state'])){
                continue;
            }
            $allNum++;
            if(!empty($playerPreviewList[$idx]['create_time'])){
                $linkNum ++;
            }
        }
        if($linkNum >= $allNum){//全部已领
            return $result;
        }
        $result['is_open'] = 1;
        return $result;
    }

    /**
     * [getList 列表]
     * @Time: 2025/3/25   17:49
     */
    public function getList(){
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_PREVIEW)) {
            return [];
        }

        $list = [];
        //列表
        $previewIds = Static_Data::getPreviewList();

        //领取记录
        $playerPreviewList = $this->redis->pipePlayerPreview($this->uid, $previewIds, ['create_time']);
        foreach ($previewIds as $idx => $previewId){
            $previewRow = Static_Data::getPreview($previewId);
            if(empty($previewRow['state'])){
                continue;
            }
            $functionRow = Static_Data::getFunctionRow($previewRow['function_id']);
            if(empty($functionRow['state'])){
                continue;
            }
            $previewRow['name'] = $functionRow['name'];
            $previewRow['function_type'] = $functionRow['type'];
            $previewRow['function_type_param'] = $functionRow['type_param'];

            //计算达成条件的文字
            $errMsg = M('User_Function')->errMsgFormatter($functionRow['id']);

            $previewRow['err_msg'] = $errMsg;
            $previewRow['is_receive'] = 0;//0不可领 1可领 2已领
            if(!empty($playerPreviewList[$idx]['create_time'])){
                $previewRow['is_receive'] = 2;
            }else{
                if(M('User_Function')->isOpen($functionRow['identify'])){
                    $previewRow['is_receive'] = 1;
                }
            }

            $previewRow['reward_info'] = [];
            if(!empty($previewRow['reward_detail_id'])){
                $rewardInfo = Static_Data::getRewardDetailInfo($previewRow['reward_detail_id']);
                $previewRow['reward_info'] = tt_get_view_rewards($rewardInfo['awards']);
            }

            $list[] = $previewRow;
        }
        return $list;
    }

    /**
     * [receive 领取奖励]
     * @param $previewId
     * @Time: 2025/3/25   17:49
     */
    public function receive($previewId)
    {
        $this->addLock();

        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_PREVIEW)) {
            E(Constant_Status::FUNCTION_CLOSED);
        }

        $now = tt_time();
        $previewRow = Static_Data::getPreview($previewId);
        if(empty($previewRow['state'])){
            E(Constant_Status::PARAM_ERROR);
        }

        if(empty($previewRow['reward_detail_id'])){
            E(Constant_Status::REWARD_NOT_EXISTS);
        }

        $functionRow = Static_Data::getFunctionRow($previewRow['function_id']);
        if(empty($functionRow['state'])){
            E(Constant_Status::PARAM_ERROR);
        }

        //条件是否满足
        if(!M('User_Function')->isOpen($functionRow['identify'])){
            E(Constant_Status::DEADLINE_TARGET_SHORT);
        }

        //是否已领
        $playerPreviewInfo = $this->redis->getPlayerPreview($this->uid, $previewId, ['create_time']);
        if(!empty($playerPreviewInfo['create_time'])){
            E(Constant_Status::REWARD_HAS_DRAW);
        }

        //领取记录
        $this->redis->savePlayerPreview($this->uid, $previewId, ['create_time' => $now], $this->playerExpireTime);

        //发放奖励
        $exchange = [];
        $rewardInfo = Static_Data::getRewardDetailInfo($previewRow['reward_detail_id']);
        tt_reward_to_exchange($rewardInfo['awards'], $exchange);
        $exchangeResult = M('User_Player')->exchange($exchange);

        //触发红点
        M('User_Flag')->triggerFlag($this->uid, 'preview');
        return ['exchange' => $exchangeResult];
    }

    /*
     * 红点计算
     */
    public function queuePreview(){
        $flagList = [
            'pre' => [
                'reward' => 0,//是否有奖励未领取
            ]
        ];
        if (!M('User_Function')->isOpen(Model_User_Function::SWITCH_PREVIEW)) {
            return  $flagList;
        }
        //列表
        $previewIds = Static_Data::getPreviewList();
        //领取记录
        $playerPreviewList = Redis('Preview')->pipePlayerPreview($this->uid, $previewIds, ['create_time']);
        if(count(array_filter(array_column($playerPreviewList, 'create_time'))) >= count($previewIds)){
            M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => $flagList], [$this->uid]);
            return $flagList;
        }
        foreach ($previewIds as $idx => $previewId){
            $previewRow = Static_Data::getPreview($previewId);
            if(empty($previewRow['state'])){
                continue;
            }
            $functionRow = Static_Data::getFunctionRow($previewRow['function_id']);
            if(empty($functionRow['state'])){
                continue;
            }
            $previewRow['is_receive'] = 0;//0不可领 1可领 2已领
            if(!empty($playerPreviewList[$idx]['create_time'])){
                $previewRow['is_receive'] = 2;
            }else{
                if(M('User_Function')->isOpen($functionRow['identify'])){
                    $previewRow['is_receive'] = 1;
                }
            }

            if($previewRow['is_receive'] == 1){
                $flagList['pre']['reward'] = 1;
                break;
            }
        }
        M('User_Flag')->setPlayerFlag($flagList);

        //推到外面活动红点
        M('User_Socket')->addNotify(2, Constant_Param::SOCKET_PLAYER_DATA, ['flag_list' => $flagList], [$this->uid]);
        return $flagList;
    }
}
