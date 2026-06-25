<?php
//合服活动
class Model_User_ActivityMergeServer extends Model_User_Base{
    private $redis;

    public function __construct(){
        parent::__construct();
        $this->redis = Redis('PlayerActivity');
    }

    /**
     * 获取合服活动id
     * @return array
     */
    public function getMergeActivity(){
        $result = array();
        $nowTime = tt_time();
        $mergeActivity = M('User_Activity')->getTypeActivityRewardEndTime(Constant_Param::ACTIVITY_TYPE_MERGE_SERVER);
        if(!empty($mergeActivity['id'])){
            $serverActivity = Static_Data::getServerActivityInfo($this->serverId, $mergeActivity['id']);
            if(!empty($serverActivity['state']) && $nowTime >= $serverActivity['start_time'] && $nowTime < $serverActivity['reward_end_time']){
                $result = array(
                    'activity_id'=>$mergeActivity['id'],
                    'activity_type'=>$mergeActivity['type'],
                    'reward_end_time'=>$serverActivity['reward_end_time'],
                    'link_url' => $serverActivity['link_url'],
                    'icon' => $serverActivity['icon'],
                );
            }

        }
        return $result;
    }

    /**
     * 获取合服活动的子活动集合
     * @param $pid
     * @return array
     * @throws Exception
     */
    public function getMergeSubList($pid){
        $nowTime = tt_time();
        $activityInfo = Static_Data::getServerActivityInfo($this->serverId, $pid);
        if(empty($activityInfo['state'])){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        if($nowTime < $activityInfo['start_time'] || $nowTime > $activityInfo['reward_end_time'] || $activityInfo['type'] != Constant_Param::ACTIVITY_TYPE_MERGE_SERVER){
            E(Constant_Status::ACTIVITY_NOT_EXIST);
        }
        M("User_Activity")->checkValidServerActivity($activityInfo);

        $subList = Static_Data::getActivitySubList($pid);
        $flagList = $list = array();
        //找出当前有效期内活动
        foreach ($subList as $row){
            $staticSubActivity = Static_Data::getServerActivityInfo($this->serverId, $row['id']);
            if(empty($staticSubActivity['state'])){
                continue;
            }
            if($nowTime < $staticSubActivity['start_time'] || $nowTime > $staticSubActivity['reward_end_time']){
                continue;
            }
            //限时礼包只有一个切页 type = 0
            $argList = json_decode($row['arg'], true);
            if($row['type'] == Constant_Param::ACTIVITY_TYPE_GIFT_TIME_LIMIT){
                $row['gift_type'] = !empty($argList['gift_type'])?$argList['gift_type']:0;
            }
            if($row['type'] == 0){
                $row['match'] = !empty($argList['match'])?$argList['match']:"";
            }
            foreach (['show_time', 'start_time', 'reward_start_time' ,'end_time','reward_end_time'] as $field) {
                $row[$field] = $staticSubActivity[$field];
            }
            //活动通行证
            if($row['type'] == Constant_Param::ACTIVITY_PASSPORT){
                $staticSubActivity['batch_no'] = date('Ymd', $staticSubActivity['start_time']);
                $row['passport_red'] = M('User_ActivityPassport')->getActivityPassportRed($staticSubActivity);
                $row['task_red'] =  M('User_Activity')->getActivityFlag($row['id'], $row['group']);
            }
            $list[] = $row;
        }
        $result = array(
            'start_time' => $activityInfo['start_time'],
            'reward_end_time' => $activityInfo['reward_end_time'],
            'list' => $list,
            'flag_list' => $flagList,
        );
        return $result;
    }







}
